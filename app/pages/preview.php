<?php
// Program chair / admin: view the portal as the Class President or Class Treasurer of a section (read-only).
$me = require_login();
$real = $me['real_role'] ?? $me['role'];
if (!in_array($real, PREVIEWERS, true)) {
    http_response_code(403);
    render('error', ['code' => 403, 'message' => 'Only the program chair can use the preview.'], 'Not allowed');
    exit;
}
$term = current_term();
$sections = q("SELECT DISTINCT section FROM enrollments WHERE term_id = ? AND status = 'enrolled' ORDER BY section", [$term['id']])->fetchAll(PDO::FETCH_COLUMN);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_POST['action'] ?? '') === 'stop') {
        unset($_SESSION['preview']);
        audit((int)$me['id'], 'preview_stopped', 'user', $me['id']);
        flash('ok', 'Preview ended. You are back as ' . role_label($real) . '.');
        redirect('home');
    }
    $role = (string)($_POST['role'] ?? '');
    $sec = (string)($_POST['section'] ?? '');
    if (!isset(PREVIEW_ROLES[$role]) || !in_array($sec, $sections, true)) {
        flash('error', 'Choose a role and a section.');
        redirect('preview');
    }
    $_SESSION['preview'] = ['role' => $role, 'section' => $sec];
    audit((int)$me['id'], 'preview_started', 'user', $me['id'], ['role' => $role, 'section' => $sec]);
    redirect($role === 'class_officer' ? 'attendance' : 'collect');
}
$holders = [];
if (phase6_ready()) {
    foreach (q("SELECT p.position, p.section, CONCAT(s.firstname, ' ', s.lastname) AS name FROM positions p JOIN students s ON s.id = p.student_id
                WHERE p.term_id = ? AND p.position IN ('class_officer','class_treasurer')", [$term['id']])->fetchAll() as $h) {
        $holders[$h['section']][$h['position']] = $h['name'];
    }
}
render('preview', ['sections' => $sections, 'holders' => $holders, 'cur' => $_SESSION['preview'] ?? null, 'real' => $real], 'View as class officer');
