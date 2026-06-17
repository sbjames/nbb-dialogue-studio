<?php
require_once __DIR__ . '/src/bootstrap.php';
require_admin();
Repository::ensureRevisionTables();
Repository::ensureExchangeTables();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

verify_csrf();
$action = (string)($_POST['action'] ?? '');
$redirect = 'index.php';

function parse_exchange_outline_text(string $text): array {
    $rows = preg_split('/\r?\n/', trim($text)) ?: [];
    $exchanges = [];
    $fallbackOrder = 1;
    foreach ($rows as $row) {
        $row = trim($row);
        if ($row === '') {
            continue;
        }
        $parts = array_map('trim', explode('|', $row));
        if (count($parts) === 1) {
            $label = preg_replace('/^\s*\d+[\).:-]?\s*/', '', $parts[0]) ?? $parts[0];
            $exchanges[] = [
                'order' => $fallbackOrder,
                'label' => $label !== '' ? $label : 'Exchange ' . $fallbackOrder,
                'target_line_count' => null,
            ];
            $fallbackOrder++;
            continue;
        }
        $order = is_numeric($parts[0] ?? '') ? (int)$parts[0] : $fallbackOrder;
        $exchanges[] = [
            'order' => $order > 0 ? $order : $fallbackOrder,
            'label' => $parts[1] ?? ('Exchange ' . $fallbackOrder),
            'target_line_count' => isset($parts[2]) && is_numeric($parts[2]) ? (int)$parts[2] : null,
            'local_pressure' => $parts[3] ?? '',
            'emotional_core' => $parts[4] ?? '',
            'required_pivot' => $parts[5] ?? '',
            'summary' => $parts[6] ?? '',
        ];
        $fallbackOrder++;
    }
    return $exchanges;
}

try {
    switch ($action) {
        case 'set_active_scene':
            $sceneId = (int)($_POST['scene_id'] ?? 0);
            if ($sceneId > 0) {
                Repository::setCurrentSceneId($sceneId);
            }
            $redirect .= '#write';
            break;

        case 'save_scene':
            Repository::ensureSceneOrderColumn();
            $id = (int)($_POST['id'] ?? 0);
            $before = $id > 0 ? Repository::snapshotRecord('scenes', $id) : null;
            $title = trim((string)($_POST['title'] ?? ''));
            if ($title === '') { throw new RuntimeException('Scene title is required.'); }
            $slug = trim((string)($_POST['slug'] ?? '')) ?: slugify($title);
            $params = [
                $slug,
                $title,
                $_POST['act_number'] !== '' ? (int)$_POST['act_number'] : null,
                $_POST['scene_number'] !== '' ? (float)$_POST['scene_number'] : null,
                trim((string)($_POST['location'] ?? '')),
                trim((string)($_POST['summary'] ?? '')),
                trim((string)($_POST['pressure'] ?? '')),
                trim((string)($_POST['emotional_core'] ?? '')),
                trim((string)($_POST['public_witnesses'] ?? '')),
                trim((string)($_POST['evidence_object'] ?? '')),
                trim((string)($_POST['deadline'] ?? '')),
                trim((string)($_POST['exit_state'] ?? '')),
                trim((string)($_POST['song_trigger'] ?? '')),
                trim((string)($_POST['status'] ?? 'active')),
            ];
            if ($id > 0) {
                execute_sql('UPDATE scenes SET slug=?, title=?, act_number=?, scene_number=?, location=?, summary=?, pressure=?, emotional_core=?, public_witnesses=?, evidence_object=?, deadline=?, exit_state=?, song_trigger=?, status=? WHERE id=?', array_merge($params, [$id]));
            } else {
                execute_sql(
                    'INSERT INTO scenes (slug, title, sort_order, act_number, scene_number, location, summary, pressure, emotional_core, public_witnesses, evidence_object, deadline, exit_state, song_trigger, status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                    array_merge([$slug, $title, Repository::nextSceneSortOrder()], array_slice($params, 2))
                );
                $id = (int)db()->lastInsertId();
            }
            Repository::logRevision('scenes', $id, $before ? 'update' : 'create', $before, Repository::snapshotRecord('scenes', $id), 'web-ui', 'admin-api');
            $returnAnchor = trim((string)($_POST['return_anchor'] ?? 'scenes'));
            $redirect .= '#' . (preg_match('/^[a-z0-9_-]+$/i', $returnAnchor) ? $returnAnchor : 'scenes');
            break;

        case 'save_character':
            $id = (int)($_POST['id'] ?? 0);
            $before = $id > 0 ? Repository::snapshotRecord('characters', $id) : null;
            $name = trim((string)($_POST['name'] ?? ''));
            if ($name === '') { throw new RuntimeException('Character name is required.'); }
            $slug = trim((string)($_POST['slug'] ?? '')) ?: slugify($name);
            $params = [
                $slug,
                $name,
                trim((string)($_POST['archetype'] ?? '')),
                trim((string)($_POST['core_identity'] ?? '')),
                trim((string)($_POST['current_want'] ?? '')),
                trim((string)($_POST['current_fear'] ?? '')),
                trim((string)($_POST['current_state'] ?? '')),
                trim((string)($_POST['arc_notes'] ?? '')),
                trim((string)($_POST['voice_notes'] ?? '')),
                trim((string)($_POST['do_not_write'] ?? '')),
                trim((string)($_POST['status'] ?? 'active')),
            ];
            if ($id > 0) {
                execute_sql('UPDATE characters SET slug=?, name=?, archetype=?, core_identity=?, current_want=?, current_fear=?, current_state=?, arc_notes=?, voice_notes=?, do_not_write=?, status=? WHERE id=?', array_merge($params, [$id]));
            } else {
                execute_sql('INSERT INTO characters (slug, name, archetype, core_identity, current_want, current_fear, current_state, arc_notes, voice_notes, do_not_write, status) VALUES (?,?,?,?,?,?,?,?,?,?,?)', $params);
                $id = (int)db()->lastInsertId();
            }
            Repository::logRevision('characters', $id, $before ? 'update' : 'create', $before, Repository::snapshotRecord('characters', $id), 'web-ui', 'admin-api');
            $redirect .= '#characters';
            break;

        case 'assign_character_to_scene':
            $sceneId = (int)($_POST['scene_id'] ?? 0);
            $characterId = (int)($_POST['character_id'] ?? 0);
            if ($sceneId <= 0 || $characterId <= 0) { throw new RuntimeException('Scene and character are required.'); }
            $existing = row('SELECT id FROM scene_characters WHERE scene_id = ? AND character_id = ?', [$sceneId, $characterId]);
            $sceneCharacterId = $existing ? (int)$existing['id'] : 0;
            $before = $sceneCharacterId > 0 ? Repository::snapshotRecord('scene_characters', $sceneCharacterId) : null;
            execute_sql(
                'INSERT INTO scene_characters (scene_id, character_id, role_label, scene_want, tactic, leverage_notes, risk_notes, current_state) VALUES (?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE role_label=VALUES(role_label), scene_want=VALUES(scene_want), tactic=VALUES(tactic), leverage_notes=VALUES(leverage_notes), risk_notes=VALUES(risk_notes), current_state=VALUES(current_state)',
                [
                    $sceneId,
                    $characterId,
                    trim((string)($_POST['role_label'] ?? '')),
                    trim((string)($_POST['scene_want'] ?? '')),
                    trim((string)($_POST['tactic'] ?? '')),
                    trim((string)($_POST['leverage_notes'] ?? '')),
                    trim((string)($_POST['risk_notes'] ?? '')),
                    trim((string)($_POST['current_state'] ?? '')),
                ]
            );
            if ($sceneCharacterId <= 0) {
                $created = row('SELECT id FROM scene_characters WHERE scene_id = ? AND character_id = ?', [$sceneId, $characterId]);
                $sceneCharacterId = $created ? (int)$created['id'] : 0;
            }
            if ($sceneCharacterId > 0) {
                Repository::logRevision('scene_characters', $sceneCharacterId, $before ? 'update' : 'create', $before, Repository::snapshotRecord('scene_characters', $sceneCharacterId), 'web-ui', 'admin-api');
            }
            $redirect .= '#scenes';
            break;

        case 'save_recipe':
            $id = (int)($_POST['id'] ?? 0);
            $before = $id > 0 ? Repository::snapshotRecord('recipes', $id) : null;
            $title = trim((string)($_POST['title'] ?? ''));
            if ($title === '') { throw new RuntimeException('Recipe title is required.'); }
            $slug = trim((string)($_POST['slug'] ?? '')) ?: slugify($title);
            $beatsText = trim((string)($_POST['abstract_beats'] ?? ''));
            $beats = array_values(array_filter(array_map('trim', preg_split('/\r?\n/', $beatsText) ?: [])));
            $params = [
                $slug,
                $title,
                trim((string)($_POST['category'] ?? 'dialogue_pressure')),
                trim((string)($_POST['summary'] ?? '')),
                json_encode($beats, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                trim((string)($_POST['pressure_type'] ?? '')),
                trim((string)($_POST['fit_notes'] ?? '')),
                trim((string)($_POST['risk_notes'] ?? '')),
                !empty($_POST['is_active']) ? 1 : 0,
            ];
            if ($id > 0) {
                execute_sql('UPDATE recipes SET slug=?, title=?, category=?, summary=?, abstract_beats_json=?, pressure_type=?, fit_notes=?, risk_notes=?, is_active=? WHERE id=?', array_merge($params, [$id]));
            } else {
                execute_sql('INSERT INTO recipes (slug, title, category, summary, abstract_beats_json, pressure_type, fit_notes, risk_notes, is_active) VALUES (?,?,?,?,?,?,?,?,?)', $params);
                $id = (int)db()->lastInsertId();
            }
            Repository::logRevision('recipes', $id, $before ? 'update' : 'create', $before, Repository::snapshotRecord('recipes', $id), 'web-ui', 'admin-api');
            $redirect .= '#recipes';
            break;

        case 'save_ruleset':
            $title = trim((string)($_POST['title'] ?? ''));
            $rules = trim((string)($_POST['rules_text'] ?? ''));
            if ($title === '' || $rules === '') { throw new RuntimeException('Rule set title and rules are required.'); }
            $slug = trim((string)($_POST['slug'] ?? '')) ?: slugify($title);
            $makeActive = !empty($_POST['is_active']);
            $batchId = Repository::createChangeBatch('Rule set save: ' . $title, 'web-ui', 'admin-api');
            $previousActiveRules = $makeActive ? rows('SELECT id FROM rule_sets WHERE is_active = 1') : [];
            $previousSnapshots = [];
            foreach ($previousActiveRules as $rule) {
                $previousSnapshots[(int)$rule['id']] = Repository::snapshotRecord('rule_sets', (int)$rule['id']);
            }
            if ($makeActive) { execute_sql('UPDATE rule_sets SET is_active = 0'); }
            foreach ($previousSnapshots as $ruleId => $snapshot) {
                Repository::logRevision('rule_sets', $ruleId, 'update', $snapshot, Repository::snapshotRecord('rule_sets', $ruleId), 'web-ui', 'admin-api', $batchId, 'Made inactive by new active rule set.');
            }
            execute_sql('INSERT INTO rule_sets (slug, title, rules_text, status, is_active) VALUES (?,?,?,?,?)', [$slug, $title, $rules, trim((string)($_POST['status'] ?? 'active')), $makeActive ? 1 : 0]);
            $id = (int)db()->lastInsertId();
            Repository::logRevision('rule_sets', $id, 'create', null, Repository::snapshotRecord('rule_sets', $id), 'web-ui', 'admin-api', $batchId);
            $redirect .= '#rules';
            break;

        case 'save_context':
            $title = trim((string)($_POST['title'] ?? ''));
            $body = trim((string)($_POST['body'] ?? ''));
            if ($title === '' || $body === '') { throw new RuntimeException('Title and body are required.'); }
            execute_sql(
                'INSERT INTO context_items (item_type, title, body, status, tags, scene_id, character_id, source_label) VALUES (?,?,?,?,?,?,?,?)',
                [
                    trim((string)($_POST['item_type'] ?? 'note')),
                    $title,
                    $body,
                    trim((string)($_POST['status'] ?? 'active')),
                    trim((string)($_POST['tags'] ?? '')),
                    ($_POST['scene_id'] ?? '') !== '' ? (int)$_POST['scene_id'] : null,
                    ($_POST['character_id'] ?? '') !== '' ? (int)$_POST['character_id'] : null,
                    'web-ui',
                ]
            );
            $id = (int)db()->lastInsertId();
            Repository::logRevision('context_items', $id, 'create', null, Repository::snapshotRecord('context_items', $id), 'web-ui', 'admin-api');
            $redirect .= '#bible';
            break;

        case 'save_canon':
            $key = trim((string)($_POST['item_key'] ?? ''));
            $value = trim((string)($_POST['item_value'] ?? ''));
            if ($key === '' || $value === '') { throw new RuntimeException('Canon key and value are required.'); }
            execute_sql(
                'INSERT INTO canon_items (entity_type, entity_name, item_key, item_value, status, scene_id, source_label, priority) VALUES (?,?,?,?,?,?,?,?)',
                [
                    trim((string)($_POST['entity_type'] ?? 'project')),
                    trim((string)($_POST['entity_name'] ?? '')),
                    $key,
                    $value,
                    trim((string)($_POST['status'] ?? 'active')),
                    ($_POST['scene_id'] ?? '') !== '' ? (int)$_POST['scene_id'] : null,
                    'web-ui',
                    (int)($_POST['priority'] ?? 5),
                ]
            );
            $id = (int)db()->lastInsertId();
            Repository::logRevision('canon_items', $id, 'create', null, Repository::snapshotRecord('canon_items', $id), 'web-ui', 'admin-api');
            $redirect .= '#bible';
            break;

        case 'paste_dialogue':
            $sceneId = (int)($_POST['scene_id'] ?? 0);
            if ($sceneId <= 0) { throw new RuntimeException('Scene is required.'); }
            $recipe = Repository::findRecipeBySlugOrId($_POST['recipe_id'] ?? null);
            $label = trim((string)($_POST['label'] ?? '')) ?: 'Pasted draft ' . date('Y-m-d H:i');
            $dialogueText = (string)($_POST['dialogue_text'] ?? '');
            $parsed = Repository::parseDialogueText($dialogueText);
            if (!$parsed) { throw new RuntimeException('No dialogue lines found. Use SPEAKER: line format.'); }
            Repository::saveDialogueVersion($sceneId, $recipe ? (int)$recipe['id'] : null, $label, $parsed, 'user', trim((string)($_POST['notes'] ?? '')), true);
            $redirect .= '#dialogue';
            break;

        case 'save_dialogue_edits':
            $sceneId = (int)($_POST['scene_id'] ?? 0);
            if ($sceneId <= 0) { throw new RuntimeException('Scene is required.'); }
            $versionId = (int)($_POST['version_id'] ?? 0);
            $sourceVersion = $versionId > 0 ? Repository::getVersionWithLines($versionId) : null;
            if ($sourceVersion && (int)$sourceVersion['scene_id'] !== $sceneId) {
                throw new RuntimeException('Dialogue version does not belong to this scene.');
            }
            $recipeId = $sourceVersion && $sourceVersion['recipe_id'] !== null ? (int)$sourceVersion['recipe_id'] : null;
            $postedLines = $_POST['lines'] ?? [];
            if (!is_array($postedLines)) { $postedLines = []; }
            $lines = [];
            $order = 1;
            foreach ($postedLines as $postedLine) {
                if (!is_array($postedLine) || !empty($postedLine['delete'])) {
                    continue;
                }
                $body = trim((string)($postedLine['body'] ?? ''));
                if ($body === '') {
                    continue;
                }
                $speaker = trim((string)($postedLine['speaker'] ?? 'Unknown')) ?: 'Unknown';
                $lines[] = [
                    'order' => $order,
                    'speaker' => $speaker,
                    'line' => $body,
                    'locked' => !empty($postedLine['locked']),
                    'stage_direction' => $postedLine['stage_direction'] ?? null,
                    'beat_label' => $postedLine['beat_label'] ?? null,
                    'pressure_shift' => $postedLine['pressure_shift'] ?? null,
                    'status_shift' => $postedLine['status_shift'] ?? null,
                    'evidence_used' => $postedLine['evidence_used'] ?? null,
                    'exchange_id' => $postedLine['exchange_id'] ?? null,
                    'exchange_order' => $postedLine['exchange_order'] ?? null,
                    'exchange_label' => $postedLine['exchange_label'] ?? null,
                ];
                $order++;
            }
            $label = trim((string)($_POST['label'] ?? '')) ?: 'Manual edit ' . date('Y-m-d H:i');
            $notes = $sourceVersion ? 'Edited in web UI from version #' . $versionId . ' (' . $sourceVersion['label'] . ').' : 'Created in web UI dialogue editor.';
            Repository::saveDialogueVersion($sceneId, $recipeId, $label, $lines, 'user', $notes, true);
            $redirect .= '#dialogue';
            break;

        case 'save_exchange_recipe_template':
            Repository::saveExchangeRecipeTemplate($_POST, 'web-ui');
            $redirect .= '#exchanges';
            break;

        case 'save_exchange_plan':
            $sceneId = (int)($_POST['scene_id'] ?? 0);
            if ($sceneId <= 0) { throw new RuntimeException('Scene is required.'); }
            $parentRecipe = Repository::findRecipeBySlugOrId($_POST['parent_scene_recipe_id'] ?? null);
            $exchanges = parse_exchange_outline_text((string)($_POST['exchanges_text'] ?? ''));
            if (!$exchanges) { throw new RuntimeException('Add at least one exchange outline row.'); }
            Repository::saveSceneExchangePlan(
                $sceneId,
                $parentRecipe ? (int)$parentRecipe['id'] : null,
                trim((string)($_POST['label'] ?? '')) ?: 'Exchange plan ' . date('Y-m-d H:i'),
                $exchanges,
                'user',
                trim((string)($_POST['notes'] ?? '')),
                true,
                null
            );
            $redirect .= '#exchanges';
            break;

        case 'save_exchange':
            $exchangeId = (int)($_POST['exchange_id'] ?? 0);
            if ($exchangeId <= 0) { throw new RuntimeException('Exchange is required.'); }
            Repository::updateSceneExchange($exchangeId, $_POST, 'web-ui');
            $redirect .= '#exchange-' . $exchangeId;
            break;

        case 'save_exchange_recipe':
            $exchangeId = (int)($_POST['exchange_id'] ?? 0);
            if ($exchangeId <= 0) { throw new RuntimeException('Exchange is required.'); }
            Repository::saveExchangeRecipe($exchangeId, $_POST, 'web-ui', true);
            $redirect .= '#exchange-' . $exchangeId;
            break;

        case 'save_exchange_variable':
            $exchangeId = (int)($_POST['exchange_id'] ?? 0);
            if ($exchangeId <= 0) { throw new RuntimeException('Exchange is required.'); }
            Repository::saveExchangeVariable($exchangeId, $_POST, 'web-ui');
            $redirect .= '#exchange-' . $exchangeId;
            break;

        case 'save_exchange_dialogue_edits':
            $exchangeId = (int)($_POST['exchange_id'] ?? 0);
            if ($exchangeId <= 0) { throw new RuntimeException('Exchange is required.'); }
            $versionId = (int)($_POST['version_id'] ?? 0);
            $sourceVersion = $versionId > 0 ? Repository::getExchangeDialogueVersion($versionId) : null;
            if ($sourceVersion && (int)$sourceVersion['exchange_id'] !== $exchangeId) {
                throw new RuntimeException('Exchange dialogue version does not belong to this exchange.');
            }
            $postedLines = $_POST['lines'] ?? [];
            if (!is_array($postedLines)) { $postedLines = []; }
            $lines = [];
            $order = 1;
            foreach ($postedLines as $postedLine) {
                if (!is_array($postedLine) || !empty($postedLine['delete'])) {
                    continue;
                }
                $body = trim((string)($postedLine['body'] ?? ''));
                if ($body === '') {
                    continue;
                }
                $lines[] = [
                    'order' => $order,
                    'speaker' => trim((string)($postedLine['speaker'] ?? 'Unknown')) ?: 'Unknown',
                    'line' => $body,
                    'locked' => !empty($postedLine['locked']),
                    'stage_direction' => $postedLine['stage_direction'] ?? null,
                    'beat_label' => $postedLine['beat_label'] ?? null,
                    'pressure_shift' => $postedLine['pressure_shift'] ?? null,
                    'status_shift' => $postedLine['status_shift'] ?? null,
                    'evidence_used' => $postedLine['evidence_used'] ?? null,
                ];
                $order++;
            }
            if (!$lines) { throw new RuntimeException('No exchange dialogue lines found.'); }
            $label = trim((string)($_POST['label'] ?? '')) ?: 'Exchange edit ' . date('Y-m-d H:i');
            $notes = $sourceVersion ? 'Edited in web UI from exchange version #' . $versionId . ' (' . $sourceVersion['label'] . ').' : 'Created in web UI exchange editor.';
            Repository::saveExchangeDialogue($exchangeId, $label, $lines, 'user', $notes, true);
            $redirect .= '#exchange-' . $exchangeId;
            break;

        case 'compile_exchanges_to_dialogue':
            $sceneId = (int)($_POST['scene_id'] ?? 0);
            if ($sceneId <= 0) { throw new RuntimeException('Scene is required.'); }
            $planId = (int)($_POST['plan_id'] ?? 0);
            Repository::compileExchangesToDialogue(
                $sceneId,
                $planId > 0 ? $planId : null,
                trim((string)($_POST['label'] ?? '')) ?: 'Compiled exchanges ' . date('Y-m-d H:i'),
                'user',
                trim((string)($_POST['notes'] ?? ''))
            );
            $redirect .= '#dialogue';
            break;

        case 'save_line_locks':
            $versionId = (int)($_POST['version_id'] ?? 0);
            $locked = $_POST['locked'] ?? [];
            if (!is_array($locked)) { $locked = []; }
            $lines = rows('SELECT id FROM dialogue_lines WHERE dialogue_version_id = ?', [$versionId]);
            foreach ($lines as $line) {
                $isLocked = in_array((string)$line['id'], array_map('strval', $locked), true) ? 1 : 0;
                execute_sql('UPDATE dialogue_lines SET is_locked = ? WHERE id = ?', [$isLocked, (int)$line['id']]);
            }
            $redirect .= '#dialogue';
            break;

        case 'update_base_url':
            $base = rtrim(trim((string)($_POST['base_url'] ?? '')), '/');
            if ($base !== '') { set_setting('base_url', $base); }
            $name = trim((string)($_POST['site_name'] ?? ''));
            if ($name !== '') { set_setting('site_name', $name); }
            $redirect .= '#setup';
            break;

        case 'restore_revision':
            $revisionId = (int)($_POST['revision_id'] ?? 0);
            if ($revisionId <= 0) { throw new RuntimeException('Revision is required.'); }
            Repository::restoreRevision($revisionId, 'web-ui', trim((string)($_POST['notes'] ?? '')));
            $redirect .= '#history';
            break;

        default:
            throw new RuntimeException('Unknown action: ' . $action);
    }
    header('Location: ' . $redirect);
    exit;
} catch (Throwable $e) {
    $_SESSION['flash_error'] = $e->getMessage();
    header('Location: index.php');
    exit;
}
