<?php
declare(strict_types=1);

// Money is handled in whole centavos (integers) so there are never rounding errors.

function cents(string $s): ?int
{
    $s = trim(str_replace('₱', '', $s));
    if (str_contains($s, ',')) {                                  // commas only as proper thousands separators: 1,250.50
        if (!preg_match('/^\d{1,3}(,\d{3})+(\.\d{1,2})?$/', $s)) {
            return null;
        }
        $s = str_replace(',', '', $s);
    }
    if (!preg_match('/^\d{1,9}(\.\d{1,2})?$/', $s)) {
        return null;
    }
    [$w, $f] = array_pad(explode('.', $s, 2), 2, '0');
    return (int)$w * 100 + (int)str_pad($f, 2, '0');
}

function money(int $c): string
{
    $sign = $c < 0 ? '-' : '';
    $c = abs($c);
    return $sign . '₱' . ($c % 100 === 0 ? number_format($c / 100, 0) : number_format($c / 100, 2));
}

function db_amt(int $c): string
{
    return sprintf('%d.%02d', intdiv($c, 100), $c % 100);
}

function dbc(?string $s): int
{
    return $s === null ? 0 : (cents($s) ?? 0);
}

function ordinal(int $n): string
{
    $suffix = ($n % 100 >= 11 && $n % 100 <= 13) ? 'th' : ([1 => 'st', 2 => 'nd', 3 => 'rd'][$n % 10] ?? 'th');
    return $n . $suffix;
}

function valid_date(string $s): bool
{
    $d = DateTime::createFromFormat('!Y-m-d', $s);
    return $d !== false && $d->format('Y-m-d') === $s;
}

function fmt_date(?string $d): string
{
    return $d ? date('M j, Y', strtotime($d)) : '';
}

// ---------- Fee schedule ----------
function fee_installments(int $feeId): array
{
    $rows = q('SELECT id, seq, label, due_date, amount FROM fee_installments WHERE fee_id = ? ORDER BY seq', [$feeId])->fetchAll();
    foreach ($rows as &$r) {
        $r['amount_c'] = dbc((string)$r['amount']);
    }
    return $rows;
}

/** Reads the fee form. Returns [amountCents|null, rows, errors]. */
function read_fee_form(array $post): array
{
    $errors = [];
    $amount = cents((string)($post['amount'] ?? ''));
    $rows = [];
    $labels = (array)($post['label'] ?? []);
    $dues = (array)($post['due'] ?? []);
    $amts = (array)($post['amt'] ?? []);
    for ($i = 0; $i < 6; $i++) {
        $l = trim((string)($labels[$i] ?? ''));
        $d = trim((string)($dues[$i] ?? ''));
        $a = trim((string)($amts[$i] ?? ''));
        if ($l === '' && $d === '' && $a === '') {
            continue;
        }
        $rows[] = ['label' => $l, 'due' => $d, 'amt' => $a];
    }
    if ($amount === null || $amount < 100 || $amount > 10000000) {
        $errors[] = 'Enter the fee as an amount from ₱1 to ₱100,000 (for example 300 or 300.50).';
    }
    if (!$rows) {
        $errors[] = 'Add at least one installment with a deadline.';
    }
    $sum = 0;
    $prev = '';
    foreach ($rows as $i => &$r) {
        $n = $i + 1;
        $r['amt_c'] = cents($r['amt']);
        if ($r['label'] === '') {
            $r['label'] = ordinal($n) . ' payment';
        }
        if (mb_strlen($r['label']) > 40) {
            $errors[] = "Installment $n: the name is longer than 40 characters.";
        }
        if (!valid_date($r['due'])) {
            $errors[] = "Installment $n: enter the deadline as a date.";
        } elseif ($prev !== '' && $r['due'] <= $prev) {
            $errors[] = "Installment $n: the deadline must be later than installment " . ($n - 1) . '.';
        } else {
            $prev = $r['due'];
        }
        if ($r['amt_c'] === null || $r['amt_c'] < 1) {
            $errors[] = "Installment $n: enter an amount greater than zero.";
        } else {
            $sum += $r['amt_c'];
        }
    }
    unset($r);
    if ($amount !== null && $rows && !$errors && $sum !== $amount) {
        $errors[] = 'The installments add up to ' . money($sum) . ' but the fee is ' . money($amount) . '. They must be equal.';
    }
    return [$amount, $rows, $errors];
}

/** Splits a fee evenly into $n installments; the last one takes any remainder. */
function even_split(int $totalC, int $n, string $firstDue, int $everyDays): array
{
    $base = intdiv($totalC, $n);
    $rows = [];
    for ($i = 0; $i < $n; $i++) {
        $rows[] = [
            'label' => ordinal($i + 1) . ' payment',
            'due'   => date('Y-m-d', strtotime($firstDue . ' +' . ($i * $everyDays) . ' days')),
            'amt'   => db_amt($i === $n - 1 ? $totalC - $base * ($n - 1) : $base),
        ];
    }
    return $rows;
}

// ---------- A student's account ----------
function paid_cents(int $studentFeeId): int
{
    $r = q("SELECT COALESCE(ROUND(SUM(a.amount) * 100), 0) AS c
            FROM payment_allocations a JOIN payments p ON p.id = a.payment_id AND p.status = 'active'
            WHERE a.student_fee_id = ?", [$studentFeeId])->fetch();
    return (int)$r['c'];
}

function schedule_status(string $due, int $eff, int $covered): string
{
    static $soon = null;
    $soon ??= (int)setting('due_soon_days', '7');
    if ($covered >= $eff) {
        return 'paid';
    }
    $today = date('Y-m-d');
    if ($due < $today) {
        return 'over';
    }
    if ($due <= date('Y-m-d', strtotime("+$soon days"))) {
        return 'soon';
    }
    return $covered > 0 ? 'part' : 'none';
}

/**
 * Installments after any exemption (taken from the last installments first), with how much of each
 * is covered when the total paid fills them oldest-first.
 */
function build_schedule(array $inst, int $exemptionC, int $paidC): array
{
    $rem = $exemptionC;
    for ($i = count($inst) - 1; $i >= 0; $i--) {
        $cut = min($rem, $inst[$i]['amount_c']);
        $inst[$i]['eff'] = $inst[$i]['amount_c'] - $cut;
        $rem -= $cut;
    }
    $left = $paidC;
    foreach ($inst as &$r) {
        $r['covered'] = max(0, min($r['eff'], $left));
        $left -= $r['covered'];
        $r['status'] = schedule_status((string)$r['due_date'], $r['eff'], $r['covered']);
    }
    return $inst;
}

function student_fee_detail(int $sfId): ?array
{
    $sf = q('SELECT sf.*, f.event_id, f.status AS fee_status, ev.name AS event_name, ev.status AS event_status, ev.term_id,
                    en.status AS enr_status, en.section, en.student_id
             FROM student_fees sf
             JOIN fees f ON f.id = sf.fee_id JOIN events ev ON ev.id = f.event_id JOIN enrollments en ON en.id = sf.enrollment_id
             WHERE sf.id = ?', [$sfId])->fetch();
    if (!$sf) {
        return null;
    }
    $due = dbc((string)$sf['amount_due']);
    $ex = dbc((string)$sf['exemption_amount']);
    $paid = paid_cents($sfId);
    $net = max(0, $due - $ex);
    $sf['due_c'] = $due;
    $sf['ex_c'] = $ex;
    $sf['net_c'] = $net;
    $sf['paid_c'] = $paid;
    $sf['balance_c'] = $net - $paid;
    $sf['schedule'] = build_schedule(fee_installments((int)$sf['fee_id']), $ex, $paid);
    return $sf;
}

/** All fee accounts of one enrollment (approved fees of that term). */
function enrollment_accounts(int $enrollmentId): array
{
    $ids = q("SELECT sf.id FROM student_fees sf JOIN fees f ON f.id = sf.fee_id AND f.status = 'approved'
              JOIN events ev ON ev.id = f.event_id WHERE sf.enrollment_id = ? ORDER BY ev.event_date IS NULL, ev.event_date, ev.id", [$enrollmentId])->fetchAll(PDO::FETCH_COLUMN);
    return array_values(array_filter(array_map(static fn($i) => student_fee_detail((int)$i), $ids)));
}

/** Makes sure every enrolled student of the term has a charge row for every approved fee. */
function sync_student_fees(int $termId): int
{
    $st = q("INSERT INTO student_fees (fee_id, enrollment_id, amount_due)
             SELECT f.id, en.id, f.amount
             FROM fees f JOIN events ev ON ev.id = f.event_id
             JOIN enrollments en ON en.term_id = ev.term_id AND en.status = 'enrolled'
             WHERE f.status = 'approved' AND ev.term_id = ?
               AND NOT EXISTS (SELECT 1 FROM student_fees x WHERE x.fee_id = f.id AND x.enrollment_id = en.id)", [$termId]);
    return $st->rowCount();
}

// ---------- Payments ----------
function next_receipt_no(): string
{
    q("INSERT IGNORE INTO settings (key_name, value) VALUES ('receipt_seq', '0')");
    $n = (int)q("SELECT value FROM settings WHERE key_name = 'receipt_seq' FOR UPDATE")->fetch()['value'] + 1;
    q("UPDATE settings SET value = ? WHERE key_name = 'receipt_seq'", [(string)$n]);
    return 'OR-' . str_pad((string)$n, 6, '0', STR_PAD_LEFT);
}

/** @return array{0:int,1:string} [payment id, receipt no.]. Throws RuntimeException with a message for the user. */
function record_payment(int $enrollmentId, int $studentFeeId, int $amountC, string $paidDate, string $notes, int $userId, ?int $batchId = null, bool $manageTx = true): array
{
    $pdo = db();
    if ($manageTx) {
        $pdo->beginTransaction();
    }
    try {
        $lock = q('SELECT id FROM student_fees WHERE id = ? AND enrollment_id = ? FOR UPDATE', [$studentFeeId, $enrollmentId])->fetch();
        $d = $lock ? student_fee_detail($studentFeeId) : null;
        if (!$d) {
            throw new RuntimeException('That fee does not belong to this student.');
        }
        if ($d['fee_status'] !== 'approved') {
            throw new RuntimeException('This fee is not approved yet.');
        }
        if ($d['event_status'] !== 'open') {
            throw new RuntimeException('This event is not open for collection.');
        }
        if ($d['enr_status'] !== 'enrolled') {
            throw new RuntimeException('This student is withdrawn. Payments cannot be recorded.');
        }
        $own = q('SELECT 1 FROM users u JOIN enrollments en ON en.student_id = u.student_id WHERE u.id = ? AND en.id = ?', [$userId, $enrollmentId])->fetch();
        if ($own) {
            throw new RuntimeException('You cannot record a payment for your own account. Ask another officer to collect it.');
        }
        if ($d['balance_c'] <= 0) {
            throw new RuntimeException('This fee is already fully paid.');
        }
        if ($amountC < 1) {
            throw new RuntimeException('Enter an amount greater than zero.');
        }
        if ($amountC > $d['balance_c']) {
            throw new RuntimeException('The amount is more than the balance of ' . money($d['balance_c']) . '.');
        }
        $receipt = next_receipt_no();
        if ($batchId !== null) {
            q('INSERT INTO payments (receipt_no, enrollment_id, paid_at, amount, received_by, notes, batch_id) VALUES (?,?,?,?,?,?,?)',
                [$receipt, $enrollmentId, $paidDate . ' ' . date('H:i:s'), db_amt($amountC), $userId, $notes === '' ? null : $notes, $batchId]);
        } else {
            q('INSERT INTO payments (receipt_no, enrollment_id, paid_at, amount, received_by, notes) VALUES (?,?,?,?,?,?)',
                [$receipt, $enrollmentId, $paidDate . ' ' . date('H:i:s'), db_amt($amountC), $userId, $notes === '' ? null : $notes]);
        }
        $pid = (int)$pdo->lastInsertId();
        $left = $amountC;
        foreach ($d['schedule'] as $inst) {
            $need = $inst['eff'] - $inst['covered'];
            if ($need > 0 && $left > 0) {
                $take = min($need, $left);
                q('INSERT INTO payment_allocations (payment_id, student_fee_id, installment_id, amount) VALUES (?,?,?,?)',
                    [$pid, $studentFeeId, $inst['id'], db_amt($take)]);
                $left -= $take;
            }
        }
        if ($left !== 0) {
            throw new RuntimeException('The payment could not be matched to the installments. Nothing was saved.');
        }
        if ($manageTx) {
            $pdo->commit();
        }
    } catch (Throwable $e) {
        if ($manageTx) {
            $pdo->rollBack();
        }
        throw $e instanceof RuntimeException ? $e : new RuntimeException('The payment could not be saved. Nothing was recorded.', 0, $e);
    }
    audit($userId, 'payment_recorded', 'payment', $pid, ['receipt' => $receipt, 'amount' => db_amt($amountC), 'student_fee' => $studentFeeId] + ($batchId ? ['batch' => $batchId] : []));
    return [$pid, $receipt];
}

function void_payment(int $paymentId, string $reason, int $userId): void
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $p = q('SELECT * FROM payments WHERE id = ? FOR UPDATE', [$paymentId])->fetch();
        if (!$p) {
            throw new RuntimeException('Payment not found.');
        }
        if ($p['status'] === 'void') {
            throw new RuntimeException('This receipt is already void.');
        }
        q("UPDATE payments SET status = 'void', void_reason = ?, voided_by = ?, voided_at = ? WHERE id = ?", [$reason, $userId, now(), $paymentId]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e instanceof RuntimeException ? $e : new RuntimeException('The receipt could not be voided.', 0, $e);
    }
    audit($userId, 'payment_voided', 'payment', $paymentId, ['receipt' => $p['receipt_no'], 'amount' => $p['amount'], 'reason' => $reason]);
}

function enrollment_balance(int $enrollmentId): int
{
    $b = 0;
    foreach (enrollment_accounts($enrollmentId) as $a) {
        if ($a['event_status'] === 'open') {
            $b += max(0, $a['balance_c']);
        }
    }
    return $b;
}

function initials(string $first, string $last): string
{
    return mb_strtoupper(mb_substr($first, 0, 1) . mb_substr($last, 0, 1));
}

/** Colored label for an installment status. */
function sched_tag(string $status): string
{
    static $names = ['paid' => 'Paid', 'part' => 'Partial', 'over' => 'Overdue', 'soon' => 'Due soon', 'none' => 'Not yet due'];
    static $cls = ['paid' => 'ok', 'part' => 'warn', 'over' => 'bad', 'soon' => 'warn', 'none' => 'info'];
    return '<span class="tag ' . ($cls[$status] ?? 'info') . '">' . ($names[$status] ?? '') . '</span>';
}
