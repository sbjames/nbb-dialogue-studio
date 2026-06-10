# Custom GPT Setup

## Create the GPT

1. Open ChatGPT.
2. Go to **Explore GPTs** or **My GPTs**.
3. Click **Create**.
4. Choose the manual configuration panel if available.
5. Name it:

```text
NBB Dialogue Studio
```

6. Paste `gpt/GPT_INSTRUCTIONS.md` into the Instructions field.
7. Add the starters from `gpt/CONVERSATION_STARTERS.md`.

## Configure the Action

1. In the GPT editor, open **Actions**.
2. Choose **Create new action**.
3. Authentication:

```text
Authentication type: API Key
Auth type: Bearer
API key/token: paste the Action Bearer token from private/SECRETS_DO_NOT_SHARE.txt
```

4. Open `gpt/ACTIONS_OPENAPI.yaml`.
5. Replace:

```text
https://YOURDOMAIN.COM
```

with your real site URL:

```text
https://yourdomain.com
```

6. Paste the edited YAML into the schema box.
7. Save the Action.

## Test the Action in GPT Preview

Use:

```text
Run the action health check.
```

Expected result:

```text
ok: true
```

Then test:

```text
Get the active writing packet in thin mode and summarize the scene in three bullets.
```

Then:

```text
Preview every major recipe for the active scene.
```

## Privacy settings

Set the GPT sharing to:

```text
Only me
```

Your site should still be protected by the Bearer token. GPT privacy does not protect your public PHP endpoints by itself.

## Model choice

Use whichever non-Pro model the GPT editor allows with Actions. If a model is unavailable, pick the best available model that supports Actions.

## Action usage should feel automatic

You should not need to say “call the action”. Say:

```text
Write a 10-line Rex/Victor exchange for the active scene.
```

The GPT instructions tell it to fetch the active writing packet automatically.
