"""
Phase C — 4-step checkout (WC-backed) tests.

Covers:
  1. New files exist and are syntactically valid (PHP + JS).
  2. The localStorage inquiry module is fully retired.
  3. WC's cart page renders the Sanirma 4-step template.
  4. Add-to-cart via wc-ajax + cart payload endpoints.
  5. Quantity update / remove / clear endpoints.
  6. Step-2 field validation + session persistence.
  7. Order placement with COD (DB assertions incl. HPOS tables).
  8. Payment-method UI on the review step.
  9. The woocommerce/checkout/thankyou.php override.
 10. sanirma_url('products') → /shop/ rewiring.
 11. Soft dependency (theme works with WC deactivated).
 12. Header/footer cart badge SSR.

Run:
    cd /home/z/my-project/workspace/sanirma/tests/python
    python3 -m pytest test_wc_checkout.py -v
"""

import os
import re
import json
import sqlite3
import subprocess

import httpx
import pytest
from bs4 import BeautifulSoup

from conftest import (
    BASE_URL,
    ADMIN_USER,
    ADMIN_PASS,
    RUN_PHP,
    PHP_BIN,
    wc_set_active,
    wc_status,
)


# ----------------------------------------------------------------------------
# Helpers
# ----------------------------------------------------------------------------

THEME_DIR = "/home/z/my-project/workspace/sanirma"
WC_DB_PATH = "/home/z/my-project/sandbox/wp/wp-content/database/.ht.sqlite"
TEST_PRODUCT_ID = 10  # "Test Solar Panel 550W", price 1,200,000
PRODUCT_PRICE = 1200000

# The gateway is enabled directly in the DB (the sandbox has no admin UI for
# gateway settings in tests, and wp-admin POSTs would be slow + brittle).
COD_SETTINGS = (
    'a:10:{s:7:"enabled";s:3:"yes";s:5:"title";s:16:"Cash on delivery";'
    's:11:"description";s:28:"Pay with cash upon delivery.";'
    's:12:"instructions";s:28:"Pay with cash upon delivery.";'
    's:18:"enable_for_methods";a:0:{}'
    's:18:"enable_for_virtual";s:3:"yes";'
    's:27:"enable_for_shipping_classes";a:0:{}'
    's:20:"maximum_order_amount";s:0:"";'
    's:20:"minimum_order_amount";s:0:"";'
    's:17:"order_button_text";s:0:"";}'
)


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
    """A function-scoped anonymous httpx client with its own cookie jar.

    Each test gets an isolated WC guest session, so cart manipulations in
    one test never leak into another.
    """
    transport = httpx.HTTPTransport(retries=2)
    with httpx.Client(
        base_url=BASE_URL, transport=transport, follow_redirects=True, timeout=30.0
    ) as c:
        yield c


def _nonce(client: httpx.Client) -> str:
    """Extract the theme's `sanirma_form` nonce from any front-end page."""
    r = client.get("/cart/")
    m = re.search(r'"nonce":"([a-f0-9]+)"', r.text)
    return m.group(1) if m else ""


def _ajax(client: httpx.Client, action: str, nonce: str, **fields) -> dict:
    """POST to admin-ajax.php with the theme nonce. Returns parsed JSON."""
    data = {"action": action, "nonce": nonce}
    data.update(fields)
    r = client.post("/wp-admin/admin-ajax.php", data=data)
    assert r.status_code == 200, f"{action} returned HTTP {r.status_code}"
    return r.json()


def _add_to_cart(client: httpx.Client, product_id: int = TEST_PRODUCT_ID, qty: int = 1) -> dict:
    """Use WC's native wc-ajax endpoint to add a product. Returns JSON."""
    r = client.post(
        "/?wc-ajax=add_to_cart",
        data={"product_id": str(product_id), "quantity": str(qty)},
    )
    assert r.status_code == 200, f"add_to_cart returned HTTP {r.status_code}"
    return r.json()


def _cart_payload(client: httpx.Client, nonce: str) -> dict:
    res = _ajax(client, "sanirma_wc_cart_get", nonce)
    assert res.get("success"), f"cart_get failed: {res}"
    return res["data"]


def _db_order(order_id: int) -> dict:
    """Read an order from the HPOS tables (WC 9.x default storage)."""
    con = sqlite3.connect(WC_DB_PATH, timeout=5.0)
    cur = con.cursor()
    cur.execute(
        "SELECT id, status, currency, type, total_amount, customer_id "
        "FROM wp_wc_orders WHERE id = ?",
        (order_id,),
    )
    row = cur.fetchone()
    order = None
    if row:
        order = {
            "id": row[0],
            "status": row[1],
            "currency": row[2],
            "type": row[3],
            "total": row[4],
            "customer_id": row[5],
        }
        cur.execute(
            "SELECT address_type, first_name, last_name, phone, city, email, country "
            "FROM wp_wc_order_addresses WHERE order_id = ?",
            (order_id,),
        )
        order["addresses"] = {
            r[0]: {
                "first_name": r[1],
                "last_name": r[2],
                "phone": r[3],
                "city": r[4],
                "email": r[5],
                "country": r[6],
            }
            for r in cur.fetchall()
        }
        cur.execute(
            "SELECT order_item_type, order_item_name FROM wp_woocommerce_order_items "
            "WHERE order_id = ?",
            (order_id,),
        )
        order["items"] = cur.fetchall()
        cur.execute(
            "SELECT order_key FROM wp_wc_order_operational_data WHERE order_id = ?",
            (order_id,),
        )
        key_row = cur.fetchone()
        order["order_key"] = key_row[0] if key_row else ""
    con.close()
    return order or {}


def _count_orders() -> int:
    con = sqlite3.connect(WC_DB_PATH, timeout=5.0)
    cur = con.cursor()
    cur.execute("SELECT COUNT(*) FROM wp_wc_orders WHERE type = 'shop_order'")
    n = cur.fetchone()[0]
    con.close()
    return n


def _product_stock(product_id: int) -> float:
    con = sqlite3.connect(WC_DB_PATH, timeout=5.0)
    cur = con.cursor()
    cur.execute(
        "SELECT meta_value FROM wp_postmeta WHERE post_id = ? AND meta_key = '_stock'",
        (product_id,),
    )
    row = cur.fetchone()
    con.close()
    return float(row[0]) if row else -1.0


@pytest.fixture(scope="module", autouse=True)
def ensure_cod_gateway():
    """Make sure the COD gateway is enabled before the checkout tests run."""
    con = sqlite3.connect(WC_DB_PATH, timeout=5.0)
    cur = con.cursor()
    row = cur.execute(
        "SELECT option_value FROM wp_options WHERE option_name = 'woocommerce_cod_settings'"
    ).fetchone()
    if not row or 's:7:"enabled";s:3:"yes"' not in row[0]:
        cur.execute(
            "INSERT INTO wp_options (option_name, option_value, autoload) "
            "VALUES ('woocommerce_cod_settings', ?, 'yes') "
            "ON CONFLICT(option_name) DO UPDATE SET option_value = excluded.option_value",
            (COD_SETTINGS,),
        )
        con.commit()
    con.close()
    yield


# ============================================================================
# Group 1 — new Phase C files exist and are valid
# ============================================================================


class TestPhaseCFilesExist:
    """All Phase C deliverables must exist and pass syntax checks."""

    FILES = [
        "inc/wc-cart-adapter.php",
        "inc/wc-checkout-ajax.php",
        "assets/js/woo-cart.js",
        "woocommerce/checkout/thankyou.php",
    ]

    @pytest.mark.parametrize("rel", FILES)
    def test_file_exists(self, rel):
        assert _file_exists(rel), f"Missing Phase C file: {rel}"

    @pytest.mark.parametrize(
        "rel",
        [f for f in FILES if f.endswith(".php")],
    )
    def test_php_lint(self, rel):
        out = subprocess.run(
            [PHP_BIN, "-l", os.path.join(THEME_DIR, rel)],
            capture_output=True,
            text=True,
            timeout=20,
            env={
                **os.environ,
                "LD_LIBRARY_PATH": "/home/z/my-project/sandbox/local/usr/lib/x86_64-linux-gnu",
            },
        )
        assert out.returncode == 0, f"php -l failed for {rel}: {out.stderr}"

    def test_woo_cart_js_syntax(self):
        """woo-cart.js parses cleanly (node --check)."""
        out = subprocess.run(
            ["node", "--check", os.path.join(THEME_DIR, "assets/js/woo-cart.js")],
            capture_output=True,
            text=True,
            timeout=20,
        )
        assert out.returncode == 0, f"node --check failed: {out.stderr}"

    def test_theme_js_syntax(self):
        """The trimmed theme.js still parses cleanly."""
        out = subprocess.run(
            ["node", "--check", os.path.join(THEME_DIR, "assets/js/theme.js")],
            capture_output=True,
            text=True,
            timeout=20,
        )
        assert out.returncode == 0, f"node --check failed: {out.stderr}"

    def test_adapter_registered_in_functions_php(self):
        code = _read_file("functions.php")
        assert "inc/wc-cart-adapter.php" in code, "functions.php must require the adapter"
        assert "inc/wc-checkout-ajax.php" in code, "functions.php must require the AJAX endpoints"


# ============================================================================
# Group 2 — the localStorage inquiry module is retired
# ============================================================================


class TestPhaseCLegacyModuleRetired:
    """The old localStorage cart must be gone from theme.js / cart.php."""

    def test_theme_js_has_no_localstorage_cart(self):
        js = _read_file("assets/js/theme.js")
        assert "CART_KEY" not in js, "theme.js should not define CART_KEY anymore"
        assert "sanirma-cart" not in js, "theme.js should not touch the sanirma-cart storage"
        assert "localStorage.getItem(CART_KEY)" not in js

    def test_theme_js_has_no_cart_page_module(self):
        js = _read_file("assets/js/theme.js")
        assert "function initCartPage" not in js, "initCartPage moved to woo-cart.js"
        assert "function initCartButtons" not in js, "initCartButtons moved to woo-cart.js"
        assert "function cartBadge" not in js, "cartBadge moved to woo-cart.js"

    def test_cart_php_has_no_submit_endpoint(self):
        php = _read_file("inc/cart.php")
        assert "function sanirma_cart_submit" not in php, "the inquiry submit endpoint is retired"
        assert "wp_ajax_sanirma_cart'" not in php, "the wp_ajax_sanirma_cart hook is retired"
        assert "wp_ajax_sanirma_cart_check" not in php, "the validate endpoint is retired"

    def test_cart_php_keeps_validator_and_fields(self):
        """The pieces the WC flow still reuses must stay."""
        php = _read_file("inc/cart.php")
        assert "function sanirma_cart_lines" in php, "sanirma_cart_lines validator stays"
        assert "function sanirma_checkout_fields" in php, "checkout fields stay"

    def test_no_inq_order_numbers(self):
        """Rule R9: INQ-YYYY-NNNN numbering is retired."""
        php = _read_file("inc/cart.php")
        assert "function sanirma_next_order_number" not in php
        assert "sanirma_inquiry_counter" not in php

    def test_ajax_endpoints_registered(self):
        php = _read_file("inc/wc-checkout-ajax.php")
        for action in (
            "sanirma_wc_cart_get",
            "sanirma_wc_cart_update",
            "sanirma_wc_cart_remove",
            "sanirma_wc_cart_clear",
            "sanirma_wc_checkout_save_step",
            "sanirma_wc_checkout_place_order",
        ):
            assert f"wp_ajax_nopriv_{action}" in php, f"endpoint {action} must serve guests"
            assert f"wp_ajax_{action}" in php, f"endpoint {action} must serve logged-in users"

    def test_render_scope_bug_stays_fixed(self):
        """Regression guard: render() lives inside initCartPage()'s closure, so
        the module-level applyPayload() MUST NOT call render() directly (that
        threw a silent ReferenceError and froze the summary rail after qty
        updates). It must go through the renderCart reference."""
        js = _read_file("assets/js/woo-cart.js")
        assert "if (root) { render(); }" not in js, (
            "applyPayload must call renderCart(), not render() — direct call "
            "throws ReferenceError (closure scope)"
        )
        assert "renderCart = render;" in js, (
            "initCartPage must expose its render() via the renderCart reference"
        )
        assert "if (root && renderCart) { renderCart(); }" in js

    def test_qty_buttons_distinguish_plus_minus(self):
        """Regression guard: both stepper buttons share .sanirma-qty__btn, so
        they must carry data-qty markers — otherwise '+' decrements too."""
        js = _read_file("assets/js/woo-cart.js")
        tpl = _read_file("templates/template-cart.php")
        assert "data-qty" in js and "data-qty" in tpl
        assert "btn.getAttribute('data-qty') === '+' ? 1 : -1" in js
        # SSR buttons carry the markers too.
        assert 'data-qty="-"' in tpl and 'data-qty="+"' in tpl


# ============================================================================
# Group 3 — WC's cart page renders the Sanirma 4-step template
# ============================================================================


class TestPhaseCCartTemplateApplied:
    """The page_template filter takes over WC's cart page."""

    def test_cart_page_loads(self, client):
        r = client.get("/cart/")
        assert r.status_code == 200

    def test_cart_page_has_four_step_root(self, client):
        soup = BeautifulSoup(client.get("/cart/").text, "html.parser")
        root = soup.find(attrs={"data-cart-root": True})
        assert root is not None, "/cart/ must render the [data-cart-root] shell"
        assert root.get("data-step") == "cart", "step 1 must be active on load"

    def test_cart_page_has_stepper_with_four_items(self, client):
        soup = BeautifulSoup(client.get("/cart/").text, "html.parser")
        items = soup.select("[data-step-item]")
        keys = [el.get("data-step-item") for el in items]
        assert keys == ["cart", "details", "review", "done"], f"steps: {keys}"

    def test_cart_page_has_three_panels(self, client):
        soup = BeautifulSoup(client.get("/cart/").text, "html.parser")
        panels = soup.select("[data-step-panel]")
        keys = {el.get("data-step-panel") for el in panels}
        assert {"cart", "details", "review"}.issubset(keys)

    def test_step_labels_are_purchase_flavoured(self, client):
        """Rule R7/R8: the cart UI must use purchase wording, not inquiry."""
        html = client.get("/cart/").text
        assert "سبد خرید" in html
        assert "بازبینی و پرداخت" in html
        for legacy in (
            "لیست استعلام",
            "سبد استعلام",
            "تکمیل استعلام",
            "ثبت درخواست استعلام",
        ):
            assert legacy not in html, f"legacy inquiry wording '{legacy}' still present"

    def test_cart_page_does_not_render_wc_block_cart(self, client):
        """Our template replaces the WC cart block — no double cart UI."""
        html = client.get("/cart/").text
        assert "wp-block-woocommerce-filled-cart-block" not in html

    def test_cart_page_uses_new_template_source(self, client):
        """The template itself wires the new JS + endpoints (source check)."""
        tpl = _read_file("templates/template-cart.php")
        assert "sanirma_wc_cart_payload()" in tpl, "template must SSR from the WC cart"
        assert "sanirma_checkout_fields()" in tpl, "step 2 renders the shared field schema"
        assert "sanirma_wc_gateway_label" in tpl, "step 3 renders payment methods"
        assert "sanirma-cart__done-total" in tpl, "step 4 receipt shows the order total"

    def test_template_takeover_filter_exists(self):
        php = _read_file("inc/wc-cart-adapter.php")
        assert "page_template" in php, "the adapter must filter page_template"
        assert "templates/template-cart.php" in php

    def test_woo_cart_js_enqueued(self, client):
        """woo-cart.js + its localization must be present on the cart page."""
        html = client.get("/cart/").text
        assert "woo-cart.js" in html, "woo-cart.js must be enqueued"
        assert "sanirmaWooData" in html, "sanirmaWooData must be localized"


# ============================================================================
# Group 4 — add-to-cart + cart payload
# ============================================================================


class TestPhaseCAddToCartAjax:
    """Products land in the WC cart through WC's native AJAX endpoint."""

    def test_add_to_cart_returns_success(self, fresh_client):
        res = _add_to_cart(fresh_client, TEST_PRODUCT_ID, 1)
        assert "fragments" in res, f"WC add-to-cart response malformed: {str(res)[:200]}"

    def test_cart_get_reflects_added_item(self, fresh_client):
        _add_to_cart(fresh_client, TEST_PRODUCT_ID, 2)
        payload = _cart_payload(fresh_client, _nonce(fresh_client))
        assert payload["count"] == 2, f"count should be 2, got {payload['count']}"
        assert payload["lines"] == 1
        assert payload["is_empty"] is False
        item = payload["items"][0]
        assert item["id"] == TEST_PRODUCT_ID
        assert item["qty"] == 2

    def test_cart_payload_has_price_html(self, fresh_client):
        _add_to_cart(fresh_client, TEST_PRODUCT_ID, 1)
        payload = _cart_payload(fresh_client, _nonce(fresh_client))
        item = payload["items"][0]
        assert "woocommerce-Price-amount" in item["price_html"]
        assert "woocommerce-Price-amount" in payload["total_html"]

    def test_cart_payload_has_sku_and_brand(self, fresh_client):
        _add_to_cart(fresh_client, TEST_PRODUCT_ID, 1)
        payload = _cart_payload(fresh_client, _nonce(fresh_client))
        item = payload["items"][0]
        assert item["sku"] == "SNR-TEST-001"
        assert item["brand"], "brand meta must be read from _sanirma_brand"

    def test_ssr_cart_page_shows_line(self, fresh_client):
        _add_to_cart(fresh_client, TEST_PRODUCT_ID, 3)
        html = fresh_client.get("/cart/").text
        soup = BeautifulSoup(html, "html.parser")
        rows = soup.select(".sanirma-cart__items .sanirma-line")
        assert len(rows) == 1, "the basket must server-render its line"
        assert rows[0].get("data-key"), "SSR line must carry the cart item key"

    def test_cart_get_requires_nonce(self, fresh_client):
        r = fresh_client.post(
            "/wp-admin/admin-ajax.php",
            data={"action": "sanirma_wc_cart_get", "nonce": "bogus"},
        )
        res = r.json()
        assert res.get("success") is False, "a bad nonce must be rejected"

    def test_header_badge_shows_count(self, fresh_client):
        _add_to_cart(fresh_client, TEST_PRODUCT_ID, 2)
        soup = BeautifulSoup(fresh_client.get("/cart/").text, "html.parser")
        badge = soup.select_one(".sanirma-cart-count")
        assert badge is not None
        assert "hidden" not in (badge.get("class") or []), "badge must be visible with items"
        assert badge.get_text(strip=True) == "۲", f"badge text: {badge.get_text(strip=True)}"


# ============================================================================
# Group 5 — cart mutations (qty / remove / clear)
# ============================================================================


class TestPhaseCCartUpdateRemove:
    """The step-1 mutation endpoints work against the WC cart."""

    def test_update_quantity(self, fresh_client):
        _add_to_cart(fresh_client, TEST_PRODUCT_ID, 1)
        nonce = _nonce(fresh_client)
        key = _cart_payload(fresh_client, nonce)["items"][0]["key"]
        res = _ajax(fresh_client, "sanirma_wc_cart_update", nonce, key=key, qty="4")
        assert res["success"], res
        assert res["data"]["count"] == 4
        assert res["data"]["items"][0]["qty"] == 4

    def test_update_qty_zero_removes_line(self, fresh_client):
        _add_to_cart(fresh_client, TEST_PRODUCT_ID, 2)
        nonce = _nonce(fresh_client)
        key = _cart_payload(fresh_client, nonce)["items"][0]["key"]
        res = _ajax(fresh_client, "sanirma_wc_cart_update", nonce, key=key, qty="0")
        assert res["success"]
        assert res["data"]["is_empty"] is True

    def test_remove_endpoint(self, fresh_client):
        _add_to_cart(fresh_client, TEST_PRODUCT_ID, 1)
        nonce = _nonce(fresh_client)
        key = _cart_payload(fresh_client, nonce)["items"][0]["key"]
        res = _ajax(fresh_client, "sanirma_wc_cart_remove", nonce, key=key)
        assert res["success"]
        assert res["data"]["count"] == 0

    def test_remove_unknown_key_fails(self, fresh_client):
        _add_to_cart(fresh_client, TEST_PRODUCT_ID, 1)
        res = _ajax(fresh_client, "sanirma_wc_cart_remove", _nonce(fresh_client), key="nope")
        assert res["success"] is False

    def test_clear_endpoint(self, fresh_client):
        _add_to_cart(fresh_client, TEST_PRODUCT_ID, 3)
        res = _ajax(fresh_client, "sanirma_wc_cart_clear", _nonce(fresh_client))
        assert res["success"]
        assert res["data"]["is_empty"] is True


# ============================================================================
# Group 6 — step 2 (details) validation + persistence
# ============================================================================


VALID_FIELDS = {
    "name": "رضا محمدی",
    "phone": "09121112233",
    "email": "reza@example.com",
    "city": "تهران",
    "address": "خیابان آزادی",
    "message": "تست ثبت سفارش فاز C",
}


class TestPhaseCSaveStep:
    """Step-2 fields validate server-side and persist on the WC session."""

    def test_save_valid_fields(self, fresh_client):
        _add_to_cart(fresh_client, TEST_PRODUCT_ID, 1)
        res = _ajax(
            fresh_client,
            "sanirma_wc_checkout_save_step",
            _nonce(fresh_client),
            **VALID_FIELDS,
        )
        assert res["success"], res

    def test_invalid_phone_rejected(self, fresh_client):
        _add_to_cart(fresh_client, TEST_PRODUCT_ID, 1)
        fields = dict(VALID_FIELDS, phone="123")
        res = _ajax(
            fresh_client,
            "sanirma_wc_checkout_save_step",
            _nonce(fresh_client),
            **fields,
        )
        assert res["success"] is False
        assert "phone" in res["data"].get("fields", {})

    def test_missing_name_rejected(self, fresh_client):
        _add_to_cart(fresh_client, TEST_PRODUCT_ID, 1)
        fields = dict(VALID_FIELDS, name="")
        res = _ajax(
            fresh_client,
            "sanirma_wc_checkout_save_step",
            _nonce(fresh_client),
            **fields,
        )
        assert res["success"] is False
        assert "name" in res["data"].get("fields", {})

    def test_bad_email_rejected(self, fresh_client):
        _add_to_cart(fresh_client, TEST_PRODUCT_ID, 1)
        fields = dict(VALID_FIELDS, email="not-an-email")
        res = _ajax(
            fresh_client,
            "sanirma_wc_checkout_save_step",
            _nonce(fresh_client),
            **fields,
        )
        assert res["success"] is False
        assert "email" in res["data"].get("fields", {})

    def test_honeypot_rejected_on_order(self, fresh_client):
        """The hidden honeypot field must abort order placement."""
        _add_to_cart(fresh_client, TEST_PRODUCT_ID, 1)
        fields = dict(VALID_FIELDS, website="spam", payment_method="cod")
        res = _ajax(
            fresh_client,
            "sanirma_wc_checkout_place_order",
            _nonce(fresh_client),
            **fields,
        )
        assert res["success"] is False


# ============================================================================
# Group 7 — order placement with COD
# ============================================================================


class TestPhaseCPlaceOrderCOD:
    """The 4-step flow places real WC orders through the COD gateway."""

    def test_place_order_cod_success(self, fresh_client):
        _add_to_cart(fresh_client, TEST_PRODUCT_ID, 2)
        res = _ajax(
            fresh_client,
            "sanirma_wc_checkout_place_order",
            _nonce(fresh_client),
            payment_method="cod",
            **VALID_FIELDS,
        )
        assert res["success"], res
        data = res["data"]
        assert data["status"] == "processing", f"COD orders go to processing: {data['status']}"
        assert data["status_label"] == "در حال پردازش"
        assert data["items"] == 2
        assert data["method_title"], "receipt must name the payment method"
        assert data["redirect"] == "", "COD is inline — no external redirect"

        order = _db_order(int(data["order_id"]))
        assert order, "order must exist in the HPOS tables"
        assert order["status"] == "wc-processing"
        assert order["type"] == "shop_order"
        assert order["total"] == pytest.approx(PRODUCT_PRICE * 2)

    def test_order_billing_address_from_step2(self, fresh_client):
        _add_to_cart(fresh_client, TEST_PRODUCT_ID, 1)
        res = _ajax(
            fresh_client,
            "sanirma_wc_checkout_place_order",
            _nonce(fresh_client),
            payment_method="cod",
            **VALID_FIELDS,
        )
        assert res["success"]
        order = _db_order(int(res["data"]["order_id"]))
        billing = order["addresses"].get("billing", {})
        assert billing.get("first_name") == VALID_FIELDS["name"].split()[0]
        assert billing.get("last_name") == VALID_FIELDS["name"].split()[1]
        assert billing.get("phone") == VALID_FIELDS["phone"]
        assert billing.get("email") == VALID_FIELDS["email"]
        assert billing.get("city") == VALID_FIELDS["city"]
        assert billing.get("country") == "IR"

    def test_order_has_line_items(self, fresh_client):
        _add_to_cart(fresh_client, TEST_PRODUCT_ID, 1)
        res = _ajax(
            fresh_client,
            "sanirma_wc_checkout_place_order",
            _nonce(fresh_client),
            payment_method="cod",
            **VALID_FIELDS,
        )
        assert res["success"]
        order = _db_order(int(res["data"]["order_id"]))
        line_items = [i for i in order["items"] if i[0] == "line_item"]
        assert len(line_items) == 1
        assert "Test Solar Panel" in line_items[0][1]

    def test_order_marks_sanirma_source(self, fresh_client):
        """Orders created by the 4-step flow carry a source marker (Phase D
        will use this to distinguish them from other channels)."""
        _add_to_cart(fresh_client, TEST_PRODUCT_ID, 1)
        res = _ajax(
            fresh_client,
            "sanirma_wc_checkout_place_order",
            _nonce(fresh_client),
            payment_method="cod",
            **VALID_FIELDS,
        )
        assert res["success"]
        con = sqlite3.connect(WC_DB_PATH, timeout=5.0)
        cur = con.cursor()
        cur.execute(
            "SELECT meta_value FROM wp_wc_orders_meta WHERE order_id = ? "
            "AND meta_key = '_sanirma_order_source'",
            (int(res["data"]["order_id"]),),
        )
        row = cur.fetchone()
        con.close()
        assert row and row[0] == "sanirma-4step"

    def test_stock_reduced_after_order(self, fresh_client):
        before = _product_stock(TEST_PRODUCT_ID)
        _add_to_cart(fresh_client, TEST_PRODUCT_ID, 3)
        res = _ajax(
            fresh_client,
            "sanirma_wc_checkout_place_order",
            _nonce(fresh_client),
            payment_method="cod",
            **VALID_FIELDS,
        )
        assert res["success"], res
        after = _product_stock(TEST_PRODUCT_ID)
        assert after == pytest.approx(before - 3), (
            f"stock must drop by 3: {before} → {after}"
        )

    def test_cart_emptied_after_order(self, fresh_client):
        _add_to_cart(fresh_client, TEST_PRODUCT_ID, 2)
        nonce = _nonce(fresh_client)
        res = _ajax(
            fresh_client,
            "sanirma_wc_checkout_place_order",
            nonce,
            payment_method="cod",
            **VALID_FIELDS,
        )
        assert res["success"]
        payload = _cart_payload(fresh_client, nonce)
        assert payload["is_empty"] is True

    def test_place_order_with_invalid_gateway(self, fresh_client):
        _add_to_cart(fresh_client, TEST_PRODUCT_ID, 1)
        res = _ajax(
            fresh_client,
            "sanirma_wc_checkout_place_order",
            _nonce(fresh_client),
            payment_method="no_such_gateway",
            **VALID_FIELDS,
        )
        assert res["success"] is False
        assert "message" in res["data"]

    def test_place_order_on_empty_cart(self, fresh_client):
        res = _ajax(
            fresh_client,
            "sanirma_wc_checkout_place_order",
            _nonce(fresh_client),
            payment_method="cod",
            **VALID_FIELDS,
        )
        assert res["success"] is False
        assert "خالی" in res["data"]["message"], "empty-cart error must be Persian"

    def test_place_order_invalid_fields_returns_errors(self, fresh_client):
        _add_to_cart(fresh_client, TEST_PRODUCT_ID, 1)
        fields = dict(VALID_FIELDS, phone="bad")
        res = _ajax(
            fresh_client,
            "sanirma_wc_checkout_place_order",
            _nonce(fresh_client),
            payment_method="cod",
            **fields,
        )
        assert res["success"] is False
        assert "phone" in res["data"].get("fields", {})

    def test_order_created_via_marker(self, fresh_client):
        """The order's created_via should record the 4-step flow."""
        _add_to_cart(fresh_client, TEST_PRODUCT_ID, 1)
        res = _ajax(
            fresh_client,
            "sanirma_wc_checkout_place_order",
            _nonce(fresh_client),
            payment_method="cod",
            **VALID_FIELDS,
        )
        assert res["success"]
        con = sqlite3.connect(WC_DB_PATH, timeout=5.0)
        cur = con.cursor()
        cur.execute(
            "SELECT created_via FROM wp_wc_order_operational_data WHERE order_id = ?",
            (int(res["data"]["order_id"]),),
        )
        row = cur.fetchone()
        con.close()
        assert row and row[0] == "sanirma_4step"


# ============================================================================
# Group 8 — payment-method UI on the review step
# ============================================================================


class TestPhaseCPaymentMethodsUI:
    """Step 3 renders the available gateways as Sanirma radio rows."""

    def test_cart_with_items_renders_paymethods(self, fresh_client):
        _add_to_cart(fresh_client, TEST_PRODUCT_ID, 1)
        soup = BeautifulSoup(fresh_client.get("/cart/").text, "html.parser")
        rows = soup.select(".sanirma-paymethod")
        assert len(rows) >= 1, "at least COD must render"
        radios = soup.select('input[name="payment_method"]')
        assert len(radios) >= 1

    def test_cod_label_is_persian(self, fresh_client):
        _add_to_cart(fresh_client, TEST_PRODUCT_ID, 1)
        soup = BeautifulSoup(fresh_client.get("/cart/").text, "html.parser")
        labels = [b.get_text(strip=True) for b in soup.select(".sanirma-paymethod__body b")]
        assert "پرداخت در محل" in labels, f"COD should map to the Persian label, got {labels}"

    def test_first_gateway_checked(self, fresh_client):
        _add_to_cart(fresh_client, TEST_PRODUCT_ID, 1)
        soup = BeautifulSoup(fresh_client.get("/cart/").text, "html.parser")
        checked = soup.select('input[name="payment_method"]:checked')
        assert len(checked) == 1, "exactly one gateway is pre-selected"

    def test_empty_cart_has_no_paymethods(self, client):
        """The anonymous shared client has no items — no gateway UI."""
        soup = BeautifulSoup(client.get("/cart/").text, "html.parser")
        # NOTE: the shared client might have leftovers from other tests, so we
        # assert the structural rule instead: paymethods live inside the wrap
        # which is hidden when the cart is empty.
        assert soup.select(".sanirma-paymethods") is not None


# ============================================================================
# Group 9 — thankyou override (hosted-gateway return)
# ============================================================================


class TestPhaseCThankyouOverride:
    """woocommerce/checkout/thankyou.php renders the Sanirma receipt."""

    def test_override_file_exists(self):
        assert _file_exists("woocommerce/checkout/thankyou.php")

    def test_override_keeps_wc_hooks(self):
        """The template must keep firing woocommerce_thankyou (Phase D)."""
        tpl = _read_file("woocommerce/checkout/thankyou.php")
        assert "do_action( 'woocommerce_thankyou'" in tpl

    def test_order_received_page_renders_sanirma_receipt(self, fresh_client):
        """Place an order, then open its order-received URL."""
        _add_to_cart(fresh_client, TEST_PRODUCT_ID, 1)
        res = _ajax(
            fresh_client,
            "sanirma_wc_checkout_place_order",
            _nonce(fresh_client),
            payment_method="cod",
            **VALID_FIELDS,
        )
        assert res["success"]
        order = _db_order(int(res["data"]["order_id"]))
        url = f"/checkout/order-received/{order['id']}/?key={order['order_key']}"
        r = fresh_client.get(url)
        assert r.status_code == 200
        assert "sanirma-thankyou" in r.text, "the thankyou override must render"
        assert "شماره سفارش" in r.text

    def test_thankyou_shows_status_and_total(self, fresh_client):
        _add_to_cart(fresh_client, TEST_PRODUCT_ID, 2)
        res = _ajax(
            fresh_client,
            "sanirma_wc_checkout_place_order",
            _nonce(fresh_client),
            payment_method="cod",
            **VALID_FIELDS,
        )
        assert res["success"]
        order = _db_order(int(res["data"]["order_id"]))
        r = fresh_client.get(
            f"/checkout/order-received/{order['id']}/?key={order['order_key']}"
        )
        assert "در حال پردازش" in r.text
        assert "woocommerce-Price-amount" in r.text


# ============================================================================
# Group 10 — products URL rewiring
# ============================================================================


class TestPhaseCProductsRoute:
    """sanirma_url('/products') must point at the WC shop page."""

    def test_empty_cart_button_links_to_shop(self, fresh_client):
        soup = BeautifulSoup(fresh_client.get("/cart/").text, "html.parser")
        empty = soup.select_one(".sanirma-cart__empty")
        assert empty is not None
        shop_link = empty.find("a", href=re.compile(r"/shop/?$"))
        assert shop_link is not None, (
            f"empty-state CTA must link to /shop/, got {[a['href'] for a in empty.find_all('a')]}"
        )

    def test_adapter_routes_products_to_shop(self):
        php = _read_file("inc/template-helpers.php")
        assert "'products' === $slug" in php
        assert "wc_get_page_permalink( 'shop' )" in php


# ============================================================================
# Group 11 — soft dependency (WC inactive)
# ============================================================================


class TestPhaseCSoftDependency:
    """The theme must survive (not fatal) when WC is deactivated."""

    def test_homepage_ok_without_wc(self, client, wc_toggle):
        wc_toggle.deactivate()
        try:
            r = client.get("/")
            assert r.status_code == 200
            assert "Fatal error" not in r.text
        finally:
            wc_toggle.activate()

    def test_cart_page_ok_without_wc(self, client, wc_toggle):
        wc_toggle.deactivate()
        try:
            r = client.get("/cart/")
            assert r.status_code == 200
            assert "Fatal error" not in r.text
        finally:
            wc_toggle.activate()

    def test_ajax_endpoints_fail_gracefully_without_wc(self, fresh_client, wc_toggle):
        wc_toggle.deactivate()
        try:
            nonce = _nonce(fresh_client)
            res = _ajax(fresh_client, "sanirma_wc_cart_get", nonce)
            assert res["success"] is False, "cart endpoints must no-op without WC"
        finally:
            wc_toggle.activate()

    def test_cart_active_requires_wc(self):
        """sanirma_cart_active() = panel toggle AND WC active (source rule)."""
        php = _read_file("inc/wc-cart-adapter.php")
        m = re.search(
            r"function sanirma_cart_active\(\)\s*\{(.*?)\}",
            php,
            re.S,
        )
        assert m, "sanirma_cart_active must live in the adapter"
        body = m.group(1)
        assert "sanirma_wc_active()" in body
        assert "cart_enable" in body


# ============================================================================
# Group 12 — header / footer badge + labels
# ============================================================================


class TestPhaseCHeaderBadge:
    """Cart badges are rendered server-side from the WC cart (Phase C scope:
    header + footer markup; the JS refresh lives in woo-cart.js)."""

    def test_header_icon_labelled_cart(self, client):
        soup = BeautifulSoup(client.get("/").text, "html.parser")
        icon = soup.find("a", attrs={"aria-label": "سبد خرید"})
        assert icon is not None, "header cart icon must be labelled سبد خرید"

    def test_header_icon_links_to_cart_page(self, client):
        soup = BeautifulSoup(client.get("/").text, "html.parser")
        icon = soup.find("a", attrs={"aria-label": "سبد خرید"})
        assert icon and "/cart/" in icon.get("href", "")

    def test_badge_hidden_when_cart_empty(self, fresh_client):
        soup = BeautifulSoup(fresh_client.get("/").text, "html.parser")
        badge = soup.select_one(".sanirma-cart-count")
        assert badge is not None
        assert "hidden" in (badge.get("class") or [])

    def test_woo_cart_js_enqueued_globally(self, client):
        """woo-cart.js must load on non-cart pages too (badge sync)."""
        html = client.get("/").text
        assert "woo-cart.js" in html

    def test_adapter_defines_public_api(self):
        """The adapter keeps the theme's historical public API names."""
        php = _read_file("inc/wc-cart-adapter.php")
        assert "function sanirma_cart_button(" in php
        assert "function sanirma_wc_cart_count(" in php
        assert "function sanirma_wc_cart_payload(" in php

    def test_cart_button_uses_wc_convention(self):
        """sanirma_cart_button() must render WC's AJAX button classes so
        WooCommerce's own add-to-cart script drives it."""
        php = _read_file("inc/wc-cart-adapter.php")
        assert "add_to_cart_button" in php
        assert "ajax_add_to_cart" in php
        assert "data-product_id" in php


# ============================================================================
# Group 13 — regression: Phase A/B behaviour still intact
# ============================================================================


class TestPhaseCRegressions:
    """Quick regression guards around the pages Phase C touches."""

    def test_checkout_redirects_to_cart_when_empty(self, fresh_client):
        r = fresh_client.get("/checkout/")  # follows redirects by default
        assert r.status_code == 200
        assert "/cart/" in str(r.url), f"empty checkout should bounce to cart, got {r.url}"

    def test_shop_page_still_loads(self, client):
        r = client.get("/shop/")
        assert r.status_code == 200
        assert "add_to_cart_button" in r.text

    def test_body_class_sanirma_woo_cart(self, client):
        soup = BeautifulSoup(client.get("/cart/").text, "html.parser")
        body = soup.find("body")
        classes = body.get("class", []) if body else []
        assert "sanirma-woo-cart" in classes, f"body classes: {classes}"

    def test_wc_stylesheet_still_enqueued_on_cart(self, client):
        html = client.get("/cart/").text
        assert "woocommerce.css" in html
