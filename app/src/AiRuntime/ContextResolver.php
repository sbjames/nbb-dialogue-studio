<?php
declare(strict_types=1);

namespace App\AiRuntime;

final class ContextResolver
{
    public function resolve(array $payload, string $requestId): array
    {
        $gptKey = trim((string)($payload['gpt_key'] ?? Database::GPT_KEY)) ?: Database::GPT_KEY;
        $intentKey = trim((string)($payload['intent_key'] ?? ''));
        $bundleKey = trim((string)($payload['context_bundle_key'] ?? ''));
        $selectors = $payload['selectors'] ?? [];
        if (!is_array($selectors)) {
            $selectors = [];
        }
        $selectors = array_replace($this->selectorsFromPlan($requestId, $gptKey), $selectors);
        $maxTokens = max(500, min(12000, (int)($payload['max_tokens'] ?? 3500)));

        if ($intentKey === '' || $bundleKey === '') {
            throw new RuntimeError('MISSING_CONTEXT_REQUEST', 'intent_key and context_bundle_key are required.', true, 422);
        }

        $moduleRepository = new ModuleRepository();
        $bundle = $moduleRepository->findContextBundle($bundleKey);
        if (!$bundle) {
            throw new RuntimeError('UNKNOWN_CONTEXT_BUNDLE', 'The requested context bundle is not active.', false, 404);
        }

        if ($bundleKey === 'dialogue.generation.context' && empty($selectors['scene_id'])) {
            throw new RuntimeError('MISSING_SCENE_ID', 'A scene_id is required for this context pack.', true, 422);
        }

        $instructionRepository = new InstructionRepository();
        $instructionKeys = array_values(array_unique(array_merge(
            $instructionRepository->activeGlobalKeys($gptKey),
            $bundle['instruction_keys']
        )));
        $instructions = $instructionRepository->instructionsByKeys($gptKey, $instructionKeys);

        $contextRepository = new ContextRepository();
        $scene = null;
        $characters = [];
        $continuity = [];
        $contextItems = [];
        $aiFragments = $contextRepository->aiContextFragments($selectors, 8);

        if (!empty($selectors['scene_id'])) {
            $sceneId = (int)$selectors['scene_id'];
            $scene = $contextRepository->sceneBrief($sceneId);
            if (!$scene) {
                throw new RuntimeError('SCENE_NOT_FOUND', 'No scene exists for the selected scene_id.', true, 404);
            }
            $selectedCharacters = isset($selectors['characters']) && is_array($selectors['characters'])
                ? array_values(array_filter(array_map('strval', $selectors['characters'])))
                : [];
            $characters = $contextRepository->sceneCharacters($sceneId, $selectedCharacters);
            $characterNames = array_values(array_map(fn(array $character) => (string)$character['name'], $characters));
            $characterIds = array_values(array_map(fn(array $character) => (int)$character['id'], $characters));
            $continuity = $contextRepository->continuity($sceneId, $characterNames, 8);
            $contextItems = $contextRepository->scopedContextItems($sceneId, $characterIds, 8);
        }

        $data = [
            'intent_key' => $intentKey,
            'context_bundle_key' => $bundleKey,
            'instructions' => array_map(fn(array $instruction) => [
                'instruction_key' => $instruction['instruction_key'],
                'title' => $instruction['title'],
                'instruction_type' => $instruction['instruction_type'],
                'priority' => $instruction['priority'],
                'body' => $instruction['body'],
            ], $instructions),
            'context' => [
                'scene' => $scene,
                'characters' => $characters,
                'continuity' => $continuity,
                'context_items' => $contextItems,
                'ai_context_fragments' => $aiFragments,
            ],
            'excluded' => [
                'deep_canon',
                'unrelated_scenes',
                'archived_notes',
                'full_character_dump',
                'raw_table_exports',
            ],
            'usage_guidance' => 'Write from this context only. If more facts are needed, ask for a missing selector or request a narrower context pack.',
            'estimated_tokens' => $this->estimateTokens($instructions, $scene, $characters, $continuity, $contextItems, $aiFragments),
            'max_tokens' => $maxTokens,
        ];

        if ($data['estimated_tokens'] > $maxTokens) {
            $data['usage_guidance'] .= ' The returned pack is near or over the requested token budget; prefer the highest-priority instructions and scene-scoped facts.';
        }

        return $data;
    }

    private function estimateTokens(mixed ...$parts): int
    {
        $text = json_encode($parts, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '';
        return (int)ceil(str_word_count(strip_tags($text)) * 1.35);
    }

    private function selectorsFromPlan(string $requestId, string $gptKey): array
    {
        $row = \row(
            'SELECT extracted_selectors FROM ai_request_plans WHERE request_id = ? AND gpt_key = ? LIMIT 1',
            [$requestId, $gptKey]
        );
        if (!$row) {
            return [];
        }

        $selectors = json_decode((string)($row['extracted_selectors'] ?? '{}'), true);
        return is_array($selectors) ? $selectors : [];
    }
}
