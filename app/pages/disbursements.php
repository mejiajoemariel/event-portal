<?php
$me = require_role(['governor', 'treasurer', 'chair', 'vice_president', 'org_adviser', 'auditor', 'secretary']);
require_phase5($me);
$term = current_term();
$show = in_array($_GET['show'] ?? '', ['open', 'released', 'liquidated', 'rejected', 'flagged'], true) ? (string)$_GET['show'] : 'all';
$eventId = (int)($_GET['event'] ?? 0);
$qs = trim((string)($_GET['q'] ?? ''));
$page = max(1, (int)($_GET['n'] ?? 1));
$per = 25;
$where = 'ev.term_id = ?';
$params = [$term['id']];
$groups = ['open' => "dr.status IN ('requested', 'approved', 'conforme')", 'released' => "dr.status = 'released'", 'liquidated' => "dr.status = 'liquidated'",
           'rejected' => "dr.status = 'rejected'", 'flagged' => 'dr.flagged_at IS NOT NULL'];
if (isset($groups[$show])) {
    $where .= ' AND ' . $groups[$show];
}
if ($eventId > 0) {
    $where .= ' AND dr.event_id = ?';
    $params[] = $eventId;
}
if ($qs !== '') {
    $like = '%' . like_escape($qs) . '%';
    $where .= ' AND (dr.request_no LIKE ? OR dr.purpose LIKE ? OR dr.payee LIKE ?)';
    array_push($params, $like, $like, $like);
}
$from = 'FROM disbursement_requests dr JOIN events ev ON ev.id = dr.event_id JOIN users u ON u.id = dr.requested_by';
$total = (int)q("SELECT COUNT(*) c $from WHERE $where", $params)->fetch()['c'];
$off = ($page - 1) * $per;
$rows = q("SELECT dr.*, ev.name AS event_name, u.full_name AS requester $from WHERE $where ORDER BY dr.id DESC LIMIT $per OFFSET $off", $params)->fetchAll();
$spent = (int)q("SELECT COALESCE(ROUND(SUM(" . spent_expr('dr') . ") * 100), 0) c FROM disbursement_requests dr JOIN events ev ON ev.id = dr.event_id WHERE ev.term_id = ? AND dr.status IN ('released', 'liquidated')", [$term['id']])->fetch()['c'];
$counts = [];
foreach (q('SELECT dr.status, COUNT(*) c FROM disbursement_requests dr JOIN events ev ON ev.id = dr.event_id WHERE ev.term_id = ? GROUP BY dr.status', [$term['id']]) as $r) {
    $counts[$r['status']] = (int)$r['c'];
}
$flagged = (int)q('SELECT COUNT(*) c FROM disbursement_requests dr JOIN events ev ON ev.id = dr.event_id WHERE ev.term_id = ? AND dr.flagged_at IS NOT NULL', [$term['id']])->fetch()['c'];
$events = q('SELECT id, name FROM events WHERE term_id = ? ORDER BY name', [$term['id']])->fetchAll();
render('disbursements', compact('me', 'term', 'rows', 'total', 'page', 'per', 'show', 'eventId', 'qs', 'spent', 'counts', 'flagged', 'events'), 'Disbursements');
