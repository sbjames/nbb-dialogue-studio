<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

sister_site_require_admin();
Repository::ensureStoryEngineTables();

function story_generations_redirect(int $sceneId = 0, int $generationId = 0, string $anchor = ''): void
{
    $params = [];
    if ($sceneId > 0) {
        $params['scene_id'] = $sceneId;
    }
    if ($generationId > 0) {
        $params['generation_id'] = $generationId;
    }
    $query = $params ? '?' . http_build_query($params) : '';
    header('Location: story-generations.php' . $query . $anchor);
    exit;
}

function story_generations_selected(int|string|null $a, int|string|null $b): string
{
    return (string)$a === (string)$b ? 'selected' : '';
}

function story_generations_value(?array $row, string $key): string
{
    return $row ? (string)($row[$key] ?? '') : '';
}

function story_generations_type_labels(): array
{
    return [
        'outline' => 'Outline',
        'scene_card' => 'Scene card',
        'exchange_plan' => 'Exchange plan',
        'dialogue_pass' => 'Dialogue pass',
        'song_moment' => 'Song moment',
        'rewrite' => 'Rewrite',
        'continuity_review' => 'Continuity review',
        'character_arc' => 'Character arc',
    ];
}

function story_generations_status_labels(): array
{
    return [
        'brief' => 'Brief',
        'ready_for_gpt' => 'Ready for GPT',
        'draft_received' => 'Draft received',
        'accepted' => 'Accepted',
        'rejected' => 'Rejected',
        'archived' => 'Archived',
    ];
}

function story_generations_scene_type_labels(): array
{
    return [
        'book' => 'Book scene',
        'song' => 'Song',
        'book_to_song' => 'Book to song',
        'song_to_book' => 'Song to book',
        'transition' => 'Transition',
        'reprise' => 'Reprise',
        'finale' => 'Finale',
    ];
}

function story_generations_card_status_labels(): array
{
    return [
        'seed' => 'Seed',
        'planned' => 'Planned',
        'drafting' => 'Drafting',
        'review' => 'Review',
        'locked' => 'Locked',
        'cut' => 'Cut',
    ];
}

function story_generations_option_list(array $options, string $selected): void
{
    foreach ($options as $value => $label) {
        ?>
        <option value="<?= h((string)$value) ?>" <?= story_generations_selected($value, $selected) ?>><?= h((string)$label) ?></option>
        <?php
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string)($_POST['action'] ?? '');
    $postedSceneId = (int)($_POST['scene_id'] ?? $_POST['generation_scene_id'] ?? 0);
    try {
        if ($action === 'save_story_card') {
            if ($postedSceneId <= 0) {
                throw new RuntimeException('Choose a scene before saving the story card.');
            }
            Repository::saveSceneStoryCard($postedSceneId, $_POST, 'web-ui');
            $_SESSION['story_generations_flash'] = 'Saved the scene story card.';
            story_generations_redirect($postedSceneId, 0, '#story-card');
        }

        if ($action === 'create_story_generation') {
            $generationId = Repository::createStoryGeneration($_POST, 'web-ui');
            $_SESSION['story_generations_flash'] = 'Created a GPT-ready story brief.';
            story_generations_redirect($postedSceneId, $generationId, '#generation-review');
        }

        if (in_array($action, ['save_story_generation_review', 'accept_story_generation', 'reject_story_generation', 'archive_story_generation'], true)) {
            $generationId = (int)($_POST['generation_id'] ?? 0);
            $forcedStatus = null;
            if ($action === 'accept_story_generation') {
                $forcedStatus = 'accepted';
            } elseif ($action === 'reject_story_generation') {
                $forcedStatus = 'rejected';
            } elseif ($action === 'archive_story_generation') {
                $forcedStatus = 'archived';
            } elseif (trim((string)($_POST['output_text'] ?? '')) !== '' && (string)($_POST['status'] ?? '') === 'ready_for_gpt') {
                $forcedStatus = 'draft_received';
            }
            Repository::updateStoryGeneration($generationId, $_POST, 'web-ui', $forcedStatus);
            $generation = Repository::findStoryGeneration($generationId);
            $sceneId = $generation && $generation['scene_id'] !== null ? (int)$generation['scene_id'] : $postedSceneId;
            $_SESSION['story_generations_flash'] = $action === 'archive_story_generation' ? 'Archived the story generation.' : 'Saved the story generation review.';
            story_generations_redirect($sceneId, $action === 'archive_story_generation' ? 0 : $generationId, '#generation-review');
        }

        throw new RuntimeException('Unknown story generation action.');
    } catch (Throwable $e) {
        $_SESSION['story_generations_error'] = $e->getMessage();
        story_generations_redirect($postedSceneId, (int)($_POST['generation_id'] ?? 0));
    }
}

$context = Repository::storyEngineContext();
$project = $context['project'];
$draft = $context['draft'];
$scenes = Repository::getAllScenes();
$activeSceneId = Repository::getCurrentSceneId() ?: (isset($scenes[0]['id']) ? (int)$scenes[0]['id'] : 0);
$requestedSceneId = isset($_GET['scene_id']) ? (int)$_GET['scene_id'] : $activeSceneId;
$selectedScene = $requestedSceneId > 0 ? Repository::findScene($requestedSceneId) : null;
if (!$selectedScene && $scenes) {
    $selectedScene = $scenes[0];
    $requestedSceneId = (int)$selectedScene['id'];
}
$selectedSceneId = $selectedScene ? (int)$selectedScene['id'] : 0;
$selectedCard = $selectedSceneId > 0 ? Repository::sceneStoryCard($selectedSceneId) : null;
$sceneCharacters = $selectedSceneId > 0 ? Repository::sceneCharacters($selectedSceneId) : [];
$outline = Repository::storyOutline();
$generations = Repository::storyGenerations($selectedSceneId > 0 ? $selectedSceneId : null, 18);
$requestedGenerationId = isset($_GET['generation_id']) ? (int)$_GET['generation_id'] : 0;
$selectedGeneration = $requestedGenerationId > 0 ? Repository::findStoryGeneration($requestedGenerationId) : null;
if (!$selectedGeneration && $generations) {
    $selectedGeneration = $generations[0];
}

$message = (string)($_SESSION['story_generations_flash'] ?? '');
$error = (string)($_SESSION['story_generations_error'] ?? '');
unset($_SESSION['story_generations_flash'], $_SESSION['story_generations_error']);

$generationTypes = story_generations_type_labels();
$generationStatuses = story_generations_status_labels();
$sceneTypes = story_generations_scene_type_labels();
$cardStatuses = story_generations_card_status_labels();

sister_site_page_start('Story Generations', 'story-generations');
?>
  <main class="main story-main">
    <?php if ($message !== ''): ?><div class="alert success"><?= h($message) ?></div><?php endif; ?>
    <?php if ($error !== ''): ?><div class="alert danger"><?= h($error) ?></div><?php endif; ?>

    <section class="panel hero-panel">
      <div>
        <p class="eyebrow">Story engine</p>
        <h1>Story Generations</h1>
        <div class="story-meta-row">
          <span class="badge"><?= h((string)($project['title'] ?? 'Story project')) ?></span>
          <span class="badge"><?= h((string)($draft['title'] ?? 'Current draft')) ?></span>
        </div>
      </div>
      <div class="quick-actions">
        <a class="btn" href="scene-setup.php<?= $selectedSceneId > 0 ? '?scene_id=' . $selectedSceneId : '' ?>">Scene Setup</a>
        <a class="btn" href="prompt-builder.php">Prompt Builder</a>
      </div>
    </section>

    <?php if (!$scenes): ?>
      <section class="panel">
        <div class="empty-state">
          <p>No scenes are available yet.</p>
          <div class="toolbar">
            <a class="btn primary" href="scene-setup.php">Create a scene</a>
          </div>
        </div>
      </section>
    <?php else: ?>
      <section class="panel story-flow-panel" aria-label="Story generation flow">
        <div class="story-step-list">
          <a class="story-step" href="#story-card"><span>1</span><strong>Plan</strong></a>
          <a class="story-step" href="#generation-brief"><span>2</span><strong>Brief</strong></a>
          <a class="story-step" href="#generation-review"><span>3</span><strong>Review</strong></a>
        </div>
        <form method="get" action="story-generations.php" class="scene-select-form">
          <label class="field">Scene
            <select name="scene_id" onchange="this.form.submit()">
              <?php foreach ($scenes as $scene): ?>
                <option value="<?= (int)$scene['id'] ?>" <?= story_generations_selected($scene['id'], $selectedSceneId) ?>>
                  <?= h((string)$scene['title']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </label>
          <button class="btn" type="submit">Open</button>
        </form>
      </section>

      <section class="panel story-outline-panel">
        <div class="section-header">
          <div>
            <p class="eyebrow">Outline</p>
            <h2><?= count($outline) ?> scenes</h2>
          </div>
        </div>
        <div class="story-outline-list">
          <?php foreach ($outline as $item): ?>
            <?php $isCurrent = (int)$item['scene_id'] === $selectedSceneId; ?>
            <a class="story-outline-item <?= $isCurrent ? 'is-active' : '' ?>" href="story-generations.php?scene_id=<?= (int)$item['scene_id'] ?>">
              <span class="story-outline-index"><?= h((string)($item['display_scene_number'] ?: $item['scene_number'] ?: $item['id'])) ?></span>
              <span>
                <strong><?= h((string)$item['title']) ?></strong>
                <small><?= h((string)($item['card_status'] ?: $item['scene_status'])) ?><?= $item['song_type'] ? ' / ' . h((string)$item['song_type']) : '' ?></small>
              </span>
            </a>
          <?php endforeach; ?>
        </div>
      </section>

      <form method="post" action="story-generations.php?scene_id=<?= $selectedSceneId ?>#story-card" id="story-card" class="panel scene-setup-form story-card-form">
        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="save_story_card">
        <input type="hidden" name="scene_id" value="<?= $selectedSceneId ?>">

        <div class="section-header">
          <div>
            <p class="eyebrow">Scene card</p>
            <h2><?= h((string)($selectedScene['title'] ?? 'Scene')) ?></h2>
          </div>
          <span class="badge">v<?= h(story_generations_value($selectedCard, 'card_version') ?: '1') ?></span>
        </div>

        <details class="scene-setup-section" open>
          <summary>Spine</summary>
          <div class="scene-setup-section-body">
            <div class="form-grid">
              <label class="field">Scene type
                <select name="scene_type">
                  <?php story_generations_option_list($sceneTypes, story_generations_value($selectedCard, 'scene_type') ?: 'book'); ?>
                </select>
              </label>
              <label class="field">Status
                <select name="status">
                  <?php story_generations_option_list($cardStatuses, story_generations_value($selectedCard, 'status') ?: 'planned'); ?>
                </select>
              </label>
            </div>
            <label class="field">Structural beat
              <input name="structural_beat" value="<?= h(story_generations_value($selectedCard, 'structural_beat')) ?>" placeholder="Catalyst, midpoint, finale">
            </label>
            <label class="field">Scene purpose
              <textarea name="scene_purpose" rows="3"><?= h(story_generations_value($selectedCard, 'scene_purpose')) ?></textarea>
            </label>
            <label class="field">Dramatic question
              <textarea name="dramatic_question" rows="2"><?= h(story_generations_value($selectedCard, 'dramatic_question')) ?></textarea>
            </label>
            <label class="field">Thematic question
              <textarea name="thematic_question" rows="2"><?= h(story_generations_value($selectedCard, 'thematic_question')) ?></textarea>
            </label>
          </div>
        </details>

        <details class="scene-setup-section" open>
          <summary>Pressure</summary>
          <div class="scene-setup-section-body">
            <div class="form-grid">
              <label class="field">Objective
                <textarea name="objective" rows="2"><?= h(story_generations_value($selectedCard, 'objective')) ?></textarea>
              </label>
              <label class="field">Obstacle
                <textarea name="obstacle" rows="2"><?= h(story_generations_value($selectedCard, 'obstacle')) ?></textarea>
              </label>
              <label class="field">Stakes
                <textarea name="stakes" rows="2"><?= h(story_generations_value($selectedCard, 'stakes')) ?></textarea>
              </label>
              <label class="field">Urgency
                <textarea name="urgency" rows="2"><?= h(story_generations_value($selectedCard, 'urgency')) ?></textarea>
              </label>
            </div>
            <label class="field">Opposing force
              <textarea name="opposing_force" rows="2"><?= h(story_generations_value($selectedCard, 'opposing_force')) ?></textarea>
            </label>
            <label class="field">Pressure
              <textarea name="pressure" rows="3"><?= h(story_generations_value($selectedCard, 'pressure')) ?></textarea>
            </label>
            <label class="field">Emotional core
              <textarea name="emotional_core" rows="2"><?= h(story_generations_value($selectedCard, 'emotional_core')) ?></textarea>
            </label>
          </div>
        </details>

        <details class="scene-setup-section">
          <summary>Turn</summary>
          <div class="scene-setup-section-body">
            <div class="form-grid">
              <label class="field">Entry state
                <textarea name="entry_state" rows="2"><?= h(story_generations_value($selectedCard, 'entry_state')) ?></textarea>
              </label>
              <label class="field">Exit state
                <textarea name="exit_state" rows="2"><?= h(story_generations_value($selectedCard, 'exit_state')) ?></textarea>
              </label>
              <label class="field">Value start
                <input name="value_start" value="<?= h(story_generations_value($selectedCard, 'value_start')) ?>">
              </label>
              <label class="field">Value end
                <input name="value_end" value="<?= h(story_generations_value($selectedCard, 'value_end')) ?>">
              </label>
            </div>
            <label class="field">Value shift
              <input name="value_shift" value="<?= h(story_generations_value($selectedCard, 'value_shift')) ?>">
            </label>
            <label class="field">Inciting incident
              <textarea name="inciting_incident" rows="2"><?= h(story_generations_value($selectedCard, 'inciting_incident')) ?></textarea>
            </label>
            <label class="field">Progressive complication
              <textarea name="progressive_complication" rows="2"><?= h(story_generations_value($selectedCard, 'progressive_complication')) ?></textarea>
            </label>
            <label class="field">Crisis question
              <textarea name="crisis_question" rows="2"><?= h(story_generations_value($selectedCard, 'crisis_question')) ?></textarea>
            </label>
            <label class="field">Climax choice
              <textarea name="climax_choice" rows="2"><?= h(story_generations_value($selectedCard, 'climax_choice')) ?></textarea>
            </label>
            <label class="field">Resolution
              <textarea name="resolution" rows="2"><?= h(story_generations_value($selectedCard, 'resolution')) ?></textarea>
            </label>
          </div>
        </details>

        <details class="scene-setup-section">
          <summary>Song and continuity</summary>
          <div class="scene-setup-section-body">
            <div class="form-grid">
              <label class="field">Public witnesses
                <textarea name="public_witnesses" rows="2"><?= h(story_generations_value($selectedCard, 'public_witnesses')) ?></textarea>
              </label>
              <label class="field">Evidence object
                <input name="evidence_object" value="<?= h(story_generations_value($selectedCard, 'evidence_object')) ?>">
              </label>
              <label class="field">Deadline
                <input name="deadline" value="<?= h(story_generations_value($selectedCard, 'deadline')) ?>">
              </label>
              <label class="field">Song type
                <input name="song_type" value="<?= h(story_generations_value($selectedCard, 'song_type')) ?>" placeholder="I Want, reprise, finale">
              </label>
            </div>
            <label class="field">Song trigger
              <textarea name="song_trigger" rows="2"><?= h(story_generations_value($selectedCard, 'song_trigger')) ?></textarea>
            </label>
            <label class="field">Song function
              <textarea name="song_function" rows="2"><?= h(story_generations_value($selectedCard, 'song_function')) ?></textarea>
            </label>
            <label class="field">GPT brief
              <textarea name="gpt_brief" rows="3"><?= h(story_generations_value($selectedCard, 'gpt_brief')) ?></textarea>
            </label>
            <label class="field">Notes
              <textarea name="notes" rows="3"><?= h(story_generations_value($selectedCard, 'notes')) ?></textarea>
            </label>
          </div>
        </details>

        <?php if ($sceneCharacters): ?>
          <details class="scene-setup-section">
            <summary>Characters</summary>
            <div class="scene-setup-section-body">
              <div class="story-character-list">
                <?php foreach ($sceneCharacters as $character): ?>
                  <div class="story-character-row">
                    <strong><?= h((string)$character['name']) ?></strong>
                    <span><?= h(compact_text((string)($character['scene_want'] ?: $character['current_want'] ?: $character['role_label']), 180)) ?></span>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          </details>
        <?php endif; ?>

        <div class="scene-setup-actions">
          <button class="btn primary" type="submit">Save scene card</button>
          <a class="btn" href="scene-setup.php?scene_id=<?= $selectedSceneId ?>">Edit scene basics</a>
        </div>
      </form>

      <form method="post" action="story-generations.php?scene_id=<?= $selectedSceneId ?>#generation-brief" id="generation-brief" class="panel story-generation-brief">
        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="create_story_generation">
        <div class="section-header">
          <div>
            <p class="eyebrow">Generation brief</p>
            <h2>Build a GPT request</h2>
          </div>
        </div>
        <div class="form-grid">
          <label class="field">Target
            <select name="generation_scene_id">
              <option value="0">Whole outline</option>
              <?php foreach ($scenes as $scene): ?>
                <option value="<?= (int)$scene['id'] ?>" <?= story_generations_selected($scene['id'], $selectedSceneId) ?>>
                  <?= h((string)$scene['title']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </label>
          <label class="field">Type
            <select name="generation_type">
              <?php story_generations_option_list($generationTypes, 'scene_card'); ?>
            </select>
          </label>
        </div>
        <label class="field">Title
          <input name="title" placeholder="Act 1 marketplace escalation">
        </label>
        <label class="field">Brief
          <textarea name="brief" rows="5" required placeholder="What should GPT generate, solve, compare, or revise?"></textarea>
        </label>
        <div class="scene-setup-actions">
          <button class="btn primary" type="submit">Create GPT brief</button>
        </div>
      </form>

      <section class="story-review-grid" id="generation-review">
        <div class="panel story-generation-list-panel">
          <div class="section-header">
            <div>
              <p class="eyebrow">Saved</p>
              <h2>Generation queue</h2>
            </div>
          </div>
          <?php if (!$generations): ?>
            <div class="empty-state">No story generation briefs yet.</div>
          <?php else: ?>
            <div class="story-generation-list">
              <?php foreach ($generations as $generation): ?>
                <?php $isSelectedGeneration = $selectedGeneration && (int)$selectedGeneration['id'] === (int)$generation['id']; ?>
                <a class="story-generation-item <?= $isSelectedGeneration ? 'is-active' : '' ?>" href="story-generations.php?scene_id=<?= $selectedSceneId ?>&generation_id=<?= (int)$generation['id'] ?>#generation-review">
                  <span class="badge"><?= h((string)($generationStatuses[$generation['status']] ?? $generation['status'])) ?></span>
                  <strong><?= h((string)$generation['title']) ?></strong>
                  <small><?= h((string)($generation['scene_title'] ?? 'Whole outline')) ?></small>
                </a>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>

        <?php if ($selectedGeneration): ?>
          <form method="post" action="story-generations.php?scene_id=<?= $selectedSceneId ?>&generation_id=<?= (int)$selectedGeneration['id'] ?>#generation-review" class="panel story-generation-review-panel">
            <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="generation_id" value="<?= (int)$selectedGeneration['id'] ?>">
            <input type="hidden" name="scene_id" value="<?= $selectedSceneId ?>">
            <div class="section-header">
              <div>
                <p class="eyebrow"><?= h((string)($generationTypes[$selectedGeneration['generation_type']] ?? $selectedGeneration['generation_type'])) ?></p>
                <h2><?= h((string)$selectedGeneration['title']) ?></h2>
              </div>
              <span class="badge"><?= h((string)($generationStatuses[$selectedGeneration['status']] ?? $selectedGeneration['status'])) ?></span>
            </div>
            <label class="field">GPT context
              <textarea id="story-generation-context" class="story-context-textarea" rows="12" readonly><?= h((string)($selectedGeneration['context_md'] ?? '')) ?></textarea>
            </label>
            <div class="toolbar">
              <button class="btn" type="button" data-copy-target="#story-generation-context">Copy context</button>
            </div>
            <label class="field">GPT draft
              <textarea name="output_text" rows="12"><?= h((string)($selectedGeneration['output_text'] ?? '')) ?></textarea>
            </label>
            <div class="form-grid">
              <label class="field">Status
                <select name="status">
                  <?php story_generations_option_list($generationStatuses, (string)$selectedGeneration['status']); ?>
                </select>
              </label>
              <label class="field">Scene
                <input value="<?= h((string)($selectedGeneration['scene_title'] ?? 'Whole outline')) ?>" readonly>
              </label>
            </div>
            <label class="field">Review notes
              <textarea name="acceptance_notes" rows="3"><?= h((string)($selectedGeneration['acceptance_notes'] ?? '')) ?></textarea>
            </label>
            <div class="scene-setup-actions">
              <button class="btn primary" type="submit" name="action" value="save_story_generation_review">Save draft</button>
              <button class="btn" type="submit" name="action" value="accept_story_generation">Accept</button>
              <button class="btn" type="submit" name="action" value="reject_story_generation">Reject</button>
              <button class="btn danger" type="submit" name="action" value="archive_story_generation">Archive</button>
            </div>
          </form>
        <?php else: ?>
          <section class="panel story-generation-review-panel">
            <div class="empty-state">Create a brief to start a generation review.</div>
          </section>
        <?php endif; ?>
      </section>
    <?php endif; ?>

    <div id="toast" class="toast" role="status" aria-live="polite"></div>
    <script src="<?= h(sister_site_asset_url('assets/js/sister-site.js')) ?>"></script>
  </main>
<?php sister_site_page_end(); ?>
