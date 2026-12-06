<?php
declare(strict_types=1);

// In-app notifications (the bell). Every function is safe to call before the upgrade and never breaks the action that triggered it.

function notif_ready(): bool
{
    static $ok = null;
    return $ok ??= table_exists('notifications');
}

/** Active accounts that currently hold a role: staff accounts with that role, and students assigned to that position this term. */
function notif_role_user_ids(string $role): array
{
    $ids = array_column(q('SELECT id FROM users WHERE is_active = 1 AND role = ?', [$role])->fetchAll(), 'id');
    if (phase6_ready() && isset(POSITIONS[$role])) {
        $more = q('SELECT u.id FROM users u JOIN positions p ON p.student_id = u.student_id WHERE u.is_active = 1 AND u.role = ? AND p.term_id = ? AND p.position = ?',
            ['student', current_term()['id'], $role])->fetchAll();
        $ids = array_merge($ids, array_column($more, 'id'));
    }
    return array_map('intval', array_unique($ids));
}

function notify_users(array $uids, string $kind, string $refType, int $refId, string $title, string $body = '', ?int $exceptUid = null, ?string $role = null): void
{
    if (!notif_ready()) {
        return;
    }
    try {
        foreach (array_unique(array_map('intval', $uids)) as $uid) {
            if ($uid < 1 || $uid === $exceptUid) {
                continue;
            }
            if (q('SELECT 1 FROM notifications WHERE user_id = ? AND kind = ? AND ref_type = ? AND ref_id = ? AND read_at IS NULL', [$uid, $kind, $refType, $refId])->fetch()) {
                continue;
            }
            q('INSERT INTO notifications (user_id, for_role, kind, ref_type, ref_id, title, body, created_at) VALUES (?,?,?,?,?,?,?,?)',
                [$uid, $role, $kind, $refType, $refId, mb_substr($title, 0, 120), $body !== '' ? mb_substr($body, 0, 255) : null, now()]);
        }
    } catch (Throwable $e) {
        error_log('Notification failed: ' . $e->getMessage());
    }
}

function notify_roles(array $roles, string $kind, string $refType, int $refId, string $title, string $body = '', ?int $exceptUid = null): void
{
    if (!notif_ready()) {
        return;
    }
    try {
        foreach ($roles as $role) {
            notify_users(notif_role_user_ids($role), $kind, $refType, $refId, $title, $body, $exceptUid, $role);
        }
    } catch (Throwable $e) {
        error_log('Notification failed: ' . $e->getMessage());
    }
}

/** A task is done: mark its notices as read for the roles it was meant for (all roles when $roles is null). */
function notif_clear(string $refType, int $refId, array $kinds, ?array $roles = null): void
{
    if (!notif_ready() || !$kinds) {
        return;
    }
    try {
        $sql = 'UPDATE notifications SET read_at = ? WHERE ref_type = ? AND ref_id = ? AND read_at IS NULL AND kind IN (' . implode(',', array_fill(0, count($kinds), '?')) . ')';
        $args = array_merge([now(), $refType, $refId], $kinds);
        if ($roles) {
            $sql .= ' AND for_role IN (' . implode(',', array_fill(0, count($roles), '?')) . ')';
            $args = array_merge($args, $roles);
        }
        q($sql, $args);
    } catch (Throwable $e) {
        error_log('Notification clear failed: ' . $e->getMessage());
    }
}

function notif_unread_count(int $uid): int
{
    if (!notif_ready()) {
        return 0;
    }
    try {
        return (int)q('SELECT COUNT(*) c FROM notifications WHERE user_id = ? AND read_at IS NULL', [$uid])->fetch()['c'];
    } catch (Throwable) {
        return 0;
    }
}

/** Opening the item counts as seeing it. */
function notif_seen(int $uid, string $refType, int $refId): void
{
    if (!notif_ready()) {
        return;
    }
    try {
        q('UPDATE notifications SET read_at = ? WHERE user_id = ? AND ref_type = ? AND ref_id = ? AND read_at IS NULL', [now(), $uid, $refType, $refId]);
    } catch (Throwable) {
    }
}

function notif_url(array $n): string
{
    if ($n['ref_type'] === 'att_dispute') {
        return url($n['kind'] === 'att_dispute_done' ? 'myattendance' : 'att_disputes');
    }
    if ($n['ref_type'] === 'activity') {
        return url('attendance');
    }
    if ($n['ref_type'] === 'batch') {
        return url('collection', ['id' => $n['ref_id']]);
    }
    $frag = in_array($n['kind'], ['audit', 'prepare', 'returned', 'liq_approved'], true) ? '#liquidation' : '';
    return url('disbursement', ['id' => $n['ref_id']]) . $frag;
}

// ---------- Events ----------

function disb_notify(int $id, string $event, int $actorId = 0, string $text = ''): void
{
    if (!notif_ready()) {
        return;
    }
    try {
        $r = disb_load($id);
        if (!$r) {
            return;
        }
        $no = $r['request_no'];
        $what = money($r['amount_c']) . ' · ' . $r['purpose'] . ' (' . $r['event_name'] . ')';
        $ex = $actorId ?: null;
        $T = 'disbursement';
        switch ($event) {
            case 'saved':       // created, edited or resubmitted
                notif_clear($T, $id, ['review', 'conforme', 'release', 'decision']);
                // fall through
            case 'attached':
                if ($r['status'] === 'approved') {
                    notify_roles(['treasurer'], 'conforme', $T, $id, "Request $no needs your conforme", $what, $ex);
                } elseif ($r['status'] === 'requested' && $r['route'] === 'full' && ($r['kind'] === 'advance' || disb_attachment_count($id) > 0)) {
                    $done = array_keys(disb_approvals($id));
                    notify_roles(array_values(array_diff(APPROVER_ROLES, $done)), 'review', $T, $id, "Request $no needs your review and approval", $what . ' · asked by ' . $r['requester'], $ex);
                }
                break;
            case 'approved':    // one approver said yes
                notif_clear($T, $id, ['review'], [$actorId ? (string)(current_user()['role'] ?? '') : '']);
                if ($r['status'] === 'approved') {
                    notify_roles(['treasurer'], 'conforme', $T, $id, "Request $no needs your conforme", 'All approvals are in. ' . $what, $ex);
                    notify_users([$r['requested_by']], 'decision', $T, $id, "Request $no is fully approved", 'Waiting for the treasurer\'s conforme.', $ex);
                }
                break;
            case 'rejected':
            case 'declined':
                notif_clear($T, $id, ['review', 'conforme']);
                notify_users([$r['requested_by']], 'decision', $T, $id, "Request $no was " . ($event === 'declined' ? 'declined by the treasurer' : 'rejected'), $text, $ex);
                break;
            case 'conforme':
                notif_clear($T, $id, ['conforme']);
                notify_users([$r['requested_by']], 'release', $T, $id, "Request $no is ready to release", 'Conforme given. ' . $what, $ex);
                break;
            case 'released':
                notif_clear($T, $id, ['release']);
                notify_roles(LIQ_PREPARERS, 'prepare', $T, $id, "Prepare the liquidation report for $no", $what . ' was released.', $ex);
                break;
            case 'liq_submitted':
                notif_clear($T, $id, ['prepare', 'returned']);
                notify_roles(['auditor'], 'audit', $T, $id, "Liquidation report for $no is waiting for audit", $what, $ex);
                break;
            case 'liq_returned':
                notif_clear($T, $id, ['audit']);
                notify_roles(LIQ_PREPARERS, 'returned', $T, $id, "Liquidation report for $no was returned", $text, $ex);
                break;
            case 'liq_approved':
                notif_clear($T, $id, ['audit']);
                notify_roles(LIQ_PREPARERS, 'liq_approved', $T, $id, "Liquidation report for $no was approved", $text, $ex);
                $un = $r['liquidated_amount'] !== null ? $r['amount_c'] - dbc((string)$r['liquidated_amount']) : 0;
                if ($un > 0) {
                    notify_roles(['treasurer'], 'return_cash', $T, $id, "Confirm the returned cash for $no", money($un) . ' unspent should be handed back.', $ex);
                }
                break;
            case 'cash_returned':
                notif_clear($T, $id, ['return_cash']);
                break;
            case 'withdrawn':
                notif_clear($T, $id, ['review', 'conforme', 'release', 'decision']);
                break;
            case 'flagged':
                notify_roles(['chair', 'treasurer', 'org_adviser'], 'flag', $T, $id, "Request $no was flagged", $text, $ex);
                break;
        }
    } catch (Throwable $e) {
        error_log('Notification event failed: ' . $e->getMessage());
    }
}
