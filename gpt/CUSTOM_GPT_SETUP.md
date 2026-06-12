# Custom GPT Setup

Use these exact files in the GPT Builder.

## 1. Instructions

Paste the full contents of:

```text
gpt/GPT_INSTRUCTIONS.md
```

## 2. Action Schema

Paste the full contents of:

```text
gpt/ACTIONS_OPENAPI.yaml
```

The schema already points to:

```text
https://nnb.choirbuddy.com
```

Do not add a trailing slash to the server URL.

If Hostinger serves a bot-verification or CAPTCHA page to GPT Actions, use the
machine API host instead:

```text
https://api.nnb.choirbuddy.com
```

That host must be a dedicated Hostinger subdomain/website with CDN/browser
challenge disabled. It should run the same app files and use the same database
and Action Bearer token. In that setup, paste this schema instead:

```text
gpt/ACTIONS_OPENAPI_API_SUBDOMAIN.yaml
```

## 3. Authentication

In the GPT Builder Action authentication settings:

```text
Authentication: API Key
Auth Type: Bearer
API Key: paste the Action token
```

Important: paste only the token value. Do not include the word `Bearer`.

Correct:

```text
abc123...
```

Wrong:

```text
Bearer abc123...
```

To copy the exact live production token to your Mac clipboard:

```bash
bash scripts/copy_gpt_action_token.sh deploy/hostinger.env
```

## 4. Conversation Starters

Paste starters from:

```text
gpt/CONVERSATION_STARTERS.md
```

## 5. First Tests In GPT Preview

After saving the Action, run these prompts in the GPT Preview:

```text
Run the action health check.
```

Expected: it calls `pingDialogueStudio` and gets `ok: true`.

```text
Get the active writing packet in normal mode and summarize the scene in three bullets.
```

Expected: it calls `getCurrentWritingPacket` and sees the active scene.

```text
Work on exchange 2. Get the focused exchange packet and write only that exchange.
```

Expected: it calls `getExchangeWritingPacket` with `exchange_order=2`.

If these fail with `401`, the token is not pasted correctly in the GPT Builder Action authentication.

If they fail with `ClientResponseError` and the production `private/action_requests.log` has no new entry, ChatGPT failed before the request reached PHP. Check whether Hostinger returned a bot-verification/CAPTCHA page. If it did, use the dedicated machine API host above or ask Hostinger to exclude `/api/*`, `/gpt-public-probe-v4.php`, and `/gpt-public-static-v2.json` from browser challenges.

## Privacy Policy URL

If GPT Builder asks for a privacy policy URL, use:

```text
https://nnb.choirbuddy.com/privacy-policy.php
```
