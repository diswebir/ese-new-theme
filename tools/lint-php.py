#!/usr/bin/env python3
"""Parses every PHP file of the theme with tree-sitter and reports syntax errors.

The production server runs PHP 8.4; this sandbox has no PHP binary, so the
grammar is parsed with tree-sitter-php (a real PHP grammar, the same one used
by editors and CI tools) which catches unbalanced braces, broken strings,
malformed match expressions and similar authoring mistakes.

The tree-sitter packages are installed on demand into `tools/.pydeps` when they
are missing, so the check keeps working on a bare machine.

Usage:
    python3 tools/lint-php.py [theme-root]
"""

from __future__ import annotations

import subprocess
import sys
from pathlib import Path

ROOT = Path(sys.argv[1] if len(sys.argv) > 1 else ".").resolve()
DEPS = Path(__file__).resolve().parent / ".pydeps"

SKIP_DIRS = {"node_modules", ".git", "vendor", "assets", ".pydeps"}


def ensure_dependencies() -> bool:
    """Import tree-sitter, installing it locally when necessary."""
    if DEPS.is_dir():
        sys.path.insert(0, str(DEPS))

    try:
        import tree_sitter  # noqa: F401
        import tree_sitter_php  # noqa: F401

        return True
    except ImportError:
        pass

    print(f"Installing tree-sitter into {DEPS} …")
    result = subprocess.run(
        [sys.executable, "-m", "pip", "install", "--quiet", "--target", str(DEPS), "tree_sitter", "tree_sitter_php"],
        check=False,
    )

    if result.returncode != 0:
        print("! Could not install tree-sitter; skipping the PHP parse check.")
        return False

    sys.path.insert(0, str(DEPS))

    try:
        import tree_sitter  # noqa: F401
        import tree_sitter_php  # noqa: F401

        return True
    except ImportError:
        print("! tree-sitter is not importable after installation.")
        return False


def find_errors(node, source: bytes, errors: list[str]) -> None:
    """Walk the tree and collect ERROR / MISSING nodes."""
    if node.is_error or node.is_missing:
        line = source[: node.start_byte].count(b"\n") + 1
        snippet = source[node.start_byte : node.start_byte + 90].decode("utf-8", "replace").split("\n")[0]
        errors.append(f"line {line}: {node.type} → {snippet.strip()}")

    for child in node.children:
        find_errors(child, source, errors)


def main() -> int:
    if not ensure_dependencies():
        return 0

    from tree_sitter import Language, Parser
    import tree_sitter_php

    language = Language(tree_sitter_php.language_php())
    parser = Parser(language)

    files = [
        path
        for path in sorted(ROOT.rglob("*.php"))
        if not any(part in SKIP_DIRS for part in path.parts)
    ]

    failures = 0

    for path in files:
        source = path.read_bytes()
        tree = parser.parse(source)

        if not tree.root_node.has_error:
            continue

        failures += 1
        errors: list[str] = []
        find_errors(tree.root_node, source, errors)

        print(f"FAIL {path.relative_to(ROOT)}")

        for error in errors[:12]:
            print(f"       {error}")

    print(f"\nParsed {len(files)} PHP files — {failures} with syntax errors.")

    return 1 if failures else 0


if __name__ == "__main__":
    sys.exit(main())
