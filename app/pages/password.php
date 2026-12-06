<?php
$u = require_login(true, true);
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $cur = (string)($_POST['current'] ?? '');
    $new = (string)($_POST['new'] ?? '');
    $conf = (string)($_POST['confirm'] ?? '');
    $min = (int)cfg('security', 'min_password');
    if (!password_verify($cur, $u['password_hash'])) {
        $errors[] = 'The current password is not correct.';
    }
    if (mb_strlen($new) < $min) {
        $errors[] = "The new password must have at least $min characters.";
    }
    if ($new === $cur) {
        $errors[] = 'The new password must be different from the current one.';
    }
    if (strcasecmp($new, $u['username']) === 0) {
        $errors[] = 'The password cannot be the same as your username.';
    }
    if ($new !== $conf) {
        $errors[] = 'The two new passwords do not match.';
    }
    if (!$errors) {
        q('UPDATE users SET password_hash = ?, must_change_password = 0 WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $u['id']]);
        session_regenerate_id(true);
        audit((int)$u['id'], 'password_changed', 'user', $u['id']);
        flash('ok', 'Your password was changed.');
        redirect('home');
    }
}
render('password', ['u' => $u, 'errors' => $errors, 'forced' => (bool)$u['must_change_password']], 'Change password');
