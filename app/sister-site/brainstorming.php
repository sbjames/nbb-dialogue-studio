<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

sister_site_require_admin();
Repository::ensureStoryEngineTables();

function brainstorming_redirect(int $sessionId = 0, string $anchor = ''): void
{
    $query = $sessionId > 0 ? '?session_id=' . $sessionId : '';
    header('Location: brainstorming.php' . $query . $anchor);
    exit;
}

function brainstorming_selected(int|string|null $a, int|string|null $b): string
{
    return (string)$a === (string)$b ? 'selected' : '';
}

function brainstorming_checked(bool $value): string
{
    return $value ? 'checked' : '';
}

function brainstorming_value(?array $row, string $key): string
{
    return $row ? (string)($row[$key] ?? '') : '';
}

function brainstorming_status_labels(): array
{
    return [
        'active' => 'Active',
        'paused' => 'Paused',
        'locked' => 'Locked',
        'archived' => 'Archived',
    ];
}

function brainstorming_option_list(array $options, string $selected, bool $includeBlank = false): void
{
    if ($includeBlank) {
        ?><option value="">Any</option><?php
    }
    foreach ($options as $value => $label) {
        ?>
        <option value="<?= h((string)$value) ?>" <?= brainstorming_selected($value, $selected) ?>><?= h((string)$label) ?></option>
        <?php
    }
}

function brainstorming_version_label(array $version): string
{
    $parts = ['Version ' . (string)($version['version_number'] ?? '0')];
    if (!empty($version['created_at'])) {
        $parts[] = (string)$version['created_at'];
    }
    return implode(' · ', $parts);
}

function brainstorming_decision_lines(string $decisionsJson): array
{
    $decisionsJson = trim($decisionsJson);
    if ($decisionsJson === '') {
        return [];
    }

    $decoded = json_decode($decisionsJson, true);
    if (!is_array($decoded)) {
        return [$decisionsJson];
    }

    $isList = $decoded === [] || array_keys($decoded) === range(0, count($decoded) - 1);
    $items = $isList ? $decoded : [$decoded];
    $lines = [];
    foreach ($items as $item) {
        if (is_array($item)) {
            $decision = trim((string)($item['decision'] ?? $item['text'] ?? $item['summary'] ?? ''));
            if ($decision !== '') {
                $lines[] = $decision;
            }
            continue;
        }

        $line = trim((string)$item);
        if ($line !== '') {
            $lines[] = $line;
        }
    }

    return $lines ?: [$decisionsJson];
}

function brainstorming_decisions_text(string $decisionsJson): string
{
    return implode("\n", brainstorming_decision_lines($decisionsJson));
}

function brainstorming_decisions_json_from_text(string $decisionsText): string
{
    $decisionsText = trim($decisionsText);
    if ($decisionsText === '') {
        return '';
    }

    $decoded = json_decode($decisionsText, true);
    if (json_last_error() === JSON_ERROR_NONE) {
        return json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: $decisionsText;
    }

    $lines = preg_split('/\R+/', $decisionsText) ?: [];
    $decisions = [];
    foreach ($lines as $line) {
        $line = trim((string)$line);
        $line = preg_replace('/^\s*(?:[-*]|\d+[.)])\s*/', '', $line) ?? $line;
        if ($line !== '') {
            $decisions[] = ['decision' => $line];
        }
    }

    return $decisions ? (json_encode($decisions, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '') : '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string)($_POST['action'] ?? '');
    $postedSessionId = (int)($_POST['session_id'] ?? 0);
    try {
        if ($action === 'save_brainstorm_session') {
            if (array_key_exists('decisions_text', $_POST)) {
                $_POST['decisions_json'] = brainstorming_decisions_json_from_text((string)$_POST['decisions_text']);
            }
            $sessionId = Repository::saveStoryBrainstormSession($_POST, 'web-ui');
            $_SESSION['brainstorming_flash'] = 'Saved brainstorming version.';
            brainstorming_redirect($sessionId, '#editor');
        }
        if ($action === 'archive_brainstorm_session') {
            Repository::archiveStoryBrainstormSession($postedSessionId, 'archived', 'web-ui');
            $_SESSION['brainstorming_flash'] = 'Archived brainstorming session.';
            brainstorming_redirect(0);
        }
        if ($action === 'restore_brainstorm_session') {
            Repository::archiveStoryBrainstormSession($postedSessionId, 'active', 'web-ui');
            $_SESSION['brainstorming_flash'] = 'Restored brainstorming session.';
            brainstorming_redirect($postedSessionId, '#editor');
        }
        throw new RuntimeException('Unknown brainstorming action.');
    } catch (Throwable $e) {
        $_SESSION['brainstorming_error'] = $e->getMessage();
        brainstorming_redirect($postedSessionId);
    }
}

$context = Repository::storyEngineContext();
$project = $context['project'];
$draft = $context['draft'];
$intentTypes = Repository::brainstormIntentTypeLabels();
$statuses = brainstorming_status_labels();
$scenes = Repository::getAllScenes();
$characters = Repository::getAllCharacters();

$filters = [
    'intent_type' => trim((string)($_GET['intent_type'] ?? '')),
    'status' => trim((string)($_GET['status'] ?? '')),
    'tags' => trim((string)($_GET['tags'] ?? '')),
    'search' => trim((string)($_GET['search'] ?? '')),
    'include_archived' => !empty($_GET['include_archived']),
];
$hasActiveFilters =
    $filters['intent_type'] !== ''
    || $filters['status'] !== ''
    || $filters['tags'] !== ''
    || $filters['search'] !== ''
    || $filters['include_archived'];
$activeFilterCount = 0;
foreach ($filters as $key => $value) {
    if ($key === 'include_archived') {
        $activeFilterCount += $value ? 1 : 0;
        continue;
    }

    $activeFilterCount += $value !== '' ? 1 : 0;
}
$sessions = Repository::storyBrainstormSessions($filters, 60);
$requestedSessionId = isset($_GET['session_id']) ? (int)$_GET['session_id'] : 0;
$requestedVersionId = isset($_GET['version_id']) ? (int)$_GET['version_id'] : 0;
$creatingNew = isset($_GET['new']);
$selectedSession = !$creatingNew && $requestedSessionId > 0 ? Repository::findStoryBrainstormSession($requestedSessionId, true) : null;
if (!$creatingNew && !$selectedSession && $sessions) {
    $selectedSession = Repository::findStoryBrainstormSession((int)$sessions[0]['id'], true);
}
$currentVersion = is_array($selectedSession['current_version'] ?? null) ? $selectedSession['current_version'] : null;
$versions = is_array($selectedSession['versions'] ?? null) ? $selectedSession['versions'] : [];
$selectedVersion = null;
if ($versions) {
    foreach ($versions as $version) {
        if ($requestedVersionId > 0 && (int)$version['id'] === $requestedVersionId) {
            $selectedVersion = $version;
            break;
        }
    }
    if (!$selectedVersion) {
        $selectedVersion = $currentVersion ?: $versions[0];
    }
}
$message = (string)($_SESSION['brainstorming_flash'] ?? '');
$error = (string)($_SESSION['brainstorming_error'] ?? '');
unset($_SESSION['brainstorming_flash'], $_SESSION['brainstorming_error']);

sister_site_page_start('Brainstorming', 'brainstorming');
?>
  <main class="main story-main">
    <?php if ($message !== ''): ?><div class="alert success"><?= h($message) ?></div><?php endif; ?>
    <?php if ($error !== ''): ?><div class="alert danger"><?= h($error) ?></div><?php endif; ?>

    <section class="panel hero-panel">
      <div class="brainstorm-hero-copy">
        <p class="eyebrow">Story sandbox</p>
        <h1>Brainstorming</h1>
        <div class="story-context-row">
          <span class="badge"><?= h((string)($project['title'] ?? 'Story project')) ?></span>
          <span class="story-context-text">Draft: <?= h((string)($draft['title'] ?? 'Current draft')) ?></span>
        </div>
      </div>
      <div class="quick-actions">
        <a class="btn" href="story-generations.php">Story Generations</a>
        <a class="btn" href="scene-setup.php">Scene Setup</a>
      </div>
    </section>

    <details class="panel scene-filter-panel" <?= $hasActiveFilters ? 'open' : '' ?>>
      <summary class="scene-filter-summary" aria-label="Toggle brainstorming filters">
        Search and filters<?= $activeFilterCount > 0 ? ' (' . $activeFilterCount . ' active)' : '' ?>
      </summary>
      <div class="scene-filter-bar">
        <form method="get" action="brainstorming.php" class="form-grid">
          <label class="field">Search
            <input type="search" name="search" value="<?= h($filters['search']) ?>">
          </label>
          <label class="field">Intent
            <select name="intent_type">
              <?php brainstorming_option_list($intentTypes, $filters['intent_type'], true); ?>
            </select>
          </label>
          <label class="field">Status
            <select name="status">
              <?php brainstorming_option_list($statuses, $filters['status'], true); ?>
            </select>
          </label>
          <label class="field">Tags
            <input type="text" name="tags" value="<?= h($filters['tags']) ?>">
          </label>
          <label class="field inline-check">
            <input type="checkbox" name="include_archived" value="1" <?= brainstorming_checked($filters['include_archived']) ?>>
            Include archived
          </label>
          <div class="toolbar">
            <button class="btn" type="submit">Filter</button>
            <a class="btn" href="brainstorming.php">Reset</a>
          </div>
        </form>
      </div>
    </details>

    <section class="panel">
      <div class="section-header">
        <div>
          <p class="eyebrow">Sessions</p>
          <h2>Sessions</h2>
        </div>
        <a class="btn primary" href="brainstorming.php?new=1#editor">New</a>
      </div>
      <?php if (!$sessions): ?>
        <div class="empty-state"><p>No brainstorming sessions match the current filters.</p></div>
      <?php else: ?>
        <div class="brainstorm-session-list">
          <?php foreach ($sessions as $session): ?>
            <?php
              $sessionId = (int)$session['id'];
              $isSelectedSession = $selectedSession && $sessionId === (int)$selectedSession['id'];
              $sessionSummary = compact_text((string)($session['current_summary'] ?? ''), 120);
              $sessionMeta = [];
              if (!empty($session['scene_title'])) {
                  $sessionMeta[] = 'Scene: ' . (string)$session['scene_title'];
              }
              if (!empty($session['character_name'])) {
                  $sessionMeta[] = 'Character: ' . (string)$session['character_name'];
              }
              if (!empty($session['tags'])) {
                  $sessionMeta[] = 'Tags: ' . (string)$session['tags'];
              }
            ?>
            <details class="brainstorm-session-card <?= $isSelectedSession ? 'is-active' : '' ?>">
              <summary class="brainstorm-session-summary">
                <div class="brainstorm-session-summary-main">
                  <strong class="brainstorm-session-title"><?= h((string)$session['title']) ?></strong>
                  <?php if ($sessionSummary !== ''): ?>
                    <span class="brainstorm-session-summary-text"><?= h($sessionSummary) ?></span>
                  <?php endif; ?>
                </div>
                <div class="brainstorm-session-summary-meta">
                  <span class="badge"><?= h((string)$session['intent_type']) ?></span>
                  <span class="badge"><?= h((string)$session['status']) ?></span>
                  <span class="badge">v<?= h((string)($session['current_version_number'] ?? '0')) ?></span>
                  <span class="brainstorm-session-updated"><?= h((string)$session['updated_at']) ?></span>
                </div>
              </summary>
              <div class="brainstorm-session-body">
                <div class="stack">
                  <input id="session-id-copy-<?= $sessionId ?>" type="text" value="<?= $sessionId ?>" readonly hidden>
                  <p class="brainstorm-session-meta-text">Session ID: <?= $sessionId ?></p>
                  <?php if ($sessionMeta): ?>
                    <p class="brainstorm-session-meta-text"><?= h(implode(' · ', $sessionMeta)) ?></p>
                  <?php endif; ?>
                  <?php if (!empty($session['current_summary'])): ?>
                    <p class="preserve-linebreaks"><?= h((string)$session['current_summary']) ?></p>
                  <?php endif; ?>
                </div>
                <div class="brainstorm-session-actions">
                  <a class="btn primary" href="brainstorming.php?session_id=<?= $sessionId ?>#editor">Edit</a>
                  <button class="btn" type="button" data-copy-target="#session-id-copy-<?= $sessionId ?>">Copy Session ID</button>
                  <form method="post" action="brainstorming.php?session_id=<?= $sessionId ?>" class="inline-action-form">
                    <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                    <input type="hidden" name="session_id" value="<?= $sessionId ?>">
                    <input type="hidden" name="action" value="<?= (string)$session['status'] === 'archived' ? 'restore_brainstorm_session' : 'archive_brainstorm_session' ?>">
                    <button class="btn" type="submit"><?= (string)$session['status'] === 'archived' ? 'Restore' : 'Archive' ?></button>
                  </form>
                </div>
              </div>
            </details>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>

    <form method="post" action="brainstorming.php<?= $selectedSession ? '?session_id=' . (int)$selectedSession['id'] : '' ?>#editor" id="editor" class="panel">
      <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
      <input type="hidden" name="action" value="save_brainstorm_session">
      <?php if ($selectedSession): ?><input type="hidden" name="session_id" value="<?= (int)$selectedSession['id'] ?>"><?php endif; ?>
      <div class="toolbar">
        <h2><?= $selectedSession ? 'Session Editor' : 'New Session' ?></h2>
        <?php if ($selectedSession): ?><span class="badge">v<?= h((string)($currentVersion['version_number'] ?? '0')) ?></span><?php endif; ?>
      </div>

      <div class="form-grid">
        <label class="field">Title
          <input type="text" name="title" required value="<?= h(brainstorming_value($selectedSession, 'title')) ?>">
        </label>
        <label class="field">Intent
          <select name="intent_type">
            <?php brainstorming_option_list($intentTypes, brainstorming_value($selectedSession, 'intent_type') ?: 'general'); ?>
          </select>
        </label>
        <label class="field">Status
          <select name="status">
            <?php brainstorming_option_list($statuses, brainstorming_value($selectedSession, 'status') ?: 'active'); ?>
          </select>
        </label>
        <label class="field">Tags
          <input type="text" name="tags" value="<?= h(brainstorming_value($selectedSession, 'tags')) ?>">
        </label>
        <label class="field">Scene
          <select name="scene_id">
            <option value="">None</option>
            <?php foreach ($scenes as $scene): ?>
              <option value="<?= (int)$scene['id'] ?>" <?= brainstorming_selected($scene['id'], $selectedSession['scene_id'] ?? '') ?>><?= h((string)$scene['title']) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="field">Character
          <select name="character_id">
            <option value="">None</option>
            <?php foreach ($characters as $character): ?>
              <option value="<?= (int)$character['id'] ?>" <?= brainstorming_selected($character['id'], $selectedSession['character_id'] ?? '') ?>><?= h((string)$character['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
      </div>

      <label class="field">Raw capture
        <textarea name="raw_capture" rows="7"><?= h((string)($currentVersion['raw_capture'] ?? '')) ?></textarea>
      </label>
      <label class="field">Organized notes
        <textarea name="organized_notes" rows="10" required><?= h((string)($currentVersion['organized_notes'] ?? '')) ?></textarea>
      </label>
      <div class="form-grid">
        <label class="field">Summary
          <textarea name="summary" rows="4"><?= h((string)($currentVersion['summary'] ?? '')) ?></textarea>
        </label>
        <label class="field">Open questions
          <textarea name="open_questions" rows="4"><?= h((string)($currentVersion['open_questions'] ?? '')) ?></textarea>
        </label>
      </div>
      <textarea id="decisions-json" name="decisions_json" hidden><?= h((string)($currentVersion['decisions_json'] ?? '')) ?></textarea>
      <label class="field brainstorm-decisions-field">Decisions
        <textarea name="decisions_text" rows="6" data-decisions-text data-decisions-json-target="#decisions-json"><?= h(brainstorming_decisions_text((string)($currentVersion['decisions_json'] ?? ''))) ?></textarea>
        <span class="help-text">Write one decision per line. The saved version keeps the same structured decisions data behind the scenes.</span>
      </label>
      <label class="field">Source prompt
        <textarea name="source_prompt" rows="3"><?= h((string)($currentVersion['source_prompt'] ?? '')) ?></textarea>
      </label>
      <div class="toolbar">
        <button class="btn primary" type="submit">Save Version</button>
        <a class="btn" href="brainstorming.php?new=1#editor">New Session</a>
      </div>
    </form>

    <?php if ($selectedSession): ?>
      <section class="panel" id="timeline">
        <details class="brainstorm-version-card" open>
          <summary class="brainstorm-version-summary">
            <div class="brainstorm-version-summary-main">
              <p class="eyebrow">Archive</p>
              <h2>Version Timeline</h2>
            </div>
            <div class="brainstorm-version-summary-meta">
              <span class="badge"><?= h((string)($selectedVersion['version_number'] ?? $currentVersion['version_number'] ?? '0')) ?></span>
              <span class="story-context-text"><?= h((string)($selectedVersion['created_at'] ?? $currentVersion['created_at'] ?? '')) ?></span>
            </div>
          </summary>
          <div class="brainstorm-version-body">
            <?php if (!$versions): ?>
              <div class="empty-state"><p>No versions saved yet.</p></div>
            <?php else: ?>
              <form method="get" action="brainstorming.php#timeline" class="brainstorm-version-picker">
                <input type="hidden" name="session_id" value="<?= (int)$selectedSession['id'] ?>">
                <label class="field">Version
                  <select name="version_id" onchange="this.form.submit()">
                    <?php foreach ($versions as $version): ?>
                      <option value="<?= (int)$version['id'] ?>" <?= $selectedVersion && (int)$selectedVersion['id'] === (int)$version['id'] ? 'selected' : '' ?>>
                        <?= h(brainstorming_version_label($version)) ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </label>
              </form>

              <?php if ($selectedVersion): ?>
                <details class="brainstorm-version-detail">
                  <summary class="brainstorm-version-detail-summary">
                    <div>
                      <strong><?= h(brainstorming_version_label($selectedVersion)) ?></strong>
                      <?php if (!empty($selectedVersion['summary'])): ?>
                        <span><?= h(compact_text((string)$selectedVersion['summary'], 180)) ?></span>
                      <?php endif; ?>
                    </div>
                    <span class="badge"><?= h((string)($selectedVersion['created_by'] ?? 'user')) ?></span>
                  </summary>
                  <div class="brainstorm-version-detail-body">
                    <?php if (!empty($selectedVersion['raw_capture'])): ?>
                      <div>
                        <p class="eyebrow">Raw capture</p>
                        <p><?= h((string)$selectedVersion['raw_capture']) ?></p>
                      </div>
                    <?php endif; ?>
                    <div class="form-grid">
                      <?php if (!empty($selectedVersion['summary'])): ?>
                        <div>
                          <p class="eyebrow">Summary</p>
                          <p><?= h((string)$selectedVersion['summary']) ?></p>
                        </div>
                      <?php endif; ?>
                      <?php if (!empty($selectedVersion['open_questions'])): ?>
                        <div>
                          <p class="eyebrow">Open questions</p>
                          <p><?= h((string)$selectedVersion['open_questions']) ?></p>
                        </div>
                      <?php endif; ?>
                    </div>
                    <?php if (!empty($selectedVersion['organized_notes'])): ?>
                      <div>
                        <p class="eyebrow">Organized notes</p>
                        <p><?= h((string)$selectedVersion['organized_notes']) ?></p>
                      </div>
                    <?php endif; ?>
                    <?php if (!empty($selectedVersion['decisions_json'])): ?>
                      <div>
                        <p class="eyebrow">Decisions</p>
                        <ul class="decision-list">
                          <?php foreach (brainstorming_decision_lines((string)$selectedVersion['decisions_json']) as $decisionLine): ?>
                            <li><?= h($decisionLine) ?></li>
                          <?php endforeach; ?>
                        </ul>
                      </div>
                    <?php endif; ?>
                    <?php if (!empty($selectedVersion['source_prompt'])): ?>
                      <div>
                        <p class="eyebrow">Source prompt</p>
                        <p><?= h((string)$selectedVersion['source_prompt']) ?></p>
                      </div>
                    <?php endif; ?>
                  </div>
                </details>
              <?php endif; ?>

              <form method="post" action="brainstorming.php?session_id=<?= (int)$selectedSession['id'] ?>" class="toolbar">
                <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                <input type="hidden" name="session_id" value="<?= (int)$selectedSession['id'] ?>">
                <input type="hidden" name="action" value="<?= (string)$selectedSession['status'] === 'archived' ? 'restore_brainstorm_session' : 'archive_brainstorm_session' ?>">
                <button class="btn" type="submit"><?= (string)$selectedSession['status'] === 'archived' ? 'Restore' : 'Archive' ?></button>
              </form>
            <?php endif; ?>
          </div>
        </details>
      </section>
    <?php endif; ?>
    <div id="toast" class="toast" role="status" aria-live="polite"></div>
    <script src="<?= h(sister_site_asset_url('assets/js/sister-site.js')) ?>"></script>
  </main>
<?php sister_site_page_end(); ?>
