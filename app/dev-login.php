<?php
require_once __DIR__ . '/src/bootstrap.php';

$config = app_config();
$remoteAddr = (string)($_SERVER['REMOTE_ADDR'] ?? '');
$isLocalRequest = in_array($remoteAddr, ['127.0.0.1', '::1'], true);

if (!is_installed() || empty($config['debug']) || !$isLocalRequest) {
    http_response_code(404);
    exit('Not found');
}

$user = row('SELECT * FROM users ORDER BY id ASC LIMIT 1');
if (!$user) {
    http_response_code(500);
    exit('No local user found.');
}

$_SESSION['user_id'] = (int)$user['id'];
$_SESSION['user_email'] = (string)$user['email'];
header('Location: index.php');
exit;
