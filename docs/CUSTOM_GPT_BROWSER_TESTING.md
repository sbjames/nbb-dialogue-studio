# Custom GPT Browser Testing Runbook

Use this when the user asks Codex to check, test, repair, or update functions from the NBB Custom GPT in the open ChatGPT browser tab.

Goal: test the GPT exactly where the user sees the failure, avoid rediscovery, and never create or rotate keys unless the user explicitly asks.

## Scope

- Use the open in-app browser tab when the user says to check the GPT chat.
- Test the Custom GPT through ChatGPT Actions, not only direct `curl` or local code.
- Keep the existing GPT v2 action key and existing action entry.
- Do not create new tokens, rotate keys, create duplicate actions, or switch the GPT to legacy endpoints.
- Only add or change action schema fields when the browser GPT proves the Action wrapper is rejecting or hiding a needed field.

## Correct Browser Path

Use the in-app browser bridge, not generic web fetches.

1. Read the browser skill if needed: `/Users/tsuser/.codex/plugins/cache/openai-bundled/browser/26.616.51431/skills/control-in-app-browser/SKILL.md`.
2. Connect with `mcp__node_repl__js` and `agent.browsers.get("iab")`.
3. Use `browser.tabs.selected()` for the user's current ChatGPT tab.
4. Inspect the visible chat with `tab.playwright.domSnapshot()`.
5. Read console warnings only as secondary evidence. ChatGPT `QuotaExceededError` is usually browser storage noise, not an app save failure.

## First Checks In The Chat

From the chat snapshot, look for:

- The exact failed tool call payload.
- Action confirmation cards and whether the payload includes rejected fields.
- Messages like `UnrecognizedKwargsError`, `Invalid Action token`, `Stopped talking to`, or `New version of GPT available`.
- Whether the conversation is pinned to an old GPT version. If the page says `New version of GPT available`, test in a fresh GPT chat after updating the GPT.

## Read-Only Diagnostic Prompt

Use a prompt like this inside the GPT chat. It is safe because it does not write:

```text
Use the GPT v2 runtime Actions, not memory. Do not save or change anything.

Call executeOperation with operation_key "<operation.key>" and the exact fields I provide below. Report whether the Action wrapper accepts the fields, then report the returned operation result summary.

Fields:
<field list>

Only report the action result. No creative rewriting.
```

For song packets, use:

```text
Use the GPT v2 runtime Actions, not memory. Do not save or change anything.

Call executeOperation with operation_key "song.packet.get", song_title "You Had Me From the Start", and mode "thin". Report whether the action wrapper accepts mode now. Then report current_plan id, plan_title, and whether these current_plan fields are present: plan_title, brainstorm_notes, song_moment, section_map, rhyme_plan, chord_plan, motif_plan, character_turn, approval_status.

Only report the action result.
```

Allow read-only ChatGPT Action confirmations when the payload is only reading site data. Do not allow write confirmations unless the user's latest instruction explicitly authorizes that write.

## When An Action Field Is Rejected

If the browser GPT shows `UnrecognizedKwargsError: <field>`:

1. Check whether the runtime already accepts the field in `app/src/AiRuntime/Database.php`.
2. If runtime accepts it but ChatGPT rejects it, update the existing schema in `custom-gpt-v2/openapi.actions.yaml`.
3. Add a focused regression assertion in the relevant `tests/gpt-v2/*_test.php`.
4. Run the smallest relevant test first, then `bash scripts/test_all.sh` before finalizing.
5. Update the existing GPT action schema in GPT Builder through the browser.

Do not create a new operation key just to expose a field. Prefer adding compatible fields to the existing `executeOperation` schema.

## Updating The Existing GPT Action Schema

Use this path only when the browser GPT proves the Action wrapper schema is stale or missing fields.

1. Edit `custom-gpt-v2/openapi.actions.yaml`.
2. Keep the server URL as `https://nbb-gpt-proxy.stevieboyjames.workers.dev`.
3. Do not change `X-GPT-V2-Key` auth.
4. Do not create or rotate the key.
5. Open the existing GPT editor:

```text
https://chatgpt.com/gpts/editor/g-6a31684431d08191a0f0f46d4e07e04a-nbb-v2-writing-studio
```

6. Open the existing action for `nbb-gpt-proxy.stevieboyjames.workers.dev`.
7. Replace the schema in the existing schema textbox.
8. Confirm GPT Builder still lists these six actions:

```text
healthCheck
getRuntimeManifest
planRequest
getContextPack
executeOperation
recordFeedback
```

9. Click `Update`.
10. Start a fresh GPT chat if the old chat says `New version of GPT available`.
11. Retest in the GPT chat with a read-only prompt that includes the formerly rejected field.

## Key And Token Rules

- Do not use or create a new token to fix schema or Action-wrapper issues.
- Do not rotate the GPT v2 key unless the user explicitly asks.
- Do not use the old legacy `X-NBB-Action-Token` for GPT v2.
- GPT v2 authentication is API key header `X-GPT-V2-Key`, value only, no `Bearer` prefix.
- If a deploy smoke test fails on legacy `/api/ping.php` with `Invalid Action token`, do not treat that as a GPT v2 failure unless the user is testing legacy actions.

## Direct Runtime Checks

Direct Worker checks are useful for isolating server behavior, but they do not replace browser GPT testing.

Use direct checks only to confirm the hosted runtime after code changes:

```bash
KEY="$(bash scripts/fetch_remote_secrets.sh deploy/hostinger.env | awk -F': ' '/GPT v2 Action key:/ {token=$2} END {print token}')"
curl -sS -H "X-GPT-V2-Key: $KEY" "https://nbb-gpt-proxy.stevieboyjames.workers.dev/api/gpt-v2/manifest.php"
```

Never print the key. Summarize only whether the expected field or operation is present.

## What To Report

Final reports should say:

- What the browser GPT actually did.
- Whether the Action wrapper accepted the tested fields.
- Whether the runtime returned the expected data.
- Whether the GPT Builder schema was updated.
- Which tests were run.
- Any remaining blocker, especially old conversations that need a fresh GPT chat.
