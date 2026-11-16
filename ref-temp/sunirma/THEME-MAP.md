# THEME-MAP.md — Sanirma (Sunirma Solar) WordPress Theme

**Purpose of this file:** a single, self-contained map of the entire theme so that any AI agent
(or new chat session) can read **this one file** and immediately understand where everything lives,
how the pieces relate, and what must be updated when code changes. It is the *source of truth for
orientation*; the code remains the source of truth for behaviour.

> **Maintenance contract — read this first.**
> Whenever you add / rename / delete a function, option key, post type, meta key, AJAX action,
> template file, CSS class, JS module, admin tab, or hook in this theme, you **must** update the
> corresponding section of this file in the same change. Section 21 (*Update Checklist*) lists the
> exact sections to touch for each kind of change. Stale entries here are the single biggest source
> of wasted agent time — several sections in `AGENTS.md`, `README.md` and `PROJECT_MAP.md` have
> already drifted (see §20).

**Last verified against source:** 2026-10-20 · **Theme version at verification:** `6.3.0`

---

## Table of contents

| § | Section |
|---|---|
| 1 | [Quick facts](#1-quick-facts) |
| 2 | [Directory tree](#2-directory-tree) |
| 3 | [Bootstrap & load order](#3-bootstrap-load-order) |
| 4 | [Template hierarchy](#4-template-hierarchy) |
| 5 | [Options system](#5-options-system) |
| 6 | [Admin tabs & field engine](#6-admin-tabs-field-engine) |
| 7 | [Palettes, colors & CSS variables](#7-palettes-colors-css-variables) |
| 8 | [Typography & fonts](#8-typography-fonts) |
| 9 | [Post types, taxonomies & meta keys](#9-post-types-taxonomies-meta-keys) |
| 10 | [SEO engine](#10-seo-engine) |
| 11 | [Forms & lead capture](#11-forms-lead-capture) |
| 12 | [Cart & WooCommerce](#12-cart-woocommerce) |
| 13 | [Assets: CSS, JS, fonts](#13-assets-css-js-fonts) |
| 14 | [AJAX action registry](#14-ajax-action-registry) |
| 15 | [Option key → consumer map](#15-option-key-consumer-map) |
| 16 | [Data-flow diagrams](#16-data-flow-diagrams) |
| 17 | [Demo content importer](#17-demo-content-importer) |
| 18 | [Testing](#18-testing) |
| 19 | [Conventions & security rules](#19-conventions-security-rules) |
| 20 | [Known drift & dead code](#20-known-drift-dead-code) |
| 21 | [Update checklist](#21-update-checklist) |
| 22 | [Reference file changelog](#22-reference-file-changelog) |

---

## 1. Quick facts

| Item | Value |
|---|---|
| Theme name | `Sanirma Solar` (header slug `sunirma`) |
| Version (code) | **6.3.0** — `functions.php:11` (`SANIRMA_VERSION`) and `style.css:7` (`Version:`) |
| Text domain | `sanirma` (registered; project not yet translation-ready) |
| Direction | **RTL-first, fa-IR** — `<html dir="rtl">` is hard-coded in `header.php:13` |
| Requires | PHP 7.4+, WordPress 6.0+ (tested to 6.7) |
| Parent theme | none |
| WooCommerce | **soft dependency** — every WC call is gated by `sanirma_wc_active()` |
| External requests | **zero by default** — fonts/avatars/emoji self-hosted; the only exceptions are admin-configured URLs and the demo importer's Pexels image fetches |
| Admin panel | 20 tabs, **95 panels, 686 option keys** (all unique) |
| File counts | 87 PHP · 4 JS · 8 CSS · 21 MD · 3 JSON · 11 woff2 |

### Source layout at a glance

| Layer | Location | Size |
|---|---|---|
| Bootstrap | `functions.php` | 53 lines |
| Core PHP (`inc/`) | 30 files | ~11 500 lines |
| Admin PHP (`inc/admin/`) | 5 files | ~2 360 lines |
| Templates (root + `templates/` + `template-parts/`) | 48 files | — |
| WooCommerce overrides | `woocommerce/` | 5 files |
| Option schema | `inc/options-schema.php` | 2 183 lines / 246 KB |
| Front-end JS | `assets/js/` | 4 files / ~2 000 lines |
| CSS (source + compiled) | `assets/css/` | 8 files |

### The nine answers you actually need

| Question | Answer | File |
|---|---|---|
| What is loaded, and in what order? | 21 `require_once` + 6 admin-only | `functions.php` |
| Where does every admin setting live? | One option row, `wp_options['sanirma_options']` | `inc/options-schema.php` |
| How do I read a setting in a template? | `sanirma_opt('key')` / `sanirma_is_on('key')` / `sanirma_rows('key')` | `inc/options.php` |
| Where do colors come from? | Palette → 25 color options → WCAG-safe `--snr-*` vars | `inc/color.php` + `inc/dynamic-css.php` |
| Where is the front page assembled? | `front-page.php` loops `sec_order` over `template-parts/home/*` | `front-page.php` |
| Where is the loan page? | `templates/template-loan.php` + the `loan` admin tab | `templates/template-loan.php` |
| Where do lead submissions land? | `sanirma_lead` CPT + `_sanirma_lead_*` meta | `inc/forms.php` + `inc/admin/leads.php` |
| Where is the cart? | WooCommerce session, 4-step checkout | `inc/wc-cart-adapter.php` + `inc/wc-checkout-ajax.php` |
| Where is SEO output? | `wp_head` prio 2 (meta/OG) and prio 3 (JSON-LD) | `inc/seo.php` |
| Where do I put a new CSS rule? | **Both** `assets/css/theme.css` (unlayered, wins) **and** `assets/css/src/tailwind-input.css` | see §13.1 |


## 2. Directory tree

```
sanirma/
├── assets/
│   ├── css/
│   │   ├── src/tailwind-input.css   (781 lines — SOURCE OF TRUTH for CSS)
│   │   ├── tailwind.css             (compiled, 103 KB — STALE build, see §13.1)
│   │   ├── theme.css                (437 lines — UNLAYERED, wins over tailwind)
│   │   ├── admin.css                (439 lines — admin panel)
│   │   ├── editor.css               (block editor only)
│   │   └── woocommerce.css          (854 lines — WC overrides)
│   ├── demo/
│   │   ├── demo-content.json        (81 KB — 17 top-level keys, see §17)
│   │   └── images/                  (48 bundled images: 43 raster + 5 svg)
│   ├── fonts/                       (11 woff2 — Vazirmatn ×9 + Lalezar ×2)
│   ├── img/avatar.svg               (local Gravatar replacement)
│   └── js/
│       ├── theme.js                 (803 lines — front-end, always loaded)
│       ├── woo-cart.js              (585 lines — WC cart + 4-step checkout)
│       ├── admin.js                 (448 lines — admin panel behaviour)
│       └── admin-seo.js             (115 lines — SEO metabox live preview)
├── inc/
│   ├── admin/
│   │   ├── dashboard.php            (634 lines — menu, save handler, CSV export)
│   │   ├── fields.php               (395 lines — field renderer, 16 types)
│   │   ├── leads.php                (866 lines — lead inbox, AJAX, meta boxes)
│   │   ├── seo-audit.php            (276 lines — SEO audit screen)
│   │   └── tools.php                (190 lines — demo import / backup / reset)
│   ├── options-schema.php           (2183 lines — 19 tabs, 89 panels, 659 keys)
│   ├── options.php                  (453 lines — read/write helpers)
│   ├── template-helpers.php         (725 lines — rendering helpers)
│   ├── seo.php                      (1291 lines — titles, meta, OG, JSON-LD)
│   ├── demo-content.php             (915 lines — demo importer)
│   ├── woocommerce.php              (877 lines — WC integration, soft dep)
│   ├── wc-cart-adapter.php          (393 lines — cart payload, badges)
│   ├── wc-checkout-ajax.php         (361 lines — 4-step checkout endpoints)
│   ├── metaboxes.php                (485 lines — CPT meta boxes)
│   ├── dynamic-css.php              (357 lines — CSS custom properties)
│   ├── nav-walker.php               (283 lines — mega menu + mobile drawer)
│   ├── form-builder.php             (193 lines — admin form builder)
│   ├── forms.php                    (312 lines — AJAX submit + lead creation)
│   ├── sales-team.php               (222 lines — sales team section)
│   ├── performance.php              (216 lines — perf hygiene)
│   ├── fonts.php                    (210 lines — font registration)
│   ├── setup.php                    (220 lines — theme supports, menus, sidebars)
│   ├── enqueue.php                  (162 lines — asset loading)
│   ├── color.php                    (155 lines — WCAG contrast maths)
│   ├── post-types.php               (149 lines — CPTs + taxonomies)
│   ├── cart.php                     (103 lines — cart lines + checkout fields)
│   ├── analytics.php                (78 lines — GA4 / GTM)
│   ├── icons-data.php               (67 lines — 48 SVG icons)
│   ├── icons.php                    (57 lines — icon helpers)
│   └── seo-metabox.php              (305 lines — per-post SEO box)
├── template-parts/
│   ├── home/    (13 sections: hero, marquee, clusters, packages, smart,
│   │             process, why, audience, projects, testimonials, blog, faq, cta)
│   ├── cards/   (package, package-rich, product, project, service, post)
│   └── parts/   (accordion, compare-table, empty)
├── templates/    (template-home, -about, -contact, -faq, -cart, -smart)
├── woocommerce/  (archive-product, single-product, content-product,
│                  checkout/thankyou, emails/sanirma-sales-notice)
├── tests/
│   ├── python/   (14 files — pytest suite, 429 tests)
│   └── php/      (3 standalone PHP probes)
├── docs/         (9 Persian docs)
├── plans/        (phase-status.json, release-6.1.1.md, woocommerce-conversion*.md)
├── development/  (git bundle + COMMITS.md + Firefox overflow probes)
├── [root templates] 404, archive, archive-sanirma_{package,project,service},
│                   comments, front-page, home, index, page, search, searchform,
│                   sidebar, single, single-sanirma_{package,project,service}
├── [root meta]    style.css, rtl.css, functions.php, package.json,
│                  screenshot.png, .gitignore, .zcodeignore
└── [root docs]    AGENTS.md, DECISIONS.md, GLOSSARY.md, PROJECT_MAP.md,
                   README.md, SANDBOX.md, SESSION_SUMMARY.md, TASKS.md
```

### Root-level documentation — what each is for

| File | Role | Freshness |
|---|---|---|
| **AGENTS.md** | Operating rules for AI agents | **Stale** — says 6.1.7 / "423 options in 16 tabs" |
| **DECISIONS.md** | D-001…D-016 architectural decisions | Current (D-016 added for 6.3.0) |
| **GLOSSARY.md** | Persian + technical term glossary | Mostly current; still documents retired `INQ-` format |
| **PROJECT_MAP.md** | High-level architecture | **Stale** — says v5.8.0, references retired functions |
| **README.md** | User-facing Persian manual (495 lines) | **Stale** — title says 6.1.7 |
| **SESSION_SUMMARY.md** | Per-session work log (16 sessions) | Historical, useful for "why" |
| **TASKS.md** | Task ledger T-99…T-120 | Current |
| **SANDBOX.md** | Old Linux sandbox setup (PHP 8.3 + SQLite) | **Historical** — sandbox not in this snapshot |
| **docs/CHANGELOG.md** | Release history, 6.0.0 → 6.3.0 | Current |
| **docs/*.md** (8 more) | Install, customization, testing, troubleshooting (Persian) | Partly stale (install docs name 6.1.7 zip) |

> **This file (`THEME-MAP.md`) supersedes `PROJECT_MAP.md` for orientation.** `PROJECT_MAP.md` still
> contains useful flow diagrams, but its counts and function names are out of date — trust §1–§18
> of this document instead.


## 3. Bootstrap & load order

`functions.php` (53 lines) is the only entry point. It defines three constants and then requires
everything else.

```php
define( 'SANIRMA_VERSION', '6.3.0' );
define( 'SANIRMA_DIR', get_template_directory() );
define( 'SANIRMA_URI', get_template_directory_uri() );
```

### Load order (exact, top to bottom)

| # | File | Role | Depends on |
|---|---|---|---|
| 1 | `inc/icons.php` | icon helpers (requires `icons-data.php` itself) | — |
| 2 | `inc/options-schema.php` | the option schema (pure data) | — |
| 3 | `inc/options.php` | read/write helpers, palettes, migrations | 2 |
| 4 | `inc/fonts.php` | font registration, preload, admin font | 3 |
| 5 | `inc/setup.php` | theme supports, nav locations, sidebars, body classes | 3 |
| 6 | `inc/enqueue.php` | asset registration + localization | 3 |
| 7 | `inc/color.php` | hex/RGB/luminance/contrast maths | — |
| 8 | `inc/dynamic-css.php` | options → `--snr-*` custom properties | 3, 7 |
| 9 | `inc/post-types.php` | CPTs + taxonomies | — |
| 10 | `inc/metaboxes.php` | CPT meta boxes + save handler | 9 |
| 11 | `inc/template-helpers.php` | rendering helpers, URL resolver | 3, 9 |
| 12 | `inc/sales-team.php` | sales team section renderer | 3, 11 |
| 13 | `inc/nav-walker.php` | `Sanirma_Nav_Walker` | 3, 11 |
| 14 | `inc/forms.php` | form render + AJAX submit | 3, 9, 11 |
| 15 | `inc/form-builder.php` | admin form builder + tab renderer | 3, 14 |
| 16 | `inc/cart.php` | cart line validation + checkout field schema | 3, 9 |
| 17 | `inc/demo-content.php` | demo importer | 3, 9, 11 |
| 18 | `inc/seo.php` | SEO engine | 3, 11 |
| 19 | `inc/performance.php` | perf hygiene | 3, 6 |
| 20 | `inc/analytics.php` | GA4 / GTM | 3 |
| 21 | `inc/woocommerce.php` | WC integration (**soft dep** — always loaded) | 3, 11 |
| 22 | `inc/wc-cart-adapter.php` | WC cart bridge | 21 |
| 23 | `inc/wc-checkout-ajax.php` | 4-step checkout AJAX | 21, 22 |
| 24 | `inc/admin/fields.php` | field renderer | — |
| 25 | `inc/admin/dashboard.php` | menu, save handler, CSV export | 3, 24 |
| 26 | `inc/admin/tools.php` | tools screen | 3, 17, 25 |
| 27 | `inc/seo-metabox.php` | per-post SEO box | 18 |
| 28 | `inc/admin/seo-audit.php` | SEO audit screen | 18 |
| 29 | `inc/admin/leads.php` | lead inbox | 9, 14, 21 |

**Admin-only files (24–29) are inside `if ( is_admin() )`** — they are *not* available on the
front end. `inc/seo-metabox.php` is the exception: it lives at `inc/` root but is still
admin-only. Any front-end code must therefore never call `sanirma_render_field()`,
`sanirma_handle_save()`, `sanirma_lead_*` (inbox helpers) or `sanirma_export_leads()`.

### Key constants and globals

| Name | Value | Defined in |
|---|---|---|
| `SANIRMA_VERSION` | `6.3.0` | `functions.php:11` |
| `SANIRMA_DIR` | `get_template_directory()` | `functions.php:12` |
| `SANIRMA_URI` | `get_template_directory_uri()` | `functions.php:13` |
| `SANIRMA_OPTION_KEY` | `sanirma_options` | `inc/options.php:10` |
| `SANIRMA_MAIL_LOG` | (opt-in) enables JSONL mail logging | `inc/woocommerce.php` |

### One-shot migration flags (all in `wp_options`)

| Option key | Purpose | Where |
|---|---|---|
| `sanirma_activated` | activation timestamp | `inc/setup.php` |
| `sanirma_setup_dismissed` | hides the setup notice | `inc/admin/dashboard.php` |
| `sanirma_drawer_dock_616` | RTL drawer dock fix (6.1.6) | `inc/options.php:293` |
| `sanirma_migrated_<ver>` | generic version migration gate | `inc/options.php:406` |
| `sanirma_migrated_pages` | transient, slug → page-ID map | `inc/options.php` |
| `sanirma_media_map` | attachment-ID cache for demo images | `inc/demo-content.php` |
| `sanirma_wc_notice_dismissed` | dismisses the "install WooCommerce" notice | `inc/woocommerce.php` |
| `sanirma_inquiry_counter` | **RETIRED** — old `INQ-YYYY-NNNN` counter | see §20 |


## 4. Template hierarchy

WordPress resolves the template for every request. This theme's chain:

| URL / condition | Winning file | Notes |
|---|---|---|
| `/` (static front page) | `front-page.php` | Renders `hero` then loops `sec_order` |
| Blog index (`page_for_posts`) | `home.php` | **byte-identical to `index.php`** |
| Any unmatched query | `index.php` | ultimate fallback |
| `/packages/` | `archive-sanirma_package.php` | advanced layout + compare tables |
| `/projects/` | `archive-sanirma_project.php` | |
| `/services/` | `archive-sanirma_service.php` | |
| `/package/{slug}/` | `single-sanirma_package.php` | |
| `/project/{slug}/` | `single-sanirma_project.php` | |
| `/service/{slug}/` | `single-sanirma_service.php` | |
| `/blog/{slug}/` (post) | `single.php` | no `single-post.php` |
| Any plain page | `page.php` | |
| Page w/ template "صفحه اصلی" | `templates/template-home.php` | body identical to `front-page.php` |
| Page "درباره ما" | `templates/template-about.php` | |
| Page "تماس با ما" | `templates/template-contact.php` | |
| Page "پرسش‌های متداول" | `templates/template-faq.php` | |
| Page "سبد خرید" | `templates/template-cart.php` | **also force-injected** onto WC's cart page |
| Page "سیستم‌های هوشمند" | `templates/template-smart.php` | |
| Page "وام نیروگاه خورشیدی" | `templates/template-loan.php` | route `/loan`; auto-created + auto-menumed on upgrade |
| `/?s=query` | `search.php` | |
| 404 | `404.php` | |
| Category / tag / author / date | `archive.php` | no taxonomy-specific templates exist |
| WC shop archive | `woocommerce/archive-product.php` | WC loader + theme override |
| WC single product | `woocommerce/single-product.php` | |
| WC cart | `templates/template-cart.php` | forced via `page_template` filter, prio 20 |
| WC checkout | WC default | only `thankyou.php` is overridden |
| Comments | `comments.php` | via `comments_template()` from `single.php` |
| Sidebar | `sidebar.php` | via `get_sidebar()` |
| Search form | `searchform.php` | via `get_search_form()` |

### Templates that DO NOT exist (do not go looking for them)

- `single-sanirma_product.php` / `archive-sanirma_product.php` — the `sanirma_product` CPT was
  **removed in v6.0.0**; WooCommerce `product` is canonical. A legacy metabox schema survives in
  `inc/metaboxes.php:73-84` purely so old DB rows degrade gracefully.
- `single-sanirma_faq.php`, `archive-sanirma_faq.php` — `sanirma_faq` is `public => false`.
- `single-sanirma_lead.php` — `sanirma_lead` is `public => false`.
- `taxonomy-*.php`, `category.php`, `tag.php`, `author.php`, `date.php` — none exist.
- `page-{slug}.php` / `page-{id}.php` — none exist.
- `header-shop.php` / `footer-shop.php` — WC's `get_header('shop')` falls back to `header.php`.

### How the front page is assembled

`front-page.php` (and the identical `templates/template-home.php`):

```php
get_header();
get_template_part( 'template-parts/home/hero' );   // ALWAYS first, not in sec_order

$order = sanirma_split( sanirma_opt( 'sec_order', 'marquee,clusters,packages,smart,process,why,audience,projects,testimonials,blog,faq,cta' ) );
$known = array( 'marquee','clusters','packages','smart','process','why','audience',
                'projects','testimonials','blog','faq','cta' );

if ( ! in_array( 'smart', $order, true ) ) {          // back-compat: inject after 'packages'
    $pos = array_search( 'packages', $order, true );
    array_splice( $order, false === $pos ? 0 : $pos + 1, 0, array( 'smart' ) );
}

foreach ( $order as $section ) {
    if ( ! in_array( $section, $known, true ) ) continue;      // unknown slug → skipped
    if ( ! sanirma_is_on( 'sec_' . $section ) ) continue;      // toggle off → skipped
    get_template_part( 'template-parts/home/' . $section );
}
get_footer();
```

**Three rules follow from this:**

1. The slug doubles as the **template filename** *and* the **toggle suffix** (`sec_<slug>`).
2. The `$known` whitelist means a corrupted `sec_order` string can never inject an arbitrary
   file path into `get_template_part()`.
3. `hero` is intentionally outside the ordering system — it is always first.

### 4.1 The loan page (تسهیلات) — v6.3.0

The loan page is a **first-class theme page**, not a content page. It has its own template, its own
admin tab, its own route, and it is added to the menus automatically.

| Piece | Where |
|---|---|
| The template | `templates/template-loan.php` — *Template Name: دریافت وام نیروگاه خورشیدی* |
| The admin tab | the `loan` tab in `inc/options-schema.php` (6 panels, 26 `loan_*` keys) |
| The route | `loan` in `sanirma_route_map()` → option `page_loan` → `/loan` |
| The theme page | `'loan' => array( 'وام نیروگاه خورشیدی', 'templates/template-loan.php' )` in `sanirma_theme_pages()` |
| The lead kind | `'loan' => 'درخواست تسهیلات (وام نیروگاه)'` in `sanirma_lead_kinds()` |

**Page structure** (each block is toggleable from the admin):

| Block | Gate | Options |
|---|---|---|
| Hero | `loan_hero_enable` | `loan_eyebrow` `loan_title` `loan_desc` `loan_image` |
| 4 loan-term cards | `loan_terms_enable` | `loan_amount` `loan_interest` `loan_installment` `loan_grace` + `loan_terms_note` |
| 6 steps | `loan_steps_enable` | repeater `loan_steps` (`title`, `desc`) |
| 8 services | `loan_services_enable` | repeater `loan_services` (`icon`, `title`, `desc`) |
| The AJAX request form | `loan_form_enable` | `loan_form_title` `loan_form_btn` `loan_form_note` `loan_form_consent` `loan_form_type` |
| 5 FAQs (accordion) | `loan_faq_enable` | repeater `loan_faq` (`q`, `a`) + `loan_faq_eyebrow` `loan_faq_title1` `loan_faq_title2` |

**The form** posts the standard `sanirma_form` action with `subject_tab` = `loan_form_type`
(default «درخواست تسهیلات نیروگاه خورشیدی»). `sanirma_lead_kind_from_type()` maps any type
containing «وام» or «تسهیلات» to the `loan` lead kind, so the inbox filters it correctly.

**How it reaches the menus:**

| Where | Mechanism |
|---|---|
| Desktop header | the assigned `primary` menu, or `sanirma_menu_fallback()` when none is assigned |
| Mobile drawer | the same menu through `Sanirma_Nav_Walker( true )`, or the mobile branch of `sanirma_menu_fallback()` |
| Footer | the default link list in `footer.php` |
| Demo import | the `منوی اصلی سانیرما` item list in `inc/demo-content.php` |

**How an existing install gets it on upgrade** (v6.3.0):

```
admin loads wp-admin
  → sanirma_version_migrate()          (inc/options.php, admin_init prio 20)
      · one-shot flag sanirma_migrated_6_3_0
      → sanirma_migrate_missing_pages() → creates the 'loan' page + assigns templates/template-loan.php
      → sanirma_add_loan_to_menu()     → appends ONE item to the primary menu (idempotent)
  → sanirma_migrated_notice()          → a dismissible green notice listing what was created
```

The admin can also do it by hand: **ابزارها و دمو → «ساخت برگهٔ تسهیلات و افزودن به منو»**
(the button only appears when the page is actually missing). `sanirma_add_loan_to_menu()` never
deletes or reorders existing items, and it detects an existing link by URL before inserting.

### Home sections — what each one reads

| File | Section | Option keys read | Data query |
|---|---|---|---|
| `hero.php` | Hero | `hero_*` (image, badge, title1/2, desc, btn1/2, live box, float box, kenburns), `hero_show_tel`, `contact_phone`, `contact_phone_l`; repeaters `hero_features`, `hero_stats` | none |
| `marquee.php` | Scrolling strip | `marquee_icon`; repeater `marquee_items` | none |
| `clusters.php` | Energy clusters | `clusters_*`; repeater `clusters_items`; `large_*`; repeater `large_specs` | none |
| `packages.php` | Featured packages | `pkg_*` (eyebrow, title1/2, btn, count, cols), `pkg_only_popular` | `sanirma_query('sanirma_package', pkg_count)` |
| `smart.php` | Smart monitoring | `smart_*`; repeaters `smart_features`, `smart_stats` | none |
| `process.php` | Service chain | `proc_*` (eyebrow, title1/2, desc, count) | `sanirma_query('sanirma_service', proc_count)` |
| `why.php` | Why us | `why_*`; repeater `why_items` | none |
| `audience.php` | Audiences | `aud_*`; repeater `aud_items` | none |
| `projects.php` | Projects | `proj_*` | `sanirma_query('sanirma_project', proj_count)` |
| `testimonials.php` | Testimonials | `tst_*`; repeater `tst_items` | none |
| `blog.php` | Articles | `blog_*` | raw `WP_Query('post')` (no explicit `orderby`) |
| `faq.php` | FAQ | `faq_*` | `sanirma_query('sanirma_faq', faq_count)` |
| `cta.php` | Final CTA | `cta_*`, `contact_phone`, `contact_phone_l` | none — **reused** by 3 archives, about, faq, WC shop |

`sanirma_query( $type, $count, $args )` defaults: `posts_per_page = max(1,$count)`,
`ignore_sticky_posts`, `orderby => ['menu_order' => 'ASC', 'date' => 'DESC']`, `no_found_rows`,
`post_status => 'publish'`.


## 5. Options system

### 5.1 Storage

Every theme setting lives in **one** `wp_options` row:

```
wp_options['sanirma_options'] = array( 'option_key' => value, ... )
```

Constant: `SANIRMA_OPTION_KEY` (`inc/options.php:10`). The row is merged with the schema
defaults on read, so a key that has never been saved still resolves to its default.

### 5.2 The four read helpers (`inc/options.php`)

| Function | Signature | Behaviour |
|---|---|---|
| `sanirma_opt` | `sanirma_opt( string $key, $fallback = null ) : mixed` | Single value. Empty string / null falls back to the schema default, then to `$fallback`. |
| `sanirma_is_on` | `sanirma_is_on( string $key ) : bool` | Truthy and not `'0'`. **Use this for every toggle.** |
| `sanirma_rows` | `sanirma_rows( string $key ) : array` | Repeater → array of rows. JSON-decodes legacy string storage; drops all-empty rows. |
| `sanirma_row` | `sanirma_row( array $row, string $key, string $fallback = '' ) : string` | Safe getter for one sub-field inside a repeater row. |

> **Never read the raw option.** `get_option('sanirma_options')` bypasses defaults and cache
> invalidation. Also never read a repeater's raw value — always via `sanirma_rows()`.

Other helpers in the same file:

| Function | Purpose |
|---|---|
| `sanirma_options()` | merged full array (static-cached) |
| `sanirma_options_flush_cache()` | clears the static cache (called after writes) |
| `sanirma_update_options( array $values )` | merge-write into the option row |
| `sanirma_palettes()` | the 5 palette definitions (dark + light) |
| `sanirma_palette_values( $name )` | merged dark+light values for one palette |
| `sanirma_palette_light_values( $name )` | light-mode-only values |
| `sanirma_palette_js_map()` / `sanirma_palette_light_js_map()` | maps passed to admin JS |
| `sanirma_default_options()` | flat `key => default` map (walks the schema) |
| `sanirma_get_field( $key )` | flat index of every field def ⇒ **the option-key → field-type map** |
| `sanirma_missing_theme_pages()` | theme pages absent from the DB |
| `sanirma_migrate_missing_pages()` | creates them + assigns templates + flushes rewrites |
| `sanirma_version_migrate()` | version-flagged migration runner (`admin_init` prio 20) |
| `sanirma_migrate_drawer_dock_616()` | one-shot RTL drawer dock fix |
| `sanirma_migrated_notice()` | admin notice after auto-migration |

### 5.3 Schema shape (`inc/options-schema.php`)

Top level: `tab_key => array( 'label' => …, 'icon' => …, 'panels' => array( … ) )`

Each panel: `array( 'title' => …, 'desc' => …, 'fields' => array( key => field_def ) )`

A field definition supports these keys:

| Key | Type | Used by |
|---|---|---|
| `type` | string | **required** — see the type list below |
| `label` | string | required (except `hidden_toggle`) |
| `desc` | string | help text under the label |
| `default` | mixed | value used when unset |
| `choices` | array | `select` / `radio` / `palette` / `sortable` option map |
| `condition` | array | `key => value` \| `'!empty'` \| `array(values)` — **client-side only** |
| `width` | string | `'half'` = 50 % column |
| `unit` | string | suffix for `range` / `number` |
| `min` / `max` / `step` | number | `range` / `number` |
| `placeholder` | string | `text` / `textarea` |
| `fields` | array | **repeater only** — sub-field schema |
| `title_field` | string | `repeater` / `sortable` — which sub-field labels a row |
| `min_rows` / `max_rows` | int | `repeater` |
| `toggles` | array | `sortable` — slug ⇒ toggle option key |
| `scope` | string | `palette` — `'all'` (default) or `'light'` |
| `callback` | callable | `info` — returns HTML |

Example:

```php
'logo_width' => array(
    'type'      => 'range',
    'label'     => 'عرض لوگو',
    'default'   => 150,
    'min'       => 60,
    'max'       => 320,
    'step'      => 5,
    'unit'      => 'px',
    'condition' => array( 'logo_image' => '!empty' ),
),
```

### 5.4 The 19 admin tabs

| # | Tab key | Persian label | Panels | Fields |
|---|---|---|---|---|
| 1 | `general` | عمومی و برندینگ | 3 | 18 |
| 2 | `routing` | برگه‌ها و مسیرها | 2 | 12 |
| 3 | `colors` | رنگ‌ها و ظاهر | 5 | 38 |
| 4 | `typography` | تایپوگرافی | 3 | 33 |
| 5 | `header` | هدر و منو | 6 | 58 |
| 6 | `hero` | هیرو (سربرگ صفحه اصلی) | 4 | 22 |
| 7 | `sections` | بخش‌های صفحه اصلی | 12 | 101 |
| 8 | `pages` | صفحات داخلی | 7 | 35 |
| 9 | `singles` | صفحات تکی و برچسب‌ها | 5 | 60 |
| 10 | `packagespage` | صفحه پکیج‌ها (پیشرفته) | 5 | 28 |
| 11 | `forms` | فرم‌های چندمرحله‌ای | 2 | 8 |
| 12 | `cart` | سبد خرید (ووکامرس) | 1 | 32 |
| 13 | `about` | صفحه درباره ما | 2 | 17 |
| 14 | `servicespage` | صفحه خدمات (پیشرفته) | 2 | 10 |
| 15 | `smartpage` | برگه سیستم‌های هوشمند | 13 | 77 |
| 16 | `loan` | برگه تسهیلات (وام) | 6 | 26 |
| 17 | `contact` | تماس، فرم و شبکه‌ها | 4 | 32 |
| 18 | `footer` | فوتر | 1 | 9 |
| 19 | `seo` | سئو و بهینه‌سازی | 8 | 54 |
| 20 | `woocommerce` | ووکامرس | 4 | 15 |
| | **TOTAL** | | **95** | **686** |

All 686 keys are unique (verified — no duplicate across tabs). The count includes 106 repeater
sub-field definitions; the top-level field type histogram is: `text` 277, `toggle` 137,
`textarea` 45, `range` 43, `color` 25, `image` 18, `select` 15, `hidden_toggle` 12, `page` 12,
`icon` 8, `code` 6, `number` 3, `info` 1.

> `AGENTS.md` and `README.md` still claim "423 options in 16 tabs" — that is **v5.x** and is wrong.
> The `loan` tab (v6.3.0) adds the 26 `loan_*` keys listed in §15.1.


### 5.5 Saving (`inc/admin/dashboard.php::sanirma_handle_save`)

- Triggered by a POST to `admin.php?page=sanirma&tab=<tab>`.
- Guards: nonce action `sanirma_save`, field `sanirma_nonce`, plus `current_user_can('manage_options')`.
- Sanitization is **type-driven** — there are no per-field sanitize callbacks:

| Type | Sanitization |
|---|---|
| `repeater` | per sub-field: `textarea` → `sanitize_textarea_field()`, else `sanitize_text_field()`; all-empty rows dropped |
| `code` | `trim()` only — **intentionally raw HTML/JS** |
| `textarea` | `sanitize_textarea_field()` |
| `toggle`, `hidden_toggle` | `1` / `0` |
| `color` | hex regex `/^#([0-9a-fA-F]{3}|{6}|{8})$/`, else default |
| `number`, `range` | float, clamped to `min`/`max`, else default |
| `select`, `radio`, `palette` | must be a key of `choices`, else default |
| `sortable` | CSV string filtered against `choices`; missing choices re-appended |
| `page` | `max(0, (int)$value)` |
| `image` | int attachment ID, else `esc_url_raw(trim())` |
| default (`text`, `icon`) | `sanitize_text_field()` |

**Palette side-effects on save:** if `palette` changed *or* the `sanirma_palette_apply` checkbox was
ticked → the whole dark **and** light colour set is overwritten from the palette
(`sanirma_palette_values()`), and `lpalette` is set to match. If `lpalette` changed *or*
`sanirma_lpalette_apply` was ticked → only the 12 light colours are overwritten.

**Repeater emptying:** `$_POST['sanirma_repeaters'][]` lists which repeaters were rendered. Any
listed repeater missing from `$_POST['sanirma']` is forced to `array()` so a fully-emptied repeater
saves as empty instead of going stale.

**Unescaped by design** (marked `phpcs:ignore`): `head_code`, `footer_code`, `custom_js`,
`custom_css`, `contact_map`, `seo_robots_extra`.

## 6. Admin tabs & field engine

### 6.1 The 16 field types rendered by `inc/admin/fields.php`

| Type | Control | Extra keys |
|---|---|---|
| `text` | `<input type="text">` | `placeholder` |
| `textarea` | `<textarea rows="4">` | `placeholder` |
| `code` | `<textarea class="snr-code" rows="8" spellcheck="false">` | raw |
| `number` | `<input type="number">` | `min` `max` `step` `unit` |
| `range` | `<input type="range">` + `<output>` | `min` `max` `step` `unit` |
| `toggle` | hidden `0` + checkbox `1` + switch track/dot | — |
| `hidden_toggle` | **bare hidden input, no wrapper, no label** | used as a `sortable` toggle target |
| `color` | native picker + text field + reset button | synced by `admin.js` |
| `select` | `<select>` from `choices` | — |
| `radio` | radio group from `choices` | **implemented but unused in the schema** |
| `page` | page picker `<select>` + view/edit links | shows a red warning if the page was deleted |
| `palette` | radio group of palette swatches (+ apply checkbox) | `scope` |
| `icon` | icon picker (48 bundled SVGs) | — |
| `image` | preview + URL/ID field + media picker | — |
| `sortable` | drag-list with per-item toggle | `choices` `toggles` |
| `repeater` | collapsible rows + add/clone/remove + drag | `fields` `title_field` `min_rows` `max_rows` |
| `info` | read-only panel (`callback()` or `default`) | `callback` |

Every field is wrapped as:

```html
<div class="snr-field snr-field--{TYPE} [snr-field--half]"
     data-field="{KEY}" data-search="{haystack}" [data-condition="{json}"]">
  <div class="snr-field__label"> <label for="sanirma-{KEY}">…</label> … </div>
  <div class="snr-field__control"> …control… </div>
</div>
```

Input `name` is `sanirma[{key}]`, `id` is `sanirma-{key}`.

**Repeater sub-field names** are `sanirma[{key}][{index}][{sub_key}]` with id
`sanirma-{key}-{index}-{sub_key}`. Supported repeater sub-types: `textarea`, `image`, `icon`,
`select`, `color`, and `text` (the default). Nested repeaters are **not** supported.

**Repeater storage:** rows are stored as a **PHP array** inside the single `sanirma_options` row
(WP serializes it) — *not* JSON. `sanirma_rows()` still JSON-decodes defensively for legacy data.


### 6.2 The `condition` system

`'condition' => array( key => expected )` is serialized to `data-condition` and evaluated **only
in the browser** by `applyConditions()` in `assets/js/admin.js`. Server-side visibility is *not*
enforced — a hidden field still saves its submitted value.

| `expected` | Field is hidden when |
|---|---|
| `'!empty'` | the referenced control's value is falsy |
| an array | the value is not in the array (loose string compare) |
| any other scalar | `String(value) !== String(expected)` |

If the referenced control is missing from the form, that clause is **skipped** (does not hide).

Real examples in the schema: `array('logo_image' => '!empty')`,
`array('contact_map' => '!empty')`, `array('font_body' => 'custom')`,
`array('mobile_bar' => 1, 'mbar_labels' => 1)`, and ~40 single-key `=> 1` toggles.

### 6.3 Admin menu & routing (`inc/admin/dashboard.php`)

| Menu item | Slug | Capability |
|---|---|---|
| Top-level "پیشخوان قالب سانیرما" | `sanirma` | `manage_options` |
| Sub "پیشخوان" | `sanirma` | `manage_options` |
| One sub per tab | `sanirma-<tab_key>` | `manage_options` |
| "ابزارها و دمو" | `sanirma-tools` | `manage_options` |
| "درخواست‌های مشاوره" | `edit.php?post_type=sanirma_lead` | `manage_options` |
| "بررسی سئو" (from `inc/admin/seo-audit.php`, prio 20) | `sanirma-seo-audit` | `manage_options` |

Two routing forms both land on `sanirma_dashboard_page()`:

1. `admin.php?page=sanirma&tab=<tab_key>` — the canonical form.
2. `admin.php?page=sanirma-<tab_key>` — the slug form; `sanirma_dashboard_page()` rewrites
   `$_GET['tab']` from the slug when `tab` is absent.

`tab=home` (or an unknown tab) renders `sanirma_dashboard_overview()` — a read-only health
dashboard with no form. All other tabs render the settings `<form id="snr-form">`.

The menu icon is a **self-hosted base64 SVG** (`sanirma_admin_menu_icon()`), not a dashicon.


### 6.4 Tools screen (`inc/admin/tools.php`)

All handlers are plain POSTs to the same page, guarded by nonce action `sanirma_tools`
(field `sanirma_tools_nonce`) + `manage_options`. **There are no AJAX actions in this file.**

| Button name | Effect |
|---|---|
| `sanirma_import_demo` | full demo import **with** images |
| `sanirma_import_demo_nomedia` | full demo import, no images |
| `sanirma_import_demo_reset` | with images **and** reset (overwrites menu, widgets, custom text) |
| `sanirma_pages_only` | create pages + set `show_on_front` / `page_on_front` / `page_for_posts` / WC page ids / menu + delete sample content |
| `sanirma_import_missing` | create only the *missing* theme pages, set `_wp_page_template` and the `page_<slug>` option |
| `sanirma_reset` | **`delete_option('sanirma_options')`** → defaults return |
| `sanirma_flush` | `flush_rewrite_rules()` |
| `sanirma_import_json` | restore settings from a JSON blob (whitelisted against `sanirma_default_options()`) |

The screen also has a read-only diagnostics table: theme version, WP version, PHP version,
`memory_limit`, `wp_max_upload_size()`, permalink structure, count of `sanirma_media_map` entries,
and whether `assets/fonts/Vazirmatn-Regular.woff2` exists.



## 7. Palettes, colors & CSS variables

### 7.1 The five palettes

Defined in `inc/options.php::sanirma_palettes()` and mirrored in `inc/color.php`:

| ID | Label | Swatches |
|---|---|---|
| `solar` | خورشیدی (default) | `#f2a31b` `#ffc65c` `#2f9e6a` `#0b110e` `#f4efe4` |
| `ocean` | اقیانوسی | `#1b9af2` `#5cc8ff` `#2f7f9e` `#08121a` `#eef4f8` |
| `forest` | جنگلی | `#3faa54` `#8ede8f` `#2f9e6a` `#0a1410` `#eef5ec` |
| `violet` | بنفش شب | `#8b5cf6` `#c4b5fd` `#22c1a4` `#0d0a16` `#f2effa` |
| `ruby` | یاقوتی | `#e0455c` `#ff8fa0` `#2f9e6a` `#140a0d` `#faeef0` |

Each palette has an **independent dark set and light set** (13 dark + 12 light option keys).

**Dark keys rewritten by a palette:** `color_solar`, `color_solar_deep`, `color_gold`, `color_moss`,
`color_sage`, `color_night_950`, `color_night_900`, `color_night_850`, `color_night_800`,
`color_night_700`, `color_cream`, `color_ink`, `color_ink_2`.

**Light keys rewritten by a light palette:** `lcolor_solar`, `lcolor_solar_deep`, `lcolor_gold`,
`lcolor_moss`, `lcolor_sage`, `lcolor_bg`, `lcolor_surface`, `lcolor_surface2`, `lcolor_border`,
`lcolor_text`, `lcolor_section`, `lcolor_section_tx`.

> Selecting a palette **overwrites 25 colour options at once**. Hand edits made *before* the
> palette pick are lost; edits made *after* persist until the next palette change (or until the
> "apply palette on save" checkbox is ticked).

### 7.2 The contrast engine (`inc/color.php`)

| Function | Signature | Algorithm |
|---|---|---|
| `sanirma_hex_rgb` | `(string) → array{r,g,b}` | parses 3/6/8-digit hex |
| `sanirma_rgb_hex` | `(array) → string` | formats back, clamped 0–255 |
| `sanirma_luminance` | `(string) → float` | WCAG relative luminance (`0.2126R + 0.7152G + 0.0722B` with sRGB→linear) |
| `sanirma_contrast` | `(string,string) → float` | `(Lmax + 0.05) / (Lmin + 0.05)` |
| `sanirma_mix` | `(string,string,float) → string` | linear RGB interpolation, amount 0–1 |
| `sanirma_on_color` | `(string $bg, string $dark, string $light) → string` | picks whichever of `$dark`/`$light` has ≥ 4.5:1 on `$bg`; if neither, iteratively mixes the winner toward `#000`/`#fff` (max 20 steps) until it passes |
| `sanirma_readable` | `(string $color, string $bg, float $target = 4.5) → string` | returns `$color` if it already passes; otherwise mixes toward `#000` (light bg) or `#fff` (dark bg) in 24 steps until it does |

This is what guarantees **WCAG AA (4.5:1)** for every generated foreground.

### 7.3 The `--snr-*` custom properties (`inc/dynamic-css.php`)

Emitted under `:root` (dark) and `html.light` (light) via
`wp_add_inline_style('sanirma-theme', sanirma_dynamic_css())`.

**Contrast / readability tokens** (produced by `sanirma_contrast_tokens()`):

| Variable | Meaning |
|---|---|
| `--snr-on-solar` `--snr-on-gold` `--snr-on-moss` `--snr-on-deep` `--snr-on-ink` `--snr-on-surface` | readable foreground *on* that surface |
| `--snr-accent-bg` `--snr-accent-card` `--snr-accent-sub` `--snr-accent-ink` | brand colour as *text* on bg / card / sub-surface / cream section |
| `--snr-moss-bg` `--snr-moss-card` `--snr-moss-ink` | moss as text on bg / card / cream |
| `--snr-muted` `--snr-muted-card` `--snr-muted-ink` | muted text on bg / card / cream |
| `--snr-ink` | primary ink on cream |
| `--snr-brand-text` `--snr-muted-fg` `--snr-strong-fg` `--snr-success-fg` | **surface-aware aliases** — they resolve differently on `.bg-cream` vs `.bg-night-*` |

**Layout, motion and type tokens:**

| Variable | Source option | Meaning |
|---|---|---|
| `--snr-radius-btn` | `radius_btn` (999) | button radius |
| `--snr-radius-img` | `radius_img` (16) | image radius |
| `--snr-radius-input` | `radius_input` (12) | input radius |
| `--snr-shadow` | `shadow_level` | box-shadow preset (`sanirma_shadow_value()`) |
| `--snr-anim` | `anim_speed` (850) | reveal animation ms |
| `--snr-marquee` | `marquee_speed` (30) | marquee duration s |
| `--snr-cta-overlay` | `cta_overlay` (80) | CTA overlay opacity ÷ 100 |
| `--snr-h1` `--snr-h2` | `h1_size`+`h1_size_mobile`, `h2_size`+`h2_size_mobile` | fluid clamp (`sanirma_fluid()`) |
| `--snr-h3` | `h3_size` (22) | fixed px |
| `--snr-small` | `small_size` (13) | small text px |
| `--snr-btn-size` | `btn_size` (14) | button font px |
| `--snr-menu-size` | `menu_size` (13) | menu font px |
| `--snr-menu-weight` | `menu_weight` (600) | menu font weight |
| `--snr-submenu-w` | `submenu_width` (230) | submenu width |
| `--snr-header-pad` | `header_height` (16) | header vertical padding |
| `--snr-mmenu-w` | `mmenu_width` (320) | mobile drawer width |
| `--snr-section-bg` | palette | current section surface |
| `--snr-input-bg` `--snr-input-bg-solid` `--snr-input-text` `--snr-input-border` | palette | light-mode input tokens |
| `--font-sans` `--font-display` `--font-ui` | typography | font stacks (`sanirma_font_stack()`) |

**Set inline by PHP / JS, not by `dynamic-css.php`:**

| Variable | Set by |
|---|---|
| `--snr-bar-cols` | `footer.php:291` — column count of the mobile bottom bar |
| `--snr-mega-cols` | `inc/nav-walker.php` — mega-menu column count |
| `--snr-map-h` | `assets/js/theme.js` — map iframe height |

### 7.4 Runtime `--color-*` variables

`inc/dynamic-css.php` re-emits the Tailwind v4 `@theme` colour names from the active palette
(`sanirma_dark_vars()` and `sanirma_light_vars()`), so `bg-night-900`, `text-cream`, `bg-solar` etc.
follow the admin's palette choice without touching the compiled CSS. In light mode
`--color-night-950` becomes `#ffffff` and `--color-cream` becomes `lcolor_text`.

**Rule: never hard-code a hex value in a template.** Use `var(--snr-*)` or `var(--color-*)`.


## 8. Typography & fonts

### 8.1 Bundled fonts (self-hosted, zero external requests)

`assets/fonts/` — 11 woff2 files:

| Family | Files | Weights |
|---|---|---|
| **Vazirmatn** | Thin, ExtraLight, Light, Regular, Medium, SemiBold, Bold, ExtraBold, Black | 100–900 |
| **Lalezar** | arabic, latin | 400 |

### 8.2 Options

| Option key | Role | Default |
|---|---|---|
| `font_body` | body text family | `Vazirmatn` |
| `font_display` | headings family | `Lalezar` |
| `font_ui` | buttons / menu family | `inherit` |
| `font_custom_body` | custom family name when `font_body = 'custom'` | `''` |
| `font_custom_display` | custom family name when `font_display = 'custom'` | `''` |
| `font_url` | external CSS URL (the **only** allowed font stylesheet) | `''` |
| `font_admin` | apply Vazirmatn to wp-admin | `1` |
| `font_size` `line_height` `letter_space` `min_text` `prose_size` `prose_lh` | body scale | |
| `h1_size` `h1_size_mobile` `h1_weight` `h1_lh` | H1 | |
| `h2_size` `h2_size_mobile` `h2_weight` `h2_lh` | H2 | |
| `h3_size` `h3_weight` | H3 | |
| `heading_ls` `heading_upper` | heading letter-spacing / uppercase | |
| `menu_size` `menu_weight` | menu | |
| `btn_size` `btn_weight` | buttons | |
| `small_size` | small text | |
| `font_smooth` | font smoothing | |
| `contrast_boost` | global contrast nudge | |

### 8.3 Resolution (`inc/fonts.php::sanirma_font_stack( $role )`)

```
'inherit' or empty → var(--font-sans)
'system'            → the system stack
'custom'            → the custom family name, falling back to Vazirmatn
otherwise           → the bundled family, falling back to Vazirmatn
```

### 8.4 Preload & admin

- `sanirma_preload_fonts()` on `wp_head` prio 1 — always preloads `Vazirmatn-Regular.woff2` and
  `Vazirmatn-Bold.woff2`, plus `Lalezar-arabic.woff2` when `font_display === 'Lalezar'`.
- `sanirma_admin_font_css()` on `admin_enqueue_scripts` (99) and `login_enqueue_scripts` (99) —
  registers the inline-only handle `sanirma-admin-font` carrying the Vazirmatn `@font-face` and
  brand-coloured admin CSS.
- `sanirma_block_editor_font()` on `admin_init` prio 5 — adds `assets/css/editor.css` to the
  block editor when `font_admin` is on.

---

## 9. Post types, taxonomies & meta keys

### 9.1 Post types (`inc/post-types.php`)

All share: `show_ui => true`, `show_in_rest => true`, `menu_position => 22`, Persian labels.
`has_archive` / `rewrite` are set **only when `public` is true**.

| Post type | Rewrite slug | Archive slug | Public | Supports | Notes |
|---|---|---|---|---|---|
| `sanirma_package` | `packages` | `packages` | ✔ | title, editor, thumbnail, excerpt, page-attributes | taxonomy `package_type` |
| `sanirma_project` | `projects` | `projects` | ✔ | title, editor, thumbnail, excerpt | taxonomy `project_sector` |
| `sanirma_service` | `services` | `services` | ✔ | title, editor, thumbnail, excerpt, page-attributes | — |
| `sanirma_faq` | — (none) | — | ✘ | title, editor, page-attributes | `show_ui` only |
| `sanirma_lead` | — (none) | — | ✘ | title, editor | `caps.create_posts => do_not_allow`, `map_meta_cap => true` |
| `product` (WooCommerce) | — | — | ✔ | — | WC's own type; theme adds a metabox |

> `sanirma_product` was **removed in v6.0.0**. WooCommerce `product` is canonical.

`sanirma_archive_query()` on `pre_get_posts` (front end, main query) forces
`posts_per_page = 24`, `orderby = 'menu_order date'`, `order = 'ASC'` for the three public
archive CPTs.

### 9.2 Taxonomies

| Taxonomy | Object types | Hierarchical | Rewrite slug | Labels |
|---|---|---|---|---|
| `package_type` | `sanirma_package` | ✔ | `package-type` | پکیج / انواع پکیج |
| `project_sector` | `sanirma_project` | ✔ | `project-sector` | حوزه / حوزه‌های پروژه |

`product_cat` / `product_type` come from WooCommerce.

### 9.3 The `sanirma_lead` capability trick

`'caps' => array( 'create_posts' => 'do_not_allow' )` + `'map_meta_cap' => true` means:

- `edit_posts` → `create_posts` → **denied** ⇒ *nobody* can create a lead from the admin.
- `edit_posts` → `edit_post` → `edit_others_posts` ⇒ editors **can** read/edit/delete leads.
- `delete_posts` is not remapped ⇒ editors keep delete rights.
- The type is `public => false` ⇒ not queryable on the front end.

The standard lead metabox from `inc/metaboxes.php` is **removed at runtime** by
`sanirma_lead_meta_boxes()`; two custom boxes replace it (§11.4).

### 9.4 Meta keys — all prefixed `_sanirma_`

Read with `sanirma_meta( $key, $post_id )`, `sanirma_meta_lines( $key, $post_id )` (newline
split), `sanirma_meta_pairs( $key, $post_id )` (`label | value` split).

| Post type | Meta keys |
|---|---|
| `sanirma_package` | `power` `cat` (offgrid/ongrid/hybrid/large) `price` `popular` `tagline` `fits` `uses` `benefits` `equipment` `extra` |
| `sanirma_project` | `location` `capacity` `type` `sector` `result` `client` `year` `description` `video` **`gallery`** (array) |
| `sanirma_service` | `icon` `tagline` `duration` `price` `points` `deliverables` `steps` `stats` `faqs` |
| `post` | `tag_label` `read` |
| `product` (WC) | `brand` `warranty` `stock` `specs` `features` |
| `sanirma_product` (legacy) | `brand` `price` `warranty` `stock` `specs` `features` |
| `sanirma_lead` | `lead_phone` `lead_email` `lead_subject` `lead_city` `lead_source` (from the metabox schema — but the *runtime* keys are below) |

**`gallery` is the only array-valued meta key** — stored as a PHP array of
`{ image, caption }` rows, max 30.

### 9.5 Runtime lead meta keys (written by `inc/forms.php` and `inc/woocommerce.php`)

`_sanirma_lead_phone` · `_sanirma_lead_email` · `_sanirma_lead_subject` · `_sanirma_lead_city` ·
`_sanirma_lead_source` · `_sanirma_lead_status` · `_sanirma_lead_data` (JSON string of the
submitted form payload) · `_sanirma_lead_message` · `_sanirma_lead_type` · `_sanirma_lead_kind` ·
`_sanirma_lead_order_id` · `_sanirma_lead_note` (admin note) ·
`_sanirma_order_number` · `_sanirma_order_items` (JSON) · `_sanirma_order_qty` ·
`_sanirma_order_total` · `_sanirma_order_method`

### 9.6 SEO meta keys (`inc/seo-metabox.php`)

`_sanirma_seo_title` · `_sanirma_seo_desc` · `_sanirma_seo_keyword` · `_sanirma_seo_canonical` ·
`_sanirma_seo_og_image` · `_sanirma_seo_noindex` · `_sanirma_seo_nofollow`

### 9.7 Meta box save rules (`inc/metaboxes.php::sanirma_save_meta`)

- Nonce action `sanirma_meta`, field `sanirma_meta_nonce`; skips `DOING_AUTOSAVE`; requires
  `current_user_can('edit_post', $post_id)`.
- `checkbox` → `'1'` / `''`; `repeater` → an array (all-empty rows dropped, an emptied repeater
  saves as `array()`); `textarea`/`lines` → `sanitize_textarea_field()`; everything else →
  `sanitize_text_field()`.
- **If the POST field is absent, the meta is skipped (not cleared)** — except `checkbox` and
  `repeater`, which are always written.


## 10. SEO engine

`inc/seo.php` (1291 lines) — the only file that emits head tags. `inc/seo-metabox.php` is the
per-post admin UI; `inc/admin/seo-audit.php` is the site-wide audit screen.

### 10.1 Auto-disable (`sanirma_seo_plugin_active()`)

The whole engine skips if any of these is present:

| Plugin | Detection |
|---|---|
| Yoast | `defined('WPSEO_VERSION')` |
| Rank Math | `defined('RANK_MATH_VERSION')` |
| SEOPress | `defined('SEOPRESS_VERSION')` |
| All in One SEO | `defined('AIOSEO_VERSION')` |
| The SEO Framework | `class_exists('The_SEO_Framework\Load')` |

Filterable via `sanirma_seo_plugin_active` (bool). `sanirma_seo_enabled()` =
`sanirma_is_on('seo_enable') && ! sanirma_seo_plugin_active()`.

### 10.2 Output points

| What | Hook | Priority |
|---|---|---|
| Meta description, canonical, OG, Twitter, verification | `wp_head` → `sanirma_seo_head()` | 2 |
| JSON-LD graph | `wp_head` → `sanirma_seo_schema()` | 3 |
| Analytics (GA4/GTM head) | `wp_head` → `sanirma_analytics_head()` | 4 |
| Analytics `noscript` body | `wp_body_open` → `sanirma_analytics_body()` | — |
| `generate_lead` event listener | `wp_footer` → `sanirma_analytics_events()` | 98 |

### 10.3 Title patterns

Tokens: `%title%` `%sitename%` `%tagline%` `%sep%` `%page%` `%category%` `%excerpt%` `%brand%` `%year%`

| View | Option key | Default |
|---|---|---|
| Front page | `seo_title_home` | `%sitename% %sep% طراحی و اجرای نیروگاه خورشیدی` |
| Post | `seo_title_post` | `%title% %sep% %sitename%` |
| Singular (page etc.) | `seo_title_single` | `%title% %sep% %sitename%` |
| Archive / taxonomy | `seo_title_archive` | `%title% %sep% %sitename%` |

Per-post override: `_sanirma_seo_title` replaces the whole title.
Separator: `seo_sep` (default `|`; choices `| - – — · • »`).
Locale: `seo_locale` (default `fa-IR`) rewrites the `lang` attribute.
Core screens: `search_title` (search), `e404_title` (404), author archives.

### 10.4 Meta description resolution order

1. Front page → `seo_desc`
2. Singular → `_sanirma_seo_desc`
3. Page templates → `contact_desc` / `ab_hero_desc` / `cart_desc` / `seo_desc`
4. Singular → `sanirma_seo_auto_description()` (composed from CPT meta, per type)
5. CPT archive → `arc_pkg_desc` / `arc_prj_desc` / `arc_prd_desc` / `arc_srv_desc`
6. Taxonomy → `term_description()`, else `"{term} — {sitename}"`
7. Blog home → `arc_blog_desc`
8. Search → `نتایج جستجو برای «{query}»`
9. Fallback → `get_bloginfo('description')`

Truncated to 160 chars by `sanirma_seo_clean_desc()`.

### 10.5 Canonical & robots

- Canonical: `get_canonical_url` filter for singulars (overridable by `_sanirma_seo_canonical`);
  printed manually for non-singulars.
- Robots (`wp_robots` filter) → `noindex` for: search, 404, author (if `seo_noindex_author`),
  date (if `seo_noindex_date`), paged (if `seo_noindex_paged`), `_sanirma_seo_noindex`, and always
  for `sanirma_faq` and `sanirma_lead`. Otherwise
  `index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1`.

### 10.6 JSON-LD graph

One `<script type="application/ld+json">` containing a single `@graph`:

| Node | `@type` | `@id` | Gate |
|---|---|---|---|
| Organization | `Organization` / `LocalBusiness` | `{home}#organization` | `seo_local` switches the type |
| WebSite | `WebSite` | `{home}#website` | `seo_searchbox` adds the SearchAction |
| BreadcrumbList | `BreadcrumbList` | `{home}#breadcrumb` | `seo_breadcrumb_schema` |
| BlogPosting | `BlogPosting` | `{permalink}#article` | `seo_schema_article` |
| WebPage | `WebPage` | `{permalink}#webpage` | `seo_schema_page` |
| Product | `Product` | `{permalink}#product` | `seo_schema_product` |
| Service (package) | `Service` | `{permalink}#package` | `seo_schema_package` |
| Service | `Service` | `{permalink}#service` | `seo_schema_service` |
| CreativeWork | `CreativeWork` | `{permalink}#project` | `seo_schema_project` |
| ItemList | `ItemList` | — | `seo_schema_list` (max 20 items) |
| FAQPage | `FAQPage` | — | `seo_faq_schema` |

The Organization node carries `logo`, `image`, `telephone`, `contactPoint` (`contactType: sales`,
`areaServed: seo_area`, `availableLanguage: [Persian, fa]`), `email`, `address` (`PostalAddress`),
and — when `seo_local` — `geo`, `openingHours`, `priceRange`, plus `sameAs` for the social links.
`Offer` nodes use `seo_currency` (default `IRR`).

### 10.7 Sitemap & robots.txt

- **No custom rewrite rules.** The theme uses WP core's sitemap at `{home}/wp-sitemap.xml`.
- `wp_sitemaps_enabled` → `seo_sitemap` (unless a SEO plugin is active).
- `wp_sitemaps_post_types` → always removes `sanirma_lead` and `sanirma_faq`, plus anything named
  in `seo_sitemap_exclude` (comma-separated).
- `robots_txt` filter appends:
  ```
  Disallow: /wp-admin/
  Allow: /wp-admin/admin-ajax.php
  Disallow: /?s=
  Disallow: /search/
  Disallow: /*?add-to-cart=
  ```
  plus the raw `seo_robots_extra`, plus `Sitemap: {home}/wp-sitemap.xml` when `seo_sitemap` is on.

### 10.8 SEO options (43 keys)

`seo_enable` `seo_locale` `seo_sep` `seo_title_home` `seo_title_post` `seo_title_single`
`seo_title_archive` `seo_desc` `seo_noindex_author` `seo_noindex_date` `seo_noindex_paged`
`seo_sitemap` `seo_sitemap_exclude` `seo_robots_extra` `seo_schema` `seo_schema_article`
`seo_schema_page` `seo_schema_product` `seo_schema_package` `seo_schema_service`
`seo_schema_project` `seo_schema_list` `seo_breadcrumb_schema` `seo_faq_schema` `seo_searchbox`
`seo_og` `seo_og_image` `seo_local` `seo_city` `seo_region` `seo_postal` `seo_country` `seo_lat`
`seo_lng` `seo_hours` `seo_price_range` `seo_area` `seo_currency` `seo_verify_google`
`seo_verify_bing` `seo_verify_yandex` `seo_ga` `seo_gtm`

### 10.9 The SEO metabox (`inc/seo-metabox.php`)

- Box id `sanirma_seo_box`, title `سئو و اشتراک‌گذاری — سانیرما`, context `normal`, priority `high`.
- Registered for: `post`, `page`, `product`, `sanirma_package`, `sanirma_project`,
  `sanirma_service`. **Not registered if a SEO plugin is active.**
- Nonce action `sanirma_seo_meta`, field `sanirma_seo_nonce`; saved on `save_post` with
  `current_user_can('edit_post')` + `DOING_AUTOSAVE` guard.
- Adds a `sanirma_seo` list-table column with a 100-point score badge
  (`sanirma_seo_score()`): green ≥ 80, amber ≥ 50, red below. Deductions for a short/long title,
  missing/short/long description, no featured image, low word count, missing keyword, keyword not in
  the title or body, and images without alt text.

### 10.10 The SEO audit screen (`inc/admin/seo-audit.php`)

Submenu `sanirma-seo-audit`, capability `manage_options`. 11 site checks (engine status,
permalink structure, `blog_public`, SSL, XML sitemap, meta-description length, share image,
local-business schema, Google Webmaster code, images without alt, external assets), plus content
scores for the 30 worst of the last 60 published posts, plus 4 KPI cards.


## 11. Forms & lead capture

### 11.1 The one AJAX endpoint

```
action = sanirma_form          nonce action: sanirma_form      nonce field: nonce
```

Registered on **both** `wp_ajax_sanirma_form` and `wp_ajax_nopriv_sanirma_form` →
`sanirma_handle_form()` in `inc/forms.php`.

**Posted fields:** `name` `phone` `email` `subject` `city` `message` `snr_hp` (honeypot) `source`
`subject_tab`, plus every other scalar POST key (builder extras). The `$known` exclusion list is
`action, nonce, name, phone, email, subject, city, message, website, snr_hp, source, subject_tab`.

### 11.2 Server-side validation

1. **Honeypot** `snr_hp` non-empty → error `form_error`.
2. `name` empty → error `نام را وارد کنید.`
3. `phone` — after `sanirma_to_latin_digits()`, fewer than 8 digits → error `شماره تماس معتبر نیست.`
   **Exception:** the raw value `خبرنامه` (the newsletter sentinel) is exempt.
4. `email` — if non-empty and not `is_email()` → error `ایمیل معتبر نیست.`

Error response: `sanirma_send_json_error( array( 'message' => …, 'fields' => $errors ) )` where
`$errors` maps field name → message.

### 11.3 Flood protection

- Window = `form_throttle` seconds (default 20, `max(0, …)`). Users with `edit_posts` are exempt.
- A cookie `sanirma_v` (12-char random, `DAY_IN_SECONDS`, httponly, secure on SSL) identifies the
  visitor; the transient key is `'sanirma_lead_' . md5( $ip . '|' . $visitor )`.

### 11.4 What a successful submission does

1. **Creates a `sanirma_lead` post** (if `form_store` is on): `post_title = "{name} — {phone}"`,
   `post_content` = the plain-text body, `post_status = publish`.
2. **Writes meta** — see the runtime lead meta keys in §9.5. `_sanirma_lead_data` is a JSON string
   of a `Persian label → value` map (labels come from `sanirma_form_field_label()`, which reads
   the `form_fields` repeater).
3. **Sends an email** (if `form_email` is on) to `form_to`, falling back to `get_option('admin_email')`.
   The email is sent **after the JSON response has closed** via
   `sanirma_send_json_success_after_response()` (uses `fastcgi_finish_request()` /
   `litespeed_finish_request()`), so a hung SMTP can never turn a stored lead into a client-side
   failure.
4. **Returns** `{ message: form_success, code: <tracking code> }`. The code is
   `sanirma_tracking_code()` = `forms_code_pre` (default `ES-`) + `wp_rand(1000, 9999)`, and is
   only included when `forms_code` is on.

### 11.5 The "three contact form types" are three TABS, not three endpoints

All three POST the same `sanirma_form` action. The discriminator is the hidden `subject_tab` field
carrying the tab's label. Default tabs (repeater `form_tabs`):

| key | label | btn |
|---|---|---|
| `consult` | درخواست مشاوره | ثبت درخواست مشاوره |
| `quote` | استعلام قیمت و پیش‌فاکتور | ارسال استعلام |
| `project` | درخواست اجرای پروژه | ثبت درخواست اجرا |

`sanirma_lead_kind_from_type()` maps the tab to a lead kind; the fallback heuristics are
`خبرنامه` → `newsletter`, `خدمت` → `service`, `استعلام` → `inquiry`, else `other`; empty → `contact`.

### 11.6 The admin form builder (`inc/form-builder.php`)

Storage: the `form_fields` and `form_tabs` repeaters inside the single `sanirma_options` row.

`form_tabs` sub-fields: `key` (English slug) · `label` (tab title) · `btn` (submit text).
`form_fields` sub-fields: `tab` · `name` (English field name) · `label` · `type`
(`text|tel|email|select|textarea|checkbox`) · `options` (comma-separated) · `required` · `width`
(`half|full`) · `ph` (placeholder).

`sanirma_default_form_fields()` returns 25 built-in fields across the three tabs when the option
is empty. `sanirma_form_fields_by_tab()` groups rows by `tab` (default `consult`).

`sanirma_render_field( $field )` renders one builder field; `sanirma_render_tabbed_form()` renders
the whole `.sanirma-tabform` (tab bar + one `<form>` per tab + a success panel
`.sanirma-tabform__done` with `.sanirma-tabform__code` and a `.sanirma-tabform__again` button).
`sanirma_render_form( $args )` renders the single (non-tabbed) form.

### 11.7 Where forms are rendered

| Location | Form |
|---|---|
| `templates/template-contact.php` | tabbed form if `forms_tabs` is on, else the single form |
| `single-sanirma_package.php:148` | `sanirma_render_form( array('title' => sp_form_title) )` |
| `single-sanirma_service.php:181` | `sanirma_render_form(...)` |
| `footer.php:47` | newsletter form (`subject_tab = عضویت در خبرنامه`) — the `خبرنامه` phone exemption path |

### 11.8 Form options

`forms_tabs` `form_tabs` `form_fields` `form_subjects` `form_title` `form_btn` `form_to`
`form_success` `form_error` `form_consent` `form_throttle` `form_store` `form_email`
`forms_code` `forms_code_pre` `forms_success_t` `forms_success_d` `forms_reset` `forms_code_label`

### 11.9 Client-side validation (`assets/js/theme.js::initForms`)

Binds to every `.sanirma-form` submit. Skips hidden inputs and `.sanirma-hp` honeypots. Required
and empty → `i18n.required`; `type=tel` or `name=phone` → 8–15 digits → `i18n.phone`;
`type=email` or `name=email` → regex → `i18n.email`. On failure it focuses and scrolls to the first
invalid field, writes the message into `[data-for="{name}"]`, and sets the form message to
`i18n.fillField` (with the field label) or `i18n.fillRequired`.

On success it dispatches `new CustomEvent('sanirma:lead', { detail: { type: <data-request-type> } })`
— that is the hook `inc/analytics.php` listens on to fire the GA4 `generate_lead` event.

### 11.10 The lead inbox (`inc/admin/leads.php`)

**Statuses** (`sanirma_lead_statuses()`): `new` (جدید, `#d98b0b`) · `progress` (در حال پیگیری,
`#1b9af2`) · `done` (انجام شد, `#2f9e6a`) · `archived` (بایگانی, `#7b8a80`).

**Kinds** (`sanirma_lead_kinds()`): the three `form_tabs` labels, plus `contact`, `inquiry`,
`service`, `newsletter`, `order`, `other`.

**List columns** (`manage_sanirma_lead_posts_columns`): `cb` · `title` (درخواست‌کننده) ·
`sanirma_lead_phone` · `sanirma_lead_kind` · `sanirma_lead_order` (**removed entirely when WC is
inactive**) · `sanirma_lead_subject` · `sanirma_lead_excerpt` (12 words) · `sanirma_lead_status` ·
`sanirma_lead_date`.

**Filters** (GET params): `lead_status` and `lead_kind`, applied in `pre_get_posts`. A `new` filter
matches status `new` **or** a missing status.

**Meta boxes** (replacing the standard editor): `sanirma_lead_view` (normal, high) —
`sanirma_lead_view_box()` shows the order table, avatar, contact quick-buttons (tel / wa.me /
mailto), the field table from `_sanirma_lead_data`, the source link, and the message.
`sanirma_lead_actions` (side, high) — `sanirma_lead_actions_box()` holds the status select and the
internal note; saved on `save_post_sanirma_lead`.

**AJAX:** `sanirma_lead_quick` (nonce `sanirma_lead_quick`, field `nonce`, cap `edit_posts`) returns
`{ html }` for the quick-view modal; `sanirma_lead_status` (same nonce, cap `edit_post`) returns
`{ label, color }` after saving a new status.

**Also:** a menu bubble counting new leads (`admin_menu` prio 999) and a dashboard widget
(`sanirma_leads_widget`) showing the 5 latest.

**CSV export lives in `inc/admin/dashboard.php`, not in `leads.php`** —
`admin_post_sanirma_export_leads`, requires `manage_options` + nonce `sanirma_leads`, writes UTF-8
with BOM, 500 rows per batch, columns: عنوان, تلفن, نوع درخواست, وضعیت, تاریخ, متن.

### 11.11 Sales team (`inc/sales-team.php`)

Option `sales_team` (repeater, `title_field => 'name'`): `photo` `name` `role` `phone` `extension`
`whatsapp` `telegram` `eitaa` `email`. Toggles/labels: `sales_team_on` `sales_team_eyebrow`
`sales_team_title` `sales_team_desc`.

Rendered **only** in `templates/template-contact.php:22` (`sanirma_render_sales_team()`), at the
top of the contact page. Helpers: `sanirma_sales_team_rows()` (rewrites bundled
`/assets/demo/images/` photos to `SANIRMA_URI`), `sanirma_sales_avatar()` (inline SVG initials
avatar — no Gravatar), `sanirma_tel_href()` (builds a `tel:` href and normalises Persian digits).


## 12. Cart & WooCommerce

### 12.1 The old inquiry cart is gone

As of **v6.0.0** the localStorage "inquiry list" was retired. `inc/cart.php` is now just 103 lines
with three functions:

| Function | Purpose |
|---|---|
| `sanirma_cart_lines( array $items )` | Validates raw `{id, qty}` pairs. The post type must be one of `product`, `sanirma_product`, `sanirma_package` **and** `get_post_status() === 'publish'`. Dedupes by id, clamps qty to `[1, 9999]`, and returns rows of `{ id, title, qty, sku, brand, price, url, type }`. |
| `sanirma_checkout_fields()` | The step-2 field schema: `name` (req), `phone` (req), `email`, `company`, `city` (req), `postcode`, `address`, `message`. Optional fields are removed when their toggle is off (`cart_field_email` `_company` `_city` `_postcode` `_address`); `cart_email_required` forces email to be required. |
| `sanirma_tracking_code()` | `forms_code_pre` + `wp_rand(1000, 9999)`. |

> **Retired:** `sanirma_cart_check()`, `sanirma_cart_submit()`, `sanirma_next_order_number()` and
> the `INQ-YYYY-NNNN` numbering. `AGENTS.md` and `README.md` still mention them — see §20.
> The **only** localStorage key in the theme is `sanirma-mode` (dark/light toggle).

The basket now lives in the **server-side WooCommerce session** (`WC()->cart`).

### 12.2 `inc/woocommerce.php` — the integration layer

`sanirma_wc_active()` = `class_exists('WooCommerce')`, falling back to
`is_plugin_active('woocommerce/woocommerce.php')`; statically cached.
`sanirma_wc_installed()` = file check. `sanirma_wc_activate_url()` = nonce'd activate link.

| Hook | Callback | Effect |
|---|---|---|
| `after_setup_theme` (5) | `sanirma_wc_register_admin_notice` | registers the WC activation/deactivation hooks |
| `after_setup_theme` (11) | `sanirma_wc_unhook_default_wrappers` | removes 10 default WC hooks (content wrapper, breadcrumb, sidebar, loop thumbnail/link, single title/rating/price/excerpt) because the theme hand-writes those |
| `wp_enqueue_scripts` (20) | `sanirma_wc_enqueue_styles` | handle `sanirma-woocommerce` → `assets/css/woocommerce.css` |
| `wp_enqueue_scripts` (20) | `sanirma_wc_enqueue_cart_script` | handle `sanirma-woo-cart` → `assets/js/woo-cart.js`; localizes `sanirmaWooData` |
| `body_class` | `sanirma_wc_body_class` | adds `sanirma-woo`, `sanirma-woo-page`, `-shop`, `-single`, `-cart`, `-checkout` |
| `woocommerce_order_status_changed` (10,4) | `sanirma_wc_on_order_status_changed` | one-way WC status → lead status sync (gated `wc_lead_sync`) |
| `sanirma_wc_order_placed` | `sanirma_wc_on_order_placed` | custom action fired by the 4-step checkout |
| `woocommerce_thankyou` | `sanirma_wc_on_order_placed` | hosted-gateway path |
| `gettext` (10,3) | `sanirma_wc_override_strings` | 27 Persian WC string overrides (gated `wc_override_strings`) |
| `template_redirect` (20) | `sanirma_wc_dedupe_structured_data` | removes `WC_Structured_Data::output_structured_data` when the theme's own schema is on |
| `wp_nav_menu_objects` (20) | `sanirma_wc_filter_nav_menu` | removes menu items with the `sf-wc-required` class when WC is inactive |
| `wp_mail` (5) | `sanirma_wc_mail_log_capture` | JSONL mail log when `SANIRMA_MAIL_LOG` is defined |

**WC status → lead status:** `pending`→`new`; `processing`/`on-hold`→`progress`;
`completed`→`done`; `cancelled`/`refunded`/`failed`→`archived`.

### 12.3 `inc/wc-cart-adapter.php` — the cart bridge

| Function | Purpose |
|---|---|
| `sanirma_cart_active()` | `sanirma_is_on('cart_enable') && sanirma_wc_active()` |
| `sanirma_wc_cart_count()` | `WC()->cart->get_cart_contents_count()` |
| `sanirma_wc_cart_payload()` | JSON-safe payload: `{ count, lines, items[], subtotal_html, total_html, is_empty }`; each item has `{ key, id, title, qty, price_html, line_html, url, image, sku, brand, in_stock, max_qty }` |
| `sanirma_cart_button( $post_id, $class )` | WC-native add-to-cart link (`?wc-ajax=add_to_cart`) |
| `sanirma_wc_gateway_label_by_id( $id, $fallback )` | `cod`→پرداخت در محل, `bacs`→کارت به کارت, `cheque`→چک, `paypal`→پی‌پال |
| `sanirma_wc_cart_badge_html( $variant )` | one renderer, three variants: `header` (`--hdr`), `mobile` (`--bar`), `nav` |
| `sanirma_wc_cart_subtotal_html()` | `.sanirma-nav-cart__subtotal` |
| `sanirma_wc_nav_cart_item()` / `sanirma_wc_mobile_cart_row()` | nav + drawer cart rows |
| `sanirma_wc_append_nav_cart()` | `wp_nav_menu_items` filter, appends the nav cart item to the `primary` location |
| `sanirma_wc_cart_fragments()` | `woocommerce_add_to_cart_fragments` — refreshes the badges and subtotal |
| `sanirma_wc_cart_page_template()` | `page_template` filter, prio 20 — **forces** WC's cart page to render `templates/template-cart.php` |

### 12.4 `inc/wc-checkout-ajax.php` — the 4-step checkout

All endpoints are on `admin-ajax.php`, use nonce action `sanirma_form` / field `nonce`
(checked by `sanirma_wc_ajax_require_cart()`), and work for guests **and** logged-in users.

| Action | Params | Returns |
|---|---|---|
| `sanirma_wc_cart_get` | — | the full payload |
| `sanirma_wc_cart_update` | `key`, `qty` | the payload (`qty <= 0` removes the line) |
| `sanirma_wc_cart_remove` | `key` | the payload |
| `sanirma_wc_cart_clear` | — | the payload |
| `sanirma_wc_checkout_save_step` | step-2 fields | `{ message }` or an error with a `fields` map |
| `sanirma_wc_checkout_place_order` | step-2 fields + `payment_method` | the receipt object |

**Step-2 persistence:** `sanirma_wc_save_fields()` stores the fields in
`WC()->session->set('sanirma_checkout_fields', $fields)`; `sanirma_wc_saved_fields()` reads them
back. Guest-friendly.

**Validation** (`sanirma_wc_validate_fields()`): required-empty → `این فیلد الزامی است.`;
`tel` → 8–15 digits → `شماره تماس معتبر نیست.`; `email` → `ایمیل معتبر نیست.`

**Place-order flow:**
1. nonce + WC guard; honeypot `snr_hp` → `ارسال نامعتبر است.`
2. posted fields, else the session-saved ones; validate
3. empty cart → `سبد خرید شما خالی است.`; out-of-stock item → `برخی اقلام ناموجود شده‌اند؛ سبد را به‌روزرسانی کنید.`
4. no available gateway → `هیچ درگاه پرداختی فعال نیست؛ با ما تماس بگیرید.`; unknown `payment_method` → `روش پرداخت انتخاب‌شده معتبر نیست.`
5. `wc_create_order()` with `created_via => 'sanirma_4step'`, status `pending`; sets billing **and**
   shipping; `set_customer_note()`; `set_payment_method()`; order meta
   `_sanirma_order_source = 'sanirma-4step'`; `calculate_totals()`; `save()`
6. `$gateway->process_payment()` — an exception sets the order to `failed`
7. a non-`success` result → `پرداخت ناموفق بود؛ دوباره تلاش کنید.`
8. a redirect whose host differs from the site host is treated as an **external hosted gateway**;
   the cart is emptied only for internal/inline gateways
9. `do_action('sanirma_wc_order_placed', $order_id)`
10. the receipt: `{ order_id, order_number, total_html, items, method_title, status, status_label, message, redirect }`

### 12.5 Order → Lead sync

`sanirma_wc_sync_lead_for_order( $order_id )` creates or updates a `sanirma_lead` post
**idempotently**. The lookup uses a direct `$wpdb` JOIN on `_sanirma_lead_order_id` — deliberately
not `WP_Query` with `meta_value_num`, because of SQLite drop-in incompatibilities.

It writes `_sanirma_lead_kind = 'order'`, `_sanirma_lead_order_id`, `_sanirma_lead_source =
'checkout'`, `_sanirma_lead_data` (JSON: نام، تلفن، ایمیل، شهر/محل پروژه، آدرس، روش پرداخت،
مبلغ کل، شماره سفارش), `_sanirma_order_number`, `_sanirma_order_qty`, `_sanirma_order_total`,
`_sanirma_order_method`, `_sanirma_order_items` (JSON of `{id,title,qty,brand}`).

### 12.6 The sales-notice email

`sanirma_wc_send_sales_notice( $order_id )` renders `woocommerce/emails/sanirma-sales-notice.php`
(a self-contained RTL HTML email) and sends it to the `wc_sales_email_recipient` option, falling
back to `get_option('admin_email')`. It is guarded by the order meta
`_sanirma_sales_notice_sent`, so it fires exactly once. Gated by `wc_sales_email`.

### 12.7 `templates/template-cart.php` — the 4-step UI

Root: `<div class="sanirma-checkout" data-cart-root data-step="cart">`.

| Step key | Label option | Default |
|---|---|---|
| `cart` | `cart_step1` | سبد خرید |
| `details` | `cart_step2` | اطلاعات تماس |
| `review` | `cart_step3` | بازیابی و پرداخت |
| `done` | `cart_step4` | تأیید و پرداخت |

Key selectors (these are the contract with `assets/js/woo-cart.js`):

```
.sanirma-steps / [data-step-item] / [data-step-panel]
.sanirma-next[data-next]   .sanirma-prev[data-prev]
.sanirma-cart__items __empty __wrap __done __code __count __total __qty __msg __clear
.sanirma-cart__submit  .sanirma-cart__done-total __done-items __done-method __done-status __done-msg
.sanirma-line[data-key][data-id]  .sanirma-line__remove
.sanirma-qty__btn[data-qty="+|-"]  .sanirma-qty__input
.sanirma-paymethod  .sanirma-terms  .sanirma-print
.sanirma-review__fields  .sanirma-review__items
.sanirma-form__field-error[data-for]
```

Other options used: `cart_title` `cart_desc` `cart_empty` `cart_next1` `cart_next2` `cart_submit`
`cart_terms` `cart_help` `cart_success` `contact_phone` `contact_phone_l`.

### 12.8 WooCommerce template overrides (`woocommerce/`)

| File | What it does |
|---|---|
| `archive-product.php` | Sanirma shop grid. Calls the WC hooks (`woocommerce_before_main_content`, `woocommerce_shop_loop_header`, `woocommerce_before_shop_loop`, …) and renders a `<ul class="products grid {wc_shop_columns} gap-5">` of `content-product.php`. Hero from `arc_prd_title` / `arc_prd_desc` / `arc_prd_image`. |
| `single-product.php` | Two-column dark layout. Brand from `_sanirma_brand`, features from `_sanirma_features`, specs from `_sanirma_specs`. Options: `spd_features` `spd_content` `spd_content_title` `spd_specs`. |
| `content-product.php` | The product card `<li>`. Stock text from `_sanirma_stock` else موجود/ناموجود; `product_cat` badge; price via `$product->get_price_html()`. |
| `checkout/thankyou.php` | Hosted-gateway landing. Failed → a retry panel; success → the receipt (order number, item count, total, gateway label, status label). |
| `emails/sanirma-sales-notice.php` | The RTL sales email. Variables in scope: `$order`, `$items`, `$name`, `$number`. |


## 13. Assets: CSS, JS, fonts

### 13.1 CSS load order and the layering rule

`inc/enqueue.php:15-26` (`sanirma_enqueue()` on `wp_enqueue_scripts`):

| # | Handle | File | Depends on |
|---|---|---|---|
| 1 | `sanirma-fonts-custom` | the admin-supplied `font_url` (conditional) | — |
| 2 | `sanirma-tailwind` | `assets/css/tailwind.css` | — |
| 3 | `sanirma-theme` | `assets/css/theme.css` | `sanirma-tailwind` |
| 4 | `sanirma-style` | `style.css` | `sanirma-theme` |
| 5 | **inline** | `sanirma_dynamic_css()` appended to `sanirma-theme` | — |
| 6 | `sanirma-woocommerce` | `assets/css/woocommerce.css` (WC only) | `sanirma-theme` |
| 7 | `sanirma-admin` | `assets/css/admin.css` (admin only) | — |
| 8 | editor styles | `assets/css/editor.css` (block editor only) | — |

**The cascade rule that matters:**

- `assets/css/tailwind.css` is **fully layered** (`@layer properties`, `@layer theme`, `@layer base`,
  `@layer utilities`).
- `assets/css/theme.css` contains **zero `@layer` rules** — it is entirely unlayered.
- Unlayered rules outrank layered rules at equal specificity ⇒ **`theme.css` always wins over
  `tailwind.css`**.
- `assets/css/src/tailwind-input.css` is mostly unlayered too; only one explicit `@layer base`
  block exists (the WCAG 2.5.8 touch-target block at source line 639).

> ### ⚠️ The two-file rule for CSS
> `assets/css/tailwind.css` is a **stale compiled build**. Verified: `snr-mnt-chip` and
> `is-drawer-end` exist in the source but are **absent** from the compiled file.
>
> **When you add or change a hand-authored CSS rule, put it in BOTH:**
> 1. `assets/css/theme.css` — unlayered, wins immediately, no build needed. ✅
> 2. `assets/css/src/tailwind-input.css` — so a future `npm run build:css` does not lose it.
>
> `tests/python/test_mobile_menu_rtl.py` and `test_overflow_x.py` assert the two files stay in sync.

Rebuild (only when `src/tailwind-input.css` changes):

```bash
npm install
npm run build:css     # tailwindcss -i ./assets/css/src/tailwind-input.css -o ./assets/css/tailwind.css --minify
npm run watch:css
```

### 13.2 CSS design tokens

**Tailwind v4 `@theme` block** (`src/tailwind-input.css:34-52`) → `--color-*` / `--font-*` vars:

```
--font-sans:    "Vazirmatn", "Segoe UI", system-ui, sans-serif
--font-display: "Lalezar", "Vazirmatn", serif
--color-night-950 #060a08   --color-night-900 #0b110e   --color-night-850 #0e1613
--color-night-800 #121b17   --color-night-700 #1a2620   --color-night-600 #24352c
--color-cream     #f4efe4   --color-cream-2   #d9d3c6
--color-ink       #161d19   --color-ink-2     #3a463f
--color-solar     #f2a31b   --color-solar-deep #d9880b   --color-gold #ffc65c
--color-moss      #2f9e6a   --color-sage      #9fb1a4
--animate-spin-slow   spin 48s linear infinite
--animate-floaty      floaty 7s ease-in-out infinite
--animate-pulse-dot   pulse-dot 2.4s ease-in-out infinite
```

`inc/dynamic-css.php` **re-emits the same `--color-*` names** from the active palette, so the
utility classes follow the admin's colour choice without a rebuild.

The 43 semantic `--snr-*` tokens are listed in §7.3.

### 13.3 CSS class naming conventions

| Prefix | Meaning | Examples |
|---|---|---|
| `.sanirma-*` | structural components | `.sanirma-header` `.sanirma-navlink` `.sanirma-sub` `.sanirma-mobile-menu` `.sanirma-mobile-bar` `.sanirma-acc` `.sanirma-form` `.sanirma-tabform` `.sanirma-cart-*` `.sanirma-checkout` `.sanirma-steps` `.sanirma-line` `.sanirma-qty` `.sanirma-summary` `.sanirma-receipt` `.sanirma-btn` `.sanirma-top` `.sanirma-float` `.sanirma-filter` `.sanirma-subnav` `.sanirma-prose` `.sanirma-widgets` `.sanirma-comments` `.sanirma-lightbox-*` `.sanirma-map` |
| `.snr-*` | smaller utility/design elements | `.snr-smart-card` `.snr-smart-*` `.snr-mnt-*` (monitoring page) `.snr-glow-hero` `.snr-shadow-media` `.snr-shadow-cta` `.snr-toast` `.snr-media` `.snr-h1/.snr-h2/.snr-h3` `.snr-on-cream` `.snr-muted-ink` |
| *(unprefixed)* | shared primitives | `.input` `.tbl` `.card-lift` `.gold-line` `.kenburns` `.marquee-track` `.mask-line` `.lines-in` `.reveal` / `.reveal.in` `.noise-overlay` `.ray-glow` `.flow-line` `.theme-icon-in` `.skip-link` `.sr-only` `.screen-reader-text` |

**State classes:** `is-active` `is-open` `is-hidden` `is-scrolled` `is-primary` `is-blur` `is-solid`
`is-floating` `is-drawer-start` `is-drawer-end` `is-fullscreen` `is-dropdown` `is-added` `is-done`
`is-out` `is-label-active` `is-label-all` `has-labels` `no-labels`.

**Menu variant modifiers (body-class driven):** `.snr-menu-dot|underline|pill|box|bracket` ·
`.snr-menuhover-lift|glow|none` · `.snr-menu-divider` · `.snr-subanim-slide|scale|none` ·
`.snr-sub-minimal|bordered`.

### 13.4 Where RTL actually lives

**`rtl.css` is dead code** — 137 bytes, never enqueued, zero references in any PHP file.

The real RTL handling is in five places:

1. **`header.php:13`** — `<html <?php language_attributes(); ?> dir="rtl">` — hard-coded, and the
   master switch for every `html[dir="rtl"]` rule.
2. **`assets/css/src/tailwind-input.css`** — 5 rules (drawer transforms at lines 433, 439, 448-450;
   the mobile-bar badge at 604).
3. **`assets/css/theme.css`** — 5 authoritative rules (badge at 208; lightbox arrow flip at
   396-397; drawer dock sides at 426 and 428).
4. **`assets/css/woocommerce.css:618-628`** — 4 WC-scoped RTL rules.
5. **`assets/js/theme.js:745`** — `var isRtl = document.documentElement.dir === 'rtl' || …` —
   inverts ArrowLeft/ArrowRight in the lightbox.

Beyond that, the theme uses **CSS logical properties** throughout (`inset-inline-start/end`,
`padding-inline`, `margin-inline`, `border-inline-start/end`), so most RTL correctness is
automatic. Admin pages set `dir="rtl"` explicitly (`inc/admin/dashboard.php:344`,
`inc/admin/tools.php:71`, `inc/admin/seo-audit.php:171`).

### 13.5 `assets/css/theme.css` — the block map (437 lines)

| Lines | Block |
|---|---|
| 5-28 | Smart surfaces (`.snr-smart-card` `__faq` `__overlay` `__point` `__feature` `__stats` `__button` `__decoration`) + overflow guards |
| 30-49 | Monitoring page (`.snr-mnt-chip` `__table` `__flow` `__step` `__shot` `__formula` `__level` `__note`) |
| 51-82 | Accessibility (`.skip-link`, `.sr-only`, `.screen-reader-text`) |
| 84-107 | Layout — `html{overflow-x:clip}` + `overscroll-behavior-x:none` (the horizontal-scroll root fix) |
| 109-215 | Mobile dock (v6.3.0 redesign) — `.sanirma-mobile-bar` and its states |
| 217-264 | Prose (`.sanirma-prose` h1-h4, p, a, lists, media, tables, code, hr) |
| 266-273 | Filters (`.sanirma-filter.is-active`) |
| 275-320 | Maps (`.sanirma-map`, `.sanirma-map--full`) |
| 322-339 | Widgets (`.sanirma-widgets .widget`) |
| 341-371 | Comments (`.sanirma-comments`) |
| 373-387 | Forms (`.sanirma-form` placeholder, select, `.sanirma-form__field-error:empty`) |
| 388-398 | Project gallery + video + lightbox |
| 403-414 | Media radius + WP core classes (`.alignleft` …) |
| 415-420 | Print rules |
| 421-436 | Mobile drawer dock sides (v6.1.6) |

### 13.6 JavaScript inventory

**`assets/js/theme.js` (803 lines)** — IIFE, vanilla, no framework. Always enqueued (footer).
Bootstrap object: `window.sanirmaData` (see §14.3).

| Feature | Function | Hooked selectors |
|---|---|---|
| Scroll reveal | `initReveal` | `.reveal`, `.lines` — IntersectionObserver + safety nets so content can never stay invisible |
| Sticky header | `initHeader` | `.sanirma-header` `.sanirma-progress` `.sanirma-top`; `data-shadow`, `data-hide-scroll` |
| Mobile-dock active state | `initBar` | `.sanirma-mobile-bar a[href]` → `.is-active` + `aria-current` |
| Mobile drawer | `initMenu` | `.sanirma-mobile-menu` `.sanirma-menu-toggle` `[data-mmenu-open]` `[data-close]` `.sanirma-mtoggle` `.sanirma-msub` — focus trap, Escape, scroll lock, rAF + 60 ms fallback, auto-close ≥ 1280 px |
| Deep-link scroll | `initHashScroll` | `a[href*="#"]` |
| Search panel | `initSearch` | `.sanirma-search-toggle` `.sanirma-search-panel` |
| Dark/light toggle | `initThemeToggle` | `.sanirma-theme-toggle` — `localStorage['sanirma-mode']` |
| Cross-tab storage sync | `initStorageSync` | the `storage` event → dispatches `sanirma:mode` |
| Animated counters | `initCounters` | `.sanirma-count[data-to]` — 1400 ms cubic ease, Persian digits |
| Archive filters | `initFilters` | `[data-filter-group]` `.sanirma-filter` `[data-cat]` `.sanirma-empty-filter` |
| Accordion | `initAccordions` | `.sanirma-acc` `.sanirma-acc__btn` `.sanirma-acc__body` |
| **Form submit** | `initForms` | `.sanirma-form` — see §11.9 |
| Tabbed forms | `initTabForms` | `.sanirma-tabform` `.sanirma-tabform__tab` `__panel` `__done` `__again` |
| Sub-nav scrollspy | `initSubnav` | `.sanirma-subnav` `.sanirma-subnav__item` |
| Maps | `initMaps` | `.sanirma-map[data-height]` — sets `--snr-map-h` |
| Lightbox | `initLightbox` | `#sanirma-lightbox` `.sanirma-gallery-item` — RTL-aware arrows |
| Misc | `initMisc` | marquee pause on `visibilitychange`, `.sanirma-copy` clipboard, `a[target="_blank"]` rel hardening |

**`assets/js/woo-cart.js` (585 lines)** — the cart module. Enqueued **only when WooCommerce is
active**. It detects the cart page by DOM presence: `var root = $('[data-cart-root]')` → if found,
`initCartPage()` runs. Key functions: `post` `toast` `setBadges` `setSubtotals` `refresh`
`applyPayload` `initCartPage` `goStep` `render` `lineEl` `setQty` `validateForm` `renderReview`.

**`assets/js/admin.js` (448 lines)** — jQuery + jQuery UI sortable. Features: dirty-state tracking
with a `beforeunload` warning, `applyConditions()` (visibility), panel accordions, settings search
filter, range sync, colour pickers, palette live preview, icon picker, media picker, repeaters
(add/clone/remove/drag), the sortable section list, `Ctrl/Cmd+S` to save, the lead quick-view modal,
and floating admin notices.

**`assets/js/admin-seo.js` (115 lines)** — vanilla. Live Google snippet preview + content analysis
in the SEO metabox (`postTitle` `postContent` `counter` `analyse` `sync`), re-analysing every 4 s.

### 13.7 Fonts at runtime

- `wp_head` prio 1: `sanirma_preload_fonts()` preloads Vazirmatn Regular + Bold (+ Lalezar arabic
  when `font_display === 'Lalezar'`).
- `wp_head` prio 5: `sanirma_head_code()` emits the favicon links, `<meta name="theme-color">`, an
  **inline pre-paint script** that applies the saved colour mode (reads `localStorage['sanirma-mode']`),
  and the raw `head_code`.
- `wp_footer` prio 99: `sanirma_footer_code()` emits the raw `footer_code`.
- `custom_js` is added via `wp_add_inline_script('sanirma-theme', …)`.
- `custom_css` is appended to the dynamic CSS via `wp_strip_all_tags()`.


## 14. AJAX action registry

Every `admin-ajax.php` action in the theme, with its nonce, capability, and caller.

| Action | Handler | Nonce (action / field) | Capability | Called from |
|---|---|---|---|---|
| `sanirma_form` | `sanirma_handle_form()` — `inc/forms.php` | `sanirma_form` / `nonce` | public (guests allowed) | `assets/js/theme.js` |
| `sanirma_wc_cart_get` | `sanirma_wc_ajax_cart_get()` — `inc/wc-checkout-ajax.php` | `sanirma_form` / `nonce` | guests + logged-in | `assets/js/woo-cart.js` |
| `sanirma_wc_cart_update` | `sanirma_wc_ajax_cart_update()` | `sanirma_form` / `nonce` | guests + logged-in | `assets/js/woo-cart.js` |
| `sanirma_wc_cart_remove` | `sanirma_wc_ajax_cart_remove()` | `sanirma_form` / `nonce` | guests + logged-in | `assets/js/woo-cart.js` |
| `sanirma_wc_cart_clear` | `sanirma_wc_ajax_cart_clear()` | `sanirma_form` / `nonce` | guests + logged-in | `assets/js/woo-cart.js` |
| `sanirma_wc_checkout_save_step` | `sanirma_wc_ajax_save_step()` | `sanirma_form` / `nonce` | guests + logged-in | `assets/js/woo-cart.js` |
| `sanirma_wc_checkout_place_order` | `sanirma_wc_ajax_place_order()` | `sanirma_form` / `nonce` | guests + logged-in | `assets/js/woo-cart.js` |
| `sanirma_lead_quick` | `sanirma_lead_quick_view()` — `inc/admin/leads.php` | `sanirma_lead_quick` / `nonce` | `edit_posts` | `assets/js/admin.js` |
| `sanirma_lead_status` | `sanirma_lead_quick_status()` | `sanirma_lead_quick` / `nonce` | `edit_post` | `assets/js/admin.js` |

### Non-AJAX form posts (admin)

| Handler | Nonce (action / field) | Capability | Where |
|---|---|---|---|
| `sanirma_handle_save()` | `sanirma_save` / `sanirma_nonce` | `manage_options` | `inc/admin/dashboard.php` |
| tools screen buttons | `sanirma_tools` / `sanirma_tools_nonce` | `manage_options` | `inc/admin/tools.php` |
| `sanirma_export_leads()` | `sanirma_leads` (via `wp_nonce_url`) | `manage_options` | `inc/admin/dashboard.php` |
| `sanirma_save_meta()` | `sanirma_meta` / `sanirma_meta_nonce` | `edit_post` | `inc/metaboxes.php` |
| `sanirma_seo_save_meta()` | `sanirma_seo_meta` / `sanirma_seo_nonce` | `edit_post` | `inc/seo-metabox.php` |
| `sanirma_lead_save()` | `sanirma_lead_status` / `sanirma_lead_nonce` | `edit_post` | `inc/admin/leads.php` |
| `sanirma_wc_handle_dismiss()` | `sanirma_wc_dismiss_notice` / `sanirma_wc_dismiss_nonce` | — | `inc/woocommerce.php` |

### 14.1 `window.sanirmaData` (localized on `sanirma-theme`)

| Key | Value |
|---|---|
| `ajax` | same-origin **relative** `admin-ajax.php` URL (`set_url_scheme(..., 'relative')`) — see DECISIONS D-014 |
| `nonce` | `wp_create_nonce('sanirma_form')` |
| `anim` | `enable_anim` |
| `persianNums` | `persian_nums` |
| `lazy` | `lazy_images` |
| `defaultMode` | `dark_default` (`dark` \| `light` \| `auto`) |
| `toastLife` | `cart_toast` (seconds, default 5) |
| `i18n` | 21 keys: `cartAdded` `cartRemoved` `trackingCode` `remove` `close` `quotePending` `acceptTerms` `qtyMinus` `qtyPlus` `qtyLabel` `cartStale` `fillField` `fillRequired` `serverError` `sending` `success` `error` `required` `phone` `email` |

### 14.2 `window.sanirmaWooData` (localized on `sanirma-woo-cart`)

`cartUrl` · `shopUrl` · `i18n.{cartAdded, cartRemoved, acceptTerms, noGateway, sending, serverError, phone, email, fillRequired, qtyMinus, qtyPlus, qtyLabel, remove, sku, close}`

### 14.3 `window.sanirmaAdmin` (localized on `sanirma-admin`)

`icons` (name → SVG markup) · `palettes` · `lpalettes` · `i18n` (22 keys: `unsaved` `confirm`
`row` `rows` `maxRows` `minRows` `pickImage` `useImage` `saving` `saved` `saveFailed` `loading`
`error` `close` `titleLen` `descLen` `words` `kwTitle` `kwDesc` `kwBody` `kwMissing` `thumb`)

---

## 15. Option key → consumer map

The canonical list of all 659 keys lives in `inc/options-schema.php`. This table maps each
**group** to the files that read it — the practical index for "if I change this option, what else
breaks?".

| Group / prefix | Tab | Read by |
|---|---|---|
| `logo_*` `favicon` | general | `header.php`, `footer.php`, `inc/enqueue.php`, `inc/seo.php` |
| `page_*` (11 route keys) | routing | `inc/template-helpers.php::sanirma_route_map()`, `inc/options.php` (migration) |
| `routing_info` | routing | *(orphan — see §20)* |
| `palette` `lpalette` `color_*` `lcolor_*` | colors | `inc/dynamic-css.php`, `inc/color.php`, `inc/fonts.php`, `inc/admin/dashboard.php` |
| `font_*` `h1_*` `h2_*` `h3_*` `menu_*` `btn_*` `small_size` `prose_*` `letter_space` `line_height` `min_text` `heading_*` `font_smooth` `contrast_boost` | typography | `inc/dynamic-css.php`, `inc/fonts.php`, `inc/performance.php` |
| `topbar_*` `header_*` `menu_*` `mega_*` `submenu_*` `mmenu_*` `scroll_bar` `noise_overlay` | header | `header.php`, `inc/nav-walker.php`, `inc/setup.php`, `inc/dynamic-css.php` |
| `hero_*` | hero | `template-parts/home/hero.php`, `inc/performance.php`, `inc/template-helpers.php` |
| `sec_order` `sec_*` (12) `marquee_*` `clusters_*` `large_*` `pkg_*` `proc_*` `why_*` `aud_*` `proj_*` `tst_*` `blog_*` `faq_*` `cta_*` `smart_*` `hyb_*` `lrg_*` `ab_*` `tbl_*` | sections / about | `template-parts/home/*.php`, `front-page.php`, `archive-sanirma_package.php`, `templates/template-about.php` |
| `arc_*` (pkg/prj/srv/prd/blog) `e404_*` `search_title` `post_*` `pkgpage_*` | pages / singles | the archive templates, `home.php`, `index.php`, `inc/seo.php`, `woocommerce/archive-product.php` |
| `spage_*` (77) | smartpage | `templates/template-smart.php` |
| `loan_*` (26) | loan | `templates/template-loan.php` |
| `page_loan` | routing | `inc/template-helpers.php::sanirma_route_map()`, `inc/options.php` (migration) |
| `form_*` `forms_*` | forms | `inc/forms.php`, `inc/form-builder.php`, `templates/template-contact.php` |
| `cart_*` `wc_*` | cart / woocommerce | `templates/template-cart.php`, `inc/cart.php`, `inc/wc-cart-adapter.php`, `inc/woocommerce.php`, `inc/wc-checkout-ajax.php` |
| `contact_*` `social_*` `float_*` | contact | `header.php`, `footer.php`, `templates/template-contact.php`, `single-sanirma_service.php`, `inc/seo.php` |
| `sales_team*` | contact | `inc/sales-team.php` |
| `footer_*` | footer | `footer.php`, `inc/enqueue.php` |
| `seo_*` | seo | `inc/seo.php`, `inc/seo-metabox.php`, `inc/admin/seo-audit.php`, `inc/analytics.php` |
| `perf_*` | seo | `inc/performance.php`, `inc/admin/seo-audit.php` |
| `lbl_*` (labels) | several | the card templates, `inc/seo.php` |
| `img_fallback` `placeholder_image` `img_*` | pages | `inc/template-helpers.php`, `woocommerce/content-product.php` |
| `enable_anim` `enable_hover` `smooth_scroll` `lazy_images` `persian_nums` `dark_default` `container` | several | `inc/enqueue.php`, `inc/setup.php`, `inc/dynamic-css.php`, `inc/template-helpers.php` |

### 15.1 Repeater keys (JSON/array) — 34 of them

Read via `sanirma_rows()`:

```
ab_points  ab_timeline  aud_items  clusters_items  contact_channels  form_fields
form_subjects  form_tabs  hero_features  hero_stats  hyb_benefits  hyb_flow
large_specs  lrg_items  marquee_items  mbar_items  sales_team  smart_features
smart_stats  spage_dash_params  spage_dev_levels  spage_faq  spage_features
spage_fin_params  spage_flow_steps  spage_kpis  spage_problem_rows  spage_sec_cards
spage_stats  srv_steps  srv_sup_items  svc_steps_default  tst_items  why_items
+ loan: loan_steps loan_services loan_faq
```

### 15.2 Option keys read **dynamically** (string concatenation)

These are built at runtime, so a static grep for the literal key misses them:

| Pattern | Built in |
|---|---|
| `'sec_' . $section` | `front-page.php`, `templates/template-home.php` |
| `'page_' . $slug` (11 route slugs) | `inc/template-helpers.php::sanirma_route_map()` |
| `'seo_title_' . ( 'post' \| 'single' )` | `inc/seo.php` |
| `'seo_schema_' . $type` (article/page/product/package/service/project) | `inc/seo.php` |
| `'cart_field_' . $optional` (email/company/city/postcode/address) | `inc/cart.php` |
| `'font_custom_' . ( 'body' \| 'display' )` | `inc/fonts.php` |
| `'seo_verify_' . (google/bing/yandex)` | `inc/seo.php` |
| `'lcolor_'`, `'color_'` prefixes | `inc/dynamic-css.php` |

**When you add a new option, check whether it should be read dynamically** and add it to this list.


## 16. Data-flow diagrams

### 16.1 Option → CSS pipeline

```
Admin saves the settings form
  → sanirma_handle_save()            (inc/admin/dashboard.php)
      · sanitizes per field type
      · if the palette changed → overwrites 13 dark + 12 light colour options
      · if lpalette changed  → overwrites the 12 light colour options
  → update_option('sanirma_options', …)   (one row, merged with defaults)
  → sanirma_options_flush_cache()

Request renders
  → sanirma_opt('color_solar') etc.
  → inc/color.php
      sanirma_luminance() → sanirma_contrast() → sanirma_on_color() / sanirma_readable()
      ⇒ every foreground is guaranteed ≥ 4.5:1 (WCAG AA)
  → inc/dynamic-css.php
      sanirma_dark_vars() / sanirma_light_vars()  → --color-*
      sanirma_contrast_tokens()                   → --snr-*
  → wp_add_inline_style('sanirma-theme', sanirma_dynamic_css())
  → assets/css/tailwind.css + assets/css/theme.css consume the vars
  → <body> also carries design classes (snr-menu-*, snr-sub-*, snr-menu-divider)
```

### 16.2 Lead capture (front → admin inbox)

```
Visitor submits a form (.sanirma-form)
  → assets/js/theme.js::initForms()
      client validation → writes into [data-for="name"]
      POST action=sanirma_form + nonce
  → admin-ajax.php → inc/forms.php::sanirma_handle_form()
      check_ajax_referer('sanirma_form', 'nonce')
      honeypot snr_hp → reject
      name / phone (≥8 digits) / email validation
      flood control: transient 'sanirma_lead_' . md5(ip|visitor), window form_throttle
  → if form_store: wp_insert_post(sanirma_lead) + _sanirma_lead_* meta
  → if form_email: wp_mail() sent AFTER the response closes
                    (sanirma_send_json_success_after_response → fastcgi_finish_request)
  → { message, code } → JS fills .sanirma-tabform__code, shows .sanirma-tabform__done
  → JS dispatches CustomEvent('sanirma:lead')
  → inc/analytics.php fires the GA4 'generate_lead' event

Admin
  → edit.php?post_type=sanirma_lead        (inc/admin/leads.php)
      columns, filters (lead_status, lead_kind), quick-view modal (AJAX)
      status + internal note saved on save_post_sanirma_lead
  → CSV export: inc/admin/dashboard.php::sanirma_export_leads()
```

### 16.3 Cart & checkout

```
Add to cart
  → WooCommerce session (WC()->cart)
  → fragments filter → sanirma_wc_cart_fragments() refreshes the badges

Cart page (templates/template-cart.php, forced onto WC's cart page)
  → assets/js/woo-cart.js::initCartPage()   (detects [data-cart-root])
  → step 1 (cart)   : sanirma_wc_cart_get / _update / _remove / _clear
  → step 2 (details): client validation → sanirma_wc_checkout_save_step
                       (stored in WC()->session 'sanirma_checkout_fields')
  → step 3 (review) : renderReview() from the form inputs
  → step 4 (done)   : sanirma_wc_checkout_place_order
                         · validate
                         · wc_create_order(created_via='sanirma_4step')
                         · $gateway->process_payment()
                         · do_action('sanirma_wc_order_placed', $order_id)
                             → sanirma_wc_sync_lead_for_order()  → a sanirma_lead post
                             → sanirma_wc_send_sales_notice()    → the sales email
                         · external host ⇒ redirect; internal ⇒ empty the cart + receipt
```

### 16.4 SEO graph

```
Page render
  → inc/seo.php
      document_title_parts   → the per-view title pattern
      sanirma_seo_head  (wp_head 2) → description, canonical, robots, OG, Twitter, verification
      sanirma_seo_schema (wp_head 3) → one connected @graph
                                        Organization ── publisher ──▶ WebSite
                                               │                          ▲
                                               └──── about/isPartOf ───────┘
                                        BlogPosting / WebPage / Product / Service /
                                        CreativeWork / ItemList / FAQPage / BreadcrumbList
  → if a SEO plugin is active → the whole engine is skipped
```

### 16.5 Admin settings round-trip

```
Browser                        WordPress
  │  GET admin.php?page=sanirma&tab=colors
  │  ──────────────────────────────────────────▶  sanirma_dashboard_page()
  │                                                → sanirma_options_schema()
  │                                                → sanirma_get_field($key)  (per-field def)
  │                                                → sanirma_render_field()   (inc/admin/fields.php)
  │  ◀──────────────────────────────────────────  HTML form #snr-form
  │
  │  POST (name=sanirma[key], name=sanirma_repeaters[])
  │  ──────────────────────────────────────────▶  sanirma_handle_save()
  │                                                · nonce sanirma_save + manage_options
  │                                                · per-type sanitization
  │                                                · palette side-effects
  │                                                → update_option('sanirma_options')
  │  ◀──────────────────────────────────────────  redirect + admin notice
```

### 16.6 Demo import

```
Admin → ابزارها و دمو → one of the 5 buttons
  → inc/admin/tools.php (POST, nonce sanirma_tools)
  → inc/demo-content.php::sanirma_import_demo_content($with_images, $reset)
      0. sanirma_import_seed_options()   ← options FIRST, so a host timeout still leaves settings
      1. packages   (6)  → sanirma_package
      2. projects   (6)  → sanirma_project
      3. products   (10) → WooCommerce 'product'   (only if sanirma_wc_active())
      4. services   (6)  → sanirma_service
      5. articles   (6)  → post
      6. faq        (10) → sanirma_faq
      7. images     (48) → sideloaded from assets/demo/images/ (bundled) or Pexels (remote)
      8. pages + menus → sanirma_create_pages() + flush_rewrite_rules()
  → report of what was created
```

---

## 17. Demo content importer

### 17.1 The data source

`assets/demo/demo-content.json` (81 236 bytes) — **17 top-level keys**, read by
`sanirma_demo_data()`. It is a bundled asset, **not** an option.

| Key | Count | Shape |
|---|---|---|
| `packages` | 6 | `id` `cat` `name` `power` `tagline` `image` `uses[]` `equipment[]` `benefits[]` `fits` `extra[{label,value}]` |
| `projects` | 6 | `id` `title` `location` `capacity` `type` `sector` `image` `desc` `result` |
| `products` | 10 | `id` `name` `cat` `catLabel` `image` `brand` `short` `specs[{k,v}]` `features[]` `warranty` `stock` `content` `price` `salePrice?` `sku` |
| `articles` | 6 | `id` `title` `short` `image` `tag` `read` `date` `intro` `sections[{h,p}]` `points[]` |
| `services` | 6 | `id` `icon` `title` `desc` `points[]` `tagline` `duration` `price` `deliverables[]` `steps[]` `stats[]` `faqs[]` |
| `faq` | 10 | `{ q, a }` |
| `images` | 30 | name → local path `/assets/demo/images/…` (all bundled) |
| `tables` | 2 | `offgrid` and `ongrid`, each `{ cols[], rows[{label, v[3]}] }` |
| `hybridBenefits` | 7 | plain strings |
| `processSteps` | 10 | `{ t, d }` |
| `customers` | 8 | `{ icon, t, d }` |
| `differentiators` | 8 | `{ icon, t, d }` |
| `stats` | 4 | `{ value, suffix, label }` |
| `productCats` | 5 | `{ id, label }` — **not read by the importer** |
| `projectSectors` | 6 | strings — **not read by the importer** |
| `contact` | 1 | `phone` `phoneLink` `mobile` `mobileLink` `whatsapp` `itaa` `email` `address` `hours` |
| `nav` | 8 | `{ to, label }` — **not read**; the menu is built in PHP |
| `salesTeam` | 3 | `photo` `name` `role` `phone` `extension` `whatsapp` `telegram` `eitaa` `email` |

### 17.2 The seed step (runs FIRST, on purpose)

`sanirma_import_seed_options()` writes these option keys **before** any post or image work, so
that a host timeout still leaves the settings applied:

`tbl_off_cols` `tbl_off_rows` `tbl_on_cols` `tbl_on_rows` `hyb_benefits` `srv_steps` `hero_stats`
`aud_items` `why_items` `contact_phone` `contact_phone_l` `contact_mobile` `contact_mobile_l`
`contact_email` `contact_address` `contact_hours` `social_whatsapp` `social_eitaa` `sales_team`
`sales_team_on` `form_fields`

**Non-reset semantics:** an already-set, non-empty key is **skipped** (admin customisation is
preserved). With `$reset = true` everything is overwritten.

### 17.3 Image handling

`sanirma_sideload_image( $url, $post_id, $title )`:

- **Bundled mode** — the URL contains `assets/demo/images/`: the file is copied out of the theme
  and imported with `media_handle_sideload()`. **No network.** Cached in `sanirma_media_map`
  under `bundled-<filename>`.
- **Remote mode** — the URL starts with `http`: `download_url($url, 30)`, saved as
  `sanirma-<md5[0:8]>.jpg`, cached under `md5($url)`.
- The cache is validated with `sanirma_attachment_file_exists()` (the post exists **and** the file
  is on disk) so ghost attachments are re-imported.

> 22 of the entity `image` fields are still **remote `images.pexels.com` URLs** (packages 6/6,
> projects 6/6, articles 6/6, products 4/10). The `images` map and the sales-team photos are
> fully bundled. These Pexels fetches are the only external requests the theme makes by default.

### 17.4 `sanirma_theme_pages()` — the theme's own pages

| Slug | Title | Template |
|---|---|---|
| `home` | خانه | `templates/template-home.php` |
| `about` | درباره ما | `templates/template-about.php` |
| `contact` | تماس با ما | `templates/template-contact.php` |
| `faq` | پرسش‌های متداول | `templates/template-faq.php` |
| `blog` | مقالات | *(none)* |
| `cart` | سبد خرید | `templates/template-cart.php` |
| `smart` | سیستم‌های هوشمند | `templates/template-smart.php` |

The importer also sets `show_on_front = 'page'`, `page_on_front`, `page_for_posts`,
`_wp_page_template`, and (when WooCommerce is active) the WC page ids. It deletes the WP sample
content (`hello-world`, `sample-page`, a draft `privacy-policy`).

**Menu:** creates/fetches the menu `منوی اصلی سانیرما` with 8 items (خانه، پکیج‌ها، خدمات،
پروژه‌ها، فروشگاه تجهیزات، مقالات، درباره ما، تماس با ما) and assigns it to the `primary` and
`footer` locations. The `legal` location is registered but never auto-assigned.

**Sidebars:** `sidebars_widgets` is rewritten to `['wp_inactive_widgets'=>[], 'blog-sidebar'=>[], 'footer-widgets'=>[]]` — only on reset, or when neither sidebar has widgets yet (so a second import never destroys admin work).


## 18. Testing

### 18.1 Layout

```
tests/
├── python/
│   ├── pytest.ini          addopts + testpaths = .
│   ├── conftest.py         fixtures; PHP_BIN / TOGGLE / RUN_PHP / db paths (Linux-specific)
│   ├── test_demo_import.py     60
│   ├── test_forms_ajx.py       13   form submission & AJAX hardening
│   ├── test_mobile_menu_rtl.py  7   drawer docks right in RTL
│   ├── test_overflow_x.py       5   no horizontal scroll
│   ├── test_phase_g_bug_hunter.py 11  version pins + WC regression pins
│   ├── test_sales_team.py      20
│   ├── test_seo_schema.py      51
│   ├── test_smoke.py           35
│   ├── test_wc_badge.py        42
│   ├── test_wc_checkout.py     73
│   ├── test_wc_integration.py   48
│   ├── test_wc_leads.py        30
│   └── _check_css.py            0   (helper, not a test module)
└── php/
    ├── check-hero-opacity.php
    ├── check-smart-settings.php
    └── run-demo-import.php
```

**429 tests collected** (per `.pytest_cache/v/cache/nodeids`); 395 `def test_` functions across 12
modules — the difference is parametrised cases. `AGENTS.md` says "404 tests" — that was v6.1.x.

`pytest.ini`:

```ini
[pytest]
addopts = -v --tb=short -p no:ddtrace -p no:asyncio -p no:cov -p no:html -p no:json-report -p no:metadata -p no:anyio -p no:Faker
testpaths = .
```

### 18.2 Path portability — the critical detail

Six test files resolve the theme root **portably** (env var, then a repo-relative default):

```python
THEME_DIR = os.environ.get("SANIRMA_THEME_DIR") or os.path.abspath(
    os.path.join(os.path.dirname(os.path.abspath(__file__)), "..", "..")
)
```

`test_forms_ajx.py` · `test_mobile_menu_rtl.py` · `test_overflow_x.py` ·
`test_phase_g_bug_hunter.py` · `test_wc_badge.py` · `test_demo_import.py`

**Five files are still hard-coded to the retired Linux sandbox** and will fail anywhere else:

| File | Hard-coded root |
|---|---|
| `test_seo_schema.py` | `THEME_DIR = "/home/z/my-project/workspace/sanirma"` |
| `test_wc_integration.py` | same |
| `test_wc_checkout.py` | same |
| `test_wc_leads.py` | same |
| `test_smoke.py` | (no `THEME_DIR`; resolves another way) |

`conftest.py` also hard-codes `/home/z/my-project/sandbox/local/php/bin/php`,
`/home/z/my-project/scripts/wc-toggle-light.php`, and the SQLite path.

> **To run the source-inspection tests anywhere:**
> `SANIRMA_THEME_DIR=/absolute/path/to/sanirma python -m pytest tests/python`
> — and the five hard-coded modules above still need porting (task **T-103**, still open).

### 18.3 Version pins — the tests that break on every release

`SANIRMA_THEME_DIR`-independent pins that assert the version string:

| File | Line | Asserts |
|---|---|---|
| `tests/python/test_demo_import.py` | 790-791 | `style.css` → `Version: 6.3.0` |
| `tests/python/test_phase_g_bug_hunter.py` | 205-208 | `style.css` → `6.3.0` |
| `tests/python/test_phase_g_bug_hunter.py` | 214-217 | `functions.php` → `SANIRMA_VERSION` = `6.3.0` |
| `tests/python/test_phase_g_bug_hunter.py` | 224-225 | `woo-cart.js` enqueued with `ver=6.3.0` |
| `tests/python/test_smoke.py` | 225, 230 | `EXPECTED_VERSION = "6.3.0"` |
| `tests/python/test_wc_badge.py` | 303-304 | `style.css` contains `Version: 6.3.0`; `functions.php` contains `6.3.0` |

**A version bump must update all of these** (6 assertions in 4 files) — this is exactly what
task T-121 did for 6.3.0.

### 18.4 The CSS sync gate

`test_mobile_menu_rtl.py` and `test_overflow_x.py` assert that `assets/css/theme.css` and
`assets/css/src/tailwind-input.css` stay in sync. **Any CSS change must be applied to both
files** or these tests fail.

### 18.5 The compile gate

`node --check` must pass on any edited JS file. The theme shipped a broken `theme.js` in v6.1.3
(task T-106) — this gate exists to prevent a repeat.

### 18.6 The environment reality

- **No PHP CLI, no WordPress, no MySQL, no wp-cli** in this workspace ⇒ `php -l` cannot run,
  the theme cannot be activated, and anything needing the PHP/WP runtime is **review-only**.
- **Node v24** is available ⇒ the Tailwind rebuild works, and `node --check` works.
- **Python 3.13 + pytest** are available ⇒ the source-inspection tests can run.
- The old Linux sandbox (`SANDBOX.md`) — PHP 8.3 built from source, a SQLite drop-in, a
  self-hosted WP — **is not in this snapshot**. Git history ships as
  `development/git/sanirma-history.bundle` + `COMMITS.md` instead of a `.git` directory.

### 18.7 The minimum useful verification set

```bash
node --check assets/js/theme.js        # after any assets/js edit
node --check assets/js/woo-cart.js
node --check assets/js/admin.js
SANIRMA_THEME_DIR="$PWD" python -m pytest tests/python -q
# and if a PHP CLI is available:
php -l functions.php && php -l inc/options-schema.php && php -l inc/admin/fields.php
```

---

## 19. Conventions & security rules

### 19.1 Code style

- **Tab indentation** in PHP, `snake_case`, every function and post-meta key prefixed `sanirma_`.
- Every PHP file starts with `defined( 'ABSPATH' ) || exit;`.
- File header docblock: `/**\n * <purpose>.\n *\n * @package Sanirma\n */`.
- Function docblocks include `@return` and `@param` types.
- Translatable strings use `__()` / `_x()` with the `sanirma` text domain.
- Admin URL helper: `admin_url( 'admin.php?page=sanirma&tab=<tab_key>' )`.
- Front-end URL helper: **`sanirma_url( '<slug>' )`** from `inc/template-helpers.php` — it resolves
  page assignments, CPT archives, fragments and queries. Never hand-build a URL.
- **Escape everything**: `esc_url` / `esc_attr` / `esc_html` / `esc_js`. The only exceptions are
  the admin-supplied raw HTML/JS fields (`head_code`, `footer_code`, `custom_js`, `custom_css`,
  `contact_map`, `seo_robots_extra`), which are intentionally unescaped and marked
  `phpcs:ignore`.
- **Option-driven**: never hard-code a visible string, colour, font, image, button or section in a
  template. Read it via `sanirma_opt()` / `sanirma_is_on()`.
- **Palettes drive colors**: never hard-code a hex value. Use `--snr-*` / `--color-*` tokens.
- **Repeaters**: always via `sanirma_rows()` / `sanirma_row()`, never the raw option.
- **Conditional fields** use `'condition' => array( 'key' => 'value' | '!empty' | array(...) )`.

### 19.2 Security rules

- Never expose API keys, passwords or `DB_*` constants.
- Every form submission checks a nonce **and** a capability.
- `sanirma_lead` posts are non-public and use `do_not_allow` for `create_posts`.
- Cart items are validated against published real products/packages before submission.
- Inquiry emails go to a configurable recipient, falling back to the form email then
  `get_option('admin_email')`.
- `wp_mail()` must never block the response — use
  `sanirma_send_json_success_after_response()`.
- The AJAX URL must be **same-origin relative** (DECISIONS D-014) — `set_url_scheme( $url, 'relative' )`.
- The honeypot must be autofill-proof (DECISIONS D-013) — `snr_hp` + readonly + a marker class, and
  the AJAX handler must emit buffer-clean JSON.

### 19.3 The 16 standing decisions (`DECISIONS.md`)

| ID | Decision |
|---|---|
| D-001 | Initialize project memory on first activation |
| D-002 | Treat `qa-*.js` and `_src/skill/` as missing tooling |
| D-003 | `phpcs:ignore` for intentional raw output |
| D-004 | The inquiry cart has no online payment *(superseded by v6.0.0 — WC-backed)* |
| D-005 | Local fonts only; no Google Fonts, no Gravatar, no twemoji |
| D-006 | A colour palette drives **both** dark and light mode |
| D-007 | The SEO engine auto-disables on Yoast / Rank Math / SEOPress / AIOSEO |
| D-012 | Page-level horizontal containment via `overflow-x: clip`; no vw math for full-bleed sections |
| D-013 | The spam honeypot must be autofill-proof; frontend AJAX must emit buffer-clean JSON |
| D-014 | Frontend AJAX must use a same-origin relative URL; best-effort mail runs after the response |
| D-015 | The RTL drawer defaults to `drawer-start` (right dock); hand-authored fixes live in unlayered `theme.css`, and the src is kept in sync |
| D-016 | Default changes that must heal live installs need a one-shot migration, not just a new schema default |

> D-008…D-011 are absent from the file (the numbering has gaps) — that is the file's own state,
> not a transcription error.

### 19.4 Named conventions in `GLOSSARY.md`

- **Option key prefixes** (informal): `hero_*` `sec_*` `pkg_*` `sp_*` `spr_*` `sps_*` `svc_*`
  `spage_*` `spd_*` `arc_*` `lbl_*` `contact_*` `social_*` `footer_*` `seo_*` `perf_*` `cart_*`
  `wc_*` `form_*` `forms_*` `mmenu_*` `mbar_*` `mega_*` `tbl_*` `ab_*` `aud_*` `why_*` `tst_*`
  `hyb_*` `lrg_*` `color_*` `lcolor_*` `font_*` `h1_*` `h2_*` `h3_*`.
- **Meta prefix:** `_sanirma_`.
- **CPT prefix:** `sanirma_`.
- **Function prefix:** `sanirma_`.

---

## 20. Known drift & dead code

Things that are wrong **today** — verified against the source on 2026-10-20. Fix them or leave a
note; do not trust the older docs.

### 20.1 Stale documentation

| File | Claim | Reality |
|---|---|---|
| `AGENTS.md:9` | version 6.1.7, "423 options in 16 tabs" | **6.3.0**, **20 tabs**, **686 options**, 95 panels |
| `AGENTS.md:19` | "404 tests" | **450** (429 + 21 new loan tests) |
| `AGENTS.md` §Security Rules | "validated by `sanirma_cart_check`" | that function **no longer exists** |
| `AGENTS.md` §Where to Look First | `inc/seo.php` "1110 lines" | 1291 lines |
| `AGENTS.md` | `inc/template-helpers.php` "625 lines" | 725 lines |
| `AGENTS.md` | `inc/admin/leads.php` "833 lines" | 866 lines |
| `AGENTS.md` | `inc/options-schema.php` "1094+ lines" | 2183 lines |
| `AGENTS.md` | "423 options" | 659 |
| `PROJECT_MAP.md:3` | "Last updated: v5.8.0" | v6.3.0 |
| `PROJECT_MAP.md` | lists `sanirma_cart_check`, `sanirma_inquiry_counter`, `wp_options.sanirma_inquiry_counter` | all retired |
| `PROJECT_MAP.md:96` | `sanirma_inquiry_counter` option | retired |
| `PROJECT_MAP.md:169` | `inc/seo.php` 1110 lines | 1291 |
| `README.md:1` | "نسخه ۶٫۱٫۷" | 6.3.0 |
| `docs/README-FA.md:66` | آخرین نسخه 6.1.7 | 6.3.0 |
| `docs/INSTALL-FA.md:31,58,89` | `sanirma-v6.1.7-final.zip` | the current package is 6.3.0 |
| `GLOSSARY.md:24` | documents the `INQ-YYYY-NNNN` format | retired (§20.2) |
| `GLOSSARY.md` | "Admin tabs (16)" | 20 |
| `SESSION_SUMMARY.md` | ends at Session 16 (v6.1.6) | the code is at 6.3.0 — the sessions for 6.1.7–6.3.0 are missing |
| `SANDBOX.md` | describes the Linux PHP 8.3 + SQLite sandbox | the sandbox is not in this snapshot |

### 20.2 Retired functions / options / formats

| Retired | Replacement | Where the stale reference survives |
|---|---|---|
| `sanirma_cart_check()` | `sanirma_cart_lines()` in `inc/cart.php` | `AGENTS.md` |
| `sanirma_cart_submit()` | `sanirma_wc_ajax_place_order()` | `plans/woocommerce-conversion*.md` |
| `sanirma_next_order_number()` | the WC order number | `plans/woocommerce-conversion*.md` |
| the `INQ-YYYY-NNNN` format | `forms_code_pre` + 4 random digits | `GLOSSARY.md:24`, `inc/cart.php:3` (a stale docblock) |
| the `sanirma_inquiry_counter` option | — (no replacement needed) | `PROJECT_MAP.md:96`, `README.md` |

### 20.3 Orphaned option keys (in the schema, read by nothing)

**20 keys** are declared in `inc/options-schema.php` but appear **nowhere else in the codebase**
(verified by scanning every `.php` and `.js` file outside the schema itself):

```
routing_info              arc_prd_eyebrow         arc_prd_cols            spd_btn
cart_checkout             cart_in                 cart_price_note         cart_sales_email
cart_customer_copy        wc_enabled              wc_shop_rows            wc_thumbnail_width
wc_single_image_width     wc_hide_products_nav_when_inactive
wc_gateway_zarinpal       wc_gateway_mellat       wc_gateway_cod          wc_gateway_manual
```

Notes:
- `cart_sales_email` is declared but the real recipient is the **`wc_sales_email_recipient`**
  WooCommerce option — a genuine trap for anyone changing the sales-notice recipient.
- `wc_gateway_*` are declared but the gateway labels come from
  `sanirma_wc_gateway_label_by_id()` in `inc/wc-cart-adapter.php`, not from these options.
- `wc_enabled` / `wc_shop_rows` / `wc_thumbnail_width` / `wc_single_image_width` are declared but
  the shop columns actually come from `wc_shop_columns` and the image sizes from
  `inc/setup.php`'s `add_theme_support('woocommerce', …)`.

### 20.3b Keys that LOOK dead but are read dynamically

Do **not** "fix" these — they are consumed via string concatenation:

| Key | Read at | How |
|---|---|---|
| `pkg_off_eyebrow` `pkg_off_title1` `pkg_off_title2` `pkg_off_desc` | `archive-sanirma_package.php:26` | `$groups[]` array → `sanirma_opt( $group[1..4] )` |
| `pkg_on_eyebrow` `pkg_on_title1` `pkg_on_title2` `pkg_on_desc` | `archive-sanirma_package.php:27` | same |
| `tbl_off_title` `tbl_off_cols` `tbl_off_rows` | `archive-sanirma_package.php:127-134` | `$prefix . '_title'` / `'_cols'` / `'_rows'` |
| `tbl_on_title` `tbl_on_cols` `tbl_on_rows` | same | same |
| `page_*` (11) | `inc/template-helpers.php` | `'page_' . $slug` via `sanirma_route_map()` |
| `sec_*` (12) | `front-page.php` | `'sec_' . $section` |
| `seo_title_post` `seo_title_single` | `inc/seo.php:182` | `'seo_title_' . $type` |
| `seo_schema_article/page/package/service/project` | `inc/seo.php` | `'seo_schema_' . $type` |
| `seo_verify_bing` `seo_verify_yandex` | `inc/seo.php` | `'seo_verify_' . $engine` |
| `cart_field_email/company/city/postcode/address` | `inc/cart.php:85` | `'cart_field_' . $optional` |
| `font_custom_body` `font_custom_display` | `inc/fonts.php:119` | `'font_custom_' . $role` |
| `social_eitaa` `social_telegram` `social_instagram` `social_linkedin` `social_aparat` | `inc/seo.php:655`, `footer.php:152-157` | literal arrays of key names |

### 20.4 Dead code

| Item | Status |
|---|---|
| `assets/css/rtl.css` | **Never enqueued.** Zero references in any PHP file. 137 bytes of `direction: rtl`. |
| `header-layout-{layout}` class | Emitted by `header.php:75` but **no CSS targets it** — the `classic`/`split`/`centered` choice only changes the flex vs grid of `.snr-header-inner`. |
| `hidden_toggle` `data-snr-toggle` attribute | Emitted by `inc/admin/fields.php` but **never read by `admin.js`**. The real section on/off is the `.snr-sortable__toggle` checkbox in the `sec_order` sortable. |
| The `radio` field type | Implemented in the renderer but **used 0 times** in the schema. |
| `sanirma_icon_library()` | 48 icons: `clock mail whatsapp eitaa telegram instagram user phone sun moon cart menu sunburst check arrow globe shield layers users target bank headset pin bolt sun-alt battery inverter compass draft box wrench gauge factory building farm leaf home gov coin flowline plus trash chevron close search star chat document` |


---

## 21. Update checklist

**This is the contract.** When you change the theme, update this file in the same change. Pick the
row that matches your change and touch the listed sections.

### 21.1 What I changed → what I must update here

| Change | Update these sections of this file |
|---|---|
| **Added / removed / renamed an option key** | §5.4 (tab counts), §15 (consumer map), §15.1 (repeater list), §15.2 (dynamic patterns) |
| **Added / removed an admin tab** | §5.4, §5.8 (menu), §5.6 (field types) |
| **Added a field type** | §5.6, §5.7 (conditions), §5.5 (sanitization table) |
| **Added / renamed a function** | the relevant subsystem section (§7 colours, §9 meta, §10 SEO, §11 forms, §12 cart) |
| **Added a post type or taxonomy** | §4 (hierarchy), §9.1, §9.2, §4 "templates that do not exist" |
| **Added a meta key** | §9.4, §9.5, §9.6 |
| **Added an AJAX action** | §14 (registry), and the localized objects in §14.1–14.3 |
| **Added a template file** | §2 (tree), §4 (hierarchy) |
| **Added a home section** | §4 (the `$known` array), §4 (the sections table), §5.4 (`sections` tab count), §15 |
| **Added a home-section toggle** | §4, §5.4 |
| **Added a CSS rule** | §13.1 (**both** `theme.css` and `src/tailwind-input.css`), §13.5 (block map) if it opens a new block |
| **Added a CSS custom property** | §7.3 |
| **Added a palette colour** | §7.1, §7.2, §5.5 (the palette side-effect lists) |
| **Added a JS module or selector** | §13.6 |
| **Added an icon** | §20.4 (the icon list) |
| **Changed the version** | §1 (Quick facts), §18.3 (the version pins) — **and the 6 test assertions in 4 files** |
| **Changed a hook or filter** | the subsystem section for that hook |
| **Added a demo JSON key** | §17.1 |
| **Added a test file** | §18.1 |
| **Made a decision** | §19.3 (and `DECISIONS.md`) |
| **Fixed a stale doc** | §20.1 |

### 21.2 The version-bump procedure (complete)

1. `style.css:7` → `Version: X.Y.Z`
2. `functions.php:11` → `define( 'SANIRMA_VERSION', 'X.Y.Z' );`
3. The 6 test assertions:
   - `tests/python/test_demo_import.py:791`
   - `tests/python/test_phase_g_bug_hunter.py:207, 216, 224`
   - `tests/python/test_smoke.py:225` (`EXPECTED_VERSION`)
   - `tests/python/test_wc_badge.py:303-304`
4. `docs/CHANGELOG.md` — add a dated entry
5. `TASKS.md` — add a task entry
6. **This file** — §1 Quick facts
7. If the new version changes a *default* that live installs must heal → add a one-shot migration
   (see DECISIONS **D-016**): a `sanirma_migrated_<version>` option flag + a runner in
   `inc/options.php::sanirma_version_migrate()`.

`inc/woocommerce.php` and `inc/enqueue.php` pass `SANIRMA_VERSION` as the asset version, so they
need no edit.

### 21.3 The pre-flight verification set

```bash
# 1. JS syntax (required after any assets/js edit — a broken theme.js shipped in v6.1.3)
node --check assets/js/theme.js
node --check assets/js/woo-cart.js
node --check assets/js/admin.js
node --check assets/js/admin-seo.js

# 2. The source-inspection test suite
SANIRMA_THEME_DIR="$PWD" python -m pytest tests/python -q

# 3. PHP syntax (only if a PHP CLI is available — it is NOT in this workspace)
php -l functions.php
php -l inc/options-schema.php
php -l inc/admin/fields.php
php -l inc/admin/dashboard.php
```

If PHP is unavailable, say so explicitly in the report — the verification is then
`Read` + `Grep` + review only, and must be labelled as such.

### 21.4 Things that will silently break if you forget them

| Trap | Why |
|---|---|
| A CSS rule in only one of the two CSS files | `theme.css` is unlayered and wins; `src/` is what a rebuild compiles. One file only ⇒ either it's lost on the next build, or it never applies. `test_mobile_menu_rtl.py` / `test_overflow_x.py` assert the sync. |
| A new option key that no template reads | It appears in the admin but does nothing. Add it to §15. |
| A new home section not added to `$known` in `front-page.php` | `get_template_part()` is never called for it. The whitelist also protects against path injection. |
| A new section toggle not following the `sec_<slug>` convention | `sanirma_is_on( 'sec_' . $section )` will never find it. |
| A repeater read with `sanirma_opt()` instead of `sanirma_rows()` | You get a serialized array, not rows. |
| A raw `get_option('sanirma_options')` | You bypass the defaults merge and the static cache. |
| A hard-coded hex colour in a template | The palette stops working for that element. |
| A new AJAX action without a nonce | Open to CSRF. Every action in §14 has one. |
| `wp_mail()` before the response closes | A hung SMTP breaks the user-facing request. Use `sanirma_send_json_success_after_response()`. |
| Forgetting the `wp_ajax_nopriv_` registration | Guests silently fail. `sanirma_form` and all six WC actions register both. |
| Adding a `sanirma_lead` create path | The CPT is `do_not_allow` for `create_posts` **on purpose** — leads may only come from forms. |
| Bumping the version without the test pins | 6 assertions in 4 files fail. |
| Editing `inc/options-schema.php` counts here | The tab/panel/key counts in §1 and §5.4 must be recomputed (see §21.5). |

### 21.5 How to recompute the counts in this file

The counts in §1 and §5.4 were computed by scanning `inc/options-schema.php`:

- **Tabs** = entries matching `^ {16}'<key>'\s*=>\s*array\(` (16 spaces of indent).
- **Panels** = entries matching `^ {40}'title'\s*=>` (40 spaces).
- **Field keys** = entries matching `^ {48}'<key>'\s*=>\s*array\(` (48 spaces) — the top-level
  fields inside each panel's `fields` array. Repeater **sub**-fields are at 56 spaces and are
  counted separately (100 of them).
- The schema uses **4-space indentation steps** (16 / 24 / 40 / 48 / 56), not tabs.

Re-verify with:

```bash
node -e "const fs=require('fs');const L=fs.readFileSync('inc/options-schema.php','utf8').split(/\r?\n');
const t=[],f=new Set();L.forEach((l,i)=>{const m=l.match(/^ {16}'([a-z_0-9]+)'\s*=>/);if(m)t.push([m[1],i]);
const g=l.match(/^ {48}'([A-Za-z0-9_]+)'\s*=>/);if(g)f.add(g[1]);});
console.log('tabs',t.length,'panels',L.filter(l=>/^ {40}'title'/.test(l)).length,'keys',f.size);"
```

---

## 22. Reference file changelog

| Date | Version | Change |
|---|---|---|
| 2026-10-20 | 6.3.0 | **Loan page added.** New §4.1 documents the loan page (template, admin tab, route, theme page, lead kind, menu wiring, the auto-migration path). The counts were recomputed: 20 tabs, 95 panels, 686 option keys, 87 PHP files. §5.4 gained the `loan` tab row, §15 gained the `loan_*` group, §2 gained `template-loan.php`, §20.1 was refreshed, and the version pins in §18.3 were updated to 6.3.0. |
| 2026-10-20 | 6.3.0 | **Created.** Full map of the theme: 22 sections covering the bootstrap, the template hierarchy, all 659 option keys across 19 tabs, the colour/contrast engine, the SEO engine, forms and lead capture, the WooCommerce cart and 4-step checkout, the asset pipeline, the AJAX registry, the option→consumer map, six data-flow diagrams, the demo importer, the test suite, the conventions, the known drift, and the update checklist. Counts and symbol existence verified against the source. |

### How to keep this file honest

- The **code** is the source of truth for behaviour; this file is the source of truth for
  *orientation*.
- When you find something wrong in this file, **fix it in the same change** you made the code
  edit that revealed it.
- If you cannot verify a claim in this workspace (no PHP, no live WP), say so rather than
  asserting it.
- Prefer adding a precise fact over adding prose. The value of this file is that an agent can
  find the answer in seconds.

---

*End of THEME-MAP.md. Created 2026-10-20 for the Sanirma Solar WordPress theme (v6.3.0) by DisWeb.*

