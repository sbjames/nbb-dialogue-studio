# Sister Site Style Bible

This is the design strategy for `app/sister-site/`. The goal is a mobile-first musical editing app that can be tweaked quickly from one stylesheet instead of many page-specific patches.

## Source-Informed Strategy

The sister site uses modern CSS features in a conservative, Hostinger-safe way:

- Mobile-first responsive design: default styles are the phone layout, and wider layouts are enhancements.
- CSS custom properties: design decisions live as variables so colors, spacing, radii, and shadows can change in one place.
- Cascade layers: CSS is grouped into predictable layers so future changes do not require specificity fights.
- Container-friendly components: components should adapt to their available space where possible, not just the viewport.
- Responsive sizing functions: use `min()`, `max()`, and `clamp()` for widths and spacing when they reduce breakpoint noise.

Research references:

- MDN Responsive web design: https://developer.mozilla.org/en-US/docs/Learn_web_development/Core/CSS_layout/Responsive_Design
- MDN CSS custom properties: https://developer.mozilla.org/en-US/docs/Web/CSS/Guides/Cascading_variables/Using_custom_properties
- MDN Cascade layers: https://developer.mozilla.org/en-US/docs/Learn_web_development/Core/Styling_basics/Cascade_layers
- MDN `@layer`: https://developer.mozilla.org/en-US/docs/Web/CSS/Reference/At-rules/%40layer
- MDN Container queries: https://developer.mozilla.org/en-US/docs/Web/CSS/Guides/Containment/Container_queries
- web.dev `min()`, `max()`, and `clamp()`: https://web.dev/articles/min-max-clamp

## CSS File Rule

Use one CSS file:

```text
app/sister-site/assets/css/sister-site.css
```

Do not add inline `<style>` blocks or page-specific CSS files. If a new page needs styling, first compose the existing reusable classes. If that is not enough, add a reusable component to the single stylesheet.

## Layer Order

The CSS file is organized like this:

```css
@layer reset, tokens, base, layout, components, utilities;
```

- `reset`: box sizing and browser-normalizing rules.
- `tokens`: `:root` variables only.
- `base`: element defaults such as body, links, headings, forms, and code.
- `layout`: app shell, sidebar, main content, grids, and page rhythm.
- `components`: reusable interface pieces such as panels, cards, buttons, badges, forms, modals, tables, toolbars, and alerts.
- `utilities`: tiny single-purpose helpers such as `.stack`, `.cluster`, `.sr-only`, `.full-width`, and `.muted`.

Do not skip layers. Do not place unlayered CSS in this file.

## Tokens First

Use variables for anything likely to change:

- Colors: `--color-bg`, `--color-surface`, `--color-text`, `--color-accent`.
- Spacing: `--space-1` through `--space-8`.
- Radius: `--radius-sm`, `--radius-md`, `--radius-lg`.
- Shadows: `--shadow-soft`, `--shadow-lift`.
- Type: `--font-sans`, `--text-sm`, `--text-base`, `--text-lg`.
- Dimensions: `--sidebar-width`, `--content-max`, `--control-height`.

When the visual direction changes, update tokens first. Component rewrites are the fallback, not the first move.

## Mobile-First Rules

- Base styles must work on a narrow phone.
- Use `@media (min-width: 56rem)` for desktop shell enhancements.
- Use `@media (min-width: 42rem)` only for small layout upgrades such as two-column form grids.
- Keep tap targets at least `44px` high through `--control-height`.
- Avoid fixed widths except for stable shell dimensions and intentional max-widths.
- Avoid hiding essential actions on mobile.
- Use `overflow-wrap: anywhere` where user-entered names or long tokens may appear.

## Component Reuse

Prefer these building blocks:

- `.app-shell`: page wrapper.
- `.sidebar`: navigation.
- `.main`: page content column.
- `.panel`: primary page section.
- `.card`: repeated item.
- `.toolbar`: action row.
- `.stack`: vertical rhythm.
- `.cluster`: wrapping inline group.
- `.form-grid`: responsive form layout.
- `.field`: label/input wrapper.
- `.btn`, `.btn.primary`, `.btn.danger`, `.btn.ghost`: actions.
- `.badge`: status label.
- `.modal`, `.modal-panel`, `.modal-header`, `.modal-body`, `.modal-footer`: reusable modal structure.
- `.table-wrap`, `.data-table`: responsive tables.
- `.alert`, `.alert.danger`, `.alert.success`: messages.

If a page needs a special layout, try composing these first. Add new classes only when a pattern is likely to repeat.

## Naming Rules

- Use plain, reusable names: `.toolbar`, `.field`, `.modal-panel`.
- Avoid page-specific names like `.songs-page-blue-save-box`.
- State classes should read like states: `.is-active`, `.is-open`, `.is-disabled`, `.is-current`.
- Do not use IDs for styling.

## Modals

All modal work should reuse the shared modal classes.

Default structure:

```html
<div class="modal" role="dialog" aria-modal="true" aria-labelledby="modal-title">
  <section class="modal-panel">
    <header class="modal-header">
      <h2 id="modal-title">Edit item</h2>
      <button class="btn ghost" type="button">Close</button>
    </header>
    <div class="modal-body">
      ...
    </div>
    <footer class="modal-footer">
      <button class="btn" type="button">Cancel</button>
      <button class="btn primary" type="submit">Save</button>
    </footer>
  </section>
</div>
```

Only visibility behavior should vary by page. The modal layout and visual styling should not be rewritten.

## Forms

- Use `.field` around labels and controls.
- Use `.form-grid` when fields can become two columns on wider screens.
- Use `.toolbar` or `.cluster` for submit/cancel actions.
- Keep help text in `.help-text`.
- Keep validation and flash messages in `.alert`.

## Typography

Use the fixed rem type scale in variables. Do not scale font sizes with viewport width. The sister site is an editing tool, so predictable dense UI text matters more than dramatic fluid display type.

Use `min()`, `max()`, and `clamp()` for layout widths, spacing, and bounded content measures where useful.

## Change Checklist

Before adding CSS:

1. Can existing classes compose the layout?
2. Can a token change solve it?
3. Is this a reusable component?
4. Does it work on mobile first?
5. Does it avoid changing original app CSS?

Before finishing:

1. Check the page at phone width.
2. Check the page at desktop width.
3. Run `bash scripts/test_all.sh`.
