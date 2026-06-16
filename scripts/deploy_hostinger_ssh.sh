#!/usr/bin/env bash
set -Eeuo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
ENV_FILE="${1:-$ROOT/deploy/hostinger.env}"
TS="$(date +%Y%m%d_%H%M%S)"
LOCAL_BUILD_DIR="$ROOT/.dist"
LOCAL_ARCHIVE="$LOCAL_BUILD_DIR/nbb_app_${TS}.tar.gz"

usage() {
  cat <<'HELP'
Usage:
  cp deploy/hostinger.env.example deploy/hostinger.env
  edit deploy/hostinger.env
  bash scripts/deploy_hostinger_ssh.sh deploy/hostinger.env

This uploads the PHP app to Hostinger over SSH/SCP, backs up the existing remote webroot,
extracts the app, optionally runs the CLI installer, and optionally deletes /install.
HELP
}

if [[ "${1:-}" == "--help" || "${1:-}" == "-h" ]]; then
  usage
  exit 0
fi

if [[ ! -f "$ENV_FILE" ]]; then
  echo "Missing env file: $ENV_FILE" >&2
  echo "Create it from deploy/hostinger.env.example first." >&2
  exit 1
fi

# shellcheck disable=SC1090
source "$ENV_FILE"

required() {
  local key="$1"
  if [[ -z "${!key:-}" ]]; then
    echo "Missing required setting in $ENV_FILE: $key" >&2
    exit 1
  fi
}

required SSH_HOST
required SSH_PORT
required SSH_USER
required REMOTE_WEBROOT
required SITE_URL

RUN_REMOTE_INSTALL="${RUN_REMOTE_INSTALL:-1}"
REMOTE_INSTALL_ARGS="${REMOTE_INSTALL_ARGS:-}"
DELETE_INSTALL_AFTER_INSTALL="${DELETE_INSTALL_AFTER_INSTALL:-1}"
ALLOW_NON_PUBLIC_HTML="${ALLOW_NON_PUBLIC_HTML:-0}"
REMOTE_BACKUP_DIR="${REMOTE_BACKUP_DIR:-}"
SSH_KEY="${SSH_KEY:-}"

if [[ "$REMOTE_WEBROOT" == "/" || "$REMOTE_WEBROOT" == "$HOME" || "$REMOTE_WEBROOT" == "/home" ]]; then
  echo "REMOTE_WEBROOT is unsafe: $REMOTE_WEBROOT" >&2
  exit 1
fi

if [[ "$ALLOW_NON_PUBLIC_HTML" != "1" && "$REMOTE_WEBROOT" != */public_html ]]; then
  echo "REMOTE_WEBROOT should usually end in public_html on Hostinger." >&2
  echo "Current value: $REMOTE_WEBROOT" >&2
  echo "Set ALLOW_NON_PUBLIC_HTML=1 only if you intentionally deploy elsewhere." >&2
  exit 1
fi

SSH_OPTS=(-p "$SSH_PORT")
SCP_OPTS=(-P "$SSH_PORT")
if [[ -n "$SSH_KEY" ]]; then
  SSH_OPTS+=(-i "$SSH_KEY")
  SCP_OPTS+=(-i "$SSH_KEY")
fi

SSH_TARGET="$SSH_USER@$SSH_HOST"
REMOTE_TMP="/tmp/nbb_app_${TS}.tar.gz"

mkdir -p "$LOCAL_BUILD_DIR"

echo "== Packaging app =="
tar \
  --exclude './private/config.local.php' \
  --exclude './private/SECRETS_DO_NOT_SHARE.txt' \
  -czf "$LOCAL_ARCHIVE" -C "$ROOT/app" .
ls -lh "$LOCAL_ARCHIVE"

echo "== Checking SSH connection =="
ssh "${SSH_OPTS[@]}" "$SSH_TARGET" "echo connected: \$(hostname); php -v | head -n 1"

echo "== Uploading archive =="
scp "${SCP_OPTS[@]}" "$LOCAL_ARCHIVE" "$SSH_TARGET:$REMOTE_TMP"

echo "== Deploying remote app =="
REMOTE_ENV_FILE="/tmp/nbb_install_env_${TS}.sh"
shell_quote() { printf '%q' "$1"; }
{
  printf 'export NBB_DB_HOST=%s\n' "$(shell_quote "${NBB_DB_HOST:-}")"
  printf 'export NBB_DB_NAME=%s\n' "$(shell_quote "${NBB_DB_NAME:-}")"
  printf 'export NBB_DB_USER=%s\n' "$(shell_quote "${NBB_DB_USER:-}")"
  printf 'export NBB_DB_PASS=%s\n' "$(shell_quote "${NBB_DB_PASS:-}")"
  printf 'export NBB_ADMIN_EMAIL=%s\n' "$(shell_quote "${NBB_ADMIN_EMAIL:-}")"
  printf 'export NBB_ADMIN_PASSWORD=%s\n' "$(shell_quote "${NBB_ADMIN_PASSWORD:-}")"
  printf 'export NBB_BASE_URL=%s\n' "$(shell_quote "${SITE_URL%/}")"
  printf 'export NBB_SITE_NAME=%s\n' "$(shell_quote "${NBB_SITE_NAME:-NBB Dialogue Studio}")"
} > "$LOCAL_BUILD_DIR/install_env_${TS}.sh"
scp "${SCP_OPTS[@]}" "$LOCAL_BUILD_DIR/install_env_${TS}.sh" "$SSH_TARGET:$REMOTE_ENV_FILE"
rm -f "$LOCAL_BUILD_DIR/install_env_${TS}.sh"

ssh "${SSH_OPTS[@]}" "$SSH_TARGET" \
  "REMOTE_WEBROOT='$REMOTE_WEBROOT' REMOTE_TMP='$REMOTE_TMP' REMOTE_BACKUP_DIR='$REMOTE_BACKUP_DIR' RUN_REMOTE_INSTALL='$RUN_REMOTE_INSTALL' REMOTE_INSTALL_ARGS='$REMOTE_INSTALL_ARGS' DELETE_INSTALL_AFTER_INSTALL='$DELETE_INSTALL_AFTER_INSTALL' REMOTE_ENV_FILE='$REMOTE_ENV_FILE' bash -s" <<'REMOTE_SCRIPT'
set -Eeuo pipefail

if [[ -z "$REMOTE_BACKUP_DIR" ]]; then
  REMOTE_BACKUP_DIR="$HOME/nbb_dialogue_backups"
fi

mkdir -p "$REMOTE_WEBROOT"
mkdir -p "$REMOTE_BACKUP_DIR"

if [[ "$(find "$REMOTE_WEBROOT" -mindepth 1 -maxdepth 1 2>/dev/null | wc -l | tr -d ' ')" != "0" ]]; then
  BACKUP_FILE="$REMOTE_BACKUP_DIR/public_html_backup_$(date +%Y%m%d_%H%M%S).tar.gz"
  echo "Backing up current webroot to $BACKUP_FILE"
  tar -czf "$BACKUP_FILE" -C "$REMOTE_WEBROOT" .
fi

TMP_PRIVATE=""
if [[ -d "$REMOTE_WEBROOT/private" ]]; then
  TMP_PRIVATE="$HOME/.nbb_private_keep_$(date +%Y%m%d_%H%M%S)"
  mkdir -p "$TMP_PRIVATE"
  cp -a "$REMOTE_WEBROOT/private/." "$TMP_PRIVATE/" || true
fi

find "$REMOTE_WEBROOT" -mindepth 1 -maxdepth 1 -exec rm -rf {} +
tar -xzf "$REMOTE_TMP" -C "$REMOTE_WEBROOT"
rm -f "$REMOTE_TMP"

if [[ -n "$TMP_PRIVATE" && -d "$TMP_PRIVATE" ]]; then
  mkdir -p "$REMOTE_WEBROOT/private"
  cp -a "$TMP_PRIVATE/." "$REMOTE_WEBROOT/private/" || true
  rm -rf "$TMP_PRIVATE"
fi

chmod -R u+rwX "$REMOTE_WEBROOT"

if [[ "$RUN_REMOTE_INSTALL" == "1" ]]; then
  if [[ ! -f "$REMOTE_ENV_FILE" ]]; then
    echo "Missing remote install env file: $REMOTE_ENV_FILE" >&2
    exit 1
  fi
  set +u
  . "$REMOTE_ENV_FILE"
  set -u
  rm -f "$REMOTE_ENV_FILE"
  cd "$REMOTE_WEBROOT"
  INSTALL_ARGS=()
  if [[ -n "${REMOTE_INSTALL_ARGS:-}" ]]; then
    # shellcheck disable=SC2206
    INSTALL_ARGS=($REMOTE_INSTALL_ARGS)
  fi
  php install/cli_install.php "${INSTALL_ARGS[@]}"
  if [[ "$DELETE_INSTALL_AFTER_INSTALL" == "1" ]]; then
    rm -rf "$REMOTE_WEBROOT/install"
    echo "Deleted remote /install folder."
  fi
else
  rm -f "$REMOTE_ENV_FILE"
fi

echo "Remote deploy complete: $REMOTE_WEBROOT"
REMOTE_SCRIPT

echo "== Remote deploy finished =="
echo "Site: ${SITE_URL%/}/"
echo "Secrets file on remote: $REMOTE_WEBROOT/private/SECRETS_DO_NOT_SHARE.txt"
echo "Fetch token with: bash scripts/fetch_remote_secrets.sh $ENV_FILE"
