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

function get_custom_action_token_header(): string
{
    $headers = function_exists('getallheaders') ? getallheaders() : [];
    foreach ($headers as $name => $value) {
        if (strtolower((string)$name) === 'x-nbb-action-token') {
            return trim((string)$value);
        }
    }
    if (!empty($_SERVER['HTTP_X_NBB_ACTION_TOKEN'])) {
        return trim((string)$_SERVER['HTTP_X_NBB_ACTION_TOKEN']);
    }
    return '';
}

function action_request_log(string $event, array $context = []): void
{
    if (!defined('PRIVATE_DIR')) {
        return;
    }
    $headers = function_exists('getallheaders') ? getallheaders() : [];
    $headerNames = [];
    foreach ($headers as $name => $_value) {
        $normalized = strtolower((string)$name);
        if (in_array($normalized, ['authorization', 'cookie', 'set-cookie', 'x-nbb-action-token'], true)) {
            continue;
        }
        $headerNames[] = $normalized;
    }
    sort($headerNames);

    $entry = [
        'time' => gmdate('c'),
        'event' => $event,
        'method' => $_SERVER['REQUEST_METHOD'] ?? '',
        'uri' => $_SERVER['REQUEST_URI'] ?? '',
        'remote_addr' => $_SERVER['REMOTE_ADDR'] ?? '',
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
        'content_type' => $_SERVER['CONTENT_TYPE'] ?? ($_SERVER['HTTP_CONTENT_TYPE'] ?? ''),
        'header_names' => $headerNames,
    ] + $context;

    $line = json_encode($entry, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL;
    @file_put_contents(PRIVATE_DIR . '/action_requests.log', $line, FILE_APPEND | LOCK_EX);
}

function require_action_auth(): void
{
    if (!is_installed()) {
        action_request_log('auth_failed', ['status' => 503, 'reason' => 'not_installed']);
        json_response(['ok' => false, 'error' => 'Application is not installed.'], 503);
    }
    $auth = get_authorization_header();
    $customToken = get_custom_action_token_header();
    $authMode = 'none';
    $token = '';
    if (preg_match('/^Bearer\s+(.+)$/i', $auth, $matches)) {
        $authMode = 'authorization_bearer';
        $token = trim($matches[1]);
    } elseif ($customToken !== '') {
        $authMode = 'x_nbb_action_token';
        $token = $customToken;
    }

    if ($token === '') {
        action_request_log('auth_failed', [
            'status' => 401,
            'reason' => $auth === '' ? 'missing_action_token' : 'authorization_not_bearer',
            'authorization_header_present' => $auth !== '',
            'custom_token_header_present' => $customToken !== '',
        ]);
        json_response(['ok' => false, 'error' => 'Missing Action token.'], 401);
    }
    $hashes = array_filter([
        setting('action_token_hash'),
        setting('action_token_previous_hash'),
    ]);
    $tokenMatches = false;
    foreach ($hashes as $hash) {
        if (password_verify($token, $hash)) {
            $tokenMatches = true;
            break;
        }
    }
    if (!$tokenMatches) {
        action_request_log('auth_failed', [
            'status' => 401,
            'reason' => 'invalid_action_token',
            'auth_mode' => $authMode,
            'authorization_header_present' => $auth !== '',
            'custom_token_header_present' => $customToken !== '',
            'action_token_length' => strlen($token),
        ]);
        json_response(['ok' => false, 'error' => 'Invalid Action token.'], 401);
    }
    action_request_log('auth_ok', [
        'status' => 200,
        'auth_mode' => $authMode,
        'authorization_header_present' => $auth !== '',
        'custom_token_header_present' => $customToken !== '',
        'action_token_length' => strlen($token),
    ]);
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
