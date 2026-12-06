<?php
$me = require_role(['class_treasurer', 'treasurer', 'chair', 'auditor', 'org_adviser', 'admin']);
$term = current_term();
$where = 'b.term_id = ?';
$args = [$term['id']];
if ($me['role'] === 'class_treasurer') {
    $where .= ' AND b.section = ?';
    $args[] = $me['section'];
}
$status = (string)($_GET['status'] ?? '');
if (isset(BATCH_STATUS[$status])) {
    $where .= ' AND b.status = ?';
    $args[] = $status;
}
$batches = q("SELECT b.*, ev.name AS event_name, i.label AS inst_label, u.full_name AS opened_name,
                     (SELECT COALESCE(ROUND(SUM(p.amount) * 100), 0) FROM payments p WHERE p.batch_id = b.id AND p.status = 'active') AS active_c
              FROM collection_batches b JOIN events ev ON ev.id = b.event_id JOIN fee_installments i ON i.id = b.installment_id JOIN users u ON u.id = b.opened_by
              WHERE $where AND b.status <> 'discarded' ORDER BY FIELD(b.status, 'submitted', 'draft', 'received'), b.id DESC LIMIT 200", $args)->fetchAll();
$waiting = (int)q("SELECT COUNT(*) c FROM collection_batches WHERE term_id = ? AND status = 'submitted'", [$term['id']])->fetch()['c'];
render('collections', compact('term', 'batches', 'status', 'waiting'), 'Collection sheets');
