<?php
// The group photo of an activity attendance: the class president uploads it while the sheet is open; staff and the president view it.
$me = require_role(['class_officer', 'chair', 'admin', 'auditor', 'org_adviser']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $json = str_contains((string)($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
    $fail = static function (string $msg, int $sid = 0, array $why = []) use ($json, $me): never {
        audit((int)$me['id'], 'attendance_photo_failed', 'attendance', $sid ?: null, ['error' => $msg] + $why);
        if ($json) {
            header('Content-Type: application/json');
            echo json_encode(['ok' => false, 'error' => $msg]);
            exit;
        }
        flash('error', $msg);
        redirect($sid ? 'att_sheet' : 'attendance', $sid ? ['id' => $sid] : []);
    };
    if (empty($_POST) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {   // larger than the server accepts
        $fail('The photo is too large for the server. Try again; the portal will shrink it first.', 0, ['bytes' => (int)$_SERVER['CONTENT_LENGTH']]);
    }
    csrf_check();
    $sid = (int)($_POST['sheet'] ?? 0);
    $s = att_sheet_load($sid);
    if (!$s || !(int)$s['activity_id'] || !att_can_mark($s, $me)) {
        $fail('This attendance is closed or not yours.', $sid);
    }
    $f = $_FILES['photo'] ?? null;
    try {
        $name = save_group_photo($sid, $f);
    } catch (RuntimeException $e) {
        $fail($e->getMessage(), $sid, ['upload_error' => $f['error'] ?? null, 'bytes' => $f['size'] ?? null, 'type' => $f['type'] ?? null]);
    }
    $old = $s['photo_path'];
    q('UPDATE attendance_sheets SET photo_path = ?, photo_at = ? WHERE id = ?', [$name, now(), $sid]);
    if ($old && preg_match('/^g\d+_[a-f0-9]{16}\.jpg$/', $old)) {
        @unlink(att_photo_dir() . '/' . $old);
    }
    audit((int)$me['id'], $old ? 'attendance_photo_replaced' : 'attendance_photo_added', 'attendance', $sid, ['section' => $s['section'], 'activity' => $s['act_name']]);
    if ($json) {
        header('Content-Type: application/json');
        echo json_encode(['ok' => true]);
        exit;
    }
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
