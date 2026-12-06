<?php
$me = require_role(['class_officer']);
$term = current_term();
if (!$me['section']) {
    render('error', ['code' => 403, 'message' => 'Your account has no section yet. Ask the administrator to set it.'], 'No section');
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $actId = (int)($_POST['activity'] ?? 0);
    $eid = (int)($_POST['event'] ?? 0);
    $closes = null;
    if ($actId) {                                                        // attendance for one activity: 20 minutes
        $a = act_load($actId);
        if (!$a || (int)$a['term_id'] !== (int)$term['id'] || $a['event_status'] !== 'open') {
            flash('error', 'That activity is not open for attendance.');
            redirect('attendance');
        }
        [$ok, $why] = act_open_window($a);
        if (!$ok) {
            flash('error', 'You cannot open this attendance now. ' . $why . '.');
            redirect('attendance');
        }
        $eid = (int)$a['event_id'];
        $closes = date('Y-m-d H:i:s', time() + ATT_WINDOW_MIN * 60);
        $label = $a['event_name'] . ' – ' . $a['name'];
    } else {                                                             // the whole event (events without activities)
        $ev = q("SELECT * FROM events WHERE id = ? AND term_id = ? AND status = 'open'", [$eid, $term['id']])->fetch();
        if (!$ev || q('SELECT 1 FROM event_activities WHERE event_id = ?', [$eid])->fetch()) {
            flash('error', 'That event is not open for attendance.');
            redirect('attendance');
        }
        if ($ev['event_date'] !== null && $ev['event_date'] > date('Y-m-d')) {
            flash('error', 'This event is on ' . fmt_date($ev['event_date']) . '. You can record attendance on the day of the event.');
            redirect('attendance');
        }
        $label = $ev['name'];
    }
    try {
        q('INSERT INTO attendance_sheets (event_id, activity_id, section, status, opened_by, opened_at, closes_at) VALUES (?,?,?,?,?,?,?)',
            [$eid, $actId, $me['section'], 'open', $me['id'], now(), $closes]);
        $id = (int)db()->lastInsertId();
        audit((int)$me['id'], 'attendance_opened', 'attendance', $id, ['event' => $label, 'section' => $me['section'], 'closes_at' => $closes]);
    } catch (Throwable $e) {
        $id = (int)q('SELECT id FROM attendance_sheets WHERE event_id = ? AND activity_id = ? AND section = ?', [$eid, $actId, $me['section']])->fetchColumn();
    }
    redirect('att_sheet', ['id' => $id]);
}
$events = q("SELECT ev.id, ev.name, ev.event_date, a.id AS sheet_id, a.status AS sheet_status,
                    (SELECT COUNT(*) FROM event_activities x WHERE x.event_id = ev.id) AS acts
             FROM events ev LEFT JOIN attendance_sheets a ON a.event_id = ev.id AND a.activity_id = 0 AND a.section = ?
             WHERE ev.term_id = ? AND ev.status = 'open' ORDER BY ev.event_date IS NULL, ev.event_date DESC, ev.id DESC", [$me['section'], $term['id']])->fetchAll();
$acts = q("SELECT act.*, ev.name AS event_name, s.id AS sheet_id, s.status AS sheet_status, s.closes_at, s.photo_path
           FROM event_activities act JOIN events ev ON ev.id = act.event_id AND ev.term_id = ? AND ev.status = 'open'
           LEFT JOIN attendance_sheets s ON s.activity_id = act.id AND s.section = ?
           ORDER BY act.starts_at, act.id", [$term['id'], $me['section']])->fetchAll();
foreach ($acts as &$a) {
    [$a['can_open'], $a['why']] = act_open_window($a);
}
unset($a);
render('attendance', compact('term', 'events', 'acts'), 'Take attendance');
