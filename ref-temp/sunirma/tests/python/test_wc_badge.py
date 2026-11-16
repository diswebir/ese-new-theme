"""
Phase F — Header / footer / nav cart badge tests.

Covers the unified badge renderer, the WooCommerce-native fragment pipeline,
the nav cart item (assigned menu + fallback), the mobile drawer row, the
theme-settings controllers, and the fallback-menu shop-link repair.

  1. Files exist and are syntactically valid (PHP + JS).
  2. Source-level integration (filters registered, DRY renderer used, CSS/JS hooks).
  3. Settings controllers (schema + live admin page).
  4. Live SSR badges via a guest session (header / nav / mobile-bar).
  5. The WC fragment pipeline (get_refreshed_fragments) — empty + filled cart.
  6. Nav cart item controllers (header_nav_cart / mmenu_cart / nav_cart_subtotal).
  7. Fallback menu — shop link repaired, WC-aware, soft dependency.
  8. Assigned-menu path — wp_nav_menu_items filter appends the item live.
  9. Badge renderer unit test (bare PHP, stubs).
 10. Regressions (cart page takeover, shop, version bump).

Run:
    cd /home/z/my-project/workspace/sanirma/tests/python
    python3 -m pytest test_wc_badge.py -v
"""

import os
import re
import json
import time
import sqlite3
import subprocess

import httpx
import pytest
from bs4 import BeautifulSoup

from conftest import (
    BASE_URL,
    RUN_PHP,
    PHP_BIN,
    wc_set_active,
    wc_status,
)


# ----------------------------------------------------------------------------
# Helpers
# ----------------------------------------------------------------------------

THEME_DIR = os.environ.get("SANIRMA_THEME_DIR") or os.path.abspath(os.path.join(os.path.dirname(os.path.abspath(__file__)), "..", ".."))
WC_DB_PATH = "/home/z/my-project/sandbox/wp/wp-content/database/.ht.sqlite"
TEST_PRODUCT_ID = 10  # "Test Solar Panel 550W", price 1,200,000
PHP_ENV = {**os.environ,
           "LD_LIBRARY_PATH": "/home/z/my-project/sandbox/local/usr/lib/x86_64-linux-gnu"}


def _read_file(rel_path: str) -> str:
    p = os.path.join(THEME_DIR, rel_path)
    if not os.path.exists(p):
        return ""
    with open(p, "r", encoding="utf-8") as f:
        return f.read()


def _file_exists(rel_path: str) -> bool:
    return os.path.exists(os.path.join(THEME_DIR, rel_path))


@pytest.fixture()
def fresh_client():
    """A function-scoped anonymous httpx client — isolated WC guest session."""
    transport = httpx.HTTPTransport(retries=2)
    with httpx.Client(
        base_url=BASE_URL, transport=transport, follow_redirects=True, timeout=30.0
    ) as c:
        yield c


def _add_to_cart(client: httpx.Client, product_id: int = TEST_PRODUCT_ID, qty: int = 1):
    r = client.post(
        "/?wc-ajax=add_to_cart",
        data={"product_id": str(product_id), "quantity": str(qty)},
    )
    assert r.status_code == 200, f"add_to_cart returned HTTP {r.status_code}"
    return r.json()


def _fragments(client: httpx.Client) -> dict:
    r = client.get("/?wc-ajax=get_refreshed_fragments")
    assert r.status_code == 200, f"get_refreshed_fragments HTTP {r.status_code}"
    return r.json().get("fragments", {})


def _php_serialize_str(s: str) -> str:
    return f's:{len(s.encode("utf-8"))}:"{s}";'


def _db_exec(query: str, params=(), fetch: bool = False, retries: int = 6):
    """Run one statement with lock-retry (the WP server shares the DB)."""
    delay = 0.4
    for attempt in range(retries):
        con = None
        try:
            con = sqlite3.connect(WC_DB_PATH, timeout=10.0)
            cur = con.cursor()
            cur.execute(query, params)
            rows = cur.fetchall() if fetch else None
            con.commit()
            return rows
        except sqlite3.OperationalError as e:
            if con:
                try:
                    con.close()
                except Exception:
                    pass
            if "locked" in str(e) and attempt < retries - 1:
                time.sleep(delay)
                delay *= 2
                continue
            raise
        finally:
            if con:
                try:
                    con.close()
                except Exception:
                    pass
    return None


def set_theme_options(overrides: dict) -> None:
    """Upsert the sanirma_options row with only the given overrides."""
    con = sqlite3.connect(WC_DB_PATH, timeout=10.0)
    cur = con.cursor()
    for attempt in range(6):
        try:
            if not overrides:
                cur.execute("DELETE FROM wp_options WHERE option_name = 'sanirma_options'")
            else:
                body = "".join(
                    _php_serialize_str(k) + _php_serialize_str(str(v))
                    for k, v in overrides.items()
                )
                value = f"a:{len(overrides)}:{{{body}}}"
                cur.execute(
                    "INSERT INTO wp_options (option_name, option_value, autoload) "
                    "VALUES ('sanirma_options', ?, 'yes') "
                    "ON CONFLICT(option_name) DO UPDATE SET option_value = excluded.option_value",
                    (value,),
                )
            con.commit()
            break
        except sqlite3.OperationalError as e:
            if "locked" in str(e) and attempt < 5:
                time.sleep(0.4 * (2 ** attempt))
                continue
            raise
    con.close()


@pytest.fixture()
def default_theme_options():
    """Restore pure schema defaults (drop the override row) after each test."""
    yield
    set_theme_options({})


def _get_theme_mods() -> str:
    rows = _db_exec(
        "SELECT option_value FROM wp_options WHERE option_name = 'theme_mods_sanirma'",
        fetch=True,
    )
    return rows[0][0] if rows else ""


def _set_theme_mods(value: str) -> None:
    _db_exec(
        "INSERT INTO wp_options (option_name, option_value, autoload) "
        "VALUES ('theme_mods_sanirma', ?, 'yes') "
        "ON CONFLICT(option_name) DO UPDATE SET option_value = excluded.option_value",
        (value,),
    )


@pytest.fixture(scope="module", autouse=True)
def _phase_f_module_reset():
    """Module fixture: clean stale option row + relax product stock once."""
    assert wc_status() == "ACTIVE", "Phase F tests need WooCommerce ACTIVE"
    set_theme_options({})
    _db_exec(
        "UPDATE wp_postmeta SET meta_value = '5000' "
        "WHERE meta_key = '_stock' AND post_id = ?",
        (TEST_PRODUCT_ID,),
    )
    yield
    set_theme_options({})


# ----------------------------------------------------------------------------
# Group 1 — Files + lint
# ----------------------------------------------------------------------------


class TestPhaseFFiles:
    FILES = [
        "inc/wc-cart-adapter.php",
        "header.php",
        "footer.php",
        "inc/nav-walker.php",
        "inc/options-schema.php",
        "assets/js/woo-cart.js",
        "assets/css/woocommerce.css",
        "style.css",
    ]

    @pytest.mark.parametrize("rel", FILES)
    def test_file_exists(self, rel):
        assert _file_exists(rel), f"Missing Phase F file: {rel}"

    @pytest.mark.parametrize("rel", [f for f in FILES if f.endswith(".php")])
    def test_php_lint(self, rel):
        out = subprocess.run(
            [PHP_BIN, "-l", os.path.join(THEME_DIR, rel)],
            capture_output=True, text=True, timeout=20, env=PHP_ENV,
        )
        assert out.returncode == 0, out.stderr

    def test_js_lint(self):
        out = subprocess.run(
            ["node", "--check", os.path.join(THEME_DIR, "assets/js/woo-cart.js")],
            capture_output=True, text=True, timeout=20,
        )
        assert out.returncode == 0, out.stderr


# ----------------------------------------------------------------------------
# Group 2 — Source-level integration
# ----------------------------------------------------------------------------


class TestPhaseFSourceIntegration:
    def test_fragment_filter_registered(self):
        src = _read_file("inc/wc-cart-adapter.php")
        assert "add_filter( 'woocommerce_add_to_cart_fragments', 'sanirma_wc_cart_fragments' )" in src, (
            "badge fragments must be registered on woocommerce_add_to_cart_fragments"
        )

    def test_nav_items_filter_registered(self):
        src = _read_file("inc/wc-cart-adapter.php")
        assert "add_filter( 'wp_nav_menu_items', 'sanirma_wc_append_nav_cart', 20, 2 )" in src

    def test_header_uses_unified_renderer(self):
        src = _read_file("header.php")
        assert "sanirma_wc_cart_badge_html( 'header' )" in src, (
            "header.php must render its badge via the unified Phase F renderer"
        )
        assert "min-w-[18px]" not in src, (
            "header.php must not hardcode badge markup anymore (DRY renderer owns it)"
        )

    def test_footer_uses_unified_renderer(self):
        src = _read_file("footer.php")
        assert "sanirma_wc_cart_badge_html( 'mobile' )" in src, (
            "footer.php mobile-bar badge must use the unified renderer"
        )

    def test_fallback_menu_is_wc_aware(self):
        src = _read_file("inc/nav-walker.php")
        assert "sanirma_wc_active()" in src and "'product'" in src, (
            "fallback menu shop entry must check WC and use the product post type"
        )
        assert "'sanirma_product'" not in src, (
            "the retired sanirma_product CPT must not be referenced anymore"
        )

    def test_fallback_appends_nav_cart(self):
        src = _read_file("inc/nav-walker.php")
        assert "sanirma_wc_nav_cart_item()" in src, (
            "desktop fallback menu must also append the cart item"
        )

    def test_js_listens_to_wc_events(self):
        src = _read_file("assets/js/woo-cart.js")
        for token in (
            "added_to_cart",
            "removed_from_cart",
            "wc_fragments_refreshed",
            "wc_fragments_added",
            "updated_wc_div",
            "updated_cart_totals",
        ):
            assert token in src, f"woo-cart.js must listen to {token}"

    def test_js_pop_animation_and_subtotal(self):
        src = _read_file("assets/js/woo-cart.js")
        assert "is-pop" in src, "badge pop animation class missing"
        assert "sanirma-nav-cart__subtotal" in src, "JS subtotal setter missing"

    def test_css_has_nav_cart_and_pop(self):
        src = _read_file("assets/css/woocommerce.css")
        assert ".sanirma-nav-cart__badge" in src
        assert "snr-badge-pop" in src, "badge pop keyframes missing"
        assert ".sanirma-mcart-row" in src

    def test_version_bumped(self):
        assert "Version: 6.3.0" in _read_file("style.css")
        assert "6.3.0" in _read_file("functions.php")


# ----------------------------------------------------------------------------
# Group 3 — Settings controllers
# ----------------------------------------------------------------------------


class TestPhaseFSettings:
    SCHEMA_CASES = [
        ("header_nav_cart", "آیتم سبد خرید در منوی اصلی", "1"),
        ("nav_cart_subtotal", "نمایش جمع کل کنار سبد", "0"),
        ("mmenu_cart", "ردیف سبد خرید در منو", "1"),
    ]

    @pytest.mark.parametrize("key,label,default", SCHEMA_CASES)
    def test_controller_in_schema(self, key, label, default):
        src = _read_file("inc/options-schema.php")
        m = re.search(
            rf"'{key}'\s*=>\s*array\((.*?)\n\s*\),",
            src, re.S,
        )
        assert m, f"settings controller {key} missing from options schema"
        body = m.group(1)
        assert f"'label'" in body and label in body, f"{key} Persian label mismatch"
        assert f"'default' => {default}" in body, f"{key} default must be {default}"

    def test_controllers_render_live(self, admin_session):
        """The theme options admin page renders all three Phase F controllers."""
        r = admin_session.get(
            "/wp-admin/admin.php", params={"page": "sanirma", "tab": "header"}
        )
        assert r.status_code == 200
        for key in ("header_nav_cart", "nav_cart_subtotal", "mmenu_cart"):
            assert f"sanirma[{key}]" in r.text, f"{key} not rendered in settings"


# ----------------------------------------------------------------------------
# Group 4 — Live SSR badges (guest session)
# ----------------------------------------------------------------------------


class TestLiveBadges:
    def test_empty_cart_badge_hidden_everywhere(self, fresh_client):
        html = fresh_client.get("/").text
        hdr = re.search(r'<span class="([^"]*sanirma-cart-count--hdr[^"]*)"[^>]*>([^<]*)</span>', html)
        nav = re.search(r'<span class="([^"]*sanirma-nav-cart__badge[^"]*)"[^>]*>([^<]*)</span>', html)
        assert hdr, "header badge span missing on homepage"
        assert nav, "nav badge span missing on homepage"
        assert "hidden" in hdr.group(1), "empty-cart header badge must be hidden"
        assert "hidden" in nav.group(1), "empty-cart nav badge must be hidden"
        assert hdr.group(2).strip() == "۰", "badge should render Persian zero"

    def test_header_badge_updates_with_cart(self, fresh_client):
        _add_to_cart(fresh_client, qty=2)
        html = fresh_client.get("/").text
        m = re.search(r'<span class="([^"]*sanirma-cart-count--hdr[^"]*)"[^>]*>([^<]*)</span>', html)
        assert m, "header badge span missing"
        assert "hidden" not in m.group(1)
        assert m.group(2).strip() == "۲", "header badge must show Persian ۲ (qty 2)"

    def test_mobile_bar_badge_updates(self, fresh_client):
        html0 = fresh_client.get("/").text
        bar = re.search(r'<span class="([^"]*sanirma-cart-count--bar[^"]*)"', html0)
        assert bar, "mobile-bar badge span missing (footer)"
        assert "sanirma-mobile-bar__badge" in bar.group(1)

        _add_to_cart(fresh_client, qty=1)
        html1 = fresh_client.get("/").text
        m = re.search(r'<span class="([^"]*sanirma-cart-count--bar[^"]*)"[^>]*>([^<]*)</span>', html1)
        assert "hidden" not in m.group(1)
        assert m.group(2).strip() == "۱"

    def test_nav_item_links_to_cart_page(self, fresh_client):
        html = fresh_client.get("/").text
        m = re.search(r'<a class="sanirma-navlink sanirma-nav-cart__link" href="([^"]+)"', html)
        assert m, "nav cart link missing"
        assert "/cart" in m.group(1), f"nav cart link must point at the cart page, got {m.group(1)}"

    def test_mobile_drawer_cart_row_present(self, fresh_client):
        html = fresh_client.get("/").text
        assert 'sanirma-mcart-row' in html, "mobile drawer cart row missing"
        assert 'sanirma-mobile-menu__cart' in html, "drawer cart wrapper missing"


# ----------------------------------------------------------------------------
# Group 5 — WooCommerce fragment pipeline
# ----------------------------------------------------------------------------


class TestFragmentPipeline:
    def test_fragment_keys_registered_empty_cart(self, fresh_client):
        frags = _fragments(fresh_client)
        for key in (
            ".sanirma-cart-count--hdr",
            ".sanirma-cart-count--bar",
            ".sanirma-nav-cart__badge",
        ):
            assert key in frags, f"fragment {key} not registered"

    def test_empty_cart_fragments_hidden(self, fresh_client):
        frags = _fragments(fresh_client)
        assert "hidden" in frags[".sanirma-cart-count--hdr"]
        assert "hidden" in frags[".sanirma-nav-cart__badge"]
        assert "sanirma-mobile-bar__badge" in frags[".sanirma-cart-count--bar"]

    def test_fragments_update_after_add_to_cart(self, fresh_client):
        _add_to_cart(fresh_client, qty=3)
        frags = _fragments(fresh_client)
        hdr = frags[".sanirma-cart-count--hdr"]
        nav = frags[".sanirma-nav-cart__badge"]
        bar = frags[".sanirma-cart-count--bar"]
        assert "hidden" not in hdr and "۳" in hdr
        assert "hidden" not in nav and "۳" in nav
        assert "hidden" not in bar and "۳" in bar

    def test_wc_own_fragment_still_present(self, fresh_client):
        """Our filter must extend — never replace — WC's fragment set."""
        frags = _fragments(fresh_client)
        assert any("widget_shopping_cart" in k for k in frags), (
            "WC's own mini-cart fragment disappeared — our filter must not clobber it"
        )

    def test_subtotal_fragment_gated_by_controller(self, fresh_client, default_theme_options):
        # Default: subtotal toggle off → no subtotal fragment.
        frags = _fragments(fresh_client)
        assert ".sanirma-nav-cart__subtotal" not in frags

        set_theme_options({"nav_cart_subtotal": "1"})
        frags = _fragments(fresh_client)
        assert ".sanirma-nav-cart__subtotal" in frags
        # Empty cart → the خالی variant with a stable selector.
        assert "سبد خالی" in frags[".sanirma-nav-cart__subtotal"]
        assert 'class="sanirma-nav-cart__subtotal is-empty"' in frags[".sanirma-nav-cart__subtotal"]

        _add_to_cart(fresh_client, qty=1)
        frags = _fragments(fresh_client)
        sub = frags[".sanirma-nav-cart__subtotal"]
        assert "جمع:" in sub
        assert "woocommerce-Price-amount" in sub, "subtotal must use wc_price markup"
        assert "is-empty" not in sub


# ----------------------------------------------------------------------------
# Group 6 — Nav cart controllers (live toggles)
# ----------------------------------------------------------------------------


class TestNavCartControllers:
    def test_header_nav_cart_off(self, fresh_client, default_theme_options):
        set_theme_options({"header_nav_cart": "0"})
        html = fresh_client.get("/").text
        assert "sanirma-nav-cart__link" not in html, "nav cart item must disappear when toggled off"
        # The header icon badge survives (independent surface).
        assert "sanirma-cart-count--hdr" in html

    def test_header_nav_cart_on_default(self, fresh_client, default_theme_options):
        html = fresh_client.get("/").text
        assert "sanirma-nav-cart__link" in html, "nav cart item must render by default (toggle=1)"

    def test_mmenu_cart_off(self, fresh_client, default_theme_options):
        set_theme_options({"mmenu_cart": "0"})
        html = fresh_client.get("/").text
        assert "sanirma-mcart-row" not in html, "drawer cart row must disappear when toggled off"

    def test_subtotal_rendered_when_enabled(self, fresh_client, default_theme_options):
        set_theme_options({"nav_cart_subtotal": "1"})
        _add_to_cart(fresh_client, qty=1)
        html = fresh_client.get("/").text
        m = re.search(r'<span class="sanirma-nav-cart__subtotal">([^<]*)', html)
        assert m and "جمع" in m.group(1), "subtotal must render next to the nav item"
        assert "woocommerce-Price-amount" in html

    def test_subtotal_absent_by_default(self, fresh_client, default_theme_options):
        html = fresh_client.get("/").text
        assert 'class="sanirma-nav-cart__subtotal"' not in html, (
            "subtotal must not render unless nav_cart_subtotal is enabled"
        )


# ----------------------------------------------------------------------------
# Group 7 — Fallback menu + soft dependency
# ----------------------------------------------------------------------------


class TestFallbackMenu:
    def test_shop_link_present_with_wc(self, fresh_client):
        """Phase F repair: fallback menu links فروشگاه تجهیزات to the WC shop."""
        html = fresh_client.get("/").text
        soup = BeautifulSoup(html, "html.parser")
        links = [
            a for a in soup.find_all("a")
            if a.get_text(strip=True) == "فروشگاه تجهیزات"
        ]
        assert links, "fallback shop link missing"
        href = links[0].get("href", "")
        assert "/shop/" in href, f"shop link must point at /shop/, got {href}"

    def test_footer_shop_link_wc_aware(self, fresh_client):
        """Phase F repair: the default footer column links the shop to /shop/."""
        html = fresh_client.get("/").text
        m = re.search(r'href="([^"]+)"[^>]*><span[^>]*></span>فروشگاه تجهیزات</a>', html)
        assert m, "footer shop link missing"
        assert "/shop/" in m.group(1), f"footer shop link must point at /shop/, got {m.group(1)}"

    def test_legacy_products_slug_gone(self, fresh_client):
        html = fresh_client.get("/").text
        assert 'href="http://127.0.0.1:8080/products/"' not in html
        assert "/products/" not in html.replace("/shop/", ""), (
            "the retired /products/ CPT archive must not be linked anywhere"
        )

    def test_soft_dependency_wc_off(self, fresh_client, wc_toggle):
        """With WC deactivated the storefront chrome degrades gracefully."""
        assert wc_toggle.deactivate() == "DEACTIVATED"
        try:
            r = fresh_client.get("/")
            assert r.status_code == 200, "homepage must stay alive with WC off"
            html = r.text
            assert "sanirma-nav-cart__link" not in html, "nav cart item must vanish"
            assert "sanirma-mcart-row" not in html, "drawer cart row must vanish"
            assert "sanirma-cart-count--hdr" not in html, "header badge must vanish"
            assert "فروشگاه تجهیزات" not in html, "shop fallback link must vanish"

            # The wc-ajax fragment endpoint is gone with the plugin.
            r2 = fresh_client.get("/?wc-ajax=get_refreshed_fragments")
            assert r2.status_code == 200
            try:
                payload = r2.json()
            except Exception:
                payload = {}
            assert not (isinstance(payload, dict) and "fragments" in payload), (
                "no WC fragments may be served while WC is inactive"
            )
        finally:
            assert wc_toggle.activate() == "ACTIVATED"


# ----------------------------------------------------------------------------
# Group 8 — Assigned-menu path (wp_nav_menu_items filter, live)
# ----------------------------------------------------------------------------


MENU_TITLE = "منوی تست فاز F"
MENU_URL = "http://127.0.0.1:8080/phase-f-menu-probe/"


class TestAssignedMenuPath:
    @staticmethod
    def _assign_menu() -> int:
        """Create a one-item nav menu directly in the DB, assign it to primary.

        Returns (term_id). Rows are tagged for cleanup via the probe URL.
        """
        rows = _db_exec(
            "INSERT INTO wp_terms (name, slug, term_group) "
            "VALUES ('Phase F Test Menu', 'phase-f-test-menu', 0)",
        )
        term_id = _db_exec(
            "SELECT term_id FROM wp_terms WHERE slug = 'phase-f-test-menu'", fetch=True
        )[0][0]
        _db_exec(
            "INSERT INTO wp_term_taxonomy (term_id, taxonomy, description, parent, count) "
            f"VALUES ({term_id}, 'nav_menu', '', 0, 1)"
        )
        _db_exec(
            "INSERT INTO wp_posts (post_author, post_date, post_date_gmt, post_content,"
            " post_title, post_excerpt, post_status, comment_status, ping_status,"
            " post_password, post_name, to_ping, pinged, post_modified, post_modified_gmt,"
            " post_content_filtered, post_parent, guid, menu_order, post_type,"
            " post_mime_type, comment_count)"
            " VALUES (1, datetime('now'), datetime('now'), '', ?, '', 'publish',"
            " 'closed', 'closed', '', 'phase-f-menu-item', '', '', datetime('now'),"
            " datetime('now'), '', 0, '', 0, 'nav_menu_item', '', 0)",
            (MENU_TITLE,),
        )
        post_id = _db_exec(
            "SELECT ID FROM wp_posts WHERE post_name = 'phase-f-menu-item'", fetch=True
        )[0][0]
        metas = {
            "_menu_item_type": "custom",
            "_menu_item_menu_item_parent": "0",
            "_menu_item_object_id": str(post_id),
            "_menu_item_object": "custom",
            "_menu_item_target": "",
            "_menu_item_classes": "a:0:{}",
            "_menu_item_xfn": "",
            "_menu_item_url": MENU_URL,
        }
        for k, v in metas.items():
            _db_exec(
                "INSERT INTO wp_postmeta (post_id, meta_key, meta_value) VALUES (?, ?, ?)",
                (post_id, k, v),
            )
        tt = _db_exec(
            "SELECT term_taxonomy_id FROM wp_term_taxonomy WHERE term_id = ? "
            "AND taxonomy = 'nav_menu'",
            (term_id,), fetch=True,
        )[0][0]
        _db_exec(
            "INSERT INTO wp_term_relationships (object_id, term_taxonomy_id, term_order) "
            f"VALUES ({post_id}, {tt}, 0)"
        )
        _set_theme_mods(
            'a:2:{s:18:"nav_menu_locations";a:1:{s:7:"primary";i:' + str(term_id) + ';}'
            's:18:"custom_css_post_id";i:-1;}'
        )
        return term_id

    @staticmethod
    def _cleanup_menu(term_id: int) -> None:
        _set_theme_mods('a:2:{s:18:"nav_menu_locations";a:0:{}s:18:"custom_css_post_id";i:-1;}')
        post_id = _db_exec(
            "SELECT ID FROM wp_posts WHERE post_name = 'phase-f-menu-item'", fetch=True
        )
        if post_id:
            _db_exec("DELETE FROM wp_postmeta WHERE post_id = ?", (post_id[0][0],))
            _db_exec("DELETE FROM wp_term_relationships WHERE object_id = ?", (post_id[0][0],))
            _db_exec("DELETE FROM wp_posts WHERE ID = ?", (post_id[0][0],))
        _db_exec(
            "DELETE FROM wp_term_taxonomy WHERE term_id = ? AND taxonomy = 'nav_menu'",
            (term_id,),
        )
        _db_exec("DELETE FROM wp_terms WHERE term_id = ?", (term_id,))

    def test_filter_appends_cart_to_assigned_menu(self, fresh_client):
        term_id = self._assign_menu()
        try:
            html = fresh_client.get("/").text
            assert MENU_TITLE in html, "assigned menu item must render via the walker"
            assert 'phase-f-menu-probe' in html, "assigned menu item URL missing"
            assert "sanirma-nav-cart__link" in html, (
                "the wp_nav_menu_items filter must append the cart item to assigned menus"
            )
            # exactly one appended cart item in the desktop nav
            count = html.count('class="sanirma-navlink sanirma-nav-cart__link"')
            assert count == 1, f"expected exactly 1 nav cart link, found {count}"
        finally:
            self._cleanup_menu(term_id)

    def test_fallback_returns_after_unassign(self, fresh_client):
        """Cleanup sanity + fallback path still appends its own cart item."""
        html = fresh_client.get("/").text
        assert 'phase-f-menu-probe' not in html, "menu cleanup failed"
        assert MENU_TITLE not in html
        count = html.count('class="sanirma-navlink sanirma-nav-cart__link"')
        assert count == 1, "fallback menu must append exactly one cart item"


# ----------------------------------------------------------------------------
# Group 9 — Badge renderer unit test (bare PHP with stubs)
# ----------------------------------------------------------------------------


class TestBadgeRendererUnit:
    @staticmethod
    def _render(count: int, variant: str) -> str:
        src = _read_file("inc/wc-cart-adapter.php")
        m = re.search(
            r"function sanirma_wc_cart_badge_html\( \$variant = 'header' \) \{.*?\n\}",
            src, re.S,
        )
        assert m, "renderer function not found"
        code = m.group(0)
        stubs = (
            "function sanirma_wc_cart_count() { return " + str(count) + "; } "
            "function sanirma_num( $v ) { return str_replace(array('0','1','2','3','4','5','6','7','8','9'),"
            "array('۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'), (string) $v); } "
            "function esc_attr( $v ) { return $v; } function esc_html( $v ) { return $v; } "
        )
        out = subprocess.run(
            [PHP_BIN, "-r", stubs + code +
             f" echo sanirma_wc_cart_badge_html( '{variant}' );"],
            capture_output=True, text=True, timeout=20, env=PHP_ENV,
        )
        assert out.returncode == 0, out.stderr
        return out.stdout

    def test_header_variant_zero(self):
        html = self._render(0, "header")
        assert "hidden" in html
        assert "sanirma-cart-count--hdr" in html
        assert ">۰<" in html
        assert "aria-live=\"polite\"" in html, "badge must be a polite live region"

    def test_header_variant_three(self):
        html = self._render(3, "header")
        assert "hidden" not in html
        assert ">۳<" in html
        assert "absolute" in html, "header variant keeps its Tailwind utilities"

    def test_mobile_and_nav_variants(self):
        mob = self._render(2, "mobile")
        nav = self._render(2, "nav")
        assert "sanirma-mobile-bar__badge" in mob and ">۲<" in mob
        assert "sanirma-cart-count--bar" in mob
        assert "sanirma-nav-cart__badge" in nav and "absolute" not in nav


# ----------------------------------------------------------------------------
# Group 10 — Regressions
# ----------------------------------------------------------------------------


class TestPhaseFRegressions:
    def test_cart_page_takeover_intact(self, fresh_client):
        r = fresh_client.get("/cart/")
        assert r.status_code == 200
        assert "data-cart-root" in r.text, "Phase C 4-step cart takeover broken"

    def test_shop_page_alive(self, fresh_client):
        r = fresh_client.get("/shop/")
        assert r.status_code == 200

    def test_single_product_alive(self, fresh_client):
        r = fresh_client.get(f"/product/test-solar-panel-550w/")
        assert r.status_code == 200
