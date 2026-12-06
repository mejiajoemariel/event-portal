<?php
$me = require_role(['admin', 'chair', 'org_adviser']);
if (!stats_ready()) {
    render('upgrade_needed', ['isAdmin' => $me['role'] === 'admin'], 'System upgrade needed');
    exit;
}
$a = activity_summary();
render('activity', compact('me', 'a'), 'Site activity');
