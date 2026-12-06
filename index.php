<?php
declare(strict_types=1);

// Finds the app folder whether it sits next to this folder (recommended) or inside it.
$appDir = is_dir(__DIR__ . '/../app') ? __DIR__ . '/../app' : __DIR__ . '/app';
require $appDir . '/bootstrap.php';

$page = (string)($_GET['p'] ?? 'home');
$pages = ['login', 'logout', 'home', 'password', 'users', 'audit', 'students', 'student', 'import', 'terms', 'template', 'events', 'event', 'fees', 'pay', 'account', 'payments', 'receipt', 'dashboard', 'unpaid', 'photo', 'photofile', 'mypayments', 'transparency', 'disbursements', 'dreq', 'disbursement', 'approvals', 'conforme', 'budgets', 'attachment', 'upgrade', 'positions', 'switch', 'collect', 'sheet', 'collect_mark', 'collect_amount', 'collect_review', 'collections', 'collection', 'reports', 'health', 'backup', 'privacy', 'attendance', 'att_sheet', 'att_mark', 'att_all', 'att_close', 'att_reopen', 'att_report', 'myattendance', 'liquidations', 'notifications', 'activity', 'att_activities', 'att_photo', 'att_dispute', 'att_disputes'];

if (!in_array($page, $pages, true)) {
    http_response_code(404);
    render('error', ['code' => 404, 'message' => 'This page does not exist.'], 'Not found');
    exit;
}
if (str_starts_with($page, 'att') || $page === 'attendance' || $page === 'myattendance') {
    if (!att_ready()) {
        $u = current_user();
        render('upgrade_needed', ['isAdmin' => $u && $u['role'] === 'admin'], 'System upgrade needed');
        exit;
    }
}
if ((str_starts_with($page, 'att') || in_array($page, ['attendance', 'myattendance', 'reports', 'notifications', 'home'], true)) && att_ready()) {
    att_autoopen();                                        // an activity's attendance opens at its start time ...
    att_autoclose();                                       // ... and closes by itself 20 minutes later
}
if (in_array($page, ['positions', 'switch', 'collect', 'sheet', 'collect_mark', 'collect_amount', 'collect_review', 'collections', 'collection'], true) && !phase6_ready()) {
    $u = current_user();
    render('upgrade_needed', ['isAdmin' => $u && $u['role'] === 'admin'], 'System upgrade needed');
    exit;
}
track_visit($page);
require APP_ROOT . '/pages/' . $page . '.php';
