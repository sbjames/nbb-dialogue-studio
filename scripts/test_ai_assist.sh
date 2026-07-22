#!/usr/bin/env bash
set -euo pipefail
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

echo "== AI Assist PHP syntax =="
find app/src/AiAssist app/src/AiClusterAssist app/api/ai-assist -name '*.php' -print0 | while IFS= read -r -d '' file; do
  php -l "$file" >/dev/null
  echo "OK $file"
done
php -l app/admin/ai-assist.php >/dev/null
echo "OK app/admin/ai-assist.php"

echo "== AI Assist deterministic unit/static checks =="
php tests/gpt-v2/ai_assist_static_test.php
php tests/gpt-v2/ai_assist_database_test.php
php tests/gpt-v2/ai_assist_service_test.php
php tests/gpt-v2/ai_cluster_assist_static_test.php
php tests/gpt-v2/dynamic_context_templates_test.php
php tests/gpt-v2/quick_data_editor_test.php

echo "== SQL safety =="
python3 tests/sql_safety_test.py

echo "AI Assist deterministic checks passed."
