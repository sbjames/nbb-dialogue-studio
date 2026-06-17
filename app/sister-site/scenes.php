<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

sister_site_require_admin();

$statusOptions = [
    'all' => 'All',
    'active' => 'Active',
    'experimental' => 'Experimental',
    'deprecated' => 'Deprecated',
    'locked' => 'Locked',
];

function sister_scenes_redirect(string $status): void
{
    $query = $status !== 'all' ? '?status=' . urlencode($status) : '';
    header('Location: scenes.php' . $query);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $status = (string)($_POST['status_filter'] ?? 'all');
    if (!isset($statusOptions[$status])) {
        $status = 'all';
    }
    try {
        $action = (string)($_POST['action'] ?? '');
        if ($action !== 'move_sister_scene') {
            throw new RuntimeException('Unknown scene action.');
        }
        $sceneId = (int)($_POST['scene_id'] ?? 0);
        $direction = (string)($_POST['direction'] ?? '');
        if ($sceneId <= 0 || !in_array($direction, ['up', 'down'], true)) {
            throw new RuntimeException('Scene reorder request is incomplete.');
        }
        $movedScene = Repository::moveScene($sceneId, $direction, 'web-ui', 'sister-scenes');
        $_SESSION['flash_success'] = $movedScene
            ? 'Moved "' . (string)($movedScene['title'] ?? 'scene') . '" ' . $direction . '.'
            : 'Scene order updated.';
    } catch (Throwable $e) {
        $_SESSION['flash_error'] = $e->getMessage();
    }
    sister_scenes_redirect($status);
}

$activeSceneId = Repository::getCurrentSceneId();
$statusFilter = (string)($_GET['status'] ?? 'all');
if (!isset($statusOptions[$statusFilter])) {
    $statusFilter = 'all';
}

$scenes = Repository::getAllScenes();
$counts = array_fill_keys(array_keys($statusOptions), 0);
$counts['all'] = count($scenes);
$activeScenes = array_values(array_filter($scenes, fn(array $scene): bool => (string)$scene['status'] === 'active'));
$activeSceneCount = count($activeScenes);
$activeHeadingCount = $statusFilter === 'active' || $statusFilter === 'all' ? $activeSceneCount : 0;
$positionBySceneId = [];
foreach ($scenes as $index => $scene) {
    $status = (string)$scene['status'];
    if (isset($counts[$status])) {
        $counts[$status]++;
    }
    $positionBySceneId[(int)$scene['id']] = $index;
}

$filteredScenes = $statusFilter === 'all'
    ? $scenes
    : array_values(array_filter($scenes, fn(array $scene): bool => (string)$scene['status'] === $statusFilter));

$flashError = $_SESSION['flash_error'] ?? '';
$flashSuccess = $_SESSION['flash_success'] ?? '';
unset($_SESSION['flash_error'], $_SESSION['flash_success']);

sister_site_page_start('Scenes', 'scenes');
?>
  <main class="main script-main">
    <?php if ($flashError): ?><div class="alert danger"><?= h((string)$flashError) ?></div><?php endif; ?>
    <?php if ($flashSuccess): ?><div class="alert success"><?= h((string)$flashSuccess) ?></div><?php endif; ?>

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
      <section class="panel">
        <div class="section-header">
          <div>
            <p class="eyebrow">Scene list</p>
            <h2><?= $activeHeadingCount ?> Active scenes</h2>
          </div>
        </div>

        <details class="scene-filter-panel">
          <summary class="scene-filter-summary" aria-label="Toggle scene filters">Scene status filters</summary>
          <div class="scene-filter-bar">
            <?php foreach ($statusOptions as $statusKey => $label): ?>
              <a class="btn <?= $statusKey === $statusFilter ? 'primary' : '' ?>" href="scenes.php<?= $statusKey !== 'all' ? '?status=' . urlencode($statusKey) : '' ?>">
                <?= h($label) ?> (<?= (int)($counts[$statusKey] ?? 0) ?>)
              </a>
            <?php endforeach; ?>
          </div>
        </details>

        <?php if (!$filteredScenes): ?>
          <div class="empty-state">
            No scenes match the current status filter.
          </div>
        <?php else: ?>
          <div class="scene-card-list">
            <?php foreach ($filteredScenes as $scene): ?>
              <?php
                $sceneId = (int)$scene['id'];
                $position = $positionBySceneId[$sceneId] ?? 0;
                $canMoveUp = $position > 0;
                $canMoveDown = $position < count($scenes) - 1;
              ?>
              <details class="scene-card">
                <summary class="scene-card-summary">
                  <header class="scene-card-header">
                    <div class="scene-card-head-text">
                      <h3><?= h((string)$scene['title']) ?></h3>
                      <div class="scene-meta-row">
                        <span class="badge"><?= h((string)$scene['status']) ?></span>
                        <span class="scene-row-meta">
                          Act <?= h((string)($scene['act_number'] ?? '')) ?> / Scene <?= h((string)($scene['scene_number'] ?? '')) ?>
                        </span>
                      </div>
                    </div>
                    <?php if ($activeSceneId === $sceneId): ?>
                      <span class="badge">Active scene</span>
                    <?php endif; ?>
                  </header>
                  <p class="scene-card-pressure">
                    <?= h(compact_text((string)($scene['pressure'] ?: $scene['summary'] ?: $scene['location']), 150)) ?>
                  </p>
                </summary>
                <div class="scene-card-actions">
                  <div class="scene-tool-row">
                    <span class="scene-order-pill" aria-label="Scene order"><?= $position + 1 ?></span>
                    <form method="post" action="scenes.php<?= $statusFilter !== 'all' ? '?status=' . urlencode($statusFilter) : '' ?>" class="scene-tool-form">
                      <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                      <input type="hidden" name="action" value="move_sister_scene">
                      <input type="hidden" name="status_filter" value="<?= h($statusFilter) ?>">
                      <input type="hidden" name="scene_id" value="<?= $sceneId ?>">
                      <input type="hidden" name="direction" value="up">
                      <button class="btn scene-tool-btn" type="submit" aria-label="Move scene up" title="Move scene up" <?= $canMoveUp ? '' : 'disabled' ?>>
                        <span aria-hidden="true">↑</span>
                        <span class="sr-only">Move scene up</span>
                      </button>
                    </form>
                    <form method="post" action="scenes.php<?= $statusFilter !== 'all' ? '?status=' . urlencode($statusFilter) : '' ?>" class="scene-tool-form">
                      <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                      <input type="hidden" name="action" value="move_sister_scene">
                      <input type="hidden" name="status_filter" value="<?= h($statusFilter) ?>">
                      <input type="hidden" name="scene_id" value="<?= $sceneId ?>">
                      <input type="hidden" name="direction" value="down">
                      <button class="btn scene-tool-btn" type="submit" aria-label="Move scene down" title="Move scene down" <?= $canMoveDown ? '' : 'disabled' ?>>
                        <span aria-hidden="true">↓</span>
                        <span class="sr-only">Move scene down</span>
                      </button>
                    </form>
                    <a class="btn scene-tool-btn" href="scene-setup.php?scene_id=<?= $sceneId ?>" aria-label="Edit scene" title="Edit scene">
                      <span aria-hidden="true">✎</span>
                      <span class="sr-only">Edit scene</span>
                    </a>
                    <a class="btn scene-tool-btn" href="script.php?scene_id=<?= $sceneId ?>" aria-label="Open script" title="Open script">
                      <span aria-hidden="true">≡</span>
                      <span class="sr-only">Open script</span>
                    </a>
                  </div>
                </div>
              </details>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>
    <?php endif; ?>

    <section class="panel hero-panel">
      <div class="toolbar">
        <a class="btn primary" href="scene-setup.php">New Scene</a>
      </div>
    </section>
  </main>
<?php sister_site_page_end(); ?>
