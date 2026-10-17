<?php
declare(strict_types=1);

namespace App\AiClusterAssist;

final class ClusterRequestValidator
{
    /** @param array<string,mixed> $payload @param array<string,mixed> $definition @return array<string,mixed> */
    public function validate(array $payload, array $definition): array
    {
        $schemaVersion = isset($payload['schema_version']) ? (int)$payload['schema_version'] : 1;
        if ($schemaVersion !== 1) {
            throw new \RuntimeException('Unsupported AI Cluster Assist schema version.');
        }
        $mode = (string)($payload['mode'] ?? 'generate_cluster');
        if (!in_array($mode, ['cluster_chat', 'field_chat', 'generate_cluster', 'quick_edit'], true)) {
            throw new \RuntimeException('Unsupported AI Cluster Assist mode.');
        }
        $entityId = $this->positiveInt($payload['entity_id'] ?? ($payload['entity']['id'] ?? null));
        if ($entityId === null) {
            throw new \RuntimeException('A valid cluster entity is required.');
        }
        $submittedType = trim((string)($payload['entity_type'] ?? ($payload['entity']['type'] ?? '')));
        if ($submittedType !== '' && $submittedType !== (string)$definition['entity_type']) {
            throw new \RuntimeException('Cluster entity type does not match the registered definition.');
        }

        $submitted = is_array($payload['fields'] ?? null) ? $payload['fields'] : [];
        if (array_is_list($submitted)) {
            $mapped = [];
            foreach ($submitted as $item) {
                if (!is_array($item) || !isset($item['key']) || isset($mapped[(string)$item['key']])) {
                    throw new \RuntimeException('Cluster fields must have unique registered keys.');
                }
                $mapped[(string)$item['key']] = (string)($item['value'] ?? '');
            }
            $submitted = $mapped;
        }
        $allowed = (array)$definition['fields'];
        foreach (array_keys($submitted) as $key) {
            if (!isset($allowed[(string)$key])) {
                throw new \RuntimeException('Request contains an unknown cluster field.');
            }
        }
        $fields = [];
        foreach ($allowed as $key => $field) {
            if (!array_key_exists($key, $submitted)) {
                throw new \RuntimeException('Request is missing a registered cluster field.');
            }
            $value = str_replace(["\r\n", "\r"], "\n", (string)$submitted[$key]);
            if (mb_strlen($value) > (int)($field['max_length'] ?? 4000)) {
                throw new \RuntimeException('A cluster field exceeds its allowed length.');
            }
            $fields[$key] = $value;
        }

        $locked = [];
        foreach ((array)($payload['locked_fields'] ?? []) as $key) {
            $key = (string)$key;
            if (!isset($allowed[$key])) {
                throw new \RuntimeException('Request locks an unknown cluster field.');
            }
            $locked[$key] = true;
        }

        $target = trim((string)($payload['target_field_key'] ?? ''));
        if (in_array($mode, ['quick_edit', 'field_chat'], true) && ($target === '' || !isset($allowed[$target]))) {
            throw new \RuntimeException('Focused AI work requires one registered target field.');
        }
        if ($target !== '' && !isset($allowed[$target])) {
            throw new \RuntimeException('Focused AI target is not registered.');
        }
        if ($target !== '' && isset($locked[$target])) {
            throw new \RuntimeException('Unlock this field before using AI Edit.');
        }

        $message = trim((string)($payload['message'] ?? $payload['goal'] ?? ''));
        if (mb_strlen($message) > 4000) {
            throw new \RuntimeException('Cluster message is too long.');
        }
        $history = [];
        $limit = max(0, min(12, (int)($definition['max_history_messages'] ?? 8)));
        foreach (array_slice((array)($payload['history'] ?? []), -$limit) as $row) {
            if (!is_array($row) || !in_array((string)($row['role'] ?? ''), ['user', 'assistant'], true)) {
                throw new \RuntimeException('Cluster history contains an invalid message.');
            }
            $content = trim((string)($row['content'] ?? ''));
            if ($content === '' || mb_strlen($content) > 2400) {
                throw new \RuntimeException('Cluster history message is empty or too long.');
            }
            $history[] = ['role' => (string)$row['role'], 'content' => $content];
        }

        $clientRequestId = trim((string)($payload['client_request_id'] ?? ''));
        if ($clientRequestId !== '' && !preg_match('/^[A-Za-z0-9._:-]{8,100}$/', $clientRequestId)) {
            throw new \RuntimeException('Client request ID is invalid.');
        }

        $contextTemplateId = $this->positiveInt($payload['context_template_id'] ?? null);
        $contextTemplateVersion = $this->positiveInt($payload['context_template_version'] ?? null);
        $contextSelection = is_array($payload['context_selection'] ?? null) ? $payload['context_selection'] : null;
        $beatKey = trim((string)($payload['beat_key'] ?? ''));
        if ($beatKey !== '' && !preg_match('/^[A-Za-z0-9_-]{1,120}$/', $beatKey)) {
            throw new \RuntimeException('Beat key is invalid.');
        }
        if ($contextTemplateVersion !== null && $contextTemplateId === null) {
            throw new \RuntimeException('Context template version requires a saved template.');
        }
        if ($contextTemplateId !== null && $contextSelection !== null) {
            throw new \RuntimeException('Use either a saved context template or a one-off context selection.');
        }

        return [
            'schema_version' => 1,
            'mode' => $mode,
            'entity_id' => $entityId,
            'entity_type' => (string)$definition['entity_type'],
            'parent_scene_id' => $this->positiveInt($payload['parent_scene_id'] ?? null),
            'fields' => $fields,
            'locked_fields' => array_keys($locked),
            'target_field_key' => $target !== '' ? $target : null,
            'message' => $message,
            'history' => $history,
            'prompt_id' => $this->positiveInt($payload['prompt_id'] ?? null),
            'provider_profile_id' => $this->positiveInt($payload['provider_profile_id'] ?? null),
            'model' => trim((string)($payload['model'] ?? '')),
            'temperature' => max(0.0, min(2.0, (float)($payload['temperature'] ?? 0.7))),
            'client_request_id' => $clientRequestId,
            'context_template_id' => $contextTemplateId,
            'context_template_version' => $contextTemplateVersion,
            'context_selection' => $contextSelection,
            'beat_key' => $beatKey !== '' ? $beatKey : null,
        ];
    }

    private function positiveInt(mixed $value): ?int
    {
        return is_numeric((string)$value) && (int)$value > 0 ? (int)$value : null;
    }
}
