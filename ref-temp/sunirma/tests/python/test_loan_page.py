"""
v6.3.0 — Loan page (تسهیلات نیروگاه خورشیدی) source-inspection tests.

The loan page is a first-class theme page: it has its own template, its own
admin tab, its own route, and it is added to the default menu and to the
primary menu of an existing install on upgrade.

These are pure source-inspection tests — they read the theme files and need
no WordPress runtime, so they run anywhere.

Run:
    SANIRMA_THEME_DIR=/path/to/sanirma python -m pytest test_loan_page.py -v
"""

import os
import re

import pytest

THEME_DIR = os.environ.get("SANIRMA_THEME_DIR") or os.path.abspath(
    os.path.join(os.path.dirname(os.path.abspath(__file__)), "..", "..")
)

LOAN_TEMPLATE = "templates/template-loan.php"


def _read(rel_path: str) -> str:
    p = os.path.join(THEME_DIR, rel_path)
    if not os.path.exists(p):
        return ""
    with open(p, "r", encoding="utf-8") as f:
        return f.read()


def test_loan_template_exists():
    assert os.path.exists(os.path.join(THEME_DIR, LOAN_TEMPLATE)), (
        f"{LOAN_TEMPLATE} must exist"
    )


def test_loan_template_has_template_name_header():
    src = _read(LOAN_TEMPLATE)
    assert src, LOAN_TEMPLATE
    assert "Template Name:" in src, "the loan page needs a Template Name header"
    assert "دریافت وام" in src, "the Persian template name should mention وام"


def test_loan_template_has_abspath_guard():
    src = _read(LOAN_TEMPLATE)
    assert "defined( 'ABSPATH' ) || exit;" in src


def test_loan_template_calls_header_and_footer():
    src = _read(LOAN_TEMPLATE)
    assert "get_header()" in src
    assert "get_footer()" in src


def test_loan_template_renders_the_request_form():
    src = _read(LOAN_TEMPLATE)
    assert "sanirma-form" in src, "the loan page must render an AJAX form"
    for field in ("name", "phone", "email", "city", "message"):
        assert f'name="{field}"' in src, f"the loan form needs a {field} field"
    assert 'name="snr_hp"' in src, "the loan form needs the honeypot"
    assert 'name="source"' in src, "the loan form needs the source field"


def test_loan_template_escapes_output():
    src = _read(LOAN_TEMPLATE)
    # Every dynamic echo must go through an escaping helper. Numeric output
    # (an int cast) is safe and needs no escaping.
    for raw in re.findall(r"<\?php\s+echo\s+([^;]+);", src):
        if re.match(r"^\s*\(?\s*int\s*\)", raw):
            continue
        assert (
            "esc_html" in raw or "esc_url" in raw or "esc_attr" in raw
        ), f"unescaped echo in the loan template: {raw.strip()[:80]}"


def test_loan_page_is_a_theme_page():
    src = _read("inc/demo-content.php")
    assert "'loan'" in src, "sanirma_theme_pages() must list the loan page"
    assert "templates/template-loan.php" in src


def test_loan_route_is_registered():
    src = _read("inc/template-helpers.php")
    assert "'loan'" in src, "the route map must know the loan route"
    assert "'page_loan'" in src, "the loan route must map to the page_loan option"
    assert "templates/template-loan.php" in src


def test_loan_page_option_exists_in_schema():
    src = _read("inc/options-schema.php")
    assert "'page_loan'" in src, "the routing tab needs a page_loan field"


def test_loan_admin_tab_exists():
    src = _read("inc/options-schema.php")
    assert "'loan'" in src, "the schema needs a loan tab"
    # The core loan settings must be present.
    for key in ("loan_amount", "loan_interest", "loan_installment", "loan_grace",
                "loan_steps", "loan_services", "loan_faq", "loan_form_btn",
                "loan_form_type", "loan_title", "loan_desc"):
        assert f"'{key}'" in src, f"the loan tab needs a {key} field"


def test_loan_options_are_read_by_the_template():
    src = _read(LOAN_TEMPLATE)
    for key in ("loan_title", "loan_desc", "loan_amount", "loan_interest",
                "loan_installment", "loan_grace", "loan_form_btn", "loan_form_type"):
        assert f"'{key}'" in src, f"the loan template must read {key}"
    # Repeaters.
    for key in ("loan_steps", "loan_services", "loan_faq"):
        assert f"sanirma_rows( '{key}' )" in src, f"the loan template must read {key}"


def test_loan_page_is_in_the_default_menu():
    src = _read("inc/demo-content.php")
    assert "وام نیروگاه خورشیدی" in src, (
        "the default menu must contain the loan link"
    )


def test_loan_page_is_in_the_fallback_menu():
    """The fallback menu is what the header and the mobile drawer render
    when no menu is assigned to the primary location."""
    src = _read("inc/nav-walker.php")
    assert "وام نیروگاه خورشیدی" in src, (
        "the fallback menu must contain the loan link"
    )
    assert "sanirma_url( '/loan' )" in src


def test_loan_page_is_in_the_footer_links():
    src = _read("footer.php")
    assert "sanirma_url( '/loan' )" in src, "the footer must link the loan page"


def test_loan_lead_kind_is_registered():
    src = _read("inc/admin/leads.php")
    assert "'loan'" in src, "the lead inbox needs a loan kind"
    assert "وام" in src or "تسهیلات" in src, "the loan kind needs a Persian label"


def test_tools_screen_has_a_create_loan_button():
    src = _read("inc/admin/tools.php")
    assert "sanirma_create_loan" in src, (
        "the tools screen needs a button that creates the loan page"
    )
    assert "sanirma_add_loan_to_menu" in src, (
        "the button must also link the page into the primary menu"
    )


def test_menu_helper_is_idempotent():
    """The helper must never duplicate an existing menu item."""
    src = _read("inc/options.php")
    assert "function sanirma_add_loan_to_menu()" in src
    body = src.split("function sanirma_add_loan_to_menu()", 1)[1]
    # It has to look for an existing link before inserting.
    assert "wp_get_nav_menu_items" in body
    assert "untrailingslashit" in body


def test_version_migration_adds_the_loan_menu_entry():
    src = _read("inc/options.php")
    assert "sanirma_add_loan_to_menu" in src, (
        "the version migration must add the loan link to the menu"
    )


def test_missing_pages_migration_accepts_a_slug_filter():
    src = _read("inc/options.php")
    assert "function sanirma_missing_theme_pages( $only = array() )" in src
    assert "function sanirma_migrate_missing_pages( $only = array() )" in src


def test_loan_page_is_reachable_via_sanirma_url():
    """sanirma_url('/loan') must resolve through the route map."""
    src = _read("inc/template-helpers.php")
    assert "'loan'" in src
    assert "'page_loan'" in src


def test_loan_page_not_added_to_the_sitemap_exclusion():
    """The loan page is public content — it must stay indexable."""
    src = _read("inc/seo.php")
    assert "'sanirma_lead'" in src
    assert "'sanirma_faq'" in src
    assert "sanirma_loan" not in src, "the loan page must not be excluded from the sitemap"


if __name__ == "__main__":
    raise SystemExit(pytest.main([__file__, "-v"]))
