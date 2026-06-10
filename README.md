# NBB Dialogue Studio

A lightweight PHP/MySQL control panel for a Custom GPT-powered musical writing workflow.

## Purpose

This system keeps your musical context low while letting the GPT write dynamically.

- Database stores the living bible.
- Website lets you edit scenes, characters, recipes, rules, dialogue, and locks.
- Custom GPT pulls compact working packets automatically.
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
| `scripts/` | Test scripts. |
| `tests/` | Static tests. |
| `dist/hostinger_upload.zip` | Upload this archive to Hostinger `public_html`. |

## Constraints intentionally chosen

- No external PHP packages.
- No OpenAI API key required.
- MySQL only for Hostinger shared hosting.
- Bearer-token secured GPT Actions.
- Additive saves instead of destructive overwrites.
- Context packets instead of full-bible prompts.


## SSH deployment

Use `docs/02_HOSTINGER_SSH_DEPLOY.md` and `scripts/deploy_hostinger_ssh.sh` for no-manual-upload deployment to Hostinger shared hosting.
