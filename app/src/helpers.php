<?php
declare(strict_types=1);

function h(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function slugify(string $value): string
{
    $value = strtolower(trim($value));
    $value = preg_replace('/[^a-z0-9]+/', '-', $value) ?? '';
    $value = trim($value, '-');
    return $value !== '' ? $value : 'item-' . bin2hex(random_bytes(3));
}

function json_response(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    exit;
}

function read_json_body(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }
    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        json_response(['ok' => false, 'error' => 'Invalid JSON body'], 400);
    }
    return $decoded;
}

function setting(string $key, ?string $default = null): ?string
{
    $stmt = db()->prepare('SELECT setting_value FROM settings WHERE setting_key = ?');
    $stmt->execute([$key]);
    $row = $stmt->fetch();
    return $row ? (string)$row['setting_value'] : $default;
}

function set_setting(string $key, ?string $value): void
{
    $stmt = db()->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
    $stmt->execute([$key, $value]);
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(403);
        exit('Invalid CSRF token. Go back and try again.');
    }
}

function is_admin_logged_in(): bool
{
    return !empty($_SESSION['user_id']);
}

function require_admin(): void
{
    if (!is_installed()) {
        header('Location: install/');
        exit;
    }
    if (!is_admin_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

function get_authorization_header(): string
{
    $headers = function_exists('getallheaders') ? getallheaders() : [];
    foreach ($headers as $name => $value) {
        if (strtolower((string)$name) === 'authorization') {
            return trim((string)$value);
        }
    }
    if (!empty($_SERVER['HTTP_AUTHORIZATION'])) {
        return trim((string)$_SERVER['HTTP_AUTHORIZATION']);
    }
    if (!empty($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
        return trim((string)$_SERVER['REDIRECT_HTTP_AUTHORIZATION']);
    }
    return '';
}

function require_action_auth(): void
{
    if (!is_installed()) {
        json_response(['ok' => false, 'error' => 'Application is not installed.'], 503);
    }
    $auth = get_authorization_header();
    if (!preg_match('/^Bearer\s+(.+)$/i', $auth, $matches)) {
        json_response(['ok' => false, 'error' => 'Missing Bearer token.'], 401);
    }
    $token = trim($matches[1]);
    $hash = setting('action_token_hash');
    if (!$hash || !password_verify($token, $hash)) {
        json_response(['ok' => false, 'error' => 'Invalid Bearer token.'], 401);
    }
}

function rows(string $sql, array $params = []): array
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function row(string $sql, array $params = []): ?array
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $result = $stmt->fetch();
    return $result ?: null;
}

function execute_sql(string $sql, array $params = []): int
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->rowCount();
}

function compact_text(?string $text, int $max = 1200): string
{
    $text = trim((string)$text);
    $text = preg_replace('/\s+/', ' ', $text) ?? $text;
    if (mb_strlen($text) > $max) {
        return mb_substr($text, 0, $max - 1) . '…';
    }
    return $text;
}
