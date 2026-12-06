<?php
$me = require_login();
$sid = (int)($_GET['id'] ?? 0);
$s = q('SELECT id, photo_path FROM students WHERE id = ?', [$sid])->fetch();
$allowed = false;
if ($me['base_role'] === 'student' && (int)$me['student_id'] === $sid) {
    $allowed = true;                                    // always your own photo, whatever hat you wear
} elseif (in_array($me['role'], ['admin', 'treasurer', 'chair', 'auditor', 'org_adviser'], true)) {
    $allowed = true;
} elseif (in_array($me['role'], ['class_officer', 'class_treasurer'], true)) {            // a class president or adviser sees only their own section
    $allowed = (bool)q("SELECT 1 FROM enrollments WHERE student_id = ? AND term_id = ? AND section = ? AND status = 'enrolled'",
        [$sid, current_term()['id'], $me['section']])->fetch();
}
if (!$allowed) {
    http_response_code(403);
    exit('Not allowed.');
}
$name = $s['photo_path'] ?? '';
$path = photo_dir() . '/' . $name;
if (!$s || !photo_name_ok($name) || !is_file($path)) {
    http_response_code(404);
    exit('No photo.');
}
if (!empty($_GET['t'])) {                                  // thumbnail request; falls back to the full photo without an image library
    $th = photo_thumb($name);
    if ($th) {
        header('Content-Type: image/jpeg');
        header('Content-Length: ' . filesize($th));
        header('Cache-Control: private, max-age=86400');
        readfile($th);
        exit;
    }
}
header('Content-Type: ' . (str_ends_with($name, '.png') ? 'image/png' : 'image/jpeg'));
header('Content-Length: ' . filesize($path));
header('Cache-Control: private, max-age=3600');
readfile($path);
exit;
