<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/exchange-actions.php';

sister_site_require_admin();
Repository::ensureRevisionTables();
Repository::ensureExchangeTables();

function sister_exchange_recipe_editor_selected(int|string|null $a, int|string|null $b): string
{
    return (string)$a === (string)$b ? 'selected' : '';
}

function sister_exchange_recipe_editor_checked(mixed $value): string
{
    return $value ? 'checked' : '';
}

function sister_exchange_recipe_editor_json_lines_text(?string $value): string
{
    $decoded = json_decode((string)$value, true);
    if (is_array($decoded)) {
        return implode("\n", array_map(
            fn($item) => is_scalar($item) ? (string)$item : json_encode($item, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            $decoded
        ));
    }
    return trim((string)$value);
}

function sister_exchange_recipe_editor_url(int $sceneId = 0, int $exchangeId = 0, array $extra = [], string $anchor = ''): string
{
    $query = [];
    if ($sceneId > 0) {
        $query['scene_id'] = $sceneId;
    }
    if ($exchangeId > 0) {
        $query['exchange_id'] = $exchangeId;
    }
    foreach ($extra as $key => $value) {
        if ($value === null || $value === '' || $value === false) {
            continue;
        }
        $query[(string)$key] = $value;
    }
    $url = 'exchange-recipe-editor.php';
    if ($query) {
        $url .= '?' . http_build_query($query);
    }
    if ($anchor !== '') {
        $url .= '#' . $anchor;
    }
    return $url;
}

function sister_exchange_recipe_editor_redirect(int $sceneId = 0, int $exchangeId = 0, array $extra = [], string $anchor = ''): void
{
    header('Location: ' . sister_exchange_recipe_editor_url($sceneId, $exchangeId, $extra, $anchor));
    exit;
}

function sister_exchange_recipe_editor_hidden_state(array $state): void
{
    foreach ($state as $key => $value) {
        if ($value === null || $value === '') {
            continue;
        }
        echo '<input type="hidden" name="' . h((string)$key) . '" value="' . h((string)$value) . '">' . "\n";
    }
}

function sister_exchange_recipe_editor_recipe_values(?array $recipe, ?array $template, ?array $exchange, ?array $plan): array
{
    $values = [
        'template_id' => '',
        'relationship_to_scene_recipe' => 'intensifies',
        'label' => '',
        'category' => 'exchange_recipe',
        'ui_prefix' => '',
        'tone_intensity' => '',
        'scene_modes' => '',
        'use_for' => '',
        'beats' => '',
        'required_pivot' => trim((string)($exchange['required_pivot'] ?? '')),
        'comedy_engine' => '',
        'default_a_act' => '',
        'default_b_response' => '',
        'tailored_beats' => '',
        'pressure_path' => '',
        'risk_notes' => '',
        'make_current' => true,
        'parent_scene_recipe_id' => (string)($plan['parent_scene_recipe_id'] ?? ''),
    ];

    if ($template) {
        $values = array_merge($values, [
            'template_id' => (string)($template['id'] ?? ''),
            'label' => (string)(($template['label'] ?? '') ?: ($template['title'] ?? '')),
            'category' => (string)($template['category'] ?? 'exchange_recipe'),
            'ui_prefix' => (string)($template['ui_prefix'] ?? ''),
            'tone_intensity' => (string)($template['tone_intensity'] ?? ''),
            'scene_modes' => sister_exchange_recipe_editor_json_lines_text($template['scene_modes_json'] ?? null),
            'use_for' => (string)($template['use_for'] ?? ''),
            'beats' => sister_exchange_recipe_editor_json_lines_text($template['beats_json'] ?? null),
            'required_pivot' => (string)($template['required_pivot'] ?? $values['required_pivot']),
            'comedy_engine' => sister_exchange_recipe_editor_json_lines_text($template['comedy_engine_json'] ?? null),
            'default_a_act' => (string)($template['default_a_act'] ?? ''),
            'default_b_response' => (string)($template['default_b_response'] ?? ''),
            'risk_notes' => sister_exchange_recipe_editor_json_lines_text($template['risk_notes'] ?? null),
        ]);
    }

    if ($recipe) {
        $values = array_merge($values, [
            'template_id' => (string)($recipe['template_id'] ?? ''),
            'relationship_to_scene_recipe' => (string)($recipe['relationship_to_scene_recipe'] ?? 'intensifies'),
            'label' => (string)($recipe['label'] ?? ''),
            'category' => (string)($recipe['category'] ?? 'exchange_recipe'),
            'ui_prefix' => (string)($recipe['ui_prefix'] ?? ''),
            'tone_intensity' => (string)($recipe['tone_intensity'] ?? ''),
            'scene_modes' => sister_exchange_recipe_editor_json_lines_text($recipe['scene_modes_json'] ?? null),
            'use_for' => (string)($recipe['use_for'] ?? ''),
            'beats' => sister_exchange_recipe_editor_json_lines_text($recipe['beats_json'] ?? null),
            'required_pivot' => (string)($recipe['required_pivot'] ?? ''),
            'comedy_engine' => sister_exchange_recipe_editor_json_lines_text($recipe['comedy_engine_json'] ?? null),
            'default_a_act' => (string)($recipe['default_a_act'] ?? ''),
            'default_b_response' => (string)($recipe['default_b_response'] ?? ''),
            'tailored_beats' => sister_exchange_recipe_editor_json_lines_text($recipe['tailored_beats'] ?? null),
            'pressure_path' => sister_exchange_recipe_editor_json_lines_text($recipe['pressure_path'] ?? null),
            'risk_notes' => sister_exchange_recipe_editor_json_lines_text($recipe['risk_notes'] ?? null),
            'make_current' => !empty($recipe['is_current']),
            'parent_scene_recipe_id' => (string)($recipe['parent_scene_recipe_id'] ?? $values['parent_scene_recipe_id']),
        ]);
    }

    return $values;
}

function sister_exchange_recipe_editor_template_values(?array $template): array
{
    $values = [
        'title' => '',
        'slug' => '',
        'label' => '',
        'category' => 'exchange_recipe',
        'ui_prefix' => '',
        'tone_intensity' => '',
        'scene_modes' => '',
        'use_for' => '',
        'beats' => '',
        'required_pivot' => '',
        'comedy_engine' => '',
        'default_a_act' => '',
        'default_b_response' => '',
        'risk_notes' => '',
        'is_active' => true,
    ];

    if ($template) {
        $values = array_merge($values, [
            'title' => (string)($template['title'] ?? ''),
            'slug' => (string)($template['slug'] ?? ''),
            'label' => (string)(($template['label'] ?? '') ?: ($template['title'] ?? '')),
            'category' => (string)($template['category'] ?? 'exchange_recipe'),
            'ui_prefix' => (string)($template['ui_prefix'] ?? ''),
            'tone_intensity' => (string)($template['tone_intensity'] ?? ''),
            'scene_modes' => sister_exchange_recipe_editor_json_lines_text($template['scene_modes_json'] ?? null),
            'use_for' => (string)($template['use_for'] ?? ''),
            'beats' => sister_exchange_recipe_editor_json_lines_text($template['beats_json'] ?? null),
            'required_pivot' => (string)($template['required_pivot'] ?? ''),
            'comedy_engine' => sister_exchange_recipe_editor_json_lines_text($template['comedy_engine_json'] ?? null),
            'default_a_act' => (string)($template['default_a_act'] ?? ''),
            'default_b_response' => (string)($template['default_b_response'] ?? ''),
            'risk_notes' => sister_exchange_recipe_editor_json_lines_text($template['risk_notes'] ?? null),
            'is_active' => !empty($template['is_active']),
        ]);
    }

    return $values;
}

function sister_exchange_recipe_editor_apply_template_prefill(array $values, array $source): array
{
    $map = [
        'prefill_title' => 'title',
        'prefill_slug' => 'slug',
        'prefill_label' => 'label',
        'prefill_category' => 'category',
        'prefill_ui_prefix' => 'ui_prefix',
        'prefill_tone_intensity' => 'tone_intensity',
        'prefill_scene_modes' => 'scene_modes',
        'prefill_use_for' => 'use_for',
        'prefill_beats' => 'beats',
        'prefill_required_pivot' => 'required_pivot',
        'prefill_comedy_engine' => 'comedy_engine',
        'prefill_default_a_act' => 'default_a_act',
        'prefill_default_b_response' => 'default_b_response',
        'prefill_risk_notes' => 'risk_notes',
    ];
    foreach ($map as $queryKey => $fieldKey) {
        if (!array_key_exists($queryKey, $source)) {
            continue;
        }
        $value = trim((string)$source[$queryKey]);
        if ($value !== '') {
            $values[$fieldKey] = $value;
        }
    }
    return $values;
}

function sister_exchange_recipe_editor_recipe_fields(array $recipe): array
{
    return [
        'Use for' => (string)($recipe['use_for'] ?? ''),
        'Beats' => sister_exchange_recipe_editor_json_lines_text($recipe['beats_json'] ?? null),
        'Required pivot' => (string)($recipe['required_pivot'] ?? ''),
        'Tailored beats' => sister_exchange_recipe_editor_json_lines_text($recipe['tailored_beats'] ?? null),
        'Pressure path' => sister_exchange_recipe_editor_json_lines_text($recipe['pressure_path'] ?? null),
        'Risk notes' => sister_exchange_recipe_editor_json_lines_text($recipe['risk_notes'] ?? null),
    ];
}

function sister_exchange_recipe_editor_template_fields(array $template): array
{
    return [
        'Use for' => (string)($template['use_for'] ?? ''),
        'Beats' => sister_exchange_recipe_editor_json_lines_text($template['beats_json'] ?? null),
        'Required pivot' => (string)($template['required_pivot'] ?? ''),
        'Scene modes' => sister_exchange_recipe_editor_json_lines_text($template['scene_modes_json'] ?? null),
        'Comedy engine' => sister_exchange_recipe_editor_json_lines_text($template['comedy_engine_json'] ?? null),
        'Risk notes' => sister_exchange_recipe_editor_json_lines_text($template['risk_notes'] ?? null),
    ];
}

$requestedSceneId = isset($_GET['scene_id']) ? (int)$_GET['scene_id'] : 0;
$requestedExchangeId = isset($_GET['exchange_id']) ? (int)$_GET['exchange_id'] : 0;
$editRecipeId = isset($_GET['edit_recipe_id']) ? (int)$_GET['edit_recipe_id'] : 0;
$editTemplateId = isset($_GET['edit_template_id']) ? (int)$_GET['edit_template_id'] : 0;
$prefillTemplateId = isset($_GET['prefill_template_id']) ? (int)$_GET['prefill_template_id'] : 0;
$confirmDeleteRecipeId = isset($_GET['confirm_delete_recipe_id']) ? (int)$_GET['confirm_delete_recipe_id'] : 0;
$confirmDeleteTemplateId = isset($_GET['confirm_delete_template_id']) ? (int)$_GET['confirm_delete_template_id'] : 0;
$searchQuery = trim((string)($_GET['q'] ?? ''));
$searchScope = (string)($_GET['search_scope'] ?? 'all');
$searchScope = in_array($searchScope, ['all', 'scene', 'exchange'], true) ? $searchScope : 'all';
$resultType = (string)($_GET['result_type'] ?? 'all');
$resultType = in_array($resultType, ['all', 'recipes', 'templates'], true) ? $resultType : 'all';
$templatesActiveOnly = !empty($_GET['templates_active_only']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string)($_POST['action'] ?? '');
    $sceneId = (int)($_POST['scene_id'] ?? 0);
    $exchangeId = (int)($_POST['exchange_id'] ?? 0);
    $extraState = [
        'q' => trim((string)($_POST['q'] ?? '')),
        'search_scope' => (string)($_POST['search_scope'] ?? 'all'),
        'result_type' => (string)($_POST['result_type'] ?? 'all'),
        'templates_active_only' => !empty($_POST['templates_active_only']) ? '1' : '',
    ];

    try {
        if (in_array($action, [
            'save_sister_exchange_recipe',
            'update_sister_exchange_recipe',
            'set_sister_exchange_recipe_current',
            'duplicate_sister_exchange_recipe',
            'delete_sister_exchange_recipe',
        ], true)) {
            if ($exchangeId <= 0) {
                throw new RuntimeException('Exchange is required.');
            }
            $exchange = Repository::findExchangeById($exchangeId);
            if (!$exchange) {
                throw new RuntimeException('Exchange not found.');
            }
            $sceneId = $sceneId > 0 ? $sceneId : (int)$exchange['scene_id'];
            if ($sceneId !== (int)$exchange['scene_id']) {
                throw new RuntimeException('Exchange does not belong to this scene.');
            }

            if ($action === 'save_sister_exchange_recipe') {
                $recipeId = Repository::saveExchangeRecipe($exchangeId, $_POST, 'web-ui', !empty($_POST['make_current']));
                $_SESSION['flash_success'] = 'Saved a new recipe for Exchange ' . (string)$exchange['exchange_order'] . '.';
                sister_exchange_recipe_editor_redirect($sceneId, $exchangeId, $extraState + ['edit_recipe_id' => $recipeId], 'recipe-form');
            }

            if ($action === 'update_sister_exchange_recipe') {
                $recipeId = (int)($_POST['recipe_id'] ?? 0);
                if ($recipeId <= 0) {
                    throw new RuntimeException('Recipe is required.');
                }
                Repository::updateExchangeRecipe($exchangeId, $recipeId, $_POST, 'web-ui');
                if (!empty($_POST['make_current'])) {
                    sister_exchange_set_current_recipe($exchangeId, $recipeId);
                }
                $_SESSION['flash_success'] = 'Updated recipe for Exchange ' . (string)$exchange['exchange_order'] . '.';
                sister_exchange_recipe_editor_redirect($sceneId, $exchangeId, $extraState + ['edit_recipe_id' => $recipeId], 'recipe-form');
            }

            if ($action === 'set_sister_exchange_recipe_current') {
                $recipeId = (int)($_POST['recipe_id'] ?? 0);
                sister_exchange_set_current_recipe($exchangeId, $recipeId);
                $_SESSION['flash_success'] = 'Set current recipe for Exchange ' . (string)$exchange['exchange_order'] . '.';
                sister_exchange_recipe_editor_redirect($sceneId, $exchangeId, $extraState, 'recipes');
            }

            if ($action === 'duplicate_sister_exchange_recipe') {
                $recipeId = (int)($_POST['recipe_id'] ?? 0);
                $newRecipeId = Repository::duplicateExchangeRecipe($recipeId, $exchangeId, 'web-ui', false);
                $_SESSION['flash_success'] = 'Duplicated recipe for Exchange ' . (string)$exchange['exchange_order'] . '.';
                sister_exchange_recipe_editor_redirect($sceneId, $exchangeId, $extraState + ['edit_recipe_id' => $newRecipeId], 'recipe-form');
            }

            if ($action === 'delete_sister_exchange_recipe') {
                $recipeId = (int)($_POST['recipe_id'] ?? 0);
                $confirmId = (int)($_POST['confirm_delete_recipe_id'] ?? 0);
                if ($recipeId <= 0 || $recipeId !== $confirmId) {
                    throw new RuntimeException('Confirm the recipe deletion first.');
                }
                $deletedRecipe = Repository::deleteExchangeRecipe($recipeId, 'web-ui');
                $_SESSION['flash_success'] = 'Deleted recipe "' . (string)$deletedRecipe['label'] . '".';
                sister_exchange_recipe_editor_redirect($sceneId, $exchangeId, $extraState, 'recipes');
            }
        }

        if (in_array($action, [
            'save_sister_exchange_recipe_template',
            'duplicate_sister_exchange_recipe_template',
            'delete_sister_exchange_recipe_template',
        ], true)) {
            if ($action === 'save_sister_exchange_recipe_template') {
                $templateId = Repository::saveExchangeRecipeTemplate($_POST, 'web-ui');
                $_SESSION['flash_success'] = 'Saved exchange recipe template.';
                sister_exchange_recipe_editor_redirect($sceneId, $exchangeId, $extraState + ['edit_template_id' => $templateId], 'template-form');
            }

            if ($action === 'duplicate_sister_exchange_recipe_template') {
                $templateId = (int)($_POST['template_id'] ?? 0);
                $newTemplateId = Repository::duplicateExchangeRecipeTemplate($templateId, 'web-ui');
                $_SESSION['flash_success'] = 'Duplicated exchange recipe template.';
                sister_exchange_recipe_editor_redirect($sceneId, $exchangeId, $extraState + ['edit_template_id' => $newTemplateId], 'template-form');
            }

            if ($action === 'delete_sister_exchange_recipe_template') {
                $templateId = (int)($_POST['template_id'] ?? 0);
                $confirmId = (int)($_POST['confirm_delete_template_id'] ?? 0);
                if ($templateId <= 0 || $templateId !== $confirmId) {
                    throw new RuntimeException('Confirm the template deletion first.');
                }
                $deletedTemplate = Repository::deleteExchangeRecipeTemplate($templateId, 'web-ui');
                $_SESSION['flash_success'] = 'Deleted template "' . (string)$deletedTemplate['title'] . '".';
                sister_exchange_recipe_editor_redirect($sceneId, $exchangeId, $extraState, 'templates');
            }
        }

        throw new RuntimeException('Unknown exchange recipe editor action.');
    } catch (Throwable $e) {
        $_SESSION['flash_error'] = $e->getMessage();
        sister_exchange_recipe_editor_redirect($sceneId, $exchangeId, $extraState + [
            'edit_recipe_id' => (int)($_POST['recipe_id'] ?? 0),
            'edit_template_id' => (int)($_POST['template_id'] ?? 0),
            'prefill_template_id' => (int)($_POST['prefill_template_id'] ?? 0),
        ]);
    }
}

$editingRecipe = $editRecipeId > 0 ? Repository::findExchangeRecipeById($editRecipeId) : null;
if ($editingRecipe && $requestedExchangeId <= 0) {
    $requestedExchangeId = (int)$editingRecipe['exchange_id'];
}
if ($editingRecipe && $requestedSceneId <= 0) {
    $editRecipeExchange = Repository::findExchangeById((int)$editingRecipe['exchange_id']);
    $requestedSceneId = (int)($editRecipeExchange['scene_id'] ?? 0);
}

$scenes = Repository::getAllScenes();
$selectedScene = null;
$pageError = '';
if ($requestedSceneId > 0) {
    $selectedScene = Repository::findScene($requestedSceneId);
}

$selectedSceneId = $selectedScene ? (int)$selectedScene['id'] : 0;
$currentPlan = $selectedSceneId > 0 ? Repository::currentExchangePlan($selectedSceneId) : null;
$plan = $currentPlan ? Repository::exchangePlanWithExchanges((int)$currentPlan['id']) : null;
$exchanges = $plan['exchanges'] ?? [];
$selectedExchange = null;

if ($requestedExchangeId > 0) {
    foreach ($exchanges as $exchangeOption) {
        if ((int)$exchangeOption['id'] === $requestedExchangeId) {
            $selectedExchange = $exchangeOption;
            break;
        }
    }
    if (!$selectedExchange) {
        $pageError = 'That exchange does not belong to the selected scene.';
    }
}
if (!$selectedExchange && $editingRecipe) {
    foreach ($exchanges as $exchangeOption) {
        if ((int)$exchangeOption['id'] === (int)$editingRecipe['exchange_id']) {
            $selectedExchange = $exchangeOption;
            break;
        }
    }
}
$selectedExchangeId = $selectedExchange ? (int)$selectedExchange['id'] : 0;
$exchangeRecipes = $selectedExchangeId > 0 ? (Repository::exchangeRecipeListMap([$selectedExchangeId])[$selectedExchangeId] ?? []) : [];
$templateOptions = Repository::getExchangeRecipeTemplates(false);
$editingTemplate = $editTemplateId > 0 ? Repository::findExchangeRecipeTemplateBySlugOrId($editTemplateId) : null;
$prefillTemplate = $prefillTemplateId > 0 ? Repository::findExchangeRecipeTemplateBySlugOrId($prefillTemplateId) : null;

$recipeFilters = [];
if ($searchScope === 'scene' && $selectedSceneId > 0) {
    $recipeFilters['scene_id'] = $selectedSceneId;
}
if ($searchScope === 'exchange' && $selectedExchangeId > 0) {
    $recipeFilters['exchange_id'] = $selectedExchangeId;
}

$recipeSearchResults = $searchQuery !== '' && $resultType !== 'templates'
    ? Repository::searchExchangeRecipes($searchQuery, $recipeFilters, 120)
    : [];
$templateResults = $resultType !== 'recipes'
    ? Repository::searchExchangeRecipeTemplates($searchQuery, ['active_only' => $templatesActiveOnly], 120)
    : [];
$exchangeRelationships = ['starts', 'intensifies', 'complicates', 'reverses', 'delays', 'fulfills', 'transitions'];
$recipeValues = sister_exchange_recipe_editor_recipe_values($editingRecipe, $editingRecipe ? null : $prefillTemplate, $selectedExchange, $plan);
$templateValues = sister_exchange_recipe_editor_template_values($editingTemplate);
if (!$editingTemplate) {
    $templateValues = sister_exchange_recipe_editor_apply_template_prefill($templateValues, $_GET);
}
$flashError = trim((string)($_SESSION['flash_error'] ?? ''));
$flashSuccess = trim((string)($_SESSION['flash_success'] ?? ''));
unset($_SESSION['flash_error'], $_SESSION['flash_success']);
if ($pageError !== '') {
    $flashError = $flashError !== '' ? $flashError . ' ' . $pageError : $pageError;
}
$state = [
    'q' => $searchQuery,
    'search_scope' => $searchScope,
    'result_type' => $resultType,
    'templates_active_only' => $templatesActiveOnly ? '1' : '',
];

sister_site_page_start('Exchange Recipe Editor', 'exchange-recipe-editor');
?>
  <main class="main exchange-recipe-editor-main">
    <?php if ($flashError): ?><div class="alert danger"><?= h($flashError) ?></div><?php endif; ?>
    <?php if ($flashSuccess): ?><div class="alert success"><?= h($flashSuccess) ?></div><?php endif; ?>

    <section class="panel script-scene-panel">
      <div class="script-scene-heading">
        <p class="eyebrow">Exchange recipes</p>
        <h1>Exchange Recipe Editor</h1>
        <p class="muted">Build reusable exchange recipes first. Add a scene or exchange only when you want to filter, attach, or adapt one.</p>
      </div>
      <form method="get" action="exchange-recipe-editor.php" class="scene-select-form">
        <label class="field">Scene filter
          <select name="scene_id" onchange="this.form.submit()">
            <option value="">All scenes</option>
            <?php foreach ($scenes as $scene): ?>
              <option value="<?= (int)$scene['id'] ?>" <?= sister_exchange_recipe_editor_selected($scene['id'], $selectedSceneId) ?>>
                <?= h((string)$scene['title']) ?>
              </option>
            <?php endforeach; ?>
            <?php if (!$scenes): ?>
              <option value="">No scenes yet</option>
            <?php endif; ?>
          </select>
        </label>
        <label class="field">Exchange context
          <select name="exchange_id" <?= $exchanges ? '' : 'disabled' ?>>
            <option value="">No exchange selected</option>
            <?php foreach ($exchanges as $exchangeOption): ?>
              <option value="<?= (int)$exchangeOption['id'] ?>" <?= sister_exchange_recipe_editor_selected($exchangeOption['id'], $selectedExchangeId) ?>>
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

    <section class="panel exchange-recipe-search-panel">
      <details class="exchange-recipe-filter" <?= $searchQuery !== '' ? 'open' : '' ?>>
        <summary>
          <span>
            <span class="eyebrow">Search</span>
            <strong>Find recipes and templates</strong>
          </span>
          <span class="muted"><?= $searchQuery !== '' ? 'Filtering: ' . h($searchQuery) : 'Filter by text, scene, exchange, or template status' ?></span>
        </summary>
        <form method="get" action="exchange-recipe-editor.php" class="exchange-recipe-search-form toolbar">
          <input type="hidden" name="scene_id" value="<?= $selectedSceneId ?>">
          <input type="hidden" name="exchange_id" value="<?= $selectedExchangeId ?>">
          <label class="field full-width">Search
            <input type="text" name="q" value="<?= h($searchQuery) ?>" placeholder="Label, use for, beats, pivot, scene, exchange">
          </label>
          <label class="field">Scope
            <select name="search_scope">
              <option value="all" <?= sister_exchange_recipe_editor_selected('all', $searchScope) ?>>All exchanges</option>
              <option value="scene" <?= sister_exchange_recipe_editor_selected('scene', $searchScope) ?>>Current scene</option>
              <option value="exchange" <?= sister_exchange_recipe_editor_selected('exchange', $searchScope) ?>>Selected exchange</option>
            </select>
          </label>
          <label class="field">Type
            <select name="result_type">
              <option value="all" <?= sister_exchange_recipe_editor_selected('all', $resultType) ?>>Recipes + templates</option>
              <option value="recipes" <?= sister_exchange_recipe_editor_selected('recipes', $resultType) ?>>Recipes only</option>
              <option value="templates" <?= sister_exchange_recipe_editor_selected('templates', $resultType) ?>>Templates only</option>
            </select>
          </label>
          <label class="checkbox">
            <input type="checkbox" name="templates_active_only" value="1" <?= sister_exchange_recipe_editor_checked($templatesActiveOnly) ?>>
            Templates active only
          </label>
          <button class="btn primary" type="submit">Search</button>
        </form>
      </details>
    </section>

    <?php if ($selectedExchange): ?>
      <section class="panel exchange-recipe-context">
        <div class="section-header">
          <div>
            <p class="eyebrow">Selected exchange</p>
            <h2>Exchange <?= (int)$selectedExchange['exchange_order'] ?>: <?= h((string)$selectedExchange['label']) ?></h2>
            <p class="muted"><?= h(compact_text((string)($selectedExchange['summary'] ?: $selectedExchange['local_pressure']), 360)) ?></p>
          </div>
          <div class="script-stats">
            <span class="badge"><?= count($exchangeRecipes) ?> saved recipes</span>
            <?php if (!empty($plan['parent_scene_recipe_title'])): ?><span class="badge">Parent recipe: <?= h((string)$plan['parent_scene_recipe_title']) ?></span><?php endif; ?>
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
          <a class="btn" href="<?= h(sister_exchange_recipe_editor_url($selectedSceneId, $selectedExchangeId, $state, 'recipe-form')) ?>">New recipe</a>
        </div>
      </section>
    <?php endif; ?>

    <?php if ($searchQuery !== '' && $resultType !== 'templates'): ?>
      <section class="panel" id="search-results">
        <div class="section-header">
          <div>
            <p class="eyebrow">Search results</p>
            <h2>Matching saved recipes</h2>
            <p class="muted"><?= count($recipeSearchResults) ?> result<?= count($recipeSearchResults) === 1 ? '' : 's' ?></p>
          </div>
        </div>
        <?php if (!$recipeSearchResults): ?>
          <div class="empty-state">No saved recipes matched that search.</div>
        <?php else: ?>
          <div class="exchange-recipe-list">
            <?php foreach ($recipeSearchResults as $recipeRow): ?>
              <article class="exchange-recipe-card<?= !empty($recipeRow['is_current']) ? ' is-current-recipe' : '' ?>">
                <header class="exchange-recipe-card-header">
                  <div>
                    <h4><?= h((string)$recipeRow['label']) ?></h4>
                    <p class="muted"><?= h((string)$recipeRow['scene_title']) ?> · Exchange <?= (int)$recipeRow['exchange_order'] ?> · <?= h((string)$recipeRow['exchange_label']) ?></p>
                  </div>
                  <div class="exchange-recipe-actions">
                    <a class="btn" href="<?= h(sister_exchange_recipe_editor_url((int)$recipeRow['scene_id'], (int)$recipeRow['exchange_id'], $state + ['edit_recipe_id' => (int)$recipeRow['id']], 'recipe-form')) ?>">Edit</a>
                  </div>
                </header>
                <dl class="exchange-recipe-fields">
                  <?php foreach (sister_exchange_recipe_editor_recipe_fields($recipeRow) as $fieldLabel => $fieldValue): ?>
                    <div>
                      <dt><?= h($fieldLabel) ?></dt>
                      <dd><?= h(compact_text($fieldValue !== '' ? $fieldValue : 'Not set', 380)) ?></dd>
                    </div>
                  <?php endforeach; ?>
                </dl>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>
    <?php endif; ?>

    <div class="exchange-recipe-editor-grid<?= $selectedExchange ? '' : ' is-template-only' ?>">
      <?php if ($selectedExchange): ?>
      <div class="exchange-recipe-editor-column">
        <section class="panel exchange-recipes-panel" id="recipes">
          <div class="section-header">
            <div>
              <p class="eyebrow">Saved recipes</p>
              <h2><?= $selectedExchange ? 'Recipes for the selected exchange' : 'Saved exchange recipes' ?></h2>
            </div>
          </div>
          <?php if (!$selectedExchange): ?>
            <div class="empty-state">Select a scene and exchange to manage saved recipes.</div>
          <?php elseif (!$exchangeRecipes): ?>
            <div class="empty-state">No exchange recipes saved yet for this exchange.</div>
          <?php else: ?>
            <div class="exchange-recipe-list">
              <?php foreach ($exchangeRecipes as $exchangeRecipe): ?>
                <?php $recipeIsCurrent = !empty($exchangeRecipe['is_current']); ?>
                <article class="exchange-recipe-card<?= $recipeIsCurrent ? ' is-current-recipe' : '' ?>">
                  <header class="exchange-recipe-card-header">
                    <div>
                      <h4><?= h((string)$exchangeRecipe['label']) ?></h4>
                      <p class="muted"><?= h((string)($exchangeRecipe['template_title'] ?: 'Custom recipe')) ?> · Serves scene recipe by <?= h((string)($exchangeRecipe['relationship_to_scene_recipe'] ?? '')) ?></p>
                    </div>
                    <div class="exchange-recipe-actions">
                      <?php if ($recipeIsCurrent): ?>
                        <span class="badge">Current</span>
                      <?php else: ?>
                        <form method="post" action="<?= h(sister_exchange_recipe_editor_url($selectedSceneId, $selectedExchangeId, [], 'recipes')) ?>" class="inline-action-form">
                          <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                          <input type="hidden" name="action" value="set_sister_exchange_recipe_current">
                          <input type="hidden" name="scene_id" value="<?= $selectedSceneId ?>">
                          <input type="hidden" name="exchange_id" value="<?= $selectedExchangeId ?>">
                          <input type="hidden" name="recipe_id" value="<?= (int)$exchangeRecipe['id'] ?>">
                          <?php sister_exchange_recipe_editor_hidden_state($state); ?>
                          <button class="btn" type="submit">Set current</button>
                        </form>
                      <?php endif; ?>
                      <a class="btn" href="<?= h(sister_exchange_recipe_editor_url($selectedSceneId, $selectedExchangeId, $state + ['edit_recipe_id' => (int)$exchangeRecipe['id']], 'recipe-form')) ?>">Edit</a>
                      <form method="post" action="<?= h(sister_exchange_recipe_editor_url($selectedSceneId, $selectedExchangeId, [], 'recipe-form')) ?>" class="inline-action-form">
                        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                        <input type="hidden" name="action" value="duplicate_sister_exchange_recipe">
                        <input type="hidden" name="scene_id" value="<?= $selectedSceneId ?>">
                        <input type="hidden" name="exchange_id" value="<?= $selectedExchangeId ?>">
                        <input type="hidden" name="recipe_id" value="<?= (int)$exchangeRecipe['id'] ?>">
                        <?php sister_exchange_recipe_editor_hidden_state($state); ?>
                        <button class="btn" type="submit">Duplicate</button>
                      </form>
                    </div>
                  </header>
                  <dl class="exchange-recipe-fields">
                    <?php foreach (sister_exchange_recipe_editor_recipe_fields($exchangeRecipe) as $fieldLabel => $fieldValue): ?>
                      <div>
                        <dt><?= h($fieldLabel) ?></dt>
                        <dd><?= h(compact_text($fieldValue !== '' ? $fieldValue : 'Not set', 380)) ?></dd>
                      </div>
                    <?php endforeach; ?>
                  </dl>
                  <?php if ($confirmDeleteRecipeId === (int)$exchangeRecipe['id']): ?>
                    <div class="exchange-recipe-confirm">
                      <p class="muted">Delete this saved recipe? The newest remaining recipe becomes current if you delete the current one.</p>
                      <form method="post" action="<?= h(sister_exchange_recipe_editor_url($selectedSceneId, $selectedExchangeId, [], 'recipes')) ?>" class="toolbar">
                        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                        <input type="hidden" name="action" value="delete_sister_exchange_recipe">
                        <input type="hidden" name="scene_id" value="<?= $selectedSceneId ?>">
                        <input type="hidden" name="exchange_id" value="<?= $selectedExchangeId ?>">
                        <input type="hidden" name="recipe_id" value="<?= (int)$exchangeRecipe['id'] ?>">
                        <input type="hidden" name="confirm_delete_recipe_id" value="<?= (int)$exchangeRecipe['id'] ?>">
                        <?php sister_exchange_recipe_editor_hidden_state($state); ?>
                        <button class="btn danger" type="submit">Confirm delete</button>
                        <a class="btn" href="<?= h(sister_exchange_recipe_editor_url($selectedSceneId, $selectedExchangeId, $state, 'recipes')) ?>">Cancel</a>
                      </form>
                    </div>
                  <?php else: ?>
                    <div class="exchange-recipe-actions">
                      <a class="btn danger" href="<?= h(sister_exchange_recipe_editor_url($selectedSceneId, $selectedExchangeId, $state + ['confirm_delete_recipe_id' => (int)$exchangeRecipe['id']], 'recipes')) ?>">Delete</a>
                    </div>
                  <?php endif; ?>
                </article>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </section>

        <section class="panel exchange-recipe-builder" id="recipe-form">
          <div class="section-header">
            <div>
              <p class="eyebrow"><?= $editingRecipe ? 'Edit recipe' : 'Create recipe' ?></p>
              <h2><?= $editingRecipe ? 'Update exchange recipe' : 'Create an exchange recipe' ?></h2>
              <?php if (!empty($plan['parent_scene_recipe_title'])): ?>
                <p class="muted">Parent scene recipe: <?= h((string)$plan['parent_scene_recipe_title']) ?></p>
              <?php endif; ?>
            </div>
          </div>
          <?php if (!$selectedExchange): ?>
            <div class="empty-state">Select an exchange before creating a saved recipe.</div>
          <?php else: ?>
            <form method="post" action="<?= h(sister_exchange_recipe_editor_url($selectedSceneId, $selectedExchangeId, [], 'recipe-form')) ?>" class="exchange-setup-form recipe-builder-form" data-exchange-recipe-form data-has-saved-recipe="<?= $editingRecipe ? '1' : '0' ?>">
              <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
              <input type="hidden" name="action" value="<?= $editingRecipe ? 'update_sister_exchange_recipe' : 'save_sister_exchange_recipe' ?>">
              <input type="hidden" name="scene_id" value="<?= $selectedSceneId ?>">
              <input type="hidden" name="exchange_id" value="<?= $selectedExchangeId ?>">
              <input type="hidden" name="parent_scene_recipe_id" value="<?= h((string)$recipeValues['parent_scene_recipe_id']) ?>">
              <input type="hidden" name="prefill_template_id" value="<?= $prefillTemplateId ?>">
              <?php if ($editingRecipe): ?>
                <input type="hidden" name="recipe_id" value="<?= (int)$editingRecipe['id'] ?>">
              <?php endif; ?>
              <?php sister_exchange_recipe_editor_hidden_state($state); ?>

              <div class="form-grid">
                <label class="field">Template
                  <select name="template_id" data-exchange-template-select>
                    <option value="">Custom / none</option>
                    <?php foreach ($templateOptions as $templateOption): ?>
                      <option
                        value="<?= (int)$templateOption['id'] ?>"
                        <?= sister_exchange_recipe_editor_selected($templateOption['id'], $recipeValues['template_id']) ?>
                        data-template-label="<?= h((string)(($templateOption['label'] ?? '') ?: ($templateOption['title'] ?? ''))) ?>"
                        data-template-category="<?= h((string)($templateOption['category'] ?? 'exchange_recipe')) ?>"
                        data-template-ui-prefix="<?= h((string)($templateOption['ui_prefix'] ?? '')) ?>"
                        data-template-tone-intensity="<?= h((string)($templateOption['tone_intensity'] ?? '')) ?>"
                        data-template-scene-modes="<?= h(sister_exchange_recipe_editor_json_lines_text($templateOption['scene_modes_json'] ?? null)) ?>"
                        data-template-use-for="<?= h((string)($templateOption['use_for'] ?? '')) ?>"
                        data-template-beats="<?= h(sister_exchange_recipe_editor_json_lines_text($templateOption['beats_json'] ?? null)) ?>"
                        data-template-required-pivot="<?= h((string)($templateOption['required_pivot'] ?? '')) ?>"
                        data-template-comedy-engine="<?= h(sister_exchange_recipe_editor_json_lines_text($templateOption['comedy_engine_json'] ?? null)) ?>"
                        data-template-default-a-act="<?= h((string)($templateOption['default_a_act'] ?? '')) ?>"
                        data-template-default-b-response="<?= h((string)($templateOption['default_b_response'] ?? '')) ?>"
                        data-template-risk-notes="<?= h(sister_exchange_recipe_editor_json_lines_text($templateOption['risk_notes'] ?? null)) ?>"
                      ><?= h((string)$templateOption['title']) ?></option>
                    <?php endforeach; ?>
                  </select>
                </label>
                <label class="field">Serves scene recipe by
                  <select name="relationship_to_scene_recipe">
                    <?php foreach ($exchangeRelationships as $relationship): ?>
                      <option value="<?= h($relationship) ?>" <?= sister_exchange_recipe_editor_selected($relationship, $recipeValues['relationship_to_scene_recipe']) ?>><?= h($relationship) ?></option>
                    <?php endforeach; ?>
                  </select>
                </label>
              </div>

              <div class="form-grid">
                <label class="field">Category
                  <input name="category" value="<?= h((string)$recipeValues['category']) ?>">
                </label>
                <label class="field">Tone intensity
                  <input name="tone_intensity" value="<?= h((string)$recipeValues['tone_intensity']) ?>" placeholder="gentle, sharp, escalating">
                </label>
              </div>

              <div class="form-grid">
                <label class="field">UI prefix
                  <input name="ui_prefix" value="<?= h((string)$recipeValues['ui_prefix']) ?>" placeholder="[COMEDY]">
                </label>
                <label class="field">Default A act
                  <input name="default_a_act" value="<?= h((string)$recipeValues['default_a_act']) ?>">
                </label>
              </div>

              <label class="field">Default B response
                <input name="default_b_response" value="<?= h((string)$recipeValues['default_b_response']) ?>">
              </label>
              <label class="field">Label
                <input name="label" data-recipe-field="label" value="<?= h((string)$recipeValues['label']) ?>" placeholder="[COMEDY] Smooth intent to practical interruption">
              </label>
              <label class="field">Use for
                <textarea name="use_for" data-recipe-field="use_for" rows="3"><?= h((string)$recipeValues['use_for']) ?></textarea>
              </label>
              <label class="field">Beats, one per line
                <textarea name="beats" data-recipe-field="beats" rows="6"><?= h((string)$recipeValues['beats']) ?></textarea>
              </label>
              <label class="field">Required pivot
                <textarea name="required_pivot" data-recipe-field="required_pivot" rows="3"><?= h((string)$recipeValues['required_pivot']) ?></textarea>
              </label>
              <label class="field">Scene modes, one per line
                <textarea name="scene_modes" rows="3"><?= h((string)$recipeValues['scene_modes']) ?></textarea>
              </label>
              <label class="field">Comedy engine, one per line
                <textarea name="comedy_engine" rows="4"><?= h((string)$recipeValues['comedy_engine']) ?></textarea>
              </label>
              <label class="field">Tailored beats
                <textarea name="tailored_beats" data-recipe-field="tailored_beats" rows="5"><?= h((string)$recipeValues['tailored_beats']) ?></textarea>
              </label>
              <label class="field">Pressure path
                <textarea name="pressure_path" data-recipe-field="pressure_path" rows="4"><?= h((string)$recipeValues['pressure_path']) ?></textarea>
              </label>
              <label class="field">Risk notes
                <textarea name="risk_notes" data-recipe-field="risk_notes" rows="3"><?= h((string)$recipeValues['risk_notes']) ?></textarea>
              </label>
              <label class="checkbox">
                <input type="checkbox" name="make_current" value="1" <?= sister_exchange_recipe_editor_checked($recipeValues['make_current']) ?>>
                Make this the current recipe for the exchange
              </label>
              <div class="dialogue-actions">
                <a class="btn" href="<?= h(sister_exchange_recipe_editor_url($selectedSceneId, $selectedExchangeId, $state, 'recipes')) ?>">Back to saved recipes</a>
                <?php if ($editingRecipe || $prefillTemplate): ?>
                  <a class="btn" href="<?= h(sister_exchange_recipe_editor_url($selectedSceneId, $selectedExchangeId, $state, 'recipe-form')) ?>">Clear form</a>
                <?php endif; ?>
                <button class="btn primary" type="submit"><?= $editingRecipe ? 'Save recipe changes' : 'Save exchange recipe' ?></button>
              </div>
            </form>
          <?php endif; ?>
        </section>
      </div>
      <?php endif; ?>

      <div class="exchange-recipe-editor-column">
        <section class="panel" id="templates">
          <div class="section-header">
            <div>
              <p class="eyebrow">Template library</p>
              <h2><?= $searchQuery !== '' ? 'Matching recipe templates' : 'Exchange recipe templates' ?></h2>
              <p class="muted"><?= count($templateResults) ?> template<?= count($templateResults) === 1 ? '' : 's' ?></p>
            </div>
          </div>
          <?php if (!$templateResults): ?>
            <div class="empty-state">No exchange recipe templates matched.</div>
          <?php else: ?>
            <div class="exchange-recipe-list">
              <?php foreach ($templateResults as $templateRow): ?>
                <article class="exchange-recipe-card<?= empty($templateRow['is_active']) ? '' : ' is-current-recipe' ?>">
                  <header class="exchange-recipe-card-header">
                    <div>
                      <h4><?= h((string)$templateRow['title']) ?></h4>
                      <p class="muted"><?= h((string)(($templateRow['label'] ?? '') ?: $templateRow['title'])) ?> · <?= h((string)$templateRow['category']) ?></p>
                    </div>
                    <div class="exchange-recipe-actions">
                      <span class="badge"><?= !empty($templateRow['is_active']) ? 'Active' : 'Inactive' ?></span>
                      <a class="btn" href="<?= h(sister_exchange_recipe_editor_url($selectedSceneId, $selectedExchangeId, $state + ['edit_template_id' => (int)$templateRow['id']], 'template-form')) ?>">Edit</a>
                      <?php if ($selectedExchangeId > 0): ?>
                        <a class="btn" href="<?= h(sister_exchange_recipe_editor_url($selectedSceneId, $selectedExchangeId, $state + ['prefill_template_id' => (int)$templateRow['id']], 'recipe-form')) ?>">Use in recipe</a>
                      <?php endif; ?>
                    </div>
                  </header>
                  <dl class="exchange-recipe-fields">
                    <?php foreach (sister_exchange_recipe_editor_template_fields($templateRow) as $fieldLabel => $fieldValue): ?>
                      <div>
                        <dt><?= h($fieldLabel) ?></dt>
                        <dd><?= h(compact_text($fieldValue !== '' ? $fieldValue : 'Not set', 380)) ?></dd>
                      </div>
                    <?php endforeach; ?>
                  </dl>
                  <?php if ($confirmDeleteTemplateId === (int)$templateRow['id']): ?>
                    <div class="exchange-recipe-confirm">
                      <p class="muted">Delete this template? Saved exchange recipes keep their own copied fields and any template link will be cleared.</p>
                      <form method="post" action="<?= h(sister_exchange_recipe_editor_url($selectedSceneId, $selectedExchangeId, [], 'templates')) ?>" class="toolbar">
                        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                        <input type="hidden" name="action" value="delete_sister_exchange_recipe_template">
                        <input type="hidden" name="scene_id" value="<?= $selectedSceneId ?>">
                        <input type="hidden" name="exchange_id" value="<?= $selectedExchangeId ?>">
                        <input type="hidden" name="template_id" value="<?= (int)$templateRow['id'] ?>">
                        <input type="hidden" name="confirm_delete_template_id" value="<?= (int)$templateRow['id'] ?>">
                        <?php sister_exchange_recipe_editor_hidden_state($state); ?>
                        <button class="btn danger" type="submit">Confirm delete</button>
                        <a class="btn" href="<?= h(sister_exchange_recipe_editor_url($selectedSceneId, $selectedExchangeId, $state, 'templates')) ?>">Cancel</a>
                      </form>
                    </div>
                  <?php else: ?>
                    <div class="exchange-recipe-actions">
                      <form method="post" action="<?= h(sister_exchange_recipe_editor_url($selectedSceneId, $selectedExchangeId, [], 'template-form')) ?>" class="inline-action-form">
                        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                        <input type="hidden" name="action" value="duplicate_sister_exchange_recipe_template">
                        <input type="hidden" name="scene_id" value="<?= $selectedSceneId ?>">
                        <input type="hidden" name="exchange_id" value="<?= $selectedExchangeId ?>">
                        <input type="hidden" name="template_id" value="<?= (int)$templateRow['id'] ?>">
                        <?php sister_exchange_recipe_editor_hidden_state($state); ?>
                        <button class="btn" type="submit">Duplicate</button>
                      </form>
                      <a class="btn danger" href="<?= h(sister_exchange_recipe_editor_url($selectedSceneId, $selectedExchangeId, $state + ['confirm_delete_template_id' => (int)$templateRow['id']], 'templates')) ?>">Delete</a>
                    </div>
                  <?php endif; ?>
                </article>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </section>

        <section class="panel" id="template-form">
          <div class="section-header">
            <div>
              <p class="eyebrow"><?= $editingTemplate ? 'Edit template' : 'Create template' ?></p>
              <h2><?= $editingTemplate ? 'Update exchange recipe template' : 'Create a recipe template' ?></h2>
            </div>
          </div>
          <form method="post" action="<?= h(sister_exchange_recipe_editor_url($selectedSceneId, $selectedExchangeId, [], 'template-form')) ?>" class="exchange-setup-form recipe-builder-form" data-exchange-recipe-form data-has-saved-recipe="<?= $editingTemplate ? '1' : '0' ?>">
            <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="action" value="save_sister_exchange_recipe_template">
            <input type="hidden" name="scene_id" value="<?= $selectedSceneId ?>">
            <input type="hidden" name="exchange_id" value="<?= $selectedExchangeId ?>">
            <?php if ($editingTemplate): ?>
              <input type="hidden" name="id" value="<?= (int)$editingTemplate['id'] ?>">
            <?php endif; ?>
            <?php sister_exchange_recipe_editor_hidden_state($state); ?>

            <div class="form-grid">
              <label class="field">Title
                <input name="title" value="<?= h((string)$templateValues['title']) ?>" required>
              </label>
              <label class="field">Slug
                <input name="slug" value="<?= h((string)$templateValues['slug']) ?>" placeholder="optional">
              </label>
            </div>
            <div class="form-grid">
              <label class="field">Label
                <input name="label" data-recipe-field="label" value="<?= h((string)$templateValues['label']) ?>">
              </label>
              <label class="field">Category
                <input name="category" value="<?= h((string)$templateValues['category']) ?>">
              </label>
            </div>
            <div class="form-grid">
              <label class="field">UI prefix
                <input name="ui_prefix" value="<?= h((string)$templateValues['ui_prefix']) ?>">
              </label>
              <label class="field">Tone intensity
                <input name="tone_intensity" value="<?= h((string)$templateValues['tone_intensity']) ?>">
              </label>
            </div>
            <label class="field">Use for
              <textarea name="use_for" data-recipe-field="use_for" rows="3"><?= h((string)$templateValues['use_for']) ?></textarea>
            </label>
            <label class="field">Beats, one per line
              <textarea name="beats" data-recipe-field="beats" rows="6"><?= h((string)$templateValues['beats']) ?></textarea>
            </label>
            <label class="field">Required pivot
              <textarea name="required_pivot" data-recipe-field="required_pivot" rows="3"><?= h((string)$templateValues['required_pivot']) ?></textarea>
            </label>
            <label class="field">Scene modes, one per line
              <textarea name="scene_modes" rows="3"><?= h((string)$templateValues['scene_modes']) ?></textarea>
            </label>
            <label class="field">Comedy engine, one per line
              <textarea name="comedy_engine" rows="4"><?= h((string)$templateValues['comedy_engine']) ?></textarea>
            </label>
            <div class="form-grid">
              <label class="field">Default A act
                <input name="default_a_act" value="<?= h((string)$templateValues['default_a_act']) ?>">
              </label>
              <label class="field">Default B response
                <input name="default_b_response" value="<?= h((string)$templateValues['default_b_response']) ?>">
              </label>
            </div>
            <label class="field">Risk notes
              <textarea name="risk_notes" data-recipe-field="risk_notes" rows="4"><?= h((string)$templateValues['risk_notes']) ?></textarea>
            </label>
            <label class="checkbox">
              <input type="checkbox" name="is_active" value="1" <?= sister_exchange_recipe_editor_checked($templateValues['is_active']) ?>>
              Keep this template active for generators and pickers
            </label>
            <div class="dialogue-actions">
              <?php if ($editingTemplate): ?>
                <a class="btn" href="<?= h(sister_exchange_recipe_editor_url($selectedSceneId, $selectedExchangeId, $state, 'template-form')) ?>">Clear form</a>
              <?php endif; ?>
              <button class="btn primary" type="submit"><?= $editingTemplate ? 'Save template changes' : 'Save template' ?></button>
            </div>
          </form>
        </section>
      </div>
    </div>
  </main>
  <div id="toast" class="toast" role="status" aria-live="polite"></div>
<?php sister_site_page_end(); ?>
