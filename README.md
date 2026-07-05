# NBB Dialogue Studio

A lightweight PHP/MySQL control panel for a Custom GPT-powered musical writing workflow.

## Purpose

This system keeps your musical context low while letting the GPT write dynamically.

- Database stores the living bible.
- Website lets you edit scenes, characters, recipes, rules, dialogue, and locks.
- Custom GPT pulls compact working packets automatically through a Cloudflare Worker proxy.
- GPT previews recipes tailored to the active scene.
- GPT saves only accepted dialogue, canon, recipe previews, or notes.
- Internal AI Field Assist can rewrite individual fields or batches inside the browser UI, using mock, browser-local LM Studio, or OpenAI-compatible provider profiles.

## Code File Tree

| Path | Purpose |
|---|---|
| `app/` | Hostinger-uploaded PHP app. |
| `app/api/` | Legacy Custom GPT Action endpoints plus internal browser JSON endpoints. |
| `app/api/ai-assist/` | Internal AI Field Assist endpoints for bootstrap, compile, generation, local-provider runs, prompt/version management, and decision logging. |
| `app/api/gpt-v2/` | GPT v2 runtime endpoints. |
| `app/assets/` | Main Studio CSS/JS; `app/assets/js/app.js` owns shared AI Assist modal behavior. |
| `app/sister-site/` | Musical-editing sister UI, including script editor, exchange setup, song tools, prompt builder, and sister-site-specific JS/CSS. |
| `app/sister-site/includes/` | Sister-site bootstrap, layout, and shared action helpers. |
| `app/src/` | Shared PHP bootstrap, helpers, Repository, AI Assist services, and GPT v2 runtime services. |
| `app/src/AiAssist/` | AI Field Assist field registry, context resolvers, prompt compiler, prompt repository, providers, run repository, and schema seeding. |
| `app/src/AiRuntime/` | GPT v2 planner, manifest, operation execution, context, audit, and instruction services. |
| `app/sql/` | Canonical Hostinger-safe MySQL schema and seeds. |
| `cloudflare/` | Worker proxy used by the Custom GPT to reach Hostinger reliably. |
| `custom-gpt-v2/` | GPT v2 OpenAPI schema, setup docs, instructions, and test prompts. |
| `docs/` | Setup, architecture, AI Assist, security, troubleshooting, local dev, and deployment docs. |
| `gpt/` | Legacy Custom GPT instructions, OpenAPI schemas, setup notes, and action tests. |
| `scripts/` | Test, local development, live-data sync, token copy, and deployment scripts. |
| `tests/` | Static, contract, GPT v2, sister-site, song, and Playwright test coverage. |
| `cursor/` | Cursor rules and agent instructions. |
| `CODE_MAP.md` | **Agent file router — read before searching code.** |

## Constraints intentionally chosen

- No external PHP packages.
- No OpenAI API key required for the legacy Custom GPT Action workflow.
- Optional app-side AI Field Assist providers can use local LM Studio, deterministic mock mode, or an OpenAI-compatible server profile configured by `secret_ref`.
- MySQL only for Hostinger shared hosting.
- GPT Actions secured with `X-NBB-Action-Token` through the Cloudflare Worker.
- Additive saves instead of destructive overwrites.
- Context packets instead of full-bible prompts.


## SSH deployment

Use `docs/02_HOSTINGER_SSH_DEPLOY.md` and `scripts/deploy_hostinger_ssh.sh` for no-manual-upload deployment to Hostinger shared hosting.

For this project domain, use:

```bash
bash scripts/deploy_nnb_choirbuddy.sh
```

## Local UI development

Use `docs/09_LOCAL_DEV.md` for the MacBook local environment. It starts a project-local MySQL server on `127.0.0.1:47072`, starts the PHP app on `http://127.0.0.1:47071`, and can pull the live Hostinger database into the local database for UI work.

## Custom GPT

The production Custom GPT uses:

```text
gpt/ACTIONS_OPENAPI_WORKER_CUSTOM_HEADER.yaml
```

with:

```text
Authentication type: API Key
Auth type: Custom
Header name: X-NBB-Action-Token
```

See `docs/10_CLOUDFLARE_GPT_PROXY.md` for the current working setup.
