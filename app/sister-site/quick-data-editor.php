<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

sister_site_require_admin();

$sceneId = isset($_GET['scene_id']) ? (int)$_GET['scene_id'] : (Repository::getCurrentSceneId() ?? 0);
$focusedDraftId = isset($_GET['draft_id']) ? (int)$_GET['draft_id'] : 0;

sister_site_page_start('Quick Data Editor', 'quick-data-editor');
?>
  <main class="main quick-data-main">
    <section class="panel quick-data-intro">
      <div class="section-header">
        <div>
          <p class="eyebrow">Live story data</p>
          <h1>Quick Data Editor</h1>
          <p class="muted">Open any branch, see the current stored value, and edit one field without leaving the tree. Every save checks that the value has not changed in another tab.</p>
        </div>
        <div class="toolbar">
          <a class="btn" href="context-presets.php<?= $sceneId > 0 ? '?scene_id=' . $sceneId : '' ?>">Context Presets</a>
          <a class="btn" href="dialogue-writer.php<?= $sceneId > 0 ? '?scene_id=' . $sceneId : '' ?>">Dialogue Writer</a>
        </div>
      </div>
    </section>
    <section class="panel quick-data-panel">
      <div data-quick-data-editor></div>
    </section>
  </main>
  <script>
    window.NBB_QUICK_DATA_EDITOR = {
      sceneId: <?= (int)$sceneId ?>,
      focusedDraftId: <?= (int)$focusedDraftId ?>,
      endpoint: 'quick-data-editor-api.php',
      csrfToken: <?= json_encode(csrf_token(), JSON_UNESCAPED_SLASHES) ?>
    };
  </script>
<?php sister_site_page_end(); ?>
