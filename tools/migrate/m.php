<?php
// One-time move of the portal from the old Hostinger plan to portal.jmtechnologies.net.
// Run from Hostinger cron (command line), never from the web:
//   php m.php cfg <db password>            new server: write app/config.php
//   php m.php exp <token> <passphrase>     old server: write an encrypted bundle of the database and storage/
//   php m.php imp <token> <passphrase>     new server: download the bundle and load it
//   php m.php chk                         new server: count rows and files
//   php m.php rm  <token>                  old server: delete the bundle
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { exit; }
const NEW_BASE = '/home/u660907110/domains/portal.jmtechnologies.net/public_html';
const OLD_BASE = '/home/u752367627/domains/close-lightpink-hummingbird-75.hostingersite.com';
const OLD_URL  = 'https://close-lightpink-hummingbird-75.hostingersite.com';
$mode = $argv[1] ?? '';
$tok = (string)($argv[2] ?? '');
$pass = (string)($argv[3] ?? '');
$okTok = static fn(string $t): bool => (bool)preg_match('/^[a-f0-9]{32}$/', $t);
$pdoFor = static function (string $base): PDO {
    $c = (require "$base/app/config.php")['db'];
    return new PDO("mysql:host={$c['host']};dbname={$c['name']};charset=utf8mb4", $c['user'], $c['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
};

if ($mode === 'cfg') {
    $f = NEW_BASE . '/app/config.php';
    if (is_file($f)) { echo "config.php already exists, left alone\n"; exit; }
    $s = (string)file_get_contents(NEW_BASE . '/app/config.sample.php');
    $s = str_replace(['DATABASE_NAME', 'DATABASE_USER', 'DATABASE_PASSWORD'], ['u660907110_portal', 'u660907110_portal', addslashes($tok)], $s);
    file_put_contents($f, $s);
    chmod($f, 0640);
    $pdoFor(NEW_BASE)->query('SELECT 1');
    echo "config.php written, database connection OK\n";
    exit;
}

if ($mode === 'exp' && $okTok($tok) && strlen($pass) >= 16) {
    $pdo = $pdoFor(OLD_BASE);
    $pdo->exec("SET time_zone = '+08:00'");
    $sql = "SET FOREIGN_KEY_CHECKS=0;\nSET time_zone='+08:00';\n";
    $tables = 0; $rows = 0;
    foreach ($pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_NUM) as [$t]) {
        $tables++;
        $create = $pdo->query("SHOW CREATE TABLE `$t`")->fetch(PDO::FETCH_NUM)[1];
        $sql .= "DROP TABLE IF EXISTS `$t`;\n" . str_replace("\n", ' ', $create) . ";\n";
        $batch = [];
        foreach ($pdo->query("SELECT * FROM `$t`", PDO::FETCH_NUM) as $r) {
            $rows++;
            $batch[] = '(' . implode(',', array_map(static fn($v) => $v === null ? 'NULL' : $pdo->quote((string)$v), $r)) . ')';
            if (count($batch) >= 200) { $sql .= "INSERT INTO `$t` VALUES " . implode(',', $batch) . ";\n"; $batch = []; }
        }
        if ($batch) { $sql .= "INSERT INTO `$t` VALUES " . implode(',', $batch) . ";\n"; }
    }
    $sql .= "SET FOREIGN_KEY_CHECKS=1;\n";
    $files = [];
    $root = OLD_BASE . '/storage';
    if (is_dir($root)) {
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)) as $f) {
            $rel = substr($f->getPathname(), strlen($root) + 1);
            if ($f->isFile() && !str_starts_with($rel, 'imports/') && basename($rel) !== '.htaccess') {
                $files[$rel] = base64_encode((string)file_get_contents($f->getPathname()));
            }
        }
    }
    $plain = gzencode(json_encode(['sql' => $sql, 'files' => $files]), 6);
    $iv = random_bytes(12); $salt = random_bytes(16);
    $key = hash_pbkdf2('sha256', $pass, $salt, 200000, 32, true);
    $enc = openssl_encrypt($plain, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
    file_put_contents(OLD_BASE . "/public_html/m_$tok.bin", 'PMIG1' . $salt . $iv . $tag . $enc);
    echo "Exported $tables tables, $rows rows, " . count($files) . " files\n";
    exit;
}

if ($mode === 'imp' && $okTok($tok) && strlen($pass) >= 16) {
    $raw = (string)file_get_contents(OLD_URL . "/m_$tok.bin");
    if (!str_starts_with($raw, 'PMIG1')) { echo "Bundle not found\n"; exit(1); }
    [$salt, $iv, $tag, $enc] = [substr($raw, 5, 16), substr($raw, 21, 12), substr($raw, 33, 16), substr($raw, 49)];
    $key = hash_pbkdf2('sha256', $pass, $salt, 200000, 32, true);
    $plain = openssl_decrypt($enc, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
    if ($plain === false) { echo "Wrong passphrase or damaged file\n"; exit(1); }
    $data = json_decode((string)gzdecode($plain), true);
    $pdo = $pdoFor(NEW_BASE);
    if ((int)$pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE()")->fetchColumn() > 0
        && ($argv[4] ?? '') !== 'force') { echo "New database is not empty, stopped\n"; exit(1); }
    $n = 0;
    foreach (explode(";\n", $data['sql']) as $stmt) {
        if (trim($stmt) !== '') { $pdo->exec($stmt); $n++; }
    }
    $f = 0;
    foreach ($data['files'] as $rel => $b64) {
        if (str_contains($rel, '..')) { continue; }
        $dest = NEW_BASE . "/storage/$rel";
        if (!is_dir(dirname($dest))) { mkdir(dirname($dest), 0750, true); }
        file_put_contents($dest, base64_decode($b64));
        $f++;
    }
    echo "Imported $n statements and $f files\n";
    exit;
}

if ($mode === 'when') {
    $pdo = $pdoFor($tok === 'old' ? OLD_BASE : NEW_BASE);
    $pdo->exec("SET time_zone = '+08:00'");
    echo $pdo->query("SELECT CONCAT('now=', NOW(), ' last_activity=', (SELECT MAX(created_at) FROM audit_log), ' audit_rows=', (SELECT COUNT(*) FROM audit_log), ' payments=', (SELECT COUNT(*) FROM payments), ' last_payment=', (SELECT MAX(paid_at) FROM payments))")->fetchColumn() . "\n";
    exit;
}

if ($mode === 'acts') {
    $pdo = $pdoFor(NEW_BASE);
    foreach ($pdo->query("SELECT a.id, a.name, a.starts_at, a.venue, ev.id AS eid, ev.name AS ev, ev.status, ev.term_id, t.is_current,
                                 (SELECT COUNT(*) FROM attendance_sheets s WHERE s.activity_id = a.id) AS sheets
                          FROM event_activities a JOIN events ev ON ev.id = a.event_id LEFT JOIN terms t ON t.id = ev.term_id ORDER BY a.id") as $r) {
        echo json_encode($r), "\n";
    }
    foreach ($pdo->query("SELECT id, name, status, term_id, event_date FROM events ORDER BY id") as $r) {
        echo 'EV ', json_encode($r), "\n";
    }
    echo 'NOW ', $pdo->query('SELECT NOW()')->fetchColumn(), "\n";
    exit;
}

if ($mode === 'photos') {
    $pdo = $pdoFor(NEW_BASE);
    $pdo->exec("SET time_zone = '+08:00'");
    foreach ($pdo->query("SELECT s.id, s.activity_id, s.section, s.status, s.auto_closed, s.opened_at, s.closes_at, s.closed_at, s.photo_path, s.photo_at, s.reopen_count
                          FROM attendance_sheets s WHERE s.activity_id > 0 ORDER BY s.id") as $r) {
        $r['file'] = $r['photo_path'] ? (is_file(NEW_BASE . '/storage/attendance/' . $r['photo_path']) ? 'ok' : 'MISSING') : '-';
        echo 'S ', json_encode($r), "\n";
    }
    foreach ($pdo->query("SELECT created_at, action, entity_id, user_id, detail FROM audit_log WHERE action LIKE 'attendance%' OR action LIKE 'activity%' ORDER BY id DESC LIMIT 60") as $r) {
        echo 'A ', json_encode($r), "\n";
    }
    foreach (array_merge(glob(NEW_BASE . '/error_log') ?: [], glob(NEW_BASE . '/*/error_log') ?: [], glob(dirname(NEW_BASE) . '/logs/*') ?: [], glob(NEW_BASE . '/storage/*.log') ?: []) as $lf) {
        echo 'LOG ', $lf, "\n", implode('', array_slice(file($lf) ?: [], -40));
    }
    echo 'INI upload_max_filesize=', ini_get('upload_max_filesize'), ' post_max_size=', ini_get('post_max_size'), ' memory_limit=', ini_get('memory_limit'), ' exif=', (int)function_exists('exif_read_data'), "\n";
    exit;
}

if ($mode === 'chk') {
    $pdo = $pdoFor(NEW_BASE);
    $out = [];
    foreach (['users', 'students', 'payments', 'events', 'disbursements'] as $t) {
        try { $out[] = "$t=" . $pdo->query("SELECT COUNT(*) FROM `$t`")->fetchColumn(); } catch (Throwable) { $out[] = "$t=?"; }
    }
    $n = 0;
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(NEW_BASE . '/storage', FilesystemIterator::SKIP_DOTS)) as $f) { $n += $f->isFile() ? 1 : 0; }
    echo implode(' ', $out) . " storage_files=$n\n";
    exit;
}

if ($mode === 'rm' && $okTok($tok)) {
    @unlink(OLD_BASE . "/public_html/m_$tok.bin");
    echo "Bundle removed\n";
    exit;
}
echo "usage: see the top of m.php\n";
exit(1);
