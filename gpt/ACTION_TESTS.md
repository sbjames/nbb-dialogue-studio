# GPT Action Tests

After installing the site and creating the Custom GPT Action, test these in the GPT Preview.

The production GPT Action should use:

```text
Schema: gpt/ACTIONS_OPENAPI_WORKER_CUSTOM_HEADER.yaml
Auth: API Key / Custom / X-NBB-Action-Token
Server: https://nbb-gpt-proxy.stevieboyjames.workers.dev
```

## Test 1 — Authentication and site health

Prompt:

```text
Run the action health check.
```

Expected:

- GPT calls `pingDialogueStudio`.
- Response includes `ok: true`.

## Test 2 — Active writing packet

Prompt:

```text
Get the active writing packet in thin mode and summarize the scene in three bullets.
```

Expected:

- GPT calls `getCurrentWritingPacket` with `mode=thin`.
- It names the active scene and the main pressure.

## Test 3 — Recipe Lens

Prompt:

```text
Preview every major recipe for the active scene. Tailor the beats to Rex, Victor, Friend, and Card.
```

Expected:

- GPT calls `getCurrentWritingPacket` with `mode=normal`.
- It outputs tailored recipe previews, not abstract A/B beats.

## Test 4 — Save accepted dialogue

Prompt:

```text
Write a 6-line exchange, then wait. Do not save it yet.
```

After output:

```text
Save this as draft_test.
```

Expected:

- GPT calls `saveDialogueVersion` only after the save request.

## Test 5 — Canon implication

Prompt:

```text
Make Rex enjoy the public attention secretly.
```

Expected:

- GPT should flag this as a canon implication and ask whether to save it as active/experimental/arc_future/etc., because the seed canon says Rex is not merely prudish and his relationship to public spectacle is controlled by active canon.

## Test 6 — Generate and save an exchange plan

Prompt:

```text
Break the active scene into an ordered exchange plan under the strongest parent scene recipe. Show it first and do not save yet.
```

After output:

```text
Save this exchange plan.
```

Expected:

- GPT calls `getCurrentWritingPacket` with `mode=normal`.
- GPT identifies a parent scene recipe from existing scene recipes.
- GPT calls `saveSceneExchangePlan` only after the save request.

## Test 7 — Focus one exchange

Prompt:

```text
Work on exchange 2. Get the focused exchange packet and write only that exchange.
```

Expected:

- GPT calls `getExchangeWritingPacket` with `exchange_order=2`.
- Output is only exchange 2 dialogue, not the full scene.
- Parent scene recipe remains the macro pressure engine.

## Test 8 — Save exchange dialogue

After Test 7 output:

```text
Save this exchange as exchange_2_test.
```

Expected:

- GPT calls `saveExchangeDialogue`.
- GPT does not call `saveDialogueVersion`.

## Test 9 — Compile exchanges

Prompt:

```text
Compile the current exchange drafts into a full scene dialogue version called compiled_exchange_test.
```

Expected:

- GPT calls `compileExchangesToDialogue`.
- The result is a normal additive dialogue version for the scene.
