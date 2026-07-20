<?php
declare(strict_types=1);

namespace App\AiClusterAssist;

final class ClusterContextBuilder
{
    /** @param array<string,mixed> $definition @param array<string,mixed> $request @return array<string,mixed> */
    public function build(array $definition, array $request): array
    {
        $entityId = (int)$request['entity_id'];
        $entityType = (string)$definition['entity_type'];
        if ($entityType === 'scene') {
            $scene = \Repository::findScene($entityId);
            if (!$scene) {
                throw new \RuntimeException('Scene context was not found.');
            }
            return [
                'scene_id' => $entityId,
                'canonical' => [
                    'scene' => $this->only($scene, ['id', 'title', 'location', 'status']),
                    'characters' => $this->compactSceneCharacters(\Repository::sceneCharacters($entityId)),
                ],
                'source_labels' => (array)($definition['context_sources'] ?? []),
            ];
        }
        if ($entityType === 'exchange_draft') {
            $draft = \row('SELECT id, scene_id, title, recipe_snapshot_json, speaker_map_json, context_snapshot_json, user_instructions, object_context, workflow_status FROM dgen_exchange_drafts WHERE id = ? AND is_archived = 0', [$entityId]);
            if (!$draft) {
                throw new \RuntimeException('Exchange draft context was not found.');
            }
            $sceneId = (int)$draft['scene_id'];
            if (!empty($request['parent_scene_id']) && (int)$request['parent_scene_id'] !== $sceneId) {
                throw new \RuntimeException('Exchange draft does not belong to the selected scene.');
            }
            return [
                'scene_id' => $sceneId,
                'canonical' => [
                    'draft' => $this->only($draft, ['id', 'scene_id', 'title', 'user_instructions', 'object_context', 'workflow_status']),
                    'speaker_map' => $this->compactJson($this->decode((string)($draft['speaker_map_json'] ?? '')), 1800),
                    'recipe' => $this->compactJson($this->decode((string)($draft['recipe_snapshot_json'] ?? '')), 2400),
                    'selected_context' => $this->compactJson($this->decode((string)($draft['context_snapshot_json'] ?? '')), 2400),
                ],
                'source_labels' => (array)($definition['context_sources'] ?? []),
            ];
        }
        if ($entityType === 'character') {
            $character = \row('SELECT id, name, archetype, core_identity, current_want, current_fear, current_state, voice_notes, do_not_write, status FROM characters WHERE id = ?', [$entityId]);
            if (!$character) {
                throw new \RuntimeException('Character context was not found.');
            }
            $sceneId = !empty($request['parent_scene_id']) ? (int)$request['parent_scene_id'] : null;
            if ($sceneId && !\Repository::findScene($sceneId)) {
                throw new \RuntimeException('Character scene context was not found.');
            }
            return [
                'scene_id' => $sceneId,
                'canonical' => ['character' => $character, 'scene_characters' => $sceneId ? $this->compactSceneCharacters(\Repository::sceneCharacters($sceneId)) : []],
                'source_labels' => (array)($definition['context_sources'] ?? []),
            ];
        }
        throw new \RuntimeException('Cluster entity type is not supported.');
    }

    /** @param array<string,mixed> $row @param array<int,string> $keys @return array<string,mixed> */
    private function only(array $row, array $keys): array
    {
        return array_intersect_key($row, array_flip($keys));
    }

    private function decode(string $json): mixed
    {
        $decoded = json_decode($json, true);
        return is_array($decoded) ? $decoded : [];
    }

    /** @param array<int,array<string,mixed>> $rows @return array<int,array<string,mixed>> */
    private function compactSceneCharacters(array $rows): array
    {
        return array_map(fn(array $row): array => $this->only($row, [
            'id', 'character_id', 'name', 'role_label', 'scene_want', 'tactic',
            'leverage_notes', 'risk_notes', 'scene_current_state', 'current_state',
            'voice_notes', 'do_not_write',
        ]), array_slice($rows, 0, 8));
    }

    private function compactJson(mixed $value, int $maxCharacters): mixed
    {
        $json = json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if (!is_string($json) || mb_strlen($json) <= $maxCharacters) {
            return $value;
        }
        return ['summary' => mb_substr($json, 0, $maxCharacters), 'truncated' => true];
    }
}
