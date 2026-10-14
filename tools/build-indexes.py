#!/usr/bin/env python3
"""Builds the WordPress and WooCommerce symbol indexes used by verify-wp-api.py.

The theme is verified against real upstream source, never against memory. This
script extracts, for each codebase:

  * functions   — every declared function (including methods, which are useful
                  when checking callback names),
  * hooks       — every literal hook name fired or filtered,
  * dyn_hooks   — hook name *templates* such as `manage_{$post_type}_posts_columns`,
                  used by the verifier to accept the dynamic hook families that
                  WordPress and WooCommerce generate at runtime.

Output is written to `tools/data/*.txt` and committed to the repository, so the
verification runs offline and reproducibly.

Usage:
    python3 tools/build-indexes.py \
        --wordpress /path/to/WordPress \
        --woocommerce /path/to/woocommerce-sources
"""

from __future__ import annotations

import argparse
import re
import sys
from pathlib import Path

FUNCTION_RE = re.compile(
    r"^[ \t]*(?:(?:public|private|protected|static|final|abstract|readonly)\s+)*function[ \t]+"
    r"([a-zA-Z_\x80-\xff][a-zA-Z0-9_\x80-\xff]*)\s*\(",
    re.M,
)
HOOK_RE = re.compile(
    r"(?:do_action|do_action_ref_array|apply_filters|apply_filters_ref_array|"
    r"remove_action|remove_filter)\s*\(\s*'([^']+)'"
)
TEMPLATE_VAR_RE = re.compile(r"\{\$[^}]+\}")
DYN_HOOK_RE = re.compile(
    r"""(?:do_action|do_action_ref_array|apply_filters|apply_filters_ref_array)\s*\(\s*"""
    r""""((?:[^"\\]|\\.)*\{\$[^"\\]+\}(?:[^"\\]|\\.)*)\""""
)

COMMENT_RE = re.compile(r"/\*.*?\*/|//[^\n]*|#[^\n]*", re.S)


def strip_comments(text: str) -> str:
    """Remove PHP comments while keeping the rest of the source intact."""
    return COMMENT_RE.sub(lambda match: "\n" * match.group(0).count("\n"), text)


def collect(paths: list[Path]) -> tuple[set[str], set[str], set[str]]:
    """Return (functions, hooks, dynamic hook templates) found in the files."""
    functions: set[str] = set()
    hooks: set[str] = set()
    dyn_hooks: set[str] = set()

    for path in paths:
        try:
            raw = path.read_text(encoding="utf-8", errors="ignore")
        except OSError:
            continue

        text = strip_comments(raw)

        functions.update(FUNCTION_RE.findall(text))
        hooks.update(HOOK_RE.findall(text))

        for template in DYN_HOOK_RE.findall(text):
            if "{" not in template:
                continue

            # Reject templates that are almost entirely placeholder
            # (`{$field}`, `{$option}`, `{$this->get_hook_prefix()}{$prop}`):
            # compiled to a regex they would match any hook name at all and
            # silently disable the verification. A template must keep a
            # recognisable literal part that identifies the hook family.
            literal = TEMPLATE_VAR_RE.sub("", template)

            if len(literal) < 6:
                continue

            dyn_hooks.add(template)

    return functions, hooks, dyn_hooks


def php_files(root: Path, include_root: bool = False) -> list[Path]:
    """PHP files below a directory, optionally including the directory itself."""
    files = sorted(p for p in root.rglob("*.php") if p.is_file())

    if include_root:
        files.extend(sorted(p for p in root.glob("*.php") if p.is_file()))

    return sorted(set(files))


def write_index(destination: Path, functions: set[str], hooks: set[str], dyn_hooks: set[str], header: str) -> None:
    """Write a three-section symbol index."""
    lines = [f"# {header}", "# section: functions"]
    lines.extend(sorted(functions))
    lines.append("# section: hooks")
    lines.extend(sorted(hooks))
    lines.append("# section: dyn_hooks")
    lines.extend(sorted(dyn_hooks))

    destination.parent.mkdir(parents=True, exist_ok=True)
    destination.write_text("\n".join(lines) + "\n", encoding="utf-8")
    print(f"  {destination}: {len(functions)} functions, {len(hooks)} hooks, {len(dyn_hooks)} templates")


def main() -> int:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--wordpress", type=Path, help="WordPress core checkout")
    parser.add_argument("--woocommerce", type=Path, help="Directory with WooCommerce sources")
    parser.add_argument("--out", type=Path, default=Path(__file__).parent / "data")
    args = parser.parse_args()

    if not args.wordpress and not args.woocommerce:
        parser.print_help()
        return 1

    if args.wordpress:
        files = php_files(args.wordpress / "wp-includes") + php_files(args.wordpress / "wp-admin") + php_files(args.wordpress, include_root=True)
        functions, hooks, dyn_hooks = collect(files)
        write_index(args.out / "wordpress-symbols.txt", functions, hooks, dyn_hooks, "WordPress core symbols")

    if args.woocommerce:
        functions, hooks, dyn_hooks = collect(php_files(args.woocommerce))
        write_index(args.out / "woocommerce-symbols.txt", functions, hooks, dyn_hooks, "WooCommerce plugin symbols")

    return 0


if __name__ == "__main__":
    sys.exit(main())
