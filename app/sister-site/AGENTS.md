# Sister Site Build Instructions

**Scope:** This file supplements root [`AGENTS.md`](../../AGENTS.md) and [`CODE_MAP.md`](../../CODE_MAP.md). It does **not** replace them.

**Before searching code:** Read `CODE_MAP.md` section **4. Sister Site** first. Open only the files listed there unless the user asks for a cross-cutting change.

These instructions apply only to work inside `app/sister-site/`.

## Purpose

This is the sister site for building the musical-editing interface. The original NBB Dialogue Studio remains the stable source for the Custom GPT and should stay untouched unless the user explicitly asks for a cross-link or shared fix.

The sister site should make it easy to add and edit musical elements through clear PHP pages and a simple menu.

## Mobile-First Interface Rule

Build the sister site as a mobile-first app first, then a desktop app.

- Default CSS must target small screens and touch use.
- Use `@media (min-width: ...)` only to enhance tablet and desktop layouts.
- Keep controls large enough for touch, with clear spacing and readable labels.
- Do not create desktop-only workflows.
- Every new page should be usable on a phone before it is polished for wide screens.

## Page Creation Rule

Prefer creating a real PHP page for each meaningful workflow.

Good examples:

- `characters.php` for character editing.
- `songs.php` for songs and musical numbers.
- `scene-board.php` for scene structure.
- `props.php` for important objects or evidence.

Avoid hiding major workflows behind one-page tab systems, heavy JavaScript panels, or clever dynamic display tricks. A user should be able to open a direct URL for the thing they want.

When adding a page:

1. Create a new PHP file in `app/sister-site/`.
2. Include `includes/bootstrap.php` and `includes/layout.php`.
3. Call `sister_site_require_admin()` so the existing login session protects it.
4. Add the page to `sister_site_pages()` in `includes/bootstrap.php`.
5. Use POST plus `csrf_token()` for any save action.
6. Redirect after successful POST so refresh does not repeat the save.

## Sister-Site Style System

Use `app/sister-site/assets/css/sister-site.css` as the single CSS file for the sister site.

- Do not add page-level `<style>` blocks.
- Do not add one-off CSS files for individual pages.
- Start by reusing existing classes such as `.app-shell`, `.sidebar`, `.main`, `.panel`, `.card`, `.btn`, `.field`, `.form-grid`, `.modal`, `.toolbar`, `.stack`, and `.cluster`.
- Add a reusable component class only when it will help more than one page or one repeated pattern.
- Put colors, spacing, radius, shadows, type sizes, z-indexes, and common dimensions in `:root` variables.
- Change visual direction through variables first, component rules second, and utilities last.
- Prefer container-friendly components over page-specific breakpoints.
- Keep selectors shallow. Avoid styling by page ID unless there is no reusable alternative.
- See `app/sister-site/style_bible.md` before adding or changing CSS.

## Auth And Navigation

- Use the existing login page at `../login.php`.
- Use the existing logout page at `../logout.php`.
- Do not create a second login system.
- Add new sister-site pages to the sister-site menu.
- Keep a link back to `../index.php`.

## Data And Safety

- PHP + MySQL only.
- No Composer packages.
- No Node build step.
- No framework.
- Use PDO prepared statements for every SQL query.
- Do not expose raw SQL in any browser or GPT endpoint.
- Keep saves additive unless the user has confirmed a destructive action.
- If schema changes are needed, keep `app/sql/schema.sql` Hostinger-safe.

## GPT Action Contract

Do not change existing `/api/` endpoints, operation IDs, auth behavior, accepted request fields, response meaning, or writing-packet shape while working on the sister site.

The Custom GPT must continue to read the live writing packet through:

- `GET /api/get-current-writing-packet.php`
- `GET /api/get-writing-packet.php`

## Page Skeleton

```php
<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';
sister_site_require_admin();

sister_site_page_start('Page Title', 'page-key');
?>
  <main class="main">
    <section class="panel">
        <p class="eyebrow">Musical element</p>
        <h1>Page Title</h1>
        <p>Build the actual editing interface here.</p>
        <div class="toolbar">
          <a class="btn primary" href="#">Primary action</a>
          <a class="btn" href="#">Secondary action</a>
        </div>
      </section>
  </main>
<?php sister_site_page_end(); ?>
```

## Browser/UI Verification

For browser/UI verification, prefer Playwright over manual in-browser testing unless the task specifically requires visual judgment, exploratory interaction, or a hard-to-script UI.

Keep test output minimal: report only failing assertions, console errors, relevant screenshot/trace paths, and the proposed fix. Do not paste full DOM dumps, full traces, or long logs unless explicitly requested.

## Completion Check

Before considering coding work complete, run:

```bash
bash scripts/test_all.sh
```
