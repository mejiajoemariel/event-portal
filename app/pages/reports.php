<?php
$me = require_login();
$term = current_term();
$type = (string)($_GET['r'] ?? '');
$available = array_filter(REPORTS, static fn($def, $k) => report_allowed($k, $me), ARRAY_FILTER_USE_BOTH);
if (!$available) {
    http_response_code(403);
    render('error', ['code' => 403, 'message' => 'You do not have any reports.'], 'Not allowed');
    exit;
}
$events = q("SELECT id, name FROM events WHERE term_id = ? AND status <> 'draft' ORDER BY event_date IS NULL, event_date DESC, id DESC", [$term['id']])->fetchAll();
$sections = array_column(q("SELECT DISTINCT section FROM enrollments WHERE term_id = ? AND status = 'enrolled' ORDER BY section", [$term['id']])->fetchAll(), 'section');

if ($type === '') {
    render('reports', compact('term', 'available', 'events', 'sections', 'me'), 'Reports');
    exit;
}
if (!report_allowed($type, $me)) {
    http_response_code(403);
    render('error', ['code' => 403, 'message' => 'You may not open this report.'], 'Not allowed');
    exit;
}
$params = ['event' => $_GET['event'] ?? '', 'section' => $_GET['section'] ?? '', 'from' => $_GET['from'] ?? '', 'to' => $_GET['to'] ?? ''];
$rep = report_build($type, $params, $me);
if (is_string($rep)) {
    flash('error', $rep);
    redirect('reports');
}
if (($_GET['export'] ?? '') === 'csv') {
    audit((int)$me['id'], 'report_exported', 'report', null, ['report' => $type] + array_filter($params, static fn($v) => $v !== ''));
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $type . '-' . date('Ymd') . '.csv"');
    echo "\xEF\xBB\xBF";
    $out = fopen('php://output', 'w');
    fputcsv($out, [$rep['title']], ',', '"', '');
    fputcsv($out, [$rep['sub']], ',', '"', '');
    foreach ($rep['tables'] as $tb) {
        fputcsv($out, [], ',', '"', '');
        fputcsv($out, [$tb['title']], ',', '"', '');
        fputcsv($out, $tb['head'], ',', '"', '');
        foreach ($tb['rows'] as $row) {
            fputcsv($out, array_map(static fn($v) => report_cell($v, true), $row), ',', '"', '');
        }
        if ($tb['foot']) {
            fputcsv($out, array_map(static fn($v) => report_cell($v, true), $tb['foot']), ',', '"', '');
        }
    }
    fclose($out);
    exit;
}
audit((int)$me['id'], 'report_viewed', 'report', null, ['report' => $type]);
render('report', compact('rep', 'type', 'params', 'me'), $rep['title']);
