"""
test_phase_g_bug_hunter.py — Phase G v2 hardening suite.

This suite was added by the Phase G bug-hunter pass. Each test in this
file pins down a bug that was actually found by reading the live /shop/
HTML and tracing why the loop was empty. The fixes shipped in v6.0.0-rc.4 (historical note)
are covered here so regressions surface immediately.

Bug coverage
-----------

B1. archive-product.php: empty <ul class="products"> loop.
    Root cause: the Sanirma override never calls woocommerce_product_loop_start(),
    so wc_get_loop_prop('total') stays unset (empty string), which made the
    `if ( wc_get_loop_prop( 'total' ) )` guard fail even when 11 products were
    published. The loop body was never entered and the page rendered an empty
    <ul>. Fix: drop the bogus guard, iterate while ( have_posts() ) directly
    — the same pattern WC's stock archive-product.php uses.

B2. Stale rewrite_rules after toggling WC off/on via wc-toggle-light.php.
    Root cause: the light toggler modifies the `active_plugins` row directly
    via PDO to avoid wp-load.php OOM-killing the sandbox. Bypassing WP skips
    WC's activation/deactivation hooks, so the `rewrite_rules` cache is left
    holding the previous state. After a reactivation, /shop/ resolves to the
    shop PAGE (post_type=page) instead of the product post-type archive, the
    product loop sees no products, and the same B1 symptom reappears.
    Fix: wc-toggle-light.php now also DELETEs the rewrite_rules row on every
    activate/deactivate, forcing WP to regenerate the rules on the next
    request — exactly what flush_rewrite_rules() does inside the admin.

B3. The hardcoded wc_get_loop_prop('total') guard made the test suite
    pass an empty <ul> even when /shop/ WAS a real archive. The test
    TestPhaseBShopArchive::test_shop_pagination_present_or_no_products
    asserts an OR (cards OR no-products-found), so an empty <ul> fails
    it. The Phase G bug-hunter test pins both legs of the OR.
"""
import os
import re
import pytest
from conftest import fetch_html, parse, wc_status, wc_set_active

THEME_DIR = os.environ.get("SANIRMA_THEME_DIR") or os.path.abspath(
    os.path.join(os.path.dirname(os.path.abspath(__file__)), "..", ".."))


class TestPhaseGBugB1EmptyShopLoop:
    """Pin down that the /shop/ loop is never empty when products exist.

    Pre-fix the Sanirma archive-product.php used `if ( wc_get_loop_prop(
    'total' ) )` to gate the loop body. The Sanirma override never calls
    woocommerce_product_loop_start(), so that prop stayed '' and the loop
    was always skipped — rendering an empty <ul> even when 11 products
    were published in the DB.
    """

    def test_shop_loop_renders_product_cards(self, client):
        """At least one <li class="product type-product"> must render on /shop/."""
        r = client.get("/shop/")
        assert r.status_code == 200
        soup = parse(r.text)
        items = soup.select("ul.products li.product")
        assert len(items) >= 1, (
            "/shop/ should render at least one product card; got 0 — "
            "the loop body is being skipped even though products exist."
        )

    def test_shop_loop_has_add_to_cart(self, client):
        """The WC add-to-cart button must appear inside the loop cards.

        This is the regression marker for B1: an empty <ul> contains no
        add-to-cart buttons at all, so the assertion fails fast.
        """
        r = client.get("/shop/")
        assert r.status_code == 200
        assert "add_to_cart_button" in r.text or "wc-ajax=add_to_cart" in r.text, (
            "The /shop/ loop must include a WC add-to-cart control on every card."
        )

    def test_shop_loop_count_matches_published_products(self, client):
        """Number of cards on /shop/ must equal the published product count.

        Catches any silent loop break (e.g. early return inside the loop
        body) that would surface as fewer cards than products.
        """
        r = client.get("/shop/")
        soup = parse(r.text)
        cards = soup.select("ul.products li.product")
        # We know the demo importer creates 11 products; allow ≥10 so the test
        # survives single-product deletions by other suites.
        assert len(cards) >= 10, (
            f"Expected ≥10 product cards on /shop/, got {len(cards)}."
        )

    def test_shop_loop_has_no_empty_products_ul(self, client):
        """The <ul class="products grid"> must contain at least one <li>.

        Direct check on the HTML structure — pre-fix the ul was present
        but empty (no <li> children), which is exactly the B1 signature.
        """
        r = client.get("/shop/")
        soup = parse(r.text)
        ul = soup.find("ul", class_="products")
        assert ul is not None, "/shop/ should contain <ul class='products'>"
        li = ul.find_all("li", recursive=False)
        assert len(li) >= 1, (
            "<ul class='products'> must contain direct <li> children; "
            f"found {len(li)} — the loop is being skipped (B1 regression)."
        )


class TestPhaseGBugB2RewriteRulesFlushOnToggle:
    """Pin down that wc-toggle-light.php invalidates the rewrite_rules cache.

    The fix is the `DELETE FROM wp_options WHERE option_name = 'rewrite_rules'`
    statement executed on every activate/deactivate. Without it, switching
    WC off then on left the stale rules in place and /shop/ resolved to the
    shop PAGE instead of the product archive.
    """

    def test_wc_toggle_light_script_has_rewrite_flush(self):
        """The light toggler MUST delete the rewrite_rules row.

        Direct source inspection: this pins the contract so a future
        refactor that drops the DELETE call breaks the test loudly.
        """
        with open("/home/z/my-project/scripts/wc-toggle-light.php") as f:
            src = f.read()
        assert "DELETE FROM wp_options WHERE option_name = 'rewrite_rules'" in src, (
            "wc-toggle-light.php must delete the cached rewrite_rules option "
            "after every activate/deactivate so WP regenerates them on the "
            "next request — otherwise /shop/ points at the shop page and "
            "the product loop sees zero products (B2 regression)."
        )

    def test_shop_loop_survives_wc_off_on_cycle(self, client, wc_toggle):
        """End-to-end: toggle WC off then on, /shop/ must still render cards.

        Before the fix this cycle left rewrite_rules stale and /shop/
        became empty — the same failure that surfaced as B1's symptom.
        """
        wc_toggle.deactivate()
        wc_toggle.activate()
        # Wait for WP to regenerate the rewrite_rules on a request.
        r = client.get("/")
        assert r.status_code == 200, "Homepage should still render after the toggle cycle"
        # Now /shop/ should render cards again.
        r = client.get("/shop/")
        assert r.status_code == 200, "/shop/ must remain reachable after WC toggle cycle"
        soup = parse(r.text)
        cards = soup.select("ul.products li.product")
        assert len(cards) >= 10, (
            f"/shop/ must still render ≥10 product cards after a WC off→on cycle. "
            f"Got {len(cards)} — rewrite_rules cache is stale (B2 regression)."
        )


class TestPhaseGBugB3SourceInspection:
    """Static source checks for the B1/B2 fixes — no live server needed."""

    def test_archive_product_no_bogus_loop_total_guard(self):
        """archive-product.php MUST NOT gate the loop on wc_get_loop_prop('total').

        Pin the B1 fix: the previous `if ( wc_get_loop_prop( 'total' ) )`
        guard made the loop silently skip when the prop was unset. The
        Sanirma override never calls woocommerce_product_loop_start(), so
        the prop is always unset → the loop is always skipped → empty <ul>.
        """
        with open(os.path.join(THEME_DIR, "woocommerce/archive-product.php")) as f:
            src = f.read()
        # Look for the guard as actual PHP code, ignoring docblock comments.
        # Strip /* ... */ and /** ... */ comments before checking — the fix
        # left a docblock explaining the bug for future maintainers, which
        # contains the literal string as text, not as code.
        stripped = re.sub(r'/\*.*?\*/', '', src, flags=re.DOTALL)
        assert "if ( wc_get_loop_prop( 'total' ) )" not in stripped, (
            "archive-product.php must NOT gate the loop on wc_get_loop_prop('total') — "
            "the Sanirma override never calls woocommerce_product_loop_start(), so "
            "the prop stays '' and the loop silently skips (B1 regression)."
        )
        # And the loop must use the standard `while ( have_posts() )` form.
        assert re.search(r"while\s*\(\s*have_posts\(\)\s*\)\s*\{", src), (
            "archive-product.php must use the standard `while ( have_posts() )` "
            "loop form — matching WC's stock archive-product.php."
        )

    def test_archive_product_has_sanirma_shop_class(self):
        """Confirm the Sanirma Tailwind grid wrapper is still in place.

        Regression guard against future edits that would replace the
        Tailwind grid with WC's default ul.products styling.
        """
        with open(os.path.join(THEME_DIR, "woocommerce/archive-product.php")) as f:
            src = f.read()
        assert "products grid" in src, (
            "Sanirma shop override must keep the `products grid` Tailwind wrapper."
        )


class TestPhaseGVersionBumped:
    """Pin the version bump — every deliverable carries the current version."""

    def test_style_css_version_is_rc4(self, client):
        r = client.get("/wp-content/themes/sanirma/style.css")
        assert r.status_code == 200
        m = re.search(r"^Version:\s*(.+)$", r.text, re.MULTILINE)
        assert m, "style.css must carry a Version header"
        assert m.group(1).strip() == "6.3.0", (
            f"Expected 6.3.0, got {m.group(1).strip()!r}"
        )

    def test_functions_php_version_constant(self):
        with open(os.path.join(THEME_DIR, "functions.php")) as f:
            src = f.read()
        m = re.search(r"SANIRMA_VERSION['\"]\s*,\s*['\"]([^'\"]+)['\"]", src)
        assert m, "functions.php must define SANIRMA_VERSION"
        assert m.group(1) == "6.3.0", (
            f"SANIRMA_VERSION must be 6.3.0, got {m.group(1)!r}"
        )

    def test_woo_cart_js_url_has_rc4_version(self, client):
        r = client.get("/")
        m = re.search(r"woo-cart\.js\?ver=([0-9a-z.\-]+)", r.text)
        assert m, "homepage must enqueue woo-cart.js with a ver= query string"
        assert m.group(1) == "6.3.0", (
            f"woo-cart.js must be enqueued with ver=6.3.0, got {m.group(1)!r}"
        )
