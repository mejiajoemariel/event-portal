<?php
$me = require_role(['class_treasurer']);
post_only();
$id = (int)($_POST['batch'] ?? 0);
$eid = (int)($_POST['enrollment'] ?? 0);
$on = ($_POST['on'] ?? '') === '1';
$fail = static function (string $msg) use ($id) {
    if (wants_json()) {
        json_out(['ok' => false, 'error' => $msg], 422);
    }
    flash('error', $msg);
    redirect('sheet', ['id' => $id]);
};
$b = batch_load($id);
if (!$b || !batch_can_work($b, $me)) {
    $fail('This sheet is no longer open.');
}
$rows = sheet_rows($b, $me);
$row = null;
foreach ($rows as $r) {
    if ((int)$r['eid'] === $eid) {
        $row = $r;
    }
}
if (!$row) {
    $fail('That student is not in this section.');
}
if ($on) {
    if ($row['state'] === 'own') {
        $fail('You cannot collect your own payment. Ask another officer to record it.');
    }
    if ($row['state'] === 'paid') {
        $fail('This student has nothing left to pay.');
    }
    if ($row['state'] === 'notdue') {
        $fail('This student is already paid up to this installment. Use "Other amount" to take an advance.');
    }
    q('INSERT IGNORE INTO collection_marks (batch_id, enrollment_id, marked_at) VALUES (?,?,?)', [$id, $eid, now()]);
} else {
    q('DELETE FROM collection_marks WHERE batch_id = ? AND enrollment_id = ?', [$id, $eid]);
}
$rows = sheet_rows($b, $me);
$tot = batch_totals($rows);
$state = '';
$amount = 0;
foreach ($rows as $r) {
    if ((int)$r['eid'] === $eid) {
        $state = $r['state'];
        $amount = $r['amount_c'];
    }
}
if (wants_json()) {
    json_out(['ok' => true, 'state' => $state, 'amount' => money($amount), 'count' => $tot['count'], 'total' => money($tot['total'])]);
}
redirect('sheet', ['id' => $id]);
