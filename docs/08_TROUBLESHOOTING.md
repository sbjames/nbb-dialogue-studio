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

- Authentication type: API key.
- Auth scheme: Bearer.
- Token copied exactly from `private/SECRETS_DO_NOT_SHARE.txt`.
- You did not paste the database password instead of the token.

## GPT Action cannot reach endpoint

Open this in browser:

```text
https://yourdomain.com/api/ping.php
```

A browser should show:

```json
{
  "ok": false,
  "error": "Missing Bearer token."
}
```

That is good. It means the endpoint exists and is protected.

If you see a Hostinger 404, files are in the wrong folder or the URL is wrong.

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
