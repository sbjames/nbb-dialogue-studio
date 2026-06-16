<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/bootstrap.php';

use App\AiRuntime\Database;
use App\AiRuntime\Endpoint;
use App\AiRuntime\ManifestService;

Endpoint::handle('getRuntimeManifest', ['GET'], function (array $payload, string $requestId): array {
    $gptKey = trim((string)($payload['gpt_key'] ?? Database::GPT_KEY)) ?: Database::GPT_KEY;
    return (new ManifestService())->manifest($gptKey);
});
