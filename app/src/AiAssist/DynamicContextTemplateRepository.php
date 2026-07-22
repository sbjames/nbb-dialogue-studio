<?php
declare(strict_types=1);

namespace App\AiAssist;

final class DynamicContextTemplateRepository
{
    /** @return array<int,array<string,mixed>> */
    public function activeTemplates(): array
    {
        $templates = \rows(
            'SELECT * FROM ai_assist_dynamic_context_templates WHERE template_type = ? AND status = ? ORDER BY name ASC, id ASC',
            ['exchange_packet', 'active']
        );
        return array_map(fn(array $template): array => $this->withCurrentVersion($template), $templates);
    }

    /** @return array<string,mixed> */
    public function requireTemplate(int $templateId): array
    {
        $template = \row(
            'SELECT * FROM ai_assist_dynamic_context_templates WHERE id = ? AND template_type = ? AND status = ?',
            [$templateId, 'exchange_packet', 'active']
        );
        if (!$template) {
            throw new \RuntimeException('Context template was not found.');
        }
        return $template;
    }

    /** @return array<string,mixed> */
    public function requireVersion(int $templateId, ?int $versionNumber = null): array
    {
        $template = $this->requireTemplate($templateId);
        $number = $versionNumber !== null && $versionNumber > 0
            ? $versionNumber
            : (int)$template['current_version_number'];
        $version = \row(
            'SELECT * FROM ai_assist_dynamic_context_template_versions WHERE template_id = ? AND version_number = ?',
            [$templateId, $number]
        );
        if (!$version) {
            throw new \RuntimeException('Context template version was not found.');
        }
        $version['config'] = $this->decodeConfig((string)$version['config_json']);
        $version['template'] = $template;
        return $version;
    }

    /** @param array<string,mixed> $config @return array<string,mixed> */
    public function save(?int $templateId, string $name, string $description, array $config, string $changeNote, string $createdBy): array
    {
        $name = trim($name);
        if ($name === '') {
            throw new \RuntimeException('Context template name is required.');
        }
        if (mb_strlen($name) > 190) {
            throw new \RuntimeException('Context template name is too long.');
        }
        $configJson = json_encode($config, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $pdo = \db();
        $pdo->beginTransaction();
        try {
            if ($templateId !== null && $templateId > 0) {
                $template = $this->requireTemplate($templateId);
                $versionNumber = (int)(\row(
                    'SELECT COALESCE(MAX(version_number), 0) + 1 AS next_version FROM ai_assist_dynamic_context_template_versions WHERE template_id = ?',
                    [$templateId]
                )['next_version'] ?? ((int)$template['current_version_number'] + 1));
                \execute_sql(
                    'UPDATE ai_assist_dynamic_context_templates SET name = ?, description = ?, current_version_number = ? WHERE id = ?',
                    [$name, trim($description), $versionNumber, $templateId]
                );
            } else {
                $versionNumber = 1;
                $key = $this->newKey($name);
                \execute_sql(
                    'INSERT INTO ai_assist_dynamic_context_templates (template_key, name, description, template_type, status, current_version_number, created_by) VALUES (?, ?, ?, ?, ?, 1, ?)',
                    [$key, $name, trim($description), 'exchange_packet', 'active', $createdBy]
                );
                $templateId = (int)$pdo->lastInsertId();
            }
            \execute_sql(
                'INSERT INTO ai_assist_dynamic_context_template_versions (template_id, version_number, config_json, change_note, checksum, created_by) VALUES (?, ?, ?, ?, ?, ?)',
                [$templateId, $versionNumber, $configJson, mb_substr(trim($changeNote), 0, 255), hash('sha256', $configJson), $createdBy]
            );
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        return $this->withCurrentVersion($this->requireTemplate((int)$templateId));
    }

    public function archive(int $templateId): void
    {
        $this->requireTemplate($templateId);
        \execute_sql('UPDATE ai_assist_dynamic_context_templates SET status = ? WHERE id = ?', ['archived', $templateId]);
    }

    /** @param array<string,mixed> $template @return array<string,mixed> */
    private function withCurrentVersion(array $template): array
    {
        $version = \row(
            'SELECT id, version_number, config_json, change_note, created_at FROM ai_assist_dynamic_context_template_versions WHERE template_id = ? AND version_number = ?',
            [(int)$template['id'], (int)$template['current_version_number']]
        );
        $template['current_version'] = $version ? [
            'id' => (int)$version['id'],
            'version_number' => (int)$version['version_number'],
            'config' => $this->decodeConfig((string)$version['config_json']),
            'change_note' => (string)($version['change_note'] ?? ''),
            'created_at' => (string)$version['created_at'],
        ] : null;
        return $template;
    }

    /** @return array<string,mixed> */
    private function decodeConfig(string $json): array
    {
        $decoded = json_decode($json, true);
        return is_array($decoded) ? $decoded : [];
    }

    private function newKey(string $name): string
    {
        $base = strtolower(trim((string)preg_replace('/[^a-z0-9]+/i', '_', $name), '_')) ?: 'context';
        return mb_substr($base, 0, 110) . '_' . bin2hex(random_bytes(8));
    }
}
