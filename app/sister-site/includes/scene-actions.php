<?php
declare(strict_types=1);

function sister_scene_status(string $status): string
{
    $allowed = ['active', 'experimental', 'deprecated', 'locked'];
    return in_array($status, $allowed, true) ? $status : 'active';
}

function sister_scene_update_status(int $sceneId, string $status, string $sourceLabel = 'sister-scene-setup'): array
{
    Repository::ensureRevisionTables();

    $scene = Repository::findScene($sceneId);
    if (!$scene) {
        throw new RuntimeException('Scene not found.');
    }

    $normalizedStatus = sister_scene_status($status);
    $before = Repository::snapshotRecord('scenes', $sceneId);
    $stmt = db()->prepare('UPDATE scenes SET status = ? WHERE id = ?');
    $stmt->execute([$normalizedStatus, $sceneId]);
    Repository::logRevision('scenes', $sceneId, 'update', $before, Repository::snapshotRecord('scenes', $sceneId), 'web-ui', $sourceLabel);

    return Repository::findScene($sceneId) ?: $scene;
}

function sister_scene_unique_slug(string $slug, ?int $sceneId = null): string
{
    $base = $slug !== '' ? $slug : slugify('scene');
    $candidate = $base;
    $suffix = 2;
    while (true) {
        $params = [$candidate];
        $sql = 'SELECT id FROM scenes WHERE slug = ?';
        if ($sceneId !== null && $sceneId > 0) {
            $sql .= ' AND id <> ?';
            $params[] = $sceneId;
        }
        if (!row($sql, $params)) {
            return $candidate;
        }
        $candidate = substr($base, 0, 110) . '-' . $suffix;
        $suffix++;
    }
}

function sister_scene_save(?int $id, array $data): int
{
    Repository::ensureRevisionTables();
    Repository::ensureSceneOrderColumn();

    $sceneId = $id !== null && $id > 0 ? $id : 0;
    $before = $sceneId > 0 ? Repository::snapshotRecord('scenes', $sceneId) : null;
    if ($sceneId > 0 && !$before) {
        throw new RuntimeException('Scene not found.');
    }

    $title = trim((string)($data['title'] ?? ''));
    if ($title === '') {
        throw new RuntimeException('Scene title is required.');
    }

    $slug = trim((string)($data['slug'] ?? '')) ?: slugify($title);
    $slug = sister_scene_unique_slug($slug, $sceneId > 0 ? $sceneId : null);
    $params = [
        $slug,
        $title,
        ($data['act_number'] ?? '') !== '' ? (int)$data['act_number'] : null,
        ($data['scene_number'] ?? '') !== '' ? (float)$data['scene_number'] : null,
        trim((string)($data['location'] ?? '')),
        trim((string)($data['summary'] ?? '')),
        trim((string)($data['pressure'] ?? '')),
        trim((string)($data['emotional_core'] ?? '')),
        trim((string)($data['public_witnesses'] ?? '')),
        trim((string)($data['evidence_object'] ?? '')),
        trim((string)($data['deadline'] ?? '')),
        trim((string)($data['exit_state'] ?? '')),
        trim((string)($data['song_trigger'] ?? '')),
        sister_scene_status((string)($data['status'] ?? 'active')),
    ];

    if ($sceneId > 0) {
        execute_sql(
            'UPDATE scenes SET slug=?, title=?, act_number=?, scene_number=?, location=?, summary=?, pressure=?, emotional_core=?, public_witnesses=?, evidence_object=?, deadline=?, exit_state=?, song_trigger=?, status=? WHERE id=?',
            array_merge($params, [$sceneId])
        );
    } else {
        $sortOrder = Repository::nextSceneSortOrder();
        execute_sql(
            'INSERT INTO scenes (slug, title, sort_order, act_number, scene_number, location, summary, pressure, emotional_core, public_witnesses, evidence_object, deadline, exit_state, song_trigger, status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
            array_merge([$slug, $title, $sortOrder], array_slice($params, 2))
        );
        $sceneId = (int)db()->lastInsertId();
    }

    Repository::logRevision('scenes', $sceneId, $before ? 'update' : 'create', $before, Repository::snapshotRecord('scenes', $sceneId), 'web-ui', 'sister-scene-setup');
    return $sceneId;
}

function sister_scene_save_recipe(int $sceneId, ?int $recipeId): ?int
{
    Repository::ensureExchangeTables();
    Repository::ensureRevisionTables();

    $scene = Repository::findScene($sceneId);
    if (!$scene) {
        throw new RuntimeException('Scene is required.');
    }
    if ($recipeId !== null && $recipeId > 0 && !Repository::findRecipeBySlugOrId($recipeId)) {
        throw new RuntimeException('Selected scene recipe not found.');
    }

    $currentPlan = Repository::currentExchangePlan($sceneId);
    if (!$currentPlan && ($recipeId === null || $recipeId <= 0)) {
        return null;
    }

    if ($currentPlan) {
        $planId = (int)$currentPlan['id'];
        $before = Repository::snapshotRecord('scene_exchange_plans', $planId);
        execute_sql('UPDATE scene_exchange_plans SET parent_scene_recipe_id = ?, is_current = 1 WHERE id = ?', [$recipeId, $planId]);
        execute_sql('UPDATE scene_exchange_plans SET is_current = 0 WHERE scene_id = ? AND id <> ?', [$sceneId, $planId]);
        Repository::logRevision('scene_exchange_plans', $planId, 'update', $before, Repository::snapshotRecord('scene_exchange_plans', $planId), 'web-ui', 'sister-scene-setup');
        return $planId;
    }

    execute_sql(
        'INSERT INTO scene_exchange_plans (scene_id, parent_scene_recipe_id, label, notes, status, is_current, created_by, source_prompt) VALUES (?, ?, ?, ?, "active", 1, "web-ui", ?)',
        [
            $sceneId,
            $recipeId,
            (string)$scene['title'] . ' exchange plan',
            'Created from the sister-site scene setup page to store the selected scene recipe.',
            'sister-scene-setup',
        ]
    );
    $planId = (int)db()->lastInsertId();
    Repository::logRevision('scene_exchange_plans', $planId, 'create', null, Repository::snapshotRecord('scene_exchange_plans', $planId), 'web-ui', 'sister-scene-setup');
    return $planId;
}

function sister_scene_remove_character(int $sceneId, int $characterId): void
{
    Repository::ensureRevisionTables();

    $existing = row('SELECT id FROM scene_characters WHERE scene_id = ? AND character_id = ?', [$sceneId, $characterId]);
    if (!$existing) {
        return;
    }

    $sceneCharacterId = (int)$existing['id'];
    $before = Repository::snapshotRecord('scene_characters', $sceneCharacterId);
    execute_sql('DELETE FROM scene_characters WHERE id = ?', [$sceneCharacterId]);
    Repository::logRevision('scene_characters', $sceneCharacterId, 'delete', $before, null, 'web-ui', 'sister-scene-setup');
}

function sister_scene_table_exists(string $table): bool
{
    static $cache = [];
    if (array_key_exists($table, $cache)) {
        return $cache[$table];
    }

    $stmt = db()->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?');
    $stmt->execute([$table]);
    $cache[$table] = (int)$stmt->fetchColumn() > 0;
    return $cache[$table];
}

function sister_scene_execute_if_table_exists(string $table, string $sql, array $params): void
{
    if (!sister_scene_table_exists($table)) {
        return;
    }

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
}

function sister_scene_execute_if_tables_exist(array $tables, string $sql, array $params): void
{
    foreach ($tables as $table) {
        if (!sister_scene_table_exists((string)$table)) {
            return;
        }
    }

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
}

function sister_scene_delete(int $sceneId): array
{
    Repository::ensureRevisionTables();
    Repository::ensureExchangeTables();

    $scene = Repository::findScene($sceneId);
    if (!$scene) {
        throw new RuntimeException('Scene not found.');
    }

    $before = Repository::snapshotRecord('scenes', $sceneId);
    $fallback = row('SELECT id FROM scenes WHERE id <> ? ORDER BY sort_order ASC, id ASC LIMIT 1', [$sceneId]);
    $fallbackSceneId = $fallback ? (int)$fallback['id'] : 0;
    $wasActiveScene = Repository::getCurrentSceneId() === $sceneId;

    $pdo = db();
    $batchId = Repository::createChangeBatch('Sister-site scene deletion', 'web-ui', 'sister-scene-setup', 'Deleted a scene from the sister-site scene setup page.');
    try {
        $pdo->beginTransaction();

        sister_scene_execute_if_table_exists('story_generations', 'UPDATE story_generations SET scene_id = NULL WHERE scene_id = ?', [$sceneId]);
        sister_scene_execute_if_table_exists('story_brainstorm_sessions', 'UPDATE story_brainstorm_sessions SET scene_id = NULL WHERE scene_id = ?', [$sceneId]);
        sister_scene_execute_if_table_exists('canon_items', 'UPDATE canon_items SET scene_id = NULL WHERE scene_id = ?', [$sceneId]);
        sister_scene_execute_if_table_exists('context_items', 'UPDATE context_items SET scene_id = NULL WHERE scene_id = ?', [$sceneId]);
        sister_scene_execute_if_table_exists('scene_story_cards', 'UPDATE scene_story_cards SET reprise_of_scene_id = NULL WHERE reprise_of_scene_id = ?', [$sceneId]);

        sister_scene_execute_if_tables_exist(['scene_exchanges', 'exchange_dialogue_line_alternates'], 'DELETE FROM exchange_dialogue_line_alternates WHERE exchange_id IN (SELECT id FROM scene_exchanges WHERE scene_id = ?)', [$sceneId]);
        sister_scene_execute_if_tables_exist(['scene_exchanges', 'exchange_variables'], 'DELETE FROM exchange_variables WHERE exchange_id IN (SELECT id FROM scene_exchanges WHERE scene_id = ?)', [$sceneId]);
        sister_scene_execute_if_table_exists('exchange_dialogue_line_keys', 'DELETE FROM exchange_dialogue_line_keys WHERE scene_id = ?', [$sceneId]);
        sister_scene_execute_if_table_exists('exchange_dialogue_lines', 'DELETE FROM exchange_dialogue_lines WHERE scene_id = ?', [$sceneId]);
        sister_scene_execute_if_table_exists('exchange_dialogue_versions', 'DELETE FROM exchange_dialogue_versions WHERE scene_id = ?', [$sceneId]);
        sister_scene_execute_if_tables_exist(['scene_exchanges', 'scene_exchange_recipes'], 'DELETE FROM scene_exchange_recipes WHERE exchange_id IN (SELECT id FROM scene_exchanges WHERE scene_id = ?)', [$sceneId]);
        sister_scene_execute_if_table_exists('scene_exchanges', 'DELETE FROM scene_exchanges WHERE scene_id = ?', [$sceneId]);
        sister_scene_execute_if_table_exists('scene_exchange_plans', 'DELETE FROM scene_exchange_plans WHERE scene_id = ?', [$sceneId]);

        sister_scene_execute_if_table_exists('dialogue_lines', 'DELETE FROM dialogue_lines WHERE scene_id = ?', [$sceneId]);
        sister_scene_execute_if_table_exists('dialogue_versions', 'DELETE FROM dialogue_versions WHERE scene_id = ?', [$sceneId]);
        sister_scene_execute_if_table_exists('recipe_previews', 'DELETE FROM recipe_previews WHERE scene_id = ?', [$sceneId]);
        sister_scene_execute_if_table_exists('scene_characters', 'DELETE FROM scene_characters WHERE scene_id = ?', [$sceneId]);
        sister_scene_execute_if_table_exists('scene_story_cards', 'DELETE FROM scene_story_cards WHERE scene_id = ?', [$sceneId]);
        sister_scene_execute_if_table_exists('scene_order_items', 'DELETE FROM scene_order_items WHERE scene_id = ?', [$sceneId]);

        if ($wasActiveScene) {
            set_setting('active_scene_id', $fallbackSceneId > 0 ? (string)$fallbackSceneId : null);
        }

        $stmt = $pdo->prepare('DELETE FROM scenes WHERE id = ?');
        $stmt->execute([$sceneId]);
        Repository::logRevision('scenes', $sceneId, 'delete', $before, null, 'web-ui', 'sister-scene-setup', $batchId, 'Deleted scene and dependent scene records.');

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    return [
        'scene' => $scene,
        'fallback_scene_id' => $fallbackSceneId,
        'was_active_scene' => $wasActiveScene,
    ];
}

function sister_scene_save_characters(int $sceneId, array $rows): void
{
    Repository::ensureRevisionTables();

    if (!Repository::findScene($sceneId)) {
        throw new RuntimeException('Scene is required.');
    }

    $existingRows = rows('SELECT id, character_id FROM scene_characters WHERE scene_id = ?', [$sceneId]);
    $existingByCharacterId = [];
    foreach ($existingRows as $existingRow) {
        $existingByCharacterId[(int)$existingRow['character_id']] = (int)$existingRow['id'];
    }

    $seenCharacterIds = [];
    $keptCharacterIds = [];
    foreach ($rows as $rowData) {
        if (!is_array($rowData)) {
            continue;
        }
        $characterId = (int)($rowData['character_id'] ?? 0);
        if ($characterId <= 0) {
            continue;
        }
        if (isset($seenCharacterIds[$characterId])) {
            throw new RuntimeException('Each character can only be assigned to a scene once.');
        }
        if (!row('SELECT id FROM characters WHERE id = ?', [$characterId])) {
            throw new RuntimeException('One selected character no longer exists.');
        }
        $seenCharacterIds[$characterId] = true;
        $keptCharacterIds[$characterId] = true;

        $sceneCharacterId = $existingByCharacterId[$characterId] ?? 0;
        $before = $sceneCharacterId > 0 ? Repository::snapshotRecord('scene_characters', $sceneCharacterId) : null;
        execute_sql(
            'INSERT INTO scene_characters (scene_id, character_id, role_label, scene_want, tactic, leverage_notes, risk_notes, current_state) VALUES (?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE role_label=VALUES(role_label), scene_want=VALUES(scene_want), tactic=VALUES(tactic), leverage_notes=VALUES(leverage_notes), risk_notes=VALUES(risk_notes), current_state=VALUES(current_state)',
            [
                $sceneId,
                $characterId,
                trim((string)($rowData['role_label'] ?? '')),
                trim((string)($rowData['scene_want'] ?? '')),
                trim((string)($rowData['tactic'] ?? '')),
                trim((string)($rowData['leverage_notes'] ?? '')),
                trim((string)($rowData['risk_notes'] ?? '')),
                trim((string)($rowData['current_state'] ?? '')),
            ]
        );
        if ($sceneCharacterId <= 0) {
            $created = row('SELECT id FROM scene_characters WHERE scene_id = ? AND character_id = ?', [$sceneId, $characterId]);
            $sceneCharacterId = $created ? (int)$created['id'] : 0;
        }
        if ($sceneCharacterId > 0) {
            Repository::logRevision('scene_characters', $sceneCharacterId, $before ? 'update' : 'create', $before, Repository::snapshotRecord('scene_characters', $sceneCharacterId), 'web-ui', 'sister-scene-setup');
        }
    }

    foreach ($existingByCharacterId as $characterId => $_sceneCharacterId) {
        if (!isset($keptCharacterIds[$characterId])) {
            sister_scene_remove_character($sceneId, $characterId);
        }
    }
}
