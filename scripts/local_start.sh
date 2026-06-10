#!/usr/bin/env bash
set -Eeuo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
# shellcheck source=local_common.sh
source "$SCRIPT_DIR/local_common.sh"

DB_ONLY=0
if [[ "${1:-}" == "--db-only" ]]; then
  DB_ONLY=1
fi

need_bin php "$PHP_BIN"
start_mysql
provision_database
write_app_config
write_local_env

if [[ "$DB_ONLY" == "1" ]]; then
  print_local_details
  exit 0
fi

if is_php_running; then
  echo "PHP dev server is already running on $BASE_URL"
else
  echo "Starting PHP dev server on $BASE_URL"
  if [[ -n "$SCREEN_BIN" ]]; then
    "$SCREEN_BIN" -S "$PHP_SCREEN_NAME" -X quit >/dev/null 2>&1 || true
    "$SCREEN_BIN" -dmS "$PHP_SCREEN_NAME" bash -lc "cd $(shell_quote "$ROOT/app") && exec $(shell_quote "$PHP_BIN") -S $(shell_quote "$APP_HOST:$APP_PORT") -t $(shell_quote "$ROOT/app") >> $(shell_quote "$PHP_LOG") 2>&1"
    sleep 1
    pgrep -f "$PHP_BIN -S $APP_HOST:$APP_PORT" | head -1 > "$PHP_PID" || true
  else
    cd "$ROOT/app"
    nohup "$PHP_BIN" -S "$APP_HOST:$APP_PORT" -t "$ROOT/app" < /dev/null > "$PHP_LOG" 2>&1 &
    echo $! > "$PHP_PID"
    cd "$ROOT"
  fi
  sleep 2
  is_php_running || fail "PHP dev server did not start. See $PHP_LOG"
fi

print_local_details
