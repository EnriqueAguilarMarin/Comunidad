#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
export ROOT_DIR

python3 <<'PY'
import os
from pathlib import Path
import zipfile

root = Path(os.environ["ROOT_DIR"]).resolve()
slug = "mha-forum"
main_file = root / "mha-forum.php"
dist_dir = root / "dist"
dist_dir.mkdir(exist_ok=True)

version = "0.0.0"
for line in main_file.read_text(encoding="utf-8").splitlines():
    if line.startswith(" * Version:"):
        version = line.split(":", 1)[1].strip()
        break

ignore_file = root / ".distignore"
patterns = []
if ignore_file.exists():
    for raw in ignore_file.read_text(encoding="utf-8").splitlines():
        line = raw.strip()
        if not line or line.startswith("#"):
            continue
        normalized = line.replace("\\", "/")
        if normalized.startswith("./"):
            normalized = normalized[2:]
        patterns.append(normalized.lstrip("/").rstrip("/"))

def excluded(relative_path: str) -> bool:
    rel = relative_path.strip("/").replace("\\", "/")
    for pattern in patterns:
        if rel == pattern or rel.startswith(pattern + "/"):
            return True
    return False

zip_path = dist_dir / f"{slug}-{version}.zip"
if zip_path.exists():
    zip_path.unlink()

with zipfile.ZipFile(zip_path, "w", compression=zipfile.ZIP_DEFLATED) as zf:
    for path in sorted(root.rglob("*")):
        relative = path.relative_to(root).as_posix()
        if not relative or excluded(relative):
            continue
        archive_name = f"{slug}/{relative}"
        if path.is_dir():
            zf.writestr(archive_name.rstrip("/") + "/", "")
        else:
            zf.write(path, archive_name)

print(f"Build generado: {zip_path}")
PY
