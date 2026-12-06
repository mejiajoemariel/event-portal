<?php
$me = require_role(['class_treasurer']);
$b = batch_load((int)($_GET['id'] ?? 0));
if (!$b || !batch_can_view($b, $me)) {
    http_response_code(404);
    render('error', ['code' => 404, 'message' => 'Sheet not found.'], 'Not found');
    exit;
}
if (!batch_can_work($b, $me)) {
    redirect('collection', ['id' => $b['id']]);
}
$rows = sheet_rows($b, $me);
$tot = batch_totals($rows);
render('sheet', compact('b', 'rows', 'tot'), 'Sheet ' . $b['batch_no']);
