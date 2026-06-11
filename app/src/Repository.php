<?php
declare(strict_types=1);

final class Repository
{
    private const DEFAULT_CONTEXT_ITEM_TYPES = [
        'note',
        'pressure_debt',
        'callback',
        'song_trigger',
        'banned_pattern',
        'motif',
        'relationship',
        'timeline_event',
        'image_reference',
        'design_note',
        'world_rule',
    ];

    private const REVISION_COLUMNS = [
        'characters' => ['slug', 'name', 'archetype', 'core_identity', 'current_want', 'current_fear', 'current_state', 'arc_notes', 'voice_notes', 'do_not_write', 'status'],
        'scenes' => ['slug', 'title', 'act_number', 'scene_number', 'location', 'summary', 'pressure', 'emotional_core', 'public_witnesses', 'evidence_object', 'deadline', 'exit_state', 'song_trigger', 'active_rule_set_id', 'status'],
        'scene_characters' => ['scene_id', 'character_id', 'role_label', 'scene_want', 'tactic', 'leverage_notes', 'risk_notes', 'current_state'],
        'recipes' => ['slug', 'title', 'category', 'summary', 'abstract_beats_json', 'pressure_type', 'fit_notes', 'risk_notes', 'is_active'],
        'rule_sets' => ['slug', 'title', 'rules_text', 'status', 'is_active'],
        'canon_items' => ['entity_type', 'entity_id', 'entity_name', 'item_key', 'item_value', 'status', 'scene_id', 'source_label', 'priority'],
        'context_items' => ['item_type', 'title', 'body', 'status', 'tags', 'scene_id', 'character_id', 'source_label'],
        'recipe_previews' => ['scene_id', 'recipe_id', 'recipe_slug', 'label', 'fit_label', 'fit_score', 'tailored_beats', 'pressure_path', 'sample_exchange', 'best_use', 'risk_notes', 'song_potential', 'created_by'],
    ];

    public static function ensureRevisionTables(): void
    {
        static $ensured = false;
        if ($ensured) {
            return;
        }
        execute_sql(
            'CREATE TABLE IF NOT EXISTS change_batches (
                id INT AUTO_INCREMENT PRIMARY KEY,
                label VARCHAR(190) NOT NULL,
                created_by VARCHAR(80) NOT NULL DEFAULT "user",
                source_label VARCHAR(190) NULL,
                notes LONGTEXT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_change_batches_created (created_at),
                INDEX idx_change_batches_actor (created_by)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        execute_sql(
            'CREATE TABLE IF NOT EXISTS record_revisions (
                id INT AUTO_INCREMENT PRIMARY KEY,
                batch_id INT NULL,
                entity_table VARCHAR(80) NOT NULL,
                entity_id INT NOT NULL,
                entity_label VARCHAR(190) NULL,
                action VARCHAR(40) NOT NULL DEFAULT "update",
                old_snapshot LONGTEXT NULL,
                new_snapshot LONGTEXT NULL,
                created_by VARCHAR(80) NOT NULL DEFAULT "user",
                source_label VARCHAR(190) NULL,
                notes LONGTEXT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_record_revisions_entity (entity_table, entity_id, created_at),
                INDEX idx_record_revisions_created (created_at),
                INDEX idx_record_revisions_batch (batch_id),
                CONSTRAINT fk_record_revisions_batch FOREIGN KEY (batch_id) REFERENCES change_batches(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        $ensured = true;
    }

    public static function createChangeBatch(string $label, string $createdBy = 'user', ?string $sourceLabel = null, ?string $notes = null): int
    {
        self::ensureRevisionTables();
        $stmt = db()->prepare('INSERT INTO change_batches (label, created_by, source_label, notes) VALUES (?, ?, ?, ?)');
        $stmt->execute([$label, $createdBy, $sourceLabel, $notes]);
        return (int)db()->lastInsertId();
    }

    public static function snapshotRecord(string $table, int $id): ?array
    {
        self::assertRevisionTable($table);
        $record = row('SELECT * FROM ' . $table . ' WHERE id = ?', [$id]);
        return $record ? self::restorableSnapshot($table, $record) : null;
    }

    public static function logRevision(string $table, int $id, string $action, ?array $oldSnapshot, ?array $newSnapshot, string $createdBy = 'user', ?string $sourceLabel = null, ?int $batchId = null, ?string $notes = null): ?int
    {
        self::ensureRevisionTables();
        self::assertRevisionTable($table);
        $oldSnapshot = $oldSnapshot ? self::restorableSnapshot($table, $oldSnapshot) : null;
        $newSnapshot = $newSnapshot ? self::restorableSnapshot($table, $newSnapshot) : null;
        if ($oldSnapshot !== null && $newSnapshot !== null && self::canonicalJson($oldSnapshot) === self::canonicalJson($newSnapshot)) {
            return null;
        }
        $label = self::revisionLabel($table, $newSnapshot ?: $oldSnapshot);
        $stmt = db()->prepare(
            'INSERT INTO record_revisions (batch_id, entity_table, entity_id, entity_label, action, old_snapshot, new_snapshot, created_by, source_label, notes)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $batchId,
            $table,
            $id,
            $label,
            $action,
            $oldSnapshot !== null ? self::canonicalJson($oldSnapshot) : null,
            $newSnapshot !== null ? self::canonicalJson($newSnapshot) : null,
            $createdBy,
            $sourceLabel,
            $notes,
        ]);
        return (int)db()->lastInsertId();
    }

    public static function recentRecordRevisions(int $limit = 80): array
    {
        self::ensureRevisionTables();
        return rows(
            'SELECT rr.*, cb.label AS batch_label
             FROM record_revisions rr
             LEFT JOIN change_batches cb ON cb.id = rr.batch_id
             ORDER BY rr.created_at DESC, rr.id DESC
             LIMIT ' . (int)$limit
        );
    }

    public static function getRecordRevision(int $revisionId): ?array
    {
        self::ensureRevisionTables();
        return row('SELECT * FROM record_revisions WHERE id = ?', [$revisionId]);
    }

    public static function restoreRevision(int $revisionId, string $createdBy = 'web-ui', ?string $notes = null): int
    {
        $revision = self::getRecordRevision($revisionId);
        if (!$revision) {
            throw new RuntimeException('Revision not found.');
        }
        $table = (string)$revision['entity_table'];
        self::assertRevisionTable($table);
        $snapshot = json_decode((string)$revision['new_snapshot'], true);
        if (!is_array($snapshot) || !$snapshot) {
            throw new RuntimeException('This revision does not have a restorable snapshot.');
        }
        $id = (int)$revision['entity_id'];
        $before = self::snapshotRecord($table, $id);
        $columns = self::REVISION_COLUMNS[$table];
        $values = [];
        foreach ($columns as $column) {
            $values[$column] = $snapshot[$column] ?? null;
        }
        $batchId = self::createChangeBatch('Restored ' . self::revisionLabel($table, $snapshot), $createdBy, 'restore', $notes);
        $deactivatedRules = [];
        if ($table === 'rule_sets' && !empty($values['is_active'])) {
            foreach (rows('SELECT id FROM rule_sets WHERE is_active = 1 AND id <> ?', [$id]) as $rule) {
                $ruleId = (int)$rule['id'];
                $deactivatedRules[$ruleId] = self::snapshotRecord('rule_sets', $ruleId);
            }
            execute_sql('UPDATE rule_sets SET is_active = 0 WHERE id <> ?', [$id]);
        }

        if ($before) {
            $set = implode(', ', array_map(fn($column) => $column . ' = ?', array_keys($values)));
            execute_sql('UPDATE ' . $table . ' SET ' . $set . ' WHERE id = ?', array_merge(array_values($values), [$id]));
        } else {
            $insertColumns = array_merge(['id'], array_keys($values));
            $placeholders = implode(', ', array_fill(0, count($insertColumns), '?'));
            execute_sql('INSERT INTO ' . $table . ' (' . implode(', ', $insertColumns) . ') VALUES (' . $placeholders . ')', array_merge([$id], array_values($values)));
        }

        foreach ($deactivatedRules as $ruleId => $ruleBefore) {
            self::logRevision('rule_sets', $ruleId, 'update', $ruleBefore, self::snapshotRecord('rule_sets', $ruleId), $createdBy, 'restore', $batchId, 'Made inactive by restored active rule set.');
        }
        $after = self::snapshotRecord($table, $id);
        self::logRevision($table, $id, 'restore', $before, $after, $createdBy, 'restore', $batchId, 'Restored from revision #' . $revisionId);
        return $id;
    }

    public static function getAllScenes(): array
    {
        return rows('SELECT * FROM scenes ORDER BY COALESCE(act_number, 99), COALESCE(scene_number, 999), title');
    }

    public static function getAllCharacters(): array
    {
        return rows('SELECT * FROM characters ORDER BY name');
    }

    public static function getAllRecipes(bool $activeOnly = true): array
    {
        $sql = 'SELECT * FROM recipes ' . ($activeOnly ? 'WHERE is_active = 1 ' : '') . 'ORDER BY title';
        return rows($sql);
    }

    public static function getActiveRuleSet(): ?array
    {
        return row('SELECT * FROM rule_sets WHERE is_active = 1 AND status IN ("active", "locked") ORDER BY id DESC LIMIT 1');
    }

    public static function getRuleSets(): array
    {
        return rows('SELECT * FROM rule_sets ORDER BY is_active DESC, created_at DESC');
    }

    public static function getCurrentSceneId(): ?int
    {
        $id = setting('active_scene_id');
        return $id ? (int)$id : null;
    }

    public static function setCurrentSceneId(int $sceneId): void
    {
        set_setting('active_scene_id', (string)$sceneId);
    }

    public static function findScene(int $sceneId): ?array
    {
        return row('SELECT * FROM scenes WHERE id = ?', [$sceneId]);
    }

    public static function findRecipeBySlugOrId(string|int|null $recipe): ?array
    {
        if ($recipe === null || $recipe === '') {
            return null;
        }
        if (is_numeric((string)$recipe)) {
            return row('SELECT * FROM recipes WHERE id = ?', [(int)$recipe]);
        }
        return row('SELECT * FROM recipes WHERE slug = ?', [(string)$recipe]);
    }

    public static function sceneCharacters(int $sceneId): array
    {
        return rows(
            'SELECT c.*, sc.role_label, sc.scene_want, sc.tactic, sc.leverage_notes, sc.risk_notes, sc.current_state AS scene_current_state
             FROM scene_characters sc
             JOIN characters c ON c.id = sc.character_id
             WHERE sc.scene_id = ?
             ORDER BY sc.id',
            [$sceneId]
        );
    }

    public static function latestDialogueLines(int $sceneId, int $limit = 40): array
    {
        $version = row('SELECT * FROM dialogue_versions WHERE scene_id = ? ORDER BY is_current DESC, created_at DESC, id DESC LIMIT 1', [$sceneId]);
        if (!$version) {
            return [];
        }
        $lines = rows('SELECT * FROM dialogue_lines WHERE dialogue_version_id = ? ORDER BY line_order ASC LIMIT ' . (int)$limit, [(int)$version['id']]);
        return [
            'version' => $version,
            'lines' => $lines,
        ];
    }

    public static function recentDialogueVersions(int $limit = 20): array
    {
        return rows(
            'SELECT dv.*, s.title AS scene_title, r.title AS recipe_title
             FROM dialogue_versions dv
             JOIN scenes s ON s.id = dv.scene_id
             LEFT JOIN recipes r ON r.id = dv.recipe_id
             ORDER BY dv.created_at DESC
             LIMIT ' . (int)$limit
        );
    }

    public static function getVersionWithLines(int $versionId): ?array
    {
        $version = row(
            'SELECT dv.*, s.title AS scene_title, r.title AS recipe_title
             FROM dialogue_versions dv
             JOIN scenes s ON s.id = dv.scene_id
             LEFT JOIN recipes r ON r.id = dv.recipe_id
             WHERE dv.id = ?',
            [$versionId]
        );
        if (!$version) {
            return null;
        }
        $version['lines'] = rows('SELECT * FROM dialogue_lines WHERE dialogue_version_id = ? ORDER BY line_order ASC', [$versionId]);
        return $version;
    }

    public static function contextItems(?int $sceneId = null, ?int $characterId = null, int $limit = 30): array
    {
        $params = [];
        $where = ['status IN ("active", "locked", "scene_specific", "arc_future", "experimental")'];
        if ($sceneId !== null) {
            $where[] = '(scene_id IS NULL OR scene_id = ?)';
            $params[] = $sceneId;
        }
        if ($characterId !== null) {
            $where[] = '(character_id IS NULL OR character_id = ?)';
            $params[] = $characterId;
        }
        return rows(
            'SELECT * FROM context_items WHERE ' . implode(' AND ', $where) . ' ORDER BY FIELD(status,"locked","active","scene_specific","arc_future","experimental"), updated_at DESC LIMIT ' . (int)$limit,
            $params
        );
    }

    public static function allContextItems(int $limit = 100): array
    {
        return rows('SELECT ci.*, s.title AS scene_title, c.name AS character_name FROM context_items ci LEFT JOIN scenes s ON s.id = ci.scene_id LEFT JOIN characters c ON c.id = ci.character_id ORDER BY ci.updated_at DESC LIMIT ' . (int)$limit);
    }

    public static function contextItemTypes(): array
    {
        $types = self::DEFAULT_CONTEXT_ITEM_TYPES;
        foreach (rows('SELECT DISTINCT item_type FROM context_items WHERE item_type IS NOT NULL AND item_type <> "" ORDER BY item_type') as $row) {
            $type = trim((string)$row['item_type']);
            if ($type !== '' && !in_array($type, $types, true)) {
                $types[] = $type;
            }
        }
        return $types;
    }

    public static function canonItems(?int $sceneId = null, array $characterNames = [], int $limit = 40): array
    {
        $params = [];
        $parts = ['status IN ("active", "locked", "scene_specific", "arc_future", "deprecated", "experimental", "contradiction")'];
        if ($sceneId !== null) {
            $parts[] = '(scene_id IS NULL OR scene_id = ?)';
            $params[] = $sceneId;
        }
        if ($characterNames) {
            $placeholders = implode(',', array_fill(0, count($characterNames), '?'));
            $parts[] = '(entity_name IS NULL OR entity_name IN (' . $placeholders . '))';
            $params = array_merge($params, $characterNames);
        }
        return rows(
            'SELECT * FROM canon_items WHERE ' . implode(' AND ', $parts) . ' ORDER BY FIELD(status,"locked","active","scene_specific","arc_future","experimental","deprecated","contradiction"), priority ASC, updated_at DESC LIMIT ' . (int)$limit,
            $params
        );
    }

    public static function recipePreviews(int $sceneId, int $limit = 30): array
    {
        return rows(
            'SELECT rp.*, r.title AS recipe_title
             FROM recipe_previews rp
             LEFT JOIN recipes r ON r.id = rp.recipe_id
             WHERE rp.scene_id = ?
             ORDER BY rp.created_at DESC
             LIMIT ' . (int)$limit,
            [$sceneId]
        );
    }

    public static function buildWritingPacket(int $sceneId, string $mode = 'thin'): array
    {
        $mode = in_array($mode, ['thin', 'normal', 'deep'], true) ? $mode : 'thin';
        $scene = self::findScene($sceneId);
        if (!$scene) {
            json_response(['ok' => false, 'error' => 'Scene not found', 'scene_id' => $sceneId], 404);
        }

        $budgetRaw = setting('context_budget_' . $mode);
        $budget = json_decode((string)$budgetRaw, true);
        if (!is_array($budget)) {
            $budget = ['rules' => 6, 'canon' => 8, 'context' => 4, 'dialogue_lines' => 16, 'recipes' => 0];
        }

        $sceneCharacters = self::sceneCharacters($sceneId);
        $characterNames = array_values(array_map(fn($c) => $c['name'], $sceneCharacters));
        $characterPackets = [];
        foreach ($sceneCharacters as $character) {
            $characterPackets[$character['name']] = [
                'id' => (int)$character['id'],
                'slug' => $character['slug'],
                'role' => $character['role_label'],
                'core_identity' => compact_text($character['core_identity'], $mode === 'deep' ? 1400 : 450),
                'scene_want' => compact_text($character['scene_want'] ?: $character['current_want'], 350),
                'tactic' => compact_text($character['tactic'], 300),
                'current_state' => compact_text($character['scene_current_state'] ?: $character['current_state'], 350),
                'fear_or_risk' => compact_text($character['risk_notes'] ?: $character['current_fear'], 350),
                'voice_notes' => compact_text($character['voice_notes'], 350),
                'do_not_write' => compact_text($character['do_not_write'], 400),
                'status' => $character['status'],
            ];
        }

        $activeRule = self::getActiveRuleSet();
        $rulesText = $activeRule ? preg_split('/\r?\n|(?<=\.)\s+/', (string)$activeRule['rules_text']) : [];
        $rules = [];
        foreach ($rulesText ?: [] as $rule) {
            $rule = trim((string)$rule);
            if ($rule !== '') {
                $rules[] = $rule;
            }
            if (count($rules) >= (int)($budget['rules'] ?? 6)) {
                break;
            }
        }

        $canon = self::canonItems($sceneId, $characterNames, (int)($budget['canon'] ?? 8));
        $canonPacket = array_map(fn($item) => [
            'entity_type' => $item['entity_type'],
            'entity_name' => $item['entity_name'],
            'key' => $item['item_key'],
            'value' => compact_text($item['item_value'], 700),
            'status' => $item['status'],
            'priority' => (int)$item['priority'],
        ], $canon);

        $contextItems = self::contextItems($sceneId, null, (int)($budget['context'] ?? 4));
        $contextPacket = array_map(fn($item) => [
            'type' => $item['item_type'],
            'title' => $item['title'],
            'body' => compact_text($item['body'], 650),
            'status' => $item['status'],
            'tags' => $item['tags'],
        ], $contextItems);

        $dialogue = self::latestDialogueLines($sceneId, (int)($budget['dialogue_lines'] ?? 16));
        $dialoguePacket = null;
        if ($dialogue) {
            $dialoguePacket = [
                'version' => [
                    'id' => (int)$dialogue['version']['id'],
                    'label' => $dialogue['version']['label'],
                    'created_at' => $dialogue['version']['created_at'],
                    'is_current' => (bool)$dialogue['version']['is_current'],
                ],
                'lines' => array_map(fn($line) => [
                    'id' => (int)$line['id'],
                    'order' => (int)$line['line_order'],
                    'speaker' => $line['speaker'],
                    'line' => $line['body'],
                    'stage_direction' => $line['stage_direction'],
                    'locked' => (bool)$line['is_locked'],
                    'beat' => $line['beat_label'],
                ], $dialogue['lines']),
            ];
        }

        $recipes = [];
        if (($budget['recipes'] ?? 0) > 0) {
            $recipeRows = self::getAllRecipes(true);
            foreach (array_slice($recipeRows, 0, (int)$budget['recipes']) as $recipe) {
                $recipes[] = [
                    'id' => (int)$recipe['id'],
                    'slug' => $recipe['slug'],
                    'title' => $recipe['title'],
                    'category' => $recipe['category'],
                    'summary' => compact_text($recipe['summary'], 350),
                    'abstract_beats' => json_decode((string)$recipe['abstract_beats_json'], true) ?: [],
                    'risk' => compact_text($recipe['risk_notes'], 250),
                ];
            }
        }

        $packet = [
            'ok' => true,
            'packet_type' => 'writing_packet',
            'mode' => $mode,
            'generated_at' => gmdate('c'),
            'project' => [
                'name' => setting('site_name', 'NBB Dialogue Studio'),
                'base_url' => setting('base_url', ''),
            ],
            'scene' => [
                'id' => (int)$scene['id'],
                'slug' => $scene['slug'],
                'title' => $scene['title'],
                'act_number' => $scene['act_number'] !== null ? (int)$scene['act_number'] : null,
                'scene_number' => $scene['scene_number'],
                'location' => $scene['location'],
                'summary' => compact_text($scene['summary'], $mode === 'deep' ? 1200 : 500),
                'pressure' => compact_text($scene['pressure'], 600),
                'emotional_core' => compact_text($scene['emotional_core'], 500),
                'public_witnesses' => compact_text($scene['public_witnesses'], 400),
                'evidence_object' => $scene['evidence_object'],
                'deadline' => $scene['deadline'],
                'exit_state' => compact_text($scene['exit_state'], 450),
                'song_trigger' => compact_text($scene['song_trigger'], 450),
                'status' => $scene['status'],
            ],
            'active_rule_set' => $activeRule ? [
                'id' => (int)$activeRule['id'],
                'slug' => $activeRule['slug'],
                'title' => $activeRule['title'],
                'rules' => $rules,
            ] : null,
            'characters' => $characterPackets,
            'canon' => $canonPacket,
            'context' => $contextPacket,
            'current_dialogue' => $dialoguePacket,
            'recipes' => $recipes,
            'action_policy_hint' => 'Generate in chat first. Save only when the user asks to save/canonise/lock. For recipe previews, tailor each recipe to this scene, not abstract A/B placeholders.',
        ];

        if ($mode === 'deep') {
            $packet['saved_recipe_previews'] = self::recipePreviews($sceneId, 20);
        }

        return $packet;
    }

    public static function parseDialogueText(string $text): array
    {
        $lines = preg_split('/\r?\n/', trim($text)) ?: [];
        $parsed = [];
        $currentSpeaker = null;
        foreach ($lines as $raw) {
            $line = trim($raw);
            if ($line === '') {
                continue;
            }
            if (preg_match('/^([A-Z][A-Z0-9 .\'\-]{1,60})\s*:\s*(.+)$/u', $line, $m)) {
                $currentSpeaker = trim($m[1]);
                $parsed[] = ['speaker' => ucwords(strtolower($currentSpeaker)), 'line' => trim($m[2])];
                continue;
            }
            if (preg_match('/^([A-Z][A-Z0-9 .\'\-]{1,60})$/u', $line, $m)) {
                $currentSpeaker = trim($m[1]);
                continue;
            }
            if ($currentSpeaker) {
                $parsed[] = ['speaker' => ucwords(strtolower($currentSpeaker)), 'line' => $line];
            } else {
                $parsed[] = ['speaker' => 'Unknown', 'line' => $line];
            }
        }
        return $parsed;
    }

    public static function saveDialogueVersion(int $sceneId, ?int $recipeId, string $label, array $lines, string $createdBy = 'user', ?string $notes = null, bool $makeCurrent = true, ?string $sourcePrompt = null): int
    {
        if ($makeCurrent) {
            execute_sql('UPDATE dialogue_versions SET is_current = 0 WHERE scene_id = ?', [$sceneId]);
        }
        $stmt = db()->prepare('INSERT INTO dialogue_versions (scene_id, recipe_id, label, created_by, notes, source_prompt, is_current) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$sceneId, $recipeId, $label, $createdBy, $notes, $sourcePrompt, $makeCurrent ? 1 : 0]);
        $versionId = (int)db()->lastInsertId();
        $insert = db()->prepare('INSERT INTO dialogue_lines (dialogue_version_id, scene_id, line_order, speaker, body, stage_direction, is_locked, beat_label, pressure_shift, status_shift, evidence_used) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $order = 1;
        foreach ($lines as $line) {
            $speaker = self::normalizeDialogueSpeaker((string)($line['speaker'] ?? 'Unknown'));
            $body = trim((string)($line['line'] ?? $line['body'] ?? ''));
            if ($body === '') {
                continue;
            }
            $insert->execute([
                $versionId,
                $sceneId,
                (int)($line['order'] ?? $order),
                $speaker,
                $body,
                $line['stage_direction'] ?? null,
                !empty($line['locked']) ? 1 : 0,
                $line['beat'] ?? $line['beat_label'] ?? null,
                $line['pressure_shift'] ?? null,
                $line['status_shift'] ?? null,
                $line['evidence_used'] ?? null,
            ]);
            $order++;
        }
        return $versionId;
    }

    private static function normalizeDialogueSpeaker(string $speaker): string
    {
        $speaker = trim($speaker) ?: 'Unknown';
        $normalized = strtolower(preg_replace('/[^a-z0-9]+/i', ' ', $speaker) ?? $speaker);
        $normalized = trim(preg_replace('/\s+/', ' ', $normalized) ?? $normalized);
        if (in_array($normalized, ['stage direction', 'stage directions', 'stage', 'direction', 'directions'], true)) {
            return 'Stage Directions';
        }
        return $speaker;
    }

    public static function saveRecipePreview(int $sceneId, array $preview): int
    {
        $recipeId = null;
        if (!empty($preview['recipe_id']) && is_numeric((string)$preview['recipe_id'])) {
            $recipeId = (int)$preview['recipe_id'];
        } elseif (!empty($preview['recipe_slug'])) {
            $recipe = self::findRecipeBySlugOrId((string)$preview['recipe_slug']);
            $recipeId = $recipe ? (int)$recipe['id'] : null;
        }
        $stmt = db()->prepare('INSERT INTO recipe_previews (scene_id, recipe_id, recipe_slug, label, fit_label, fit_score, tailored_beats, pressure_path, sample_exchange, best_use, risk_notes, song_potential, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            $sceneId,
            $recipeId,
            $preview['recipe_slug'] ?? null,
            (string)($preview['label'] ?? $preview['recipe_title'] ?? 'Recipe preview'),
            (string)($preview['fit_label'] ?? $preview['fit'] ?? 'Medium'),
            isset($preview['fit_score']) ? (int)$preview['fit_score'] : null,
            self::jsonOrText($preview['tailored_beats'] ?? null),
            self::jsonOrText($preview['pressure_path'] ?? null),
            self::jsonOrText($preview['sample_exchange'] ?? null),
            self::jsonOrText($preview['best_use'] ?? null),
            self::jsonOrText($preview['risk'] ?? $preview['risk_notes'] ?? null),
            (string)($preview['song_potential'] ?? ''),
            (string)($preview['created_by'] ?? 'gpt'),
        ]);
        $id = (int)db()->lastInsertId();
        self::logRevision('recipe_previews', $id, 'create', null, self::snapshotRecord('recipe_previews', $id), (string)($preview['created_by'] ?? 'gpt'), 'save-recipe-preview');
        return $id;
    }

    private static function jsonOrText(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        if (is_array($value)) {
            return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        }
        return (string)$value;
    }

    private static function assertRevisionTable(string $table): void
    {
        if (!array_key_exists($table, self::REVISION_COLUMNS)) {
            throw new RuntimeException('Revision history is not enabled for table: ' . $table);
        }
    }

    private static function restorableSnapshot(string $table, array $record): array
    {
        self::assertRevisionTable($table);
        $snapshot = [];
        foreach (self::REVISION_COLUMNS[$table] as $column) {
            $snapshot[$column] = $record[$column] ?? null;
        }
        return $snapshot;
    }

    private static function canonicalJson(array $value): string
    {
        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) ?: '{}';
    }

    private static function revisionLabel(string $table, ?array $snapshot): string
    {
        if (!$snapshot) {
            return $table;
        }
        foreach (['title', 'name', 'label', 'slug', 'item_key'] as $key) {
            if (!empty($snapshot[$key])) {
                return (string)$snapshot[$key];
            }
        }
        if ($table === 'scene_characters') {
            return 'Scene ' . (string)($snapshot['scene_id'] ?? '?') . ' / Character ' . (string)($snapshot['character_id'] ?? '?');
        }
        return $table;
    }
}
