# API Subdomain Setup For GPT Actions

Use this only if Hostinger serves a bot-verification or CAPTCHA page to GPT
Actions on `https://nnb.choirbuddy.com`.

## Goal

Create a dedicated machine-to-machine host:

```text
https://api.nnb.choirbuddy.com
```

This host should return JSON only, use Bearer token auth only, and never use a
browser challenge/CAPTCHA.

## Hostinger Setup

1. Open hPanel.
2. Go to Websites.
3. Create `api.nnb.choirbuddy.com` as a separate subdomain/website if Hostinger
   offers that option. Prefer a separate website over a folder inside the main
   app.
4. Open the dashboard for `api.nnb.choirbuddy.com`.
5. Open CDN.
6. If CDN is active, disable it completely. Do not only set security to
   "Essentially off".
7. Confirm there are no Traffic blocking rules:
   - no blocked OpenAI IPs,
   - no country block affecting OpenAI,
   - no "allow only these countries" mode.
8. Deploy the same PHP app files to the API subdomain webroot.
9. Use the same production database credentials.
10. Use the same production Action Bearer token.

## GPT Builder Setup

For the Action schema, paste:

```text
gpt/ACTIONS_OPENAPI_API_SUBDOMAIN.yaml
```

For authentication:

```text
Authentication: API Key
Auth Type: Bearer
API Key: paste only the token value
```

## Test Order

In GPT Preview, test the public probe first:

```text
Run the public v4 probe.
```

Expected: `publicGptProbeV4` returns JSON with `ok: true`.

Then test the authenticated API:

```text
Run the action health check.
```

Expected: `pingDialogueStudio` returns JSON with `ok: true`.

If the public probe returns HTML, CAPTCHA, or `ClientResponseError`, the problem
is still outside PHP. Hostinger must disable or bypass the browser challenge for
the API host.

If the public probe works but `pingDialogueStudio` returns `401`, the host is
reachable and the Action token is pasted incorrectly.
