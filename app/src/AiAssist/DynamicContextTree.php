<?php
declare(strict_types=1);

namespace App\AiAssist;

final class DynamicContextTree
{
    private const SCENE_FIELDS = [
        'title' => 'Scene title',
        'act_number' => 'Act number',
        'scene_number' => 'Scene number',
        'location' => 'Location',
        'summary' => 'Scene purpose / summary',
        'pressure' => 'Scene pressure',
        'emotional_core' => 'Emotional core',
        'public_witnesses' => 'Public witnesses',
        'evidence_object' => 'Evidence object',
        'deadline' => 'Deadline',
        'exit_state' => 'Exit state',
        'song_trigger' => 'Song trigger',
        'status' => 'Status',
    ];

    private const EXCHANGE_FIELDS = [
        'title' => 'Exchange title',
        'target_line_count' => 'Target line count',
        'summary' => 'Summary',
        'instructions' => 'AI instructions',
        'object_context' => 'Object / secret / evidence',
        'intent' => 'Exchange intent',
        'pressure' => 'Local pressure',
        'emotional_core' => 'Emotional core',
        'entry_state' => 'Character state before',
        'exit_state' => 'Character state after',
        'stakes' => 'Stakes / risk',
        'outcome' => 'Outcome / turn',
        'required_pivot' => 'Required pivot',
        'public_witnesses' => 'Public witnesses',
        'deadline' => 'Deadline',
        'song_pressure' => 'Song pressure',
        'status' => 'Status',
    ];

    private const PLAN_FIELDS = ['label', 'notes', 'status', 'parent_scene_recipe_title'];
    private const RECIPE_FIELDS = ['title', 'category', 'relationship', 'summary', 'required_pivot', 'tone_intensity', 'beats', 'pressure_path', 'risk_notes'];
    private const BEAT_FIELDS = ['speaker_slot', 'structural', 'adapted', 'locked'];
    private const DIALOGUE_FIELDS = ['speaker', 'text', 'stage_direction', 'locked'];

    /** @return array<string,mixed> */
    public function tree(int $sceneId, ?int $focusedDraftId = null): array
    {
        $scene = \Repository::findScene($sceneId);
        if (!$scene) {
            throw new \RuntimeException('Scene was not found.');
        }
        $warnings = [];
        $sceneFields = [];
        foreach (self::SCENE_FIELDS as $key => $label) {
            $sceneFields[] = $this->leaf('scene.' . $key, $label, $scene[$key] ?? '', 'scenes.' . $key);
        }

        $plan = \Repository::currentExchangePlan($sceneId);
        $planFields = [];
        $exchanges = [];
        if ($plan) {
            foreach ([
                'label' => 'Plan label',
                'notes' => 'Plan notes',
                'status' => 'Plan status',
                'parent_scene_recipe_title' => 'Parent scene recipe',
            ] as $key => $label) {
                $planFields[] = $this->leaf('scene.exchange_plan.' . $key, $label, $plan[$key] ?? '', 'scene_exchange_plans.' . $key);
            }
            $planBundle = \Repository::exchangePlanWithExchanges((int)$plan['id']);
            foreach (($planBundle['exchanges'] ?? []) as $exchange) {
                $order = (int)$exchange['exchange_order'];
                $draft = $this->draftForExchange((int)$exchange['id']);
                $exchanges[$order] = $this->exchangeNode($order, $exchange, $draft);
            }
        } else {
            $warnings[] = 'The selected scene has no current exchange plan.';
        }

        $focusedDraft = $focusedDraftId ? $this->draftById($focusedDraftId, $sceneId) : null;
        if ($focusedDraft) {
            $promotedId = (int)($focusedDraft['promoted_exchange_id'] ?? 0);
            $alreadyIncluded = false;
            foreach ($exchanges as $node) {
                if ((int)($node['meta']['exchange_id'] ?? 0) === $promotedId && $promotedId > 0) {
                    $alreadyIncluded = true;
                    break;
                }
            }
            if (!$alreadyIncluded) {
                $order = $exchanges ? max(array_keys($exchanges)) + 1 : 1;
                $exchange = $promotedId > 0 ? \Repository::findExchangeById($promotedId) : null;
                $exchanges[$order] = $this->exchangeNode($order, $exchange, $focusedDraft, true);
                $warnings[] = 'The focused working draft is not in the current exchange plan and is shown after the planned exchanges.';
            }
        }
        ksort($exchanges);

        $exchangeBranch = $this->branch(
            'scene.exchange_plan.exchanges.*',
            'Exchanges',
            array_values($exchanges),
            $exchanges ? 'available' : 'empty',
            'Current plan order'
        );
        $planChildren = array_merge($planFields, [$exchangeBranch]);
        $planNode = $this->branch(
            'scene.exchange_plan',
            $plan ? (string)$plan['label'] : 'Exchange plan',
            $planChildren,
            $plan ? 'available' : ($exchanges ? 'partial' : 'unavailable'),
            'Current scene exchange plan'
        );
        $root = $this->branch(
            'scene',
            (string)$scene['title'],
            array_merge($sceneFields, [$planNode]),
            'available',
            'Current scene'
        );

        return [
            'binding' => [
                'scene_id' => $sceneId,
                'scene_title' => (string)$scene['title'],
                'focused_draft_id' => $focusedDraftId,
                'plan_id' => $plan ? (int)$plan['id'] : null,
            ],
            'tree' => $root,
            'warnings' => array_values(array_unique($warnings)),
        ];
    }

    /** @param array<string,mixed> $config @return array<string,mixed> */
    public function preview(int $sceneId, array $config, ?int $focusedDraftId = null): array
    {
        $config = $this->normalizeConfig($config);
        $treeResult = $this->tree($sceneId, $focusedDraftId);
        $leaves = [];
        $this->flattenLeaves((array)$treeResult['tree'], $leaves);
        $warnings = (array)$treeResult['warnings'];
        $explicitLines = $this->explicitDialogueLines($config['include_paths']);
        $lineLimit = (int)$config['dialogue']['line_limit_per_exchange'];
        $selected = [];
        $selectedPaths = [];
        $exchangeIds = [];
        $dialogueLines = [];

        foreach ($leaves as $leaf) {
            $path = (string)$leaf['path'];
            if (!$this->isSelected($path, $config)) {
                continue;
            }
            if (preg_match('/^scene\.exchange_plan\.exchanges\.(\d+)\.dialogue\.lines\.(\d+)\./', $path, $match)) {
                $exchangeOrder = (int)$match[1];
                $lineOrder = (int)$match[2];
                if (!empty($explicitLines[$exchangeOrder])) {
                    if (empty($explicitLines[$exchangeOrder][$lineOrder])) {
                        continue;
                    }
                } elseif ($lineOrder > $lineLimit) {
                    continue;
                }
                $dialogueLines[$exchangeOrder . ':' . $lineOrder] = true;
            }
            if ((string)($leaf['status'] ?? '') === 'unavailable') {
                $warnings[] = (string)$leaf['label'] . ' is unavailable in this scene.';
                continue;
            }
            if (trim((string)($leaf['value'] ?? '')) === '') {
                $warnings[] = (string)$leaf['label'] . ' is selected but empty.';
                continue;
            }
            if (preg_match('/^scene\.exchange_plan\.exchanges\.(\d+)\./', $path, $exchangeMatch)) {
                $exchangeIds[(int)$exchangeMatch[1]] = true;
            }
            $selected[] = $leaf;
            $selectedPaths[$path] = true;
        }

        foreach ($config['include_paths'] as $rule) {
            $matched = false;
            foreach ($leaves as $leaf) {
                if ($this->patternMatches($rule, (string)$leaf['path'])) {
                    $matched = true;
                    break;
                }
            }
            if (!$matched) {
                $warnings[] = 'Selection is unavailable in this scene: ' . $rule;
            }
        }

        $characters = array_sum(array_map(static fn(array $leaf): int => mb_strlen((string)$leaf['value']), $selected));
        $packet = [
            'schema_version' => 1,
            'packet_type' => 'dynamic_exchange_context',
            'binding' => $treeResult['binding'],
            'selection' => $config,
            'content_tree' => $this->pruneTree((array)$treeResult['tree'], $selectedPaths),
            'selected_fields' => array_map(static fn(array $leaf): array => [
                'path' => (string)$leaf['path'],
                'label' => (string)$leaf['label'],
                'value' => (string)$leaf['value'],
                'source' => (string)($leaf['source'] ?? ''),
            ], $selected),
            'warnings' => array_values(array_unique($warnings)),
            'stats' => [
                'field_count' => count($selected),
                'exchange_count' => count($exchangeIds),
                'dialogue_line_count' => count($dialogueLines),
                'estimated_tokens' => (int)ceil($characters / 4),
            ],
        ];
        $packet['usable'] = count($selected) > 0;
        return $packet;
    }

    /** @param array<string,mixed> $config @return array<string,mixed> */
    public function normalizeConfig(array $config): array
    {
        $schemaVersion = (int)($config['schema_version'] ?? 1);
        if ($schemaVersion !== 1) {
            throw new \RuntimeException('Unsupported context template schema version.');
        }
        if (($config['root'] ?? 'current_scene') !== 'current_scene') {
            throw new \RuntimeException('Context templates must bind to the current scene.');
        }
        $include = $this->normalizePaths($config['include_paths'] ?? []);
        $exclude = $this->normalizePaths($config['exclude_paths'] ?? []);
        $dialogue = is_array($config['dialogue'] ?? null) ? $config['dialogue'] : [];
        return [
            'schema_version' => 1,
            'root' => 'current_scene',
            'include_paths' => $include,
            'exclude_paths' => $exclude,
            'dialogue' => [
                'line_limit_per_exchange' => max(1, min(20, (int)($dialogue['line_limit_per_exchange'] ?? 5))),
            ],
        ];
    }

    /** @param array<int,mixed> $paths @return array<int,string> */
    private function normalizePaths(mixed $paths): array
    {
        if (!is_array($paths) || count($paths) > 500) {
            throw new \RuntimeException('Context selection contains too many paths.');
        }
        $normalized = [];
        foreach ($paths as $path) {
            $path = trim((string)$path);
            if ($path === '' || mb_strlen($path) > 220 || !$this->isAllowedPath($path)) {
                throw new \RuntimeException('Context selection contains an invalid path.');
            }
            $normalized[$path] = true;
        }
        return array_keys($normalized);
    }

    private function isAllowedPath(string $path): bool
    {
        $parts = explode('.', $path);
        if ($parts === ['scene']) {
            return true;
        }
        if (($parts[0] ?? '') !== 'scene') {
            return false;
        }
        if (count($parts) === 2) {
            return isset(self::SCENE_FIELDS[$parts[1]]) || $parts[1] === 'exchange_plan';
        }
        if (($parts[1] ?? '') !== 'exchange_plan') {
            return false;
        }
        if (count($parts) === 3) {
            return in_array($parts[2], array_merge(self::PLAN_FIELDS, ['exchanges']), true);
        }
        if (($parts[2] ?? '') !== 'exchanges' || !$this->isPosition($parts[3] ?? '')) {
            return false;
        }
        if (count($parts) === 4) {
            return true;
        }
        $branch = $parts[4] ?? '';
        if ($branch === 'fields') {
            return count($parts) === 5 || (count($parts) === 6 && isset(self::EXCHANGE_FIELDS[$parts[5]]));
        }
        if ($branch === 'speaker_map') {
            if (count($parts) === 5) {
                return true;
            }
            if (!in_array($parts[5] ?? '', ['A', 'B', 'C', 'D'], true)) {
                return false;
            }
            return count($parts) === 6 || (count($parts) === 7 && in_array($parts[6], ['name', 'voice'], true));
        }
        if ($branch === 'recipe') {
            return count($parts) === 5 || (count($parts) === 6 && in_array($parts[5], self::RECIPE_FIELDS, true));
        }
        if ($branch === 'beats') {
            if (count($parts) === 5) {
                return true;
            }
            if (!$this->isPosition($parts[5] ?? '')) {
                return false;
            }
            return count($parts) === 6 || (count($parts) === 7 && in_array($parts[6], self::BEAT_FIELDS, true));
        }
        if ($branch === 'dialogue') {
            if (count($parts) === 5) {
                return true;
            }
            if (($parts[5] ?? '') !== 'lines') {
                return false;
            }
            if (count($parts) === 6) {
                return true;
            }
            if (!$this->isPosition($parts[6] ?? '')) {
                return false;
            }
            return count($parts) === 7 || (count($parts) === 8 && in_array($parts[7], self::DIALOGUE_FIELDS, true));
        }
        return false;
    }

    private function isPosition(string $value): bool
    {
        return $value === '*' || (ctype_digit($value) && (int)$value > 0);
    }

    /** @param array<string,mixed>|null $exchange @param array<string,mixed>|null $draft @return array<string,mixed> */
    private function exchangeNode(int $order, ?array $exchange, ?array $draft, bool $workingOnly = false): array
    {
        $base = 'scene.exchange_plan.exchanges.' . $order;
        $snapshotFields = $this->exchangeSnapshotFields($draft);
        $values = [
            'title' => $draft['title'] ?? $exchange['label'] ?? ('Exchange ' . $order),
            'target_line_count' => $exchange['target_line_count'] ?? null,
            'summary' => $exchange['summary'] ?? '',
            'instructions' => $draft['user_instructions'] ?? '',
            'object_context' => $draft['object_context'] ?? $exchange['evidence_object'] ?? '',
            'intent' => $snapshotFields['intent'] ?? $exchange['summary'] ?? '',
            'pressure' => $snapshotFields['pressure'] ?? $exchange['local_pressure'] ?? '',
            'emotional_core' => $exchange['emotional_core'] ?? '',
            'entry_state' => $snapshotFields['entry_state'] ?? $exchange['entry_state'] ?? '',
            'exit_state' => $snapshotFields['exit_state'] ?? $exchange['exit_state'] ?? '',
            'stakes' => $snapshotFields['stakes'] ?? '',
            'outcome' => $snapshotFields['outcome'] ?? '',
            'required_pivot' => $exchange['required_pivot'] ?? '',
            'public_witnesses' => $exchange['public_witnesses'] ?? '',
            'deadline' => $exchange['deadline'] ?? '',
            'song_pressure' => $exchange['song_pressure'] ?? '',
            'status' => $draft['workflow_status'] ?? $exchange['status'] ?? 'working',
        ];
        $fieldLeaves = [];
        $draftOwnedFields = ['title', 'instructions', 'object_context', 'intent', 'pressure', 'entry_state', 'exit_state', 'stakes', 'outcome', 'status'];
        foreach (self::EXCHANGE_FIELDS as $key => $label) {
            $source = $draft && in_array($key, $draftOwnedFields, true) ? 'dialogue writer draft' : 'scene exchange';
            $fieldLeaves[] = $this->leaf($base . '.fields.' . $key, $label, $values[$key] ?? '', $source);
        }

        $speakerChildren = [];
        $speakerMap = $this->decode((string)($draft['speaker_map_json'] ?? ''));
        foreach (['A', 'B', 'C', 'D'] as $slot) {
            $speaker = is_array($speakerMap[$slot] ?? null) ? $speakerMap[$slot] : [];
            $speakerChildren[] = $this->branch($base . '.speaker_map.' . $slot, 'Speaker ' . $slot, [
                $this->leaf($base . '.speaker_map.' . $slot . '.name', 'Name', $speaker['name'] ?? '', 'draft speaker map'),
                $this->leaf($base . '.speaker_map.' . $slot . '.voice', 'Voice profile', $speaker['voice'] ?? '', 'draft speaker map'),
            ], $speaker ? 'available' : 'empty', 'Draft speaker map');
        }

        $recipe = $exchange ? \Repository::exchangeRecipeForExchange((int)$exchange['id']) : null;
        $snapshot = $this->decode((string)($draft['recipe_snapshot_json'] ?? ''));
        $recipeValues = [
            'title' => $recipe['label'] ?? $snapshot['title'] ?? '',
            'category' => $recipe['category'] ?? $snapshot['category'] ?? '',
            'relationship' => $recipe['relationship_to_scene_recipe'] ?? $snapshot['relationship'] ?? '',
            'summary' => $recipe['use_for'] ?? $snapshot['summary'] ?? '',
            'required_pivot' => $recipe['required_pivot'] ?? $snapshot['required_pivot'] ?? '',
            'tone_intensity' => $recipe['tone_intensity'] ?? $snapshot['tone_intensity'] ?? '',
            'beats' => $recipe['beats_json'] ?? $snapshot['beats'] ?? [],
            'pressure_path' => $recipe['pressure_path'] ?? $snapshot['pressure_path'] ?? '',
            'risk_notes' => $recipe['risk_notes'] ?? $snapshot['risk_notes'] ?? '',
        ];
        $recipeLeaves = [];
        foreach ([
            'title' => 'Recipe title', 'category' => 'Category', 'relationship' => 'Relationship to scene recipe',
            'summary' => 'Use for / summary', 'required_pivot' => 'Required pivot', 'tone_intensity' => 'Tone intensity',
            'beats' => 'Recipe beats', 'pressure_path' => 'Pressure path', 'risk_notes' => 'Risk notes',
        ] as $key => $label) {
            $recipeLeaves[] = $this->leaf($base . '.recipe.' . $key, $label, $recipeValues[$key] ?? '', $recipe ? 'current exchange recipe' : 'draft recipe snapshot');
        }

        $beatNodes = [];
        foreach ($this->beats($exchange, $draft) as $index => $beat) {
            $beatOrder = (int)($beat['beat_order'] ?? ($index + 1));
            $beatBase = $base . '.beats.' . $beatOrder;
            $beatNodes[] = $this->branch($beatBase, 'Beat ' . $beatOrder, [
                $this->leaf($beatBase . '.speaker_slot', 'Speaker slot', $beat['speaker_slot'] ?? '', $draft ? 'working draft beat' : 'exchange beat'),
                $this->leaf($beatBase . '.structural', 'Structural beat', $beat['original_beat'] ?? $beat['recipe_beat'] ?? '', $draft ? 'working draft beat' : 'exchange beat'),
                $this->leaf($beatBase . '.adapted', 'Adapted beat', $beat['adapted_beat'] ?? '', $draft ? 'working draft beat' : 'exchange beat'),
                $this->leaf($beatBase . '.locked', 'Locked', !empty($beat['is_locked']) ? 'Yes' : 'No', $draft ? 'working draft beat' : 'exchange beat'),
            ], 'available', $draft ? 'Working draft beat plan' : 'Beat plan');
        }

        $lineNodes = [];
        foreach ($this->dialogue($exchange, $draft) as $index => $line) {
            $lineOrder = (int)($line['line_order'] ?? $line['beat_order'] ?? ($index + 1));
            $lineBase = $base . '.dialogue.lines.' . $lineOrder;
            $lineNodes[] = $this->branch($lineBase, 'Line ' . $lineOrder, [
                $this->leaf($lineBase . '.speaker', 'Speaker', $line['speaker'] ?? '', $draft ? 'working dialogue line' : 'current dialogue'),
                $this->leaf($lineBase . '.text', 'Dialogue', $line['body'] ?? '', $draft ? 'working dialogue line' : 'current dialogue'),
                $this->leaf($lineBase . '.stage_direction', 'Stage direction', $line['stage_direction'] ?? '', $draft ? 'working dialogue line' : 'current dialogue'),
                $this->leaf($lineBase . '.locked', 'Locked', !empty($line['is_locked']) ? 'Yes' : 'No', $draft ? 'working dialogue line' : 'current dialogue'),
            ], 'available', $draft ? 'Working dialogue' : 'Current dialogue version');
        }

        $children = [
            $this->branch($base . '.fields', 'Exchange fields', $fieldLeaves, 'available', 'Draft and current exchange'),
            $this->branch($base . '.speaker_map', 'Speaker map', $speakerChildren, $speakerMap ? 'available' : 'empty', 'Draft speaker map'),
            $this->branch($base . '.recipe', 'Current recipe', $recipeLeaves, ($recipe || $snapshot) ? 'available' : 'empty', $recipe ? 'Current saved recipe' : 'Draft recipe snapshot'),
            $this->branch($base . '.beats.*', 'Beats', $beatNodes, $beatNodes ? 'available' : 'empty', 'Current beat plan'),
            $this->branch($base . '.dialogue.lines.*', 'Dialogue', $lineNodes, $lineNodes ? 'available' : 'empty', 'Current dialogue version'),
        ];
        return $this->branch(
            $base,
            'Exchange ' . $order . ' — ' . (string)$values['title'],
            $children,
            $workingOnly ? 'partial' : 'available',
            $workingOnly ? 'Working draft' : 'Current plan',
            ['exchange_id' => $exchange ? (int)$exchange['id'] : null, 'draft_id' => $draft ? (int)$draft['id'] : null]
        );
    }

    /** @return array<string,mixed>|null */
    private function draftForExchange(int $exchangeId): ?array
    {
        return \row(
            'SELECT id, scene_id, title, recipe_snapshot_json, speaker_map_json, context_snapshot_json, user_instructions, object_context, workflow_status, promoted_exchange_id FROM dgen_exchange_drafts WHERE promoted_exchange_id = ? AND is_archived = 0 ORDER BY id DESC LIMIT 1',
            [$exchangeId]
        );
    }

    /** @return array<string,mixed>|null */
    private function draftById(int $draftId, int $sceneId): ?array
    {
        return \row(
            'SELECT id, scene_id, title, recipe_snapshot_json, speaker_map_json, context_snapshot_json, user_instructions, object_context, workflow_status, promoted_exchange_id FROM dgen_exchange_drafts WHERE id = ? AND scene_id = ? AND is_archived = 0',
            [$draftId, $sceneId]
        );
    }

    /** @param array<string,mixed>|null $draft @return array<string,mixed> */
    private function exchangeSnapshotFields(?array $draft): array
    {
        foreach ($this->decode((string)($draft['context_snapshot_json'] ?? '')) as $item) {
            if (is_array($item) && (($item['type'] ?? '') === 'exchange_fields' || ($item['id'] ?? '') === '__exchange_fields')) {
                return is_array($item['fields'] ?? null) ? $item['fields'] : [];
            }
        }
        return [];
    }

    /** @param array<string,mixed>|null $exchange @param array<string,mixed>|null $draft @return array<int,array<string,mixed>> */
    private function beats(?array $exchange, ?array $draft): array
    {
        if ($draft) {
            return \rows('SELECT beat_order, speaker_slot, original_beat, adapted_beat, is_locked FROM dgen_exchange_draft_beats WHERE draft_id = ? AND is_active = 1 ORDER BY beat_order ASC, id ASC', [(int)$draft['id']]);
        }
        return $exchange ? \Repository::exchangeBeats((int)$exchange['id'], true) : [];
    }

    /** @param array<string,mixed>|null $exchange @param array<string,mixed>|null $draft @return array<int,array<string,mixed>> */
    private function dialogue(?array $exchange, ?array $draft): array
    {
        if ($draft) {
            return \rows(
                'SELECT b.beat_order AS line_order, l.speaker, l.body, l.stage_direction, l.is_locked FROM dgen_exchange_draft_lines l JOIN dgen_exchange_draft_beats b ON b.id = l.draft_beat_id WHERE l.draft_id = ? AND b.is_active = 1 ORDER BY b.beat_order ASC LIMIT 80',
                [(int)$draft['id']]
            );
        }
        if (!$exchange) {
            return [];
        }
        $dialogue = \Repository::latestExchangeDialogue((int)$exchange['id'], 80);
        return is_array($dialogue['lines'] ?? null) ? $dialogue['lines'] : [];
    }

    /** @return array<string,mixed> */
    private function branch(string $path, string $label, array $children, string $status, string $source, array $meta = []): array
    {
        return ['path' => $path, 'label' => $label, 'kind' => 'branch', 'status' => $status, 'source' => $source, 'children' => $children, 'meta' => $meta];
    }

    /** @return array<string,mixed> */
    private function leaf(string $path, string $label, mixed $value, string $source): array
    {
        $text = $this->displayValue($value);
        return ['path' => $path, 'label' => $label, 'kind' => 'field', 'status' => trim($text) === '' ? 'empty' : 'available', 'source' => $source, 'value' => $text, 'children' => []];
    }

    private function displayValue(mixed $value): string
    {
        if (is_array($value)) {
            return json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '';
        }
        if (is_bool($value)) {
            return $value ? 'Yes' : 'No';
        }
        return $value === null ? '' : trim((string)$value);
    }

    private function decode(string $json): array
    {
        $decoded = json_decode($json, true);
        return is_array($decoded) ? $decoded : [];
    }

    /** @param array<string,mixed> $node @param array<int,array<string,mixed>> $leaves */
    private function flattenLeaves(array $node, array &$leaves): void
    {
        if (($node['kind'] ?? '') === 'field') {
            $leaves[] = $node;
            return;
        }
        foreach ((array)($node['children'] ?? []) as $child) {
            if (is_array($child)) {
                $this->flattenLeaves($child, $leaves);
            }
        }
    }

    /** @param array<string,mixed> $config */
    private function isSelected(string $path, array $config): bool
    {
        $winner = null;
        $specificity = -1;
        foreach (['include_paths' => true, 'exclude_paths' => false] as $key => $included) {
            foreach ($config[$key] as $pattern) {
                if (!$this->patternMatches($pattern, $path)) {
                    continue;
                }
                $score = $this->specificity($pattern);
                if ($score > $specificity || ($score === $specificity && !$included)) {
                    $winner = $included;
                    $specificity = $score;
                }
            }
        }
        return $winner === true;
    }

    private function patternMatches(string $pattern, string $path): bool
    {
        $patternParts = explode('.', $pattern);
        $pathParts = explode('.', $path);
        if (count($patternParts) > count($pathParts)) {
            return false;
        }
        foreach ($patternParts as $index => $part) {
            if ($part !== '*' && $part !== $pathParts[$index]) {
                return false;
            }
        }
        return true;
    }

    private function specificity(string $pattern): int
    {
        $parts = explode('.', $pattern);
        return count($parts) * 100 + count(array_filter($parts, static fn(string $part): bool => $part !== '*'));
    }

    /** @param array<int,string> $includePaths @return array<int,array<int,bool>> */
    private function explicitDialogueLines(array $includePaths): array
    {
        $result = [];
        foreach ($includePaths as $path) {
            if (preg_match('/^scene\.exchange_plan\.exchanges\.(\d+)\.dialogue\.lines\.(\d+)(?:\.|$)/', $path, $match)) {
                $result[(int)$match[1]][(int)$match[2]] = true;
            }
        }
        return $result;
    }

    /** @param array<string,mixed> $node @param array<string,bool> $selectedPaths @return array<string,mixed>|null */
    private function pruneTree(array $node, array $selectedPaths): ?array
    {
        if (($node['kind'] ?? '') === 'field') {
            if (empty($selectedPaths[(string)$node['path']])) {
                return null;
            }
            return [
                'path' => (string)$node['path'],
                'label' => (string)$node['label'],
                'value' => (string)$node['value'],
                'source' => (string)($node['source'] ?? ''),
            ];
        }
        $children = [];
        foreach ((array)($node['children'] ?? []) as $child) {
            if (!is_array($child)) {
                continue;
            }
            $pruned = $this->pruneTree($child, $selectedPaths);
            if ($pruned !== null) {
                $children[] = $pruned;
            }
        }
        if (!$children) {
            return null;
        }
        return ['path' => (string)$node['path'], 'label' => (string)$node['label'], 'children' => $children];
    }
}
