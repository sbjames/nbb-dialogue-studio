#!/usr/bin/env bash
set -euo pipefail
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

echo "== PHP syntax check =="
find app -name '*.php' -not -path '*/private/config.local.php' -print0 | while IFS= read -r -d '' file; do
  php -l "$file" >/dev/null
  echo "OK $file"
done

echo "== Bash syntax check =="
find scripts -name '*.sh' -print0 | while IFS= read -r -d '' file; do
  bash -n "$file"
  echo "OK $file"
done

echo "== OpenAPI/static contract check =="
python3 tests/openapi_static_test.py

echo "== SQL safety check =="
python3 tests/sql_safety_test.py

echo "== GPT v2 contract tests =="
find tests/gpt-v2 -name '*_test.php' -print0 | sort -z | while IFS= read -r -d '' file; do
  php "$file"
done

echo "All checks passed."
