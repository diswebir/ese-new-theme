"""
Reusable opaque-box Playwright & CLI assertion helpers for ese-new-theme E2E suite.
"""

from __future__ import annotations

import json
import os
import subprocess
from dataclasses import dataclass, field
from pathlib import Path
from typing import Any, Callable, Dict, List, Optional

from playwright.sync_api import BrowserContext, Page, Response


THEME_DIR = Path(__file__).resolve().parents[2]
WP_HELPER = Path(__file__).resolve().parent / "wp_helper.php"


def run_wp_helper(args: List[str], check: bool = True) -> Dict[str, Any]:
    """Execute wp_helper.php CLI subcommand and parse JSON output."""
    cmd = ["php", str(WP_HELPER)] + args
    proc = subprocess.run(cmd, capture_output=True, text=True, encoding="utf-8", errors="replace")
    stdout = (proc.stdout or "").strip()
    stderr = (proc.stderr or "").strip()
    parsed: Dict[str, Any] = {}
    if stdout:
        try:
            parsed = json.loads(stdout)
        except json.JSONDecodeError:
            parsed = {"raw_stdout": stdout}
    if check and proc.returncode != 0:
        raise AssertionError(
            f"wp_helper {' '.join(args)} failed (rc={proc.returncode}): "
            f"stdout={stdout[:600]} stderr={stderr[:400]}"
        )
    parsed["_returncode"] = proc.returncode
    parsed["_stderr"] = stderr
    return parsed


@dataclass
class NetworkCollector:
    base_url: str
    console_errors: List[str] = field(default_factory=list)
    page_errors: List[str] = field(default_factory=list)
    server_errors: List[str] = field(default_factory=list)
    failed_assets: List[str] = field(default_factory=list)
    asset_responses: List[Dict[str, Any]] = field(default_factory=list)
    expected_404: bool = False

    def reset(self) -> None:
        self.console_errors.clear()
        self.page_errors.clear()
        self.server_errors.clear()
        self.failed_assets.clear()
        self.asset_responses.clear()
        self.expected_404 = False


def attach_collectors(page: Page, base_url: str) -> NetworkCollector:
    collector = NetworkCollector(base_url=base_url.rstrip("/"))

    def on_console(msg) -> None:
        if msg.type == "error":
            text = msg.text
            # Ignore favicon 404 console noise if browser auto-requests /favicon.ico
            if "favicon.ico" in text:
                return
            # Ignore Chromium's automatic main-document 404 console error when testing 404 routes
            if collector.expected_404 and "404 (Not Found)" in text:
                return
            collector.console_errors.append(text)

    def on_pageerror(err) -> None:
        collector.page_errors.append(str(err))

    def on_response(resp: Response) -> None:
        url = resp.url
        status = resp.status
        if status >= 500:
            collector.server_errors.append(f"{status} {url}")
        if url.startswith(collector.base_url):
            lower = url.split("?", 1)[0].lower()
            is_asset = lower.endswith((".css", ".js", ".woff2", ".woff"))
            if is_asset:
                collector.asset_responses.append({"url": url, "status": status})
                if status >= 400:
                    collector.failed_assets.append(f"{status} {url}")

    page.on("console", on_console)
    page.on("pageerror", on_pageerror)
    page.on("response", on_response)
    return collector


@dataclass
class E2EEnv:
    base_url: str
    mode: str
    context: BrowserContext
    page: Page
    collector: NetworkCollector
    fixtures: Dict[str, Any] = field(default_factory=dict)
    admin: Dict[str, Any] = field(default_factory=dict)
    snapshot_path: Optional[str] = None
    state_path: Optional[str] = None
    theme_dir: Path = THEME_DIR

    def url(self, path: str) -> str:
        if path.startswith("http://") or path.startswith("https://"):
            return path
        if not path.startswith("/"):
            path = "/" + path
        return self.base_url.rstrip("/") + path

    def fixture_url(self, key: str) -> str:
        fx = self.fixtures.get(key)
        if not fx or not fx.get("url"):
            raise AssertionError(f"Missing seeded fixture '{key}' in E2EEnv.fixtures")
        return str(fx["url"])

    def fixture_id(self, key: str) -> int:
        fx = self.fixtures.get(key)
        if not fx or not fx.get("id"):
            raise AssertionError(f"Missing seeded fixture ID '{key}' in E2EEnv.fixtures")
        return int(fx["id"])


@dataclass
class TestCase:
    id: str
    tier: int
    feature: str
    stage: str  # baseline | free | pro_legacy | pro_tb | static_full
    name: str
    fn: Callable[[E2EEnv], None]


def goto_and_check(
    env: E2EEnv,
    target: str,
    expected_status: Optional[int] = None,
    viewport: Optional[Dict[str, int]] = None,
    reset_collector: bool = True,
) -> Response:
    if viewport is not None:
        env.page.set_viewport_size(viewport)
    if reset_collector:
        env.collector.reset()
    env.collector.expected_404 = (expected_status == 404)
    url = env.url(target)
    resp = env.page.goto(url, wait_until="load", timeout=30000)
    if resp is None:
        raise AssertionError(f"Navigation returned None response for {url}")
    if expected_status is not None:
        if resp.status != expected_status:
            raise AssertionError(f"Expected HTTP {expected_status} for {url}, got {resp.status}")
    else:
        if resp.status >= 400:
            raise AssertionError(f"Expected HTTP < 400 for {url}, got {resp.status}")
    assert_no_php_errors_in_html(env.page, url)
    return resp


def assert_no_php_errors_in_html(page: Page, label: str = "") -> None:
    content = page.content()
    markers = [
        "Fatal error:",
        "Parse error:",
        "Uncaught Error:",
        "Uncaught TypeError:",
        "Call to undefined function",
    ]
    for m in markers:
        if m in content:
            raise AssertionError(f"PHP error marker '{m}' found in HTML for {label}")


def assert_no_runtime_errors(env: E2EEnv, label: str = "") -> None:
    if env.collector.server_errors:
        raise AssertionError(f"HTTP 5xx errors ({label}): {env.collector.server_errors}")
    if env.collector.page_errors:
        raise AssertionError(f"Uncaught pageerror ({label}): {env.collector.page_errors}")
    if env.collector.console_errors:
        raise AssertionError(f"Console errors ({label}): {env.collector.console_errors}")


def assert_assets_loaded(env: E2EEnv, label: str = "") -> None:
    if not env.collector.asset_responses:
        raise AssertionError(f"No CSS/JS/WOFF2 theme/site assets recorded for {label}")
    if env.collector.failed_assets:
        raise AssertionError(f"Failed assets ({label}): {env.collector.failed_assets}")


def assert_rtl_and_lang(page: Page) -> None:
    info = page.evaluate(
        "() => ({ dir: document.documentElement.getAttribute('dir'), lang: document.documentElement.getAttribute('lang') || '' })"
    )
    if info["dir"] != "rtl":
        raise AssertionError(f"Expected <html dir='rtl'>, got {info['dir']!r}")
    if not info["lang"].lower().startswith("fa"):
        raise AssertionError(f"Expected <html lang='fa*'>, got {info['lang']!r}")


def assert_vazirmatn_loaded(page: Page) -> None:
    res = page.evaluate(
        """async () => {
            await document.fonts.ready;
            const checked = document.fonts.check('16px Vazirmatn');
            const bodyFont = getComputedStyle(document.body).fontFamily;
            return { checked, bodyFont };
        }"""
    )
    if not res["checked"]:
        raise AssertionError(f"document.fonts.check('16px Vazirmatn') returned False (bodyFont={res['bodyFont']!r})")
    if "Vazirmatn" not in res["bodyFont"]:
        raise AssertionError(f"Expected Vazirmatn in body fontFamily, got {res['bodyFont']!r}")


def assert_no_horizontal_overflow(page: Page, label: str = "") -> None:
    metrics = page.evaluate(
        "() => ({ scrollWidth: document.documentElement.scrollWidth, innerWidth: window.innerWidth, clientWidth: document.documentElement.clientWidth })"
    )
    if metrics["scrollWidth"] > metrics["innerWidth"]:
        raise AssertionError(
            f"Horizontal overflow detected ({label}): scrollWidth={metrics['scrollWidth']} > innerWidth={metrics['innerWidth']}"
        )


def assert_cta_contrast(page: Page, selector: str = 'header[data-navbar-header="true"] a[data-cta-style]') -> None:
    data = page.evaluate(
        """(sel) => {
            const el = document.querySelector(sel);
            if (!el) return { found: false };
            const cs = getComputedStyle(el);
            const rect = el.getBoundingClientRect();
            return {
                found: true,
                visible: rect.width > 0 && rect.height > 0,
                color: cs.color,
                bgColor: cs.backgroundColor,
                bgImage: cs.backgroundImage,
                styleAttr: el.getAttribute('data-cta-style') || ''
            };
        }""",
        selector,
    )
    if not data["found"]:
        raise AssertionError(f"CTA element not found: {selector}")
    if not data["visible"]:
        raise AssertionError(f"CTA element is hidden at current viewport: {selector}")
    if data["color"] == "rgb(1, 133, 49)":
        raise AssertionError(f"CTA text color overridden by Elementor Kit green rgb(1, 133, 49): {data}")
    if data["styleAttr"] != "outline" and data["color"] != "rgb(255, 255, 255)":
        raise AssertionError(f"Expected white CTA text rgb(255, 255, 255), got {data['color']} ({data})")


def assert_nav_links_not_kit_green(page: Page) -> None:
    bad = page.evaluate(
        """() => {
            const selectors = [
                'header[data-navbar-header="true"] nav a',
                '#site-wrapper footer a'
            ];
            const violations = [];
            for (const sel of selectors) {
                for (const el of document.querySelectorAll(sel)) {
                    const cs = getComputedStyle(el);
                    if (cs.color === 'rgb(1, 133, 49)') {
                        violations.push({ sel, text: (el.textContent || '').trim().slice(0, 40), color: cs.color });
                    }
                }
            }
            return violations;
        }"""
    )
    if bad:
        raise AssertionError(f"Nav/Footer links overridden to Kit green rgb(1, 133, 49): {bad[:5]}")


def assert_heading_scale(page: Page, selector: str = "main#main-content h1", min_px: float = 28.0, min_weight: int = 700) -> None:
    data = page.evaluate(
        """(sel) => {
            const el = document.querySelector(sel);
            if (!el) return { found: false };
            const cs = getComputedStyle(el);
            return {
                found: true,
                fontSize: parseFloat(cs.fontSize),
                fontWeight: parseInt(cs.fontWeight, 10) || 400,
                text: (el.textContent || '').trim().slice(0, 50)
            };
        }""",
        selector,
    )
    if not data["found"]:
        raise AssertionError(f"Heading not found: {selector}")
    if data["fontSize"] < min_px:
        raise AssertionError(f"Heading {selector} fontSize={data['fontSize']}px < {min_px}px (Kit override?)")
    if data["fontWeight"] < min_weight:
        raise AssertionError(f"Heading {selector} fontWeight={data['fontWeight']} < {min_weight}")


def assert_body_bg_and_overflow_clip(page: Page, expected_bg: str = "rgb(246, 248, 247)", require_clip: bool = True) -> None:
    data = page.evaluate(
        "() => { const cs = getComputedStyle(document.body); return { bg: cs.backgroundColor, overflowX: cs.overflowX, font: cs.fontFamily }; }"
    )
    if expected_bg and data["bg"] != expected_bg:
        raise AssertionError(f"Expected body backgroundColor {expected_bg}, got {data['bg']}")
    if require_clip and data["overflowX"] != "clip":
        raise AssertionError(f"Expected body overflow-x: clip, got {data['overflowX']!r}")


def assert_fixed_header_clearance(page: Page) -> None:
    data = page.evaluate(
        """() => {
            const hdr = document.querySelector('header[data-navbar-header="true"]');
            const sec = document.querySelector('.elementor > .e-con, .elementor > .elementor-section, .elementor > div > .e-con');
            if (!hdr) return { ok: false, reason: 'No native header found' };
            if (!sec) return { ok: false, reason: 'No Elementor top section found' };
            const hRect = hdr.getBoundingClientRect();
            const sRect = sec.getBoundingClientRect();
            return {
                ok: true,
                headerBottom: hRect.bottom,
                sectionTop: sRect.top,
                bodyClasses: document.body.className
            };
        }"""
    )
    if not data["ok"]:
        raise AssertionError(data["reason"])
    if data["sectionTop"] < data["headerBottom"] - 2:
        raise AssertionError(
            f"First Elementor section top ({data['sectionTop']:.1f}) overlaps fixed header bottom ({data['headerBottom']:.1f})"
        )


def assert_sticky_pins_on_scroll(page: Page, sticky_selector: str = ".e2e-sticky-box") -> None:
    res = page.evaluate(
        """async (sel) => {
            const el = document.querySelector(sel);
            if (!el) return { found: false };
            const initialTop = el.getBoundingClientRect().top;
            window.scrollTo(0, 600);
            await new Promise(r => setTimeout(r, 150));
            const midY = window.scrollY;
            const midTop = el.getBoundingClientRect().top;
            window.scrollTo(0, 1100);
            await new Promise(r => setTimeout(r, 150));
            const lateY = window.scrollY;
            const lateTop = el.getBoundingClientRect().top;
            const pos = getComputedStyle(el).position;
            const bodyOverflowX = getComputedStyle(document.body).overflowX;
            window.scrollTo(0, 0);
            return { found: true, pos, bodyOverflowX, initialTop, midY, midTop, lateY, lateTop };
        }""",
        sticky_selector,
    )
    if not res["found"]:
        raise AssertionError(f"Sticky element not found: {sticky_selector}")
    if res["bodyOverflowX"] != "clip":
        raise AssertionError(f"Sticky requires body overflow-x: clip, got {res['bodyOverflowX']!r}")
    if res["lateY"] < 500:
        raise AssertionError(f"Page did not scroll enough for sticky test (scrollY={res['lateY']})")
    # When pinned, element's viewport top stays positive near top offset (not scrolled off-screen negative)
    if res["lateTop"] < -10 or res["lateTop"] > 260:
        raise AssertionError(
            f"Sticky element did not stay pinned on scroll: initialTop={res['initialTop']}, midTop={res['midTop']}, lateTop={res['lateTop']}, pos={res['pos']}"
        )


def assert_canvas_isolation(page: Page) -> None:
    data = page.evaluate(
        """() => ({
            headerCount: document.querySelectorAll('header[data-navbar-header="true"]').length,
            footerCount: document.querySelectorAll('footer').length,
            dotGridCount: document.querySelectorAll('.light-dot-grid').length,
            authModalCount: document.querySelectorAll('#ese-auth-modal').length,
            bodyClasses: Array.from(document.body.classList),
            bodyBg: getComputedStyle(document.body).backgroundColor
        })"""
    )
    if data["headerCount"] != 0:
        raise AssertionError(f"elementor_canvas leaked theme header (count={data['headerCount']})")
    if data["footerCount"] != 0:
        raise AssertionError(f"elementor_canvas leaked footer (count={data['footerCount']})")
    if data["dotGridCount"] != 0:
        raise AssertionError(f"elementor_canvas leaked .light-dot-grid ambient blobs (count={data['dotGridCount']})")
    if "bg-[#f6f8f7]" in data["bodyClasses"]:
        raise AssertionError("elementor_canvas body still carries bg-[#f6f8f7] class")


def assert_prose_non_leakage(page: Page) -> None:
    bad = page.evaluate(
        """() => {
            const issues = [];
            for (const img of document.querySelectorAll('.elementor img')) {
                const cs = getComputedStyle(img);
                if (cs.borderRadius === '24px' && cs.marginTop === '32px' && cs.marginBottom === '32px') {
                    issues.push({ tag: 'img', borderRadius: cs.borderRadius, marginTop: cs.marginTop });
                }
            }
            for (const tbl of document.querySelectorAll('.elementor .elementor-widget-text-editor table')) {
                const cs = getComputedStyle(tbl);
                if (cs.borderCollapse === 'collapse' && cs.borderRadius === '16px') {
                    issues.push({ tag: 'table', borderRadius: cs.borderRadius });
                }
            }
            return issues;
        }"""
    )
    if bad:
        raise AssertionError(f".ese-prose / .ese-product-prose leaked into .elementor widgets: {bad}")


def assert_elementor_list_styles(page: Page) -> None:
    data = page.evaluate(
        """() => {
            const ul = document.querySelector('.elementor-widget-text-editor ul');
            const ol = document.querySelector('.elementor-widget-text-editor ol');
            const nestedUl = document.querySelector('.elementor-widget-text-editor ul ul');
            const nestedOl = document.querySelector('.elementor-widget-text-editor ol ol');
            const read = (el) => {
                if (!el) return null;
                const cs = getComputedStyle(el);
                return {
                    listStyleType: cs.listStyleType,
                    padStart: parseFloat(cs.paddingInlineStart) || parseFloat(cs.paddingRight) || 0,
                    marginRight: parseFloat(cs.marginRight) || 0
                };
            };
            return { ul: read(ul), ol: read(ol), nestedUl: read(nestedUl), nestedOl: read(nestedOl) };
        }"""
    )
    if not data["ul"] or not data["ol"]:
        raise AssertionError(f"Expected ul & ol inside .elementor-widget-text-editor, got {data}")
    if data["ul"]["listStyleType"] == "none":
        raise AssertionError(f"Tailwind Preflight stripped ul list-style inside Elementor: {data['ul']}")
    if data["ol"]["listStyleType"] != "decimal":
        raise AssertionError(f"Expected decimal list-style on ol inside Elementor, got {data['ol']}")
    if data["nestedUl"] and data["nestedUl"]["listStyleType"] == "none":
        raise AssertionError(f"Nested ul lost list-style: {data['nestedUl']}")
    if data["nestedOl"] and data["nestedOl"]["listStyleType"] == "none":
        raise AssertionError(f"Nested ol lost list-style: {data['nestedOl']}")


def assert_inline_svg_visible(page: Page, selector: str = ".elementor-icon svg, .elementor-icon-list-icon svg") -> None:
    data = page.evaluate(
        """(sel) => {
            const svgs = Array.from(document.querySelectorAll(sel));
            return svgs.map(svg => {
                const r = svg.getBoundingClientRect();
                const cs = getComputedStyle(svg);
                return { width: r.width, height: r.height, display: cs.display };
            });
        }""",
        selector,
    )
    if not data:
        raise AssertionError(f"No Elementor icon SVGs matched selector: {selector}")
    for item in data:
        if item["display"] == "none" or item["width"] <= 0 or item["height"] <= 0:
            raise AssertionError(f"Elementor SVG invisible or broken: {item}")


def assert_eicon_font_preserved(page: Page) -> None:
    bad = page.evaluate(
        """() => {
            const els = document.querySelectorAll('.eicon, [class*="eicon-"], .fas, .fab, .far');
            const hits = [];
            for (const el of els) {
                const ff = getComputedStyle(el).fontFamily;
                if (ff && ff.toLowerCase().includes('vazirmatn')) {
                    hits.push({ cls: el.className, fontFamily: ff });
                }
            }
            return hits;
        }"""
    )
    if bad:
        raise AssertionError(f"Icon font overridden to Vazirmatn: {bad[:5]}")


def wp_login_admin(env: E2EEnv) -> None:
    username = env.admin.get("username")
    password = env.admin.get("password")
    if not username or not password:
        raise AssertionError("Ephemeral admin credentials missing in E2EEnv.admin")
    page = env.page
    page.goto(env.url("/wp-login.php"), wait_until="domcontentloaded", timeout=30000)
    page.fill("#user_login", str(username))
    page.fill("#user_pass", str(password))
    page.click("#wp-submit")
    page.wait_for_load_state("domcontentloaded", timeout=30000)
    if "wp-admin" not in page.url and "wp-login.php" in page.url:
        raise AssertionError(f"WP Admin login failed; stuck on {page.url}")


def add_product_to_cart(env: E2EEnv, product_path: str) -> None:
    goto_and_check(env, product_path)
    btn = env.page.locator('form.cart button[name="add-to-cart"], form.cart button.single_add_to_cart_button').first
    if btn.count() == 0:
        raise AssertionError(f"No add-to-cart button found on {product_path}")
    with env.page.expect_navigation(wait_until="load", timeout=30000):
        btn.click()
