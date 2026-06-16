<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/bootstrap.php';

use App\AiRuntime\Endpoint;
use App\AiRuntime\PlannerService;

Endpoint::handle('planRequest', ['POST'], function (array $payload, string $requestId): array {
    return (new PlannerService())->plan($payload, $requestId);
});
