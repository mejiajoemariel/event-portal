<?php
$me = require_role(['class_officer']);
post_only();
$sid = (int)($_POST['sheet'] ?? 0);
$pdo = db();
$pdo->beginTransaction();
$s = q('SELECT * FROM attendance_sheets WHERE id = ? FOR UPDATE', [$sid])->fetch();
$full = $s ? att_sheet_load($sid) : null;
$err = null;
if (!$full || !att_can_mark($full, $me)) {
    $err = 'This attendance sheet is already closed or not yours.';
} elseif ((int)$full['activity_id'] && !$full['photo_path']) {
    $err = 'Upload the group photo of the section first.';
} elseif (empty($_POST['confirm'])) {
    $err = 'Tick the box to confirm the attendance is correct.';
} else {
    $c = att_counts(att_roster($full));
    if ($c['unmarked'] > 0) {
        $err = $c['unmarked'] . ' student(s) are not marked yet. Mark everyone before closing.';
    } else {
        q("UPDATE attendance_sheets SET status = 'closed', closed_by = ?, closed_at = ?, auto_closed = 0 WHERE id = ?", [$me['id'], now(), $sid]);
        audit((int)$me['id'], 'attendance_closed', 'attendance', $sid, ['event' => att_title($full), 'section' => $full['section']] + array_diff_key($c, ['unmarked' => 1]));
    }
}
if ($err) {
    $pdo->rollBack();
    flash('error', $err);
} else {
    $pdo->commit();
    flash('ok', 'Attendance submitted. It is now the official record. Only the program chair can reopen it.');
}
redirect($err ? 'att_sheet' : 'attendance', $err ? ['id' => $sid] : []);
