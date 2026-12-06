<?php
declare(strict_types=1);

// Liquidation reports: the Secretary lists what was spent (with a receipt per line); the Auditor approves or returns it.

/** Roles that prepare liquidation reports. */
const LIQ_PREPARERS = ['secretary', 'vice_president'];

const LIQ_STATUS = [
    'draft'     => ['Being prepared', 'warn'],
    'submitted' => ['Waiting for the auditor', 'warn'],
    'returned'  => ['Returned for correction', 'bad'],
    'approved'  => ['Audited and approved', 'ok'],
];

function liq_report(int $requestId, bool $lock = false): ?array
{
    $r = q('SELECT * FROM liquidation_reports WHERE request_id = ?' . ($lock ? ' FOR UPDATE' : ''), [$requestId])->fetch();
    if ($r) {
        $r['total_c'] = $r['total'] !== null ? dbc((string)$r['total']) : null;
    }
    return $r ?: null;
}

function liq_items(int $reportId): array
{
    $rows = q('SELECT i.*, a.original_name, a.file_path FROM liquidation_items i LEFT JOIN attachments a ON a.id = i.attachment_id WHERE i.report_id = ? ORDER BY i.item_date, i.id', [$reportId])->fetchAll();
    foreach ($rows as &$r) {
        $r['amount_c'] = dbc((string)$r['amount']);
    }
    return $rows;
}

function liq_items_total_c(int $reportId): int
{
    return (int)q('SELECT COALESCE(ROUND(SUM(amount) * 100), 0) c FROM liquidation_items WHERE report_id = ?', [$reportId])->fetch()['c'];
}

/** The report can be changed only while it is being prepared or after the auditor returned it, and only while the money is still "released". */
function liq_editable(?array $report, array $request): bool
{
    return $request['status'] === 'released' && (!$report || in_array($report['status'], ['draft', 'returned'], true));
}

function liq_tag(?array $report): string
{
    if (!$report) {
        return '';
    }
    [$label, $cls] = LIQ_STATUS[$report['status']];
    return '<span class="tag ' . $cls . '">' . e($label) . '</span>';
}

/** Requests that still need a report from the Secretary (released, nothing submitted yet). */
function liq_todo_count(): int
{
    return (int)q("SELECT COUNT(*) c FROM disbursement_requests WHERE status = 'released'")->fetch()['c'];
}

function liq_audit_count(): int
{
    return (int)q("SELECT COUNT(*) c FROM liquidation_reports WHERE status = 'submitted'")->fetch()['c'];
}
