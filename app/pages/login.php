<?php
if (current_user()) {
    redirect('home');
}
$error = null;
$username = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $username = trim((string)($_POST['username'] ?? ''));
    $error = attempt_login($username, (string)($_POST['password'] ?? ''));
    if ($error === null) {
        redirect('home');
    }
}
render('login', ['error' => $error, 'username' => $username], 'Sign in');
