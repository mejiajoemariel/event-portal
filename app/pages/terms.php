<?php
$me = require_role(['admin']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'add_term') {
        $sy = trim((string)($_POST['school_year'] ?? ''));
        $sem = (string)($_POST['semester'] ?? '');
        if (!preg_match('/^(\d{4})-(\d{4})$/', $sy, $m) || (int)$m[2] !== (int)$m[1] + 1) {
            flash('error', 'School year must look like 2026-2027.');
        } elseif (!in_array($sem, ['1st Sem', '2nd Sem', 'Summer'], true)) {
            flash('error', 'Choose a semester.');
        } elseif (q('SELECT 1 FROM terms WHERE school_year = ? AND semester = ?', [$sy, $sem])->fetch()) {
            flash('error', 'That term already exists.');
        } else {
            q('INSERT INTO terms (school_year, semester, is_current) VALUES (?,?,0)', [$sy, $sem]);
            audit((int)$me['id'], 'term_created', 'term', db()->lastInsertId(), ['term' => "$sem AY $sy"]);
            flash('ok', "Term added: $sem AY $sy. Make it current when the semester starts, then upload its class list.");
        }
    } elseif ($action === 'make_current') {
        $id = (int)($_POST['id'] ?? 0);
        $t = q('SELECT * FROM terms WHERE id = ?', [$id])->fetch();
        if ($t) {
            $pdo = db();
            $pdo->beginTransaction();
            $pdo->exec('UPDATE terms SET is_current = 0');
            q('UPDATE terms SET is_current = 1 WHERE id = ?', [$id]);
            $pdo->commit();
            audit((int)$me['id'], 'term_set_current', 'term', $id, ['term' => term_label($t)]);
            flash('ok', term_label($t) . ' is now the current term.');
        }
    } elseif ($action === 'save_settings') {
        $new = [
            'session_minutes'        => (int)($_POST['session_minutes'] ?? 0),
            'disbursement_threshold' => (int)($_POST['disbursement_threshold'] ?? 0),
            'due_soon_days'          => (int)($_POST['due_soon_days'] ?? 0),
            'require_turnover'       => empty($_POST['require_turnover']) ? 0 : 1,
        ];
        $org = norm_text((string)($_POST['org_name'] ?? ''));
        if (mb_strlen($org) < 3 || mb_strlen($org) > 80) {
            flash('error', 'The organization name on receipts must have 3 to 80 characters.');
        } elseif ($new['session_minutes'] < 5 || $new['session_minutes'] > 240) {
            flash('error', 'Idle sign-out must be between 5 and 240 minutes.');
        } elseif ($new['disbursement_threshold'] < 1 || $new['disbursement_threshold'] > 1000000) {
            flash('error', 'The disbursement threshold must be a positive amount.');
        } elseif ($new['due_soon_days'] < 1 || $new['due_soon_days'] > 60) {
            flash('error', '"Due soon" days must be between 1 and 60.');
        } else {
            $old = [];
            foreach ($new as $k => $v) {
                $old[$k] = setting($k);
                q('INSERT INTO settings (key_name, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)', [$k, (string)$v]);
            }
            $old['org_name'] = setting('org_name', '');
            q('INSERT INTO settings (key_name, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)', ['org_name', $org]);
            $new['org_name'] = $org;
            audit((int)$me['id'], 'settings_changed', 'settings', null, ['old' => $old, 'new' => $new]);
            flash('ok', 'Settings saved.');
        }
    }
    redirect('terms');
}
$terms = q('SELECT t.*, (SELECT COUNT(*) FROM enrollments e WHERE e.term_id = t.id AND e.status = \'enrolled\') AS enrolled FROM terms t ORDER BY t.school_year DESC, t.semester DESC')->fetchAll();
$settings = [
    'session_minutes'        => setting('session_minutes', '30'),
    'disbursement_threshold' => setting('disbursement_threshold', '3000'),
    'due_soon_days'          => setting('due_soon_days', '7'),
    'require_turnover'       => setting('require_turnover', '1'),
    'org_name'               => setting('org_name', (string)cfg('app', 'name')),
];
render('terms', compact('terms', 'settings'), 'Terms and settings');
