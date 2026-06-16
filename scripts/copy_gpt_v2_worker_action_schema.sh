#!/usr/bin/env bash
set -Eeuo pipefail
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
SCHEMA="$ROOT/custom-gpt-v2/openapi.actions.yaml"

if [[ ! -f "$SCHEMA" ]]; then
  echo "Missing schema file: $SCHEMA" >&2
  exit 1
fi

if command -v pbcopy >/dev/null 2>&1; then
  pbcopy < "$SCHEMA"
  echo "Copied GPT v2 Worker Action schema to clipboard."
else
  cat "$SCHEMA"
fi
