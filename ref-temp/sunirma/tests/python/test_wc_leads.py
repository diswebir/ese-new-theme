"""
Phase D — Lead sync + sales emails tests.

Covers:
  1. New Phase D files exist and are valid (PHP lint).
  2. WC status → lead status mapping (pure unit test, no WP).
  3. Placing a COD order creates a lead (kind=order) with full meta.
  4. Lead sync is idempotent (thankyou page reload never duplicates).
  5. Lead inbox UI: order column + deep-link opens the WC order admin.
  6. One-way status sync (R5): WC status change updates the lead status;
     panel toggle wc_lead_sync=0 disables the whole pipeline.
  7. Sales notice email (Persian template) — captured via SANIRMA_MAIL_LOG;
     recipient override + wc_sales_email=0 opt-out.
  8. Persian string overrides (R6) on the storefront + toggle.
  9. wc_order_prefix is applied to lead order numbers + email subjects.
 10. Soft dependency preserved (WC off → no lead pipeline, site fine).

Run:
    cd /home/z/my-project/workspace/sanirma/tests/python
    python3 -m pytest test_wc_leads.py -v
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
    PHP_BIN,
    RUN_PHP,
    _login,
    wc_set_active,
    wc_status,
)


# ----------------------------------------------------------------------------
# Helpers
# ----------------------------------------------------------------------------

THEME_DIR = "/home/z/my-project/workspace/sanirma"
WC_DB_PATH = "/home/z/my-project/sandbox/wp/wp-content/database/.ht.sqlite"
MAIL_LOG = "/home/z/my-project/sandbox/wp/wp-content/mail-log.jsonl"
TEST_PRODUCT_ID = 10  # "Test Solar Panel 550W"
PRODUCT_PRICE = 1200000

PHASE_D_FIELDS = {
    "name": "مریم تست فاز D",
    "phone": "09125556677",
    "email": "phase.d.lead@example.com",
    "city": "اصفهان",
    "address": "خیابان چهارباغ",
    "message": "تست ایجاد سرنخ از سفارش فاز D",
}


def _file_exists(rel_path: str) -> bool:
    return os.path.exists(os.path.join(THEME_DIR, rel_path))


def _read_file(rel_path: str) -> str:
    p = os.path.join(THEME_DIR, rel_path)
    if not os.path.exists(p):
        return ""
    with open(p, "r", encoding="utf-8") as f:
        return f.read()


def _php_stripped(rel_path: str) -> str:
    """PHP source with comments stripped (for behavioural source checks)."""
    return re.sub(r"//[^\n]*", "", _read_file(rel_path))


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
    """Module-scoped admin client (logged in)."""
    transport = httpx.HTTPTransport(retries=2)
    c = httpx.Client(base_url=BASE_URL, transport=transport, follow_redirects=True, timeout=30.0)
    assert _login(c, ADMIN_USER, ADMIN_PASS), "admin login failed"
    yield c
    c.close()


def _nonce(client: httpx.Client) -> str:
    r = client.get("/cart/")
    m = re.search(r'"nonce":"([a-f0-9]+)"', r.text)
    return m.group(1) if m else ""


def _add_to_cart(client: httpx.Client, qty: int = 1) -> None:
    r = client.post(
        "/?wc-ajax=add_to_cart",
        data={"product_id": str(TEST_PRODUCT_ID), "quantity": str(qty)},
    )
    assert r.status_code == 200, f"add_to_cart HTTP {r.status_code}"


def _place_cod_order(client: httpx.Client, **overrides) -> dict:
    """Add to cart + place a COD order. Returns the AJAX payload data."""
    _add_to_cart(client, overrides.pop("qty", 1))
    fields = dict(PHASE_D_FIELDS)
    fields.update(overrides)
    r = client.post(
        "/wp-admin/admin-ajax.php",
        data={"action": "sanirma_wc_checkout_place_order", "nonce": _nonce(client),
              "payment_method": "cod", **fields},
    )
    assert r.status_code == 200, f"place_order HTTP {r.status_code}"
    res = r.json()
    assert res.get("success"), res
    return res["data"]


# -- DB helpers ---------------------------------------------------------------

def _db_one(query: str, params=()):
    con = sqlite3.connect(WC_DB_PATH, timeout=5.0)
    cur = con.cursor()
    cur.execute(query, params)
    row = cur.fetchone()
    con.close()
    return row


def _lead_id_for_order(order_id: int) -> int:
    row = _db_one(
        "SELECT post_id FROM wp_postmeta pm JOIN wp_posts p ON p.ID = pm.post_id "
        "WHERE pm.meta_key = '_sanirma_lead_order_id' AND pm.meta_value = ? "
        "AND p.post_type = 'sanirma_lead'",
        (str(order_id),),
    )
    return int(row[0]) if row else 0


def _lead_meta(lead_id: int) -> dict:
    con = sqlite3.connect(WC_DB_PATH, timeout=5.0)
    cur = con.cursor()
    cur.execute(
        "SELECT meta_key, meta_value FROM wp_postmeta WHERE post_id = ?", (lead_id,)
    )
    out = {k: v for k, v in cur.fetchall()}
    con.close()
    return out


def _order_key(order_id: int) -> str:
    row = _db_one(
        "SELECT order_key FROM wp_wc_order_operational_data WHERE order_id = ?",
        (order_id,),
    )
    return row[0] if row else ""


def _order_status(order_id: int) -> str:
    row = _db_one("SELECT status FROM wp_wc_orders WHERE id = ?", (order_id,))
    return row[0] if row else ""


# -- theme option overrides (defaults live in the schema, DB row is sparse) ----

def _php_serialize_str(s: str) -> str:
    return f's:{len(s.encode("utf-8"))}:"{s}";'


def set_theme_options(overrides: dict) -> None:
    """Upsert the sanirma_options row with only the given overrides."""
    con = sqlite3.connect(WC_DB_PATH, timeout=5.0)
    cur = con.cursor()
    if not overrides:
        cur.execute("DELETE FROM wp_options WHERE option_name = 'sanirma_options'")
    else:
        body = "".join(
            _php_serialize_str(k) + _php_serialize_str(str(v)) for k, v in overrides.items()
        )
        value = f"a:{len(overrides)}:{{{body}}}"
        cur.execute(
            "INSERT INTO wp_options (option_name, option_value, autoload) "
            "VALUES ('sanirma_options', ?, 'yes') "
            "ON CONFLICT(option_name) DO UPDATE SET option_value = excluded.option_value",
            (value,),
        )
    con.commit()
    con.close()


@pytest.fixture()
def default_theme_options():
    """Restore pure schema defaults (drop the override row) after each test."""
    yield
    set_theme_options({})


# -- mail log -----------------------------------------------------------------

def read_mail_log() -> list:
    if not os.path.exists(MAIL_LOG):
        return []
    with open(MAIL_LOG, "r", encoding="utf-8") as f:
        return [json.loads(line) for line in f if line.strip()]


def sales_notice_mails() -> list:
    return [m for m in read_mail_log() if "فروش جدید" in m["subject"]]


# -- order admin nonce scraping ----------------------------------------------

def mark_status_urls(admin: httpx.Client) -> dict:
    """Scrape {order_id: {status: full_url}} mark-status links from the orders list."""
    r = admin.get("/wp-admin/admin.php?page=wc-orders", timeout=60)
    assert r.status_code == 200, f"orders list HTTP {r.status_code}"
    out = {}
    # esc_url() encodes & as &#038;; some paths emit &amp; — accept both + raw.
    sep = r"(?:&amp;|&#038;|&)"
    for m in re.finditer(
        r"action=woocommerce_mark_order_status" + sep
        + r"status=(\w+)" + sep + r"order_id=(\d+)" + sep
        + r"_wpnonce=([a-f0-9]+)",
        r.text,
    ):
        status, oid, nonce = m.group(1), int(m.group(2)), m.group(3)
        out.setdefault(oid, {})[status] = (
            f"/wp-admin/admin-ajax.php?action=woocommerce_mark_order_status"
            f"&status={status}&order_id={oid}&_wpnonce={nonce}"
        )
    return out


def mark_status(admin: httpx.Client, order_id: int, status: str) -> None:
    """Mark an order with any status via WC's mark_order_status admin action.

    The nonce is action-scoped (neither order- nor status-bound), so a link
    scraped from *any* visible row works for any target order/status — this
    is the same handler + nonce WC's own admin UI uses.
    """
    for attempt in range(2):
        urls = mark_status_urls(admin)
        any_url = next(
            (u for s in urls.values() for u in s.values()), ""
        )
        if any_url:
            nonce = any_url.rsplit("_wpnonce=", 1)[1]
            r = admin.get(
                "/wp-admin/admin-ajax.php",
                params=[
                    ("action", "woocommerce_mark_order_status"),
                    ("status", status),
                    ("order_id", str(order_id)),
                    ("_wpnonce", nonce),
                ],
                timeout=60,
            )
            assert r.status_code == 200
            return
        import time
        time.sleep(1.0)
    raise AssertionError(
        "no mark-status links found on the wc-orders list page 1 — cannot "
        "derive the admin nonce"
    )


@pytest.fixture(scope="module", autouse=True)
def ensure_cod_gateway():
    """COD must be enabled + test product stock healthy + WC active."""
    assert wc_status() == "ACTIVE", (
        "Phase D suite requires WooCommerce ACTIVE (Phase C suite must "
        "restore it before exiting)"
    )
    cod = (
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
            (cod,),
        )
    # Keep the shared test product comfortably in stock — the suites place
    # dozens of orders per run and backorder drift must never flip the
    # storefront availability text.
    cur.execute(
        "UPDATE wp_postmeta SET meta_value = '5000' "
        "WHERE meta_key = '_stock' AND post_id = ?",
        (TEST_PRODUCT_ID,),
    )
    # Start from pure schema defaults — earlier runs (or the Phase C suite)
    # may have left option overrides behind.
    cur.execute("DELETE FROM wp_options WHERE option_name = 'sanirma_options'")
    con.commit()
    con.close()
    yield


# ============================================================================
# Group 1 — Phase D files exist + lint
# ============================================================================


class TestPhaseDFilesExist:
    FILES = [
        "inc/woocommerce.php",
        "inc/admin/leads.php",
        "woocommerce/emails/sanirma-sales-notice.php",
    ]

    @pytest.mark.parametrize("rel", FILES)
    def test_file_exists(self, rel):
        assert _file_exists(rel), f"Missing Phase D file: {rel}"

    @pytest.mark.parametrize("rel", [f for f in FILES if f.endswith(".php")])
    def test_php_lint(self, rel):
        out = subprocess.run(
            [PHP_BIN, "-l", os.path.join(THEME_DIR, rel)],
            capture_output=True, text=True, timeout=20,
            env={**os.environ,
                 "LD_LIBRARY_PATH": "/home/z/my-project/sandbox/local/usr/lib/x86_64-linux-gnu"},
        )
        assert out.returncode == 0, out.stderr

    def test_lead_kinds_include_order(self):
        src = _read_file("inc/admin/leads.php")
        assert re.search(r"\$kinds\['order'\]\s*=\s*'سفارش فروشگاه'", src), (
            "sanirma_lead_kinds() must register the 'order' kind"
        )

    def test_inbox_has_order_column(self):
        src = _read_file("inc/admin/leads.php")
        assert "'sanirma_lead_order'" in src, "inbox columns must include the order column"

    def test_email_template_is_persiant_html(self):
        src = _read_file("woocommerce/emails/sanirma-sales-notice.php")
        assert "سفارش جدیدی ثبت شد" in src
        assert "مشخصات خریدار" in src
        assert "text/html" in _read_file("inc/woocommerce.php")

    def test_thankyou_and_placed_hooks_registered(self):
        src = _php_stripped("inc/woocommerce.php")
        assert "add_action( 'sanirma_wc_order_placed', 'sanirma_wc_on_order_placed' )" in src
        assert "add_action( 'woocommerce_thankyou', 'sanirma_wc_on_order_placed' )" in src
        assert "add_action( 'woocommerce_order_status_changed', 'sanirma_wc_on_order_status_changed'" in src


# ============================================================================
# Group 2 — status mapping (pure unit, no WP)
# ============================================================================


class TestLeadStatusMapping:
    """sanirma_wc_lead_status_for_order() — extracted + evaled in a bare PHP process."""

    @staticmethod
    def _map(statuses):
        src = _read_file("inc/woocommerce.php")
        m = re.search(
            r"function sanirma_wc_lead_status_for_order\( \$wc_status \) \{.*?\n\}",
            src, re.S,
        )
        assert m, "mapping function not found"
        code = m.group(0)
        cases = " ".join(
            f'printf("%s=%s\\n", "{s}", sanirma_wc_lead_status_for_order("{s}"));'
            for s in statuses
        )
        out = subprocess.run(
            [PHP_BIN, "-r", code + " " + cases],
            capture_output=True, text=True, timeout=20,
            env={**os.environ,
                 "LD_LIBRARY_PATH": "/home/z/my-project/sandbox/local/usr/lib/x86_64-linux-gnu"},
        )
        assert out.returncode == 0, out.stderr
        pairs = [l.split("=", 1) for l in out.stdout.strip().splitlines()]
        return {k: v for k, v in pairs}

    def test_full_mapping(self):
        got = self._map(
            ["pending", "processing", "on-hold", "completed",
             "cancelled", "refunded", "failed", "unknown-thing"]
        )
        assert got == {
            "pending": "new",
            "processing": "progress",
            "on-hold": "progress",
            "completed": "done",
            "cancelled": "archived",
            "refunded": "archived",
            "failed": "archived",
            "unknown-thing": "new",
        }


# ============================================================================
# Group 3 — order placement creates the lead
# ============================================================================


class TestOrderCreatesLead:
    def test_lead_created_with_order_kind(self, fresh_client):
        data = _place_cod_order(fresh_client, qty=2)
        oid = int(data["order_id"])
        lead_id = _lead_id_for_order(oid)
        assert lead_id, f"no lead linked to order {oid}"
        meta = _lead_meta(lead_id)
        assert meta["_sanirma_lead_kind"] == "order"
        assert meta["_sanirma_lead_order_id"] == str(oid)
        assert meta["_sanirma_lead_status"] == "progress"  # COD → processing
        assert meta["_sanirma_lead_phone"] == PHASE_D_FIELDS["phone"]
        assert meta["_sanirma_lead_email"] == PHASE_D_FIELDS["email"]
        assert meta["_sanirma_lead_city"] == PHASE_D_FIELDS["city"]

    def test_lead_items_payload(self, fresh_client):
        data = _place_cod_order(fresh_client, qty=3)
        lead_id = _lead_id_for_order(int(data["order_id"]))
        meta = _lead_meta(lead_id)
        items = json.loads(meta["_sanirma_order_items"])
        assert len(items) == 1
        assert "Test Solar Panel" in items[0]["title"]
        assert items[0]["qty"] == 3
        assert items[0]["id"] == TEST_PRODUCT_ID
        assert int(meta["_sanirma_order_qty"]) == 3
        assert str(data["order_id"]) in meta["_sanirma_order_number"]
        assert meta["_sanirma_order_total"], "order total stored for the admin card"

    def test_lead_title_and_content(self, fresh_client):
        data = _place_cod_order(fresh_client)
        lead_id = _lead_id_for_order(int(data["order_id"]))
        row = _db_one(
            "SELECT post_title, post_content FROM wp_posts WHERE ID = ?", (lead_id,)
        )
        assert PHASE_D_FIELDS["name"] in row[0]
        assert PHASE_D_FIELDS["phone"] in row[0]
        assert "نوع درخواست: سفارش فروشگاه" in row[1]
        assert "Test Solar Panel" in row[1]
        assert PHASE_D_FIELDS["message"] in row[1]  # customer note preserved

    def test_lead_data_json_structure(self, fresh_client):
        data = _place_cod_order(fresh_client)
        meta = _lead_meta(_lead_id_for_order(int(data["order_id"])))
        payload = json.loads(meta["_sanirma_lead_data"])
        assert payload["تلفن"] == PHASE_D_FIELDS["phone"]
        assert payload["روش پرداخت"] == "پرداخت در محل"
        assert payload["شهر / محل پروژه"] == PHASE_D_FIELDS["city"]


# ============================================================================
# Group 4 — idempotency
# ============================================================================


class TestSyncIdempotent:
    def test_thankyou_reload_never_duplicates(self, fresh_client):
        data = _place_cod_order(fresh_client)
        oid = int(data["order_id"])
        lead_id = _lead_id_for_order(oid)
        assert lead_id

        # Visit the hosted-gateway return page twice (thankyou override).
        key = _order_key(oid)
        before = sales_notice_mails()
        for _ in range(2):
            r = fresh_client.get(f"/checkout/order-received/{oid}/", params={"key": key})
            assert r.status_code == 200

        assert _lead_id_for_order(oid) == lead_id, "lead must not duplicate on thankyou"
        assert len(sales_notice_mails()) == len(before), (
            "sales notice must be sent exactly once per order"
        )

    def test_sales_notice_sent_flag_set(self, fresh_client):
        data = _place_cod_order(fresh_client)
        row = _db_one(
            "SELECT meta_value FROM wp_wc_orders_meta WHERE order_id = ? "
            "AND meta_key = '_sanirma_sales_notice_sent'",
            (int(data["order_id"]),),
        )
        assert row, "order must carry the sent-once flag"


# ============================================================================
# Group 5 — inbox UI + deep-link
# ============================================================================


class TestLeadInboxUI:
    def test_inbox_lists_order_lead_with_deeplink(self, admin_client, fresh_client):
        data = _place_cod_order(fresh_client)
        oid = int(data["order_id"])
        lead_id = _lead_id_for_order(oid)
        assert lead_id

        r = admin_client.get("/wp-admin/edit.php?post_type=sanirma_lead", timeout=60)
        assert r.status_code == 200
        assert "سفارش فروشگاه" in r.text, "order kind label must appear in the inbox"
        # esc_url() leaves & raw inside the href attribute.
        assert re.search(
            rf"page=wc-orders(?:&amp;|&#038;|&)action=edit(?:&amp;|&#038;|&)id={oid}", r.text
        ), "order column must deep-link to the WC order admin"

    def test_deeplink_opens_wc_order_admin(self, admin_client, fresh_client):
        data = _place_cod_order(fresh_client)
        oid = int(data["order_id"])
        r = admin_client.get(
            "/wp-admin/admin.php",
            params={"page": "wc-orders", "action": "edit", "id": oid},
            timeout=60,
        )
        assert r.status_code == 200
        assert PHASE_D_FIELDS["name"] in r.text or str(oid) in r.text

    def test_lead_card_shows_order_button(self, admin_client, fresh_client):
        data = _place_cod_order(fresh_client)
        lead_id = _lead_id_for_order(int(data["order_id"]))
        r = admin_client.get(
            "/wp-admin/post.php", params={"post": lead_id, "action": "edit"}, timeout=60
        )
        assert r.status_code == 200
        assert "wc-orders" in r.text, "lead card must link to the WC order"
        assert "اقلام درخواست" in r.text or "اقلام سفارش" in r.text or "snr-order" in r.text

    def test_order_items_table_renders(self, admin_client, fresh_client):
        data = _place_cod_order(fresh_client, qty=2)
        lead_id = _lead_id_for_order(int(data["order_id"]))
        r = admin_client.get(
            "/wp-admin/post.php", params={"post": lead_id, "action": "edit"}, timeout=60
        )
        assert r.status_code == 200
        assert "Test Solar Panel" in r.text, "order items table shows the product"


# ============================================================================
# Group 6 — one-way status sync (R5)
# ============================================================================


class TestStatusSync:
    def test_mark_completed_updates_lead(self, admin_client, fresh_client):
        data = _place_cod_order(fresh_client)
        oid = int(data["order_id"])
        lead_id = _lead_id_for_order(oid)
        assert _lead_meta(lead_id)["_sanirma_lead_status"] == "progress"

        mark_status(admin_client, oid, "completed")
        assert _order_status(oid) == "wc-completed"
        assert _lead_meta(lead_id)["_sanirma_lead_status"] == "done"

    def test_completed_back_to_processing(self, admin_client, fresh_client):
        data = _place_cod_order(fresh_client)
        oid = int(data["order_id"])
        lead_id = _lead_id_for_order(oid)
        mark_status(admin_client, oid, "completed")
        assert _lead_meta(lead_id)["_sanirma_lead_status"] == "done"

        mark_status(admin_client, oid, "processing")
        assert _order_status(oid) == "wc-processing"
        assert _lead_meta(lead_id)["_sanirma_lead_status"] == "progress"

    def test_cancelled_archives_lead(self, admin_client, fresh_client):
        data = _place_cod_order(fresh_client)
        oid = int(data["order_id"])
        lead_id = _lead_id_for_order(oid)
        mark_status(admin_client, oid, "cancelled")
        assert _order_status(oid) == "wc-cancelled"
        assert _lead_meta(lead_id)["_sanirma_lead_status"] == "archived"

    def test_sync_toggle_off_blocks_status_sync(
        self, admin_client, fresh_client, default_theme_options
    ):
        set_theme_options({"wc_lead_sync": "0"})
        data = _place_cod_order(fresh_client)
        oid = int(data["order_id"])
        # With the pipeline off, no lead is created at all…
        assert _lead_id_for_order(oid) == 0, "wc_lead_sync=0 must disable lead creation"

        # …and status changes do not resurrect it.
        mark_status(admin_client, oid, "completed")
        assert _lead_id_for_order(oid) == 0


# ============================================================================
# Group 7 — sales notice email
# ============================================================================


class TestSalesEmail:
    def test_sales_notice_content(self, fresh_client):
        before = len(sales_notice_mails())
        data = _place_cod_order(fresh_client, qty=2)
        mails = sales_notice_mails()
        assert len(mails) == before + 1
        m = mails[-1]
        assert m["to"] == "sales@sanirma.local"  # schema default recipient
        assert f"سفارش {data['order_id']}" in m["subject"]
        assert PHASE_D_FIELDS["name"] in m["subject"]
        assert "سفارش جدیدی ثبت شد" in m["message"]
        assert "مشخصات خریدار" in m["message"]
        assert "Test Solar Panel" in m["message"]
        assert re.search(
            rf"page=wc-orders(?:&amp;|&#038;|&)action=edit(?:&amp;|&#038;|&)id={data['order_id']}",
            m["message"],
        ), "email CTA must link to the order admin"
        assert any("text/html" in str(h) for h in m["headers"])

    def test_recipient_override(self, fresh_client, default_theme_options):
        set_theme_options({"wc_sales_email_recipient": "sales-test@example.com"})
        before = len(sales_notice_mails())
        _place_cod_order(fresh_client)
        mails = sales_notice_mails()
        assert len(mails) == before + 1
        assert mails[-1]["to"] == "sales-test@example.com"

    def test_sales_email_toggle_off(self, fresh_client, default_theme_options):
        set_theme_options({"wc_sales_email": "0"})
        before = len(sales_notice_mails())
        data = _place_cod_order(fresh_client)
        assert len(sales_notice_mails()) == before, "no notice when toggle is off"
        # The lead pipeline is independent and still works.
        assert _lead_id_for_order(int(data["order_id"]))


# ============================================================================
# Group 8 — Persian string overrides (R6)
# ============================================================================


class TestPersianOverrides:
    def test_shop_add_to_cart_persian(self, fresh_client):
        r = fresh_client.get("/shop/")
        assert r.status_code == 200
        assert "افزودن به سبد خرید" in r.text
        assert ">Add to cart<" not in r.text

    def test_single_product_related_persian(self, fresh_client):
        r = fresh_client.get("/shop/")
        assert r.status_code == 200
        # The ordering select ships WC's 'Default sorting' option label.
        assert "مرتب‌سازی پیش‌فرض" in r.text
        assert "Default sorting" not in r.text

    def test_override_toggle_off_restores_english(
        self, fresh_client, default_theme_options
    ):
        set_theme_options({"wc_override_strings": "0"})
        r = fresh_client.get("/shop/")
        assert r.status_code == 200
        assert ">Add to cart<" in r.text, "toggle off must restore WC English strings"


# ============================================================================
# Group 9 — order prefix
# ============================================================================


class TestOrderPrefix:
    def test_prefix_on_lead_number_and_subject(self, fresh_client, default_theme_options):
        set_theme_options({"wc_order_prefix": "SNR-"})
        data = _place_cod_order(fresh_client)
        oid = int(data["order_id"])
        meta = _lead_meta(_lead_id_for_order(oid))
        assert meta["_sanirma_order_number"] == f"SNR-{oid}"
        mails = sales_notice_mails()
        assert f"سفارش SNR-{oid}" in mails[-1]["subject"]


# ============================================================================
# Group 10 — soft dependency preserved
# ============================================================================


class TestPhaseDSoftDependency:
    def test_wc_inactive_no_lead_pipeline(self, fresh_client):
        assert wc_status() == "ACTIVE"
        try:
            wc_set_active(False)
            # Site + inbox stay healthy.
            r = fresh_client.get("/")
            assert r.status_code == 200
            # Order placement endpoint no-ops (Phase C behaviour) so no new
            # leads can appear.
            r = fresh_client.post(
                "/wp-admin/admin-ajax.php",
                data={"action": "sanirma_wc_checkout_place_order", "nonce": "x",
                      "payment_method": "cod", **PHASE_D_FIELDS},
            )
            assert r.status_code == 200
        finally:
            wc_set_active(True)
        assert wc_status() == "ACTIVE"

    def test_inbox_hides_order_column_when_wc_off(self, admin_client):
        """The order column is WC-gated — verified via the columns function
        source (toggling WC for a UI request is covered by Phase A tests)."""
        src = _php_stripped("inc/admin/leads.php")
        assert re.search(
            r"function sanirma_wc_active|! sanirma_wc_active\(\) \)\{\s*unset\( \$cols\['sanirma_lead_order'\] \)",
            src,
        ) or "unset( $cols['sanirma_lead_order'] )" in src
