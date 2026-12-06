<?php
$me = require_role(['admin', 'treasurer', 'chair', 'auditor', 'org_adviser']);
$term = current_term();
$id = (int)($_GET['id'] ?? 0);
$ev = q('SELECT * FROM events WHERE id = ?', [$id])->fetch();
if (!$ev) {
    flash('error', 'Event not found.');
    redirect('events');
}
$editable = in_array($me['role'], ['admin', 'treasurer', 'chair'], true) && (int)$ev['term_id'] === (int)$term['id'];
$canApprove = $me['role'] === 'chair' && (int)$ev['term_id'] === (int)$term['id'];
$fee = q('SELECT * FROM fees WHERE event_id = ?', [$id])->fetch() ?: null;
$inst = $fee ? fee_installments((int)$fee['id']) : [];
$errors = [];

$feeForm = ['amount' => $fee ? rtrim(rtrim((string)$fee['amount'], '0'), '.') : '', 'rows' => []];
foreach ($inst as $r) {
    $feeForm['rows'][] = ['label' => $r['label'], 'due' => $r['due_date'], 'amt' => rtrim(rtrim((string)$r['amount'], '0'), '.')];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string)($_POST['action'] ?? '');
    $needEdit = ['save_event', 'set_status', 'generate', 'save_fee'];
    if (in_array($action, $needEdit, true) && !$editable) {
        http_response_code(403);
        exit('Not allowed.');
    }
    if (in_array($action, ['approve', 'revert'], true) && !$canApprove) {
        http_response_code(403);
        exit('Only the program chair can do this.');
    }

    if ($action === 'save_event') {
        $name = norm_text((string)($_POST['name'] ?? ''));
        $date = trim((string)($_POST['event_date'] ?? ''));
        if (mb_strlen($name) < 3 || mb_strlen($name) > 120) {
            flash('error', 'The event name must have 3 to 120 characters.');
        } elseif ($date !== '' && !valid_date($date)) {
            flash('error', 'The event date is not a valid date.');
        } elseif (q('SELECT 1 FROM events WHERE term_id = ? AND name = ? AND id <> ?', [$ev['term_id'], $name, $id])->fetch()) {
            flash('error', 'Another event in this term has that name.');
        } else {
            q('UPDATE events SET name = ?, event_date = ? WHERE id = ?', [$name, $date === '' ? null : $date, $id]);
            audit((int)$me['id'], 'event_updated', 'event', $id, ['name' => $name, 'date' => $date]);
            flash('ok', 'Event saved.');
        }
        redirect('event', ['id' => $id]);
    }

    if ($action === 'set_status') {
        $to = (string)($_POST['to'] ?? '');
        if (in_array($to, ['open', 'closed'], true) && $to !== $ev['status']) {
            q('UPDATE events SET status = ? WHERE id = ?', [$to, $id]);
            audit((int)$me['id'], $to === 'open' ? 'event_opened' : 'event_closed', 'event', $id, ['name' => $ev['name']]);
            flash('ok', $to === 'open' ? 'Event opened. Payments can be recorded.' : 'Event closed. No new payments can be recorded until it is opened again.');
        }
        redirect('event', ['id' => $id]);
    }

    if ($action === 'generate' && (!$fee || $fee['status'] !== 'approved')) {
        $total = cents((string)($_POST['amount'] ?? ''));
        $n = (int)($_POST['n'] ?? 0);
        $first = trim((string)($_POST['first_due'] ?? ''));
        $every = (int)($_POST['every'] ?? 0);
        if ($total === null || $total < 100 || $n < 1 || $n > 6 || !valid_date($first) || $every < 1 || $every > 180) {
            $errors[] = 'To split the fee, enter the amount, 1 to 6 installments, the first deadline, and the days between deadlines (1 to 180).';
            $feeForm = ['amount' => (string)($_POST['amount'] ?? ''), 'rows' => []];
        } else {
            $feeForm = ['amount' => (string)($_POST['amount']), 'rows' => even_split($total, $n, $first, $every)];
            flash('info', 'Schedule filled in. Change anything you like, then press Save fee.');
        }
    }

    if ($action === 'save_fee' && (!$fee || $fee['status'] !== 'approved')) {
        [$amount, $rows, $errors] = read_fee_form($_POST);
        $feeForm = ['amount' => (string)($_POST['amount'] ?? ''), 'rows' => $rows];
        if (!$errors) {
            $pdo = db();
            $pdo->beginTransaction();
            if ($fee) {
                q('UPDATE fees SET amount = ? WHERE id = ?', [db_amt($amount), $fee['id']]);
                q('DELETE FROM fee_installments WHERE fee_id = ?', [$fee['id']]);
                $feeId = (int)$fee['id'];
            } else {
                q("INSERT INTO fees (event_id, amount, status) VALUES (?,?, 'pending')", [$id, db_amt($amount)]);
                $feeId = (int)$pdo->lastInsertId();
            }
            foreach ($rows as $i => $r) {
                q('INSERT INTO fee_installments (fee_id, seq, label, due_date, amount) VALUES (?,?,?,?,?)', [$feeId, $i + 1, $r['label'], $r['due'], db_amt($r['amt_c'])]);
            }
            $pdo->commit();
            audit((int)$me['id'], 'fee_saved', 'fee', $feeId, ['event' => $ev['name'], 'amount' => db_amt($amount), 'installments' => count($rows)]);
            flash('ok', 'Fee saved. It becomes active when the program chair approves it.');
            redirect('event', ['id' => $id]);
        }
    }

    if ($action === 'approve' && $fee && $fee['status'] === 'pending') {
        $chk = array_map(static fn($r) => $r['amount_c'], $inst);
        if (!$inst || array_sum($chk) !== dbc((string)$fee['amount'])) {
            flash('error', 'The installments do not add up to the fee. Fix the schedule first.');
            redirect('event', ['id' => $id]);
        }
        $pdo = db();
        $pdo->beginTransaction();
        q("UPDATE fees SET status = 'approved', approved_by = ?, approved_at = ? WHERE id = ?", [$me['id'], now(), $fee['id']]);
        q("UPDATE events SET status = 'open' WHERE id = ? AND status = 'draft'", [$id]);
        $pdo->commit();
        $n = sync_student_fees((int)$ev['term_id']);
        audit((int)$me['id'], 'fee_approved', 'fee', $fee['id'], ['event' => $ev['name'], 'amount' => $fee['amount'], 'students_charged' => $n]);
        flash('ok', "Fee approved. $n students were charged and the event is open for payments.");
        redirect('event', ['id' => $id]);
    }

    if ($action === 'revert' && $fee && $fee['status'] === 'approved') {
        $used = (int)q('SELECT COUNT(*) c FROM payment_allocations a JOIN student_fees sf ON sf.id = a.student_fee_id WHERE sf.fee_id = ?', [$fee['id']])->fetch()['c'];
        if ($used > 0) {
            flash('error', 'Payments already exist for this fee, so it can no longer be changed. Void the receipts first if a mistake was made.');
        } else {
            $pdo = db();
            $pdo->beginTransaction();
            q('DELETE FROM student_fees WHERE fee_id = ?', [$fee['id']]);
            q("UPDATE fees SET status = 'pending', approved_by = NULL, approved_at = NULL WHERE id = ?", [$fee['id']]);
            $pdo->commit();
            audit((int)$me['id'], 'fee_reopened', 'fee', $fee['id'], ['event' => $ev['name']]);
            flash('ok', 'The fee is back to pending, so it can be edited.');
        }
        redirect('event', ['id' => $id]);
    }
    if ($action === 'approve' || $action === 'revert') {
        redirect('event', ['id' => $id]);
    }
}

$stats = null;
if ($fee && $fee['status'] === 'approved') {
    $stats = q("SELECT COUNT(*) AS charged,
        COALESCE(ROUND(SUM(sf.amount_due - sf.exemption_amount) * 100), 0) AS target_c,
        (SELECT COALESCE(ROUND(SUM(a.amount) * 100), 0) FROM payment_allocations a JOIN payments p ON p.id = a.payment_id AND p.status = 'active' JOIN student_fees s2 ON s2.id = a.student_fee_id WHERE s2.fee_id = ?) AS collected_c
        FROM student_fees sf JOIN enrollments en ON en.id = sf.enrollment_id AND en.status = 'enrolled' WHERE sf.fee_id = ?", [$fee['id'], $fee['id']])->fetch();
}
$enrolled = (int)q("SELECT COUNT(*) c FROM enrollments WHERE term_id = ? AND status = 'enrolled'", [$ev['term_id']])->fetch()['c'];
while (count($feeForm['rows']) < 6) {
    $feeForm['rows'][] = ['label' => '', 'due' => '', 'amt' => ''];
}
render('event', compact('ev', 'fee', 'inst', 'feeForm', 'errors', 'editable', 'canApprove', 'stats', 'enrolled'), $ev['name']);
