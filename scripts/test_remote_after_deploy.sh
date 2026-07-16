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

PUBLIC_PROBE_OUTPUT="/tmp/nbb_remote_public_probe_v4.json"
PUBLIC_PROBE_STATUS="$(curl -sS -o "$PUBLIC_PROBE_OUTPUT" -w '%{http_code}' "$BASE/gpt-public-probe-v4.php")"
python3 - "$PUBLIC_PROBE_STATUS" "$PUBLIC_PROBE_OUTPUT" <<'PY'
import json
import sys
from pathlib import Path

status, path = sys.argv[1:3]
try:
    data = json.loads(Path(path).read_text())
except Exception as exc:
    print(f"FAIL public-probe-v4: status={status} response is not JSON ({exc})", file=sys.stderr)
    sys.exit(1)

if status != "200" or data.get("ok") is not True:
    print(f"FAIL public-probe-v4: status={status} ok={data.get('ok')}", file=sys.stderr)
    sys.exit(1)

print(f"OK public-probe-v4: status={status} probe={data.get('probe', '')}")
PY

request_json() {
  local name="$1"
  local url="$2"
  local header_name="${3:-Authorization}"
  local header_value="${4:-Bearer $TOKEN}"
  local output="/tmp/nbb_remote_${name//[^A-Za-z0-9]/_}.json"
  local status
  status="$(curl -sS -o "$output" -w '%{http_code}' -H "$header_name: $header_value" "$url")"
  python3 - "$name" "$status" "$output" <<'PY'
import json
import sys
from pathlib import Path

name, status, path = sys.argv[1:4]
data = json.loads(Path(path).read_text())
if status != "200" or not data.get("ok"):
    print(f"FAIL {name}: status={status} ok={data.get('ok')} error={data.get('error', '')}", file=sys.stderr)
    sys.exit(1)

parts = [f"OK {name}: status={status}"]
scene = data.get("scene") or data.get("scene_packet", {}).get("scene") or {}
if scene.get("title"):
    parts.append(f"scene={scene['title']}")
if "active_scene_id" in data:
    parts.append(f"active_scene_id={data['active_scene_id']}")
if "recipes" in data:
    parts.append(f"recipes={len(data['recipes'])}")
current_dialogue = data.get("current_dialogue") or {}
if current_dialogue.get("lines") is not None:
    parts.append(f"dialogue_lines={len(current_dialogue['lines'])}")
focused_exchange = data.get("focused_exchange") or {}
if focused_exchange.get("label"):
    parts.append(f"exchange={focused_exchange['label']}")
if "exchange_summaries" in data:
    parts.append(f"exchange_summaries={len(data['exchange_summaries'])}")
current_exchange_dialogue = data.get("current_exchange_dialogue") or {}
if current_exchange_dialogue.get("lines") is not None:
    parts.append(f"exchange_lines={len(current_exchange_dialogue['lines'])}")
print(" ".join(parts))
PY
}

echo "Testing auth rejection"
NO_AUTH_STATUS="$(curl -sS -o /tmp/nbb_remote_no_auth.json -w '%{http_code}' "$BASE/api/ping.php")"
BAD_AUTH_STATUS="$(curl -sS -o /tmp/nbb_remote_bad_auth.json -w '%{http_code}' -H "Authorization: Bearer deliberately-wrong" "$BASE/api/ping.php")"
[[ "$NO_AUTH_STATUS" == "401" ]] || { echo "Expected missing-token request to return 401, got $NO_AUTH_STATUS" >&2; exit 1; }
[[ "$BAD_AUTH_STATUS" == "401" ]] || { echo "Expected bad-token request to return 401, got $BAD_AUTH_STATUS" >&2; exit 1; }
echo "OK auth rejection: missing-token=401 bad-token=401"

request_json "ping" "$BASE/api/ping.php"
request_json "ping-custom-header" "$BASE/api/ping.php" "X-NBB-Action-Token" "$TOKEN"
request_json "current-thin" "$BASE/api/get-current-writing-packet.php?mode=thin"
request_json "current-normal" "$BASE/api/get-current-writing-packet.php?mode=normal"
request_json "current-deep" "$BASE/api/get-current-writing-packet.php?mode=deep"
request_json "scene-2-thin" "$BASE/api/get-writing-packet.php?scene_id=2&mode=thin"
request_json "recipes" "$BASE/api/get-recipes.php"
request_json "exchange-1" "$BASE/api/get-exchange-writing-packet.php?scene_id=2&exchange_order=1&mode=normal"
request_json "exchange-2" "$BASE/api/get-exchange-writing-packet.php?scene_id=2&exchange_order=2&mode=normal"
request_json "exchange-3" "$BASE/api/get-exchange-writing-packet.php?scene_id=2&exchange_order=3&mode=normal"

echo "Remote action test passed."
