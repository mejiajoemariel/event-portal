<?php
// Email for password reset and email verification. Sent with PHP mail() from the portal's no-reply mailbox.

const RESET_MINUTES = 60;        // a reset link works for this long
const VERIFY_HOURS = 24;         // an email verification link works for this long
const RESET_PER_HOUR = 3;        // reset emails per account per hour
const RESET_PER_IP_HOUR = 10;    // reset requests per network address per hour

function email_ready(): bool
{
    static $ok = null;
    return $ok ??= col_exists('users', 'email') && table_exists('user_tokens');
}

function mail_from(): string
{
    return (string)(cfg('mail', 'from') ?: 'no-reply@jmtechnologies.net');
}

/** The public address of the portal, from the config (never from the request, so links cannot be redirected). */
function site_url(): string
{
    return rtrim((string)(cfg('app', 'url') ?: 'https://portal.jmtechnologies.net'), '/');
}

function send_mail(string $to, string $subject, string $body): bool
{
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    $name = (string)cfg('app', 'name');
    $from = mail_from();
    if (cfg('app', 'debug')) {                       // on a test computer: write the email to storage/mail.log instead
        @file_put_contents(STORAGE_ROOT . '/mail.log', "To: $to\nSubject: $subject\n\n$body\n----\n", FILE_APPEND);
        return true;
    }
    $headers = 'From: =?UTF-8?B?' . base64_encode($name) . "?= <$from>\r\nReply-To: $from\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit\r\nX-Mailer: portal";
    $ok = @mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', str_replace("\n", "\r\n", $body), $headers, '-f' . $from);
    if (!$ok) {
        error_log('Mail to ' . $to . ' failed: ' . $subject);
    }
    return $ok;
}

function mask_email(string $e): string
{
    [$a, $d] = array_pad(explode('@', $e, 2), 2, '');
    return mb_substr($a, 0, 2) . str_repeat('•', max(1, min(6, mb_strlen($a) - 2))) . '@' . $d;
}

/** Creates a one-time link token. Only its hash is stored. */
function make_token(int $uid, string $purpose, int $minutes, ?string $email = null): string
{
    $t = bin2hex(random_bytes(32));
    q('INSERT INTO user_tokens (user_id, purpose, token_hash, email, created_at, expires_at, ip) VALUES (?,?,?,?,?,?,?)',
        [$uid, $purpose, hash('sha256', $t), $email, now(), date('Y-m-d H:i:s', time() + $minutes * 60), substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45)]);
    return $t;
}

/** The token row when it is valid (right purpose, not used, not expired). */
function find_token(string $t, string $purpose): ?array
{
    if (!preg_match('/^[a-f0-9]{64}$/', $t)) {
        return null;
    }
    $r = q('SELECT tk.*, u.username, u.full_name, u.is_active FROM user_tokens tk JOIN users u ON u.id = tk.user_id
            WHERE tk.token_hash = ? AND tk.purpose = ? AND tk.used_at IS NULL AND tk.expires_at > ?', [hash('sha256', $t), $purpose, now()])->fetch();
    return $r && $r['is_active'] ? $r : null;
}
