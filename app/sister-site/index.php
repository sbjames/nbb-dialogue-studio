<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

sister_site_require_admin();
Repository::ensureExchangeTables();
Repository::ensureSongTables();

function sister_home_int(?array $row, string $key): int
{
    return (int)($row[$key] ?? 0);
}

function sister_home_percent(int $part, int $total): int
{
    if ($total <= 0) {
        return 0;
    }
    return max(0, min(100, (int)round(($part / $total) * 100)));
}

function sister_home_progress_style(int $percent): string
{
    return '--progress:' . sister_home_percent($percent, 100) . '%';
}

function sister_home_short_date(?string $value): string
{
    if (!$value) {
        return 'Not started';
    }
    $timestamp = strtotime($value);
    return $timestamp ? date('M j, Y', $timestamp) : $value;
}

$dashboardError = '';
$scenes = [];
$songs = [];
$recentWork = [];
$activeScene = null;
$nextAction = [
    'label' => 'Open scenes',
    'href' => 'scenes.php',
    'copy' => 'Review the scene board and pick the next useful cut.',
];

try {
    $scenes = Repository::getAllScenes();
    $songs = Repository::getAllSongs();
    $activeSceneId = Repository::getCurrentSceneId();
    $activeScene = $activeSceneId ? Repository::findScene($activeSceneId) : null;

    $dialogueLineStats = row(
        'SELECT COUNT(*) AS line_count, COALESCE(SUM(dl.is_locked), 0) AS locked_line_count
         FROM dialogue_lines dl
         JOIN dialogue_versions dv ON dv.id = dl.dialogue_version_id
         WHERE dv.is_current = 1'
    ) ?: [];
    $exchangeLineStats = row(
        'SELECT COUNT(*) AS line_count, COALESCE(SUM(edl.is_locked), 0) AS locked_line_count
         FROM exchange_dialogue_lines edl
         JOIN exchange_dialogue_versions edv ON edv.id = edl.exchange_dialogue_version_id
         WHERE edv.is_current = 1'
    ) ?: [];
    $songLineStats = row(
        'SELECT COUNT(*) AS line_count, COALESCE(SUM(sl.is_locked), 0) AS locked_line_count
         FROM song_lines sl
         JOIN song_versions sv ON sv.id = sl.song_version_id
         WHERE sv.is_current = 1'
    ) ?: [];

    $sceneDialogueCount = sister_home_int(row('SELECT COUNT(DISTINCT scene_id) AS count_value FROM dialogue_versions'), 'count_value');
    $sceneExchangeCount = sister_home_int(row('SELECT COUNT(DISTINCT scene_id) AS count_value FROM scene_exchanges WHERE status <> "deprecated"'), 'count_value');
    $exchangeCount = sister_home_int(row('SELECT COUNT(*) AS count_value FROM scene_exchanges WHERE status <> "deprecated"'), 'count_value');
    $songVersionCount = sister_home_int(row('SELECT COUNT(*) AS count_value FROM song_versions'), 'count_value');
    $dialogueVersionCount = sister_home_int(row('SELECT COUNT(*) AS count_value FROM dialogue_versions'), 'count_value');
    $exchangeVersionCount = sister_home_int(row('SELECT COUNT(*) AS count_value FROM exchange_dialogue_versions'), 'count_value');

    $recentWork = rows(
        '(SELECT "Scene dialogue" AS work_type, dv.label, dv.created_at, s.title AS parent_title, CONCAT("script.php?scene_id=", dv.scene_id) AS href
          FROM dialogue_versions dv
          JOIN scenes s ON s.id = dv.scene_id)
         UNION ALL
         (SELECT "Exchange dialogue" AS work_type, edv.label, edv.created_at, s.title AS parent_title, CONCAT("script.php?scene_id=", edv.scene_id, "#exchange-", edv.exchange_id) AS href
          FROM exchange_dialogue_versions edv
          JOIN scenes s ON s.id = edv.scene_id)
         UNION ALL
         (SELECT "Song lyrics" AS work_type, sv.label, sv.created_at, songs.title AS parent_title, CONCAT("songs.php?song_id=", sv.song_id) AS href
          FROM song_versions sv
          JOIN songs ON songs.id = sv.song_id)
         ORDER BY created_at DESC
         LIMIT 6'
    );
} catch (Throwable $exception) {
    $dashboardError = $exception->getMessage();
    $dialogueLineStats = [];
    $exchangeLineStats = [];
    $songLineStats = [];
    $sceneDialogueCount = 0;
    $sceneExchangeCount = 0;
    $exchangeCount = 0;
    $songVersionCount = 0;
    $dialogueVersionCount = 0;
    $exchangeVersionCount = 0;
}

$totalScenes = count($scenes);
$activeScenes = array_values(array_filter($scenes, fn(array $scene): bool => (string)($scene['status'] ?? '') === 'active'));
$activeSceneCount = count($activeScenes);
$songCount = count($songs);
$assignedSongCount = count(array_filter($songs, fn(array $song): bool => (int)($song['assigned_scene_count'] ?? 0) > 0));
$dialogueLineCount = sister_home_int($dialogueLineStats, 'line_count');
$exchangeLineCount = sister_home_int($exchangeLineStats, 'line_count');
$songLineCount = sister_home_int($songLineStats, 'line_count');
$totalLineCount = $dialogueLineCount + $exchangeLineCount + $songLineCount;
$lockedLineCount = sister_home_int($dialogueLineStats, 'locked_line_count')
    + sister_home_int($exchangeLineStats, 'locked_line_count')
    + sister_home_int($songLineStats, 'locked_line_count');
$versionCount = $dialogueVersionCount + $exchangeVersionCount + $songVersionCount;
$latestWorkDate = $recentWork[0]['created_at'] ?? null;

if ($totalScenes === 0) {
    $nextAction = ['label' => 'Create first scene', 'href' => 'scene-setup.php', 'copy' => 'Give the musical one playable place to begin.'];
} elseif ($songCount === 0) {
    $nextAction = ['label' => 'Create first song', 'href' => 'songs.php', 'copy' => 'Name one musical moment and get it into the system.'];
} elseif ($dialogueLineCount + $exchangeLineCount === 0) {
    $nextAction = ['label' => 'Draft scene lines', 'href' => 'script.php' . ($activeScene ? '?scene_id=' . (int)$activeScene['id'] : ''), 'copy' => 'Put dialogue on the page, even if it is rough.'];
} elseif ($songLineCount === 0) {
    $nextAction = ['label' => 'Draft lyrics', 'href' => 'songs.php', 'copy' => 'Add the first lyric version for a song that already exists.'];
} else {
    $nextAction = ['label' => 'Open active scene', 'href' => 'script.php' . ($activeScene ? '?scene_id=' . (int)$activeScene['id'] : ''), 'copy' => 'Make one concrete improvement to the current scene.'];
}

sister_site_page_start('Musical Control Panel', 'home');
?>
  <main class="main control-panel-main">
    <?php if ($dashboardError): ?><div class="alert danger"><?= h($dashboardError) ?></div><?php endif; ?>

    <section class="panel control-hero">
      <div>
        <p class="eyebrow">Motivation control panel</p>
        <h1>Your musical is getting bigger.</h1>
        <p>Track the concrete work already in the system: scenes, songs, dialogue, lyrics, exchange drafts, and locked lines worth protecting.</p>
      </div>
      <div class="next-win">
        <span class="badge">Next small win</span>
        <strong><?= h($nextAction['copy']) ?></strong>
        <a class="btn primary" href="<?= h($nextAction['href']) ?>"><?= h($nextAction['label']) ?></a>
      </div>
    </section>

    <section class="metric-grid" aria-label="Musical progress totals">
      <article class="metric-card metric-card-strong">
        <span class="metric-label">Current lines</span>
        <strong class="metric-value"><?= number_format($totalLineCount) ?></strong>
        <span class="metric-note"><?= number_format($dialogueLineCount + $exchangeLineCount) ?> dialogue · <?= number_format($songLineCount) ?> lyric</span>
      </article>
      <article class="metric-card">
        <span class="metric-label">Scenes</span>
        <strong class="metric-value"><?= number_format($totalScenes) ?></strong>
        <span class="metric-note"><?= number_format($activeSceneCount) ?> active in the board</span>
      </article>
      <article class="metric-card">
        <span class="metric-label">Songs</span>
        <strong class="metric-value"><?= number_format($songCount) ?></strong>
        <span class="metric-note"><?= number_format($assignedSongCount) ?> placed in scenes</span>
      </article>
      <article class="metric-card">
        <span class="metric-label">Saved versions</span>
        <strong class="metric-value"><?= number_format($versionCount) ?></strong>
        <span class="metric-note">Dialogue, exchanges, and lyrics</span>
      </article>
    </section>

    <section class="dashboard-grid">
      <section class="panel progress-panel">
        <div class="section-header compact">
          <div>
            <p class="eyebrow">Progress signals</p>
            <h2>Proof of motion</h2>
          </div>
        </div>
        <div class="progress-list">
          <?php
            $progressRows = [
                ['label' => 'Active scenes', 'part' => $activeSceneCount, 'total' => $totalScenes],
                ['label' => 'Scenes with dialogue', 'part' => $sceneDialogueCount, 'total' => $totalScenes],
                ['label' => 'Scenes with exchanges', 'part' => $sceneExchangeCount, 'total' => $totalScenes],
                ['label' => 'Songs placed in scenes', 'part' => $assignedSongCount, 'total' => $songCount],
                ['label' => 'Current lines locked', 'part' => $lockedLineCount, 'total' => $totalLineCount],
            ];
          ?>
          <?php foreach ($progressRows as $progress): ?>
            <?php $percent = sister_home_percent((int)$progress['part'], (int)$progress['total']); ?>
            <div class="progress-row">
              <div class="progress-row-top">
                <span><?= h($progress['label']) ?></span>
                <strong><?= number_format((int)$progress['part']) ?> / <?= number_format((int)$progress['total']) ?></strong>
              </div>
              <div class="progress-track" aria-hidden="true">
                <span style="<?= h(sister_home_progress_style($percent)) ?>"></span>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </section>

      <section class="panel focus-panel">
        <div>
          <p class="eyebrow">Current focus</p>
          <h2><?= h($activeScene ? (string)$activeScene['title'] : 'No active scene selected') ?></h2>
          <p><?= h($activeScene ? compact_text((string)($activeScene['pressure'] ?: $activeScene['summary'] ?: $activeScene['location']), 220) : 'Choose an active scene so the control panel has a clear target.') ?></p>
        </div>
        <div class="focus-facts">
          <span><strong><?= number_format($exchangeCount) ?></strong> exchanges mapped</span>
          <span><strong><?= number_format($lockedLineCount) ?></strong> locked lines</span>
          <span><strong><?= h(sister_home_short_date((string)($latestWorkDate ?? ''))) ?></strong> latest save</span>
        </div>
        <div class="toolbar">
          <a class="btn primary" href="script.php<?= $activeScene ? '?scene_id=' . (int)$activeScene['id'] : '' ?>">Write scene</a>
          <a class="btn" href="songs.php">Work songs</a>
          <a class="btn" href="scenes.php">Scene board</a>
        </div>
      </section>
    </section>

    <section class="panel">
      <div class="section-header">
        <div>
          <p class="eyebrow">Recent creative output</p>
          <h2>Latest saved work</h2>
          <p>Small wins are easier to trust when the page shows what changed recently.</p>
        </div>
      </div>
      <?php if (!$recentWork): ?>
        <div class="empty-state">No saved dialogue, exchange, or lyric versions yet.</div>
      <?php else: ?>
        <div class="recent-work-list">
          <?php foreach ($recentWork as $item): ?>
            <a class="recent-work-item" href="<?= h((string)$item['href']) ?>">
              <span class="badge"><?= h((string)$item['work_type']) ?></span>
              <strong><?= h((string)$item['parent_title']) ?></strong>
              <span><?= h((string)$item['label']) ?> · <?= h(sister_home_short_date((string)$item['created_at'])) ?></span>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>

    <section class="panel">
      <div class="section-header">
        <div>
          <p class="eyebrow">Useful doors</p>
          <h2>Keep momentum close</h2>
        </div>
      </div>
      <div class="action-grid">
        <a class="action-tile" href="scene-setup.php"><strong>Shape a scene</strong><span>Add pressure, location, characters, or scene order.</span></a>
        <a class="action-tile" href="exchange-setup.php"><strong>Build exchanges</strong><span>Break a scene into playable argument units.</span></a>
        <a class="action-tile" href="song-quick-edit.php"><strong>Quick lyrics</strong><span>Jump straight into lyric text without ceremony.</span></a>
        <a class="action-tile" href="prompt-builder.php"><strong>Prompt builder</strong><span>Package the next writing request with context.</span></a>
      </div>
    </section>
  </main>
<?php sister_site_page_end(); ?>
