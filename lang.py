"""The translations of the plugin: languages/*.po is written by hand, the .mo beside it is made here.

    python lang.py              makes the .mo files (after a check of the .po)
    python lang.py --check      only checks: every phrase of the code is translated, nothing is left over, the
                                placeholders are the same, the .mo is made from this very .po

build.py runs the check, so an archive cannot hold a translation that has fallen behind.
"""

import re
import struct
import sys
from pathlib import Path

PLUGIN = Path(__file__).resolve().parent / "idvworks-site-risk-check"
STRING = r"'((?:[^'\\]|\\.)*)'"
PLAIN = re.compile(r"\b__\(\s*" + STRING + r"\s*,\s*'idvworks-site-risk-check'\s*\)")
IN_CONTEXT = re.compile(r"\b_x\(\s*" + STRING + r"\s*,\s*" + STRING + r"\s*,\s*'idvworks-site-risk-check'\s*\)")
ANY = re.compile(r"\b(?:__|_e|_x|_ex|_n|_nx|_n_noop|esc_html__|esc_html_e|esc_html_x|esc_attr__|esc_attr_e|esc_attr_x)\(")
PLACEHOLDER = re.compile(r"%(?:\d\$)?[a-z]")

Phrases = dict[tuple[str | None, str], str]


def in_code() -> set[tuple[str | None, str]]:
    def text(raw: str) -> str:
        return re.sub(r"\\(['\\])", r"\1", raw)

    found: set[tuple[str | None, str]] = set()
    for path in PLUGIN.rglob("*.php"):
        code = path.read_text(encoding="utf-8")
        plain, context = PLAIN.findall(code), IN_CONTEXT.findall(code)
        if len(ANY.findall(code)) != len(plain) + len(context):
            raise ValueError(f"{path.name}: a phrase this script cannot read")
        found |= {(None, text(p)) for p in plain} | {(text(c), text(p)) for p, c in context}
    main_file = (PLUGIN / "idvworks-site-risk-check.php").read_text(encoding="utf-8")
    found.add((None, re.search(r"^ \* Description:\s+(.+)$", main_file, re.M).group(1).strip()))
    return found


def read_po(path: Path) -> tuple[str, Phrases]:
    """The header and the phrases. One line per string, as in our files; the header may have many."""
    entries: list[dict[str, str]] = []
    key = ""
    for number, line in enumerate(path.read_text(encoding="utf-8").splitlines(), 1):
        if not line or line.startswith("#"):
            continue
        found = re.fullmatch(r'(?:(msgctxt|msgid|msgstr) )?"((?:[^"\\]|\\.)*)"', line)
        if not found:
            raise ValueError(f"{path.name}:{number}: {line}")
        word, raw = found.groups()
        value = re.sub(r"\\(.)", lambda m: {"n": "\n", "t": "\t"}.get(m.group(1), m.group(1)), raw)
        if word:
            key = word
            if word == "msgctxt" or (word == "msgid" and (not entries or "msgstr" in entries[-1])):
                entries.append({})
            entries[-1][key] = value
        else:
            entries[-1][key] += value
    phrases: Phrases = {}
    header = ""
    for entry in entries:
        name = (entry.get("msgctxt"), entry["msgid"])
        if name == (None, ""):
            header = entry["msgstr"]
        elif name in phrases:
            raise ValueError(f"{path.name}: twice: {name}")
        else:
            phrases[name] = entry["msgstr"]
    return header, phrases


def problems(path: Path, header: str, phrases: Phrases) -> list[str]:
    code = in_code()
    out = [f"{path.name}: not translated: {p[1]}" for p in sorted(code - set(phrases), key=str)]
    out += [f"{path.name}: not in the code: {p[1]}" for p in sorted(set(phrases) - code, key=str)]
    for (_, text), translation in phrases.items():
        if not translation.strip():
            out.append(f"{path.name}: empty: {text}")
        elif sorted(PLACEHOLDER.findall(text)) != sorted(PLACEHOLDER.findall(translation)):
            out.append(f"{path.name}: other placeholders: {text}")
        if "—" in translation:
            out.append(f"{path.name}: a long dash: {text}")
    if "charset=UTF-8" not in header:
        out.append(f"{path.name}: no charset in the header")
    return out


def compile_mo(header: str, phrases: Phrases) -> bytes:
    pairs = {b"": header.encode()}
    for (context, text), translation in phrases.items():
        pairs[(f"{context}\x04{text}" if context else text).encode()] = translation.encode()
    names = sorted(pairs)
    count = len(names)
    head = 28
    offset = head + count * 16
    tables: list[bytes] = []
    body = b""
    for strings in (names, [pairs[n] for n in names]):
        table = b""
        for value in strings:
            table += struct.pack("<II", len(value), offset + len(body))
            body += value + b"\0"
        tables.append(table)
    # No hash table: its size is 0.
    return struct.pack("<7I", 0x950412DE, 0, count, head, head + count * 8, 0, offset) + b"".join(tables) + body


def run(write: bool) -> list[str]:
    out: list[str] = []
    translations = sorted((PLUGIN / "languages").glob("*.po"))
    if not translations:
        return ["no translations"]
    for path in translations:
        header, phrases = read_po(path)
        wrong = problems(path, header, phrases)
        out += wrong
        target = path.with_suffix(".mo")
        mo = compile_mo(header, phrases)
        if write and not wrong:
            target.write_bytes(mo)
        elif not target.exists() or target.read_bytes() != mo:
            out.append(f"{target.name} is not made from {path.name}: run python lang.py")
    strange = {p.name for p in (PLUGIN / "languages").iterdir()} - {p.with_suffix(s).name for p in translations for s in (".po", ".mo")}
    return out + [f"not a translation: {name}" for name in sorted(strange)]


if __name__ == "__main__":
    found = run(write="--check" not in sys.argv)
    print("\n".join(found) or "translations are whole")
    sys.exit(1 if found else 0)
