<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/exchange-actions.php';

sister_site_require_admin();
Repository::ensureRevisionTables();
Repository::ensureExchangeTables();

function sister_exchange_recipe_selected(int|string|null $a, int|string|null $b): string
{
    return (string)$a === (string)$b ? 'selected' : '';
}

function sister_exchange_recipe_checked(mixed $value): string
{
    return $value ? 'checked' : '';
}

function sister_exchange_recipe_json_lines_text(?string $value): string
{
    $decoded = json_decode((string)$value, true);
    if (is_array($decoded)) {
        return implode("\n", array_map(fn($item) => is_scalar($item) ? (string)$item : json_encode($item, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $decoded));
    }
    return trim((string)$value);
}

function sister_exchange_recipe_redirect(int $sceneId, int $exchangeId, string $anchor = 'recipe-builder'): void
{
    $url = 'exchange_recipe.php';
    $query = [];
    if ($sceneId > 0) {
        $query['scene_id'] = $sceneId;
    }
    if ($exchangeId > 0) {
        $query['exchange_id'] = $exchangeId;
    }
    if ($query) {
        $url .= '?' . http_build_query($query);
    }
    if ($anchor !== '') {
        $url .= '#' . $anchor;
    }
    header('Location: ' . $url);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string)($_POST['action'] ?? '');
    $sceneId = (int)($_POST['scene_id'] ?? 0);
    $exchangeId = (int)($_POST['exchange_id'] ?? 0);
    try {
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

        if ($action === 'save_sister_exchange_recipe') {
            $makeCurrent = !empty($_POST['make_current']);
            Repository::saveExchangeRecipe($exchangeId, $_POST, 'web-ui', $makeCurrent);
            $_SESSION['flash_success'] = 'Saved a new recipe for Exchange ' . (string)$exchange['exchange_order'] . '.';
            sister_exchange_recipe_redirect($sceneId, $exchangeId, 'recipes');
        }

        if ($action === 'set_sister_exchange_recipe_current') {
            $recipeId = (int)($_POST['recipe_id'] ?? 0);
            if ($recipeId <= 0) {
                throw new RuntimeException('Recipe is required.');
            }
            sister_exchange_set_current_recipe($exchangeId, $recipeId);
            $_SESSION['flash_success'] = 'Set current recipe for Exchange ' . (string)$exchange['exchange_order'] . '.';
            sister_exchange_recipe_redirect($sceneId, $exchangeId, 'recipes');
        }

        throw new RuntimeException('Unknown exchange recipe action.');
    } catch (Throwable $e) {
        $_SESSION['flash_error'] = $e->getMessage();
    }
    sister_exchange_recipe_redirect($sceneId, $exchangeId);
}

$scenes = Repository::getAllScenes();
$exchangeTemplates = Repository::getExchangeRecipeTemplates(false);
$requestedSceneId = isset($_GET['scene_id']) ? (int)$_GET['scene_id'] : 0;
$requestedExchangeId = isset($_GET['exchange_id']) ? (int)$_GET['exchange_id'] : 0;
$requestedExchange = $requestedExchangeId > 0 ? Repository::findExchangeById($requestedExchangeId) : null;
$activeSceneId = Repository::getCurrentSceneId();
$selectedScene = null;
$pageError = '';

if ($requestedExchange) {
    if ($requestedSceneId > 0 && (int)$requestedExchange['scene_id'] !== $requestedSceneId) {
        $pageError = 'That exchange does not belong to the selected scene.';
    } else {
        $requestedSceneId = (int)$requestedExchange['scene_id'];
    }
}
if ($requestedSceneId > 0) {
    $selectedScene = Repository::findScene($requestedSceneId);
}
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
$selectedExchange = null;
foreach ($exchanges as $exchangeOption) {
    if ($requestedExchange && (int)$exchangeOption['id'] === (int)$requestedExchange['id']) {
        $selectedExchange = $exchangeOption;
        break;
    }
}
if (!$selectedExchange && $exchanges) {
    $selectedExchange = $exchanges[0];
}
$selectedExchangeId = $selectedExchange ? (int)$selectedExchange['id'] : 0;
$exchangeRecipes = $selectedExchangeId > 0 ? (Repository::exchangeRecipeListMap([$selectedExchangeId])[$selectedExchangeId] ?? []) : [];
$hasCurrentRecipe = false;
foreach ($exchangeRecipes as $recipe) {
    if (!empty($recipe['is_current'])) {
        $hasCurrentRecipe = true;
        break;
    }
}
$exchangeRelationships = ['starts', 'intensifies', 'complicates', 'reverses', 'delays', 'fulfills', 'transitions'];
$flashError = trim((string)($_SESSION['flash_error'] ?? ''));
$flashSuccess = trim((string)($_SESSION['flash_success'] ?? ''));
unset($_SESSION['flash_error'], $_SESSION['flash_success']);
if ($pageError !== '') {
    $flashError = $flashError !== '' ? $flashError . ' ' . $pageError : $pageError;
}

sister_site_page_start('Exchange Recipe', 'exchange-recipe');
?>
  <main class="main script-main exchange-recipe-main">
    <?php if ($flashError): ?><div class="alert danger"><?= h($flashError) ?></div><?php endif; ?>
    <?php if ($flashSuccess): ?><div class="alert success"><?= h($flashSuccess) ?></div><?php endif; ?>

    <section class="panel script-scene-panel">
      <div class="script-scene-heading">
        <p class="eyebrow">Exchange recipe</p>
        <h1><?= h($selectedScene['title'] ?? 'No scene yet') ?></h1>
        <?php if ($plan): ?>
          <p class="muted"><?= h((string)$plan['label']) ?> · Parent scene recipe: <?= h((string)(($plan['parent_scene_recipe_title'] ?? '') ?: 'Not selected')) ?></p>
        <?php endif; ?>
      </div>
      <form method="get" action="exchange_recipe.php" class="scene-select-form">
        <label class="field">Scene
          <select name="scene_id" onchange="this.form.submit()">
            <?php foreach ($scenes as $scene): ?>
              <option value="<?= (int)$scene['id'] ?>" <?= sister_exchange_recipe_selected($scene['id'], $selectedSceneId) ?>>
                <?= h((string)$scene['title']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="field">Exchange
          <select name="exchange_id" <?= $exchanges ? '' : 'disabled' ?>>
            <?php foreach ($exchanges as $exchangeOption): ?>
              <option value="<?= (int)$exchangeOption['id'] ?>" <?= sister_exchange_recipe_selected($exchangeOption['id'], $selectedExchangeId) ?>>
                Exchange <?= (int)$exchangeOption['exchange_order'] ?> - <?= h((string)$exchangeOption['label']) ?>
              </option>
            <?php endforeach; ?>
            <?php if (!$exchanges): ?>
              <option value="">No exchanges yet</option>
            <?php endif; ?>
          </select>
        </label>
        <button class="btn" type="submit">Open</button>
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
    <?php elseif (!$selectedExchange): ?>
      <section class="panel">
        <div class="empty-state">The current exchange plan has no exchanges yet.</div>
        <div class="script-bottom-actions">
          <a class="btn primary" href="exchange-setup.php?scene_id=<?= $selectedSceneId ?>">Add new exchange</a>
        </div>
      </section>
    <?php else: ?>
      <section class="panel exchange-recipe-context">
        <div class="section-header">
          <div>
            <p class="eyebrow">Selected exchange</p>
            <h2>Exchange <?= (int)$selectedExchange['exchange_order'] ?>: <?= h((string)$selectedExchange['label']) ?></h2>
            <p class="muted"><?= h(compact_text((string)($selectedExchange['summary'] ?: $selectedExchange['local_pressure']), 360)) ?></p>
          </div>
          <div class="script-stats">
            <span class="badge"><?= count($exchangeRecipes) ?> saved recipes</span>
            <?php if ($hasCurrentRecipe): ?><span class="badge">Current selected</span><?php endif; ?>
          </div>
        </div>
        <div class="exchange-plan-grid">
          <p><strong>Local pressure:</strong> <?= h(compact_text((string)($selectedExchange['local_pressure'] ?? ''), 360)) ?></p>
          <p><strong>Emotional core:</strong> <?= h(compact_text((string)($selectedExchange['emotional_core'] ?? ''), 280)) ?></p>
          <p><strong>Entry state:</strong> <?= h(compact_text((string)($selectedExchange['entry_state'] ?? ''), 260)) ?></p>
          <p><strong>Exit state:</strong> <?= h(compact_text((string)($selectedExchange['exit_state'] ?? ''), 260)) ?></p>
          <p><strong>Required pivot:</strong> <?= h(compact_text((string)($selectedExchange['required_pivot'] ?? ''), 320)) ?></p>
          <p><strong>Song pressure:</strong> <?= h(compact_text((string)($selectedExchange['song_pressure'] ?? ''), 260)) ?></p>
        </div>
        <div class="toolbar">
          <a class="btn" href="script.php?scene_id=<?= $selectedSceneId ?>#exchange-<?= $selectedExchangeId ?>">Back to script</a>
          <a class="btn" href="#recipe-builder">Create recipe</a>
        </div>
      </section>

      <section class="panel exchange-recipe-builder" id="recipe-builder">
        <div class="section-header">
          <div>
            <p class="eyebrow">Attach recipe</p>
            <h2>Create an exchange recipe</h2>
            <p class="muted">Saving creates a new recipe row for this exchange. It does not edit an existing recipe.</p>
          </div>
        </div>
        <form method="post" action="exchange_recipe.php?scene_id=<?= $selectedSceneId ?>&exchange_id=<?= $selectedExchangeId ?>#recipes" class="exchange-setup-form recipe-builder-form" data-exchange-recipe-form data-has-saved-recipe="0">
          <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="action" value="save_sister_exchange_recipe">
          <input type="hidden" name="scene_id" value="<?= $selectedSceneId ?>">
          <input type="hidden" name="exchange_id" value="<?= $selectedExchangeId ?>">
          <input type="hidden" name="parent_scene_recipe_id" value="<?= h((string)($plan['parent_scene_recipe_id'] ?? '')) ?>">

          <div class="form-grid">
            <label class="field">Template
              <select name="template_id" data-exchange-template-select>
                <option value="">Custom / none</option>
                <?php foreach ($exchangeTemplates as $template): ?>
                  <option
                    value="<?= (int)$template['id'] ?>"
                    data-template-label="<?= h((string)($template['label'] ?: $template['title'])) ?>"
                    data-template-use-for="<?= h((string)($template['use_for'] ?? '')) ?>"
                    data-template-beats="<?= h(sister_exchange_recipe_json_lines_text($template['beats_json'] ?? null)) ?>"
                    data-template-required-pivot="<?= h((string)($template['required_pivot'] ?? '')) ?>"
                    data-template-risk-notes="<?= h((string)($template['risk_notes'] ?? '')) ?>"
                  ><?= h((string)$template['title']) ?></option>
                <?php endforeach; ?>
              </select>
            </label>
            <label class="field">Serves scene recipe by
              <select name="relationship_to_scene_recipe">
                <?php foreach ($exchangeRelationships as $relationship): ?>
                  <option value="<?= h($relationship) ?>" <?= sister_exchange_recipe_selected($relationship, 'intensifies') ?>><?= h($relationship) ?></option>
                <?php endforeach; ?>
              </select>
            </label>
          </div>

          <div class="form-grid">
            <label class="field">Category
              <input name="category" value="exchange_recipe">
            </label>
            <label class="field">Tone intensity
              <input name="tone_intensity" placeholder="gentle, sharp, escalating">
            </label>
          </div>
          <div class="form-grid">
            <label class="field">UI prefix
              <input name="ui_prefix" placeholder="[COMEDY]">
            </label>
            <label class="field">Default A/B shape
              <input name="default_a_act" placeholder="A tries to smooth things over">
            </label>
          </div>
          <label class="field">Default B response
            <input name="default_b_response" placeholder="B makes the practical interruption unavoidable">
          </label>
          <label class="field">Label
            <input name="label" data-recipe-field="label" placeholder="[COMEDY] Smooth intent to practical interruption">
          </label>
          <label class="field">Use for
            <textarea name="use_for" data-recipe-field="use_for" rows="3"></textarea>
          </label>
          <label class="field">Beats, one per line
            <textarea name="beats" data-recipe-field="beats" rows="6"></textarea>
          </label>
          <label class="field">Required pivot
            <textarea name="required_pivot" data-recipe-field="required_pivot" rows="3"><?= h((string)($selectedExchange['required_pivot'] ?? '')) ?></textarea>
          </label>
          <label class="field">Tailored beats
            <textarea name="tailored_beats" rows="5"></textarea>
          </label>
          <label class="field">Pressure path
            <textarea name="pressure_path" rows="4"></textarea>
          </label>
          <label class="field">Risk notes
            <textarea name="risk_notes" data-recipe-field="risk_notes" rows="3"></textarea>
          </label>
          <label class="checkbox">
            <input type="checkbox" name="make_current" value="1" <?= sister_exchange_recipe_checked(true) ?>>
            Make this the current recipe for the exchange
          </label>
          <div class="dialogue-actions">
            <a class="btn" href="script.php?scene_id=<?= $selectedSceneId ?>#exchange-<?= $selectedExchangeId ?>">Cancel</a>
            <button class="btn primary" type="submit">Save exchange recipe</button>
          </div>
        </form>
      </section>

      <section class="panel" id="recipes">
        <div class="section-header">
          <div>
            <p class="eyebrow">Saved recipes</p>
            <h2>Exchange recipe history</h2>
          </div>
        </div>
        <?php if (!$exchangeRecipes): ?>
          <div class="empty-state">No exchange recipes saved yet.</div>
        <?php else: ?>
          <div class="exchange-recipe-list">
            <?php foreach ($exchangeRecipes as $exchangeRecipe): ?>
              <?php
                $recipeIsCurrent = !empty($exchangeRecipe['is_current']);
                $recipeFields = [
                    'Use for' => (string)($exchangeRecipe['use_for'] ?? ''),
                    'Beats' => sister_exchange_recipe_json_lines_text($exchangeRecipe['beats_json'] ?? null),
                    'Required pivot' => (string)($exchangeRecipe['required_pivot'] ?? ''),
                    'Tailored beats' => sister_exchange_recipe_json_lines_text($exchangeRecipe['tailored_beats'] ?? null),
                    'Pressure path' => sister_exchange_recipe_json_lines_text($exchangeRecipe['pressure_path'] ?? null),
                    'Risk notes' => sister_exchange_recipe_json_lines_text($exchangeRecipe['risk_notes'] ?? null),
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
                      <form method="post" action="exchange_recipe.php?scene_id=<?= $selectedSceneId ?>&exchange_id=<?= $selectedExchangeId ?>#recipes" class="inline-action-form">
                        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                        <input type="hidden" name="action" value="set_sister_exchange_recipe_current">
                        <input type="hidden" name="scene_id" value="<?= $selectedSceneId ?>">
                        <input type="hidden" name="exchange_id" value="<?= $selectedExchangeId ?>">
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
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>
    <?php endif; ?>
  </main>
  <div id="toast" class="toast" role="status" aria-live="polite"></div>
  <script src="../assets/js/app.js"></script>
<?php sister_site_page_end(); ?>
