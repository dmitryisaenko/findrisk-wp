"""Builds the archive the clients download, and prints its checksum.

    python build.py                     -> dist/idvworks-site-risk-check.zip
    python build.py <folder>            -> <folder>/idvworks-site-risk-check.zip (the site serves a copy of it)

The same code always gives the same bytes - no file times, no compression, names in order, Unix line endings - so
anybody can build it from this repository and compare the checksum published on findrisk.com.ua.
"""

import hashlib
import re
import sys
import zipfile
from pathlib import Path

import lang

HERE = Path(__file__).resolve().parent
PLUGIN = HERE / "idvworks-site-risk-check"
OLDEST = (1980, 1, 1, 0, 0, 0)      # the oldest time a zip can hold
KINDS = {".php", ".js", ".css", ".txt", ".po", ".mo"}


def main() -> None:
    target = (Path(sys.argv[1]) if len(sys.argv) > 1 else HERE / "dist") / "idvworks-site-risk-check.zip"
    target.parent.mkdir(parents=True, exist_ok=True)
    files = sorted(p for p in PLUGIN.rglob("*") if p.is_file())
    strange = [p for p in files if p.suffix not in KINDS]
    if strange:
        sys.exit(f"Not a file of the plugin: {strange}")

    behind = lang.run(write=False)
    if behind:
        sys.exit("\n".join(behind))

    main_file = (PLUGIN / "idvworks-site-risk-check.php").read_text(encoding="utf-8")
    versions = {
        re.search(r"^ \* Version:\s+(\S+)", main_file, re.M).group(1),
        re.search(r"'IDVWORKS_SITE_RISK_CHECK_VERSION', '([^']+)'", main_file).group(1),
        re.search(r"^Stable tag: (\S+)", (PLUGIN / "readme.txt").read_text(encoding="utf-8"), re.M).group(1),
    }
    if len(versions) != 1:
        sys.exit(f"The version is written differently: {versions}")

    with zipfile.ZipFile(target, "w", zipfile.ZIP_STORED) as archive:
        for path in files:
            info = zipfile.ZipInfo(path.relative_to(HERE).as_posix(), OLDEST)
            info.create_system = 3
            info.external_attr = 0o100644 << 16
            body = path.read_bytes()
            archive.writestr(info, body if path.suffix == ".mo" else body.replace(b"\r\n", b"\n"))
    print(f"{target}\nversion {versions.pop()}, {len(files)} files, {target.stat().st_size} bytes")
    print(f"sha256 {hashlib.sha256(target.read_bytes()).hexdigest()}")


if __name__ == "__main__":
    main()
