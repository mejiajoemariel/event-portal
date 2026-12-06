<?php
declare(strict_types=1);
// One-time setup. Delete this file from the server after the administrator account is created.
$appDir = is_dir(__DIR__ . '/../app') ? __DIR__ . '/../app' : __DIR__ . '/app';
require $appDir . '/bootstrap.php';

$state = 'form';
$errors = [];
$username = '';
$full_name = '';
$admins = 0;
try {
    $admins = (int)q("SELECT COUNT(*) c FROM users WHERE role = 'admin'")->fetch()['c'];
} catch (Throwable $e) {
    $state = 'noschema';
}
if ($state === 'form' && $admins > 0) {
    $state = 'exists';
}

if ($state === 'form' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $username = trim((string)($_POST['username'] ?? ''));
    $full_name = trim((string)($_POST['full_name'] ?? ''));
    $pw = (string)($_POST['new'] ?? '');
    if (!preg_match('/^[A-Za-z0-9._-]{3,40}$/', $username)) {
        $errors[] = 'Username: 3 to 40 letters, numbers, dots, dashes, or underscores.';
    }
    if ($full_name === '' || mb_strlen($full_name) > 120) {
        $errors[] = 'Enter your full name.';
    }
    if (mb_strlen($pw) < 10) {
        $errors[] = 'The password must have at least 10 characters.';
    }
    if ($pw !== (string)($_POST['confirm'] ?? '')) {
        $errors[] = 'The two passwords do not match.';
    }
    if (!$errors) {
        q("INSERT INTO users (username, password_hash, full_name, role, must_change_password) VALUES (?,?,?,'admin',0)",
            [$username, password_hash($pw, PASSWORD_DEFAULT), $full_name]);
        audit((int)db()->lastInsertId(), 'install', 'user', db()->lastInsertId(), ['note' => 'first administrator created']);
        $state = 'done';
    }
}
render('install', compact('state', 'errors', 'username', 'full_name'), 'Setup');
