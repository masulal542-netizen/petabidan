#!/usr/bin/env python3
"""
Real-time FTP Sync & Watcher untuk deployment project ke InfinityFree (htdocs/).
Tidak memerlukan library eksternal (hanya Python standard library).

Penggunaan:
  python scripts/ftp-sync.py --test          # Tes koneksi & folder remote
  python scripts/ftp-sync.py --sync-all      # Upload semua file proyek yang berubah
  python scripts/ftp-sync.py                 # Mode watch real-time (default)
  python scripts/ftp-sync.py --initial-sync  # Sync semua saat mulai, lalu watch real-time
"""

from __future__ import annotations

import argparse
import fnmatch
import ftplib
import hashlib
import json
import os
import posixpath
import sys
import time
from pathlib import Path

PROJECT_ROOT = Path(__file__).resolve().parent.parent
CONFIG_PATH = PROJECT_ROOT / "ftp.config.json"
STATE_PATH = PROJECT_ROOT / ".ftp-sync-state.json"

DEFAULT_EXCLUDES = [
    ".git",
    ".git/**",
    ".vscode",
    ".vscode/**",
    "scripts",
    "scripts/**",
    "ftp.config.json",
    "ftp.config.example.json",
    ".ftp-sync-state.json",
    ".gitignore",
    "*.sql",
    "README.md",
    "uploads/fasilitas/.gitkeep",
]


def load_config() -> dict:
    if not CONFIG_PATH.is_file():
        print(
            f"[ERROR] File konfigurasi tidak ditemukan: {CONFIG_PATH}\n"
            "Salin 'ftp.config.example.json' menjadi 'ftp.config.json' lalu isi host, username, dan password FTP InfinityFree Anda.",
            file=sys.stderr,
        )
        sys.exit(1)

    with CONFIG_PATH.open("r", encoding="utf-8") as f:
        cfg = json.load(f)

    password = os.environ.get("FTP_PASS") or cfg.get("password") or ""
    if not cfg.get("host") or not cfg.get("username") or not password or "GANTI_" in password:
        print(
            "[ERROR] Konfigurasi FTP di 'ftp.config.json' belum lengkap.\n"
            "Pastikan 'host', 'username', dan 'password' sudah diisi (atau set env var FTP_PASS).",
            file=sys.stderr,
        )
        sys.exit(1)

    cfg["password"] = password
    cfg.setdefault("port", 21)
    cfg.setdefault("remote_dir", "/htdocs")
    cfg.setdefault("use_tls", True)
    cfg.setdefault("poll_interval", 1.0)
    cfg.setdefault("exclude", DEFAULT_EXCLUDES)
    return cfg


def is_excluded(rel_posix: str, patterns: list[str]) -> bool:
    parts = rel_posix.split("/")
    for pat in patterns:
        pat_clean = pat.strip("/")
        if fnmatch.fnmatch(rel_posix, pat_clean) or fnmatch.fnmatch(parts[-1], pat_clean):
            return True
        if any(fnmatch.fnmatch(p, pat_clean) for p in parts):
            return True
    return False


def scan_project_files(excludes: list[str]) -> dict[str, tuple[int, int]]:
    files: dict[str, tuple[int, int]] = {}
    for root, dirs, filenames in os.walk(PROJECT_ROOT):
        rel_dir = Path(root).relative_to(PROJECT_ROOT).as_posix()
        if rel_dir == ".":
            rel_dir = ""

        # Prune excluded directories early
        kept_dirs = []
        for d in dirs:
            d_rel = f"{rel_dir}/{d}" if rel_dir else d
            if not is_excluded(d_rel, excludes):
                kept_dirs.append(d)
        dirs[:] = kept_dirs

        for name in filenames:
            rel = f"{rel_dir}/{name}" if rel_dir else name
            if is_excluded(rel, excludes):
                continue
            full = Path(root) / name
            try:
                st = full.stat()
                files[rel] = (st.st_mtime_ns, st.st_size)
            except OSError:
                continue
    return files


def file_sha256(path: Path) -> str:
    h = hashlib.sha256()
    with path.open("rb") as f:
        for chunk in iter(lambda: f.read(65536), b""):
            h.update(chunk)
    return h.hexdigest()


def load_state() -> dict[str, str]:
    if not STATE_PATH.is_file():
        return {}
    try:
        with STATE_PATH.open("r", encoding="utf-8") as f:
            data = json.load(f)
            return data if isinstance(data, dict) else {}
    except (OSError, json.JSONDecodeError):
        return {}


def save_state(state: dict[str, str]) -> None:
    with STATE_PATH.open("w", encoding="utf-8") as f:
        json.dump(state, f, indent=2, sort_keys=True)


class FtpClient:
    def __init__(self, cfg: dict) -> None:
        self.cfg = cfg
        self.ftp: ftplib.FTP | None = None
        self.known_dirs: set[str] = set()

    def connect(self) -> None:
        self.close()
        host = self.cfg["host"]
        port = int(self.cfg["port"])
        user = self.cfg["username"]
        passwd = self.cfg["password"]
        use_tls = bool(self.cfg.get("use_tls", True))

        if use_tls:
            ftp = ftplib.FTP_TLS(timeout=20)
            ftp.connect(host, port)
            ftp.login(user, passwd)
            ftp.prot_p()
        else:
            ftp = ftplib.FTP(timeout=20)
            ftp.connect(host, port)
            ftp.login(user, passwd)

        ftp.set_pasv(True)
        self.ftp = ftp
        self.known_dirs.clear()

    def close(self) -> None:
        if self.ftp is not None:
            try:
                self.ftp.quit()
            except Exception:
                try:
                    self.ftp.close()
                except Exception:
                    pass
            self.ftp = None

    def ensure_connected(self) -> ftplib.FTP:
        if self.ftp is not None:
            try:
                self.ftp.voidcmd("NOOP")
                return self.ftp
            except Exception:
                pass
        self.connect()
        assert self.ftp is not None
        return self.ftp

    def ensure_remote_dir(self, remote_dir: str) -> None:
        if remote_dir in ("", "/") or remote_dir in self.known_dirs:
            return
        ftp = self.ensure_connected()
        parts = [p for p in remote_dir.split("/") if p]
        curr = "" if not remote_dir.startswith("/") else "/"
        for part in parts:
            curr = posixpath.join(curr, part)
            if curr in self.known_dirs:
                continue
            try:
                ftp.cwd(curr)
                self.known_dirs.add(curr)
            except ftplib.error_perm:
                try:
                    ftp.mkd(curr)
                except ftplib.error_perm:
                    pass
                ftp.cwd(curr)
                self.known_dirs.add(curr)

    def upload_file(self, rel_posix: str) -> None:
        local_path = PROJECT_ROOT / rel_posix
        if not local_path.is_file():
            return
        remote_root = "/" + str(self.cfg["remote_dir"]).strip("/")
        remote_path = posixpath.join(remote_root, rel_posix)
        remote_parent = posixpath.dirname(remote_path)

        last_err: Exception | None = None
        for attempt in range(2):
            try:
                ftp = self.ensure_connected()
                self.ensure_remote_dir(remote_parent)
                with local_path.open("rb") as f:
                    ftp.storbinary(f"STOR {remote_path}", f)
                return
            except Exception as err:
                last_err = err
                self.close()
                if attempt == 0:
                    time.sleep(0.5)
        if last_err is not None:
            raise last_err


def timestamp() -> str:
    return time.strftime("%H:%M:%S")


def sync_files(client: FtpClient, files: dict[str, tuple[int, int]], state: dict[str, str], force: bool = False) -> int:
    uploaded = 0
    for rel in sorted(files):
        full = PROJECT_ROOT / rel
        digest = file_sha256(full)
        if not force and state.get(rel) == digest:
            continue
        client.upload_file(rel)
        state[rel] = digest
        save_state(state)
        uploaded += 1
        print(f"[{timestamp()}] UPLOAD -> {rel}")
    return uploaded


def main() -> None:
    parser = argparse.ArgumentParser(description="Real-time FTP Sync untuk InfinityFree")
    parser.add_argument("--test", action="store_true", help="Tes login FTP dan folder remote")
    parser.add_argument("--sync-all", action="store_true", help="Upload semua file yang berubah lalu selesai")
    parser.add_argument("--force", action="store_true", help="Upload ulang semua file walau hash sama")
    parser.add_argument("--initial-sync", action="store_true", help="Sync awal sebelum masuk mode watch")
    args = parser.parse_args()

    cfg = load_config()
    excludes = list(cfg.get("exclude", DEFAULT_EXCLUDES))
    client = FtpClient(cfg)

    try:
        print(f"[{timestamp()}] Menghubungkan ke {cfg['host']}:{cfg['port']} (TLS={cfg['use_tls']})...")
        client.connect()
        remote_root = "/" + str(cfg["remote_dir"]).strip("/")
        client.ensure_remote_dir(remote_root)
        print(f"[{timestamp()}] Terhubung! Target remote: {remote_root}")

        if args.test:
            print("[OK] Koneksi FTP dan akses direktori remote berhasil.")
            return

        state = load_state()
        snapshot = scan_project_files(excludes)

        if args.sync_all or args.initial_sync:
            count = sync_files(client, snapshot, state, force=args.force)
            print(f"[{timestamp()}] Sync selesai: {count} file diunggah.")
            if args.sync_all:
                return

        poll = max(0.4, float(cfg.get("poll_interval", 1.0)))
        print(f"[{timestamp()}] Mode watch real-time aktif ({len(snapshot)} file dipantau). Tekan Ctrl+C untuk berhenti.")

        while True:
            time.sleep(poll)
            current = scan_project_files(excludes)
            changed = [
                rel
                for rel, meta in current.items()
                if rel not in snapshot or snapshot[rel] != meta
            ]
            if changed:
                # Tunggu sebentar agar IDE selesai menulis file
                time.sleep(0.2)
                current = scan_project_files(excludes)
                for rel in sorted(changed):
                    if rel not in current:
                        continue
                    try:
                        client.upload_file(rel)
                        state[rel] = file_sha256(PROJECT_ROOT / rel)
                        save_state(state)
                        print(f"[{timestamp()}] SYNC -> {rel}")
                    except Exception as err:
                        print(f"[{timestamp()}] GAGAL upload {rel}: {err}", file=sys.stderr)
            snapshot = current

    except KeyboardInterrupt:
        print(f"\n[{timestamp()}] Watcher dihentikan.")
    except Exception as err:
        print(f"[ERROR] {err}", file=sys.stderr)
        sys.exit(1)
    finally:
        client.close()


if __name__ == "__main__":
    main()
