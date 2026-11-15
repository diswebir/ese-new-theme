# erfansanat-pro — Architectural Rules

Custom WordPress theme for **عرفان صنعت اصفهان** ([erfansanat.com](https://erfansanat.com)).

- WordPress: **7.1.2**
- PHP: **8.4**
- Theme slug / directory: `erfansanat-pro`
- Text domain: `erfansanat-pro`
- Function / hook / option prefix: `esp_` / `esp-` / `ErfanSanatPro\`
- Options key: `esp_theme_options`
- Capability: `edit_theme_options`

These rules are mandatory. Do not violate them.

---

## 1. Classic PHP Theme Only (NO Block Theme / NO FSE)

- Never create `theme.json`.
- Never create block templates or `templates/*.html`.
- Use the classic PHP template hierarchy:
  - `header.php`
  - `footer.php`
  - `front-page.php`
  - `single-projects.php`
  - `woocommerce/single-product.php`
  - and other classic templates as needed
- PHP in `inc/` must be OOP, PSR-4 style classes.

---

## 2. Zero Plugin Bloat

This theme natively replaces (do not depend on these plugins):

- Elementor Pro
- JetEngine
- JetSmartFilters
- JetSearch
- JetTabs
- Variation Swatches
- WPC Product Quantity
- Custom hreflang plugins

---

## 3. Database 100% Backward Compatibility

Use the **exact** existing CPT slugs, taxonomy slugs, and `wp_postmeta` / `wp_termmeta` keys from the site blueprint so **zero data is lost** when plugins are deactivated.

Never “fix” misspellings.

### CPT

| CPT        | Rewrite    | Archive |
| ---------- | ---------- | ------- |
| `projects` | `projects` | `true`  |

### Taxonomies for `projects`

| Taxonomy       | Hierarchical |
| -------------- | ------------ |
| `project_type` | yes          |
| `city`         | yes          |

### Project Meta Keys

| Key                  | Notes                                    |
| -------------------- | ---------------------------------------- |
| `second-image`       |                                          |
| `three-image`        |                                          |
| `foure-image`        | Exact spelling (`foure`, not `four`)     |
| `five-image`         |                                          |
| `six-image`          |                                          |
| `finish-pro-time`    |                                          |
| `mortabet_mahsole_2` | Array of related WooCommerce product IDs |

### Product Meta Keys

| Key                    | Notes                                  |
| ---------------------- | -------------------------------------- |
| `gs1_id`               |                                        |
| `national_code`        |                                        |
| `hs_id`                |                                        |
| `isic_id`              |                                        |
| `cpc_id`               |                                        |
| `product_id`           |                                        |
| `zireonvan`            |                                        |
| `english_titl`         | Exact spelling (`titl`, not `title`)   |
| `before-sale-c`        |                                        |
| `true_sale`            | `'true'` or `'false'`                  |
| `product-catalog-file` | URL                                    |
| `galerry_produ`        | Comma-separated attachment IDs         |
| `project-ids`          | Array of related `projects` IDs        |
| `usage_countr`         | Array of `project_type` term IDs       |

### Product Repeater Meta Keys

Stored as associative arrays `item-0`, `item-1`, etc. (JetEngine-compatible format).

| Repeater                | Subfields                              |
| ----------------------- | -------------------------------------- |
| `product-feature`       | `add-new-feature`                      |
| `product-feature2_copy` | `add-new-feature`, `vaule_of_variable` |
| `usage_product`         | `add-new-usage`                        |
| `faq`                   | `name_question`, `answer_question`     |

### Taxonomy `product_cat` Term Meta Keys

| Key         | Notes                                            |
| ----------- | ------------------------------------------------ |
| `thumbnail` | Media ID                                         |
| `faq`       | Repeater with `name_question`, `answer_question` |

### Shared Meta Keys

Apply to Posts, Pages, Products, Projects, **and** Taxonomies:

| Key             | Notes        |
| --------------- | ------------ |
| `hrefmeta_en`   | Hreflang EN  |
| `hrefmeta_ar`   | Hreflang AR  |
| `hrefmeta_fa`   | Hreflang FA  |
| `number2-viewc` | View counter |
| `number-viewc`  | View counter |

---

## 4. Frontend Stack

- RTL Persian layout: force `lang="fa" dir="rtl"` on the storefront (`Appearance::languageAttributes`)
- Pixel-faithful skin from `static-mirror/` on `main`: compiled Tailwind in `assets/css/front.css`, vanilla engine in `assets/js/ese.js`, local Vazirmatn in `assets/fonts/`
- Brand tokens: background `#f6f8f7`, ink `#1e293b`, emerald `#00b140` / `#007d2d` (not gold)
- HTML chrome lives in `template-parts/ese/` and must keep the same classes / `data-*` hooks as the mirror
- `Storefront::rewrite()` maps relative `images/` and `*.html` onto the theme URI / pretty permalinks. It must **not** run a second global `assets/` replace after injecting `…/assets/images/` (that double-prefixes every image URL)
- Do not PHP-overwrite the header cart badge; `ese.js` owns it (empty cart stays the mirror `۳`)
- Hide the WP admin bar on the front; strip body classes to the three Tailwind utilities from the mirror
- Dequeue `wp-block-library`, global/classic styles, and WooCommerce storefront CSS so they cannot restyle the Tailwind skin
- Vanilla ES6+ JS — **zero jQuery** in custom scripts
- Menu location slugs **exactly**: `main-mega-menu`, `فهرست موبایل`, `landing`

---

## 5. No Placeholders

Always write complete, production-ready, sanitized, and escaped code.

- Sanitize all input.
- Escape all output.
- No dummy/lorem/TODO stubs in shipping code.
- No incomplete templates.
- Theme admin panel must cover every front-end capability.

---

## 6. Required WordPress Theme Files

A classic theme **must** ship these in the theme root:

| File              | Role                                                                 |
| ----------------- | -------------------------------------------------------------------- |
| `style.css`       | Theme headers (Name, URI, Author, Version, License, Text Domain, Requires PHP / WP) |
| `index.php`       | Last-resort template in the hierarchy                                |
| `functions.php`   | Bootstrap only — no business logic dumped here                       |
| `screenshot.png`  | Appearance → Themes thumbnail. **1200×900 PNG, 4:3**. Shows the real homepage look. No browser chrome, no ads, no third-party logos. |
| `header.php`      | `language_attributes()`, charset, viewport, `wp_head()`, `body_class()`, `wp_body_open()`, skip-link to `#primary` |
| `footer.php`      | `wp_footer()`, close `body`/`html`                                   |
| `comments.php`    | If comments are supported                                            |
| `searchform.php`  | `get_search_form()` / widgets                                        |
| `readme.txt`      | WordPress.org-style readme (description, changelog, copyright)       |
| `license.txt`     | GPL-2.0-or-later                                                     |
| `languages/`      | `load_theme_textdomain()` path + `.pot`                              |

Do **not** add: `theme.json`, `templates/*.html`, `parts/*.html`, FSE `patterns/` as the theme’s layout system.

---

## 7. Classic Template Hierarchy (must stay complete)

Required / expected PHP templates for this site:

- `index.php`, `front-page.php`, `home.php`, `page.php`, `single.php`, `singular` via those
- `archive.php`, `search.php`, `404.php`, `sidebar.php`
- `archive-projects.php`, `single-projects.php`, `taxonomy-city.php`, `taxonomy-project_type.php`
- `template-contact.php`, `template-landing.php`
- WooCommerce: `woocommerce/archive-product.php`, `single-product.php`, `content-product.php`, `content-single-product.php`, `taxonomy-product_cat.php`, plus `taxonomy-product_tag.php` in theme root
- `template-parts/card-post.php`, `card-product.php`, `card-project.php`

Every template that prints post content must call `the_content()` **and** `wp_link_pages()`.

Every archive that lists posts must paginate with `the_posts_pagination()` (never `query_posts()`).

---

## 8. WordPress Coding & Security (Theme Handbook)

Prefix everything: functions `esp_*`, classes `ErfanSanatPro\`, handles `esp-*`, options `esp_theme_options`, nonces `esp_*`, CPT already locked by blueprint.

- Guard every PHP file: `defined('ABSPATH') || exit;`
- `declare(strict_types=1);` in theme PHP
- Sanitize on the way in (`sanitize_text_field`, `sanitize_email`, `absint`, `wp_unslash`, `wp_kses`)
- Escape on the way out (`esc_html`, `esc_attr`, `esc_url`, `wp_kses_post`, `esc_html_e` / `esc_attr_e`)
- Nonce + capability on every admin / AJAX / `admin-post` handler
- Direct DB writes only through WP APIs (`update_post_meta`, `update_option`, `$wpdb` with prepared statements)
- Never `eval`, never `extract()`, never `query_posts()`
- After a secondary `WP_Query`, always `wp_reset_postdata()`
- Enqueue only via `wp_enqueue_style` / `wp_enqueue_script` — no hardcoded `<script>` / `<link>` in templates except `wp_head` / `wp_footer`
- Custom JS has **no jQuery dependency**
- `comment-reply` must load on singular posts when threaded comments are on
- Pingback `<link>` only when `pings_open()`
- Translation-ready: every user-facing string wrapped, text domain `erfansanat-pro`
- Accessibility: skip-link, `screen-reader-text`, visible `:focus`, form labels, `aria-*` on overlays
- Do not phone-home, track, or load remote admin analytics
- Do not bundle premium plugins or encrypted loaders
- GPL-2.0-or-later; third-party assets in the theme must be GPL-compatible and credited in `readme.txt`

This is a **client theme** (not WordPress.org directory). Custom CPT/metaboxes in the theme are allowed **because** they replace JetEngine with the existing keys. Do not add unrelated “plugin territory” (contact-form SaaS, page builders, backup tools).

---

## 9. Theme Supports (classic)

On `after_setup_theme`:

- `load_theme_textdomain( 'erfansanat-pro', …/languages )`
- `title-tag`, `post-thumbnails`, `automatic-feed-links`
- `html5` for search-form, comment-form, comment-list, gallery, caption, style, script, navigation-widgets
- `custom-logo`, `woocommerce`
- `$content_width`
- Register the three menu locations with the **exact** slugs above
- Do **not** add `block-templates` / `block-template-parts` / `core-block-patterns`

---

## 10. screenshot.png

- Path: theme root `/screenshot.png` (not in `assets/`)
- Size: **1200 × 900** pixels, PNG, 4:3
- Content: the live homepage look (header, hero, product/project cards, gold-on-ink industrial luxury)
- WordPress shows this on Appearance → Themes and in the Customizer
- No browser chrome, no “Elementor” badges, no lorem, no fake stock UI kits that do not match the theme

---

## Implementation Notes

- Theme directory: classic WordPress theme structure.
- Business logic: OOP PSR-4 classes under `inc/`.
- WooCommerce templates live under `woocommerce/` and must use existing product meta keys.
- Project templates must use existing CPT/taxonomy/meta keys.
- Repeaters must read/write JetEngine `item-N` associative array format.
- Do not restyle `assets/css/panel.css` / `assets/js/admin.js` unless the panel is broken.
