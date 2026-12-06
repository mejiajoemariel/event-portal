<?php
$me = require_role(['governor']);
require_phase5($me);
$term = current_term();
$events = collection_events((int)$term['id']);
$id = (int)($_GET['id'] ?? 0);
$req = null;
if ($id) {
    $req = disb_load($id);
    if (!$req || (int)$req['term_id'] !== (int)$term['id']) {
        flash('error', 'Request not found.');
        redirect('disbursements');
    }
    if (!in_array($req['status'], ['requested', 'approved', 'rejected'], true)) {
        flash('error', 'This request can no longer be changed.');
        redirect('disbursement', ['id' => $id]);
    }
}
$form = $req ? ['event' => (string)$req['event_id'], 'category' => $req['category'], 'purpose' => $req['purpose'], 'payee' => $req['payee'],
    'amount' => rtrim(rtrim((string)$req['amount'], '0'), '.'), 'kind' => $req['kind'], 'remarks' => (string)$req['remarks']]
    : ['event' => (string)($_GET['event'] ?? ''), 'category' => '', 'purpose' => '', 'payee' => '', 'amount' => '', 'kind' => 'advance', 'remarks' => ''];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $form = [
        'event' => (string)($_POST['event'] ?? ''), 'category' => (string)($_POST['category'] ?? ''), 'purpose' => norm_text((string)($_POST['purpose'] ?? '')),
        'payee' => norm_text((string)($_POST['payee'] ?? '')), 'amount' => (string)($_POST['amount'] ?? ''), 'kind' => (string)($_POST['kind'] ?? ''),
        'remarks' => mb_substr(norm_text((string)($_POST['remarks'] ?? '')), 0, 255),
    ];
    $eventId = (int)$form['event'];
    $amountC = cents($form['amount']);
    if (!in_array($eventId, array_map('intval', array_column($events, 'id')), true)) {
        $errors[] = 'Choose an event. Only events with an approved fee can spend money.';
    }
    if (!in_array($form['category'], DISB_CATEGORIES, true)) {
        $errors[] = 'Choose a category.';
    }
    if (mb_strlen($form['purpose']) < 5 || mb_strlen($form['purpose']) > 200) {
        $errors[] = 'Describe the purpose in 5 to 200 characters.';
    }
    if (mb_strlen($form['payee']) < 2 || mb_strlen($form['payee']) > 120) {
        $errors[] = 'Enter who will be paid (2 to 120 characters).';
    }
    if (!in_array($form['kind'], ['advance', 'reimbursement'], true)) {
        $errors[] = 'Choose whether this is a cash advance or a reimbursement.';
    }
    if ($amountC === null || $amountC < 100 || $amountC > 100000000) {
        $errors[] = 'Enter the amount, for example 1500 or 1500.50.';
    }
    if (!$errors) {
        $fund = event_fund($eventId, $id);
        if ($amountC > $fund['available']) {
            $errors[] = 'The amount is more than the money available for this event: ' . money(max(0, $fund['available'])) . ' (collected ' . money($fund['cash']) . ', spent ' . money($fund['spent']) . ', already promised ' . money($fund['promised']) . ').';
        }
    }
    if (!$errors) {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $route = route_for($amountC);
            if ($req) {
                $cur = disb_load($id, true);
                if (!$cur || !in_array($cur['status'], ['requested', 'approved', 'rejected'], true)) {
                    throw new RuntimeException('This request can no longer be changed.');
                }
                q("UPDATE disbursement_requests SET event_id = ?, category = ?, purpose = ?, payee = ?, amount = ?, kind = ?, route = ?, status = 'requested',
                   rejected_reason = NULL, rejected_by = NULL, rejected_at = NULL, remarks = ? WHERE id = ?",
                    [$eventId, $form['category'], $form['purpose'], $form['payee'], db_amt($amountC), $form['kind'], $route, $form['remarks'] ?: null, $id]);
                $cleared = q('DELETE FROM disbursement_approvals WHERE request_id = ?', [$id])->rowCount();
                q('UPDATE disbursement_requests SET flagged_at = NULL, flag_note = NULL WHERE id = ? AND flagged_by IS NULL', [$id]);
                audit((int)$me['id'], 'disbursement_edited', 'disbursement', $id, ['request' => $cur['request_no'], 'old_amount' => $cur['amount'], 'new_amount' => db_amt($amountC), 'route' => $route, 'approvals_cleared' => $cleared]);
            } else {
                $no = next_request_no();
                q("INSERT INTO disbursement_requests (request_no, event_id, category, purpose, payee, amount, kind, route, status, requested_by, requested_at, remarks)
                   VALUES (?,?,?,?,?,?,?,?, 'requested', ?, ?, ?)",
                    [$no, $eventId, $form['category'], $form['purpose'], $form['payee'], db_amt($amountC), $form['kind'], $route, $me['id'], now(), $form['remarks'] ?: null]);
                $id = (int)$pdo->lastInsertId();
                audit((int)$me['id'], 'disbursement_requested', 'disbursement', $id, ['request' => $no, 'amount' => db_amt($amountC), 'route' => $route, 'kind' => $form['kind']]);
            }
            if ($note = split_note($eventId, $form['payee'], $amountC, $id)) {
                q('UPDATE disbursement_requests SET flagged_at = ?, flagged_by = NULL, flag_note = ? WHERE id = ? AND (flagged_at IS NULL OR flagged_by IS NULL)', [now(), $note, $id]);
                audit(null, 'disbursement_flagged', 'disbursement', $id, ['note' => $note]);
            }
            auto_approve_governor($id);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            if (!($e instanceof RuntimeException)) {
                error_log('Disbursement save failed: ' . $e->getMessage());
            }
            flash('error', $e instanceof RuntimeException ? $e->getMessage() : 'The request could not be saved. Nothing was changed.');
            redirect('disbursements');
        }
        disb_notify($id, 'saved', (int)$me['id']);
        $after = disb_load($id);
        flash('ok', $after['route'] === 'full'
            ? 'Request saved. It needs the program chair, vice governor, and org adviser (' . money($amountC) . ' is at or above the ' . money(threshold_c()) . ' limit).'
            : ($after['status'] === 'approved' ? 'Request saved. As a governor-level request it is approved; the treasurer now gives conforme.' : 'Request saved. Attach the receipt so it can move on.'));
        redirect('disbursement', ['id' => $id]);
    }
}
render('dreq', compact('me', 'term', 'events', 'req', 'form', 'errors'), $req ? 'Edit request' : 'New disbursement request');
