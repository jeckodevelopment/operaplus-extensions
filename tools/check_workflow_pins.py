"""Fail CI if an external GitHub Action uses a mutable reference."""
from pathlib import Path
import re

root = Path(__file__).resolve().parents[1]
for path in sorted((root / ".github/workflows").glob("*.y*ml")):
    for number, line in enumerate(path.read_text().splitlines(), 1):
        match = re.match(r"\s*(?:-\s*)?uses:\s*['\"]?([^'\"\s#]+)", line)
        if not match:
            continue
        action = match.group(1)
        if action.startswith("./"):
            continue
        if not re.fullmatch(r"[^@\s]+@[0-9a-f]{40}", action):
            raise SystemExit(f"{path.name}:{number}: external action is not pinned: {action}")
print("External GitHub Actions use full commit SHAs.")
