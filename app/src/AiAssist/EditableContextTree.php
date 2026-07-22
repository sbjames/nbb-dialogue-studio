<?php
declare(strict_types=1);

namespace App\AiAssist;

final class EditableContextTree
{
    private const STATUS_OPTIONS = ['active', 'experimental', 'deprecated', 'locked'];
    private const RELATIONSHIP_OPTIONS = ['starts', 'intensifies', 'complicates', 'reverses', 'delays', 'fulfills', 'transitions'];

    public function __construct(private DynamicContextTree $treeBuilder = new DynamicContextTree()) {}

    /** @return array<string,mixed> */
    public function bootstrap(?int $sceneId = null): array
    {
        Database::ensureSchema();
        $scenes = array_map(static fn(array $scene): array => [
            'id' => (int)$scene['id'],
            'title' => (string)$scene['title'],
            'act_number' => $scene['act_number'] !== null ? (int)$scene['act_number'] : null,
            'scene_number' => $scene['scene_number'] !== null ? (float)$scene['scene_number'] : null,
        ], \Repository::getAllScenes());
        $activeSceneId = $sceneId && $sceneId > 0
            ? $sceneId
            : (\Repository::getCurrentSceneId() ?? ($scenes ? (int)$scenes[0]['id'] : null));
        return [
            'schema_version' => 1,
            'active_scene_id' => $activeSceneId,
            'scenes' => $scenes,
        ];
    }

    /** @return array<string,mixed> */
    public function tree(int $sceneId, ?int $focusedDraftId = null): array
    {
        Database::ensureSchema();
        $result = $this->treeBuilder->tree($sceneId, $focusedDraftId);
        $counts = ['field_count' => 0, 'editable_count' => 0];
        $result['tree'] = $this->annotateNode((array)$result['tree'], [], $counts);
        $result['stats'] = $counts;
        return $result;
    }

    /** @return array<string,mixed> */
    public function save(
        int $sceneId,
        string $path,
        mixed $value,
        string $expectedValue,
        ?int $focusedDraftId = null,
        string $createdBy = 'web-ui'
    ): array {
        if ($sceneId <= 0 || trim($path) === '') {
            throw new \RuntimeException('Scene and field are required.');
        }
        if (mb_strlen((string)$value) > 50000) {
            throw new \RuntimeException('This value is too long for the quick editor.');
        }
        $currentTree = $this->tree($sceneId, $focusedDraftId);
        $leaf = $this->findLeaf((array)$currentTree['tree'], $path);
        if (!$leaf || empty($leaf['editable']) || !is_array($leaf['edit'] ?? null)) {
            throw new \RuntimeException('This field is read-only or no longer available.');
        }
        if ((string)($leaf['value'] ?? '') !== $expectedValue) {
            throw new \RuntimeException('This field changed in another tab. Reload before saving.');
        }
        $edit = (array)$leaf['edit'];
        $normalized = $this->normalizeInput($value, $edit);
        $parts = explode('.', $path);

        if (count($parts) === 2) {
            $this->saveSceneField($sceneId, $parts[1], $normalized, $createdBy);
        } elseif (($parts[1] ?? '') === 'exchange_plan' && count($parts) === 3) {
            $this->savePlanField((int)($currentTree['binding']['plan_id'] ?? 0), $parts[2], $normalized, $createdBy);
        } elseif (isset($parts[3]) && ctype_digit($parts[3])) {
            $this->saveExchangeDescendant($sceneId, $parts, $normalized, $edit, $createdBy);
        } else {
            throw new \RuntimeException('This quick edit path is not supported.');
        }

        $updatedTree = $this->tree($sceneId, $focusedDraftId);
        $updatedLeaf = $this->findLeaf((array)$updatedTree['tree'], $path);
        if (!$updatedLeaf) {
            throw new \RuntimeException('The field was saved but is no longer visible in this tree.');
        }
        return [
            'saved' => [
                'path' => $path,
                'label' => (string)$updatedLeaf['label'],
                'value' => (string)$updatedLeaf['value'],
                'source' => (string)($updatedLeaf['source'] ?? ''),
            ],
            'tree_result' => $updatedTree,
        ];
    }

    /** @param array<string,mixed> $node @param array<string,mixed> $context @param array<string,int> $counts @return array<string,mixed> */
    private function annotateNode(array $node, array $context, array &$counts): array
    {
        if (preg_match('/^scene\.exchange_plan\.exchanges\.\d+$/', (string)($node['path'] ?? ''))) {
            $context = array_merge($context, is_array($node['meta'] ?? null) ? $node['meta'] : []);
            $context['recipe_id'] = !empty($context['exchange_id'])
                ? (int)(\Repository::exchangeRecipeForExchange((int)$context['exchange_id'])['id'] ?? 0)
                : 0;
        }
        if (($node['kind'] ?? '') === 'field') {
            $counts['field_count']++;
            $edit = $this->editDescriptor((string)$node['path'], $context);
            $node['editable'] = $edit !== null;
            $node['edit'] = $edit;
            if ($edit !== null) {
                $counts['editable_count']++;
            }
            return $node;
        }
        $children = [];
        foreach ((array)($node['children'] ?? []) as $child) {
            if (is_array($child)) {
                $children[] = $this->annotateNode($child, $context, $counts);
            }
        }
        $node['children'] = $children;
        return $node;
    }

    /** @param array<string,mixed> $context @return array<string,mixed>|null */
    private function editDescriptor(string $path, array $context): ?array
    {
        $parts = explode('.', $path);
        $field = (string)end($parts);
        $base = [
            'input_type' => $this->inputType($path, $field),
            'options' => $this->inputOptions($path, $field),
            'exchange_id' => (int)($context['exchange_id'] ?? 0),
            'draft_id' => (int)($context['draft_id'] ?? 0),
            'recipe_id' => (int)($context['recipe_id'] ?? 0),
        ];
        if (count($parts) === 2) {
            return $base + ['save_note' => 'Updates the current scene and records a revision.'];
        }
        if (($parts[1] ?? '') === 'exchange_plan' && count($parts) === 3) {
            return in_array($field, ['label', 'notes', 'status'], true)
                ? $base + ['save_note' => 'Updates the current plan and records a revision.']
                : null;
        }
        if (!isset($parts[3]) || !ctype_digit($parts[3])) {
            return null;
        }
        $exchangeId = (int)($context['exchange_id'] ?? 0);
        $draftId = (int)($context['draft_id'] ?? 0);
        $branch = $parts[4] ?? '';
        if ($branch === 'fields') {
            if ($draftId > 0 && in_array($field, ['title', 'instructions', 'object_context', 'intent', 'pressure', 'entry_state', 'exit_state', 'stakes', 'outcome'], true)) {
                return $base + ['save_note' => 'Updates the working exchange draft.'];
            }
            if ($draftId > 0 && $field === 'status') {
                return null;
            }
            $direct = ['title', 'target_line_count', 'summary', 'object_context', 'pressure', 'emotional_core', 'entry_state', 'exit_state', 'required_pivot', 'public_witnesses', 'deadline', 'song_pressure', 'status'];
            return $exchangeId > 0 && in_array($field, $direct, true)
                ? $base + ['save_note' => 'Updates the current exchange and records a revision.']
                : null;
        }
        if ($branch === 'speaker_map') {
            return $draftId > 0 ? $base + ['save_note' => 'Updates the working draft speaker map.'] : null;
        }
        if ($branch === 'recipe') {
            return ((int)($context['recipe_id'] ?? 0) > 0 || $draftId > 0)
                ? $base + ['save_note' => (int)($context['recipe_id'] ?? 0) > 0 ? 'Updates the current recipe and records a revision.' : 'Updates the working recipe snapshot.']
                : null;
        }
        if ($branch === 'beats') {
            if ($field === 'locked' && $draftId <= 0) {
                return null;
            }
            return ($draftId > 0 || $exchangeId > 0) ? $base + ['save_note' => 'Updates the current beat plan.'] : null;
        }
        if ($branch === 'dialogue') {
            return ($draftId > 0 || $exchangeId > 0) ? $base + [
                'save_note' => $draftId > 0 && $field !== 'locked'
                    ? 'Saves a new working line version.'
                    : ($draftId > 0 ? 'Updates the working line lock state.' : 'Creates a new current exchange dialogue version.'),
            ] : null;
        }
        return null;
    }

    private function inputType(string $path, string $field): string
    {
        if ($field === 'locked') {
            return 'checkbox';
        }
        if (in_array($field, ['act_number', 'scene_number', 'target_line_count'], true)) {
            return 'number';
        }
        if ($field === 'status' || $field === 'speaker_slot' || $field === 'relationship') {
            return 'select';
        }
        if ($field === 'beats' || str_ends_with($path, '.text') || str_ends_with($path, '.summary') || str_ends_with($path, '.notes')) {
            return 'textarea';
        }
        return in_array($field, ['title', 'label', 'category', 'speaker', 'deadline', 'tone_intensity', 'name'], true) ? 'text' : 'textarea';
    }

    /** @return array<int,string> */
    private function inputOptions(string $path, string $field): array
    {
        if ($field === 'status') {
            return self::STATUS_OPTIONS;
        }
        if ($field === 'speaker_slot') {
            return ['', 'A', 'B', 'C', 'D'];
        }
        if ($field === 'relationship') {
            return self::RELATIONSHIP_OPTIONS;
        }
        return [];
    }

    /** @param array<string,mixed> $edit */
    private function normalizeInput(mixed $value, array $edit): mixed
    {
        $type = (string)($edit['input_type'] ?? 'textarea');
        if ($type === 'checkbox') {
            return filter_var($value, FILTER_VALIDATE_BOOLEAN);
        }
        $text = str_replace(["\r\n", "\r"], "\n", (string)$value);
        if ($type === 'select') {
            $options = array_map('strval', (array)($edit['options'] ?? []));
            if (!in_array($text, $options, true)) {
                throw new \RuntimeException('Choose one of the available values.');
            }
            return $text;
        }
        if ($type === 'number') {
            if (trim($text) === '') {
                return null;
            }
            if (!is_numeric($text)) {
                throw new \RuntimeException('Enter a valid number.');
            }
            return str_contains($text, '.') ? (float)$text : (int)$text;
        }
        return trim($text);
    }

    private function saveSceneField(int $sceneId, string $field, mixed $value, string $createdBy): void
    {
        $columns = [
            'title' => 'title', 'act_number' => 'act_number', 'scene_number' => 'scene_number', 'location' => 'location',
            'summary' => 'summary', 'pressure' => 'pressure', 'emotional_core' => 'emotional_core',
            'public_witnesses' => 'public_witnesses', 'evidence_object' => 'evidence_object', 'deadline' => 'deadline',
            'exit_state' => 'exit_state', 'song_trigger' => 'song_trigger', 'status' => 'status',
        ];
        if (!isset($columns[$field])) {
            throw new \RuntimeException('This scene field cannot be edited here.');
        }
        if ($field === 'title' && trim((string)$value) === '') {
            throw new \RuntimeException('Scene title cannot be empty.');
        }
        if ($field === 'status' && !in_array((string)$value, self::STATUS_OPTIONS, true)) {
            throw new \RuntimeException('Scene status is invalid.');
        }
        $before = \Repository::snapshotRecord('scenes', $sceneId);
        \execute_sql('UPDATE scenes SET ' . $columns[$field] . ' = ? WHERE id = ?', [$value, $sceneId]);
        \Repository::logRevision('scenes', $sceneId, 'update', $before, \Repository::snapshotRecord('scenes', $sceneId), $createdBy, 'quick-data-editor');
    }

    private function savePlanField(int $planId, string $field, mixed $value, string $createdBy): void
    {
        $columns = ['label' => 'label', 'notes' => 'notes', 'status' => 'status'];
        if ($planId <= 0 || !isset($columns[$field])) {
            throw new \RuntimeException('The current plan field is no longer available.');
        }
        if ($field === 'label' && trim((string)$value) === '') {
            throw new \RuntimeException('Plan label cannot be empty.');
        }
        if ($field === 'status' && !in_array((string)$value, self::STATUS_OPTIONS, true)) {
            throw new \RuntimeException('Plan status is invalid.');
        }
        $before = \Repository::snapshotRecord('scene_exchange_plans', $planId);
        \execute_sql('UPDATE scene_exchange_plans SET ' . $columns[$field] . ' = ? WHERE id = ?', [$value, $planId]);
        \Repository::logRevision('scene_exchange_plans', $planId, 'update', $before, \Repository::snapshotRecord('scene_exchange_plans', $planId), $createdBy, 'quick-data-editor');
    }

    /** @param array<int,string> $parts @param array<string,mixed> $edit */
    private function saveExchangeDescendant(int $sceneId, array $parts, mixed $value, array $edit, string $createdBy): void
    {
        $exchangeId = (int)($edit['exchange_id'] ?? 0);
        $draftId = (int)($edit['draft_id'] ?? 0);
        if ($exchangeId > 0) {
            $exchange = \Repository::findExchangeById($exchangeId);
            if (!$exchange || (int)$exchange['scene_id'] !== $sceneId) {
                throw new \RuntimeException('The exchange moved or is no longer available.');
            }
        }
        if ($draftId > 0) {
            $draft = \row('SELECT id FROM dgen_exchange_drafts WHERE id = ? AND scene_id = ? AND is_archived = 0', [$draftId, $sceneId]);
            if (!$draft) {
                throw new \RuntimeException('The working exchange draft is no longer available.');
            }
        }
        $branch = $parts[4] ?? '';
        $field = (string)end($parts);
        if ($branch === 'fields') {
            if ($draftId > 0 && in_array($field, ['title', 'instructions', 'object_context', 'intent', 'pressure', 'entry_state', 'exit_state', 'stakes', 'outcome'], true)) {
                $this->saveDraftField($draftId, $field, $value);
                return;
            }
            $this->saveCanonicalExchangeField($exchangeId, $field, $value, $createdBy);
            return;
        }
        if ($branch === 'speaker_map') {
            $this->saveSpeakerField($draftId, (string)($parts[5] ?? ''), $field, $value);
            return;
        }
        if ($branch === 'recipe') {
            $this->saveRecipeField($exchangeId, $draftId, (int)($edit['recipe_id'] ?? 0), $field, $value, $createdBy);
            return;
        }
        if ($branch === 'beats') {
            $this->saveBeatField($exchangeId, $draftId, (int)($parts[5] ?? 0), $field, $value, $createdBy);
            return;
        }
        if ($branch === 'dialogue') {
            $this->saveDialogueField($exchangeId, $draftId, (int)($parts[6] ?? 0), $field, $value, $createdBy);
            return;
        }
        throw new \RuntimeException('This exchange field cannot be edited here.');
    }

    private function saveCanonicalExchangeField(int $exchangeId, string $field, mixed $value, string $createdBy): void
    {
        $exchange = $exchangeId > 0 ? \Repository::findExchangeById($exchangeId) : null;
        if (!$exchange) {
            throw new \RuntimeException('This value has no saved exchange record.');
        }
        $fieldMap = [
            'title' => 'label', 'target_line_count' => 'target_line_count', 'summary' => 'summary',
            'object_context' => 'evidence_object', 'pressure' => 'local_pressure', 'emotional_core' => 'emotional_core',
            'entry_state' => 'entry_state', 'exit_state' => 'exit_state', 'required_pivot' => 'required_pivot',
            'public_witnesses' => 'public_witnesses', 'deadline' => 'deadline', 'song_pressure' => 'song_pressure', 'status' => 'status',
        ];
        if (!isset($fieldMap[$field])) {
            throw new \RuntimeException('This exchange value belongs to a working draft and cannot be saved to the canonical exchange.');
        }
        if ($field === 'title' && trim((string)$value) === '') {
            throw new \RuntimeException('Exchange title cannot be empty.');
        }
        if ($field === 'status' && !in_array((string)$value, self::STATUS_OPTIONS, true)) {
            throw new \RuntimeException('Exchange status is invalid.');
        }
        $data = [
            'exchange_order' => $exchange['exchange_order'], 'label' => $exchange['label'],
            'target_line_count' => $exchange['target_line_count'], 'summary' => $exchange['summary'],
            'local_pressure' => $exchange['local_pressure'], 'emotional_core' => $exchange['emotional_core'],
            'entry_state' => $exchange['entry_state'], 'exit_state' => $exchange['exit_state'],
            'required_pivot' => $exchange['required_pivot'], 'evidence_object' => $exchange['evidence_object'],
            'public_witnesses' => $exchange['public_witnesses'], 'deadline' => $exchange['deadline'],
            'song_pressure' => $exchange['song_pressure'], 'status' => $exchange['status'],
        ];
        $data[$fieldMap[$field]] = $value;
        \Repository::updateSceneExchange($exchangeId, $data, $createdBy);
    }

    private function saveDraftField(int $draftId, string $field, mixed $value): void
    {
        $draft = \row('SELECT * FROM dgen_exchange_drafts WHERE id = ? AND is_archived = 0', [$draftId]);
        if (!$draft) {
            throw new \RuntimeException('Working draft not found.');
        }
        $speakers = $this->decode((string)($draft['speaker_map_json'] ?? ''));
        $context = $this->decode((string)($draft['context_snapshot_json'] ?? ''));
        $data = [
            'row_version' => (int)$draft['row_version'],
            'title' => (string)$draft['title'],
            'speakers' => $speakers,
            'context' => $context,
            'instructions' => (string)($draft['user_instructions'] ?? ''),
            'object_context' => (string)($draft['object_context'] ?? ''),
        ];
        if ($field === 'title') {
            if (trim((string)$value) === '') {
                throw new \RuntimeException('Exchange title cannot be empty.');
            }
            $data['title'] = (string)$value;
        } elseif ($field === 'instructions') {
            $data['instructions'] = (string)$value;
        } elseif ($field === 'object_context') {
            $data['object_context'] = (string)$value;
        } else {
            $data['context'] = $this->withSnapshotField($context, $field, (string)$value);
        }
        (new \DialogueDraftService())->saveMeta($draftId, $data);
    }

    private function saveSpeakerField(int $draftId, string $slot, string $field, mixed $value): void
    {
        if ($draftId <= 0 || !in_array($slot, ['A', 'B', 'C', 'D'], true) || !in_array($field, ['name', 'voice'], true)) {
            throw new \RuntimeException('Speaker map field is invalid.');
        }
        $draft = \row('SELECT * FROM dgen_exchange_drafts WHERE id = ? AND is_archived = 0', [$draftId]);
        if (!$draft) {
            throw new \RuntimeException('Working draft not found.');
        }
        $speakers = $this->decode((string)($draft['speaker_map_json'] ?? ''));
        $speakers[$slot] = is_array($speakers[$slot] ?? null) ? $speakers[$slot] : [];
        $speakers[$slot][$field] = (string)$value;
        (new \DialogueDraftService())->saveMeta($draftId, [
            'row_version' => (int)$draft['row_version'],
            'title' => (string)$draft['title'],
            'speakers' => $speakers,
            'context' => $this->decode((string)($draft['context_snapshot_json'] ?? '')),
            'instructions' => (string)($draft['user_instructions'] ?? ''),
            'object_context' => (string)($draft['object_context'] ?? ''),
        ]);
    }

    private function saveRecipeField(int $exchangeId, int $draftId, int $recipeId, string $field, mixed $value, string $createdBy): void
    {
        $map = [
            'title' => 'label', 'category' => 'category', 'relationship' => 'relationship_to_scene_recipe',
            'summary' => 'use_for', 'required_pivot' => 'required_pivot', 'tone_intensity' => 'tone_intensity',
            'beats' => 'beats_json', 'pressure_path' => 'pressure_path', 'risk_notes' => 'risk_notes',
        ];
        if (!isset($map[$field])) {
            throw new \RuntimeException('Recipe field is invalid.');
        }
        if ($recipeId > 0 && $exchangeId > 0) {
            $recipe = \Repository::findExchangeRecipeById($recipeId);
            if (!$recipe || (int)$recipe['exchange_id'] !== $exchangeId) {
                throw new \RuntimeException('Current recipe changed. Reload before saving.');
            }
            $recipe[$map[$field]] = $value;
            \Repository::updateExchangeRecipe($exchangeId, $recipeId, $recipe, $createdBy);
            return;
        }
        if ($draftId <= 0) {
            throw new \RuntimeException('This exchange has no editable recipe record.');
        }
        $draft = \row('SELECT * FROM dgen_exchange_drafts WHERE id = ? AND is_archived = 0', [$draftId]);
        if (!$draft) {
            throw new \RuntimeException('Working recipe snapshot not found.');
        }
        $snapshot = $this->decode((string)($draft['recipe_snapshot_json'] ?? ''));
        $snapshotKey = match ($field) {
            'relationship' => 'relationship',
            'summary' => 'summary',
            default => $field,
        };
        $snapshot[$snapshotKey] = $field === 'beats' ? $this->listValue($value) : $value;
        $status = !empty($draft['promoted_exchange_id']) ? 'out_of_sync' : (string)$draft['workflow_status'];
        $stmt = \db()->prepare('UPDATE dgen_exchange_drafts SET recipe_snapshot_json = ?, workflow_status = ?, row_version = row_version + 1 WHERE id = ? AND row_version = ?');
        $stmt->execute([
            json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            $status,
            $draftId,
            (int)$draft['row_version'],
        ]);
        if ($stmt->rowCount() !== 1) {
            throw new \RuntimeException('This working recipe changed in another tab. Reload before saving.');
        }
    }

    private function saveBeatField(int $exchangeId, int $draftId, int $order, string $field, mixed $value, string $createdBy): void
    {
        if ($order <= 0 || !in_array($field, ['speaker_slot', 'structural', 'adapted', 'locked'], true)) {
            throw new \RuntimeException('Beat field is invalid.');
        }
        if ($draftId > 0) {
            $beats = \rows('SELECT * FROM dgen_exchange_draft_beats WHERE draft_id = ? AND is_active = 1 ORDER BY beat_order ASC, id ASC', [$draftId]);
            $found = false;
            foreach ($beats as &$beat) {
                if ((int)$beat['beat_order'] !== $order) {
                    continue;
                }
                $found = true;
                $key = match ($field) { 'structural' => 'original_beat', 'adapted' => 'adapted_beat', default => $field };
                $beat[$key] = $field === 'locked' ? (!empty($value) ? 1 : 0) : $value;
            }
            unset($beat);
            if (!$found) {
                throw new \RuntimeException('Beat position is no longer available.');
            }
            (new \DialogueDraftService())->saveBeats($draftId, $beats, false, false);
            return;
        }
        if ($exchangeId <= 0 || $field === 'locked') {
            throw new \RuntimeException('This beat field is read-only.');
        }
        $beats = \Repository::exchangeBeats($exchangeId, true);
        $found = false;
        foreach ($beats as &$beat) {
            if ((int)$beat['beat_order'] !== $order) {
                continue;
            }
            $found = true;
            $key = match ($field) { 'structural' => 'recipe_beat', 'adapted' => 'adapted_beat', default => $field };
            $beat[$key] = $value;
        }
        unset($beat);
        if (!$found) {
            throw new \RuntimeException('Beat position is no longer available.');
        }
        \Repository::saveExchangeBeats($exchangeId, $beats, $createdBy, false);
    }

    private function saveDialogueField(int $exchangeId, int $draftId, int $order, string $field, mixed $value, string $createdBy): void
    {
        if ($order <= 0 || !in_array($field, ['speaker', 'text', 'stage_direction', 'locked'], true)) {
            throw new \RuntimeException('Dialogue field is invalid.');
        }
        if ($draftId > 0) {
            $line = \row(
                'SELECT l.*, b.beat_key, b.beat_order, b.speaker_slot AS beat_speaker_slot FROM dgen_exchange_draft_lines l JOIN dgen_exchange_draft_beats b ON b.id = l.draft_beat_id WHERE l.draft_id = ? AND b.is_active = 1 AND b.beat_order = ? LIMIT 1',
                [$draftId, $order]
            );
            if (!$line) {
                throw new \RuntimeException('Dialogue line position is no longer available.');
            }
            if (!empty($line['is_locked']) && $field !== 'locked') {
                throw new \RuntimeException('Unlock this dialogue line before changing its content.');
            }
            $data = [
                'beat_key' => (string)$line['beat_key'],
                'speaker_slot' => (string)($line['speaker_slot'] ?: $line['beat_speaker_slot'] ?: ''),
                'speaker' => (string)$line['speaker'],
                'text' => (string)$line['body'],
                'action' => (string)($line['stage_direction'] ?? ''),
                'locked' => !empty($line['is_locked']),
            ];
            $key = match ($field) { 'text' => 'text', 'stage_direction' => 'action', default => $field };
            $data[$key] = $field === 'locked' ? !empty($value) : $value;
            if (trim((string)$data['text']) === '') {
                throw new \RuntimeException('Dialogue text cannot be empty.');
            }
            (new \DialogueDraftService())->saveLines($draftId, [$data], false, null, 'manual');
            return;
        }
        if ($exchangeId <= 0) {
            throw new \RuntimeException('This dialogue line has no saved exchange record.');
        }
        $dialogue = \Repository::latestExchangeDialogue($exchangeId, 300);
        $lines = is_array($dialogue['lines'] ?? null) ? $dialogue['lines'] : [];
        $found = false;
        $payload = [];
        foreach ($lines as $line) {
            if ((int)$line['line_order'] === $order) {
                if (!empty($line['is_locked']) && $field !== 'locked') {
                    throw new \RuntimeException('Unlock this dialogue line before changing its content.');
                }
                $key = match ($field) { 'text' => 'body', 'stage_direction' => 'stage_direction', default => $field };
                $line[$key] = $field === 'locked' ? (!empty($value) ? 1 : 0) : $value;
                $found = true;
            }
            if (trim((string)($line['body'] ?? '')) === '') {
                throw new \RuntimeException('Dialogue text cannot be empty.');
            }
            $payload[] = [
                'order' => (int)$line['line_order'],
                'line_key' => (string)($line['line_key'] ?? ''),
                'exchange_beat_id' => (int)($line['exchange_beat_id'] ?? 0) ?: null,
                'beat_key' => (string)($line['beat_key'] ?? ''),
                'speaker' => (string)$line['speaker'],
                'line' => (string)$line['body'],
                'stage_direction' => (string)($line['stage_direction'] ?? ''),
                'locked' => !empty($line['is_locked']),
                'beat_label' => (string)($line['beat_label'] ?? ''),
                'pressure_shift' => (string)($line['pressure_shift'] ?? ''),
                'status_shift' => (string)($line['status_shift'] ?? ''),
                'evidence_used' => (string)($line['evidence_used'] ?? ''),
            ];
        }
        if (!$found) {
            throw new \RuntimeException('Dialogue line position is no longer available.');
        }
        $label = 'Quick edit · ' . (string)($dialogue['version']['label'] ?? 'Exchange dialogue');
        \Repository::saveExchangeDialogue($exchangeId, $label, $payload, $createdBy, 'Created by Quick Data Editor.', true);
    }

    /** @param array<int|string,mixed> $context @return array<int|string,mixed> */
    private function withSnapshotField(array $context, string $field, string $value): array
    {
        foreach ($context as &$item) {
            if (!is_array($item) || (($item['type'] ?? '') !== 'exchange_fields' && ($item['id'] ?? '') !== '__exchange_fields')) {
                continue;
            }
            $item['id'] = '__exchange_fields';
            $item['type'] = 'exchange_fields';
            $item['fields'] = is_array($item['fields'] ?? null) ? $item['fields'] : [];
            $item['fields'][$field] = $value;
            unset($item);
            return $context;
        }
        unset($item);
        $context[] = ['id' => '__exchange_fields', 'type' => 'exchange_fields', 'fields' => [$field => $value]];
        return $context;
    }

    /** @return array<int|string,mixed> */
    private function decode(string $json): array
    {
        $decoded = json_decode($json, true);
        return is_array($decoded) ? $decoded : [];
    }

    /** @return array<int,mixed> */
    private function listValue(mixed $value): array
    {
        if (is_array($value)) {
            return array_values($value);
        }
        $text = trim((string)$value);
        if ($text === '') {
            return [];
        }
        $decoded = json_decode($text, true);
        if (is_array($decoded)) {
            return array_values($decoded);
        }
        return array_values(array_filter(array_map('trim', preg_split('/\r?\n/', $text) ?: [])));
    }

    /** @param array<string,mixed> $node @return array<string,mixed>|null */
    private function findLeaf(array $node, string $path): ?array
    {
        if (($node['kind'] ?? '') === 'field' && (string)($node['path'] ?? '') === $path) {
            return $node;
        }
        foreach ((array)($node['children'] ?? []) as $child) {
            if (!is_array($child)) {
                continue;
            }
            $found = $this->findLeaf($child, $path);
            if ($found !== null) {
                return $found;
            }
        }
        return null;
    }
}
