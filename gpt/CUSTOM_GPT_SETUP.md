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
gpt/ACTIONS_OPENAPI_WORKER_CUSTOM_HEADER.yaml
```

The schema points to:

```text
https://nbb-gpt-proxy.stevieboyjames.workers.dev
```

Do not add a trailing slash to the server URL.

## 3. Authentication

In the GPT Builder Action authentication settings:

```text
Authentication type: API Key
Auth type: Custom
Header name: X-NBB-Action-Token
API key: paste the NBB Action token
```

Do not use Bearer for the current production GPT.

To copy the exact live production NBB Action token to your Mac clipboard:

```bash
bash scripts/copy_gpt_action_token.sh deploy/hostinger.env
```

Paste only the token value into the API key field.

## 4. Conversation Starters

Paste starters from:

```text
gpt/CONVERSATION_STARTERS.md
```

## 5. First Tests In GPT Preview

After saving/updating the Action, run:

```text
Run the action health check.
```

Expected:

```text
Health check passed.
Service: NBB Dialogue Studio
Active scene ID: 2
```

Then run:

```text
Get the current writing packet in normal mode and tell me the active scene title.
```

Expected active scene:

```text
Celeste at the Piano
```

Then run:

```text
Work on exchange 2. Get the focused exchange packet and write only that exchange.
```

Expected: GPT calls `getExchangeWritingPacket` with `exchange_order=2`.

## Privacy Policy URL

If GPT Builder asks for a privacy policy URL, use:

```text
https://nnb.choirbuddy.com/privacy-policy.php
```

## Troubleshooting

If GPT reports:

```text
No Api Key or Invalid Key
```

the Action authentication is not configured as a custom header. Confirm:

```text
Header name: X-NBB-Action-Token
```

If GPT reports a Hostinger bot/CAPTCHA problem, the GPT is not using the Worker
schema. Confirm the schema server URL is:

```text
https://nbb-gpt-proxy.stevieboyjames.workers.dev
```
