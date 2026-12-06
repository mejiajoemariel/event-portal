<?php
// "Mark everyone still unmarked as present": fills only blanks, never overwrites.
$me = require_role(['class_officer']);
post_only();
$sid = (int)($_POST['sheet'] ?? 0);
$s = att_sheet_load($sid);
if (!$s || !att_can_mark($s, $me)) {
    flash('error', 'This attendance sheet is closed or not yours.');
    redirect('attendance');
}
$n = q("INSERT INTO attendance_marks (sheet_id, enrollment_id, status, note, marked_by, marked_at)
        SELECT ?, en.id, 'present', NULL, ?, ? FROM enrollments en
        WHERE en.term_id = ? AND en.section = ? AND en.status = 'enrolled'
          AND NOT EXISTS (SELECT 1 FROM attendance_marks m WHERE m.sheet_id = ? AND m.enrollment_id = en.id)",
    [$sid, $me['id'], now(), $s['term_id'], $s['section'], $sid])->rowCount();
audit((int)$me['id'], 'attendance_bulk_present', 'attendance', $sid, ['filled' => $n]);
flash('ok', "$n unmarked student(s) set to Present. Anyone you marked already was left as is. Change any who were not there.");
redirect('att_sheet', ['id' => $sid]);
