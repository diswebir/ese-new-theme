# rules.md — Engineering Rules & Data Contract for `erfansanat-pro`

> **Project:** Custom classic WordPress theme for **عرفان صنعت اصفهان** (https://erfansanat.com)
> **Theme slug:** `erfansanat-pro`
> **Target stack:** WordPress 7.1.2 · PHP 8.4 · RTL Persian (fa-IR) · Tailwind CSS · Vanilla ES6+ · Swiper.js
> **Status:** BINDING. These rules override convenience, personal preference, and "modern" defaults.
> Any change to this file must be deliberate and explicit — never silent.

---

## 1. Hard Architectural Constraints (non-negotiable)

### 1.1 100% Classic PHP Theme — NO Block Theme, NO FSE
- **NEVER** create `theme.json` block-based configuration, `templates/*.html`, `parts/*.html`, or any Full Site Editing artifact.
- **NEVER** register block templates (`register_block_template`, `block-templates` theme support, `wp_template` posts).
- Use the **classic PHP template hierarchy only**:
  `header.php`, `footer.php`, `front-page.php`, `archive-projects.php`, `single-projects.php`,
  `taxonomy-project_type.php`, `taxonomy-city.php`, `single-product.php` → overridden via
  `woocommerce/single-product.php`, `woocommerce/archive-product.php`, `woocommerce/content-product.php`, etc.
- Theme logic lives in **OOP, PSR-4-style PHP classes under `inc/`**, wired through a single
  namespaced autoloader, e.g. `ErfanSanat\Theme\…` → `inc/…`.
  - One class per file, file name == class name, `declare(strict_types=1);` at the top of every class file.
  - No procedural spaghetti in `functions.php` — `functions.php` is a bootstrap only (constants, autoload, `Theme::instance()->boot()`).
  - Hooks registered in `boot()` (or dedicated `register_hooks()` methods), never at file scope outside the bootstrap.
- PHP templates stay thin: **they render; classes provide data and logic.**

### 1.2 Zero Plugin Bloat — Native Replacements Required
The theme must natively replace, with no dependency on, the following:

| Legacy plugin dependency | Native replacement owned by this theme |
|---|---|
| Elementor Pro (templates, theme builder, widgets) | Classic PHP templates + reusable PHP partials/components in `template-parts/` |
| JetEngine (CPT, taxonomies, meta boxes, repeaters, listings) | `inc/PostTypes/`, `inc/Taxonomies/`, `inc/Meta/`, `inc/MetaBoxes/`, `inc/Repeaters/` |
| JetSmartFilters (AJAX filtering/archive filters) | Native WP_Query + `admin-ajax.php` / REST + vanilla JS filters |
| JetSearch (live search + results) | Native REST/AJAX search endpoint + vanilla JS |
| JetTabs (tabbed content) | Accessible ARIA tabs, vanilla ES6 |
| Variation Swatches (WooCommerce color/image swatches) | Native WooCommerce variation form hooks + JS swatch layer |
| WPC Product Quantity (min/max/step rules) | Native `woocommerce_quantity_input_args` + server-side validation |
| Custom hreflang plugin | Native `hrefmeta_en` / `hrefmeta_ar` / `hrefmeta_fa` → `<link rel="alternate" hreflang>` in `wp_head` |

- **No `plugins_loaded` hard dependencies.** If a legacy plugin is deactivated, nothing in the frontend may break.
- WooCommerce integration must degrade gracefully: guarded by `class_exists('WooCommerce')` / `function_exists` checks.
- Do **not** introduce a page builder, do **not** require ACF/JetEngine for data entry — meta boxes and repeaters are ours.

### 1.3 Database 100% Backward Compatibility — DO NOT INVENT SCHEMAS
The theme reads/writes **exactly** the CPT slugs, taxonomy slugs, `wp_postmeta` and `wp_termmeta` keys
already present in the production database blueprint. Zero data loss is required when legacy plugins are
deactivated. See [§2 Data Contract](#2-data-contract-exact-slugs--keys) for the frozen list.
- Never rename, "fix", re-case, or modernize a key — even apparent typos are **intentional and permanent**
  (`foure-image`, `galerry_produ`, `usage_countr`, `vaule_of_variable`, `english_titl`, `zireonvan`, `before-sale-c`, …).
- Never serialize/deserialize differently than the existing storage format (see repeater format below).
- Reads of unrelated legacy meta keys must not break the frontend (always `is_array()` / type-guard before use).

### 1.4 Frontend Stack
- **RTL Persian first** (`dir="rtl"`, `lang="fa-IR"`), logical CSS properties (`margin-inline-start`, …) over hard-coded left/right.
- **Tailwind CSS** for all styling — no scattered ad-hoc CSS; reusable component classes live in the Tailwind layer.
  Legacy/3rd-party CSS is scoped, never global-reset.
- **Vanilla ES6+ JavaScript, zero jQuery** in all theme-authored scripts (no `$`, no `jQuery`, no `wp-*` jQuery deps).
  `wp_enqueue_script` with proper dependency arrays, `defer`/`type="module"` where safe, and `wp_localize_script`/`wp_add_inline_script` for config.
- **Swiper.js** is the slider engine (projects, gallery, related products, category carousels). Honor RTL config (`dir="rtl"`).
- **UI/UX direction:** luxury industrial / corporate lighting — B2B catalog precision + B2C showroom warmth.
  Clean grids, generous whitespace, restrained palette, strong typographic hierarchy, subtle motion.

### 1.5 No Placeholders — Ever
- Always write **complete, production-ready, sanitized, and escaped** code.
- Forbidden: `// TODO`, `// ...`, `/* your code here */`, stub functions returning `null`, fake/demo content, lorem-ipsum data, hard-coded prices, commented-out logic, truncated loops.
- Every template/every class must be functional on first commit: correct escaping (`esc_html`, `esc_attr`, `esc_url`, `wp_kses_post`),
  sanitization on input (`sanitize_text_field`, `absint`, `wp_unslash`, `sanitize_key`, nonce + capability checks),
  and WordPress i18n for UI strings (`__( '…', 'erfansanat-pro' )`, text domain = theme slug).

---

## 2. Data Contract (exact slugs & keys — FROZEN)

### 2.1 Custom Post Type — `projects`

| Property | Value |
|---|---|
| Post type slug | `projects` |
| Rewrite slug | `projects` |
| `has_archive` | `true` |
| Public / queryable | `true` |

### 2.2 Taxonomies for `projects`

| Taxonomy slug | Type | Applies to |
|---|---|---|
| `project_type` | hierarchical (category-like) | `projects` |
| `city` | hierarchical (category-like) | `projects` |

### 2.3 Project Meta Keys (`wp_postmeta`, post type `projects`)

| Meta key | Type / format | Notes |
|---|---|---|
| `second-image` | attachment ID | Gallery image #2 |
| `three-image` | attachment ID | Gallery image #3 |
| `foure-image` | attachment ID | Gallery image #4 — **"foure" spelling is exact/protected** |
| `five-image` | attachment ID | Gallery image #5 |
| `six-image` | attachment ID | Gallery image #6 |
| `finish-pro-time` | string / date-ish | Project completion date/time label |
| `mortabet_mahsole_2` | array of WooCommerce product IDs | Related products (legacy JetEngine relation) — guard with `is_array()` / `wp_parse_id_list()` |

### 2.4 Product Meta Keys (WooCommerce `product`)

| Meta key | Type / format | Notes |
|---|---|---|
| `gs1_id` | string | GS1 identifier |
| `national_code` | string | National product code |
| `hs_id` | string | HS tariff code |
| `isic_id` | string | ISIC code |
| `cpc_id` | string | CPC code |
| `product_id` | string | Manufacturer/internal product code (not the WP post ID) |
| `zireonvan` | string | Sub-title / strapline under title |
| `english_titl` | string | English title — **`titl` spelling is exact/protected** |
| `before-sale-c` | string | Pre-sale / "before sale" content |
| `true_sale` | `'true'` \| `'false'` (string) | Feature flag; compare as string, never as bool |
| `product-catalog-file` | URL (string) | Catalog file URL |
| `galerry_produ` | comma-separated attachment IDs (string) | Product gallery — **`galerry` spelling is exact/protected**; parse with `wp_parse_id_list()` |
| `project-ids` | array of `projects` post IDs | Related projects |
| `usage_countr` | array of `project_type` term IDs | Usage countries/applications — array of term IDs |

### 2.5 Product Repeater Meta Keys (JetEngine-compatible format)

**Storage format (mandatory):** associative array keyed `item-0`, `item-1`, `item-2`, …,
each value an associative array of subfield keys. **Never** store as a flat list, JSON string, or `0,1,2` keys.

```php
// Canonical shape for e.g. product-feature
[
    'item-0' => [ 'add-new-feature' => '…' ],
    'item-1' => [ 'add-new-feature' => '…' ],
]
```

| Repeater meta key | Subfields (exact) |
|---|---|
| `product-feature` | `add-new-feature` |
| `product-feature2_copy` | `add-new-feature`, `vaule_of_variable` — **`vaule_of_variable` spelling is exact/protected** |
| `usage_product` | `add-new-usage` |
| `faq` | `name_question`, `answer_question` |

Rules:
- Admin meta boxes must write/save in this exact nested `item-N` structure (dynamic add/remove/reorder rows, re-indexed `item-0…item-N` on save).
- Frontend renderers must tolerate malformed/legacy rows (skip rows missing required subfields) without fatal errors or PHP notices.

### 2.6 `product_cat` Term Meta (`wp_termmeta`)

| Meta key | Type / format | Notes |
|---|---|---|
| `thumbnail` | attachment/media ID | Category thumbnail |
| `faq` | repeater (`item-N` → `name_question`, `answer_question`) | Same JetEngine-compatible repeater format as §2.5 |

### 2.7 Shared Meta Keys

Applies to **Posts, Pages, Products, Projects, and Taxonomies (term meta)**:

| Meta key | Type / format | Notes |
|---|---|---|
| `hrefmeta_en` | URL / string | English alternate link → `hreflang="en"` |
| `hrefmeta_ar` | URL / string | Arabic alternate link → `hreflang="ar"` |
| `hrefmeta_fa` | URL / string | Persian alternate link → `hreflang="fa"` |
| `number2-viewc` | integer (string in DB) | View counter #2 |
| `number-viewc` | integer (string in DB) | View counter #1 |

Rules:
- hreflang output is native (`wp_head`, `<link rel="alternate" hreflang="…" href="…">`) with `esc_url()`; skip empty/invalid entries.
- View counters increment server-side atomically enough for high traffic (no read-modify-write races where avoidable), and must never increment for bots/empty referrers where a lightweight guard is feasible.

---

## 3. Template Hierarchy (expected surface)

```
style.css                      # classic theme header only (+ Tailwind build output)
functions.php                  # bootstrap: constants, autoload, boot
header.php  footer.php  sidebar.php
front-page.php                 # B2B/B2C landing (hero, categories, projects, featured products)
archive-projects.php           # projects grid + JetSmartFilters-replacement filters
single-projects.php            # gallery, finish-pro-time, related products (mortabet_mahsole_2)
taxonomy-project_type.php
taxonomy-city.php
search.php  searchform.php  archive.php  index.php  404.php  page.php  single.php
woocommerce/
  archive-product.php
  content-product.php
  single-product.php           # spec tables (gs1/hs/isic/cpc...), repeaters, swatches, quantity rules
  taxonomy-product_cat.php
template-parts/                # reusable partials/components (cards, sliders, tabs, specs, faq)
inc/                           # PSR-4 classes: PostTypes, Taxonomies, Meta, Repeaters, Views, Assets,
                               # Hreflang, Search, Filters, Tabs, Swatches, Quantity, Woo, Helpers
assets/                        # src + built css/js, images (tailwind.config.js, package.json)
languages/                     # .pot/.po/.mo for text domain `erfansanat-pro`
```

- WooCommerce overrides live under `/woocommerce/` and must use **`woocommerce_content()`-free, core-hook-respecting markup** (never fork core templates blindly — extend via hooks where possible).
- Every query uses `WP_Query` with correct args, `'no_found_rows' => true` where pagination is not needed, and **never** `query_posts()`.

---

## 4. Coding Standards & Security Baseline

- **PHP:** WordPress Coding Standards, PHP 8.4 compatible — typed properties/params/returns, no deprecated dynamic properties, strict types in class files. No `extract()`, no `eval()`, no `create_function()`, no suppressed errors (`@`).
- **OOP/PSR-4:** namespaced classes, single responsibility, dependency-free (no Composer runtime deps in the theme unless already vendored).
- **Security:** every `$_GET`/`$_POST`/`$_REQUEST` access → nonce check + capability check + sanitize; every output → context-appropriate escape. AJAX via `wp_ajax_*`/`wp_ajax_nopriv_*` with `check_ajax_referer()`. REST routes with `permission_callback` always set.
- **Performance:** enqueue only what the view needs (conditional asset loading per template), images via `wp_get_attachment_image()` with correct `sizes`/`loading`, no N+1 meta loops (batch with `update_meta_cache()` / `get_post_meta` once per loop), object-cache-friendly.
- **Accessibility:** semantic landmarks, skip link, focus-visible styles, keyboard-operable sliders/tabs/accordions (ARIA patterns), color contrast AA.
- **i18n:** every user-facing string translatable with the `erfansanat-pro` text domain; RTL string handling verified.
- **Zero jQuery** in theme-authored JS; theme must not `wp_enqueue_script('jquery')` for its own features.

---

## 5. Definition of Done (per feature / per PR)

1. Classic PHP templates only — no `theme.json`, no `templates/*.html`, no block API.
2. Data reads/writes use the **exact** keys from §2 — no new meta key names, no renamed slugs.
3. All output escaped, all input sanitized, all forms/REST/AJAX nonce- and capability-guarded.
4. No placeholder code, no TODOs, no dead stubs — fully working on first commit.
5. Zero jQuery; Tailwind classes (no stray CSS); RTL-correct; mobile-first responsive.
6. Works with Elementor/JetEngine/JetSmartFilters/JetSearch/JetTabs/Swatch plugins **deactivated**.
7. Legacy DB data renders identically after plugin deactivation (spot-check: projects gallery, product specs, repeaters, FAQs, hreflang, view counters).
8. PHP 8.4 clean: no notices/warnings/deprecations in `WP_DEBUG` on the touched screens.

---

## 6. Change Control

- This file is the single source of truth for architecture and the database contract.
- New meta keys may only be **added** (never replace legacy ones), must be namespaced/justified, and must be recorded here in the same commit.
- Any deviation from these rules requires an explicit written decision appended below with date + rationale.

### Decision Log

| Date | Decision | Rationale |
|---|---|---|
| 2026-10-14 | Initial ruleset committed as `rules.md` | Bootstrap of `erfansanat-pro` theme architecture & frozen data contract |

### Native quantity-rule extension (2026-10-14)

The blueprint contains no WPC Product Quantity keys. To avoid guessing or overwriting
unknown plugin data, the native replacement uses three **additional, optional**
`product` post-meta keys (positive integers): `_erfansanat_qty_min`,
`_erfansanat_qty_max`, `_erfansanat_qty_step`. Empty/zero maximum means no additional
cap; minimum and step default to 1. Variation values inherit from the parent when
absent. Step is measured from the minimum. WooCommerce stock and sold-individually
constraints continue to apply. Rules are entered in the native product meta box and
validated on add-to-cart, cart update and checkout. Existing WPC settings are not
automatically migrated: their actual keys must be supplied before a migration can be
written. No legacy key is changed or removed.

| Date | Decision | Rationale |
|---|---|---|
| 2026-10-14 | Add the three optional `_erfansanat_qty_*` keys above | Provide editable native rules without inventing a legacy WPC schema or altering any frozen key. |

### Reference fidelity decision (2026-10-14)

The user has designated `static-mirror/` on `main` (audited revision
`3eca7ea458ca79e59eb9eb5641c0a2e67a7f14eb`) as the visual reference. Its light
`#f6f8f7` canvas, custom green/emerald palette, two-tier fixed header, notched hero
and light footer supersede the earlier implementation's graphite/gold styling.
Reference editorial copy and local media are reused in classic PHP partials;
project/product/post listings remain database-driven. Static demo carts, reviews,
prices and success-only form handlers are **not** production data or business logic.
No frozen CPT/taxonomy/meta key changes as part of this visual alignment.
