<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/bootstrap.php';

use App\AiRuntime\Endpoint;
use App\AiRuntime\JsonResponse;

Endpoint::handle('healthCheck', ['GET'], function (array $payload, string $requestId): array {
    return [
        'status' => 'healthy',
        'runtime_version' => JsonResponse::RUNTIME_VERSION,
        'server_time' => gmdate('c'),
    ];
});
