<?php
// Opened from the confirmation email (no sign-in needed).
if (!email_ready()) {
    redirect('login');
}
$tk = find_token((string)($_GET['t'] ?? ''), 'verify');
if (!$tk) {
    render('error', ['code' => 400, 'message' => 'This confirmation link is not valid or has expired. Sign in and send a new one from My email.'], 'Link expired');
    exit;
}
q('UPDATE users SET email = ?, email_verified_at = ? WHERE id = ?', [$tk['email'], now(), $tk['user_id']]);
q("UPDATE user_tokens SET used_at = ? WHERE user_id = ? AND purpose = 'verify' AND used_at IS NULL", [now(), $tk['user_id']]);
audit((int)$tk['user_id'], 'email_verified', 'user', $tk['user_id'], ['email' => mask_email((string)$tk['email'])]);
flash('ok', 'Your email ' . $tk['email'] . ' is confirmed. Password reset links will be sent there.');
redirect(current_user() ? 'myemail' : 'login');
