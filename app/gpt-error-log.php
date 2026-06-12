<?php
declare(strict_types=1);

$headers = function_exists('getallheaders') ? getallheaders() : [];
$headerNames = [];
foreach ($headers as $name => $_value) {
    $normalized = strtolower((string)$name);
    if (in_array($normalized, ['authorization', 'cookie', 'set-cookie'], true)) {
        continue;
    }
    $headerNames[] = $normalized;
}
sort($headerNames);

$entry = [
    'time' => gmdate('c'),
    'code' => $_GET['code'] ?? '',
    'method' => $_SERVER['REQUEST_METHOD'] ?? '',
    'uri' => $_SERVER['REQUEST_URI'] ?? '',
    'redirect_status' => $_SERVER['REDIRECT_STATUS'] ?? '',
    'redirect_url' => $_SERVER['REDIRECT_URL'] ?? '',
    'remote_addr' => $_SERVER['REMOTE_ADDR'] ?? '',
    'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
    'accept' => $_SERVER['HTTP_ACCEPT'] ?? '',
    'header_names' => $headerNames,
];
@file_put_contents(__DIR__ . '/private/gpt_error_probe.log', json_encode($entry, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL, FILE_APPEND | LOCK_EX);

$status = (int)($_GET['code'] ?? 500);
if ($status < 400 || $status > 599) {
    $status = 500;
}
http_response_code($status);
header('Content-Type: application/json');
echo json_encode(['ok' => false, 'error' => 'HTTP error logged', 'status' => $status], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
