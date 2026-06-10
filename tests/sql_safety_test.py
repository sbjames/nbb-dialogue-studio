#!/usr/bin/env python3
from pathlib import Path
import re
import sys

ROOT = Path(__file__).resolve().parents[1]
for file in [ROOT / "app" / "sql" / "schema.sql", ROOT / "app" / "sql" / "seeds.sql"]:
    text = file.read_text(encoding="utf-8")
    text = re.sub(r"^\s*--.*$", "", text, flags=re.MULTILINE)
    text = re.sub(r"/\*.*?\*/", "", text, flags=re.DOTALL)
    forbidden_command_patterns = [
        r"^\s*CREATE\s+DATABASE\b",
        r"^\s*DROP\s+DATABASE\b",
        r"^\s*GRANT\b",
        r"\bDEFINER\s*=",
        r"^\s*CREATE\s+TRIGGER\b",
        r"^\s*CREATE\s+PROCEDURE\b",
    ]
    for pattern in forbidden_command_patterns:
        if re.search(pattern, text, flags=re.IGNORECASE | re.MULTILINE):
            print(f"Forbidden SQL command pattern {pattern} found in {file}", file=sys.stderr)
            sys.exit(1)
print("SQL safety OK")
