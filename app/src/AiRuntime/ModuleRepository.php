<?php
declare(strict_types=1);

namespace App\AiRuntime;

final class ModuleRepository
{
    public function activeModulesWithOperations(): array
    {
        $modules = \rows('SELECT * FROM ai_modules WHERE is_active = 1 ORDER BY module_key ASC');
        $operations = \rows(
            'SELECT o.*, m.module_key
             FROM ai_operations o
             JOIN ai_modules m ON m.id = o.module_id
             WHERE o.is_active = 1 AND m.is_active = 1
             ORDER BY m.module_key ASC, o.operation_key ASC'
        );
        $grouped = [];
        foreach ($operations as $operation) {
            $grouped[(string)$operation['module_key']][] = $this->normalizeOperation($operation);
        }

        $result = [];
        foreach ($modules as $module) {
            $key = (string)$module['module_key'];
            $result[] = [
                'module_key' => $key,
                'name' => (string)$module['name'],
                'description' => (string)($module['description'] ?? ''),
                'version' => (string)$module['version'],
                'operations' => $grouped[$key] ?? [],
            ];
        }
        return $result;
    }

    public function activeIntentRules(string $gptKey): array
    {
        $profile = \row('SELECT id FROM ai_gpt_profiles WHERE gpt_key = ? AND is_active = 1 LIMIT 1', [$gptKey]);
        if (!$profile) {
            return [];
        }
        $rows = \rows(
            'SELECT *
             FROM ai_intent_rules
             WHERE gpt_profile_id = ? AND is_active = 1
             ORDER BY priority ASC, intent_key ASC',
            [(int)$profile['id']]
        );
        return array_map(fn(array $row) => $this->normalizeIntent($row), $rows);
    }

    public function findOperation(string $operationKey): ?array
    {
        $row = \row(
            'SELECT o.*, m.module_key
             FROM ai_operations o
             JOIN ai_modules m ON m.id = o.module_id
             WHERE o.operation_key = ? AND o.is_active = 1 AND m.is_active = 1
             LIMIT 1',
            [$operationKey]
        );
        return $row ? $this->normalizeOperation($row) + ['handler_class' => (string)$row['handler_class']] : null;
    }

    public function findContextBundle(string $bundleKey): ?array
    {
        $row = \row('SELECT * FROM ai_context_bundles WHERE bundle_key = ? AND is_active = 1 LIMIT 1', [$bundleKey]);
        if (!$row) {
            return null;
        }
        return [
            'bundle_key' => (string)$row['bundle_key'],
            'name' => (string)$row['name'],
            'description' => (string)($row['description'] ?? ''),
            'instruction_keys' => $this->jsonArray($row['instruction_keys'] ?? '[]'),
            'context_source_keys' => $this->jsonArray($row['context_source_keys'] ?? '[]'),
            'selection_policy' => json_decode((string)($row['selection_policy'] ?? '{}'), true) ?: [],
            'max_tokens' => (int)$row['max_tokens'],
        ];
    }

    private function normalizeIntent(array $row): array
    {
        return [
            'intent_key' => (string)$row['intent_key'],
            'name' => (string)$row['name'],
            'description' => (string)($row['description'] ?? ''),
            'classifier_hint' => (string)$row['classifier_hint'],
            'example_phrases' => $this->jsonArray($row['example_phrases'] ?? '[]'),
            'required_instruction_keys' => $this->jsonArray($row['required_instruction_keys'] ?? '[]'),
            'required_context_bundle_key' => $row['required_context_bundle_key'] !== null ? (string)$row['required_context_bundle_key'] : null,
            'allowed_operation_keys' => $this->jsonArray($row['allowed_operation_keys'] ?? '[]'),
            'default_operation_key' => $row['default_operation_key'] !== null ? (string)$row['default_operation_key'] : null,
            'priority' => (int)$row['priority'],
            'allow_broad_context' => (bool)$row['allow_broad_context'],
        ];
    }

    private function normalizeOperation(array $row): array
    {
        return [
            'operation_key' => (string)$row['operation_key'],
            'name' => (string)$row['name'],
            'description' => (string)$row['description'],
            'when_to_use' => (string)$row['when_to_use'],
            'argument_schema' => json_decode((string)$row['argument_schema'], true) ?: [],
            'required_instruction_keys' => $this->jsonArray($row['required_instruction_keys'] ?? '[]'),
            'required_context_bundle_key' => $row['required_context_bundle_key'] !== null ? (string)$row['required_context_bundle_key'] : null,
            'is_read' => (bool)$row['is_read'],
            'is_write' => (bool)$row['is_write'],
            'is_destructive' => (bool)$row['is_destructive'],
            'confirmation_policy' => (string)$row['confirmation_policy'],
        ];
    }

    private function jsonArray(mixed $value): array
    {
        $decoded = json_decode((string)$value, true);
        return is_array($decoded) ? array_values($decoded) : [];
    }
}
