"""v6.1.6 pins — mobile drawer must dock right in RTL and slide off its own edge."""

import os

THEME_DIR = os.environ.get("SANIRMA_THEME_DIR") or os.path.abspath(
    os.path.join(os.path.dirname(os.path.abspath(__file__)), "..", ".."))


def _read(rel):
    with open(os.path.join(THEME_DIR, rel), encoding="utf-8", newline="") as f:
        return f.read()


class TestDrawerDefaults:
    def test_schema_defaults_to_right_docked_drawer(self):
        s = _read("inc/options-schema.php")
        assert "'default' => 'drawer-start'," in s
        assert "'default' => 'drawer-end'," not in s

    def test_header_fallback_matches(self):
        h = _read("header.php")
        assert "sanirma_opt( 'mmenu_style', 'drawer-start' )" in h
        assert "sanirma_opt( 'mmenu_style', 'drawer-end' )" not in h

    def test_drawer_markup_still_gated_and_hidden(self):
        h = _read("header.php")
        assert 'class="sanirma-mobile-menu xl:hidden is-<?php echo esc_attr( $sanirma_mmenu ); ?>"' in h
        assert "sanirma_opt( 'mmenu_width', 320 ); ?>px\" hidden>" in h


class TestDrawerTransformFix:
    PANEL = ".sanirma-mobile-menu__panel"

    def test_theme_css_pins_both_dock_sides(self):
        c = _read("assets/css/theme.css")
        for rule in (
            '.sanirma-mobile-menu.is-drawer-end .sanirma-mobile-menu__panel { transform: translateX(100%); }',
            'html[dir="rtl"] .sanirma-mobile-menu.is-drawer-end .sanirma-mobile-menu__panel { transform: translateX(-100%); }',
            '.sanirma-mobile-menu.is-drawer-start .sanirma-mobile-menu__panel { transform: translateX(-100%); }',
            'html[dir="rtl"] .sanirma-mobile-menu.is-drawer-start .sanirma-mobile-menu__panel { transform: translateX(100%); }',
            '.sanirma-mobile-menu.is-open .sanirma-mobile-menu__panel { transform: none !important; }',
        ):
            assert c.count(rule) == 1, rule

    def test_src_matches_physics_for_future_builds(self):
        s = _read("assets/css/src/tailwind-input.css")
        assert 'html[dir="rtl"] .sanirma-mobile-menu__panel { transform: translateX(-100%); }' in s
        assert 'html[dir="rtl"] .sanirma-mobile-menu.is-drawer-start .sanirma-mobile-menu__panel { transform: translateX(100%); }' in s
        assert 'html[dir="rtl"] .sanirma-mobile-menu__panel { transform: translateX(100%); }' not in s


class TestDockMigration:
    def test_one_shot_migration_exists_and_is_guarded(self):
        s = _read("inc/options.php")
        assert "function sanirma_migrate_drawer_dock_616()" in s
        assert "get_option( 'sanirma_drawer_dock_616' )" in s
        assert "add_action( 'after_setup_theme', 'sanirma_migrate_drawer_dock_616', 20 );" in s

    def test_migration_only_flips_the_legacy_default(self):
        s = _read("inc/options.php")
        assert "\'drawer-end\' === $stored[\'mmenu_style\']" in s
        assert "$stored[\'mmenu_style\'] = \'drawer-start\';" in s
