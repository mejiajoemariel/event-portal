<?php
declare(strict_types=1);

function current_term(): array
{
    $t = q('SELECT * FROM terms WHERE is_current = 1 ORDER BY id DESC LIMIT 1')->fetch()
        ?: q('SELECT * FROM terms ORDER BY id DESC LIMIT 1')->fetch();
    if (!$t) {
        http_response_code(500);
        exit('No school term exists. Import database/schema.sql again or add a term in the database.');
    }
    return $t;
}

function term_label(array $t): string
{
    return $t['semester'] . ' AY ' . $t['school_year'];
}

/** Initial passwords are throw-away (the student must change it at first sign-in), so a cheap hash keeps big imports fast. */
function temp_hash(string $pw): string
{
    return password_hash($pw, PASSWORD_BCRYPT, ['cost' => 4]);
}

/**
 * Makes sure a student has a login (username = student no., first password = birthday as YYYYMMDD).
 * @return array{status:string,password:?string} status: created | exists | no_birthday | conflict
 */
function ensure_student_account(int $studentId, string $studentNo, string $first, string $last, ?string $birthday, bool $randomIfNoBirthday = false): array
{
    $u = q('SELECT id FROM users WHERE student_id = ?', [$studentId])->fetch();
    if ($u) {
        q('UPDATE users SET is_active = 1 WHERE id = ?', [$u['id']]);
        return ['status' => 'exists', 'password' => null];
    }
    if (q('SELECT 1 FROM users WHERE username = ?', [$studentNo])->fetch()) {
        return ['status' => 'conflict', 'password' => null];
    }
    $pw = $birthday ? str_replace('-', '', $birthday) : ($randomIfNoBirthday ? random_password() : null);
    if ($pw === null) {
        return ['status' => 'no_birthday', 'password' => null];
    }
    q('INSERT INTO users (username, password_hash, full_name, role, student_id, must_change_password) VALUES (?,?,?,?,?,1)',
        [$studentNo, temp_hash($pw), trim($first . ' ' . $last), 'student', $studentId]);
    return ['status' => 'created', 'password' => $pw];
}

/** Gives the student a new random one-time password (creates the login if it does not exist). */
function reset_student_password(int $studentId): ?string
{
    $s = q('SELECT * FROM students WHERE id = ?', [$studentId])->fetch();
    if (!$s) {
        return null;
    }
    $pw = random_password();
    $u = q('SELECT id FROM users WHERE student_id = ?', [$studentId])->fetch();
    if ($u) {
        q('UPDATE users SET password_hash = ?, must_change_password = 1, failed_attempts = 0, locked_until = NULL, is_active = 1 WHERE id = ?', [temp_hash($pw), $u['id']]);
    } else {
        if (q('SELECT 1 FROM users WHERE username = ?', [$s['student_no']])->fetch()) {
            return null;
        }
        q('INSERT INTO users (username, password_hash, full_name, role, student_id, must_change_password) VALUES (?,?,?,?,?,1)',
            [$s['student_no'], temp_hash($pw), trim($s['firstname'] . ' ' . $s['lastname']), 'student', $studentId]);
    }
    return $pw;
}

function set_student_login_active(int $studentId, bool $active): void
{
    q('UPDATE users SET is_active = ? WHERE student_id = ?', [$active ? 1 : 0, $studentId]);
}

function like_escape(string $s): string
{
    return addcslashes($s, '%_\\');
}
