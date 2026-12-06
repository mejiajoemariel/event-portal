<?php
$me = require_role(['admin']);
$roleChoices = array_diff_key(ROLES, ['student' => 1]);   // student accounts come with the class list import (Phase 2)

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'create') {
        $username = trim((string)($_POST['username'] ?? ''));
        $name = trim((string)($_POST['full_name'] ?? ''));
        $role = (string)($_POST['role'] ?? '');
        $section = trim((string)($_POST['section'] ?? ''));
        $err = null;
        if (!preg_match('/^[A-Za-z0-9._-]{3,40}$/', $username)) {
            $err = 'Username: 3 to 40 letters, numbers, dots, dashes, or underscores.';
        } elseif ($name === '' || mb_strlen($name) > 120) {
            $err = 'Enter the full name (up to 120 characters).';
        } elseif (!isset($roleChoices[$role])) {
            $err = 'Choose a role.';
        } elseif ($role === 'class_officer' && $section === '') {
            $err = 'A class president or adviser needs a section (for example BSCS 1-A).';
        } elseif (q('SELECT 1 FROM users WHERE username = ?', [$username])->fetch()) {
            $err = 'That username is already taken.';
        }
        if ($err) {
            flash('error', $err);
        } else {
            $temp = random_password();
            q('INSERT INTO users (username, password_hash, full_name, role, section, must_change_password) VALUES (?,?,?,?,?,1)',
                [$username, password_hash($temp, PASSWORD_DEFAULT), $name, $role, $role === 'class_officer' ? $section : null]);
            $id = (int)db()->lastInsertId();
            audit((int)$me['id'], 'user_created', 'user', $id, ['username' => $username, 'role' => $role]);
            flash('ok', "Account created for $name. Temporary password: $temp (shown once, the user must change it at first login).");
        }
    } elseif (in_array($action, ['reset', 'toggle'], true)) {
        $id = (int)($_POST['id'] ?? 0);
        $t = q('SELECT * FROM users WHERE id = ?', [$id])->fetch();
        if (!$t) {
            flash('error', 'User not found.');
        } elseif ($t['id'] == $me['id']) {
            flash('error', 'Use "Change password" for your own account. You cannot deactivate yourself.');
        } elseif ($action === 'reset') {
            $temp = random_password();
            q('UPDATE users SET password_hash = ?, must_change_password = 1, failed_attempts = 0, locked_until = NULL WHERE id = ?',
                [password_hash($temp, PASSWORD_DEFAULT), $id]);
            audit((int)$me['id'], 'password_reset', 'user', $id);
            flash('ok', "New temporary password for {$t['full_name']}: $temp (shown once).");
        } else {
            $to = $t['is_active'] ? 0 : 1;
            if (!$to && $t['role'] === 'admin' && (int)q("SELECT COUNT(*) c FROM users WHERE role='admin' AND is_active=1 AND id <> ?", [$id])->fetch()['c'] === 0) {
                flash('error', 'At least one active administrator must remain.');
            } else {
                q('UPDATE users SET is_active = ? WHERE id = ?', [$to, $id]);
                audit((int)$me['id'], $to ? 'user_activated' : 'user_deactivated', 'user', $id);
                flash('ok', $t['full_name'] . ($to ? ' can sign in again.' : ' was deactivated and can no longer sign in.'));
            }
        }
    }
    redirect('users');
}

$users = q('SELECT id, username, full_name, role, section, is_active, must_change_password, last_login, locked_until FROM users ORDER BY is_active DESC, role, full_name')->fetchAll();
render('users', ['users' => $users, 'roleChoices' => $roleChoices, 'me' => $me], 'Users and roles');
