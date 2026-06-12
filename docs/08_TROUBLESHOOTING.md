# Troubleshooting

## Site shows 404

Check that files are directly in `public_html`:

```text
public_html/index.php
public_html/api/ping.php
public_html/install/index.php
```

Not inside:

```text
public_html/nbb-dialogue-studio/app/
```

## Installer cannot connect to database

Check:

- DB host is usually `localhost`.
- Database name includes Hostinger prefix.
- Username includes Hostinger prefix.
- Password is exact.
- Database was assigned to the correct domain/site.

## GPT Action unauthorized

Check:

- Authentication type is `API Key`.
- Auth type is `Custom`.
- Header name is exactly `X-NBB-Action-Token`.
- API key is the NBB Action token copied with:

```bash
bash scripts/copy_gpt_action_token.sh deploy/hostinger.env
```

- You did not paste the Hostinger API token, database password, or the word `Bearer`.

## GPT Action cannot reach endpoint

The production GPT should call the Cloudflare Worker:

```text
https://nbb-gpt-proxy.stevieboyjames.workers.dev
```

The root path intentionally returns:

```json
{"ok":false,"error":"Path is not allowed through this proxy."}
```

That is good. Test the public probe instead:

```bash
curl https://nbb-gpt-proxy.stevieboyjames.workers.dev/gpt-public-probe-v4.php
```

Expected:

```json
{"ok":true}
```

Test missing auth:

```bash
curl https://nbb-gpt-proxy.stevieboyjames.workers.dev/api/ping.php
```

Expected:

```json
{
  "ok": false,
  "error": "Missing Action token."
}
```

That is good. It means the Worker reaches the PHP API and the endpoint is protected.

Test authenticated health:

```bash
TOKEN="$(bash scripts/fetch_remote_secrets.sh deploy/hostinger.env | awk -F': ' '/Action Bearer token:/ {print $2; exit}')"
curl -H "X-NBB-Action-Token: $TOKEN" https://nbb-gpt-proxy.stevieboyjames.workers.dev/api/ping.php
```

Expected `ok: true`.

If GPT shows `No Api Key or Invalid Key`, the GPT Builder auth settings are wrong.
Use `Custom` auth with `X-NBB-Action-Token`.

If GPT fails and the PHP `private/action_requests.log` has no new entry, GPT did
not reach the Hostinger app. Confirm the Action schema uses the Worker URL.

## GPT outputs generic dialogue

Add more scene pressure, current character wants, evidence object, and public witnesses on the website. Then ask again.

## GPT ignores locked lines

Say:

```text
Punch up only unlocked lines. Keep locked lines exact.
```

If it still fails, check that the lines are actually locked in the website.

## Recipe previews are too abstract

Say:

```text
Do not use A/B placeholders. Rewrite the previews using actual names, object, current pressure, and mini-dialogue.
```

The GPT instructions already say this, but this prompt forces correction.

## Local app will not start

Run:

```bash
scripts/local_start.sh
```

Then check:

```text
.local-dev/logs/php.log
.local-dev/logs/mysql.log
```

The local app uses:

```text
App: http://127.0.0.1:47071
MySQL: 127.0.0.1:47072
```

If another process is using one of those ports, stop it or override `APP_PORT` / `DB_PORT` when starting the script.

## Local data looks stale

Pull the live Hostinger database into the local database:

```bash
scripts/local_pull_live_data.sh
```

The script replaces only the local database and then restores the local URL, login, and Action token.

## Stop local services

```bash
scripts/local_stop.sh
```
