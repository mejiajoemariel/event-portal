<?php
declare(strict_types=1);

function e(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function cfg(string $group, string $key)
{
    global $CONFIG;
    return $CONFIG[$group][$key] ?? null;
}

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}

function send_security_headers(): void
{
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data: blob:; style-src 'self'; script-src 'self'; frame-ancestors 'none'; form-action 'self'");
    header('Cache-Control: no-store');
    if (is_https()) {
        header('Strict-Transport-Security: max-age=31536000');
    }
}

function url(string $page = 'home', array $q = []): string
{
    return 'index.php?' . http_build_query(['p' => $page] + $q);
}

function redirect(string $page, array $q = []): never
{
    header('Location: ' . url($page, $q));
    exit;
}

function client_ip(): string
{
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

// ---- CSRF ----
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $sent = (string)($_POST['csrf'] ?? '');
    if (!hash_equals(csrf_token(), $sent)) {
        http_response_code(400);
        exit('This form has expired or is invalid. Go back, refresh the page, and try again.');
    }
}

function post_only(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit('Method not allowed.');
    }
    csrf_check();
}

// ---- Flash messages ----
function flash(string $type, string $msg): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg];
}

function take_flash(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

// ---- Views ----
function render(string $view, array $data = [], string $title = ''): void
{
    extract($data, EXTR_SKIP);
    ob_start();
    require APP_ROOT . '/views/' . $view . '.php';
    $content = ob_get_clean();
    $pageTitle = $title;
    require APP_ROOT . '/views/layout.php';
}

// ---- Audit trail ----
function audit(?int $userId, string $action, ?string $entity = null, $entityId = null, $detail = null): void
{
    try {
        if ($userId !== null && is_array($detail) && ($cu = current_user()) && (int)$cu['id'] === $userId && $cu['base_role'] !== $cu['role']) {
            $detail['as'] = $cu['role'];                       // the officer hat used for this action
        }
        q('INSERT INTO audit_log (user_id, action, entity, entity_id, detail, ip) VALUES (?,?,?,?,?,?)', [
            $userId, $action, $entity, $entityId === null ? null : (string)$entityId,
            $detail === null ? null : (is_string($detail) ? $detail : json_encode($detail, JSON_UNESCAPED_UNICODE)),
            client_ip(),
        ]);
    } catch (Throwable $e) {
        error_log('Audit write failed: ' . $e->getMessage());
    }
}

function random_password(int $len = 10): string
{
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789';
    $out = '';
    for ($i = 0; $i < $len; $i++) {
        $out .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return $out;
}

/** Link to a file in public/assets with its change time, so phones load the new version after an update. */
function asset(string $file): string
{
    static $dir = null;
    $dir ??= is_dir(APP_ROOT . '/../public/assets') ? APP_ROOT . '/../public/assets' : APP_ROOT . '/../assets';
    $t = @filemtime($dir . '/' . $file);
    return 'assets/' . $file . ($t ? '?v=' . $t : '');
}
