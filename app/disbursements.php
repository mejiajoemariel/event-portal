<?php
declare(strict_types=1);

// Disbursement workflow helpers: routing, approvals, fund checks, receipts (attachments).

const DISB_CATEGORIES = ['Awards and trophies', 'Venue and sound system', 'Food and drinks', 'Printing and tarpaulin', 'Honoraria', 'Transportation', 'Supplies', 'Other'];
const APPROVER_ROLES = ['chair', 'vice_president', 'org_adviser'];
const ATT_MAX_BYTES = 5 * 1024 * 1024;
const ATT_MAX_FILES = 40;
const PHASE5_COLUMNS = [
    'kind'              => "ENUM('advance','reimbursement') NOT NULL DEFAULT 'advance'",
    'liquidated_amount' => 'DECIMAL(10,2) NULL',
    'liquidated_by'     => 'INT UNSIGNED NULL',
    'liquidation_note'  => 'VARCHAR(255) NULL',
    'returned_at'       => 'DATETIME NULL',
    'rejected_reason'   => 'VARCHAR(255) NULL',
    'rejected_by'       => 'INT UNSIGNED NULL',
    'rejected_at'       => 'DATETIME NULL',
    'flagged_at'        => 'DATETIME NULL',
    'flagged_by'        => 'INT UNSIGNED NULL',
    'flag_note'         => 'VARCHAR(255) NULL',
];

/** Columns the disbursement workflow needs that this database does not have yet. */
function phase5_missing(): array
{
    static $m = null;
    if ($m === null) {
        $have = array_column(q('SHOW COLUMNS FROM disbursement_requests')->fetchAll(), 'Field');
        $m = array_values(array_diff(array_keys(PHASE5_COLUMNS), $have));
    }
    return $m;
}

function phase5_ready(): bool
{
    return phase5_missing() === [];
}

/** Stops the page with a clear message when the database upgrade has not been run. */
function require_phase5(array $user): void
{
    if (!phase5_ready()) {
        render('upgrade_needed', ['isAdmin' => $user['role'] === 'admin'], 'System upgrade needed');
        exit;
    }
}

/** SQL for the amount that really left the fund for a request: the actual spent once liquidated and any unspent cash is back. */
function spent_expr(string $a = 'dr'): string
{
    return phase5_ready()
        ? "CASE WHEN $a.status = 'liquidated' AND $a.liquidated_amount IS NOT NULL AND ($a.liquidated_amount = $a.amount OR $a.returned_at IS NOT NULL) THEN $a.liquidated_amount ELSE $a.amount END"
        : "$a.amount";
}

function threshold_c(): int
{
    return max(100, (int)setting('disbursement_threshold', '3000') * 100);
}

function route_for(int $amountC): string
{
    return $amountC >= threshold_c() ? 'full' : 'governor';
}

function next_request_no(): string
{
    q("INSERT IGNORE INTO settings (key_name, value) VALUES ('request_seq', '0')");
    $n = (int)q("SELECT value FROM settings WHERE key_name = 'request_seq' FOR UPDATE")->fetch()['value'] + 1;
    q("UPDATE settings SET value = ? WHERE key_name = 'request_seq'", [(string)$n]);
    return 'D-' . str_pad((string)$n, 6, '0', STR_PAD_LEFT);
}

/** Money in and out for one event. Available = cash collected - spent - already promised (approved or conforme).
 *  for_conforme = what the treasurer can still say yes to: requests are served first come, first served once conformed. */
function event_fund(int $eventId, int $excludeRequestId = 0): array
{
    $cash = (int)q("SELECT COALESCE(ROUND(SUM(a.amount) * 100), 0) AS c
                    FROM payment_allocations a JOIN payments p ON p.id = a.payment_id AND p.status = 'active'
                    JOIN student_fees sf ON sf.id = a.student_fee_id JOIN fees f ON f.id = sf.fee_id WHERE f.event_id = ?", [$eventId])->fetch()['c'];
    $spent = (int)q("SELECT COALESCE(ROUND(SUM(" . spent_expr('dr') . ") * 100), 0) AS c FROM disbursement_requests dr
                     WHERE dr.event_id = ? AND dr.status IN ('released', 'liquidated') AND dr.id <> ?", [$eventId, $excludeRequestId])->fetch()['c'];
    $promised = (int)q("SELECT COALESCE(ROUND(SUM(dr.amount) * 100), 0) AS c FROM disbursement_requests dr
                        WHERE dr.event_id = ? AND dr.status IN ('approved', 'conforme') AND dr.id <> ?", [$eventId, $excludeRequestId])->fetch()['c'];
    $firm = (int)q("SELECT COALESCE(ROUND(SUM(dr.amount) * 100), 0) AS c FROM disbursement_requests dr
                    WHERE dr.event_id = ? AND dr.status = 'conforme' AND dr.id <> ?", [$eventId, $excludeRequestId])->fetch()['c'];
    $tv = turnover_effects((int)q('SELECT term_id FROM events WHERE id = ?', [$eventId])->fetch()['term_id'], $eventId);
    $recorded = $cash;
    $cash = $cash - $tv['pending'] - $tv['variance'];                    // only cash really handed over can be spent
    return ['recorded' => $recorded, 'pending_turnover' => $tv['pending'], 'variance' => $tv['variance'], 'cash' => $cash, 'spent' => $spent, 'promised' => $promised, 'available' => $cash - $spent - $promised, 'in_hand' => $cash - $spent,
            'for_conforme' => $cash - $spent - $firm];                     // money not already held by a conformed request
}

function disb_load(int $id, bool $lock = false): ?array
{
    $r = q('SELECT dr.*, ev.name AS event_name, ev.term_id, u.full_name AS requester
            FROM disbursement_requests dr JOIN events ev ON ev.id = dr.event_id JOIN users u ON u.id = dr.requested_by
            WHERE dr.id = ?' . ($lock ? ' FOR UPDATE' : ''), [$id])->fetch();
    if ($r) {
        $r['amount_c'] = dbc((string)$r['amount']);
    }
    return $r ?: null;
}

function disb_approvals(int $id): array
{
    $out = [];
    foreach (q('SELECT a.*, u.full_name FROM disbursement_approvals a JOIN users u ON u.id = a.user_id WHERE a.request_id = ?', [$id]) as $r) {
        $out[$r['role']] = $r;
    }
    return $out;
}

function disb_attachments(int $id): array
{
    return q("SELECT a.*, u.full_name FROM attachments a JOIN users u ON u.id = a.uploaded_by WHERE a.owner_type = 'disbursement' AND a.owner_id = ? ORDER BY a.id", [$id])->fetchAll();
}

function disb_attachment_count(int $id): int
{
    return (int)q("SELECT COUNT(*) c FROM attachments WHERE owner_type = 'disbursement' AND owner_id = ?", [$id])->fetch()['c'];
}

const DISB_STATUS = [
    'requested'  => ['Waiting for approval', 'warn'], 'approved' => ['Waiting for treasurer conforme', 'warn'],
    'conforme'   => ['Ready to release', 'ok'], 'released' => ['Released', 'ok'],
    'liquidated' => ['Liquidated', 'info'], 'rejected' => ['Rejected', 'bad'],
];

function disb_tag(array $r): string
{
    [$label, $cls] = DISB_STATUS[$r['status']] ?? [$r['status'], 'info'];
    if ($r['status'] === 'requested' && $r['route'] === 'governor') {
        $label = 'Waiting for receipts';
    }
    $flag = !empty($r['flagged_at']) ? ' <span class="tag bad">Flagged</span>' : '';
    return '<span class="tag ' . $cls . '">' . e($label) . '</span>' . $flag;
}

function unspent_c(array $r): int
{
    return $r['status'] === 'liquidated' && $r['liquidated_amount'] !== null ? max(0, $r['amount_c'] - dbc((string)$r['liquidated_amount'])) : 0;
}

/** Governor-level requests are approved by the governor automatically once any needed receipts are attached. */
function auto_approve_governor(int $id): void
{
    $r = disb_load($id, true);
    if (!$r || $r['route'] !== 'governor' || $r['status'] !== 'requested') {
        return;
    }
    if ($r['kind'] === 'reimbursement' && disb_attachment_count($id) < 1) {
        return;
    }
    q("INSERT IGNORE INTO disbursement_approvals (request_id, role, user_id, decision, remarks, decided_at) VALUES (?, 'governor', ?, 'approved', 'Governor-level request', ?)", [$id, $r['requested_by'], now()]);
    q("UPDATE disbursement_requests SET status = 'approved' WHERE id = ?", [$id]);
    audit((int)$r['requested_by'], 'disbursement_approved', 'disbursement', $id, ['role' => 'governor', 'request' => $r['request_no']]);
}

/** Moves a full-route request to "approved" when the chair, vice governor, and org adviser have all approved. */
function refresh_full_route(int $id): void
{
    $r = disb_load($id, true);
    if (!$r || $r['route'] !== 'full' || $r['status'] !== 'requested') {
        return;
    }
    $ap = disb_approvals($id);
    foreach (APPROVER_ROLES as $role) {
        if (!isset($ap[$role]) || $ap[$role]['decision'] !== 'approved') {
            return;
        }
    }
    q("UPDATE disbursement_requests SET status = 'approved' WHERE id = ?", [$id]);
    audit(null, 'disbursement_fully_approved', 'disbursement', $id, ['request' => $r['request_no']]);
}

/** Warns when several small requests to the same payee add up to the approval limit. Returns a note or null. */
function split_note(int $eventId, string $payee, int $amountC, int $excludeId): ?string
{
    $thr = threshold_c();
    if ($amountC >= $thr) {
        return null;
    }
    $rows = q("SELECT amount FROM disbursement_requests WHERE event_id = ? AND LOWER(payee) = LOWER(?) AND status <> 'rejected' AND id <> ? AND requested_at >= ?",
        [$eventId, $payee, $excludeId, date('Y-m-d H:i:s', strtotime('-7 days'))])->fetchAll();
    if (!$rows) {
        return null;
    }
    $sum = $amountC;
    foreach ($rows as $r) {
        $sum += dbc((string)$r['amount']);
    }
    return $sum >= $thr ? 'Possible split request: ' . (count($rows) + 1) . ' requests to ' . $payee . ' within 7 days add up to ' . money($sum) . ', above the ' . money($thr) . ' limit.' : null;
}

// ---------- Receipts and proof (attachments) ----------
function att_dir(int $reqId): string
{
    $d = STORAGE_ROOT . '/attachments/' . $reqId;
    if (!is_dir($d)) {
        @mkdir($d, 0750, true);
    }
    return $d;
}

/** Checks and stores one receipt file. Throws RuntimeException with a message for the user. */
function save_attachment(int $reqId, ?array $file, int $userId): int
{
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        throw new RuntimeException('Choose a file first.');
    }
    if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $file['size'] > ATT_MAX_BYTES) {
        throw new RuntimeException('The file is larger than 5 MB. Choose a smaller one.');
    }
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException('The upload failed. Please try again.');
    }
    if (disb_attachment_count($reqId) >= ATT_MAX_FILES) {
        throw new RuntimeException('A request can have at most ' . ATT_MAX_FILES . ' files.');
    }
    $head = (string)file_get_contents($file['tmp_name'], false, null, 0, 5);
    $info = @getimagesize($file['tmp_name']);
    $name = bin2hex(random_bytes(10));
    if ($head === '%PDF-') {
        $stored = $name . '.pdf';
        if (!move_uploaded_file($file['tmp_name'], att_dir($reqId) . '/' . $stored)) {
            throw new RuntimeException('The file could not be saved.');
        }
    } elseif ($info && in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
        $stored = $name . '.jpg';
        if ($info[0] * $info[1] > 24000000) {
            throw new RuntimeException('The picture is too large (over 24 megapixels). Use a smaller photo.');
        }
        if (function_exists('imagecreatefromstring')) {                      // re-save as a clean, smaller JPEG
            $img = @imagecreatefromstring((string)file_get_contents($file['tmp_name']));
            if (!$img) {
                throw new RuntimeException('This picture could not be read. Try another one.');
            }
            if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
                $deg = [3 => 180, 6 => -90, 8 => 90][(int)(@exif_read_data($file['tmp_name'])['Orientation'] ?? 1)] ?? 0;
                if ($deg && ($rot = imagerotate($img, $deg, 0))) {
                    $img = $rot;
                }
            }
            $w = imagesx($img);
            $h = imagesy($img);
            $scale = min(1, 1600 / max($w, $h));
            $nw = max(1, (int)round($w * $scale));
            $nh = max(1, (int)round($h * $scale));
            $out = imagecreatetruecolor($nw, $nh);
            imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));
            imagecopyresampled($out, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
            ob_start();
            imagejpeg($out, null, 82);
            $bytes = (string)ob_get_clean();
            if ($bytes === '' || file_put_contents(att_dir($reqId) . '/' . $stored, $bytes) === false) {
                throw new RuntimeException('The file could not be saved.');
            }
        } elseif ($info[2] === IMAGETYPE_JPEG) {
            if (!move_uploaded_file($file['tmp_name'], att_dir($reqId) . '/' . $stored)) {
                throw new RuntimeException('The file could not be saved.');
            }
        } else {
            throw new RuntimeException('This server can only accept JPG pictures and PDF files right now.');
        }
    } else {
        throw new RuntimeException('Upload a picture (JPG, PNG, WebP) or a PDF.');
    }
    @chmod(att_dir($reqId) . '/' . $stored, 0640);
    $orig = mb_substr((string)preg_replace('/[^\p{L}\p{N}._ -]/u', '', basename((string)$file['name'])), 0, 160) ?: 'file';
    q("INSERT INTO attachments (owner_type, owner_id, file_path, original_name, uploaded_by, uploaded_at) VALUES ('disbursement', ?, ?, ?, ?, ?)",
        [$reqId, $reqId . '/' . $stored, $orig, $userId, now()]);
    return (int)db()->lastInsertId();
}

function attachment_path_ok(string $rel): bool
{
    return (bool)preg_match('/^\d+\/[a-f0-9]{20}\.(jpg|pdf)$/', $rel);
}

function delete_attachment_file(string $rel): void
{
    if (attachment_path_ok($rel) && is_file(STORAGE_ROOT . '/attachments/' . $rel)) {
        @unlink(STORAGE_ROOT . '/attachments/' . $rel);
    }
}

// ---------- Counts for the home page badges ----------
function pending_counts(array $u): array
{
    if (!phase5_ready()) {
        return [];
    }
    $c = [];
    if (in_array($u['role'], APPROVER_ROLES, true)) {
        $c['approvals'] = (int)q("SELECT COUNT(*) c FROM disbursement_requests dr
            WHERE dr.route = 'full' AND dr.status = 'requested'
              AND NOT EXISTS (SELECT 1 FROM disbursement_approvals a WHERE a.request_id = dr.id AND a.role = ?)
              AND (dr.kind = 'advance' OR EXISTS (SELECT 1 FROM attachments t WHERE t.owner_type = 'disbursement' AND t.owner_id = dr.id))", [$u['role']])->fetch()['c'];
    }
    if ($u['role'] === 'treasurer' && phase6_ready()) {
        $c['collections'] = (int)q("SELECT COUNT(*) c FROM collection_batches WHERE status = 'submitted'")->fetch()['c'];
    }
    if ($u['role'] === 'treasurer') {
        $c['conforme'] = (int)q("SELECT COUNT(*) c FROM disbursement_requests WHERE status = 'approved'
            OR (status = 'liquidated' AND liquidated_amount IS NOT NULL AND liquidated_amount < amount AND returned_at IS NULL)")->fetch()['c'];
    }
    if (liq_ready()) {
        if (in_array($u['role'], LIQ_PREPARERS, true)) {
            $c['liquidations'] = liq_todo_count();
        } elseif ($u['role'] === 'auditor') {
            $c['liquidations'] = liq_audit_count();
        }
    }
    if ($u['role'] === 'governor') {
        $c['disbursements'] = (int)q("SELECT COUNT(*) c FROM disbursement_requests WHERE status IN ('conforme', 'released')")->fetch()['c'];
    }
    return $c;
}
