<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

use App\AiClusterAssist\ClusterAssistService;

ai_assist_handle(function (array $payload): array {
    $service = new ClusterAssistService();
    return match ((string)($payload['action'] ?? 'generate')) {
        'bootstrap' => $service->bootstrap($payload),
        'generate' => $service->generate($payload),
        'start-local-run' => $service->startLocalRun($payload),
        'complete-local-run' => $service->completeLocalRun($payload),
        default => throw new RuntimeException('Unsupported AI Cluster Assist action.'),
    };
});
