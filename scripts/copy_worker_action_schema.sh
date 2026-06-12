#!/usr/bin/env bash
set -Eeuo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"

WORKER_URL="${1:-}"
if [[ -z "$WORKER_URL" ]]; then
  cat >&2 <<'HELP'
Usage:
  bash scripts/copy_worker_action_schema.sh https://your-worker.your-subdomain.workers.dev

This copies the GPT Action schema with the server URL replaced by your
Cloudflare Worker URL.
HELP
  exit 1
fi

WORKER_URL="${WORKER_URL%/}"
if [[ "$WORKER_URL" != https://* ]]; then
  echo "Worker URL must start with https://" >&2
  exit 1
fi

TMP_FILE="$(mktemp)"
trap 'rm -f "$TMP_FILE"' EXIT

perl -0pe "s#https://api\\.nnb\\.choirbuddy\\.com#$WORKER_URL#g; s#Dedicated machine API subdomain, no trailing slash\\.#Cloudflare Worker proxy, no trailing slash.#g" \
  "$ROOT/gpt/ACTIONS_OPENAPI_API_SUBDOMAIN.yaml" > "$TMP_FILE"

if command -v pbcopy >/dev/null 2>&1; then
  pbcopy < "$TMP_FILE"
  echo "Copied Worker Action schema to clipboard for: $WORKER_URL"
else
  cat "$TMP_FILE"
fi
