<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/dialogue-generator-lib.php';

sister_site_require_admin();
dgen_ensure_schema();

$scenes = Repository::getAllScenes();
$characters = Repository::getAllCharacters();
$recipes = Repository::getAllRecipes();
$templates = rows('SELECT id, title, label, use_for, beats_json, required_pivot, risk_notes FROM exchange_recipe_templates WHERE is_active=1 ORDER BY title LIMIT 200');

$recipeOptions = [];
foreach ($recipes as $recipe) {
    $beats = json_decode((string)($recipe['abstract_beats_json'] ?? '[]'), true);
    $recipeOptions[] = [
        'key' => 'recipe:' . (int)$recipe['id'],
        'kind' => 'recipe',
        'id' => (int)$recipe['id'],
        'title' => (string)$recipe['title'],
        'summary' => (string)($recipe['summary'] ?? ''),
        'beats' => is_array($beats) ? array_values(array_map('strval', $beats)) : [],
    ];
}
foreach ($templates as $template) {
    $raw = json_decode((string)($template['beats_json'] ?? '[]'), true);
    $beats = [];
    foreach (is_array($raw) ? $raw : [] as $beat) {
        $text = is_array($beat) ? (string)($beat['label'] ?? $beat['beat'] ?? '') : (string)$beat;
        if (trim($text) !== '') {
            $beats[] = trim($text);
        }
    }
    $recipeOptions[] = [
        'key' => 'template:' . (int)$template['id'],
        'kind' => 'template',
        'id' => (int)$template['id'],
        'title' => (string)$template['title'],
        'summary' => (string)($template['use_for'] ?? ''),
        'beats' => $beats,
    ];
}
usort($recipeOptions, static fn(array $a, array $b): int => strcasecmp($a['title'], $b['title']));

$bootData = [
    'csrfToken' => csrf_token(),
    'draftApiUrl' => 'dialogue-generator-drafts-api.php',
    'scenes' => array_map(static fn(array $scene): array => [
        'id' => (int)$scene['id'],
        'title' => (string)$scene['title'],
        'act' => $scene['act_number'],
        'scene_number' => $scene['scene_number'],
        'summary' => (string)($scene['summary'] ?? ''),
        'pressure' => (string)($scene['pressure'] ?? ''),
        'emotional_core' => (string)($scene['emotional_core'] ?? ''),
    ], $scenes),
    'characters' => array_map(static fn(array $character): array => [
        'id' => (int)$character['id'],
        'name' => (string)$character['name'],
        'voice' => trim(implode("\n", array_filter([
            !empty($character['archetype']) ? 'Archetype: ' . $character['archetype'] : '',
            !empty($character['voice_notes']) ? 'Voice: ' . $character['voice_notes'] : '',
            !empty($character['current_want']) ? 'Wants: ' . $character['current_want'] : '',
            !empty($character['current_fear']) ? 'Fears: ' . $character['current_fear'] : '',
            !empty($character['do_not_write']) ? 'Do not write: ' . $character['do_not_write'] : '',
        ]))),
    ], $characters),
    'recipes' => $recipeOptions,
    'contextBlocks' => dgen_context_blocks(),
];

sister_site_page_start('Dialogue Generator', 'dialogue-generator');
?>
  <main class="main script-main dgen-main dgen-drafts-main">
    <header class="panel dgen-topbar">
      <div>
        <p class="eyebrow">Persistent writing workspace</p>
        <h1>Dialogue Generator <span class="badge">Exchange drafts</span></h1>
      </div>
      <div class="dgen-topbar-actions">
        <label class="field dgen-toolbar-field">Scene
          <select data-dgen-scene><option value="">Choose scene</option></select>
        </label>
        <a class="btn" href="scene-setup.php" data-dgen-edit-scene>Edit Scene</a>
      </div>
      <p class="muted" data-dgen-scene-preview>Select a scene to begin.</p>
    </header>

    <section class="panel dgen-panel dgen-draft-header">
      <div class="dgen-section-heading">
        <div>
          <p class="eyebrow">1. Working exchange</p>
          <h2>Draft</h2>
        </div>
        <span class="dgen-save-state" data-dgen-save-state>Choose a scene</span>
      </div>
      <div class="form-grid dgen-draft-controls">
        <label class="field">Saved draft
          <select data-dgen-draft><option value="">New exchange draft</option></select>
        </label>
        <label class="field">Exchange recipe
          <select data-dgen-recipe><option value="">Choose a recipe</option></select>
        </label>
      </div>
      <div class="toolbar">
        <a class="btn" href="exchange-recipe-editor.php" data-dgen-edit-recipes>Edit recipes</a>
        <button type="button" class="btn" data-dgen-new-draft>New draft</button>
        <button type="button" class="btn" data-dgen-rename-draft disabled>Rename</button>
        <button type="button" class="btn danger" data-dgen-archive-draft disabled>Archive</button>
        <button type="button" class="btn primary" data-dgen-promote disabled>Add to exchange stack</button>
      </div>
      <div class="dgen-recipe-summary muted" data-dgen-recipe-summary></div>
    </section>

    <section class="panel dgen-panel">
      <details class="dgen-collapsible" open>
        <summary class="dgen-collapsible-summary">
          <span>2. Characters and context</span>
          <span class="muted" data-dgen-speaker-summary>Choose speakers A and B</span>
        </summary>
        <div class="dgen-speakers dgen-speakers-strip" data-dgen-speakers></div>
        <div class="form-grid">
          <label class="field">AI instructions
            <textarea rows="3" data-dgen-user-notes placeholder="What should the adapted beats or dialogue emphasize?"></textarea>
          </label>
          <label class="field">Object / secret / evidence
            <textarea rows="3" data-dgen-object placeholder="The specific object, secret, evidence, or situation used by this exchange."></textarea>
          </label>
        </div>
        <details class="dgen-context-picker">
          <summary>Selected writing context <span class="muted" data-dgen-context-count>0 selected</span></summary>
          <label class="field">Search context<input data-dgen-context-search placeholder="Search scene, character, rules, or recipe context"></label>
          <div class="dgen-context-list dgen-draft-context-list" data-dgen-context-results></div>
        </details>
      </details>
    </section>

    <section class="panel dgen-panel">
      <div class="dgen-section-heading">
        <div>
          <p class="eyebrow">3. Recipe to playable beats</p>
          <h2>Linked beat plan</h2>
        </div>
        <div class="toolbar">
          <button type="button" class="btn" data-dgen-save-beats disabled>Save beat plan</button>
          <button type="button" class="btn" data-dgen-add-beat disabled>Add beat</button>
          <button type="button" class="btn" data-dgen-remap-speakers disabled>Remap speakers</button>
          <button type="button" class="btn" data-dgen-ai-lines-to-beats disabled>AI Assist: Build beats from lines</button>
          <button type="button" class="btn primary" data-dgen-ai-adapt disabled>AI Assist: Adapt beats</button>
        </div>
      </div>
      <p class="muted">Select a row to reveal structural controls. Original beats are draft snapshots; adapted beats are character-specific.</p>
      <div class="dgen-draft-beat-table" data-dgen-beats></div>
    </section>

    <section class="panel dgen-panel">
      <div class="dgen-section-heading">
        <div>
          <p class="eyebrow">4. Scene structure</p>
          <h2>Exchange stack</h2>
        </div>
        <div class="toolbar">
          <button type="button" class="btn" data-dgen-save-scene disabled>Save scene version</button>
          <button type="button" class="btn primary" data-dgen-ai-stack disabled>AI Assist: Generate stack dialogue</button>
        </div>
      </div>
      <div class="dgen-draft-stack" data-dgen-stack></div>
    </section>

    <section class="panel dgen-panel">
      <div class="dgen-section-heading">
        <div>
          <p class="eyebrow">5. One line per beat</p>
          <h2>Dialogue by exchange</h2>
        </div>
      </div>
      <div class="dgen-status" data-dgen-status></div>
      <div class="dgen-grouped-dialogue" data-dgen-dialogue></div>
    </section>

    <label class="dgen-ai-bridge" aria-hidden="true">
      AI workflow payload
      <textarea data-dgen-ai-target></textarea>
      <button type="button" data-ai-assist-trigger data-dgen-ai-trigger data-ai-field-key="exchange_draft.beats" data-ai-field-label="Exchange draft">AI Assist</button>
    </label>

    <div class="modal" data-dgen-recipe-review hidden role="dialog" aria-modal="true" aria-labelledby="dgen-recipe-review-title">
      <section class="modal-panel dgen-review-panel">
        <header class="modal-header">
          <h2 id="dgen-recipe-review-title">Review generalized recipe</h2>
          <button type="button" class="btn ghost" data-dgen-review-close>Close</button>
        </header>
        <div class="modal-body">
          <label class="field">Recipe title<input data-dgen-generalized-title></label>
          <label class="field">Use for<textarea rows="2" data-dgen-generalized-use></textarea></label>
          <div data-dgen-generalized-beats></div>
        </div>
        <footer class="modal-footer">
          <button type="button" class="btn" data-dgen-review-close>Cancel</button>
          <button type="button" class="btn primary" data-dgen-save-generalized>Save reusable recipe</button>
        </footer>
      </section>
    </div>
  </main>
  <script>window.NBB_DGEN_DRAFTS = <?= json_encode($bootData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;</script>
  <script src="<?= h(sister_site_asset_url('assets/js/dialogue-generator.js')) ?>"></script>
<?php sister_site_page_end(); ?>
