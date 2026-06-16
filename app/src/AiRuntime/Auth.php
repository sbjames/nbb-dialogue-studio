<?php
declare(strict_types=1);

namespace App\AiRuntime;

final class Auth
{
    public static function requireAuth(string $requestId, string $actionName, array $payload): void
    {
        $token = self::headerValue();
        if ($token === '') {
            self::fail($requestId, $actionName, $payload, 'MISSING_GPT_V2_KEY', 'Missing X-GPT-V2-Key header.', 401);
        }

        $hash = (string)\setting('gpt_v2_key_hash', '');
        if ($hash === '') {
            self::fail($requestId, $actionName, $payload, 'GPT_V2_KEY_NOT_CONFIGURED', 'The GPT v2 API key has not been configured yet.', 503);
        }

        if (!password_verify($token, $hash)) {
            self::fail($requestId, $actionName, $payload, 'INVALID_GPT_V2_KEY', 'Invalid GPT v2 API key.', 401);
        }

        \action_request_log('gpt_v2_auth_ok', [
            'status' => 200,
            'action_name' => $actionName,
            'token_length' => strlen($token),
        ]);
    }

    private static function fail(string $requestId, string $actionName, array $payload, string $code, string $message, int $status): void
    {
        $envelope = JsonResponse::errorEnvelope($requestId, $code, $message, false);
        (new AuditLogger())->logToolCall($requestId, $actionName, null, $payload, $envelope, $status, $message);
        \action_request_log('gpt_v2_auth_failed', [
            'status' => $status,
            'action_name' => $actionName,
            'reason' => $code,
        ]);
        JsonResponse::send($envelope, $status);
    }

    private static function headerValue(): string
    {
        $headers = function_exists('getallheaders') ? getallheaders() : [];
        foreach ($headers as $name => $value) {
            if (strtolower((string)$name) === 'x-gpt-v2-key') {
                return trim((string)$value);
            }
        }
        if (!empty($_SERVER['HTTP_X_GPT_V2_KEY'])) {
            return trim((string)$_SERVER['HTTP_X_GPT_V2_KEY']);
        }
        return '';
    }
}
