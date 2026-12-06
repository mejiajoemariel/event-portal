<?php
// Runs the System upgrade from the command line (Hostinger cron or SSH): php app/upgrade_cli.php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/bootstrap.php';
$done = [];
foreach (schema_steps() as $key => [$label, $isDone, $apply]) {
    if (!$isDone()) {
        $apply();
        $done[] = $key;
    }
}
if ($done) {
    audit(null, 'system_upgrade', 'database', null, ['applied' => $done, 'via' => 'command line']);
}
echo $done ? 'Applied: ' . implode(', ', $done) . "\n" : "Up to date\n";
