<?php
declare(strict_types=1);

define('APP_ROOT', __DIR__);

foreach (['pdo_mysql', 'mbstring'] as $ext) {
    if (!extension_loaded($ext)) {
        http_response_code(500);
        exit("The PHP extension \"$ext\" is not enabled. In hPanel open Advanced > PHP Configuration > PHP Extensions, tick it, and save.");
    }
}
define('STORAGE_ROOT', dirname(__DIR__) . '/storage');

$cfgFile = __DIR__ . '/config.php';
if (!is_file($cfgFile)) {
    http_response_code(500);
    exit('Missing app/config.php. Copy app/config.sample.php to app/config.php and fill in the database details.');
}
$CONFIG = require $cfgFile;

date_default_timezone_set($CONFIG['app']['timezone']);
error_reporting(E_ALL);
ini_set('display_errors', $CONFIG['app']['debug'] ? '1' : '0');
ini_set('log_errors', '1');

require __DIR__ . '/helpers.php';
require __DIR__ . '/db.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/students.php';
require __DIR__ . '/importer.php';
require __DIR__ . '/finance.php';
require __DIR__ . '/photos.php';
require __DIR__ . '/reports.php';
require __DIR__ . '/disbursements.php';
require __DIR__ . '/schema.php';
require __DIR__ . '/liquidation.php';
require __DIR__ . '/notify.php';
require __DIR__ . '/activity.php';
require __DIR__ . '/collections.php';
require __DIR__ . '/attendance.php';
require __DIR__ . '/report_defs.php';
require __DIR__ . '/mailer.php';

send_security_headers();
start_secure_session();
