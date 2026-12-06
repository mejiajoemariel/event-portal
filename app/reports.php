<?php
declare(strict_types=1);

/**
 * Everything the dashboards need, for the current term (optionally one event).
 * Only enrolled students count toward targets; cash from withdrawn students is shown separately.
 */
function collection_data(int $termId, int $eventId = 0): array
{
    $today = date('Y-m-d');
    $evSql = $eventId > 0 ? ' AND ev.id = ?' : '';
    $params = $eventId > 0 ? [$termId, $eventId] : [$termId];

    $instByFee = [];
    foreach (q("SELECT i.fee_id, i.due_date, ROUND(i.amount * 100) AS amount_c
                FROM fee_installments i JOIN fees f ON f.id = i.fee_id AND f.status = 'approved' JOIN events ev ON ev.id = f.event_id
                WHERE ev.term_id = ?$evSql ORDER BY i.fee_id, i.seq", $params) as $r) {
        $instByFee[(int)$r['fee_id']][] = ['due' => $r['due_date'], 'amt' => (int)$r['amount_c']];
    }

    $rows = q("SELECT sf.fee_id, sf.enrollment_id, ROUND(sf.amount_due * 100) AS due_c, ROUND(sf.exemption_amount * 100) AS ex_c,
                      COALESCE(p.paid_c, 0) AS paid_c, en.section, s.id AS sid, s.student_no, s.lastname, s.firstname,
                      (s.photo_path IS NOT NULL) AS has_photo, ev.id AS event_id, ev.name AS event_name, ev.event_date, ev.status AS event_status
               FROM student_fees sf
               JOIN fees f ON f.id = sf.fee_id AND f.status = 'approved'
               JOIN events ev ON ev.id = f.event_id AND ev.term_id = ?$evSql
               JOIN enrollments en ON en.id = sf.enrollment_id AND en.status = 'enrolled'
               JOIN students s ON s.id = en.student_id
               LEFT JOIN (SELECT a.student_fee_id, ROUND(SUM(a.amount) * 100) AS paid_c
                          FROM payment_allocations a JOIN payments pay ON pay.id = a.payment_id AND pay.status = 'active'
                          GROUP BY a.student_fee_id) p ON p.student_fee_id = sf.id", $params)->fetchAll();

    $blank = static fn() => ['charged' => 0, 'target' => 0, 'paid' => 0, 'expected' => 0, 'overdue' => 0, 'overdue_n' => 0, 'full_n' => 0];
    $tot = $blank();
    $events = [];
    $sections = [];
    $students = [];
    $secStudents = [];

    foreach ($rows as $r) {
        $inst = $instByFee[(int)$r['fee_id']] ?? [];
        $paid = (int)$r['paid_c'];
        $net = max(0, (int)$r['due_c'] - (int)$r['ex_c']);
        $rem = (int)$r['ex_c'];
        $eff = [];
        for ($i = count($inst) - 1; $i >= 0; $i--) {           // exemption comes off the last installments first
            $cut = min($rem, $inst[$i]['amt']);
            $eff[$i] = $inst[$i]['amt'] - $cut;
            $rem -= $cut;
        }
        ksort($eff);
        $eLt = $eLe = 0;
        $left = $paid;
        $next = null;
        foreach ($inst as $i => $it) {
            $e = $eff[$i];
            if ($it['due'] < $today) {
                $eLt += $e;
            }
            if ($it['due'] <= $today) {
                $eLe += $e;
            }
            $cov = max(0, min($e, $left));
            $left -= $cov;
            if ($next === null && $cov < $e) {
                $next = $it['due'];
            }
        }
        $over = max(0, $eLt - $paid);
        $bal = $net - $paid;
        $evId = (int)$r['event_id'];
        $sec = (string)$r['section'];
        $enr = (int)$r['enrollment_id'];
        $events[$evId] ??= $blank() + ['id' => $evId, 'name' => $r['event_name'], 'date' => $r['event_date'], 'status' => $r['event_status']];
        $sections[$sec] ??= $blank() + ['section' => $sec, 'students' => 0];
        foreach ([&$tot, &$events[$evId], &$sections[$sec]] as &$g) {
            $g['charged']++;
            $g['target'] += $net;
            $g['paid'] += $paid;
            $g['expected'] += $eLe;
            $g['overdue'] += $over;
            $g['overdue_n'] += $over > 0 ? 1 : 0;
            $g['full_n'] += $bal <= 0 ? 1 : 0;
        }
        unset($g);
        if (!isset($secStudents[$sec][$enr])) {
            $secStudents[$sec][$enr] = true;
            $sections[$sec]['students']++;
        }
        $students[$enr] ??= ['enr' => $enr, 'sid' => (int)$r['sid'], 'no' => $r['student_no'], 'last' => $r['lastname'], 'first' => $r['firstname'],
            'section' => $sec, 'has_photo' => (bool)$r['has_photo'], 'paid' => 0, 'net' => 0, 'balance' => 0, 'overdue' => 0, 'next_due' => null, 'late_events' => []];
        $st = &$students[$enr];
        $st['paid'] += $paid;
        $st['net'] += $net;
        $st['balance'] += $bal;
        $st['overdue'] += $over;
        if ($over > 0) {
            $st['late_events'][] = $r['event_name'];
        }
        if ($next !== null && ($st['next_due'] === null || $next < $st['next_due'])) {
            $st['next_due'] = $next;
        }
        unset($st);
    }

    $cash = (int)q("SELECT COALESCE(ROUND(SUM(a.amount) * 100), 0) AS c
                    FROM payment_allocations a JOIN payments p ON p.id = a.payment_id AND p.status = 'active'
                    JOIN student_fees sf ON sf.id = a.student_fee_id JOIN fees f ON f.id = sf.fee_id JOIN events ev ON ev.id = f.event_id
                    WHERE ev.term_id = ?$evSql", $params)->fetch()['c'];
    $spent = (int)q("SELECT COALESCE(ROUND(SUM(" . spent_expr('dr') . ") * 100), 0) AS c FROM disbursement_requests dr JOIN events ev ON ev.id = dr.event_id
                     WHERE ev.term_id = ?$evSql AND dr.status IN ('released', 'liquidated')", $params)->fetch()['c'];

    $tv = turnover_effects($termId, $eventId);

    uasort($events, static fn($a, $b) => [$a['date'] === null, $a['date'], $a['id']] <=> [$b['date'] === null, $b['date'], $b['id']]);
    ksort($sections);
    $list = array_values($students);
    usort($list, static fn($a, $b) => [-$a['overdue'], mb_strtolower($a['last']), mb_strtolower($a['first'])] <=> [-$b['overdue'], mb_strtolower($b['last']), mb_strtolower($b['first'])]);

    $tot['students'] = count($students);
    $tot['balance_n'] = count(array_filter($students, static fn($s) => $s['balance'] > 0));
    $tot['full_students'] = count($students) - $tot['balance_n'];
    $tot['overdue_students'] = count(array_filter($students, static fn($s) => $s['overdue'] > 0));
    return [
        'totals' => $tot, 'events' => array_values($events), 'sections' => array_values($sections), 'students' => $list,
        'cash' => $cash, 'withdrawn_paid' => max(0, $cash - $tot['paid']), 'spent' => $spent, 'fund' => $cash - $spent - $tv['pending'] - $tv['variance'],
        'pending_turnover' => $tv['pending'], 'variance' => $tv['variance'],
    ];
}

/** Approved-fee events of a term (for the filter drop-downs). */
function collection_events(int $termId): array
{
    return q("SELECT ev.id, ev.name FROM events ev JOIN fees f ON f.event_id = ev.id AND f.status = 'approved' WHERE ev.term_id = ? ORDER BY ev.event_date IS NULL, ev.event_date, ev.id", [$termId])->fetchAll();
}

/** Students matching a search text (uses the database, so accents are ignored). Returns enrollment ids as keys. */
function student_search_ids(int $termId, string $text): array
{
    $like = '%' . like_escape($text) . '%';
    $ids = q("SELECT en.id FROM enrollments en JOIN students s ON s.id = en.student_id
              WHERE en.term_id = ? AND (s.student_no LIKE ? OR s.lastname LIKE ? OR s.firstname LIKE ? OR CONCAT(s.lastname, ', ', s.firstname) LIKE ?)",
        [$termId, $like, $like, $like, $like])->fetchAll(PDO::FETCH_COLUMN);
    return array_flip(array_map('intval', $ids));
}

/** Applies the unpaid-list filters. $mode: overdue | balance | paid */
function filter_students(array $students, string $mode, string $section, ?array $searchIds): array
{
    return array_values(array_filter($students, static function ($s) use ($mode, $section, $searchIds) {
        if ($mode === 'overdue' && $s['overdue'] <= 0) {
            return false;
        }
        if ($mode === 'balance' && $s['balance'] <= 0) {
            return false;
        }
        if ($mode === 'paid' && $s['balance'] > 0) {
            return false;
        }
        if ($section !== '' && $s['section'] !== $section) {
            return false;
        }
        return $searchIds === null || isset($searchIds[$s['enr']]);
    }));
}

function pct(int $part, int $whole): int
{
    return $whole > 0 ? (int)round($part / $whole * 100) : 0;
}

function days_late(?string $due): int
{
    return $due !== null && $due < date('Y-m-d') ? (int)((strtotime(date('Y-m-d')) - strtotime($due)) / 86400) : 0;
}

/** A student's own numbers for the current term. */
function student_summary(int $studentId, int $termId): ?array
{
    $en = q("SELECT en.*, s.student_no, s.firstname, s.lastname FROM enrollments en JOIN students s ON s.id = en.student_id WHERE en.student_id = ? AND en.term_id = ?", [$studentId, $termId])->fetch();
    if (!$en) {
        return null;
    }
    $accounts = enrollment_accounts((int)$en['id']);
    $paid = $net = 0;
    $next = null;
    foreach ($accounts as $a) {
        $paid += $a['paid_c'];
        $net += $a['net_c'];
        foreach ($a['schedule'] as $s) {
            if ($s['covered'] < $s['eff'] && ($next === null || $s['due_date'] < $next['due'])) {
                $next = ['due' => $s['due_date'], 'amount' => $s['eff'] - $s['covered'], 'event' => $a['event_name'], 'status' => $s['status']];
            }
        }
    }
    return ['enrollment' => $en, 'accounts' => $accounts, 'paid' => $paid, 'net' => $net, 'balance' => $net - $paid, 'next' => $next];
}

function safe_csv_cell(string $s): string
{
    return preg_match('/^[=+\-@\t\r]/', $s) ? "'" . $s : $s;           // stops spreadsheet formulas from running
}
