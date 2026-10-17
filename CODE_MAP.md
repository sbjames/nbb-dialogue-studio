# Code Map — Read This Before Searching

**Mandatory first step for Codex, Cursor, and any coding agent.**

Before `grep`, `glob`, `semantic search`, or opening source files, read this map and pick **one** task area below. Open only the files listed for that area unless the user explicitly asks for a cross-cutting change.

Goal: avoid token bloat from exploring unrelated folders.

---

## Two `AGENTS.md` files (not duplicates)

| File | When it applies |
|---|---|
| [`AGENTS.md`](AGENTS.md) | **Always.** Global constraints, GPT Action invariant, completion check. |
| [`app/sister-site/AGENTS.md`](app/sister-site/AGENTS.md) | **Only** when the task is sister-site UI work under `app/sister-site/`. Supplements root `AGENTS.md`; does not replace it. |

If the task is not sister-site work, read root `AGENTS.md` only. Do not load sister-site rules.

---

## Quick router

| If the user is working on… | Go to section |
|---|---|
| Legacy Custom GPT Actions, writing packets, recipe saves | [1. Legacy GPT Actions](#1-legacy-gpt-actions) |
| GPT v2 runtime (`/api/gpt-v2/`, `ai_*` tables) | [2. GPT v2 Runtime](#2-gpt-v2-runtime) |
| Main control-panel UI (`app/index.php`, scenes, dialogue, locks) | [3. Main App UI](#3-main-app-ui) |
| Sister-site musical editor pages | [4. Sister Site](#4-sister-site) |
| Scene exchanges, exchange recipes, exchange dialogue | [5. Exchange Feature](#5-exchange-feature) |
| Database schema or Repository queries | [6. Database Layer](#6-database-layer) |
| Deploy, local dev, scripts, repository cleanup | [7. Deploy And Scripts](#7-deploy-and-scripts) |
| Cloudflare Worker GPT proxy | [8. Cloudflare Worker](#8-cloudflare-worker) |
| Custom GPT setup docs only (no PHP changes) | [9. GPT Docs Only](#9-gpt-docs-only) |
| Tests or CI checks | [10. Tests](#10-tests) |
| Internal AI Field Assist, prompt templates, app-side providers | [11. AI Field Assist](#11-ai-field-assist) |
| AI Cluster Assist, Exchange Assist, Row Assist | [12. AI Cluster Assist](#12-ai-cluster-assist) |

When unsure, ask one clarifying question instead of scanning the whole repo.

---

## Global ignore (unless user explicitly asks)

Do **not** open, search, or edit these by default:

| Path | Why |
|---|---|
| `.local-dev/` | Generated local MySQL dumps and runtime data |
| `exports/` | Sample JSON dumps for reference |
| `deploy/hostinger.env` | Local secrets |
| `app/private/config.local.php` | Generated local config |
| `app/gpt-public-probe-*.php`, `app/gpt-public-static*.json` | Diagnostic probes, not product code |
| `database/migrations/` | GPT v2 runtime migration used by contract tests; open only for runtime seed/migration work |

---

## 1. Legacy GPT Actions

**Signals:** writing packet, `get-current-writing-packet`, `get-writing-packet`, OpenAPI, `X-NBB-Action-Token`, recipe preview save, canon save, line lock.

**Read first**

- `tests/endpoint_contracts.md`
- `gpt/ACTIONS_OPENAPI_WORKER_CUSTOM_HEADER.yaml` (production schema)
- `app/api/get-current-writing-packet.php` or `app/api/get-writing-packet.php`

**Likely edit**

- `app/api/<endpoint>.php` — one file per endpoint
- `app/src/Repository.php` — packet builders and save methods
- `app/src/helpers.php` — shared packet/format helpers
- `gpt/ACTIONS_OPENAPI.yaml` and `gpt/ACTIONS_OPENAPI_WORKER_CUSTOM_HEADER.yaml`
- `tests/openapi_static_test.py`

**Tests**

- `tests/openapi_static_test.py`
- `tests/gpt-v2/previous_gpt_parity_test.php` (if parity matters)

**Do not open unless needed**

- `app/api/gpt-v2/` — separate system
- `custom-gpt-v2/` — v2 docs/runtime
- `app/sister-site/` — UI only
- `app/index.php` — unless UI must reflect API change

---

## 2. GPT v2 Runtime

**Signals:** `gpt-v2`, `ai_*` tables, manifest, plan, context pack, `X-GPT-V2-Key`, runtime instructions.

**Read first**

- `custom-gpt-v2/README.md`
- `custom-gpt-v2/openapi.actions.yaml`
- `app/api/gpt-v2/plan.php` or `app/api/gpt-v2/context.php`

**Likely edit**

- `app/api/gpt-v2/*.php` — thin endpoint wrappers
- `app/src/AiRuntime/*.php` — services, resolver, executor
- `app/src/AiRuntime/Operations/*.php` — operation handlers
- `app/admin/ai-runtime/instructions.php` — admin UI
- `custom-gpt-v2/openapi.actions.yaml`
- `custom-gpt-v2/gpt-builder-instructions.md` (only if static GPT instructions change)
- `app/sql/schema.sql` — `ai_*` tables
- `custom-gpt-v2/ADDING_INSTRUCTIONS_AND_TOOLS.md` — when adding modules/tools

**Tests**

- `tests/gpt-v2/*_test.php` — run matching test for the area changed

**Do not open unless needed**

- `gpt/ACTIONS_OPENAPI*.yaml` — legacy GPT contract
- `app/api/get-writing-packet.php` — legacy reads

---

## 3. Main App UI

**Signals:** control panel, `app/index.php`, scenes tab, dialogue editor, locks, living bible, rule sets, admin login.

**Read first**

- `app/index.php`
- `app/assets/css/app.css` and `app/assets/js/app.js`
- `app/src/Repository.php` — only methods the page calls

**Likely edit**

- `app/index.php`
- `app/assets/css/app.css`
- `app/assets/js/app.js`
- `app/exchange-script.php` — exchange script view
- `app/help/index.php`, `app/assets/css/help.css`, `app/assets/js/help.js`
- `app/login.php`, `app/logout.php`
- `app/src/Repository.php` — if data loading/saving changes

**Do not open unless needed**

- `app/sister-site/` — separate UI
- `app/api/gpt-v2/` — unless UI calls v2 (it does not today)
- `gpt/` — docs only unless Action contract changes
- `cloudflare/` — proxy layer

---

## 4. Sister Site

**Signals:** musical editor, `app/sister-site`, scene board, exchange setup, sister-site CSS, mobile-first pages.

**Read first**

- [`app/sister-site/AGENTS.md`](app/sister-site/AGENTS.md)
- `app/sister-site/includes/bootstrap.php` — page registry and auth
- `app/sister-site/includes/layout.php` — shell and menu
- The specific page PHP file being changed

**Likely edit**

- `app/sister-site/<page>.php`
- `app/sister-site/includes/*.php` — shared actions/bootstrap
- `app/sister-site/assets/css/sister-site.css` — **only** CSS file
- `app/sister-site/assets/js/sister-site.js`
- `app/sister-site/style_bible.md` — before CSS changes

**Tests**

- `tests/gpt-v2/sister_exchange_recipe_ui_test.php`
- `tests/gpt-v2/exchange_recipe_ui_test.php`

**Do not open unless cross-link or shared auth**

- `app/index.php` — main app; leave untouched unless user asks
- `app/api/` — sister site uses includes and Repository, not new API files
- Root `gpt/` — stable legacy GPT contract

---

## 5. Exchange Feature

**Signals:** exchange plan, exchange recipe, exchange dialogue, `scene_exchanges`, compile exchanges, micro-recipes.

**Read first**

- `tests/endpoint_contracts.md` — exchange endpoints
- `app/src/Repository.php` — search exchange-related methods
- `app/api/get-exchange-writing-packet.php`

**Likely edit**

- `app/api/save-scene-exchange-plan.php`
- `app/api/save-exchange-recipes.php`
- `app/api/save-exchange-dialogue.php`
- `app/api/save-exchange-variable.php`
- `app/api/compile-exchanges-to-dialogue.php`
- `app/api/get-exchange-writing-packet.php`
- `app/sister-site/exchange-setup.php`
- `app/sister-site/exchange_recipe.php`
- `app/sister-site/includes/exchange-actions.php`
- `app/sql/schema.sql` or `app/sql/exchange_feature_migration.sql`
- `app/src/Repository.php`

**Tests**

- `tests/gpt-v2/exchange_dialogue_read_test.php`
- `tests/gpt-v2/exchange_dialogue_preview_recipes_test.php`
- `tests/gpt-v2/exchange_recipe_ui_test.php`

**Do not open unless needed**

- `app/src/AiRuntime/` — unless v2 operation touches exchanges
- `docs/` — unless user-facing docs requested

---

## 6. Database Layer

**Signals:** schema, migration, new column, Repository method, seed data.

**Read first**

- `app/sql/schema.sql`
- `docs/01_ARCHITECTURE.md` — table overview
- `app/src/Repository.php` — existing patterns

**Likely edit**

- `app/sql/schema.sql`
- `app/sql/seeds.sql` — if seed data changes
- `app/src/Repository.php`
- `app/install/cli_install.php` — if installer assumptions change
- Relevant `app/api/*.php` payloads
- `tests/sql_safety_test.py`

**Do not open unless needed**

- Full `app/index.php` — only forms that bind to changed columns
- `exports/` — reference dumps only

---

## 7. Deploy And Scripts

**Signals:** Hostinger, SSH deploy, local dev, `scripts/`, environment.

**Read first**

- `docs/02_HOSTINGER_SSH_DEPLOY.md` or `docs/09_LOCAL_DEV.md`
- `scripts/test_all.sh`
- The one script being changed

**Likely edit**

- `scripts/*.sh` — including `clean_local.sh` for generated clutter
- `deploy/hostinger.env.example`
- `docs/02_HOSTINGER_SSH_DEPLOY.md`, `docs/09_LOCAL_DEV.md`

**Do not open unless needed**

- `app/src/Repository.php`
- `app/api/`
- `gpt/`

---

## 8. Cloudflare Worker

**Signals:** Worker proxy, bot traffic, `X-NBB-Action-Token` forwarding.

**Read first**

- `docs/10_CLOUDFLARE_GPT_PROXY.md`
- `cloudflare/nbb-gpt-proxy-worker.js`

**Likely edit**

- `cloudflare/nbb-gpt-proxy-worker.js`
- `docs/10_CLOUDFLARE_GPT_PROXY.md`

**Do not open unless needed**

- PHP API implementations — Worker only forwards approved paths

---

## 9. GPT Docs Only

**Signals:** update GPT instructions, conversation starters, setup steps, no PHP.

**Read first**

- `gpt/GPT_INSTRUCTIONS.md` or `custom-gpt-v2/gpt-builder-instructions.md`

**Likely edit**

- `gpt/GPT_INSTRUCTIONS.md`, `gpt/CONVERSATION_STARTERS.md`, `gpt/CUSTOM_GPT_SETUP.md`
- `custom-gpt-v2/gpt-builder-instructions.md`, `custom-gpt-v2/custom-gpt-setup-steps.md`, `custom-gpt-v2/conversation-starters.md`

**Do not open unless needed**

- `app/` — no code changes for docs-only tasks

---

## 10. Tests

**Signals:** fix failing test, add contract test.

**Read first**

- `scripts/test_all.sh`
- The failing `tests/**/*` file

**Likely edit**

- Matching test file only
- Minimal production file the test covers

**Do not open**

- Broad repo search — fix the contract under test

---

## 11. AI Field Assist

**Signals:** AI Assist modal, prompt templates, prompt versions, provider/model selector, `AI Generate section`, LM Studio, browser-local provider, `ai_assist_*` tables.

**Read first**

- `docs/AI_FIELD_ASSIST.md`
- `app/src/AiAssist/FieldRegistry.php`
- `app/src/AiAssist/PromptRepository.php`
- `app/src/AiAssist/AiAssistService.php`
- `app/api/ai-assist/bootstrap.php` or the one endpoint being changed

**Likely edit**

- `app/api/ai-assist/*.php` — internal authenticated JSON endpoints
- `app/src/AiAssist/*.php` — field registry, prompt repository, compiler, context, service, run persistence
- `app/src/AiAssist/Providers/*.php` — provider adapters and provider result shape
- `app/assets/js/app.js` — shared AI Assist modal, prompt editor, provider/model behavior
- `app/sister-site/includes/layout.php` — sister-site shared modal markup
- `app/sister-site/assets/js/sister-site.js` — sister-site field enhancement and batch controls
- `app/sister-site/assets/css/sister-site.css` — sister-site AI Assist placement and modal styling
- `app/admin/ai-assist.php` — management readback
- `app/sql/schema.sql` — `ai_assist_*` schema

**Tests**

- `bash scripts/test_ai_assist.sh`
- `tests/gpt-v2/ai_assist_*_test.php`
- Matching Playwright AI Assist test when browser-local or UI behavior changes

**Do not open unless needed**

- Legacy `gpt/ACTIONS_OPENAPI*.yaml` — AI Field Assist is internal browser tooling, not the stable Custom GPT Action contract
- `app/api/get-current-writing-packet.php`, `app/api/get-writing-packet.php` — only if intentionally changing legacy GPT packet reads

---

## 12. AI Cluster Assist

**Signals:** Cluster Assist, Exchange Assist, Row Assist, Exchange Rows Assist, proposals, chat-only mode, cluster locks and field mapping.

Use the `cluster-edit` and `codex-lean` skills. Read `docs/AI_CLUSTER_ASSIST.md`, then inspect only the controller or service being changed and its relevant test.

**Likely edit**

- `app/assets/js/app.js` — shared modal/controller; search the relevant cluster function only
- `app/config/ai-clusters.php` — cluster definitions and field mapping
- `app/src/AiClusterAssist/*.php` — request/response validation, context, and generation
- `app/api/ai-assist/` — only the cluster endpoint involved
- `app/sister-site/includes/layout.php` — shared modal markup
- `app/sister-site/assets/js/sister-site.js` — cluster launchers and applying proposals
- `app/sister-site/assets/css/sister-site.css` — modal styling

**Tests**

- `php tests/gpt-v2/ai_cluster_assist_static_test.php`
- Focused Playwright verification only for changed interactions or visuals

Sister-site edits also require `app/sister-site/AGENTS.md`. Skip GPT Action schemas and runtime services unless the request explicitly involves them.

---

## Shared core (open only when task crosses areas)

| File | Role |
|---|---|
| `app/src/bootstrap.php` | App bootstrap, settings, auth |
| `app/src/helpers.php` | Shared helpers |
| `app/src/Repository.php` | All DB access |
| `app/sql/schema.sql` | Canonical schema |
| `AGENTS.md` | Global agent rules |
| `scripts/test_all.sh` | Completion gate |

---

## After edits

Always run:

```bash
bash scripts/test_all.sh
```
