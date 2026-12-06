<?php
$me = require_login();
if ($me['base_role'] !== 'student' || !$me['student_id']) {
    http_response_code(403);
    render('error', ['code' => 403, 'message' => 'This page is for students.'], 'Not allowed');
    exit;
}
$term = current_term();
$rows = q("SELECT ev.name, ev.event_date, m.status, m.note
           FROM enrollments en JOIN attendance_sheets sh ON sh.section = en.section AND sh.status = 'closed'
           JOIN events ev ON ev.id = sh.event_id AND ev.term_id = en.term_id
           LEFT JOIN attendance_marks m ON m.sheet_id = sh.id AND m.enrollment_id = en.id
           WHERE en.student_id = ? AND en.term_id = ? ORDER BY ev.event_date DESC, ev.id DESC", [$me['student_id'], $term['id']])->fetchAll();
$c = ['present' => 0, 'late' => 0, 'excused' => 0, 'absent' => 0, 'unmarked' => 0, 'total' => count($rows)];
foreach ($rows as $r) {
    $c[$r['status'] ?? 'unmarked']++;
}
render('myattendance', compact('term', 'rows', 'c'), 'My attendance');
