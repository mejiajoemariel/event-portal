<?php
$me = require_role(['governor', 'treasurer', 'chair', 'vice_president', 'org_adviser', 'auditor', 'secretary']);
require_phase5($me);
$id = (int)($_GET['id'] ?? 0);
$r = disb_load($id);
if (!$r) {
    flash('error', 'Request not found.');
    redirect('disbursements');
}
$role = $me['role'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string)($_POST['action'] ?? '');
    $text = mb_substr(norm_text((string)($_POST['remarks'] ?? '')), 0, 255);
    $need = ['approve' => APPROVER_ROLES, 'reject' => APPROVER_ROLES, 'conforme' => ['treasurer'], 'decline' => ['treasurer'], 'confirm_return' => ['treasurer'],
             'release' => ['governor'], 'liquidate' => ['governor'], 'withdraw' => ['governor'], 'attach' => ['governor'], 'remove_att' => ['governor'],
             'flag' => ['auditor'], 'unflag' => ['auditor', 'chair'],
             'liq_add' => LIQ_PREPARERS, 'liq_remove' => LIQ_PREPARERS, 'liq_submit' => LIQ_PREPARERS, 'liq_approve' => ['auditor'], 'liq_return' => ['auditor']];
    if (!isset($need[$action]) || !in_array($role, $need[$action], true) || (str_starts_with($action, 'liq_') && !liq_ready())) {
        http_response_code(403);
        exit('Not allowed.');
    }
    $uid = (int)$me['id'];
    $pdo = db();
    $fail = static function (string $m) use ($pdo, $id): never {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash('error', $m);
        redirect('disbursement', ['id' => $id]);
    };

    if (in_array($action, ['approve', 'reject'], true)) {
        $pdo->beginTransaction();
        $c = disb_load($id, true);
        if ($c['route'] !== 'full' || $c['status'] !== 'requested') {
            $fail('This request is not waiting for approval.');
        }
        if (isset(disb_approvals($id)[$role])) {
            $fail('Your role has already decided on this request.');
        }
        if ($action === 'approve' && $c['kind'] === 'reimbursement' && disb_attachment_count($id) < 1) {
            $fail('This reimbursement has no receipt attached yet. Ask the governor to attach it. You can still reject it.');
        }
        if ($action === 'reject' && mb_strlen($text) < 5) {
            $fail('Give the reason for rejecting (at least 5 characters).');
        }
        q('INSERT INTO disbursement_approvals (request_id, role, user_id, decision, remarks, decided_at) VALUES (?,?,?,?,?,?)',
            [$id, $role, $uid, $action === 'approve' ? 'approved' : 'rejected', $text ?: null, now()]);
        if ($action === 'reject') {
            q("UPDATE disbursement_requests SET status = 'rejected', rejected_reason = ?, rejected_by = ?, rejected_at = ? WHERE id = ?", [$text, $uid, now(), $id]);
        } else {
            refresh_full_route($id);
        }
        $pdo->commit();
        audit($uid, $action === 'approve' ? 'disbursement_approved' : 'disbursement_rejected', 'disbursement', $id, ['role' => $role, 'request' => $c['request_no'], 'remarks' => $text]);
        disb_notify($id, $action === 'approve' ? 'approved' : 'rejected', $uid, $text);
        flash('ok', $action === 'approve' ? 'Approved.' : 'Rejected. The governor can revise and resubmit.');
        redirect('disbursement', ['id' => $id]);
    }

    if ($action === 'conforme' || $action === 'decline') {
        $pdo->beginTransaction();
        $c = disb_load($id, true);
        if ($c['status'] !== 'approved') {
            $fail('This request is not waiting for your conforme.');
        }
        if ($action === 'decline') {
            if (mb_strlen($text) < 5) {
                $fail('Give the reason for declining (at least 5 characters).');
            }
            q("UPDATE disbursement_requests SET status = 'rejected', rejected_reason = ?, rejected_by = ?, rejected_at = ? WHERE id = ?", ['Treasurer declined: ' . $text, $uid, now(), $id]);
            $pdo->commit();
            audit($uid, 'conforme_declined', 'disbursement', $id, ['request' => $c['request_no'], 'reason' => $text]);
        disb_notify($id, 'declined', $uid, $text);
            flash('ok', 'Declined. The governor can revise and resubmit.');
            redirect('disbursement', ['id' => $id]);
        }
        $f = event_fund((int)$c['event_id'], $id);
        if ($c['amount_c'] > $f['for_conforme']) {
            $fail('The fund does not have enough money for this: ' . money(max(0, $f['for_conforme'])) . ' is free for this event (the rest is spent or held by requests already given conforme), and ' . money($c['amount_c']) . ' is requested.');
        }
        q("UPDATE disbursement_requests SET status = 'conforme', conforme_by = ?, conforme_at = ? WHERE id = ?", [$uid, now(), $id]);
        $pdo->commit();
        audit($uid, 'conforme_given', 'disbursement', $id, ['request' => $c['request_no'], 'amount' => $c['amount']]);
        disb_notify($id, 'conforme', $uid);
        flash('ok', 'Conforme given. The governor can now release the funds.');
        redirect('disbursement', ['id' => $id]);
    }

    if ($action === 'release') {
        $pdo->beginTransaction();
        $c = disb_load($id, true);
        if ($c['status'] !== 'conforme') {
            $fail('This request is not ready to release. It needs all approvals and the treasurer\'s conforme first.');
        }
        $f = event_fund((int)$c['event_id'], $id);
        if ($c['amount_c'] > $f['in_hand']) {
            $fail('The fund holds only ' . money(max(0, $f['in_hand'])) . ' for this event right now, so ' . money($c['amount_c']) . ' cannot be released.');
        }
        q("UPDATE disbursement_requests SET status = 'released', released_by = ?, released_at = ? WHERE id = ?", [$uid, now(), $id]);
        $pdo->commit();
        audit($uid, 'disbursement_released', 'disbursement', $id, ['request' => $c['request_no'], 'amount' => $c['amount'], 'payee' => $c['payee']]);
        disb_notify($id, 'released', $uid);
        flash('ok', 'Funds released. Attach the receipts and submit the liquidation after spending.');
        redirect('disbursement', ['id' => $id]);
    }

    if ($action === 'liquidate') {
        if (liq_ready()) {
            $fail('The Secretary or Vice Governor prepares the liquidation report now. Ask them to list the expenses and submit it for audit.');
        }
        $pdo->beginTransaction();
        $c = disb_load($id, true);
        if ($c['status'] !== 'released') {
            $fail('Only released funds can be liquidated.');
        }
        if (disb_attachment_count($id) < 1) {
            $fail('Attach at least one receipt before submitting the liquidation.');
        }
        $actual = $c['kind'] === 'reimbursement' ? $c['amount_c'] : cents((string)($_POST['actual'] ?? ''));
        if ($actual === null || $actual > $c['amount_c']) {
            $fail('Enter the amount actually spent. It cannot be more than the ' . money($c['amount_c']) . ' released. If more is needed, file a new request.');
        }
        if ($actual < $c['amount_c'] && mb_strlen($text) < 5) {
            $fail('Explain the difference (at least 5 characters) and return the unspent cash to the treasurer.');
        }
        q("UPDATE disbursement_requests SET status = 'liquidated', liquidated_amount = ?, liquidated_by = ?, liquidated_at = ?, liquidation_note = ? WHERE id = ?",
            [db_amt($actual), $uid, now(), $text ?: null, $id]);
        $pdo->commit();
        audit($uid, 'liquidation_submitted', 'disbursement', $id, ['request' => $c['request_no'], 'released' => $c['amount'], 'spent' => db_amt($actual), 'unspent' => db_amt($c['amount_c'] - $actual)]);
        flash('ok', $actual < $c['amount_c'] ? 'Liquidation submitted. Please return ' . money($c['amount_c'] - $actual) . ' to the treasurer.' : 'Liquidation submitted.');
        redirect('disbursement', ['id' => $id]);
    }

    if ($action === 'liq_add') {
        $pdo->beginTransaction();
        $c = disb_load($id, true);
        $rep = liq_report($id, true);
        if (!liq_editable($rep, $c)) {
            $fail('This liquidation cannot be changed now.');
        }
        $date = trim((string)($_POST['item_date'] ?? ''));
        $desc = mb_substr(norm_text((string)($_POST['description'] ?? '')), 0, 160);
        $store = mb_substr(norm_text((string)($_POST['store_name'] ?? '')), 0, 120);
        $inv = mb_substr(norm_text((string)($_POST['invoice_no'] ?? '')), 0, 40);
        $amt = cents((string)($_POST['amount'] ?? ''));
        $amt2 = cents((string)($_POST['amount2'] ?? ''));
        $noReceipt = !empty($_POST['no_receipt']);
        if (!valid_date($date) || $date > date('Y-m-d')) {
            $fail('Enter the date of purchase. It cannot be in the future.');
        }
        if (mb_strlen($store) < 2) {
            $fail('Enter the store name.');
        }
        if ($inv === '' && !$noReceipt) {
            $fail('Enter the receipt or invoice number, or tick "No receipt available".');
        }
        if ($inv !== '') {
            $used = q('SELECT dr.request_no FROM liquidation_items li JOIN liquidation_reports lr ON lr.id = li.report_id JOIN disbursement_requests dr ON dr.id = lr.request_id
                       WHERE lr.request_id <> ? AND LOWER(li.store_name) = LOWER(?) AND LOWER(li.invoice_no) = LOWER(?) LIMIT 1', [$id, $store, $inv])->fetch();
            if ($used) {
                $fail('Invoice ' . $inv . ' from ' . $store . ' was already used in request ' . $used['request_no'] . '. Check the number.');
            }
        }
        if (mb_strlen($desc) < 3) {
            $fail('Describe what was bought (at least 3 characters).');
        }
        if ($amt === null || $amt < 1) {
            $fail('Enter the amount of this expense.');
        }
        if ($amt !== $amt2) {
            $fail('The two amounts do not match. Type the same amount twice.');
        }
        $have = $rep ? liq_items_total_c((int)$rep['id']) : 0;
        if ($have + $amt > $c['amount_c']) {
            $fail('This would make the report ' . money($have + $amt) . ', more than the ' . money($c['amount_c']) . ' released. If more was spent, the Governor must file a new request.');
        }
        if ($rep && q('SELECT 1 FROM liquidation_items WHERE report_id = ? AND item_date = ? AND amount = ? AND LOWER(description) = LOWER(?)', [$rep['id'], $date, db_amt($amt), $desc])->fetch()) {
            $fail('This exact line is already in the report (same date, description and amount).');
        }
        $aid = null;
        if (!$noReceipt) {
            try {
                $aid = save_attachment($id, $_FILES['file'] ?? null, $uid);
            } catch (RuntimeException $e) {
                $fail($e->getMessage() . ' Attach the receipt, or tick "No receipt available" and explain in the description.');
            }
        }
        if (!$rep) {
            q("INSERT INTO liquidation_reports (request_id, status, prepared_by, created_at) VALUES (?, 'draft', ?, ?)", [$id, $uid, now()]);
            $rep = ['id' => (int)db()->lastInsertId()];
        }
        q('INSERT INTO liquidation_items (report_id, item_date, store_name, invoice_no, description, amount, attachment_id, created_at) VALUES (?,?,?,?,?,?,?,?)', [$rep['id'], $date, $store, $inv !== '' ? $inv : null, $desc, db_amt($amt), $aid, now()]);
        $pdo->commit();
        audit($uid, 'liquidation_item_added', 'disbursement', $id, ['request' => $c['request_no'], 'item' => $desc, 'store' => $store, 'invoice' => $inv, 'amount' => db_amt($amt), 'receipt' => $aid ? 'yes' : 'none']);
        flash('ok', 'Expense added.');
        redirect('disbursement', ['id' => $id]);
    }

    if ($action === 'liq_remove') {
        $pdo->beginTransaction();
        $c = disb_load($id, true);
        $rep = liq_report($id, true);
        if (!liq_editable($rep, $c)) {
            $fail('This liquidation cannot be changed now.');
        }
        $it = $rep ? q('SELECT * FROM liquidation_items WHERE id = ? AND report_id = ?', [(int)($_POST['item'] ?? 0), $rep['id']])->fetch() : null;
        if (!$it) {
            $fail('That line was not found.');
        }
        q('DELETE FROM liquidation_items WHERE id = ?', [$it['id']]);
        $att = $it['attachment_id'] ? q("SELECT * FROM attachments WHERE id = ? AND owner_type = 'disbursement' AND owner_id = ?", [$it['attachment_id'], $id])->fetch() : null;
        if ($att) {
            q('DELETE FROM attachments WHERE id = ?', [$att['id']]);
        }
        $pdo->commit();
        if ($att) {
            delete_attachment_file($att['file_path']);
        }
        audit($uid, 'liquidation_item_removed', 'disbursement', $id, ['request' => $c['request_no'], 'item' => $it['description'], 'amount' => $it['amount']]);
        flash('ok', 'Line removed.');
        redirect('disbursement', ['id' => $id]);
    }

    if ($action === 'liq_submit') {
        $pdo->beginTransaction();
        $c = disb_load($id, true);
        $rep = liq_report($id, true);
        if (!liq_editable($rep, $c) || !$rep) {
            $fail('There is nothing to submit. Add the expenses first.');
        }
        $total = liq_items_total_c((int)$rep['id']);
        if ($total < 1) {
            $fail('Add at least one expense line before submitting.');
        }
        if ($total > $c['amount_c']) {
            $fail('The report total is more than the released amount.');
        }
        if ($c['kind'] === 'reimbursement' && $total !== $c['amount_c']) {
            $fail('A reimbursement must be liquidated for the full ' . money($c['amount_c']) . '. The lines add up to ' . money($total) . '.');
        }
        if ($total < $c['amount_c'] && mb_strlen($text) < 5) {
            $fail('Explain the difference (at least 5 characters). ' . money($c['amount_c'] - $total) . ' is unspent and must be returned to the treasurer.');
        }
        $revision = (int)$rep['revision'] + ($rep['status'] === 'returned' ? 1 : 0);
        q("UPDATE liquidation_reports SET status = 'submitted', revision = ?, total = ?, note = ?, submitted_at = ?, prepared_by = ?, audited_by = NULL, audited_at = NULL WHERE id = ?",
            [$revision, db_amt($total), $text ?: null, now(), $uid, $rep['id']]);
        q("UPDATE disbursement_requests SET status = 'liquidated', liquidated_amount = ?, liquidated_by = ?, liquidated_at = ?, liquidation_note = ? WHERE id = ?",
            [db_amt($total), $uid, now(), $text ?: null, $id]);
        $pdo->commit();
        audit($uid, 'liquidation_submitted', 'disbursement', $id, ['request' => $c['request_no'], 'released' => $c['amount'], 'spent' => db_amt($total), 'unspent' => db_amt($c['amount_c'] - $total), 'revision' => $revision]);
        disb_notify($id, 'liq_submitted', $uid);
        flash('ok', 'Liquidation report submitted to the auditor.' . ($total < $c['amount_c'] ? ' Please return ' . money($c['amount_c'] - $total) . ' to the treasurer.' : ''));
        redirect('disbursement', ['id' => $id]);
    }

    if ($action === 'liq_approve' || $action === 'liq_return') {
        $pdo->beginTransaction();
        $c = disb_load($id, true);
        $rep = liq_report($id, true);
        if (!$rep || $rep['status'] !== 'submitted' || $c['status'] !== 'liquidated') {
            $fail('There is no submitted report waiting for audit.');
        }
        if ($action === 'liq_return' && mb_strlen($text) < 5) {
            $fail('Write what must be corrected (at least 5 characters).');
        }
        if ($action === 'liq_approve') {
            q("UPDATE liquidation_reports SET status = 'approved', audited_by = ?, audited_at = ?, audit_remarks = ? WHERE id = ?", [$uid, now(), $text ?: null, $rep['id']]);
        } else {
            q("UPDATE liquidation_reports SET status = 'returned', audited_by = ?, audited_at = ?, audit_remarks = ? WHERE id = ?", [$uid, now(), $text, $rep['id']]);
            q("UPDATE disbursement_requests SET status = 'released', liquidated_amount = NULL, liquidated_by = NULL, liquidated_at = NULL, liquidation_note = NULL WHERE id = ?", [$id]);
        }
        $pdo->commit();
        audit($uid, $action === 'liq_approve' ? 'liquidation_approved' : 'liquidation_returned', 'disbursement', $id, ['request' => $c['request_no'], 'total' => $rep['total'], 'remarks' => $text]);
        disb_notify($id, $action === 'liq_approve' ? 'liq_approved' : 'liq_returned', $uid, $text);
        flash('ok', $action === 'liq_approve' ? 'Liquidation approved.' : 'Returned to the Secretary for correction.');
        redirect('disbursement', ['id' => $id]);
    }

    if ($action === 'confirm_return') {
        $pdo->beginTransaction();
        $c = disb_load($id, true);
        if (unspent_c($c) < 1 || $c['returned_at'] !== null) {
            $fail('There is no unspent cash waiting to be confirmed.');
        }
        if (liq_ready() && ($rep = liq_report($id)) && $rep['status'] !== 'approved') {
            $fail('The auditor has not approved this liquidation yet. Confirm the returned cash after the audit.');
        }
        q('UPDATE disbursement_requests SET returned_at = ? WHERE id = ?', [now(), $id]);
        $pdo->commit();
        audit($uid, 'unspent_cash_returned', 'disbursement', $id, ['request' => $c['request_no'], 'amount' => db_amt(unspent_c($c))]);
        disb_notify($id, 'cash_returned', $uid);
        flash('ok', 'Return confirmed. The unspent amount is back in the fund.');
        redirect('disbursement', ['id' => $id]);
    }

    if ($action === 'withdraw') {
        $pdo->beginTransaction();
        $c = disb_load($id, true);
        if (!in_array($c['status'], ['requested', 'approved', 'conforme'], true)) {
            $fail('Only a request that has not been released can be withdrawn.');
        }
        q("UPDATE disbursement_requests SET status = 'rejected', rejected_reason = ?, rejected_by = ?, rejected_at = ? WHERE id = ?", ['Withdrawn by the governor' . ($text ? ': ' . $text : ''), $uid, now(), $id]);
        $pdo->commit();
        audit($uid, 'disbursement_withdrawn', 'disbursement', $id, ['request' => $c['request_no'], 'note' => $text]);
        disb_notify($id, 'withdrawn', $uid);
        flash('ok', 'Request withdrawn.');
        redirect('disbursement', ['id' => $id]);
    }

    if ($action === 'attach') {
        if (!in_array($r['status'], ['requested', 'approved', 'conforme', 'released'], true)) {
            $fail('Files can no longer be added to this request.');
        }
        try {
            $aid = save_attachment($id, $_FILES['file'] ?? null, $uid);
        } catch (RuntimeException $e) {
            $fail($e->getMessage());
        }
        audit($uid, 'attachment_added', 'disbursement', $id, ['request' => $r['request_no'], 'attachment' => $aid]);
        $pdo->beginTransaction();
        auto_approve_governor($id);
        $pdo->commit();
        disb_notify($id, 'attached', $uid);
        flash('ok', 'File added.');
        redirect('disbursement', ['id' => $id]);
    }

    if ($action === 'remove_att') {
        $a = q("SELECT * FROM attachments WHERE id = ? AND owner_type = 'disbursement' AND owner_id = ?", [(int)($_POST['att'] ?? 0), $id])->fetch();
        if (!$a) {
            $fail('File not found.');
        }
        if (!in_array($r['status'], ['requested', 'rejected'], true)) {
            $fail('Files cannot be removed once the request is approved. They are part of the record.');
        }
        q('DELETE FROM attachments WHERE id = ?', [$a['id']]);
        delete_attachment_file($a['file_path']);
        audit($uid, 'attachment_removed', 'disbursement', $id, ['request' => $r['request_no'], 'file' => $a['original_name']]);
        flash('ok', 'File removed.');
        redirect('disbursement', ['id' => $id]);
    }

    if ($action === 'flag') {
        if (mb_strlen($text) < 5) {
            $fail('Write what looks wrong (at least 5 characters).');
        }
        q('UPDATE disbursement_requests SET flagged_at = ?, flagged_by = ?, flag_note = ? WHERE id = ?', [now(), $uid, $text, $id]);
        audit($uid, 'disbursement_flagged', 'disbursement', $id, ['request' => $r['request_no'], 'note' => $text]);
        disb_notify($id, 'flagged', $uid, $text);
        flash('ok', 'Flag added. The chair and treasurer will see it.');
        redirect('disbursement', ['id' => $id]);
    }

    if ($action === 'unflag') {
        q('UPDATE disbursement_requests SET flagged_at = NULL, flagged_by = NULL, flag_note = NULL WHERE id = ?', [$id]);
        audit($uid, 'disbursement_unflagged', 'disbursement', $id, ['request' => $r['request_no'], 'previous' => $r['flag_note'], 'note' => $text]);
        flash('ok', 'Flag cleared.');
        redirect('disbursement', ['id' => $id]);
    }
}

$ap = disb_approvals($id);
$atts = disb_attachments($id);
$fund = event_fund((int)$r['event_id']);
$planned = q('SELECT ROUND(planned_amount * 100) AS c FROM budgets WHERE event_id = ? AND category = ?', [$r['event_id'], $r['category']])->fetch();
$catSpent = (int)q("SELECT COALESCE(ROUND(SUM(CASE WHEN dr.status IN ('released','liquidated') THEN " . spent_expr('dr') . " ELSE dr.amount END) * 100), 0) AS c
   FROM disbursement_requests dr WHERE dr.event_id = ? AND dr.category = ? AND dr.status IN ('approved','conforme','released','liquidated') AND dr.id <> ?", [$r['event_id'], $r['category'], $id])->fetch()['c'];
$overBudget = $planned && in_array($r['status'], ['requested', 'approved', 'conforme'], true) && $catSpent + $r['amount_c'] > (int)$planned['c']
    ? $catSpent + $r['amount_c'] - (int)$planned['c'] : 0;
$who = [];
foreach (['conforme_by' => 'conforme_name', 'released_by' => 'released_name', 'liquidated_by' => 'liquidated_name', 'rejected_by' => 'rejected_name', 'flagged_by' => 'flagged_name'] as $col => $alias) {
    $who[$alias] = $r[$col] ? (q('SELECT full_name FROM users WHERE id = ?', [$r[$col]])->fetch()['full_name'] ?? '') : '';
}
$myDecided = isset($ap[$role]);
$canDecide = in_array($role, APPROVER_ROLES, true) && $r['route'] === 'full' && $r['status'] === 'requested' && !$myDecided;
notif_seen((int)$me['id'], 'disbursement', $id);
$liq = liq_ready() ? liq_report($id) : null;
$liqItems = $liq ? liq_items((int)$liq['id']) : [];
$liqName = ['prepared' => '', 'audited' => ''];
if ($liq) {
    $liqName['prepared'] = (string)(q('SELECT full_name FROM users WHERE id = ?', [$liq['prepared_by']])->fetch()['full_name'] ?? '');
    $liqName['audited'] = $liq['audited_by'] ? (string)(q('SELECT full_name FROM users WHERE id = ?', [$liq['audited_by']])->fetch()['full_name'] ?? '') : '';
}
render('disbursement', compact('me', 'r', 'ap', 'atts', 'fund', 'overBudget', 'who', 'canDecide', 'myDecided', 'liq', 'liqItems', 'liqName'), 'Request ' . $r['request_no']);
