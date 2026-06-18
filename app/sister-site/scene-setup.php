<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/scene-actions.php';

sister_site_require_admin();
Repository::ensureRevisionTables();
Repository::ensureExchangeTables();

function sister_scene_setup_selected(int|string|null $a, int|string|null $b): string
{
    return (string)$a === (string)$b ? 'selected' : '';
}

function sister_scene_setup_value(?array $scene, string $key): string
{
    return $scene ? (string)($scene[$key] ?? '') : '';
}

function sister_scene_setup_character_name(array $characters, int $characterId): string
{
    foreach ($characters as $character) {
        if ((int)$character['id'] === $characterId) {
            return (string)$character['name'];
        }
    }
    return 'Character assignment';
}

function sister_scene_setup_character_options(array $characters, int $selectedCharacterId = 0): void
{
    ?>
    <option value="">Choose character</option>
    <?php foreach ($characters as $character): ?>
      <option value="<?= (int)$character['id'] ?>" <?= sister_scene_setup_selected($character['id'], $selectedCharacterId) ?>>
        <?= h((string)$character['name']) ?>
      </option>
    <?php endforeach; ?>
    <?php
}

function sister_scene_setup_character_row(int|string $index, array $characters, ?array $row = null, bool $open = false): void
{
    $selectedCharacterId = (int)($row['id'] ?? $row['character_id'] ?? 0);
    $prefix = 'characters[' . (string)$index . ']';
    $title = sister_scene_setup_character_name($characters, $selectedCharacterId);
    ?>
    <details class="scene-character-card" data-scene-character-row <?= $open ? 'open' : '' ?>>
      <summary class="scene-character-summary">
        <span class="badge">Character</span>
        <span data-scene-character-title><?= h($title) ?></span>
      </summary>
      <div class="scene-character-fields">
        <label class="field">Character
          <select name="<?= h($prefix) ?>[character_id]" data-scene-character-select>
            <?php sister_scene_setup_character_options($characters, $selectedCharacterId); ?>
          </select>
        </label>
        <label class="field">Role
          <input name="<?= h($prefix) ?>[role_label]" value="<?= h((string)($row['role_label'] ?? '')) ?>">
        </label>
        <label class="field">Scene want
          <textarea name="<?= h($prefix) ?>[scene_want]" rows="2"><?= h((string)($row['scene_want'] ?? '')) ?></textarea>
        </label>
        <label class="field">Tactic
          <textarea name="<?= h($prefix) ?>[tactic]" rows="2"><?= h((string)($row['tactic'] ?? '')) ?></textarea>
        </label>
        <label class="field">Leverage
          <textarea name="<?= h($prefix) ?>[leverage_notes]" rows="2"><?= h((string)($row['leverage_notes'] ?? '')) ?></textarea>
        </label>
        <label class="field">Risk
          <textarea name="<?= h($prefix) ?>[risk_notes]" rows="2"><?= h((string)($row['risk_notes'] ?? '')) ?></textarea>
        </label>
        <label class="field">Current state
          <textarea name="<?= h($prefix) ?>[current_state]" rows="2"><?= h((string)($row['scene_current_state'] ?? $row['current_state'] ?? '')) ?></textarea>
        </label>
        <button class="btn danger" type="button" data-remove-scene-character>Remove character</button>
      </div>
    </details>
    <?php
}

function sister_scene_setup_redirect(int $sceneId = 0): void
{
    header('Location: scene-setup.php' . ($sceneId > 0 ? '?scene_id=' . $sceneId : ''));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string)($_POST['action'] ?? '');
    $postedSceneId = (int)($_POST['id'] ?? $_POST['scene_id'] ?? 0);
    try {
        if ($action === 'set_sister_active_scene') {
            if ($postedSceneId <= 0 || !Repository::findScene($postedSceneId)) {
                throw new RuntimeException('Scene is required.');
            }
            Repository::setCurrentSceneId($postedSceneId);
            $_SESSION['flash_success'] = 'Set the active scene.';
            sister_scene_setup_redirect($postedSceneId);
        }

        if ($action === 'update_sister_scene_status') {
            if ($postedSceneId <= 0) {
                throw new RuntimeException('Scene is required.');
            }
            $updatedScene = sister_scene_update_status($postedSceneId, (string)($_POST['scene_status'] ?? 'active'), 'sister-scene-setup');
            $_SESSION['flash_success'] = 'Set scene status to ' . (string)($updatedScene['status'] ?? 'active') . '.';
            sister_scene_setup_redirect($postedSceneId);
        }

        if ($action === 'delete_sister_scene') {
            if ($postedSceneId <= 0) {
                throw new RuntimeException('Scene is required.');
            }
            if ((string)($_POST['delete_confirm_step'] ?? '') !== 'final') {
                throw new RuntimeException('Scene deletion needs final confirmation.');
            }
            $deleted = sister_scene_delete($postedSceneId);
            $deletedScene = is_array($deleted['scene'] ?? null) ? $deleted['scene'] : [];
            $fallbackSceneId = (int)($deleted['fallback_scene_id'] ?? 0);
            $_SESSION['flash_success'] = 'Deleted "' . (string)($deletedScene['title'] ?? 'scene') . '".';
            sister_scene_setup_redirect($fallbackSceneId);
        }

        if (!in_array($action, ['create_sister_scene', 'save_sister_scene', 'save_sister_scene_set_active'], true)) {
            throw new RuntimeException('Unknown scene setup action.');
        }

        $characterRows = $_POST['characters'] ?? [];
        if (!is_array($characterRows)) {
            $characterRows = [];
        }

        $pdo = db();
        $pdo->beginTransaction();
        $sceneId = sister_scene_save($postedSceneId > 0 ? $postedSceneId : null, $_POST);
        $rawRecipeId = (string)($_POST['parent_scene_recipe_id'] ?? '');
        $recipeId = $rawRecipeId !== '' ? (int)$rawRecipeId : null;
        sister_scene_save_recipe($sceneId, $recipeId);
        sister_scene_save_characters($sceneId, $characterRows);
        if ($action === 'save_sister_scene_set_active') {
            Repository::setCurrentSceneId($sceneId);
        }
        $pdo->commit();

        $_SESSION['flash_success'] = $action === 'save_sister_scene_set_active'
            ? 'Saved the scene and set it active.'
            : 'Saved the scene.';
        sister_scene_setup_redirect($sceneId);
    } catch (Throwable $e) {
        if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $_SESSION['flash_error'] = $e->getMessage();
        sister_scene_setup_redirect($postedSceneId);
    }
}

$scenes = Repository::getAllScenes();
$characters = Repository::getAllCharacters();
$recipes = Repository::getAllRecipes(false);
$activeSceneId = Repository::getCurrentSceneId();
$requestedSceneId = isset($_GET['scene_id']) ? (int)$_GET['scene_id'] : 0;
$selectedScene = $requestedSceneId > 0 ? Repository::findScene($requestedSceneId) : null;
$selectedSceneId = $selectedScene ? (int)$selectedScene['id'] : 0;
$sceneCharacters = $selectedSceneId > 0 ? Repository::sceneCharacters($selectedSceneId) : [];
$currentPlan = $selectedSceneId > 0 ? Repository::currentExchangePlan($selectedSceneId) : null;
$selectedRecipeId = $currentPlan && $currentPlan['parent_scene_recipe_id'] !== null ? (int)$currentPlan['parent_scene_recipe_id'] : 0;
$basicStatuses = ['active', 'experimental', 'deprecated', 'locked'];
$flashError = $_SESSION['flash_error'] ?? '';
$flashSuccess = $_SESSION['flash_success'] ?? '';
unset($_SESSION['flash_error'], $_SESSION['flash_success']);
$isEditing = $selectedSceneId > 0;
$isActiveScene = $isEditing && $activeSceneId === $selectedSceneId;
$confirmDeleteScene = $isEditing && isset($_GET['confirm_delete_scene']);
$finalConfirmDeleteScene = $isEditing && isset($_GET['final_confirm_delete_scene']);

sister_site_page_start($isEditing ? 'Edit Scene' : 'New Scene', 'scene-setup');
?>
  <main class="main script-main scene-setup-main">
    <?php if ($flashError): ?><div class="alert danger"><?= h((string)$flashError) ?></div><?php endif; ?>
    <?php if ($flashSuccess): ?><div class="alert success"><?= h((string)$flashSuccess) ?></div><?php endif; ?>

    <section class="panel script-scene-panel">
      <div class="script-scene-heading">
        <p class="eyebrow"><?= $isEditing ? 'Scene setup' : 'New scene' ?></p>
        <h1><?= h($isEditing ? (string)$selectedScene['title'] : 'Create a scene') ?></h1>
        <p class="muted"><?= $isActiveScene ? 'This is the active scene.' : 'Edit scene fields and per-scene character states.' ?></p>
      </div>
      <form method="get" action="scene-setup.php" class="scene-select-form">
        <label class="field">Scene
          <select name="scene_id" onchange="this.form.submit()">
            <option value="0">New scene</option>
            <?php foreach ($scenes as $scene): ?>
              <option value="<?= (int)$scene['id'] ?>" <?= sister_scene_setup_selected($scene['id'], $selectedSceneId) ?>>
                <?= h((string)$scene['title']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </label>
        <button class="btn" type="submit">Open</button>
      </form>
    </section>

    <form method="post" action="scene-setup.php<?= $selectedSceneId > 0 ? '?scene_id=' . $selectedSceneId : '' ?>" id="scene-setup-form" class="panel scene-setup-form">
      <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
      <input type="hidden" name="id" value="<?= $selectedSceneId ?>">

      <details class="scene-setup-section" open>
        <summary>Basics</summary>
        <div class="scene-setup-section-body">
          <label class="field">Title
            <input name="title" required value="<?= h(sister_scene_setup_value($selectedScene, 'title')) ?>" placeholder="Birthday Pressure">
          </label>
          <label class="field">Slug
            <input name="slug" value="<?= h(sister_scene_setup_value($selectedScene, 'slug')) ?>" placeholder="birthday-pressure">
          </label>
          <div class="form-grid">
            <label class="field">Act
              <input name="act_number" type="number" value="<?= h(sister_scene_setup_value($selectedScene, 'act_number')) ?>">
            </label>
            <label class="field">Scene #
              <input name="scene_number" type="number" step="0.1" value="<?= h(sister_scene_setup_value($selectedScene, 'scene_number')) ?>">
            </label>
          </div>
          <label class="field">Location
            <input name="location" value="<?= h(sister_scene_setup_value($selectedScene, 'location')) ?>">
          </label>
        </div>
      </details>

      <details class="scene-setup-section" open>
        <summary>Pressure engine</summary>
        <div class="scene-setup-section-body">
          <label class="field">Summary
            <textarea name="summary" rows="3"><?= h(sister_scene_setup_value($selectedScene, 'summary')) ?></textarea>
          </label>
          <label class="field">Pressure
            <textarea name="pressure" rows="4"><?= h(sister_scene_setup_value($selectedScene, 'pressure')) ?></textarea>
          </label>
          <label class="field">Emotional core
            <textarea name="emotional_core" rows="3"><?= h(sister_scene_setup_value($selectedScene, 'emotional_core')) ?></textarea>
          </label>
          <label class="field">Exit state
            <textarea name="exit_state" rows="3"><?= h(sister_scene_setup_value($selectedScene, 'exit_state')) ?></textarea>
          </label>
          <label class="field">Song trigger
            <textarea name="song_trigger" rows="3"><?= h(sister_scene_setup_value($selectedScene, 'song_trigger')) ?></textarea>
          </label>
        </div>
      </details>

      <details class="scene-setup-section" open>
        <summary>Scene recipe</summary>
        <div class="scene-setup-section-body">
          <label class="field">Scene recipe
            <select name="parent_scene_recipe_id">
              <option value="">No scene recipe selected</option>
              <?php foreach ($recipes as $recipe): ?>
                <option value="<?= (int)$recipe['id'] ?>" <?= sister_scene_setup_selected($recipe['id'], $selectedRecipeId) ?>>
                  <?= h((string)$recipe['title']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </label>
          <?php if ($currentPlan): ?>
            <p class="help-text">Saved on current exchange plan: <?= h((string)$currentPlan['label']) ?></p>
          <?php else: ?>
            <p class="help-text">Saving a recipe here will create a current exchange plan for this scene.</p>
          <?php endif; ?>
          <?php if (!$recipes): ?>
            <div class="empty-state">
              <p>No recipes are available yet.</p>
              <div class="toolbar">
                <a class="btn" href="../index.php#recipes">Open recipe setup</a>
              </div>
            </div>
          <?php endif; ?>
        </div>
      </details>

      <details class="scene-setup-section">
        <summary>Witnesses & objects</summary>
        <div class="scene-setup-section-body">
          <label class="field">Public witnesses
            <textarea name="public_witnesses" rows="2"><?= h(sister_scene_setup_value($selectedScene, 'public_witnesses')) ?></textarea>
          </label>
          <div class="form-grid">
            <label class="field">Evidence object
              <input name="evidence_object" value="<?= h(sister_scene_setup_value($selectedScene, 'evidence_object')) ?>">
            </label>
            <label class="field">Deadline
              <input name="deadline" value="<?= h(sister_scene_setup_value($selectedScene, 'deadline')) ?>">
            </label>
          </div>
        </div>
      </details>

      <details class="scene-setup-section" open>
        <summary>Characters</summary>
        <div class="scene-setup-section-body">
          <?php if (!$characters): ?>
            <div class="empty-state">
              <p>No characters are available yet.</p>
              <div class="toolbar">
                <a class="btn" href="../index.php#characters">Open character setup</a>
              </div>
            </div>
          <?php else: ?>
            <div class="scene-character-list" data-scene-character-list>
              <?php foreach ($sceneCharacters as $index => $sceneCharacter): ?>
                <?php sister_scene_setup_character_row($index, $characters, $sceneCharacter, $index === 0); ?>
              <?php endforeach; ?>
            </div>
            <div class="empty-state <?= $sceneCharacters ? 'is-hidden' : '' ?>" data-scene-character-empty>
              No characters are assigned to this scene yet.
            </div>
            <div class="toolbar">
              <button class="btn" type="button" data-add-scene-character>Add character</button>
            </div>
            <template data-scene-character-template>
              <?php sister_scene_setup_character_row('__INDEX__', $characters, null, true); ?>
            </template>
          <?php endif; ?>
        </div>
      </details>

      <details class="scene-setup-section">
        <summary>Status</summary>
        <div class="scene-setup-section-body">
          <label class="field">Status
            <select name="status">
              <?php foreach ($basicStatuses as $status): ?>
                <option value="<?= h($status) ?>" <?= sister_scene_setup_selected($status, sister_scene_setup_value($selectedScene, 'status') ?: 'active') ?>>
                  <?= h($status) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </label>
        </div>
      </details>

      <div class="scene-setup-actions">
        <button class="btn primary" type="submit" name="action" value="<?= $isEditing ? 'save_sister_scene' : 'create_sister_scene' ?>">Save scene</button>
        <button class="btn" type="submit" name="action" value="save_sister_scene_set_active">Save and set active</button>
        <?php if ($isEditing): ?>
          <a class="btn" href="script.php?scene_id=<?= $selectedSceneId ?>">Open script</a>
        <?php endif; ?>
      </div>
    </form>

    <?php if ($isEditing): ?>
      <section class="panel">
        <div class="script-scene-heading">
          <p class="eyebrow">Scene status</p>
          <h2>Status: <?= h((string)($selectedScene['status'] ?? 'active')) ?></h2>
        </div>
        <form method="post" action="scene-setup.php?scene_id=<?= $selectedSceneId ?>" class="toolbar">
          <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="action" value="update_sister_scene_status">
          <input type="hidden" name="scene_id" value="<?= $selectedSceneId ?>">
          <?php foreach ($basicStatuses as $status): ?>
            <button class="btn <?= (string)($selectedScene['status'] ?? 'active') === $status ? 'primary' : '' ?>" type="submit" name="scene_status" value="<?= h($status) ?>" <?= (string)($selectedScene['status'] ?? 'active') === $status ? 'disabled' : '' ?>>
              <?= h(ucfirst($status)) ?>
            </button>
          <?php endforeach; ?>
        </form>
      </section>
    <?php endif; ?>

    <?php if ($isEditing && !$isActiveScene): ?>
      <form method="post" action="scene-setup.php?scene_id=<?= $selectedSceneId ?>" class="panel scene-active-panel">
        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="set_sister_active_scene">
        <input type="hidden" name="scene_id" value="<?= $selectedSceneId ?>">
        <button class="btn primary" type="submit">Set as active scene</button>
      </form>
    <?php endif; ?>

    <?php if ($isEditing): ?>
      <section class="panel">
        <div class="script-scene-heading">
          <p class="eyebrow">Danger zone</p>
          <h2>Delete scene</h2>
          <p class="muted">Remove this scene, its dialogue, exchange setup, recipe previews, and scene-specific character setup.</p>
        </div>
        <?php if ($finalConfirmDeleteScene): ?>
          <div class="toolbar">
            <span>Final confirmation: delete this scene permanently?</span>
            <form method="post" action="scene-setup.php?scene_id=<?= $selectedSceneId ?>">
              <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
              <input type="hidden" name="action" value="delete_sister_scene">
              <input type="hidden" name="scene_id" value="<?= $selectedSceneId ?>">
              <input type="hidden" name="delete_confirm_step" value="final">
              <button class="btn danger" type="submit">Delete permanently</button>
            </form>
            <a class="btn" href="scene-setup.php?scene_id=<?= $selectedSceneId ?>">Cancel</a>
          </div>
        <?php elseif ($confirmDeleteScene): ?>
          <div class="toolbar">
            <span>First confirmation: this cannot be undone from this screen.</span>
            <a class="btn danger" href="scene-setup.php?scene_id=<?= $selectedSceneId ?>&final_confirm_delete_scene=1">Continue to final confirm</a>
            <a class="btn" href="scene-setup.php?scene_id=<?= $selectedSceneId ?>">Cancel</a>
          </div>
        <?php else: ?>
          <div class="toolbar">
            <a class="btn danger" href="scene-setup.php?scene_id=<?= $selectedSceneId ?>&confirm_delete_scene=1">Delete scene</a>
          </div>
        <?php endif; ?>
      </section>
    <?php endif; ?>
  </main>
  <div id="toast" class="toast" role="status" aria-live="polite"></div>
  <script src="../assets/js/app.js"></script>
  <script src="<?= h(sister_site_asset_url('assets/js/sister-site.js')) ?>"></script>
<?php sister_site_page_end(); ?>
