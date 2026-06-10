# Security and Secrets

## Secrets you must protect

| Secret | Where it goes |
|---|---|
| Hostinger database password | Installer, then `private/config.local.php` |
| Admin password | Installer only; stored as hash in database |
| Action Bearer token | Custom GPT Action auth field |
| Local dev database password | `.local-dev/local.env` and generated local app config only |

## Never put these in public chat or screenshots

- Database password.
- Action Bearer token.
- `private/config.local.php` contents.
- `private/SECRETS_DO_NOT_SHARE.txt` contents.
- `.local-dev/local.env`.
- `deploy/hostinger.env`.

## Local development secrets

The local development scripts generate:

```text
.local-dev/
app/private/config.local.php
```

These are ignored by git. They are for the MacBook local app only. The local scripts may pull live data into the local database, but they reapply the local-only login, local base URL, and local Action token after import.

## Endpoint protection

All GPT endpoints under `/api/` require:

```http
Authorization: Bearer YOUR_ACTION_TOKEN
```

The GPT Action handles this after you configure Authentication as API key / Bearer.

## No raw SQL endpoint

The GPT cannot send SQL. It sends structured JSON only. PHP controls all SQL through prepared statements.

## Additive save policy

Saving dialogue creates a new version. It does not overwrite old versions.

## After install

Delete:

```text
public_html/install
```

The installer locks itself after configuration, but deleting it is safer.
