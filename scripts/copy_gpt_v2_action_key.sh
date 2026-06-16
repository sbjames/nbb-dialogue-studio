#!/usr/bin/env bash
set -Eeuo pipefail
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
ENV_FILE="${1:-$ROOT/deploy/hostinger.env}"

SECRET_TEXT="$(bash "$ROOT/scripts/fetch_remote_secrets.sh" "$ENV_FILE")"
TOKEN="$(printf '%s\n' "$SECRET_TEXT" | awk -F': ' '/GPT v2 Action key:/ {token=$2} END {print token}')"

if [[ -z "$TOKEN" || "$TOKEN" == "unchanged"* ]]; then
  echo "Could not read the live GPT v2 Action key." >&2
  echo "Open the site admin page, click GPT v2 Runtime, and generate a v2 key." >&2
  exit 1
fi

printf '%s' "$TOKEN" | pbcopy
echo "Copied GPT v2 Action key to clipboard: [redacted]"
