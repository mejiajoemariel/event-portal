<?php
// Attendance summary of one event: every student × every activity, with totals. Filter by name or section; download as CSV.
$me = require_role(['chair', 'admin', 'auditor', 'org_adviser', 'class_officer', 'student']);
$term = current_term();
if ($me['role'] === 'student') {                 // students see their own section only
    $me['section'] = (string)q("SELECT section FROM enrollments WHERE student_id = ? AND term_id = ? AND status = 'enrolled'", [(int)$me['student_id'], $term['id']])->fetchColumn();
    if ($me['section'] === '') {
        render('error', ['code' => 403, 'message' => 'You are not enrolled in a section this term.'], 'Not enrolled');
        exit;
    }
}
$events = q("SELECT ev.id, ev.name FROM events ev WHERE ev.term_id = ? AND EXISTS (SELECT 1 FROM attendance_sheets a WHERE a.event_id = ev.id)
             ORDER BY ev.event_date IS NULL, ev.event_date DESC, ev.id DESC", [$term['id']])->fetchAll();
$evId = (int)($_GET['event'] ?? ($events[0]['id'] ?? 0));
$ev = null;
foreach ($events as $x) {
    if ((int)$x['id'] === $evId) {
        $ev = $x;
    }
}
$isOfficer = in_array($me['role'], ['class_officer', 'student'], true);   // locked to their own section
$section = $isOfficer ? (string)$me['section'] : (string)($_GET['section'] ?? '');
$name = mb_substr(trim((string)($_GET['q'] ?? '')), 0, 60);
$sections = q("SELECT DISTINCT section FROM enrollments WHERE term_id = ? AND status = 'enrolled' ORDER BY section", [$term['id']])->fetchAll(PDO::FETCH_COLUMN);

$cols = [];      // one column per activity (plus "Whole event" when that kind of sheet exists)
$rows = [];
$tot = ['present' => 0, 'late' => 0, 'excused' => 0, 'absent' => 0, 'none' => 0];
if ($ev) {
    $cols = q("SELECT DISTINCT sh.activity_id AS id, COALESCE(act.name, 'Whole event') AS name, act.starts_at
               FROM attendance_sheets sh LEFT JOIN event_activities act ON act.id = sh.activity_id
               WHERE sh.event_id = ? ORDER BY act.starts_at IS NOT NULL, act.starts_at, sh.activity_id", [$evId])->fetchAll();
    // which sections have a closed sheet for each column (a missing one shows as "no sheet")
    $closed = [];
    foreach (q("SELECT activity_id, section FROM attendance_sheets WHERE event_id = ? AND status = 'closed'", [$evId])->fetchAll() as $c) {
        $closed[$c['activity_id']][$c['section']] = true;
    }
    $marks = [];
    foreach (q("SELECT sh.activity_id, m.enrollment_id, m.status FROM attendance_marks m JOIN attendance_sheets sh ON sh.id = m.sheet_id
                WHERE sh.event_id = ? AND sh.status = 'closed'", [$evId])->fetchAll() as $m) {
        $marks[$m['enrollment_id']][$m['activity_id']] = $m['status'];
    }
    $sql = "SELECT en.id, en.section, s.student_no, s.lastname, s.firstname, s.middlename FROM enrollments en JOIN students s ON s.id = en.student_id
            WHERE en.term_id = ? AND en.status = 'enrolled'";
    $args = [$term['id']];
    if ($section !== '') {
        $sql .= ' AND en.section = ?';
        $args[] = $section;
    }
    if ($name !== '') {
        $sql .= " AND (CONCAT(s.lastname, ', ', s.firstname, ' ', COALESCE(s.middlename, '')) LIKE ? OR CONCAT(s.firstname, ' ', s.lastname) LIKE ? OR s.student_no LIKE ?)";
        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $name) . '%';
        array_push($args, $like, $like, $like);
    }
    foreach (q($sql . ' ORDER BY en.section, s.lastname, s.firstname', $args)->fetchAll() as $st) {
        $r = $st + ['cells' => [], 'present' => 0, 'late' => 0, 'excused' => 0, 'absent' => 0, 'none' => 0];
        foreach ($cols as $c) {
            $v = $marks[$st['id']][$c['id']] ?? (isset($closed[$c['id']][$st['section']]) ? 'none' : null);
            $r['cells'][] = $v;                       // null = the section has no closed sheet for it
            if ($v !== null) {
                $r[$v]++;
                $tot[$v]++;
            }
        }
        $r['counted'] = $r['present'] + $r['late'] + $r['excused'] + $r['absent'];
        $rows[] = $r;
    }
}

if ($ev && ($_GET['export'] ?? '') === 'csv') {
    audit((int)$me['id'], 'attendance_summary_exported', 'event', $evId, ['rows' => count($rows), 'section' => $section, 'search' => $name]);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="attendance-summary.csv"');
    echo "\xEF\xBB\xBF";
    $out = fopen('php://output', 'w');
    fputcsv($out, array_merge(['Student no.', 'Last name', 'First name', 'Section'], array_column($cols, 'name'), ['Present', 'Late', 'Excused', 'Absent', 'Attended (P+L)']), ',', '"', '');
    foreach ($rows as $r) {
        $cells = array_map(static fn($v) => $v === null ? 'No sheet' : ($v === 'none' ? 'Not marked' : ATT_STATUS[$v][0]), $r['cells']);
        fputcsv($out, array_merge([safe_csv_cell($r['student_no']), safe_csv_cell($r['lastname']), safe_csv_cell($r['firstname']), safe_csv_cell($r['section'])],
            $cells, [$r['present'], $r['late'], $r['excused'], $r['absent'], $r['present'] + $r['late']]), ',', '"', '');
    }
    fclose($out);
    exit;
}
render('att_summary', compact('term', 'events', 'ev', 'cols', 'rows', 'tot', 'section', 'name', 'sections', 'isOfficer'), 'Attendance summary');
