#!/usr/bin/env python3
"""Paket rilis ekstensi UT Modul Loader (PRD §4.5).

Membuat dist/ut-modul-loader-<versi>.zip dari apps/ut-modul-loader, lalu mencetak SHA-256-nya.
Menolak membuat paket bila menemukan pola kunci, token, atau kredensial (PRD §5.3).
Pola yang sama diperiksa ulang server saat admin mengunggah zip (App\\Support\\Contributor::SECRET_PATTERNS).

Pakai:  python3 scripts/rilis-ekstensi.py
"""
import hashlib, json, pathlib, re, sys, zipfile

ROOT = pathlib.Path(__file__).resolve().parent.parent
SRC = ROOT / "apps" / "ut-modul-loader"
DIST = ROOT / "dist"
PATTERNS = [
    r"(?i)accesskey", r"(?i)api[_-]?key", r"(?i)secret", r"(?i)bearer\s+[a-z0-9._-]{10,}",
    # Nilai Authorization literal (kredensial tertanam). Header yang dirakit saat berjalan dari token milik pengguna boleh (0.4.0).
    r"""(?i)authorization\s*[:=]\s*["'][^"']*[a-z0-9._-]{16,}""", r"uoe_[A-Za-z0-9]{20,}",
    r"""(?i)password\s*[:=]\s*["'][^"']+""", r"(?i)document\.cookie", r"(?i)chrome\.cookies", r"-----BEGIN [A-Z ]*PRIVATE KEY-----",
]
TEXT = {".js", ".json", ".html", ".css", ".md", ".txt"}
SKIP = {".DS_Store", "Thumbs.db"}


def main() -> int:
    manifest = json.loads((SRC / "manifest.json").read_text())
    version = manifest["version"]
    files = sorted(p for p in SRC.rglob("*") if p.is_file() and p.name not in SKIP and not p.name.startswith("."))
    bad = []
    for p in files:
        if p.suffix.lower() in TEXT:
            text = p.read_text(errors="replace")
            bad += [f"{p.relative_to(SRC)}: pola {pat}" for pat in PATTERNS if re.search(pat, text)]
    if bad:
        print("DITOLAK: paket mengandung pola kunci/token/kredensial:", *bad, sep="\n  ", file=sys.stderr)
        return 1
    DIST.mkdir(exist_ok=True)
    out = DIST / f"ut-modul-loader-{version}.zip"
    with zipfile.ZipFile(out, "w", zipfile.ZIP_DEFLATED) as z:
        for p in files:
            z.write(p, p.relative_to(SRC).as_posix())
    sha = hashlib.sha256(out.read_bytes()).hexdigest()
    print(f"{out.relative_to(ROOT)}  versi {version}  {out.stat().st_size // 1024} KB\nSHA-256 {sha}")
    print("Unggah di Panel → Manajemen → Rilis ekstensi (server menghitung ulang checksum).")
    return 0


if __name__ == "__main__":
    sys.exit(main())
