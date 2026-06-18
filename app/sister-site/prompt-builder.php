<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

sister_site_require_admin();
Repository::ensureExchangeTables();
Repository::ensurePromptBuilderTables();

function prompt_builder_decode_config(): array
{
    $raw = trim((string)($_POST['preset_config_json'] ?? '{}'));
    $config = json_decode($raw, true);
    if (!is_array($config)) {
        throw new RuntimeException('Preset config must be valid JSON.');
    }
    return $config;
}

function prompt_builder_json(array $data): string
{
    return json_encode(
        $data,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    ) ?: '{}';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        verify_csrf();
        $action = (string)($_POST['action'] ?? '');
        $presetId = (int)($_POST['preset_id'] ?? 0);
        $name = trim((string)($_POST['preset_name'] ?? ''));
        $description = trim((string)($_POST['preset_description'] ?? ''));

        if ($action === 'save_prompt_builder_preset') {
            Repository::savePromptBuilderPreset($name, prompt_builder_decode_config(), $description, 'sister-site');
            $_SESSION['sister_prompt_builder_flash'] = 'Preset saved.';
        } elseif ($action === 'update_prompt_builder_preset') {
            Repository::updatePromptBuilderPreset($presetId, $name, prompt_builder_decode_config(), $description);
            $_SESSION['sister_prompt_builder_flash'] = 'Preset updated.';
        } elseif ($action === 'archive_prompt_builder_preset') {
            Repository::archivePromptBuilderPreset($presetId);
            $_SESSION['sister_prompt_builder_flash'] = 'Preset archived.';
        } else {
            throw new RuntimeException('Unknown prompt builder action.');
        }
        header('Location: prompt-builder.php#presets');
        exit;
    } catch (Throwable $e) {
        $_SESSION['sister_prompt_builder_error'] = $e->getMessage();
        header('Location: prompt-builder.php#presets');
        exit;
    }
}

$message = (string)($_SESSION['sister_prompt_builder_flash'] ?? '');
$error = (string)($_SESSION['sister_prompt_builder_error'] ?? '');
unset($_SESSION['sister_prompt_builder_flash'], $_SESSION['sister_prompt_builder_error']);

$scenes = Repository::getAllScenes();
$activeSceneId = Repository::getCurrentSceneId() ?: (isset($scenes[0]['id']) ? (int)$scenes[0]['id'] : 0);
$characters = Repository::getAllCharacters();
$recipes = Repository::getAllRecipes(true);
$presets = Repository::promptBuilderPresets(false);

$scenePackets = [];
$exchangesByScene = [];
$sceneCharactersByScene = [];
$previewsByScene = [];

foreach ($scenes as $scene) {
    $sceneId = (int)$scene['id'];
    $scenePackets[] = [
        'id' => $sceneId,
        'title' => (string)$scene['title'],
        'slug' => (string)$scene['slug'],
        'is_active' => $sceneId === $activeSceneId,
    ];

    $plan = Repository::currentExchangePlan($sceneId);
    $plan = $plan ? Repository::exchangePlanWithExchanges((int)$plan['id']) : null;
    $exchangesByScene[(string)$sceneId] = array_map(fn(array $exchange) => [
        'id' => (int)$exchange['id'],
        'order' => (int)$exchange['exchange_order'],
        'label' => (string)$exchange['label'],
        'target_line_count' => $exchange['target_line_count'] !== null ? (int)$exchange['target_line_count'] : null,
    ], is_array($plan['exchanges'] ?? null) ? $plan['exchanges'] : []);

    $sceneCharactersByScene[(string)$sceneId] = array_map(fn(array $character) => [
        'id' => (int)$character['id'],
        'name' => (string)$character['name'],
        'role' => (string)($character['role_label'] ?? ''),
    ], Repository::sceneCharacters($sceneId));

    $previewsByScene[(string)$sceneId] = array_map(fn(array $preview) => [
        'id' => (int)$preview['id'],
        'label' => (string)$preview['label'],
        'recipe_title' => (string)($preview['recipe_title'] ?? ''),
        'fit_label' => (string)($preview['fit_label'] ?? ''),
    ], Repository::recipePreviews($sceneId, 20));
}

$allCharacters = array_map(fn(array $character) => [
    'id' => (int)$character['id'],
    'name' => (string)$character['name'],
    'status' => (string)$character['status'],
], $characters);

$recipePackets = array_map(fn(array $recipe) => [
    'id' => (int)$recipe['id'],
    'slug' => (string)$recipe['slug'],
    'title' => (string)$recipe['title'],
    'category' => (string)$recipe['category'],
], $recipes);

$builderData = [
    'active_scene_id' => $activeSceneId,
    'scenes' => $scenePackets,
    'exchanges_by_scene' => $exchangesByScene,
    'scene_characters_by_scene' => $sceneCharactersByScene,
    'characters' => $allCharacters,
    'recipes' => $recipePackets,
    'previews_by_scene' => $previewsByScene,
    'presets' => $presets,
];

sister_site_page_start('Prompt Builder', 'prompt-builder');
?>
  <main class="main prompt-builder-main" data-prompt-builder>
    <?php if ($message !== ''): ?><div class="alert success"><?= h($message) ?></div><?php endif; ?>
    <?php if ($error !== ''): ?><div class="alert danger"><?= h($error) ?></div><?php endif; ?>

    <section class="panel prompt-builder-compact-head">
      <div>
        <p class="eyebrow">GPT v2</p>
        <h1>Prompt Builder</h1>
      </div>
      <div class="prompt-builder-head-actions">
        <button class="btn primary" type="button" data-copy-generated-prompt>Copy</button>
      </div>
    </section>

    <section class="panel prompt-builder-topbar" aria-label="Prompt builder controls">
      <label class="field">Scene
        <select data-prompt-scene-select>
          <?php foreach ($scenePackets as $scene): ?>
            <option value="<?= (int)$scene['id'] ?>" <?= $scene['is_active'] ? 'selected' : '' ?>><?= h($scene['title']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="field">Mode
        <select data-prompt-mode-select>
          <option value="thin">thin</option>
          <option value="normal" selected>normal</option>
          <option value="deep">deep</option>
        </select>
      </label>
      <label class="field">Load preset
        <select data-preset-load-select data-preset-select>
          <option value="">Unsaved stack</option>
          <?php foreach ($presets as $preset): ?>
            <option value="<?= (int)$preset['id'] ?>"><?= h($preset['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
    </section>

    <section class="prompt-builder-workspace">
      <div class="panel prompt-builder-stack-panel">
        <div class="section-header prompt-builder-section-header">
          <div>
            <p class="eyebrow">Stack requests</p>
            <h2>Requests</h2>
          </div>
          <div class="cluster">
            <button class="btn" type="button" data-add-prompt-block>Add</button>
            <button class="btn" type="button" data-duplicate-prompt-block>Duplicate</button>
          </div>
        </div>
        <div class="prompt-request-list" data-prompt-block-list></div>
      </div>

      <div class="panel prompt-output-panel">
        <div class="section-header prompt-builder-section-header">
          <div>
            <p class="eyebrow">Copy to second GPT</p>
            <h2>Generated prompt</h2>
          </div>
          <button class="btn primary" type="button" data-copy-generated-prompt>Copy</button>
        </div>
        <label class="field">
          <span class="sr-only">Generated prompt</span>
          <textarea class="prompt-output-textarea" data-generated-prompt rows="16" readonly></textarea>
        </label>
        <p class="help-text">This prompt is v2-only and stacks every request above into one conversation starter. It does not ask the GPT to save anything.</p>
      </div>
    </section>

    <section class="panel prompt-preset-panel" id="presets">
      <details open>
        <summary class="prompt-preset-summary">
          <span>
            <span class="eyebrow">Reusable</span>
            <strong>Preset storage</strong>
          </span>
        </summary>
        <form class="prompt-preset-form" method="post" data-prompt-preset-form>
          <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="preset_config_json" value="{}" data-preset-config-input>
          <div class="form-grid">
            <label class="field">Preset name
              <input name="preset_name" data-preset-name-input placeholder="Exchange reference plus characters">
            </label>
            <label class="field">Selected preset
              <select name="preset_id" data-preset-form-select>
                <option value="">Save as new</option>
                <?php foreach ($presets as $preset): ?>
                  <option value="<?= (int)$preset['id'] ?>"><?= h($preset['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </label>
          </div>
          <label class="field">Description
            <textarea name="preset_description" data-preset-description-input rows="2" placeholder="What this stacked prompt is for"></textarea>
          </label>
          <div class="toolbar prompt-preset-actions">
            <button class="btn primary" name="action" value="save_prompt_builder_preset">Save new</button>
            <button class="btn" name="action" value="update_prompt_builder_preset" data-confirm-preset-update>Update selected</button>
            <button class="btn danger" name="action" value="archive_prompt_builder_preset" data-confirm-preset-archive>Archive selected</button>
          </div>
        </form>
      </details>
    </section>

    <div class="prompt-builder-sticky" aria-label="Prompt builder quick actions">
      <button class="btn" type="button" data-add-prompt-block>Add request</button>
      <button class="btn primary" type="button" data-copy-generated-prompt>Copy prompt</button>
    </div>

    <template data-prompt-block-template>
      <details class="prompt-request-card" data-prompt-block>
        <summary class="prompt-request-summary">
          <span class="prompt-request-number" data-block-number>1</span>
          <span class="prompt-request-title" data-block-title>Request</span>
          <span class="prompt-request-ops" data-block-ops></span>
        </summary>
        <div class="prompt-request-body">
          <div class="prompt-request-row">
            <label class="field">Module
              <select data-block-module>
                <option value="">Choose module</option>
                <option value="scene_lookup">Scene facts</option>
                <option value="scene_packet">Scene writing packet</option>
                <option value="exchange_dialogue_reference">All exchange dialogue reference</option>
                <option value="exchange_plan_recipes">Exchange plan recipes</option>
                <option value="focused_exchange">Focused exchange packet</option>
                <option value="character_descriptions">Character descriptions</option>
                <option value="writing_rules">Writing rules</option>
                <option value="recipe_lens">Recipe Lens</option>
                <option value="recipe_detail">Recipe detail</option>
                <option value="saved_recipe_previews">Saved recipe previews</option>
                <option value="continuity_review">Continuity/canon review</option>
                <option value="custom_instruction">Custom instruction</option>
              </select>
            </label>
            <label class="field" data-scene-field>Scene
              <select data-block-scene></select>
            </label>
            <label class="field" data-exchange-field>Exchange
              <select data-block-exchange></select>
            </label>
          </div>
          <label class="field" data-character-field>Characters
            <select multiple size="4" data-block-characters></select>
          </label>
          <div class="prompt-request-row">
            <label class="field" data-recipe-field>Recipe
              <select data-block-recipe></select>
            </label>
            <label class="field" data-preview-field>Saved preview
              <select data-block-preview></select>
            </label>
          </div>
          <label class="field" data-objective-field>Instruction
            <textarea data-block-objective rows="3" placeholder="Optional: tell GPT what to do with this request."></textarea>
          </label>
          <div class="prompt-request-actions">
            <button class="btn" type="button" data-move-block="up">Up</button>
            <button class="btn" type="button" data-move-block="down">Down</button>
            <button class="btn" type="button" data-duplicate-this-block>Duplicate</button>
            <button class="btn danger" type="button" data-remove-block>Remove</button>
          </div>
        </div>
      </details>
    </template>

    <script type="application/json" id="prompt-builder-data"><?= prompt_builder_json($builderData) ?></script>
    <div id="toast" class="toast" role="status" aria-live="polite"></div>
    <script src="<?= h(sister_site_asset_url('assets/js/sister-site.js')) ?>"></script>
  </main>
<?php sister_site_page_end(); ?>
