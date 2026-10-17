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
    \App\AiAssist\Database::ensureSchema();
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
    <div class="ai-assist-modal" data-ai-assist-modal hidden role="dialog" aria-modal="true" aria-labelledby="ai-assist-title">
      <section class="ai-assist-dialog">
        <header class="ai-assist-header">
          <div>
            <p class="eyebrow">AI Field Assist</p>
            <h2 id="ai-assist-title" data-ai-assist-field-title>Field</h2>
          </div>
          <button type="button" class="btn ghost ai-assist-close" data-ai-assist-close aria-label="Close AI Assist">Close</button>
        </header>
        <div class="ai-assist-status" data-ai-assist-status></div>
        <div class="ai-assist-toolbar" aria-label="AI Assist tools">
          <button type="button" class="btn" data-ai-assist-open-prompt-editor data-testid="ai-assist-open-prompt-editor">Prompt templates</button>
          <details class="ai-assist-tool-panel">
            <summary class="btn">Substitution strings</summary>
            <div class="ai-assist-tool-body">
              <p class="muted">Use these placeholders in the system, user, and output-contract templates.</p>
              <div data-ai-assist-placeholders class="history-list compact-history"></div>
            </div>
          </details>
          <details class="ai-assist-tool-panel">
            <summary class="btn">Compiled request</summary>
            <div class="ai-assist-tool-body">
              <p class="muted" data-ai-assist-budget></p>
              <pre data-ai-assist-compiled data-testid="ai-assist-compiled"></pre>
            </div>
          </details>
        </div>
        <div class="ai-assist-prompt-editor" data-ai-assist-prompt-editor hidden role="dialog" aria-modal="true" aria-labelledby="ai-assist-prompt-editor-title">
          <section class="ai-assist-editor-panel">
            <header class="ai-assist-header">
              <div>
                <p class="eyebrow">Prompt Templates</p>
                <h3 id="ai-assist-prompt-editor-title">Template editor</h3>
              </div>
              <button type="button" class="btn ghost ai-assist-close" data-ai-assist-close-prompt-editor aria-label="Close prompt template editor">Close</button>
            </header>
            <div class="ai-assist-status" data-ai-assist-prompt-editor-status></div>
            <div class="ai-assist-editor-grid">
              <section class="ai-assist-editor-sidebar">
                <label class="field">Prompt
                  <select data-ai-assist-editor-prompt data-testid="ai-assist-editor-prompt"></select>
                </label>
                <label class="field">Active version
                  <select data-ai-assist-editor-version data-testid="ai-assist-editor-version"></select>
                </label>
                <div class="dialogue-actions">
                  <button type="button" class="btn primary" data-ai-assist-editor-use-version>Use selected version</button>
                  <button type="button" class="btn" data-ai-assist-editor-set-default>Make field default</button>
                </div>
                <div class="dialogue-actions">
                  <button type="button" class="btn" data-ai-assist-editor-new-prompt>New prompt</button>
                  <button type="button" class="btn danger" data-ai-assist-editor-delete-prompt>Delete prompt</button>
                  <button type="button" class="btn danger" data-ai-assist-editor-delete-version>Delete version</button>
                </div>
              </section>
              <section class="ai-assist-editor-main">
                <div class="form-grid">
                  <label class="field">Prompt name
                    <input data-ai-assist-editor-name data-testid="ai-assist-editor-name">
                  </label>
                  <label class="field">Output mode
                    <input data-ai-assist-editor-output-mode data-testid="ai-assist-editor-output-mode">
                  </label>
                </div>
                <label class="field">Description
                  <textarea rows="2" data-ai-assist-editor-description></textarea>
                </label>
                <div class="form-grid">
                  <label class="field">System template<textarea rows="10" data-ai-assist-system-template data-testid="ai-assist-system-template"></textarea></label>
                  <label class="field">User template<textarea rows="10" data-ai-assist-user-template data-testid="ai-assist-user-template"></textarea></label>
                </div>
                <label class="field">Output contract<textarea rows="4" data-ai-assist-output-contract data-testid="ai-assist-output-contract"></textarea></label>
                <section class="ai-assist-prompt-context" data-ai-assist-prompt-context>
                  <div>
                    <strong>Prompt context</strong>
                    <p class="muted" data-ai-assist-prompt-context-summary>No context tree is attached to this prompt version.</p>
                  </div>
                  <div class="dialogue-actions">
                    <button type="button" class="btn" data-ai-assist-open-prompt-context>Edit context tree</button>
                    <button type="button" class="btn danger" data-ai-assist-clear-prompt-context>Detach</button>
                  </div>
                </section>
                <label class="field">Change note<input data-ai-assist-change-note data-testid="ai-assist-change-note" placeholder="What changed in this version?"></label>
                <div class="dialogue-actions">
                  <button type="button" class="btn" data-ai-assist-reset-prompt-template>Reset prompt to default</button>
                  <button type="button" class="btn" data-ai-assist-editor-save-settings>Save prompt settings</button>
                  <button type="button" class="btn primary" data-ai-assist-save-version data-testid="ai-assist-save-version">Save as new version</button>
                </div>
              </section>
            </div>
            <div class="ai-assist-prompt-context-editor" data-ai-assist-prompt-context-editor hidden role="dialog" aria-modal="true" aria-labelledby="ai-assist-prompt-context-title">
              <section class="ai-assist-prompt-context-panel">
                <header class="ai-assist-header">
                  <div>
                    <p class="eyebrow">Prompt Context</p>
                    <h3 id="ai-assist-prompt-context-title">Choose what this prompt sees</h3>
                  </div>
                  <button type="button" class="btn ghost ai-assist-close" data-ai-assist-close-prompt-context>Close</button>
                </header>
                <p class="muted">Build or select a reusable tree. “Attach to prompt” stages it for the next immutable prompt version.</p>
                <div data-ai-assist-prompt-context-builder></div>
              </section>
            </div>
          </section>
        </div>
        <div class="ai-assist-grid">
          <section class="ai-assist-section">
            <h3>Quick</h3>
            <label class="field">Prompt
              <select data-ai-assist-prompt data-testid="ai-assist-prompt"></select>
            </label>
            <label class="field">Version
              <select data-ai-assist-version data-testid="ai-assist-version"></select>
            </label>
            <label class="field">Goal / What should change?
              <textarea rows="3" data-ai-assist-goal data-testid="ai-assist-goal" placeholder="Keep the meaning but make it more playable and concise."></textarea>
            </label>
            <label class="field">Context preset
              <select data-ai-assist-preset data-testid="ai-assist-preset"></select>
            </label>
            <div class="field">
              <span>Context variables</span>
              <div data-ai-assist-context-variables class="ai-assist-checklist compact"></div>
            </div>
            <label class="field">Provider
              <select data-ai-assist-provider data-testid="ai-assist-provider"></select>
            </label>
            <label class="field">Model
              <select data-ai-assist-model data-testid="ai-assist-model"></select>
            </label>
            <div class="field">
              <span>Instructions</span>
              <div data-ai-assist-instructions class="ai-assist-checklist compact"></div>
            </div>
            <label class="field">Ad hoc instruction<textarea rows="3" data-ai-assist-ad-hoc></textarea></label>
            <div class="dialogue-actions">
              <button type="button" class="btn" data-ai-assist-preview data-testid="ai-assist-preview">Preview request</button>
              <button type="button" class="btn primary" data-ai-assist-generate data-testid="ai-assist-generate">Generate</button>
              <button type="button" class="btn" data-ai-assist-test-provider>Test provider</button>
            </div>
          </section>
          <section class="ai-assist-section">
            <h3>Context</h3>
            <div class="ai-assist-context-list" data-ai-assist-context data-testid="ai-assist-context"></div>
          </section>
          <section class="ai-assist-section wide">
            <h3>Result and history</h3>
            <div data-ai-assist-results data-testid="ai-assist-results"></div>
            <div data-ai-assist-history class="history-list compact-history"></div>
          </section>
        </div>
      </section>
    </div>
    <script>
      window.NBB_AI_ASSIST = {
        csrfToken: <?= json_encode(csrf_token(), JSON_UNESCAPED_SLASHES) ?>,
        endpoints: {
          bootstrap: '../api/ai-assist/bootstrap.php',
          compile: '../api/ai-assist/compile.php',
          generate: '../api/ai-assist/generate.php',
          startLocalRun: '../api/ai-assist/start-local-run.php',
          completeLocalRun: '../api/ai-assist/complete-local-run.php',
          recordDecision: '../api/ai-assist/record-decision.php',
          savePromptVersion: '../api/ai-assist/save-prompt-version.php',
          managePrompt: '../api/ai-assist/manage-prompt.php',
          testProvider: '../api/ai-assist/test-provider.php',
          cluster: '../api/ai-assist/cluster.php',
          contextTemplates: '../api/ai-assist/context-templates.php'
        }
      };
    </script>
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
    <script src="<?= h(sister_site_asset_url('../assets/js/app.js')) ?>"></script>
    <script src="<?= h(sister_site_asset_url('assets/js/context-presets.js')) ?>"></script>
    <script src="<?= h(sister_site_asset_url('assets/js/quick-data-editor.js')) ?>"></script>
    <script src="<?= h(sister_site_asset_url('assets/js/sister-site.js')) ?>"></script>
    </body>
    </html>
    <?php
}
