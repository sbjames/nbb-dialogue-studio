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
: "${SITE_URL:?Missing SITE_URL}"

TOKEN="${ACTION_TOKEN:-}"
if [[ -z "$TOKEN" ]]; then
  if [[ -z "${SSH_HOST:-}" || -z "${SSH_PORT:-}" || -z "${SSH_USER:-}" || -z "${REMOTE_WEBROOT:-}" ]]; then
    echo "ACTION_TOKEN is blank and SSH settings are incomplete, so token cannot be fetched." >&2
    exit 1
  fi
  SSH_OPTS=(-p "$SSH_PORT")
  if [[ -n "${SSH_KEY:-}" ]]; then SSH_OPTS+=(-i "$SSH_KEY"); fi
  SECRET_TEXT="$(ssh "${SSH_OPTS[@]}" "$SSH_USER@$SSH_HOST" "cat '$REMOTE_WEBROOT/private/SECRETS_DO_NOT_SHARE.txt'" || true)"
  TOKEN="$(printf '%s\n' "$SECRET_TEXT" | awk -F': ' '/Action Bearer token:/ {print $2; exit}')"
fi

if [[ -z "$TOKEN" || "$TOKEN" == "unchanged" ]]; then
  echo "Could not determine Action Bearer token. Put it in ACTION_TOKEN inside deploy/hostinger.env." >&2
  exit 1
fi

BASE="${SITE_URL%/}"
echo "Testing $BASE/api/ping.php"
curl -fsS -H "Authorization: Bearer $TOKEN" "$BASE/api/ping.php" | python3 -m json.tool

echo "Testing $BASE/api/get-current-writing-packet.php?mode=thin"
curl -fsS -H "Authorization: Bearer $TOKEN" "$BASE/api/get-current-writing-packet.php?mode=thin" | python3 -m json.tool >/tmp/nbb_remote_packet.json
python3 - <<'PY'
import json
from pathlib import Path
p = Path('/tmp/nbb_remote_packet.json')
data = json.loads(p.read_text())
print('Writing packet keys:', ', '.join(sorted(data.keys())[:20]))
print('Remote action test passed.')
PY
