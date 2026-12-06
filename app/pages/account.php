<?php
$me = require_role(['treasurer', 'chair', 'auditor', 'org_adviser', 'admin']);
$term = current_term();
$eid = (int)($_GET['e'] ?? 0);
$en = q("SELECT en.*, s.student_no, s.lastname, s.firstname, s.middlename, s.course, s.photo_path
         FROM enrollments en JOIN students s ON s.id = en.student_id WHERE en.id = ?", [$eid])->fetch();
if (!$en) {
    flash('error', 'Student not found.');
    redirect($me['role'] === 'treasurer' ? 'pay' : 'home');
}
$canPay = $me['role'] === 'treasurer' && (int)$en['term_id'] === (int)$term['id'] && $en['status'] === 'enrolled';
$canExempt = in_array($me['role'], ['chair', 'admin'], true) && (int)$en['term_id'] === (int)$term['id'];
sync_student_fees((int)$en['term_id']);
$formErr = null;
$keep = ['amount' => '', 'sf' => 0, 'date' => date('Y-m-d'), 'notes' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'pay') {
        if (!$canPay) {
            http_response_code(403);
            exit('Not allowed.');
        }
        $sf = (int)($_POST['sf'] ?? 0);
        $amountC = cents((string)($_POST['amount'] ?? ''));
        $date = trim((string)($_POST['date'] ?? ''));
        $notes = mb_substr(norm_text((string)($_POST['notes'] ?? '')), 0, 255);
        $keep = ['amount' => (string)($_POST['amount'] ?? ''), 'sf' => $sf, 'date' => $date, 'notes' => $notes];
        if ($amountC === null || $amountC < 1) {
            $formErr = 'Enter the amount received, for example 100 or 100.50.';
        } elseif (!valid_date($date) || $date > date('Y-m-d') || $date < date('Y-m-d', strtotime('-60 days'))) {
            $formErr = 'The payment date must be today or a day within the last 60 days.';
        } else {
            try {
                [$pid] = record_payment($eid, $sf, $amountC, $date, $notes, (int)$me['id']);
                flash('ok', 'Payment recorded.');
                redirect('receipt', ['id' => $pid]);
            } catch (RuntimeException $e) {
                $formErr = $e->getMessage();
            }
        }
    } elseif ($action === 'exempt') {
        if (!$canExempt) {
            http_response_code(403);
            exit('Not allowed.');
        }
        $sf = (int)($_POST['sf'] ?? 0);
        $d = student_fee_detail($sf);
        $exC = cents((string)($_POST['exemption'] ?? ''));
        $reason = mb_substr(norm_text((string)($_POST['reason'] ?? '')), 0, 160);
        if (!$d || (int)$d['enrollment_id'] !== $eid) {
            flash('error', 'That fee does not belong to this student.');
        } elseif ($exC === null) {
            flash('error', 'Enter the exemption as an amount (use 0 to remove it).');
        } elseif ($exC > 0 && mb_strlen($reason) < 5) {
            flash('error', 'Give a reason for the exemption (at least 5 characters).');
        } elseif ($exC > $d['due_c'] - $d['paid_c']) {
            flash('error', 'The exemption cannot be more than what is still unpaid (' . money($d['due_c'] - $d['paid_c']) . '). Void a receipt first if needed.');
        } else {
            q('UPDATE student_fees SET exemption_amount = ?, exemption_reason = ? WHERE id = ?', [db_amt($exC), $exC > 0 ? $reason : null, $sf]);
            audit((int)$me['id'], 'exemption_set', 'student_fee', $sf, ['student_no' => $en['student_no'], 'event' => $d['event_name'], 'old' => $d['exemption_amount'], 'new' => db_amt($exC), 'reason' => $reason]);
            flash('ok', $exC > 0 ? 'Exemption saved.' : 'Exemption removed.');
        }
        redirect('account', ['e' => $eid]);
    }
}

$accounts = enrollment_accounts($eid);
$payments = q("SELECT p.id, p.receipt_no, p.paid_at, p.amount, p.status, ev.name AS event_name
   FROM payments p
   LEFT JOIN (SELECT DISTINCT payment_id, student_fee_id FROM payment_allocations) al ON al.payment_id = p.id
   LEFT JOIN student_fees sf ON sf.id = al.student_fee_id LEFT JOIN fees f ON f.id = sf.fee_id LEFT JOIN events ev ON ev.id = f.event_id
   WHERE p.enrollment_id = ? ORDER BY p.id DESC", [$eid])->fetchAll();
render('account', compact('me', 'en', 'term', 'accounts', 'payments', 'canPay', 'canExempt', 'formErr', 'keep'), 'Statement of account');
