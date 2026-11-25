"""
Tier 3: Cross-Feature Pairwise Combination Matrix (10 Test Cases — T3-01..T3-10).
"""

from __future__ import annotations

from typing import List

from assertions import (
    E2EEnv,
    TestCase,
    add_product_to_cart,
    assert_canvas_isolation,
    assert_cta_contrast,
    assert_eicon_font_preserved,
    assert_elementor_list_styles,
    assert_fixed_header_clearance,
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


def t3_01(env: E2EEnv) -> None:
    """F1 + F3 + F5: Pro Header + Full-Width + RTL Mobile 390x844."""
    goto_and_check(env, env.fixture_url("page_fullwidth"), viewport=MOBILE)
    assert_rtl_and_lang(env.page)
    assert_no_horizontal_overflow(env.page, "T3-01 mobile fullwidth")
    if env.page.locator('[data-elementor-type="header"]').count() != 1:
        raise AssertionError("Expected Pro TB header on Full-Width page")
    assert_no_runtime_errors(env, "T3-01")


def t3_02(env: E2EEnv) -> None:
    """F2 + F5: Theme Fixed Header + Full-Width + Sticky Widget."""
    goto_and_check(env, env.fixture_url("page_fullwidth"), viewport=DESKTOP)
    assert_fixed_header_clearance(env.page)
    assert_sticky_pins_on_scroll(env.page, ".e2e-sticky-box")


def t3_03(env: E2EEnv) -> None:
    """F1 + F2 + F3: Elementor Free + WC Archive/PDP + .ese-product-prose."""
    goto_and_check(env, "/shop/", viewport=DESKTOP)
    assert_nav_links_not_kit_green(env.page)
    assert_no_runtime_errors(env, "T3-03 /shop/")
    goto_and_check(env, "/product/ilumina-lighting-element/", viewport=DESKTOP)
    pdp_cta = env.page.evaluate(
        """() => {
            const btn = document.querySelector('form.cart button[name="add-to-cart"], .ese-pdp-cta');
            if (!btn) return { found: false };
            const cs = getComputedStyle(btn);
            return { found: true, color: cs.color, bg: cs.backgroundColor };
        }"""
    )
    if not pdp_cta["found"] or pdp_cta["color"] == "rgb(1, 133, 49)":
        raise AssertionError(f"PDP CTA affected by Kit CSS: {pdp_cta}")
    assert_prose_non_leakage(env.page)


def t3_04(env: E2EEnv) -> None:
    """F2 + F6: Blog Single non-Elementor TOC+prose vs Elementor post fixture."""
    goto_and_check(env, "/fiber-optic-opening-khomeinishahr-1405/", viewport=DESKTOP)
    if env.page.locator('nav[aria-label*="فهرست"]').count() == 0 or env.page.locator(".ese-prose").count() == 0:
        raise AssertionError("Non-Elementor single post missing TOC or .ese-prose")
    goto_and_check(env, env.fixture_url("post_el"), viewport=DESKTOP)
    if env.page.locator('nav[aria-label*="فهرست"]').count() != 0 or env.page.locator(".ese-prose").count() != 0:
        raise AssertionError("Elementor post should not render theme TOC or .ese-prose")
    if env.page.locator(".elementor").count() == 0:
        raise AssertionError("Elementor post missing .elementor wrapper")


def t3_05(env: E2EEnv) -> None:
    """F1 + F3: Kit CSS + Tailwind CTA Buttons + FontManager Vazirmatn + .eicon."""
    goto_and_check(env, "/", viewport=DESKTOP)
    assert_cta_contrast(env.page)
    assert_vazirmatn_loaded(env.page)
    goto_and_check(env, env.fixture_url("page_default"), viewport=DESKTOP)
    assert_vazirmatn_loaded(env.page)
    assert_eicon_font_preserved(env.page)


def t3_06(env: E2EEnv) -> None:
    """F3 + F5 + F6: TB Footer only + Native Header + projects CPT."""
    if not env.state_path:
        raise AssertionError("Missing state_path for T3-06")
    run_wp_helper(["set-tb-conditions", "--mode=ephemeral_footer_only", f"--state={env.state_path}"])
    try:
        goto_and_check(env, "/projects/", viewport=DESKTOP)
        counts = env.page.evaluate(
            """() => ({
                nativeHdr: document.querySelectorAll('#site-wrapper header[data-navbar-header="true"]').length,
                tbFooter: document.querySelectorAll('#site-wrapper [data-elementor-type="footer"]').length,
                nativeFooter: document.querySelectorAll('footer.border-emerald-100').length
            })"""
        )
        if counts["nativeHdr"] != 1 or counts["tbFooter"] != 1 or counts["nativeFooter"] != 0:
            raise AssertionError(f"Expected native header + TB footer coexistence inside #site-wrapper: {counts}")
        goto_and_check(env, "/projects/cubic-string-light-urban-project/", viewport=DESKTOP)
        assert_no_runtime_errors(env, "T3-06 single project")
    finally:
        run_wp_helper(["set-tb-conditions", "--mode=ephemeral", f"--state={env.state_path}"])


def t3_07(env: E2EEnv) -> None:
    """F3 + F4 + F6: Editor Preview ?elementor-preview= + WC [products] + DeBloat."""
    wp_login_admin(env)
    goto_and_check(env, f"/?elementor-preview={env.fixture_id('page_default')}", viewport=DESKTOP)
    info = env.page.evaluate(
        """() => ({
            hasCompat: Array.from(document.querySelectorAll('link[rel="stylesheet"]')).some(l => l.href.includes('elementor-compat')),
            hasFonts: Array.from(document.querySelectorAll('link[rel="stylesheet"]')).some(l => l.href.includes('fonts.css')),
            hasWc: Array.from(document.querySelectorAll('link[rel="stylesheet"]')).some(l => l.href.includes('woocommerce')),
            wcNodes: document.querySelectorAll('.woocommerce').length
        })"""
    )
    if not (info["hasCompat"] and info["hasFonts"] and info["hasWc"] and info["wcNodes"] > 0):
        raise AssertionError(f"Editor preview asset/DeBloat check failed: {info}")
    assert_no_runtime_errors(env, "T3-07 preview")


def t3_08(env: E2EEnv) -> None:
    """F5 + F6 + F7: Elementor Inactive Baseline Regression across 14 live routes."""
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
        ("/category/news-and-events/", 200),
        ("/nonexistent-e2e-check-404/", 404),
    ]
    for route, status in routes:
        goto_and_check(env, route, expected_status=status, viewport=DESKTOP)
        assert_rtl_and_lang(env.page)
        assert_no_runtime_errors(env, f"T3-08 {route}")


def t3_09(env: E2EEnv) -> None:
    """F1 + F2 + F5: elementor_canvas + Dark BG + Nested Lists + Sticky."""
    goto_and_check(env, env.fixture_url("page_canvas"), viewport=DESKTOP)
    assert_canvas_isolation(env.page)
    bg = env.page.evaluate(
        "() => getComputedStyle(document.querySelector('.e2e-canvas-root')).backgroundColor"
    )
    if bg != "rgb(15, 23, 42)":
        raise AssertionError(f"Expected canvas dark bg rgb(15, 23, 42), got {bg!r}")
    assert_elementor_list_styles(env.page)
    assert_sticky_pins_on_scroll(env.page, ".e2e-canvas-sticky")


def t3_10(env: E2EEnv) -> None:
    """F3 + F4 + F5: Legacy TB Conditions + WooCommerce Cart/Checkout."""
    add_product_to_cart(env, "/product/arya/")
    goto_and_check(env, "/cart/", viewport=DESKTOP)
    if env.page.locator("form.woocommerce-cart-form").count() == 0:
        raise AssertionError("Cart form missing under Pro legacy TB conditions")
    goto_and_check(env, "/checkout/", viewport=DESKTOP)
    for sel in ("#customer_details", "#order_review", "#place_order"):
        if env.page.locator(sel).count() == 0:
            raise AssertionError(f"Checkout selector {sel} missing under Pro legacy TB conditions")
    assert_no_runtime_errors(env, "T3-10")


def get_tests() -> List[TestCase]:
    return [
        TestCase("T3-01", 3, "F1+F3+F5", "pro_legacy", "Pro Header + Full-Width + RTL Mobile 390x844", t3_01),
        TestCase("T3-02", 3, "F2+F5", "free", "Theme Fixed Header + Full-Width + Sticky Widget", t3_02),
        TestCase("T3-03", 3, "F1+F2+F3", "free", "Elementor Free + WC Archive/PDP + .ese-product-prose", t3_03),
        TestCase("T3-04", 3, "F2+F6", "free", "Blog Single: Non-Elementor TOC/.ese-prose vs Elementor", t3_04),
        TestCase("T3-05", 3, "F1+F3", "free", "Kit CSS + CTA Contrast + Vazirmatn + .eicon font", t3_05),
        TestCase("T3-06", 3, "F3+F5+F6", "pro_tb", "TB Footer + Native Header + projects CPT", t3_06),
        TestCase("T3-07", 3, "F3+F4+F6", "free", "Editor Preview + WC Widgets + DeBloat preservation", t3_07),
        TestCase("T3-08", 3, "F5+F6+F7", "baseline", "Elementor Inactive Baseline Regression across 14 routes", t3_08),
        TestCase("T3-09", 3, "F1+F2+F5", "free", "elementor_canvas + Dark BG + Nested Lists + Sticky", t3_09),
        TestCase("T3-10", 3, "F3+F4+F5", "pro_legacy", "Legacy TB Conditions + WC Cart/Checkout flow", t3_10),
    ]
