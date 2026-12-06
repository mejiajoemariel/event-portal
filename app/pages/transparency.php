<?php
$me = require_login();
$term = current_term();
$d = collection_data((int)$term['id']);
$spentBy = [];
foreach (q("SELECT dr.event_id, ROUND(SUM(" . spent_expr('dr') . ") * 100) AS c FROM disbursement_requests dr WHERE dr.status IN ('released', 'liquidated') GROUP BY dr.event_id")->fetchAll() as $r) {
    $spentBy[(int)$r['event_id']] = (int)$r['c'];
}
$cashBy = [];
foreach (q("SELECT f.event_id, COALESCE(ROUND(SUM(a.amount) * 100), 0) AS c
            FROM payment_allocations a JOIN payments p ON p.id = a.payment_id AND p.status = 'active'
            JOIN student_fees sf ON sf.id = a.student_fee_id JOIN fees f ON f.id = sf.fee_id GROUP BY f.event_id")->fetchAll() as $r) {
    $cashBy[(int)$r['event_id']] = (int)$r['c'];
}
$expenses = q("SELECT dr.category, dr.purpose, " . spent_expr('dr') . " AS amount, dr.released_at, ev.name AS event_name
               FROM disbursement_requests dr JOIN events ev ON ev.id = dr.event_id
               WHERE ev.term_id = ? AND dr.status IN ('released', 'liquidated') ORDER BY dr.released_at DESC, dr.id DESC LIMIT 100", [$term['id']])->fetchAll();
render('transparency', compact('term', 'd', 'spentBy', 'cashBy', 'expenses'), 'Where the money goes');
