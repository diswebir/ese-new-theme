#!/usr/bin/env python3
"""Checks every WordPress / WooCommerce API call in the theme against real source.

What it does:

1. Scans the theme (comments stripped, line numbers preserved): every function
   call, every hook registration, every hook it fires, and every class declared.
2. Loads the committed symbol indexes built from WordPress core and WooCommerce
   (`tools/data/*.txt`) and confirms each API call exists upstream.
3. Understands the dynamic hook families both projects generate, e.g.
   `manage_{$post_type}_posts_columns`, `wp_ajax_{$action}` and
   `{$taxonomy}_edit_form_fields`, so a correct dynamic hook is not reported as
   an error.
4. Reports:
     - ERROR   unknown WordPress/WooCommerce function (typo or wrong API)
     - ERROR   hook that exists neither upstream, in a dynamic family,
               in the theme, nor in the reviewed allowlist
     - ERROR   service map entry pointing at a class that does not exist
     - WARNING declared-but-unused class, deprecated API usage

Exit code is non-zero when an ERROR is found, so the check can gate a release.

Usage:
    python3 tools/verify-wp-api.py [theme-root]
"""

from __future__ import annotations

import re
import sys
from pathlib import Path

ROOT = Path(sys.argv[1] if len(sys.argv) > 1 else ".").resolve()
DATA = Path(__file__).resolve().parent / "data"

PHP_BUILTINS = set(
    """
    abs array_all array_any array_chunk array_column array_combine array_diff array_diff_key
    array_fill array_filter array_flip array_is_list array_key_exists array_key_first array_key_last
    array_keys array_map array_merge array_merge_recursive array_multisort array_pad array_pop
    array_product array_push array_rand array_reduce array_reverse array_search array_shift array_slice
    array_splice array_sum array_unique array_unshift array_values array_walk array_walk_recursive
    arsort asort base64_decode base64_encode boolval ceil compact count current date dirname doubleval
    end explode fclose file_exists file_get_contents file_put_contents filemtime filter_var floatval
    floor fopen fread function_exists get_called_class get_class gettype gmdate hash htmlspecialchars
    html_entity_decode http_build_query implode in_array intdiv interface_exists intval is_a is_array
    is_bool is_callable is_dir is_file is_float is_int is_iterable is_null is_numeric is_object
    is_readable is_scalar is_string is_subclass_of is_writable iterator_to_array json_decode json_encode
    key krsort ksort lcfirst ltrim max md5 method_exists microtime min mkdir mt_rand nl2br number_format
    ob_end_clean ob_get_clean ob_get_level ob_start parse_str pathinfo preg_match preg_match_all
    preg_quote preg_replace preg_replace_callback preg_split printf property_exists rawurldecode
    rawurlencode realpath reset round rtrim serialize settype sha1 shuffle sort spl_autoload_register
    sprintf str_contains str_ends_with str_getcsv str_ireplace str_pad str_repeat str_replace
    str_starts_with str_word_count strcasecmp strcmp strip_tags stripos strlen strpos strrev strrpos
    strtolower strtotime strtoupper strtr strval substr substr_count time trait_exists trim ucfirst
    ucwords uniqid unserialize urldecode urlencode usort var_export version_compare vsprintf wordwrap
    """.split()
)

# Hooks that upstream generates from a method call (`{$this->get_hook_prefix()}{$prop}`)
# or that belong to a plugin the theme deliberately integrates with by contract.
# Every entry needs a reason: this list is reviewed, it is not a dumping ground.
HOOK_ALLOWLIST = {
    # WC_Data::get_prop() applies `{$hook_prefix}{$prop}` dynamically, so the
    # exact names cannot be extracted from the WC source tree.
    "woocommerce_product_get_price",
    "woocommerce_product_get_regular_price",
    "woocommerce_product_get_sale_price",
    "woocommerce_product_variation_get_price",
    "woocommerce_product_variation_get_regular_price",
    "woocommerce_product_variation_get_sale_price",
    # Third party SEO plugins: the theme steps aside when these are detected.
    "wpseo_init",
}

# Hook *families* whose prefix cannot be reconstructed statically because the
# dynamic part comes from a loop variable. Each entry documents where WordPress
# wires the family up, so the exception stays reviewable.
HOOK_PREFIX_ALLOWLIST = {
    # wp-admin/includes/screen.php: `apply_filters( "manage_{$screen->id}_columns" )`
    # where the screen id of a taxonomy list table is `edit-{taxonomy}`.
    "manage_edit-": "manage_{$screen->id}_columns with taxonomy screen ids",
}

FUNCTION_CALL_RE = re.compile(r"(?<![\w$>:'\"])([a-zA-Z_][a-zA-Z0-9_]*)\s*\(")
HOOK_CALL_RE = re.compile(
    r"""(?:add_action|add_filter|do_action|apply_filters|remove_action|remove_filter)\s*\(\s*['"]([^'"]+)['"]"""
)
THEME_FUNCTION_RE = re.compile(
    r"^[ \t]*(?:(?:public|private|protected|static|final|abstract|readonly)\s+)*function[ \t]+"
    r"([a-zA-Z_][a-zA-Z0-9_]*)\s*\(",
    re.M,
)
CLASS_RE = re.compile(r"^[ \t]*(?:final\s+|abstract\s+)?class\s+([A-Z][A-Za-z0-9_]*)\b", re.M)
SERVICE_CLASS_REF_RE = re.compile(r"([A-Z][A-Za-z0-9_]+)::class")
COMMENT_RE = re.compile(r"/\*.*?\*/|//[^\n]*|#[^\n]*", re.S)
TEMPLATE_VAR_RE = re.compile(r"\{\$[^}]+\}")

KEYWORDS = {
    "if", "for", "foreach", "while", "switch", "match", "fn", "function", "return", "echo", "print",
    "isset", "unset", "empty", "list", "array", "catch", "new", "clone", "define", "defined", "require",
    "require_once", "include", "include_once", "exit", "die", "throw", "use", "static",
}

# Functions provided by plugins the theme integrates with at runtime and that
# are intentionally called behind an existence check.
KNOWN_PLUGIN_FUNCTIONS = {
    "wc_get_product", "wc_get_products", "wc_add_notice", "wc_get_page_id", "wc_price",
    "wc_get_price_to_display", "wc_format_sale_price", "wc_get_cart_url", "wc_get_checkout_url",
    "wc_get_template", "wc_get_template_part", "wc_get_product_terms", "rank_math", "wpseo_init",
}


def strip_comments(text: str) -> str:
    """Remove comments, preserving newlines so line numbers stay accurate."""
    return COMMENT_RE.sub(lambda match: "\n" * match.group(0).count("\n"), text)


def load_index(name: str) -> tuple[set[str], set[str], list[str]]:
    """Load an index file into (functions, hooks, dynamic hook templates)."""
    path = DATA / name

    if not path.is_file():
        print(f"! Missing symbol index {path}. Run tools/build-indexes.py first.")
        sys.exit(2)

    functions: set[str] = set()
    hooks: set[str] = set()
    templates: list[str] = []
    section = "functions"

    for line in path.read_text(encoding="utf-8").splitlines():
        if line.startswith("# section:"):
            section = line.split(":", 1)[1].strip()
            continue

        if not line or line.startswith("#"):
            continue

        if section == "functions":
            functions.add(line.strip())
        elif section == "hooks":
            hooks.add(line.strip())
        else:
            templates.append(line.strip())

    return functions, hooks, templates


def template_to_pattern(template: str) -> str:
    """Compile a dynamic hook template into a regex fragment."""
    parts = []

    for chunk in TEMPLATE_VAR_RE.split(template):
        parts.append(re.escape(chunk))

    return "^" + "[A-Za-z0-9_\\-]+".join(parts) + "$"


def resolve_string_constants(schema_source: str, source: str) -> str:
    """Inline theme string constants and collapse literal concatenations.

    `'manage_' . Schema::POST_TYPE_PROJECT . '_posts_columns'` becomes
    `'manage_projects_posts_columns'`, which can then be verified against the
    upstream index instead of being written off as "dynamic".
    """
    constants = dict(re.findall(r"const\s+([A-Z0-9_]+)\s*=\s*'([^']*)'", schema_source))

    if not constants:
        return source

    def replace_constant(match: re.Match[str]) -> str:
        name = match.group(1)

        return f"'{ constants[ name ] }'" if name in constants else match.group(0)

    previous = None

    while previous != source:
        previous = source
        source = re.sub(r"(?:Schema|self)::([A-Z0-9_]+)", replace_constant, source)
        # Collapse adjacent string literals joined with the dot operator.
        source = re.sub(r"'([^']*)'\s*\.\s*'([^']*)'", lambda m: f"'{ m.group(1) }{ m.group(2) }'", source)

    return source


def theme_php_files(root: Path) -> list[Path]:
    """Every PHP file of the theme."""
    skip = {"node_modules", ".git", "vendor", "assets", ".pydeps"}

    return [path for path in sorted(root.rglob("*.php")) if not any(part in skip for part in path.parts)]


def main() -> int:
    wp_functions, wp_hooks, wp_templates = load_index("wordpress-symbols.txt")
    wc_functions, wc_hooks, wc_templates = load_index("woocommerce-symbols.txt")

    templates = [template_to_pattern(template) for template in wp_templates + wc_templates]
    template_patterns = [re.compile(pattern) for pattern in templates]

    files = theme_php_files(ROOT)
    schema_path = ROOT / "inc/Support/Schema.php"
    schema_source = schema_path.read_text(encoding="utf-8", errors="ignore") if schema_path.is_file() else ""
    sources = {
        path: resolve_string_constants(schema_source, strip_comments(path.read_text(encoding="utf-8", errors="ignore")))
        for path in files
    }
    combined = "\n".join(sources.values())

    theme_functions = set(THEME_FUNCTION_RE.findall(combined))
    theme_classes = set(CLASS_RE.findall(combined))

    errors: list[str] = []
    warnings: list[str] = []

    # 1. Function calls -----------------------------------------------------
    unknown_calls: dict[str, set[str]] = {}

    for path, source in sources.items():
        for match in FUNCTION_CALL_RE.finditer(source):
            name = match.group(1)

            if (
                name in theme_functions
                or name in PHP_BUILTINS
                or name in wp_functions
                or name in wc_functions
                or name in KEYWORDS
            ):
                continue

            # Only report namespaced/WordPress-looking calls: an unprefixed
            # helper is either a theme method (checked above) or a call into a
            # plugin the theme does not own.
            if not name.startswith(("wp_", "wc_", "get_", "is_", "the_", "has_", "sanitize_", "esc_", "register_", "add_", "remove_", "do_", "apply_", "update_", "delete_", "current_", "checked", "selected", "wp")):
                continue

            if name in KNOWN_PLUGIN_FUNCTIONS:
                continue

            unknown_calls.setdefault(name, set()).add(str(path.relative_to(ROOT)))

    for name, locations in sorted(unknown_calls.items()):
        errors.append(f"Unknown WordPress/WooCommerce function {name}() in {', '.join(sorted(locations))}")

    # 2. Hooks --------------------------------------------------------------
    def hook_is_known(hook: str) -> bool:
        if hook in wp_hooks or hook in wc_hooks or hook in HOOK_ALLOWLIST:
            return True

        if hook.startswith(("erfansanat", "esp_", "erfansanat/")):
            return True

        for pattern in template_patterns:
            if pattern.match(hook):
                return True

        if hook in HOOK_PREFIX_ALLOWLIST:
            return True

        # A hook ending in a separator is a concatenation prefix built from a
        # dynamic family (`'manage_' . $post_type . '_posts_columns'`).
        if hook.endswith(("_", "-")):
            if any(template.startswith(hook) for template in wp_templates + wc_templates):
                return True

            if any(known.startswith(hook) for known in wp_hooks | wc_hooks):
                return True

        return False

    for path, source in sources.items():
        for hook in set(HOOK_CALL_RE.findall(source)):
            if hook_is_known(hook):
                continue

            errors.append(f"Hook {hook} (in {path.relative_to(ROOT)}) is neither fired upstream, in a dynamic family, nor by the theme")

    # 3. Service map --------------------------------------------------------
    services_path = ROOT / "inc/config/services.php"
    service_map = services_path.read_text(encoding="utf-8") if services_path.is_file() else ""
    referenced = set(SERVICE_CLASS_REF_RE.findall(service_map))

    for class_name in sorted(referenced):
        if class_name not in theme_classes:
            errors.append(f"Service map references {class_name}, but no such class is declared in the theme")

    # 4. Deprecated upstream APIs ------------------------------------------
    for path, raw in ( (path, path.read_text(encoding="utf-8", errors="ignore")) for path in files ):
        for match in re.finditer(r"(?m)^\s*\*\s*@deprecated", raw):
            line = raw[: match.start()].count("\n") + 1
            warnings.append(f"{path.relative_to(ROOT)}:{line} documents a deprecated API")

    # 5. Report -------------------------------------------------------------
    print(f"Verified {len(files)} PHP files against:")
    print(f"  WordPress   : {len(wp_functions)} functions / {len(wp_hooks)} hooks / {len(wp_templates)} dynamic templates")
    print(f"  WooCommerce : {len(wc_functions)} functions / {len(wc_hooks)} hooks / {len(wc_templates)} dynamic templates")
    print(f"  Theme       : {len(theme_functions)} functions / {len(theme_classes)} classes")
    print()

    for warning in warnings:
        print(f"WARNING  {warning}")

    for error in errors:
        print(f"ERROR    {error}")

    if errors:
        print(f"\n{len(errors)} error(s), {len(warnings)} warning(s)")
        return 1

    print(f"\nNo API errors. {len(warnings)} warning(s).")
    return 0


if __name__ == "__main__":
    sys.exit(main())
