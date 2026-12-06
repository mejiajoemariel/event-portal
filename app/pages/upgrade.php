<?php
$me = require_role(['admin']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $done = [];
    try {
        foreach (schema_steps() as $key => [$label, $isDone, $apply]) {
            if (!$isDone()) {
                $apply();
                $done[] = $key;
            }
        }
        audit((int)$me['id'], 'system_upgrade', 'database', null, ['applied' => $done]);
        flash('ok', $done ? 'The upgrade finished. The new features are ready.' : 'Nothing to upgrade. The database is already up to date.');
    } catch (Throwable $e) {
        error_log('Upgrade failed: ' . $e->getMessage());
        flash('error', 'The upgrade could not be completed. Ask your hosting support whether your database user may alter tables, or import database/upgrade_phase6.sql in phpMyAdmin.');
    }
    redirect('upgrade');
}
render('upgrade', ['missing' => pending_steps()], 'System upgrade');
