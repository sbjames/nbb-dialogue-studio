<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

sister_site_require_admin();

sister_site_page_start('Sister Site Landing', 'home');
?>
  <main class="main">
    <section class="panel hero-panel">
      <div>
        <p class="eyebrow">New workspace</p>
        <h1>Sister Site</h1>
        <p>This area is for building the musical-editing interface as separate PHP pages, while the original Dialogue Studio and GPT Actions stay stable.</p>
      </div>
      <div class="quick-actions">
        <a class="btn primary" href="../index.php#write">Back to original studio</a>
      </div>
    </section>

    <section class="panel">
      <div class="section-header">
        <div>
          <p class="eyebrow">How this sister site grows</p>
          <h2>Create pages, then link them</h2>
          <p>Each important musical element should become a clear PHP page in this folder and appear in the sister-site menu.</p>
        </div>
      </div>
      <div class="grid cards">
        <article class="card">
          <span class="badge">Rule 1</span>
          <h3>One workflow per page</h3>
          <p>Characters, songs, scenes, props, and other musical elements should get direct PHP pages instead of being hidden inside one large interface.</p>
        </article>
        <article class="card">
          <span class="badge">Rule 2</span>
          <h3>Use the same login</h3>
          <p>Pages in this folder use the existing admin session and redirect logged-out users to the original login page.</p>
        </article>
        <article class="card">
          <span class="badge">Rule 3</span>
          <h3>Keep GPT stable</h3>
          <p>Sister-site pages must not change the existing Action endpoints or writing-packet responses.</p>
        </article>
        <article class="card">
          <span class="badge">Rule 4</span>
          <h3>Mobile first</h3>
          <p>Every new page should work well on a phone before it gets wider desktop enhancements.</p>
        </article>
        <article class="card">
          <span class="badge">Rule 5</span>
          <h3>One CSS file</h3>
          <p>Use the sister-site stylesheet, variables, and reusable components so design tweaks happen in one place.</p>
        </article>
      </div>
    </section>

    <section class="panel">
      <p class="eyebrow">Next page request pattern</p>
      <h2>Ask for a new page by naming the element</h2>
      <p>Example: create a sister-site page for editing songs, add it to the menu, use the existing login, and keep the GPT Action contract untouched.</p>
      <ul class="instruction-list">
        <li>New page files belong in <code>app/sister-site/</code>.</li>
        <li>The menu is defined in <code>app/sister-site/includes/bootstrap.php</code>.</li>
        <li>The agent instructions live in <code>app/sister-site/AGENTS.md</code>.</li>
        <li>The style strategy lives in <code>app/sister-site/style_bible.md</code>.</li>
        <li>The only sister-site CSS file is <code>app/sister-site/assets/css/sister-site.css</code>.</li>
      </ul>
    </section>
  </main>
<?php sister_site_page_end(); ?>
