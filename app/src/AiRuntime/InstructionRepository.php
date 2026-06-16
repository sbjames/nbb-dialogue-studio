<?php
declare(strict_types=1);

namespace App\AiRuntime;

final class InstructionRepository
{
    public function profile(string $gptKey): ?array
    {
        return \row('SELECT * FROM ai_gpt_profiles WHERE gpt_key = ? AND is_active = 1 LIMIT 1', [$gptKey]);
    }

    public function activeGlobalKeys(string $gptKey): array
    {
        $profile = $this->profile($gptKey);
        if (!$profile) {
            return [];
        }
        $rows = \rows(
            'SELECT instruction_key
             FROM ai_instruction_fragments
             WHERE gpt_profile_id = ?
               AND always_include = 1
               AND is_active = 1
               AND (effective_from IS NULL OR effective_from <= NOW())
               AND (effective_to IS NULL OR effective_to >= NOW())
             ORDER BY priority ASC, instruction_key ASC',
            [(int)$profile['id']]
        );
        return array_values(array_map(fn(array $row) => (string)$row['instruction_key'], $rows));
    }

    public function instructionsByKeys(string $gptKey, array $keys): array
    {
        $keys = array_values(array_unique(array_filter(array_map('strval', $keys))));
        if (!$keys) {
            return [];
        }
        $profile = $this->profile($gptKey);
        if (!$profile) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($keys), '?'));
        $params = array_merge([(int)$profile['id']], $keys);
        $rows = \rows(
            'SELECT *
             FROM ai_instruction_fragments
             WHERE gpt_profile_id = ?
               AND instruction_key IN (' . $placeholders . ')
               AND is_active = 1
               AND (effective_from IS NULL OR effective_from <= NOW())
               AND (effective_to IS NULL OR effective_to >= NOW())
             ORDER BY instruction_key ASC, version DESC, updated_at DESC',
            $params
        );

        $latest = [];
        foreach ($rows as $row) {
            $key = (string)$row['instruction_key'];
            if (!isset($latest[$key])) {
                $latest[$key] = $this->normalizeInstruction($row);
            }
        }
        usort($latest, fn(array $a, array $b) => [$a['priority'], $a['instruction_key']] <=> [$b['priority'], $b['instruction_key']]);
        return array_values($latest);
    }

    public function allInstructions(string $gptKey): array
    {
        $profile = $this->profile($gptKey);
        if (!$profile) {
            return [];
        }
        $rows = \rows(
            'SELECT *
             FROM ai_instruction_fragments
             WHERE gpt_profile_id = ?
             ORDER BY is_active DESC, priority ASC, instruction_key ASC, version DESC',
            [(int)$profile['id']]
        );
        return array_map(fn(array $row) => $this->normalizeInstruction($row), $rows);
    }

    public function allContextBundles(): array
    {
        $rows = \rows(
            'SELECT *
             FROM ai_context_bundles
             WHERE is_active = 1
             ORDER BY bundle_key ASC'
        );
        return array_map(fn(array $row) => $this->normalizeContextBundle($row), $rows);
    }

    /**
     * @param array<string,array{bundle_keys:array<int,string>,intent_keys:array<int,string>}> $targets
     * @return array{selected_targets:array<int,string>,bundle_keys:array<int,string>,intent_keys:array<int,string>}
     */
    public function attachmentState(string $gptKey, string $instructionKey, array $targets): array
    {
        $bundleKeys = [];
        foreach ($this->allContextBundles() as $bundle) {
            if (in_array($instructionKey, $bundle['instruction_keys'], true)) {
                $bundleKeys[] = $bundle['bundle_key'];
            }
        }

        $intentKeys = [];
        $profile = $this->profile($gptKey);
        if ($profile) {
            $rows = \rows(
                'SELECT intent_key, required_instruction_keys
                 FROM ai_intent_rules
                 WHERE gpt_profile_id = ? AND is_active = 1',
                [(int)$profile['id']]
            );
            foreach ($rows as $row) {
                if (in_array($instructionKey, $this->jsonArray($row['required_instruction_keys'] ?? '[]'), true)) {
                    $intentKeys[] = (string)$row['intent_key'];
                }
            }
        }

        $selected = [];
        foreach ($targets as $targetKey => $target) {
            $targetBundleKeys = $target['bundle_keys'] ?? [];
            $targetIntentKeys = $target['intent_keys'] ?? [];
            $hasBundle = $targetBundleKeys !== [] && !array_diff($targetBundleKeys, $bundleKeys);
            $hasIntent = $targetIntentKeys === [] || !array_diff($targetIntentKeys, $intentKeys);
            if ($hasBundle && $hasIntent) {
                $selected[] = (string)$targetKey;
            }
        }

        return [
            'selected_targets' => $selected,
            'bundle_keys' => array_values(array_unique($bundleKeys)),
            'intent_keys' => array_values(array_unique($intentKeys)),
        ];
    }

    /**
     * @param array<int,string> $selectedTargets
     * @param array<string,array{bundle_keys:array<int,string>,intent_keys:array<int,string>}> $targets
     */
    public function syncInstructionAttachments(string $gptKey, string $instructionKey, array $selectedTargets, array $targets): void
    {
        $selectedTargets = array_values(array_unique(array_filter(array_map('strval', $selectedTargets))));
        $selectedBundleKeys = [];
        $selectedIntentKeys = [];
        $managedBundleKeys = [];
        $managedIntentKeys = [];

        foreach ($targets as $targetKey => $target) {
            foreach (($target['bundle_keys'] ?? []) as $bundleKey) {
                $managedBundleKeys[] = (string)$bundleKey;
                if (in_array((string)$targetKey, $selectedTargets, true)) {
                    $selectedBundleKeys[] = (string)$bundleKey;
                }
            }
            foreach (($target['intent_keys'] ?? []) as $intentKey) {
                $managedIntentKeys[] = (string)$intentKey;
                if (in_array((string)$targetKey, $selectedTargets, true)) {
                    $selectedIntentKeys[] = (string)$intentKey;
                }
            }
        }

        $this->syncBundleInstructionKeys(
            $instructionKey,
            array_values(array_unique($selectedBundleKeys)),
            array_values(array_unique($managedBundleKeys))
        );
        $this->syncIntentInstructionKeys(
            $gptKey,
            $instructionKey,
            array_values(array_unique($selectedIntentKeys)),
            array_values(array_unique($managedIntentKeys))
        );
    }

    /**
     * @param array<int,string> $managedBundleKeys
     */
    public function detachInstructionFromBundles(string $instructionKey, array $managedBundleKeys): void
    {
        $this->syncBundleInstructionKeys($instructionKey, [], $managedBundleKeys);
    }

    /**
     * @param array<int,string> $managedIntentKeys
     */
    public function detachInstructionFromIntents(string $gptKey, string $instructionKey, array $managedIntentKeys): void
    {
        $this->syncIntentInstructionKeys($gptKey, $instructionKey, [], $managedIntentKeys);
    }

    public function saveInstruction(string $gptKey, array $data): int
    {
        $profile = $this->profile($gptKey);
        if (!$profile) {
            throw new RuntimeError('UNKNOWN_GPT_PROFILE', 'The requested GPT profile does not exist.', false, 404);
        }
        $id = (int)($data['id'] ?? 0);
        $tags = $this->normalizeTags((string)($data['tags'] ?? ''));
        $params = [
            (string)$data['instruction_key'],
            (string)$data['title'],
            (string)$data['instruction_type'],
            (string)$data['body'],
            (int)$data['priority'],
            !empty($data['always_include']) ? 1 : 0,
            trim((string)($data['scope_type'] ?? '')) ?: null,
            trim((string)($data['scope_id'] ?? '')) ?: null,
            Database::json($tags),
            trim((string)($data['effective_from'] ?? '')) ?: null,
            trim((string)($data['effective_to'] ?? '')) ?: null,
            max(1, (int)($data['version'] ?? 1)),
            !empty($data['is_active']) ? 1 : 0,
        ];
        if ($id > 0) {
            \execute_sql(
                'UPDATE ai_instruction_fragments
                 SET instruction_key=?, title=?, instruction_type=?, body=?, priority=?, always_include=?, scope_type=?, scope_id=?, tags=?, effective_from=?, effective_to=?, version=?, is_active=?
                 WHERE id=? AND gpt_profile_id=?',
                array_merge($params, [$id, (int)$profile['id']])
            );
            return $id;
        }

        \execute_sql(
            'INSERT INTO ai_instruction_fragments (gpt_profile_id, instruction_key, title, instruction_type, body, priority, always_include, scope_type, scope_id, tags, effective_from, effective_to, version, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            array_merge([(int)$profile['id']], $params)
        );
        return (int)\db()->lastInsertId();
    }

    private function normalizeInstruction(array $row): array
    {
        $tags = json_decode((string)($row['tags'] ?? ''), true);
        return [
            'id' => (int)$row['id'],
            'instruction_key' => (string)$row['instruction_key'],
            'title' => (string)$row['title'],
            'instruction_type' => (string)$row['instruction_type'],
            'body' => (string)$row['body'],
            'priority' => (int)$row['priority'],
            'always_include' => (bool)$row['always_include'],
            'scope_type' => $row['scope_type'],
            'scope_id' => $row['scope_id'],
            'tags' => is_array($tags) ? $tags : [],
            'effective_from' => $row['effective_from'],
            'effective_to' => $row['effective_to'],
            'version' => (int)$row['version'],
            'is_active' => (bool)$row['is_active'],
            'updated_at' => $row['updated_at'] ?? null,
        ];
    }

    private function normalizeContextBundle(array $row): array
    {
        return [
            'bundle_key' => (string)$row['bundle_key'],
            'name' => (string)$row['name'],
            'description' => (string)($row['description'] ?? ''),
            'instruction_keys' => $this->jsonArray($row['instruction_keys'] ?? '[]'),
            'context_source_keys' => $this->jsonArray($row['context_source_keys'] ?? '[]'),
            'max_tokens' => (int)$row['max_tokens'],
        ];
    }

    /**
     * @param array<int,string> $selectedBundleKeys
     * @param array<int,string> $managedBundleKeys
     */
    private function syncBundleInstructionKeys(string $instructionKey, array $selectedBundleKeys, array $managedBundleKeys): void
    {
        $selectedBundleKeys = array_values(array_unique(array_filter(array_map('strval', $selectedBundleKeys))));
        $managedBundleKeys = array_values(array_unique(array_filter(array_map('strval', $managedBundleKeys))));
        if (!$managedBundleKeys) {
            return;
        }

        $placeholders = implode(',', array_fill(0, count($managedBundleKeys), '?'));
        $rows = \rows(
            'SELECT bundle_key, instruction_keys
             FROM ai_context_bundles
             WHERE bundle_key IN (' . $placeholders . ')',
            $managedBundleKeys
        );
        foreach ($rows as $row) {
            $bundleKey = (string)$row['bundle_key'];
            $instructionKeys = $this->jsonArray($row['instruction_keys'] ?? '[]');
            $instructionKeys = array_values(array_filter($instructionKeys, fn(string $key): bool => $key !== $instructionKey));
            if (in_array($bundleKey, $selectedBundleKeys, true)) {
                $instructionKeys[] = $instructionKey;
            }
            $instructionKeys = array_values(array_unique($instructionKeys));
            \execute_sql(
                'UPDATE ai_context_bundles SET instruction_keys = ? WHERE bundle_key = ?',
                [Database::json($instructionKeys), $bundleKey]
            );
        }
    }

    /**
     * @param array<int,string> $selectedIntentKeys
     * @param array<int,string> $managedIntentKeys
     */
    private function syncIntentInstructionKeys(string $gptKey, string $instructionKey, array $selectedIntentKeys, array $managedIntentKeys): void
    {
        $selectedIntentKeys = array_values(array_unique(array_filter(array_map('strval', $selectedIntentKeys))));
        $managedIntentKeys = array_values(array_unique(array_filter(array_map('strval', $managedIntentKeys))));
        if (!$managedIntentKeys) {
            return;
        }

        $profile = $this->profile($gptKey);
        if (!$profile) {
            return;
        }

        $placeholders = implode(',', array_fill(0, count($managedIntentKeys), '?'));
        $rows = \rows(
            'SELECT intent_key, required_instruction_keys
             FROM ai_intent_rules
             WHERE gpt_profile_id = ? AND intent_key IN (' . $placeholders . ')',
            array_merge([(int)$profile['id']], $managedIntentKeys)
        );
        foreach ($rows as $row) {
            $intentKey = (string)$row['intent_key'];
            $instructionKeys = $this->jsonArray($row['required_instruction_keys'] ?? '[]');
            $instructionKeys = array_values(array_filter($instructionKeys, fn(string $key): bool => $key !== $instructionKey));
            if (in_array($intentKey, $selectedIntentKeys, true)) {
                $instructionKeys[] = $instructionKey;
            }
            $instructionKeys = array_values(array_unique($instructionKeys));
            \execute_sql(
                'UPDATE ai_intent_rules SET required_instruction_keys = ? WHERE gpt_profile_id = ? AND intent_key = ?',
                [Database::json($instructionKeys), (int)$profile['id'], $intentKey]
            );
        }
    }

    private function jsonArray(mixed $value): array
    {
        $decoded = json_decode((string)$value, true);
        return is_array($decoded) ? array_values(array_filter(array_map('strval', $decoded))) : [];
    }

    private function normalizeTags(string $tags): array
    {
        $tags = trim($tags);
        if ($tags === '') {
            return [];
        }
        $decoded = json_decode($tags, true);
        if (is_array($decoded)) {
            return array_values(array_filter(array_map('strval', $decoded)));
        }
        return array_values(array_filter(array_map('trim', explode(',', $tags))));
    }
}
