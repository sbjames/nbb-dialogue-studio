<?php
declare(strict_types=1);

namespace App\AiRuntime;

final class JsonResponse
{
    public const RUNTIME_VERSION = 'v1.0.0';

    public static function uuid(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }

    public static function readJsonBody(): array
    {
        $raw = file_get_contents('php://input');
        if ($raw === false || trim($raw) === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            throw new RuntimeError('INVALID_JSON', 'The request body must be valid JSON.', true, 400);
        }
        return $decoded;
    }

    public static function successEnvelope(array $data, string $requestId): array
    {
        return [
            'ok' => true,
            'request_id' => $requestId,
            'data' => $data,
            'errors' => [],
            'meta' => [
                'runtime_version' => self::RUNTIME_VERSION,
            ],
        ];
    }

    public static function errorEnvelope(string $requestId, string $code, string $message, bool $recoverable = false): array
    {
        return [
            'ok' => false,
            'request_id' => $requestId,
            'data' => null,
            'errors' => [
                [
                    'code' => $code,
                    'message' => $message,
                    'recoverable' => $recoverable,
                ],
            ],
            'meta' => [
                'runtime_version' => self::RUNTIME_VERSION,
            ],
        ];
    }

    public static function send(array $envelope, int $status = 200): void
    {
        \json_response($envelope, $status);
    }
}
