<?php
declare(strict_types=1);

namespace App\AiRuntime;

use App\AiRuntime\Contracts\OperationHandlerInterface;

final class OperationExecutor
{
    private const ALLOWED_HANDLERS = [
        'App\\AiRuntime\\Operations\\SceneLookupOperation' => true,
        'App\\AiRuntime\\Operations\\CharacterVoiceLookupOperation' => true,
        'App\\AiRuntime\\Operations\\DialogueSaveOperation' => true,
        'App\\AiRuntime\\Operations\\RepositoryOperation' => true,
    ];

    public function execute(array $payload, string $requestId): array
    {
        $operationKey = trim((string)($payload['operation_key'] ?? ''));
        $operationPayload = $this->operationPayload($payload);
        $confirmed = !empty($payload['confirmed']);
        if ($operationKey === '') {
            throw new RuntimeError('MISSING_OPERATION_KEY', 'operation_key is required.', true, 422);
        }

        $operation = (new ModuleRepository())->findOperation($operationKey);
        if (!$operation) {
            throw new RuntimeError('UNKNOWN_OPERATION', 'The requested operation is not active or does not exist.', false, 404);
        }

        $this->requireConfirmation($operation, $confirmed);
        $this->validatePayload($operation['argument_schema'], $operationPayload);

        $handlerClass = (string)$operation['handler_class'];
        if (!isset(self::ALLOWED_HANDLERS[$handlerClass]) || !class_exists($handlerClass)) {
            throw new RuntimeError('HANDLER_NOT_ALLOWED', 'The operation handler is not allowlisted.', false, 403);
        }

        $handler = new $handlerClass();
        if (!$handler instanceof OperationHandlerInterface) {
            throw new RuntimeError('INVALID_HANDLER', 'The operation handler is invalid.', false, 500);
        }

        $result = $handler->handle($operationPayload, [
            'request_id' => $requestId,
            'operation' => $operation,
        ]);

        return [
            'operation_key' => $operationKey,
            'confirmation_policy' => $operation['confirmation_policy'],
        ] + $result;
    }

    private function operationPayload(array $payload): array
    {
        $reserved = [
            'gpt_key' => true,
            'request_id' => true,
            'operation_key' => true,
            'confirmed' => true,
            'payload' => true,
            'arguments' => true,
        ];
        $operationPayload = array_diff_key($payload, $reserved);

        if (array_key_exists('payload', $payload)) {
            if (!is_array($payload['payload'])) {
                throw new RuntimeError('INVALID_OPERATION_PAYLOAD', 'payload must be a JSON object containing the operation-specific arguments.', true, 422);
            }
            $operationPayload = array_replace($operationPayload, $payload['payload']);
        }

        if (array_key_exists('arguments', $payload)) {
            if (!is_array($payload['arguments'])) {
                throw new RuntimeError('INVALID_OPERATION_PAYLOAD', 'arguments must be a JSON object containing the operation-specific arguments.', true, 422);
            }
            $operationPayload = array_replace($operationPayload, $payload['arguments']);
        }

        return $this->normalizeJsonFallbacks($operationPayload);
    }

    private function normalizeJsonFallbacks(array $payload): array
    {
        foreach ([
            'exchanges_json' => 'exchanges',
            'lines_json' => 'lines',
            'previews_json' => 'previews',
            'recipes_json' => 'recipes',
        ] as $source => $target) {
            if (array_key_exists($target, $payload) || !isset($payload[$source]) || !is_string($payload[$source])) {
                continue;
            }
            $decoded = json_decode($payload[$source], true);
            if (!is_array($decoded)) {
                throw new RuntimeError('INVALID_ARGUMENTS', $source . ' must be valid JSON.', true, 422);
            }
            $payload[$target] = $decoded;
        }

        return $payload;
    }

    private function requireConfirmation(array $operation, bool $confirmed): void
    {
        $policy = (string)$operation['confirmation_policy'];
        $needsConfirmation = $policy === 'always'
            || ($policy === 'before_write' && !empty($operation['is_write']))
            || ($policy === 'before_destructive' && !empty($operation['is_destructive']));
        if ($needsConfirmation && !$confirmed) {
            throw new RuntimeError('CONFIRMATION_REQUIRED', 'This operation writes to the site. Ask the user to confirm before calling again with confirmed=true.', true, 409);
        }
        if (!empty($operation['is_destructive'])) {
            throw new RuntimeError('DESTRUCTIVE_OPERATION_DISABLED', 'Destructive GPT v2 operations are disabled.', false, 403);
        }
    }

    private function validatePayload(array $schema, array &$payload): void
    {
        foreach (($schema['required'] ?? []) as $field) {
            if (!array_key_exists((string)$field, $payload) || $payload[(string)$field] === '' || $payload[(string)$field] === null) {
                throw new RuntimeError('INVALID_ARGUMENTS', 'Missing required operation payload field: ' . (string)$field, true, 422);
            }
        }
        $properties = is_array($schema['properties'] ?? null) ? $schema['properties'] : [];
        foreach ($properties as $field => $rules) {
            if (!array_key_exists((string)$field, $payload) || $payload[(string)$field] === null) {
                continue;
            }
            $type = (string)($rules['type'] ?? '');
            if ($type === 'integer') {
                if (!is_int($payload[$field]) && !(is_string($payload[$field]) && preg_match('/^-?\d+$/', $payload[$field]))) {
                    throw new RuntimeError('INVALID_ARGUMENTS', 'Operation payload field must be an integer: ' . (string)$field, true, 422);
                }
                $payload[$field] = (int)$payload[$field];
            } elseif ($type === 'string') {
                if (!is_scalar($payload[$field])) {
                    throw new RuntimeError('INVALID_ARGUMENTS', 'Operation payload field must be a string: ' . (string)$field, true, 422);
                }
                $payload[$field] = trim((string)$payload[$field]);
            } elseif ($type === 'array' && !is_array($payload[$field])) {
                throw new RuntimeError('INVALID_ARGUMENTS', 'Operation payload field must be an array: ' . (string)$field, true, 422);
            } elseif ($type === 'object' && !is_array($payload[$field])) {
                throw new RuntimeError('INVALID_ARGUMENTS', 'Operation payload field must be an object: ' . (string)$field, true, 422);
            } elseif ($type === 'number') {
                if (!is_int($payload[$field]) && !is_float($payload[$field]) && !(is_string($payload[$field]) && is_numeric($payload[$field]))) {
                    throw new RuntimeError('INVALID_ARGUMENTS', 'Operation payload field must be a number: ' . (string)$field, true, 422);
                }
                $payload[$field] = (float)$payload[$field];
            } elseif ($type === 'boolean') {
                if (is_bool($payload[$field])) {
                    continue;
                }
                if (is_int($payload[$field]) || is_string($payload[$field])) {
                    $payload[$field] = in_array(strtolower((string)$payload[$field]), ['1', 'true', 'yes', 'on'], true);
                    continue;
                }
                throw new RuntimeError('INVALID_ARGUMENTS', 'Operation payload field must be a boolean: ' . (string)$field, true, 422);
            }
        }
    }
}
