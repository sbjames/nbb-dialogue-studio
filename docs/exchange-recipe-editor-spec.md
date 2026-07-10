# Exchange Recipe Editor — Handoff Spec

## Goal
Create a dedicated sister-site page for managing exchange recipes (and recipe templates) with add/edit/delete, duplicate, search, and full AI Assist tooling, while keeping existing GPT Action packet contracts unchanged.

## Spec check
- Correct direction: the feature belongs in the sister site and should not change GPT packet endpoints.
- Existing support already present: repository-level template persistence already exists through `Repository::saveExchangeRecipeTemplate`, so the main gap is UI plus duplicate/delete/search helpers rather than brand-new template storage.
- Missing from the first draft: the live table contract also includes `scene_modes_json` and `comedy_engine_json` for both saved recipes and exchange recipe templates, so the editor should expose those fields too.

## Handoff Packet
- Scope: sister-site only (`app/sister-site/*`), no core GPT endpoint behavior changes.
- Constraint: Preserve unchanged reads from `/api/get-current-writing-packet.php` and `/api/get-writing-packet.php`.
- Constraint: Mobile-first UI pattern from `app/sister-site/AGENTS.md` and `app/sister-site/style_bible.md`.
- Deployment: use PDO prepared statements for all DB writes/reads already used in this project.

## Relevant Tree (small)
```
app/sister-site
├─ exchange_recipe.php
├─ exchange_actions? (includes)
│  └─ includes/exchange-actions.php
├─ includes/bootstrap.php
├─ includes/layout.php
├─ assets/js/sister-site.js
└─ assets/css/sister-site.css
app/src/Repository.php
app/api/save-exchange-recipes.php
app/api/get-exchange-writing-packet.php
tests/gpt-v2
├─ sister_exchange_recipe_ui_test.php
└─ exchange_recipe_ui_test.php
```

## What should change
1. Add a new page for exchange-recipe management: `app/sister-site/exchange-recipe-editor.php`.
2. Register menu/nav key in `app/sister-site/includes/bootstrap.php` and add a clear page identity (`exchange-recipe-editor`).
3. Keep `exchange_recipe.php` as a focused per-exchange starter, or redirect it to the new editor.
4. Add missing CRUD actions for saved recipes:
   - Add/edit (already exists in script page flow)
   - Delete (currently absent in exchange recipe list)
   - Duplicate (copy-to-new-record)
   - Set-current (already exists; keep unchanged semantics)
5. Add template management UX (list/search/edit/save, optional clone) so recipe templates are directly usable as generation input.
6. Add recipe search and filtering controls:
   - query by title/label/use_for/beat text
   - optional filters by status/category/scene exchange context.
7. Add recipe stack/editing helpers for exchange-specific generation fields:
   - if including a dedicated “adapted plan / generation instructions” text box per recipe, decide if it maps to an existing field or requires a new field in persistence.
8. Wire the new forms with `data-exchange-recipe-form` and `data-recipe-field` so existing sister-site AI tooling is available on each recipe form field.

## Functional requirements (non-negotiable)
- Must support creating and editing recipe fields already used by generation:
  - relationship_to_scene_recipe
  - label
  - category
  - ui_prefix, tone_intensity
  - scene_modes_json
  - use_for
  - beats
  - required_pivot
  - comedy_engine_json
  - tailored_beats
  - pressure_path
  - risk_notes
  - default_a_act, default_b_response
- Must support template-driven creation and template autofill.
- Must support duplication with immediate editability and clear copy naming.
- Must preserve the focused-exchange workflow used by script pages (selected scene/exchange context).
- Must retain safe write behavior: POST + CSRF + redirect + flash + confirmation for destructive delete.

## Suggested function map (known + likely)
- Existing functions already in use:
  - `sister_exchange_set_current_recipe` (`app/sister-site/includes/exchange-actions.php`)
  - `sister_exchange_recipe_selected` / `sister_exchange_recipe_checked` / `sister_exchange_recipe_json_lines_text` (`app/sister-site/exchange_recipe.php`)
  - `Repository::saveExchangeRecipe`
  - `Repository::updateExchangeRecipe`
  - `Repository::setCurrentExchangeRecipe`
  - `Repository::exchangeRecipeListMap`
  - `Repository::exchangeRecipeForExchange`
  - `Repository::findExchangeRecipeTemplateBySlugOrId`
  - `Repository::saveExchangeRecipeTemplate`
  - `Repository::exchangeRecipePacket`
  - `Repository::exchangeRecipeTemplatePacket`
  - `Repository::buildExchangeWritingPacket`
  - AI setup helpers in `app/sister-site/assets/js/sister-site.js` (`setupSisterAiAssistFields`, `setupSisterAiAssistBatches`)
- Likely new helper methods to add:
  - `Repository::deleteExchangeRecipe(int $recipeId, string $createdBy = 'web-ui')`
  - `Repository::duplicateExchangeRecipe(int $recipeId, int $exchangeId, string $createdBy = 'web-ui')`
  - optional `Repository::searchExchangeRecipes(string $query, array $filters = [])`
  - optional `Repository::searchExchangeRecipeTemplates(string $query, array $filters = [])`

## Files that most likely change
1. `app/sister-site/exchange-recipe-editor.php` (new, primary UI + handlers).
2. `app/sister-site/includes/bootstrap.php` (menu key + route label).
3. `app/sister-site/assets/js/sister-site.js` (if recipe stack/list interactions need richer dynamic behavior).
4. `app/src/Repository.php` (delete/duplicate/search support + any packet-safe additions).
5. `app/api/save-exchange-recipes.php` if new form post shape is used outside page context.
6. `tests/gpt-v2/sister_exchange_recipe_ui_test.php` and possibly `tests/gpt-v2/exchange_recipe_ui_test.php`.

## Files to avoid unless explicitly needed
- Do not touch `app/api/get-writing-packet.php` and `app/api/get-current-writing-packet.php`.
- Do not change unrelated GPT endpoints, OpenAPI, or Core App pages (`app/index.php`, main app forms).
- Do not modify `app/sql/schema.sql` unless new persistence is explicitly approved.

## Pitfalls to avoid
- Breaking GPT packet fields: keep existing packet keys from `buildExchangeWritingPacket` stable.
- JSON payload confusion: keep JSON string storage rules consistent with existing `jsonField()` / `jsonOrText()` behavior.
- Current-recipe flags: when duplicating, default should not silently replace current unless explicitly requested.
- Safety on delete: add two-step confirmation and revision log path similar to exchange delete flow.
- Mobile usability: ensure controls remain touch-friendly (`--control-height`, stacked layout behavior).
- Template slug collisions: reuse existing `saveExchangeRecipeTemplate` pattern (slugify + unique behavior) instead of ad-hoc slug logic.

## Acceptance checkpoints
- A user can find a recipe/template by typing a search term in one place.
- A user can duplicate a recipe and open it immediately for edit.
- A user can add, edit, delete, and set current for per-exchange saved recipes.
- A user can open AI Assist and prompt-template controls from recipe fields (same behavior style as other sister-site pages).
- The same exchange recipe packet still appears in writing output via existing `get-exchange-writing-packet.php` flow.
