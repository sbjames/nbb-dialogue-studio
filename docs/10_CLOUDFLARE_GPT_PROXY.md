# Cloudflare GPT Proxy

This is the current production path for the Custom GPT.

## Why This Exists

Hostinger can challenge GPT Action traffic as bot traffic before PHP runs. The
app itself is healthy, but the GPT request may never reach `/api/*`.

The fix is to put a small Cloudflare Worker in front:

```text
Custom GPT
  -> Cloudflare Worker
  -> Hostinger PHP app
  -> MySQL database
```

The Worker only forwards approved machine paths. The PHP app still validates the
same Action token, so the database is not exposed.

## Current Working URLs

```text
Worker:
https://nbb-gpt-proxy.stevieboyjames.workers.dev

Hostinger origin:
https://api.nnb.choirbuddy.com
```

## Files That Matter

| File | Purpose |
|---|---|
| `cloudflare/nbb-gpt-proxy-worker.js` | Cloudflare Worker code. |
| `gpt/ACTIONS_OPENAPI_WORKER_CUSTOM_HEADER.yaml` | Current Custom GPT Action schema. |
| `scripts/copy_gpt_action_token.sh` | Copies the app Action token to the Mac clipboard. |
| `scripts/copy_worker_action_schema.sh` | Builds a Worker-url schema if the Worker URL changes. |

Do not use `gpt/ACTIONS_OPENAPI.yaml` for the production Custom GPT unless you
are intentionally testing direct Hostinger access again.

## GPT Builder Settings

Use:

```text
Schema:
gpt/ACTIONS_OPENAPI_WORKER_CUSTOM_HEADER.yaml

Authentication type:
API Key

Auth type:
Custom

Header name:
X-NBB-Action-Token

API key:
the NBB Action token
```

Do not choose Bearer for the working production GPT. The direct/Bearer route was
blocked by Hostinger bot protection.

## Copy The Action Token

```bash
bash scripts/copy_gpt_action_token.sh deploy/hostinger.env
```

Paste the clipboard value into the GPT Builder API key field. Do not paste the
Hostinger API token.

## Copy The Current Worker Schema

The current schema file is already committed at:

```text
gpt/ACTIONS_OPENAPI_WORKER_CUSTOM_HEADER.yaml
```

To copy it:

```bash
pbcopy < gpt/ACTIONS_OPENAPI_WORKER_CUSTOM_HEADER.yaml
```

If the Worker URL changes, generate a schema for the new Worker URL:

```bash
bash scripts/copy_worker_action_schema.sh https://your-worker.workers.dev
```

## Tests

Public Worker probe:

```bash
curl https://nbb-gpt-proxy.stevieboyjames.workers.dev/gpt-public-probe-v4.php
```

Expected:

```json
{"ok":true}
```

Authenticated ping through Worker:

```bash
TOKEN="$(bash scripts/fetch_remote_secrets.sh deploy/hostinger.env | awk -F': ' '/Action Bearer token:/ {print $2; exit}')"
curl -H "X-NBB-Action-Token: $TOKEN" https://nbb-gpt-proxy.stevieboyjames.workers.dev/api/ping.php
```

Expected:

```json
{
  "ok": true,
  "service": "NBB Dialogue Studio",
  "active_scene_id": 2
}
```

GPT Preview prompt:

```text
Run the action health check.
```

Expected:

```text
Health check passed.
Service: NBB Dialogue Studio
Active scene ID: 2
```

## Token Names

| Token | Used For | Goes In GPT? |
|---|---|---|
| NBB Action token | Lets the GPT call `/api/*`. | Yes |
| Hostinger API token | Lets local scripts inspect/create Hostinger resources. | No |
| Cloudflare account/session | Lets you edit the Worker in Cloudflare. | No |

## Troubleshooting

If GPT returns:

```text
No Api Key or Invalid Key
```

check the GPT Builder Action authentication. It must use:

```text
Custom header: X-NBB-Action-Token
```

If GPT fails but the Worker curl test passes, check whether the GPT Action was
updated after pasting the schema and token.

If Hostinger logs show no GPT hit, the failure happened before PHP. The Worker
route exists to avoid that.
