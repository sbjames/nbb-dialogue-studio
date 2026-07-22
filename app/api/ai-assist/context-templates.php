<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

use App\AiAssist\DynamicContextService;

ai_assist_handle(function (array $payload): array {
    $service = new DynamicContextService();
    return match ((string)($payload['action'] ?? 'bootstrap')) {
        'bootstrap' => $service->bootstrap($payload),
        'tree' => $service->tree($payload),
        'preview' => $service->preview($payload),
        'save' => $service->save($payload, 'user:' . (string)(ai_assist_current_user_id() ?? 0)),
        'archive' => $service->archive($payload),
        default => throw new RuntimeException('Unsupported context template action.'),
    };
});
