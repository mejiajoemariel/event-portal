<?php
$me = require_login(false, true);
if ($me['base_role'] !== 'student') {
    redirect('home');
}
if (student_has_photo($me)) {
    redirect('home');
}
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (empty($_POST['consent'])) {
        $error = 'Please tick the box to confirm you agree.';
    } else {
        try {
            $name = save_uploaded_photo((int)$me['student_id'], $_FILES['photo'] ?? null);
            q('UPDATE students SET photo_path = ? WHERE id = ?', [$name, $me['student_id']]);
            audit((int)$me['id'], 'photo_uploaded', 'student', $me['student_id'], ['consent' => true]);
            flash('ok', 'Thank you. Your photo was saved.');
            redirect('home');
        } catch (RuntimeException $e) {
            $error = $e->getMessage();
        }
    }
}
render('photo', compact('me', 'error'), 'Your photo');
