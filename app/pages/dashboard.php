<?php
$me = require_role(['chair', 'treasurer', 'auditor', 'org_adviser']);
$term = current_term();
$eventId = (int)($_GET['event'] ?? 0);
$events = collection_events((int)$term['id']);
if ($eventId && !in_array($eventId, array_map('intval', array_column($events, 'id')), true)) {
    $eventId = 0;
}
$d = collection_data((int)$term['id'], $eventId);
$top = array_slice(filter_students($d['students'], 'overdue', '', null), 0, 8);
render('dashboard', compact('term', 'events', 'eventId', 'd', 'top'), 'Collection dashboard');
