<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/bootstrap.php';

use App\AiRuntime\ContextResolver;
use App\AiRuntime\Database;
use App\AiRuntime\InstructionRepository;
use App\AiRuntime\JsonResponse;
use App\AiRuntime\PlannerService;
use App\AiRuntime\RuntimeError;

require_admin();
Database::ensureRuntimeSchema();

$repo = new InstructionRepository();
$gptKey = Database::GPT_KEY;
$message = '';
$error = '';
$preview = null;
$generatedKey = $_SESSION['gpt_v2_generated_key'] ?? '';
unset($_SESSION['gpt_v2_generated_key']);

function ai_selected(string $a, ?string $b): string { return $a === (string)$b ? 'selected' : ''; }
function ai_checked(bool $value): string { return $value ? 'checked' : ''; }
function ai_tags_text(array $tags): string { return implode(', ', array_map('strval', $tags)); }
function ai_runtime_attachment_targets(): array {
    return [
        'dialogue_writing' => [
            'label' => 'Dialogue writing',
            'description' => 'Use this rule whenever the GPT writes, rewrites, improves, or punches up scene dialogue.',
            'bundle_keys' => ['dialogue.generation.context', 'dialogue.rules.context'],
            'intent_keys' => ['dialogue.generate', 'dialogue.rules.read'],
        ],
        'dialogue_rules_view' => [
            'label' => 'Rules summary',
            'description' => 'Use this rule when you ask the GPT what writing instructions it follows.',
            'bundle_keys' => ['dialogue.rules.context'],
            'intent_keys' => ['dialogue.rules.read'],
        ],
        'song_writing' => [
            'label' => 'Song writing',
            'description' => 'Use this rule whenever GPT writes, revises, plans, or saves song lyrics.',
            'bundle_keys' => ['song.writing.context', 'song.brainstorm.context'],
            'intent_keys' => ['song.write', 'song.plan'],
        ],
        'song_rules_view' => [
            'label' => 'Song rules',
            'description' => 'Use this rule when you ask GPT what song writing instructions it follows.',
            'bundle_keys' => ['song.rules.context'],
            'intent_keys' => ['song.rules.read'],
        ],
        'song_recipes' => [
            'label' => 'Song recipes',
            'description' => 'Use this rule for song lyric recipe templates and tailored song recipes.',
            'bundle_keys' => ['song.recipe.context'],
            'intent_keys' => ['song.recipes'],
        ],
        'exchange_workflow' => [
            'label' => 'Exchange work',
            'description' => 'Use this rule for exchange plans, exchange recipes, and focused exchange writing.',
            'bundle_keys' => ['exchange.workflow.context'],
            'intent_keys' => ['exchange.plan', 'exchange.recipes', 'exchange.write'],
        ],
        'recipe_lens' => [
            'label' => 'Recipe Lens',
            'description' => 'Use this rule when comparing or previewing recipes for a scene.',
            'bundle_keys' => ['recipe.lens.context'],
            'intent_keys' => ['recipe.lens'],
        ],
        'continuity_review' => [
            'label' => 'Continuity review',
            'description' => 'Use this rule for canon, contradiction, callback, payoff, or song-structure review.',
            'bundle_keys' => ['continuity.review.context'],
            'intent_keys' => ['continuity.review'],
        ],
        'story_planning' => [
            'label' => 'Story planning',
            'description' => 'Use this rule for whole-play planning, one-scene drafting, scene cards, scene moves, continuity, and generation briefs.',
            'bundle_keys' => ['story.planning.context'],
            'intent_keys' => ['story.outline', 'story.scene.plan', 'story.scene.move', 'story.continuity.review', 'story.generation.manage'],
        ],
        'brainstorming_sessions' => [
            'label' => 'Brainstorming',
            'description' => 'Use this rule when formatting, organizing, continuing, or saving sandbox brainstorming sessions.',
            'bundle_keys' => ['brainstorming.session.context'],
            'intent_keys' => ['brainstorming.session.manage'],
        ],
        'runtime_workflow' => [
            'label' => 'Tool workflow',
            'description' => 'Use this only for tool-routing, save-policy, or operation-map instructions.',
            'bundle_keys' => ['runtime.workflow.context'],
            'intent_keys' => ['dialogue.save'],
        ],
    ];
}
function ai_target_keys(array $targets, string $field): array {
    $keys = [];
    foreach ($targets as $target) {
        foreach (($target[$field] ?? []) as $key) {
            $keys[] = (string)$key;
        }
    }
    return array_values(array_unique($keys));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        verify_csrf();
        $action = (string)($_POST['action'] ?? '');
        if ($action === 'generate_gpt_v2_key') {
            $_SESSION['gpt_v2_generated_key'] = Database::rotateGptV2Key('Generated from AI Runtime admin page.');
            header('Location: instructions.php');
            exit;
        }
        if ($action === 'save_instruction') {
            $key = trim((string)($_POST['instruction_key'] ?? ''));
            $title = trim((string)($_POST['title'] ?? ''));
            $body = trim((string)($_POST['body'] ?? ''));
            $type = trim((string)($_POST['instruction_type'] ?? 'task'));
            $allowedTypes = ['global','routing','task','style','format','tool_policy','safety','output'];
            if ($key === '' || $title === '' || $body === '') {
                throw new RuntimeException('Instruction key, title, and body are required.');
            }
            if (!in_array($type, $allowedTypes, true)) {
                throw new RuntimeException('Invalid instruction type.');
            }
            $attachmentTargets = ai_runtime_attachment_targets();
            $originalKey = trim((string)($_POST['original_instruction_key'] ?? ''));
            $selectedTargets = isset($_POST['attach_targets']) && is_array($_POST['attach_targets'])
                ? array_values(array_filter(array_map('strval', $_POST['attach_targets'])))
                : [];
            $repo->saveInstruction($gptKey, [
                'id' => (int)($_POST['id'] ?? 0),
                'instruction_key' => $key,
                'title' => $title,
                'instruction_type' => $type,
                'body' => $body,
                'priority' => (int)($_POST['priority'] ?? 100),
                'always_include' => !empty($_POST['always_include']),
                'scope_type' => $_POST['scope_type'] ?? null,
                'scope_id' => $_POST['scope_id'] ?? null,
                'tags' => $_POST['tags'] ?? '',
                'effective_from' => $_POST['effective_from'] ?? null,
                'effective_to' => $_POST['effective_to'] ?? null,
                'version' => (int)($_POST['version'] ?? 1),
                'is_active' => !empty($_POST['is_active']),
            ]);
            if ($originalKey !== '' && $originalKey !== $key) {
                $repo->detachInstructionFromBundles($originalKey, ai_target_keys($attachmentTargets, 'bundle_keys'));
                $repo->detachInstructionFromIntents($gptKey, $originalKey, ai_target_keys($attachmentTargets, 'intent_keys'));
            }
            $repo->syncInstructionAttachments($gptKey, $key, $selectedTargets, $attachmentTargets);
            header('Location: instructions.php?saved=1');
            exit;
        }
        if ($action === 'preview_runtime_context') {
            $requestId = JsonResponse::uuid();
            $prompt = trim((string)($_POST['test_prompt'] ?? ''));
            if ($prompt === '') {
                throw new RuntimeException('Test prompt is required.');
            }
            $plan = (new PlannerService())->plan([
                'gpt_key' => $gptKey,
                'user_request' => $prompt,
                'known_selectors' => [],
            ], $requestId);
            $context = null;
            if (!empty($plan['required_context_bundle_key']) && empty($plan['missing_required_selectors'])) {
                $context = (new ContextResolver())->resolve([
                    'gpt_key' => $gptKey,
                    'request_id' => $requestId,
                    'intent_key' => $plan['intent_key'],
                    'context_bundle_key' => $plan['required_context_bundle_key'],
                    'selectors' => $plan['extracted_selectors'],
                    'max_tokens' => 3500,
                ], $requestId);
            }
            $preview = [
                'request_id' => $requestId,
                'plan' => $plan,
                'context' => $context,
            ];
        }
    } catch (RuntimeError $e) {
        $preview = [
            'ok' => false,
            'error' => [
                'code' => $e->errorCode(),
                'message' => $e->getMessage(),
                'recoverable' => $e->recoverable(),
            ],
        ];
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}

if (isset($_GET['saved'])) {
    $message = 'Instruction saved and runtime attachments updated.';
}

$attachmentTargets = ai_runtime_attachment_targets();
$contextBundles = $repo->allContextBundles();
$bundleNamesByKey = [];
foreach ($contextBundles as $bundle) {
    $bundleNamesByKey[$bundle['bundle_key']] = $bundle['name'];
}
$instructions = $repo->allInstructions($gptKey);
$editId = (int)($_GET['edit'] ?? 0);
$editing = null;
foreach ($instructions as $instruction) {
    if ((int)$instruction['id'] === $editId) {
        $editing = $instruction;
        break;
    }
}
$editing = $editing ?: [
    'id' => 0,
    'instruction_key' => '',
    'title' => '',
    'instruction_type' => 'task',
    'body' => '',
    'priority' => 100,
    'always_include' => false,
    'scope_type' => '',
    'scope_id' => '',
    'tags' => [],
    'effective_from' => '',
    'effective_to' => '',
    'version' => 1,
    'is_active' => true,
];
$editingAttachmentState = $editing['instruction_key'] !== ''
    ? $repo->attachmentState($gptKey, (string)$editing['instruction_key'], $attachmentTargets)
    : ['selected_targets' => [], 'bundle_keys' => [], 'intent_keys' => []];
$instructionAttachmentState = [];
foreach ($instructions as $instruction) {
    $instructionAttachmentState[(string)$instruction['instruction_key']] = $repo->attachmentState($gptKey, (string)$instruction['instruction_key'], $attachmentTargets);
}
$latestInstructionRows = [];
foreach ($instructions as $instruction) {
    $instructionKey = (string)$instruction['instruction_key'];
    $version = (int)$instruction['version'];
    $instructionId = (int)$instruction['id'];
    if (
        !isset($latestInstructionRows[$instructionKey])
        || $version > (int)$latestInstructionRows[$instructionKey]['version']
        || ($version === (int)$latestInstructionRows[$instructionKey]['version'] && $instructionId > (int)$latestInstructionRows[$instructionKey]['id'])
    ) {
        $latestInstructionRows[$instructionKey] = [
            'version' => $version,
            'id' => $instructionId,
        ];
    }
}
$hasKey = Database::hasGptV2Key();
$types = ['global','routing','task','style','format','tool_policy','safety','output'];
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>AI Runtime Instructions</title>
  <link rel="stylesheet" href="../../assets/css/app.css">
  <style>
    .section-tools {
      display: flex;
      align-items: center;
      gap: .6rem;
      flex-wrap: wrap;
      justify-content: flex-end;
      min-width: min(360px, 100%);
    }
    .section-tools .checkbox-row {
      display: inline-flex;
      align-items: center;
      gap: .38rem;
      width: auto;
      margin: 0;
      font-weight: 700;
      color: #4d443c;
    }
    .instruction-fragment-row.is-hidden {
      display: none !important;
    }
  </style>
</head>
<body>
<div class="app-shell">
  <aside class="sidebar">
    <div class="brand">
      <span class="brand-mark">NBB</span>
      <div>
        <strong>AI Runtime</strong>
        <small>Custom GPT v2</small>
      </div>
    </div>
    <nav>
      <a href="../../index.php">Control panel</a>
      <a href="../../help/">Help</a>
      <a href="#how-to">How it works</a>
      <a href="#instructions">Instructions</a>
      <a href="#preview">Preview</a>
      <a href="#setup">Setup</a>
    </nav>
    <a class="logout" href="../../logout.php">Log out</a>
  </aside>

  <main class="main">
    <?php if ($message): ?><div class="alert"><?= h($message) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?= h($error) ?></div><?php endif; ?>

    <section id="how-to" class="panel">
      <details class="runtime-disclosure" open>
        <summary>
          <span>
            <span class="eyebrow">Start here</span>
            <strong>How runtime rules work</strong>
          </span>
          <span class="info-dot" title="These rules live in the database. The Custom GPT fetches them through the v2 Actions before it writes or saves.">i</span>
        </summary>
        <div class="runtime-help-grid">
          <article class="help-card">
            <h3>1. Create or edit a rule</h3>
            <p>Use a stable dotted key such as <code>writing.dialogue.pacing</code>. The body is the instruction the GPT will follow.</p>
          </article>
          <article class="help-card">
            <h3>2. Attach it to tasks</h3>
            <p>Tick where the rule should be used. Dialogue writing attaches to both actual writing and the rules-summary prompt.</p>
          </article>
          <article class="help-card">
            <h3>3. Preview before trusting it</h3>
            <p>Use Preview Runtime Context to confirm the GPT receives the rule for the prompt you care about.</p>
          </article>
        </div>
      </details>
    </section>

    <section id="setup" class="panel hero-panel">
      <div>
        <p class="eyebrow">Custom GPT v2</p>
        <h1>Runtime Instructions</h1>
        <p>Manage dynamic GPT rules without changing the static GPT Builder instructions.</p>
      </div>
      <div class="stacked-card">
        <h3>Action key</h3>
        <p><?= $hasKey ? 'GPT v2 key is configured. Existing keys are hidden after creation.' : 'GPT v2 key is not configured yet.' ?></p>
        <?php if ($hasKey && !$generatedKey): ?>
          <p class="muted">If you need the existing deployed key, run <code>bash scripts/copy_gpt_v2_action_key.sh deploy/hostinger.env</code> from the project folder, or rotate the key below to reveal a new one.</p>
        <?php endif; ?>
        <?php if ($generatedKey): ?>
          <label>New GPT v2 key<input readonly value="<?= h($generatedKey) ?>" onclick="this.select()"></label>
          <p class="muted">Paste this into GPT Builder as the <code>X-GPT-V2-Key</code> value. It is also appended to <code>private/SECRETS_DO_NOT_SHARE.txt</code>.</p>
        <?php endif; ?>
        <form method="post" onsubmit="return confirm('Generate a new GPT v2 key? The old v2 key will stop working.');">
          <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="action" value="generate_gpt_v2_key">
          <button class="btn primary">Generate or rotate GPT v2 key</button>
        </form>
      </div>
    </section>

    <section id="preview" class="panel">
      <details class="runtime-disclosure" open>
        <summary>
          <span>
            <span class="eyebrow">Planner + context</span>
            <strong>Preview Runtime Context</strong>
          </span>
          <span class="info-dot" title="Use this to check which rules, scene facts, and tool options the GPT will receive for a prompt.">i</span>
        </summary>
        <form method="post" class="stacked-card">
          <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="action" value="preview_runtime_context">
          <label>Test prompt<textarea name="test_prompt" rows="3">Write dialogue for scene 1.</textarea></label>
          <button class="btn primary">Preview context</button>
        </form>
        <?php if ($preview !== null): ?>
          <div class="stacked-card">
            <h3>Preview result</h3>
            <pre><?= h(json_encode($preview, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?></pre>
          </div>
        <?php endif; ?>
      </details>
    </section>

    <section id="instructions" class="panel">
      <details class="runtime-disclosure" open>
        <summary>
          <span>
            <span class="eyebrow">Dynamic rules</span>
            <strong><?= $editing['id'] ? 'Edit Instruction' : 'Create Instruction' ?></strong>
          </span>
          <span class="info-dot" title="Create the rule here, then attach it to the tasks where the GPT should receive it.">i</span>
        </summary>
      <form method="post" class="stacked-card">
        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="save_instruction">
        <input type="hidden" name="id" value="<?= (int)$editing['id'] ?>">
        <input type="hidden" name="original_instruction_key" value="<?= h($editing['instruction_key']) ?>">
        <div class="template-row">
          <label>Rule starter
            <select id="instruction-template">
              <option value="">Choose a starter template</option>
              <option value="dialogue_style">Dialogue style rule</option>
              <option value="dialogue_format">Dialogue format rule</option>
              <option value="character_default">Character default rule</option>
              <option value="story_workflow">Story planning workflow rule</option>
              <option value="brainstorming_format">Brainstorming format rule</option>
              <option value="tool_policy">Save/tool policy rule</option>
            </select>
          </label>
          <button class="btn" type="button" id="apply-instruction-template">Fill starter</button>
        </div>
        <label>Instruction key <span class="info-dot" title="Use a stable dotted name. Example: writing.dialogue.pacing. Do not rename a key unless you mean to move an existing rule.">i</span><input name="instruction_key" required value="<?= h($editing['instruction_key']) ?>" placeholder="writing.dialogue.pacing"></label>
        <label>Title <span class="info-dot" title="A short human-readable name shown in this admin list.">i</span><input name="title" required value="<?= h($editing['title']) ?>"></label>
        <div class="mini-grid">
          <label>Type <span class="info-dot" title="Most writing rules should be style, task, format, or tool_policy.">i</span>
            <select name="instruction_type">
              <?php foreach ($types as $type): ?>
                <option value="<?= h($type) ?>" <?= ai_selected($type, $editing['instruction_type']) ?>><?= h($type) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>Priority <span class="info-dot" title="Lower numbers are shown earlier. Use 20-40 for normal writing rules.">i</span><input name="priority" type="number" value="<?= (int)$editing['priority'] ?>"></label>
        </div>
        <label>Body<textarea name="body" required rows="9"><?= h($editing['body']) ?></textarea></label>

        <details class="subsection-card" open>
          <summary>Attach this rule automatically <span class="info-dot" title="This is the important part. These checkboxes decide which GPT requests receive this rule.">i</span></summary>
          <p class="muted">For a new dialogue writing rule, tick <strong>Dialogue writing</strong>. The site will attach the key to the right context bundles and planner intents.</p>
          <div class="attachment-grid">
            <?php foreach ($attachmentTargets as $targetKey => $target): ?>
              <label class="attachment-option">
                <input type="checkbox" name="attach_targets[]" value="<?= h($targetKey) ?>" <?= ai_checked(in_array((string)$targetKey, $editingAttachmentState['selected_targets'], true)) ?>>
                <span>
                  <strong><?= h($target['label']) ?></strong>
                  <small><?= h($target['description']) ?></small>
                  <code><?= h(implode(', ', $target['bundle_keys'])) ?></code>
                </span>
              </label>
            <?php endforeach; ?>
          </div>
          <div class="quick-actions">
            <button type="button" class="btn" data-attach-preset="dialogue">Select dialogue defaults</button>
            <button type="button" class="btn" data-attach-preset="story">Select story planning</button>
            <button type="button" class="btn" data-attach-preset="brainstorming">Select brainstorming</button>
            <button type="button" class="btn" data-attach-preset="clear">Clear attachments</button>
          </div>
        </details>

        <details class="subsection-card">
          <summary>Advanced settings <span class="info-dot" title="Most rules do not need these fields. Use scope only for a rule that applies to one scene or character.">i</span></summary>
          <div class="mini-grid">
            <label>Scope type<input name="scope_type" value="<?= h($editing['scope_type']) ?>" placeholder="scene or character"></label>
            <label>Scope id<input name="scope_id" value="<?= h($editing['scope_id']) ?>" placeholder="1 or Rex"></label>
          </div>
          <label>Tags<input name="tags" value="<?= h(ai_tags_text($editing['tags'])) ?>" placeholder="writing, dialogue"></label>
          <div class="mini-grid">
            <label>Effective from<input name="effective_from" value="<?= h($editing['effective_from']) ?>" placeholder="YYYY-MM-DD HH:MM:SS"></label>
            <label>Effective to<input name="effective_to" value="<?= h($editing['effective_to']) ?>" placeholder="YYYY-MM-DD HH:MM:SS"></label>
          </div>
          <div class="mini-grid">
            <label>Version <span class="info-dot" title="When changing a seeded default rule in code, versions preserve history. Admin edits can usually keep the current number.">i</span><input name="version" type="number" min="1" value="<?= (int)$editing['version'] ?>"></label>
            <label class="checkbox-row"><input type="checkbox" name="always_include" value="1" <?= ai_checked((bool)$editing['always_include']) ?>> Always include <span class="info-dot" title="Use sparingly. This sends the rule to every context, not only dialogue writing.">i</span></label>
            <label class="checkbox-row"><input type="checkbox" name="is_active" value="1" <?= ai_checked((bool)$editing['is_active']) ?>> Active</label>
          </div>
        </details>
        <button class="btn primary">Save instruction</button>
      </form>

      <div class="stacked-card">
        <div class="section-header compact">
          <div>
            <h3>Instruction fragments</h3>
            <p class="muted">Search, edit, and check where each rule is attached.</p>
          </div>
          <div class="section-tools">
            <label class="compact-search">Search<input id="instruction-filter" type="search" placeholder="Filter by key, type, body, or attachment"></label>
            <label class="checkbox-row">
              <input id="instruction-latest-only" type="checkbox" value="1">
              Show latest version only
            </label>
          </div>
        </div>
        <table>
          <thead>
            <tr>
              <th>Key</th>
              <th>Type</th>
              <th>Priority</th>
              <th>Version</th>
              <th>Attached to</th>
              <th>Status</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($instructions as $instruction): ?>
              <?php
                $state = $instructionAttachmentState[(string)$instruction['instruction_key']] ?? ['selected_targets' => [], 'bundle_keys' => [], 'intent_keys' => []];
                $targetLabels = [];
                $instructionKey = (string)$instruction['instruction_key'];
                $isLatestInstruction = (
                    isset($latestInstructionRows[$instructionKey])
                    && (int)$latestInstructionRows[$instructionKey]['version'] === (int)$instruction['version']
                    && (int)$latestInstructionRows[$instructionKey]['id'] === (int)$instruction['id']
                );
                foreach ($state['selected_targets'] as $targetKey) {
                    $targetLabels[] = $attachmentTargets[$targetKey]['label'] ?? $targetKey;
                }
              ?>
              <tr
                class="instruction-fragment-row"
                data-instruction-row
                data-filter="<?= h(strtolower($instruction['instruction_key'] . ' ' . $instruction['instruction_type'] . ' ' . implode(' ', $targetLabels) . ' ' . $instruction['body'])) ?>"
                data-latest-version="<?= $isLatestInstruction ? '1' : '0' ?>"
              >
                <td><?= h($instruction['instruction_key']) ?></td>
                <td><?= h($instruction['instruction_type']) ?></td>
                <td><?= (int)$instruction['priority'] ?></td>
                <td><?= (int)$instruction['version'] ?></td>
                <td>
                  <?php if ($targetLabels): ?>
                    <div class="chip-row">
                      <?php foreach ($targetLabels as $label): ?><span class="mini-chip"><?= h($label) ?></span><?php endforeach; ?>
                    </div>
                  <?php else: ?>
                    <span class="muted">Not attached</span>
                  <?php endif; ?>
                </td>
                <td><?= $instruction['is_active'] ? 'active' : 'inactive' ?><?= $instruction['always_include'] ? ' / always' : '' ?></td>
                <td><a class="btn" href="instructions.php?edit=<?= (int)$instruction['id'] ?>#instructions">Edit</a></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      </details>
    </section>
  </main>
</div>
<script>
const instructionTemplates = {
  dialogue_style: {
    key: 'writing.dialogue.',
    title: 'Dialogue Style Rule',
    type: 'style',
    priority: '24',
    tags: 'writing, dialogue',
    body: 'Describe the dialogue behavior the GPT must follow. Keep it concrete, playable, and testable.'
  },
  dialogue_format: {
    key: 'format.dialogue.',
    title: 'Dialogue Format Rule',
    type: 'format',
    priority: '34',
    tags: 'format, dialogue',
    body: 'Describe exactly how the dialogue output should be formatted.'
  },
  character_default: {
    key: 'writing.character.',
    title: 'Character Default Rule',
    type: 'style',
    priority: '23',
    tags: 'writing, character',
    body: 'Describe the character default. Start with: Use live runtime context first. When the packet does not say otherwise...'
  },
  story_workflow: {
    key: 'workflow.story.',
    title: 'Story Planning Workflow Rule',
    type: 'task',
    priority: '39',
    tags: 'workflow, story, planning',
    body: 'Describe the story-planning behavior the GPT must follow. Include when to pull outline context, when to pull one-scene packets, output order, and what must wait for save approval.'
  },
  brainstorming_format: {
    key: 'format.brainstorming.',
    title: 'Brainstorming Format Rule',
    type: 'format',
    priority: '42',
    tags: 'format, brainstorming, ramble',
    body: 'Describe exactly how the GPT should organize the user\'s ramble into a brainstorming snapshot. Include required sections, naming/tagging conventions, how to preserve raw thoughts, how to separate decisions from open questions, and what must stay sandboxed.'
  },
  tool_policy: {
    key: 'policy.',
    title: 'Tool Policy Rule',
    type: 'tool_policy',
    priority: '18',
    tags: 'tool, policy',
    body: 'Describe when the GPT may use or must not use a tool. Include any required confirmation language.'
  }
};

document.getElementById('apply-instruction-template')?.addEventListener('click', () => {
  const selected = document.getElementById('instruction-template')?.value || '';
  const template = instructionTemplates[selected];
  if (!template) return;
  const form = document.querySelector('#instructions form');
  if (!form) return;
  const fields = {
    instruction_key: template.key,
    title: template.title,
    instruction_type: template.type,
    priority: template.priority,
    tags: template.tags,
    body: template.body
  };
  Object.entries(fields).forEach(([name, value]) => {
    const field = form.elements[name];
    if (!field) return;
    if (String(field.value || '').trim() !== '' && !confirm('Replace the current ' + name.replace('_', ' ') + '?')) return;
    field.value = value;
  });
  if (selected === 'dialogue_style' || selected === 'dialogue_format' || selected === 'character_default') {
    document.querySelectorAll('input[name="attach_targets[]"]').forEach((input) => {
      input.checked = ['dialogue_writing', 'dialogue_rules_view'].includes(input.value);
    });
  }
  if (selected === 'story_workflow') {
    document.querySelectorAll('input[name="attach_targets[]"]').forEach((input) => {
      input.checked = input.value === 'story_planning';
    });
  }
  if (selected === 'brainstorming_format') {
    document.querySelectorAll('input[name="attach_targets[]"]').forEach((input) => {
      input.checked = input.value === 'brainstorming_sessions';
    });
  }
});

document.querySelectorAll('[data-attach-preset]').forEach((button) => {
  button.addEventListener('click', () => {
    const preset = button.getAttribute('data-attach-preset');
    document.querySelectorAll('input[name="attach_targets[]"]').forEach((input) => {
      if (preset === 'dialogue') {
        input.checked = ['dialogue_writing', 'dialogue_rules_view'].includes(input.value);
        return;
      }
      if (preset === 'story') {
        input.checked = input.value === 'story_planning';
        return;
      }
      if (preset === 'brainstorming') {
        input.checked = input.value === 'brainstorming_sessions';
        return;
      }
      input.checked = false;
    });
  });
});

const instructionFilterInput = document.getElementById('instruction-filter');
const instructionLatestOnly = document.getElementById('instruction-latest-only');

  const applyInstructionFilter = () => {
    const query = String(instructionFilterInput?.value || '').trim().toLowerCase();
    const showLatestOnly = Boolean(instructionLatestOnly?.checked);
    document.querySelectorAll('[data-instruction-row]').forEach((row) => {
      const rowText = String(row.dataset.filter || '').toLowerCase();
      const isMatch = query === '' || rowText.includes(query);
      const isLatest = row.dataset.latestVersion === '1';
      const shouldShow = isMatch && (!showLatestOnly || isLatest);
      row.classList.toggle('is-hidden', !shouldShow);
      row.hidden = !shouldShow;
    });
  };

instructionFilterInput?.addEventListener('input', () => applyInstructionFilter());
instructionLatestOnly?.addEventListener('change', () => applyInstructionFilter());
applyInstructionFilter();
</script>
</body>
</html>
