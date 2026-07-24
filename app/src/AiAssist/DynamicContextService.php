<?php
declare(strict_types=1);

namespace App\AiAssist;

final class DynamicContextService
{
    public function __construct(
        private DynamicContextTemplateRepository $templates = new DynamicContextTemplateRepository(),
        private DynamicContextTree $treeBuilder = new DynamicContextTree(),
    ) {}

    /** @param array<string,mixed> $payload @return array<string,mixed> */
    public function bootstrap(array $payload = []): array
    {
        Database::ensureSchema();
        $scenes = array_map(static fn(array $scene): array => [
            'id' => (int)$scene['id'],
            'title' => (string)$scene['title'],
            'act_number' => isset($scene['act_number']) ? (int)$scene['act_number'] : null,
            'scene_number' => isset($scene['scene_number']) ? (int)$scene['scene_number'] : null,
        ], \Repository::getAllScenes());
        $requestedScene = $this->positiveInt($payload['scene_id'] ?? null);
        $activeScene = $requestedScene ?? \Repository::getCurrentSceneId() ?? ($scenes ? (int)$scenes[0]['id'] : null);
        return [
            'schema_version' => 2,
            'active_scene_id' => $activeScene,
            'scenes' => $scenes,
            'templates' => $this->templates->activeTemplates(),
            'defaults' => $this->treeBuilder->normalizeConfig([
                'schema_version' => 2,
                'root' => 'focused_exchange',
            ]),
        ];
    }

    /** @param array<string,mixed> $payload @return array<string,mixed> */
    public function tree(array $payload): array
    {
        Database::ensureSchema();
        $sceneId = $this->requireSceneId($payload);
        $config = is_array($payload['config'] ?? null)
            ? $this->treeBuilder->normalizeConfig($payload['config'])
            : $this->treeBuilder->normalizeConfig(['schema_version' => 2, 'root' => 'focused_exchange']);
        if ((int)$config['schema_version'] === 2) {
            return $this->treeBuilder->genericTree(
                $sceneId,
                $config,
                $this->positiveInt($payload['focused_draft_id'] ?? null),
                $this->positiveInt($payload['focused_exchange_order'] ?? null)
            );
        }
        return $this->treeBuilder->tree($sceneId, $this->positiveInt($payload['focused_draft_id'] ?? null));
    }

    /** @param array<string,mixed> $payload @return array<string,mixed> */
    public function preview(array $payload): array
    {
        Database::ensureSchema();
        return $this->resolveForCluster(
            $this->requireSceneId($payload),
            $this->positiveInt($payload['focused_draft_id'] ?? null),
            $this->positiveInt($payload['template_id'] ?? null),
            $this->positiveInt($payload['template_version'] ?? null),
            is_array($payload['config'] ?? null) ? $payload['config'] : null,
            $this->positiveInt($payload['focused_exchange_order'] ?? null)
        ) ?? throw new \RuntimeException('Choose a context template or select context fields.');
    }

    /** @param array<string,mixed> $payload @return array<string,mixed> */
    public function save(array $payload, string $createdBy): array
    {
        Database::ensureSchema();
        if (!is_array($payload['config'] ?? null)) {
            throw new \RuntimeException('Context template configuration is required.');
        }
        $config = $this->treeBuilder->normalizeConfig($payload['config']);
        if (!$config['include_paths']) {
            throw new \RuntimeException('Select at least one context field before saving.');
        }
        $template = $this->templates->save(
            $this->positiveInt($payload['template_id'] ?? null),
            (string)($payload['name'] ?? ''),
            mb_substr(trim((string)($payload['description'] ?? '')), 0, 1000),
            $config,
            (string)($payload['change_note'] ?? ''),
            $createdBy
        );
        return ['template' => $template, 'templates' => $this->templates->activeTemplates()];
    }

    /** @param array<string,mixed> $payload @return array<string,mixed> */
    public function archive(array $payload): array
    {
        Database::ensureSchema();
        $templateId = $this->positiveInt($payload['template_id'] ?? null);
        if ($templateId === null) {
            throw new \RuntimeException('Choose a context template to archive.');
        }
        $this->templates->archive($templateId);
        return ['archived_template_id' => $templateId, 'templates' => $this->templates->activeTemplates()];
    }

    /**
     * @param array<string,mixed>|null $selection
     * @return array<string,mixed>|null
     */
    public function resolveForCluster(
        int $sceneId,
        ?int $focusedDraftId,
        ?int $templateId,
        ?int $templateVersion,
        ?array $selection,
        ?int $focusedExchangeOrder = null
    ): ?array {
        Database::ensureSchema();
        $templateMeta = null;
        if ($selection !== null) {
            $config = $this->treeBuilder->normalizeConfig($selection);
        } elseif ($templateId !== null) {
            $version = $this->templates->requireVersion($templateId, $templateVersion);
            $config = $this->treeBuilder->normalizeConfig((array)$version['config']);
            $template = (array)$version['template'];
            $templateMeta = [
                'id' => (int)$template['id'],
                'key' => (string)$template['template_key'],
                'name' => (string)$template['name'],
                'version' => (int)$version['version_number'],
            ];
        } else {
            return null;
        }

        $packet = $this->treeBuilder->preview($sceneId, $config, $focusedDraftId, $focusedExchangeOrder);
        $packet['template'] = $templateMeta;
        return $packet;
    }

    /** @param array<string,mixed> $payload */
    private function requireSceneId(array $payload): int
    {
        $sceneId = $this->positiveInt($payload['scene_id'] ?? null);
        if ($sceneId === null) {
            throw new \RuntimeException('Choose a scene for the context packet.');
        }
        return $sceneId;
    }

    private function positiveInt(mixed $value): ?int
    {
        return is_numeric((string)$value) && (int)$value > 0 ? (int)$value : null;
    }
}
