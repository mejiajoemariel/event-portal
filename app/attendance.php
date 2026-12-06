<?php
declare(strict_types=1);

// Attendance: the class president/adviser marks each student for an event; a closed sheet is the official record.

const ATT_STATUS = ['present' => ['Present', 'ok'], 'late' => ['Late', 'warn'], 'excused' => ['Excused', 'info'], 'absent' => ['Absent', 'bad']];

function att_sheet_load(int $id): ?array
{
    $s = q('SELECT a.*, ev.name AS event_name, ev.event_date, ev.term_id, u.full_name AS opened_name, c.full_name AS closed_name
            FROM attendance_sheets a JOIN events ev ON ev.id = a.event_id JOIN users u ON u.id = a.opened_by LEFT JOIN users c ON c.id = a.closed_by
            WHERE a.id = ?', [$id])->fetch();
    return $s ?: null;
}

function att_can_mark(array $s, array $u): bool
{
    return $u['role'] === 'class_officer' && $s['status'] === 'open' && $s['section'] === $u['section'];
}

function att_can_view(array $s, array $u): bool
{
    if (in_array($u['role'], ['chair', 'admin', 'auditor', 'org_adviser'], true)) {
        return true;
    }
    return $u['role'] === 'class_officer' && $s['section'] === $u['section'];
}

/** Everyone enrolled in the section, with their mark (if any). */
function att_roster(array $s): array
{
    return q("SELECT en.id AS eid, st.id AS sid, st.student_no, st.lastname, st.firstname, (st.photo_path IS NOT NULL) AS has_photo, m.status, m.note
              FROM enrollments en JOIN students st ON st.id = en.student_id
              LEFT JOIN attendance_marks m ON m.sheet_id = ? AND m.enrollment_id = en.id
              WHERE en.term_id = ? AND en.section = ? AND (en.status = 'enrolled' OR m.status IS NOT NULL)
              ORDER BY st.lastname, st.firstname", [$s['id'], $s['term_id'], $s['section']])->fetchAll();
}

function att_counts(array $roster): array
{
    $c = ['present' => 0, 'late' => 0, 'excused' => 0, 'absent' => 0, 'unmarked' => 0, 'total' => count($roster)];
    foreach ($roster as $r) {
        $c[$r['status'] ?? 'unmarked']++;
    }
    return $c;
}

/** Rate = (present + late) / (everyone except excused). */
function att_rate(array $c): ?float
{
    $den = $c['present'] + $c['late'] + $c['absent'];
    return $den > 0 ? ($c['present'] + $c['late']) / $den * 100 : null;
}

function att_pct(?float $r): string
{
    return $r === null ? '–' : number_format($r, 0) . '%';
}
