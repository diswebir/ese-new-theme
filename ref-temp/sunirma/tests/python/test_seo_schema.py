"""
Phase E — SEO + schema tests: all post types + theme-settings controllers.

Covers:
  1. Files exist and are valid (PHP lint) for every Phase E file.
  2. Schema controllers present in تنظیمات قالب (options schema):
     seo_schema_{article,page,product,package,service,project,list}.
  3. SEO metabox ships on every content type — including WC product.
  4. Single product page JSON-LD (plan core): exactly one Product graph,
     offers.price/priceCurrency/availability/sku/brand from wc_get_product().
  5. Product edge cases: out-of-stock, sale price, no fake aggregateRating.
  6. Every post type has its schema node: post→BlogPosting, page→WebPage,
     product→Product, package/service→Service, project→CreativeWork.
  7. Archive ItemList (shop, blog, package archive).
  8. Controllers actually gate output live (master + each per-type toggle).
  9. WooCommerce's own duplicate footer structured data is deduped.
 10. og:type=product + meta description on the product page.
 11. Soft dependency: WC off → no fatal, other types keep their schema.

Run:
    cd /home/z/my-project/workspace/sanirma/tests/python
    python3 -m pytest test_seo_schema.py -v
"""

import json
import os
import re
import sqlite3
import subprocess
import time

import httpx
import pytest

from conftest import (
    BASE_URL,
    ADMIN_USER,
    ADMIN_PASS,
    PHP_BIN,
    RUN_PHP,
    _login,
    wc_set_active,
    wc_status,
)


# ----------------------------------------------------------------------------
# Constants + tiny file helpers
# ----------------------------------------------------------------------------

THEME_DIR = "/home/z/my-project/workspace/sanirma"
WC_DB_PATH = "/home/z/my-project/sandbox/wp/wp-content/database/.ht.sqlite"
TEST_PRODUCT_ID = 10  # "Test Solar Panel 550W" (Phase C fixture)

LD_JSON_RE = re.compile(
    r"<script[^>]*type=[\"']application/ld\+json[\"'][^>]*>(.*?)</script>", re.S
)

PHASE_E_FILES = [
    "inc/seo.php",
    "inc/seo-metabox.php",
    "inc/options-schema.php",
    "inc/woocommerce.php",
]

SCHEMA_CONTROLLERS = [
    "seo_schema_article",
    "seo_schema_page",
    "seo_schema_product",
    "seo_schema_package",
    "seo_schema_service",
    "seo_schema_project",
    "seo_schema_list",
]


def _read_file(rel_path: str) -> str:
    p = os.path.join(THEME_DIR, rel_path)
    if not os.path.exists(p):
        return ""
    with open(p, "r", encoding="utf-8") as f:
        return f.read()


def _php_stripped(rel_path: str) -> str:
    """PHP source with line comments stripped (behavioural source checks)."""
    return re.sub(r"//[^\n]*", "", _read_file(rel_path))


# ----------------------------------------------------------------------------
# HTTP fixtures
# ----------------------------------------------------------------------------


@pytest.fixture()
def fresh_client():
    """Function-scoped anonymous client with its own cookie jar."""
    transport = httpx.HTTPTransport(retries=2)
    with httpx.Client(
        base_url=BASE_URL, transport=transport, follow_redirects=True, timeout=30.0
    ) as c:
        yield c


@pytest.fixture(scope="module")
def admin_client():
    transport = httpx.HTTPTransport(retries=2)
    c = httpx.Client(base_url=BASE_URL, transport=transport, follow_redirects=True, timeout=30.0)
    assert _login(c, ADMIN_USER, ADMIN_PASS), "admin login failed"
    yield c
    c.close()


# ----------------------------------------------------------------------------
# JSON-LD helpers
# ----------------------------------------------------------------------------


def _first_post_id() -> int:
    """Newest published post id — works bare or demo-imported."""
    rows = _db_exec(
        "SELECT ID FROM wp_posts WHERE post_type = 'post' "
        "AND post_status = 'publish' ORDER BY ID DESC LIMIT 1",
        fetch=True,
    )
    assert rows, "sandbox has no published post"
    return int(rows[0][0])


def _first_post_path() -> str:
    """Permalink of a published post (pretty permalinks, top level)."""
    return f"/{_db_exec('SELECT post_name FROM wp_posts WHERE ID = ?', (_first_post_id(),), fetch=True)[0][0]}/"


def _plain_page() -> tuple:
    """(path, title) of a plain page — WC core pages + front page excluded.

    Prefers the v5.x 'sample-page' when it still exists, else the demo
    pages (about/contact/faq) so the assertion title stays dynamic.
    """
    rows = _db_exec(
        "SELECT ID, post_name, post_title FROM wp_posts "
        "WHERE post_type = 'page' AND post_status = 'publish'",
        fetch=True,
    )
    skip = set()
    for opt in (
        "woocommerce_shop_page_id", "woocommerce_cart_page_id",
        "woocommerce_checkout_page_id", "woocommerce_myaccount_page_id",
        "page_on_front", "page_for_posts",
    ):
        r = _db_exec(
            "SELECT option_value FROM wp_options WHERE option_name = ?",
            (opt,), fetch=True,
        )
        if r and str(r[0][0]).isdigit():
            skip.add(int(r[0][0]))
    pages = [
        (int(i), s, t) for i, s, t in rows if int(i) not in skip and s
    ]
    for pref in ("sample-page", "about", "contact", "faq"):
        for pid, slug, title in pages:
            if slug == pref:
                return f"/{slug}/", title
    assert pages, "sandbox has no plain page"
    pid, slug, title = pages[0]
    return f"/{slug}/", title


def _posts_index_path() -> str:
    """The blog posts index — /blog/ once a page-for-posts exists, else /. """
    r = _db_exec(
        "SELECT option_value FROM wp_options WHERE option_name = 'page_for_posts'",
        fetch=True,
    )
    if r and str(r[0][0]).isdigit() and int(r[0][0]) > 0:
        slug = _db_exec(
            "SELECT post_name FROM wp_posts WHERE ID = ?",
            (int(r[0][0]),), fetch=True,
        )
        if slug and slug[0][0]:
            return f"/{slug[0][0]}/"
    return "/"


def all_graphs(client: httpx.Client, path: str):
    """Every parsed ld+json object on a page (dicts, not list-wrapped)."""
    r = client.get(path)
    assert r.status_code == 200, f"{path} → HTTP {r.status_code}"
    out = []
    for block in LD_JSON_RE.findall(r.text):
        data = json.loads(block)  # hard-fail on invalid JSON-LD
        out.append(data)
    return out


def graph_types(doc) -> list:
    """@type list of one graph doc (handles @graph arrays and single nodes)."""
    if "@graph" in doc:
        return [e.get("@type") for e in doc["@graph"]]
    t = doc.get("@type")
    return [t] if t else []


def find_entity(doc, schema_type: str):
    for e in doc.get("@graph", []):
        if e.get("@type") == schema_type:
            return e
    if doc.get("@type") == schema_type:
        return doc
    return None


def head_graph(client: httpx.Client, path: str):
    """The graph doc emitted by the theme (first block, lives in <head>)."""
    graphs = all_graphs(client, path)
    assert graphs, f"no JSON-LD found on {path}"
    return graphs[0]


# ----------------------------------------------------------------------------
# DB helpers
# ----------------------------------------------------------------------------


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


def _post_meta(post_id: int, key: str):
    rows = _db_exec(
        "SELECT meta_value FROM wp_postmeta WHERE post_id = ? AND meta_key = ?",
        (post_id, key),
        fetch=True,
    )
    return rows[0][0] if rows else None


def _set_post_meta(post_id: int, key: str, value: str):
    _db_exec(
        "DELETE FROM wp_postmeta WHERE post_id = ? AND meta_key = ?", (post_id, key)
    )
    if value is not None:
        _db_exec(
            "INSERT INTO wp_postmeta (post_id, meta_key, meta_value) VALUES (?, ?, ?)",
            (post_id, key, value),
        )


def create_cpt_post(post_type: str, title: str, slug: str, meta: dict = None) -> int:
    """Insert a published CPT post directly (meta optional). Returns ID."""
    row = _db_exec(
        "SELECT ID FROM wp_posts WHERE post_name = ? AND post_type = ? LIMIT 1",
        (slug, post_type),
        fetch=True,
    )
    if row:
        return int(row[0][0])
    _db_exec(
        "INSERT INTO wp_posts (post_author, post_date, post_date_gmt, post_content,"
        " post_title, post_excerpt, post_status, comment_status, ping_status,"
        " post_password, post_name, to_ping, pinged, post_modified, post_modified_gmt,"
        " post_content_filtered, post_parent, guid, menu_order, post_type,"
        " post_mime_type, comment_count)"
        " VALUES (1, datetime('now'), datetime('now'), ?, ?, 'توضیح کوتاه تست فاز E برای سئو',"
        " 'publish', 'closed', 'closed', '', ?, '', '', datetime('now'), datetime('now'),"
        " '', 0, ?, 0, ?, '', 0)",
        (
            f"<p>محتوای آزمایشی {title} برای تست اسکیمای فاز E — سانیرما.</p>",
            title,
            slug,
            f"{BASE_URL}/{slug}/",
            post_type,
        ),
    )
    row = _db_exec(
        "SELECT ID FROM wp_posts WHERE post_name = ? AND post_type = ? LIMIT 1",
        (slug, post_type),
        fetch=True,
    )
    assert row, f"insert of {post_type}/{slug} failed"
    pid = int(row[0][0])
    for k, v in (meta or {}).items():
        _set_post_meta(pid, k, v)
    return pid


def delete_post_cascade(post_id: int) -> None:
    _db_exec("DELETE FROM wp_postmeta WHERE post_id = ?", (post_id,))
    _db_exec("DELETE FROM wp_posts WHERE ID = ?", (post_id,))


def _php_serialize_str(s: str) -> str:
    return f's:{len(s.encode("utf-8"))}:"{s}";'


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
                time.sleep(0.4 * (2**attempt))
                continue
            raise
    con.close()


@pytest.fixture()
def default_theme_options():
    """Restore pure schema defaults (drop the override row) after each test."""
    yield
    set_theme_options({})


# ----------------------------------------------------------------------------
# CPT fixtures (package / service / project singles don't exist in sandbox)
# ----------------------------------------------------------------------------


@pytest.fixture(scope="module")
def cpt_fixtures():
    ids = {
        "package": create_cpt_post(
            "sanirma_package",
            "پکیج تست فاز E",
            "phase-e-test-package",
            {"_sanirma_tagline": "نیروگاه خورشیدی خانگی تست"},
        ),
        "service": create_cpt_post(
            "sanirma_service", "خدمت تست فاز E", "phase-e-test-service"
        ),
        "project": create_cpt_post(
            "sanirma_project",
            "پروژه تست فاز E",
            "phase-e-test-project",
            {"_sanirma_location": "اصفهان"},
        ),
    }
    yield ids
    for pid in ids.values():
        delete_post_cascade(pid)


@pytest.fixture(scope="module", autouse=True)
def ensure_wc_active_and_product_stock():
    """Phase E assumes WC active + product 10 in stock + default options."""
    assert wc_status() == "ACTIVE", "WooCommerce must be ACTIVE for Phase E tests"
    set_theme_options({})  # clear any stale override row from earlier runs
    _set_post_meta(TEST_PRODUCT_ID, "_stock_status", "instock")


# ============================================================================
# Group 1 — files + lint
# ============================================================================


class TestPhaseEFiles:
    @pytest.mark.parametrize("rel", PHASE_E_FILES)
    def test_file_exists(self, rel):
        assert os.path.exists(os.path.join(THEME_DIR, rel)), f"missing {rel}"

    @pytest.mark.parametrize("rel", PHASE_E_FILES)
    def test_php_lint(self, rel):
        r = subprocess.run(
            [PHP_BIN, "-l", os.path.join(THEME_DIR, rel)],
            capture_output=True, text=True,
            env={**os.environ, "LD_LIBRARY_PATH": "/home/z/my-project/sandbox/local/usr/lib/x86_64-linux-gnu:/home/z/my-project/sandbox/local/usr/lib"},
        )
        assert "No syntax errors" in r.stdout, r.stdout + r.stderr


# ============================================================================
# Group 2 — schema controllers live in the theme settings
# ============================================================================


class TestSchemaControllersInSettings:
    def test_seo_tab_has_schema_panel(self):
        src = _read_file("inc/options-schema.php")
        assert "داده ساختاریافته" in src

    @pytest.mark.parametrize("key", SCHEMA_CONTROLLERS)
    def test_controller_defined_default_on(self, key):
        src = _read_file("inc/options-schema.php")
        m = re.search(
            rf"'{key}'\s*=>\s*array\((.*?)\n\s+\),", src, re.S
        )
        assert m, f"{key} missing from options schema"
        body = m.group(1)
        assert "'type' => 'toggle'" in body, f"{key} must be a toggle"
        assert "'default' => 1" in body, f"{key} must default to ON"
        assert "'condition' => array( 'seo_schema' => 1 )" in body, (
            f"{key} must be conditioned on the master toggle"
        )

    def test_controller_map_covers_every_public_type(self):
        src = _php_stripped("inc/seo.php")
        for (
            post_type,
            option,
        ) in [
            ("post", "seo_schema_article"),
            ("page", "seo_schema_page"),
            ("product", "seo_schema_product"),
            ("sanirma_package", "seo_schema_package"),
            ("sanirma_service", "seo_schema_service"),
            ("sanirma_project", "seo_schema_project"),
        ]:
            assert f"'{post_type}'" in src and f"=> '{option}'" in src, (
                f"{post_type} → {option} mapping missing"
            )

    def test_itemlist_gated_by_controller(self):
        src = _php_stripped("inc/seo.php")
        assert "sanirma_is_on( 'seo_schema_list' )" in src


# ============================================================================
# Group 3 — SEO metabox on every content type
# ============================================================================


class TestSeoMetaboxEverywhere:
    def test_supported_types_list(self):
        src = _php_stripped("inc/seo-metabox.php")
        m = re.search(
            r"function sanirma_seo_post_types\(\)\s*\{(.*?)return array\((.*?)\);",
            src, re.S,
        )
        assert m, "sanirma_seo_post_types() not found"
        types = [t.strip().strip("'\"") for t in m.group(2).split(",")]
        for needed in ("post", "page", "product", "sanirma_package", "sanirma_project", "sanirma_service"):
            assert needed in types, f"SEO metabox missing for {needed}"

    def test_metabox_on_product_edit_screen(self, admin_client):
        r = admin_client.get(
            "/wp-admin/post.php", params={"post": TEST_PRODUCT_ID, "action": "edit"}
        )
        assert r.status_code == 200
        assert "sanirma_seo_box" in r.text, "SEO metabox absent on product edit"
        assert 'name="sanirma_seo_title"' in r.text

    def test_metabox_on_post_edit_screen(self, admin_client):
        r = admin_client.get(
            "/wp-admin/post.php", params={"post": _first_post_id(), "action": "edit"}
        )
        assert r.status_code == 200
        assert "sanirma_seo_box" in r.text

    def test_save_handler_is_generic(self):
        """The save handler runs for every post type (no type whitelist)."""
        src = _php_stripped("inc/seo-metabox.php")
        assert "add_action( 'save_post', 'sanirma_seo_save_meta' )" in src
        assert "post_type" not in src.split("function sanirma_seo_save_meta")[1][:900]

    def test_seo_column_registered_for_product(self):
        src = _php_stripped("inc/seo-metabox.php")
        assert "manage_{$type}_posts_columns" in src, "column hook must iterate types"
        assert "sanirma_seo" in src


# ============================================================================
# Group 4 — single product page schema (plan v3 §Phase E core)
# ============================================================================


class TestProductPageSchema:
    def test_exactly_one_product_graph(self, fresh_client):
        graphs = all_graphs(fresh_client, f"/product/test-solar-panel-550w/")
        product_nodes = 0
        for doc in graphs:
            product_nodes += sum(1 for t in graph_types(doc) if t == "Product")
        assert product_nodes == 1, (
            f"expected exactly 1 Product node (theme or WC), got {product_nodes} "
            f"across {len(graphs)} blocks"
        )

    def test_head_graph_has_product_with_offer(self, fresh_client):
        doc = head_graph(fresh_client, "/product/test-solar-panel-550w/")
        product = find_entity(doc, "Product")
        assert product, f"Product missing from head graph: {graph_types(doc)}"
        offer = product.get("offers")
        assert isinstance(offer, dict), "offers must be a single Offer node"
        assert offer.get("price"), "Offer.price missing (plan requirement)"
        assert offer.get("priceCurrency") == "IRR"
        assert offer.get("availability"), "Offer.availability missing (plan requirement)"

    def test_price_matches_woocommerce(self, fresh_client):
        db_price = float(_post_meta(TEST_PRODUCT_ID, "_price") or 0)
        doc = head_graph(fresh_client, "/product/test-solar-panel-550w/")
        product = find_entity(doc, "Product")
        assert abs(float(product["offers"]["price"]) - db_price) < 0.01

    def test_availability_instock(self, fresh_client):
        doc = head_graph(fresh_client, "/product/test-solar-panel-550w/")
        product = find_entity(doc, "Product")
        assert product["offers"]["availability"] == "https://schema.org/InStock"

    def test_sku_and_brand_and_url(self, fresh_client):
        db_sku = _post_meta(TEST_PRODUCT_ID, "_sku")
        db_brand = _post_meta(TEST_PRODUCT_ID, "_sanirma_brand")
        doc = head_graph(fresh_client, "/product/test-solar-panel-550w/")
        product = find_entity(doc, "Product")
        if db_sku:
            assert product.get("sku") == db_sku
        brand = product.get("brand", {})
        expected_brand = db_brand if db_brand else "Sanirma"
        assert brand.get("name", "").strip() == expected_brand.strip()
        assert product["url"].rstrip("/").endswith("/product/test-solar-panel-550w")
        assert product["offers"]["url"].rstrip("/").endswith("/product/test-solar-panel-550w")

    def test_breadcrumb_schema_on_product(self, fresh_client):
        doc = head_graph(fresh_client, "/product/test-solar-panel-550w/")
        crumbs = find_entity(doc, "BreadcrumbList")
        assert crumbs, "BreadcrumbList missing on product page"
        names = [i["name"] for i in crumbs["itemListElement"]]
        assert "خانه" in names

    def test_graph_always_has_org_and_website(self, fresh_client):
        doc = head_graph(fresh_client, "/product/test-solar-panel-550w/")
        assert find_entity(doc, "LocalBusiness") or find_entity(doc, "Organization")
        assert find_entity(doc, "WebSite")

    def test_json_ld_is_valid_json_everywhere(self, fresh_client):
        # all_graphs() json.loads() every block → reaching here means valid.
        graphs = all_graphs(fresh_client, "/product/test-solar-panel-550w/")
        assert graphs


# ============================================================================
# Group 5 — product edge cases
# ============================================================================


class TestProductSchemaEdgeCases:
    def test_out_of_stock_availability(self, fresh_client):
        original = _post_meta(TEST_PRODUCT_ID, "_stock_status") or "instock"
        _set_post_meta(TEST_PRODUCT_ID, "_stock_status", "outofstock")
        try:
            doc = head_graph(fresh_client, "/product/test-solar-panel-550w/")
            product = find_entity(doc, "Product")
            assert (
                product["offers"]["availability"] == "https://schema.org/OutOfStock"
            ), "out-of-stock product must report OutOfStock"
        finally:
            _set_post_meta(TEST_PRODUCT_ID, "_stock_status", original)

    def test_sale_price_uses_current_price(self, fresh_client):
        originals = {
            k: _post_meta(TEST_PRODUCT_ID, k)
            for k in ("_price", "_regular_price", "_sale_price")
        }
        _set_post_meta(TEST_PRODUCT_ID, "_regular_price", "1200000")
        _set_post_meta(TEST_PRODUCT_ID, "_sale_price", "900000")
        _set_post_meta(TEST_PRODUCT_ID, "_price", "900000")
        try:
            doc = head_graph(fresh_client, "/product/test-solar-panel-550w/")
            product = find_entity(doc, "Product")
            assert abs(float(product["offers"]["price"]) - 900000) < 0.01, (
                "sale price must be the current (discounted) price"
            )
            spec = product["offers"].get("priceSpecification", {})
            assert abs(float(spec.get("price", 0)) - 1200000) < 0.01, (
                "priceSpecification should keep the regular price"
            )
        finally:
            for k, v in originals.items():
                _set_post_meta(TEST_PRODUCT_ID, k, v)

    def test_no_fake_aggregate_rating(self, fresh_client):
        doc = head_graph(fresh_client, "/product/test-solar-panel-550w/")
        product = find_entity(doc, "Product")
        # The test product has no reviews — no rating may be invented.
        assert "aggregateRating" not in product, (
            "aggregateRating emitted without real reviews"
        )


# ============================================================================
# Group 6 — every post type has its own schema entity
# ============================================================================


class TestSchemaForEachPostType:
    def test_post_schema(self, fresh_client):
        doc = head_graph(fresh_client, _first_post_path())
        assert find_entity(doc, "BlogPosting"), graph_types(doc)

    def test_page_schema(self, fresh_client):
        path, title = _plain_page()
        doc = head_graph(fresh_client, path)
        page = find_entity(doc, "WebPage")
        assert page, graph_types(doc)
        assert page["name"] == title
        assert "#website" in page["isPartOf"]["@id"]

    def test_package_schema(self, fresh_client, cpt_fixtures):
        doc = head_graph(fresh_client, "/packages/phase-e-test-package/")
        svc = find_entity(doc, "Service")
        assert svc, graph_types(doc)
        assert svc["@id"].endswith("#package")

    def test_service_schema(self, fresh_client, cpt_fixtures):
        doc = head_graph(fresh_client, "/services/phase-e-test-service/")
        svc = find_entity(doc, "Service")
        assert svc, graph_types(doc)
        assert svc["@id"].endswith("#service")

    def test_project_schema(self, fresh_client, cpt_fixtures):
        doc = head_graph(fresh_client, "/projects/phase-e-test-project/")
        proj = find_entity(doc, "CreativeWork")
        assert proj, graph_types(doc)
        assert proj.get("locationCreated", {}).get("name") == "اصفهان"

    def test_product_schema(self, fresh_client):
        doc = head_graph(fresh_client, "/product/test-solar-panel-550w/")
        assert find_entity(doc, "Product")

    def test_every_singular_page_is_valid_json(self, fresh_client, cpt_fixtures):
        for path in (
            _first_post_path(),
            _plain_page()[0],
            "/product/test-solar-panel-550w/",
            "/packages/phase-e-test-package/",
            "/services/phase-e-test-service/",
            "/projects/phase-e-test-project/",
        ):
            graphs = all_graphs(fresh_client, path)
            assert graphs, f"no JSON-LD on {path}"


# ============================================================================
# Group 7 — archive ItemList
# ============================================================================


class TestArchiveSchemas:
    def test_shop_has_itemlist(self, fresh_client):
        doc = head_graph(fresh_client, "/shop/")
        il = find_entity(doc, "ItemList")
        assert il, graph_types(doc)
        assert il["itemListElement"], "ItemList empty on shop"
        first = il["itemListElement"][0]
        assert first["@type"] == "ListItem" and first["position"] == 1
        assert "/product/" in first["url"]

    def test_blog_home_has_itemlist(self, fresh_client):
        doc = head_graph(fresh_client, _posts_index_path())
        assert find_entity(doc, "ItemList"), graph_types(doc)

    def test_package_archive_has_itemlist(self, fresh_client, cpt_fixtures):
        doc = head_graph(fresh_client, "/packages/")
        assert find_entity(doc, "ItemList"), graph_types(doc)


# ============================================================================
# Group 8 — controllers actually gate the output (live)
# ============================================================================


class TestSchemaControllersLive:
    def test_master_off_kills_theme_graph(self, fresh_client, default_theme_options):
        set_theme_options({"seo_enable": "0"})
        r = fresh_client.get("/product/test-solar-panel-550w/")
        assert r.status_code == 200
        blocks = LD_JSON_RE.findall(r.text)
        for b in blocks:
            doc = json.loads(b)
            assert "@graph" not in doc, "theme graph must vanish with seo_enable=0"
        # WooCommerce's own fallback Product may remain — at most one node.
        product_count = sum(b.count('"@type":"Product"') for b in blocks)
        assert product_count <= 1, f"expected ≤1 WC fallback Product, got {product_count}"

    def test_master_schema_off_kills_theme_graph(self, fresh_client, default_theme_options):
        set_theme_options({"seo_schema": "0"})
        r = fresh_client.get("/shop/")
        assert r.status_code == 200
        assert not LD_JSON_RE.findall(r.text)

    def test_product_toggle_off_removes_theme_product(
        self, fresh_client, default_theme_options
    ):
        set_theme_options({"seo_schema_product": "0"})
        graphs = all_graphs(fresh_client, "/product/test-solar-panel-550w/")
        head = graphs[0]
        assert not find_entity(head, "Product"), (
            "theme Product must disappear when controller is off"
        )
        # WooCommerce's own fallback may still emit exactly one Product.
        total = sum(
            1 for g in graphs for t in graph_types(g) if t == "Product"
        )
        assert total <= 1, f"expected ≤1 Product node with toggle off, got {total}"

    def test_article_toggle_off(self, fresh_client, default_theme_options):
        set_theme_options({"seo_schema_article": "0"})
        doc = head_graph(fresh_client, _first_post_path())
        assert not find_entity(doc, "BlogPosting"), graph_types(doc)

    def test_page_toggle_off(self, fresh_client, default_theme_options):
        set_theme_options({"seo_schema_page": "0"})
        doc = head_graph(fresh_client, _plain_page()[0])
        assert not find_entity(doc, "WebPage"), graph_types(doc)

    def test_package_toggle_off(
        self, fresh_client, cpt_fixtures, default_theme_options
    ):
        set_theme_options({"seo_schema_package": "0"})
        doc = head_graph(fresh_client, "/packages/phase-e-test-package/")
        assert not find_entity(doc, "Service"), graph_types(doc)

    def test_service_toggle_off(
        self, fresh_client, cpt_fixtures, default_theme_options
    ):
        set_theme_options({"seo_schema_service": "0"})
        doc = head_graph(fresh_client, "/services/phase-e-test-service/")
        assert not find_entity(doc, "Service"), graph_types(doc)

    def test_project_toggle_off(
        self, fresh_client, cpt_fixtures, default_theme_options
    ):
        set_theme_options({"seo_schema_project": "0"})
        doc = head_graph(fresh_client, "/projects/phase-e-test-project/")
        assert not find_entity(doc, "CreativeWork"), graph_types(doc)

    def test_list_toggle_off_keeps_singular_entities(
        self, fresh_client, default_theme_options
    ):
        set_theme_options({"seo_schema_list": "0"})
        doc = head_graph(fresh_client, "/shop/")
        assert not find_entity(doc, "ItemList"), graph_types(doc)
        doc2 = head_graph(fresh_client, "/product/test-solar-panel-550w/")
        assert find_entity(doc2, "Product"), "singular entities must stay on"

    def test_controllers_restored_after_each_test(self, fresh_client):
        doc = head_graph(fresh_client, "/product/test-solar-panel-550w/")
        assert find_entity(doc, "Product"), "defaults must be back after toggle tests"


# ============================================================================
# Group 9 — WooCommerce duplicate structured data is deduped
# ============================================================================


class TestWcSchemaDedupe:
    def test_footer_wc_block_removed_when_theme_active(self, fresh_client):
        r = fresh_client.get("/product/test-solar-panel-550w/")
        assert r.status_code == 200
        blocks = LD_JSON_RE.findall(r.text)
        assert len(blocks) == 1, (
            f"exactly one ld+json expected (theme head graph), got {len(blocks)}"
        )

    def test_wc_block_returns_when_theme_product_schema_off(
        self, fresh_client, default_theme_options
    ):
        set_theme_options({"seo_schema_product": "0"})
        r = fresh_client.get("/product/test-solar-panel-550w/")
        blocks = LD_JSON_RE.findall(r.text)
        # Theme head graph (Organization/WebSite/…, no Product) + WC footer fallback.
        assert len(blocks) >= 1
        product_count = 0
        for b in blocks:
            product_count += b.count('"@type":"Product"') + b.count('"@type": "Product"')
        assert product_count == 1, "WC fallback must provide the single Product"

    def test_dedupe_source_registered(self):
        src = _php_stripped("inc/woocommerce.php")
        assert "sanirma_wc_dedupe_structured_data" in src
        assert "remove_action( 'wp_footer'" in src


# ============================================================================
# Group 10 — og:type + description on product
# ============================================================================


class TestOgAndDescription:
    def test_og_type_product(self, fresh_client):
        r = fresh_client.get("/product/test-solar-panel-550w/")
        assert 'property="og:type" content="product"' in r.text

    def test_og_type_article_on_post(self, fresh_client):
        r = fresh_client.get(_first_post_path())
        assert 'property="og:type" content="article"' in r.text

    def test_meta_description_on_product(self, fresh_client):
        r = fresh_client.get("/product/test-solar-panel-550w/")
        m = re.search(r'<meta name="description" content="([^"]+)"', r.text)
        assert m and len(m.group(1)) > 20, "product page needs a meta description"


# ============================================================================
# Group 11 — soft dependency (WC off)
# ============================================================================


class TestSoftDependency:
    def test_wc_off_other_types_keep_schema(self, fresh_client):
        wc_set_active(False)
        try:
            assert wc_status() == "INACTIVE"
            doc = head_graph(fresh_client, _first_post_path())
            assert find_entity(doc, "BlogPosting"), (
                "blog schema must not depend on WooCommerce"
            )
            doc2 = head_graph(fresh_client, _plain_page()[0])
            assert find_entity(doc2, "WebPage")
        finally:
            wc_set_active(True)
        assert wc_status() == "ACTIVE"

    def test_wc_off_homepage_no_fatal(self, fresh_client):
        wc_set_active(False)
        try:
            r = fresh_client.get("/")
            assert r.status_code == 200
        finally:
            wc_set_active(True)

    def test_legacy_fallback_path_kept_in_source(self):
        src = _php_stripped("inc/seo.php")
        assert "Legacy CPT fallback" in _read_file("inc/seo.php")
        assert "sanirma_meta( 'price' )" in src, "legacy price fallback must remain"
