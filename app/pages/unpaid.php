<?php
$me = require_role(['chair', 'treasurer', 'auditor', 'org_adviser']);
$term = current_term();
$eventId = (int)($_GET['event'] ?? 0);
$events = collection_events((int)$term['id']);
if ($eventId && !in_array($eventId, array_map('intval', array_column($events, 'id')), true)) {
    $eventId = 0;
}
$mode = in_array($_GET['show'] ?? '', ['overdue', 'balance', 'paid'], true) ? (string)$_GET['show'] : 'overdue';
$section = trim((string)($_GET['section'] ?? ''));
$qs = trim((string)($_GET['q'] ?? ''));
$page = max(1, (int)($_GET['n'] ?? 1));
$per = 25;
$d = collection_data((int)$term['id'], $eventId);
$ids = $qs !== '' ? student_search_ids((int)$term['id'], $qs) : null;
$list = filter_students($d['students'], $mode, $section, $ids);

if (($_GET['export'] ?? '') === 'csv') {
    audit((int)$me['id'], 'unpaid_list_exported', 'term', $term['id'], ['rows' => count($list), 'show' => $mode, 'section' => $section, 'event' => $eventId, 'search' => $qs]);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="collection-list.csv"');
    echo "\xEF\xBB\xBF";
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Student no.', 'Last name', 'First name', 'Section', 'Paid (PHP)', 'Balance (PHP)', 'Overdue (PHP)', 'Next deadline', 'Days late'], ',', '"', '');
    foreach ($list as $s) {
        fputcsv($out, [safe_csv_cell($s['no']), safe_csv_cell($s['last']), safe_csv_cell($s['first']), safe_csv_cell($s['section']),
            db_amt($s['paid']), db_amt(max(0, $s['balance'])), db_amt($s['overdue']), $s['next_due'] ?? '', days_late($s['next_due'])], ',', '"', '');
    }
    fclose($out);
    exit;
}

$total = count($list);
$pages = max(1, (int)ceil($total / $per));
$page = min($page, $pages);
$rows = array_slice($list, ($page - 1) * $per, $per);
$sections = array_column($d['sections'], 'section');
render('unpaid', compact('term', 'events', 'eventId', 'mode', 'section', 'qs', 'page', 'pages', 'total', 'rows', 'sections', 'd'), 'Unpaid and overdue list');
