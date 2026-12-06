<?php
require_role(['admin', 'auditor', 'chair', 'org_adviser']);
$action = trim((string)($_GET['action'] ?? ''));
$page = max(1, (int)($_GET['n'] ?? 1));
$per = 50;
$where = $action !== '' ? 'WHERE a.action = ?' : '';
$params = $action !== '' ? [$action] : [];
$total = (int)q("SELECT COUNT(*) c FROM audit_log a $where", $params)->fetch()['c'];
$off = ($page - 1) * $per;
$rows = q("SELECT a.*, u.username FROM audit_log a LEFT JOIN users u ON u.id = a.user_id $where ORDER BY a.id DESC LIMIT $per OFFSET $off", $params)->fetchAll();
$actions = q('SELECT DISTINCT action FROM audit_log ORDER BY action')->fetchAll(PDO::FETCH_COLUMN);
render('audit', ['rows' => $rows, 'actions' => $actions, 'action' => $action, 'page' => $page, 'pages' => max(1, (int)ceil($total / $per)), 'total' => $total], 'Audit log');
