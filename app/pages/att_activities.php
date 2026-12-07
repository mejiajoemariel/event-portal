<?php
// Program chair: the activities of an event (date, time and venue). Class presidents take attendance per activity.
$me = require_role(['chair', 'admin', 'org_adviser', 'auditor']);
$canEdit = in_array($me['role'], ['chair', 'admin'], true);
$term = current_term();
$events = q("SELECT id, name, event_date, status FROM events WHERE term_id = ? AND status <> 'closed' ORDER BY status = 'open' DESC, event_date IS NULL, event_date DESC, id DESC", [$term['id']])->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (!$canEdit) {
        flash('error', 'Only the program chair can change activities.');
        redirect('att_activities');
    }
    $action = (string)($_POST['action'] ?? '');
    $id = (int)($_POST['id'] ?? 0);
    if ($action === 'delete') {
        $a = act_load($id);
        if (!$a) {
            redirect('att_activities');
        }
        if (q('SELECT 1 FROM attendance_sheets WHERE activity_id = ?', [$id])->fetch()) {
            flash('error', 'Attendance was already taken for this activity, so it cannot be deleted.');
        } else {
            q('DELETE FROM event_activities WHERE id = ?', [$id]);
            audit((int)$me['id'], 'activity_deleted', 'activity', $id, ['event' => $a['event_name'], 'name' => $a['name'], 'starts_at' => $a['starts_at']]);
            flash('ok', 'Activity deleted.');
        }
        redirect('att_activities', ['event' => $a['event_id']]);
    }
    // add or edit
    $eid = (int)($_POST['event'] ?? 0);
    $name = mb_substr(norm_text((string)($_POST['name'] ?? '')), 0, 100);
    $venue = mb_substr(norm_text((string)($_POST['venue'] ?? '')), 0, 120);
    $date = (string)($_POST['date'] ?? '');
    $time = (string)($_POST['time'] ?? '');
    $ev = q("SELECT * FROM events WHERE id = ? AND term_id = ? AND status <> 'closed'", [$eid, $term['id']])->fetch();
    $dt = DateTime::createFromFormat('Y-m-d H:i', $date . ' ' . $time);
    $err = null;
    if (!$ev) {
        $err = 'Choose an event of this term.';
    } elseif (mb_strlen($name) < 3) {
        $err = 'Give the activity a name (at least 3 characters).';
    } elseif (!$dt || $dt->format('Y-m-d H:i') !== $date . ' ' . $time) {
        $err = 'Enter a valid date and time.';
    } elseif (mb_strlen($venue) < 2) {
        $err = 'Enter the venue.';
    } elseif ($dt->format('Y-m-d H:i:00') <= now() && !($id && ($old = act_load($id)) && $old['starts_at'] === $dt->format('Y-m-d H:i:00'))) {
        $err = 'The start time has already passed. Attendance opens at the start time, so choose a time later than now.';
    }
    if ($err) {
        flash('error', $err);
        redirect('att_activities', ['event' => $eid] + ($id ? ['edit' => $id] : []));
    }
    $startsAt = $dt->format('Y-m-d H:i:00');
    if ($id) {
        $a = act_load($id);
        if (!$a) {
            redirect('att_activities', ['event' => $eid]);
        }
        $taken = (bool)q('SELECT 1 FROM attendance_sheets WHERE activity_id = ?', [$id])->fetch();
        if ($taken && (int)$a['event_id'] !== $eid) {
            flash('error', 'Attendance was already taken for this activity, so it cannot move to another event.');
            redirect('att_activities', ['event' => $a['event_id'], 'edit' => $id]);
        }
        if ($taken && $startsAt !== $a['starts_at']) {
            flash('error', 'Attendance was already taken for this activity, so its date and time can no longer change. You can still fix the name or venue.');
            redirect('att_activities', ['event' => $eid, 'edit' => $id]);
        }
        q('UPDATE event_activities SET event_id = ?, name = ?, starts_at = ?, venue = ? WHERE id = ?', [$eid, $name, $startsAt, $venue, $id]);
        audit((int)$me['id'], 'activity_updated', 'activity', $id, ['event' => $ev['name'], 'from' => [$a['event_name'], $a['name'], $a['starts_at'], $a['venue']], 'to' => [$ev['name'], $name, $startsAt, $venue]]);
        flash('ok', 'Activity updated.');
    } else {
        q('INSERT INTO event_activities (event_id, name, starts_at, venue, created_by, created_at) VALUES (?,?,?,?,?,?)', [$eid, $name, $startsAt, $venue, $me['id'], now()]);
        $nid = (int)db()->lastInsertId();
        audit((int)$me['id'], 'activity_added', 'activity', $nid, ['event' => $ev['name'], 'name' => $name, 'starts_at' => $startsAt, 'venue' => $venue]);
        notify_roles(['class_officer'], 'activity', 'activity', $nid, 'New activity: ' . $name, $ev['name'] . ' · ' . fmt_dt($startsAt) . ' · ' . $venue . ' · attendance opens at the start time for ' . ATT_WINDOW_MIN . ' minutes');
        flash('ok', 'Activity added. Attendance opens by itself at ' . fmt_dt($startsAt) . ' and closes ' . ATT_WINDOW_MIN . ' minutes later.');
    }
    redirect('att_activities', ['event' => $eid]);
}

$evId = (int)($_GET['event'] ?? ($events[0]['id'] ?? 0));
$ev = null;
foreach ($events as $x) {
    if ((int)$x['id'] === $evId) {
        $ev = $x;
    }
}
$acts = [];
$sectionCount = (int)q("SELECT COUNT(DISTINCT section) FROM enrollments WHERE term_id = ? AND status = 'enrolled'", [$term['id']])->fetchColumn();
if ($ev) {
    $acts = q("SELECT a.*, (SELECT COUNT(*) FROM attendance_sheets s WHERE s.activity_id = a.id) AS sheets,
                      (SELECT COUNT(*) FROM attendance_sheets s WHERE s.activity_id = a.id AND s.status = 'closed') AS closed
               FROM event_activities a WHERE a.event_id = ? ORDER BY a.starts_at, a.id", [$evId])->fetchAll();
}
$edit = null;
if (isset($_GET['edit'])) {
    foreach ($acts as $a) {
        if ((int)$a['id'] === (int)$_GET['edit']) {
            $edit = $a;
        }
    }
}
render('att_activities', compact('term', 'events', 'ev', 'acts', 'edit', 'canEdit', 'sectionCount'), 'Activities');
