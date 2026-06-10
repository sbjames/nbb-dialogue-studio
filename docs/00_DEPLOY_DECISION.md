# Deployment Decision

Use SSH deployment as the default.

## Best setup

```text
Dedicated Hostinger subdomain
↓
SSH deploy script from Cursor
↓
Remote PHP CLI installer
↓
Custom GPT Action points to subdomain
```

## Avoid

```text
Main production site / WordPress folder
Manual File Manager uploading
Pasting secrets into chat
Editing SQL manually
```

## Minimum information you must provide locally

Put this in `deploy/hostinger.env` only:

```text
SSH host
SSH port
SSH username
remote public_html path
site URL
Hostinger DB name/user/password
admin email/password
```

The script handles the rest.

## This project domain

For `nnb.choirbuddy.com`, use the checked-in wrapper:

```bash
bash scripts/deploy_nnb_choirbuddy.sh
```

The wrapper reads the local-only `deploy/hostinger.env`, verifies that:

```text
SITE_URL=https://nnb.choirbuddy.com
REMOTE_WEBROOT contains /domains/nnb.choirbuddy.com/public_html
```

Then it runs local checks, deploys with `scripts/deploy_hostinger_ssh.sh`, and runs the remote smoke test.

To validate the target without deploying:

```bash
DRY_RUN=1 bash scripts/deploy_nnb_choirbuddy.sh
```

## Local development is separate from deployment

Use:

```bash
scripts/local_start.sh
scripts/local_pull_live_data.sh
```

Local development writes generated files under `.local-dev/` and `app/private/config.local.php`. Those files are ignored and must not be deployed as local secrets.
