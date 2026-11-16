"""
test_forms_ajx.py — form-submission & AJAX hardening pins (v6.1.3).

Reported: every fully-filled form answered "ارسال انجام نشد" (contact
consultation form, and by extension checkout). Root causes:
  (a) honeypot input named `website` — an autofill heuristic magnet — got
      silently filled by browsers/password managers, and the server rejected
      every such submission as spam (exact reported message comes from the
      honeypot branch / JS fallback);
  (b) any stray PHP output (host display_errors notices) before
      wp_send_json_* corrupts the payload -> JSON.parse throws -> catch()
      shows the generic form_error string.

Fixes pinned here: autofill-proof honeypot (snr_hp + readonly + .sanirma-hp
marker class), buffer-clean send wrappers on every frontend AJAX endpoint,
class-based JS skips, and a console diagnostic in the catch.
"""
import os
import re

THEME_DIR = os.environ.get("SANIRMA_THEME_DIR") or os.path.abspath(
    os.path.join(os.path.dirname(os.path.abspath(__file__)), "..", ".."))


def _read(rel):
    with open(os.path.join(THEME_DIR, rel), encoding="utf-8", newline="") as f:
        return f.read()


RENDERERS = ["inc/forms.php", "inc/form-builder.php", "templates/template-cart.php"]


class TestHoneypotHardening:
    def test_all_renderers_use_snr_hp(self):
        for rel in RENDERERS:
            t = _read(rel)
            assert 'name="snr_hp"' in t, rel + " must render the new honeypot"
            assert "readonly" in t and "sanirma-hp" in t, rel + " must keep it autofill-proof"
            assert 'name="website"' not in t, rel + " must NOT render the autofill-magnet name anymore"

    def test_forms_server_reads_new_field_and_suppresses_both(self):
        t = _read("inc/forms.php")
        assert re.search(r"\$honey\s*=\s*isset\( \$_POST\['snr_hp'\]", t), "server must check snr_hp"
        m = re.search(r"\$known\s*=\s*array\(([^)]*)\)", t, re.DOTALL)
        assert m and "'snr_hp'" in m.group(1) and "'website'" in m.group(1), \
            "both names must stay out of the extra-lines bucket"

    def test_wc_place_order_honeypot_field(self):
        t = _read("inc/wc-checkout-ajax.php")
        assert "empty( $_POST['snr_hp'] )" in t, "checkout honeypot must follow the rename"
        assert "empty( $_POST['website'] )" not in t

    def test_js_skips_by_marker_class(self):
        theme = _read("assets/js/theme.js")
        woo = _read("assets/js/woo-cart.js")
        assert theme.count("contains('sanirma-hp')") == 1
        assert woo.count("contains('sanirma-hp')") == 2


class TestAjaxJsonIntegrity:
    def test_helpers_defined(self):
        t = _read("inc/template-helpers.php")
        for fn in ["sanirma_ajax_capture_output", "sanirma_ajax_discard_output",
                   "sanirma_send_json_success", "sanirma_send_json_error"]:
            assert re.search(r"function " + fn + r"\s*\(", t), fn + " missing"
        assert "ob_end_clean" in t and "ob_start" in t

    def test_no_raw_send_json_on_frontend_paths(self):
        for rel in ["inc/forms.php", "inc/wc-checkout-ajax.php"]:
            t = _read(rel)
            # these files define no wrappers; any occurrence is a call site that skipped them
            assert "wp_send_json_" not in t, f"{rel} must only send via the buffer-clean wrappers"

    def test_every_endpoint_captures_output(self):
        t = _read("inc/forms.php")
        assert re.search(r"function sanirma_handle_form\(\) \{\r?\n\s+sanirma_ajax_capture_output\(\);", t), \
            "form handler must open its buffer first"
        w = _read("inc/wc-checkout-ajax.php")
        for fn in ["sanirma_wc_ajax_cart_get", "sanirma_wc_ajax_cart_update", "sanirma_wc_ajax_cart_remove",
                   "sanirma_wc_ajax_cart_clear", "sanirma_wc_ajax_save_step", "sanirma_wc_ajax_place_order"]:
            assert re.search(r"function " + fn + r"\(\) \{\r?\n\s+sanirma_ajax_capture_output\(\);", w), \
                fn + " must capture before the guard"

    def test_catch_has_console_diagnostic(self):
        t = _read("assets/js/theme.js")
        assert "console.warn('[sanirma] submit failed:', err)" in t, \
            "the generic error UX must leave an admin-diagnosable trace"


class TestAssetsCompile:
    """node --check must pass on every shipped JS file.

    Regression gate for the v6.1.3 incident: a line-based `.catch(function () {`
    edit produced `.catch(function ()(err) {` — a SyntaxError that silently killed
    ALL of theme.js (reveal animations, lazy-load, menu) while the PHP side kept
    working. Source-grepping cannot catch that; a compile check can.
    """

    def test_all_theme_js_files_parse(self):
        import shutil
        import subprocess
        node = shutil.which("node")
        if not node:
            import pytest
            pytest.skip("node not available in this sandbox")
        js_dir = os.path.join(THEME_DIR, "assets", "js")
        files = sorted(f for f in os.listdir(js_dir) if f.endswith(".js"))
        assert files, "no js files found"
        broken = []
        for f in files:
            r = subprocess.run([node, "--check", os.path.join(js_dir, f)],
                               capture_output=True, text=True)
            if r.returncode != 0:
                broken.append(f + ": " + (r.stderr or "").split("\n")[0][:140])
        assert not broken, "JS syntax error — theme.js would die at load: " + " | ".join(broken)

class TestAjaxEndpointHardening:
    """v6.1.5 — host failure classes: cross-scheme AJAX URL, pre-response wp_mail."""

    def test_ajax_url_is_same_origin_relative(self):
        s = _read("inc/enqueue.php")
        assert "set_url_scheme( admin_url( 'admin-ajax.php' ), 'relative' )" in s
        assert "'ajax'        => admin_url( 'admin-ajax.php' ),\n" not in s

    def test_lead_form_answers_before_mailing(self):
        s = _read("inc/forms.php")
        assert "sanirma_send_json_success_after_response(" in s
        m = re.search(
            r"sanirma_send_json_success_after_response\(\s*\$payload,\s*function \(\) use \( \$to, \$name, \$body \) \{\s*wp_mail\(",
            s,
        )
        assert m is not None, "wp_mail must run only inside the deferred closure"
        assert s.count("sanirma_send_json_success(") == 1

    def test_deferred_helper_finishes_response_first(self):
        s = _read("inc/template-helpers.php")
        assert "function sanirma_send_json_success_after_response(" in s
        for token in ("fastcgi_finish_request", "litespeed_finish_request", "ob_end_flush", "Throwable"):
            assert token in s
        assert s.index("echo wp_json_encode(") < s.index("call_user_func( $after )")

    def test_frontend_parses_json_defensively(self):
        t = _read("assets/js/theme.js")
        assert "return JSON.parse(text);" in t
        assert "admin-ajax HTTP " in t
        w = _read("assets/js/woo-cart.js")
        assert "function parseAjax(r) {" in w
        assert w.count(".then(parseAjax)") == 3
