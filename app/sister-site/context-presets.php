<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

sister_site_require_admin();

$sceneId = isset($_GET['scene_id']) ? (int)$_GET['scene_id'] : (Repository::getCurrentSceneId() ?? 0);
$templateId = isset($_GET['template_id']) ? (int)$_GET['template_id'] : 0;

sister_site_page_start('Context Presets', 'context-presets');
?>
  <main class="main context-presets-main">
    <section class="panel context-presets-intro">
      <div class="section-header">
        <div>
          <p class="eyebrow">Exchange AI Assist</p>
          <h1>Context Presets</h1>
          <p class="muted">Build a reusable context window around whichever exchange you are editing. The scene and exchange selectors below are previews only; saved presets contain generic Before, Current, and After rules—not record IDs.</p>
        </div>
        <div class="toolbar">
          <a class="btn primary" href="quick-data-editor.php<?= $sceneId > 0 ? '?scene_id=' . $sceneId : '' ?>">Edit this scene's data</a>
          <a class="btn" href="dialogue-writer.php<?= $sceneId > 0 ? '?scene_id=' . $sceneId : '' ?>">Back to Dialogue Writer</a>
        </div>
      </div>
    </section>
    <section class="panel context-presets-panel">
      <div data-context-presets-page></div>
    </section>
  </main>
  <script>
    window.NBB_CONTEXT_PRESETS_PAGE = {
      sceneId: <?= (int)$sceneId ?>,
      templateId: <?= (int)$templateId ?>
    };
  </script>
<?php sister_site_page_end(); ?>
