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
    'method' => $_SERVER['REQUEST_METHOD'] ?? '',
    'uri' => $_SERVER['REQUEST_URI'] ?? '',
    'remote_addr' => $_SERVER['REMOTE_ADDR'] ?? '',
    'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
    'accept' => $_SERVER['HTTP_ACCEPT'] ?? '',
    'content_type' => $_SERVER['CONTENT_TYPE'] ?? ($_SERVER['HTTP_CONTENT_TYPE'] ?? ''),
    'header_names' => $headerNames,
];
@file_put_contents(__DIR__ . '/private/gpt_public_probe.log', json_encode($entry, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL, FILE_APPEND | LOCK_EX);

$body = json_encode([
    'ok' => true,
    'probe' => 'php-json-v3',
    'service' => 'NBB Dialogue Studio GPT public probe v3',
    'updated' => '2026-06-11',
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

http_response_code(200);
header('Content-Type: application/json');
header('Cache-Control: no-store');
header('Access-Control-Allow-Origin: *');
header('Content-Length: ' . strlen($body));
echo $body;
