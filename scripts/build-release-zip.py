#!/usr/bin/env python3
"""
Release Packager & Verification Script for Erfan Sanat WordPress Theme.

Builds a cPanel-ready / WordPress-uploadable ZIP named:
  dist/erfansanat-theme-<VERSION>.zip
with internal root folder:
  ese-new-theme/
and POSIX forward-slash paths + Linux-safe 0644/0755 permissions.
"""
from __future__ import annotations

import argparse
import fnmatch
import hashlib
import re
import time
import zipfile
from pathlib import Path

THEME_ROOT = Path(__file__).resolve().parent.parent
DISTIGNORE_PATH = THEME_ROOT / ".distignore"

HARD_EXCLUDED_DIRS = {
    ".git",
    ".github",
    ".pi",
    ".zcode",
    ".ai-workspace",
    ".superpowers",
    "static-mirror",
    "dist",
    "node_modules",
    "vendor",
    "docs",
    "tests",
    "scripts",
    "__pycache__",
    "assets/css/src",
}

HARD_EXCLUDED_FILES = {
    ".gitignore",
    ".distignore",
    ".editorconfig",
    "agent.md",
    "README.md",
    "CHANGELOG.md",
    "seobug-antigravity.md",
    "seobugs.md",
    "uibugs.md",
    "package.json",
    "package-lock.json",
    "composer.json",
    "composer.lock",
    "phpcs.xml.dist",
    "phpstan.neon.dist",
    "phpstan-baseline.neon",
    "phpstan-bootstrap.php",
}

# HKS-01: internal audit reports (*bugs*.md, uibugs.md) never ship in the ZIP.
HARD_EXCLUDED_GLOBS = ("*.zip", "*.log", "*.pyc", "*.tmp", "*.bak", "*.swp", "*bugs*.md")


def read_style_version() -> str:
    style_css = (THEME_ROOT / "style.css").read_text(encoding="utf-8")
    m = re.search(r"^\s*Version:\s*([0-9]+(?:\.[0-9]+)*)", style_css, re.MULTILINE)
    if not m:
        raise RuntimeError("Could not parse Version from style.css")
    return m.group(1)


def verify_version_sync(version: str) -> None:
    checks: list[tuple[str, Path, str]] = [
        (
            "style.css Version",
            THEME_ROOT / "style.css",
            rf"^\s*Version:\s*{re.escape(version)}\b",
        ),
        (
            "inc/Core/Theme.php ERFAN_SANAT_VERSION",
            THEME_ROOT / "inc" / "Core" / "Theme.php",
            rf"define\(\s*'ERFAN_SANAT_VERSION'\s*,\s*'{re.escape(version)}'\s*\)",
        ),
        (
            "readme.txt Stable tag",
            THEME_ROOT / "readme.txt",
            rf"^\s*Stable tag:\s*{re.escape(version)}\b",
        ),
        (
            "languages/erfansanat.pot Project-Id-Version",
            THEME_ROOT / "languages" / "erfansanat.pot",
            rf'"Project-Id-Version:\s*Erfan Sanat {re.escape(version)}\\n"',
        ),
        (
            "CHANGELOG.md heading",
            THEME_ROOT / "CHANGELOG.md",
            rf"^##\s*\[{re.escape(version)}\]",
        ),
    ]
    errors: list[str] = []
    for label, path, pattern in checks:
        if not path.is_file():
            errors.append(f"Missing file for {label}: {path}")
            continue
        text = path.read_text(encoding="utf-8")
        if not re.search(pattern, text, re.MULTILINE):
            errors.append(f"Version mismatch in {label} (expected {version})")
    if errors:
        raise RuntimeError("Version sync check failed:\n  - " + "\n  - ".join(errors))


def verify_css_braces() -> None:
    css_dir = THEME_ROOT / "assets" / "css"
    for css_file in sorted(css_dir.glob("*.css")):
        text = css_file.read_text(encoding="utf-8")
        if not text.strip():
            raise RuntimeError(f"Empty CSS file: {css_file.name}")
        if text.count("{") != text.count("}"):
            raise RuntimeError(
                f"Unbalanced CSS braces in {css_file.name}: "
                f"{{={text.count('{')} vs }}={text.count('}')}"
            )


def extract_changelog_notes(version: str, out_path: Path) -> None:
    changelog = (THEME_ROOT / "CHANGELOG.md").read_text(encoding="utf-8")
    pattern = rf"(^##\s*\[{re.escape(version)}\][^\n]*\n.*?)(?=^##\s*\[|\Z)"
    m = re.search(pattern, changelog, re.MULTILINE | re.DOTALL)
    body = m.group(1).strip() if m else f"## [{version}]\n\nRelease {version} of Erfan Sanat WordPress Theme."
    notes = (
        f"{body}\n\n"
        f"---\n"
        f"### نصب روی هاست cPanel / وردپرس\n"
        f"- **روش ۱ (پیشخوان وردپرس):** فایل `erfansanat-theme-{version}.zip` را در مسیر **نمایش ← پوسته‌ها ← افزودن پوسته ← بارگذاری پوسته** آپلود و فعال کنید.\n"
        f"- **روش ۲ (مدیریت فایل cPanel):** فایل `erfansanat-theme-{version}.zip` را در مسیر `public_html/wp-content/themes/` آپلود و **Extract** کنید تا پوشه `ese-new-theme/` جایگزین یا نصب شود.\n"
    )
    out_path.parent.mkdir(parents=True, exist_ok=True)
    out_path.write_text(notes, encoding="utf-8")


def load_distignore() -> tuple[set[str], list[str]]:
    dirs = set(HARD_EXCLUDED_DIRS)
    globs = list(HARD_EXCLUDED_GLOBS)
    if DISTIGNORE_PATH.is_file():
        for raw in DISTIGNORE_PATH.read_text(encoding="utf-8").splitlines():
            line = raw.strip()
            if not line or line.startswith("#"):
                continue
            if line.endswith("/"):
                dirs.add(line.rstrip("/"))
            else:
                globs.append(line)
    return dirs, globs


# FE-16: theme JPGs that es_asset() never serves (it swaps to the .webp sibling) but that are still
# named as option defaults, so they stay in the repo and only leave the release zip.
SUPERSEDED_BY_WEBP_GLOBS = ("assets/images/hero.jpg", "assets/images/team/*.jpg")


def superseded_by_webp(rel_posix: str) -> bool:
    if not any(fnmatch.fnmatch(rel_posix, pat) for pat in SUPERSEDED_BY_WEBP_GLOBS):
        return False
    webp = THEME_ROOT / (rel_posix.rsplit(".", 1)[0] + ".webp")
    return webp.is_file()


def is_excluded(rel_posix: str, parts: tuple[str, ...], dirs: set[str], globs: list[str]) -> bool:
    for part in parts:
        if part in dirs:
            return True
    for d in dirs:
        if "/" in d and (rel_posix == d or rel_posix.startswith(d + "/")):
            return True
    if rel_posix in HARD_EXCLUDED_FILES or parts[-1] in HARD_EXCLUDED_FILES:
        return True
    name = parts[-1]
    for pat in globs:
        if fnmatch.fnmatch(name, pat) or fnmatch.fnmatch(rel_posix, pat):
            return True
    return False


def build_zip(version: str) -> Path:
    dirs, globs = load_distignore()
    dist_dir = THEME_ROOT / "dist"
    dist_dir.mkdir(parents=True, exist_ok=True)

    out_zip = dist_dir / f"erfansanat-theme-{version}.zip"
    if out_zip.exists():
        out_zip.unlink()

    added_files = 0
    seen_dirs: set[str] = set()
    now_tuple = time.localtime(time.time())[:6]

    with zipfile.ZipFile(out_zip, "w", compression=zipfile.ZIP_DEFLATED, compresslevel=9) as zf:
        # Explicit root directory entry for cPanel/Linux extractors
        root_info = zipfile.ZipInfo("ese-new-theme/", date_time=now_tuple)
        root_info.create_system = 3
        root_info.external_attr = (0o040755 << 16) | 0x10
        zf.writestr(root_info, b"")
        seen_dirs.add("ese-new-theme/")

        for item in sorted(THEME_ROOT.rglob("*")):
            if not item.is_file():
                continue
            rel = item.relative_to(THEME_ROOT)
            parts = rel.parts
            rel_posix = "/".join(parts)
            if is_excluded(rel_posix, parts, dirs, globs) or superseded_by_webp(rel_posix):
                continue

            # Ensure parent directory entries carry 0755 Unix permissions
            cur_dir = "ese-new-theme"
            for parent in parts[:-1]:
                cur_dir = f"{cur_dir}/{parent}"
                dir_entry = f"{cur_dir}/"
                if dir_entry not in seen_dirs:
                    d_info = zipfile.ZipInfo(dir_entry, date_time=now_tuple)
                    d_info.create_system = 3
                    d_info.external_attr = (0o040755 << 16) | 0x10
                    zf.writestr(d_info, b"")
                    seen_dirs.add(dir_entry)

            arcname = f"ese-new-theme/{rel_posix}"
            st = item.stat()
            f_info = zipfile.ZipInfo(arcname, date_time=time.localtime(st.st_mtime)[:6])
            f_info.create_system = 3
            f_info.compress_type = zipfile.ZIP_DEFLATED
            f_info.external_attr = 0o100644 << 16
            zf.writestr(f_info, item.read_bytes())
            added_files += 1

    verify_zip(out_zip, version)

    sha256 = hashlib.sha256(out_zip.read_bytes()).hexdigest()
    sha_path = dist_dir / f"erfansanat-theme-{version}.zip.sha256"
    sha_path.write_text(f"{sha256}  {out_zip.name}\n", encoding="utf-8")

    size_mb = out_zip.stat().st_size / (1024 * 1024)
    print(f"ZIP_NAME={out_zip.name}")
    print(f"ZIP_PATH={out_zip}")
    print(f"ZIP_FILES={added_files}")
    print(f"ZIP_SIZE_MB={size_mb:.2f}")
    print(f"ZIP_SHA256={sha256}")
    return out_zip


def verify_zip(zip_path: Path, version: str) -> None:
    with zipfile.ZipFile(zip_path, "r") as zf:
        bad = zf.testzip()
        if bad is not None:
            raise RuntimeError(f"Corrupted ZIP entry: {bad}")

        names = zf.namelist()
        if any("\\" in n for n in names):
            raise RuntimeError("ZIP contains Windows backslash paths")

        name_set = set(names)
        required = [
            "ese-new-theme/style.css",
            "ese-new-theme/functions.php",
            "ese-new-theme/screenshot.png",
            "ese-new-theme/readme.txt",
            "ese-new-theme/languages/erfansanat.pot",
            "ese-new-theme/inc/Integrations/Elementor.php",
            "ese-new-theme/assets/css/elementor-compat.css",
        ]
        missing = [r for r in required if r not in name_set]
        if missing:
            raise RuntimeError(f"Missing required files in ZIP: {missing}")

        style_text = zf.read("ese-new-theme/style.css").decode("utf-8")
        if f"Version: {version}" not in style_text:
            raise RuntimeError(f"style.css inside ZIP does not match Version: {version}")

        forbidden_prefixes = (
            "ese-new-theme/tests/",
            "ese-new-theme/docs/",
            "ese-new-theme/.git/",
            "ese-new-theme/.github/",
            "ese-new-theme/scripts/",
            "ese-new-theme/static-mirror/",
            "ese-new-theme/.superpowers/",
            "ese-new-theme/.pi/",
            "ese-new-theme/.zcode/",
            "ese-new-theme/dist/",
            "ese-new-theme/__pycache__/",
        )
        forbidden_exact = {
            "ese-new-theme/agent.md",
            "ese-new-theme/README.md",
            "ese-new-theme/CHANGELOG.md",
            "ese-new-theme/seobug-antigravity.md",
            "ese-new-theme/seobugs.md",
            "ese-new-theme/.gitignore",
            "ese-new-theme/.distignore",
        }
        leaked = [
            n for n in names
            if n.startswith(forbidden_prefixes)
            or n in forbidden_exact
            or "/__pycache__/" in n
            or n.endswith(".pyc")
            or fnmatch.fnmatch(n.rsplit("/", 1)[-1].lower(), "*bugs*.md")
        ]
        if leaked:
            raise RuntimeError(f"Excluded files leaked into ZIP: {leaked[:10]}")


OLD_RELEASE_PATTERN = re.compile(
    r"^(?:erfansanat-theme|ese-new-theme)-[0-9]+(?:\.[0-9]+)*\.zip(?:\.sha256)?$"
)


def clean_old_zips(dist_dir: Path, keep_version: str) -> list[str]:
    """Remove older versioned release ZIPs and checksums from dist_dir (HKS-03).

    Never deletes the current version, unknown filenames, directories, or symlinks.
    """
    if not dist_dir.is_dir():
        return []
    keep_names = {
        f"erfansanat-theme-{keep_version}.zip",
        f"erfansanat-theme-{keep_version}.zip.sha256",
    }
    removed: list[str] = []
    for entry in sorted(dist_dir.iterdir()):
        if entry.is_symlink() or not entry.is_file():
            continue
        if entry.name in keep_names:
            continue
        if OLD_RELEASE_PATTERN.match(entry.name):
            entry.unlink()
            removed.append(entry.name)
    return removed


def main() -> int:
    parser = argparse.ArgumentParser(description="Verify & package Erfan Sanat WordPress theme for cPanel.")
    parser.add_argument("--version", default="", help="Expected theme version (defaults to style.css)")
    parser.add_argument("--verify-sync", action="store_true", help="Verify version sync across theme files")
    parser.add_argument("--check-only", action="store_true", help="Run checks without building ZIP")
    parser.add_argument("--clean-old", action="store_true", help="Remove older versioned theme ZIPs in dist/ after a verified build")
    parser.add_argument("--extract-notes", default="", help="Write release notes for this version to path")
    args = parser.parse_args()

    version = args.version or read_style_version()
    if args.verify_sync:
        verify_version_sync(version)
    verify_css_braces()

    if args.extract_notes:
        extract_changelog_notes(version, Path(args.extract_notes))

    if args.check_only:
        print(f"CHECK_OK version={version}")
        return 0

    out_zip = build_zip(version)
    if args.clean_old:
        removed = clean_old_zips(out_zip.parent, version)
        print(f"CLEANED_OLD_ZIPS={len(removed)}")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
