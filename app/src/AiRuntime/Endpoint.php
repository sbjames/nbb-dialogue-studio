<?php
declare(strict_types=1);

namespace App\AiRuntime;

final class Endpoint
{
    /**
     * @param callable(array,string): array $handler
     */
    public static function handle(string $actionName, array $methods, callable $handler): void
    {
        $payload = [];
        $requestId = JsonResponse::uuid();
        $status = 200;
        $envelope = [];
        $operationKey = null;

        try {
            $method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
            if (!in_array($method, $methods, true)) {
                throw new RuntimeError('METHOD_NOT_ALLOWED', 'This endpoint does not support the current HTTP method.', false, 405);
            }
            $payload = $method === 'GET' ? $_GET : JsonResponse::readJsonBody();
            if (isset($payload['request_id']) && is_string($payload['request_id']) && trim($payload['request_id']) !== '') {
                $requestId = trim($payload['request_id']);
            }
            if (isset($payload['operation_key']) && is_string($payload['operation_key'])) {
                $operationKey = $payload['operation_key'];
            }

            if (!\is_installed()) {
                throw new RuntimeError('APPLICATION_NOT_INSTALLED', 'Application is not installed yet.', false, 503);
            }
            Database::ensureRuntimeSchema();
            Auth::requireAuth($requestId, $actionName, $payload);

            $data = $handler($payload, $requestId);
            $envelope = JsonResponse::successEnvelope($data, $requestId);
        } catch (RuntimeError $e) {
            $status = $e->statusCode();
            $envelope = JsonResponse::errorEnvelope($requestId, $e->errorCode(), $e->getMessage(), $e->recoverable());
        } catch (\Throwable $e) {
            $status = 500;
            $envelope = JsonResponse::errorEnvelope($requestId, 'RUNTIME_ERROR', 'The GPT v2 runtime could not complete the request.', false);
            \action_request_log('gpt_v2_runtime_exception', [
                'status' => $status,
                'action_name' => $actionName,
                'error' => $e->getMessage(),
            ]);
        }

        if ($envelope !== []) {
            (new AuditLogger())->logToolCall(
                $requestId,
                $actionName,
                $operationKey,
                $payload,
                $envelope,
                $status,
                $envelope['errors'][0]['message'] ?? null
            );
        }
        JsonResponse::send($envelope, $status);
    }
}
