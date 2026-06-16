<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/bootstrap.php';

use App\AiRuntime\ContextResolver;
use App\AiRuntime\Endpoint;

Endpoint::handle('getContextPack', ['POST'], function (array $payload, string $requestId): array {
    return (new ContextResolver())->resolve($payload, $requestId);
});
