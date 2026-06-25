<?php
declare(strict_types=1);

namespace App\AiAssist;

final class ContextRegistry
{
    /** @return array<int,string> */
    public static function keys(): array
    {
        return [
            'field_value','field_label','entity_type','goal',
            'character_name','character_description','character_want','character_need','character_fear','character_voice','character_relationships',
            'scene_title','scene_summary','scene_pressure','scene_entry_state','scene_exit_state','scene_characters',
            'exchange_recipe','exchange_goal','exchange_pressure','exchange_variables','exchange_dialogue',
            'speaker_name','current_dialogue_line','previous_dialogue_lines','next_dialogue_lines','full_exchange_dialogue','full_scene_dialogue',
            'active_writing_rules','active_recipe','canon_notes',
        ];
    }

    /** @param array<string,mixed> $request @param array<string,mixed> $field @param array<int,array<string,mixed>> $presetItems @return array<int,array<string,mixed>> */
    public function resolveAll(array $request, array $field, array $presetItems): array
    {
        $values = [];
        foreach ($presetItems as $item) {
            $key = (string)$item['variable_key'];
            if (!in_array($key, self::keys(), true)) {
                $values[] = self::value($key, $key, 'failed', '', [], 0, false, 'Unknown context variable.', !empty($item['required']));
                continue;
            }
            $options = json_decode((string)($item['options_json'] ?? '{}'), true);
            if (!is_array($options)) {
                $options = [];
            }
            $value = $this->resolve($key, $request, $field, $this->clampOptions($key, $options));
            $value['required'] = !empty($item['required']);
            if ($value['required'] && $value['status'] !== 'available' && $value['status'] !== 'truncated') {
                $value['blocks_generation'] = true;
            }
            $values[] = $value;
        }
        return $values;
    }

    /** @return array<string,mixed> */
    private function resolve(string $key, array $request, array $field, array $options): array
    {
        $entityId = self::positiveInt($request['entity_id'] ?? null);
        $parents = is_array($request['parent_context'] ?? null) ? $request['parent_context'] : [];
        $sceneId = self::positiveInt($parents['scene_id'] ?? null) ?: ($field['entity_type'] === 'scene' ? $entityId : null);
        $exchangeId = self::positiveInt($parents['exchange_id'] ?? null) ?: ($field['entity_type'] === 'exchange' ? $entityId : null);
        $lineIndex = self::positiveInt($parents['line_index'] ?? null);
        $currentValue = (string)($request['current_value'] ?? '');
        $goal = (string)($request['goal'] ?? '');

        return match ($key) {
            'field_value' => self::value($key, 'Current field value', 'available', $currentValue, ['source' => 'browser_unsaved']),
            'field_label' => self::value($key, 'Field label', 'available', (string)$field['label']),
            'entity_type' => self::value($key, 'Entity type', 'available', (string)$field['entity_type']),
            'goal' => self::value($key, 'Goal', trim($goal) === '' ? 'empty' : 'available', $goal),
            'character_name' => $this->characterField($key, 'Character name', $entityId, $field, 'name', $sceneId),
            'character_description' => $this->characterField($key, 'Character description', $entityId, $field, 'core_identity', $sceneId, $options),
            'character_want' => $this->characterField($key, 'Character want', $entityId, $field, 'current_want', $sceneId, $options),
            'character_need' => $this->characterField($key, 'Character need/state', $entityId, $field, 'current_state', $sceneId, $options),
            'character_fear' => $this->characterField($key, 'Character fear', $entityId, $field, 'current_fear', $sceneId, $options),
            'character_voice' => $this->characterField($key, 'Character voice', $entityId, $field, 'voice_notes', $sceneId, $options),
            'character_relationships' => $this->characterRelationships($sceneId, $entityId, $field, $options),
            'scene_title' => $this->sceneField($key, 'Scene title', $sceneId, 'title'),
            'scene_summary' => $this->sceneField($key, 'Scene summary', $sceneId, 'summary', $options),
            'scene_pressure' => $this->sceneField($key, 'Scene pressure', $sceneId, 'pressure', $options),
            'scene_entry_state' => $this->sceneEntryState($sceneId, $options),
            'scene_exit_state' => $this->sceneField($key, 'Scene exit state', $sceneId, 'exit_state', $options),
            'scene_characters' => $this->sceneCharacters($sceneId, $options),
            'exchange_recipe' => $this->exchangeRecipe($exchangeId, $options),
            'exchange_goal' => $this->exchangeField($key, 'Exchange goal', $exchangeId, 'summary', $options),
            'exchange_pressure' => $this->exchangeField($key, 'Exchange pressure', $exchangeId, 'local_pressure', $options),
            'exchange_variables' => $this->exchangeVariables($exchangeId, $options),
            'exchange_dialogue' => $this->exchangeDialogue($exchangeId, $options),
            'speaker_name' => self::value($key, 'Speaker', trim((string)($parents['speaker'] ?? '')) === '' ? 'empty' : 'available', (string)($parents['speaker'] ?? '')),
            'current_dialogue_line' => self::value($key, 'Current dialogue line', trim($currentValue) === '' ? 'empty' : 'available', $currentValue, ['source' => 'browser_unsaved']),
            'previous_dialogue_lines' => $this->nearbyDialogue($sceneId, $lineIndex, -(int)($options['count'] ?? 5), $options),
            'next_dialogue_lines' => $this->nearbyDialogue($sceneId, $lineIndex, (int)($options['count'] ?? 2), $options),
            'full_exchange_dialogue' => $this->exchangeDialogue($exchangeId, $options),
            'full_scene_dialogue' => $this->fullSceneDialogue($sceneId, $options),
            'active_writing_rules' => $this->activeRules($options),
            'active_recipe' => $this->activeRecipe($sceneId, $options),
            'canon_notes' => $this->canonNotes($sceneId, $field, $entityId, $options),
            default => self::value($key, $key, 'failed', '', [], 0, false, 'Unknown context variable.'),
        };
    }

    /** @return array<string,mixed> */
    private function clampOptions(string $key, array $options): array
    {
        if (isset($options['count'])) {
            $options['count'] = max(1, min(12, (int)$options['count']));
        }
        if (isset($options['max_chars'])) {
            $options['max_chars'] = max(200, min(12000, (int)$options['max_chars']));
        }
        if ($key === 'full_scene_dialogue') {
            $options['max_chars'] = min((int)($options['max_chars'] ?? 12000), 12000);
        }
        return $options;
    }

    /** @return array<string,mixed> */
    private function characterField(string $key, string $label, ?int $entityId, array $field, string $column, ?int $sceneId = null, array $options = []): array
    {
        $character = null;
        if ($field['entity_type'] === 'character' && $entityId) {
            $character = \row('SELECT * FROM characters WHERE id = ?', [$entityId]);
        } elseif ($sceneId) {
            $chars = \Repository::sceneCharacters($sceneId);
            $character = $chars[0] ?? null;
        }
        if (!$character) {
            return self::value($key, $label, 'unavailable', '', [], 0, false, 'No character identity is available.');
        }
        return self::limitedValue($key, $label, (string)($character[$column] ?? ''), ['character_id' => (int)$character['id']], $options);
    }

    /** @return array<string,mixed> */
    private function characterRelationships(?int $sceneId, ?int $entityId, array $field, array $options): array
    {
        if (!$sceneId) {
            return self::value('character_relationships', 'Character relationships', 'unavailable', '', [], 0, false, 'No scene is selected.');
        }
        $lines = [];
        foreach (\Repository::sceneCharacters($sceneId) as $character) {
            $lines[] = trim((string)$character['name'] . ': role=' . (string)($character['role_label'] ?? '') . '; want=' . (string)($character['scene_want'] ?? '') . '; tactic=' . (string)($character['tactic'] ?? ''));
        }
        return self::limitedValue('character_relationships', 'Character relationships', implode("\n", array_filter($lines)), ['scene_id' => $sceneId], $options);
    }

    /** @return array<string,mixed> */
    private function sceneField(string $key, string $label, ?int $sceneId, string $column, array $options = []): array
    {
        if (!$sceneId) {
            return self::value($key, $label, 'unavailable', '', [], 0, false, 'No scene is selected.');
        }
        $scene = \Repository::findScene($sceneId);
        if (!$scene) {
            return self::value($key, $label, 'unavailable', '', ['scene_id' => $sceneId], 0, false, 'Scene was not found.');
        }
        return self::limitedValue($key, $label, (string)($scene[$column] ?? ''), ['scene_id' => $sceneId], $options);
    }

    /** @return array<string,mixed> */
    private function sceneEntryState(?int $sceneId, array $options): array
    {
        if (!$sceneId) {
            return self::value('scene_entry_state', 'Scene entry state', 'unavailable', '', [], 0, false, 'No scene is selected.');
        }
        $chars = \Repository::sceneCharacters($sceneId);
        $lines = array_map(static fn(array $c): string => (string)$c['name'] . ': ' . (string)($c['scene_current_state'] ?? ''), $chars);
        return self::limitedValue('scene_entry_state', 'Scene entry state', implode("\n", array_filter($lines)), ['scene_id' => $sceneId], $options);
    }

    /** @return array<string,mixed> */
    private function sceneCharacters(?int $sceneId, array $options): array
    {
        if (!$sceneId) {
            return self::value('scene_characters', 'Scene characters', 'unavailable', '', [], 0, false, 'No scene is selected.');
        }
        $lines = [];
        foreach (\Repository::sceneCharacters($sceneId) as $character) {
            $lines[] = (string)$character['name'] . ' - ' . trim((string)($character['role_label'] ?? '') . '; want: ' . (string)($character['scene_want'] ?? '') . '; state: ' . (string)($character['scene_current_state'] ?? ''));
        }
        return self::limitedValue('scene_characters', 'Scene characters', implode("\n", array_filter($lines)), ['scene_id' => $sceneId], $options);
    }

    /** @return array<string,mixed> */
    private function exchangeField(string $key, string $label, ?int $exchangeId, string $column, array $options): array
    {
        if (!$exchangeId) {
            return self::value($key, $label, 'unavailable', '', [], 0, false, 'No exchange is selected.');
        }
        $exchange = \Repository::findExchangeById($exchangeId);
        if (!$exchange) {
            return self::value($key, $label, 'unavailable', '', ['exchange_id' => $exchangeId], 0, false, 'Exchange was not found.');
        }
        return self::limitedValue($key, $label, (string)($exchange[$column] ?? ''), ['exchange_id' => $exchangeId], $options);
    }

    /** @return array<string,mixed> */
    private function exchangeRecipe(?int $exchangeId, array $options): array
    {
        if (!$exchangeId) {
            return self::value('exchange_recipe', 'Exchange recipe', 'unavailable', '', [], 0, false, 'No exchange is selected.');
        }
        $recipe = \Repository::exchangeRecipeForExchange($exchangeId);
        if (!$recipe) {
            return self::value('exchange_recipe', 'Exchange recipe', 'empty', '', ['exchange_id' => $exchangeId], 0, false, 'No exchange recipe is saved.');
        }
        $text = trim((string)($recipe['label'] ?? '') . "\nUse for: " . (string)($recipe['use_for'] ?? '') . "\nBeats: " . self::jsonLines($recipe['beats_json'] ?? '') . "\nTailored: " . self::jsonLines($recipe['tailored_beats'] ?? '') . "\nPressure path: " . self::jsonLines($recipe['pressure_path'] ?? ''));
        return self::limitedValue('exchange_recipe', 'Exchange recipe', $text, ['exchange_id' => $exchangeId, 'recipe_id' => (int)$recipe['id']], $options);
    }

    /** @return array<string,mixed> */
    private function exchangeVariables(?int $exchangeId, array $options): array
    {
        if (!$exchangeId) {
            return self::value('exchange_variables', 'Exchange variables', 'unavailable', '', [], 0, false, 'No exchange is selected.');
        }
        $lines = array_map(static fn(array $v): string => (string)$v['variable_key'] . ': ' . (string)$v['variable_value'], \Repository::exchangeVariables($exchangeId, 20));
        return self::limitedValue('exchange_variables', 'Exchange variables', implode("\n", array_filter($lines)), ['exchange_id' => $exchangeId], $options);
    }

    /** @return array<string,mixed> */
    private function exchangeDialogue(?int $exchangeId, array $options): array
    {
        if (!$exchangeId) {
            return self::value('exchange_dialogue', 'Exchange dialogue', 'unavailable', '', [], 0, false, 'No exchange is selected.');
        }
        $dialogue = \Repository::latestExchangeDialogue($exchangeId, 80);
        $lines = array_map(static fn(array $line): string => (string)$line['speaker'] . ': ' . (string)$line['body'], $dialogue['lines'] ?? []);
        return self::limitedValue('exchange_dialogue', 'Exchange dialogue', implode("\n", $lines), ['exchange_id' => $exchangeId], $options);
    }

    /** @return array<string,mixed> */
    private function nearbyDialogue(?int $sceneId, ?int $lineIndex, int $count, array $options): array
    {
        if (!$sceneId || $lineIndex === null) {
            return self::value($count < 0 ? 'previous_dialogue_lines' : 'next_dialogue_lines', $count < 0 ? 'Previous dialogue lines' : 'Next dialogue lines', 'unavailable', '', [], 0, false, 'No scene line position is available.');
        }
        $latest = \Repository::latestDialogueLines($sceneId, 200);
        $lines = $latest['lines'] ?? [];
        $start = $count < 0 ? max(0, $lineIndex - abs($count)) : $lineIndex + 1;
        $slice = array_slice($lines, $start, abs($count));
        $text = implode("\n", array_map(static fn(array $line): string => (string)$line['speaker'] . ': ' . (string)$line['body'], $slice));
        $key = $count < 0 ? 'previous_dialogue_lines' : 'next_dialogue_lines';
        return self::limitedValue($key, $count < 0 ? 'Previous dialogue lines' : 'Next dialogue lines', $text, ['scene_id' => $sceneId], $options);
    }

    /** @return array<string,mixed> */
    private function fullSceneDialogue(?int $sceneId, array $options): array
    {
        if (!$sceneId) {
            return self::value('full_scene_dialogue', 'Full scene dialogue', 'unavailable', '', [], 0, false, 'No scene is selected.');
        }
        $latest = \Repository::latestDialogueLines($sceneId, 200);
        $lines = array_map(static fn(array $line): string => (string)$line['speaker'] . ': ' . (string)$line['body'], $latest['lines'] ?? []);
        return self::limitedValue('full_scene_dialogue', 'Full scene dialogue', implode("\n", $lines), ['scene_id' => $sceneId], $options);
    }

    /** @return array<string,mixed> */
    private function activeRules(array $options): array
    {
        $rules = \Repository::getActiveRuleSet();
        if (!$rules) {
            return self::value('active_writing_rules', 'Active writing rules', 'empty', '', [], 0, false, 'No active ruleset is saved.');
        }
        return self::limitedValue('active_writing_rules', 'Active writing rules', (string)$rules['rules_text'], ['rule_set_id' => (int)$rules['id']], $options + ['max_chars' => 3000]);
    }

    /** @return array<string,mixed> */
    private function activeRecipe(?int $sceneId, array $options): array
    {
        if (!$sceneId) {
            return self::value('active_recipe', 'Active recipe', 'unavailable', '', [], 0, false, 'No scene is selected.');
        }
        $plan = \Repository::currentExchangePlan($sceneId);
        if (!$plan || empty($plan['parent_scene_recipe_id'])) {
            return self::value('active_recipe', 'Active recipe', 'empty', '', ['scene_id' => $sceneId], 0, false, 'No active scene recipe is selected.');
        }
        $recipe = \Repository::findRecipeBySlugOrId((int)$plan['parent_scene_recipe_id']);
        if (!$recipe) {
            return self::value('active_recipe', 'Active recipe', 'empty', '', ['scene_id' => $sceneId], 0, false, 'Scene recipe was not found.');
        }
        $text = (string)$recipe['title'] . "\n" . (string)$recipe['summary'] . "\n" . self::jsonLines($recipe['abstract_beats_json'] ?? '');
        return self::limitedValue('active_recipe', 'Active recipe', $text, ['recipe_id' => (int)$recipe['id']], $options);
    }

    /** @return array<string,mixed> */
    private function canonNotes(?int $sceneId, array $field, ?int $entityId, array $options): array
    {
        $characterNames = [];
        if ($field['entity_type'] === 'character' && $entityId) {
            $character = \row('SELECT name FROM characters WHERE id = ?', [$entityId]);
            if ($character) {
                $characterNames[] = (string)$character['name'];
            }
        } elseif ($sceneId) {
            $characterNames = array_map(static fn(array $c): string => (string)$c['name'], \Repository::sceneCharacters($sceneId));
        }
        $items = \Repository::canonItems($sceneId, $characterNames, 30);
        $lines = array_map(static fn(array $item): string => trim((string)$item['entity_name'] . ' ' . (string)$item['item_key'] . ': ' . (string)$item['item_value']), $items);
        return self::limitedValue('canon_notes', 'Canon notes', implode("\n", array_filter($lines)), ['scene_id' => $sceneId], $options + ['max_chars' => 3500]);
    }

    private static function positiveInt(mixed $value): ?int
    {
        return is_numeric((string)$value) && (int)$value > 0 ? (int)$value : null;
    }

    /** @return array<string,mixed> */
    private static function limitedValue(string $key, string $label, string $text, array $source = [], array $options = []): array
    {
        $status = trim($text) === '' ? 'empty' : 'available';
        $max = isset($options['max_chars']) ? (int)$options['max_chars'] : 6000;
        $truncated = false;
        if (mb_strlen($text) > $max) {
            $text = mb_substr($text, 0, $max);
            $truncated = true;
            $status = 'truncated';
        }
        return self::value($key, $label, $status, $text, $source, mb_strlen($text), $truncated, $status === 'empty' ? 'No saved value.' : null);
    }

    /** @return array<string,mixed> */
    private static function value(string $key, string $label, string $status, string $text, array $source = [], int $characters = 0, bool $truncated = false, ?string $reason = null, bool $required = false): array
    {
        return [
            'key' => $key,
            'label' => $label,
            'status' => $status,
            'text' => $text,
            'source' => $source,
            'characters' => $characters ?: mb_strlen($text),
            'truncated' => $truncated,
            'reason' => $reason,
            'required' => $required,
        ];
    }

    private static function jsonLines(mixed $value): string
    {
        $decoded = json_decode((string)$value, true);
        if (is_array($decoded)) {
            return implode("\n", array_map(static fn($item): string => is_scalar($item) ? (string)$item : json_encode($item, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), $decoded));
        }
        return (string)$value;
    }
}
