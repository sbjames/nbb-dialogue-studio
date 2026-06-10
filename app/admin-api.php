<?php
require_once __DIR__ . '/src/bootstrap.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

verify_csrf();
$action = (string)($_POST['action'] ?? '');
$redirect = 'index.php';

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
            $id = (int)($_POST['id'] ?? 0);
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
                execute_sql('INSERT INTO scenes (slug, title, act_number, scene_number, location, summary, pressure, emotional_core, public_witnesses, evidence_object, deadline, exit_state, song_trigger, status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)', $params);
            }
            $redirect .= '#scenes';
            break;

        case 'save_character':
            $id = (int)($_POST['id'] ?? 0);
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
            }
            $redirect .= '#characters';
            break;

        case 'assign_character_to_scene':
            $sceneId = (int)($_POST['scene_id'] ?? 0);
            $characterId = (int)($_POST['character_id'] ?? 0);
            if ($sceneId <= 0 || $characterId <= 0) { throw new RuntimeException('Scene and character are required.'); }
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
            $redirect .= '#scenes';
            break;

        case 'save_recipe':
            $id = (int)($_POST['id'] ?? 0);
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
            }
            $redirect .= '#recipes';
            break;

        case 'save_ruleset':
            $title = trim((string)($_POST['title'] ?? ''));
            $rules = trim((string)($_POST['rules_text'] ?? ''));
            if ($title === '' || $rules === '') { throw new RuntimeException('Rule set title and rules are required.'); }
            $slug = trim((string)($_POST['slug'] ?? '')) ?: slugify($title);
            $makeActive = !empty($_POST['is_active']);
            if ($makeActive) { execute_sql('UPDATE rule_sets SET is_active = 0'); }
            execute_sql('INSERT INTO rule_sets (slug, title, rules_text, status, is_active) VALUES (?,?,?,?,?)', [$slug, $title, $rules, trim((string)($_POST['status'] ?? 'active')), $makeActive ? 1 : 0]);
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
