# Checks

Generated package: SSH-first Hostinger deployment revision.

## Local checks run

```text
bash scripts/test_all.sh
```

Result:

```text
PHP syntax check: passed
Bash syntax check: passed
OpenAPI/static contract check: passed, 15 endpoints
SQL safety check: passed
```

The bash syntax check includes:

```text
scripts/local_start.sh
scripts/local_pull_live_data.sh
scripts/local_stop.sh
scripts/deploy_nnb_choirbuddy.sh
```

## Remote checks included

After filling `deploy/hostinger.env` and deploying:

```bash
bash scripts/test_remote_after_deploy.sh deploy/hostinger.env
```

This tests:

```text
/api/ping.php
/api/get-current-writing-packet.php?mode=thin
```

Remote checks require your real SSH credentials, domain, database, and generated Action Bearer token.

## Local development checks

Local UI development can be checked with:

```bash
scripts/local_start.sh
scripts/local_pull_live_data.sh
```

Expected local URL:

```text
http://127.0.0.1:47071
```
