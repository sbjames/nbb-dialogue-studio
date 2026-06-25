<?php
require_once __DIR__ . '/src/bootstrap.php';
if (!is_installed()) {
    header('Location: install/');
    exit;
}
require_admin();
Repository::ensureRevisionTables();
Repository::ensureExchangeTables();
\App\AiAssist\Database::ensureSchema();

$scenes = Repository::getAllScenes();
$characters = Repository::getAllCharacters();
$recipes = Repository::getAllRecipes(false);
$exchangeTemplates = Repository::getExchangeRecipeTemplates(false);
$ruleSets = Repository::getRuleSets();
$contextItems = Repository::allContextItems(80);
$contextItemTypes = Repository::contextItemTypes();
$recentVersions = Repository::recentDialogueVersions(20);
$recentRevisions = Repository::recentRecordRevisions(80);
$activeSceneId = Repository::getCurrentSceneId();
$activeScene = $activeSceneId ? Repository::findScene($activeSceneId) : ($scenes[0] ?? null);
if ($activeScene && !$activeSceneId) {
    Repository::setCurrentSceneId((int)$activeScene['id']);
    $activeSceneId = (int)$activeScene['id'];
}
$latest = $activeSceneId ? Repository::latestDialogueLines($activeSceneId, 80) : [];
$recipePreviews = $activeSceneId ? Repository::recipePreviews($activeSceneId, 30) : [];
$activeExchangePlan = $activeSceneId ? Repository::currentExchangePlan($activeSceneId) : null;
$activeExchangePlan = $activeExchangePlan ? Repository::exchangePlanWithExchanges((int)$activeExchangePlan['id']) : null;
$activeExchanges = $activeExchangePlan['exchanges'] ?? [];
$activeExchangeIds = array_map(fn($exchange) => (int)$exchange['id'], $activeExchanges);
$exchangeRecipeMap = $activeExchangeIds ? Repository::exchangeRecipeMap($activeExchangeIds) : [];
$exchangeRecipeListMap = $activeExchangeIds ? Repository::exchangeRecipeListMap($activeExchangeIds) : [];
$exchangeDialogueMap = $activeExchangeIds ? Repository::exchangeDialogueMap($activeExchangeIds) : [];
$exchangeVariablesMap = [];
foreach ($activeExchangeIds as $exchangeId) {
    $exchangeVariablesMap[$exchangeId] = Repository::exchangeVariables($exchangeId, 20);
}
$baseUrl = rtrim(setting('base_url', ''), '/');
$siteName = setting('site_name', 'NBB Dialogue Studio');
$flashError = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_error']);
$basicStatuses = ['active', 'experimental', 'deprecated', 'locked'];
$exchangeRelationships = ['starts', 'intensifies', 'complicates', 'reverses', 'delays', 'fulfills', 'transitions'];
$variableStatuses = ['active', 'experimental', 'deprecated', 'locked', 'scene_specific', 'arc_future', 'contradiction'];

function selected($a, $b): string { return (string)$a === (string)$b ? 'selected' : ''; }
function checked($value): string { return $value ? 'checked' : ''; }
function json_lines_text(?string $value): string {
    $decoded = json_decode((string)$value, true);
    if (is_array($decoded)) {
        return implode("\n", array_map(fn($item) => is_scalar($item) ? (string)$item : json_encode($item, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $decoded));
    }
    return (string)$value;
}
function is_stage_direction_speaker(string $speaker): bool {
    return in_array(strtolower(trim($speaker)), ['stage direction', 'stage directions'], true);
}
function speaker_options(array $characters, string $selectedSpeaker = ''): string {
    $html = '';
    $found = false;
    if (!$characters) {
        $selectedSpeaker = $selectedSpeaker !== '' ? $selectedSpeaker : 'Unknown';
        $stageSelected = is_stage_direction_speaker($selectedSpeaker);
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
    if (!$found && is_stage_direction_speaker($selectedSpeaker)) {
        $found = true;
    }
    if (!array_filter($characters, fn($character) => strcasecmp((string)$character['name'], 'Stage Directions') === 0)) {
        $html .= '<option value="Stage Directions" ' . (is_stage_direction_speaker($selectedSpeaker) ? 'selected' : '') . '>Stage Directions</option>';
    }
    if ($selectedSpeaker !== '' && !$found) {
        $html = '<option value="' . h($selectedSpeaker) . '" selected>' . h($selectedSpeaker) . '</option>' . $html;
    }
    return $html;
}
function ai_assist_button(string $fieldKey, string $label, ?int $entityId = null, array $parentContext = []): string {
    $attrs = [
        'type' => 'button',
        'class' => 'ai-assist-trigger',
        'data-ai-assist-trigger' => '',
        'data-ai-field-key' => $fieldKey,
        'data-ai-field-label' => $label,
        'data-testid' => 'ai-assist-' . preg_replace('/[^a-z0-9]+/', '-', strtolower($fieldKey)),
        'aria-label' => 'AI Assist for ' . $label,
    ];
    if ($entityId !== null && $entityId > 0) {
        $attrs['data-ai-entity-id'] = (string)$entityId;
    }
    foreach ($parentContext as $key => $value) {
        if ($value !== null && $value !== '') {
            $attrKey = str_replace('_', '-', (string)$key);
            $attrs['data-ai-parent-' . preg_replace('/[^a-z0-9-]/i', '-', $attrKey)] = (string)$value;
        }
    }
    $html = '';
    foreach ($attrs as $name => $value) {
        $html .= $value === '' ? ' ' . h($name) : ' ' . h($name) . '="' . h($value) . '"';
    }
    return '<button' . $html . '>AI Assist</button>';
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h($siteName) ?></title>
  <link rel="stylesheet" href="assets/css/app.css">
</head>
<body>
<div class="app-shell">
  <aside class="sidebar">
    <div class="brand">
      <span class="brand-mark">NBB</span>
      <div>
        <strong><?= h($siteName) ?></strong>
        <small>Writing-first control panel</small>
      </div>
    </div>
    <nav>
      <a href="#write">Write</a>
      <a href="help/">Help</a>
      <a href="#recipe-lens">Recipe Lens</a>
      <a href="exchange-script.php">Exchange Script</a>
      <a href="sister-site/">Sister Site</a>
      <a href="#exchanges">Exchanges</a>
      <a href="#dialogue">Dialogue</a>
      <a href="#characters">Characters</a>
      <a href="#scenes">Scenes</a>
      <a href="#bible">Living Bible</a>
      <a href="#recipes">Recipes</a>
      <a href="#rules">Rules</a>
      <a href="#history">History</a>
      <a href="admin/ai-assist.php">AI Assist</a>
      <a href="#setup">GPT Setup</a>
      <a href="admin/ai-runtime/instructions.php">GPT v2 Runtime</a>
    </nav>
    <a class="logout" href="logout.php">Log out</a>
  </aside>

  <main class="main">
    <?php if ($flashError): ?><div class="alert alert-danger"><?= h($flashError) ?></div><?php endif; ?>

    <section id="write" class="panel hero-panel">
      <div>
        <p class="eyebrow">Active scene</p>
        <h1><?= h($activeScene['title'] ?? 'No scene yet') ?></h1>
        <p><?= h($activeScene['pressure'] ?? 'Create a scene, then make it active.') ?></p>
      </div>
      <form method="post" action="admin-api.php" class="inline-form">
        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="set_active_scene">
        <label>Pick scene
          <select name="scene_id">
            <?php foreach ($scenes as $scene): ?>
              <option value="<?= (int)$scene['id'] ?>" <?= selected($scene['id'], $activeSceneId) ?>><?= h($scene['title']) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <button type="submit" class="btn primary">Set active</button>
      </form>
      <div class="quick-actions">
        <button class="btn" data-copy="Write a sharp 10-line Rex/Victor exchange for the active scene. Use the best pressure recipe automatically. Do not save yet.">Copy quick dialogue prompt</button>
        <button class="btn" data-copy="Preview every major recipe for the active scene. Tailor each preview to the actual characters, evidence, pressure, and object. Show fit, tailored beats, mini-dialogue, risk, and best use.">Copy recipe lens prompt</button>
        <button class="btn" data-copy="Use the active scene. Choose the strongest scene-level recipe, then generate an ordered exchange plan for the full scene. Each exchange needs order, label, target line count, local pressure, emotional core, required pivot, entry state, exit state, and how it serves the parent scene recipe. Show it first; do not save until I approve.">Copy exchange plan prompt</button>
        <button class="btn" data-copy="Punch up only the unlocked weak lines in the active scene. Keep locked lines exactly. Preserve the current pressure engine. Do not save yet.">Copy punch-up prompt</button>
      </div>
      <?php if ($activeScene): ?>
        <form method="post" action="admin-api.php" class="stacked-card active-scene-editor">
          <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="action" value="save_scene">
          <input type="hidden" name="id" value="<?= (int)$activeScene['id'] ?>">
          <input type="hidden" name="return_anchor" value="write">
          <div class="section-header compact">
            <div>
              <p class="eyebrow">Scene fields</p>
              <h2>Edit active scene</h2>
            </div>
            <button type="submit" class="btn primary">Save active scene</button>
          </div>
          <label>Title<input name="title" required value="<?= h($activeScene['title']) ?>"></label>
          <label>Slug<input name="slug" value="<?= h($activeScene['slug']) ?>"></label>
          <div class="mini-grid">
            <label>Act<input name="act_number" type="number" value="<?= h($activeScene['act_number']) ?>"></label>
            <label>Scene #<input name="scene_number" type="number" step="0.1" value="<?= h($activeScene['scene_number']) ?>"></label>
          </div>
          <label>Location<input name="location" value="<?= h($activeScene['location']) ?>"></label>
          <label>Summary<?= ai_assist_button('scene.summary', 'Scene summary', (int)$activeScene['id'], ['scene_id' => (int)$activeScene['id']]) ?><textarea name="summary" rows="3"><?= h($activeScene['summary']) ?></textarea></label>
          <label>Pressure<?= ai_assist_button('scene.pressure', 'Scene pressure', (int)$activeScene['id'], ['scene_id' => (int)$activeScene['id']]) ?><textarea name="pressure" rows="4"><?= h($activeScene['pressure']) ?></textarea></label>
          <label>Emotional core<?= ai_assist_button('scene.emotional_core', 'Scene emotional core', (int)$activeScene['id'], ['scene_id' => (int)$activeScene['id']]) ?><textarea name="emotional_core" rows="3"><?= h($activeScene['emotional_core']) ?></textarea></label>
          <label>Public witnesses<?= ai_assist_button('scene.public_witnesses', 'Scene public witnesses', (int)$activeScene['id'], ['scene_id' => (int)$activeScene['id']]) ?><textarea name="public_witnesses" rows="2"><?= h($activeScene['public_witnesses']) ?></textarea></label>
          <div class="mini-grid">
            <label>Evidence object<input name="evidence_object" value="<?= h($activeScene['evidence_object']) ?>"></label>
            <label>Deadline<input name="deadline" value="<?= h($activeScene['deadline']) ?>"></label>
          </div>
          <label>Exit state<?= ai_assist_button('scene.exit_state', 'Scene exit state', (int)$activeScene['id'], ['scene_id' => (int)$activeScene['id']]) ?><textarea name="exit_state" rows="3"><?= h($activeScene['exit_state']) ?></textarea></label>
          <label>Song trigger<?= ai_assist_button('scene.song_trigger', 'Scene song trigger', (int)$activeScene['id'], ['scene_id' => (int)$activeScene['id']]) ?><textarea name="song_trigger" rows="3"><?= h($activeScene['song_trigger']) ?></textarea></label>
          <label>Status
            <select name="status">
              <?php foreach ($basicStatuses as $status): ?>
                <option value="<?= h($status) ?>" <?= selected($status, $activeScene['status']) ?>><?= h($status) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
        </form>
      <?php endif; ?>
    </section>

    <section id="recipe-lens" class="panel">
      <div class="section-header">
        <div>
          <p class="eyebrow">Pick and choose</p>
          <h2>Recipe Lens</h2>
          <p>Ask the GPT to tailor every stored recipe to the active scene, then save the previews back here.</p>
        </div>
        <button class="btn primary" data-copy="Use the active scene. Generate a Scene-Tailored Recipe Preview for every active recipe. For each recipe: fit, tailored beats with actual character names, pressure path, 3-5 line mini-dialogue, best use, risk, and song potential. After showing the list, ask whether to save the previews.">Copy full Recipe Lens instruction</button>
      </div>
      <div class="grid cards">
        <?php foreach ($recipePreviews as $preview): ?>
          <article class="card">
            <span class="badge"><?= h($preview['fit_label']) ?></span>
            <h3><?= h($preview['label']) ?></h3>
            <p><strong>Best use:</strong> <?= h(compact_text($preview['best_use'], 220)) ?></p>
            <details><summary>Tailored beats</summary><pre><?= h($preview['tailored_beats']) ?></pre></details>
            <details><summary>Sample exchange</summary><pre><?= h($preview['sample_exchange']) ?></pre></details>
            <p class="muted"><strong>Risk:</strong> <?= h(compact_text($preview['risk_notes'], 220)) ?></p>
          </article>
        <?php endforeach; ?>
        <?php if (!$recipePreviews): ?>
          <div class="empty-state">No saved recipe previews yet. Use the GPT prompt above, then say “save those previews”.</div>
        <?php endif; ?>
      </div>
    </section>

    <section id="exchanges" class="panel">
      <div class="section-header">
        <div>
          <p class="eyebrow">Scene recipe → exchange recipes</p>
          <h2>Exchanges</h2>
          <p>Plan the scene as focused dialogue exchanges. The parent scene recipe remains the macro pressure engine.</p>
        </div>
        <div class="quick-actions">
          <button class="btn" data-copy="Use the active scene. Generate a scene exchange plan under the best parent scene recipe. For each exchange include order, label, target line count, local pressure, emotional core, required pivot, entry state, exit state, and relationship to the parent scene recipe. Show the plan first and ask whether to save it.">Copy plan prompt</button>
          <button class="btn" data-copy="Use the active scene and current exchange plan. Generate tailored exchange recipes for every exchange. Each exchange recipe must name how it serves the parent scene recipe: starts, intensifies, complicates, reverses, delays, fulfills, or transitions. Show them first and ask whether to save.">Copy exchange recipes prompt</button>
          <button class="btn primary" data-copy="Work on exchange 2 of the active scene. Get the exchange writing packet, keep the parent scene recipe intact, and write only that exchange at its target line count. Do not save until I approve.">Copy write exchange 2 prompt</button>
        </div>
      </div>

      <div class="exchange-overview">
        <div class="stacked-card">
          <h3>Current exchange plan</h3>
          <?php if ($activeExchangePlan): ?>
            <p><strong><?= h($activeExchangePlan['label']) ?></strong></p>
            <p class="muted">Parent scene recipe: <?= h($activeExchangePlan['parent_scene_recipe_title'] ?: 'Not selected') ?></p>
            <p><?= h(compact_text($activeExchangePlan['notes'], 420)) ?></p>
            <form method="post" action="admin-api.php" class="inline-form" onsubmit="return confirm('Compile current exchange drafts into a new full scene dialogue version?');">
              <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
              <input type="hidden" name="action" value="compile_exchanges_to_dialogue">
              <input type="hidden" name="scene_id" value="<?= (int)$activeSceneId ?>">
              <input type="hidden" name="plan_id" value="<?= (int)$activeExchangePlan['id'] ?>">
              <label>Compiled version label<input name="label" placeholder="Compiled exchange draft <?= h(date('Y-m-d H:i')) ?>"></label>
              <button class="btn primary">Compile to scene dialogue</button>
            </form>
          <?php else: ?>
            <div class="empty-state">No exchange plan saved for this scene yet. Generate one with the GPT prompt or create a shell below.</div>
          <?php endif; ?>
        </div>

        <form method="post" action="admin-api.php" class="stacked-card">
          <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="action" value="save_exchange_plan">
          <h3>Create exchange plan shell</h3>
          <label>Scene
            <select name="scene_id">
              <?php foreach ($scenes as $scene): ?>
                <option value="<?= (int)$scene['id'] ?>" <?= selected($scene['id'], $activeSceneId) ?>><?= h($scene['title']) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>Parent scene recipe
            <select name="parent_scene_recipe_id">
              <option value="">Choose later</option>
              <?php foreach ($recipes as $recipe): ?>
                <option value="<?= (int)$recipe['id'] ?>" <?= $activeExchangePlan ? selected($recipe['id'], $activeExchangePlan['parent_scene_recipe_id']) : '' ?>><?= h($recipe['title']) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>Plan label<input name="label" placeholder="Birthday Pressure exchange map"></label>
          <label>Exchange outline<?= ai_assist_button('exchange.plan_outline', 'Exchange outline', null, ['scene_id' => (int)$activeSceneId]) ?><textarea name="exchanges_text" rows="8" placeholder="1 | Opening trap | 5 | Victor makes the gift public | Rex wants dignity | Rex refuses too precisely&#10;2 | Card confirms detail | 6 | Evidence worsens the denial | Rex needs control | Precision becomes guilt"></textarea></label>
          <label>Notes<?= ai_assist_button('scene.pressure', 'Exchange plan notes', null, ['scene_id' => (int)$activeSceneId]) ?><textarea name="notes" rows="3" placeholder="Macro pressure path, risks, song-shape notes"></textarea></label>
          <button class="btn primary">Save exchange plan</button>
        </form>
      </div>

      <div class="exchange-list">
        <?php foreach ($activeExchanges as $exchange): ?>
          <?php
            $exchangeId = (int)$exchange['id'];
            $exchangeRecipe = $exchangeRecipeMap[$exchangeId] ?? null;
            $exchangeRecipes = $exchangeRecipeListMap[$exchangeId] ?? [];
            $exchangeDialogue = $exchangeDialogueMap[$exchangeId] ?? [];
            $exchangeVariables = $exchangeVariablesMap[$exchangeId] ?? [];
            $exchangeLines = $exchangeDialogue['lines'] ?? [];
            $exchangeRecipeCount = count($exchangeRecipes);
          ?>
          <article class="item-detail exchange-item" id="exchange-<?= $exchangeId ?>">
            <div class="exchange-item-header">
              <div>
                <span class="badge">Exchange <?= (int)$exchange['exchange_order'] ?></span>
                <h3><?= h($exchange['label']) ?></h3>
                <p><?= h(compact_text($exchange['local_pressure'], 280)) ?></p>
              </div>
              <div class="exchange-stats">
                <span class="badge muted-badge"><?= $exchange['target_line_count'] !== null ? (int)$exchange['target_line_count'] . ' lines' : 'line target unset' ?></span>
                <span class="badge muted-badge"><?= count($exchangeLines) ?> saved lines</span>
                <span class="badge muted-badge"><?= $exchangeRecipeCount > 0 ? $exchangeRecipeCount . ' saved recipe' . ($exchangeRecipeCount === 1 ? '' : 's') : 'no saved recipe' ?></span>
              </div>
            </div>

            <details open>
              <summary>Exchange fields</summary>
              <form method="post" action="admin-api.php" class="stacked-card compact-form">
                <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                <input type="hidden" name="action" value="save_exchange">
                <input type="hidden" name="exchange_id" value="<?= $exchangeId ?>">
                <div class="mini-grid">
                  <label>Order<input name="exchange_order" type="number" value="<?= (int)$exchange['exchange_order'] ?>"></label>
                  <label>Target lines<input name="target_line_count" type="number" min="1" value="<?= h($exchange['target_line_count']) ?>"></label>
                </div>
                <label>Label<input name="label" value="<?= h($exchange['label']) ?>"></label>
                <label>Summary<?= ai_assist_button('exchange.summary', 'Exchange summary', $exchangeId, ['scene_id' => (int)$exchange['scene_id'], 'exchange_id' => $exchangeId]) ?><textarea name="summary" rows="2"><?= h($exchange['summary']) ?></textarea></label>
                <label>Local pressure<?= ai_assist_button('exchange.pressure', 'Exchange pressure', $exchangeId, ['scene_id' => (int)$exchange['scene_id'], 'exchange_id' => $exchangeId]) ?><textarea name="local_pressure" rows="3"><?= h($exchange['local_pressure']) ?></textarea></label>
                <label>Emotional core<?= ai_assist_button('exchange.pressure', 'Exchange emotional core', $exchangeId, ['scene_id' => (int)$exchange['scene_id'], 'exchange_id' => $exchangeId]) ?><textarea name="emotional_core" rows="2"><?= h($exchange['emotional_core']) ?></textarea></label>
                <div class="mini-grid">
                  <label>Entry state<?= ai_assist_button('exchange.pressure', 'Exchange entry state', $exchangeId, ['scene_id' => (int)$exchange['scene_id'], 'exchange_id' => $exchangeId]) ?><textarea name="entry_state" rows="2"><?= h($exchange['entry_state']) ?></textarea></label>
                  <label>Exit state<?= ai_assist_button('exchange.pressure', 'Exchange exit state', $exchangeId, ['scene_id' => (int)$exchange['scene_id'], 'exchange_id' => $exchangeId]) ?><textarea name="exit_state" rows="2"><?= h($exchange['exit_state']) ?></textarea></label>
                </div>
                <label>Required pivot<?= ai_assist_button('exchange.recipe', 'Exchange required pivot', $exchangeId, ['scene_id' => (int)$exchange['scene_id'], 'exchange_id' => $exchangeId]) ?><textarea name="required_pivot" rows="2"><?= h($exchange['required_pivot']) ?></textarea></label>
                <div class="mini-grid">
                  <label>Evidence object<input name="evidence_object" value="<?= h($exchange['evidence_object']) ?>"></label>
                  <label>Deadline<input name="deadline" value="<?= h($exchange['deadline']) ?>"></label>
                </div>
                <label>Public witnesses<?= ai_assist_button('exchange.pressure', 'Exchange public witnesses', $exchangeId, ['scene_id' => (int)$exchange['scene_id'], 'exchange_id' => $exchangeId]) ?><textarea name="public_witnesses" rows="2"><?= h($exchange['public_witnesses']) ?></textarea></label>
                <label>Song pressure<?= ai_assist_button('exchange.pressure', 'Exchange song pressure', $exchangeId, ['scene_id' => (int)$exchange['scene_id'], 'exchange_id' => $exchangeId]) ?><textarea name="song_pressure" rows="2"><?= h($exchange['song_pressure']) ?></textarea></label>
                <label>Status
                  <select name="status">
                    <?php foreach ($basicStatuses as $status): ?>
                      <option value="<?= h($status) ?>" <?= selected($status, $exchange['status']) ?>><?= h($status) ?></option>
                    <?php endforeach; ?>
                  </select>
                </label>
                <button class="btn">Save exchange fields</button>
              </form>
            </details>

            <details>
              <summary>Exchange recipe <?= $exchangeRecipeCount > 0 ? '(' . $exchangeRecipeCount . ' saved)' : '(not saved yet)' ?></summary>
              <form method="post" action="admin-api.php" class="stacked-card compact-form" data-exchange-recipe-form data-has-saved-recipe="<?= $exchangeRecipe ? '1' : '0' ?>">
                <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                <input type="hidden" name="action" value="save_exchange_recipe">
                <input type="hidden" name="exchange_id" value="<?= $exchangeId ?>">
                <input type="hidden" name="parent_scene_recipe_id" value="<?= h($activeExchangePlan['parent_scene_recipe_id'] ?? '') ?>">
                <div class="mini-grid">
                  <label>Template
                    <select name="template_id" data-exchange-template-select>
                      <option value="">Custom / none</option>
                      <?php foreach ($exchangeTemplates as $template): ?>
                        <option
                          value="<?= (int)$template['id'] ?>"
                          <?= $exchangeRecipe ? selected($template['id'], $exchangeRecipe['template_id']) : '' ?>
                          data-template-label="<?= h($template['label'] ?: $template['title']) ?>"
                          data-template-use-for="<?= h($template['use_for'] ?? '') ?>"
                          data-template-beats="<?= h(json_lines_text($template['beats_json'] ?? '')) ?>"
                          data-template-required-pivot="<?= h($template['required_pivot'] ?? '') ?>"
                          data-template-risk-notes="<?= h($template['risk_notes'] ?? '') ?>"
                        ><?= h($template['title']) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </label>
                  <label>Serves scene recipe by
                    <select name="relationship_to_scene_recipe">
                      <?php foreach ($exchangeRelationships as $relationship): ?>
                        <option value="<?= h($relationship) ?>" <?= $exchangeRecipe ? selected($relationship, $exchangeRecipe['relationship_to_scene_recipe']) : selected($relationship, 'intensifies') ?>><?= h($relationship) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </label>
                </div>
                <label>Label<input name="label" data-recipe-field="label" value="<?= h($exchangeRecipe['label'] ?? '') ?>" placeholder="[COMEDY] Smooth Intent → Practical Interruption"></label>
                <label>Use for<?= ai_assist_button('exchange.recipe', 'Exchange recipe use', $exchangeId, ['scene_id' => (int)$exchange['scene_id'], 'exchange_id' => $exchangeId]) ?><textarea name="use_for" data-recipe-field="use_for" rows="2"><?= h($exchangeRecipe['use_for'] ?? '') ?></textarea></label>
                <label>Beats, one per line<?= ai_assist_button('exchange.recipe', 'Exchange recipe beats', $exchangeId, ['scene_id' => (int)$exchange['scene_id'], 'exchange_id' => $exchangeId]) ?><textarea name="beats" data-recipe-field="beats" rows="5"><?= h(json_lines_text($exchangeRecipe['beats_json'] ?? '')) ?></textarea></label>
                <label>Required pivot<?= ai_assist_button('exchange.recipe', 'Exchange recipe pivot', $exchangeId, ['scene_id' => (int)$exchange['scene_id'], 'exchange_id' => $exchangeId]) ?><textarea name="required_pivot" data-recipe-field="required_pivot" rows="2"><?= h($exchangeRecipe['required_pivot'] ?? '') ?></textarea></label>
                <label>Tailored beats<?= ai_assist_button('exchange.recipe', 'Exchange tailored beats', $exchangeId, ['scene_id' => (int)$exchange['scene_id'], 'exchange_id' => $exchangeId]) ?><textarea name="tailored_beats" rows="5"><?= h(json_lines_text($exchangeRecipe['tailored_beats'] ?? '')) ?></textarea></label>
                <label>Pressure path<?= ai_assist_button('exchange.recipe', 'Exchange pressure path', $exchangeId, ['scene_id' => (int)$exchange['scene_id'], 'exchange_id' => $exchangeId]) ?><textarea name="pressure_path" rows="3"><?= h(json_lines_text($exchangeRecipe['pressure_path'] ?? '')) ?></textarea></label>
                <label>Risk notes<?= ai_assist_button('exchange.recipe', 'Exchange recipe risk notes', $exchangeId, ['scene_id' => (int)$exchange['scene_id'], 'exchange_id' => $exchangeId]) ?><textarea name="risk_notes" data-recipe-field="risk_notes" rows="2"><?= h($exchangeRecipe['risk_notes'] ?? '') ?></textarea></label>
                <button class="btn">Save exchange recipe</button>
              </form>
            </details>

            <details>
              <summary>Variables</summary>
              <div class="exchange-variable-list">
                <?php foreach ($exchangeVariables as $variable): ?>
                  <div class="line-row variable-row">
                    <span class="badge"><?= h($variable['status']) ?></span>
                    <strong><?= h($variable['variable_key']) ?></strong>
                    <span><?= h(compact_text($variable['variable_value'], 260)) ?></span>
                  </div>
                <?php endforeach; ?>
                <?php if (!$exchangeVariables): ?><div class="empty-state">No exchange variables yet.</div><?php endif; ?>
              </div>
              <form method="post" action="admin-api.php" class="stacked-card compact-form">
                <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                <input type="hidden" name="action" value="save_exchange_variable">
                <input type="hidden" name="exchange_id" value="<?= $exchangeId ?>">
                <div class="mini-grid">
                  <label>Type<input name="variable_type" value="note" placeholder="callback, pivot_phrase, banned_pattern"></label>
                  <label>Status
                    <select name="status">
                      <?php foreach ($variableStatuses as $status): ?>
                        <option value="<?= h($status) ?>"><?= h($status) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </label>
                </div>
                <label>Key<input name="variable_key" required placeholder="pivot_phrase"></label>
                <label>Value<?= ai_assist_button('note.content', 'Exchange variable value', null, ['scene_id' => (int)$exchange['scene_id'], 'exchange_id' => $exchangeId]) ?><textarea name="variable_value" rows="3" required></textarea></label>
                <button class="btn">Save exchange variable</button>
              </form>
            </details>

            <details>
              <summary>Exchange dialogue</summary>
              <form method="post" action="admin-api.php" class="dialogue-edit-form">
                <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                <input type="hidden" name="action" value="save_exchange_dialogue_edits">
                <input type="hidden" name="exchange_id" value="<?= $exchangeId ?>">
                <input type="hidden" name="version_id" value="<?= $exchangeDialogue ? (int)$exchangeDialogue['version']['id'] : 0 ?>">
                <p class="muted">Version: <?= $exchangeDialogue ? h($exchangeDialogue['version']['label']) : 'No exchange dialogue yet' ?></p>
                <label>New exchange version label<input name="label" placeholder="Exchange <?= (int)$exchange['exchange_order'] ?> draft <?= h(date('Y-m-d H:i')) ?>"></label>
                <div class="dialogue-editor script-page" data-dialogue-editor>
                  <?php foreach ($exchangeLines as $lineIndex => $line): ?>
                    <div class="script-line<?= is_stage_direction_speaker((string)$line['speaker']) ? ' is-stage-direction' : '' ?>" data-dialogue-row>
                      <input type="hidden" name="lines[<?= (int)$lineIndex ?>][id]" value="<?= (int)$line['id'] ?>">
                      <input type="hidden" name="lines[<?= (int)$lineIndex ?>][delete]" value="0" data-delete-input>
                      <input type="hidden" name="lines[<?= (int)$lineIndex ?>][stage_direction]" value="<?= h($line['stage_direction']) ?>">
                      <input type="hidden" name="lines[<?= (int)$lineIndex ?>][beat_label]" value="<?= h($line['beat_label']) ?>">
                      <input type="hidden" name="lines[<?= (int)$lineIndex ?>][pressure_shift]" value="<?= h($line['pressure_shift']) ?>">
                      <input type="hidden" name="lines[<?= (int)$lineIndex ?>][status_shift]" value="<?= h($line['status_shift']) ?>">
                      <input type="hidden" name="lines[<?= (int)$lineIndex ?>][evidence_used]" value="<?= h($line['evidence_used']) ?>">
                      <div class="script-speaker-cell">
                        <label class="script-speaker-field">
                          <span class="sr-only">Speaker</span>
                          <select class="script-speaker-select" name="lines[<?= (int)$lineIndex ?>][speaker]" aria-label="Speaker">
                            <?= speaker_options($characters, (string)$line['speaker']) ?>
                          </select>
                        </label>
                        <div class="script-line-controls" aria-label="Line actions">
                          <button type="button" class="script-tool" data-add-dialogue-row="above" title="Add line above" aria-label="Add line above">↑</button>
                          <button type="button" class="script-tool" data-add-dialogue-row="below" title="Add line below" aria-label="Add line below">↓</button>
                          <button type="button" class="script-tool danger" data-delete-dialogue-row title="Delete line" aria-label="Delete line">×</button>
                        </div>
                      </div>
                      <div class="script-text-cell">
                        <label class="script-text-field">
                          <span class="sr-only">Line</span>
                          <textarea class="script-line-text" name="lines[<?= (int)$lineIndex ?>][body]" rows="1" aria-label="Line"><?= h($line['body']) ?></textarea>
                          <?= ai_assist_button('dialogue.text', 'Exchange dialogue line', null, ['scene_id' => (int)$exchange['scene_id'], 'exchange_id' => $exchangeId, 'line_index' => (int)$lineIndex, 'speaker' => (string)$line['speaker']]) ?>
                        </label>
                        <label class="script-lock" title="Keep this line locked">
                          <input type="checkbox" name="lines[<?= (int)$lineIndex ?>][locked]" value="1" <?= checked($line['is_locked']) ?>>
                          <span class="sr-only">Locked</span>
                        </label>
                      </div>
                    </div>
                  <?php endforeach; ?>
                  <?php if (!$exchangeLines): ?>
                    <div class="script-line" data-dialogue-row>
                      <input type="hidden" name="lines[0][id]" value="new">
                      <input type="hidden" name="lines[0][delete]" value="0" data-delete-input>
                      <div class="script-speaker-cell">
                        <label class="script-speaker-field">
                          <span class="sr-only">Speaker</span>
                          <select class="script-speaker-select" name="lines[0][speaker]" aria-label="Speaker">
                            <?= speaker_options($characters) ?>
                          </select>
                        </label>
                        <div class="script-line-controls" aria-label="Line actions">
                          <button type="button" class="script-tool" data-add-dialogue-row="above" title="Add line above" aria-label="Add line above">↑</button>
                          <button type="button" class="script-tool" data-add-dialogue-row="below" title="Add line below" aria-label="Add line below">↓</button>
                          <button type="button" class="script-tool danger" data-delete-dialogue-row title="Delete line" aria-label="Delete line">×</button>
                        </div>
                      </div>
                      <div class="script-text-cell">
                        <label class="script-text-field">
                          <span class="sr-only">Line</span>
                          <textarea class="script-line-text" name="lines[0][body]" rows="1" aria-label="Line"></textarea>
                          <?= ai_assist_button('dialogue.text', 'Exchange dialogue line', null, ['scene_id' => (int)$exchange['scene_id'], 'exchange_id' => $exchangeId, 'line_index' => 0]) ?>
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
                    <input type="hidden" name="lines[__INDEX__][delete]" value="0" data-delete-input>
                    <div class="script-speaker-cell">
                      <label class="script-speaker-field">
                        <span class="sr-only">Speaker</span>
                        <select class="script-speaker-select" name="lines[__INDEX__][speaker]" aria-label="Speaker">
                          <?= speaker_options($characters) ?>
                        </select>
                      </label>
                      <div class="script-line-controls" aria-label="Line actions">
                        <button type="button" class="script-tool" data-add-dialogue-row="above" title="Add line above" aria-label="Add line above">↑</button>
                        <button type="button" class="script-tool" data-add-dialogue-row="below" title="Add line below" aria-label="Add line below">↓</button>
                        <button type="button" class="script-tool danger" data-delete-dialogue-row title="Delete line" aria-label="Delete line">×</button>
                      </div>
                    </div>
                    <div class="script-text-cell">
                      <label class="script-text-field">
                        <span class="sr-only">Line</span>
                        <textarea class="script-line-text" name="lines[__INDEX__][body]" rows="1" aria-label="Line"></textarea>
                        <?= ai_assist_button('dialogue.text', 'Exchange dialogue line', null, ['scene_id' => (int)$exchange['scene_id'], 'exchange_id' => $exchangeId, 'line_index' => '__INDEX__']) ?>
                      </label>
                      <label class="script-lock" title="Keep this line locked">
                        <input type="checkbox" name="lines[__INDEX__][locked]" value="1">
                        <span class="sr-only">Locked</span>
                      </label>
                    </div>
                  </div>
                </template>
                <div class="dialogue-actions">
                  <button class="btn subtle" type="button" data-add-dialogue-line>Add line at end</button>
                  <button class="btn primary">Save exchange dialogue</button>
                </div>
              </form>
            </details>
          </article>
        <?php endforeach; ?>
        <?php if (!$activeExchanges): ?>
          <div class="empty-state">No exchanges in the current plan yet.</div>
        <?php endif; ?>
      </div>

      <div class="two-col exchange-template-admin">
        <form method="post" action="admin-api.php" class="stacked-card">
          <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="action" value="save_exchange_recipe_template">
          <h3>Add exchange recipe template</h3>
          <label>Title<input name="title" required placeholder="Smooth Intent → Practical Interruption"></label>
          <label>Slug<input name="slug" placeholder="comedy__smooth_intent_practical_interruption"></label>
          <label>Label<input name="label" placeholder="[COMEDY] Smooth Intent → Practical Interruption"></label>
          <div class="mini-grid">
            <label>Category<input name="category" value="comedy"></label>
            <label>UI prefix<input name="ui_prefix" value="[COMEDY]"></label>
          </div>
          <label>Tone intensity<input name="tone_intensity" placeholder="low, medium, high"></label>
          <label>Scene modes, one per line<textarea name="scene_modes" rows="3"></textarea></label>
          <label>Use for<?= ai_assist_button('recipe.content', 'Exchange template use', null, ['scene_id' => (int)$activeSceneId]) ?><textarea name="use_for" rows="3"></textarea></label>
          <label>Beats, one per line<?= ai_assist_button('recipe.content', 'Exchange template beats', null, ['scene_id' => (int)$activeSceneId]) ?><textarea name="beats" rows="6"></textarea></label>
          <label>Required pivot<?= ai_assist_button('recipe.content', 'Exchange template pivot', null, ['scene_id' => (int)$activeSceneId]) ?><textarea name="required_pivot" rows="2"></textarea></label>
          <label>Comedy engine, one per line<?= ai_assist_button('recipe.content', 'Exchange template comedy engine', null, ['scene_id' => (int)$activeSceneId]) ?><textarea name="comedy_engine" rows="3"></textarea></label>
          <div class="mini-grid">
            <label>Default A act<input name="default_a_act"></label>
            <label>Default B response<input name="default_b_response"></label>
          </div>
          <label>Risk notes<?= ai_assist_button('recipe.content', 'Exchange template risk notes', null, ['scene_id' => (int)$activeSceneId]) ?><textarea name="risk_notes" rows="2"></textarea></label>
          <label class="checkbox"><input type="checkbox" name="is_active" value="1" checked> Active</label>
          <button class="btn">Add exchange template</button>
        </form>
        <div class="list-card">
          <h3>Exchange recipe templates</h3>
          <?php foreach ($exchangeTemplates as $template): ?>
            <details class="item-detail">
              <summary><strong><?= h($template['title']) ?></strong> <span class="badge"><?= $template['is_active'] ? 'active' : 'off' ?></span></summary>
              <p><?= h(compact_text($template['use_for'], 260)) ?></p>
              <pre><?= h(json_lines_text($template['beats_json'])) ?></pre>
            </details>
          <?php endforeach; ?>
        </div>
      </div>
    </section>

    <section id="dialogue" class="panel">
      <div class="section-header">
        <div>
          <p class="eyebrow">Write and lock</p>
          <h2>Dialogue</h2>
          <p>Paste accepted GPT output here. Format: <code>REX: line</code>.</p>
        </div>
      </div>
      <div class="two-col">
        <form method="post" action="admin-api.php" class="stacked-card">
          <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="action" value="paste_dialogue">
          <label>Scene
            <select name="scene_id">
              <?php foreach ($scenes as $scene): ?>
                <option value="<?= (int)$scene['id'] ?>" <?= selected($scene['id'], $activeSceneId) ?>><?= h($scene['title']) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>Recipe used
            <select name="recipe_id">
              <option value="">Unknown / mixed</option>
              <?php foreach ($recipes as $recipe): ?>
                <option value="<?= (int)$recipe['id'] ?>"><?= h($recipe['title']) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>Version label<input name="label" placeholder="draft_04, Rex sharper, Recipe 2"></label>
          <label>Dialogue<?= ai_assist_button('dialogue.text', 'Dialogue draft', null, ['scene_id' => (int)$activeSceneId]) ?><textarea name="dialogue_text" rows="12" placeholder="VICTOR: It is a gift, Rex.\nREX: A gift does not usually need witnesses."></textarea></label>
          <label>Notes<?= ai_assist_button('note.content', 'Dialogue version notes', null, ['scene_id' => (int)$activeSceneId]) ?><textarea name="notes" rows="3" placeholder="What changed / why this is useful"></textarea></label>
          <button class="btn primary">Save dialogue version</button>
        </form>

        <div class="stacked-card script-editor-card">
          <h3>Current dialogue for active scene</h3>
          <form method="post" action="admin-api.php" class="dialogue-edit-form">
            <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="action" value="save_dialogue_edits">
            <input type="hidden" name="scene_id" value="<?= (int)$activeSceneId ?>">
            <input type="hidden" name="version_id" value="<?= $latest ? (int)$latest['version']['id'] : 0 ?>">
            <p class="muted">Version: <?= $latest ? h($latest['version']['label']) : 'No current version yet' ?></p>
            <label>New version label
              <input name="label" placeholder="Manual edit <?= h(date('Y-m-d H:i')) ?>">
            </label>
            <label class="checkbox exchange-toggle"><input type="checkbox" data-exchange-group-toggle> Show exchange groups</label>
            <div class="dialogue-editor script-page" data-dialogue-editor data-exchange-group-editor>
              <?php $latestLines = $latest['lines'] ?? []; ?>
              <?php $openExchangeGroup = false; ?>
              <?php foreach ($latestLines as $index => $line): ?>
                <?php
                  $lineExchangeOrder = $line['exchange_order'] ?? null;
                  $lineExchangeLabel = (string)($line['exchange_label'] ?? '');
                  $lineExchangeKey = $lineExchangeOrder !== null && $lineExchangeOrder !== '' ? 'exchange-' . (string)$lineExchangeOrder : 'unassigned';
                  $previousLine = $latestLines[$index - 1] ?? null;
                  $previousKey = $previousLine ? (($previousLine['exchange_order'] ?? '') !== '' ? 'exchange-' . (string)$previousLine['exchange_order'] : 'unassigned') : null;
                  $exchangeGroupClasses = ['exchange-dialogue-group'];
                  $exchangeGroupClasses[] = $lineExchangeKey === 'unassigned' ? 'is-unassigned' : 'has-exchange-attribution';
                  $exchangeMarker = $lineExchangeKey === 'unassigned'
                    ? 'Unassigned dialogue'
                    : 'Exchange ' . (string)$lineExchangeOrder . ($lineExchangeLabel !== '' ? ' — ' . $lineExchangeLabel : '');
                ?>
                <?php if ($lineExchangeKey !== $previousKey): ?>
                  <?php if ($openExchangeGroup): ?>
                    </div>
                  <?php endif; ?>
                  <div class="<?= h(implode(' ', $exchangeGroupClasses)) ?>" data-exchange-dialogue-group data-exchange-id="<?= h((string)($line['exchange_id'] ?? '')) ?>" data-exchange-order="<?= h((string)($line['exchange_order'] ?? '')) ?>" data-exchange-label="<?= h($lineExchangeLabel) ?>">
                    <div class="exchange-group-marker" data-exchange-group-marker><?= h($exchangeMarker) ?></div>
                  <?php $openExchangeGroup = true; ?>
                <?php endif; ?>
                <div class="script-line<?= is_stage_direction_speaker((string)$line['speaker']) ? ' is-stage-direction' : '' ?>" data-dialogue-row data-exchange-id="<?= h((string)($line['exchange_id'] ?? '')) ?>" data-exchange-order="<?= h((string)($line['exchange_order'] ?? '')) ?>" data-exchange-label="<?= h($lineExchangeLabel) ?>">
                  <input type="hidden" name="lines[<?= (int)$index ?>][id]" value="<?= (int)$line['id'] ?>">
                  <input type="hidden" name="lines[<?= (int)$index ?>][delete]" value="0" data-delete-input>
                  <input type="hidden" name="lines[<?= (int)$index ?>][stage_direction]" value="<?= h($line['stage_direction']) ?>">
                  <input type="hidden" name="lines[<?= (int)$index ?>][beat_label]" value="<?= h($line['beat_label']) ?>">
                  <input type="hidden" name="lines[<?= (int)$index ?>][pressure_shift]" value="<?= h($line['pressure_shift']) ?>">
                  <input type="hidden" name="lines[<?= (int)$index ?>][status_shift]" value="<?= h($line['status_shift']) ?>">
                  <input type="hidden" name="lines[<?= (int)$index ?>][evidence_used]" value="<?= h($line['evidence_used']) ?>">
                  <input type="hidden" name="lines[<?= (int)$index ?>][exchange_id]" value="<?= h((string)($line['exchange_id'] ?? '')) ?>" data-exchange-id-input>
                  <input type="hidden" name="lines[<?= (int)$index ?>][exchange_order]" value="<?= h((string)($line['exchange_order'] ?? '')) ?>" data-exchange-order-input>
                  <input type="hidden" name="lines[<?= (int)$index ?>][exchange_label]" value="<?= h($lineExchangeLabel) ?>" data-exchange-label-input>
                  <div class="script-speaker-cell">
                    <label class="script-speaker-field">
                      <span class="sr-only">Speaker</span>
                      <select class="script-speaker-select" name="lines[<?= (int)$index ?>][speaker]" aria-label="Speaker">
                        <?= speaker_options($characters, (string)$line['speaker']) ?>
                      </select>
                    </label>
                    <div class="script-line-controls" aria-label="Line actions">
                      <button type="button" class="script-tool" data-add-dialogue-row="above" title="Add line above" aria-label="Add line above">↑</button>
                      <button type="button" class="script-tool" data-add-dialogue-row="below" title="Add line below" aria-label="Add line below">↓</button>
                      <button type="button" class="script-tool danger" data-delete-dialogue-row title="Delete line" aria-label="Delete line">×</button>
                    </div>
                  </div>
                  <div class="script-text-cell">
                    <label class="script-text-field">
                      <span class="sr-only">Line</span>
                      <textarea class="script-line-text" name="lines[<?= (int)$index ?>][body]" rows="1" aria-label="Line"><?= h($line['body']) ?></textarea>
                      <?= ai_assist_button('dialogue.text', 'Dialogue line', null, ['scene_id' => (int)$activeSceneId, 'exchange_id' => (string)($line['exchange_id'] ?? ''), 'line_index' => (int)$index, 'speaker' => (string)$line['speaker']]) ?>
                    </label>
                    <label class="script-lock" title="Keep this line locked">
                      <input type="checkbox" name="lines[<?= (int)$index ?>][locked]" value="1" <?= checked($line['is_locked']) ?>>
                      <span class="sr-only">Locked</span>
                    </label>
                  </div>
                </div>
              <?php endforeach; ?>
              <?php if ($openExchangeGroup): ?>
                </div>
              <?php endif; ?>
              <?php if (!$latest): ?>
                <div class="script-line" data-dialogue-row data-exchange-id="" data-exchange-order="" data-exchange-label="">
                  <input type="hidden" name="lines[0][id]" value="new">
                  <input type="hidden" name="lines[0][delete]" value="0" data-delete-input>
                  <input type="hidden" name="lines[0][exchange_id]" value="" data-exchange-id-input>
                  <input type="hidden" name="lines[0][exchange_order]" value="" data-exchange-order-input>
                  <input type="hidden" name="lines[0][exchange_label]" value="" data-exchange-label-input>
                  <div class="script-speaker-cell">
                    <label class="script-speaker-field">
                      <span class="sr-only">Speaker</span>
                      <select class="script-speaker-select" name="lines[0][speaker]" aria-label="Speaker">
                        <?= speaker_options($characters) ?>
                      </select>
                    </label>
                    <div class="script-line-controls" aria-label="Line actions">
                      <button type="button" class="script-tool" data-add-dialogue-row="above" title="Add line above" aria-label="Add line above">↑</button>
                      <button type="button" class="script-tool" data-add-dialogue-row="below" title="Add line below" aria-label="Add line below">↓</button>
                      <button type="button" class="script-tool danger" data-delete-dialogue-row title="Delete line" aria-label="Delete line">×</button>
                    </div>
                  </div>
                  <div class="script-text-cell">
                    <label class="script-text-field">
                      <span class="sr-only">Line</span>
                      <textarea class="script-line-text" name="lines[0][body]" rows="1" aria-label="Line"></textarea>
                      <?= ai_assist_button('dialogue.text', 'Dialogue line', null, ['scene_id' => (int)$activeSceneId, 'line_index' => 0]) ?>
                    </label>
                    <label class="script-lock" title="Keep this line locked">
                      <input type="checkbox" name="lines[0][locked]" value="1">
                      <span class="sr-only">Locked</span>
                    </label>
                  </div>
                </div>
              <?php endif; ?>
            </div>
            <?php if (!$latest): ?>
              <div class="empty-state">No dialogue version saved for this scene yet. Add lines below, then save.</div>
            <?php endif; ?>
            <template id="dialogue-line-template" data-dialogue-line-template>
              <div class="script-line" data-dialogue-row data-exchange-id="" data-exchange-order="" data-exchange-label="">
                <input type="hidden" name="lines[__INDEX__][id]" value="new">
                <input type="hidden" name="lines[__INDEX__][delete]" value="0" data-delete-input>
                <input type="hidden" name="lines[__INDEX__][exchange_id]" value="" data-exchange-id-input>
                <input type="hidden" name="lines[__INDEX__][exchange_order]" value="" data-exchange-order-input>
                <input type="hidden" name="lines[__INDEX__][exchange_label]" value="" data-exchange-label-input>
                <div class="script-speaker-cell">
                  <label class="script-speaker-field">
                    <span class="sr-only">Speaker</span>
                    <select class="script-speaker-select" name="lines[__INDEX__][speaker]" aria-label="Speaker">
                      <?= speaker_options($characters) ?>
                    </select>
                  </label>
                  <div class="script-line-controls" aria-label="Line actions">
                    <button type="button" class="script-tool" data-add-dialogue-row="above" title="Add line above" aria-label="Add line above">↑</button>
                    <button type="button" class="script-tool" data-add-dialogue-row="below" title="Add line below" aria-label="Add line below">↓</button>
                    <button type="button" class="script-tool danger" data-delete-dialogue-row title="Delete line" aria-label="Delete line">×</button>
                  </div>
                </div>
                <div class="script-text-cell">
                  <label class="script-text-field">
                    <span class="sr-only">Line</span>
                    <textarea class="script-line-text" name="lines[__INDEX__][body]" rows="1" aria-label="Line"></textarea>
                    <?= ai_assist_button('dialogue.text', 'Dialogue line', null, ['scene_id' => (int)$activeSceneId, 'line_index' => '__INDEX__']) ?>
                  </label>
                  <label class="script-lock" title="Keep this line locked">
                    <input type="checkbox" name="lines[__INDEX__][locked]" value="1">
                    <span class="sr-only">Locked</span>
                  </label>
                </div>
              </div>
            </template>
            <div class="dialogue-actions">
              <button class="btn subtle" type="button" data-add-dialogue-line>Add line at end</button>
              <button class="btn primary">Save edited dialogue</button>
            </div>
          </form>
        </div>
      </div>
    </section>

    <section id="characters" class="panel">
      <div class="section-header"><div><p class="eyebrow">Living variables</p><h2>Characters</h2></div></div>
      <div class="two-col">
        <form method="post" action="admin-api.php" class="stacked-card">
          <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="action" value="save_character">
          <label>Name<input name="name" required placeholder="Rex"></label>
          <label>Slug<input name="slug" placeholder="rex"></label>
          <label>Archetype<input name="archetype" placeholder="Dignity fighter"></label>
          <label>Core identity<?= ai_assist_button('character.description', 'Character core identity', null, ['scene_id' => (int)$activeSceneId]) ?><textarea name="core_identity" rows="4"></textarea></label>
          <label>Current want<?= ai_assist_button('character.want', 'Character current want', null, ['scene_id' => (int)$activeSceneId]) ?><textarea name="current_want" rows="3"></textarea></label>
          <label>Current fear<?= ai_assist_button('character.fear', 'Character current fear', null, ['scene_id' => (int)$activeSceneId]) ?><textarea name="current_fear" rows="3"></textarea></label>
          <label>Current state<?= ai_assist_button('character.state', 'Character current state', null, ['scene_id' => (int)$activeSceneId]) ?><textarea name="current_state" rows="3"></textarea></label>
          <label>Arc notes<?= ai_assist_button('character.description', 'Character arc notes', null, ['scene_id' => (int)$activeSceneId]) ?><textarea name="arc_notes" rows="3"></textarea></label>
          <label>Voice notes<?= ai_assist_button('character.voice', 'Character voice notes', null, ['scene_id' => (int)$activeSceneId]) ?><textarea name="voice_notes" rows="3"></textarea></label>
          <label>Do not write<?= ai_assist_button('character.boundaries', 'Character do-not-write notes', null, ['scene_id' => (int)$activeSceneId]) ?><textarea name="do_not_write" rows="3"></textarea></label>
          <label>Status<select name="status"><?php foreach ($basicStatuses as $status): ?><option value="<?= h($status) ?>"><?= h($status) ?></option><?php endforeach; ?></select></label>
          <button class="btn primary">Add character</button>
        </form>
        <div class="list-card">
          <?php foreach ($characters as $character): ?>
            <details class="item-detail">
              <summary><strong><?= h($character['name']) ?></strong> <span class="badge"><?= h($character['status']) ?></span></summary>
              <form method="post" action="admin-api.php" class="compact-form" data-testid="character-edit-form">
                <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                <input type="hidden" name="action" value="save_character">
                <input type="hidden" name="id" value="<?= (int)$character['id'] ?>">
                <label>Name<input name="name" required value="<?= h($character['name']) ?>"></label>
                <label>Slug<input name="slug" value="<?= h($character['slug']) ?>"></label>
                <label>Archetype<input name="archetype" value="<?= h($character['archetype']) ?>"></label>
                <label>Core identity<?= ai_assist_button('character.description', 'Character core identity', (int)$character['id'], ['scene_id' => (int)$activeSceneId]) ?><textarea name="core_identity" rows="4"><?= h($character['core_identity']) ?></textarea></label>
                <label>Current want<?= ai_assist_button('character.want', 'Character current want', (int)$character['id'], ['scene_id' => (int)$activeSceneId]) ?><textarea name="current_want" rows="3" data-testid="character-current-want"><?= h($character['current_want']) ?></textarea></label>
                <label>Current fear<?= ai_assist_button('character.fear', 'Character current fear', (int)$character['id'], ['scene_id' => (int)$activeSceneId]) ?><textarea name="current_fear" rows="3"><?= h($character['current_fear']) ?></textarea></label>
                <label>Current state<?= ai_assist_button('character.state', 'Character current state', (int)$character['id'], ['scene_id' => (int)$activeSceneId]) ?><textarea name="current_state" rows="3"><?= h($character['current_state']) ?></textarea></label>
                <label>Arc notes<?= ai_assist_button('character.description', 'Character arc notes', (int)$character['id'], ['scene_id' => (int)$activeSceneId]) ?><textarea name="arc_notes" rows="3"><?= h($character['arc_notes']) ?></textarea></label>
                <label>Voice notes<?= ai_assist_button('character.voice', 'Character voice notes', (int)$character['id'], ['scene_id' => (int)$activeSceneId]) ?><textarea name="voice_notes" rows="3"><?= h($character['voice_notes']) ?></textarea></label>
                <label>Do not write<?= ai_assist_button('character.boundaries', 'Character do-not-write notes', (int)$character['id'], ['scene_id' => (int)$activeSceneId]) ?><textarea name="do_not_write" rows="3"><?= h($character['do_not_write']) ?></textarea></label>
                <label>Status<select name="status"><?php foreach ($basicStatuses as $status): ?><option value="<?= h($status) ?>" <?= selected($status, $character['status']) ?>><?= h($status) ?></option><?php endforeach; ?></select></label>
                <button class="btn">Save character</button>
              </form>
            </details>
          <?php endforeach; ?>
        </div>
      </div>
    </section>

    <section id="scenes" class="panel">
      <div class="section-header"><div><p class="eyebrow">Pressure containers</p><h2>Scenes</h2></div></div>
      <div class="two-col">
        <form method="post" action="admin-api.php" class="stacked-card">
          <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="action" value="save_scene">
          <label>Title<input name="title" required placeholder="Birthday Pressure"></label>
          <label>Slug<input name="slug" placeholder="birthday-pressure"></label>
          <div class="mini-grid"><label>Act<input name="act_number" type="number"></label><label>Scene #<input name="scene_number" type="number" step="0.1"></label></div>
          <label>Location<input name="location"></label>
          <label>Summary<?= ai_assist_button('scene.summary', 'Scene summary', null) ?><textarea name="summary" rows="3"></textarea></label>
          <label>Pressure<?= ai_assist_button('scene.pressure', 'Scene pressure', null) ?><textarea name="pressure" rows="4"></textarea></label>
          <label>Emotional core<?= ai_assist_button('scene.emotional_core', 'Scene emotional core', null) ?><textarea name="emotional_core" rows="3"></textarea></label>
          <label>Public witnesses<?= ai_assist_button('scene.public_witnesses', 'Scene public witnesses', null) ?><textarea name="public_witnesses" rows="2"></textarea></label>
          <div class="mini-grid"><label>Evidence object<input name="evidence_object"></label><label>Deadline<input name="deadline"></label></div>
          <label>Exit state<?= ai_assist_button('scene.exit_state', 'Scene exit state', null) ?><textarea name="exit_state" rows="3"></textarea></label>
          <label>Song trigger<?= ai_assist_button('scene.song_trigger', 'Scene song trigger', null) ?><textarea name="song_trigger" rows="3"></textarea></label>
          <label>Status<select name="status"><?php foreach ($basicStatuses as $status): ?><option value="<?= h($status) ?>"><?= h($status) ?></option><?php endforeach; ?></select></label>
          <button type="submit" class="btn primary">Add scene</button>
        </form>
        <div class="stacked-card">
          <h3>Assign character to scene</h3>
          <form method="post" action="admin-api.php">
            <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="action" value="assign_character_to_scene">
            <label>Scene<select name="scene_id"><?php foreach ($scenes as $scene): ?><option value="<?= (int)$scene['id'] ?>"><?= h($scene['title']) ?></option><?php endforeach; ?></select></label>
            <label>Character<select name="character_id"><?php foreach ($characters as $character): ?><option value="<?= (int)$character['id'] ?>"><?= h($character['name']) ?></option><?php endforeach; ?></select></label>
            <label>Role<input name="role_label" placeholder="target, pressure source"></label>
            <label>Scene want<?= ai_assist_button('character.want', 'Scene character want', null, ['scene_id' => (int)$activeSceneId]) ?><textarea name="scene_want" rows="2"></textarea></label>
            <label>Tactic<?= ai_assist_button('character.description', 'Scene character tactic', null, ['scene_id' => (int)$activeSceneId]) ?><textarea name="tactic" rows="2"></textarea></label>
            <label>Leverage<?= ai_assist_button('character.description', 'Scene character leverage', null, ['scene_id' => (int)$activeSceneId]) ?><textarea name="leverage_notes" rows="2"></textarea></label>
            <label>Risk<?= ai_assist_button('character.fear', 'Scene character risk', null, ['scene_id' => (int)$activeSceneId]) ?><textarea name="risk_notes" rows="2"></textarea></label>
            <label>Current state<?= ai_assist_button('character.state', 'Scene character state', null, ['scene_id' => (int)$activeSceneId]) ?><textarea name="current_state" rows="2"></textarea></label>
            <button class="btn">Save scene-character state</button>
          </form>
          <hr>
          <h3>Scene list</h3>
          <?php foreach ($scenes as $scene): ?>
            <details class="item-detail"><summary><strong><?= h($scene['title']) ?></strong> <span class="badge"><?= h($scene['status']) ?></span></summary><p><?= h(compact_text($scene['pressure'], 420)) ?></p></details>
          <?php endforeach; ?>
        </div>
      </div>
    </section>

    <section id="bible" class="panel">
      <div class="section-header"><div><p class="eyebrow">Living bible</p><h2>Canon, callbacks, debts, and changing notes</h2></div></div>
      <div class="two-col">
        <form method="post" action="admin-api.php" class="stacked-card">
          <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="action" value="save_context">
          <label>Type
            <select name="item_type">
              <?php foreach ($contextItemTypes as $type): ?>
                <option value="<?= h($type) ?>"><?= h($type) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>Title<input name="title" required></label>
          <label>Body<?= ai_assist_button('note.content', 'Bible note body', null, ['scene_id' => (int)$activeSceneId]) ?><textarea name="body" rows="8" required placeholder="Paste evolving information here."></textarea></label>
          <label>Tags<input name="tags" placeholder="rex,card,act1"></label>
          <div class="mini-grid">
            <label>Scene<select name="scene_id"><option value="">Global</option><?php foreach ($scenes as $scene): ?><option value="<?= (int)$scene['id'] ?>"><?= h($scene['title']) ?></option><?php endforeach; ?></select></label>
            <label>Character<select name="character_id"><option value="">None</option><?php foreach ($characters as $character): ?><option value="<?= (int)$character['id'] ?>"><?= h($character['name']) ?></option><?php endforeach; ?></select></label>
          </div>
          <label>Status<select name="status"><option>active</option><option>experimental</option><option>deprecated</option><option>locked</option><option>scene_specific</option><option>arc_future</option><option>contradiction</option></select></label>
          <button class="btn primary">Store bible item</button>
        </form>

        <form method="post" action="admin-api.php" class="stacked-card">
          <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="action" value="save_canon">
          <h3>Canon variable</h3>
          <label>Entity type<input name="entity_type" value="project"></label>
          <label>Entity name<input name="entity_name" placeholder="Rex, Victor, Card, Act 1"></label>
          <label>Variable key<input name="item_key" required placeholder="private_want"></label>
          <label>Value<?= ai_assist_button('canon.content', 'Canon value', null, ['scene_id' => (int)$activeSceneId]) ?><textarea name="item_value" rows="5" required></textarea></label>
          <div class="mini-grid">
            <label>Status<select name="status"><option>active</option><option>experimental</option><option>deprecated</option><option>locked</option><option>scene_specific</option><option>arc_future</option><option>contradiction</option></select></label>
            <label>Priority<input name="priority" type="number" min="1" max="9" value="5"></label>
          </div>
          <label>Scene<select name="scene_id"><option value="">Global</option><?php foreach ($scenes as $scene): ?><option value="<?= (int)$scene['id'] ?>"><?= h($scene['title']) ?></option><?php endforeach; ?></select></label>
          <button class="btn">Save canon variable</button>
        </form>
      </div>
      <div class="list-card full-width">
        <?php foreach ($contextItems as $item): ?>
          <details class="item-detail"><summary><strong><?= h($item['title']) ?></strong> <span class="badge"><?= h($item['item_type']) ?></span> <span class="badge muted-badge"><?= h($item['status']) ?></span></summary><p><?= h($item['body']) ?></p></details>
        <?php endforeach; ?>
      </div>
    </section>

    <section id="recipes" class="panel">
      <div class="section-header"><div><p class="eyebrow">Stored pressure machinery</p><h2>Recipes</h2></div></div>
      <div class="two-col">
        <form method="post" action="admin-api.php" class="stacked-card">
          <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="action" value="save_recipe">
          <label>Title<input name="title" required placeholder="False Choice Corridor"></label>
          <label>Slug<input name="slug"></label>
          <label>Category<input name="category" value="dialogue_pressure"></label>
          <label>Summary<?= ai_assist_button('recipe.content', 'Recipe summary', null, ['scene_id' => (int)$activeSceneId]) ?><textarea name="summary" rows="3"></textarea></label>
          <label>Abstract beats, one per line<?= ai_assist_button('recipe.content', 'Recipe abstract beats', null, ['scene_id' => (int)$activeSceneId]) ?><textarea name="abstract_beats" rows="7"></textarea></label>
          <label>Pressure type<input name="pressure_type"></label>
          <label>Fit notes<?= ai_assist_button('recipe.content', 'Recipe fit notes', null, ['scene_id' => (int)$activeSceneId]) ?><textarea name="fit_notes" rows="2"></textarea></label>
          <label>Risk notes<?= ai_assist_button('recipe.content', 'Recipe risk notes', null, ['scene_id' => (int)$activeSceneId]) ?><textarea name="risk_notes" rows="2"></textarea></label>
          <label class="checkbox"><input type="checkbox" name="is_active" value="1" checked> Active</label>
          <button class="btn primary">Add recipe</button>
        </form>
        <div class="list-card">
          <?php foreach ($recipes as $recipe): ?>
            <details class="item-detail">
              <summary><strong><?= h($recipe['title']) ?></strong> <span class="badge"><?= $recipe['is_active'] ? 'active' : 'off' ?></span></summary>
              <p><?= h($recipe['summary']) ?></p>
              <pre><?= h(json_encode(json_decode((string)$recipe['abstract_beats_json'], true), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?></pre>
            </details>
          <?php endforeach; ?>
        </div>
      </div>
    </section>

    <section id="rules" class="panel">
      <div class="section-header"><div><p class="eyebrow">Versioned style rules</p><h2>Rules</h2></div></div>
      <div class="two-col">
        <form method="post" action="admin-api.php" class="stacked-card">
          <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="action" value="save_ruleset">
          <label>Title<input name="title" required placeholder="Style Rules v2"></label>
          <label>Slug<input name="slug" placeholder="style_rules_v2"></label>
          <label>Rules<?= ai_assist_button('rule.content', 'Writing rules', null) ?><textarea name="rules_text" rows="12" required></textarea></label>
          <label>Status<select name="status"><option>active</option><option>experimental</option><option>deprecated</option><option>locked</option></select></label>
          <label class="checkbox"><input type="checkbox" name="is_active" value="1" checked> Make active</label>
          <button class="btn primary">Save rule set</button>
        </form>
        <div class="list-card">
          <?php foreach ($ruleSets as $rules): ?>
            <details class="item-detail" <?= $rules['is_active'] ? 'open' : '' ?>><summary><strong><?= h($rules['title']) ?></strong> <span class="badge"><?= $rules['is_active'] ? 'active' : h($rules['status']) ?></span></summary><pre><?= h($rules['rules_text']) ?></pre></details>
          <?php endforeach; ?>
        </div>
      </div>
    </section>

    <section id="history" class="panel">
      <div class="section-header">
        <div>
          <p class="eyebrow">Every non-dialogue change</p>
          <h2>Version History</h2>
          <p>Dialogue keeps its own draft versions. This log tracks scenes, characters, recipes, rules, canon, context, recipe previews, and scene-character state.</p>
        </div>
      </div>
      <div class="history-list">
        <?php foreach ($recentRevisions as $revision): ?>
          <article class="history-item">
            <div class="history-meta">
              <span class="badge"><?= h($revision['action']) ?></span>
              <strong><?= h($revision['entity_label'] ?: $revision['entity_table']) ?></strong>
              <span class="muted"><?= h($revision['entity_table']) ?> #<?= (int)$revision['entity_id'] ?></span>
              <span class="muted"><?= h($revision['created_at']) ?> by <?= h($revision['created_by']) ?></span>
              <?php if ($revision['batch_label']): ?><span class="muted"><?= h($revision['batch_label']) ?></span><?php endif; ?>
            </div>
            <div class="history-actions">
              <?php if ($revision['new_snapshot']): ?>
                <form method="post" action="admin-api.php" onsubmit="return confirm('Restore this saved version into the live app? The restore itself will be logged as a new revision.');">
                  <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                  <input type="hidden" name="action" value="restore_revision">
                  <input type="hidden" name="revision_id" value="<?= (int)$revision['id'] ?>">
                  <button class="btn">Restore this version</button>
                </form>
              <?php endif; ?>
            </div>
            <details>
              <summary>Show saved version</summary>
              <pre><?= h($revision['new_snapshot'] ?: 'No saved snapshot.') ?></pre>
            </details>
            <?php if ($revision['old_snapshot']): ?>
              <details>
                <summary>Show previous version</summary>
                <pre><?= h($revision['old_snapshot']) ?></pre>
              </details>
            <?php endif; ?>
          </article>
        <?php endforeach; ?>
        <?php if (!$recentRevisions): ?>
          <div class="empty-state">No non-dialogue revisions yet. New GPT and web UI saves will appear here.</div>
        <?php endif; ?>
      </div>
    </section>

    <section id="setup" class="panel">
      <div class="section-header"><div><p class="eyebrow">Custom GPT wiring</p><h2>GPT Setup</h2><p>Use this section while configuring your Custom GPT Action.</p></div></div>
      <form method="post" action="admin-api.php" class="stacked-card narrow">
        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="update_base_url">
        <label>Site name<input name="site_name" value="<?= h($siteName) ?>"></label>
        <label>Base URL<input name="base_url" value="<?= h($baseUrl) ?>" placeholder="https://yourdomain.com"></label>
        <button class="btn">Save setup values</button>
      </form>
      <div class="endpoint-grid">
        <div class="card"><h3>Health check</h3><code><?= h($baseUrl ?: 'https://yourdomain.com') ?>/api/ping.php</code></div>
        <div class="card"><h3>Active packet</h3><code><?= h($baseUrl ?: 'https://yourdomain.com') ?>/api/get-current-writing-packet.php?mode=thin</code></div>
        <div class="card"><h3>OpenAPI file</h3><code>gpt/ACTIONS_OPENAPI.yaml</code></div>
        <div class="card"><h3>GPT instructions</h3><code>gpt/GPT_INSTRUCTIONS.md</code></div>
      </div>
    </section>
  </main>
</div>
<div class="ai-assist-modal" data-ai-assist-modal hidden role="dialog" aria-modal="true" aria-labelledby="ai-assist-title">
  <div class="ai-assist-dialog">
    <div class="ai-assist-header">
      <div>
        <p class="eyebrow">AI Field Assist</p>
        <h2 id="ai-assist-title" data-ai-assist-field-title>Field</h2>
      </div>
      <button type="button" class="script-tool" data-ai-assist-close aria-label="Close AI Assist">×</button>
    </div>
    <div class="ai-assist-status" data-ai-assist-status></div>
    <div class="ai-assist-grid">
      <section class="ai-assist-section">
        <h3>Quick</h3>
        <label>Prompt
          <select data-ai-assist-prompt data-testid="ai-assist-prompt"></select>
        </label>
        <label>Version
          <select data-ai-assist-version data-testid="ai-assist-version"></select>
        </label>
        <label>Goal / What should change?
          <textarea rows="3" data-ai-assist-goal data-testid="ai-assist-goal" placeholder="Keep the meaning but make it more playable and concise."></textarea>
        </label>
        <label>Context preset
          <select data-ai-assist-preset data-testid="ai-assist-preset"></select>
        </label>
        <div>
          <span class="field-label">Context variables</span>
          <div data-ai-assist-context-variables class="ai-assist-checklist compact"></div>
        </div>
        <label>Provider
          <select data-ai-assist-provider data-testid="ai-assist-provider"></select>
        </label>
        <label>Model
          <select data-ai-assist-model data-testid="ai-assist-model"></select>
        </label>
        <div class="dialogue-actions">
          <button type="button" class="btn" data-ai-assist-preview data-testid="ai-assist-preview">Preview request</button>
          <button type="button" class="btn primary" data-ai-assist-generate data-testid="ai-assist-generate">Generate</button>
          <button type="button" class="btn" data-ai-assist-test-provider>Test provider</button>
        </div>
      </section>
      <section class="ai-assist-section">
        <h3>Prompt</h3>
        <label>System template<textarea rows="7" data-ai-assist-system-template data-testid="ai-assist-system-template"></textarea></label>
        <label>User template<textarea rows="8" data-ai-assist-user-template data-testid="ai-assist-user-template"></textarea></label>
        <label>Output contract<textarea rows="4" data-ai-assist-output-contract data-testid="ai-assist-output-contract"></textarea></label>
        <label>Change note<input data-ai-assist-change-note data-testid="ai-assist-change-note" placeholder="What changed in this version?"></label>
        <button type="button" class="btn" data-ai-assist-save-version data-testid="ai-assist-save-version">Save as new version</button>
      </section>
      <section class="ai-assist-section">
        <h3>Instructions</h3>
        <div data-ai-assist-instructions class="ai-assist-checklist"></div>
        <label>Ad hoc instruction<textarea rows="3" data-ai-assist-ad-hoc></textarea></label>
      </section>
      <section class="ai-assist-section">
        <h3>Substitution strings</h3>
        <p class="muted">Use these placeholders in the system, user, and output-contract templates.</p>
        <div data-ai-assist-placeholders class="history-list compact-history"></div>
      </section>
      <section class="ai-assist-section">
        <h3>Context</h3>
        <div class="ai-assist-context-list" data-ai-assist-context data-testid="ai-assist-context"></div>
      </section>
      <section class="ai-assist-section wide">
        <h3>Compiled request</h3>
        <p class="muted" data-ai-assist-budget></p>
        <pre data-ai-assist-compiled data-testid="ai-assist-compiled"></pre>
      </section>
      <section class="ai-assist-section wide">
        <h3>Result and history</h3>
        <div data-ai-assist-results data-testid="ai-assist-results"></div>
        <div data-ai-assist-history class="history-list compact-history"></div>
      </section>
    </div>
  </div>
</div>
<div class="toast" id="toast">Copied.</div>
<script>
  window.NBB_AI_ASSIST = {
    csrfToken: <?= json_encode(csrf_token(), JSON_UNESCAPED_SLASHES) ?>,
    endpoints: {
      bootstrap: 'api/ai-assist/bootstrap.php',
      compile: 'api/ai-assist/compile.php',
      generate: 'api/ai-assist/generate.php',
      startLocalRun: 'api/ai-assist/start-local-run.php',
      completeLocalRun: 'api/ai-assist/complete-local-run.php',
      recordDecision: 'api/ai-assist/record-decision.php',
      savePromptVersion: 'api/ai-assist/save-prompt-version.php',
      testProvider: 'api/ai-assist/test-provider.php'
    }
  };
</script>
<script src="assets/js/app.js"></script>
</body>
</html>
