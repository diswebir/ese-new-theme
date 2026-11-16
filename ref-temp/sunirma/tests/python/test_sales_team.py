"""
Sales team feature tests — Phase H2 (v6.1.0).

Covers the «پرسنل فروش» section on the contact page:
  - schema + admin panel rendering (repeater, min/max guards)
  - save flow via dashboard POST (3..10 people, toggle, empty team)
  - front-end rendering (cards, tel: conversion, messengers, extension)
  - XSS safety of all fields
  - demo import seeding (3 people + avatar attachment ids)
  - option-cache flush regression (long-running import reads fresh values)

Requires the sandbox site at SANIRMA_TEST_URL (default 127.0.0.1:8080).
"""
import re
import subprocess

import pytest
import httpx
from bs4 import BeautifulSoup

from conftest import BASE_URL, ADMIN_USER, ADMIN_PASS, fetch_html, parse

DASH = "/wp-admin/admin.php"
PHP_BIN = "/home/z/my-project/sandbox/local/php/bin/php"
RUN_PHP = "/home/z/my-project/scripts/run-php.sh"
ENV = {
    "LD_LIBRARY_PATH": "/home/z/my-project/sandbox/local/usr/lib/x86_64-linux-gnu:/home/z/my-project/sandbox/local/usr/lib",
}


# ---------------------------------------------------------------------------
# helpers
# ---------------------------------------------------------------------------

def php(code: str) -> str:
    """Run a PHP snippet against the sandbox WP in its own process."""
    out = subprocess.run(
        [RUN_PHP, "-r", code],
        capture_output=True, text=True, timeout=120,
    )
    return out.stdout.strip()


def _login(client: httpx.Client) -> None:
    r = client.get("/wp-login.php")
    soup = BeautifulSoup(r.text, "html.parser")
    form = soup.find("form", {"name": "loginform"})
    inputs = {i.get("name", ""): i.get("value", "") for i in form.find_all("input")}
    inputs["log"] = ADMIN_USER
    inputs["pwd"] = ADMIN_PASS
    inputs.pop("wp-submit", None)
    client.post("/wp-login.php", data=inputs, headers={"Referer": f"{BASE_URL}/wp-login.php"})


@pytest.fixture(scope="module")
def admin():
    transport = httpx.HTTPTransport(retries=2)
    with httpx.Client(base_url=BASE_URL, transport=transport,
                      follow_redirects=True, timeout=60.0) as client:
        _login(client)
        yield client


def _nonce(html: str) -> str:
    m = re.search(r'name="sanirma_nonce"\s+value="([^"]+)"', html)
    assert m, "sanirma_nonce not found on the contact tab"
    return m.group(1)


def _save_team(admin: httpx.Client, rows, on=1) -> str:
    """POST the contact tab with the given sales_team rows."""
    h = fetch_html(admin, f"{DASH}?page=sanirma&tab=contact")
    data = {
        "sanirma_nonce": _nonce(h),
        "sanirma_repeaters[]": ["sales_team"],
        "sanirma[sales_team_on]": "1" if on else "0",
        "sanirma[sales_team_eyebrow]": "تیم فروش",
        "sanirma[sales_team_title]": "با کدام کارشناس صحبت کنیم؟",
        "sanirma[sales_team_desc]": "توضیح تست",
    }
    for i, row in enumerate(rows):
        for k, v in row.items():
            data[f"sanirma[sales_team][{i}][{k}]"] = v
    r = admin.post(f"{DASH}?page=sanirma&tab=contact", data=data)
    assert r.status_code == 200
    return r.text


def _person(name, role="", phone="", ext="", wa="", tg="", ei="", em="", photo=""):
    return {"name": name, "role": role, "phone": phone, "extension": ext,
            "whatsapp": wa, "telegram": tg, "eitaa": ei, "email": em, "photo": photo}


def _reset_options():
    php('require "/home/z/my-project/sandbox/wp/wp-load.php";'
        ' delete_option("sanirma_options"); echo "reset";')


# ---------------------------------------------------------------------------
# schema + admin panel
# ---------------------------------------------------------------------------

class TestAdminPanel:
    def test_schema_registers_sales_team_fields(self):
        out = php(
            'require "/home/z/my-project/sandbox/wp/wp-load.php";'
            '$f = sanirma_get_field("sales_team");'
            'echo $f["type"] . "|" . $f["min_rows"] . "|" . $f["max_rows"] . "|"'
            ' . implode(",", array_keys($f["fields"]));'
        )
        assert out.startswith("repeater|3|10|"), out
        for sub in ("photo", "name", "role", "phone", "extension",
                    "whatsapp", "telegram", "eitaa", "email"):
            assert sub in out

    def test_contact_tab_renders_panel_and_rows(self, admin):
        h = fetch_html(admin, f"{DASH}?page=sanirma&tab=contact")
        assert "پرسنل فروش" in h
        assert 'data-key="sales_team"' in h
        assert 'data-min="3"' in h
        assert 'data-max="10"' in h
        for sub in ("photo", "name", "role", "phone", "extension",
                    "whatsapp", "telegram", "eitaa", "email"):
            assert f"sanirma[sales_team][0][{sub}]" in h
        # default team present
        for name in ("امیر رضایی", "سارا محمدی", "حسین کریمی"):
            assert name in h

    def test_admin_js_and_localization_carry_limits(self, admin):
        h = fetch_html(admin, f"{DASH}?page=sanirma&tab=contact")
        assert "maxRows" in h  # localized i18n for the JS guard
        r = admin.get("/wp-content/themes/sanirma/assets/js/admin.js")
        assert r.status_code == 200
        assert 'data-max' in r.text and 'data-min' in r.text


# ---------------------------------------------------------------------------
# front-end rendering
# ---------------------------------------------------------------------------

class TestFrontend:
    def setup_method(self):
        _reset_options()

    def teardown_method(self):
        _reset_options()

    def test_default_team_renders_three_cards(self, client):
        h = fetch_html(client, "/contact/")
        assert h.count("sanirma-sales-card") == 3
        for name in ("امیر رضایی", "سارا محمدی", "حسین کریمی"):
            assert name in h

    def test_section_is_first_after_hero(self, client):
        h = fetch_html(client, "/contact/")
        i_hero = h.find("</header>")
        i_sales = h.find('id="sales-team"')
        i_channels = h.find("تماس تلفنی")
        assert 0 < i_hero < i_sales
        assert i_channels == -1 or i_sales < i_channels

    def test_tel_conversion_variants(self, client):
        h = fetch_html(client, "/contact/")
        assert 'href="tel:+989123456789"' in h   # Persian digits mobile
        assert 'href="tel:+989123456790"' in h
        assert 'href="tel:+989123456791"' in h

    def test_extension_and_messengers_rendered(self, client):
        h = fetch_html(client, "/contact/")
        assert "داخلی" in h
        assert 'href="https://wa.me/989123456789"' in h
        assert 'href="mailto:amir@sunirma.ir"' in h

    def test_avatar_fallback_when_no_photo(self, client):
        h = fetch_html(client, "/contact/")
        assert h.count("data:image/svg+xml") >= 3  # initials avatar

    def test_tel_href_helper_variants(self):
        out = php(
            'require "/home/z/my-project/sandbox/wp/wp-load.php";'
            'echo sanirma_tel_href("۰۹۱۲ ۳۴۵ ۶۷۸۹") . "\\n";'
            'echo sanirma_tel_href("09123456789") . "\\n";'
            'echo sanirma_tel_href("+982134567890") . "\\n";'
            'echo sanirma_tel_href("02134567891") . "\\n";'
            'echo sanirma_tel_href("tel:+98123") . "\\n";'
            'echo sanirma_tel_href("http://x/y") . "\\n";'
            'echo (sanirma_tel_href("") === "") ? "EMPTY" : "NOTEMPTY";'
        )
        lines = out.splitlines()
        assert lines[0] == "tel:+989123456789"
        assert lines[1] == "tel:+989123456789"
        assert lines[2] == "tel:+982134567890"
        assert lines[3] == "tel:+982134567891"
        assert lines[4] == "tel:+98123"
        assert lines[5] == "http://x/y"
        assert lines[6] == "EMPTY"

    def test_sales_team_rows_normalisation(self):
        out = php(
            'require "/home/z/my-project/sandbox/wp/wp-load.php";'
            '$r = sanirma_sales_team_rows();'
            'echo count($r) . "|" . $r[0]["name"];'
        )
        assert out == "3|امیر رضایی"


# ---------------------------------------------------------------------------
# save flow via dashboard
# ---------------------------------------------------------------------------

class TestSaveFlow:
    def setup_method(self):
        _reset_options()

    def teardown_method(self):
        _reset_options()

    def test_add_up_to_ten_people(self, admin, client):
        team = [_person(f"کارشناس {i}", "سمت", f"۰۹۱۲۰۰۰۰۰{i:02d}") for i in range(1, 11)]
        _save_team(admin, team)
        assert fetch_html(client, "/contact/").count("sanirma-sales-card") == 10

    def test_back_to_three_and_toggle_off(self, admin, client):
        _save_team(admin, [_person(f"ن{i}", "سمت", "۰۹۱۲۳۴۵۶۷۸۹") for i in (1, 2, 3)])
        h = fetch_html(client, "/contact/")
        assert h.count("sanirma-sales-card") == 3
        _save_team(admin, [_person(f"ن{i}", "سمت", "۰۹۱۲۳۴۵۶۷۸۹") for i in (1, 2, 3)], on=0)
        h = fetch_html(client, "/contact/")
        assert h.count("sanirma-sales-card") == 0
        assert 'id="sales-team"' not in h

    def test_empty_team_renders_nothing(self, admin, client):
        _save_team(admin, [])
        h = fetch_html(client, "/contact/")
        assert h.count("sanirma-sales-card") == 0
        assert 'id="sales-team"' not in h

    def test_row_without_name_is_dropped(self, admin, client):
        _save_team(admin, [
            _person("", "بدون نام", "۰۹۱۲۳۴۵۶۷۸۹"),
            _person("معتبر", "سمت", "۰۹۱۲۳۴۵۶۷۸۸"),
            _person("معتبر دو", "سمت", "۰۹۱۲۳۴۵۶۷۸۷"),
        ])
        assert fetch_html(client, "/contact/").count("sanirma-sales-card") == 2

    def test_xss_fields_are_sanitised(self, admin, client):
        _save_team(admin, [
            _person('<script>alert(1)</script>', "<b>x</b>", "۰۹۱۲۳۴۵۶۷۸۹",
                    wa='javascript:alert(2)'),
            _person("عادی", "سمت", "۰۹۱۲۳۴۵۶۷۸۸"),
            _person("عادی دو", "سمت", "۰۹۱۲۳۴۵۶۷۸۷"),
        ])
        h = fetch_html(client, "/contact/")
        assert "<script>alert(1)</script>" not in h
        assert "javascript:alert" not in h

    def test_persian_phone_becomes_plus98_link(self, admin, client):
        _save_team(admin, [
            _person("یک", "سمت", "۰۹۱۲ ۱۲۳ ۴۵ ۶۷"),
            _person("دو", "سمت", "09121234567"),
            _person("سه", "سمت", "+989121234568"),
        ])
        h = fetch_html(client, "/contact/")
        assert 'href="tel:+989121234567"' in h
        assert 'href="tel:+989121234568"' in h


# ---------------------------------------------------------------------------
# demo import
# ---------------------------------------------------------------------------

def _restore_test_product() -> None:
    """Recreate the shared sandbox fixture product after a hard wipe.

    test_seo_schema / test_smoke / test_wc_* expect /product/test-solar-panel-550w/
    to exist; the destructive reset-import test removes it, so we put it back.
    """
    php(
        'require "/home/z/my-project/sandbox/wp/wp-load.php";'
        'if ( ! get_page_by_path( "test-solar-panel-550w", OBJECT, "product" ) ) {'
        '  $pid = wp_insert_post( array( '
        '    "post_type" => "product", '
        '    "post_title" => "پنل خورشیدی تست ۵۵۰ وات", '
        '    "post_name" => "test-solar-panel-550w", '
        '    "post_status" => "publish", '
        '    "post_excerpt" => "پنل خورشیدی مونوکریستال ۵۵۰ وات با گارانتی ۲۵ ساله برای تست خودکار قالب سانیرما.", '
        '  ) );'
        '  if ( $pid && function_exists( "wc_get_product" ) ) {'
        '    wp_set_object_terms( $pid, "simple", "product_type" );'
        '    $p = wc_get_product( $pid );'
        '    if ( $p ) { $p->set_regular_price( "100000" ); $p->set_sku( "TEST-550W" ); $p->save(); }'
        '  } '
        '  echo "restored:" . $pid;'
        '} else { echo "present"; }'
    )


class TestDemoImport:
    def test_import_seeds_sales_team_with_avatars(self):
        out = php(
            'require "/home/z/my-project/sandbox/wp/wp-load.php";'
            'delete_option("sanirma_options");'
            'sanirma_import_demo_content(true, true);'
            '$t = sanirma_rows("sales_team");'
            '$photos = 0; foreach ($t as $p) { if (is_numeric($p["photo"])) { $photos++; } }'
            'echo count($t) . "|" . $photos . "|" . (int) sanirma_opt("sales_team_on");'
        )
        count, photos, on = out.split("|")
        assert int(count) == 3
        assert int(photos) == 3, "avatars should be sideloaded as attachment ids"
        assert int(on) == 1
        _restore_test_product()

    def test_contact_page_after_import(self, client):
        h = fetch_html(client, "/contact/")
        assert h.count("sanirma-sales-card") == 3
        assert "/wp-content/uploads/" in h  # avatar images from media library
        assert 'href="tel:+989123456789"' in h

    def test_import_uses_only_local_images(self):
        """The JSON must not reference any remote URL — all bundled."""
        out = php(
            'require "/home/z/my-project/sandbox/wp/wp-load.php";'
            '$d = sanirma_demo_data();'
            '$remote = 0;'
            'foreach ($d["images"] as $u) { if (0 === strpos($u, "http")) { $remote++; } }'
            'echo $remote . "|" . count($d["images"]) . "|" . count($d["salesTeam"]);'
        )
        remote, total, team = out.split("|")
        assert int(remote) == 0, "no remote image refs allowed"
        assert int(total) >= 30
        assert int(team) == 3

    def test_options_cache_flush_after_update(self):
        """Long-running imports must read fresh option values (cache flush)."""
        out = php(
            'require "/home/z/my-project/sandbox/wp/wp-load.php";'
            'delete_option("sanirma_options");'
            '$first = sanirma_opt("contact_phone");'
            'sanirma_update_options(array("contact_phone" => "NEWVAL"));'
            '$second = sanirma_opt("contact_phone");'
            'echo ($second === "NEWVAL") ? "FRESH" : "STALE";'
        )
        assert out == "FRESH"
