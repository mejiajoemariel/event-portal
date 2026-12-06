<?php
$me = require_role(['secretary', 'auditor', 'chair', 'treasurer', 'governor', 'vice_president', 'org_adviser']);
require_phase5($me);
if (!liq_ready()) {
    render('upgrade_needed', ['isAdmin' => false], 'System upgrade needed');
    exit;
}
$term = current_term();
$tabs = ['todo' => 'To prepare', 'audit' => 'Waiting for the auditor', 'returned' => 'Returned', 'approved' => 'Approved'];
$tab = isset($tabs[$_GET['show'] ?? '']) ? (string)$_GET['show'] : ($me['role'] === 'auditor' ? 'audit' : 'todo');
$base = "SELECT dr.id, dr.request_no, dr.purpose, dr.payee, dr.amount, dr.liquidated_amount, ev.name AS event_name, lr.status AS lstatus, lr.submitted_at, lr.audited_at, lr.revision,
         (SELECT COUNT(*) FROM liquidation_items li WHERE li.report_id = lr.id) AS n_items
         FROM disbursement_requests dr JOIN events ev ON ev.id = dr.event_id LEFT JOIN liquidation_reports lr ON lr.request_id = dr.id WHERE ev.term_id = ?";
$where = [
    'todo'     => " AND dr.status = 'released'",
    'audit'    => " AND lr.status = 'submitted'",
    'returned' => " AND lr.status = 'returned' AND dr.status = 'released'",
    'approved' => " AND lr.status = 'approved'",
][$tab];
$rows = q($base . $where . ' ORDER BY dr.id DESC LIMIT 200', [$term['id']])->fetchAll();
$counts = [];
foreach (array_keys($tabs) as $k) {
    $w = ['todo' => " AND dr.status = 'released'", 'audit' => " AND lr.status = 'submitted'", 'returned' => " AND lr.status = 'returned' AND dr.status = 'released'", 'approved' => " AND lr.status = 'approved'"][$k];
    $counts[$k] = (int)q("SELECT COUNT(*) c FROM disbursement_requests dr JOIN events ev ON ev.id = dr.event_id LEFT JOIN liquidation_reports lr ON lr.request_id = dr.id WHERE ev.term_id = ?" . $w, [$term['id']])->fetch()['c'];
}
$legacy = (int)q("SELECT COUNT(*) c FROM disbursement_requests dr JOIN events ev ON ev.id = dr.event_id LEFT JOIN liquidation_reports lr ON lr.request_id = dr.id
                  WHERE ev.term_id = ? AND dr.status = 'liquidated' AND lr.id IS NULL", [$term['id']])->fetch()['c'];
render('liquidations', compact('me', 'tabs', 'tab', 'rows', 'counts', 'legacy'), 'Liquidation reports');
