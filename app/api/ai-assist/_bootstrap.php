<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/bootstrap.php';

use App\AiAssist\AiAssistService;
use App\AiAssist\Database;

function ai_assist_service(): AiAssistService
{
    Database::ensureSchema();
    return new AiAssistService();
}

function ai_assist_current_user_id(): ?int
{
    return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
}

function ai_assist_require_admin_json(): void
{
    if (!is_installed()) {
        json_response(['ok' => false, 'error' => 'Application is not installed.'], 503);
    }
    if (!is_admin_logged_in()) {
        json_response(['ok' => false, 'error' => 'Authentication required.'], 401);
    }
}

function ai_assist_json_body_with_csrf(bool $requireCsrf = true): array
{
    $payload = read_json_body();
    if ($requireCsrf) {
        $token = (string)($payload['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
        if ($token === '' || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
            json_response(['ok' => false, 'error' => 'Invalid CSRF token.'], 403);
        }
    }
    return $payload;
}

function ai_assist_handle(callable $handler, bool $requireCsrf = true): void
{
    ai_assist_require_admin_json();
    try {
        $payload = $_SERVER['REQUEST_METHOD'] === 'GET' ? $_GET : ai_assist_json_body_with_csrf($requireCsrf);
        json_response(['ok' => true, 'data' => $handler($payload)]);
    } catch (Throwable $e) {
        $message = !empty(app_config()['debug']) ? $e->getMessage() : $e->getMessage();
        json_response(['ok' => false, 'error' => $message], 400);
    }
}
