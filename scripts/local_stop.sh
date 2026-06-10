#!/usr/bin/env bash
set -Eeuo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
# shellcheck source=local_common.sh
source "$SCRIPT_DIR/local_common.sh"

if is_php_running; then
  echo "Stopping PHP dev server"
  if [[ -n "$SCREEN_BIN" ]] && "$SCREEN_BIN" -ls 2>/dev/null | grep -q "[.]$PHP_SCREEN_NAME[[:space:]]"; then
    "$SCREEN_BIN" -S "$PHP_SCREEN_NAME" -X quit >/dev/null 2>&1 || true
  fi
  if [[ -f "$PHP_PID" ]] && kill -0 "$(cat "$PHP_PID")" >/dev/null 2>&1; then
    kill "$(cat "$PHP_PID")"
  fi
  rm -f "$PHP_PID"
else
  echo "PHP dev server is not running"
fi

if is_mysql_running; then
  echo "Stopping local MySQL"
  "$MYSQLADMIN_BIN" --protocol=socket --socket="$MYSQL_SOCKET" -uroot shutdown
  rm -f "$MYSQL_PID"
else
  echo "Local MySQL is not running"
fi
