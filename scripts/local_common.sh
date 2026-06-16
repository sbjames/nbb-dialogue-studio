#!/usr/bin/env bash

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
LOCAL_DIR="$ROOT/.local-dev"
RUN_DIR="$LOCAL_DIR/run"
LOG_DIR="$LOCAL_DIR/logs"
DUMP_DIR="$LOCAL_DIR/live-dumps"
MYSQL_DATA_DIR="$LOCAL_DIR/mysql-data"
MYSQL_SOCKET="$RUN_DIR/mysql.sock"
MYSQL_PID="$RUN_DIR/mysql.pid"
PHP_PID="$RUN_DIR/php.pid"
MYSQL_LOG="$LOG_DIR/mysql.log"
PHP_LOG="$LOG_DIR/php.log"

APP_HOST="${APP_HOST:-127.0.0.1}"
APP_PORT="${APP_PORT:-47071}"
DB_HOST="${DB_HOST:-127.0.0.1}"
DB_PORT="${DB_PORT:-47072}"
DB_NAME="${DB_NAME:-nbb_dialogue_local}"
DB_USER="${DB_USER:-nbb_local_user}"
DB_PASS="${DB_PASS:-NbbLocalDev_2026}"
ADMIN_EMAIL="${ADMIN_EMAIL:-local@nbb.test}"
ADMIN_PASSWORD="${ADMIN_PASSWORD:-NbbUiLocal_2026}"
ACTION_TOKEN="${ACTION_TOKEN:-local-action-token-nbb-2026}"
GPT_V2_KEY="${GPT_V2_KEY:-local-gpt-v2-key-nbb-2026}"
SITE_NAME="${SITE_NAME:-NBB Dialogue Studio Local}"
BASE_URL="${BASE_URL:-http://$APP_HOST:$APP_PORT}"

MYSQL_BIN="${MYSQL_BIN:-$(command -v mysql || true)}"
MYSQLADMIN_BIN="${MYSQLADMIN_BIN:-$(command -v mysqladmin || true)}"
MYSQLD_BIN="${MYSQLD_BIN:-$(command -v mysqld || true)}"
PHP_BIN="${PHP_BIN:-$(command -v php || true)}"
SCREEN_BIN="${SCREEN_BIN:-$(command -v screen || true)}"
PHP_SCREEN_NAME="${PHP_SCREEN_NAME:-nbb_dialogue_studio_local}"

mkdir -p "$LOCAL_DIR" "$RUN_DIR" "$LOG_DIR" "$DUMP_DIR"

fail() {
  echo "ERROR: $*" >&2
  exit 1
}

need_bin() {
  local name="$1"
  local path="$2"
  [[ -n "$path" && -x "$path" ]] || fail "Missing executable: $name"
}

mysql_root() {
  "$MYSQL_BIN" --protocol=socket --socket="$MYSQL_SOCKET" -uroot "$@"
}

mysql_app() {
  MYSQL_PWD="$DB_PASS" "$MYSQL_BIN" --protocol=tcp -h"$DB_HOST" -P"$DB_PORT" -u"$DB_USER" "$@"
}

is_mysql_running() {
  [[ -S "$MYSQL_SOCKET" ]] && "$MYSQLADMIN_BIN" --protocol=socket --socket="$MYSQL_SOCKET" -uroot ping >/dev/null 2>&1
}

is_php_running() {
  if [[ -f "$PHP_PID" ]] && kill -0 "$(cat "$PHP_PID")" >/dev/null 2>&1; then
    return 0
  fi
  if command -v lsof >/dev/null 2>&1 && lsof -nP -iTCP:"$APP_PORT" -sTCP:LISTEN 2>/dev/null | grep -q "$APP_PORT"; then
    return 0
  fi
  if [[ -n "$SCREEN_BIN" ]] && "$SCREEN_BIN" -ls 2>/dev/null | grep -q "[.]$PHP_SCREEN_NAME[[:space:]]"; then
    return 0
  fi
  return 1
}

sql_quote() {
  local value="$1"
  value="${value//\\/\\\\}"
  value="${value//\'/\'\'}"
  printf "'%s'" "$value"
}

shell_quote() {
  local value="$1"
  value="${value//\'/\'\\\'\'}"
  printf "'%s'" "$value"
}

hash_password() {
  "$PHP_BIN" -r 'echo password_hash($argv[1], PASSWORD_DEFAULT);' "$1"
}

write_local_env() {
  cat > "$LOCAL_DIR/local.env" <<ENV
APP_URL=$BASE_URL
APP_HOST=$APP_HOST
APP_PORT=$APP_PORT
DB_HOST=$DB_HOST
DB_PORT=$DB_PORT
DB_NAME=$DB_NAME
DB_USER=$DB_USER
DB_PASS=$DB_PASS
ADMIN_EMAIL=$ADMIN_EMAIL
ADMIN_PASSWORD=$ADMIN_PASSWORD
ACTION_TOKEN=$ACTION_TOKEN
GPT_V2_KEY=$GPT_V2_KEY
ENV
  chmod 600 "$LOCAL_DIR/local.env"
}

write_app_config() {
  mkdir -p "$ROOT/app/private"
  "$PHP_BIN" -r '
  $config = [
      "db_host" => $argv[1] . ";port=" . $argv[2],
      "db_name" => $argv[3],
      "db_user" => $argv[4],
      "db_pass" => $argv[5],
      "debug" => true,
  ];
  file_put_contents($argv[6], "<?php\nreturn " . var_export($config, true) . ";\n");
  chmod($argv[6], 0600);
  ' "$DB_HOST" "$DB_PORT" "$DB_NAME" "$DB_USER" "$DB_PASS" "$ROOT/app/private/config.local.php"
}

start_mysql() {
  need_bin mysql "$MYSQL_BIN"
  need_bin mysqladmin "$MYSQLADMIN_BIN"
  need_bin mysqld "$MYSQLD_BIN"

  if [[ ! -d "$MYSQL_DATA_DIR/mysql" ]]; then
    echo "Initializing local MySQL data directory at $MYSQL_DATA_DIR"
    "$MYSQLD_BIN" --initialize-insecure --datadir="$MYSQL_DATA_DIR" --log-error="$MYSQL_LOG"
  fi

  if ! is_mysql_running; then
    echo "Starting local MySQL on $DB_HOST:$DB_PORT"
    "$MYSQLD_BIN" \
      --datadir="$MYSQL_DATA_DIR" \
      --bind-address="$DB_HOST" \
      --port="$DB_PORT" \
      --socket="$MYSQL_SOCKET" \
      --pid-file="$MYSQL_PID" \
      --log-error="$MYSQL_LOG" \
      --mysqlx=OFF \
      --daemonize

    for _ in {1..60}; do
      if is_mysql_running; then
        break
      fi
      sleep 0.5
    done
  fi

  is_mysql_running || fail "Local MySQL did not start. See $MYSQL_LOG"
}

provision_database() {
  local q_db q_user q_pass admin_hash action_hash gpt_v2_hash q_admin_email q_admin_hash q_action_hash q_gpt_v2_hash q_base_url q_site_name
  q_db="$(sql_quote "$DB_NAME")"
  q_user="$(sql_quote "$DB_USER")"
  q_pass="$(sql_quote "$DB_PASS")"
  admin_hash="$(hash_password "$ADMIN_PASSWORD")"
  action_hash="$(hash_password "$ACTION_TOKEN")"
  gpt_v2_hash="$(hash_password "$GPT_V2_KEY")"
  q_admin_email="$(sql_quote "$ADMIN_EMAIL")"
  q_admin_hash="$(sql_quote "$admin_hash")"
  q_action_hash="$(sql_quote "$action_hash")"
  q_gpt_v2_hash="$(sql_quote "$gpt_v2_hash")"
  q_base_url="$(sql_quote "$BASE_URL")"
  q_site_name="$(sql_quote "$SITE_NAME")"

  mysql_root <<SQL
CREATE DATABASE IF NOT EXISTS \`$DB_NAME\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS $q_user@'127.0.0.1' IDENTIFIED BY $q_pass;
CREATE USER IF NOT EXISTS $q_user@'localhost' IDENTIFIED BY $q_pass;
ALTER USER $q_user@'127.0.0.1' IDENTIFIED BY $q_pass;
ALTER USER $q_user@'localhost' IDENTIFIED BY $q_pass;
GRANT ALL PRIVILEGES ON \`$DB_NAME\`.* TO $q_user@'127.0.0.1';
GRANT ALL PRIVILEGES ON \`$DB_NAME\`.* TO $q_user@'localhost';
FLUSH PRIVILEGES;
SQL

  if ! mysql_app "$DB_NAME" -e "SHOW TABLES LIKE 'users';" | grep -q users; then
    echo "Applying schema and seed data to $DB_NAME"
    mysql_app "$DB_NAME" < "$ROOT/app/sql/schema.sql"
    mysql_app "$DB_NAME" < "$ROOT/app/sql/seeds.sql"
  fi

  mysql_app "$DB_NAME" <<SQL
INSERT INTO users (email, password_hash, display_name)
VALUES ($q_admin_email, $q_admin_hash, 'Local Writer')
ON DUPLICATE KEY UPDATE password_hash=VALUES(password_hash), display_name=VALUES(display_name);

INSERT INTO settings (setting_key, setting_value) VALUES
('base_url', $q_base_url),
('site_name', $q_site_name),
('action_token_hash', $q_action_hash),
('gpt_v2_key_hash', $q_gpt_v2_hash)
ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value);
SQL
}

print_local_details() {
  cat <<DETAILS

Local NBB Dialogue Studio
URL:             $BASE_URL
Admin email:     $ADMIN_EMAIL
Admin password:  $ADMIN_PASSWORD
Action token:    $ACTION_TOKEN
GPT v2 key:      $GPT_V2_KEY

Local database
Host:            $DB_HOST
Port:            $DB_PORT
Database:        $DB_NAME
Username:        $DB_USER
Password:        $DB_PASS

Logs:
PHP:             $PHP_LOG
MySQL:           $MYSQL_LOG
DETAILS
}
