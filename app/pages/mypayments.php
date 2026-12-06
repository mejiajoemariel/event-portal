<?php
$me = require_login();
if ($me['base_role'] !== 'student') {
    http_response_code(403);
    render('error', ['code' => 403, 'message' => 'This page is for students.'], 'Not allowed');
    exit;
}
$term = current_term();
$sum = student_summary((int)$me['student_id'], (int)$term['id']);
$payments = [];
if ($sum) {
    $payments = q("SELECT p.id, p.receipt_no, p.paid_at, p.amount, p.status, ev.name AS event_name
        FROM payments p
        LEFT JOIN (SELECT DISTINCT payment_id, student_fee_id FROM payment_allocations) al ON al.payment_id = p.id
        LEFT JOIN student_fees sf ON sf.id = al.student_fee_id LEFT JOIN fees f ON f.id = sf.fee_id LEFT JOIN events ev ON ev.id = f.event_id
        WHERE p.enrollment_id = ? ORDER BY p.id DESC", [$sum['enrollment']['id']])->fetchAll();
}
render('mypayments', compact('term', 'sum', 'payments'), 'My payments');
