<?php
$me = require_role(['class_treasurer', 'treasurer', 'chair', 'auditor', 'org_adviser', 'admin']);
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$b = batch_load($id);
if (!$b || !batch_can_view($b, $me)) {
    http_response_code(404);
    render('error', ['code' => 404, 'message' => 'Sheet not found.'], 'Not found');
    exit;
}
$err = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'discard') {
        $pdo = db();
        $pdo->beginTransaction();
        $x = batch_load($id, true);
        if ($x && batch_can_work($x, $me)) {
            q('DELETE FROM collection_marks WHERE batch_id = ?', [$id]);
            q("UPDATE collection_batches SET status = 'discarded', active_key = NULL WHERE id = ?", [$id]);
            $pdo->commit();
            audit((int)$me['id'], 'batch_discarded', 'batch', $id, ['batch' => $b['batch_no']]);
            flash('ok', 'The draft sheet was discarded. Nothing was recorded.');
            redirect('collect');
        }
        $pdo->rollBack();
        $err = 'Only the treasurer who opened a draft can discard it.';
    } elseif ($action === 'receive') {
        if ($me['role'] !== 'treasurer') {
            http_response_code(403);
            exit('Not allowed.');
        }
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $x = batch_load($id, true);
            if (!$x || $x['status'] !== 'submitted') {
                throw new RuntimeException('This sheet is not waiting for turnover.');
            }
            $expected = batch_active_total($id);
            $got = cents((string)($_POST['received'] ?? ''));
            $note = norm_text((string)($_POST['note'] ?? ''));
            if ($got === null) {
                throw new RuntimeException('Type the cash you received from the class treasurer.');
            }
            if (empty($_POST['confirm'])) {
                throw new RuntimeException('Tick the box to confirm you counted the cash.');
            }
            if ($got !== $expected && (mb_strlen($note) < 5 || mb_strlen($note) > 255)) {
                throw new RuntimeException('The cash (' . money($got) . ') does not match the receipts (' . money($expected) . '). Explain the difference in the note (5 to 255 characters).');
            }
            q("UPDATE collection_batches SET status = 'received', received_by = ?, received_at = ?, received_cash = ?, variance_note = ? WHERE id = ?",
                [$me['id'], now(), db_amt($got), $got === $expected ? null : $note, $id]);
            $pdo->commit();
            notif_clear('batch', $id, ['turnover']);
            audit((int)$me['id'], 'turnover_received', 'batch', $id, ['batch' => $b['batch_no'], 'expected' => db_amt($expected), 'received' => db_amt($got)] + ($got !== $expected ? ['note' => $note] : []));
            flash($got === $expected ? 'ok' : 'info', $got === $expected ? 'Turnover received. The cash is now in the event fund.' : 'Turnover received with a difference of ' . money($got - $expected) . '. The fund uses the cash actually received.');
            redirect('collection', ['id' => $id]);
        } catch (RuntimeException $e) {
            $pdo->rollBack();
            $err = $e->getMessage();
        }
    }
    $b = batch_load($id);
}
$pays = q("SELECT p.id, p.receipt_no, p.amount, p.status, s.student_no, s.lastname, s.firstname
           FROM payments p JOIN enrollments en ON en.id = p.enrollment_id JOIN students s ON s.id = en.student_id
           WHERE p.batch_id = ? ORDER BY s.lastname, s.firstname", [$id])->fetchAll();
$active = batch_active_total($id);
render('collection', compact('b', 'pays', 'active', 'err', 'me'), 'Sheet ' . $b['batch_no']);
