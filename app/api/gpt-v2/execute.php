<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/bootstrap.php';

use App\AiRuntime\Endpoint;
use App\AiRuntime\OperationExecutor;

Endpoint::handle('executeOperation', ['POST'], function (array $payload, string $requestId): array {
    return (new OperationExecutor())->execute($payload, $requestId);
});
