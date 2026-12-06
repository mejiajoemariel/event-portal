<?php
// Program chair: students' reports of a wrong attendance mark. Accepting changes the mark; both are recorded.
$me = require_role(['chair', 'admin', 'org_adviser', 'auditor']);
$canDecide = in_array($me['role'], ['chair', 'admin'], true);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    $decision = (string)($_POST['decision'] ?? '');
    $note = mb_substr(norm_text((string)($_POST['note'] ?? '')), 0, 255);
    $pdo = db();
    $pdo->beginTransaction();
    $d = q("SELECT * FROM attendance_disputes WHERE id = ? AND status = 'open' FOR UPDATE", [$id])->fetch();
    $err = null;
    if (!$canDecide) {
        $err = 'Only the program chair decides on reports.';
    } elseif (!$d) {
        $err = 'That report was already decided.';
    } elseif (!in_array($decision, ['accept', 'reject'], true)) {
        $err = 'Choose Accept or Reject.';
    } elseif ($decision === 'reject' && mb_strlen($note) < 5) {
        $err = 'Give the reason for rejecting (at least 5 characters). The student sees it.';
    }
    if ($err) {
        $pdo->rollBack();
        flash('error', $err);
        redirect('att_disputes');
    }
    $s = att_sheet_load((int)$d['sheet_id']);
    if ($decision === 'accept') {
        q('INSERT INTO attendance_marks (sheet_id, enrollment_id, status, note, marked_by, marked_at) VALUES (?,?,?,?,?,?)
           ON DUPLICATE KEY UPDATE status = VALUES(status), note = VALUES(note), marked_by = VALUES(marked_by), marked_at = VALUES(marked_at)',
            [$d['sheet_id'], $d['enrollment_id'], $d['wanted'], 'Corrected by the program chair after the student\'s report', $me['id'], now()]);
    }
    q('UPDATE attendance_disputes SET status = ?, resolved_by = ?, resolved_at = ?, resolve_note = ? WHERE id = ?',
        [$decision === 'accept' ? 'accepted' : 'rejected', $me['id'], now(), $note !== '' ? $note : null, $id]);
    audit((int)$me['id'], $decision === 'accept' ? 'attendance_dispute_accepted' : 'attendance_dispute_rejected', 'attendance', $d['sheet_id'],
        ['dispute' => $id, 'section' => $s['section'] ?? '', 'from' => $d['current_status'], 'to' => $d['wanted'], 'note' => $note]);
    $pdo->commit();
    $uid = (int)q('SELECT id FROM users WHERE student_id = ? AND is_active = 1 ORDER BY id LIMIT 1', [$d['student_id']])->fetchColumn();
    notif_clear('att_dispute', $id, ['att_dispute']);
    notify_users([$uid], 'att_dispute_done', 'att_dispute', $id, $decision === 'accept' ? 'Your attendance was corrected' : 'Your attendance report was not accepted',
        ($s ? att_title($s) : '') . ($note !== '' ? ' · ' . $note : ''));
    flash('ok', $decision === 'accept' ? 'Accepted. The mark was changed and the student was notified.' : 'Rejected. The student was notified.');
    redirect('att_disputes');
}
$show = ($_GET['show'] ?? 'open') === 'all' ? 'all' : 'open';
$rows = q("SELECT d.*, st.student_no, st.lastname, st.firstname, st.id AS sid, (st.photo_path IS NOT NULL) AS has_photo, sh.section, sh.photo_path AS gphoto, sh.closed_at,
                  ev.name AS event_name, act.name AS act_name, act.starts_at, mk.status AS mark_now, u.full_name AS marked_by_name, r.full_name AS resolver
           FROM attendance_disputes d JOIN students st ON st.id = d.student_id JOIN attendance_sheets sh ON sh.id = d.sheet_id
           JOIN events ev ON ev.id = sh.event_id LEFT JOIN event_activities act ON act.id = sh.activity_id
           LEFT JOIN attendance_marks mk ON mk.sheet_id = d.sheet_id AND mk.enrollment_id = d.enrollment_id
           LEFT JOIN users u ON u.id = sh.opened_by LEFT JOIN users r ON r.id = d.resolved_by
           " . ($show === 'open' ? "WHERE d.status = 'open'" : '') . "
           ORDER BY d.status = 'open' DESC, d.created_at DESC LIMIT 300")->fetchAll();
// How often each class president's marks were corrected (accepted reports), as a credibility signal.
$byPres = q("SELECT u.full_name, sh.section, COUNT(*) AS n FROM attendance_disputes d JOIN attendance_sheets sh ON sh.id = d.sheet_id JOIN users u ON u.id = sh.opened_by
             WHERE d.status = 'accepted' GROUP BY u.id, u.full_name, sh.section ORDER BY n DESC LIMIT 20")->fetchAll();
render('att_disputes', compact('rows', 'show', 'canDecide', 'byPres'), 'Attendance reports from students');
