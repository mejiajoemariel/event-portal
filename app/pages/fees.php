<?php
require_role(['chair', 'treasurer', 'admin', 'auditor', 'org_adviser']);
$term = current_term();
$pending = q("SELECT ev.id, ev.name, ev.event_date, f.amount,
   (SELECT COUNT(*) FROM fee_installments i WHERE i.fee_id = f.id) AS parts
   FROM fees f JOIN events ev ON ev.id = f.event_id WHERE ev.term_id = ? AND f.status = 'pending' ORDER BY ev.event_date IS NULL, ev.event_date", [$term['id']])->fetchAll();
$approved = q("SELECT ev.id, ev.name, f.amount, f.approved_at, u.full_name AS approver
   FROM fees f JOIN events ev ON ev.id = f.event_id LEFT JOIN users u ON u.id = f.approved_by
   WHERE ev.term_id = ? AND f.status = 'approved' ORDER BY f.approved_at DESC", [$term['id']])->fetchAll();
$nofee = q('SELECT ev.id, ev.name FROM events ev LEFT JOIN fees f ON f.event_id = ev.id WHERE ev.term_id = ? AND f.id IS NULL ORDER BY ev.id', [$term['id']])->fetchAll();
render('fees', compact('term', 'pending', 'approved', 'nofee'), 'Approve fees');
