#!/usr/bin/env python3
"""Class-coverage checker.

Every `esp-…` class a template, class or script emits must exist in the compiled
stylesheet that ships to that context:

    front end  →  assets/css/app.css     (enqueued everywhere)
    admin      →  assets/css/admin.css   (meta boxes only)

A class that only ever appears in markup, with no rule behind it, is a silent
visual defect — the exact kind of thing that survives a PHP lint and a browser
spot-check. This tool closes that hole.

Usage:
    python3 tools/check-classes.py [theme-root]

Exit code is non-zero when something is missing, so it can gate a release.

Rules
-----
* Tokens followed by a string-concatenation operator ('esp-field--' . $type) are
  treated as prefixes: the style for a *concrete* variant must exist in the CSS.
* Admin-only sources are listed in ADMIN_SOURCES. Everything else is front end.
* STRUCTURAL_ALLOWLIST names classes that are deliberate markup hooks with no
  rules of their own (body classes, JS selectors, anchor targets). Keep it
  short — every entry is a class whose absence could never show a defect.
"""

from __future__ import annotations

import re
import sys
from pathlib import Path

# Sources whose markup only ever renders inside wp-admin.
ADMIN_SOURCES = (
    "inc/Meta",
    "src/js/admin.js",
)

# Files that declare *identifiers* rather than classes: image-size names and
# meta-box ids. Nothing in them is ever printed into a class attribute.
IDENTIFIER_SOURCES = (
    "inc/Setup/Image_Sizes.php",
    "inc/Meta/Registry.php",
)

# Tokens that are element ids (not classes) but are referenced from JavaScript,
# so they still have to be tracked deliberately rather than assumed.
ID_ALLOWLIST = {
    "esp-nav-mobile",       # <ul id="…"> inside the mobile panel
    "esp-nav-desktop",      # <ul id="…"> inside the desktop nav
    "esp-header-search",    # <div id="…"> search panel, aria-controls target
    "esp-filters-form",     # <form id="…">, aria-controls target
    "esp-filters-search",   # <input id="…">, <label for> target
    "esp-card-title",       # id prefix: esp-card-title-{post_id}
}

# Admin controls whose appearance comes from their container or from WordPress
# core, so a rule of their own would be noise:
#   * `.esp-media-list__controls button`  (admin.css) styles __up/__down
#   * `.esp-repeater__controls button`    (admin.css) styles __up/__down
#   * `.button` / `.button-link`          (core)      styles __add/__select
#   * `<template>` and `<input type="hidden">` are never painted at all.
CORE_STYLED_ALLOWLIST = {
    "esp-media__select",
    "esp-media__input",
    "esp-media-list__add",
    "esp-media-list__up",
    "esp-media-list__down",
    "esp-media-list__input",
    "esp-repeater__add",
    "esp-repeater__up",
    "esp-repeater__down",
    "esp-repeater__template",
}

# Attribute positions where an esp-* token is an id, never a class.
ID_ATTRIBUTE_RE = re.compile(
    r"""(?:\bid|\bfor|aria-controls|aria-labelledby|aria-describedby|aria-owns)\s*=\s*['"]$""",
    re.IGNORECASE,
)

# Classes intentionally without CSS rules of their own.
STRUCTURAL_ALLOWLIST = {
    "esp-rtl",  # <html>/<body> language hook
    "esp-site",  # page wrapper — its children are styled
    "esp-main",  # <main> landmark
    "esp-app",  # admin app root
    "esp-admin",  # admin body modifier
    "esp-swiper",  # marks a Swiper-managed subtree
    "esp-hreflang",  # hreflang link list wrapper
    "esp-views",  # view-counter wrapper
    "esp-singular",  # body class: singular views
    "esp-project-archive",
    "esp-project-single",
    "esp-product-archive",
    "esp-product-single",
    "esp-shop",  # body classes emitted by lib/body-class.php
    "esp-inquiry",  # anchor target for the inquiry form
}

# esp-card__title / esp-card__title--lg / esp-field--select.
# The lookbehind keeps `data-esp-media` style attribute names out of the results.
CLASS_RE = re.compile(
    r"(?<![\w-])esp-[a-z0-9]+(?:-[a-z0-9]+)*(?:__[a-z0-9-]+)?(?:--[a-z0-9-]+)?"
)
CONCAT_TAIL_RE = re.compile(r"""^\s*(['"])\s*\.""")
SEARCH_PATTERNS = ("*.php", "inc", "template-parts", "src/js")


def source_files(root: Path) -> list[Path]:
    files: set[Path] = set()

    for pattern in SEARCH_PATTERNS:
        target = root / pattern

        if target.is_dir():
            files |= {
                path
                for path in target.rglob("*")
                if path.suffix in {".php", ".js"} and path.is_file()
            }
        else:
            files |= {path for path in root.glob(pattern) if path.is_file()}

    return sorted(files)


def collect(path: Path) -> tuple[set[str], set[str]]:
    """Return (complete classes, concatenation prefixes) found in one file."""
    text = path.read_text(encoding="utf-8", errors="ignore")
    complete: set[str] = set()
    prefixes: set[str] = set()

    for match in CLASS_RE.finditer(text):
        token = match.group(0)
        remainder = text[match.end() : match.end() + 6]

        if ID_ATTRIBUTE_RE.search(text[max(0, match.start() - 40) : match.start()]):
            # `<div id="esp-header-search">` — an id, not a class.
            continue

        if CONCAT_TAIL_RE.match(remainder):
            # `'esp-field--' . $type` — keep the stem that must have variants.
            prefixes.add(token.rstrip("-"))
            continue

        complete.add(token)

    return complete, prefixes


def has_class(css: str, name: str) -> bool:
    """True when the stylesheet declares this class in any form."""
    if name in css:
        return True

    # Tailwind escapes some characters; check the escaped spelling too.
    escaped = name.replace("-", r"\-")

    return escaped in css


def has_variant(css: str, stem: str) -> bool:
    """True when the stylesheet styles at least one `stem--…` / `stem__…` form."""
    return re.search(re.escape(stem) + r"(-{2}|_{2})[a-z0-9-]+", css) is not None


def main() -> int:
    root = Path(sys.argv[1] if len(sys.argv) > 1 else ".").resolve()

    app_css = (root / "assets/css/app.css").read_text(encoding="utf-8", errors="ignore") if (root / "assets/css/app.css").is_file() else ""
    admin_css = (root / "assets/css/admin.css").read_text(encoding="utf-8", errors="ignore") if (root / "assets/css/admin.css").is_file() else ""

    if not app_css or not admin_css:
        print("Compiled CSS is missing — run the CSS build first.", file=sys.stderr)

        return 2

    missing: dict[str, dict[str, set[str]]] = {"front": {}, "admin": {}, "prefix": {}}

    for path in source_files(root):
        relative = path.relative_to(root).as_posix()

        if relative in IDENTIFIER_SOURCES:
            continue

        context = "admin" if any(relative.startswith(part) for part in ADMIN_SOURCES) else "front"
        css = admin_css if context == "admin" else app_css
        complete, prefixes = collect(path)

        for name in sorted(complete):
            if (
                name in STRUCTURAL_ALLOWLIST
                or name in ID_ALLOWLIST
                or name in CORE_STYLED_ALLOWLIST
                or has_class(css, name)
            ):
                continue

            missing[context].setdefault(name, set()).add(relative)

        for stem in sorted(prefixes):
            if has_class(css, stem) or has_variant(css, stem):
                continue

            missing["prefix"].setdefault(stem + "--…", set()).add(relative)

    total = sum(len(bucket) for bucket in missing.values())

    if not total:
        print("Class coverage OK: every esp-* class emitted by the theme has a rule.")

        return 0

    labels = {
        "front": "assets/css/app.css (front end)",
        "admin": "assets/css/admin.css (admin)",
        "prefix": "concatenated variants",
    }

    for key, label in labels.items():
        if not missing[key]:
            continue

        print(f"\n{ len(missing[key]) } class(es) missing from { label }:")

        for name in sorted(missing[key]):
            sources = ", ".join(sorted(missing[key][name])[:3])
            print(f"  { name }\n      used in: { sources }")

    print(f"\n{ total } missing class(es).")

    return 1


if __name__ == "__main__":
    raise SystemExit(main())
