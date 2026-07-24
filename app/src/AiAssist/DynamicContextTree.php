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
    private const WRITING_STYLE_FIELDS = ['title', 'slug', 'rules_text', 'status', 'active'];
    private const CANON_FIELDS = ['entity_type', 'entity_name', 'item_key', 'item_value', 'status', 'priority', 'source_label', 'scope'];
    private const CONTEXT_ITEM_FIELDS = ['item_type', 'title', 'body', 'status', 'tags', 'character', 'source_label', 'scope'];
    private const RECIPE_FIELDS = ['title', 'category', 'relationship', 'summary', 'required_pivot', 'tone_intensity', 'beats', 'pressure_path', 'risk_notes'];
    private const BEAT_FIELDS = ['speaker_slot', 'structural', 'adapted', 'locked'];
    private const DIALOGUE_FIELDS = ['speaker', 'text', 'stage_direction', 'locked'];
    private const WINDOW_SCOPES = ['before', 'current', 'after'];

    /** @return array<string,mixed> */
    public function tree(int $sceneId, ?int $focusedDraftId = null, bool $includeArchived = false): array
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
        $writingStyleNode = $this->writingStyleNode($warnings);
        $bibleNode = $this->bibleNode($sceneId, $includeArchived);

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
            array_merge([$writingStyleNode, $bibleNode], $sceneFields, [$planNode]),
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
    public function genericTree(int $sceneId, array $config, ?int $focusedDraftId = null, ?int $focusedExchangeOrder = null): array
    {
        $config = $this->normalizeConfig($config);
        if ((int)$config['schema_version'] !== 2) {
            throw new \RuntimeException('Generic context trees require a version 2 context preset.');
        }
        $context = $this->exchangeWindowContext($sceneId, $focusedDraftId, $focusedExchangeOrder, $config);
        $actualRoot = (array)$context['actual']['tree'];
        $sceneNode = $actualRoot;
        $sceneNode['label'] = 'Generic scene';
        $sceneNode['source'] = 'Previewing ' . (string)$context['binding']['scene_title'];
        $sceneChildren = [];
        foreach ((array)($sceneNode['children'] ?? []) as $child) {
            if (!is_array($child)) {
                continue;
            }
            if ((string)($child['path'] ?? '') === 'scene.exchange_plan') {
                $child['children'] = array_values(array_filter(
                    (array)($child['children'] ?? []),
                    static fn(mixed $planChild): bool => is_array($planChild)
                        && (string)($planChild['path'] ?? '') !== 'scene.exchange_plan.exchanges.*'
                ));
            }
            $sceneChildren[] = $child;
        }
        $sceneNode['children'] = $sceneChildren;

        $scopeNodes = [];
        foreach (self::WINDOW_SCOPES as $scope) {
            $label = match ($scope) {
                'before' => 'Before current exchange',
                'after' => 'After current exchange',
                default => 'Current exchange',
            };
            $scopeNodes[] = $this->genericScopeNode(
                $scope,
                $label,
                (array)$context['scopes'][$scope],
                (array)$config['exchange_window'][$scope]
            );
        }
        $windowNode = $this->branch(
            'exchange_window',
            'Focused exchange window',
            $scopeNodes,
            !empty($context['exchange_nodes']) ? 'available' : 'unavailable',
            'Resolved around the exchange being edited'
        );
        $root = $this->branch(
            'context',
            'Reusable context preset',
            [$sceneNode, $windowNode],
            'available',
            'Generic selectors resolved at AI run time'
        );

        return [
            'binding' => $context['binding'],
            'tree' => $root,
            'warnings' => array_values(array_unique((array)$context['warnings'])),
        ];
    }

    /** @param array<string,mixed> $config @return array<string,mixed> */
    public function preview(
        int $sceneId,
        array $config,
        ?int $focusedDraftId = null,
        ?int $focusedExchangeOrder = null
    ): array
    {
        $config = $this->normalizeConfig($config);
        if ((int)$config['schema_version'] === 2) {
            return $this->previewGeneric($sceneId, $config, $focusedDraftId, $focusedExchangeOrder);
        }
        return $this->previewLegacy($sceneId, $config, $focusedDraftId);
    }

    /** @param array<string,mixed> $config @return array<string,mixed> */
    private function previewLegacy(int $sceneId, array $config, ?int $focusedDraftId = null): array
    {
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
            if ($rule === 'context') {
                continue;
            }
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
    private function previewGeneric(
        int $sceneId,
        array $config,
        ?int $focusedDraftId,
        ?int $focusedExchangeOrder
    ): array {
        $context = $this->exchangeWindowContext($sceneId, $focusedDraftId, $focusedExchangeOrder, $config);
        $genericTree = $this->genericTree($sceneId, $config, $focusedDraftId, $focusedExchangeOrder);
        $warnings = array_values(array_unique(array_merge(
            (array)$context['warnings'],
            (array)$genericTree['warnings']
        )));
        $selected = [];
        $selectedPaths = [];
        $sceneFields = [];
        $scopePackets = ['before' => [], 'current' => [], 'after' => []];
        $exchangeIds = [];
        $dialogueLines = [];

        $actualLeaves = [];
        $this->flattenLeaves((array)$context['actual']['tree'], $actualLeaves);
        foreach ($actualLeaves as $leaf) {
            $path = (string)$leaf['path'];
            if (str_starts_with($path, 'scene.exchange_plan.exchanges.')) {
                continue;
            }
            if (!$this->isSelected($path, $config)) {
                continue;
            }
            if (trim((string)($leaf['value'] ?? '')) === '') {
                $warnings[] = (string)$leaf['label'] . ' is selected but empty.';
                continue;
            }
            $item = $this->packetField($leaf, $path, 'scene', null, null);
            $selected[] = $item;
            $sceneFields[] = $item;
            $selectedPaths[$path] = true;
        }

        foreach (self::WINDOW_SCOPES as $scope) {
            $scopeConfig = (array)$config['exchange_window'][$scope];
            $scopeNodes = (array)$context['scopes'][$scope];
            if (!$scopeNodes && $this->hasSelectedPrefix('exchange_window.' . $scope, $config)) {
                $warnings[] = match ($scope) {
                    'before' => 'No exchange is available before the focused exchange.',
                    'after' => 'No exchange is available after the focused exchange.',
                    default => 'No focused exchange is available for this preview.',
                };
            }
            foreach ($scopeNodes as $node) {
                if (!is_array($node)) {
                    continue;
                }
                $order = $this->exchangeOrderFromNode($node);
                $lineOrders = $this->limitedDialogueOrders($node, (array)$scopeConfig['dialogue']);
                $nodeLeaves = [];
                $this->flattenLeaves($node, $nodeLeaves);
                $packetFields = [];
                foreach ($nodeLeaves as $leaf) {
                    $path = (string)$leaf['path'];
                    $suffix = preg_replace('/^scene\.exchange_plan\.exchanges\.\d+\./', '', $path);
                    if (!is_string($suffix) || $suffix === $path) {
                        continue;
                    }
                    $logicalPath = 'exchange_window.' . $scope . '.' . $this->genericSuffix($suffix);
                    if (!$this->isSelected($logicalPath, $config)) {
                        continue;
                    }
                    if (preg_match('/^dialogue\.lines\.(\d+)\./', $suffix, $lineMatch)) {
                        $lineOrder = (int)$lineMatch[1];
                        if (!isset($lineOrders[$lineOrder])) {
                            continue;
                        }
                        $dialogueLines[$order . ':' . $lineOrder] = true;
                    }
                    if (trim((string)($leaf['value'] ?? '')) === '') {
                        continue;
                    }
                    $relativeOffset = (int)($context['relative_offsets'][$order] ?? 0);
                    $item = $this->packetField($leaf, $logicalPath, $scope, $order, $relativeOffset);
                    $selected[] = $item;
                    $packetFields[] = $item;
                    $selectedPaths[$logicalPath] = true;
                }
                if (!$packetFields) {
                    continue;
                }
                $exchangeId = (int)($node['meta']['exchange_id'] ?? 0);
                if ($exchangeId > 0) {
                    $exchangeIds[$exchangeId] = true;
                } else {
                    $exchangeIds['order:' . $order] = true;
                }
                $scopePackets[$scope][] = [
                    'exchange_order' => $order,
                    'relative_offset' => (int)($context['relative_offsets'][$order] ?? 0),
                    'exchange_id' => $exchangeId > 0 ? $exchangeId : null,
                    'label' => (string)($node['label'] ?? ('Exchange ' . $order)),
                    'selected_fields' => $packetFields,
                ];
            }
        }

        $genericLeaves = [];
        $this->flattenLeaves((array)$genericTree['tree'], $genericLeaves);
        foreach ($config['include_paths'] as $rule) {
            $matched = false;
            foreach ($genericLeaves as $leaf) {
                if ($this->patternMatches($rule, (string)$leaf['path'])) {
                    $matched = true;
                    break;
                }
            }
            if (!$matched) {
                $warnings[] = 'Generic selection is unavailable: ' . $rule;
            }
        }

        $characters = array_sum(array_map(static fn(array $leaf): int => mb_strlen((string)$leaf['value']), $selected));
        $packet = [
            'schema_version' => 2,
            'packet_type' => 'focused_exchange_context_window',
            'binding' => $context['binding'],
            'selection' => $config,
            'content_tree' => [
                'scene' => $sceneFields,
                'exchange_window' => [
                    'focus' => [
                        'exchange_order' => $context['binding']['focused_exchange_order'],
                        'exchange_id' => $context['binding']['focused_exchange_id'],
                        'label' => $context['binding']['focused_exchange_label'],
                    ],
                    'before' => $scopePackets['before'],
                    'current' => $scopePackets['current'],
                    'after' => $scopePackets['after'],
                ],
            ],
            'selected_fields' => $selected,
            'warnings' => array_values(array_unique($warnings)),
            'stats' => [
                'field_count' => count($selected),
                'exchange_count' => count($exchangeIds),
                'dialogue_line_count' => count($dialogueLines),
                'estimated_tokens' => (int)ceil($characters / 4),
                'before_exchange_count' => count($scopePackets['before']),
                'current_exchange_count' => count($scopePackets['current']),
                'after_exchange_count' => count($scopePackets['after']),
            ],
        ];
        $packet['usable'] = count($selected) > 0;
        return $packet;
    }

    /** @param array<string,mixed> $config @return array<string,mixed> */
    public function normalizeConfig(array $config): array
    {
        $schemaVersion = (int)($config['schema_version'] ?? 1);
        if (!in_array($schemaVersion, [1, 2], true)) {
            throw new \RuntimeException('Unsupported context template schema version.');
        }
        if ($schemaVersion === 2) {
            if (($config['root'] ?? 'focused_exchange') !== 'focused_exchange') {
                throw new \RuntimeException('Generic context templates must bind to the focused exchange.');
            }
            $window = is_array($config['exchange_window'] ?? null) ? $config['exchange_window'] : [];
            return [
                'schema_version' => 2,
                'root' => 'focused_exchange',
                'include_paths' => $this->normalizePaths($config['include_paths'] ?? [], 2),
                'exclude_paths' => $this->normalizePaths($config['exclude_paths'] ?? [], 2),
                'exchange_window' => [
                    'before' => $this->normalizeWindowScope((array)($window['before'] ?? []), 'before'),
                    'current' => $this->normalizeWindowScope((array)($window['current'] ?? []), 'current'),
                    'after' => $this->normalizeWindowScope((array)($window['after'] ?? []), 'after'),
                ],
            ];
        }
        if (($config['root'] ?? 'current_scene') !== 'current_scene') {
            throw new \RuntimeException('Context templates must bind to the current scene.');
        }
        $include = $this->normalizePaths($config['include_paths'] ?? [], 1);
        $exclude = $this->normalizePaths($config['exclude_paths'] ?? [], 1);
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
    private function normalizePaths(mixed $paths, int $schemaVersion): array
    {
        if (!is_array($paths) || count($paths) > 500) {
            throw new \RuntimeException('Context selection contains too many paths.');
        }
        $normalized = [];
        foreach ($paths as $path) {
            $path = trim((string)$path);
            $allowed = $schemaVersion === 2 ? $this->isAllowedGenericPath($path) : $this->isAllowedPath($path);
            if ($path === '' || mb_strlen($path) > 220 || !$allowed) {
                throw new \RuntimeException('Context selection contains an invalid path.');
            }
            $normalized[$path] = true;
        }
        return array_keys($normalized);
    }

    /** @param array<string,mixed> $scope @return array<string,mixed> */
    private function normalizeWindowScope(array $scope, string $name): array
    {
        $dialogue = is_array($scope['dialogue'] ?? null) ? $scope['dialogue'] : [];
        $defaultTake = $name === 'before' ? 'last' : 'first';
        $take = (string)($dialogue['take'] ?? $defaultTake);
        if (!in_array($take, ['first', 'last'], true)) {
            $take = $defaultTake;
        }
        $range = (string)($scope['range'] ?? 'nearest');
        if ($name === 'current') {
            $range = 'current';
        } elseif (!in_array($range, ['nearest', 'all'], true)) {
            $range = 'nearest';
        }
        return [
            'range' => $range,
            'count' => max(1, min(20, (int)($scope['count'] ?? 1))),
            'dialogue' => [
                'line_limit_per_exchange' => max(1, min(20, (int)($dialogue['line_limit_per_exchange'] ?? 5))),
                'take' => $take,
            ],
        ];
    }

    private function isAllowedGenericPath(string $path): bool
    {
        if (in_array($path, ['context', 'scene', 'exchange_window'], true)) {
            return true;
        }
        if (str_starts_with($path, 'scene.')) {
            return !str_starts_with($path, 'scene.exchange_plan.exchanges.') && $this->isAllowedPath($path);
        }
        $parts = explode('.', $path);
        if (($parts[0] ?? '') !== 'exchange_window' || !in_array($parts[1] ?? '', self::WINDOW_SCOPES, true)) {
            return false;
        }
        if (count($parts) === 2) {
            return true;
        }
        $branch = $parts[2] ?? '';
        if ($branch === 'fields') {
            return count($parts) === 3 || (count($parts) === 4 && isset(self::EXCHANGE_FIELDS[$parts[3]]));
        }
        if ($branch === 'speaker_map') {
            if (count($parts) === 3) {
                return true;
            }
            if (!in_array($parts[3] ?? '', ['A', 'B', 'C', 'D'], true)) {
                return false;
            }
            return count($parts) === 4 || (count($parts) === 5 && in_array($parts[4], ['name', 'voice'], true));
        }
        if ($branch === 'recipe') {
            return count($parts) === 3 || (count($parts) === 4 && in_array($parts[3], self::RECIPE_FIELDS, true));
        }
        if ($branch === 'beats') {
            return count($parts) === 3
                || (count($parts) === 5 && ($parts[3] ?? '') === '*' && in_array($parts[4], self::BEAT_FIELDS, true));
        }
        if ($branch === 'dialogue') {
            return count($parts) === 3
                || (count($parts) === 4 && ($parts[3] ?? '') === 'lines')
                || (count($parts) === 6
                    && ($parts[3] ?? '') === 'lines'
                    && ($parts[4] ?? '') === '*'
                    && in_array($parts[5], self::DIALOGUE_FIELDS, true));
        }
        return false;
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
            return isset(self::SCENE_FIELDS[$parts[1]]) || in_array($parts[1], ['writing_style', 'bible', 'exchange_plan'], true);
        }
        if (($parts[1] ?? '') === 'writing_style') {
            if (($parts[2] ?? '') !== 'active_rule_set') {
                return false;
            }
            return count($parts) === 3 || (count($parts) === 4 && in_array($parts[3], self::WRITING_STYLE_FIELDS, true));
        }
        if (($parts[1] ?? '') === 'bible') {
            $collection = $parts[2] ?? '';
            $fields = $collection === 'canon' ? self::CANON_FIELDS : ($collection === 'context_items' ? self::CONTEXT_ITEM_FIELDS : []);
            if (!$fields) {
                return false;
            }
            if (count($parts) === 3) {
                return true;
            }
            if (!$this->isPosition($parts[3] ?? '')) {
                return false;
            }
            return count($parts) === 4 || (count($parts) === 5 && in_array($parts[4], $fields, true));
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

    /** @param array<string,mixed> $config @return array<string,mixed> */
    private function exchangeWindowContext(
        int $sceneId,
        ?int $focusedDraftId,
        ?int $focusedExchangeOrder,
        array $config
    ): array {
        $actual = $this->tree($sceneId, $focusedDraftId);
        $warnings = (array)$actual['warnings'];
        $exchangeBranch = $this->findNodeByPath((array)$actual['tree'], 'scene.exchange_plan.exchanges.*');
        $exchangeNodes = array_values(array_filter(
            (array)($exchangeBranch['children'] ?? []),
            static fn(mixed $node): bool => is_array($node)
        ));
        $focusIndex = null;
        $focusedDraft = $focusedDraftId ? $this->draftById($focusedDraftId, $sceneId) : null;
        $promotedExchangeId = (int)($focusedDraft['promoted_exchange_id'] ?? 0);
        foreach ($exchangeNodes as $index => $node) {
            $order = $this->exchangeOrderFromNode($node);
            if ($focusedDraftId !== null && (
                (int)($node['meta']['draft_id'] ?? 0) === $focusedDraftId
                || ($promotedExchangeId > 0 && (int)($node['meta']['exchange_id'] ?? 0) === $promotedExchangeId)
            )) {
                $focusIndex = $index;
                break;
            }
            if ($focusedDraftId === null && $focusedExchangeOrder !== null && $order === $focusedExchangeOrder) {
                $focusIndex = $index;
            }
        }
        if ($focusIndex === null && $exchangeNodes) {
            $focusIndex = 0;
            if ($focusedExchangeOrder !== null || $focusedDraftId !== null) {
                $warnings[] = 'The requested focused exchange is unavailable; the first exchange is used for this preview.';
            }
        }

        $beforeAll = $focusIndex === null ? [] : array_slice($exchangeNodes, 0, $focusIndex);
        $afterAll = $focusIndex === null ? [] : array_slice($exchangeNodes, $focusIndex + 1);
        $current = $focusIndex === null ? [] : [$exchangeNodes[$focusIndex]];
        $before = $this->windowNodes($beforeAll, (array)$config['exchange_window']['before'], true);
        $after = $this->windowNodes($afterAll, (array)$config['exchange_window']['after'], false);
        $focusedNode = $current[0] ?? null;
        $focusedOrder = is_array($focusedNode) ? $this->exchangeOrderFromNode($focusedNode) : null;
        $relativeOffsets = [];
        if ($focusIndex !== null) {
            foreach ($exchangeNodes as $index => $node) {
                $relativeOffsets[$this->exchangeOrderFromNode($node)] = $index - $focusIndex;
            }
        }
        $options = array_map(fn(array $node): array => [
            'order' => $this->exchangeOrderFromNode($node),
            'exchange_id' => ($id = (int)($node['meta']['exchange_id'] ?? 0)) > 0 ? $id : null,
            'draft_id' => ($id = (int)($node['meta']['draft_id'] ?? 0)) > 0 ? $id : null,
            'label' => (string)($node['label'] ?? ('Exchange ' . $this->exchangeOrderFromNode($node))),
        ], $exchangeNodes);

        $binding = array_merge((array)$actual['binding'], [
            'binding_type' => 'focused_exchange',
            'preview_scene_id' => $sceneId,
            'focused_exchange_order' => $focusedOrder,
            'focused_exchange_id' => is_array($focusedNode) && (int)($focusedNode['meta']['exchange_id'] ?? 0) > 0
                ? (int)$focusedNode['meta']['exchange_id']
                : null,
            'focused_exchange_label' => is_array($focusedNode) ? (string)$focusedNode['label'] : null,
            'exchange_count' => count($exchangeNodes),
            'exchange_options' => $options,
        ]);
        if (!$exchangeNodes) {
            $warnings[] = 'This preview scene has no exchanges. The preset can still be configured and will resolve when an exchange is available.';
        }

        return [
            'actual' => $actual,
            'binding' => $binding,
            'warnings' => $warnings,
            'exchange_nodes' => $exchangeNodes,
            'relative_offsets' => $relativeOffsets,
            'scopes' => ['before' => $before, 'current' => $current, 'after' => $after],
        ];
    }

    /** @param array<int,array<string,mixed>> $nodes @param array<string,mixed> $scope @return array<int,array<string,mixed>> */
    private function windowNodes(array $nodes, array $scope, bool $fromEnd): array
    {
        if (($scope['range'] ?? 'nearest') === 'all') {
            return $nodes;
        }
        $count = max(1, min(20, (int)($scope['count'] ?? 1)));
        return $fromEnd ? array_slice($nodes, -$count) : array_slice($nodes, 0, $count);
    }

    /** @param array<int,array<string,mixed>> $nodes @return array<string,mixed> */
    private function genericScopeNode(string $scope, string $label, array $nodes, array $scopeConfig): array
    {
        $base = 'exchange_window.' . $scope;
        $source = match ($scope) {
            'before' => 'Previous exchange context',
            'after' => 'Following exchange context',
            default => 'Focused exchange context',
        };
        $fieldLeaves = [];
        foreach (self::EXCHANGE_FIELDS as $key => $fieldLabel) {
            $fieldLeaves[] = $this->aggregateGenericLeaf($base . '.fields.' . $key, $fieldLabel, $nodes, 'fields.' . $key, $source);
        }
        $speakerNodes = [];
        foreach (['A', 'B', 'C', 'D'] as $slot) {
            $speakerNodes[] = $this->branch($base . '.speaker_map.' . $slot, 'Speaker ' . $slot, [
                $this->aggregateGenericLeaf($base . '.speaker_map.' . $slot . '.name', 'Name', $nodes, 'speaker_map.' . $slot . '.name', $source),
                $this->aggregateGenericLeaf($base . '.speaker_map.' . $slot . '.voice', 'Voice profile', $nodes, 'speaker_map.' . $slot . '.voice', $source),
            ], $nodes ? 'available' : 'unavailable', $source);
        }
        $recipeLeaves = [];
        $recipeLabels = [
            'title' => 'Recipe title', 'category' => 'Category', 'relationship' => 'Relationship to scene recipe',
            'summary' => 'Use for / summary', 'required_pivot' => 'Required pivot', 'tone_intensity' => 'Tone intensity',
            'beats' => 'Recipe beats', 'pressure_path' => 'Pressure path', 'risk_notes' => 'Risk notes',
        ];
        foreach ($recipeLabels as $key => $fieldLabel) {
            $recipeLeaves[] = $this->aggregateGenericLeaf($base . '.recipe.' . $key, $fieldLabel, $nodes, 'recipe.' . $key, $source);
        }
        $beatLabels = ['speaker_slot' => 'Speaker slot', 'structural' => 'Structural beat', 'adapted' => 'Adapted beat', 'locked' => 'Locked'];
        $beatLeaves = [];
        foreach ($beatLabels as $key => $fieldLabel) {
            $beatLeaves[] = $this->aggregateGenericLeaf($base . '.beats.*.' . $key, $fieldLabel, $nodes, 'beats.*.' . $key, $source);
        }
        $dialogueLabels = ['speaker' => 'Speaker', 'text' => 'Dialogue', 'stage_direction' => 'Stage direction', 'locked' => 'Locked'];
        $dialogueLeaves = [];
        foreach ($dialogueLabels as $key => $fieldLabel) {
            $dialogueLeaves[] = $this->aggregateGenericLeaf(
                $base . '.dialogue.lines.*.' . $key,
                $fieldLabel,
                $nodes,
                'dialogue.lines.*.' . $key,
                $source,
                (array)$scopeConfig['dialogue']
            );
        }
        $children = [
            $this->branch($base . '.fields', 'Exchange fields', $fieldLeaves, $nodes ? 'available' : 'unavailable', $source),
            $this->branch($base . '.speaker_map', 'Speaker map', $speakerNodes, $nodes ? 'available' : 'unavailable', $source),
            $this->branch($base . '.recipe', 'Current recipe', $recipeLeaves, $nodes ? 'available' : 'unavailable', $source),
            $this->branch($base . '.beats', 'Beats', $beatLeaves, $nodes ? 'available' : 'unavailable', $source),
            $this->branch($base . '.dialogue.lines', 'Dialogue lines', $dialogueLeaves, $nodes ? 'available' : 'unavailable', $source),
        ];
        return $this->branch(
            $base,
            $label,
            $children,
            $nodes ? 'available' : 'unavailable',
            $nodes ? count($nodes) . ' exchange' . (count($nodes) === 1 ? '' : 's') . ' in this preview' : 'No matching exchange in this preview'
        );
    }

    /** @param array<int,array<string,mixed>> $nodes @return array<string,mixed> */
    private function aggregateGenericLeaf(
        string $path,
        string $label,
        array $nodes,
        string $suffixPattern,
        string $source,
        ?array $dialogue = null
    ): array {
        $pattern = preg_quote($suffixPattern, '/');
        $pattern = str_replace('\\*', '(\\d+)', $pattern);
        $values = [];
        foreach ($nodes as $node) {
            $order = $this->exchangeOrderFromNode($node);
            $allowedLineOrders = $dialogue !== null ? $this->limitedDialogueOrders($node, $dialogue) : null;
            $leaves = [];
            $this->flattenLeaves($node, $leaves);
            foreach ($leaves as $leaf) {
                $suffix = preg_replace('/^scene\.exchange_plan\.exchanges\.\d+\./', '', (string)$leaf['path']);
                if (!is_string($suffix) || !preg_match('/^' . $pattern . '$/', $suffix)) {
                    continue;
                }
                if ($allowedLineOrders !== null
                    && preg_match('/^dialogue\.lines\.(\d+)\./', $suffix, $lineMatch)
                    && !isset($allowedLineOrders[(int)$lineMatch[1]])) {
                    continue;
                }
                $value = trim((string)($leaf['value'] ?? ''));
                if ($value === '') {
                    continue;
                }
                $prefix = 'Exchange ' . $order;
                if (preg_match('/^beats\.(\d+)\./', $suffix, $match)) {
                    $prefix .= ' · Beat ' . (int)$match[1];
                } elseif (preg_match('/^dialogue\.lines\.(\d+)\./', $suffix, $match)) {
                    $prefix .= ' · Line ' . (int)$match[1];
                }
                $values[] = $prefix . ': ' . $value;
            }
        }
        return $this->leaf($path, $label, implode("\n", $values), $source);
    }

    /** @return array<string,mixed>|null */
    private function findNodeByPath(array $node, string $path): ?array
    {
        if ((string)($node['path'] ?? '') === $path) {
            return $node;
        }
        foreach ((array)($node['children'] ?? []) as $child) {
            if (!is_array($child)) {
                continue;
            }
            $found = $this->findNodeByPath($child, $path);
            if ($found !== null) {
                return $found;
            }
        }
        return null;
    }

    private function exchangeOrderFromNode(array $node): int
    {
        return preg_match('/^scene\.exchange_plan\.exchanges\.(\d+)$/', (string)($node['path'] ?? ''), $match)
            ? (int)$match[1]
            : 0;
    }

    private function genericSuffix(string $suffix): string
    {
        $suffix = preg_replace('/^beats\.\d+\./', 'beats.*.', $suffix) ?? $suffix;
        return preg_replace('/^dialogue\.lines\.\d+\./', 'dialogue.lines.*.', $suffix) ?? $suffix;
    }

    /** @param array<string,mixed> $dialogue @return array<int,bool> */
    private function limitedDialogueOrders(array $node, array $dialogue): array
    {
        $leaves = [];
        $this->flattenLeaves($node, $leaves);
        $orders = [];
        foreach ($leaves as $leaf) {
            if (preg_match('/\.dialogue\.lines\.(\d+)\./', (string)$leaf['path'], $match)) {
                $orders[(int)$match[1]] = true;
            }
        }
        $values = array_keys($orders);
        sort($values, SORT_NUMERIC);
        $limit = max(1, min(20, (int)($dialogue['line_limit_per_exchange'] ?? 5)));
        $values = ($dialogue['take'] ?? 'first') === 'last'
            ? array_slice($values, -$limit)
            : array_slice($values, 0, $limit);
        return array_fill_keys($values, true);
    }

    /** @return array<string,mixed> */
    private function packetField(
        array $leaf,
        string $logicalPath,
        string $scope,
        ?int $exchangeOrder,
        ?int $relativeOffset
    ): array {
        return [
            'path' => (string)$leaf['path'],
            'logical_path' => $logicalPath,
            'label' => (string)$leaf['label'],
            'value' => (string)$leaf['value'],
            'source' => (string)($leaf['source'] ?? ''),
            'scope' => $scope,
            'exchange_order' => $exchangeOrder,
            'relative_offset' => $relativeOffset,
        ];
    }

    /** @param array<string,mixed> $config */
    private function hasSelectedPrefix(string $prefix, array $config): bool
    {
        foreach (['include_paths', 'exclude_paths'] as $key) {
            foreach ((array)$config[$key] as $path) {
                if ($path === 'context' || $this->patternMatches($path, $prefix) || $this->patternMatches($prefix, $path)) {
                    return true;
                }
            }
        }
        return false;
    }

    /** @param array<int,string> $warnings @return array<string,mixed> */
    private function writingStyleNode(array &$warnings): array
    {
        $active = \Repository::getActiveRuleSet();
        $children = [];
        if ($active) {
            $base = 'scene.writing_style.active_rule_set';
            $children = [
                $this->leaf($base . '.title', 'Style title', $active['title'] ?? '', 'rule_sets.title'),
                $this->leaf($base . '.slug', 'Style key', $active['slug'] ?? '', 'rule_sets.slug'),
                $this->leaf($base . '.rules_text', 'Writing rules', $active['rules_text'] ?? '', 'rule_sets.rules_text'),
                $this->leaf($base . '.status', 'Status', $active['status'] ?? '', 'rule_sets.status'),
                $this->leaf($base . '.active', 'Currently active', !empty($active['is_active']), 'rule_sets.is_active'),
            ];
        } else {
            $warnings[] = 'No active writing style rule set is available.';
        }
        $activeNode = $this->branch(
            'scene.writing_style.active_rule_set',
            $active ? (string)$active['title'] : 'Active writing style',
            $children,
            $active ? 'available' : 'unavailable',
            'Current active writing rules',
            ['rule_set_id' => $active ? (int)$active['id'] : 0]
        );
        return $this->branch(
            'scene.writing_style',
            'Writing style',
            [$activeNode],
            $active ? 'available' : 'unavailable',
            'Project writing rules'
        );
    }

    /** @return array<string,mixed> */
    private function bibleNode(int $sceneId, bool $includeArchived): array
    {
        $canonNodes = [];
        foreach (\Repository::canonItems($sceneId, [], 200, $includeArchived) as $item) {
            $id = (int)$item['id'];
            $base = 'scene.bible.canon.' . $id;
            $scope = !empty($item['scene_id']) ? 'Current scene' : 'Global';
            $entity = trim((string)($item['entity_name'] ?? ''));
            $label = ($entity !== '' ? $entity . ' · ' : '') . (string)$item['item_key'];
            $canonNodes[] = $this->branch($base, $label, [
                $this->leaf($base . '.entity_type', 'Entity type', $item['entity_type'] ?? '', 'canon_items.entity_type'),
                $this->leaf($base . '.entity_name', 'Entity name', $item['entity_name'] ?? '', 'canon_items.entity_name'),
                $this->leaf($base . '.item_key', 'Canon key', $item['item_key'] ?? '', 'canon_items.item_key'),
                $this->leaf($base . '.item_value', 'Canon value', $item['item_value'] ?? '', 'canon_items.item_value'),
                $this->leaf($base . '.status', 'Status', $item['status'] ?? '', 'canon_items.status'),
                $this->leaf($base . '.priority', 'Priority', $item['priority'] ?? '', 'canon_items.priority'),
                $this->leaf($base . '.source_label', 'Source', $item['source_label'] ?? '', 'canon_items.source_label'),
                $this->leaf($base . '.scope', 'Scope', $scope, 'canon_items.scene_id'),
            ], (string)($item['status'] ?? 'available'), $scope . ' canon variable', ['canon_item_id' => $id]);
        }

        $contextNodes = [];
        $contextRows = \rows(
            'SELECT ci.*, c.name AS character_name
             FROM context_items ci
             LEFT JOIN characters c ON c.id = ci.character_id
             WHERE ci.status IN ("active","locked","scene_specific","arc_future","experimental","deprecated","contradiction")
               AND (ci.scene_id IS NULL OR ci.scene_id = ?)
             ORDER BY FIELD(ci.status,"locked","active","scene_specific","arc_future","experimental","deprecated","contradiction"), ci.updated_at DESC
             LIMIT 200',
            [$sceneId]
        );
        foreach ($contextRows as $item) {
            $id = (int)$item['id'];
            $base = 'scene.bible.context_items.' . $id;
            $scope = !empty($item['scene_id']) ? 'Current scene' : 'Global';
            $contextNodes[] = $this->branch($base, (string)$item['title'], [
                $this->leaf($base . '.item_type', 'Bible item type', $item['item_type'] ?? '', 'context_items.item_type'),
                $this->leaf($base . '.title', 'Bible item title', $item['title'] ?? '', 'context_items.title'),
                $this->leaf($base . '.body', 'Bible item body', $item['body'] ?? '', 'context_items.body'),
                $this->leaf($base . '.status', 'Status', $item['status'] ?? '', 'context_items.status'),
                $this->leaf($base . '.tags', 'Tags', $item['tags'] ?? '', 'context_items.tags'),
                $this->leaf($base . '.character', 'Character', $item['character_name'] ?? '', 'context_items.character_id'),
                $this->leaf($base . '.source_label', 'Source', $item['source_label'] ?? '', 'context_items.source_label'),
                $this->leaf($base . '.scope', 'Scope', $scope, 'context_items.scene_id'),
            ], (string)($item['status'] ?? 'available'), $scope . ' living bible item', ['context_item_id' => $id]);
        }

        $canonBranch = $this->branch(
            'scene.bible.canon.*',
            'Canon variables',
            $canonNodes,
            $canonNodes ? 'available' : 'empty',
            'Global and current-scene canon'
        );
        $contextBranch = $this->branch(
            'scene.bible.context_items.*',
            'Bible notes and callbacks',
            $contextNodes,
            $contextNodes ? 'available' : 'empty',
            'Global and current-scene context items'
        );
        return $this->branch(
            'scene.bible',
            'Story bible',
            [$canonBranch, $contextBranch],
            ($canonNodes || $contextNodes) ? 'available' : 'empty',
            'Canon, continuity, callbacks, and story notes'
        );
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
                $matches = (int)($config['schema_version'] ?? 1) === 2 && $pattern === 'context'
                    ? true
                    : $this->patternMatches($pattern, $path);
                if (!$matches) {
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
