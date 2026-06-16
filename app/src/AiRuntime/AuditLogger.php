<?php
declare(strict_types=1);

namespace App\AiRuntime;

final class AuditLogger
{
    public function logToolCall(
        ?string $requestId,
        string $actionName,
        ?string $operationKey,
        array $requestPayload,
        array $responsePayload,
        int $statusCode,
        ?string $errorMessage = null
    ): void {
        try {
            \execute_sql(
                'INSERT INTO ai_tool_call_logs (request_id, action_name, operation_key, request_payload, response_payload, status_code, error_message)
                 VALUES (?, ?, ?, ?, ?, ?, ?)',
                [
                    $requestId,
                    $actionName,
                    $operationKey,
                    $this->safeJson($this->redact($requestPayload)),
                    $this->safeJson($responsePayload),
                    $statusCode,
                    $errorMessage,
                ]
            );
        } catch (\Throwable $e) {
            \action_request_log('gpt_v2_audit_failed', [
                'status' => $statusCode,
                'action_name' => $actionName,
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function redact(array $payload): array
    {
        unset($payload['x_gpt_v2_key'], $payload['api_key'], $payload['token']);
        return $payload;
    }

    private function safeJson(array $payload): string
    {
        return json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';
    }
}
