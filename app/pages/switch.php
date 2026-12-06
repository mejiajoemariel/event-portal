<?php
$me = require_login();
post_only();
if (empty($me['hats'])) {
    redirect('home');
}
$_SESSION['hat'] = $me['role'] === 'student' ? 'officer' : 'student';
audit((int)$me['id'], 'hat_switched', 'user', $me['id'], ['to' => $_SESSION['hat']]);
redirect('home');
