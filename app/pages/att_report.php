<?php
$me = require_role(['class_officer', 'chair', 'admin', 'auditor', 'org_adviser']);
$term = current_term();
$events = q("SELECT ev.id, ev.name, ev.event_date FROM events ev WHERE ev.term_id = ? AND EXISTS (SELECT 1 FROM attendance_sheets a WHERE a.event_id = ev.id)
             ORDER BY ev.event_date IS NULL, ev.event_date DESC, ev.id DESC", [$term['id']])->fetchAll();
$scope = $me['role'] === 'class_officer' ? $me['section'] : null;
$mode = ($_GET['view'] ?? 'events') === 'students' ? 'students' : 'events';
$rows = [];
$ev = null;
$students = [];
$sections = array_column(q("SELECT DISTINCT section FROM enrollments WHERE term_id = ? AND status = 'enrolled' ORDER BY section", [$term['id']])->fetchAll(), 'section');
$section = $scope ?? (string)($_GET['section'] ?? ($sections[0] ?? ''));
if (!in_array($section, $sections, true)) {
    $section = $sections[0] ?? '';
}
if ($mode === 'events') {
    $evId = (int)($_GET['event'] ?? ($events[0]['id'] ?? 0));
    foreach ($events as $e0) {
        if ((int)$e0['id'] === $evId) {
            $ev = $e0;
        }
    }
    if ($ev) {
        foreach ($sections as $sec) {
            if ($scope !== null && $sec !== $scope) {
                continue;
            }
            $sh = q('SELECT a.*, ev.term_id FROM attendance_sheets a JOIN events ev ON ev.id = a.event_id WHERE a.event_id = ? AND a.section = ?', [$evId, $sec])->fetch();
            $c = $sh ? att_counts(att_roster($sh)) : null;
            $enrolled = (int)q("SELECT COUNT(*) FROM enrollments WHERE term_id = ? AND section = ? AND status = 'enrolled'", [$term['id'], $sec])->fetchColumn();
            $rows[] = ['section' => $sec, 'sheet' => $sh, 'c' => $c, 'enrolled' => $enrolled];
        }
    }
} elseif ($section !== '') {
    // Per student: only CLOSED sheets count as official.
    $students = q("SELECT st.student_no, st.lastname, st.firstname,
                          SUM(m.status = 'present') AS p, SUM(m.status = 'late') AS l, SUM(m.status = 'excused') AS x, SUM(m.status = 'absent') AS a, COUNT(m.status) AS n
                   FROM enrollments en JOIN students st ON st.id = en.student_id
                   LEFT JOIN (SELECT mm.* FROM attendance_marks mm JOIN attendance_sheets sh ON sh.id = mm.sheet_id AND sh.status = 'closed') m ON m.enrollment_id = en.id
                   WHERE en.term_id = ? AND en.section = ? AND en.status = 'enrolled' GROUP BY en.id, st.student_no, st.lastname, st.firstname ORDER BY st.lastname, st.firstname", [$term['id'], $section])->fetchAll();
}
render('att_report', compact('term', 'events', 'ev', 'rows', 'mode', 'sections', 'section', 'scope', 'students'), 'Attendance reports');
