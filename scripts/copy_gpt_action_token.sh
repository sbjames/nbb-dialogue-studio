#!/usr/bin/env bash
set -Eeuo pipefail
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
ENV_FILE="${1:-$ROOT/deploy/hostinger.env}"

SECRET_TEXT="$(bash "$ROOT/scripts/fetch_remote_secrets.sh" "$ENV_FILE")"
TOKEN="$(printf '%s\n' "$SECRET_TEXT" | awk -F': ' '/Action Bearer token:/ {print $2; exit}')"

if [[ -z "$TOKEN" || "$TOKEN" == "unchanged"* ]]; then
  echo "Could not read the live Action token." >&2
  exit 1
fi

printf '%s' "$TOKEN" | pbcopy
echo "Copied Action token to clipboard: [redacted]"
