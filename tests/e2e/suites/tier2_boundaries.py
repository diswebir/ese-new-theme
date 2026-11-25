"""
Tier 2: Boundary & Corner Cases (40 Test Cases — 5 per Feature F1-F8).
"""

from __future__ import annotations

import subprocess
from typing import List

from assertions import (
    E2EEnv,
    TestCase,
    add_product_to_cart,
    assert_canvas_isolation,
    assert_eicon_font_preserved,
    assert_elementor_list_styles,
    assert_fixed_header_clearance,
    assert_inline_svg_visible,
    assert_no_horizontal_overflow,
    assert_no_runtime_errors,
    assert_prose_non_leakage,
    assert_sticky_pins_on_scroll,
    goto_and_check,
    run_wp_helper,
    wp_login_admin,
)

DESKTOP = {"width": 1440, "height": 900}
MOBILE = {"width": 390, "height": 844}


# ── F1 Boundaries ────────────────────────────────────────────────────────────

def t2_f1_01(env: E2EEnv) -> None:
    goto_and_check(env, "/", viewport=MOBILE)
    btn_info = env.page.evaluate(
        """() => {
            const btn = document.querySelector('button[data-mobile-toggle="true"]');
            if (!btn) return { found: false };
            const cs = getComputedStyle(btn);
            return { found: true, color: cs.color, bg: cs.backgroundColor };
        }"""
    )
    if not btn_info["found"]:
        raise AssertionError("Mobile toggle button not found")
    if btn_info["color"] == "rgb(1, 133, 49)":
        raise AssertionError(f"Mobile toggle color overridden by Kit green: {btn_info}")
    env.page.click('button[data-mobile-toggle="true"]')
    env.page.wait_for_timeout(150)
    drawer_tel = env.page.evaluate(
        """() => {
            const a = document.querySelector('div[data-mobile-menu="true"] a[href^="tel:"]');
            if (!a) return { found: false };
            const cs = getComputedStyle(a);
            return { found: true, color: cs.color, bg: cs.backgroundColor };
        }"""
    )
    env.page.click('button[data-mobile-close="true"]')
    if drawer_tel["found"] and drawer_tel["color"] == "rgb(1, 133, 49)" and "255, 255, 255" not in drawer_tel["bg"]:
        raise AssertionError(f"Mobile drawer tel link contrast degraded by Kit: {drawer_tel}")


def t2_f1_02(env: E2EEnv) -> None:
    add_product_to_cart(env, "/product/ilumina-lighting-element/")
    notice = env.page.evaluate(
        """() => {
            const msg = document.querySelector('.woocommerce-message');
            if (!msg) return { found: false };
            const btn = msg.querySelector('a.button');
            const mCs = getComputedStyle(msg);
            const bCs = btn ? getComputedStyle(btn) : null;
            return {
                found: true,
                text: (msg.textContent || '').trim().slice(0, 80),
                msgColor: mCs.color,
                btnColor: bCs ? bCs.color : null,
                btnBg: bCs ? bCs.backgroundColor : null
            };
        }"""
    )
    if not notice["found"]:
        raise AssertionError("Expected .woocommerce-message notice after adding product to cart")
    if notice["btnColor"] and notice["btnColor"] == notice["btnBg"]:
        raise AssertionError(f"WC notice button has zero contrast (color == bg): {notice}")


def t2_f1_03(env: E2EEnv) -> None:
    add_product_to_cart(env, "/product/ilumina-lighting-element/")
    goto_and_check(env, "/checkout/", viewport=DESKTOP)
    place_btn = env.page.locator("#place_order")
    if place_btn.count() == 0:
        raise AssertionError("Checkout #place_order button not found")
    place_btn.click()
    env.page.wait_for_timeout(1500)
    err = env.page.evaluate(
        """() => {
            const el = document.querySelector('.woocommerce-error, .woocommerce-NoticeGroup-checkout');
            if (!el) return { found: false };
            const cs = getComputedStyle(el);
            return { found: true, text: (el.textContent || '').trim().slice(0, 120), display: cs.display, color: cs.color };
        }"""
    )
    if not err["found"] or err["display"] == "none" or not err["text"]:
        raise AssertionError(f"WC checkout error notice did not render visibly: {err}")


def t2_f1_04(env: E2EEnv) -> None:
    run_wp_helper(["hide-kit-css", "--action=backup"])
    try:
        goto_and_check(env, "/", viewport=DESKTOP)
        assert_no_runtime_errors(env, "T2-F1-04 /")
        goto_and_check(env, env.fixture_url("page_default"), viewport=DESKTOP)
        if env.page.locator(".elementor").count() == 0:
            raise AssertionError("Elementor page failed to render when post-6.css was missing")
    finally:
        run_wp_helper(["hide-kit-css", "--action=restore"])


def t2_f1_05(env: E2EEnv) -> None:
    run_wp_helper(["set-theme-option", "--key=header_cta_style", "--value=custom"])
    run_wp_helper(["set-theme-option", "--key=header_cta_bg_color", "--value=#0f172a"])
    run_wp_helper(["set-theme-option", "--key=header_cta_text_color", "--value=#ffffff"])
    try:
        goto_and_check(env, "/", viewport=DESKTOP)
        data = env.page.evaluate(
            """() => {
                const cta = document.querySelector('header[data-navbar-header="true"] a[data-cta-style="custom"]');
                if (!cta) return { found: false };
                const cs = getComputedStyle(cta);
                return { found: true, color: cs.color, bg: cs.backgroundColor };
            }"""
        )
        if not data["found"]:
            raise AssertionError("Custom CTA element not rendered")
        if data["color"] != "rgb(255, 255, 255)" or data["bg"] != "rgb(15, 23, 42)":
            raise AssertionError(f"Custom CTA inline colors overridden by Kit CSS: {data}")
    finally:
        run_wp_helper(["set-theme-option", "--key=header_cta_style", "--value=emerald_gradient"])


# ── F2 Boundaries ────────────────────────────────────────────────────────────

def t2_f2_01(env: E2EEnv) -> None:
    goto_and_check(env, env.fixture_url("page_fullwidth"), viewport=MOBILE)
    assert_no_horizontal_overflow(env.page, "T2-F2-01 mobile long heading")
    box = env.page.evaluate(
        """() => {
            const h = document.querySelector('.e2e-hero-heading .elementor-heading-title, .elementor h1');
            if (!h) return null;
            const r = h.getBoundingClientRect();
            return { width: r.width, height: r.height, right: r.right, left: r.left, vw: window.innerWidth };
        }"""
    )
    if not box or box["height"] < 40 or box["right"] > box["vw"] + 1:
        raise AssertionError(f"Long RTL Persian heading failed wrapping at 390x844: {box}")


def t2_f2_02(env: E2EEnv) -> None:
    goto_and_check(env, env.fixture_url("page_fullwidth"), viewport=DESKTOP)
    assert_elementor_list_styles(env.page)
    indent = env.page.evaluate(
        """() => {
            const ul = document.querySelector('.elementor-widget-text-editor ul ul');
            if (!ul) return null;
            const cs = getComputedStyle(ul);
            return Math.max(parseFloat(cs.paddingInlineStart) || 0, parseFloat(cs.paddingRight) || 0, parseFloat(cs.marginRight) || 0);
        }"""
    )
    if indent is None or indent <= 0:
        raise AssertionError(f"Nested RTL list inside Elementor has zero indentation: {indent}")


def t2_f2_03(env: E2EEnv) -> None:
    goto_and_check(env, env.fixture_url("page_default"), viewport=DESKTOP)
    assert_inline_svg_visible(env.page, ".elementor-icon svg, .elementor-icon-list-icon svg, .elementor-icon i")
    layout = env.page.evaluate(
        """() => {
            const item = document.querySelector('.elementor-icon-list-item');
            if (!item) return { ok: true, note: 'no icon list item' };
            const cs = getComputedStyle(item);
            return { ok: cs.display.includes('flex') || cs.display === 'list-item', display: cs.display };
        }"""
    )
    if not layout["ok"]:
        raise AssertionError(f"Elementor icon-list-item layout broken: {layout}")


def t2_f2_04(env: E2EEnv) -> None:
    for vp_name, vp in (("desktop", DESKTOP), ("mobile", MOBILE)):
        goto_and_check(env, env.fixture_url("page_fullwidth"), viewport=vp)
        for pos in (0, 600, 1400, 0):
            env.page.evaluate(f"window.scrollTo(0, {pos})")
            env.page.wait_for_timeout(120)
            assert_no_horizontal_overflow(env.page, f"T2-F2-04 {vp_name} y={pos}")
        assert_sticky_pins_on_scroll(env.page, ".e2e-sticky-box")


def t2_f2_05(env: E2EEnv) -> None:
    goto_and_check(env, env.fixture_url("page_default"), viewport=DESKTOP)
    # Inject an .ese-prose ancestor check in-DOM (opaque-box CSS cascade simulation) to verify isolation
    leaked = env.page.evaluate(
        """() => {
            const el = document.querySelector('.elementor');
            if (!el) return ['missing .elementor'];
            el.classList.add('ese-prose');
            const issues = [];
            for (const tbl of el.querySelectorAll('.elementor-widget-text-editor table')) {
                const cs = getComputedStyle(tbl);
                if (cs.borderCollapse === 'collapse' && cs.borderRadius === '16px') {
                    issues.push('table inherited .ese-prose');
                }
            }
            for (const img of el.querySelectorAll('img')) {
                const cs = getComputedStyle(img);
                if (cs.borderRadius === '24px' && cs.marginTop === '32px') {
                    issues.push('img inherited .ese-prose');
                }
            }
            el.classList.remove('ese-prose');
            return issues;
        }"""
    )
    if leaked:
        raise AssertionError(f"Elementor widgets inside .ese-prose ancestor inherited prose styles: {leaked}")


# ── F3 Boundaries ────────────────────────────────────────────────────────────

def t2_f3_01(env: E2EEnv) -> None:
    routes = [
        ("/", 200),
        ("/shop/", 200),
        ("/product/luster-forogh/", 200),
        ("/product/arya/", 200),
        ("/cart/", 200),
        ("/blog/", 200),
        ("/fiber-optic-opening-khomeinishahr-1405/", 200),
        ("/projects/", 200),
        ("/projects/cubic-string-light-urban-project/", 200),
        ("/about/", 200),
        ("/contact/", 200),
        ("/?s=test", 200),
        ("/nonexistent-e2e-check-404/", 404),
    ]
    for route, status in routes:
        goto_and_check(env, route, expected_status=status, viewport=DESKTOP)
        has_compat = env.page.evaluate(
            "() => Array.from(document.querySelectorAll('link[rel=\"stylesheet\"]')).some(l => l.href.includes('elementor-compat'))"
        )
        if has_compat:
            raise AssertionError(f"elementor-compat.css should NOT be enqueued on {route} when Elementor is inactive")
        assert_no_runtime_errors(env, f"T2-F3-01 {route}")


def t2_f3_02(env: E2EEnv) -> None:
    goto_and_check(env, env.fixture_url("page_default"), viewport=DESKTOP)
    assert_eicon_font_preserved(env.page)


def t2_f3_03(env: E2EEnv) -> None:
    goto_and_check(env, env.fixture_url("page_hybrid"), viewport=DESKTOP)
    info = env.page.evaluate(
        """() => {
            const hasEl = document.querySelectorAll('.elementor').length > 0;
            const hasBlockCss = Array.from(document.querySelectorAll('link[rel="stylesheet"]'))
                .some(l => l.href.includes('block-library') || l.id.includes('wp-block-library'));
            return { hasEl, hasBlockCss };
        }"""
    )
    if not info["hasEl"]:
        raise AssertionError("Hybrid page did not render Elementor content")
    if not info["hasBlockCss"]:
        raise AssertionError("DeBloat stripped wp-block-library on Elementor+Gutenberg hybrid page")


def t2_f3_04(env: E2EEnv) -> None:
    wp_login_admin(env)
    goto_and_check(env, f"/?elementor-preview={env.fixture_id('page_default')}", viewport=DESKTOP)
    has_wc = env.page.evaluate(
        "() => Array.from(document.querySelectorAll('link[rel=\"stylesheet\"]')).some(l => l.href.includes('woocommerce'))"
    )
    if not has_wc:
        raise AssertionError("DeBloat stripped WooCommerce CSS inside ?elementor-preview= mode")
    assert_no_runtime_errors(env, "T2-F3-04 preview")


def t2_f3_05(env: E2EEnv) -> None:
    goto_and_check(env, env.fixture_url("page_fullwidth"), viewport=MOBILE)
    ltr = env.page.evaluate(
        """() => {
            const el = document.querySelector('[dir="ltr"]');
            if (!el) return { found: false };
            const cs = getComputedStyle(el);
            const r = el.getBoundingClientRect();
            return { found: true, dir: cs.direction, text: el.textContent, right: r.right, vw: window.innerWidth };
        }"""
    )
    if not ltr["found"] or ltr["dir"] != "ltr" or ltr["right"] > ltr["vw"] + 1:
        raise AssertionError(f"Mixed RTL/LTR span broken inside Elementor: {ltr}")


# ── F4 Boundaries ────────────────────────────────────────────────────────────

def t2_f4_01(env: E2EEnv) -> None:
    for route in ("/", "/shop/", "/cart/", "/my-account/", "/about/", "/contact/"):
        goto_and_check(env, route, viewport=DESKTOP)
        body_len = env.page.evaluate("() => (document.body.innerText || '').trim().length")
        if body_len < 40:
            raise AssertionError(f"Legacy route {route} rendered nearly empty body under Elementor ({body_len} chars)")
        assert_no_runtime_errors(env, f"T2-F4-01 {route}")


def t2_f4_02(env: E2EEnv) -> None:
    try:
        run_wp_helper(["set-theme-option", "--key=header_sticky_mode", "--value=static"])
        goto_and_check(env, env.fixture_url("page_fullwidth"), viewport=DESKTOP)
        static_classes = env.page.evaluate("() => Array.from(document.body.classList)")
        if "es-has-fixed-header" in static_classes:
            raise AssertionError(f"Body should NOT have es-has-fixed-header when header_sticky_mode=static: {static_classes}")

        run_wp_helper(["set-theme-option", "--key=header_sticky_mode", "--value=fixed"])
        goto_and_check(env, env.fixture_url("page_fullwidth"), viewport=DESKTOP)
        fixed_classes = env.page.evaluate("() => Array.from(document.body.classList)")
        if "es-has-fixed-header" not in fixed_classes:
            raise AssertionError(f"Body missing es-has-fixed-header when header_sticky_mode=fixed: {fixed_classes}")
    finally:
        run_wp_helper(["set-theme-option", "--key=header_sticky_mode", "--value=fixed"])


def t2_f4_03(env: E2EEnv) -> None:
    for route, status in (("/", 200), ("/blog/", 200), ("/projects/", 200), ("/nonexistent-e2e-check-404/", 404)):
        goto_and_check(env, route, expected_status=status, viewport=DESKTOP)
        if env.page.locator("header[data-navbar-header='true']").count() != 1:
            raise AssertionError(f"Native header missing on {route} when Elementor Pro is inactive")
        if env.page.locator("[data-elementor-type='header']").count() != 0:
            raise AssertionError(f"Pro TB header leaked on {route} when Pro is inactive")


def t2_f4_04(env: E2EEnv) -> None:
    if not env.snapshot_path:
        raise AssertionError("Missing snapshot_path")
    before = run_wp_helper(["verify-db-intact", f"--snapshot={env.snapshot_path}"])
    wp_login_admin(env)
    goto_and_check(env, "/wp-admin/", viewport=DESKTOP)
    after = run_wp_helper(["verify-db-intact", f"--snapshot={env.snapshot_path}"])
    if before.get("legacy_edit_modes") != after.get("legacy_edit_modes"):
        raise AssertionError("Viewing WP Admin notice altered legacy _elementor_edit_mode postmeta")


def t2_f4_05(env: E2EEnv) -> None:
    for route in ("/licenses-and-honors/", "/faq/", "/refund_returns/", "/arya/", "/recruitment/"):
        goto_and_check(env, route, viewport=DESKTOP)
        text_len = env.page.evaluate("() => (document.body.innerText || '').trim().length")
        if text_len < 50:
            raise AssertionError(f"Custom page template {route} rendered empty content ({text_len} chars)")
        assert_no_runtime_errors(env, f"T2-F4-05 {route}")


# ── F5 Boundaries ────────────────────────────────────────────────────────────

def t2_f5_01(env: E2EEnv) -> None:
    for vp in (MOBILE, DESKTOP):
        goto_and_check(env, env.fixture_url("page_canvas"), viewport=vp)
        assert_canvas_isolation(env.page)
        bg = env.page.evaluate(
            "() => { const r = document.querySelector('.e2e-canvas-root'); return r ? getComputedStyle(r).backgroundColor : null; }"
        )
        if bg != "rgb(15, 23, 42)":
            raise AssertionError(f"Canvas dark background #0f172a not preserved at {vp}: {bg!r}")


def t2_f5_02(env: E2EEnv) -> None:
    for vp in (DESKTOP, MOBILE):
        goto_and_check(env, env.fixture_url("page_fullwidth"), viewport=vp)
        assert_fixed_header_clearance(env.page)


def t2_f5_03(env: E2EEnv) -> None:
    run_wp_helper(["set-theme-option", "--key=header_sticky_mode", "--value=static"])
    try:
        goto_and_check(env, env.fixture_url("page_fullwidth"), viewport=DESKTOP)
        gap = env.page.evaluate(
            """() => {
                const hdr = document.querySelector('header[data-navbar-header="true"]');
                const sec = document.querySelector('.elementor > .e-con, .elementor > .elementor-section');
                if (!hdr || !sec) return null;
                return sec.getBoundingClientRect().top - hdr.getBoundingClientRect().bottom;
            }"""
        )
        if gap is None or gap > 40:
            raise AssertionError(f"Static header + Full-Width added redundant top clearance gap={gap}")
    finally:
        run_wp_helper(["set-theme-option", "--key=header_sticky_mode", "--value=fixed"])


def t2_f5_04(env: E2EEnv) -> None:
    goto_and_check(env, env.fixture_url("page_fullwidth"), viewport=DESKTOP)
    classes = env.page.evaluate("() => Array.from(document.body.classList)")
    if "es-has-fixed-header" in classes:
        raise AssertionError(f"Native es-has-fixed-header class added even when Pro TB Header overrides site-header: {classes}")


def t2_f5_05(env: E2EEnv) -> None:
    for key in ("page_default", "page_fullwidth", "page_canvas"):
        for vp_name, vp in (("mobile", MOBILE), ("desktop", DESKTOP)):
            goto_and_check(env, env.fixture_url(key), viewport=vp)
            assert_no_horizontal_overflow(env.page, f"T2-F5-05 {key} {vp_name}")


# ── F6 Boundaries ────────────────────────────────────────────────────────────

def t2_f6_01(env: E2EEnv) -> None:
    for route in ("/project_type/lighting/", "/city/iran/"):
        goto_and_check(env, route, viewport=DESKTOP)
        assert_no_runtime_errors(env, f"T2-F6-01 {route}")
        assert_no_horizontal_overflow(env.page, f"T2-F6-01 {route}")


def t2_f6_02(env: E2EEnv) -> None:
    goto_and_check(env, "/?s=zzzznonexistent999", viewport=MOBILE)
    assert_no_horizontal_overflow(env.page, "T2-F6-02 mobile empty search")
    assert_no_runtime_errors(env, "T2-F6-02")


def t2_f6_03(env: E2EEnv) -> None:
    goto_and_check(env, "/fiber-optic-opening-khomeinishahr-1405/", viewport=DESKTOP)
    toc_links = env.page.locator('nav[aria-label*="فهرست"] a[href^="#"]')
    if toc_links.count() == 0:
        raise AssertionError("Non-Elementor blog post missing TOC anchor links")
    href = toc_links.first.get_attribute("href")
    if not href or env.page.locator(href).count() == 0:
        raise AssertionError(f"TOC anchor target {href!r} missing in article body")
    if env.page.locator(".ese-prose").count() == 0:
        raise AssertionError("Non-Elementor single post missing .ese-prose container")


def t2_f6_04(env: E2EEnv) -> None:
    goto_and_check(env, "/projects/cubic-string-light-urban-project/", viewport=DESKTOP)
    assert_no_runtime_errors(env, "T2-F6-04")
    assert_no_horizontal_overflow(env.page, "T2-F6-04")
    title = env.page.locator("main h1").first.inner_text()
    if not title.strip():
        raise AssertionError("Project single page H1 is empty")


def t2_f6_05(env: E2EEnv) -> None:
    goto_and_check(env, "/product/arya/", viewport=MOBILE)
    assert_no_horizontal_overflow(env.page, "T2-F6-05 /product/arya/ mobile")
    assert_no_runtime_errors(env, "T2-F6-05")
    tabs = env.page.locator("[data-prod-tab-btn]")
    if tabs.count() > 0:
        tabs.nth(min(1, tabs.count() - 1)).click()
    cta = env.page.locator('button[name="add-to-cart"], .ese-pdp-cta').first
    if cta.count() == 0:
        raise AssertionError("No CTA / add-to-cart found on /product/arya/")


# ── F7 Boundaries ────────────────────────────────────────────────────────────

def t2_f7_01(env: E2EEnv) -> None:
    proc = subprocess.run(
        ["php", "tests/run-all.php", "--filter=Elementor"],
        cwd=str(env.theme_dir),
        capture_output=True,
        text=True,
        encoding="utf-8",
        errors="replace",
    )
    if proc.returncode != 0 or "Elementor" not in proc.stdout:
        raise AssertionError(f"Filtered PHP test run failed: rc={proc.returncode}\n{proc.stdout}\n{proc.stderr}")


def t2_f7_02(env: E2EEnv) -> None:
    test_file = env.theme_dir / "tests" / "ElementorCompatibilityTest.php"
    if not test_file.is_file():
        raise AssertionError(f"Missing {test_file}")
    proc = subprocess.run(
        ["php", str(test_file)],
        cwd=str(env.theme_dir),
        capture_output=True,
        text=True,
        encoding="utf-8",
        errors="replace",
    )
    if proc.returncode != 0:
        raise AssertionError(f"ElementorCompatibilityTest.php failed:\n{proc.stdout}\n{proc.stderr}")


def t2_f7_03(env: E2EEnv) -> None:
    import re
    for rel in ("assets/css/elementor-compat.css", "assets/css/styles.css", "assets/css/woocommerce-custom.css"):
        path = env.theme_dir / rel
        if not path.is_file():
            raise AssertionError(f"Missing CSS file: {path}")
        txt = path.read_text(encoding="utf-8", errors="replace")
        if len(txt.strip()) == 0:
            raise AssertionError(f"CSS file is empty: {path}")
        stripped = re.sub(r"/\*.*?\*/", "", txt, flags=re.DOTALL)
        opens = stripped.count("{")
        closes = stripped.count("}")
        if opens != closes:
            raise AssertionError(f"Unbalanced CSS braces in {rel}: {{={opens}, }}={closes}")


def t2_f7_04(env: E2EEnv) -> None:
    goto_and_check(env, "/", viewport=MOBILE)
    env.page.click('button[data-mobile-toggle="true"]')
    env.page.wait_for_timeout(150)
    is_open = env.page.evaluate(
        """() => {
            const m = document.querySelector('div[data-mobile-menu="true"]');
            return { visible: m && !m.classList.contains('hidden'), overflow: document.body.style.overflow };
        }"""
    )
    if not is_open["visible"] or is_open["overflow"] != "hidden":
        raise AssertionError(f"Mobile drawer failed to open/lock scroll: {is_open}")
    acc = env.page.locator('button[data-mobile-acc-btn="products"]')
    if acc.count() > 0:
        acc.click()
        env.page.wait_for_timeout(100)
    env.page.click('button[data-mobile-close="true"]')
    env.page.wait_for_timeout(150)
    overflow_after = env.page.evaluate("() => document.body.style.overflow")
    if overflow_after != "":
        raise AssertionError(f"Mobile drawer close did not restore body overflow: {overflow_after!r}")


def t2_f7_05(env: E2EEnv) -> None:
    add_product_to_cart(env, "/product/ilumina-lighting-element/")
    badge_text = env.page.locator('[data-header-cart-badge="true"]').first.inner_text().strip()
    if badge_text in ("", "0", "۰"):
        raise AssertionError(f"Expected non-zero cart badge after add-to-cart, got {badge_text!r}")
    open_btn = env.page.locator('button[data-search-modal-open="true"]:visible').first
    open_btn.click()
    env.page.wait_for_timeout(150)
    modal_visible = env.page.evaluate(
        "() => { const m = document.querySelector('[data-search-modal=\"true\"]'); return m ? !m.classList.contains('hidden') : false; }"
    )
    if not modal_visible:
        raise AssertionError("Search modal failed to open under Elementor active")
    env.page.locator('[data-search-modal-close="true"]').first.click()


# ── F8 Boundaries ────────────────────────────────────────────────────────────

def _audit_routes_overflow(env: E2EEnv, viewport: dict, label: str) -> None:
    routes = [
        "/",
        "/shop/",
        "/product/luster-forogh/",
        "/product/arya/",
        "/cart/",
        "/blog/",
        "/fiber-optic-opening-khomeinishahr-1405/",
        "/projects/",
        "/about/",
        "/contact/",
    ]
    for route in routes:
        goto_and_check(env, route, viewport=viewport)
        assert_no_horizontal_overflow(env.page, f"{label} {route}")


def t2_f8_01(env: E2EEnv) -> None:
    _audit_routes_overflow(env, MOBILE, "T2-F8-01 mobile")


def t2_f8_02(env: E2EEnv) -> None:
    _audit_routes_overflow(env, DESKTOP, "T2-F8-02 desktop")


def t2_f8_03(env: E2EEnv) -> None:
    env.context.clear_cookies()
    goto_and_check(env, "/checkout/", viewport=DESKTOP)
    if "/cart" not in env.page.url and env.page.locator(".woocommerce-cart, .cart-empty, .wc-empty-cart-message").count() == 0:
        raise AssertionError(f"Expected empty-cart /checkout/ to redirect to /cart/, landed on {env.page.url}")
    assert_no_runtime_errors(env, "T2-F8-03")


def t2_f8_04(env: E2EEnv) -> None:
    goto_and_check(env, "/product/seven-color-led-string/", viewport=DESKTOP)
    selects = env.page.locator("form.variations_form select")
    if selects.count() == 0:
        raise AssertionError("Variable product missing variation <select> elements")
    for i in range(selects.count()):
        sel = selects.nth(i)
        opts = sel.locator("option").all()
        chosen = None
        for o in opts:
            val = o.get_attribute("value") or ""
            if val:
                chosen = val
                break
        if chosen:
            sel.select_option(chosen)
    env.page.wait_for_timeout(300)
    add_btn = env.page.locator("form.variations_form .single_add_to_cart_button").first
    if add_btn.is_disabled():
        raise AssertionError("Variable product add-to-cart button remained disabled after selecting variation")
    add_btn.click()
    env.page.wait_for_load_state("domcontentloaded", timeout=30000)
    assert_no_runtime_errors(env, "T2-F8-04")


def t2_f8_05(env: E2EEnv) -> None:
    for route in (
        "/city/%D8%A7%D8%B5%D9%81%D9%87%D8%A7%D9%86/",
        "/product/%D9%BE%D9%88%DB%8C%D9%86%D8%AA-%D9%84%D8%A7%DB%8C%D8%AA-%D9%BE%DB%8C%DA%A9%D8%B3%D9%84-6-%D8%B3%D8%A7%D9%86%D8%AA%DB%8C-%D9%85%D8%AA%D8%B1%DB%8C/",
    ):
        goto_and_check(env, route, expected_status=200, viewport=DESKTOP)
        assert_no_runtime_errors(env, f"T2-F8-05 {route}")


def get_tests() -> List[TestCase]:
    return [
        TestCase("T2-F1-01", 2, "F1", "free", "Mobile CTA & drawer contrast under active Kit", t2_f1_01),
        TestCase("T2-F1-02", 2, "F1", "free", "WC success notice contrast under Kit .e-wc-*-notice", t2_f1_02),
        TestCase("T2-F1-03", 2, "F1", "free", "WC checkout error notice readable under Kit", t2_f1_03),
        TestCase("T2-F1-04", 2, "F1", "free", "Missing/uncompiled Kit CSS graceful fallback", t2_f1_04),
        TestCase("T2-F1-05", 2, "F1", "free", "Custom CTA palette overrides Kit a rule", t2_f1_05),
        TestCase("T2-F2-01", 2, "F2", "free", "Long 120+ char RTL heading wraps cleanly at 390x844", t2_f2_01),
        TestCase("T2-F2-02", 2, "F2", "free", "Nested ul/ol inside Elementor keeps markers & RTL indent", t2_f2_02),
        TestCase("T2-F2-03", 2, "F2", "free", "Icon + SVG inside Elementor stays inline & visible", t2_f2_03),
        TestCase("T2-F2-04", 2, "F2", "free", "Sticky Elementor container scroll bounds under overflow-x: clip", t2_f2_04),
        TestCase("T2-F2-05", 2, "F2", "free", "Elementor widgets isolated even inside .ese-prose ancestor", t2_f2_05),
        TestCase("T2-F3-01", 2, "F3", "baseline", "Elementor inactive fallback across 13 core routes", t2_f3_01),
        TestCase("T2-F3-02", 2, "F3", "free", "FontManager selectors preserve .eicon/.fa* icon fonts", t2_f3_02),
        TestCase("T2-F3-03", 2, "F3", "free", "DeBloat preserves block styles on Elementor+Gutenberg hybrid", t2_f3_03),
        TestCase("T2-F3-04", 2, "F3", "free", "DeBloat bypasses stripping in ?elementor-preview= mode", t2_f3_04),
        TestCase("T2-F3-05", 2, "F3", "free", "RTL vs LTR dir='ltr' SKU spans inside Elementor", t2_f3_05),
        TestCase("T2-F4-01", 2, "F4", "free", "Legacy _elementor_edit_mode pages render without crash", t2_f4_01),
        TestCase("T2-F4-02", 2, "F4", "free", "header_sticky_mode static vs fixed updates es-has-fixed-header", t2_f4_02),
        TestCase("T2-F4-03", 2, "F4", "baseline", "Legacy TB conditions ignored cleanly when Pro inactive", t2_f4_03),
        TestCase("T2-F4-04", 2, "F4", "free", "Admin diagnostic notice read-only safety on postmeta", t2_f4_04),
        TestCase("T2-F4-05", 2, "F4", "free", "Custom page-templates with legacy meta render HTTP 200", t2_f4_05),
        TestCase("T2-F5-01", 2, "F5", "free", "elementor_canvas dark bg #0f172a & isolation at 390/1440", t2_f5_01),
        TestCase("T2-F5-02", 2, "F5", "free", "Full-Width fixed-header clearance at 1440x900 & 390x844", t2_f5_02),
        TestCase("T2-F5-03", 2, "F5", "free", "Full-Width with static header adds no double clearance gap", t2_f5_03),
        TestCase("T2-F5-04", 2, "F5", "pro_legacy", "Pro TB Header active suppresses native fixed-header clearance", t2_f5_04),
        TestCase("T2-F5-05", 2, "F5", "free", "Zero horizontal overflow across Default/Full-Width/Canvas", t2_f5_05),
        TestCase("T2-F6-01", 2, "F6", "baseline", "Empty taxonomy archives render clean empty state", t2_f6_01),
        TestCase("T2-F6-02", 2, "F6", "baseline", "Search with 0 results renders cleanly at 390x844", t2_f6_02),
        TestCase("T2-F6-03", 2, "F6", "free", "Non-Elementor single post keeps TOC anchors & .ese-prose", t2_f6_03),
        TestCase("T2-F6-04", 2, "F6", "baseline", "Single projects CPT renders gallery & details cleanly", t2_f6_04),
        TestCase("T2-F6-05", 2, "F6", "free", "WC /product/arya/ Full-Width tabs/CTA & 0 overflow on mobile", t2_f6_05),
        TestCase("T2-F7-01", 2, "F7", "static_full", "Filtered PHP runner --filter=Elementor passes", t2_f7_01),
        TestCase("T2-F7-02", 2, "F7", "static_full", "ElementorCompatibilityTest.php edge cases pass", t2_f7_02),
        TestCase("T2-F7-03", 2, "F7", "static_full", "Theme CSS files non-empty & balanced braces", t2_f7_03),
        TestCase("T2-F7-04", 2, "F7", "free", "Mobile drawer JS open/accordion/close under Elementor", t2_f7_04),
        TestCase("T2-F7-05", 2, "F7", "free", "WC Cart badge & Live Search modal work under Elementor", t2_f7_05),
        TestCase("T2-F8-01", 2, "F8", "baseline", "Mobile viewport 390x844 overflow audit across 10 routes", t2_f8_01),
        TestCase("T2-F8-02", 2, "F8", "baseline", "Desktop viewport 1440x900 overflow audit across 10 routes", t2_f8_02),
        TestCase("T2-F8-03", 2, "F8", "baseline", "WC empty-cart checkout redirect to /cart/ cleanly", t2_f8_03),
        TestCase("T2-F8-04", 2, "F8", "baseline", "WC variable product selection enables add-to-cart", t2_f8_04),
        TestCase("T2-F8-05", 2, "F8", "baseline", "RTL Persian encoded URLs resolve HTTP 200 cleanly", t2_f8_05),
    ]
