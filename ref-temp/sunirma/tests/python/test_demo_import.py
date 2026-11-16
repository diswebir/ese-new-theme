"""
Phase G — Demo importer WooCommerce rewrite tests.

Covers the WC-backed demo importer end to end:

  1. Source integrity — demo-content.json carries prices/SKUs/sale prices,
     the PHP uses WC CRUD + product_cat, the retired CPT path is gone.
  2. Importer run without media — 10 WC products with regular/sale price,
     SKU, stock, simple type, Persian product_cat, Sanirma meta fields.
  3. Importer run with images — thumbnails (bundled + remote), live /shop/
     cards, sale product del/ins markup, Product schema with the sale price.
  4. Menu & pages — فروشگاه تجهیزات links /shop/, WC core pages carry
     Persian titles, the home/about/contact/faq/blog pages exist.
  5. Idempotency — repeated runs (and a reset run) never duplicate posts,
     menus or attachments.
  6. Soft dependency — with WooCommerce deactivated the product section is
     skipped with a clear Persian label and nothing else breaks.
  7. Admin tools flow — the real wp-admin buttons run the importer.
  8. Regressions — theme shop override, cart chrome, AJAX add-to-cart on a
     demo product, Phase E schema, the pre-existing test product untouched.

Run:
    cd /home/z/my-project/workspace/sanirma/tests/python
    python3 -m pytest test_demo_import.py -v

NOTE: cards are counted with the lxml parser — Python's built-in
html.parser mis-nests this page's markup (verified: browsers, lxml and
html5lib all agree the shop list is well-formed).
"""

import json
import os
import re
import shutil
import sqlite3
import subprocess
import time

import httpx
import pytest
from bs4 import BeautifulSoup

from conftest import RUN_PHP, wc_set_active, wc_status


# ----------------------------------------------------------------------------
# Constants & helpers
# ----------------------------------------------------------------------------

THEME_DIR = os.environ.get("SANIRMA_THEME_DIR") or os.path.abspath(os.path.join(os.path.dirname(os.path.abspath(__file__)), "..", ".."))
WC_DB_PATH = "/home/z/my-project/sandbox/wp/wp-content/database/.ht.sqlite"
JSON_PATH = os.path.join(THEME_DIR, "assets/demo/demo-content.json")
PHP_DEMO = os.path.join(THEME_DIR, "inc/demo-content.php")
RUNNER = os.path.join(THEME_DIR, "tests/php/run-demo-import.php")
TEST_PRODUCT_ID = 10  # pre-existing "Test Solar Panel 550W"

DEMO_SLUGS = [
    "panel-550", "panel-440", "inv-offgrid", "inv-hybrid", "inv-grid",
    "batt-lithium", "batt-gel", "struct-steel", "panel-board", "monitor",
]
EXPECTED_PRICES = {
    "panel-550": 18500000,
    "panel-440": 14800000,
    "inv-offgrid": 85000000,
    "inv-hybrid": 124000000,
    "inv-grid": 96500000,
    "batt-lithium": 178000000,
    "batt-gel": 46500000,
    "struct-steel": 12800000,
    "panel-board": 8900000,
    "monitor": 15600000,
}
SALE_SLUGS = {"panel-440": 13900000, "batt-lithium": 169000000}


def _read_file(rel_path: str) -> str:
    p = os.path.join(THEME_DIR, rel_path)
    if not os.path.exists(p):
        return ""
    with open(p, "r", encoding="utf-8") as f:
        return f.read()


def _php_binary():
    """Locate a PHP CLI: env override, PATH, then the Laragon install.

    The old sandbox path only exists on the retired Linux box, so this lint
    gate silently stopped running everywhere else. Keeping the lookup
    portable means the gate actually guards the code again.
    """
    env = os.environ.get("SANIRMA_PHP_BIN")
    if env and os.path.exists(env):
        return env
    found = shutil.which("php")
    if found:
        return found
    laragon = r"C:\laragon\bin\php"
    if os.path.isdir(laragon):
        for version in sorted(os.listdir(laragon), reverse=True):
            exe = os.path.join(laragon, version, "php.exe")
            if os.path.exists(exe):
                return exe
    return None


def _php_lint(rel_path: str) -> bool:
    php_bin = _php_binary()
    if not php_bin:
        pytest.skip("no PHP CLI available for the lint gate")
    env = dict(os.environ)
    # The retired Linux sandbox needed a custom loader path; harmless elsewhere.
    if os.path.isdir("/home/z/my-project/sandbox/local/usr/lib/x86_64-linux-gnu"):
        env["LD_LIBRARY_PATH"] = "/home/z/my-project/sandbox/local/usr/lib/x86_64-linux-gnu"
    out = subprocess.run(
        [php_bin, "-l", os.path.join(THEME_DIR, rel_path)],
        capture_output=True, text=True, timeout=30, env=env,
    )
    return out.returncode == 0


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


def _run_import(mode: str = "no_images") -> dict:
    """Run the demo importer via the PHP CLI runner. Returns the report dict.

    Raises AssertionError when the runner itself fails.
    """
    out = subprocess.run(
        [RUN_PHP, RUNNER, mode],
        capture_output=True, text=True, timeout=600,
    )
    assert out.returncode == 0, f"importer runner exited {out.returncode}: {out.stderr[-400:]}"
    m = re.search(r"REPORT:(\{.*\})", out.stdout, re.S)
    assert m, f"no REPORT line in runner output: {out.stdout[-400:]}"
    return json.loads(m.group(1))


def _demo_rows() -> dict:
    """{slug: row} for the demo products straight from wp_posts."""
    rows = _db_exec(
        "SELECT ID, post_name, post_status, post_excerpt FROM wp_posts "
        "WHERE post_type = 'product' AND post_name IN "
        f"({','.join('?' * len(DEMO_SLUGS))})",
        DEMO_SLUGS, fetch=True,
    )
    return {r[1]: r for r in rows} if rows else {}


def _meta(post_id: int, key: str) -> str:
    rows = _db_exec(
        "SELECT meta_value FROM wp_postmeta WHERE post_id = ? AND meta_key = ?",
        (post_id, key), fetch=True,
    )
    return rows[0][0] if rows else ""


def _term_names(post_id: int, taxonomy: str) -> list:
    rows = _db_exec(
        "SELECT t.name FROM wp_terms t "
        "JOIN wp_term_taxonomy tt ON tt.term_id = t.term_id "
        "JOIN wp_term_relationships tr ON tr.term_taxonomy_id = tt.term_taxonomy_id "
        "WHERE tr.object_id = ? AND tt.taxonomy = ?",
        (post_id, taxonomy), fetch=True,
    )
    return [r[0] for r in rows] if rows else []


def _publish_product_count() -> int:
    rows = _db_exec(
        "SELECT COUNT(*) FROM wp_posts WHERE post_type = 'product' AND post_status = 'publish'",
        fetch=True,
    )
    return rows[0][0] if rows else 0


def _fresh_client() -> httpx.Client:
    return httpx.Client(
        base_url="http://127.0.0.1:8080",
        transport=httpx.HTTPTransport(retries=2),
        follow_redirects=True, timeout=30.0,
    )


def _soup(html: str) -> BeautifulSoup:
    """lxml parser — html.parser mis-nests the shop grid (see module doc)."""
    return BeautifulSoup(html, "lxml")


# ============================================================================
# Group 1 — source integrity (files, JSON payload, PHP wiring)
# ============================================================================

class TestSourceIntegrity:
    @pytest.fixture(scope="class", autouse=True)
    def payload(self):
        with open(JSON_PATH, encoding="utf-8") as f:
            data = json.load(f)
        return data

    def test_php_lint(self):
        assert _php_lint("inc/demo-content.php"), "demo-content.php must lint clean"

    def test_runner_lint(self):
        assert _php_lint("tests/php/run-demo-import.php")

    def test_json_has_ten_products(self, payload):
        assert len(payload.get("products", [])) == 10

    def test_every_product_has_price_and_sku(self, payload):
        for p in payload["products"]:
            assert isinstance(p.get("price"), int) and p["price"] > 0, (
                f"{p['id']} needs a positive integer price"
            )
            assert p.get("sku"), f"{p['id']} needs a SKU"

    def test_skus_unique(self, payload):
        skus = [p["sku"] for p in payload["products"]]
        assert len(skus) == len(set(skus)), "demo SKUs must be unique"

    def test_sale_prices_below_regular(self, payload):
        sales = [p for p in payload["products"] if "salePrice" in p]
        assert len(sales) == 2, "exactly two demo products should be on sale"
        for p in sales:
            assert 0 < p["salePrice"] < p["price"]

    def test_spot_prices(self, payload):
        for p in payload["products"]:
            assert p["price"] == EXPECTED_PRICES[p["id"]], (
                f"{p['id']} price drifted: {p['price']}"
            )

    def test_nav_links_shop_not_products(self, payload):
        targets = [i["to"] for i in payload.get("nav", [])]
        assert "/shop/" in targets and "/products" not in targets

    def test_php_uses_wc_crud(self):
        src = _read_file("inc/demo-content.php")
        for token in (
            "sanirma_import_wc_product",
            "wc_get_product",
            "set_regular_price",
            "set_sale_price",
            "set_sku",
            "set_stock_status",
            "'product_type'",
            "'product_cat'",
        ):
            assert token in src, f"demo-content.php must use {token}"

    def test_php_retired_cpt_gone(self):
        src = _read_file("inc/demo-content.php")
        assert "'post_type'    => 'sanirma_product'" not in src, (
            "the importer must not create retired sanirma_product posts"
        )
        assert "product_cat_s" not in src.replace(
            "product_cat_ssid", ""
        ), "the retired product_cat_s taxonomy must not be referenced"

    def test_php_wc_off_skip_label(self):
        src = _read_file("inc/demo-content.php")
        assert "محصولات (نیازمند ووکامرس)" in src, (
            "WC-off skip must be reported with the Persian label"
        )

    def test_php_menu_uses_shop_permalink(self):
        src = _read_file("inc/demo-content.php")
        assert "wc_get_page_permalink( 'shop' )" in src

    def test_php_localizes_wc_pages(self):
        src = _read_file("inc/demo-content.php")
        assert "wc_get_page_id" in src and "تسویه حساب" in src, (
            "WC core page retitling missing"
        )


    def test_php_wc_off_nav_filter(self):
        """Phase G: assigned menus must hide WC page links when WC is off."""
        src = _read_file("inc/nav-walker.php")
        assert "wp_nav_menu_objects" in src and "sanirma_nav_strip_wc_pages_when_off" in src


# ============================================================================
# Group 2 — importer run without media (fast mode)
# ============================================================================"

class TestImporterNoMedia:
    @pytest.fixture(scope="class", autouse=True)
    def report(self):
        assert wc_status() == "ACTIVE", "this suite needs WooCommerce active"
        rep = _run_import("no_images")
        # second call: proves the no-media run is repeatable
        rep2 = _run_import("no_images")
        assert rep2.get("محصولات") == 10
        return rep

    def test_report_counts(self, report):
        assert report.get("محصولات") == 10, report
        assert report.get("پکیج‌ها") == 6
        assert report.get("خدمات") == 6

    def test_ten_demo_products_in_db(self):
        rows = _demo_rows()
        assert set(rows.keys()) == set(DEMO_SLUGS), sorted(rows.keys())

    def test_publish_status(self):
        for slug, row in _demo_rows().items():
            assert row[2] == "publish", f"{slug} is {row[2]}"

    def test_total_products_is_11(self):
        # 10 demo + the pre-existing test product — nothing duplicated
        assert _publish_product_count() == 11

    def test_regular_price_matches_json(self):
        for slug, row in _demo_rows().items():
            assert _meta(row[0], "_regular_price") == str(EXPECTED_PRICES[slug]), slug

    def test_active_price_is_sale_or_regular(self):
        for slug, row in _demo_rows().items():
            want = str(SALE_SLUGS.get(slug, EXPECTED_PRICES[slug]))
            assert _meta(row[0], "_price") == want, f"{slug}: _price mismatch"

    def test_sale_meta_only_for_sale_products(self):
        for slug, row in _demo_rows().items():
            sale = _meta(row[0], "_sale_price")
            if slug in SALE_SLUGS:
                assert sale == str(SALE_SLUGS[slug]), slug
            else:
                assert sale == "", f"{slug} unexpectedly on sale"

    def test_skus_assigned(self):
        for slug, row in _demo_rows().items():
            assert _meta(row[0], "_sku").startswith("SNR-"), slug

    def test_stock_status_instock(self):
        for slug, row in _demo_rows().items():
            assert _meta(row[0], "_stock_status") == "instock", slug

    def test_simple_product_type(self):
        for slug, row in _demo_rows().items():
            assert "simple" in _term_names(row[0], "product_type"), slug

    def test_persian_product_cat(self):
        for slug, row in _demo_rows().items():
            cats = _term_names(row[0], "product_cat")
            assert cats and cats[0] in (
                "پنل خورشیدی", "اینورتر", "باتری و ذخیره‌سازی", "سازه و سیستم‌های جانبی",
            ), f"{slug}: {cats}"

    def test_sanirma_meta_fields(self):
        row = _demo_rows()["panel-550"]
        pid = row[0]
        assert _meta(pid, "_sanirma_brand"), "brand meta missing"
        assert _meta(pid, "_sanirma_warranty"), "warranty meta missing"
        assert _meta(pid, "_sanirma_stock"), "stock text meta missing"
        assert "توان نامی" in _meta(pid, "_sanirma_specs"), "specs lines missing"
        assert _meta(pid, "_sanirma_features"), "features lines missing"

    def test_fast_mode_adds_no_media(self):
        """no_images must not sideload anything new (media count is stable)."""
        before = _db_exec(
            "SELECT COUNT(*) FROM wp_posts WHERE post_type = 'attachment'",
            fetch=True,
        )[0][0]
        _run_import("no_images")
        after = _db_exec(
            "SELECT COUNT(*) FROM wp_posts WHERE post_type = 'attachment'",
            fetch=True,
        )[0][0]
        assert after == before, f"fast mode sideloaded media: {before} -> {after}"

    def test_lookup_table_rows(self):
        rows = _db_exec(
            "SELECT product_id, min_price, onsale FROM wp_wc_product_meta_lookup",
            fetch=True,
        )
        by_pid = {r[0]: r for r in rows}
        for slug, row in _demo_rows().items():
            entry = by_pid.get(row[0])
            assert entry, f"{slug} has no lookup row"
            want = SALE_SLUGS.get(slug, EXPECTED_PRICES[slug])
            assert float(entry[1]) == float(want), f"{slug} lookup price {entry[1]}"
            assert int(entry[2]) == (1 if slug in SALE_SLUGS else 0), slug

    def test_no_retired_cpt_posts(self):
        rows = _db_exec(
            "SELECT COUNT(*) FROM wp_posts WHERE post_type = 'sanirma_product'",
            fetch=True,
        )
        assert rows[0][0] == 0

    def test_content_and_excerpt_present(self):
        row = _demo_rows()["inv-hybrid"]
        assert row[3], "excerpt missing"
        rows = _db_exec(
            "SELECT post_content FROM wp_posts WHERE ID = ?", (row[0],), fetch=True,
        )
        assert rows and "<p>" in rows[0][0], "long description missing"


# ============================================================================
# Group 3 — importer run with images + live storefront
# ============================================================================

class TestImporterWithImages:
    @pytest.fixture(scope="class", autouse=True)
    def report(self):
        rep = _run_import("with_images")
        assert rep.get("محصولات") == 10
        assert rep.get("تصاویر", 0) > 0
        return rep

    def _thumbs(self) -> dict:
        rows = _db_exec(
            "SELECT p.post_name, pm.meta_value FROM wp_posts p "
            "JOIN wp_postmeta pm ON pm.post_id = p.ID AND pm.meta_key = '_thumbnail_id' "
            "WHERE p.post_type = 'product' AND p.post_status = 'publish'",
            fetch=True,
        )
        return {r[0]: int(r[1]) for r in rows if r[0] in DEMO_SLUGS}

    def test_all_demo_products_have_thumbnails(self):
        thumbs = self._thumbs()
        missing = [s for s in DEMO_SLUGS if s not in thumbs]
        assert not missing, f"products without thumbnails: {missing}"

    def test_thumbnail_files_exist_on_disk(self):
        for slug, thumb_id in self._thumbs().items():
            rows = _db_exec(
                "SELECT meta_value FROM wp_postmeta "
                "WHERE post_id = ? AND meta_key = '_wp_attached_file'",
                (thumb_id,), fetch=True,
            )
            assert rows, f"{slug}: no _wp_attached_file"
            rel = rows[0][0]
            path = os.path.join("/home/z/my-project/sandbox/wp/wp-content/uploads", rel)
            assert os.path.exists(path), f"{slug}: {path} missing on disk"

    def test_bundled_photos_keep_their_names(self):
        # slug -> the bundled file base in assets/demo/images/
        bundled = {
            "panel-550": "panel-550.jpg",
            "inv-offgrid": "inverter-offgrid.jpg",
            "inv-hybrid": "inverter-hybrid.jpg",
            "inv-grid": "inverter-grid.jpg",
            "batt-lithium": "battery-lithium.jpg",
            "batt-gel": "battery-gel.jpg",
        }
        thumbs = self._thumbs()
        for slug, base in bundled.items():
            rows = _db_exec(
                "SELECT meta_value FROM wp_postmeta "
                "WHERE post_id = ? AND meta_key = '_wp_attached_file'",
                (thumbs[slug],), fetch=True,
            )
            got = os.path.basename(rows[0][0])
            assert got == base, f"{slug}: expected {base}, got {got}"

    def test_shop_renders_all_cards(self):
        with _fresh_client() as c:
            html = c.get("/shop/").text
        soup = _soup(html)
        cards = soup.select("ul.products > li.product")
        assert len(cards) >= 11, f"expected >= 11 cards, got {len(cards)}"
        assert "sanirma-shop" in html, "theme shop override missing"

    def test_shop_cards_have_price_and_image(self):
        with _fresh_client() as c:
            html = c.get("/shop/").text
        soup = _soup(html)
        for card in soup.select("ul.products > li.product"):
            assert card.select_one(".woocommerce-Price-amount"), (
                f"card {card.get('class')} has no price"
            )
            img = card.select_one("img")
            assert img and img.get("src"), "card without image"

    def test_sale_product_single_page(self):
        with _fresh_client() as c:
            html = c.get("/product/panel-440/").text
        assert "woocommerce-Price-amount" in html
        assert "<del" in html and "<ins" in html, "sale del/ins markup missing"
        assert "add_to_cart_button" in html or "single_add_to_cart_button" in html
        assert "برندهای معتبر" in html, "brand subtitle missing"

    def test_sale_price_in_schema(self):
        with _fresh_client() as c:
            html = c.get("/product/panel-440/").text
        graphs = re.findall(
            r'<script type="application/ld\+json"[^>]*>(.*?)</script>', html, re.S,
        )
        found = False
        for g in graphs:
            doc = json.loads(g)
            for ent in doc.get("@graph", []):
                if ent.get("@type") == "Product":
                    offers = ent.get("offers", {})
                    price = offers.get("price") or offers.get("lowPrice")
                    assert str(price) == "13900000", f"schema price {price}"
                    assert "priceSpecification" in json.dumps(offers), (
                        "regular price must survive in priceSpecification"
                    )
                    found = True
        assert found, "no Product entity in schema"


# ============================================================================
# Group 4 — menu & pages
# ============================================================================

class TestMenuAndPages:
    def test_menu_exists_with_shop_link(self):
        # nav_menu_item posts for the Sanirma menu
        items = _db_exec(
            "SELECT p.ID FROM wp_posts p "
            "WHERE p.post_type = 'nav_menu_item' AND p.post_status = 'publish'",
            fetch=True,
        )
        assert items, "no nav items at all"
        # menu term
        menus = _db_exec(
            "SELECT t.term_id, t.name FROM wp_terms t "
            "JOIN wp_term_taxonomy tt ON tt.term_id = t.term_id "
            "WHERE tt.taxonomy = 'nav_menu'", fetch=True,
        )
        names = [m[1] for m in menus]
        assert "منوی اصلی سانیرما" in names, names

    def test_menu_shop_item_links_shop(self):
        rows = _db_exec(
            "SELECT meta_value FROM wp_postmeta "
            "WHERE meta_key = '_menu_item_url' AND meta_value LIKE '%shop%'",
            fetch=True,
        )
        assert rows, "no menu item points at the shop"
        assert any("/shop/" in r[0] for r in rows)

    def test_menu_locations_assigned(self):
        rows = _db_exec(
            "SELECT option_value FROM wp_options WHERE option_name = 'theme_mods_sanirma'",
            fetch=True,
        )
        assert rows and '"primary"' in rows[0][0] and '"footer"' in rows[0][0]

    def test_homepage_shows_shop_link(self):
        with _fresh_client() as c:
            html = c.get("/").text
        soup = _soup(html)
        links = [a for a in soup.find_all("a")
                 if a.get_text(strip=True) == "فروشگاه تجهیزات"]
        assert links, "shop link missing from the homepage nav"
        assert "/shop/" in links[0].get("href", "")

    def test_core_pages_exist(self):
        rows = _db_exec(
            "SELECT post_name, post_status FROM wp_posts "
            "WHERE post_type = 'page' AND post_name IN "
            "('home','about','contact','faq','blog')",
            fetch=True,
        )
        found = {r[0]: r[1] for r in rows}
        for slug in ("home", "about", "contact", "faq", "blog"):
            assert found.get(slug) == "publish", f"page {slug}: {found.get(slug)}"

    def test_static_front_page_configured(self):
        show = _db_exec(
            "SELECT option_value FROM wp_options WHERE option_name = 'show_on_front'",
            fetch=True,
        )
        assert show and show[0][0] == "page"
        on_front = _db_exec(
            "SELECT option_value FROM wp_options WHERE option_name = 'page_on_front'",
            fetch=True,
        )
        assert on_front and on_front[0][0].isdigit()

    def test_wc_pages_relocalized(self):
        rows = _db_exec(
            "SELECT option_name, option_value FROM wp_options "
            "WHERE option_name IN ('woocommerce_shop_page_id', "
            "'woocommerce_cart_page_id', 'woocommerce_checkout_page_id', "
            "'woocommerce_myaccount_page_id')",
            fetch=True,
        )
        ids = {r[0]: int(r[1]) for r in rows}
        want = {
            "woocommerce_shop_page_id": "فروشگاه",
            "woocommerce_cart_page_id": "سبد خرید",
            "woocommerce_checkout_page_id": "تسویه حساب",
            "woocommerce_myaccount_page_id": "حساب کاربری",
        }
        for opt, title in want.items():
            pid = ids.get(opt)
            assert pid, f"{opt} unset"
            row = _db_exec(
                "SELECT post_title FROM wp_posts WHERE ID = ?", (pid,), fetch=True,
            )
            assert row and row[0][0] == title, f"{opt}: {row[0][0] if row else 'gone'}"


# ============================================================================
# Group 5 — idempotency (repeat + reset runs)
# ============================================================================

class TestIdempotency:
    def test_state_before(self):
        self._ids = None

    def test_repeat_run_no_duplicates(self):
        before_products = _publish_product_count()
        before_rows = {s: r[0] for s, r in _demo_rows().items()}
        before_menus = _db_exec(
            "SELECT COUNT(*) FROM wp_terms t "
            "JOIN wp_term_taxonomy tt ON tt.term_id = t.term_id "
            "WHERE tt.taxonomy = 'nav_menu'", fetch=True,
        )[0][0]

        rep = _run_import("no_images")

        assert rep.get("محصولات") == 10
        assert _publish_product_count() == before_products
        after_rows = {s: r[0] for s, r in _demo_rows().items()}
        assert after_rows == before_rows, "product IDs changed between runs"
        after_menus = _db_exec(
            "SELECT COUNT(*) FROM wp_terms t "
            "JOIN wp_term_taxonomy tt ON tt.term_id = t.term_id "
            "WHERE tt.taxonomy = 'nav_menu'", fetch=True,
        )[0][0]
        assert after_menus == before_menus, "import duplicated the menu"

    def test_reset_run_rebuilds_cleanly(self):
        rep = _run_import("reset")
        assert rep.get("محصولات") == 10
        assert _publish_product_count() == 11
        # menu rebuilt with exactly the 8 demo items
        items = _db_exec(
            "SELECT COUNT(*) FROM wp_posts WHERE post_type = 'nav_menu_item' "
            "AND post_status = 'publish'", fetch=True,
        )[0][0]
        assert items == 8, f"reset menu has {items} items, expected 8"

    def test_prices_survive_reset(self):
        for slug, row in _demo_rows().items():
            assert _meta(row[0], "_regular_price") == str(EXPECTED_PRICES[slug]), slug
            want = str(SALE_SLUGS.get(slug, EXPECTED_PRICES[slug]))
            assert _meta(row[0], "_price") == want, slug


# ============================================================================
# Group 6 — soft dependency (WooCommerce deactivated)
# ============================================================================

class TestWCOffSkip:
    def test_import_skips_products_when_wc_off(self):
        assert wc_set_active(False) == "DEACTIVATED"
        try:
            products_before = _publish_product_count()
            rep = _run_import("no_images")
            assert rep.get("محصولات (نیازمند ووکامرس)") == 0, rep
            assert "محصولات" not in rep, (
                "the plain product label must not appear while WC is off"
            )
            # the rest of the import still ran
            assert rep.get("پکیج‌ها") == 6, rep
            assert _publish_product_count() == products_before
            rows = _db_exec(
                "SELECT COUNT(*) FROM wp_posts WHERE post_type = 'sanirma_product'",
                fetch=True,
            )
            assert rows[0][0] == 0, "no retired-CPT junk may be created"
        finally:
            assert wc_set_active(True) == "ACTIVATED"

    def test_homepage_alive_with_wc_off(self):
        assert wc_set_active(False) == "DEACTIVATED"
        try:
            with _fresh_client() as c:
                r = c.get("/")
            assert r.status_code == 200
            assert "فروشگاه تجهیزات" not in r.text, (
                "shop nav link must disappear with WC off"
            )
        finally:
            assert wc_set_active(True) == "ACTIVATED"

    def test_shop_restored_after_reactivation(self):
        assert wc_status() == "ACTIVE"
        with _fresh_client() as c:
            r = c.get("/shop/")
        assert r.status_code == 200


# ============================================================================
# Group 7 — admin tools flow (the real UI buttons)
# ============================================================================

class TestAdminToolsFlow:
    def test_tools_page_shows_import_buttons(self, admin_session):
        r = admin_session.get("/wp-admin/admin.php?page=sanirma-tools")
        assert r.status_code == 200
        for needle in (
            'name="sanirma_import_demo"',
            'name="sanirma_import_demo_nomedia"',
            'name="sanirma_import_demo_reset"',
        ):
            assert needle in r.text, f"{needle} button missing"

    def test_nomedia_button_runs_import(self, admin_session):
        r = admin_session.get("/wp-admin/admin.php?page=sanirma-tools")
        assert r.status_code == 200
        m = re.search(r'name="sanirma_tools_nonce"\s+value="([a-f0-9]+)"', r.text)
        assert m, "tools nonce not found"
        r = admin_session.post(
            "/wp-admin/admin.php?page=sanirma-tools",
            data={
                "sanirma_tools_nonce": m.group(1),
                "sanirma_import_demo_nomedia": "1",
            },
        )
        assert r.status_code == 200
        assert "درون‌ریزی" in r.text, "import notice missing"
        assert "محصولات" in r.text, "product count missing from the notice"
        assert "۱۱" in r.text or "11" in r.text, "notice should list 11 pages/products"

    def test_report_labels_are_persian(self, admin_session):
        r = admin_session.get("/wp-admin/admin.php?page=sanirma-tools")
        assert "درون‌ریزی کامل" in r.text


# ============================================================================
# Group 8 — regressions across the demo-imported state
# ============================================================================

class TestRegressions:
    def test_theme_shop_override_still_active(self):
        with _fresh_client() as c:
            html = c.get("/shop/").text
        assert "sanirma-shop" in html
        assert "card-lift" in html, "Sanirma product cards missing"
        assert "sanirma-woocommerce" in html or "woocommerce.css" in html, (
            "theme WC stylesheet not enqueued"
        )

    def test_cart_badge_chrome_on_shop(self):
        with _fresh_client() as c:
            html = c.get("/shop/").text
        assert "sanirma-cart-count" in html, "header cart badge missing"

    def test_add_demo_product_to_cart_ajax(self):
        with _fresh_client() as c:
            rows = _db_exec(
                "SELECT ID FROM wp_posts WHERE post_type = 'product' "
                "AND post_name = 'panel-550' AND post_status = 'publish'",
                fetch=True,
            )
            pid = rows[0][0]
            r = c.post(
                "/?wc-ajax=add_to_cart",
                data={"product_id": str(pid), "quantity": "2"},
            )
            assert r.status_code == 200
            payload = r.json()
            assert "fragments" in payload
            badge = json.dumps(payload["fragments"], ensure_ascii=False)
            assert "۲" in badge, f"badge did not flip to ۲: {badge[:200]}"

    def test_product_schema_valid_on_demo_product(self):
        with _fresh_client() as c:
            html = c.get("/product/panel-550/").text
        graphs = re.findall(
            r'<script type="application/ld\+json"[^>]*>(.*?)</script>', html, re.S,
        )
        types = set()
        for g in graphs:
            doc = json.loads(g)
            types.update(e.get("@type") for e in doc.get("@graph", []))
        assert "Product" in types
        assert "BreadcrumbList" in types
        assert "WebSite" in types

    def test_preexisting_test_product_untouched(self):
        assert _meta(TEST_PRODUCT_ID, "_regular_price") == "1200000"
        assert _meta(TEST_PRODUCT_ID, "_sku") == "SNR-TEST-001"
        assert _publish_product_count() == 11

    def test_theme_version_bumped(self):
        css = _read_file("style.css")
        m = re.search(r"^Version:\s*(.+)$", css, re.M)
        assert m and m.group(1).strip() == "6.3.0", (
            f"style.css Version is {m.group(1) if m else '??'}"
        )
