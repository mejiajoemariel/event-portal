<?php
$me = require_role(['class_officer']);
$term = current_term();
if (!$me['section']) {
    render('error', ['code' => 403, 'message' => 'Your account has no section yet. Ask the administrator to set it.'], 'No section');
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $eid = (int)($_POST['event'] ?? 0);
    $ev = q("SELECT * FROM events WHERE id = ? AND term_id = ? AND status = 'open'", [$eid, $term['id']])->fetch();
    if (!$ev) {
        flash('error', 'That event is not open for attendance.');
        redirect('attendance');
    }
    if ($ev['event_date'] !== null && $ev['event_date'] > date('Y-m-d')) {
        flash('error', 'This event is on ' . fmt_date($ev['event_date']) . '. You can record attendance on the day of the event.');
        redirect('attendance');
    }
    try {
        q('INSERT INTO attendance_sheets (event_id, section, status, opened_by, opened_at) VALUES (?,?,?,?,?)', [$eid, $me['section'], 'open', $me['id'], now()]);
        $id = (int)db()->lastInsertId();
        audit((int)$me['id'], 'attendance_opened', 'attendance', $id, ['event' => $ev['name'], 'section' => $me['section']]);
    } catch (Throwable $e) {
        $id = (int)q('SELECT id FROM attendance_sheets WHERE event_id = ? AND section = ?', [$eid, $me['section']])->fetchColumn();
    }
    redirect('att_sheet', ['id' => $id]);
}
$events = q("SELECT ev.id, ev.name, ev.event_date, a.id AS sheet_id, a.status AS sheet_status
             FROM events ev LEFT JOIN attendance_sheets a ON a.event_id = ev.id AND a.section = ?
             WHERE ev.term_id = ? AND ev.status = 'open' ORDER BY ev.event_date IS NULL, ev.event_date DESC, ev.id DESC", [$me['section'], $term['id']])->fetchAll();
render('attendance', compact('term', 'events'), 'Take attendance');
