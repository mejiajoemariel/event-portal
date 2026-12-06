<?php
$me = require_role(['class_treasurer']);
post_only();
$id = (int)($_POST['batch'] ?? 0);
$eid = (int)($_POST['enrollment'] ?? 0);
$b = batch_load($id);
if (!$b || !batch_can_work($b, $me)) {
    flash('error', 'This sheet is no longer open.');
    redirect('collect');
}
$a1 = trim((string)($_POST['amount'] ?? ''));
$a2 = trim((string)($_POST['amount2'] ?? ''));
$row = null;
foreach (sheet_rows($b, $me) as $r) {
    if ((int)$r['eid'] === $eid) {
        $row = $r;
    }
}
if (!$row || in_array($row['state'], ['own', 'paid'], true)) {
    flash('error', 'You cannot take a payment from this student on this sheet.');
} elseif ($a1 === '' && $a2 === '') {
    q('UPDATE collection_marks SET other_amount = NULL WHERE batch_id = ? AND enrollment_id = ?', [$id, $eid]);
    flash('ok', 'Back to the regular amount.');
} else {
    $c = cents($a1);
    if ($a1 !== $a2) {
        flash('error', 'The two amounts you typed are different. Type the same amount twice.');
    } elseif ($c === null || $c < 100) {
        flash('error', 'Enter an amount of at least ₱1.');
    } elseif ($c > $row['bal_c']) {
        flash('error', 'That is more than the balance of ' . money($row['bal_c']) . '.');
    } else {
        q('INSERT INTO collection_marks (batch_id, enrollment_id, other_amount, marked_at) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE other_amount = VALUES(other_amount)',
            [$id, $eid, $c === $row['due_c'] ? null : db_amt($c), now()]);
        flash('ok', 'Amount set to ' . money($c) . ' and ticked.');
    }
}
redirect('sheet', ['id' => $id]);
