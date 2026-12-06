<?php
// A student reports that their own mark on a closed attendance sheet is wrong (within 24 hours).
$me = require_login();
if ($me['base_role'] !== 'student' || !$me['student_id']) {
    http_response_code(403);
    render('error', ['code' => 403, 'message' => 'This page is for students.'], 'Not allowed');
    exit;
}
$term = current_term();
$sid = (int)($_GET['sheet'] ?? $_POST['sheet'] ?? 0);
$s = att_sheet_load($sid);
$en = $s ? q('SELECT id FROM enrollments WHERE student_id = ? AND term_id = ? AND section = ?', [$me['student_id'], $s['term_id'], $s['section']])->fetch() : null;
if (!$s || !$en || $s['status'] !== 'closed') {
    flash('error', 'That attendance record was not found.');
    redirect('myattendance');
}
$mark = q('SELECT status, note FROM attendance_marks WHERE sheet_id = ? AND enrollment_id = ?', [$sid, $en['id']])->fetch() ?: ['status' => null, 'note' => null];
if (q('SELECT 1 FROM attendance_disputes WHERE sheet_id = ? AND enrollment_id = ?', [$sid, $en['id']])->fetch()) {
    flash('info', 'You already reported this mark.');
    redirect('myattendance');
}
if (strtotime((string)$s['closed_at']) < time() - ATT_DISPUTE_HOURS * 3600) {
    flash('error', 'Reports are accepted only within ' . ATT_DISPUTE_HOURS . ' hours after the attendance was submitted. Talk to the program chair.');
    redirect('myattendance');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $wanted = (string)($_POST['wanted'] ?? '');
    $reason = mb_substr(norm_text((string)($_POST['reason'] ?? '')), 0, 255);
    if (!isset(ATT_STATUS[$wanted]) || $wanted === $mark['status']) {
        flash('error', 'Choose what your mark should be.');
        redirect('att_dispute', ['sheet' => $sid]);
    }
    if (mb_strlen($reason) < 10) {
        flash('error', 'Explain what happened (at least 10 characters), for example where you were and who saw you.');
        redirect('att_dispute', ['sheet' => $sid]);
    }
    try {
        q('INSERT INTO attendance_disputes (sheet_id, enrollment_id, student_id, current_status, wanted, reason, created_at) VALUES (?,?,?,?,?,?,?)',
            [$sid, $en['id'], $me['student_id'], $mark['status'], $wanted, $reason, now()]);
    } catch (Throwable $e) {
        flash('info', 'You already reported this mark.');
        redirect('myattendance');
    }
    $did = (int)db()->lastInsertId();
    audit((int)$me['id'], 'attendance_disputed', 'attendance', $sid, ['dispute' => $did, 'from' => $mark['status'], 'to' => $wanted]);
    notify_roles(['chair'], 'att_dispute', 'att_dispute', $did, 'Attendance report: ' . att_title($s), $s['section'] . ' · a student says their mark should be ' . ATT_STATUS[$wanted][0]);
    flash('ok', 'Report sent to the program chair. You will be notified of the decision.');
    redirect('myattendance');
}
render('att_dispute', compact('s', 'mark'), 'Report a wrong mark');
