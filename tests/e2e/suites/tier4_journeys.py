"""
Tier 4: Real-World End-to-End User Journeys (5 Multi-Step Journeys — T4-01..T4-05).
"""

from __future__ import annotations

from typing import List

from assertions import (
    E2EEnv,
    TestCase,
    add_product_to_cart,
    assert_canvas_isolation,
    assert_cta_contrast,
    assert_elementor_list_styles,
    assert_fixed_header_clearance,
    assert_inline_svg_visible,
    assert_no_horizontal_overflow,
    assert_no_runtime_errors,
    assert_rtl_and_lang,
    assert_sticky_pins_on_scroll,
    assert_vazirmatn_loaded,
    goto_and_check,
    run_wp_helper,
)

DESKTOP = {"width": 1440, "height": 900}
MOBILE = {"width": 390, "height": 844}


def t4_01(env: E2EEnv) -> None:
    """Homepage Browsing, CTA Contrast & Mobile Menu Interaction (Desktop + Mobile, Elementor Free)."""
    goto_and_check(env, "/", viewport=DESKTOP)
    assert_rtl_and_lang(env.page)
    assert_vazirmatn_loaded(env.page)
    assert_no_horizontal_overflow(env.page, "T4-01 desktop /")
    assert_cta_contrast(env.page)

    if env.page.locator("h1.ese-hero-glass-title").count() == 0:
        raise AssertionError("Homepage hero h1.ese-hero-glass-title missing")
    cats = env.page.locator("#home1-categories a.card-light")
    if cats.count() < 4:
        raise AssertionError(f"Expected category cards in #home1-categories, got {cats.count()}")

    cats.first.click()
    env.page.wait_for_load_state("domcontentloaded", timeout=30000)
    assert_no_runtime_errors(env, "T4-01 category click")

    goto_and_check(env, "/", viewport=MOBILE)
    assert_no_horizontal_overflow(env.page, "T4-01 mobile /")
    env.page.click('button[data-mobile-toggle="true"]')
    env.page.wait_for_timeout(150)
    if env.page.evaluate("() => document.body.style.overflow") != "hidden":
        raise AssertionError("Mobile menu failed to lock body scroll")
    acc = env.page.locator('button[data-mobile-acc-btn="products"]')
    if acc.count() > 0:
        acc.click()
        env.page.wait_for_timeout(100)
    env.page.click('button[data-mobile-close="true"]')
    env.page.wait_for_timeout(150)
    if env.page.evaluate("() => document.body.style.overflow") != "":
        raise AssertionError("Mobile menu close did not unlock body scroll")
    assert_no_runtime_errors(env, "T4-01 mobile drawer")


def t4_02(env: E2EEnv) -> None:
    """Persian RTL Landing Page in Elementor Full Width (elementor_header_footer)."""
    url = env.fixture_url("page_fullwidth")
    goto_and_check(env, url, viewport=DESKTOP)
    assert_rtl_and_lang(env.page)
    assert_vazirmatn_loaded(env.page)
    classes = env.page.evaluate("() => Array.from(document.body.classList)")
    if "elementor-template-full-width" not in classes or "es-has-fixed-header" not in classes:
        raise AssertionError(f"Missing expected Full-Width fixed-header body classes: {classes}")
    assert_fixed_header_clearance(env.page)
    assert_sticky_pins_on_scroll(env.page, ".e2e-sticky-box")
    assert_elementor_list_styles(env.page)
    assert_inline_svg_visible(env.page, ".elementor-icon svg, .elementor-icon-list-icon svg, .elementor-icon i")
    assert_no_horizontal_overflow(env.page, "T4-02 desktop")

    goto_and_check(env, url, viewport=MOBILE)
    assert_no_horizontal_overflow(env.page, "T4-02 mobile")
    assert_no_runtime_errors(env, "T4-02")


def t4_03(env: E2EEnv) -> None:
    """Standalone Promotional Page in Elementor Canvas (elementor_canvas)."""
    url = env.fixture_url("page_canvas")
    for vp_name, vp in (("desktop", DESKTOP), ("mobile", MOBILE)):
        goto_and_check(env, url, viewport=vp)
        assert_canvas_isolation(env.page)
        bg = env.page.evaluate("() => getComputedStyle(document.querySelector('.e2e-canvas-root')).backgroundColor")
        if bg != "rgb(15, 23, 42)":
            raise AssertionError(f"Canvas background #0f172a mismatch ({vp_name}): {bg!r}")
        assert_no_horizontal_overflow(env.page, f"T4-03 {vp_name}")
        assert_no_runtime_errors(env, f"T4-03 {vp_name}")


def t4_04(env: E2EEnv) -> None:
    """WooCommerce E2E Purchase Flow: Shop -> PDP -> Add to Cart -> Cart -> Checkout."""
    env.context.clear_cookies()
    goto_and_check(env, "/shop/", viewport=DESKTOP)
    assert_no_runtime_errors(env, "T4-04 /shop/")

    add_product_to_cart(env, "/product/ilumina-lighting-element/")
    if env.page.locator(".woocommerce-message").count() == 0:
        raise AssertionError("Expected .woocommerce-message after adding product 7140")

    add_product_to_cart(env, "/product/arya/")
    goto_and_check(env, "/cart/", viewport=DESKTOP)
    if env.page.locator("form.woocommerce-cart-form").count() == 0:
        raise AssertionError("Cart form missing on /cart/")
    rows = env.page.locator("form.woocommerce-cart-form tr.cart_item").count()
    if rows < 1:
        raise AssertionError(f"Expected >= 1 cart item row on /cart/, got {rows}")

    goto_and_check(env, "/checkout/", viewport=DESKTOP)
    if "/cart" in env.page.url:
        raise AssertionError("Unexpected redirect back to /cart/ when cart has items")
    for sel in ("form.woocommerce-checkout", "#customer_details", "#order_review", "#place_order"):
        if env.page.locator(sel).count() == 0:
            raise AssertionError(f"Checkout element {sel} missing")
    assert_no_horizontal_overflow(env.page, "T4-04 checkout")
    assert_no_runtime_errors(env, "T4-04 checkout")


def t4_05(env: E2EEnv) -> None:
    """Blog & projects CPT Navigation + Search + 404 Handling (Pro TB Active & Empty Fallback)."""
    # 1. With ephemeral Pro TB active
    goto_and_check(env, "/blog/", viewport=DESKTOP)
    if env.page.locator('[data-elementor-type="archive"]').count() == 0:
        raise AssertionError("Pro TB archive did not render on /blog/")
    goto_and_check(env, "/projects/", viewport=DESKTOP)
    assert_rtl_and_lang(env.page)
    goto_and_check(env, "/?s=test", viewport=DESKTOP)
    assert_no_runtime_errors(env, "T4-05 search Pro TB")
    goto_and_check(env, "/nonexistent-e2e-check-404/", expected_status=404, viewport=DESKTOP)

    # 2. Empty {} TB conditions -> clean fallback to native theme templates
    run_wp_helper(["set-tb-conditions", "--mode=empty"])
    try:
        goto_and_check(env, "/blog/", viewport=DESKTOP)
        goto_and_check(env, "/fiber-optic-opening-khomeinishahr-1405/", viewport=DESKTOP)
        if env.page.locator('nav[aria-label*="فهرست"]').count() == 0 or env.page.locator(".ese-prose").count() == 0:
            raise AssertionError("Native blog single fallback lost TOC/.ese-prose when TB conditions empty")

        goto_and_check(env, "/projects/", viewport=DESKTOP)
        goto_and_check(env, "/city/%D8%A7%D8%B5%D9%81%D9%87%D8%A7%D9%86/", viewport=DESKTOP)
        goto_and_check(env, "/projects/cubic-string-light-urban-project/", viewport=DESKTOP)
        goto_and_check(env, "/?s=test", viewport=DESKTOP)
        goto_and_check(env, "/nonexistent-e2e-check-404/", expected_status=404, viewport=DESKTOP)
        if env.page.locator(".ese-404-hero").count() == 0:
            raise AssertionError("Native 404 fallback (.ese-404-hero) did not render when TB conditions empty")
        assert_no_runtime_errors(env, "T4-05 empty TB fallback")
    finally:
        if env.state_path:
            run_wp_helper(["set-tb-conditions", "--mode=ephemeral", f"--state={env.state_path}"])


def get_tests() -> List[TestCase]:
    return [
        TestCase("T4-01", 4, "F1+F3+F5+F8", "free", "Homepage Browsing, CTA Contrast & Mobile Menu Journey", t4_01),
        TestCase("T4-02", 4, "F1+F2+F3+F5+F8", "free", "Persian RTL Full-Width Elementor Landing Page Journey", t4_02),
        TestCase("T4-03", 4, "F1+F2+F5+F8", "free", "Standalone Dark Elementor Canvas Promo Page Journey", t4_03),
        TestCase("T4-04", 4, "F1+F2+F3+F4+F6+F8", "pro_legacy", "WooCommerce Purchase Flow: Shop -> PDP -> Cart -> Checkout", t4_04),
        TestCase("T4-05", 4, "F3+F5+F6+F8", "pro_tb", "Blog, projects CPT, Search & 404 (Pro TB + Native Fallback)", t4_05),
    ]
