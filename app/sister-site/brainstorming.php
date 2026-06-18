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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string)($_POST['action'] ?? '');
    $postedSessionId = (int)($_POST['session_id'] ?? 0);
    try {
        if ($action === 'save_brainstorm_session') {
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
$sessions = Repository::storyBrainstormSessions($filters, 60);
$requestedSessionId = isset($_GET['session_id']) ? (int)$_GET['session_id'] : 0;
$creatingNew = isset($_GET['new']);
$selectedSession = !$creatingNew && $requestedSessionId > 0 ? Repository::findStoryBrainstormSession($requestedSessionId, true) : null;
if (!$creatingNew && !$selectedSession && $sessions) {
    $selectedSession = Repository::findStoryBrainstormSession((int)$sessions[0]['id'], true);
}
$currentVersion = is_array($selectedSession['current_version'] ?? null) ? $selectedSession['current_version'] : null;
$versions = is_array($selectedSession['versions'] ?? null) ? $selectedSession['versions'] : [];
$message = (string)($_SESSION['brainstorming_flash'] ?? '');
$error = (string)($_SESSION['brainstorming_error'] ?? '');
unset($_SESSION['brainstorming_flash'], $_SESSION['brainstorming_error']);

sister_site_page_start('Brainstorming', 'brainstorming');
?>
  <main class="main story-main">
    <?php if ($message !== ''): ?><div class="alert success"><?= h($message) ?></div><?php endif; ?>
    <?php if ($error !== ''): ?><div class="alert danger"><?= h($error) ?></div><?php endif; ?>

    <section class="panel hero-panel">
      <div>
        <p class="eyebrow">Story sandbox</p>
        <h1>Brainstorming</h1>
        <div class="story-meta-row">
          <span class="badge"><?= h((string)($project['title'] ?? 'Story project')) ?></span>
          <span class="badge"><?= h((string)($draft['title'] ?? 'Current draft')) ?></span>
        </div>
      </div>
      <div class="quick-actions">
        <a class="btn" href="story-generations.php">Story Generations</a>
        <a class="btn" href="scene-setup.php">Scene Setup</a>
      </div>
    </section>

    <section class="panel">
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
    </section>

    <section class="panel">
      <div class="toolbar">
        <h2>Sessions</h2>
        <a class="btn primary" href="brainstorming.php?new=1#editor">New</a>
      </div>
      <?php if (!$sessions): ?>
        <div class="empty-state"><p>No brainstorming sessions match the current filters.</p></div>
      <?php else: ?>
        <div class="table-wrap">
          <table class="data-table">
            <thead>
              <tr>
                <th>Title</th>
                <th>Intent</th>
                <th>Status</th>
                <th>Version</th>
                <th>Updated</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($sessions as $session): ?>
                <tr>
                  <td>
                    <strong><?= h((string)$session['title']) ?></strong>
                    <?php if (!empty($session['current_summary'])): ?>
                      <small><?= h((string)$session['current_summary']) ?></small>
                    <?php endif; ?>
                  </td>
                  <td><span class="badge"><?= h((string)$session['intent_type']) ?></span></td>
                  <td><?= h((string)$session['status']) ?></td>
                  <td><?= h((string)($session['current_version_number'] ?? '0')) ?></td>
                  <td><?= h((string)$session['updated_at']) ?></td>
                  <td><a class="btn" href="brainstorming.php?session_id=<?= (int)$session['id'] ?>#editor">Edit</a></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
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
      <label class="field">Decisions JSON
        <textarea name="decisions_json" rows="5"><?= h((string)($currentVersion['decisions_json'] ?? '')) ?></textarea>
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
      <section class="panel">
        <div class="toolbar">
          <h2>Version Timeline</h2>
          <form method="post" action="brainstorming.php?session_id=<?= (int)$selectedSession['id'] ?>" class="toolbar">
            <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="session_id" value="<?= (int)$selectedSession['id'] ?>">
            <input type="hidden" name="action" value="<?= (string)$selectedSession['status'] === 'archived' ? 'restore_brainstorm_session' : 'archive_brainstorm_session' ?>">
            <button class="btn" type="submit"><?= (string)$selectedSession['status'] === 'archived' ? 'Restore' : 'Archive' ?></button>
          </form>
        </div>
        <?php if (!$versions): ?>
          <div class="empty-state"><p>No versions saved yet.</p></div>
        <?php else: ?>
          <div class="stack">
            <?php foreach ($versions as $version): ?>
              <article class="card">
                <div class="toolbar">
                  <strong>Version <?= h((string)$version['version_number']) ?></strong>
                  <span class="badge"><?= h((string)$version['created_at']) ?></span>
                </div>
                <?php if (!empty($version['summary'])): ?><p><?= h((string)$version['summary']) ?></p><?php endif; ?>
                <?php if (!empty($version['open_questions'])): ?><small><?= h((string)$version['open_questions']) ?></small><?php endif; ?>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>
    <?php endif; ?>
  </main>
<?php sister_site_page_end(); ?>
