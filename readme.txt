=== عرفان صنعت پرو ===
Contributors: erfansanat
Requires at least: 6.4
Tested up to: 7.1
Requires PHP: 8.1
Stable tag: 1.5.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Tags: rtl-language-support, woocommerce, custom-menu, featured-images, full-width-template, theme-options, translation-ready

Classic PHP theme for عرفان صنعت اصفهان — industrial and architectural lighting. Replaces Elementor Pro, JetEngine, JetSearch, JetTabs, Variation Swatches, and custom hreflang plugins while keeping existing meta keys.

== Description ==

Erfan Sanat Pro is a classic (non-FSE) WordPress + WooCommerce theme.

* RTL Persian storefront
* Native projects CPT (`projects`) with `project_type` and `city`
* JetEngine-compatible meta keys and repeaters (exact spellings)
* Theme options panel for every front-end capability
* Native product gallery, quantity, swatches, live search, hreflang

This is a client theme. Do not install it on a site that still relies on Elementor / JetEngine for the same data — the theme reads the existing keys directly.

== Installation ==

1. Copy the theme folder to `wp-content/themes/erfansanat-pro`.
2. Activate it under Appearance → Themes (the 1200×900 `screenshot.png` is the thumbnail).
3. WooCommerce must be active for the shop templates.
4. Configure عرفان صنعت → پنل قالب.
5. Assign menus to `main-mega-menu`, `فهرست موبایل`, and `landing`.

== Frequently Asked Questions ==

= Is this a block theme? =

No. Classic PHP hierarchy only. No `theme.json`, no `templates/*.html`.

= Will existing product / project meta survive? =

Yes. Keys such as `foure-image`, `english_titl`, `galerry_produ`, `vaule_of_variable`, `usage_countr`, and `mortabet_mahsole_2` are used as-is.

== Changelog ==

= 1.5.3 =
* Inner storefront URLs (`/blog/`, `/about/`, `/contact/`, …) print the locked fragment from the request path first, before the WP query.
* Theme version is in `<meta name="erfansanat-pro">` so uploads can be verified from view-source.

= 1.5.2 =
* Inner pages always print a `<main>` (locked fragment, then a designed fallback). Seeding no longer runs on the front-end request.
* Admin notice if `template-parts/ese/*.html` is missing after upload.

= 1.5.1 =
* After activate, storefront URLs (about, contact, services, blog, licenses, …) print the locked skin even when the WordPress page is empty, uses an Elementor/Jet template, or lives at a Persian/alias slug.
* `/blog/` as a normal page (not the posts index) no longer renders a blank article; live archive cards use the card-light skin.
* Header search wraps in a GET form even if `name="s"` is already on the input. Empty catalog pages are filled on seed and builder page templates are detached.

= 1.5.0 =
* Theme activation now seeds missing pages, WooCommerce endpoints, reading settings and an empty menu.
* Known Persian slugs, card styles, inquiry CTAs, contact mail (email + product), account inquiries and purchase prices on live PDPs all apply.
* Storefront stays `lang="fa" dir="rtl"` so an English WordPress install cannot flip the locked skin to LTR.

= 1.4.0 =
* Known storefront URLs (about, contact, services, …) render from the theme skin even when the WordPress page is missing.
* Admin tool “درون‌ریزی محتوای خام” creates those pages with extracted text and photos, WooCommerce pages, reading settings, and an optional menu.

= 1.3.0 =
* Cart, checkout, login/register, and a My Account dashboard with optional inquiries endpoint.
* Per-product inquiry vs online purchase (`shop.commerce_mode` + `_esp_commerce`), configurable in the panel and product editor.
* Projects archive filters (type, city, search) work like the shop chips; combined filters via AJAX when live chips are on.
* Three opt-in card styles (light / compact / editorial) for products and projects. Default remains the locked light card.

= 1.2.0 =
* Production release: WordPress admin chrome stays visible on the theme panel, section save is AJAX, and panel options bind into the live skin.
* Home section toggles, contact map coordinates, legal footer links, and company identifiers now affect the storefront when set.

= 1.1.0 =
* Professional admin panel UI for form inputs, media upload, gallery, file picker, and repeater add/remove/duplicate.
* Section jump chips, sidebar filter, dashboard map, and mobile section drawer so every panel section is one click away.

= 1.0.0 =
* Initial production theme.

== Copyright ==

Erfan Sanat Pro WordPress Theme, Copyright 2026 عرفان صنعت اصفهان
Erfan Sanat Pro is distributed under the terms of the GNU GPL v2 or later.

This theme bundles no minified third-party libraries without source.
Front-end scripts are vanilla ES6 in `assets/js/front.js`.
Optional font: Vazirmatn via fonts.bunny.net when selected in the panel.
