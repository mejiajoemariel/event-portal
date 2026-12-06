<?php
$me = require_role(['treasurer', 'chair', 'auditor', 'org_adviser', 'admin']);
$term = current_term();
$qs = trim((string)($_GET['q'] ?? ''));
$evf = (int)($_GET['event'] ?? 0);
$stat = in_array($_GET['status'] ?? '', ['active', 'void', 'all'], true) ? (string)$_GET['status'] : 'all';
$from = trim((string)($_GET['from'] ?? ''));
$to = trim((string)($_GET['to'] ?? ''));
$page = max(1, (int)($_GET['n'] ?? 1));
$per = 30;
$where = 'en.term_id = ?';
$params = [$term['id']];
if ($stat !== 'all') {
    $where .= ' AND p.status = ?';
    $params[] = $stat;
}
if ($evf > 0) {
    $where .= ' AND ev.id = ?';
    $params[] = $evf;
}
if (valid_date($from)) {
    $where .= ' AND DATE(p.paid_at) >= ?';
    $params[] = $from;
}
if (valid_date($to)) {
    $where .= ' AND DATE(p.paid_at) <= ?';
    $params[] = $to;
}
if ($qs !== '') {
    $like = '%' . like_escape($qs) . '%';
    $where .= " AND (s.student_no LIKE ? OR s.lastname LIKE ? OR s.firstname LIKE ? OR p.receipt_no LIKE ?)";
    array_push($params, $like, $like, $like, $like);
}
$from_sql = "FROM payments p JOIN enrollments en ON en.id = p.enrollment_id JOIN students s ON s.id = en.student_id JOIN users u ON u.id = p.received_by
   LEFT JOIN (SELECT DISTINCT payment_id, student_fee_id FROM payment_allocations) al ON al.payment_id = p.id
   LEFT JOIN student_fees sf ON sf.id = al.student_fee_id LEFT JOIN fees f ON f.id = sf.fee_id LEFT JOIN events ev ON ev.id = f.event_id";
$sum = q("SELECT COUNT(*) n, COALESCE(ROUND(SUM(CASE WHEN p.status = 'active' THEN p.amount ELSE 0 END) * 100), 0) c,
          SUM(p.status = 'void') AS voids $from_sql WHERE $where", $params)->fetch();
$off = ($page - 1) * $per;
$rows = q("SELECT p.id, p.receipt_no, p.paid_at, p.amount, p.status, s.student_no, s.lastname, s.firstname, en.section,
           ev.name AS event_name, u.full_name AS received_by_name $from_sql WHERE $where ORDER BY p.id DESC LIMIT $per OFFSET $off", $params)->fetchAll();
$events = q('SELECT id, name FROM events WHERE term_id = ? ORDER BY name', [$term['id']])->fetchAll();
render('payments', compact('term', 'rows', 'sum', 'events', 'qs', 'evf', 'stat', 'from', 'to', 'page', 'per'), 'Payments');
