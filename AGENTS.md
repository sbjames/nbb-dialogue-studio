# Codex Agent Rules

These rules apply to all coding work in this repository.

## Read The Code Map First (Mandatory)

Before `grep`, `glob`, semantic search, or opening source files, read [`CODE_MAP.md`](CODE_MAP.md) and pick **one** task area.

- Open only the files listed for that area.
- Skip paths under **Global ignore** unless the user explicitly asks.
- Do not explore unrelated folders to "get oriented."

This repo has two `AGENTS.md` files. They are not duplicates:

| File | Scope |
|---|---|
| `AGENTS.md` (this file) | Always — global constraints and completion check |
| `app/sister-site/AGENTS.md` | Only when the task is sister-site UI work |

For non–sister-site tasks, do not load sister-site rules.

## Non-Negotiable GPT Action Invariant

The Custom GPT Actions are a stable contract. Do not change existing `/api/` endpoint paths, operation IDs, authentication behavior, accepted request fields, response meaning, or writing-packet shape unless the user explicitly asks for a GPT Action contract change.

The Custom GPT must always be able to access the same live information through the existing Action endpoints, especially:

- `GET /api/get-current-writing-packet.php`
- `GET /api/get-writing-packet.php`

Internal app features such as UI history, rollback, logging, migrations, revision tables, or admin screens must not block, rename, reshape, or otherwise interfere with those GPT reads.

Internal implementation may add logging, snapshots, or version-control mechanisms only if the current GPT Action contract keeps working exactly as before.

## Project Constraints

- Hostinger shared hosting compatible: PHP + MySQL only.
- No Composer packages.
- No Node build step.
- No framework.
- Use PDO prepared statements for every SQL query.
- Never expose a raw SQL endpoint to GPT.
- Keep database saves additive unless a user-facing confirmation is added.
- Keep `app/sql/schema.sql` Hostinger-safe: no `CREATE DATABASE`, `DROP DATABASE`, `GRANT`, `DEFINER`, `TRIGGER`, or `PROCEDURE`.

## Browser/UI Verification

For browser/UI verification, prefer Playwright over manual in-browser testing unless the task specifically requires visual judgment, exploratory interaction, or a hard-to-script UI.

Keep test output minimal: report only failing assertions, console errors, relevant screenshot/trace paths, and the proposed fix. Do not paste full DOM dumps, full traces, or long logs unless explicitly requested.

## Custom GPT Browser Testing

When the user asks to check, test, repair, or update Custom GPT functions in the open ChatGPT browser tab, read [`docs/CUSTOM_GPT_BROWSER_TESTING.md`](docs/CUSTOM_GPT_BROWSER_TESTING.md) first.

Use the in-app browser GPT itself for action-wrapper verification. Do not create or rotate GPT action keys or legacy tokens unless the user explicitly asks for key rotation.

## Completion Check

Before considering coding work complete, run:

```bash
bash scripts/test_all.sh
```
