<?php
declare(strict_types=1);

const ROLES = [
    'admin'          => 'System administrator',
    'chair'          => 'Program chair',
    'vice_president' => 'Vice Governor',
    'org_adviser'    => 'Org adviser',
    'governor'       => 'Governor',
    'treasurer'      => 'Treasurer',
    'auditor'        => 'Auditor',
    'secretary'      => 'Secretary',
    'class_officer'  => 'Class president / adviser',
    'class_treasurer' => 'Class treasurer',
    'student'        => 'Student',
];

// Menu per role: [label, page (null = not built yet), phase]
const MENUS = [
    'admin' => [
        ['Users and roles', 'users', 1], ['Site activity', 'activity', 1], ['Audit log', 'audit', 1],
        ['Students', 'students', 2], ['Officer positions', 'positions', 6], ['Activities', 'att_activities', 6], ['Attendance reports', 'att_report', 6], ['Attendance summary', 'att_summary', 6], ['Attendance disputes', 'att_disputes', 6], ['Reports', 'reports', 7], ['Upload class list', 'import', 2], ['Terms and settings', 'terms', 2], ['Events and fees', 'events', 3], ['View as class officer', 'preview', 6], ['System upgrade', 'upgrade', 5], ['Go-live check and backup', 'health', 8],
    ],
    'chair' => [
        ['Collection dashboard', 'dashboard', 4], ['Unpaid and overdue list', 'unpaid', 4], ['Approve fees', 'fees', 3], ['Events and fees', 'events', 3], ['Payments', 'payments', 3],
        ['Approve disbursements', 'approvals', 5], ['Disbursements', 'disbursements', 5], ['Liquidations', 'liquidations', 5], ['Budgets', 'budgets', 5], ['Collection sheets', 'collections', 6],
        ['Activities', 'att_activities', 6], ['Attendance reports', 'att_report', 6], ['Attendance summary', 'att_summary', 6], ['Attendance disputes', 'att_disputes', 6], ['Reports', 'reports', 7], ['Site activity', 'activity', 1], ['Audit log', 'audit', 1],
        ['View as class officer', 'preview', 6],
    ],
    'vice_president' => [['Approve disbursements', 'approvals', 5], ['Disbursements', 'disbursements', 5], ['Liquidation reports', 'liquidations', 5], ['Budgets', 'budgets', 5], ['Where the money goes', 'transparency', 4]],
    'org_adviser'    => [
        ['Collection dashboard', 'dashboard', 4], ['Unpaid and overdue list', 'unpaid', 4], ['Approve disbursements', 'approvals', 5], ['Disbursements', 'disbursements', 5], ['Liquidations', 'liquidations', 5],
        ['Budgets', 'budgets', 5], ['Events and fees', 'events', 3], ['Payments', 'payments', 3], ['Collection sheets', 'collections', 6], ['Activities', 'att_activities', 6], ['Attendance reports', 'att_report', 6], ['Attendance summary', 'att_summary', 6], ['Attendance disputes', 'att_disputes', 6], ['Reports', 'reports', 7],
        ['Site activity', 'activity', 1], ['Audit log', 'audit', 1], ['Where the money goes', 'transparency', 4],
    ],
    'governor'       => [['New disbursement request', 'dreq', 5], ['My requests', 'disbursements', 5], ['Budgets', 'budgets', 5], ['Where the money goes', 'transparency', 4]],
    'treasurer'      => [
        ['Record a payment', 'pay', 3], ['Collections and turnover', 'collections', 6], ['Payment history', 'payments', 3], ['Events and fees', 'events', 3],
        ['Collection dashboard', 'dashboard', 4], ['Unpaid and overdue list', 'unpaid', 4], ['Cash-out conforme', 'conforme', 5], ['Disbursements', 'disbursements', 5], ['Budgets', 'budgets', 5], ['Reports', 'reports', 7],
    ],
    'auditor' => [
        ['Liquidations to audit', 'liquidations', 5], ['Audit log', 'audit', 1], ['Events and fees', 'events', 3], ['Payments (read only)', 'payments', 3],
        ['Collection dashboard', 'dashboard', 4], ['Unpaid and overdue list', 'unpaid', 4], ['Collection sheets', 'collections', 6], ['Attendance reports', 'att_report', 6], ['Attendance summary', 'att_summary', 6], ['Disbursements (read only)', 'disbursements', 5], ['Budgets', 'budgets', 5], ['Reports', 'reports', 7],
    ],
    'secretary'     => [['Liquidation reports', 'liquidations', 5], ['Disbursements', 'disbursements', 5], ['Where the money goes', 'transparency', 4]],
    'class_officer' => [['Take attendance', 'attendance', 6], ['My section summary', 'att_report', 6], ['Attendance summary', 'att_summary', 6], ['Reports', 'reports', 7], ['Where the money goes', 'transparency', 4]],
    'class_treasurer' => [['Collect by section', 'collect', 6], ['Collection sheets', 'collections', 6], ['Where the money goes', 'transparency', 4]],
    'student'       => [['My payments', 'mypayments', 4], ['Where the money goes', 'transparency', 4], ['My attendance', 'myattendance', 6], ['Section attendance', 'att_summary', 6]],
];

// Student officers keep their own student account. A position (per term) lets them act in that role.
const POSITIONS = [
    'governor'        => ['Governor', false],
    'vice_president'  => ['Vice Governor', false],
    'treasurer'       => ['Treasurer', false],
    'auditor'         => ['Auditor', false],
    'secretary'       => ['Secretary', false],
    'class_officer'   => ['Class President', true],
    'class_treasurer' => ['Class Treasurer', true],
];

// The program chair (and admin) can view the portal as a class officer of a section, read-only.
const PREVIEWERS = ['chair', 'admin'];
const PREVIEW_ROLES = ['class_officer' => 'Class President', 'class_treasurer' => 'Class Treasurer'];

function start_secure_session(): void
{
    session_name('portal_sid');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'lifetime' => 0, 'path' => '/', 'secure' => is_https(), 'httponly' => true, 'samesite' => 'Lax',
    ]);
    session_start();
}

function clear_session(): void
{
    $_SESSION = [];
    session_regenerate_id(true);
}

function current_user(): ?array
{
    static $user = false;
    if ($user !== false) {
        return $user;
    }
    $user = null;
    if (!empty($_SESSION['uid'])) {
        $mins = max(5, (int)setting('session_minutes', '30'));
        if (time() - (int)($_SESSION['last'] ?? 0) > $mins * 60) {
            clear_session();
            flash('info', 'You were signed out because of inactivity.');
            return $user = null;
        }
        $row = q('SELECT * FROM users WHERE id = ? AND is_active = 1', [$_SESSION['uid']])->fetch();
        if ($row) {
            $_SESSION['last'] = time();
            $row['base_role'] = $row['role'];
            $row['position'] = null;
            $row['hats'] = false;
            if ($row['role'] === 'student' && $row['student_id'] && phase6_ready()) {
                $pos = q('SELECT * FROM positions WHERE student_id = ? AND term_id = ?', [$row['student_id'], current_term()['id']])->fetch();
                if ($pos && isset(POSITIONS[$pos['position']])) {
                    $row['position'] = $pos;
                    $row['hats'] = true;
                    if (($_SESSION['hat'] ?? 'officer') === 'officer') {
                        $row['role'] = $pos['position'];
                        if (POSITIONS[$pos['position']][1]) {
                            $row['section'] = $pos['section'];
                        }
                    }
                }
            }
            // Program chair or admin previewing a class officer's screens (read-only).
            $pv = $_SESSION['preview'] ?? null;
            if ($pv && in_array($row['role'], PREVIEWERS, true) && isset(PREVIEW_ROLES[$pv['role'] ?? ''])) {
                $row['real_role'] = $row['role'];
                $row['role'] = $pv['role'];
                $row['section'] = $pv['section'];
                $row['preview'] = true;
            } elseif ($pv) {
                unset($_SESSION['preview']);
            }
            $user = $row;
        } else {
            clear_session();
        }
    }
    return $user;
}

/** Returns an error message, or null when the login succeeded. */
function attempt_login(string $username, string $password): ?string
{
    $generic = 'Wrong username or password.';
    static $dummy = null;
    $u = q('SELECT * FROM users WHERE username = ?', [$username])->fetch();

    if (!$u || !$u['is_active']) {
        $dummy ??= password_hash('timing-equalizer', PASSWORD_DEFAULT);
        password_verify($password, $dummy);
        audit(null, 'login_failed', 'user', null, ['username' => mb_substr($username, 0, 40), 'reason' => $u ? 'inactive' : 'unknown']);
        return $generic;
    }

    if ($u['locked_until'] && strtotime($u['locked_until']) > time()) {
        $left = (int)ceil((strtotime($u['locked_until']) - time()) / 60);
        audit((int)$u['id'], 'login_blocked', 'user', $u['id']);
        return "Too many wrong attempts. Try again in $left minute(s).";
    }

    if (!password_verify($password, $u['password_hash'])) {
        $n = (int)$u['failed_attempts'] + 1;
        $max = (int)cfg('security', 'max_failed');
        if ($n >= $max) {
            $lock = (int)cfg('security', 'lock_minutes');
            q('UPDATE users SET failed_attempts = 0, locked_until = ? WHERE id = ?', [date('Y-m-d H:i:s', time() + $lock * 60), $u['id']]);
            audit((int)$u['id'], 'account_locked', 'user', $u['id'], ['minutes' => $lock]);
            return "Too many wrong attempts. Try again in $lock minute(s).";
        }
        q('UPDATE users SET failed_attempts = ? WHERE id = ?', [$n, $u['id']]);
        audit((int)$u['id'], 'login_failed', 'user', $u['id'], ['attempt' => $n]);
        return $generic;
    }

    if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
        q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $u['id']]);
    }
    q('UPDATE users SET failed_attempts = 0, locked_until = NULL, last_login = ? WHERE id = ?', [now(), $u['id']]);
    session_regenerate_id(true);
    unset($_SESSION['hat']);
    $_SESSION['uid'] = (int)$u['id'];
    $_SESSION['last'] = time();
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
    audit((int)$u['id'], 'login', 'user', $u['id']);
    return null;
}

function require_login(bool $allowPendingPassword = false, bool $allowNoPhoto = false): array
{
    $u = current_user();
    if (!$u) {
        redirect('login');
    }
    if ($u['must_change_password'] && !$allowPendingPassword) {
        redirect('password');
    }
    if ($u['base_role'] === 'student' && !$u['must_change_password'] && !$allowNoPhoto && !student_has_photo($u)) {
        redirect('photo');                       // students must add their photo before anything else
    }
    return $u;
}

function require_role(array $roles): array
{
    $u = require_login();
    if (!in_array($u['role'], $roles, true)) {
        http_response_code(403);
        render('error', ['code' => 403, 'message' => 'Your role does not have access to this page.'], 'Not allowed');
        exit;
    }
    return $u;
}

function role_label(string $role): string
{
    return ROLES[$role] ?? $role;
}
