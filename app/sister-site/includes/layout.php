<?php
declare(strict_types=1);

function sister_site_sidebar(string $activeKey): void
{
    $siteName = setting('site_name', 'NBB Dialogue Studio');
    ?>
    <aside class="sidebar" id="sister-site-sidebar" aria-label="Site navigation">
      <div class="brand">
        <span class="brand-mark">NBB</span>
        <div class="sidebar-text">
          <strong class="brand-title"><?= h($siteName) ?></strong>
          <small>Sister site builder</small>
        </div>
      </div>
      <nav>
        <?php foreach (sister_site_pages() as $page): ?>
          <a href="<?= h($page['href']) ?>" class="<?= $page['key'] === $activeKey ? 'is-active' : '' ?>"><span class="sidebar-label"><?= h($page['label']) ?></span></a>
        <?php endforeach; ?>
        <a href="../index.php#write"><span class="sidebar-label">Original Studio</span></a>
      </nav>
      <a class="logout" href="../logout.php"><span class="sidebar-label">Log out</span></a>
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
      <link rel="stylesheet" href="<?= h(sister_site_asset_url('assets/css/sister-site.css')) ?>">
    </head>
    <body>
    <button class="sidebar-toggle" id="sister-sidebar-toggle" type="button" aria-controls="sister-site-sidebar" aria-expanded="false" aria-label="Open navigation">
      ☰
      <span class="sr-only">Open navigation</span>
    </button>
    <div class="sidebar-scrim" id="sister-sidebar-scrim" hidden></div>
    <div class="app-shell" id="sister-app-shell">
      <?php sister_site_sidebar($activeKey); ?>
    <?php
}

function sister_site_page_end(): void
{
    ?>
    </div>
    <script>
      (function () {
        const shell = document.getElementById('sister-app-shell');
        const toggle = document.getElementById('sister-sidebar-toggle');
        const sidebar = document.getElementById('sister-site-sidebar');
        const scrim = document.getElementById('sister-sidebar-scrim');

        if (!shell || !toggle || !sidebar || !scrim) {
          return;
        }

      const mobileQuery = window.matchMedia('(max-width: 55.999rem)');
      const isMobile = () => mobileQuery.matches;

        const setMobileState = (open) => {
          shell.classList.toggle('is-sidebar-open', open);
          const mobileLabel = open ? 'Close navigation' : 'Open navigation';
          toggle.setAttribute('aria-expanded', String(open));
          toggle.setAttribute('aria-label', mobileLabel);

          const srLabel = toggle.querySelector('.sr-only');
          if (srLabel) {
            srLabel.textContent = mobileLabel;
          }

          sidebar.setAttribute('aria-hidden', String(!open));
          scrim.hidden = !open;
        };

        const setDesktopState = (collapsed) => {
          shell.classList.remove('is-sidebar-open');
          shell.classList.toggle('is-sidebar-collapsed', collapsed);
          const desktopLabel = collapsed ? 'Expand navigation' : 'Collapse navigation';
          toggle.setAttribute('aria-expanded', String(!collapsed));
          toggle.setAttribute('aria-label', desktopLabel);

          const srLabel = toggle.querySelector('.sr-only');
          if (srLabel) {
            srLabel.textContent = desktopLabel;
          }

          sidebar.removeAttribute('aria-hidden');
          scrim.hidden = true;
        };

        const syncSidebarState = () => {
          if (isMobile()) {
            shell.classList.remove('is-sidebar-collapsed');
            setMobileState(shell.classList.contains('is-sidebar-open'));
          } else {
            setDesktopState(shell.classList.contains('is-sidebar-collapsed'));
          }
        };

        const closeMobileSidebar = () => {
          if (!isMobile()) {
            return;
          }

          shell.classList.remove('is-sidebar-open');
          syncSidebarState();
        };

        toggle.addEventListener('click', function () {
          if (isMobile()) {
            const open = !shell.classList.contains('is-sidebar-open');
            shell.classList.toggle('is-sidebar-open', open);
          } else {
            const collapsed = !shell.classList.contains('is-sidebar-collapsed');
            shell.classList.remove('is-sidebar-open');
            shell.classList.toggle('is-sidebar-collapsed', collapsed);
          }

          syncSidebarState();
        });

        scrim.addEventListener('click', closeMobileSidebar);

        sidebar.addEventListener('click', function (event) {
          if (!isMobile()) {
            return;
          }

          if (event.target.closest('a[href]')) {
            closeMobileSidebar();
          }
        });

        document.addEventListener('keydown', function (event) {
          if (event.key === 'Escape') {
            closeMobileSidebar();
          }
        });

        mobileQuery.addEventListener('change', function () {
          shell.classList.remove('is-sidebar-open');
          syncSidebarState();
        });

        syncSidebarState();
      })();
    </script>
    <script src="<?= h(sister_site_asset_url('assets/js/sister-site.js')) ?>"></script>
    </body>
    </html>
    <?php
}
