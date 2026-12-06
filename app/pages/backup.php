<?php
// Database backup as a plain .sql file (restore by importing it in phpMyAdmin). Photos and attachments are NOT inside it.
$me = require_role(['admin']);
post_only();
@set_time_limit(120);
$pdo = db();
audit((int)$me['id'], 'backup_downloaded', 'database', null, null);
q("INSERT INTO settings (key_name, value) VALUES ('last_backup', ?) ON DUPLICATE KEY UPDATE value = VALUES(value)", [date('Y-m-d H:i:s')]);
header('Content-Type: application/sql; charset=utf-8');
header('Content-Disposition: attachment; filename="portal-backup-' . date('Ymd-His') . '.sql"');
header('Cache-Control: no-store');
echo "-- Event Contributions Portal backup, " . date('Y-m-d H:i:s') . "\n-- Contains password hashes and student data. Store it safely.\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n\n";
$tables = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_NUM);
foreach ($tables as [$t]) {
    $create = $pdo->query('SHOW CREATE TABLE `' . str_replace('`', '', $t) . '`')->fetch(PDO::FETCH_NUM)[1];
    echo "DROP TABLE IF EXISTS `$t`;\n$create;\n\n";
    $cols = null;
    $batch = [];
    $stmt = $pdo->query('SELECT * FROM `' . str_replace('`', '', $t) . '`', PDO::FETCH_ASSOC);
    foreach ($stmt as $row) {
        $cols ??= '`' . implode('`,`', array_keys($row)) . '`';
        $batch[] = '(' . implode(',', array_map(static fn($v) => $v === null ? 'NULL' : $pdo->quote((string)$v), $row)) . ')';
        if (count($batch) >= 100) {
            echo "INSERT INTO `$t` ($cols) VALUES\n" . implode(",\n", $batch) . ";\n";
            $batch = [];
        }
    }
    if ($batch) {
        echo "INSERT INTO `$t` ($cols) VALUES\n" . implode(",\n", $batch) . ";\n";
    }
    echo "\n";
}
echo "SET FOREIGN_KEY_CHECKS=1;\n";
