<?php
$me = require_role(['class_officer']);
post_only();
$sid = (int)($_POST['sheet'] ?? 0);
$eid = (int)($_POST['enrollment'] ?? 0);
$st = (string)($_POST['status'] ?? '');
$note = mb_substr(norm_text((string)($_POST['note'] ?? '')), 0, 160);
$fail = static function (string $m) use ($sid) {
    if (wants_json()) {
        json_out(['ok' => false, 'error' => $m], 422);
    }
    flash('error', $m);
    redirect('att_sheet', ['id' => $sid]);
};
$s = att_sheet_load($sid);
if (!$s || !att_can_mark($s, $me)) {
    $fail('This attendance sheet is closed or not yours.');
}
if (!isset(ATT_STATUS[$st])) {
    $fail('Choose Present, Late, Excused or Absent.');
}
if ($st === 'excused' && mb_strlen($note) < 3) {
    $fail('Excused needs a reason (at least 3 characters), for example "sick" or "official business".');
}
$ok = q("SELECT 1 FROM enrollments WHERE id = ? AND term_id = ? AND section = ? AND status = 'enrolled'", [$eid, $s['term_id'], $s['section']])->fetch();
if (!$ok) {
    $fail('That student is not enrolled in this section.');
}
q('INSERT INTO attendance_marks (sheet_id, enrollment_id, status, note, marked_by, marked_at) VALUES (?,?,?,?,?,?)
   ON DUPLICATE KEY UPDATE status = VALUES(status), note = VALUES(note), marked_by = VALUES(marked_by), marked_at = VALUES(marked_at)',
    [$sid, $eid, $st, $st === 'excused' ? $note : null, $me['id'], now()]);
$c = att_counts(att_roster($s));
if (wants_json()) {
    json_out(['ok' => true, 'status' => $st, 'label' => ATT_STATUS[$st][0], 'counts' => $c]);
}
redirect('att_sheet', ['id' => $sid]);
