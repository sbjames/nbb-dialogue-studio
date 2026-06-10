#!/usr/bin/env python3
from pathlib import Path
import re
import sys

ROOT = Path(__file__).resolve().parents[1]
schema = (ROOT / "gpt" / "ACTIONS_OPENAPI.yaml").read_text(encoding="utf-8")
api_dir = ROOT / "app" / "api"

paths = re.findall(r"^  (/api/[A-Za-z0-9_./-]+):\s*$", schema, flags=re.MULTILINE)
if not paths:
    print("No /api paths found in OpenAPI schema", file=sys.stderr)
    sys.exit(1)

missing_files = []
for path in paths:
    rel = path.lstrip("/")
    file = ROOT / "app" / rel.replace("api/", "api/", 1)
    if not file.exists():
        missing_files.append(str(file.relative_to(ROOT)))

if missing_files:
    print("OpenAPI paths missing PHP files:", file=sys.stderr)
    for missing in missing_files:
        print(f" - {missing}", file=sys.stderr)
    sys.exit(1)

operation_ids = re.findall(r"operationId:\s*([A-Za-z0-9_]+)", schema)
if len(operation_ids) != len(set(operation_ids)):
    print("Duplicate operationId found", file=sys.stderr)
    sys.exit(1)

for api_file in api_dir.glob("*.php"):
    expected_path = "/api/" + api_file.name
    if expected_path not in paths:
        print(f"API file missing from OpenAPI schema: {expected_path}", file=sys.stderr)
        sys.exit(1)
    text = api_file.read_text(encoding="utf-8")
    if "require_action_auth();" not in text:
        print(f"API file does not call require_action_auth(): {api_file}", file=sys.stderr)
        sys.exit(1)

print(f"OpenAPI contract OK: {len(paths)} endpoints")
