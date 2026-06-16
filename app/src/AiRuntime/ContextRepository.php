<?php
declare(strict_types=1);

namespace App\AiRuntime;

final class ContextRepository
{
    public function sceneBrief(int $sceneId): ?array
    {
        $scene = \Repository::findScene($sceneId);
        if (!$scene) {
            return null;
        }
        return [
            'id' => (int)$scene['id'],
            'slug' => (string)$scene['slug'],
            'title' => (string)$scene['title'],
            'act_number' => $scene['act_number'] !== null ? (int)$scene['act_number'] : null,
            'scene_number' => $scene['scene_number'],
            'location' => $scene['location'],
            'brief' => \compact_text($scene['summary'], 600),
            'pressure' => \compact_text($scene['pressure'], 700),
            'emotional_core' => \compact_text($scene['emotional_core'], 500),
            'public_witnesses' => \compact_text($scene['public_witnesses'], 400),
            'evidence_object' => $scene['evidence_object'],
            'deadline' => $scene['deadline'],
            'exit_state' => \compact_text($scene['exit_state'], 450),
            'song_trigger' => \compact_text($scene['song_trigger'], 450),
            'status' => $scene['status'],
        ];
    }

    public function sceneCharacters(int $sceneId, array $selectedNames = []): array
    {
        $selected = array_map('strtolower', array_map('strval', $selectedNames));
        $characters = [];
        foreach (\Repository::sceneCharacters($sceneId) as $character) {
            $name = (string)$character['name'];
            if ($selected && !in_array(strtolower($name), $selected, true)) {
                continue;
            }
            $characters[] = [
                'id' => (int)$character['id'],
                'slug' => (string)$character['slug'],
                'name' => $name,
                'role' => $character['role_label'],
                'core_identity' => \compact_text($character['core_identity'], 450),
                'scene_want' => \compact_text($character['scene_want'] ?: $character['current_want'], 350),
                'tactic' => \compact_text($character['tactic'], 300),
                'current_state' => \compact_text($character['scene_current_state'] ?: $character['current_state'], 350),
                'fear_or_risk' => \compact_text($character['risk_notes'] ?: $character['current_fear'], 350),
                'voice' => \compact_text($character['voice_notes'], 450),
                'do_not_write' => \compact_text($character['do_not_write'], 350),
                'status' => $character['status'],
            ];
        }
        return $characters;
    }

    public function continuity(int $sceneId, array $characterNames, int $limit = 8): array
    {
        $params = [$sceneId];
        $parts = ['scene_id = ?'];
        if ($characterNames) {
            $placeholders = implode(',', array_fill(0, count($characterNames), '?'));
            $parts[] = 'entity_name IN (' . $placeholders . ')';
            $params = array_merge($params, $characterNames);
        }
        $parts[] = '(status = "locked" AND entity_type IN ("rule","character","object","scene"))';
        $rows = \rows(
            'SELECT * FROM canon_items
             WHERE status IN ("active","locked","scene_specific")
               AND (' . implode(' OR ', $parts) . ')
             ORDER BY FIELD(status,"locked","active","scene_specific"), priority ASC, updated_at DESC
             LIMIT ' . (int)$limit,
            $params
        );
        return array_map(fn(array $item) => [
            'entity_type' => $item['entity_type'],
            'entity_name' => $item['entity_name'],
            'key' => $item['item_key'],
            'value' => \compact_text($item['item_value'], 500),
            'status' => $item['status'],
            'priority' => (int)$item['priority'],
        ], $rows);
    }

    public function scopedContextItems(int $sceneId, array $characterIds, int $limit = 8): array
    {
        $params = [$sceneId];
        $where = ['scene_id = ?'];
        if ($characterIds) {
            $placeholders = implode(',', array_fill(0, count($characterIds), '?'));
            $where[] = 'character_id IN (' . $placeholders . ')';
            $params = array_merge($params, $characterIds);
        }
        $where[] = '(scene_id IS NULL AND character_id IS NULL AND status = "locked")';
        $rows = \rows(
            'SELECT * FROM context_items
             WHERE status IN ("active","locked","scene_specific")
               AND (' . implode(' OR ', $where) . ')
             ORDER BY FIELD(status,"locked","active","scene_specific"), updated_at DESC
             LIMIT ' . (int)$limit,
            $params
        );
        return array_map(fn(array $item) => [
            'type' => $item['item_type'],
            'title' => $item['title'],
            'body' => \compact_text($item['body'], 500),
            'status' => $item['status'],
            'tags' => $item['tags'],
        ], $rows);
    }

    public function aiContextFragments(array $selectors, int $limit = 8): array
    {
        $params = [];
        $where = ['(scope_type IS NULL OR scope_type = "")'];
        if (!empty($selectors['scene_id'])) {
            $where[] = '(scope_type = "scene" AND scope_id = ?)';
            $params[] = (string)(int)$selectors['scene_id'];
        }
        if (!empty($selectors['characters']) && is_array($selectors['characters'])) {
            foreach ($selectors['characters'] as $character) {
                $where[] = '(scope_type = "character" AND LOWER(scope_id) = LOWER(?))';
                $params[] = (string)$character;
            }
        }
        $rows = \rows(
            'SELECT *
             FROM ai_context_fragments
             WHERE is_active = 1
               AND (effective_from IS NULL OR effective_from <= NOW())
               AND (effective_to IS NULL OR effective_to >= NOW())
               AND (' . implode(' OR ', $where) . ')
             ORDER BY priority ASC, updated_at DESC
             LIMIT ' . (int)$limit,
            $params
        );
        return array_map(fn(array $fragment) => [
            'fragment_key' => $fragment['fragment_key'],
            'title' => $fragment['title'],
            'source_type' => $fragment['source_type'],
            'scope_type' => $fragment['scope_type'],
            'scope_id' => $fragment['scope_id'],
            'body' => \compact_text($fragment['body'], 600),
            'token_estimate' => (int)$fragment['token_estimate'],
        ], $rows);
    }
}
