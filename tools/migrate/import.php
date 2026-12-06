<?php
// One-time move of the portal: run from the command line on the NEW server.
// php import.php <bundle URL or file> <site folder that holds app/ and storage/> <passphrase>
// Loads the database into the database named in app/config.php and restores storage/.
declare(strict_types=1);
[$src, $base, $pass] = [$argv[1] ?? '', $argv[2] ?? '', $argv[3] ?? ''];
if (!is_file("$base/app/config.php") || $src === '' || strlen($pass) < 16) {
    fwrite(STDERR, "usage: php import.php <bundle URL or file> <site folder> <passphrase>\n");
    exit(1);
}
$raw = (string)file_get_contents($src);
if (!str_starts_with($raw, 'PMIG1')) { fwrite(STDERR, "Not a migration bundle.\n"); exit(1); }
[$salt, $iv, $tag, $enc] = [substr($raw, 5, 16), substr($raw, 21, 12), substr($raw, 33, 16), substr($raw, 49)];
$key = hash_pbkdf2('sha256', $pass, $salt, 200000, 32, true);
$plain = openssl_decrypt($enc, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
if ($plain === false) { fwrite(STDERR, "Wrong passphrase or damaged file.\n"); exit(1); }
$data = json_decode((string)gzdecode($plain), true);
$c = (require "$base/app/config.php")['db'];
$pdo = new PDO("mysql:host={$c['host']};dbname={$c['name']};charset=utf8mb4", $c['user'], $c['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$n = 0;
foreach (explode(";\n", $data['sql']) as $stmt) {
    if (trim($stmt) !== '') { $pdo->exec($stmt); $n++; }
}
$f = 0;
foreach ($data['files'] as $rel => $b64) {
    if (str_contains($rel, '..')) { continue; }
    $dest = "$base/storage/$rel";
    if (!is_dir(dirname($dest))) { mkdir(dirname($dest), 0750, true); }
    file_put_contents($dest, base64_decode($b64));
    $f++;
}
echo "Imported $n statements and $f files.\n";
