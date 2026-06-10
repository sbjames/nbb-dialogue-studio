#!/usr/bin/env bash
set -Eeuo pipefail
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
ENV_FILE="${1:-$ROOT/deploy/hostinger.env}"
if [[ ! -f "$ENV_FILE" ]]; then
  echo "Missing env file: $ENV_FILE" >&2
  exit 1
fi
# shellcheck disable=SC1090
source "$ENV_FILE"
: "${SSH_HOST:?Missing SSH_HOST}"
: "${SSH_PORT:?Missing SSH_PORT}"
: "${SSH_USER:?Missing SSH_USER}"
: "${REMOTE_WEBROOT:?Missing REMOTE_WEBROOT}"
SSH_OPTS=(-p "$SSH_PORT")
if [[ -n "${SSH_KEY:-}" ]]; then SSH_OPTS+=(-i "$SSH_KEY"); fi
ssh "${SSH_OPTS[@]}" "$SSH_USER@$SSH_HOST" "cat '$REMOTE_WEBROOT/private/SECRETS_DO_NOT_SHARE.txt'"
