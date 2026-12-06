<?php
$me = require_role(['treasurer']);
$term = current_term();
sync_student_fees((int)$term['id']);
$qs = trim((string)($_GET['q'] ?? ''));
$results = [];
if ($qs !== '') {
    $like = '%' . like_escape($qs) . '%';
    $results = q("SELECT en.id AS eid, s.id AS sid, (s.photo_path IS NOT NULL) AS has_photo, s.student_no, s.lastname, s.firstname, s.middlename, en.section
        FROM enrollments en JOIN students s ON s.id = en.student_id
        WHERE en.term_id = ? AND en.status = 'enrolled'
          AND (s.student_no LIKE ? OR s.lastname LIKE ? OR s.firstname LIKE ? OR CONCAT(s.lastname, ', ', s.firstname) LIKE ?)
        ORDER BY s.lastname, s.firstname LIMIT 12", [$term['id'], $like, $like, $like, $like])->fetchAll();
    foreach ($results as &$r) {
        $r['balance_c'] = enrollment_balance((int)$r['eid']);
    }
    unset($r);
}
$today = q("SELECT COUNT(*) n, COALESCE(ROUND(SUM(amount) * 100), 0) c FROM payments WHERE received_by = ? AND status = 'active' AND DATE(paid_at) = ?", [$me['id'], date('Y-m-d')])->fetch();
$openEvents = (int)q("SELECT COUNT(*) c FROM events ev JOIN fees f ON f.event_id = ev.id AND f.status = 'approved' WHERE ev.term_id = ? AND ev.status = 'open'", [$term['id']])->fetch()['c'];
render('pay', compact('term', 'qs', 'results', 'today', 'openEvents'), 'Record a payment');
