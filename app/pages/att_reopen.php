<?php
$me = require_role(['chair', 'admin']);
post_only();
$sid = (int)($_POST['sheet'] ?? 0);
$reason = norm_text((string)($_POST['reason'] ?? ''));
$s = att_sheet_load($sid);
if (!$s || $s['status'] !== 'closed') {
    flash('error', 'That sheet is not closed.');
} elseif (mb_strlen($reason) < 5 || mb_strlen($reason) > 255) {
    flash('error', 'Give the reason for reopening (5 to 255 characters).');
} else {
    q("UPDATE attendance_sheets SET status = 'open', closed_by = NULL, closed_at = NULL, reopen_count = reopen_count + 1, reopen_reason = ? WHERE id = ?", [$reason, $sid]);
    audit((int)$me['id'], 'attendance_reopened', 'attendance', $sid, ['event' => $s['event_name'], 'section' => $s['section'], 'reason' => $reason]);
    flash('ok', 'Attendance reopened. The class officer can correct it and close it again.');
}
redirect('att_sheet', ['id' => $sid]);
