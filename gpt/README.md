# GPT Files

## Current Production GPT

Use these files:

```text
gpt/GPT_INSTRUCTIONS.md
gpt/ACTIONS_OPENAPI_WORKER_CUSTOM_HEADER.yaml
gpt/CONVERSATION_STARTERS.md
```

Authentication in GPT Builder:

```text
API Key / Custom / X-NBB-Action-Token
```

Copy the NBB Action token with:

```bash
bash scripts/copy_gpt_action_token.sh deploy/hostinger.env
```

## Supporting Files

| File | Purpose |
|---|---|
| `CUSTOM_GPT_SETUP.md` | Exact Custom GPT setup checklist. |
| `QUICK_USE.md` | Daily prompts and usage notes. |
| `ACTION_TESTS.md` | Preview tests after setup changes. |
| `ACTIONS_OPENAPI.yaml` | Direct Hostinger schema kept for reference/testing only. |
| `ACTIONS_OPENAPI_API_SUBDOMAIN.yaml` | Direct API subdomain schema kept for reference/testing only. |

Do not use the direct Hostinger schemas for the production GPT unless you are
intentionally testing Hostinger without the Cloudflare Worker.
