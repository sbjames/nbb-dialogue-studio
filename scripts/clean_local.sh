#!/usr/bin/env bash
set -euo pipefail
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
MODE="${1:---dry-run}"

case "$MODE" in
  --dry-run|--apply) ;;
  -h|--help)
    echo "Usage: bash scripts/clean_local.sh [--dry-run|--apply]"
    echo "Clears generated deployment packages, test reports, and OS metadata."
    echo "Keeps .local-dev, databases, backups, exports, secrets, and installed tools."
    exit 0
    ;;
  *) echo "Unknown option: $MODE" >&2; exit 1 ;;
esac
if [[ "$#" -gt 1 ]]; then
  echo "Expected at most one option." >&2
  exit 1
fi

COUNT=0
remove_generated() {
  local target="$1"
  echo "${target#"$ROOT/"}"
  if [[ "$MODE" == "--apply" ]]; then
    rm -rf -- "$target"
  fi
  COUNT=$((COUNT + 1))
}

shopt -s nullglob
if [[ -L "$ROOT/.dist" ]]; then
  echo "Refusing to clean a linked .dist directory." >&2
  exit 1
fi
for archive in "$ROOT"/.dist/nbb_app_*.tar.gz; do
  if [[ -f "$archive" && ! -L "$archive" ]]; then
    remove_generated "$archive"
  fi
done

for report in "$ROOT/test-results" "$ROOT/playwright-report"; do
  if [[ -e "$report" || -L "$report" ]]; then
    remove_generated "$report"
  fi
done

while IFS= read -r -d '' metadata; do
  remove_generated "$metadata"
done < <(find "$ROOT" \( -name .git -o -name .local-dev -o -name node_modules \) -prune -o -type f -name .DS_Store -print0)

if [[ "$MODE" == "--apply" ]]; then
  echo "Removed $COUNT generated items."
else
  echo "$COUNT generated items listed. Use --apply to remove them."
fi
