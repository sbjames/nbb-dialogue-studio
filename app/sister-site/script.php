<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/song-actions.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/exchange-actions.php';

sister_site_require_admin();
Repository::ensureRevisionTables();
Repository::ensureExchangeTables();
Repository::ensureSongTables();

function sister_script_selected(int|string|null $a, int|string|null $b): string
{
    return (string)$a === (string)$b ? 'selected' : '';
}

function sister_script_checked(mixed $value): string
{
    return $value ? 'checked' : '';
}

function sister_script_json_lines_text(?string $value): string
{
    $decoded = json_decode((string)$value, true);
    if (is_array($decoded)) {
        return implode("\n", array_map(fn($item) => is_scalar($item) ? (string)$item : json_encode($item, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $decoded));
    }
    return trim((string)$value);
}

function sister_script_stage_speaker(string $speaker): bool
{
    return in_array(strtolower(trim($speaker)), ['stage direction', 'stage directions'], true);
}

function sister_script_speaker_options(array $characters, string $selectedSpeaker = ''): string
{
    $html = '';
    $found = false;
    if (!$characters) {
        $selectedSpeaker = $selectedSpeaker !== '' ? $selectedSpeaker : 'Unknown';
        $stageSelected = sister_script_stage_speaker($selectedSpeaker);
        $unknownOption = $stageSelected ? '' : '<option value="' . h($selectedSpeaker) . '" selected>' . h($selectedSpeaker) . '</option>';
        return $unknownOption . '<option value="Stage Directions" ' . ($stageSelected ? 'selected' : '') . '>Stage Directions</option>';
    }
    foreach ($characters as $character) {
        $name = (string)$character['name'];
        $isSelected = $selectedSpeaker !== '' && strcasecmp($name, $selectedSpeaker) === 0;
        if ($isSelected) {
            $found = true;
        }
        $html .= '<option value="' . h($name) . '" ' . ($isSelected ? 'selected' : '') . '>' . h($name) . '</option>';
    }
    if (!$found && sister_script_stage_speaker($selectedSpeaker)) {
        $found = true;
    }
    if (!array_filter($characters, fn($character) => strcasecmp((string)$character['name'], 'Stage Directions') === 0)) {
        $html .= '<option value="Stage Directions" ' . (sister_script_stage_speaker($selectedSpeaker) ? 'selected' : '') . '>Stage Directions</option>';
    }
    if ($selectedSpeaker !== '' && !$found) {
        $html = '<option value="' . h($selectedSpeaker) . '" selected>' . h($selectedSpeaker) . '</option>' . $html;
    }
    return $html;
}

function sister_script_original_body(string $currentBody, array $alternateRows): string
{
    foreach ($alternateRows as $alternate) {
        if (($alternate['option_type'] ?? '') === 'original') {
            return (string)$alternate['body'];
        }
    }
    return $currentBody;
}

function sister_script_alternate_rows(array $alternateRows): array
{
    return array_values(array_filter($alternateRows, fn($alternate) => ($alternate['option_type'] ?? '') === 'alternate'));
}

function sister_script_exchange_version_map(array $exchangeIds): array
{
    $ids = array_values(array_filter(array_map('intval', $exchangeIds)));
    if (!$ids) {
        return [];
    }
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $versionRows = rows(
        'SELECT *
         FROM exchange_dialogue_versions
         WHERE exchange_id IN (' . $placeholders . ')
         ORDER BY exchange_id ASC, is_current DESC, created_at DESC, id DESC',
        $ids
    );
    $map = [];
    foreach ($versionRows as $versionRow) {
        $map[(int)$versionRow['exchange_id']][] = $versionRow;
    }
    return $map;
}

function sister_script_requested_version_ids(array $exchangeIds): array
{
    $rawVersions = $_GET['version'] ?? [];
    if (!is_array($rawVersions)) {
        return [];
    }
    $validExchangeIds = array_fill_keys(array_map('intval', $exchangeIds), true);
    $requested = [];
    foreach ($rawVersions as $exchangeId => $versionId) {
        $exchangeId = (int)$exchangeId;
        $versionId = (int)$versionId;
        if ($exchangeId > 0 && $versionId > 0 && isset($validExchangeIds[$exchangeId])) {
            $requested[$exchangeId] = $versionId;
        }
    }
    return $requested;
}

function sister_script_selected_exchange_dialogue_map(array $exchangeIds, array $versionMap, array $requestedVersionIds): array
{
    $dialogueMap = [];
    foreach ($exchangeIds as $exchangeId) {
        $exchangeId = (int)$exchangeId;
        $selectedVersionId = (int)($requestedVersionIds[$exchangeId] ?? 0);
        $availableVersionIds = array_map(fn($version) => (int)$version['id'], $versionMap[$exchangeId] ?? []);
        if ($selectedVersionId > 0 && in_array($selectedVersionId, $availableVersionIds, true)) {
            $selectedVersion = Repository::getExchangeDialogueVersion($selectedVersionId);
            if ($selectedVersion && (int)$selectedVersion['exchange_id'] === $exchangeId) {
                $selectedLines = $selectedVersion['lines'] ?? [];
                unset($selectedVersion['lines']);
                $dialogueMap[$exchangeId] = [
                    'version' => $selectedVersion,
                    'lines' => $selectedLines,
                ];
                continue;
            }
        }
        $dialogueMap[$exchangeId] = Repository::latestExchangeDialogue($exchangeId, 120);
    }
    return $dialogueMap;
}

function sister_script_redirect(int $sceneId, int $exchangeId = 0): void
{
    $url = 'script.php' . ($sceneId > 0 ? '?scene_id=' . $sceneId : '');
    if ($exchangeId > 0) {
        $url .= '#exchange-' . $exchangeId;
    }
    header('Location: ' . $url);
    exit;
}


function sister_script_render_song_block(array $block, int $sceneId): void
{
    $title = (string)($block['title'] ?? $block['song_title'] ?? 'Untitled song');
    $songType = (string)($block['song_type'] ?? 'song');
    $hook = (string)($block['hook_phrase'] ?? '');
    $function = (string)($block['dramatic_function'] ?? '');
    $blockId = (int)($block['id'] ?? $block['song_scene_block_id'] ?? 0);
    $songId = (int)($block['song_id'] ?? 0);
    $safeTitle = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
    $safeType = htmlspecialchars($songType, ENT_QUOTES, 'UTF-8');
    $safeHook = htmlspecialchars($hook, ENT_QUOTES, 'UTF-8');
    $safeFunction = htmlspecialchars($function, ENT_QUOTES, 'UTF-8');

    echo '<article class="song-block-card" data-song-scene-block-id="' . $blockId . '">';
    echo '<div><p class="eyebrow">Song block · ' . $safeType . '</p><h3>' . $safeTitle . '</h3>';
    if ($hook !== '') {
        echo '<p class="song-hook">Hook: ' . $safeHook . '</p>';
    }
    if ($function !== '') {
        echo '<p>' . $safeFunction . '</p>';
    }
    echo '</div><div class="song-block-actions">';
    echo '<a class="button ghost" href="songs.php?song_id=' . $songId . '&scene_id=' . $sceneId . '">Open song</a>';
    foreach (['up' => 'Move up', 'down' => 'Move down'] as $direction => $label) {
        echo '<form method="post" class="inline-form">';
        echo '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
        echo '<input type="hidden" name="action" value="move_sister_song_block">';
        echo '<input type="hidden" name="song_scene_block_id" value="' . $blockId . '">';
        echo '<input type="hidden" name="song_id" value="' . $songId . '">';
        echo '<input type="hidden" name="scene_id" value="' . $sceneId . '">';
        echo '<input type="hidden" name="direction" value="' . htmlspecialchars($direction, ENT_QUOTES, 'UTF-8') . '">';
        echo '<button class="button secondary" type="submit">' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</button>';
        echo '</form>';
    }
    echo '</div></article>';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'move_sister_song_block') {
        $sceneId = (int)($_POST['scene_id'] ?? 0);
        Repository::moveSongBlock((int)($_POST['song_scene_block_id'] ?? 0), (string)($_POST['direction'] ?? 'down'), 'web-ui');
        header('Location: script.php' . ($sceneId > 0 ? '?scene_id=' . $sceneId . '&status=song_moved' : '?status=song_moved'));
        exit;
    }

    $sceneId = (int)($_POST['scene_id'] ?? 0);
    $exchangeId = (int)($_POST['exchange_id'] ?? 0);
    try {
        if ($action === 'set_sister_active_scene') {
            if ($sceneId <= 0 || !Repository::findScene($sceneId)) {
                throw new RuntimeException('Scene is required.');
            }
            Repository::setCurrentSceneId($sceneId);
            sister_script_redirect($sceneId);
        }
        if ($action === 'create_sister_scene_exchange_plan') {
            $scene = $sceneId > 0 ? Repository::findScene($sceneId) : null;
            if (!$scene) {
                throw new RuntimeException('Scene is required.');
            }
            $parentRecipe = null;
            if (!empty($_POST['parent_scene_recipe_id'])) {
                $parentRecipe = Repository::findRecipeBySlugOrId($_POST['parent_scene_recipe_id']);
            }
            $planLabel = trim((string)($_POST['plan_label'] ?? ''));
            if ($planLabel === '') {
                $planLabel = (string)$scene['title'] . ' exchange plan';
            }
            $exchangeLabel = trim((string)($_POST['label'] ?? ''));
            if ($exchangeLabel === '') {
                $exchangeLabel = 'Exchange 1';
            }
            $planId = Repository::saveSceneExchangePlan(
                $sceneId,
                $parentRecipe ? (int)$parentRecipe['id'] : null,
                $planLabel,
                [[
                    'order' => 1,
                    'label' => $exchangeLabel,
                    'target_line_count' => $_POST['target_line_count'] ?? null,
                    'summary' => trim((string)($_POST['summary'] ?? '')),
                    'local_pressure' => trim((string)($_POST['local_pressure'] ?? '')),
                    'emotional_core' => trim((string)($_POST['emotional_core'] ?? '')),
                    'entry_state' => trim((string)($_POST['entry_state'] ?? '')),
                    'exit_state' => trim((string)($_POST['exit_state'] ?? '')),
                    'required_pivot' => trim((string)($_POST['required_pivot'] ?? '')),
                    'evidence_object' => trim((string)($_POST['evidence_object'] ?? '')),
                    'public_witnesses' => trim((string)($_POST['public_witnesses'] ?? '')),
                    'deadline' => trim((string)($_POST['deadline'] ?? '')),
                    'song_pressure' => trim((string)($_POST['song_pressure'] ?? '')),
                    'status' => $_POST['status'] ?? 'active',
                ]],
                'web-ui',
                trim((string)($_POST['notes'] ?? 'Created from the sister-site script page.')),
                true
            );
            $createdPlan = Repository::exchangePlanWithExchanges($planId);
            $createdExchangeId = (int)($createdPlan['exchanges'][0]['id'] ?? 0);
            $_SESSION['flash_success'] = 'Created an exchange plan and added Exchange 1.';
            sister_script_redirect($sceneId, $createdExchangeId);
        }
        if ($action === 'move_sister_exchange') {
            if ($exchangeId <= 0) {
                throw new RuntimeException('Exchange is required.');
            }
            $direction = (string)($_POST['direction'] ?? '');
            if (!in_array($direction, ['up', 'down'], true)) {
                throw new RuntimeException('Move direction is required.');
            }
            $movedExchange = sister_exchange_move($exchangeId, $direction);
            $sceneId = (int)($movedExchange['scene_id'] ?? $sceneId);
            $_SESSION['flash_success'] = 'Moved Exchange ' . (string)($movedExchange['exchange_order'] ?? '') . '.';
            sister_script_redirect($sceneId, $exchangeId);
        }
        if ($action === 'delete_sister_exchange') {
            if ($exchangeId <= 0) {
                throw new RuntimeException('Exchange is required.');
            }
            $exchange = Repository::findExchangeById($exchangeId);
            if (!$exchange) {
                throw new RuntimeException('Exchange not found.');
            }
            $exchangeSceneId = (int)$exchange['scene_id'];
            if ($sceneId <= 0) {
                $sceneId = $exchangeSceneId;
            }
            if ($sceneId !== $exchangeSceneId) {
                throw new RuntimeException('Exchange does not belong to this scene.');
            }
            $deletedExchange = sister_exchange_delete($exchangeId);
            $_SESSION['flash_success'] = 'Deleted Exchange ' . (string)($deletedExchange['exchange_order'] ?? '') . '.';
            sister_script_redirect($sceneId);
        }
        if ($action === 'save_sister_exchange_fields') {
            if ($exchangeId <= 0) {
                throw new RuntimeException('Exchange is required.');
            }
            $exchange = Repository::findExchangeById($exchangeId);
            if (!$exchange) {
                throw new RuntimeException('Exchange not found.');
            }
            $exchangeSceneId = (int)$exchange['scene_id'];
            if ($sceneId <= 0) {
                $sceneId = $exchangeSceneId;
            }
            if ($sceneId !== $exchangeSceneId) {
                throw new RuntimeException('Exchange does not belong to this scene.');
            }
            Repository::updateSceneExchange($exchangeId, $_POST, 'web-ui');
            $_SESSION['flash_success'] = 'Saved Exchange ' . (string)$exchange['exchange_order'] . ' plan fields.';
            sister_script_redirect($sceneId, $exchangeId);
        }
        if ($action === 'set_sister_exchange_recipe_current') {
            $recipeId = (int)($_POST['recipe_id'] ?? 0);
            if ($exchangeId <= 0 || $recipeId <= 0) {
                throw new RuntimeException('Exchange and recipe are required.');
            }
            $exchange = Repository::findExchangeById($exchangeId);
            if (!$exchange) {
                throw new RuntimeException('Exchange not found.');
            }
            $exchangeSceneId = (int)$exchange['scene_id'];
            if ($sceneId <= 0) {
                $sceneId = $exchangeSceneId;
            }
            if ($sceneId !== $exchangeSceneId) {
                throw new RuntimeException('Exchange does not belong to this scene.');
            }
            sister_exchange_set_current_recipe($exchangeId, $recipeId);
            $_SESSION['flash_success'] = 'Set current recipe for Exchange ' . (string)$exchange['exchange_order'] . '.';
            sister_script_redirect($sceneId, $exchangeId);
        }
        if ($action === 'update_sister_exchange_recipe') {
            $recipeId = (int)($_POST['recipe_id'] ?? 0);
            if ($exchangeId <= 0 || $recipeId <= 0) {
                throw new RuntimeException('Exchange and recipe are required.');
            }
            $exchange = Repository::findExchangeById($exchangeId);
            if (!$exchange) {
                throw new RuntimeException('Exchange not found.');
            }
            $exchangeSceneId = (int)$exchange['scene_id'];
            if ($sceneId <= 0) {
                $sceneId = $exchangeSceneId;
            }
            if ($sceneId !== $exchangeSceneId) {
                throw new RuntimeException('Exchange does not belong to this scene.');
            }
            Repository::updateExchangeRecipe($exchangeId, $recipeId, $_POST, 'web-ui');
            if (!empty($_POST['make_current'])) {
                sister_exchange_set_current_recipe($exchangeId, $recipeId);
            }
            $_SESSION['flash_success'] = 'Updated recipe for Exchange ' . (string)$exchange['exchange_order'] . '.';
            sister_script_redirect($sceneId, $exchangeId);
        }
        if ($action !== 'save_sister_exchange_script_dialogue') {
            throw new RuntimeException('Unknown script action.');
        }
        if ($exchangeId <= 0) {
            throw new RuntimeException('Exchange is required.');
        }
        $exchange = Repository::findExchangeById($exchangeId);
        if (!$exchange) {
            throw new RuntimeException('Exchange not found.');
        }
        $exchangeSceneId = (int)$exchange['scene_id'];
        if ($sceneId <= 0) {
            $sceneId = $exchangeSceneId;
        }
        if ($sceneId !== $exchangeSceneId) {
            throw new RuntimeException('Exchange does not belong to this scene.');
        }
        $versionId = (int)($_POST['version_id'] ?? 0);
        $sourceVersion = $versionId > 0 ? Repository::getExchangeDialogueVersion($versionId) : null;
        if ($sourceVersion && (int)$sourceVersion['exchange_id'] !== $exchangeId) {
            throw new RuntimeException('Exchange dialogue version does not belong to this exchange.');
        }
        $postedLines = $_POST['lines'] ?? [];
        if (!is_array($postedLines)) {
            $postedLines = [];
        }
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
                'line_key' => trim((string)($postedLine['line_key'] ?? '')),
                'speaker' => trim((string)($postedLine['speaker'] ?? 'Unknown')) ?: 'Unknown',
                'line' => $body,
                'locked' => !empty($postedLine['locked']),
                'stage_direction' => $postedLine['stage_direction'] ?? null,
                'exchange_beat_id' => $postedLine['exchange_beat_id'] ?? null,
                'beat_key' => $postedLine['beat_key'] ?? null,
                'speaker_slot' => $postedLine['beat_speaker_slot'] ?? null,
                'beat_label' => $postedLine['beat_label'] ?? null,
                'pressure_shift' => $postedLine['pressure_shift'] ?? null,
                'status_shift' => $postedLine['status_shift'] ?? null,
                'evidence_used' => $postedLine['evidence_used'] ?? null,
                'alternate_original_body' => $postedLine['alternate_original_body'] ?? '',
                'alternates' => isset($postedLine['alternates']) && is_array($postedLine['alternates']) ? $postedLine['alternates'] : [],
            ];
            $order++;
        }
        if (!$lines) {
            throw new RuntimeException('No exchange dialogue lines found.');
        }
        $label = trim((string)($_POST['label'] ?? ''));
        if ($label === '') {
            $label = 'Exchange ' . (string)$exchange['exchange_order'] . ' sister script edit ' . date('Y-m-d H:i');
        }
        $notes = $sourceVersion
            ? 'Edited in sister-site script page from exchange version #' . $versionId . ' (' . $sourceVersion['label'] . ').'
            : 'Created in sister-site script page.';
        Repository::saveExchangeDialogue($exchangeId, $label, $lines, 'user', $notes, true);
        $_SESSION['flash_success'] = 'Saved Exchange ' . (string)$exchange['exchange_order'] . ': ' . (string)$exchange['label'] . '.';
    } catch (Throwable $e) {
        $_SESSION['flash_error'] = $e->getMessage();
    }
    sister_script_redirect($sceneId, $exchangeId);
}

$scenes = Repository::getAllScenes();
$characters = Repository::getAllCharacters();
$recipes = Repository::getAllRecipes(false);
$requestedSceneId = isset($_GET['scene_id']) ? (int)$_GET['scene_id'] : 0;
$activeSceneId = Repository::getCurrentSceneId();
$selectedScene = $requestedSceneId > 0 ? Repository::findScene($requestedSceneId) : null;
if (!$selectedScene && $activeSceneId) {
    $selectedScene = Repository::findScene($activeSceneId);
}
if (!$selectedScene && $scenes) {
    $selectedScene = $scenes[0];
}
$selectedSceneId = $selectedScene ? (int)$selectedScene['id'] : 0;
$currentPlan = $selectedSceneId > 0 ? Repository::currentExchangePlan($selectedSceneId) : null;
$plan = $currentPlan ? Repository::exchangePlanWithExchanges((int)$currentPlan['id']) : null;
$activeExchanges = $plan['exchanges'] ?? [];
$songBlocks = $selectedSceneId > 0 ? Repository::songBlocksForScene($selectedSceneId) : [];
$songBlocksBySlot = [];
foreach ($songBlocks as $songBlock) {
    $slot = 0;
    foreach ($activeExchanges as $slotExchange) {
        if ((int)($songBlock['block_order'] ?? 0) > (int)($slotExchange['exchange_order'] ?? 0) * 100) {
            $slot = (int)($slotExchange['exchange_order'] ?? 0);
        }
    }
    $songBlocksBySlot[$slot][] = $songBlock;
}
$songBlockCount = count($songBlocks);

$exchangeIds = array_map(fn($exchange) => (int)$exchange['id'], $activeExchanges);
$confirmDeleteExchangeId = isset($_GET['confirm_delete_exchange_id']) ? (int)$_GET['confirm_delete_exchange_id'] : 0;
if ($confirmDeleteExchangeId > 0 && !in_array($confirmDeleteExchangeId, $exchangeIds, true)) {
    $confirmDeleteExchangeId = 0;
}
$exchangeRecipeListMap = Repository::exchangeRecipeListMap($exchangeIds);
$exchangeVersionMap = sister_script_exchange_version_map($exchangeIds);
$requestedVersionIds = sister_script_requested_version_ids($exchangeIds);
$exchangeDialogueMap = sister_script_selected_exchange_dialogue_map($exchangeIds, $exchangeVersionMap, $requestedVersionIds);
$exchangeBeatMap = [];
foreach ($exchangeIds as $mappedExchangeId) {
    $beatRows = Repository::exchangeBeats((int)$mappedExchangeId);
    foreach ($beatRows as $beatRow) {
        $exchangeBeatMap[(int)$mappedExchangeId]['by_id'][(int)$beatRow['id']] = $beatRow;
        $exchangeBeatMap[(int)$mappedExchangeId]['by_order'][(int)$beatRow['beat_order']] = $beatRow;
    }
}
$lineKeysWereEnsured = false;
foreach ($exchangeDialogueMap as $dialogue) {
    if (!empty($dialogue['version']['id'])) {
        Repository::ensureExchangeDialogueLineKeys((int)$dialogue['version']['id']);
        $lineKeysWereEnsured = true;
    }
}
if ($lineKeysWereEnsured) {
    $exchangeDialogueMap = sister_script_selected_exchange_dialogue_map($exchangeIds, $exchangeVersionMap, $requestedVersionIds);
}
$totalLines = 0;
foreach ($exchangeDialogueMap as $dialogue) {
    $totalLines += count($dialogue['lines'] ?? []);
}
$basicStatuses = ['active', 'experimental', 'deprecated', 'locked'];
$exchangeRelationships = ['starts', 'intensifies', 'complicates', 'reverses', 'delays', 'fulfills', 'transitions'];
$flashError = $_SESSION['flash_error'] ?? '';
$flashSuccess = $_SESSION['flash_success'] ?? '';
unset($_SESSION['flash_error'], $_SESSION['flash_success']);

sister_site_page_start('Script', 'script');
?>
  <main class="main script-main">
    <?php if ($flashError): ?><div class="alert danger"><?= h($flashError) ?></div><?php endif; ?>
    <?php if ($flashSuccess): ?><div class="alert success"><?= h($flashSuccess) ?></div><?php endif; ?>

    <section class="panel script-scene-panel">
      <div class="script-scene-heading">
        <p class="eyebrow">Scene script</p>
        <h1><?= h($selectedScene['title'] ?? 'No scene yet') ?></h1>
        <?php if ($selectedScene): ?>
          <p class="muted"><?= h(trim((string)($selectedScene['location'] ?? '')) ?: compact_text((string)($selectedScene['summary'] ?? ''), 220)) ?></p>
        <?php endif; ?>
      </div>
      <form method="post" action="script.php" class="scene-select-form">
        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="set_sister_active_scene">
        <label class="field">Scene
          <select name="scene_id" onchange="this.form.submit()">
            <?php foreach ($scenes as $scene): ?>
              <option value="<?= (int)$scene['id'] ?>" <?= sister_script_selected($scene['id'], $selectedSceneId) ?>>
                <?= h((string)$scene['title']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </label>
        <button class="btn primary" type="submit">Set active</button>
      </form>
    </section>

    <?php if (!$selectedScene): ?>
      <section class="panel">
        <div class="empty-state">
          <p>No scenes are available yet.</p>
          <div class="toolbar">
            <a class="btn primary" href="scene-setup.php">Create a scene</a>
          </div>
        </div>
      </section>
    <?php elseif (!$plan): ?>
      <section class="panel exchange-setup-panel">
        <div class="section-header">
          <div>
            <p class="eyebrow">Start exchanges</p>
            <h2>Add the first exchange</h2>
            <p class="muted">This scene does not have a current exchange plan yet. Creating the first exchange will create one.</p>
          </div>
        </div>
        <form method="post" action="script.php?scene_id=<?= $selectedSceneId ?>" class="exchange-setup-form">
          <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="action" value="create_sister_scene_exchange_plan">
          <input type="hidden" name="scene_id" value="<?= $selectedSceneId ?>">

          <div class="form-grid">
            <label class="field">Plan label
              <input name="plan_label" placeholder="<?= h((string)($selectedScene['title'] ?? 'Scene')) ?> exchange plan">
            </label>
            <label class="field">Parent scene recipe
              <select name="parent_scene_recipe_id">
                <option value="">Choose later</option>
                <?php foreach ($recipes as $recipe): ?>
                  <option value="<?= (int)$recipe['id'] ?>"><?= h((string)$recipe['title']) ?></option>
                <?php endforeach; ?>
              </select>
            </label>
          </div>

          <div class="form-grid">
            <label class="field">Exchange label
              <input name="label" placeholder="Opening pressure">
            </label>
            <label class="field">Target lines
              <input name="target_line_count" type="number" min="1" placeholder="12">
            </label>
          </div>

          <label class="field">Summary
            <textarea name="summary" rows="3"></textarea>
          </label>
          <label class="field">Local pressure
            <textarea name="local_pressure" rows="3"></textarea>
          </label>
          <label class="field">Emotional core
            <textarea name="emotional_core" rows="2"></textarea>
          </label>
          <div class="form-grid">
            <label class="field">Entry state
              <textarea name="entry_state" rows="2"></textarea>
            </label>
            <label class="field">Exit state
              <textarea name="exit_state" rows="2"></textarea>
            </label>
          </div>
          <label class="field">Required pivot
            <textarea name="required_pivot" rows="2"></textarea>
          </label>
          <div class="form-grid">
            <label class="field">Evidence object
              <input name="evidence_object">
            </label>
            <label class="field">Deadline
              <input name="deadline">
            </label>
          </div>
          <label class="field">Public witnesses
            <textarea name="public_witnesses" rows="2"></textarea>
          </label>
          <label class="field">Song pressure
            <textarea name="song_pressure" rows="2"></textarea>
          </label>
          <label class="field">Plan notes
            <textarea name="notes" rows="2"></textarea>
          </label>
          <label class="field">Status
            <select name="status">
              <?php foreach ($basicStatuses as $status): ?>
                <option value="<?= h($status) ?>"><?= h($status) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <div class="dialogue-actions">
            <button class="btn primary" type="submit">Create plan and exchange</button>
          </div>
        </form>
      </section>
    <?php elseif (!$activeExchanges): ?>
      <section class="panel">
        <div class="empty-state">The current exchange plan has no exchanges yet.</div>
        <div class="script-bottom-actions">
          <a class="btn primary" href="exchange-setup.php?scene_id=<?= $selectedSceneId ?>">Add new exchange</a>
        </div>
      </section>
    <?php else: ?>
      <section class="panel script-workspace">
        <div class="section-header">
          <div>
            <p class="eyebrow">Current exchange plan</p>
            <h2><?= h((string)$plan['label']) ?></h2>
            <p class="muted">Parent scene recipe: <?= h((string)(($plan['parent_scene_recipe_title'] ?? '') ?: 'Not selected')) ?></p>
            <p class="muted"><?= h(compact_text((string)($plan['notes'] ?? ''), 360)) ?></p>
          </div>
          <div class="script-stats">
            <span class="badge"><?= count($activeExchanges) ?> exchanges</span>
            <span class="badge"><?= (int)$songBlockCount ?> Songs</span>
            <span class="badge"><?= $totalLines ?> saved lines</span>
          </div>
        </div>

        <div class="exchange-script-list">
          <?php foreach ($songBlocksBySlot[0] ?? [] as $songBlock) { sister_script_render_song_block($songBlock, $selectedSceneId); } ?>
          <?php foreach ($activeExchanges as $exchangeIndex => $exchange): ?>
            <?php
              if ($exchangeIndex > 0) {
                  $previousSongSlot = (int)($activeExchanges[$exchangeIndex - 1]['exchange_order'] ?? 0);
                  foreach ($songBlocksBySlot[$previousSongSlot] ?? [] as $songBlock) {
                      sister_script_render_song_block($songBlock, $selectedSceneId);
                  }
              }
              $exchangeId = (int)$exchange['id'];
              $exchangeDialogue = $exchangeDialogueMap[$exchangeId] ?? [];
              $exchangeLines = $exchangeDialogue['lines'] ?? [];
              $exchangeVersion = $exchangeDialogue['version'] ?? null;
              $exchangeVersions = $exchangeVersionMap[$exchangeId] ?? [];
              $exchangeRecipes = $exchangeRecipeListMap[$exchangeId] ?? [];
              $currentExchangeRecipe = null;
              $hasCurrentExchangeRecipe = false;
              foreach ($exchangeRecipes as $exchangeRecipeOption) {
                  if (!empty($exchangeRecipeOption['is_current'])) {
                      $currentExchangeRecipe = $exchangeRecipeOption;
                      $hasCurrentExchangeRecipe = true;
                      break;
                  }
              }
              $currentExchangeRecipe = $currentExchangeRecipe ?: ($exchangeRecipes[0] ?? null);
              $confirmDeleteExchange = $confirmDeleteExchangeId === $exchangeId;
              $canMoveUp = $exchangeIndex > 0;
              $canMoveDown = $exchangeIndex < count($activeExchanges) - 1;
              $lineKeys = array_values(array_filter(array_map(fn($line) => (string)($line['line_key'] ?? ''), $exchangeLines)));
              $lineAlternateMap = $lineKeys ? Repository::exchangeLineAlternates($exchangeId, $lineKeys) : [];
            ?>
            <article class="exchange-script-card" id="exchange-<?= $exchangeId ?>">
              <details class="exchange-collapse" <?= $confirmDeleteExchange ? 'open' : '' ?>>
                <summary class="exchange-collapse-summary">
                  <span class="badge">Exchange <?= (int)$exchange['exchange_order'] ?></span>
                  <span class="exchange-collapsed-title"><?= h((string)$exchange['label']) ?></span>
                  <span class="exchange-stats">
                    <span class="badge"><?= $exchange['target_line_count'] !== null ? (int)$exchange['target_line_count'] . ' target' : 'target unset' ?></span>
                    <span class="badge"><?= count($exchangeLines) ?> saved lines</span>
                  </span>
                </summary>
                <div class="exchange-expanded-panel">
                  <div class="exchange-expanded-heading">
                    <h3><?= h((string)$exchange['label']) ?></h3>
                    <p><?= h(compact_text((string)($exchange['summary'] ?: $exchange['local_pressure']), 360)) ?></p>
                  </div>
                  <div class="exchange-control-row">
                    <a class="btn" href="exchange-setup.php?scene_id=<?= $selectedSceneId ?>&position=above&exchange_id=<?= $exchangeId ?>">Add above</a>
                    <a class="btn" href="exchange-setup.php?scene_id=<?= $selectedSceneId ?>&position=below&exchange_id=<?= $exchangeId ?>">Add below</a>
                    <a class="btn" href="exchange_recipe.php?scene_id=<?= $selectedSceneId ?>&exchange_id=<?= $exchangeId ?>">Create recipe</a>
                    <form method="post" action="script.php?scene_id=<?= $selectedSceneId ?>#exchange-<?= $exchangeId ?>" class="inline-action-form">
                      <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                      <input type="hidden" name="action" value="move_sister_exchange">
                      <input type="hidden" name="scene_id" value="<?= $selectedSceneId ?>">
                      <input type="hidden" name="exchange_id" value="<?= $exchangeId ?>">
                      <input type="hidden" name="direction" value="up">
                      <button class="btn" type="submit" <?= $canMoveUp ? '' : 'disabled' ?>>Move up</button>
                    </form>
                    <form method="post" action="script.php?scene_id=<?= $selectedSceneId ?>#exchange-<?= $exchangeId ?>" class="inline-action-form">
                      <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                      <input type="hidden" name="action" value="move_sister_exchange">
                      <input type="hidden" name="scene_id" value="<?= $selectedSceneId ?>">
                      <input type="hidden" name="exchange_id" value="<?= $exchangeId ?>">
                      <input type="hidden" name="direction" value="down">
                      <button class="btn" type="submit" <?= $canMoveDown ? '' : 'disabled' ?>>Move down</button>
                    </form>
                    <button class="btn" type="button" data-lock-exchange-lines data-lock-target-form="exchange-script-form-<?= $exchangeId ?>">Lock all lines</button>
                    <button class="btn" type="button" data-trigger-add-line="exchange-script-form-<?= $exchangeId ?>">Add line at end</button>
                    <button class="btn primary" type="submit" form="exchange-script-form-<?= $exchangeId ?>">Save exchange <?= (int)$exchange['exchange_order'] ?></button>
                  </div>
                  <div class="exchange-delete-panel">
                    <?php if ($confirmDeleteExchange): ?>
                      <div class="exchange-delete-confirm">
                        <span>Confirm delete?</span>
                        <form method="post" action="script.php?scene_id=<?= $selectedSceneId ?>" class="exchange-delete-form">
                          <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                          <input type="hidden" name="action" value="delete_sister_exchange">
                          <input type="hidden" name="scene_id" value="<?= $selectedSceneId ?>">
                          <input type="hidden" name="exchange_id" value="<?= $exchangeId ?>">
                          <button class="btn danger" type="submit">Confirm</button>
                        </form>
                        <a class="btn" href="script.php?scene_id=<?= $selectedSceneId ?>#exchange-<?= $exchangeId ?>">Cancel</a>
                      </div>
                    <?php else: ?>
                      <a class="btn danger" href="script.php?scene_id=<?= $selectedSceneId ?>&confirm_delete_exchange_id=<?= $exchangeId ?>#exchange-<?= $exchangeId ?>">Delete exchange</a>
                    <?php endif; ?>
                  </div>
                  <div class="exchange-plan-grid">
                    <p><strong>Local pressure:</strong> <?= h(compact_text((string)($exchange['local_pressure'] ?? ''), 360)) ?></p>
                    <p><strong>Emotional core:</strong> <?= h(compact_text((string)($exchange['emotional_core'] ?? ''), 280)) ?></p>
                    <p><strong>Entry state:</strong> <?= h(compact_text((string)($exchange['entry_state'] ?? ''), 260)) ?></p>
                    <p><strong>Exit state:</strong> <?= h(compact_text((string)($exchange['exit_state'] ?? ''), 260)) ?></p>
                    <p><strong>Required pivot:</strong> <?= h(compact_text((string)($exchange['required_pivot'] ?? ''), 320)) ?></p>
                    <p><strong>Song pressure:</strong> <?= h(compact_text((string)($exchange['song_pressure'] ?? ''), 260)) ?></p>
                  </div>
                  <details class="exchange-edit-fields exchange-recipes-panel">
                    <summary>
                      Exchange recipes (<?= count($exchangeRecipes) ?> saved)
                      <?php if ($hasCurrentExchangeRecipe): ?>
                        <span class="badge">Current</span>
                      <?php endif; ?>
                    </summary>
                    <?php if (!$exchangeRecipes): ?>
                      <div class="empty-state">
                        <p>No exchange recipes saved yet.</p>
                        <div class="toolbar">
                          <a class="btn primary" href="exchange_recipe.php?scene_id=<?= $selectedSceneId ?>&exchange_id=<?= $exchangeId ?>">Create exchange recipe</a>
                        </div>
                      </div>
                    <?php else: ?>
                      <div class="exchange-recipe-list">
                        <?php foreach ($exchangeRecipes as $exchangeRecipe): ?>
                          <?php
                            $recipeIsCurrent = !empty($exchangeRecipe['is_current']);
                            $recipeFields = [
                                'Use for' => (string)($exchangeRecipe['use_for'] ?? ''),
                                'Beats' => sister_script_json_lines_text($exchangeRecipe['beats_json'] ?? null),
                                'Required pivot' => (string)($exchangeRecipe['required_pivot'] ?? ''),
                                'Tailored beats' => sister_script_json_lines_text($exchangeRecipe['tailored_beats'] ?? null),
                                'Pressure path' => sister_script_json_lines_text($exchangeRecipe['pressure_path'] ?? null),
                                'Risk notes' => sister_script_json_lines_text($exchangeRecipe['risk_notes'] ?? null),
                            ];
                          ?>
                          <article class="exchange-recipe-card<?= $recipeIsCurrent ? ' is-current-recipe' : '' ?>">
                            <header class="exchange-recipe-card-header">
                              <div>
                                <h4><?= h((string)$exchangeRecipe['label']) ?></h4>
                                <p class="muted">Serves scene recipe by <?= h((string)($exchangeRecipe['relationship_to_scene_recipe'] ?? '')) ?></p>
                              </div>
                              <div class="exchange-recipe-actions">
                                <?php if ($recipeIsCurrent): ?>
                                  <span class="badge">Current</span>
                                <?php else: ?>
                                  <form method="post" action="script.php?scene_id=<?= $selectedSceneId ?>#exchange-<?= $exchangeId ?>" class="inline-action-form">
                                    <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="set_sister_exchange_recipe_current">
                                    <input type="hidden" name="scene_id" value="<?= $selectedSceneId ?>">
                                    <input type="hidden" name="exchange_id" value="<?= $exchangeId ?>">
                                    <input type="hidden" name="recipe_id" value="<?= (int)$exchangeRecipe['id'] ?>">
                                    <button class="btn" type="submit">Set as current</button>
                                  </form>
                                <?php endif; ?>
                              </div>
                            </header>
                            <dl class="exchange-recipe-fields">
                              <?php foreach ($recipeFields as $fieldLabel => $fieldValue): ?>
                                <div>
                                  <dt><?= h($fieldLabel) ?></dt>
                                  <dd><?= h(compact_text($fieldValue !== '' ? $fieldValue : 'Not set', 420)) ?></dd>
                                </div>
                              <?php endforeach; ?>
                            </dl>
                            <details class="exchange-recipe-edit">
                              <summary>Edit recipe</summary>
                              <form method="post" action="script.php?scene_id=<?= $selectedSceneId ?>#exchange-<?= $exchangeId ?>" class="exchange-field-form">
                                <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                                <input type="hidden" name="action" value="update_sister_exchange_recipe">
                                <input type="hidden" name="scene_id" value="<?= $selectedSceneId ?>">
                                <input type="hidden" name="exchange_id" value="<?= $exchangeId ?>">
                                <input type="hidden" name="recipe_id" value="<?= (int)$exchangeRecipe['id'] ?>">
                                <input type="hidden" name="parent_scene_recipe_id" value="<?= h((string)($exchangeRecipe['parent_scene_recipe_id'] ?? ($plan['parent_scene_recipe_id'] ?? ''))) ?>">
                                <div class="form-grid">
                                  <label class="field">Label
                                    <input name="label" value="<?= h((string)$exchangeRecipe['label']) ?>">
                                  </label>
                                  <label class="field">Serves scene recipe by
                                    <select name="relationship_to_scene_recipe">
                                      <?php foreach ($exchangeRelationships as $relationship): ?>
                                        <option value="<?= h($relationship) ?>" <?= sister_script_selected($relationship, (string)($exchangeRecipe['relationship_to_scene_recipe'] ?? 'intensifies')) ?>><?= h($relationship) ?></option>
                                      <?php endforeach; ?>
                                    </select>
                                  </label>
                                </div>
                                <div class="form-grid">
                                  <label class="field">Category
                                    <input name="category" value="<?= h((string)($exchangeRecipe['category'] ?? 'exchange_recipe')) ?>">
                                  </label>
                                  <label class="field">Tone intensity
                                    <input name="tone_intensity" value="<?= h((string)($exchangeRecipe['tone_intensity'] ?? '')) ?>">
                                  </label>
                                </div>
                                <div class="form-grid">
                                  <label class="field">UI prefix
                                    <input name="ui_prefix" value="<?= h((string)($exchangeRecipe['ui_prefix'] ?? '')) ?>">
                                  </label>
                                  <label class="field">Default A act
                                    <input name="default_a_act" value="<?= h((string)($exchangeRecipe['default_a_act'] ?? '')) ?>">
                                  </label>
                                </div>
                                <label class="field">Default B response
                                  <input name="default_b_response" value="<?= h((string)($exchangeRecipe['default_b_response'] ?? '')) ?>">
                                </label>
                                <label class="field">Use for
                                  <textarea name="use_for" rows="3"><?= h((string)($exchangeRecipe['use_for'] ?? '')) ?></textarea>
                                </label>
                                <label class="field">Beats, one per line
                                  <textarea name="beats" rows="5"><?= h(sister_script_json_lines_text($exchangeRecipe['beats_json'] ?? null)) ?></textarea>
                                </label>
                                <label class="field">Required pivot
                                  <textarea name="required_pivot" rows="3"><?= h((string)($exchangeRecipe['required_pivot'] ?? '')) ?></textarea>
                                </label>
                                <label class="field">Tailored beats
                                  <textarea name="tailored_beats" rows="5"><?= h(sister_script_json_lines_text($exchangeRecipe['tailored_beats'] ?? null)) ?></textarea>
                                </label>
                                <label class="field">Pressure path
                                  <textarea name="pressure_path" rows="4"><?= h(sister_script_json_lines_text($exchangeRecipe['pressure_path'] ?? null)) ?></textarea>
                                </label>
                                <label class="field">Risk notes
                                  <textarea name="risk_notes" rows="3"><?= h(sister_script_json_lines_text($exchangeRecipe['risk_notes'] ?? null)) ?></textarea>
                                </label>
                                <?php if (!$recipeIsCurrent): ?>
                                  <label class="checkbox">
                                    <input type="checkbox" name="make_current" value="1">
                                    Make this recipe current after saving
                                  </label>
                                <?php endif; ?>
                                <div class="dialogue-actions">
                                  <button class="btn primary" type="submit">Save recipe changes</button>
                                </div>
                              </form>
                            </details>
                          </article>
                        <?php endforeach; ?>
                      </div>
                    <?php endif; ?>
                  </details>
                  <div class="exchange-version-row">
                    <form method="get" action="script.php#exchange-<?= $exchangeId ?>" class="exchange-version-select-form">
                      <input type="hidden" name="scene_id" value="<?= $selectedSceneId ?>">
                      <?php foreach ($requestedVersionIds as $preserveExchangeId => $preserveVersionId): ?>
                        <?php if ((int)$preserveExchangeId !== $exchangeId): ?>
                          <input type="hidden" name="version[<?= (int)$preserveExchangeId ?>]" value="<?= (int)$preserveVersionId ?>">
                        <?php endif; ?>
                      <?php endforeach; ?>
                      <label class="field">Version
                        <select name="version[<?= $exchangeId ?>]" onchange="this.form.submit()" <?= $exchangeVersions ? '' : 'disabled' ?>>
                          <?php foreach ($exchangeVersions as $versionOption): ?>
                            <?php
                              $versionOptionId = (int)$versionOption['id'];
                              $versionOptionLabel = (!empty($versionOption['is_current']) ? 'Current - ' : '') . (string)$versionOption['label'] . ' - ' . (string)$versionOption['created_at'];
                            ?>
                            <option value="<?= $versionOptionId ?>" <?= $exchangeVersion ? sister_script_selected($versionOptionId, (int)$exchangeVersion['id']) : '' ?>>
                              <?= h($versionOptionLabel) ?>
                            </option>
                          <?php endforeach; ?>
                          <?php if (!$exchangeVersions): ?>
                            <option value="">No versions yet</option>
                          <?php endif; ?>
                        </select>
                      </label>
                      <button class="btn" type="submit">View version</button>
                    </form>
                    <label class="field">New version label
                      <input name="label" form="exchange-script-form-<?= $exchangeId ?>" placeholder="Exchange <?= (int)$exchange['exchange_order'] ?> edit <?= h(date('Y-m-d H:i')) ?>">
                    </label>
                  </div>
                  <details class="exchange-edit-fields">
                    <summary>Edit exchange fields</summary>
                    <form method="post" action="script.php?scene_id=<?= $selectedSceneId ?>#exchange-<?= $exchangeId ?>" class="exchange-field-form">
                      <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                      <input type="hidden" name="action" value="save_sister_exchange_fields">
                      <input type="hidden" name="scene_id" value="<?= $selectedSceneId ?>">
                      <input type="hidden" name="exchange_id" value="<?= $exchangeId ?>">
                      <div class="form-grid">
                        <label class="field">Order
                          <input name="exchange_order" type="number" min="1" value="<?= (int)$exchange['exchange_order'] ?>">
                        </label>
                        <label class="field">Target lines
                          <input name="target_line_count" type="number" min="1" value="<?= h((string)($exchange['target_line_count'] ?? '')) ?>">
                        </label>
                      </div>
                      <label class="field">Label
                        <input name="label" value="<?= h((string)$exchange['label']) ?>">
                      </label>
                      <label class="field">Summary
                        <textarea name="summary" rows="2"><?= h((string)($exchange['summary'] ?? '')) ?></textarea>
                      </label>
                      <label class="field">Local pressure
                        <textarea name="local_pressure" rows="3"><?= h((string)($exchange['local_pressure'] ?? '')) ?></textarea>
                      </label>
                      <label class="field">Emotional core
                        <textarea name="emotional_core" rows="2"><?= h((string)($exchange['emotional_core'] ?? '')) ?></textarea>
                      </label>
                      <div class="form-grid">
                        <label class="field">Entry state
                          <textarea name="entry_state" rows="2"><?= h((string)($exchange['entry_state'] ?? '')) ?></textarea>
                        </label>
                        <label class="field">Exit state
                          <textarea name="exit_state" rows="2"><?= h((string)($exchange['exit_state'] ?? '')) ?></textarea>
                        </label>
                      </div>
                      <label class="field">Required pivot
                        <textarea name="required_pivot" rows="2"><?= h((string)($exchange['required_pivot'] ?? '')) ?></textarea>
                      </label>
                      <div class="form-grid">
                        <label class="field">Evidence object
                          <input name="evidence_object" value="<?= h((string)($exchange['evidence_object'] ?? '')) ?>">
                        </label>
                        <label class="field">Deadline
                          <input name="deadline" value="<?= h((string)($exchange['deadline'] ?? '')) ?>">
                        </label>
                      </div>
                      <label class="field">Public witnesses
                        <textarea name="public_witnesses" rows="2"><?= h((string)($exchange['public_witnesses'] ?? '')) ?></textarea>
                      </label>
                      <label class="field">Song pressure
                        <textarea name="song_pressure" rows="2"><?= h((string)($exchange['song_pressure'] ?? '')) ?></textarea>
                      </label>
                      <label class="field">Status
                        <select name="status">
                          <?php foreach ($basicStatuses as $status): ?>
                            <option value="<?= h($status) ?>" <?= sister_script_selected($status, (string)$exchange['status']) ?>><?= h($status) ?></option>
                          <?php endforeach; ?>
                        </select>
                      </label>
                      <div class="dialogue-actions">
                        <button class="btn primary" type="submit">Save exchange plan fields</button>
                      </div>
                    </form>
                  </details>
                </div>
              </details>

              <div class="dialogue-actions script-beat-actions">
                <button type="button" class="btn" data-ai-rewrite-exchange-beats data-exchange-id="<?= $exchangeId ?>">AI rewrite all beats</button>
              </div>
              <form method="post" action="script.php?scene_id=<?= $selectedSceneId ?>" class="dialogue-edit-form exchange-script-form" id="exchange-script-form-<?= $exchangeId ?>">
                <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                <input type="hidden" name="action" value="save_sister_exchange_script_dialogue">
                <input type="hidden" name="scene_id" value="<?= $selectedSceneId ?>">
                <input type="hidden" name="plan_id" value="<?= (int)$plan['id'] ?>">
                <input type="hidden" name="exchange_id" value="<?= $exchangeId ?>">
                <input type="hidden" name="version_id" value="<?= $exchangeVersion ? (int)$exchangeVersion['id'] : 0 ?>">
                <div class="dialogue-editor script-page exchange-script-page" data-dialogue-editor>
                  <?php foreach ($exchangeLines as $lineIndex => $line): ?>
                    <?php
                      $lineKey = (string)($line['line_key'] ?? '');
                      $lineAlternateRows = $lineKey !== '' ? ($lineAlternateMap[$lineKey] ?? []) : [];
                      $originalBody = sister_script_original_body((string)$line['body'], $lineAlternateRows);
                      $alternateRows = sister_script_alternate_rows($lineAlternateRows);
                      $lineBeatId = (int)($line['exchange_beat_id'] ?? 0);
                      $lineBeat = $lineBeatId > 0
                        ? ($exchangeBeatMap[$exchangeId]['by_id'][$lineBeatId] ?? null)
                        : ($exchangeBeatMap[$exchangeId]['by_order'][$lineIndex + 1] ?? null);
                    ?>
                    <div class="script-line<?= sister_script_stage_speaker((string)$line['speaker']) ? ' is-stage-direction' : '' ?>" data-dialogue-row>
                      <input type="hidden" name="lines[<?= (int)$lineIndex ?>][id]" value="<?= (int)$line['id'] ?>">
                      <input type="hidden" name="lines[<?= (int)$lineIndex ?>][line_key]" value="<?= h($lineKey) ?>" data-line-key-input>
                      <input type="hidden" name="lines[<?= (int)$lineIndex ?>][delete]" value="0" data-delete-input>
                      <input type="hidden" name="lines[<?= (int)$lineIndex ?>][stage_direction]" value="<?= h((string)($line['stage_direction'] ?? '')) ?>">
                      <input type="hidden" name="lines[<?= (int)$lineIndex ?>][exchange_beat_id]" value="<?= (int)($lineBeat['id'] ?? 0) ?>" data-beat-id>
                      <input type="hidden" name="lines[<?= (int)$lineIndex ?>][beat_key]" value="<?= h((string)($lineBeat['beat_key'] ?? '')) ?>" data-beat-key>
                      <input type="hidden" name="lines[<?= (int)$lineIndex ?>][beat_order]" value="<?= (int)($lineBeat['beat_order'] ?? ($lineIndex + 1)) ?>" data-beat-order>
                      <input type="hidden" name="lines[<?= (int)$lineIndex ?>][beat_row_version]" value="<?= (int)($lineBeat['row_version'] ?? 0) ?>" data-beat-row-version>
                      <input type="hidden" name="lines[<?= (int)$lineIndex ?>][beat_recipe]" value="<?= h((string)($lineBeat['recipe_beat'] ?? '')) ?>" data-beat-recipe>
                      <input type="hidden" name="lines[<?= (int)$lineIndex ?>][beat_speaker_slot]" value="<?= h((string)($lineBeat['speaker_slot'] ?? '')) ?>" data-beat-speaker-slot>
                      <input type="hidden" name="lines[<?= (int)$lineIndex ?>][beat_label]" value="<?= h((string)($lineBeat['adapted_beat'] ?? $line['beat_label'] ?? '')) ?>" data-beat-adapted>
                      <input type="hidden" name="lines[<?= (int)$lineIndex ?>][pressure_shift]" value="<?= h((string)($line['pressure_shift'] ?? '')) ?>">
                      <input type="hidden" name="lines[<?= (int)$lineIndex ?>][status_shift]" value="<?= h((string)($line['status_shift'] ?? '')) ?>">
                      <input type="hidden" name="lines[<?= (int)$lineIndex ?>][evidence_used]" value="<?= h((string)($line['evidence_used'] ?? '')) ?>">
                      <input type="hidden" name="lines[<?= (int)$lineIndex ?>][alternate_original_body]" value="<?= h($originalBody) ?>" data-line-original-body>
                      <div class="line-alternates-store" data-line-alternates-store>
                        <?php foreach ($alternateRows as $alternateIndex => $alternate): ?>
                          <input type="hidden" name="lines[<?= (int)$lineIndex ?>][alternates][<?= (int)$alternateIndex ?>][id]" value="<?= (int)$alternate['id'] ?>" data-alt-id>
                          <input type="hidden" name="lines[<?= (int)$lineIndex ?>][alternates][<?= (int)$alternateIndex ?>][label]" value="<?= h((string)($alternate['label'] ?? '')) ?>" data-alt-label>
                          <input type="hidden" name="lines[<?= (int)$lineIndex ?>][alternates][<?= (int)$alternateIndex ?>][body]" value="<?= h((string)$alternate['body']) ?>" data-alt-body>
                          <input type="hidden" name="lines[<?= (int)$lineIndex ?>][alternates][<?= (int)$alternateIndex ?>][delete]" value="0" data-alt-delete>
                        <?php endforeach; ?>
                      </div>
                      <div class="script-speaker-cell">
                        <button type="button" class="script-beat-chip" data-open-line-alternates><?= h('Beat ' . (string)($lineBeat['beat_order'] ?? ($lineIndex + 1)) . ' · ' . compact_text((string)($lineBeat['adapted_beat'] ?? $line['beat_label'] ?? 'Needs a beat'), 72)) ?></button>
                        <label class="script-speaker-field">
                          <span class="sr-only">Speaker</span>
                          <select class="script-speaker-select" name="lines[<?= (int)$lineIndex ?>][speaker]" aria-label="Speaker">
                            <?= sister_script_speaker_options($characters, (string)$line['speaker']) ?>
                          </select>
                        </label>
                        <div class="script-line-controls" aria-label="Line actions">
                          <button type="button" class="script-tool line-alt-tool" data-open-line-alternates title="Alternate lines" aria-label="Alternate lines">≋</button>
                          <button type="button" class="script-tool" data-add-dialogue-row="above" title="Add line above" aria-label="Add line above">↑</button>
                          <button type="button" class="script-tool" data-add-dialogue-row="below" title="Add line below" aria-label="Add line below">↓</button>
                          <button type="button" class="script-tool danger" data-delete-dialogue-row title="Delete line" aria-label="Delete line">×</button>
                        </div>
                      </div>
                      <div class="script-text-cell">
                        <label class="script-text-field">
                          <span class="sr-only">Line</span>
                          <textarea class="script-line-text" name="lines[<?= (int)$lineIndex ?>][body]" rows="1" aria-label="Line"><?= h((string)$line['body']) ?></textarea>
                        </label>
                        <label class="script-lock" title="Keep this line locked">
                          <input type="checkbox" name="lines[<?= (int)$lineIndex ?>][locked]" value="1" <?= sister_script_checked($line['is_locked']) ?>>
                          <span class="sr-only">Locked</span>
                        </label>
                      </div>
                    </div>
                  <?php endforeach; ?>
                  <?php if (!$exchangeLines): ?>
                    <div class="script-line" data-dialogue-row>
                      <input type="hidden" name="lines[0][id]" value="new">
                      <input type="hidden" name="lines[0][line_key]" value="" data-line-key-input>
                      <input type="hidden" name="lines[0][delete]" value="0" data-delete-input>
                      <input type="hidden" name="lines[0][stage_direction]" value="">
                      <input type="hidden" name="lines[0][exchange_beat_id]" value="0" data-beat-id>
                      <input type="hidden" name="lines[0][beat_key]" value="" data-beat-key>
                      <input type="hidden" name="lines[0][beat_order]" value="1" data-beat-order>
                      <input type="hidden" name="lines[0][beat_row_version]" value="0" data-beat-row-version>
                      <input type="hidden" name="lines[0][beat_recipe]" value="" data-beat-recipe>
                      <input type="hidden" name="lines[0][beat_speaker_slot]" value="" data-beat-speaker-slot>
                      <input type="hidden" name="lines[0][beat_label]" value="" data-beat-adapted>
                      <input type="hidden" name="lines[0][pressure_shift]" value="">
                      <input type="hidden" name="lines[0][status_shift]" value="">
                      <input type="hidden" name="lines[0][evidence_used]" value="">
                      <input type="hidden" name="lines[0][alternate_original_body]" value="" data-line-original-body>
                      <div class="line-alternates-store" data-line-alternates-store></div>
                      <div class="script-speaker-cell">
                        <button type="button" class="script-beat-chip" data-open-line-alternates>Beat 1 · Needs a beat</button>
                        <label class="script-speaker-field">
                          <span class="sr-only">Speaker</span>
                          <select class="script-speaker-select" name="lines[0][speaker]" aria-label="Speaker">
                            <?= sister_script_speaker_options($characters) ?>
                          </select>
                        </label>
                        <div class="script-line-controls" aria-label="Line actions">
                          <button type="button" class="script-tool line-alt-tool" data-open-line-alternates title="Alternate lines" aria-label="Alternate lines">≋</button>
                          <button type="button" class="script-tool" data-add-dialogue-row="above" title="Add line above" aria-label="Add line above">↑</button>
                          <button type="button" class="script-tool" data-add-dialogue-row="below" title="Add line below" aria-label="Add line below">↓</button>
                          <button type="button" class="script-tool danger" data-delete-dialogue-row title="Delete line" aria-label="Delete line">×</button>
                        </div>
                      </div>
                      <div class="script-text-cell">
                        <label class="script-text-field">
                          <span class="sr-only">Line</span>
                          <textarea class="script-line-text" name="lines[0][body]" rows="1" aria-label="Line"></textarea>
                        </label>
                        <label class="script-lock" title="Keep this line locked">
                          <input type="checkbox" name="lines[0][locked]" value="1">
                          <span class="sr-only">Locked</span>
                        </label>
                      </div>
                    </div>
                  <?php endif; ?>
                </div>
                <template data-dialogue-line-template>
                  <div class="script-line" data-dialogue-row>
                    <input type="hidden" name="lines[__INDEX__][id]" value="new">
                    <input type="hidden" name="lines[__INDEX__][line_key]" value="" data-line-key-input>
                    <input type="hidden" name="lines[__INDEX__][delete]" value="0" data-delete-input>
                    <input type="hidden" name="lines[__INDEX__][stage_direction]" value="">
                    <input type="hidden" name="lines[__INDEX__][exchange_beat_id]" value="0" data-beat-id>
                    <input type="hidden" name="lines[__INDEX__][beat_key]" value="" data-beat-key>
                    <input type="hidden" name="lines[__INDEX__][beat_order]" value="__BEAT_ORDER__" data-beat-order>
                    <input type="hidden" name="lines[__INDEX__][beat_row_version]" value="0" data-beat-row-version>
                    <input type="hidden" name="lines[__INDEX__][beat_recipe]" value="" data-beat-recipe>
                    <input type="hidden" name="lines[__INDEX__][beat_speaker_slot]" value="" data-beat-speaker-slot>
                    <input type="hidden" name="lines[__INDEX__][beat_label]" value="" data-beat-adapted>
                    <input type="hidden" name="lines[__INDEX__][pressure_shift]" value="">
                    <input type="hidden" name="lines[__INDEX__][status_shift]" value="">
                    <input type="hidden" name="lines[__INDEX__][evidence_used]" value="">
                    <input type="hidden" name="lines[__INDEX__][alternate_original_body]" value="" data-line-original-body>
                    <div class="line-alternates-store" data-line-alternates-store></div>
                    <div class="script-speaker-cell">
                      <button type="button" class="script-beat-chip" data-open-line-alternates>New beat · Needs a beat</button>
                      <label class="script-speaker-field">
                        <span class="sr-only">Speaker</span>
                        <select class="script-speaker-select" name="lines[__INDEX__][speaker]" aria-label="Speaker">
                          <?= sister_script_speaker_options($characters) ?>
                        </select>
                      </label>
                      <div class="script-line-controls" aria-label="Line actions">
                        <button type="button" class="script-tool line-alt-tool" data-open-line-alternates title="Alternate lines" aria-label="Alternate lines">≋</button>
                        <button type="button" class="script-tool" data-add-dialogue-row="above" title="Add line above" aria-label="Add line above">↑</button>
                        <button type="button" class="script-tool" data-add-dialogue-row="below" title="Add line below" aria-label="Add line below">↓</button>
                        <button type="button" class="script-tool danger" data-delete-dialogue-row title="Delete line" aria-label="Delete line">×</button>
                      </div>
                    </div>
                    <div class="script-text-cell">
                      <label class="script-text-field">
                        <span class="sr-only">Line</span>
                        <textarea class="script-line-text" name="lines[__INDEX__][body]" rows="1" aria-label="Line"></textarea>
                      </label>
                      <label class="script-lock" title="Keep this line locked">
                        <input type="checkbox" name="lines[__INDEX__][locked]" value="1">
                        <span class="sr-only">Locked</span>
                      </label>
                    </div>
                  </div>
                </template>
                <button type="button" hidden data-add-dialogue-line>Add line at end</button>
              </form>
            </article>
          <?php endforeach; ?>
          <?php
              $lastSongSlot = $activeExchanges ? (int)($activeExchanges[count($activeExchanges) - 1]['exchange_order'] ?? 0) : 0;
              foreach ($songBlocksBySlot[$lastSongSlot] ?? [] as $songBlock) {
                  sister_script_render_song_block($songBlock, $selectedSceneId);
              }
          ?>
        </div>
        <div class="script-bottom-actions">
          <a class="btn primary" href="exchange-setup.php?scene_id=<?= $selectedSceneId ?>">Add new exchange</a>
        </div>
      </section>
    <?php endif; ?>
  
<?php if ($selectedSceneId > 0): ?><p class="script-song-link"><a class="button primary" href="songs.php?scene_id=<?= (int)$selectedSceneId ?>">Create or assign a song for this scene</a></p><?php endif; ?>
</main>

  <div class="line-alt-modal" data-line-alt-modal data-beat-api="exchange-beats-api.php" data-beat-csrf="<?= h(csrf_token()) ?>" hidden>
    <div class="line-alt-backdrop" data-close-line-alternates></div>
    <section class="line-alt-dialog" role="dialog" aria-modal="true" aria-labelledby="line-alt-title">
      <header class="line-alt-header">
        <div>
          <p class="eyebrow">Dialogue line</p>
          <h2 id="line-alt-title">Alternate Lines</h2>
        </div>
        <button type="button" class="script-tool danger" data-close-line-alternates aria-label="Close alternate lines">×</button>
      </header>
      <div class="line-alt-body">
        <section class="line-beat-editor" data-line-beat-editor>
          <div class="line-beat-editor-head">
            <div><span class="eyebrow" data-line-beat-number>Exchange beat</span><strong>Writing instruction for this line</strong></div>
            <button type="button" class="btn" data-ai-rewrite-beat>AI rewrite beat</button>
          </div>
          <label class="field">Adapted beat<textarea rows="3" data-line-beat-adapted></textarea></label>
          <label class="field line-beat-slot">Speaker slot
            <select data-line-beat-slot><option value="">Any</option><option>A</option><option>B</option><option>C</option><option>D</option></select>
          </label>
          <details><summary>Recipe source</summary><p class="muted" data-line-beat-recipe>No recipe source.</p></details>
          <div class="line-beat-preview" data-line-beat-preview hidden></div>
          <div class="dialogue-actions">
            <button type="button" class="btn primary" data-save-line-beat>Save beat</button>
            <button type="button" class="btn primary" data-apply-line-beat-ai hidden>Apply AI change</button>
            <span class="muted" data-line-beat-status></span>
          </div>
        </section>
        <div class="line-alt-original" data-line-alt-original></div>
        <div class="line-alt-list" data-line-alt-list></div>
        <button type="button" class="btn" data-add-line-alternate>Add alternate</button>
      </div>
      <footer class="line-alt-footer">
        <button type="button" class="btn" data-close-line-alternates>Done</button>
      </footer>
    </section>
  </div>
  <div id="toast" class="toast" role="status" aria-live="polite"></div>
<?php sister_site_page_end(); ?>
