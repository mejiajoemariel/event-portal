<?php
declare(strict_types=1);

// Collection sheets: the class treasurer ticks who paid, counts the cash, submits; the organization treasurer receives the turnover.

const BATCH_STATUS = [
    'draft' => ['Draft', 'warn'], 'submitted' => ['Waiting for turnover', 'warn'], 'received' => ['Cash received', 'ok'], 'discarded' => ['Discarded', 'bad'],
];

function turnover_required(): bool
{
    return setting('require_turnover', '1') === '1';
}

function next_batch_no(): string
{
    q("INSERT IGNORE INTO settings (key_name, value) VALUES ('batch_seq', '0')");
    $n = (int)q("SELECT value FROM settings WHERE key_name = 'batch_seq' FOR UPDATE")->fetch()['value'] + 1;
    q("UPDATE settings SET value = ? WHERE key_name = 'batch_seq'", [(string)$n]);
    return 'C-' . str_pad((string)$n, 6, '0', STR_PAD_LEFT);
}

function batch_load(int $id, bool $lock = false): ?array
{
    $b = q('SELECT b.*, ev.name AS event_name, ev.status AS event_status, i.label AS inst_label, i.due_date, i.seq,
                   u.full_name AS opened_name, r.full_name AS received_name
            FROM collection_batches b JOIN events ev ON ev.id = b.event_id JOIN fee_installments i ON i.id = b.installment_id
            JOIN users u ON u.id = b.opened_by LEFT JOIN users r ON r.id = b.received_by
            WHERE b.id = ?' . ($lock ? ' FOR UPDATE' : ''), [$id])->fetch();
    return $b ?: null;
}

/** The class treasurer who opened a draft is the only one who may tick it. */
function batch_can_work(array $b, array $u): bool
{
    return $u['role'] === 'class_treasurer' && $b['status'] === 'draft' && (int)$b['opened_by'] === (int)$u['id'] && $b['section'] === $u['section'];
}

function batch_can_view(array $b, array $u): bool
{
    if (in_array($u['role'], ['treasurer', 'chair', 'auditor', 'org_adviser', 'admin'], true)) {
        return true;
    }
    return $u['role'] === 'class_treasurer' && $b['section'] === $u['section'];
}

/** One student's rows for a sheet: what is due up to this installment and the whole balance. */
function sheet_rows(array $b, array $u): array
{
    $rows = [];
    $list = q("SELECT en.id AS eid, s.id AS sid, (s.photo_path IS NOT NULL) AS has_photo, s.student_no, s.lastname, s.firstname,
                      sf.id AS sf_id, m.batch_id AS ticked, m.other_amount
               FROM enrollments en JOIN students s ON s.id = en.student_id
               LEFT JOIN student_fees sf ON sf.enrollment_id = en.id AND sf.fee_id = (SELECT fee_id FROM fee_installments WHERE id = ?)
               LEFT JOIN collection_marks m ON m.batch_id = ? AND m.enrollment_id = en.id
               WHERE en.term_id = ? AND en.section = ? AND en.status = 'enrolled'
               ORDER BY s.lastname, s.firstname", [$b['installment_id'], $b['id'], $b['term_id'], $b['section']])->fetchAll();
    foreach ($list as $r) {
        $due = 0;
        $bal = 0;
        if ($r['sf_id']) {
            $d = student_fee_detail((int)$r['sf_id']);
            $bal = max(0, $d['balance_c']);
            foreach ($d['schedule'] as $inst) {
                if ((int)$inst['seq'] <= (int)$b['seq']) {
                    $due += max(0, $inst['eff'] - $inst['covered']);
                }
            }
            $due = min($due, $bal);
        }
        $other = $r['other_amount'] !== null ? dbc((string)$r['other_amount']) : null;
        $own = $u['base_role'] === 'student' && (int)$u['student_id'] === (int)$r['sid'];
        $state = $own ? 'own' : ($bal <= 0 ? 'paid' : ($r['ticked'] && ($due > 0 || $other !== null) ? 'ticked' : ($due <= 0 ? 'notdue' : 'open')));
        $r['due_c'] = $due;
        $r['bal_c'] = $bal;
        $r['other_c'] = $other;
        $r['amount_c'] = $state === 'ticked' ? ($other ?? $due) : 0;
        $r['state'] = $state;
        $rows[] = $r;
    }
    return $rows;
}

function batch_totals(array $rows): array
{
    $n = 0;
    $t = 0;
    foreach ($rows as $r) {
        if ($r['state'] === 'ticked') {
            $n++;
            $t += $r['amount_c'];
        }
    }
    return ['count' => $n, 'total' => $t];
}

function wants_json(): bool
{
    return str_contains((string)($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
}

function json_out(array $data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Submits a draft sheet: every tick becomes a receipt, or nothing does.
 * $expectC is the total the treasurer saw on the review page; $countedC the cash they counted.
 */
function submit_batch(int $batchId, array $u, int $countedC, int $expectC): array
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $b = batch_load($batchId, true);
        if (!$b || !batch_can_work($b, $u)) {
            throw new RuntimeException('This sheet is no longer open for you.');
        }
        if ($b['event_status'] !== 'open') {
            throw new RuntimeException('This event is not open for collection.');
        }
        $rows = sheet_rows($b, $u);
        $stale = [];
        foreach (q('SELECT enrollment_id FROM collection_marks WHERE batch_id = ?', [$batchId]) as $m) {
            $row = null;
            foreach ($rows as $r) {
                if ((int)$r['eid'] === (int)$m['enrollment_id']) {
                    $row = $r;
                }
            }
            if (!$row || $row['state'] !== 'ticked' || ($row['other_c'] !== null && $row['other_c'] > $row['bal_c'])) {
                $stale[] = $row ? $row['lastname'] . ', ' . $row['firstname'] : 'a student who left the section';
            }
        }
        if ($stale) {
            throw new RuntimeException('Their balance changed since you ticked (already paid, or no longer enrolled): ' . implode('; ', $stale) . '. Untick them and review again.');
        }
        $tot = batch_totals($rows);
        if ($tot['count'] === 0) {
            throw new RuntimeException('Nobody is ticked yet.');
        }
        if ($tot['total'] !== $expectC) {
            throw new RuntimeException('The amounts changed since your review (now ' . money($tot['total']) . ', you saw ' . money($expectC) . '). Please review again.');
        }
        if ($countedC !== $tot['total']) {
            $diff = $countedC - $tot['total'];
            throw new RuntimeException('You counted ' . money($countedC) . ' but the ticks add up to ' . money($tot['total']) . ' (' . ($diff > 0 ? 'cash is MORE by ' : 'cash is SHORT by ') . money(abs($diff)) . '). Recount the cash, or fix the ticks. Nothing was saved.');
        }
        foreach ($rows as $r) {
            if ($r['state'] === 'ticked') {
                record_payment((int)$r['eid'], (int)$r['sf_id'], $r['amount_c'], date('Y-m-d'), 'Collected on sheet ' . $b['batch_no'], (int)$u['id'], $batchId, false);
            }
        }
        q("UPDATE collection_batches SET status = 'submitted', counted_cash = ?, total = ?, student_count = ?, submitted_at = ?, active_key = NULL WHERE id = ?",
            [db_amt($countedC), db_amt($tot['total']), $tot['count'], now(), $batchId]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e instanceof RuntimeException ? $e : new RuntimeException('The sheet could not be submitted. Nothing was recorded.', 0, $e);
    }
    audit((int)$u['id'], 'batch_submitted', 'batch', $batchId, ['batch' => $b['batch_no'], 'students' => $tot['count'], 'total' => db_amt($tot['total']), 'counted' => db_amt($countedC)]);
    notify_roles(['treasurer'], 'turnover', 'batch', $batchId, 'Collection sheet ' . $b['batch_no'] . ' is waiting for turnover',
        'Section ' . ($b['section'] ?? '') . ' · ' . money($countedC) . ' counted by ' . $u['full_name'], (int)$u['id']);
    return $tot;
}

/** What the sheet's active receipts add up to now (voided receipts drop out). */
function batch_active_total(int $batchId): int
{
    return (int)q("SELECT COALESCE(ROUND(SUM(amount) * 100), 0) c FROM payments WHERE batch_id = ? AND status = 'active'", [$batchId])->fetch()['c'];
}

/**
 * How collection-sheet cash changes the spendable fund:
 * pending = receipts on submitted sheets whose cash has not been handed to the organization treasurer (only when turnover is required);
 * variance = (receipts - cash actually received) on received sheets, so the fund always uses the cash really in hand.
 * @return array{pending:int,variance:int}
 */
function turnover_effects(int $termId, int $eventId = 0): array
{
    if (!phase6_ready()) {
        return ['pending' => 0, 'variance' => 0];
    }
    $ev = $eventId ? ' AND b.event_id = ?' : '';
    $args = $eventId ? [$termId, $eventId] : [$termId];
    $pending = 0;
    if (turnover_required()) {
        $pending = (int)q("SELECT COALESCE(ROUND(SUM(p.amount) * 100), 0) c FROM payments p JOIN collection_batches b ON b.id = p.batch_id
                           WHERE p.status = 'active' AND b.status = 'submitted' AND b.term_id = ?$ev", $args)->fetch()['c'];
    }
    $variance = (int)q("SELECT COALESCE(ROUND(SUM(t.vt - t.received_cash) * 100), 0) c FROM (
                          SELECT b.received_cash, (SELECT COALESCE(SUM(p.amount), 0) FROM payments p WHERE p.batch_id = b.id AND p.status = 'active') AS vt
                          FROM collection_batches b WHERE b.status = 'received' AND b.term_id = ?$ev) t", $args)->fetch()['c'];
    return ['pending' => $pending, 'variance' => $variance];
}
