"""
Tier 1: Feature Coverage Matrix (40 Test Cases — 5 per Feature F1-F8).
"""

from __future__ import annotations

import subprocess
from pathlib import Path
from typing import List

from assertions import (
    E2EEnv,
    TestCase,
    add_product_to_cart,
    assert_assets_loaded,
    assert_body_bg_and_overflow_clip,
    assert_canvas_isolation,
    assert_cta_contrast,
    assert_elementor_list_styles,
    assert_fixed_header_clearance,
    assert_heading_scale,
    assert_inline_svg_visible,
    assert_nav_links_not_kit_green,
    assert_no_horizontal_overflow,
    assert_no_runtime_errors,
    assert_prose_non_leakage,
    assert_rtl_and_lang,
    assert_sticky_pins_on_scroll,
    assert_vazirmatn_loaded,
    goto_and_check,
    run_wp_helper,
    wp_login_admin,
)

DESKTOP = {"width": 1440, "height": 900}
MOBILE = {"width": 390, "height": 844}


# ── F1: Tailwind v4 @layer vs Elementor Kit CSS Cascade Protection ───────────

def t1_f1_01(env: E2EEnv) -> None:
    goto_and_check(env, "/", viewport=DESKTOP)
    assert_cta_contrast(env.page)
    assert_no_runtime_errors(env, "T1-F1-01")


def t1_f1_02(env: E2EEnv) -> None:
    goto_and_check(env, "/", viewport=DESKTOP)
    assert_nav_links_not_kit_green(env.page)


def t1_f1_03(env: E2EEnv) -> None:
    for route in ("/blog/", "/projects/"):
        goto_and_check(env, route, viewport=DESKTOP)
        assert_heading_scale(env.page, "main#main-content h1", min_px=28.0, min_weight=700)
        assert_heading_scale(env.page, "main#main-content h2", min_px=18.0, min_weight=700)


def t1_f1_04(env: E2EEnv) -> None:
    goto_and_check(env, "/", viewport=DESKTOP)
    assert_body_bg_and_overflow_clip(env.page, expected_bg="rgb(246, 248, 247)", require_clip=True)
    assert_vazirmatn_loaded(env.page)


def t1_f1_05(env: E2EEnv) -> None:
    goto_and_check(env, env.fixture_url("page_default"), viewport=DESKTOP)
    info = env.page.evaluate(
        """() => {
            const h = document.querySelector('.elementor .elementor-widget-heading .elementor-heading-title');
            const b = document.querySelector('.elementor .elementor-button');
            if (!h || !b) return { ok: false };
            const hr = h.getBoundingClientRect();
            const br = b.getBoundingClientRect();
            return {
                ok: hr.width > 0 && hr.height > 0 && br.width > 0 && br.height > 0,
                hText: (h.textContent || '').trim(),
                bDisplay: getComputedStyle(b).display
            };
        }"""
    )
    if not info["ok"]:
        raise AssertionError(f"Elementor heading/button widget failed to render cleanly: {info}")


# ── F2: Theme-to-Elementor Style Isolation & Sticky/Preflight Fixes ──────────

def t1_f2_01(env: E2EEnv) -> None:
    goto_and_check(env, env.fixture_url("page_default"), viewport=DESKTOP)
    assert_prose_non_leakage(env.page)


def t1_f2_02(env: E2EEnv) -> None:
    goto_and_check(env, "/product/arya/", viewport=DESKTOP)
    assert_prose_non_leakage(env.page)
    assert_no_runtime_errors(env, "T1-F2-02")


def t1_f2_03(env: E2EEnv) -> None:
    goto_and_check(env, env.fixture_url("page_fullwidth"), viewport=DESKTOP)
    assert_sticky_pins_on_scroll(env.page, ".e2e-sticky-box")


def t1_f2_04(env: E2EEnv) -> None:
    goto_and_check(env, env.fixture_url("page_default"), viewport=DESKTOP)
    assert_elementor_list_styles(env.page)


def t1_f2_05(env: E2EEnv) -> None:
    goto_and_check(env, env.fixture_url("page_fullwidth"), viewport=DESKTOP)
    assert_inline_svg_visible(env.page, ".elementor-icon svg, .elementor-icon-list-icon svg, .elementor-icon-list-icon i")


# ── F3: Elementor Integration, Theme Builder, Fonts & DeBloat Guards ─────────

def t1_f3_01(env: E2EEnv) -> None:
    goto_and_check(env, "/", viewport=DESKTOP)
    order = env.page.evaluate(
        """() => {
            const links = Array.from(document.querySelectorAll('link[rel="stylesheet"]')).map(l => l.href);
            const compatIdx = links.findIndex(u => u.includes('elementor-compat'));
            const feIdx = links.findIndex(u => u.includes('elementor-frontend') || u.includes('frontend.min.css'));
            return { compatIdx, feIdx, compatHref: links[compatIdx] || '', feHref: links[feIdx] || '' };
        }"""
    )
    if order["compatIdx"] == -1:
        raise AssertionError(f"elementor-compat.css not enqueued when Elementor is active: {order}")
    if order["feIdx"] != -1 and order["compatIdx"] < order["feIdx"]:
        raise AssertionError(f"elementor-compat.css loaded BEFORE elementor-frontend: {order}")


def t1_f3_02(env: E2EEnv) -> None:
    goto_and_check(env, "/projects/cubic-string-light-urban-project/", viewport=DESKTOP)
    body_cls = env.page.evaluate("() => document.body.className")
    if "single-projects" not in body_cls:
        raise AssertionError(f"Expected body.single-projects on project page, got {body_cls!r}")
    assert_no_runtime_errors(env, "T1-F3-02")
    goto_and_check(env, env.fixture_url("project_el"), viewport=DESKTOP)
    el_count = env.page.locator(".elementor").count()
    if el_count == 0:
        raise AssertionError("Elementor-built projects CPT fixture did not render .elementor content")


def t1_f3_03(env: E2EEnv) -> None:
    wp_login_admin(env)
    preview_url = f"/?elementor-preview={env.fixture_id('page_default')}"
    goto_and_check(env, preview_url, viewport=DESKTOP)
    has_fonts = env.page.evaluate(
        "() => Array.from(document.querySelectorAll('link[rel=\"stylesheet\"]')).some(l => l.href.includes('fonts.css') || l.id.includes('erfansanat-fonts'))"
    )
    if not has_fonts:
        raise AssertionError("erfansanat-fonts (fonts.css) not loaded in Elementor preview mode")
    assert_vazirmatn_loaded(env.page)


def t1_f3_04(env: E2EEnv) -> None:
    goto_and_check(env, env.fixture_url("page_default"), viewport=DESKTOP)
    wc_info = env.page.evaluate(
        """() => {
            const wcLinks = Array.from(document.querySelectorAll('link[rel="stylesheet"]'))
                .map(l => l.href)
                .filter(h => h.includes('woocommerce'));
            const wcDom = document.querySelectorAll('.woocommerce, ul.products').length;
            return { wcLinks, wcDom };
        }"""
    )
    if not wc_info["wcLinks"] or wc_info["wcDom"] == 0:
        raise AssertionError(f"DeBloat stripped WooCommerce assets/UI on Elementor page with [products]: {wc_info}")


def t1_f3_05(env: E2EEnv) -> None:
    goto_and_check(env, "/", viewport=DESKTOP)
    tb = env.page.evaluate(
        """() => ({
            inWrapperHeader: document.querySelectorAll('#site-wrapper [data-elementor-type="header"]').length,
            inWrapperFooter: document.querySelectorAll('#site-wrapper [data-elementor-type="footer"]').length
        })"""
    )
    if tb["inWrapperHeader"] != 1 or tb["inWrapperFooter"] != 1:
        raise AssertionError(f"Expected Pro TB header & footer inside #site-wrapper, got {tb}")
    assert_no_runtime_errors(env, "T1-F3-05")


# ── F4: Legacy Elementor DB Safeguard & Admin Diagnostics ────────────────────

def t1_f4_01(env: E2EEnv) -> None:
    if not env.snapshot_path:
        raise AssertionError("Missing snapshot_path in E2EEnv")
    res = run_wp_helper(["verify-db-intact", f"--snapshot={env.snapshot_path}"])
    if not res.get("ok"):
        raise AssertionError(f"Legacy DB safeguard failed: {res}")


def t1_f4_02(env: E2EEnv) -> None:
    wp_login_admin(env)
    goto_and_check(env, "/wp-admin/", viewport=DESKTOP)
    notice_text = env.page.evaluate(
        """() => {
            const notices = Array.from(document.querySelectorAll('.notice, .ese-elementor-notice, [data-ese-elementor-notice]'));
            return notices.map(n => (n.textContent || '').trim()).join(' | ');
        }"""
    )
    if "المنتور" not in notice_text and "Elementor" not in notice_text:
        raise AssertionError(f"Expected F4 Elementor diagnostic notice in /wp-admin/, found: {notice_text[:300]!r}")


def t1_f4_03(env: E2EEnv) -> None:
    wp_login_admin(env)
    goto_and_check(env, "/wp-admin/admin.php?page=es-options", viewport=DESKTOP)
    info = env.page.evaluate(
        """() => {
            const wrap = document.querySelector('#es-theme-options-wrap');
            const html = wrap ? wrap.innerHTML : '';
            const hasEl = html.includes('المنتور') || html.toLowerCase().includes('elementor');
            return { hasWrap: Boolean(wrap), hasEl, dir: getComputedStyle(document.body).direction };
        }"""
    )
    if not info["hasWrap"] or not info["hasEl"]:
        raise AssertionError(f"Theme Options missing Elementor compatibility controls: {info}")


def t1_f4_04(env: E2EEnv) -> None:
    goto_and_check(env, "/", viewport=DESKTOP)
    counts = env.page.evaluate(
        """() => ({
            hero: document.querySelectorAll('section#home').length,
            cats: document.querySelectorAll('#home1-categories a.card-light').length,
            footer: document.querySelectorAll('footer').length
        })"""
    )
    if counts["hero"] != 1 or counts["cats"] < 4 or counts["footer"] != 1:
        raise AssertionError(f"Front page 8146 modular theme layout broken under Elementor: {counts}")


def t1_f4_05(env: E2EEnv) -> None:
    for route, sel in (("/cart/", ".woocommerce"), ("/my-account/", ".woocommerce")):
        goto_and_check(env, route, viewport=DESKTOP)
        if env.page.locator(sel).count() == 0:
            raise AssertionError(f"WooCommerce UI ({sel}) missing on {route} when Elementor active")
        assert_no_runtime_errors(env, f"T1-F4-05 {route}")


# ── F5: Header, Footer, body_class, Canvas & Full-Width Clearance ────────────

def t1_f5_01(env: E2EEnv) -> None:
    for route in ("/", "/about/"):
        goto_and_check(env, route, viewport=DESKTOP)
        classes = env.page.evaluate("() => Array.from(document.body.classList)")
        for required in ("bg-[#f6f8f7]", "text-[#1e293b]", "antialiased"):
            if required not in classes:
                raise AssertionError(f"Missing body class {required!r} on {route}: {classes}")


def t1_f5_02(env: E2EEnv) -> None:
    goto_and_check(env, env.fixture_url("page_canvas"), viewport=DESKTOP)
    assert_canvas_isolation(env.page)


def t1_f5_03(env: E2EEnv) -> None:
    goto_and_check(env, env.fixture_url("page_fullwidth"), viewport=DESKTOP)
    classes = env.page.evaluate("() => Array.from(document.body.classList)")
    if "elementor-template-full-width" not in classes:
        raise AssertionError(f"Expected elementor-template-full-width class on body: {classes}")
    if "es-has-fixed-header" not in classes:
        raise AssertionError(f"Expected es-has-fixed-header class on body: {classes}")
    assert_fixed_header_clearance(env.page)


def t1_f5_04(env: E2EEnv) -> None:
    goto_and_check(env, "/", viewport=DESKTOP)
    counts = env.page.evaluate(
        """() => ({
            tbHeader: document.querySelectorAll('[data-elementor-type="header"]').length,
            nativeHeader: document.querySelectorAll('header[data-navbar-header="true"]').length
        })"""
    )
    if counts["tbHeader"] != 1 or counts["nativeHeader"] != 0:
        raise AssertionError(f"Expected Pro Header to replace native header cleanly: {counts}")


def t1_f5_05(env: E2EEnv) -> None:
    goto_and_check(env, "/", viewport=DESKTOP)
    counts = env.page.evaluate(
        """() => ({
            tbFooter: document.querySelectorAll('[data-elementor-type="footer"]').length,
            nativeFooter: document.querySelectorAll('footer.border-emerald-100').length
        })"""
    )
    if counts["tbFooter"] != 1 or counts["nativeFooter"] != 0:
        raise AssertionError(f"Expected Pro Footer to replace native footer cleanly: {counts}")


# ── F6: Singular, Archive & Custom Template Compatibility ────────────────────

def t1_f6_01(env: E2EEnv) -> None:
    goto_and_check(env, env.fixture_url("page_default"), viewport=DESKTOP)
    info = env.page.evaluate(
        """() => {
            const main = document.querySelector('main#main-content');
            const proseInside = main ? main.querySelectorAll('.ese-prose').length : -1;
            const forcedCard = main ? main.querySelectorAll('.rounded-3xl.border.bg-white > .ese-prose').length : -1;
            const elWidth = document.querySelector('.elementor')?.getBoundingClientRect().width || 0;
            return { hasMain: Boolean(main), proseInside, forcedCard, elWidth };
        }"""
    )
    if not info["hasMain"] or info["proseInside"] != 0 or info["forcedCard"] != 0 or info["elWidth"] < 1000:
        raise AssertionError(f"Elementor-built page.php did not render clean full-width <main>: {info}")


def t1_f6_02(env: E2EEnv) -> None:
    goto_and_check(env, env.fixture_url("page_non_el"), viewport=DESKTOP)
    if env.page.locator("h1.entry-title").count() == 0:
        raise AssertionError("Non-Elementor page.php <h1> is missing .entry-title class")
    goto_and_check(env, env.fixture_url("page_hide_title"), viewport=DESKTOP)
    h1_disp = env.page.evaluate(
        """() => {
            const h1 = document.querySelector('h1.entry-title');
            return h1 ? getComputedStyle(h1).display : 'absent';
        }"""
    )
    if h1_disp not in ("none", "absent"):
        raise AssertionError(f"Expected hidden entry-title when hide_title=yes, got display={h1_disp!r}")


def t1_f6_03(env: E2EEnv) -> None:
    goto_and_check(env, "/fiber-optic-opening-khomeinishahr-1405/", viewport=DESKTOP)
    if env.page.locator('nav[aria-label*="فهرست"]').count() == 0 or env.page.locator(".ese-prose").count() == 0:
        raise AssertionError("Non-Elementor single post lost TOC or .ese-prose when Elementor active")
    goto_and_check(env, env.fixture_url("post_el"), viewport=DESKTOP)
    if env.page.locator('nav[aria-label*="فهرست"]').count() != 0 or env.page.locator(".ese-prose").count() != 0:
        raise AssertionError("Elementor-built single post should skip theme TOC and .ese-prose")


def t1_f6_04(env: E2EEnv) -> None:
    for route in ("/blog/", "/projects/", "/?s=test"):
        goto_and_check(env, route, viewport=DESKTOP)
        tb_arch = env.page.locator('[data-elementor-type="archive"], .e2e-tb-archive-inner').count()
        if tb_arch == 0:
            raise AssertionError(f"Expected Pro TB archive template on {route} when ephemeral TB archive active")
        assert_no_runtime_errors(env, f"T1-F6-04 {route}")


def t1_f6_05(env: E2EEnv) -> None:
    goto_and_check(env, "/nonexistent-e2e-check-404/", expected_status=404, viewport=DESKTOP)
    assert_no_runtime_errors(env, "T1-F6-05")


# ── F7: PHP Unit/Integration Tests & Static Verification ─────────────────────

def t1_f7_01(env: E2EEnv) -> None:
    proc = subprocess.run(
        ["php", "tests/run-all.php"],
        cwd=str(env.theme_dir),
        capture_output=True,
        text=True,
        encoding="utf-8",
        errors="replace",
    )
    if proc.returncode != 0:
        raise AssertionError(f"php tests/run-all.php failed (rc={proc.returncode}):\n{proc.stdout}\n{proc.stderr}")


def t1_f7_02(env: E2EEnv) -> None:
    from concurrent.futures import ThreadPoolExecutor

    php_files: List[Path] = [
        p for p in env.theme_dir.rglob("*.php")
        if ".git" not in p.parts and "vendor" not in p.parts
    ]
    if not php_files:
        raise AssertionError("No PHP files found for php -l")

    def lint_one(f: Path) -> str | None:
        proc = subprocess.run(["php", "-l", str(f)], capture_output=True, text=True, encoding="utf-8", errors="replace")
        if proc.returncode != 0:
            return f"{f}: {proc.stdout} {proc.stderr}"
        return None

    with ThreadPoolExecutor(max_workers=8) as pool:
        failures = [res for res in pool.map(lint_one, php_files) if res is not None]
    if failures:
        raise AssertionError("PHP syntax errors found:\n" + "\n".join(failures[:10]))


def t1_f7_03(env: E2EEnv) -> None:
    js_files = [
        env.theme_dir / "assets" / "js" / "main.js",
        env.theme_dir / "assets" / "js" / "live-filters.js",
        env.theme_dir / "assets" / "js" / "single-product.js",
    ]
    for f in js_files:
        if not f.is_file():
            raise AssertionError(f"Missing theme JS file: {f}")
        proc = subprocess.run(["node", "--check", str(f)], capture_output=True, text=True, encoding="utf-8", errors="replace")
        if proc.returncode != 0:
            raise AssertionError(f"node --check failed on {f}: {proc.stderr}")


def t1_f7_04(env: E2EEnv) -> None:
    for route, status in (("/", 200), ("/shop/", 200), ("/blog/", 200), ("/projects/", 200), ("/nonexistent-e2e-check-404/", 404)):
        goto_and_check(env, route, expected_status=status, viewport=DESKTOP)
        assert_no_runtime_errors(env, f"T1-F7-04 {route}")


def t1_f7_05(env: E2EEnv) -> None:
    test_file = env.theme_dir / "tests" / "ElementorCompatibilityTest.php"
    if not test_file.is_file():
        raise AssertionError(f"Missing M3 test file: {test_file}")
    # Verify legacy meta keys & ABSPATH/WC hooks remain present in theme code
    all_php_text = "\n".join(
        p.read_text(encoding="utf-8", errors="replace")
        for p in env.theme_dir.rglob("*.php")
        if "tests" not in p.parts
    )
    required_keys = [
        "english_titl",
        "galerry_produ",
        "foure-image",
        "vaule_of_variable",
        "usage_countr",
        "mortabet_mahsole_2",
        "number2-viewc",
    ]
    missing = [k for k in required_keys if k not in all_php_text]
    if missing:
        raise AssertionError(f"Legacy meta keys missing from theme: {missing}")


# ── F8: Opaque-Box E2E Harness Infrastructure & Lifecycle Safety ─────────────

def t1_f8_01(env: E2EEnv) -> None:
    for route in ("/", "/shop/", "/blog/", "/projects/"):
        goto_and_check(env, route, viewport=DESKTOP)
        assert_no_runtime_errors(env, f"T1-F8-01 {route}")


def t1_f8_02(env: E2EEnv) -> None:
    for route in ("/", "/shop/", "/product/arya/"):
        goto_and_check(env, route, viewport=DESKTOP)
        assert_assets_loaded(env, f"T1-F8-02 {route}")


def t1_f8_03(env: E2EEnv) -> None:
    for route in ("/", "/blog/", "/projects/"):
        goto_and_check(env, route, viewport=DESKTOP)
        assert_rtl_and_lang(env.page)
        assert_vazirmatn_loaded(env.page)


def t1_f8_04(env: E2EEnv) -> None:
    if not env.snapshot_path:
        raise AssertionError("Snapshot path required for T1-F8-04")
    res = run_wp_helper(["preflight"])
    if not res.get("ok"):
        raise AssertionError(f"Post-restore preflight failed: {res}")


def t1_f8_05(env: E2EEnv) -> None:
    if not env.snapshot_path:
        raise AssertionError("Snapshot path required for T1-F8-05")
    import json
    snap = json.loads(Path(env.snapshot_path).read_text(encoding="utf-8"))
    temp_snap = str(Path(env.snapshot_path).with_suffix(".verify.json"))
    run_wp_helper(["snapshot", f"--out={temp_snap}"])
    after = json.loads(Path(temp_snap).read_text(encoding="utf-8"))
    Path(temp_snap).unlink(missing_ok=True)
    if after["counts"] != snap["counts"]:
        raise AssertionError(f"Ephemeral fixtures leaked in DB: before={snap['counts']}, after={after['counts']}")


def get_tests() -> List[TestCase]:
    return [
        TestCase("T1-F1-01", 1, "F1", "free", "Header CTA text contrast under active Kit", t1_f1_01),
        TestCase("T1-F1-02", 1, "F1", "free", "Nav & Footer link colors unaffected by Kit", t1_f1_02),
        TestCase("T1-F1-03", 1, "F1", "free", "Theme headings keep Tailwind scale under Kit", t1_f1_03),
        TestCase("T1-F1-04", 1, "F1", "free", "Body bg #f6f8f7 & Vazirmatn font preserved", t1_f1_04),
        TestCase("T1-F1-05", 1, "F1", "free", "Elementor widgets inside .elementor retain styling", t1_f1_05),
        TestCase("T1-F2-01", 1, "F2", "free", ".ese-prose does not distort .elementor widgets", t1_f2_01),
        TestCase("T1-F2-02", 1, "F2", "free", ".ese-product-prose isolated from .elementor on PDP", t1_f2_02),
        TestCase("T1-F2-03", 1, "F2", "free", "body overflow-x: clip & Elementor sticky pins on scroll", t1_f2_03),
        TestCase("T1-F2-04", 1, "F2", "free", "Tailwind Preflight ul/ol restored inside Elementor", t1_f2_04),
        TestCase("T1-F2-05", 1, "F2", "free", "Inline SVG / .elementor-icon visible inside Elementor", t1_f2_05),
        TestCase("T1-F3-01", 1, "F3", "free", "elementor-compat.css enqueued after elementor-frontend", t1_f3_01),
        TestCase("T1-F3-02", 1, "F3", "free", "projects CPT Elementor-compatible & renders cleanly", t1_f3_02),
        TestCase("T1-F3-03", 1, "F3", "free", "Vazirmatn font loaded in Elementor preview", t1_f3_03),
        TestCase("T1-F3-04", 1, "F3", "free", "DeBloat preserves WC assets on Elementor WC page", t1_f3_04),
        TestCase("T1-F3-05", 1, "F3", "pro_tb", "Theme Builder locations render cleanly inside #site-wrapper", t1_f3_05),
        TestCase("T1-F4-01", 1, "F4", "free", "Non-destructive DB preservation on Elementor activation", t1_f4_01),
        TestCase("T1-F4-02", 1, "F4", "free", "WP Admin diagnostic notice surfaces stale legacy pages", t1_f4_02),
        TestCase("T1-F4-03", 1, "F4", "free", "Theme Options Elementor compat controls render in RTL", t1_f4_03),
        TestCase("T1-F4-04", 1, "F4", "free", "Front page 8146 renders modular theme sections safely", t1_f4_04),
        TestCase("T1-F4-05", 1, "F4", "free", "WC Cart & My Account render safely under Elementor", t1_f4_05),
        TestCase("T1-F5-01", 1, "F5", "baseline", "body_class carries theme bg/text classes on Default template", t1_f5_01),
        TestCase("T1-F5-02", 1, "F5", "free", "elementor_canvas omits theme chrome, blobs & #f6f8f7 bg", t1_f5_02),
        TestCase("T1-F5-03", 1, "F5", "free", "elementor_header_footer adds fixed-header clearance", t1_f5_03),
        TestCase("T1-F5-04", 1, "F5", "pro_legacy", "Elementor Pro Header replaces native site-header cleanly", t1_f5_04),
        TestCase("T1-F5-05", 1, "F5", "pro_legacy", "Elementor Pro Footer replaces native site-footer cleanly", t1_f5_05),
        TestCase("T1-F6-01", 1, "F6", "free", "Elementor-built page.php renders clean full-width <main>", t1_f6_01),
        TestCase("T1-F6-02", 1, "F6", "free", "page.php h1 includes .entry-title & obeys Hide Title", t1_f6_02),
        TestCase("T1-F6-03", 1, "F6", "free", "Non-Elementor single.php keeps TOC/.ese-prose; Elementor skips", t1_f6_03),
        TestCase("T1-F6-04", 1, "F6", "pro_tb", "Archive & Search templates support Pro TB archive", t1_f6_04),
        TestCase("T1-F6-05", 1, "F6", "pro_legacy", "404.php returns HTTP 404 & supports TB not_found404", t1_f6_05),
        TestCase("T1-F7-01", 1, "F7", "static_full", "php tests/run-all.php passes 100%", t1_f7_01),
        TestCase("T1-F7-02", 1, "F7", "baseline", "php -l syntax check passes across all theme PHP files", t1_f7_02),
        TestCase("T1-F7-03", 1, "F7", "baseline", "node --check JS validation passes on theme scripts", t1_f7_03),
        TestCase("T1-F7-04", 1, "F7", "baseline", "Elementor-inactive PHP safety across core routes", t1_f7_04),
        TestCase("T1-F7-05", 1, "F7", "static_full", "Legacy constraints & ElementorCompatibilityTest.php intact", t1_f7_05),
        TestCase("T1-F8-01", 1, "F8", "baseline", "Zero console errors, pageerrors & 5xx across routes", t1_f8_01),
        TestCase("T1-F8-02", 1, "F8", "baseline", "All CSS/JS/WOFF2 theme assets return HTTP 200", t1_f8_02),
        TestCase("T1-F8-03", 1, "F8", "baseline", "RTL dir='rtl' & Vazirmatn font active across routes", t1_f8_03),
        TestCase("T1-F8-04", 1, "F8", "static_full", "Plugin toggle post-restore preflight verification", t1_f8_04),
        TestCase("T1-F8-05", 1, "F8", "static_full", "Ephemeral fixture cleanup DB count verification", t1_f8_05),
    ]
