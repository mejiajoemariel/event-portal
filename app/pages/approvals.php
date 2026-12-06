<?php
$me = require_role(APPROVER_ROLES);
require_phase5($me);
$role = $me['role'];
$pending = q("SELECT dr.*, ev.name AS event_name, u.full_name AS requester,
      (SELECT COUNT(*) FROM attachments t WHERE t.owner_type = 'disbursement' AND t.owner_id = dr.id) AS files
   FROM disbursement_requests dr JOIN events ev ON ev.id = dr.event_id JOIN users u ON u.id = dr.requested_by
   WHERE dr.route = 'full' AND dr.status = 'requested'
     AND NOT EXISTS (SELECT 1 FROM disbursement_approvals a WHERE a.request_id = dr.id AND a.role = ?)
   ORDER BY dr.id", [$role])->fetchAll();
$ready = array_values(array_filter($pending, static fn($r) => $r['kind'] === 'advance' || (int)$r['files'] > 0));
$waiting = array_values(array_filter($pending, static fn($r) => !($r['kind'] === 'advance' || (int)$r['files'] > 0)));
$decided = q("SELECT dr.*, ev.name AS event_name, a.decision, a.decided_at, a.remarks AS my_remarks
   FROM disbursement_approvals a JOIN disbursement_requests dr ON dr.id = a.request_id JOIN events ev ON ev.id = dr.event_id
   WHERE a.role = ? ORDER BY a.decided_at DESC LIMIT 15", [$role])->fetchAll();
render('approvals', compact('me', 'ready', 'waiting', 'decided'), 'Approve disbursements');
