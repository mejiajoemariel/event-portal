<?php
$me = require_role(['treasurer']);
require_phase5($me);
$toSign = q("SELECT dr.*, ev.name AS event_name, u.full_name AS requester FROM disbursement_requests dr JOIN events ev ON ev.id = dr.event_id JOIN users u ON u.id = dr.requested_by
   WHERE dr.status = 'approved' ORDER BY dr.id")->fetchAll();
$returns = q("SELECT dr.*, ev.name AS event_name, u.full_name AS requester FROM disbursement_requests dr JOIN events ev ON ev.id = dr.event_id JOIN users u ON u.id = dr.requested_by
   WHERE dr.status = 'liquidated' AND dr.liquidated_amount IS NOT NULL AND dr.liquidated_amount < dr.amount AND dr.returned_at IS NULL ORDER BY dr.id")->fetchAll();
$ready = q("SELECT dr.*, ev.name AS event_name, u.full_name AS requester FROM disbursement_requests dr JOIN events ev ON ev.id = dr.event_id JOIN users u ON u.id = dr.requested_by
   WHERE dr.status IN ('conforme', 'released') ORDER BY dr.id")->fetchAll();
foreach ([&$toSign, &$returns, &$ready] as &$list) {
    foreach ($list as &$r) {
        $r['amount_c'] = dbc((string)$r['amount']);
    }
    unset($r);
}
unset($list);
render('conforme', compact('me', 'toSign', 'returns', 'ready'), 'Cash-out conforme');
