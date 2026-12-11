<?php
// Copy this file to config.php and fill in your Hostinger database details.
// (hPanel > Databases > Management shows the database name, user, and password.)
return [
    'db' => [
        'host'    => 'localhost',
        'name'    => 'DATABASE_NAME',
        'user'    => 'DATABASE_USER',
        'pass'    => 'DATABASE_PASSWORD',
        'charset' => 'utf8mb4',
    ],
    'app' => [
        'name'     => 'Event Contributions Portal',
        'timezone' => 'Asia/Manila',
        'url'      => 'https://portal.jmtechnologies.net',   // used in password reset links
        'debug'    => false,      // keep false on the live site
    ],
    'security' => [
        'max_failed'   => 5,      // wrong passwords before a temporary lock
        'lock_minutes' => 15,
        'min_password' => 8,
    ],
    'mail' => [
        'from' => 'no-reply@jmtechnologies.net',   // a mailbox on your domain (hPanel > Emails)
    ],
];
