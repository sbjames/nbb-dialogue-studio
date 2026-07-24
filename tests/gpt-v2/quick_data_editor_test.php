<?php
declare(strict_types=1);

require_once __DIR__ . '/test_helpers.php';
require_once repo_root() . '/app/src/bootstrap.php';
require_once repo_root() . '/app/src/Repository.php';
require_once repo_root() . '/app/sister-site/includes/dialogue-generator-lib.php';
require_once repo_root() . '/app/src/DialogueDraftService.php';

use App\AiAssist\Database;
use App\AiAssist\EditableContextTree;

Database::ensureSchema();
Repository::ensureExchangeTables();
dgen_ensure_schema();

function quick_editor_assert(bool $condition, string $message): void
{
    if (!$condition) {
        fwrite(STDERR, "Assertion failed: {$message}\n");
        exit(1);
    }
}

/** @param array<string,mixed> $node @return array<string,mixed>|null */
function quick_editor_leaf(array $node, string $path): ?array
{
    if (($node['kind'] ?? '') === 'field' && ($node['path'] ?? '') === $path) {
        return $node;
    }
    foreach ((array)($node['children'] ?? []) as $child) {
        if (!is_array($child)) {
            continue;
        }
        $found = quick_editor_leaf($child, $path);
        if ($found !== null) {
            return $found;
        }
    }
    return null;
}

$stamp = (string)round(microtime(true) * 1000) . random_int(100, 999);
$sceneId = 0;
$draftId = 0;
$canonItemId = 0;
$createdCanonItemId = 0;
$contextItemId = 0;
$styleTitle = 'Quick writing style ' . $stamp;
$previousActiveRuleIds = array_map('intval', array_column(rows('SELECT id FROM rule_sets WHERE is_active = 1'), 'id'));

try {
    execute_sql('UPDATE rule_sets SET is_active = 0 WHERE is_active = 1');
    execute_sql(
        'INSERT INTO rule_sets (slug, title, rules_text, status, is_active) VALUES (?, ?, ?, "active", 1)',
        ['quick-writing-style-' . $stamp, $styleTitle, 'Original quick writing rules.',]
    );
    $originalRuleSetId = (int)db()->lastInsertId();
    execute_sql(
        "INSERT INTO scenes (slug, title, sort_order, act_number, scene_number, summary, pressure, emotional_core, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active')",
        [
            'quick-data-editor-' . $stamp,
            'Quick Data Scene ' . $stamp,
            Repository::nextSceneSortOrder(),
            4,
            2,
            'Quick data scene summary',
            'Original scene pressure',
            'Original scene core',
        ]
    );
    $sceneId = (int)db()->lastInsertId();
    execute_sql(
        'INSERT INTO canon_items (entity_type, entity_name, item_key, item_value, status, source_label, priority) VALUES (?, ?, ?, ?, "active", ?, ?)',
        ['character', 'Alicia', 'quick_secret_' . $stamp, 'Original canon value', 'quick-editor-test', 3]
    );
    $canonItemId = (int)db()->lastInsertId();
    execute_sql(
        'INSERT INTO context_items (item_type, title, body, status, tags, scene_id, source_label) VALUES (?, ?, ?, "active", ?, ?, ?)',
        ['callback', 'Quick bible note ' . $stamp, 'Original bible body', 'envelope,callback', $sceneId, 'quick-editor-test']
    );
    $contextItemId = (int)db()->lastInsertId();
    $planId = Repository::saveSceneExchangePlan($sceneId, null, 'Quick plan ' . $stamp, [
        [
            'order' => 1,
            'label' => 'Draft-backed exchange',
            'summary' => 'Canonical summary one',
            'pressure' => 'Canonical pressure one',
            'target_line_count' => 7,
        ],
        [
            'order' => 2,
            'label' => 'Saved exchange',
            'summary' => 'Canonical summary two',
            'pressure' => 'Canonical pressure two',
            'target_line_count' => 5,
        ],
    ], 'quick-editor-test', 'Original plan notes', true, null);

    $exchangeOne = row('SELECT * FROM scene_exchanges WHERE plan_id = ? AND exchange_order = 1', [$planId]);
    $exchangeTwo = row('SELECT * FROM scene_exchanges WHERE plan_id = ? AND exchange_order = 2', [$planId]);
    quick_editor_assert((bool)$exchangeOne && (bool)$exchangeTwo, 'Both exchange fixtures exist');
    $exchangeOneId = (int)$exchangeOne['id'];
    $exchangeTwoId = (int)$exchangeTwo['id'];

    $recipeId = Repository::saveExchangeRecipe($exchangeOneId, [
        'label' => 'Quick edit recipe',
        'category' => 'test',
        'relationship' => 'intensifies',
        'use_for' => 'Original recipe use',
        'required_pivot' => 'Original recipe pivot',
        'beats' => ['A presses', 'B resists'],
    ], 'quick-editor-test', true);
    quick_editor_assert($recipeId > 0, 'Recipe fixture exists');

    execute_sql(
        'INSERT INTO dgen_exchange_drafts (draft_key, scene_id, title, recipe_snapshot_json, speaker_map_json, context_snapshot_json, user_instructions, object_context, workflow_status, promoted_exchange_id, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [
            'quick-data-draft-' . $stamp,
            $sceneId,
            'Working exchange title',
            json_encode(['title' => 'Snapshot recipe', 'relationship' => 'complicates'], JSON_THROW_ON_ERROR),
            json_encode(['A' => ['name' => 'Alice', 'voice' => 'Precise']], JSON_THROW_ON_ERROR),
            json_encode([['id' => '__exchange_fields', 'type' => 'exchange_fields', 'fields' => [
                'intent' => 'Win the concession',
                'pressure' => 'Original draft pressure',
                'entry_state' => 'Guarded',
                'exit_state' => 'Exposed',
                'stakes' => 'Trust is at risk',
                'outcome' => 'The secret slips',
            ]]], JSON_THROW_ON_ERROR),
            'Keep it terse.',
            'A marked envelope.',
            'dialogue_ready',
            $exchangeOneId,
            'quick-editor-test',
        ]
    );
    $draftId = (int)db()->lastInsertId();
    $draftService = new DialogueDraftService();
    $beatKey = 'quick_data_beat_' . $stamp;
    $draftService->saveBeats($draftId, [[
        'beat_key' => $beatKey,
        'beat_order' => 1,
        'speaker_slot' => 'A',
        'original_beat' => 'Alice makes the demand.',
        'adapted_beat' => 'Alice places the envelope down.',
        'is_active' => 1,
    ]]);
    $draftService->saveLines($draftId, [[
        'beat_key' => $beatKey,
        'speaker_slot' => 'A',
        'speaker' => 'Alice',
        'text' => 'Open it.',
        'action' => 'She taps the envelope.',
        'locked' => false,
    ]], true, null, 'manual');

    Repository::saveExchangeBeats($exchangeTwoId, [[
        'beat_key' => 'quick_saved_beat_' . $stamp,
        'speaker_slot' => 'B',
        'recipe_beat' => 'B reveals the cost.',
        'adapted_beat' => 'Bob reveals the cost.',
    ]], 'quick-editor-test');
    $savedDialogueVersion = Repository::saveExchangeDialogue($exchangeTwoId, 'Original saved dialogue', [[
        'order' => 1,
        'speaker' => 'Bob',
        'line' => 'There is always a cost.',
        'stage_direction' => 'He closes the ledger.',
    ]], 'quick-editor-test', null, true);

    $editor = new EditableContextTree();
    $tree = $editor->tree($sceneId);
    quick_editor_assert(($tree['stats']['editable_count'] ?? 0) > 20, 'Tree exposes a useful set of editable leaves');
    $scenePressure = quick_editor_leaf((array)$tree['tree'], 'scene.pressure');
    quick_editor_assert(($scenePressure['value'] ?? '') === 'Original scene pressure', 'Tree displays the actual stored scene value');
    quick_editor_assert(!empty($scenePressure['editable']), 'Scene value is editable');
    $styleRules = quick_editor_leaf((array)$tree['tree'], 'scene.writing_style.active_rule_set.rules_text');
    quick_editor_assert(($styleRules['value'] ?? '') === 'Original quick writing rules.', 'Tree displays the active writing style');
    quick_editor_assert(!empty($styleRules['editable']), 'Active writing rules are editable');
    $canonValue = quick_editor_leaf((array)$tree['tree'], 'scene.bible.canon.' . $canonItemId . '.item_value');
    quick_editor_assert(($canonValue['value'] ?? '') === 'Original canon value' && !empty($canonValue['editable']), 'Tree displays editable canon values');
    $bibleBody = quick_editor_leaf((array)$tree['tree'], 'scene.bible.context_items.' . $contextItemId . '.body');
    quick_editor_assert(($bibleBody['value'] ?? '') === 'Original bible body' && !empty($bibleBody['editable']), 'Tree displays editable living-bible notes');
    $parentRecipe = quick_editor_leaf((array)$tree['tree'], 'scene.exchange_plan.parent_scene_recipe_title');
    quick_editor_assert(empty($parentRecipe['editable']), 'Derived parent recipe title stays read-only');

    $editor->save($sceneId, 'scene.writing_style.active_rule_set.rules_text', 'Updated quick writing rules.', 'Original quick writing rules.', null, 'quick-editor-test');
    $activeStyle = Repository::getActiveRuleSet();
    quick_editor_assert((int)($activeStyle['id'] ?? 0) !== $originalRuleSetId, 'Writing style edit creates an additive active version');
    quick_editor_assert(($activeStyle['rules_text'] ?? '') === 'Updated quick writing rules.', 'New writing style version contains the edit');
    quick_editor_assert((int)(row('SELECT is_active FROM rule_sets WHERE id = ?', [$originalRuleSetId])['is_active'] ?? 1) === 0, 'Previous writing style version is preserved as inactive');

    $canonSave = $editor->save($sceneId, 'scene.bible.canon.' . $canonItemId . '.item_value', 'Updated canon value', 'Original canon value', null, 'quick-editor-test');
    quick_editor_assert((string)(row('SELECT item_value FROM canon_items WHERE id = ?', [$canonItemId])['item_value'] ?? '') === 'Updated canon value', 'Canon value persists');
    $editor->save($sceneId, (string)$canonSave['undo']['path'], $canonSave['undo']['value'], (string)$canonSave['undo']['expected_value'], null, 'quick-editor-test');
    quick_editor_assert((string)(row('SELECT item_value FROM canon_items WHERE id = ?', [$canonItemId])['item_value'] ?? '') === 'Original canon value', 'Quick editor save result provides a concurrency-safe undo');
    $createdCanon = $editor->createCanon($sceneId, [
        'scope' => 'current_scene',
        'entity_type' => 'object',
        'entity_name' => 'Quick test envelope',
        'item_key' => 'quick_stack_' . $stamp,
        'item_value' => 'A second saved value',
        'status' => 'active',
        'priority' => 4,
    ], null, 'quick-editor-test');
    $createdCanonItemId = (int)($createdCanon['created']['id'] ?? 0);
    quick_editor_assert($createdCanonItemId > 0, 'Quick editor can add a canon variable with typed metadata');
    $createdCanonRow = row('SELECT * FROM canon_items WHERE id = ?', [$createdCanonItemId]);
    quick_editor_assert((int)($createdCanonRow['scene_id'] ?? 0) === $sceneId && ($createdCanonRow['entity_type'] ?? '') === 'object', 'New canon variable keeps its selected scope and type');
    quick_editor_assert(quick_editor_leaf((array)$createdCanon['tree_result']['tree'], 'scene.bible.canon.' . $createdCanonItemId . '.item_value') !== null, 'New canon variable appears in the editor tree');
    $archivedCanon = $editor->archiveCanon($sceneId, $createdCanonItemId, 'active', null, 'quick-editor-test');
    quick_editor_assert((string)(row('SELECT status FROM canon_items WHERE id = ?', [$createdCanonItemId])['status'] ?? '') === 'deprecated', 'Archive safely deprecates instead of deleting canon');
    quick_editor_assert(!in_array($createdCanonItemId, array_map('intval', array_column(Repository::canonItems($sceneId, [], 200), 'id')), true), 'Archived canon is excluded from normal AI context');
    quick_editor_assert(quick_editor_leaf((array)$archivedCanon['tree_result']['tree'], 'scene.bible.canon.' . $createdCanonItemId . '.status') === null, 'Archived canon is hidden until explicitly requested');
    $archivedTree = $editor->tree($sceneId, null, true);
    quick_editor_assert((quick_editor_leaf((array)$archivedTree['tree'], 'scene.bible.canon.' . $createdCanonItemId . '.status')['value'] ?? '') === 'deprecated', 'Show archived reveals deprecated canon for restoration');
    $editor->save($sceneId, (string)$archivedCanon['undo']['path'], $archivedCanon['undo']['value'], (string)$archivedCanon['undo']['expected_value'], null, 'quick-editor-test', (bool)$archivedCanon['undo']['include_archived']);
    quick_editor_assert((string)(row('SELECT status FROM canon_items WHERE id = ?', [$createdCanonItemId])['status'] ?? '') === 'active', 'Archive result provides a concurrency-safe undo');
    $editor->save($sceneId, 'scene.bible.context_items.' . $contextItemId . '.body', 'Updated bible body', 'Original bible body', null, 'quick-editor-test');
    quick_editor_assert((string)(row('SELECT body FROM context_items WHERE id = ?', [$contextItemId])['body'] ?? '') === 'Updated bible body', 'Living-bible body persists');

    $sceneSave = $editor->save($sceneId, 'scene.pressure', 'Updated scene pressure', 'Original scene pressure', null, 'quick-editor-test');
    quick_editor_assert(($sceneSave['saved']['value'] ?? '') === 'Updated scene pressure', 'Scene save returns the refreshed value');
    quick_editor_assert((string)(row('SELECT pressure FROM scenes WHERE id = ?', [$sceneId])['pressure'] ?? '') === 'Updated scene pressure', 'Scene field persists');
    $sceneRevision = row('SELECT source_label FROM record_revisions WHERE entity_table = "scenes" AND entity_id = ? ORDER BY id DESC LIMIT 1', [$sceneId]);
    quick_editor_assert(($sceneRevision['source_label'] ?? '') === 'quick-data-editor', 'Direct scene write records a revision');

    $conflictRejected = false;
    try {
        $editor->save($sceneId, 'scene.pressure', 'Should not save', 'Original scene pressure');
    } catch (RuntimeException $e) {
        $conflictRejected = str_contains($e->getMessage(), 'another tab');
    }
    quick_editor_assert($conflictRejected, 'Stale expected values are rejected');

    $editor->save($sceneId, 'scene.exchange_plan.notes', 'Updated plan notes', 'Original plan notes');
    quick_editor_assert((string)(row('SELECT notes FROM scene_exchange_plans WHERE id = ?', [$planId])['notes'] ?? '') === 'Updated plan notes', 'Plan field persists');

    $editor->save($sceneId, 'scene.exchange_plan.exchanges.1.fields.pressure', 'Updated draft pressure', 'Original draft pressure');
    $draftContext = json_decode((string)(row('SELECT context_snapshot_json FROM dgen_exchange_drafts WHERE id = ?', [$draftId])['context_snapshot_json'] ?? '[]'), true, 512, JSON_THROW_ON_ERROR);
    quick_editor_assert(($draftContext[0]['fields']['pressure'] ?? '') === 'Updated draft pressure', 'Draft-owned exchange field persists to the draft snapshot');

    $editor->save($sceneId, 'scene.exchange_plan.exchanges.1.speaker_map.A.name', 'Alicia', 'Alice');
    $speakerMap = json_decode((string)(row('SELECT speaker_map_json FROM dgen_exchange_drafts WHERE id = ?', [$draftId])['speaker_map_json'] ?? '{}'), true, 512, JSON_THROW_ON_ERROR);
    quick_editor_assert(($speakerMap['A']['name'] ?? '') === 'Alicia', 'Speaker map field persists');

    $editor->save($sceneId, 'scene.exchange_plan.exchanges.1.recipe.summary', 'Updated recipe use', 'Original recipe use');
    quick_editor_assert((string)(row('SELECT use_for FROM scene_exchange_recipes WHERE id = ?', [$recipeId])['use_for'] ?? '') === 'Updated recipe use', 'Recipe field persists through the canonical recipe service');

    $editor->save($sceneId, 'scene.exchange_plan.exchanges.1.beats.1.adapted', 'Alicia slides the envelope over.', 'Alice places the envelope down.');
    quick_editor_assert((string)(row('SELECT adapted_beat FROM dgen_exchange_draft_beats WHERE draft_id = ? AND beat_order = 1', [$draftId])['adapted_beat'] ?? '') === 'Alicia slides the envelope over.', 'Working beat persists');

    $draftLine = row('SELECT id FROM dgen_exchange_draft_lines WHERE draft_id = ? LIMIT 1', [$draftId]);
    $versionCountBefore = (int)(row('SELECT COUNT(*) AS total FROM dgen_exchange_draft_line_versions WHERE draft_line_id = ?', [(int)$draftLine['id']])['total'] ?? 0);
    $editor->save($sceneId, 'scene.exchange_plan.exchanges.1.dialogue.lines.1.text', 'You should open it.', 'Open it.');
    $versionCountAfter = (int)(row('SELECT COUNT(*) AS total FROM dgen_exchange_draft_line_versions WHERE draft_line_id = ?', [(int)$draftLine['id']])['total'] ?? 0);
    quick_editor_assert($versionCountAfter === $versionCountBefore + 1, 'Working dialogue edit adds a line version');
    quick_editor_assert((string)(row('SELECT body FROM dgen_exchange_draft_lines WHERE id = ?', [(int)$draftLine['id']])['body'] ?? '') === 'You should open it.', 'Working dialogue text persists');

    $editor->save($sceneId, 'scene.exchange_plan.exchanges.2.fields.summary', 'Updated canonical summary', 'Canonical summary two');
    quick_editor_assert((string)(row('SELECT summary FROM scene_exchanges WHERE id = ?', [$exchangeTwoId])['summary'] ?? '') === 'Updated canonical summary', 'Canonical exchange field persists');

    $oldLine = row('SELECT line_key FROM exchange_dialogue_line_keys WHERE exchange_dialogue_version_id = ? LIMIT 1', [$savedDialogueVersion]);
    $editor->save($sceneId, 'scene.exchange_plan.exchanges.2.dialogue.lines.1.text', 'The cost is already due.', 'There is always a cost.');
    $latestDialogue = Repository::latestExchangeDialogue($exchangeTwoId, 10);
    quick_editor_assert((int)($latestDialogue['version']['id'] ?? 0) !== $savedDialogueVersion, 'Saved dialogue edit creates an additive current version');
    quick_editor_assert(($latestDialogue['lines'][0]['body'] ?? '') === 'The cost is already due.', 'Saved dialogue edit persists in the new version');
    quick_editor_assert(($latestDialogue['lines'][0]['line_key'] ?? '') === ($oldLine['line_key'] ?? ''), 'Saved dialogue edit preserves line identity');

    $readOnlyRejected = false;
    try {
        $editor->save($sceneId, 'scene.exchange_plan.parent_scene_recipe_title', 'Unsafe', '');
    } catch (RuntimeException $e) {
        $readOnlyRejected = str_contains($e->getMessage(), 'read-only');
    }
    quick_editor_assert($readOnlyRejected, 'Read-only and derived leaves cannot be written');
} finally {
    if ($draftId > 0) {
        execute_sql('DELETE v FROM dgen_exchange_draft_line_versions v JOIN dgen_exchange_draft_lines l ON l.id = v.draft_line_id WHERE l.draft_id = ?', [$draftId]);
        execute_sql('DELETE FROM dgen_exchange_draft_lines WHERE draft_id = ?', [$draftId]);
        execute_sql('DELETE FROM dgen_exchange_draft_beats WHERE draft_id = ?', [$draftId]);
        execute_sql('DELETE FROM dgen_exchange_drafts WHERE id = ?', [$draftId]);
    }
    if ($contextItemId > 0) {
        execute_sql('DELETE FROM context_items WHERE id = ?', [$contextItemId]);
    }
    if ($canonItemId > 0) {
        execute_sql('DELETE FROM canon_items WHERE id = ?', [$canonItemId]);
    }
    if ($createdCanonItemId > 0) {
        execute_sql('DELETE FROM canon_items WHERE id = ?', [$createdCanonItemId]);
    }
    if ($sceneId > 0) {
        execute_sql('DELETE FROM scenes WHERE id = ?', [$sceneId]);
    }
    execute_sql('DELETE FROM rule_sets WHERE title = ?', [$styleTitle]);
    foreach ($previousActiveRuleIds as $ruleSetId) {
        execute_sql('UPDATE rule_sets SET is_active = 1 WHERE id = ?', [$ruleSetId]);
    }
}

$page = read_repo_file('app/sister-site/quick-data-editor.php');
$endpoint = read_repo_file('app/sister-site/quick-data-editor-api.php');
$javascript = read_repo_file('app/sister-site/assets/js/quick-data-editor.js');
$navigation = read_repo_file('app/sister-site/includes/bootstrap.php');
assert_contains($page, 'data-quick-data-editor', 'Dedicated Quick Data Editor page has its mount point');
assert_contains($endpoint, 'sister_site_require_admin()', 'Quick editor endpoint requires authentication');
assert_contains($endpoint, 'hash_equals(csrf_token()', 'Quick editor endpoint enforces CSRF');
assert_contains($endpoint, "'create_canon'", 'Quick editor endpoint can add canon variables');
assert_contains($endpoint, "'archive_canon'", 'Quick editor endpoint can archive canon variables safely');
assert_contains($javascript, 'value.textContent', 'Tree renders actual values as text');
assert_contains($javascript, "edit.textContent = node.editable ? 'Edit' : 'Read only'", 'Every leaf makes editability explicit');
assert_contains($javascript, 'expected_value', 'Browser sends optimistic concurrency value');
assert_contains($javascript, 'Add + stack next', 'Canon form supports quickly stacking additional values');
assert_contains($javascript, 'Show archived canon', 'Quick editor has an archived canon toggle');
assert_contains($javascript, 'Undo last change', 'Quick editor has a last-change undo control');
assert_contains($navigation, "'quick-data-editor'", 'Quick Data Editor appears in sister-site navigation');

pass('Quick Data Editor tree and allowlisted version-aware writes');
