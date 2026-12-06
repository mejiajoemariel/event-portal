<?php
declare(strict_types=1);

// Phase 7 reports. Each report is built once as tables; the same tables are shown on screen, printed, or downloaded as CSV.
// A money cell is ['c' => centavos]; everything else is plain text.

const REPORTS = [
    'collection' => ['Collection summary', 'Target, collected and balance by event and by section.', ['chair', 'treasurer', 'auditor', 'admin', 'org_adviser'], ['event']],
    'fund'       => ['Fund statement', 'Cash collected, turnover status, spending by category, and the fund balance per event.', ['chair', 'treasurer', 'auditor', 'admin', 'org_adviser'], ['event']],
    'turnover'   => ['Collection sheets and turnover', 'Every class collection sheet: who collected, how much, and whether the cash was handed over.', ['chair', 'treasurer', 'auditor', 'admin', 'org_adviser'], ['event']],
    'ledger'     => ['Payment ledger', 'Every receipt, including voided ones, for audit.', ['chair', 'treasurer', 'auditor', 'admin', 'org_adviser'], ['event', 'dates']],
    'att_event'  => ['Attendance by event', 'Each student\'s status for one event, with totals per section.', ['chair', 'org_adviser', 'auditor', 'admin', 'class_officer'], ['event']],
    'att_student' => ['Attendance by student', 'Totals per student across all closed events.', ['chair', 'org_adviser', 'auditor', 'admin', 'class_officer'], ['section']],
];

function report_allowed(string $type, array $u): bool
{
    return isset(REPORTS[$type]) && in_array($u['role'], REPORTS[$type][2], true);
}

function c(int $v): array
{
    return ['c' => $v];
}

function report_pct(int $part, int $whole): string
{
    return $whole > 0 ? (string)round($part / $whole * 100) . '%' : '–';
}

/** @return array{title:string,sub:string,tables:array}|string  string = error text */
function report_build(string $type, array $p, array $u): array|string
{
    $term = current_term();
    $tid = (int)$term['id'];
    $evId = (int)($p['event'] ?? 0);
    $ev = $evId ? q('SELECT * FROM events WHERE id = ? AND term_id = ?', [$evId, $tid])->fetch() : null;
    $sub = term_label($term) . ($ev ? ' · ' . $ev['name'] : '');
    $t = [];

    switch ($type) {
        case 'collection':
            $d = collection_data($tid, $evId);
            $rows = [];
            foreach ($d['events'] as $e) {
                $rows[] = [$e['name'], (string)$e['charged'], c($e['target']), c($e['paid']), c(max(0, $e['target'] - $e['paid'])), report_pct($e['paid'], $e['target']), (string)$e['full_n'], c($e['overdue'])];
            }
            $tt = $d['totals'];
            $t[] = ['title' => 'By event', 'head' => ['Event', 'Students charged', 'Target', 'Collected', 'Balance', '% collected', 'Fully paid', 'Overdue'], 'money' => [2, 3, 4, 7],
                'rows' => $rows, 'foot' => ['Total', (string)$tt['charged'], c($tt['target']), c($tt['paid']), c(max(0, $tt['target'] - $tt['paid'])), report_pct($tt['paid'], $tt['target']), (string)$tt['full_n'], c($tt['overdue'])]];
            $rows = [];
            foreach ($d['sections'] as $s) {
                $rows[] = [$s['section'], (string)$s['students'], c($s['target']), c($s['paid']), c(max(0, $s['target'] - $s['paid'])), report_pct($s['paid'], $s['target']), (string)$s['full_n'], c($s['overdue'])];
            }
            $t[] = ['title' => 'By section', 'head' => ['Section', 'Students', 'Target', 'Collected', 'Balance', '% collected', 'Fully paid', 'Overdue'], 'money' => [2, 3, 4, 7], 'rows' => $rows, 'foot' => null];
            return ['title' => 'Collection summary', 'sub' => $sub . ' · Enrolled students only. Overdue = amount past its deadline and still unpaid.', 'tables' => $t];

        case 'fund':
            $events = $ev ? [$ev] : q("SELECT * FROM events WHERE term_id = ? AND status <> 'draft' ORDER BY event_date IS NULL, event_date, id", [$tid])->fetchAll();
            $rows = [];
            $tot = array_fill(0, 6, 0);
            foreach ($events as $e) {
                $f = event_fund((int)$e['id']);
                $vals = [$f['recorded'], $f['pending_turnover'], $f['variance'], $f['cash'], $f['spent'], $f['in_hand']];
                foreach ($vals as $i => $v) {
                    $tot[$i] += $v;
                }
                $rows[] = array_merge([$e['name']], array_map('c', $vals));
            }
            $t[] = ['title' => 'Fund by event', 'head' => ['Event', 'Collected (receipts)', 'Waiting for turnover', 'Turnover difference', 'Cash in hand (turned over)', 'Spent', 'Fund balance'], 'money' => [1, 2, 3, 4, 5, 6],
                'rows' => $rows, 'foot' => array_merge(['Total'], array_map('c', $tot))];
            $args = [$tid];
            $evSql = '';
            if ($ev) {
                $evSql = ' AND dr.event_id = ?';
                $args[] = $evId;
            }
            $rows = [];
            foreach (q("SELECT dr.request_no, ev.name AS event_name, dr.category, dr.purpose, dr.payee, ROUND((" . spent_expr('dr') . ") * 100) AS spent_c, dr.released_at, dr.status
                        FROM disbursement_requests dr JOIN events ev ON ev.id = dr.event_id
                        WHERE ev.term_id = ? AND dr.status IN ('released', 'liquidated')$evSql ORDER BY dr.released_at, dr.id", $args)->fetchAll() as $r) {
                $rows[] = [$r['request_no'], $r['event_name'], $r['category'], $r['purpose'], $r['payee'], fmt_date($r['released_at']), $r['status'] === 'liquidated' ? 'Liquidated' : 'Released, not yet liquidated', c((int)$r['spent_c'])];
            }
            $t[] = ['title' => 'Spending (released disbursements)', 'head' => ['Request', 'Event', 'Category', 'Purpose', 'Payee', 'Released', 'Status', 'Amount'], 'money' => [7], 'rows' => $rows, 'foot' => null];
            $rows = [];
            foreach (q("SELECT dr.category, ROUND(SUM(" . spent_expr('dr') . ") * 100) AS c FROM disbursement_requests dr JOIN events ev ON ev.id = dr.event_id
                        WHERE ev.term_id = ? AND dr.status IN ('released', 'liquidated')$evSql GROUP BY dr.category ORDER BY c DESC", $args)->fetchAll() as $r) {
                $rows[] = [$r['category'], c((int)$r['c'])];
            }
            $t[] = ['title' => 'Spending by category', 'head' => ['Category', 'Amount'], 'money' => [1], 'rows' => $rows, 'foot' => null];
            return ['title' => 'Fund statement', 'sub' => $sub . ' · Fund balance = cash really handed over to the treasurer, minus money already spent.', 'tables' => $t];

        case 'turnover':
            if (!phase6_ready()) {
                return 'The collection sheets feature is not installed yet. Ask the administrator to run System upgrade.';
            }
            $args = [$tid];
            $evSql = '';
            if ($ev) {
                $evSql = ' AND b.event_id = ?';
                $args[] = $evId;
            }
            $rows = [];
            foreach (q("SELECT b.batch_no, ev.name AS event_name, i.label, b.section, u.full_name AS collector, b.status, b.student_count, b.total, b.counted_cash, b.submitted_at, r.full_name AS receiver, b.received_cash, b.received_at, b.variance_note
                        FROM collection_batches b JOIN events ev ON ev.id = b.event_id JOIN fee_installments i ON i.id = b.installment_id JOIN users u ON u.id = b.opened_by LEFT JOIN users r ON r.id = b.received_by
                        WHERE b.term_id = ? AND b.status <> 'discarded'$evSql ORDER BY b.id", $args)->fetchAll() as $r) {
                $rows[] = [$r['batch_no'], $r['event_name'], $r['label'], $r['section'], $r['collector'], BATCH_STATUS[$r['status']][0], (string)($r['student_count'] ?? ''),
                    $r['total'] === null ? '' : c(dbc((string)$r['total'])), $r['counted_cash'] === null ? '' : c(dbc((string)$r['counted_cash'])), fmt_date($r['submitted_at']),
                    (string)($r['receiver'] ?? ''), $r['received_cash'] === null ? '' : c(dbc((string)$r['received_cash'])), fmt_date($r['received_at']), (string)($r['variance_note'] ?? '')];
            }
            $t[] = ['title' => 'Collection sheets', 'head' => ['Sheet', 'Event', 'Installment', 'Section', 'Class treasurer', 'Status', 'Students', 'Total', 'Counted', 'Submitted', 'Received by', 'Cash received', 'Received on', 'Difference note'],
                'money' => [7, 8, 11], 'rows' => $rows, 'foot' => null];
            return ['title' => 'Collection sheets and turnover', 'sub' => $sub, 'tables' => $t];

        case 'ledger':
            $from = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($p['from'] ?? '')) ? $p['from'] : '';
            $to = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($p['to'] ?? '')) ? $p['to'] : '';
            $args = [$tid];
            $w = '';
            if ($ev) {
                $w .= ' AND f.event_id = ?';
                $args[] = $evId;
            }
            if ($from !== '') {
                $w .= ' AND p.paid_at >= ?';
                $args[] = $from . ' 00:00:00';
            }
            if ($to !== '') {
                $w .= ' AND p.paid_at <= ?';
                $args[] = $to . ' 23:59:59';
            }
            $batchCol = phase6_ready() ? 'b.batch_no' : 'NULL';
            $batchJoin = phase6_ready() ? 'LEFT JOIN collection_batches b ON b.id = p.batch_id' : '';
            $rows = [];
            $sum = 0;
            foreach (q("SELECT p.receipt_no, p.paid_at, s.student_no, s.lastname, s.firstname, en.section, ev.name AS event_name, ROUND(a.amt * 100) AS amt_c, p.status, p.void_reason, u.full_name AS taker, $batchCol AS batch_no
                        FROM payments p JOIN enrollments en ON en.id = p.enrollment_id JOIN students s ON s.id = en.student_id JOIN users u ON u.id = p.received_by $batchJoin
                        JOIN (SELECT a.payment_id, MIN(sf.fee_id) AS fee_id, SUM(a.amount) AS amt FROM payment_allocations a JOIN student_fees sf ON sf.id = a.student_fee_id GROUP BY a.payment_id) a ON a.payment_id = p.id
                        JOIN fees f ON f.id = a.fee_id JOIN events ev ON ev.id = f.event_id
                        WHERE en.term_id = ?$w ORDER BY p.paid_at, p.id LIMIT 5000", $args)->fetchAll() as $r) {
                if ($r['status'] === 'active') {
                    $sum += (int)$r['amt_c'];
                }
                $rows[] = [$r['receipt_no'], fmt_date($r['paid_at']), $r['student_no'], $r['lastname'] . ', ' . $r['firstname'], $r['section'], $r['event_name'], c((int)$r['amt_c']),
                    $r['status'] === 'void' ? 'VOID: ' . $r['void_reason'] : 'Active', $r['taker'], (string)($r['batch_no'] ?? '')];
            }
            $t[] = ['title' => 'Receipts', 'head' => ['Receipt', 'Date', 'Student no.', 'Student', 'Section', 'Event', 'Amount', 'Status', 'Received by', 'Sheet'], 'money' => [6],
                'rows' => $rows, 'foot' => ['Active total', '', '', '', '', '', c($sum), '', '', '']];
            return ['title' => 'Payment ledger', 'sub' => $sub . ($from || $to ? ' · ' . ($from ?: '…') . ' to ' . ($to ?: '…') : '') . ' · Voided receipts are listed but not counted in the total.', 'tables' => $t];

        case 'att_event':
            if (!att_ready()) {
                return 'Attendance is not installed yet. Ask the administrator to run System upgrade.';
            }
            if (!$ev) {
                return 'Choose an event.';
            }
            $scope = $u['role'] === 'class_officer' ? $u['section'] : null;
            $sheets = q('SELECT a.*, ev.term_id, act.name AS act_name FROM attendance_sheets a JOIN events ev ON ev.id = a.event_id
                         LEFT JOIN event_activities act ON act.id = a.activity_id WHERE a.event_id = ? ORDER BY act.starts_at, a.activity_id, a.section', [$evId])->fetchAll();
            $sumRows = [];
            $detail = [];
            foreach ($sheets as $sh) {
                if ($scope !== null && $sh['section'] !== $scope) {
                    continue;
                }
                $roster = att_roster($sh);
                $cn = att_counts($roster);
                $sumRows[] = [(string)($sh['act_name'] ?? 'Whole event'), $sh['section'], $sh['status'] === 'closed' ? 'Closed' : 'In progress (not official)', (string)$cn['present'], (string)$cn['late'], (string)$cn['excused'], (string)$cn['absent'], (string)$cn['unmarked'], att_pct(att_rate($cn))];
                foreach ($roster as $r) {
                    $detail[] = [(string)($sh['act_name'] ?? 'Whole event'), $sh['section'], $r['student_no'], $r['lastname'] . ', ' . $r['firstname'], isset(ATT_STATUS[$r['status'] ?? '']) ? ATT_STATUS[$r['status']][0] : 'Not marked', (string)($r['note'] ?? '')];
                }
            }
            $t[] = ['title' => 'Totals per section', 'head' => ['Activity', 'Section', 'Sheet', 'Present', 'Late', 'Excused', 'Absent', 'Not marked', 'Rate'], 'money' => [], 'rows' => $sumRows, 'foot' => null];
            $t[] = ['title' => 'Each student', 'head' => ['Activity', 'Section', 'Student no.', 'Student', 'Status', 'Reason'], 'money' => [], 'rows' => $detail, 'foot' => null];
            return ['title' => 'Attendance: ' . $ev['name'], 'sub' => $sub . ' · Rate = (present + late) ÷ everyone except excused.', 'tables' => $t];

        case 'att_student':
            if (!att_ready()) {
                return 'Attendance is not installed yet. Ask the administrator to run System upgrade.';
            }
            $sections = array_column(q("SELECT DISTINCT section FROM enrollments WHERE term_id = ? AND status = 'enrolled' ORDER BY section", [$tid])->fetchAll(), 'section');
            $section = $u['role'] === 'class_officer' ? (string)$u['section'] : (string)($p['section'] ?? '');
            if (!in_array($section, $sections, true)) {
                return 'Choose a section.';
            }
            $rows = [];
            foreach (q("SELECT st.student_no, st.lastname, st.firstname, SUM(m.status = 'present') AS p, SUM(m.status = 'late') AS l, SUM(m.status = 'excused') AS x, SUM(m.status = 'absent') AS a
                        FROM enrollments en JOIN students st ON st.id = en.student_id
                        LEFT JOIN (SELECT mm.* FROM attendance_marks mm JOIN attendance_sheets sh ON sh.id = mm.sheet_id AND sh.status = 'closed') m ON m.enrollment_id = en.id
                        WHERE en.term_id = ? AND en.section = ? AND en.status = 'enrolled' GROUP BY en.id, st.student_no, st.lastname, st.firstname ORDER BY st.lastname, st.firstname", [$tid, $section])->fetchAll() as $r) {
                $cn = ['present' => (int)$r['p'], 'late' => (int)$r['l'], 'excused' => (int)$r['x'], 'absent' => (int)$r['a']];
                $rows[] = [$r['student_no'], $r['lastname'] . ', ' . $r['firstname'], (string)$cn['present'], (string)$cn['late'], (string)$cn['excused'], (string)$cn['absent'], att_pct(att_rate($cn))];
            }
            $t[] = ['title' => $section, 'head' => ['Student no.', 'Student', 'Present', 'Late', 'Excused', 'Absent', 'Rate'], 'money' => [], 'rows' => $rows, 'foot' => null];
            return ['title' => 'Attendance by student', 'sub' => term_label($term) . ' · ' . $section . ' · Closed sheets only.', 'tables' => $t];
    }
    return 'Unknown report.';
}

function report_cell($v, bool $csv): string
{
    if (is_array($v)) {
        return $csv ? db_amt($v['c']) : money($v['c']);
    }
    return $csv ? safe_csv_cell((string)$v) : e((string)$v);
}
