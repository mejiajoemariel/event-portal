<?php
$me = require_login();
if ($me['base_role'] !== 'student' || !$me['student_id']) {
    http_response_code(403);
    render('error', ['code' => 403, 'message' => 'This page is for students.'], 'Not allowed');
    exit;
}
$term = current_term();
$rows = q("SELECT sh.id AS sheet_id, sh.closed_at, ev.name, ev.event_date, act.name AS act_name, act.starts_at, act.venue, m.status, m.note,
                  d.status AS dispute, d.wanted, d.resolve_note
           FROM enrollments en JOIN attendance_sheets sh ON sh.section = en.section AND sh.status = 'closed'
           JOIN events ev ON ev.id = sh.event_id AND ev.term_id = en.term_id
           LEFT JOIN event_activities act ON act.id = sh.activity_id
           LEFT JOIN attendance_marks m ON m.sheet_id = sh.id AND m.enrollment_id = en.id
           LEFT JOIN attendance_disputes d ON d.sheet_id = sh.id AND d.enrollment_id = en.id
           WHERE en.student_id = ? AND en.term_id = ?
           ORDER BY COALESCE(act.starts_at, ev.event_date) DESC, sh.id DESC", [$me['student_id'], $term['id']])->fetchAll();
$c = ['present' => 0, 'late' => 0, 'excused' => 0, 'absent' => 0, 'unmarked' => 0, 'total' => count($rows)];
$limit = time() - ATT_DISPUTE_HOURS * 3600;
foreach ($rows as &$r) {
    $c[$r['status'] ?? 'unmarked']++;
    $r['can_dispute'] = $r['dispute'] === null && $r['closed_at'] && strtotime($r['closed_at']) >= $limit;
}
unset($r);
render('myattendance', compact('term', 'rows', 'c'), 'My attendance');
