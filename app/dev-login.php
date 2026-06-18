<?php
require_once __DIR__ . '/src/bootstrap.php';

$config = app_config();
$remoteAddr = (string)($_SERVER['REMOTE_ADDR'] ?? '');
$isLocalRequest = in_array($remoteAddr, ['127.0.0.1', '::1'], true);

if (!is_installed() || empty($config['debug']) || !$isLocalRequest) {
    http_response_code(404);
    exit('Not found');
}

function dev_login_redirect_target(): string
{
    $redirect = trim((string)($_GET['redirect'] ?? 'index.php'));
    if ($redirect === '') {
        return 'index.php';
    }
    if (str_starts_with($redirect, '/') || str_contains($redirect, '\\') || str_contains($redirect, "\0")) {
        return 'index.php';
    }
    if (preg_match('/^[a-z][a-z0-9+.-]*:/i', $redirect)) {
        return 'index.php';
    }

    $path = parse_url($redirect, PHP_URL_PATH);
    if (!is_string($path) || $path === '' || str_contains($path, '..')) {
        return 'index.php';
    }

    return $redirect;
}

$user = row('SELECT * FROM users ORDER BY id ASC LIMIT 1');
if (!$user) {
    http_response_code(500);
    exit('No local user found.');
}

$_SESSION['user_id'] = (int)$user['id'];
$_SESSION['user_email'] = (string)$user['email'];
header('Location: ' . dev_login_redirect_target());
exit;
