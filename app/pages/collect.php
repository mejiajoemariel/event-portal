<?php
$me = require_role(['class_treasurer']);
$term = current_term();
sync_student_fees((int)$term['id']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $instId = (int)($_POST['installment'] ?? 0);
    $i = q("SELECT i.id, i.fee_id, f.event_id, ev.term_id FROM fee_installments i JOIN fees f ON f.id = i.fee_id AND f.status = 'approved'
            JOIN events ev ON ev.id = f.event_id AND ev.status = 'open' WHERE i.id = ?", [$instId])->fetch();
    if (!$i || (int)$i['term_id'] !== (int)$term['id']) {
        flash('error', 'That installment is not open for collection.');
        redirect('collect');
    }
    $draft = q("SELECT id FROM collection_batches WHERE event_id = ? AND section = ? AND status = 'draft'", [$i['event_id'], $me['section']])->fetch();
    if ($draft) {
        flash('info', 'You already have an unfinished sheet for this event. Finish or discard it first.');
        redirect('sheet', ['id' => $draft['id']]);
    }
    $pdo = db();
    try {
        $pdo->beginTransaction();
        $no = next_batch_no();
        q("INSERT INTO collection_batches (batch_no, term_id, event_id, installment_id, section, status, opened_by, opened_at, active_key) VALUES (?,?,?,?,?,'draft',?,?,?)",
            [$no, $term['id'], $i['event_id'], $instId, $me['section'], $me['id'], now(), $i['event_id'] . '|' . $me['section']]);
        $id = (int)$pdo->lastInsertId();
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $draft = q("SELECT id FROM collection_batches WHERE event_id = ? AND section = ? AND status = 'draft'", [$i['event_id'], $me['section']])->fetch();
        if ($draft) {
            redirect('sheet', ['id' => $draft['id']]);
        }
        flash('error', 'The sheet could not be opened.');
        redirect('collect');
    }
    audit((int)$me['id'], 'batch_opened', 'batch', $id, ['batch' => $no, 'section' => $me['section']]);
    redirect('sheet', ['id' => $id]);
}

$events = q("SELECT ev.id, ev.name, ev.event_date FROM events ev JOIN fees f ON f.event_id = ev.id AND f.status = 'approved'
             WHERE ev.term_id = ? AND ev.status = 'open' ORDER BY ev.event_date IS NULL, ev.event_date, ev.id", [$term['id']])->fetchAll();
foreach ($events as &$ev) {
    $ev['insts'] = q('SELECT i.* FROM fee_installments i JOIN fees f ON f.id = i.fee_id WHERE f.event_id = ? ORDER BY i.seq', [$ev['id']])->fetchAll();
    $ev['draft'] = q("SELECT id, batch_no, installment_id FROM collection_batches WHERE event_id = ? AND section = ? AND status = 'draft'", [$ev['id'], $me['section']])->fetch() ?: null;
}
unset($ev);
render('collect', compact('term', 'events'), 'Collect by section');
