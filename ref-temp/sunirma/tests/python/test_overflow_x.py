"""
test_overflow_x.py — horizontal-scroll root-fix pins (2026-09-06).

Bug: some pages (contact full-width map, alignfull blocks) scrolled horizontally
on mobile/responsive — most visible with the sticky bottom bar (fixed + backdrop-
filter composite outside the body's clip). Root cause: vw widths include the
vertical scrollbar (overshoot), and the only containment was body{overflow-x:
hidden}, which turns body into a scroll container (sticky-killer) and is
unreliable on WebKit for touch panning.

Fix: html{overflow-x:clip} + overscroll-behavior-x:none; map--full sizes to its
already-full-bleed parent (width:100%, no vw math); body keeps clip with a
hidden fallback. These pins stop a future cleanup from silently reverting it.
"""
import os
import re

THEME_DIR = os.environ.get("SANIRMA_THEME_DIR") or os.path.abspath(
    os.path.join(os.path.dirname(os.path.abspath(__file__)), "..", ".."))


def _theme(rel):
    with open(os.path.join(THEME_DIR, rel), encoding="utf-8", newline="") as f:
        return f.read()


def _html_rule(css):
    m = re.search(r"html\s*\{[^}]*overflow-x[^}]*\}", css)
    return m.group(0) if m else ""


class TestOverflowContainment:
    def test_html_clips_with_fallback_order(self):
        rule = _html_rule(_theme("assets/css/theme.css"))
        assert rule, "theme.css must contain an html overflow-x containment rule"
        assert "hidden" in rule and "clip" in rule, "hidden fallback + clip required"
        assert rule.index("hidden") < rule.index("clip"), "hidden must precede clip"
        assert "overscroll-behavior-x: none" in rule, "iOS rubber-band guard missing"

    def test_body_uses_clip_with_fallback(self):
        m = re.search(r"body\s*\{[^}]*overflow-x[^}]*\}", _theme("assets/css/theme.css"))
        assert m, "body must keep its overflow-x rule"
        rule = m.group(0)
        assert rule.index("hidden") < rule.index("clip"), "fallback order broken in body rule"

    def test_map_full_has_no_vw_math(self):
        m = re.search(r"\.sanirma-map--full\s*\{[^}]*\}", _theme("assets/css/theme.css"), re.DOTALL)
        assert m, ".sanirma-map--full block missing"
        block = m.group(0)
        assert "100vw" not in block and "50vw" not in block, "vw on a full-bleed child overflows by the scrollbar width (original bug)"
        assert "width: 100%" in block, "map--full must size to its already-full-bleed parent section"
        assert "margin-inline: 0" in block, "no negative vw margins on map--full"

    def test_only_alignfull_keeps_vw(self):
        css = _theme("assets/css/theme.css")
        lines = [l.strip() for l in css.splitlines() if "100vw" in l and not l.strip().startswith(("*", "/*"))]
        assert len(lines) == 1, f"exactly one functional 100vw line expected (alignfull), got: {lines}"
        assert ".alignfull" in lines[0], "the only surviving 100vw use must be .alignfull (needs the trick inside constrained content)"
        assert ".alignfull" in lines[0] and "calc(50% - 50vw)" in lines[0]

    def test_mobile_bar_grid_stays_shrinkable(self):
        src = _theme("assets/css/src/tailwind-input.css")
        m = re.search(r"\.sanirma-mobile-bar\s*\{[^}]*grid-template-columns[^}]*\}", src, re.DOTALL)
        assert m, "bar grid rule missing from tailwind source"
        assert "minmax(0, 1fr)" in m.group(0), "bar columns must stay minmax(0,1fr) or long labels overflow horizontally"
