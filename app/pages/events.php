<?php
$me = require_role(['admin', 'treasurer', 'chair', 'auditor', 'org_adviser']);
$canEdit = in_array($me['role'], ['admin', 'treasurer', 'chair'], true);
$term = current_term();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (!$canEdit) {
        http_response_code(403);
        exit('Not allowed.');
    }
    $name = norm_text((string)($_POST['name'] ?? ''));
    $date = trim((string)($_POST['event_date'] ?? ''));
    if (mb_strlen($name) < 3 || mb_strlen($name) > 120) {
        flash('error', 'The event name must have 3 to 120 characters.');
    } elseif ($date !== '' && !valid_date($date)) {
        flash('error', 'The event date is not a valid date.');
    } elseif (q('SELECT 1 FROM events WHERE term_id = ? AND name = ?', [$term['id'], $name])->fetch()) {
        flash('error', 'An event with that name already exists in this term.');
    } else {
        q("INSERT INTO events (term_id, name, event_date, status, created_by) VALUES (?,?,?, 'draft', ?)", [$term['id'], $name, $date === '' ? null : $date, $me['id']]);
        $id = (int)db()->lastInsertId();
        audit((int)$me['id'], 'event_created', 'event', $id, ['name' => $name]);
        flash('ok', 'Event created. Set its fee next.');
        redirect('event', ['id' => $id]);
    }
    redirect('events');
}

$events = q("SELECT ev.*, f.id AS fee_id, f.amount AS fee_amount, f.status AS fee_status,
  (SELECT COUNT(*) FROM student_fees sf JOIN enrollments en ON en.id = sf.enrollment_id AND en.status = 'enrolled' WHERE sf.fee_id = f.id) AS charged,
  (SELECT COALESCE(ROUND(SUM(sf.amount_due - sf.exemption_amount) * 100), 0) FROM student_fees sf JOIN enrollments en ON en.id = sf.enrollment_id AND en.status = 'enrolled' WHERE sf.fee_id = f.id) AS target_c,
  (SELECT COALESCE(ROUND(SUM(a.amount) * 100), 0) FROM payment_allocations a JOIN payments p ON p.id = a.payment_id AND p.status = 'active' JOIN student_fees sf ON sf.id = a.student_fee_id WHERE sf.fee_id = f.id) AS collected_c
  FROM events ev LEFT JOIN fees f ON f.event_id = ev.id WHERE ev.term_id = ? ORDER BY ev.event_date IS NULL, ev.event_date, ev.id", [$term['id']])->fetchAll();
render('events', compact('term', 'events', 'canEdit'), 'Events and fees');
