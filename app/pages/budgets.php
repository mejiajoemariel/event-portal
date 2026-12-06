<?php
$me = require_role(['chair', 'treasurer', 'governor', 'vice_president', 'org_adviser', 'auditor']);
require_phase5($me);
$term = current_term();
$canEdit = in_array($me['role'], ['chair', 'treasurer'], true);
$events = q('SELECT id, name FROM events WHERE term_id = ? ORDER BY event_date IS NULL, event_date, id', [$term['id']])->fetchAll();
$eventId = (int)($_GET['event'] ?? ($events[0]['id'] ?? 0));
if (!in_array($eventId, array_map('intval', array_column($events, 'id')), true)) {
    $eventId = (int)($events[0]['id'] ?? 0);
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $eventId) {
    csrf_check();
    if (!$canEdit) {
        http_response_code(403);
        exit('Not allowed.');
    }
    $eventId = (int)($_POST['event'] ?? 0);
    if (!in_array($eventId, array_map('intval', array_column($events, 'id')), true)) {
        redirect('budgets');
    }
    $planned = (array)($_POST['planned'] ?? []);
    $new = [];
    $bad = false;
    foreach (DISB_CATEGORIES as $i => $cat) {
        $v = trim((string)($planned[$i] ?? ''));
        if ($v === '') {
            continue;
        }
        $c = cents($v);
        if ($c === null || $c > 100000000) {
            $bad = true;
            break;
        }
        if ($c > 0) {
            $new[$cat] = $c;
        }
    }
    if ($bad) {
        flash('error', 'Each planned amount must be a number such as 1500 or 1500.50, or left empty.');
    } else {
        $old = [];
        foreach (q('SELECT category, planned_amount FROM budgets WHERE event_id = ?', [$eventId]) as $r) {
            $old[$r['category']] = $r['planned_amount'];
        }
        $pdo = db();
        $pdo->beginTransaction();
        q('DELETE FROM budgets WHERE event_id = ?', [$eventId]);
        foreach ($new as $cat => $c) {
            q('INSERT INTO budgets (event_id, category, planned_amount) VALUES (?,?,?)', [$eventId, $cat, db_amt($c)]);
        }
        $pdo->commit();
        audit((int)$me['id'], 'budget_saved', 'event', $eventId, ['old' => $old, 'new' => array_map('db_amt', $new)]);
        flash('ok', 'Budget saved.');
    }
    redirect('budgets', ['event' => $eventId]);
}
$plan = [];
$spent = [];
$promised = [];
if ($eventId) {
    foreach (q('SELECT category, ROUND(planned_amount * 100) AS c FROM budgets WHERE event_id = ?', [$eventId]) as $r) {
        $plan[$r['category']] = (int)$r['c'];
    }
    foreach (q("SELECT dr.category, COALESCE(ROUND(SUM(" . spent_expr('dr') . ") * 100), 0) AS c FROM disbursement_requests dr WHERE dr.event_id = ? AND dr.status IN ('released', 'liquidated') GROUP BY dr.category", [$eventId]) as $r) {
        $spent[$r['category']] = (int)$r['c'];
    }
    foreach (q("SELECT dr.category, COALESCE(ROUND(SUM(dr.amount) * 100), 0) AS c FROM disbursement_requests dr WHERE dr.event_id = ? AND dr.status IN ('approved', 'conforme') GROUP BY dr.category", [$eventId]) as $r) {
        $promised[$r['category']] = (int)$r['c'];
    }
}
$fund = $eventId ? event_fund($eventId) : null;
render('budgets', compact('me', 'term', 'events', 'eventId', 'canEdit', 'plan', 'spent', 'promised', 'fund'), 'Budgets and expenses');
