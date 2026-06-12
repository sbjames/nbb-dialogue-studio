# Hostinger SSH Deployment — No Manual Uploading

Use this instead of Hostinger File Manager upload.

The only part that usually still happens in hPanel is creating the MySQL database. On Hostinger shared/web/cloud hosting, the database name and username normally get a fixed account prefix such as `u123456789_`, and each database has one database user.

## What this SSH flow does

The script:

1. Packages the PHP app locally.
2. Connects to Hostinger by SSH.
3. Uploads the package by SCP.
4. Backs up the current remote `public_html` folder.
5. Extracts the app into the selected subdomain/domain web root.
6. Runs the PHP CLI installer remotely.
7. Creates tables and seed data.
8. Creates your admin login.
9. Generates your NBB Action token for Custom GPT Actions.
10. Deletes `/install` after successful setup if enabled.

## Step 1 — Create or choose the subdomain

If you already have a subdomain, use it.

If you need a new one, Hostinger supports either an independent subdomain website or a subdomain inside an existing website. For this app, the cleaner setup is an independent website/subdomain because it gets its own web root.

Example:

```text
write.yourdomain.com
```

## Step 2 — Find the SSH command

In Hostinger hPanel, open the website/subdomain dashboard and find SSH Access.

Hostinger usually shows a command similar to:

```bash
ssh -p 65002 u123456789@123.123.123.123
```

Break it into:

```text
SSH_HOST=123.123.123.123
SSH_PORT=65002
SSH_USER=u123456789
```

## Step 3 — Find the remote webroot

From your local terminal or Cursor terminal:

```bash
ssh -p 65002 u123456789@123.123.123.123 'find ~/domains -maxdepth 3 -type d -name public_html -print'
```

You should see paths like:

```text
/home/u123456789/domains/write.yourdomain.com/public_html
/home/u123456789/domains/yourdomain.com/public_html
```

Use the one for the subdomain where you want this app.

## Step 4 — Create the database in Hostinger hPanel

In Hostinger:

```text
Websites → Manage → Databases → Management / MySQL Databases → Create database
```

Use simple names; Hostinger may add its required prefix automatically:

```text
Database name: nbb_dialogue
Database user: nbb_user
Password: create a strong password
```

Save the full final values:

```text
DB host: usually localhost
DB name: u123456789_nbb_dialogue
DB user: u123456789_nbb_user
DB password: the exact password
```

## Step 5 — Create your local deploy file

In Cursor terminal, from the project folder:

```bash
cp deploy/hostinger.env.example deploy/hostinger.env
```

Open:

```text
deploy/hostinger.env
```

Fill only these values:

```bash
SSH_HOST="PASTE_HOST_OR_IP_HERE"
SSH_PORT="65002"
SSH_USER="u123456789"
REMOTE_WEBROOT="/home/u123456789/domains/write.yourdomain.com/public_html"
SITE_URL="https://write.yourdomain.com"

NBB_DB_HOST="localhost"
NBB_DB_NAME="u123456789_nbb_dialogue"
NBB_DB_USER="u123456789_nbb_user"
NBB_DB_PASS="PASTE_DATABASE_PASSWORD_HERE"

NBB_ADMIN_EMAIL="you@example.com"
NBB_ADMIN_PASSWORD="CREATE_A_SITE_ADMIN_PASSWORD"
```

Do not paste `hostinger.env` into ChatGPT. It contains secrets.

## Step 6 — Deploy

Run:

```bash
bash scripts/deploy_hostinger_ssh.sh deploy/hostinger.env
```

For this repository's configured production domain, prefer:

```bash
bash scripts/deploy_nnb_choirbuddy.sh
```

That wrapper validates that `deploy/hostinger.env` points at `https://nnb.choirbuddy.com` before deploying.

To verify the target without changing production:

```bash
DRY_RUN=1 bash scripts/deploy_nnb_choirbuddy.sh
```

The script should print something like:

```text
Installation complete.
NBB Action token: ...
Login URL: https://write.yourdomain.com/
```

Copy the NBB Action token. You will use it in the Custom GPT Action auth.

## Step 7 — Fetch the token later if needed

```bash
bash scripts/fetch_remote_secrets.sh deploy/hostinger.env
```

## Step 8 — Test the remote Actions

```bash
bash scripts/test_remote_after_deploy.sh deploy/hostinger.env
```

This tests:

```text
/api/ping.php
/api/get-current-writing-packet.php?mode=thin
```

## Step 9 — Set up the Custom GPT

For the current production setup, use the Cloudflare Worker route in:

```text
docs/10_CLOUDFLARE_GPT_PROXY.md
```

The working GPT Action schema is:

```text
gpt/ACTIONS_OPENAPI_WORKER_CUSTOM_HEADER.yaml
```

Authentication is:

```text
API Key / Custom / X-NBB-Action-Token
```

Test with:

```text
Run the action health check.
```

## Redeploying later

After you edit files in Cursor, run:

```bash
bash scripts/deploy_hostinger_ssh.sh deploy/hostinger.env
```

For `nnb.choirbuddy.com`, run:

```bash
bash scripts/deploy_nnb_choirbuddy.sh
```

The script backs up the current remote site before replacing files. It preserves:

```text
private/config.local.php
private/SECRETS_DO_NOT_SHARE.txt
```

It does **not** wipe the database.

## Safety notes

- Do not deploy into the main domain if it already hosts WordPress or another site.
- Use a dedicated subdomain.
- Keep `deploy/hostinger.env` local only.
- Keep the NBB Action token private.
- Do not expose `private/` or `sql/` folders publicly; the package includes `.htaccess` blocks.

## Common failures

### `REMOTE_WEBROOT should usually end in public_html`

Use the exact folder returned by:

```bash
ssh -p PORT USER@HOST 'find ~/domains -maxdepth 3 -type d -name public_html -print'
```

### Database login failed

Check the prefixed Hostinger DB name/user. Example:

```text
Wrong: nbb_dialogue
Right: u123456789_nbb_dialogue
```

### PHP command not found

In Hostinger SSH, try:

```bash
which php
php -v
```

If Hostinger exposes a versioned binary, edit the deploy script line `php install/cli_install.php` to that binary, for example `php82 install/cli_install.php`.

### Action unauthorized

Run:

```bash
bash scripts/fetch_remote_secrets.sh deploy/hostinger.env
```

Copy the exact token into GPT Action auth.
