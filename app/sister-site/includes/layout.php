<?php
declare(strict_types=1);

function sister_site_sidebar(string $activeKey): void
{
    $siteName = setting('site_name', 'NBB Dialogue Studio');
    ?>
    <aside class="sidebar">
      <div class="brand">
        <span class="brand-mark">NBB</span>
        <div>
          <strong><?= h($siteName) ?></strong>
          <small>Sister site builder</small>
        </div>
      </div>
      <nav>
        <?php foreach (sister_site_pages() as $page): ?>
          <a href="<?= h($page['href']) ?>" class="<?= $page['key'] === $activeKey ? 'is-active' : '' ?>"><?= h($page['label']) ?></a>
        <?php endforeach; ?>
        <a href="../index.php#write">Original Studio</a>
      </nav>
      <a class="logout" href="../logout.php">Log out</a>
    </aside>
    <?php
}

function sister_site_page_start(string $pageTitle, string $activeKey = 'home'): void
{
    ?>
    <!doctype html>
    <html lang="en">
    <head>
      <meta charset="utf-8">
      <meta name="viewport" content="width=device-width, initial-scale=1">
      <title><?= h(sister_site_document_title($pageTitle)) ?></title>
      <link rel="stylesheet" href="assets/css/sister-site.css">
    </head>
    <body>
    <div class="app-shell">
      <?php sister_site_sidebar($activeKey); ?>
    <?php
}

function sister_site_page_end(): void
{
    ?>
    </div>
    </body>
    </html>
    <?php
}
