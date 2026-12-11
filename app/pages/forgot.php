<?php
// Anyone: ask for a password reset link by username / student number. The link goes to the account's confirmed email.
if (current_user()) {
    redirect('home');
}
$done = false;
$username = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && email_ready()) {
    csrf_check();
    $username = trim((string)($_POST['username'] ?? ''));
    $ip = substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
    $hourAgo = date('Y-m-d H:i:s', time() - 3600);
    $byIp = (int)q("SELECT COUNT(*) FROM user_tokens WHERE purpose = 'reset' AND ip = ? AND created_at > ?", [$ip, $hourAgo])->fetchColumn();
    $u = $username !== '' ? q('SELECT * FROM users WHERE username = ? AND is_active = 1', [$username])->fetch() : null;
    if ($u && $u['email'] && $u['email_verified_at'] && $byIp < RESET_PER_IP_HOUR) {
        $byUser = (int)q("SELECT COUNT(*) FROM user_tokens WHERE purpose = 'reset' AND user_id = ? AND created_at > ?", [$u['id'], $hourAgo])->fetchColumn();
        if ($byUser < RESET_PER_HOUR) {
            $t = make_token((int)$u['id'], 'reset', RESET_MINUTES);
            $link = site_url() . '/index.php?p=reset&t=' . $t;
            $sent = send_mail($u['email'], 'Reset your password', "Hello {$u['full_name']},\n\nSomeone (hopefully you) asked to reset the password of your " . cfg('app', 'name') . " account ({$u['username']}).\n\nOpen this link to choose a new password:\n\n$link\n\nThe link works once, for " . RESET_MINUTES . " minutes.\n\nIf you did not ask for this, ignore this email. Your password stays the same.");
            audit((int)$u['id'], 'password_reset_requested', 'user', $u['id'], ['email' => mask_email($u['email']), 'sent' => $sent]);
        } else {
            audit((int)$u['id'], 'password_reset_throttled', 'user', $u['id']);
        }
    } else {
        audit($u ? (int)$u['id'] : null, 'password_reset_no_email', 'user', $u['id'] ?? null, ['username' => mb_substr($username, 0, 40), 'ip_limit' => $byIp >= RESET_PER_IP_HOUR]);
    }
    $done = true;                                  // same answer either way, so nobody can test which accounts exist
}
render('forgot', ['done' => $done, 'username' => $username, 'ready' => email_ready()], 'Forgot password');
