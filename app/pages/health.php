<?php
$me = require_role(['admin']);
$term = current_term();
$tid = (int)$term['id'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_POST['action'] ?? '') === 'backup_done') {
        q("INSERT INTO settings (key_name, value) VALUES ('last_backup', ?) ON DUPLICATE KEY UPDATE value = VALUES(value)", [date('Y-m-d H:i:s')]);
        audit((int)$me['id'], 'backup_confirmed', 'database', null, null);
        flash('ok', 'Noted. Thank you.');
    }
    redirect('health');
}
$checks = [];
$add = static function (string $group, string $label, string $state, string $how = '') use (&$checks) {
    $checks[$group][] = ['label' => $label, 'state' => $state, 'how' => $how];      // ok | warn | bad
};
// --- Server
$add('Server', 'PHP 8.1 or newer (this server: ' . PHP_VERSION . ')', version_compare(PHP_VERSION, '8.1.0', '>=') ? 'ok' : 'bad', 'In Hostinger hPanel, Advanced > PHP Configuration, choose PHP 8.2 or newer.');
foreach (['pdo_mysql' => 'Database driver', 'mbstring' => 'Text handling (special characters)', 'zip' => 'Reading .xlsx class lists', 'gd' => 'Photo resizing', 'fileinfo' => 'Photo type check'] as $ext => $what) {
    $add('Server', $what . ' (' . $ext . ')', extension_loaded($ext) ? 'ok' : ($ext === 'gd' ? 'warn' : 'bad'), 'Enable the "' . $ext . '" extension in PHP Configuration.');
}
$add('Server', 'The site runs over HTTPS', is_https() ? 'ok' : 'bad', 'Turn on the free SSL certificate in hPanel and force HTTPS.');
$add('Server', 'Error details are hidden from visitors', cfg('app', 'debug') ? 'bad' : 'ok', "In app/config.php set 'debug' => false.");
$add('Server', 'One-time setup file removed (install.php)', is_file(APP_ROOT . '/../public/install.php') || is_file($_SERVER['DOCUMENT_ROOT'] . '/install.php') ? 'bad' : 'ok', 'Delete install.php from the server. Only the administrator setup used it.');
$doc = realpath((string)($_SERVER['DOCUMENT_ROOT'] ?? '')) ?: '';
$storage = realpath(STORAGE_ROOT) ?: STORAGE_ROOT;
$add('Server', 'Private storage is outside the public web folder', $doc !== '' && str_starts_with($storage, $doc . DIRECTORY_SEPARATOR) ? 'warn' : 'ok', 'It is blocked by an .htaccess file either way. Best practice: put the storage and app folders next to, not inside, public_html.');
$add('Server', 'Storage folder is writable (photos, receipts)', is_dir(STORAGE_ROOT) && is_writable(STORAGE_ROOT) ? 'ok' : 'bad', 'Set the storage folder permission to 755 (or 775).');
// --- Database
$pend = pending_steps();
$add('Database', 'Database is up to date', $pend ? 'bad' : 'ok', 'Open System upgrade and press Apply the update.');
$last = setting('last_backup', '');
$days = $last !== '' ? (int)floor((time() - strtotime($last)) / 86400) : null;
$add('Database', $last === '' ? 'No backup recorded yet' : 'Last backup: ' . $last . ' (' . $days . ' day(s) ago)', $days === null ? 'bad' : ($days > 7 ? 'warn' : 'ok'), 'Download a backup below, and keep it off the server (your own computer or drive).');
// --- People and setup
$adm = (int)q("SELECT COUNT(*) FROM users WHERE role = 'admin' AND is_active = 1")->fetchColumn();
$add('People', 'Administrator accounts: ' . $adm, $adm >= 2 ? 'ok' : 'warn', 'Have at least two active administrators so you are never locked out.');
$mustChange = (int)q("SELECT COUNT(*) FROM users WHERE must_change_password = 1 AND role <> 'student' AND is_active = 1")->fetchColumn();
$add('People', 'Staff still using a temporary password: ' . $mustChange, $mustChange ? 'warn' : 'ok', 'Ask them to sign in and choose their own password.');
$students = (int)q("SELECT COUNT(*) FROM enrollments WHERE term_id = ? AND status = 'enrolled'", [$tid])->fetchColumn();
$add('People', 'Students enrolled this term: ' . $students, $students ? 'ok' : 'bad', 'Upload the class list under Upload class list.');
$noLogin = (int)q("SELECT COUNT(*) FROM enrollments en WHERE en.term_id = ? AND en.status = 'enrolled' AND NOT EXISTS (SELECT 1 FROM users u WHERE u.student_id = en.student_id)", [$tid])->fetchColumn();
$add('People', 'Enrolled students without a login: ' . $noLogin, $noLogin ? 'warn' : 'ok', 'Open Students and create their logins.');
$noPhoto = (int)q("SELECT COUNT(*) FROM enrollments en JOIN students s ON s.id = en.student_id WHERE en.term_id = ? AND en.status = 'enrolled' AND s.photo_path IS NULL", [$tid])->fetchColumn();
$add('People', 'Students who have not uploaded a photo yet: ' . $noPhoto, 'ok', 'They are asked at first login. Nothing to do.');
if (phase6_ready()) {
    $have = array_column(q('SELECT position FROM positions WHERE term_id = ?', [$tid])->fetchAll(), 'position');
    $offs = ['governor' => 'Governor', 'vice_president' => 'Vice Governor', 'treasurer' => 'Treasurer', 'auditor' => 'Auditor'];
    if (liq_ready()) {
        $offs['secretary'] = 'Secretary (prepares liquidation reports)';
    }
    foreach ($offs as $k => $lbl) {
        $add('Officers', $lbl . ' assigned', in_array($k, $have, true) ? 'ok' : 'warn', 'Officer positions > search the student > Assign.');
    }
    $secs = array_column(q("SELECT DISTINCT section FROM enrollments WHERE term_id = ? AND status = 'enrolled' ORDER BY section", [$tid])->fetchAll(), 'section');
    $miss = [];
    foreach ($secs as $sec) {
        foreach (['class_officer' => 'President', 'class_treasurer' => 'Treasurer'] as $k => $lbl) {
            if (!q('SELECT 1 FROM positions WHERE term_id = ? AND position = ? AND section = ?', [$tid, $k, $sec])->fetch()) {
                $miss[] = $sec . ' ' . $lbl;
            }
        }
    }
    $add('Officers', 'Class officers missing: ' . ($miss ? count($miss) : 'none'), $miss ? 'warn' : 'ok', $miss ? implode(', ', array_slice($miss, 0, 12)) . (count($miss) > 12 ? ' …' : '') : '');
    $staff = [];
    foreach (['chair' => 'Program chair', 'org_adviser' => 'Org adviser'] as $role => $lbl) {
        $staff[$role] = (int)q("SELECT COUNT(*) FROM users WHERE role = ? AND is_active = 1", [$role])->fetchColumn();
        $add('Officers', $lbl . ' account', $staff[$role] ? 'ok' : 'bad', 'Create it under Users and roles. Approvals of ₱3,000 or more cannot finish without it.');
    }
}
$add('Settings', 'Auto sign-out after ' . setting('session_minutes', '30') . ' minutes of inactivity', 'ok');
$add('Settings', 'Approval limit: ₱' . number_format((int)setting('disbursement_threshold', '3000')), 'ok', 'Change it under Terms and settings.');
$counts = ['ok' => 0, 'warn' => 0, 'bad' => 0];
foreach ($checks as $g) {
    foreach ($g as $c0) {
        $counts[$c0['state']]++;
    }
}
render('health', compact('checks', 'counts', 'last'), 'Go-live check');
