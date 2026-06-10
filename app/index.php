<?php
require_once __DIR__ . '/src/bootstrap.php';
if (!is_installed()) {
    header('Location: install/');
    exit;
}
require_admin();

$scenes = Repository::getAllScenes();
$characters = Repository::getAllCharacters();
$recipes = Repository::getAllRecipes(false);
$ruleSets = Repository::getRuleSets();
$contextItems = Repository::allContextItems(80);
$recentVersions = Repository::recentDialogueVersions(20);
$activeSceneId = Repository::getCurrentSceneId();
$activeScene = $activeSceneId ? Repository::findScene($activeSceneId) : ($scenes[0] ?? null);
if ($activeScene && !$activeSceneId) {
    Repository::setCurrentSceneId((int)$activeScene['id']);
    $activeSceneId = (int)$activeScene['id'];
}
$latest = $activeSceneId ? Repository::latestDialogueLines($activeSceneId, 80) : [];
$recipePreviews = $activeSceneId ? Repository::recipePreviews($activeSceneId, 30) : [];
$baseUrl = rtrim(setting('base_url', ''), '/');
$siteName = setting('site_name', 'NBB Dialogue Studio');
$flashError = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_error']);

function selected($a, $b): string { return (string)$a === (string)$b ? 'selected' : ''; }
function checked($value): string { return $value ? 'checked' : ''; }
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
      <a href="#recipe-lens">Recipe Lens</a>
      <a href="#dialogue">Dialogue</a>
      <a href="#characters">Characters</a>
      <a href="#scenes">Scenes</a>
      <a href="#bible">Living Bible</a>
      <a href="#recipes">Recipes</a>
      <a href="#rules">Rules</a>
      <a href="#setup">GPT Setup</a>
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
        <button class="btn primary">Set active</button>
      </form>
      <div class="quick-actions">
        <button class="btn" data-copy="Write a sharp 10-line Rex/Victor exchange for the active scene. Use the best pressure recipe automatically. Do not save yet.">Copy quick dialogue prompt</button>
        <button class="btn" data-copy="Preview every major recipe for the active scene. Tailor each preview to the actual characters, evidence, pressure, and object. Show fit, tailored beats, mini-dialogue, risk, and best use.">Copy recipe lens prompt</button>
        <button class="btn" data-copy="Punch up only the unlocked weak lines in the active scene. Keep locked lines exactly. Preserve the current pressure engine. Do not save yet.">Copy punch-up prompt</button>
      </div>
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
          <label>Dialogue<textarea name="dialogue_text" rows="12" placeholder="VICTOR: It is a gift, Rex.\nREX: A gift does not usually need witnesses."></textarea></label>
          <label>Notes<textarea name="notes" rows="3" placeholder="What changed / why this is useful"></textarea></label>
          <button class="btn primary">Save dialogue version</button>
        </form>

        <div class="stacked-card">
          <h3>Current dialogue for active scene</h3>
          <?php if ($latest): ?>
            <form method="post" action="admin-api.php">
              <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
              <input type="hidden" name="action" value="save_line_locks">
              <input type="hidden" name="version_id" value="<?= (int)$latest['version']['id'] ?>">
              <p class="muted">Version: <?= h($latest['version']['label']) ?></p>
              <div class="line-list">
                <?php foreach ($latest['lines'] as $line): ?>
                  <label class="line-row">
                    <input type="checkbox" name="locked[]" value="<?= (int)$line['id'] ?>" <?= checked($line['is_locked']) ?>>
                    <span class="speaker"><?= h($line['speaker']) ?></span>
                    <span><?= h($line['body']) ?></span>
                  </label>
                <?php endforeach; ?>
              </div>
              <button class="btn">Save locks</button>
            </form>
          <?php else: ?>
            <div class="empty-state">No dialogue version saved for this scene yet.</div>
          <?php endif; ?>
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
          <label>Core identity<textarea name="core_identity" rows="4"></textarea></label>
          <label>Current want<textarea name="current_want" rows="3"></textarea></label>
          <label>Current fear<textarea name="current_fear" rows="3"></textarea></label>
          <label>Current state<textarea name="current_state" rows="3"></textarea></label>
          <label>Arc notes<textarea name="arc_notes" rows="3"></textarea></label>
          <label>Voice notes<textarea name="voice_notes" rows="3"></textarea></label>
          <label>Do not write<textarea name="do_not_write" rows="3"></textarea></label>
          <label>Status<select name="status"><option>active</option><option>experimental</option><option>deprecated</option><option>locked</option></select></label>
          <button class="btn primary">Add character</button>
        </form>
        <div class="list-card">
          <?php foreach ($characters as $character): ?>
            <details class="item-detail">
              <summary><strong><?= h($character['name']) ?></strong> <span class="badge"><?= h($character['status']) ?></span></summary>
              <p><?= h(compact_text($character['core_identity'], 350)) ?></p>
              <p><strong>Want:</strong> <?= h(compact_text($character['current_want'], 220)) ?></p>
              <p><strong>Do not write:</strong> <?= h(compact_text($character['do_not_write'], 220)) ?></p>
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
          <label>Summary<textarea name="summary" rows="3"></textarea></label>
          <label>Pressure<textarea name="pressure" rows="4"></textarea></label>
          <label>Emotional core<textarea name="emotional_core" rows="3"></textarea></label>
          <label>Public witnesses<textarea name="public_witnesses" rows="2"></textarea></label>
          <div class="mini-grid"><label>Evidence object<input name="evidence_object"></label><label>Deadline<input name="deadline"></label></div>
          <label>Exit state<textarea name="exit_state" rows="3"></textarea></label>
          <label>Song trigger<textarea name="song_trigger" rows="3"></textarea></label>
          <label>Status<select name="status"><option>active</option><option>experimental</option><option>deprecated</option><option>locked</option></select></label>
          <button class="btn primary">Add scene</button>
        </form>
        <div class="stacked-card">
          <h3>Assign character to scene</h3>
          <form method="post" action="admin-api.php">
            <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="action" value="assign_character_to_scene">
            <label>Scene<select name="scene_id"><?php foreach ($scenes as $scene): ?><option value="<?= (int)$scene['id'] ?>"><?= h($scene['title']) ?></option><?php endforeach; ?></select></label>
            <label>Character<select name="character_id"><?php foreach ($characters as $character): ?><option value="<?= (int)$character['id'] ?>"><?= h($character['name']) ?></option><?php endforeach; ?></select></label>
            <label>Role<input name="role_label" placeholder="target, pressure source"></label>
            <label>Scene want<textarea name="scene_want" rows="2"></textarea></label>
            <label>Tactic<textarea name="tactic" rows="2"></textarea></label>
            <label>Leverage<textarea name="leverage_notes" rows="2"></textarea></label>
            <label>Risk<textarea name="risk_notes" rows="2"></textarea></label>
            <label>Current state<textarea name="current_state" rows="2"></textarea></label>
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
              <option>note</option><option>pressure_debt</option><option>callback</option><option>song_trigger</option><option>banned_pattern</option><option>motif</option><option>relationship</option><option>timeline_event</option><option>image_reference</option><option>design_note</option><option>world_rule</option>
            </select>
          </label>
          <label>Title<input name="title" required></label>
          <label>Body<textarea name="body" rows="8" required placeholder="Paste evolving information here."></textarea></label>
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
          <label>Value<textarea name="item_value" rows="5" required></textarea></label>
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
          <label>Summary<textarea name="summary" rows="3"></textarea></label>
          <label>Abstract beats, one per line<textarea name="abstract_beats" rows="7"></textarea></label>
          <label>Pressure type<input name="pressure_type"></label>
          <label>Fit notes<textarea name="fit_notes" rows="2"></textarea></label>
          <label>Risk notes<textarea name="risk_notes" rows="2"></textarea></label>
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
          <label>Rules<textarea name="rules_text" rows="12" required></textarea></label>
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
<div class="toast" id="toast">Copied.</div>
<script src="assets/js/app.js"></script>
</body>
</html>
