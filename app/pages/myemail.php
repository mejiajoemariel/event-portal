<?php
// Every user: add or change the email used for password reset. The address counts only after the link sent to it is opened.
$me = require_login();
if (!email_ready()) {
    render('upgrade_needed', ['isAdmin' => $me['role'] === 'admin'], 'System upgrade needed');
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_POST['action'] ?? '') === 'remove') {
        q('UPDATE users SET email = NULL, email_verified_at = NULL WHERE id = ?', [$me['id']]);
        q("UPDATE user_tokens SET used_at = ? WHERE user_id = ? AND used_at IS NULL", [now(), $me['id']]);
        audit((int)$me['id'], 'email_removed', 'user', $me['id']);
        flash('ok', 'Your email was removed.');
        redirect('myemail');
    }
    $email = mb_strtolower(trim((string)($_POST['email'] ?? '')));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
        flash('error', 'Enter a valid email address, for example juan.delacruz@gmail.com.');
        redirect('myemail');
    }
    $recent = (int)q("SELECT COUNT(*) FROM user_tokens WHERE user_id = ? AND purpose = 'verify' AND created_at > ?", [$me['id'], date('Y-m-d H:i:s', time() - 3600)])->fetchColumn();
    if ($recent >= 5) {
        flash('error', 'Too many verification emails in the last hour. Try again later.');
        redirect('myemail');
    }
    $t = make_token((int)$me['id'], 'verify', VERIFY_HOURS * 60, $email);
    $link = site_url() . '/index.php?p=verify_email&t=' . $t;
    $sent = send_mail($email, 'Confirm your email', "Hello {$me['full_name']},\n\nOpen this link to confirm this email for your " . cfg('app', 'name') . " account ({$me['username']}):\n\n$link\n\nThe link works for " . VERIFY_HOURS . " hours. Password reset links will be sent to this address.\n\nIf you did not ask for this, ignore this email.");
    audit((int)$me['id'], 'email_verification_sent', 'user', $me['id'], ['email' => mask_email($email), 'sent' => $sent]);
    flash($sent ? 'ok' : 'error', $sent ? 'We sent a confirmation link to ' . $email . '. Open it to finish. Check the Spam folder too.' : 'The email could not be sent. Try again later or ask the administrator.');
    redirect('myemail');
}
$pending = q("SELECT email, created_at FROM user_tokens WHERE user_id = ? AND purpose = 'verify' AND used_at IS NULL AND expires_at > ? ORDER BY id DESC LIMIT 1", [$me['id'], now()])->fetch();
render('myemail', ['me' => $me, 'pending' => $pending], 'My email');
