# Custom GPT Setup

This document describes the current working production setup.

Do not use the old direct Hostinger/Bearer setup for the production GPT. Hostinger
can block GPT Action traffic as bot traffic before PHP runs.

## Current Route

```text
Custom GPT
  -> Cloudflare Worker
  -> Hostinger PHP app
  -> MySQL
```

Worker URL:

```text
https://nbb-gpt-proxy.stevieboyjames.workers.dev
```

## Create The GPT

1. Open ChatGPT.
2. Go to **Explore GPTs** or **My GPTs**.
3. Click **Create**.
4. Open the **Configure** panel.
5. Name it:

```text
NBB Dialogue Studio
```

6. Paste `gpt/GPT_INSTRUCTIONS.md` into the Instructions field.
7. Add starters from `gpt/CONVERSATION_STARTERS.md`.

## Configure The Action

1. In the GPT editor, open **Actions**.
2. Choose **Create new action**.
3. Paste the full contents of:

```text
gpt/ACTIONS_OPENAPI_WORKER_CUSTOM_HEADER.yaml
```

4. Configure authentication:

```text
Authentication type: API Key
Auth type: Custom
Header name: X-NBB-Action-Token
API key: paste the NBB Action token
```

Do not choose Bearer for the working GPT.

Copy the NBB Action token with:

```bash
bash scripts/copy_gpt_action_token.sh deploy/hostinger.env
```

The token copied by that script is the only token that goes into GPT Builder.
The Hostinger API token does not go into GPT Builder.

## Privacy Policy URL

Use:

```text
https://nnb.choirbuddy.com/privacy-policy.php
```

## Test In GPT Preview

Prompt:

```text
Run the action health check.
```

Expected:

```text
Health check passed.
Service: NBB Dialogue Studio
Active scene ID: 2
```

Then test:

```text
Get the current writing packet in normal mode and tell me the active scene title.
```

Expected active scene:

```text
Celeste at the Piano
```

Then test exchange focus:

```text
Work on exchange 2. Get the focused exchange packet and write only that exchange.
```

Expected:

- GPT calls `getExchangeWritingPacket`.
- GPT uses `exchange_order=2`.
- GPT writes only exchange 2.

## If The Worker URL Changes

Generate a schema for the new Worker URL:

```bash
bash scripts/copy_worker_action_schema.sh https://your-worker.workers.dev
```

Paste the generated schema into GPT Builder.

## Reference

See:

```text
docs/10_CLOUDFLARE_GPT_PROXY.md
```
