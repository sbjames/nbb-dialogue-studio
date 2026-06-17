<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/exchange-actions.php';

sister_site_require_admin();
Repository::ensureRevisionTables();
Repository::ensureExchangeTables();

function sister_exchange_setup_selected(int|string|null $a, int|string|null $b): string
{
    return (string)$a === (string)$b ? 'selected' : '';
}

function sister_exchange_setup_redirect(int $sceneId, int $exchangeId = 0): void
{
    $url = 'script.php' . ($sceneId > 0 ? '?scene_id=' . $sceneId : '');
    if ($exchangeId > 0) {
        $url .= '#exchange-' . $exchangeId;
    }
    header('Location: ' . $url);
    exit;
}

function sister_exchange_setup_recipe_redirect(int $sceneId, int $exchangeId): void
{
    header('Location: exchange_recipe.php?scene_id=' . $sceneId . '&exchange_id=' . $exchangeId . '#recipe-builder');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $sceneId = (int)($_POST['scene_id'] ?? 0);
    try {
        if ((string)($_POST['action'] ?? '') !== 'create_sister_exchange') {
            throw new RuntimeException('Unknown exchange setup action.');
        }
        $planId = (int)($_POST['plan_id'] ?? 0);
        [$position, $relativeExchangeId] = sister_exchange_parse_position((string)($_POST['position'] ?? 'end:0'));
        if ($sceneId <= 0 || !Repository::findScene($sceneId)) {
            throw new RuntimeException('Scene is required.');
        }
        $exchangeId = sister_exchange_create($planId, $sceneId, $position, $relativeExchangeId, $_POST);
        if (!empty($_POST['open_recipe_builder'])) {
            $_SESSION['flash_success'] = 'Added a new exchange. Create its recipe next.';
            sister_exchange_setup_recipe_redirect($sceneId, $exchangeId);
        }
        $_SESSION['flash_success'] = 'Added a new exchange.';
        sister_exchange_setup_redirect($sceneId, $exchangeId);
    } catch (Throwable $e) {
        $_SESSION['flash_error'] = $e->getMessage();
    }
    header('Location: exchange-setup.php' . ($sceneId > 0 ? '?scene_id=' . $sceneId : ''));
    exit;
}

$scenes = Repository::getAllScenes();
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
$exchanges = $plan['exchanges'] ?? [];
$requestedPosition = (string)($_GET['position'] ?? 'end');
$requestedExchangeId = (int)($_GET['exchange_id'] ?? 0);
$selectedPositionValue = sister_exchange_position_value($requestedPosition, $requestedExchangeId);
$basicStatuses = ['active', 'experimental', 'deprecated', 'locked'];
$flashError = $_SESSION['flash_error'] ?? '';
$flashSuccess = $_SESSION['flash_success'] ?? '';
unset($_SESSION['flash_error'], $_SESSION['flash_success']);

sister_site_page_start('New Exchange Setup', 'script');
?>
  <main class="main script-main exchange-setup-main">
    <?php if ($flashError): ?><div class="alert danger"><?= h($flashError) ?></div><?php endif; ?>
    <?php if ($flashSuccess): ?><div class="alert success"><?= h($flashSuccess) ?></div><?php endif; ?>

    <section class="panel script-scene-panel">
      <div class="script-scene-heading">
        <p class="eyebrow">New exchange</p>
        <h1><?= h($selectedScene['title'] ?? 'No scene yet') ?></h1>
        <?php if ($plan): ?>
          <p class="muted"><?= h((string)$plan['label']) ?></p>
        <?php endif; ?>
      </div>
      <form method="get" action="exchange-setup.php" class="scene-select-form">
        <label class="field">Scene
          <select name="scene_id" onchange="this.form.submit()">
            <?php foreach ($scenes as $scene): ?>
              <option value="<?= (int)$scene['id'] ?>" <?= sister_exchange_setup_selected($scene['id'], $selectedSceneId) ?>>
                <?= h((string)$scene['title']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </label>
        <button class="btn" type="submit">View scene</button>
      </form>
    </section>

    <?php if (!$selectedScene): ?>
      <section class="panel">
        <div class="empty-state">No scenes are available yet.</div>
      </section>
    <?php elseif (!$plan): ?>
      <section class="panel">
        <div class="empty-state">No current exchange plan is saved for this scene yet.</div>
      </section>
    <?php else: ?>
      <section class="panel exchange-setup-panel">
        <div class="section-header">
          <div>
            <p class="eyebrow">Placement and setup</p>
            <h2>Add new exchange</h2>
            <p class="muted">Place it at the end, above an exchange, or below an exchange.</p>
          </div>
          <div class="cluster">
            <a class="btn" href="exchange_recipe.php?scene_id=<?= $selectedSceneId ?>">Recipes for existing exchanges</a>
            <a class="btn" href="script.php?scene_id=<?= $selectedSceneId ?>">Back to script</a>
          </div>
        </div>

        <form method="post" action="exchange-setup.php" class="exchange-setup-form">
          <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="action" value="create_sister_exchange">
          <input type="hidden" name="scene_id" value="<?= $selectedSceneId ?>">
          <input type="hidden" name="plan_id" value="<?= (int)$plan['id'] ?>">

          <label class="field">Position
            <select name="position">
              <option value="end:0" <?= sister_exchange_setup_selected($selectedPositionValue, 'end:0') ?>>At end of current plan</option>
              <?php foreach ($exchanges as $exchange): ?>
                <?php
                  $exchangeId = (int)$exchange['id'];
                  $exchangeLabel = 'Exchange ' . (int)$exchange['exchange_order'] . ' - ' . (string)$exchange['label'];
                ?>
                <option value="above:<?= $exchangeId ?>" <?= sister_exchange_setup_selected($selectedPositionValue, 'above:' . $exchangeId) ?>>
                  Above <?= h($exchangeLabel) ?>
                </option>
                <option value="below:<?= $exchangeId ?>" <?= sister_exchange_setup_selected($selectedPositionValue, 'below:' . $exchangeId) ?>>
                  Below <?= h($exchangeLabel) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </label>

          <div class="form-grid">
            <label class="field">Label
              <input name="label" placeholder="Exchange <?= count($exchanges) + 1 ?>">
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
          <label class="field">Status
            <select name="status">
              <?php foreach ($basicStatuses as $status): ?>
                <option value="<?= h($status) ?>"><?= h($status) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label class="checkbox">
            <input type="checkbox" name="open_recipe_builder" value="1" checked>
            After creating the exchange, open its recipe builder
          </label>
          <div class="dialogue-actions">
            <a class="btn" href="script.php?scene_id=<?= $selectedSceneId ?>">Cancel</a>
            <button class="btn primary" type="submit">Create exchange</button>
          </div>
        </form>
      </section>
    <?php endif; ?>
  </main>
<?php sister_site_page_end(); ?>
