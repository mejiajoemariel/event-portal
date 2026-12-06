<?php
$me = require_role(['class_officer', 'chair', 'admin', 'auditor', 'org_adviser']);
$s = att_sheet_load((int)($_GET['id'] ?? 0));
if (!$s || !att_can_view($s, $me)) {
    http_response_code(404);
    render('error', ['code' => 404, 'message' => 'Attendance sheet not found.'], 'Not found');
    exit;
}
$roster = att_roster($s);
$c = att_counts($roster);
$canMark = att_can_mark($s, $me);
$canReopen = $s['status'] === 'closed' && in_array($me['role'], ['chair', 'admin'], true);
render('att_sheet', compact('s', 'roster', 'c', 'canMark', 'canReopen'), 'Attendance: ' . $s['event_name']);
