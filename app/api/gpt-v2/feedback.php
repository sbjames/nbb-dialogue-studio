<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/bootstrap.php';

use App\AiRuntime\Database;
use App\AiRuntime\Endpoint;
use App\AiRuntime\RuntimeError;

Endpoint::handle('recordFeedback', ['POST'], function (array $payload, string $requestId): array {
    $type = trim((string)($payload['feedback_type'] ?? ''));
    $allowed = ['good', 'bad', 'bug', 'missing_context', 'wrong_tool', 'style_issue', 'other'];
    if (!in_array($type, $allowed, true)) {
        throw new RuntimeError('INVALID_FEEDBACK_TYPE', 'feedback_type is required and must be one of the allowed values.', true, 422);
    }
    $feedbackRequestId = isset($payload['request_id']) && is_string($payload['request_id']) && trim($payload['request_id']) !== ''
        ? trim($payload['request_id'])
        : $requestId;
    $feedbackPayload = isset($payload['payload']) && is_array($payload['payload']) ? $payload['payload'] : [];
    \execute_sql(
        'INSERT INTO ai_feedback (request_id, feedback_type, message, payload) VALUES (?, ?, ?, ?)',
        [
            $feedbackRequestId,
            $type,
            isset($payload['message']) ? trim((string)$payload['message']) : null,
            Database::json($feedbackPayload),
        ]
    );
    return [
        'recorded' => true,
        'feedback_type' => $type,
        'feedback_id' => (int)\db()->lastInsertId(),
    ];
});
