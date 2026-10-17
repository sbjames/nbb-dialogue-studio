# Local Development

This repo includes a self-contained local MySQL setup for UI development on this Mac.

It uses the same PHP app and MySQL schema as Hostinger, but runs everything on project-local ports and stores generated local files under `.local-dev/`.

## Start the app

```bash
scripts/local_start.sh
```

This creates or starts:

```text
.local-dev/mysql-data/
app/private/config.local.php
```

The app runs on a deliberately non-common port:

```text
http://127.0.0.1:47071
```

Local app login:

```text
Username: admin
Password: admin123
```

Local database credentials:

```text
Host: 127.0.0.1
Port: 47072
Database: nbb_dialogue_local
Username: nbb_local_user
Password: NbbLocalDev_2026
```

Local GPT Action bearer token:

```text
local-action-token-nbb-2026
```

## Pull live data into local

```bash
scripts/local_pull_live_data.sh
```

By default this reads the live SSH and database settings from:

```text
deploy/hostinger.env
```

It dumps the remote database over SSH, replaces the local `nbb_dialogue_local` database, reapplies the local login/token/base URL, and saves a copy of the dump under `.local-dev/live-dumps/`.

## Stop local services

```bash
scripts/local_stop.sh
```

Logs and generated files live under `.local-dev/`.

## Clear generated clutter

Preview old deployment packages, test reports, and OS metadata with:

```bash
bash scripts/clean_local.sh
```

Add `--apply` to remove the listed items. This keeps `.local-dev/` (including the database and saved dumps), exports, secrets, and installed test tools. Avoid running cleanup during deployment or browser tests.

## Deploying after local UI work

Local development and production deployment are separate.

Deploy the app to `nnb.choirbuddy.com` with:

```bash
bash scripts/deploy_nnb_choirbuddy.sh
```

The deploy script packages `app/`, preserves the remote `private/` folder, and does not deploy `.local-dev/`.
