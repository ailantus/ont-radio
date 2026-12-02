#!/usr/bin/env python3
"""
ONT RADIO SITE — InfinityFree (veya herhangi bir FTP) FTP ile yükleme.

Orijinal ONT RADIO web-site/deploy.py'den uyarlanmıştır.

Kullanım:
    FTP_HOST=ftpupload.net FTP_USER=if0_XXXX FTP_PASS=... python3 deploy.py

Ortam değişkenleri:
    FTP_HOST   (varsayılan ftpupload.net)
    FTP_PORT   (varsayılan 21)
    FTP_USER   (zorunlu)
    FTP_PASS   (zorunlu)
    FTP_ROOT   (uzak kök; varsayılan '/' -> InfinityFree public_html'sinin üstü.
                InfinityFree'te site dosyaları htdocs içine konur.)
    FTP_PUBLIC (docroot adı; InfinityFree varsayılan 'htdocs', klasik 'public_html')

Ne yüklenir:
    public_html/ -> <FTP_ROOT>/<FTP_PUBLIC>/   (uygulama docroot-adından bağımsız)
    src/         -> <FTP_ROOT>/src/
    radio/       -> <FTP_ROOT>/radio/
    config.php   -> <FTP_ROOT>/src/config.php   (yalnızca varsa; SIRLARI içerir!)
    (config.php'yi elle oluşturmak genellikle daha güvenlidir.)

Gizli veri NOT: config.php içindeki DB/Telegram anahtarları sunucuya gider; bu betik
onları ekrana basmaz. router-dev.php, .gitignore'daki geçici dosyalar atlanır.
"""
from __future__ import annotations

import ftplib
import os
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parent

SKIP_NAMES = {".gitkeep", ".DS_Store", "router-dev.php"}
SKIP_DIRS = {"data", "__pycache__", ".git"}


def ensure_remote_dir(ftp: ftplib.FTP, remote_dir: str) -> None:
    parts = [p for p in remote_dir.strip("/").split("/") if p]
    current = ""
    for part in parts:
        current = current + "/" + part if current else part
        try:
            ftp.mkd(current)
        except ftplib.error_perm:
            pass  # zaten var


def upload_file(ftp: ftplib.FTP, local: Path, remote: str) -> None:
    remote_dir = remote.rsplit("/", 1)[0] if "/" in remote else ""
    if remote_dir:
        ensure_remote_dir(ftp, remote_dir)
    with local.open("rb") as fh:
        ftp.storbinary("STOR " + remote, fh)


def upload_tree(ftp: ftplib.FTP, local_dir: Path, remote_dir: str) -> int:
    count = 0
    for path in sorted(local_dir.rglob("*")):
        rel = path.relative_to(local_dir)
        if any(part in SKIP_DIRS for part in rel.parts):
            continue
        if path.name in SKIP_NAMES:
            continue
        if path.is_dir():
            continue
        remote = (remote_dir.rstrip("/") + "/" + rel.as_posix()).lstrip("/")
        upload_file(ftp, path, remote)
        count += 1
        print("  ↑", remote)
    return count


def main() -> int:
    host = os.environ.get("FTP_HOST", "ftpupload.net")
    port = int(os.environ.get("FTP_PORT", "21"))
    user = os.environ.get("FTP_USER")
    password = os.environ.get("FTP_PASS")
    ftp_root = os.environ.get("FTP_ROOT", "/").rstrip("/") or "/"
    ftp_public = os.environ.get("FTP_PUBLIC", "htdocs").strip("/") or "htdocs"  # InfinityFree: htdocs; klasik: public_html

    if not user or not password:
        print("HATA: FTP_USER ve FTP_PASS ortam değişkenleri gerekli.", file=sys.stderr)
        return 2

    print(f"FTP bağlanıyor: {host}:{port} kullanıcı={user}")
    ftp = ftplib.FTP()
    ftp.connect(host, port, timeout=30)
    ftp.login(user, password)
    try:
        ftp.cwd("/")
    except ftplib.error_perm:
        pass

    total = 0
    public_remote = (ftp_root + "/" + ftp_public).replace("//", "/")
    # InfinityFree yalnızca docroot'a yazar -> her şey docroot altına
    app_remote = public_remote

    print("→ docroot yükleniyor")
    total += upload_tree(ftp, ROOT / "public_html", public_remote)
    print("→ src yükleniyor (docroot/src)")
    total += upload_tree(ftp, ROOT / "src", app_remote + "/src")
    print("→ radio yükleniyor (docroot/radio)")
    total += upload_tree(ftp, ROOT / "radio", app_remote + "/radio")

    local_config = ROOT / "config.php"
    if os.environ.get("DEPLOY_CONFIG") == "1" and local_config.is_file():
        print("→ config.php yükleniyor (sırları içerir, ekrana basılmıyor)")
        upload_file(ftp, local_config, (app_remote + "/config.php").lstrip("/"))
        total += 1

    ftp.quit()
    print(f"Bitti. {total} dosya yüklendi.")
    print("Not: config.php'yi sunucuda kontrol edin; uploads/data dizinlerinin yazılabilir olduğundan emin olun.")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
