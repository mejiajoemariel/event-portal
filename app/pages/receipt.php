<?php
$me = require_login();
$id = (int)($_GET['id'] ?? 0);
$p = q("SELECT p.*, s.student_no, s.lastname, s.firstname, s.middlename, s.id AS sid, en.section, en.term_id, u.full_name AS received_by_name, vu.full_name AS voided_by_name
        FROM payments p JOIN enrollments en ON en.id = p.enrollment_id JOIN students s ON s.id = en.student_id
        JOIN users u ON u.id = p.received_by LEFT JOIN users vu ON vu.id = p.voided_by WHERE p.id = ?", [$id])->fetch();
$staff = ['treasurer', 'chair', 'auditor', 'org_adviser', 'admin'];
$batch = $p && !empty($p['batch_id']) ? batch_load((int)$p['batch_id']) : null;
$sectionOfficer = $me['role'] === 'class_treasurer' && $batch && $batch['section'] === $me['section'];
$own = $me['base_role'] === 'student' && $p && (int)$me['student_id'] === (int)$p['sid'];
if (!$p || (!in_array($me['role'], $staff, true) && !$own && !$sectionOfficer)) {
    http_response_code($p ? 403 : 404);
    render('error', ['code' => $p ? 403 : 404, 'message' => $p ? 'You cannot open this receipt.' : 'Receipt not found.'], 'Receipt');
    exit;
}
$canVoid = $p['status'] === 'active' && ($me['role'] === 'treasurer' || ($sectionOfficer && $batch['status'] === 'submitted'));
$err = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (!$canVoid) {
        http_response_code(403);
        exit('Not allowed.');
    }
    $reason = norm_text((string)($_POST['reason'] ?? ''));
    if (mb_strlen($reason) < 5 || mb_strlen($reason) > 160) {
        $err = 'Give the reason for voiding (5 to 160 characters).';
    } else {
        try {
            void_payment($id, $reason, (int)$me['id']);
            flash('ok', 'Receipt ' . $p['receipt_no'] . ' was voided. The student\'s balance is restored.');
            redirect('receipt', ['id' => $id]);
        } catch (RuntimeException $e) {
            $err = $e->getMessage();
        }
    }
}
$lines = q("SELECT a.amount, i.label, i.due_date, ev.name AS event_name, a.student_fee_id
            FROM payment_allocations a JOIN fee_installments i ON i.id = a.installment_id
            JOIN student_fees sf ON sf.id = a.student_fee_id JOIN fees f ON f.id = sf.fee_id JOIN events ev ON ev.id = f.event_id
            WHERE a.payment_id = ? ORDER BY i.seq", [$id])->fetchAll();
$after = null;
if ($lines) {
    $d = student_fee_detail((int)$lines[0]['student_fee_id']);
    $after = $d ? ['balance_c' => $d['balance_c'], 'event' => $d['event_name']] : null;
}
$org = setting('org_name', (string)cfg('app', 'name'));
render('receipt', compact('me', 'p', 'lines', 'after', 'canVoid', 'err', 'org'), 'Receipt ' . $p['receipt_no']);
