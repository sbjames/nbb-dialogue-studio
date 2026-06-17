# NBB Dialogue Studio

A lightweight PHP/MySQL control panel for a Custom GPT-powered musical writing workflow.

## Purpose

This system keeps your musical context low while letting the GPT write dynamically.

- Database stores the living bible.
- Website lets you edit scenes, characters, recipes, rules, dialogue, and locks.
- Custom GPT pulls compact working packets automatically through a Cloudflare Worker proxy.
- GPT previews recipes tailored to the active scene.
- GPT saves only accepted dialogue, canon, recipe previews, or notes.

## Folder map

| Folder | Purpose |
|---|---|
| `app/` | The PHP website uploaded to Hostinger. |
| `app/sql/` | MySQL schema and seed data. |
| `gpt/` | Custom GPT instructions, OpenAPI schema, prompts, tests. |
| `docs/` | Step-by-step setup and usage instructions. |
| `docs/img/` | UI mockup images. |
| `cursor/` | Cursor rules and agent instructions. |
| `CODE_MAP.md` | **Agent file router — read before searching code.** |
| `scripts/` | Test, local development, live-data sync, and deployment scripts. |
| `tests/` | Static tests. |
| `cloudflare/` | Worker proxy used by the Custom GPT to reach Hostinger reliably. |

## Constraints intentionally chosen

- No external PHP packages.
- No OpenAI API key required.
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
