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
$recipeTemplates = rows('SELECT id, title, label, category, use_for, beats_json, required_pivot, risk_notes FROM exchange_recipe_templates WHERE is_active = 1 ORDER BY title LIMIT 100');
$promptTemplates = rows('SELECT * FROM dgen_prompt_templates WHERE is_active = 1 ORDER BY type, name');
$contextTemplates = rows('SELECT * FROM dgen_context_templates ORDER BY name');
$history = rows('SELECT id, scene_id, mode, source_mode, status, created_at FROM dgen_generations ORDER BY id DESC LIMIT 20');

$bootData = [
    'csrfToken' => csrf_token(),
    'apiUrl' => 'dialogue-generator-api.php',
    'llm' => dgen_llm_settings(),
    'scenes' => array_map(static fn(array $s): array => [
        'id' => (int)$s['id'],
        'title' => (string)$s['title'],
        'act' => $s['act_number'],
        'scene_number' => $s['scene_number'],
        'summary' => (string)($s['summary'] ?? ''),
        'pressure' => (string)($s['pressure'] ?? ''),
        'emotional_core' => (string)($s['emotional_core'] ?? ''),
    ], $scenes),
    'characters' => array_map(static fn(array $c): array => [
        'id' => (int)$c['id'],
        'name' => (string)$c['name'],
        'voice' => trim(implode("\n", array_filter([
            $c['archetype'] ? 'Archetype: ' . $c['archetype'] : '',
            $c['voice_notes'] ? 'Voice: ' . $c['voice_notes'] : '',
            $c['current_want'] ? 'Wants: ' . $c['current_want'] : '',
            $c['current_fear'] ? 'Fears: ' . $c['current_fear'] : '',
            $c['do_not_write'] ? 'Do not write: ' . $c['do_not_write'] : '',
        ]))),
    ], $characters),
    'recipes' => array_map(static function (array $r): array {
        $beats = json_decode((string)($r['abstract_beats_json'] ?? '[]'), true);
        return [
            'id' => (int)$r['id'],
            'title' => (string)$r['title'],
            'summary' => (string)($r['summary'] ?? ''),
            'beats' => is_array($beats) ? array_map('strval', $beats) : [],
        ];
    }, $recipes),
    'recipeTemplates' => array_map(static function (array $r): array {
        $beats = json_decode((string)($r['beats_json'] ?? '[]'), true);
        $beatLabels = [];
        if (is_array($beats)) {
            foreach ($beats as $b) {
                $beatLabels[] = is_array($b) ? (string)($b['label'] ?? $b['beat'] ?? '') : (string)$b;
            }
        }
        return [
            'id' => (int)$r['id'],
            'title' => (string)$r['title'],
            'label' => (string)($r['label'] ?? ''),
            'category' => (string)($r['category'] ?? ''),
            'summary' => (string)($r['use_for'] ?? ''),
            'required_pivot' => (string)($r['required_pivot'] ?? ''),
            'risk_notes' => (string)($r['risk_notes'] ?? ''),
            'beats' => array_values(array_filter($beatLabels)),
        ];
    }, $recipeTemplates),
    'promptTemplates' => $promptTemplates,
    'contextTemplates' => $contextTemplates,
    'contextBlocks' => dgen_context_blocks(),
    'history' => $history,
];

sister_site_page_start('Dialogue Generator', 'dialogue-generator');
?>
  <main class="main script-main dgen-main">
    <header class="dgen-topbar panel">
      <div class="dgen-topbar-title">
        <h1>Dialogue Generator <span class="badge">Local LLM</span></h1>
      </div>
      <div class="dgen-topbar-actions">
        <label class="field dgen-toolbar-field" aria-label="Scene">
          <select data-dgen-scene aria-label="Scene"></select>
        </label>
        <a class="btn" href="scene-setup.php" data-dgen-edit-scene>Edit Scene</a>
        <label class="field dgen-toolbar-field dgen-toolbar-field-small" aria-label="Beat">
          <input data-dgen-beat aria-label="Beat" placeholder="e.g. The Offer">
        </label>
      </div>
      <div class="muted dgen-scene-preview" data-dgen-scene-preview></div>
    </header>

    <section class="panel dgen-panel dgen-character-strip-panel">
      <details class="dgen-collapsible" open data-dgen-characters-details>
        <summary class="dgen-collapsible-summary">
          <span>2. Characters</span>
          <span class="muted dgen-collapsed-line" data-dgen-speaker-summary></span>
        </summary>
        <div class="dgen-speakers dgen-speakers-strip" data-dgen-speakers></div>
      </details>
    </section>

    <div class="dgen-grid">
      <div class="dgen-col dgen-col-wide">
        <section class="panel dgen-panel">
          <details class="dgen-collapsible" open>
            <summary class="dgen-collapsible-summary">
              <span>5. Dynamic Context Builder</span>
              <span class="muted">Search, stack, and preview context</span>
            </summary>
            <div class="dgen-context-toolbar">
              <span class="dgen-context-search-row">
                <input data-dgen-context-search placeholder="Search context..." class="dgen-search">
                <input type="checkbox" data-dgen-context-current-scene class="dgen-context-current-scene-toggle" title="Current scene only" aria-label="Current scene only">
              </span>
              <select data-dgen-context-type-filter>
                <option value="">All types</option>
              </select>
            </div>
            <div class="dgen-context-columns">
              <div>
                <h4>Available Context</h4>
                <div class="dgen-context-list" data-dgen-context-results></div>
              </div>
              <div>
                <h4>Active Context Stack <span class="muted" data-dgen-stack-tokens></span></h4>
                <div class="dgen-context-stack" data-dgen-context-stack></div>
                <div class="dgen-stack-toolbar toolbar" aria-label="Context stack tools">
                  <button type="button" class="btn" data-dgen-clear-stack>Clear Stack</button>
                  <button type="button" class="btn" data-dgen-save-context-template>Save Template</button>
                  <select data-dgen-load-context-template title="Load context template" aria-label="Load context template"><option value="">Load Context Template…</option></select>
                  <button type="button" class="btn" data-dgen-preview-context>Preview Context</button>
                </div>
              </div>
            </div>
          </details>
        </section>

        <section class="panel dgen-panel">
          <h3>6. Exchange Plans</h3>
          <div class="dgen-recipe-inline">
            <label class="field">Recipe
              <select data-dgen-recipe></select>
            </label>
            <div class="dialogue-actions">
              <a class="btn" href="exchange-recipe-editor.php" data-dgen-edit-recipes>Edit Recipes</a>
              <button type="button" class="btn" data-dgen-add-recipe>Add To Stack</button>
              <button type="button" class="btn" data-dgen-recipe-to-plan>Send Recipe Stack To Plan</button>
            </div>
            <div class="dgen-recipe-stack" data-dgen-recipe-stack></div>
            <div class="dgen-beat-chips" data-dgen-recipe-beats></div>
            <div class="muted" data-dgen-recipe-preview></div>
          </div>
          <div class="dgen-plan-grid">
            <label class="field">Your exchange plan (use A/B/C/D)
              <textarea rows="7" data-dgen-raw-plan placeholder="A offers B a favor&#10;B refuses too quickly&#10;A requests evidence&#10;B embarrasses A with overwhelming evidence"></textarea>
            </label>
            <label class="field">Adapted plan (editable — used when present)
              <textarea rows="7" data-dgen-adapted-plan placeholder="Click 'Adapt This Plan To Characters' to fill this in."></textarea>
            </label>
          </div>
          <label class="field">User notes
            <textarea rows="2" data-dgen-user-notes placeholder="Extra guidance for the LLM."></textarea>
          </label>
          <label class="field">Object / secret / evidence
            <textarea rows="2" data-dgen-object placeholder="Define the object, physical item, secret, situation, or evidence to substitute into the exchange."></textarea>
          </label>
          <div class="dialogue-actions">
            <button type="button" class="btn primary" data-dgen-adapt-plan>Adapt This Plan To Characters</button>
            <button type="button" class="btn" data-dgen-save-plan-recipe>Save As Exchange Recipe</button>
            <button type="button" class="btn" data-dgen-clear-plan>Clear Plan</button>
          </div>
        </section>

        <section class="panel dgen-panel">
          <h3>7. Generation Mode</h3>
          <div class="dgen-mode-grid">
            <div>
              <label class="field">Plan source
                <select data-dgen-source-mode>
                  <option value="exchange_plan">Generate From Exchange Plan</option>
                  <option value="recipe">Generate From Saved Recipe</option>
                  <option value="current_lines">Generate From Existing / Locked Lines</option>
                </select>
              </label>
              <label class="field">Mode
                <select data-dgen-mode>
                  <option value="single_exchange">Single Exchange</option>
                  <option value="multi_exchange">Multiple Exchanges</option>
                </select>
              </label>
              <label class="field">Generation stack
                <div class="dgen-generation-stack" data-dgen-generation-stack></div>
              </label>
            </div>
            <div class="dgen-exchange-plan-stack-wrap">
              <label class="field">Editable exchange plans
                <div class="dgen-exchange-plan-stack" data-dgen-exchange-plan-stack></div>
              </label>
            </div>
            <div class="dgen-multi-settings" data-dgen-multi-settings hidden>
              <label class="field">Number of exchanges <input type="number" min="1" max="10" value="3" data-dgen-multi-count></label>
              <label class="field">Lines per exchange <input type="number" min="2" max="30" value="8" data-dgen-multi-lines></label>
              <label class="field dgen-exchange-targets">Exchange targets
                <div class="dgen-exchange-target-list" data-dgen-exchange-targets></div>
              </label>
              <label class="dgen-check"><input type="checkbox" checked data-dgen-multi-escalate> Escalate pressure each exchange</label>
              <label class="dgen-check"><input type="checkbox" checked data-dgen-multi-keep-recipe> Keep same recipe</label>
              <label class="dgen-check"><input type="checkbox" checked data-dgen-multi-tactic> Allow tactic to shift</label>
              <label class="dgen-check"><input type="checkbox" data-dgen-multi-continue> Continue from current lines</label>
            </div>
          </div>
          <div class="dialogue-actions">
            <button type="button" class="btn primary dgen-generate-btn" data-dgen-generate>&#10024; Generate Dialogue</button>
          </div>
        </section>

        <section class="panel dgen-panel">
          <div class="dgen-output-header">
            <h3>8. Generated Dialogue <span class="muted" data-dgen-line-count></span></h3>
            <div class="dialogue-actions">
              <button type="button" class="btn" data-dgen-regenerate-exchange>Regenerate Exchange</button>
              <button type="button" class="btn primary" data-dgen-accept-all>Accept All</button>
            </div>
          </div>
          <div class="dgen-status" data-dgen-status></div>
          <div class="dgen-script-area" data-dgen-lines></div>
          <details class="dgen-raw" data-dgen-raw-panel hidden>
            <summary>Raw LLM response</summary>
            <pre data-dgen-raw></pre>
          </details>
        </section>

        <section class="panel dgen-panel dgen-bottom-toolbar-panel">
          <div class="toolbar dgen-bottom-toolbar" aria-label="Dialogue generator tools">
            <label class="field dgen-toolbar-field">Prompt
              <select data-dgen-prompt-template></select>
            </label>
            <button type="button" class="btn" data-dgen-manage-prompts>Prompts</button>
            <button type="button" class="btn" data-dgen-preview-template>Preview</button>
            <span class="dgen-conn-badge" data-dgen-conn-status>Not tested</span>
            <button type="button" class="btn" data-dgen-test-connection>Test Connection</button>
            <select data-dgen-model-quick title="Model" class="dgen-model-quick"><option value="">(model)</option></select>
            <button type="button" class="btn dgen-icon-btn" data-dgen-open-llm title="LLM settings" aria-label="LLM settings">⚙</button>
          </div>
        </section>
      </div>

    </div>

    <section class="panel dgen-panel" data-dgen-prompt-manager hidden>
      <h3>Prompt Templates</h3>
      <label class="field">Template <select data-dgen-pm-select></select></label>
      <label class="field">Name <input data-dgen-pm-name></label>
      <label class="field">Type
        <select data-dgen-pm-type>
          <?php foreach (['system','context_builder','single_exchange','multi_exchange','line_regeneration','exchange_regeneration','recipe_adaptation','plan_adaptation','rewrite','critic'] as $type): ?>
            <option value="<?= h($type) ?>"><?= h($type) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="field">Body <textarea rows="10" data-dgen-pm-body></textarea></label>
      <label class="dgen-check"><input type="checkbox" data-dgen-pm-current> Set as current/default for this type</label>
      <div class="dialogue-actions">
        <button type="button" class="btn primary" data-dgen-pm-save>Save</button>
        <button type="button" class="btn" data-dgen-pm-new>New</button>
        <button type="button" class="btn" data-dgen-pm-duplicate>Duplicate</button>
        <button type="button" class="btn danger" data-dgen-pm-delete>Delete</button>
      </div>
      <p class="muted dgen-placeholders">Placeholders: {{PROJECT_CONTEXT}} {{SCENE_CONTEXT}} {{CHARACTER_CONTEXT}} {{SPEAKER_MAP}} {{RECIPE}} {{RAW_EXCHANGE_PLAN}} {{ADAPTED_EXCHANGE_PLAN}} {{OBJECT_CONTEXT}} {{CONTEXT_STACK}} {{LOCKED_LINES}} {{CURRENT_LINES}} {{USER_NOTES}} {{OUTPUT_FORMAT}} {{INSTRUCTION}}</p>
    </section>

    <section class="panel dgen-panel dgen-history-panel">
      <div class="dgen-output-header">
        <h3>Generation History</h3>
        <span class="muted">Recent runs stay available for quick restore.</span>
      </div>
      <div class="history-list compact-history dgen-history-strip" data-dgen-history></div>
    </section>

    <div class="dgen-modal" data-dgen-llm-modal hidden role="dialog" aria-modal="true" aria-labelledby="dgen-llm-title">
      <section class="dgen-modal-panel dgen-llm-panel">
        <header>
          <h3 id="dgen-llm-title">LLM Connection</h3>
          <button type="button" class="btn ghost" data-dgen-close-llm>Close</button>
        </header>
        <label class="field">API base URL <input data-dgen-llm-base></label>
        <label class="field">Model <input data-dgen-llm-model list="dgen-model-list"><datalist id="dgen-model-list"></datalist></label>
        <div class="dgen-llm-grid">
          <label class="field">Temperature <input type="number" step="0.05" min="0" max="2" data-dgen-llm-temperature></label>
          <label class="field">Max tokens <input type="number" min="64" data-dgen-llm-max-tokens></label>
          <label class="field">Top P <input type="number" step="0.05" min="0" max="1" data-dgen-llm-top-p></label>
          <label class="field">Timeout (s) <input type="number" min="5" data-dgen-llm-timeout></label>
          <label class="field">Presence pen. <input type="number" step="0.1" min="-2" max="2" data-dgen-llm-presence></label>
          <label class="field">Frequency pen. <input type="number" step="0.1" min="-2" max="2" data-dgen-llm-frequency></label>
        </div>
        <div class="dialogue-actions">
          <button type="button" class="btn primary" data-dgen-save-settings>Save Settings</button>
        </div>
      </section>
    </div>

    <div class="dgen-modal" data-dgen-modal hidden>
      <section class="dgen-modal-panel">
        <header><h3 data-dgen-modal-title>Preview</h3><button type="button" class="btn ghost" data-dgen-modal-close>Close</button></header>
        <div class="dgen-modal-body" data-dgen-modal-body></div>
      </section>
    </div>
  </main>
  <script>window.NBB_DGEN = <?= json_encode($bootData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;</script>
  <script src="<?= h(sister_site_asset_url('assets/js/dialogue-generator.js')) ?>"></script>
<?php sister_site_page_end(); ?>
