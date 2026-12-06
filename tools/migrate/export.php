<?php
// One-time move of the portal to another server: run from the command line on the OLD server.
// php export.php <site folder that holds app/ and storage/> <output file> <passphrase>
// Writes the database and storage/ (photos, receipts) into one encrypted file.
declare(strict_types=1);
[$base, $out, $pass] = [$argv[1] ?? '', $argv[2] ?? '', $argv[3] ?? ''];
if (!is_file("$base/app/config.php") || $out === '' || strlen($pass) < 16) {
    fwrite(STDERR, "usage: php export.php <site folder> <output file> <passphrase>\n");
    exit(1);
}
$c = (require "$base/app/config.php")['db'];
$pdo = new PDO("mysql:host={$c['host']};dbname={$c['name']};charset=utf8mb4", $c['user'], $c['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec("SET time_zone = '+08:00'");
$sql = "SET FOREIGN_KEY_CHECKS=0;\nSET time_zone='+08:00';\n";
$tables = 0; $rows = 0;
foreach ($pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_NUM) as [$t]) {
    $tables++;
    $create = $pdo->query("SHOW CREATE TABLE `$t`")->fetch(PDO::FETCH_NUM)[1];
    $sql .= "DROP TABLE IF EXISTS `$t`;\n" . str_replace("\n", ' ', $create) . ";\n";
    $st = $pdo->query("SELECT * FROM `$t`", PDO::FETCH_NUM);
    $batch = [];
    foreach ($st as $r) {
        $rows++;
        $batch[] = '(' . implode(',', array_map(static fn($v) => $v === null ? 'NULL' : $pdo->quote((string)$v), $r)) . ')';
        if (count($batch) >= 200) { $sql .= "INSERT INTO `$t` VALUES " . implode(',', $batch) . ";\n"; $batch = []; }
    }
    if ($batch) { $sql .= "INSERT INTO `$t` VALUES " . implode(',', $batch) . ";\n"; }
}
$sql .= "SET FOREIGN_KEY_CHECKS=1;\n";
$files = [];
$root = "$base/storage";
if (is_dir($root)) {
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        $rel = substr($f->getPathname(), strlen($root) + 1);
        if ($f->isFile() && !str_starts_with($rel, 'imports/') && basename($rel) !== '.htaccess') {
            $files[$rel] = base64_encode((string)file_get_contents($f->getPathname()));
        }
    }
}
$plain = gzencode(json_encode(['sql' => $sql, 'files' => $files]), 6);
$iv = random_bytes(12);
$salt = random_bytes(16);
$key = hash_pbkdf2('sha256', $pass, $salt, 200000, 32, true);
$enc = openssl_encrypt($plain, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
file_put_contents($out, 'PMIG1' . $salt . $iv . $tag . $enc);
echo "Exported $tables tables, $rows rows, " . count($files) . " files to " . basename($out) . "\n";
