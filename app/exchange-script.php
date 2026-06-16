<?php
require_once __DIR__ . '/src/bootstrap.php';
if (!is_installed()) {
    header('Location: install/');
    exit;
}
require_admin();
Repository::ensureRevisionTables();
Repository::ensureExchangeTables();

function exchange_script_checked($value): string { return $value ? 'checked' : ''; }

function exchange_script_stage_speaker(string $speaker): bool
{
    return in_array(strtolower(trim($speaker)), ['stage direction', 'stage directions'], true);
}

function exchange_script_speaker_options(array $characters, string $selectedSpeaker = ''): string
{
    $html = '';
    $found = false;
    if (!$characters) {
        $selectedSpeaker = $selectedSpeaker !== '' ? $selectedSpeaker : 'Unknown';
        $stageSelected = exchange_script_stage_speaker($selectedSpeaker);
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
    if (!$found && exchange_script_stage_speaker($selectedSpeaker)) {
        $found = true;
    }
    if (!array_filter($characters, fn($character) => strcasecmp((string)$character['name'], 'Stage Directions') === 0)) {
        $html .= '<option value="Stage Directions" ' . (exchange_script_stage_speaker($selectedSpeaker) ? 'selected' : '') . '>Stage Directions</option>';
    }
    if ($selectedSpeaker !== '' && !$found) {
        $html = '<option value="' . h($selectedSpeaker) . '" selected>' . h($selectedSpeaker) . '</option>' . $html;
    }
    return $html;
}

function exchange_script_original_body(string $currentBody, array $alternateRows): string
{
    foreach ($alternateRows as $alternate) {
        if (($alternate['option_type'] ?? '') === 'original') {
            return (string)$alternate['body'];
        }
    }
    return $currentBody;
}

function exchange_script_alternate_rows(array $alternateRows): array
{
    return array_values(array_filter($alternateRows, fn($alternate) => ($alternate['option_type'] ?? '') === 'alternate'));
}

function exchange_script_redirect(int $planId, int $exchangeId): void
{
    $suffix = $planId > 0 ? '?plan_id=' . $planId : '';
    header('Location: exchange-script.php' . $suffix . '#exchange-' . $exchangeId);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string)($_POST['action'] ?? '');
    $exchangeId = (int)($_POST['exchange_id'] ?? 0);
    $planId = (int)($_POST['plan_id'] ?? 0);
    try {
        if ($action !== 'save_exchange_script_dialogue') {
            throw new RuntimeException('Unknown exchange script action.');
        }
        if ($exchangeId <= 0) {
            throw new RuntimeException('Exchange is required.');
        }
        $exchange = Repository::findExchangeById($exchangeId);
        if (!$exchange) {
            throw new RuntimeException('Exchange not found.');
        }
        if ($planId <= 0) {
            $planId = (int)$exchange['plan_id'];
        }
        $versionId = (int)($_POST['version_id'] ?? 0);
        $sourceVersion = $versionId > 0 ? Repository::getExchangeDialogueVersion($versionId) : null;
        if ($sourceVersion && (int)$sourceVersion['exchange_id'] !== $exchangeId) {
            throw new RuntimeException('Exchange dialogue version does not belong to this exchange.');
        }
        $postedLines = $_POST['lines'] ?? [];
        if (!is_array($postedLines)) {
            $postedLines = [];
        }
        $lines = [];
        $order = 1;
        foreach ($postedLines as $postedLine) {
            if (!is_array($postedLine) || !empty($postedLine['delete'])) {
                continue;
            }
            $body = trim((string)($postedLine['body'] ?? ''));
            if ($body === '') {
                continue;
            }
            $lines[] = [
                'order' => $order,
                'line_key' => trim((string)($postedLine['line_key'] ?? '')),
                'speaker' => trim((string)($postedLine['speaker'] ?? 'Unknown')) ?: 'Unknown',
                'line' => $body,
                'locked' => !empty($postedLine['locked']),
                'stage_direction' => $postedLine['stage_direction'] ?? null,
                'beat_label' => $postedLine['beat_label'] ?? null,
                'pressure_shift' => $postedLine['pressure_shift'] ?? null,
                'status_shift' => $postedLine['status_shift'] ?? null,
                'evidence_used' => $postedLine['evidence_used'] ?? null,
                'alternate_original_body' => $postedLine['alternate_original_body'] ?? '',
                'alternates' => isset($postedLine['alternates']) && is_array($postedLine['alternates']) ? $postedLine['alternates'] : [],
            ];
            $order++;
        }
        if (!$lines) {
            throw new RuntimeException('No exchange dialogue lines found.');
        }
        $label = trim((string)($_POST['label'] ?? ''));
        if ($label === '') {
            $label = 'Exchange ' . (string)$exchange['exchange_order'] . ' script edit ' . date('Y-m-d H:i');
        }
        $notes = $sourceVersion
            ? 'Edited in exchange script page from exchange version #' . $versionId . ' (' . $sourceVersion['label'] . ').'
            : 'Created in exchange script page.';
        Repository::saveExchangeDialogue($exchangeId, $label, $lines, 'user', $notes, true);
        $_SESSION['flash_success'] = 'Saved Exchange ' . (string)$exchange['exchange_order'] . ': ' . (string)$exchange['label'] . '.';
    } catch (Throwable $e) {
        $_SESSION['flash_error'] = $e->getMessage();
    }
    exchange_script_redirect($planId, $exchangeId);
}

$scenes = Repository::getAllScenes();
$characters = Repository::getAllCharacters();
$activeSceneId = Repository::getCurrentSceneId();
$activeScene = $activeSceneId ? Repository::findScene($activeSceneId) : ($scenes[0] ?? null);
if ($activeScene && !$activeSceneId) {
    Repository::setCurrentSceneId((int)$activeScene['id']);
    $activeSceneId = (int)$activeScene['id'];
}

$currentPlan = $activeSceneId ? Repository::currentExchangePlan($activeSceneId) : null;
$requestedPlanId = isset($_GET['plan_id']) ? (int)$_GET['plan_id'] : 0;
$viewPlanId = $requestedPlanId > 0 ? $requestedPlanId : ($currentPlan ? (int)$currentPlan['id'] : 0);
$plan = $viewPlanId > 0 ? Repository::exchangePlanWithExchanges($viewPlanId) : null;
if ($plan && $activeSceneId && (int)$plan['scene_id'] !== $activeSceneId) {
    $plan = $currentPlan ? Repository::exchangePlanWithExchanges((int)$currentPlan['id']) : null;
    $viewPlanId = $plan ? (int)$plan['id'] : 0;
}
$activeExchanges = $plan['exchanges'] ?? [];
$exchangeIds = array_map(fn($exchange) => (int)$exchange['id'], $activeExchanges);
$exchangeDialogueMap = $exchangeIds ? Repository::exchangeDialogueMap($exchangeIds) : [];
$lineKeysWereEnsured = false;
foreach ($exchangeDialogueMap as $dialogue) {
    if (!empty($dialogue['version']['id'])) {
        Repository::ensureExchangeDialogueLineKeys((int)$dialogue['version']['id']);
        $lineKeysWereEnsured = true;
    }
}
if ($lineKeysWereEnsured) {
    $exchangeDialogueMap = $exchangeIds ? Repository::exchangeDialogueMap($exchangeIds) : [];
}
$viewingCurrentPlan = $plan && $currentPlan && (int)$plan['id'] === (int)$currentPlan['id'];
$totalLines = 0;
foreach ($exchangeDialogueMap as $dialogue) {
    $totalLines += count($dialogue['lines'] ?? []);
}
$plans = $activeSceneId ? rows(
    'SELECT sep.*, COUNT(se.id) AS exchange_count
     FROM scene_exchange_plans sep
     LEFT JOIN scene_exchanges se ON se.plan_id = sep.id
     WHERE sep.scene_id = ?
     GROUP BY sep.id, sep.scene_id, sep.parent_scene_recipe_id, sep.label, sep.notes, sep.status, sep.is_current, sep.created_by, sep.source_prompt, sep.created_at, sep.updated_at
     ORDER BY sep.is_current DESC, sep.created_at DESC, sep.id DESC',
    [$activeSceneId]
) : [];
$siteName = setting('site_name', 'NBB Dialogue Studio');
$flashError = $_SESSION['flash_error'] ?? '';
$flashSuccess = $_SESSION['flash_success'] ?? '';
unset($_SESSION['flash_error'], $_SESSION['flash_success']);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Exchange Script - <?= h($siteName) ?></title>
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
      <a href="index.php#write">Write</a>
      <a href="help/">Help</a>
      <a href="exchange-script.php">Exchange Script</a>
      <a href="index.php#exchanges">Exchanges</a>
      <a href="index.php#dialogue">Dialogue</a>
      <a href="index.php#history">History</a>
      <a href="index.php#setup">GPT Setup</a>
    </nav>
    <a class="logout" href="logout.php">Log out</a>
  </aside>

  <main class="main exchange-script-main">
    <?php if ($flashError): ?><div class="alert alert-danger"><?= h($flashError) ?></div><?php endif; ?>
    <?php if ($flashSuccess): ?><div class="alert alert-success"><?= h($flashSuccess) ?></div><?php endif; ?>

    <section class="panel exchange-script-header">
      <div>
        <p class="eyebrow">Live exchange script</p>
        <h1><?= h($activeScene['title'] ?? 'No active scene') ?></h1>
        <p><?= h($plan['label'] ?? 'No exchange plan selected') ?></p>
      </div>
      <div class="exchange-stats">
        <span class="badge"><?= $viewingCurrentPlan ? 'Current plan' : 'Archived plan' ?></span>
        <span class="badge muted-badge"><?= count($activeExchanges) ?> exchanges</span>
        <span class="badge muted-badge"><?= $totalLines ?> saved lines</span>
      </div>
    </section>

    <div class="exchange-script-layout">
      <aside class="panel plan-rail">
        <div class="section-header compact">
          <div>
            <p class="eyebrow">Scene plans</p>
            <h2>Exchange Plans</h2>
          </div>
        </div>
        <div class="plan-list">
          <?php foreach ($plans as $planRow): ?>
            <?php $isSelectedPlan = $plan && (int)$planRow['id'] === (int)$plan['id']; ?>
            <a class="plan-link<?= $isSelectedPlan ? ' is-selected' : '' ?>" href="exchange-script.php?plan_id=<?= (int)$planRow['id'] ?>">
              <span class="badge"><?= !empty($planRow['is_current']) ? 'Current' : 'Archived' ?></span>
              <strong><?= h($planRow['label']) ?></strong>
              <small><?= (int)$planRow['exchange_count'] ?> exchanges | <?= h($planRow['created_at']) ?></small>
            </a>
          <?php endforeach; ?>
          <?php if (!$plans): ?>
            <div class="empty-state">No exchange plans saved for this scene yet.</div>
          <?php endif; ?>
        </div>
      </aside>

      <section class="panel exchange-script-workspace">
        <?php if (!$plan): ?>
          <div class="empty-state">No exchange plan selected.</div>
        <?php elseif (!$activeExchanges): ?>
          <div class="empty-state">This exchange plan has no exchanges yet.</div>
        <?php else: ?>
          <div class="section-header">
            <div>
              <p class="eyebrow"><?= $viewingCurrentPlan ? 'Current plan' : 'Archived plan' ?></p>
              <h2><?= h($plan['label']) ?></h2>
              <p><?= h(compact_text($plan['notes'], 420)) ?></p>
            </div>
            <a class="btn subtle" href="index.php#exchanges">Manage plans</a>
          </div>

          <div class="exchange-script-list">
            <?php foreach ($activeExchanges as $exchange): ?>
              <?php
                $exchangeId = (int)$exchange['id'];
                $exchangeDialogue = $exchangeDialogueMap[$exchangeId] ?? [];
                $exchangeLines = $exchangeDialogue['lines'] ?? [];
                $exchangeVersion = $exchangeDialogue['version'] ?? null;
                $lineKeys = array_values(array_filter(array_map(fn($line) => (string)($line['line_key'] ?? ''), $exchangeLines)));
                $lineAlternateMap = $lineKeys ? Repository::exchangeLineAlternates($exchangeId, $lineKeys) : [];
              ?>
              <article class="exchange-script-card" id="exchange-<?= $exchangeId ?>">
                <div class="exchange-item-header">
                  <div>
                    <span class="badge">Exchange <?= (int)$exchange['exchange_order'] ?></span>
                    <h3><?= h($exchange['label']) ?></h3>
                    <p><?= h(compact_text($exchange['summary'] ?: $exchange['local_pressure'], 280)) ?></p>
                  </div>
                  <div class="exchange-stats">
                    <span class="badge muted-badge"><?= $exchange['target_line_count'] !== null ? (int)$exchange['target_line_count'] . ' target' : 'target unset' ?></span>
                    <span class="badge muted-badge"><?= count($exchangeLines) ?> saved lines</span>
                  </div>
                </div>

                <details class="exchange-plan-fields">
                  <summary>Exchange plan fields</summary>
                  <div class="exchange-plan-grid">
                    <p><strong>Local pressure:</strong> <?= h(compact_text($exchange['local_pressure'], 360)) ?></p>
                    <p><strong>Emotional core:</strong> <?= h(compact_text($exchange['emotional_core'], 280)) ?></p>
                    <p><strong>Entry state:</strong> <?= h(compact_text($exchange['entry_state'], 260)) ?></p>
                    <p><strong>Exit state:</strong> <?= h(compact_text($exchange['exit_state'], 260)) ?></p>
                    <p><strong>Required pivot:</strong> <?= h(compact_text($exchange['required_pivot'], 320)) ?></p>
                    <p><strong>Song pressure:</strong> <?= h(compact_text($exchange['song_pressure'], 260)) ?></p>
                  </div>
                </details>

                <form method="post" action="exchange-script.php" class="dialogue-edit-form exchange-script-form">
                  <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                  <input type="hidden" name="action" value="save_exchange_script_dialogue">
                  <input type="hidden" name="plan_id" value="<?= (int)$plan['id'] ?>">
                  <input type="hidden" name="exchange_id" value="<?= $exchangeId ?>">
                  <input type="hidden" name="version_id" value="<?= $exchangeVersion ? (int)$exchangeVersion['id'] : 0 ?>">
                  <div class="exchange-version-row">
                    <p class="muted">Version: <?= $exchangeVersion ? h($exchangeVersion['label']) : 'No exchange dialogue yet' ?></p>
                    <label>New version label<input name="label" placeholder="Exchange <?= (int)$exchange['exchange_order'] ?> edit <?= h(date('Y-m-d H:i')) ?>"></label>
                  </div>
                  <div class="dialogue-editor script-page exchange-script-page" data-dialogue-editor>
                    <?php foreach ($exchangeLines as $lineIndex => $line): ?>
                      <?php
                        $lineKey = (string)($line['line_key'] ?? '');
                        $lineAlternateRows = $lineKey !== '' ? ($lineAlternateMap[$lineKey] ?? []) : [];
                        $originalBody = exchange_script_original_body((string)$line['body'], $lineAlternateRows);
                        $alternateRows = exchange_script_alternate_rows($lineAlternateRows);
                      ?>
                      <div class="script-line<?= exchange_script_stage_speaker((string)$line['speaker']) ? ' is-stage-direction' : '' ?>" data-dialogue-row>
                        <input type="hidden" name="lines[<?= (int)$lineIndex ?>][id]" value="<?= (int)$line['id'] ?>">
                        <input type="hidden" name="lines[<?= (int)$lineIndex ?>][line_key]" value="<?= h($lineKey) ?>" data-line-key-input>
                        <input type="hidden" name="lines[<?= (int)$lineIndex ?>][delete]" value="0" data-delete-input>
                        <input type="hidden" name="lines[<?= (int)$lineIndex ?>][stage_direction]" value="<?= h($line['stage_direction']) ?>">
                        <input type="hidden" name="lines[<?= (int)$lineIndex ?>][beat_label]" value="<?= h($line['beat_label']) ?>">
                        <input type="hidden" name="lines[<?= (int)$lineIndex ?>][pressure_shift]" value="<?= h($line['pressure_shift']) ?>">
                        <input type="hidden" name="lines[<?= (int)$lineIndex ?>][status_shift]" value="<?= h($line['status_shift']) ?>">
                        <input type="hidden" name="lines[<?= (int)$lineIndex ?>][evidence_used]" value="<?= h($line['evidence_used']) ?>">
                        <input type="hidden" name="lines[<?= (int)$lineIndex ?>][alternate_original_body]" value="<?= h($originalBody) ?>" data-line-original-body>
                        <div class="line-alternates-store" data-line-alternates-store>
                          <?php foreach ($alternateRows as $alternateIndex => $alternate): ?>
                            <input type="hidden" name="lines[<?= (int)$lineIndex ?>][alternates][<?= (int)$alternateIndex ?>][id]" value="<?= (int)$alternate['id'] ?>" data-alt-id>
                            <input type="hidden" name="lines[<?= (int)$lineIndex ?>][alternates][<?= (int)$alternateIndex ?>][label]" value="<?= h($alternate['label']) ?>" data-alt-label>
                            <input type="hidden" name="lines[<?= (int)$lineIndex ?>][alternates][<?= (int)$alternateIndex ?>][body]" value="<?= h($alternate['body']) ?>" data-alt-body>
                            <input type="hidden" name="lines[<?= (int)$lineIndex ?>][alternates][<?= (int)$alternateIndex ?>][delete]" value="0" data-alt-delete>
                          <?php endforeach; ?>
                        </div>
                        <div class="script-speaker-cell">
                          <label class="script-speaker-field">
                            <span class="sr-only">Speaker</span>
                            <select class="script-speaker-select" name="lines[<?= (int)$lineIndex ?>][speaker]" aria-label="Speaker">
                              <?= exchange_script_speaker_options($characters, (string)$line['speaker']) ?>
                            </select>
                          </label>
                          <div class="script-line-controls" aria-label="Line actions">
                            <button type="button" class="script-tool line-alt-tool" data-open-line-alternates title="Alternate lines" aria-label="Alternate lines">≋</button>
                            <button type="button" class="script-tool" data-add-dialogue-row="above" title="Add line above" aria-label="Add line above">↑</button>
                            <button type="button" class="script-tool" data-add-dialogue-row="below" title="Add line below" aria-label="Add line below">↓</button>
                            <button type="button" class="script-tool danger" data-delete-dialogue-row title="Delete line" aria-label="Delete line">×</button>
                          </div>
                        </div>
                        <div class="script-text-cell">
                          <label class="script-text-field">
                            <span class="sr-only">Line</span>
                            <textarea class="script-line-text" name="lines[<?= (int)$lineIndex ?>][body]" rows="1" aria-label="Line"><?= h($line['body']) ?></textarea>
                          </label>
                          <label class="script-lock" title="Keep this line locked">
                            <input type="checkbox" name="lines[<?= (int)$lineIndex ?>][locked]" value="1" <?= exchange_script_checked($line['is_locked']) ?>>
                            <span class="sr-only">Locked</span>
                          </label>
                        </div>
                      </div>
                    <?php endforeach; ?>
                    <?php if (!$exchangeLines): ?>
                      <div class="script-line" data-dialogue-row>
                        <input type="hidden" name="lines[0][id]" value="new">
                        <input type="hidden" name="lines[0][line_key]" value="" data-line-key-input>
                        <input type="hidden" name="lines[0][delete]" value="0" data-delete-input>
                        <input type="hidden" name="lines[0][stage_direction]" value="">
                        <input type="hidden" name="lines[0][beat_label]" value="">
                        <input type="hidden" name="lines[0][pressure_shift]" value="">
                        <input type="hidden" name="lines[0][status_shift]" value="">
                        <input type="hidden" name="lines[0][evidence_used]" value="">
                        <input type="hidden" name="lines[0][alternate_original_body]" value="" data-line-original-body>
                        <div class="line-alternates-store" data-line-alternates-store></div>
                        <div class="script-speaker-cell">
                          <label class="script-speaker-field">
                            <span class="sr-only">Speaker</span>
                            <select class="script-speaker-select" name="lines[0][speaker]" aria-label="Speaker">
                              <?= exchange_script_speaker_options($characters) ?>
                            </select>
                          </label>
                          <div class="script-line-controls" aria-label="Line actions">
                            <button type="button" class="script-tool line-alt-tool" data-open-line-alternates title="Alternate lines" aria-label="Alternate lines">≋</button>
                            <button type="button" class="script-tool" data-add-dialogue-row="above" title="Add line above" aria-label="Add line above">↑</button>
                            <button type="button" class="script-tool" data-add-dialogue-row="below" title="Add line below" aria-label="Add line below">↓</button>
                            <button type="button" class="script-tool danger" data-delete-dialogue-row title="Delete line" aria-label="Delete line">×</button>
                          </div>
                        </div>
                        <div class="script-text-cell">
                          <label class="script-text-field">
                            <span class="sr-only">Line</span>
                            <textarea class="script-line-text" name="lines[0][body]" rows="1" aria-label="Line"></textarea>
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
                      <input type="hidden" name="lines[__INDEX__][line_key]" value="" data-line-key-input>
                      <input type="hidden" name="lines[__INDEX__][delete]" value="0" data-delete-input>
                      <input type="hidden" name="lines[__INDEX__][stage_direction]" value="">
                      <input type="hidden" name="lines[__INDEX__][beat_label]" value="">
                      <input type="hidden" name="lines[__INDEX__][pressure_shift]" value="">
                      <input type="hidden" name="lines[__INDEX__][status_shift]" value="">
                      <input type="hidden" name="lines[__INDEX__][evidence_used]" value="">
                      <input type="hidden" name="lines[__INDEX__][alternate_original_body]" value="" data-line-original-body>
                      <div class="line-alternates-store" data-line-alternates-store></div>
                      <div class="script-speaker-cell">
                        <label class="script-speaker-field">
                          <span class="sr-only">Speaker</span>
                          <select class="script-speaker-select" name="lines[__INDEX__][speaker]" aria-label="Speaker">
                            <?= exchange_script_speaker_options($characters) ?>
                          </select>
                        </label>
                        <div class="script-line-controls" aria-label="Line actions">
                          <button type="button" class="script-tool line-alt-tool" data-open-line-alternates title="Alternate lines" aria-label="Alternate lines">≋</button>
                          <button type="button" class="script-tool" data-add-dialogue-row="above" title="Add line above" aria-label="Add line above">↑</button>
                          <button type="button" class="script-tool" data-add-dialogue-row="below" title="Add line below" aria-label="Add line below">↓</button>
                          <button type="button" class="script-tool danger" data-delete-dialogue-row title="Delete line" aria-label="Delete line">×</button>
                        </div>
                      </div>
                      <div class="script-text-cell">
                        <label class="script-text-field">
                          <span class="sr-only">Line</span>
                          <textarea class="script-line-text" name="lines[__INDEX__][body]" rows="1" aria-label="Line"></textarea>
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
                    <button class="btn primary">Save exchange <?= (int)$exchange['exchange_order'] ?></button>
                  </div>
                </form>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>
    </div>
  </main>
</div>
<div class="line-alt-modal" data-line-alt-modal hidden>
  <div class="line-alt-backdrop" data-close-line-alternates></div>
  <section class="line-alt-dialog" role="dialog" aria-modal="true" aria-labelledby="line-alt-title">
    <header class="line-alt-header">
      <div>
        <p class="eyebrow">Dialogue line</p>
        <h2 id="line-alt-title">Alternate Lines</h2>
      </div>
      <button type="button" class="script-tool danger" data-close-line-alternates aria-label="Close alternate lines">×</button>
    </header>
    <div class="line-alt-body">
      <div class="line-alt-original" data-line-alt-original></div>
      <div class="line-alt-list" data-line-alt-list></div>
      <button type="button" class="btn subtle" data-add-line-alternate>Add alternate</button>
    </div>
    <footer class="line-alt-footer">
      <button type="button" class="btn subtle" data-close-line-alternates>Done</button>
    </footer>
  </section>
</div>
<div id="toast" class="toast" role="status" aria-live="polite"></div>
<script src="assets/js/app.js"></script>
</body>
</html>
