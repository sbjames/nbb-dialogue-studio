# GPT Action Tests

After installing the site and creating the Custom GPT Action, test these in the GPT Preview.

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
