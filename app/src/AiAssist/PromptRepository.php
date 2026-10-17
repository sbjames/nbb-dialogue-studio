<?php
declare(strict_types=1);

namespace App\AiAssist;

final class PromptRepository
{
    /** @return array<int,array<string,mixed>> */
    public function promptsForField(string $fieldKey): array
    {
        Database::ensureSchema();
        return \rows(
            'SELECT p.*, pfl.is_default, pfl.sort_order, v.version_number AS current_version_number
             FROM ai_assist_prompt_field_links pfl
             JOIN ai_assist_prompts p ON p.id = pfl.prompt_id
             LEFT JOIN ai_assist_prompt_versions v ON v.id = p.current_version_id
             WHERE pfl.field_key = ? AND pfl.enabled = 1 AND p.status = "active"
             ORDER BY pfl.is_default DESC, pfl.sort_order ASC, p.name ASC',
            [$fieldKey]
        );
    }

    /** @return array<string,mixed> */
    public function requirePromptForField(int $promptId, string $fieldKey): array
    {
        $prompt = \row(
            'SELECT p.*, pfl.is_default
             FROM ai_assist_prompt_field_links pfl
             JOIN ai_assist_prompts p ON p.id = pfl.prompt_id
             WHERE p.id = ? AND pfl.field_key = ? AND pfl.enabled = 1 AND p.status = "active"',
            [$promptId, $fieldKey]
        );
        if (!$prompt) {
            throw new \RuntimeException('Prompt is not linked to this field.');
        }
        return $prompt;
    }

    /** @return array<int,array<string,mixed>> */
    public function versionsForPrompt(int $promptId): array
    {
        return \rows('SELECT * FROM ai_assist_prompt_versions WHERE prompt_id = ? AND status <> "archived" ORDER BY version_number DESC', [$promptId]);
    }

    /** @return array<string,mixed> */
    public function requireVersion(int $promptId, ?int $versionId): array
    {
        if ($versionId !== null && $versionId > 0) {
            $version = \row('SELECT * FROM ai_assist_prompt_versions WHERE id = ? AND prompt_id = ? AND status <> "archived"', [$versionId, $promptId]);
        } else {
            $version = \row(
                'SELECT v.* FROM ai_assist_prompts p JOIN ai_assist_prompt_versions v ON v.id = p.current_version_id WHERE p.id = ? AND v.status <> "archived"',
                [$promptId]
            );
        }
        if (!$version) {
            throw new \RuntimeException('Prompt version is missing or archived.');
        }
        return $version;
    }

    /** @return array<int,array<string,mixed>> */
    public function contextPresetsForField(string $fieldKey, array $allowedKeys): array
    {
        $presets = \rows(
            'SELECT * FROM ai_assist_context_presets WHERE status = "active" AND (field_key IS NULL OR field_key = ?) ORDER BY name ASC',
            [$fieldKey]
        );
        foreach ($presets as &$preset) {
            $items = \rows('SELECT * FROM ai_assist_context_preset_items WHERE context_preset_id = ? ORDER BY sort_order ASC, id ASC', [(int)$preset['id']]);
            $preset['items'] = array_values(array_filter($items, static fn(array $item): bool => in_array((string)$item['variable_key'], $allowedKeys, true)));
        }
        unset($preset);
        return $presets;
    }

    /** @return array<string,mixed> */
    public function requirePresetForField(?int $presetId, string $fieldKey, array $allowedKeys): array
    {
        if ($presetId !== null && $presetId > 0) {
            $preset = \row('SELECT * FROM ai_assist_context_presets WHERE id = ? AND status = "active" AND (field_key IS NULL OR field_key = ?)', [$presetId, $fieldKey]);
        } else {
            $setting = \row('SELECT default_context_preset_id FROM ai_assist_field_settings WHERE field_key = ?', [$fieldKey]);
            $preset = $setting && !empty($setting['default_context_preset_id'])
                ? \row('SELECT * FROM ai_assist_context_presets WHERE id = ? AND status = "active"', [(int)$setting['default_context_preset_id']])
                : null;
        }
        if (!$preset) {
            throw new \RuntimeException('Context preset is missing.');
        }
        $items = \rows('SELECT * FROM ai_assist_context_preset_items WHERE context_preset_id = ? ORDER BY sort_order ASC, id ASC', [(int)$preset['id']]);
        $items = array_values(array_filter($items, static fn(array $item): bool => in_array((string)$item['variable_key'], $allowedKeys, true)));
        $preset['items'] = $items;
        return $preset;
    }

    /** @return array<int,array<string,mixed>> */
    public function instructionBlocksForPrompt(int $promptId): array
    {
        return \rows(
            'SELECT b.*, pil.required, pil.sort_order AS link_sort_order
             FROM ai_assist_prompt_instruction_links pil
             JOIN ai_assist_instruction_blocks b ON b.id = pil.instruction_block_id
             WHERE pil.prompt_id = ? AND b.status = "active"
             ORDER BY pil.required DESC, pil.sort_order ASC, b.sort_order ASC',
            [$promptId]
        );
    }

    /** @return array<int,array<string,mixed>> */
    public function optionalInstructionBlocks(): array
    {
        return \rows('SELECT * FROM ai_assist_instruction_blocks WHERE status = "active" ORDER BY sort_order ASC, name ASC');
    }

    /** @return array<int,array<string,mixed>> */
    public function selectedInstructionBlocks(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (!$ids) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        return \rows('SELECT * FROM ai_assist_instruction_blocks WHERE id IN (' . $placeholders . ') AND status = "active" ORDER BY sort_order ASC, name ASC', $ids);
    }

    /** @return array<int,array<string,mixed>> */
    public function providerProfiles(): array
    {
        return \rows('SELECT id, provider_key, name, driver, execution_mode, base_url, model, settings_json, enabled, is_default FROM ai_assist_provider_profiles WHERE enabled = 1 ORDER BY is_default DESC, name ASC');
    }

    /** @return array<string,mixed> */
    public function requireProvider(?int $providerId): array
    {
        if ($providerId !== null && $providerId > 0) {
            $provider = \row('SELECT * FROM ai_assist_provider_profiles WHERE id = ? AND enabled = 1', [$providerId]);
        } else {
            $provider = \row('SELECT * FROM ai_assist_provider_profiles WHERE enabled = 1 AND is_default = 1 ORDER BY id ASC LIMIT 1');
        }
        if (!$provider) {
            throw new \RuntimeException('Provider profile is missing or disabled.');
        }
        return $provider;
    }

    /** @return array<int,array<string,mixed>> */
    public function recentRuns(string $fieldKey, ?int $entityId, int $limit = 8): array
    {
        $where = ['r.field_key = ?'];
        $params = [$fieldKey];
        if ($entityId !== null && $entityId > 0) {
            $where[] = 'r.entity_id = ?';
            $params[] = $entityId;
        }
        return \rows(
            'SELECT r.id, r.request_uuid, r.field_key, r.entity_id, r.output_mode, r.status, r.error_code, r.error_message,
                    r.goal, r.accepted_action, r.selected_result_index, r.created_at, r.completed_at,
                    p.name AS prompt_name, v.version_number, pp.name AS provider_name
             FROM ai_assist_runs r
             JOIN ai_assist_prompts p ON p.id = r.prompt_id
             JOIN ai_assist_prompt_versions v ON v.id = r.prompt_version_id
             JOIN ai_assist_provider_profiles pp ON pp.id = r.provider_profile_id
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY r.created_at DESC
             LIMIT ' . (int)$limit,
            $params
        );
    }

    /** @return array<string,mixed> */
    public function createVersion(int $promptId, int $expectedCurrentVersionId, string $system, string $user, string $contract, array $params, string $note, string $createdBy): array
    {
        $note = trim($note);
        if ($note === '') {
            throw new \RuntimeException('Change note is required.');
        }
        $pdo = \db();
        try {
            $pdo->beginTransaction();
            $prompt = \row('SELECT * FROM ai_assist_prompts WHERE id = ? FOR UPDATE', [$promptId]);
            if (!$prompt || (int)$prompt['current_version_id'] !== $expectedCurrentVersionId) {
                throw new \RuntimeException('Prompt version changed. Reload before saving a new version.');
            }
            $row = \row('SELECT MAX(version_number) AS max_version FROM ai_assist_prompt_versions WHERE prompt_id = ?', [$promptId]);
            $next = (int)($row['max_version'] ?? 0) + 1;
            $paramsJson = json_encode($params, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '{}';
            $checksum = hash('sha256', $system . "\n--\n" . $user . "\n--\n" . $contract . "\n--\n" . $paramsJson);
            \execute_sql(
                'INSERT INTO ai_assist_prompt_versions (prompt_id, version_number, system_template, user_template, output_contract, model_params_json, change_note, status, checksum, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, "published", ?, ?)',
                [$promptId, $next, $system, $user, $contract, $paramsJson, $note, $checksum, $createdBy]
            );
            $versionId = (int)$pdo->lastInsertId();
            \execute_sql('UPDATE ai_assist_prompts SET current_version_id = ? WHERE id = ?', [$versionId, $promptId]);
            $version = \row('SELECT * FROM ai_assist_prompt_versions WHERE id = ?', [$versionId]);
            $pdo->commit();
            return $version ?: [];
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public function setFieldDefaultPrompt(string $fieldKey, int $promptId): void
    {
        $this->requirePromptForField($promptId, $fieldKey);
        \execute_sql('UPDATE ai_assist_prompt_field_links SET is_default = 0 WHERE field_key = ?', [$fieldKey]);
        \execute_sql('UPDATE ai_assist_prompt_field_links SET is_default = 1 WHERE field_key = ? AND prompt_id = ?', [$fieldKey, $promptId]);
        \execute_sql('UPDATE ai_assist_field_settings SET default_prompt_id = ? WHERE field_key = ?', [$promptId, $fieldKey]);
    }

    /** @return array<string,mixed> */
    public function createPromptForField(string $fieldKey, string $name, string $description, string $outputMode, string $system, string $user, string $contract, string $note, string $createdBy, array $params = []): array
    {
        $name = trim($name);
        if ($name === '') {
            throw new \RuntimeException('Prompt name is required.');
        }
        $note = trim($note);
        if ($note === '') {
            throw new \RuntimeException('Change note is required.');
        }
        $outputMode = trim($outputMode) !== '' ? trim($outputMode) : 'replacement_text';
        $pdo = \db();
        try {
            $pdo->beginTransaction();
            $baseKey = strtolower((string)preg_replace('/[^a-z0-9]+/i', '_', $fieldKey . '_' . $name));
            $baseKey = trim($baseKey, '_') ?: 'ai_assist_prompt';
            $promptKey = substr($baseKey, 0, 130) . '_' . bin2hex(random_bytes(5));
            \execute_sql(
                'INSERT INTO ai_assist_prompts (prompt_key, name, description, intent_key, output_mode, status, created_by)
                 VALUES (?, ?, ?, ?, ?, "active", ?)',
                [$promptKey, $name, $description, $fieldKey, $outputMode, $createdBy]
            );
            $promptId = (int)$pdo->lastInsertId();
            $paramsJson = json_encode($params, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '{}';
            $checksum = hash('sha256', $system . "\n--\n" . $user . "\n--\n" . $contract . "\n--\n" . $paramsJson);
            \execute_sql(
                'INSERT INTO ai_assist_prompt_versions (prompt_id, version_number, system_template, user_template, output_contract, model_params_json, change_note, status, checksum, created_by)
                 VALUES (?, 1, ?, ?, ?, ?, ?, "published", ?, ?)',
                [$promptId, $system, $user, $contract, $paramsJson, $note, $checksum, $createdBy]
            );
            $versionId = (int)$pdo->lastInsertId();
            \execute_sql('UPDATE ai_assist_prompts SET current_version_id = ? WHERE id = ?', [$versionId, $promptId]);
            $sort = \row('SELECT COALESCE(MAX(sort_order), 0) + 10 AS next_sort FROM ai_assist_prompt_field_links WHERE field_key = ?', [$fieldKey]);
            \execute_sql(
                'INSERT INTO ai_assist_prompt_field_links (prompt_id, field_key, is_default, sort_order, enabled)
                 VALUES (?, ?, 0, ?, 1)',
                [$promptId, $fieldKey, (int)($sort['next_sort'] ?? 100)]
            );
            $pdo->commit();
            return $this->requirePromptForField($promptId, $fieldKey);
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /** @return array<string,mixed> */
    public function updatePromptForField(int $promptId, string $fieldKey, string $name, string $description, string $outputMode): array
    {
        $this->requirePromptForField($promptId, $fieldKey);
        $name = trim($name);
        if ($name === '') {
            throw new \RuntimeException('Prompt name is required.');
        }
        $outputMode = trim($outputMode) !== '' ? trim($outputMode) : 'replacement_text';
        \execute_sql(
            'UPDATE ai_assist_prompts SET name = ?, description = ?, output_mode = ? WHERE id = ?',
            [$name, $description, $outputMode, $promptId]
        );
        return $this->requirePromptForField($promptId, $fieldKey);
    }

    public function setCurrentVersionForField(int $promptId, string $fieldKey, int $versionId): void
    {
        $this->requirePromptForField($promptId, $fieldKey);
        $version = $this->requireVersion($promptId, $versionId);
        \execute_sql('UPDATE ai_assist_prompts SET current_version_id = ? WHERE id = ?', [(int)$version['id'], $promptId]);
    }

    public function archivePromptForField(int $promptId, string $fieldKey): void
    {
        $prompt = $this->requirePromptForField($promptId, $fieldKey);
        if ((int)($prompt['is_default'] ?? 0) === 1) {
            throw new \RuntimeException('Choose another default before deleting this prompt.');
        }
        \execute_sql('UPDATE ai_assist_prompt_field_links SET enabled = 0 WHERE prompt_id = ? AND field_key = ?', [$promptId, $fieldKey]);
        $activeLinks = \row('SELECT COUNT(*) AS count FROM ai_assist_prompt_field_links WHERE prompt_id = ? AND enabled = 1', [$promptId]);
        if ((int)($activeLinks['count'] ?? 0) === 0) {
            \execute_sql('UPDATE ai_assist_prompts SET status = "archived" WHERE id = ?', [$promptId]);
        }
    }

    public function archiveVersionForField(int $promptId, string $fieldKey, int $versionId): void
    {
        $prompt = $this->requirePromptForField($promptId, $fieldKey);
        if ((int)($prompt['current_version_id'] ?? 0) === $versionId) {
            throw new \RuntimeException('Choose another active version before deleting this version.');
        }
        $activeVersions = \row('SELECT COUNT(*) AS count FROM ai_assist_prompt_versions WHERE prompt_id = ? AND status <> "archived"', [$promptId]);
        if ((int)($activeVersions['count'] ?? 0) <= 1) {
            throw new \RuntimeException('Keep at least one prompt version.');
        }
        \execute_sql('UPDATE ai_assist_prompt_versions SET status = "archived" WHERE id = ? AND prompt_id = ?', [$versionId, $promptId]);
    }
}
