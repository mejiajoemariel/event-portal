<?php
// Opened from the reset email: choose a new password (no sign-in needed). The link works once.
if (!email_ready()) {
    redirect('login');
}
$t = (string)($_GET['t'] ?? $_POST['t'] ?? '');
$tk = find_token($t, 'reset');
if (!$tk) {
    render('error', ['code' => 400, 'message' => 'This reset link is not valid, was already used, or has expired. Ask for a new one on the sign-in page.'], 'Link expired');
    exit;
}
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $new = (string)($_POST['new'] ?? '');
    $min = (int)cfg('security', 'min_password');
    if (mb_strlen($new) < $min) {
        $errors[] = "The new password must have at least $min characters.";
    }
    if (strcasecmp($new, $tk['username']) === 0) {
        $errors[] = 'The password cannot be the same as your username.';
    }
    if ($new !== (string)($_POST['confirm'] ?? '')) {
        $errors[] = 'The two passwords do not match.';
    }
    if (!$errors) {
        $pdo = db();
        $pdo->beginTransaction();
        $ok = q('UPDATE user_tokens SET used_at = ? WHERE id = ? AND used_at IS NULL', [now(), $tk['id']])->rowCount();
        if ($ok) {
            q('UPDATE users SET password_hash = ?, must_change_password = 0, failed_attempts = 0, locked_until = NULL WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $tk['user_id']]);
            q("UPDATE user_tokens SET used_at = ? WHERE user_id = ? AND purpose = 'reset' AND used_at IS NULL", [now(), $tk['user_id']]);
            audit((int)$tk['user_id'], 'password_reset_done', 'user', $tk['user_id']);
        }
        $pdo->commit();
        if ($ok) {
            $em = (string)q('SELECT email FROM users WHERE id = ?', [$tk['user_id']])->fetchColumn();
            send_mail($em, 'Your password was changed', "Hello {$tk['full_name']},\n\nThe password of your " . cfg('app', 'name') . " account ({$tk['username']}) was just changed using a reset link.\n\nIf this was not you, tell the administrator right away.");
            flash('ok', 'Your password was changed. Sign in with the new password.');
        }
        redirect('login');
    }
}
render('reset', ['t' => $t, 'tk' => $tk, 'errors' => $errors], 'Choose a new password');
