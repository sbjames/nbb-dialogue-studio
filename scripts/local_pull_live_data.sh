#!/usr/bin/env bash
set -Eeuo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
# shellcheck source=local_common.sh
source "$SCRIPT_DIR/local_common.sh"

ENV_FILE="${1:-$ROOT/deploy/hostinger.env}"
[[ -f "$ENV_FILE" ]] || fail "Missing live env file: $ENV_FILE"

LOCAL_ACTION_TOKEN="$ACTION_TOKEN"

# shellcheck disable=SC1090
source "$ENV_FILE"

ACTION_TOKEN="$LOCAL_ACTION_TOKEN"

: "${SSH_HOST:?Missing SSH_HOST in $ENV_FILE}"
: "${SSH_PORT:?Missing SSH_PORT in $ENV_FILE}"
: "${SSH_USER:?Missing SSH_USER in $ENV_FILE}"
: "${NBB_DB_HOST:?Missing NBB_DB_HOST in $ENV_FILE}"
: "${NBB_DB_NAME:?Missing NBB_DB_NAME in $ENV_FILE}"
: "${NBB_DB_USER:?Missing NBB_DB_USER in $ENV_FILE}"
: "${NBB_DB_PASS:?Missing NBB_DB_PASS in $ENV_FILE}"

need_bin mysql "$MYSQL_BIN"
need_bin php "$PHP_BIN"
start_mysql

SSH_OPTS=(-p "$SSH_PORT")
if [[ -n "${SSH_KEY:-}" ]]; then
  SSH_OPTS+=(-i "$SSH_KEY")
fi

STAMP="$(date +%Y%m%d-%H%M%S)"
DUMP_FILE="$DUMP_DIR/live-$STAMP.sql"

echo "Pulling live database '$NBB_DB_NAME' from $SSH_USER@$SSH_HOST"
ssh "${SSH_OPTS[@]}" "$SSH_USER@$SSH_HOST" \
  "NBB_DB_HOST=$(shell_quote "$NBB_DB_HOST") NBB_DB_NAME=$(shell_quote "$NBB_DB_NAME") NBB_DB_USER=$(shell_quote "$NBB_DB_USER") NBB_DB_PASS=$(shell_quote "$NBB_DB_PASS") bash -s" > "$DUMP_FILE" <<'REMOTE'
set -Eeuo pipefail
tmp="$(mktemp "${TMPDIR:-/tmp}/nbb-mysql.XXXXXX")"
cleanup() { rm -f "$tmp"; }
trap cleanup EXIT
chmod 600 "$tmp"
cat > "$tmp" <<EOF
[client]
host=$NBB_DB_HOST
user=$NBB_DB_USER
password=$NBB_DB_PASS
EOF
mysqldump --defaults-extra-file="$tmp" --single-transaction --quick --skip-lock-tables "$NBB_DB_NAME"
REMOTE

[[ -s "$DUMP_FILE" ]] || fail "Live dump is empty: $DUMP_FILE"

echo "Replacing local database '$DB_NAME' with live data"
mysql_root <<SQL
DROP DATABASE IF EXISTS \`$DB_NAME\`;
CREATE DATABASE \`$DB_NAME\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
SQL

mysql_app "$DB_NAME" < "$DUMP_FILE"
provision_database
write_app_config
write_local_env

echo "Live data imported. Refresh $BASE_URL to see it in the app."
echo "Dump saved to $DUMP_FILE"
print_local_details
