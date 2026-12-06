<?php
// The group photo of an activity attendance: the class president uploads it while the sheet is open; staff and the president view it.
$me = require_role(['class_officer', 'chair', 'admin', 'auditor', 'org_adviser']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $sid = (int)($_POST['sheet'] ?? 0);
    $s = att_sheet_load($sid);
    if (!$s || !(int)$s['activity_id'] || !att_can_mark($s, $me)) {
        flash('error', 'This attendance is closed or not yours.');
        redirect($s ? 'att_sheet' : 'attendance', $s ? ['id' => $sid] : []);
    }
    try {
        $name = save_group_photo($sid, $_FILES['photo'] ?? null);
    } catch (RuntimeException $e) {
        flash('error', $e->getMessage());
        redirect('att_sheet', ['id' => $sid]);
    }
    $old = $s['photo_path'];
    q('UPDATE attendance_sheets SET photo_path = ?, photo_at = ? WHERE id = ?', [$name, now(), $sid]);
    if ($old && preg_match('/^g\d+_[a-f0-9]{16}\.jpg$/', $old)) {
        @unlink(att_photo_dir() . '/' . $old);
    }
    audit((int)$me['id'], $old ? 'attendance_photo_replaced' : 'attendance_photo_added', 'attendance', $sid, ['section' => $s['section'], 'activity' => $s['act_name']]);
    flash('ok', 'Group photo saved.');
    redirect('att_sheet', ['id' => $sid]);
}
$s = att_sheet_load((int)($_GET['id'] ?? 0));
$name = (string)($s['photo_path'] ?? '');
$path = att_photo_dir() . '/' . $name;
if (!$s || !att_can_view($s, $me) || !preg_match('/^g\d+_[a-f0-9]{16}\.jpg$/', $name) || !is_file($path)) {
    http_response_code(404);
    exit('No photo.');
}
header('Content-Type: image/jpeg');
header('Content-Length: ' . filesize($path));
header('Cache-Control: private, max-age=3600');
readfile($path);
exit;
