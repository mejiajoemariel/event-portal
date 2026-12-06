<?php
require_role(['admin']);
$term = current_term();
$qs = trim((string)($_GET['q'] ?? ''));
$sec = trim((string)($_GET['section'] ?? ''));
$stat = in_array($_GET['status'] ?? '', ['enrolled', 'withdrawn', 'all'], true) ? (string)$_GET['status'] : 'enrolled';
$page = max(1, (int)($_GET['n'] ?? 1));
$per = 25;

$where = 'e.term_id = ?';
$params = [$term['id']];
if ($stat !== 'all') {
    $where .= ' AND e.status = ?';
    $params[] = $stat;
}
if ($sec !== '') {
    $where .= ' AND e.section = ?';
    $params[] = $sec;
}
if ($qs !== '') {
    $like = '%' . like_escape($qs) . '%';
    $where .= " AND (s.student_no LIKE ? OR s.lastname LIKE ? OR s.firstname LIKE ? OR CONCAT(s.lastname, ', ', s.firstname) LIKE ?)";
    array_push($params, $like, $like, $like, $like);
}
$from = 'FROM enrollments e JOIN students s ON s.id = e.student_id';
$total = (int)q("SELECT COUNT(*) c $from WHERE $where", $params)->fetch()['c'];
$off = ($page - 1) * $per;
$rows = q("SELECT s.id, s.student_no, s.lastname, s.firstname, s.middlename, s.course, s.photo_path, e.section, e.status, e.withdrawn_reason,
                  (SELECT u.is_active FROM users u WHERE u.student_id = s.id) AS login_active
           $from WHERE $where ORDER BY e.section, s.lastname, s.firstname LIMIT $per OFFSET $off", $params)->fetchAll();
$sections = q('SELECT DISTINCT section FROM enrollments WHERE term_id = ? ORDER BY section', [$term['id']])->fetchAll(PDO::FETCH_COLUMN);
$totals = ['enrolled' => 0, 'withdrawn' => 0];
foreach (q('SELECT status, COUNT(*) c FROM enrollments WHERE term_id = ? GROUP BY status', [$term['id']]) as $t) {
    $totals[$t['status']] = (int)$t['c'];
}
render('students', compact('term', 'qs', 'sec', 'stat', 'page', 'per', 'total', 'rows', 'sections', 'totals'), 'Students');
