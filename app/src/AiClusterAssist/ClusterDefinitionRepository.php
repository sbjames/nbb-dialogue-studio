<?php
declare(strict_types=1);

namespace App\AiClusterAssist;

final class ClusterDefinitionRepository
{
    /** @return array<string,mixed> */
    public function require(string $clusterKey): array
    {
        $definitions = $this->all();
        if (!isset($definitions[$clusterKey])) {
            throw new \RuntimeException('AI cluster is not registered.');
        }
        return $definitions[$clusterKey];
    }

    /** @return array<string,array<string,mixed>> */
    public function all(): array
    {
        $path = APP_ROOT . '/config/ai-clusters.php';
        $definitions = is_file($path) ? require $path : [];
        if (!is_array($definitions)) {
            throw new \RuntimeException('AI cluster registry is invalid.');
        }
        return $definitions;
    }

    /** @return array<string,mixed> */
    public function presentation(array $definition): array
    {
        $fields = [];
        foreach ($definition['fields'] as $key => $field) {
            $fields[$key] = [
                'field_key' => $key,
                'label' => (string)$field['label'],
                'help' => (string)($field['help'] ?? ''),
                'role' => (string)$field['role'],
                'format' => (string)($field['format'] ?? 'plain_text'),
                'max_length' => (int)($field['max_length'] ?? 4000),
            ];
        }
        return [
            'cluster_key' => (string)$definition['cluster_key'],
            'label' => (string)$definition['label'],
            'entity_type' => (string)$definition['entity_type'],
            'main_goal' => (string)$definition['main_goal'],
            'context_sources' => array_values(array_map('strval', $definition['context_sources'] ?? [])),
            'max_history_messages' => (int)($definition['max_history_messages'] ?? 8),
            'fields' => $fields,
        ];
    }
}
