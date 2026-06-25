<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

ai_assist_handle(fn(array $payload): array => ai_assist_service()->savePromptVersion($payload, ai_assist_current_user_id()));
