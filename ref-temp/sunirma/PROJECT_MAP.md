# PROJECT_MAP.md — Sanirma Architecture

High-level map of the Sanirma WordPress theme. Last updated: v5.8.0 initialization.

> Read this together with `AGENTS.md` (operating rules) and `inc/options-schema.php` (every option key).

## Frontend (browser-facing)

### Template hierarchy (top-level)
```
style.css                  Theme header (Text Domain: sanirma, Tags: rtl, custom-* ...)
functions.php              Bootstrap — requires every inc/*.php
front-page.php             Homepage entry (uses templates/template-home.php)
index.php                  Fallback for any unmatched singular/archive
page.php                   Generic WP page
single.php                 Generic single post
search.php                 Search results
searchform.php             Search input (used in header)
404.php                    Not found
comments.php               Comments template (rarely used)
sidebar.php                Blog sidebar container
header.php / footer.php    Global chrome
archive-sanirma_*.php      CPT archives: package, project, product, service
single-sanirma_*.php       CPT singles:  package, project, product, service
archive.php                Generic archive fallback (blog, date, author)
templates/template-*.php   Page templates: home, about, contact, faq, cart
```

### Front-page sections (template-parts/home/*.php)
Eleven home sections, drag-and-drop reorderable and toggleable from the admin "Home Sections" tab:

| File | Section |
|---|---|
| `hero.php` | Hero — eyebrow, 2-line title, description, two CTAs, phone, image, stats repeater, features repeater, animated solar-generation card |
| `marquee.php` | Marquee strip |
| `clusters.php` | Energy clusters (off-grid / on-grid / hybrid / large-scale) |
| `packages.php` | Featured packages |
| `process.php` | Process / pipeline strip (services) |
| `why.php` | Why us |
| `audience.php` | Target audiences |
| `projects.php` | Featured projects |
| `testimonials.php` | Customer testimonials |
| `faq.php` | FAQ accordion |
| `cta.php` | Call to action |
| `blog.php` | Latest blog posts |

### Cards (template-parts/cards/*.php)
- `package.php`, `package-rich.php` (full package card with chips, specs, comparison)
- `project.php`
- `product.php`
- `service.php`
- `post.php` (blog article card)

### Reusable UI parts (template-parts/parts/*.php)
- `accordion.php` — FAQ accordion
- `compare-table.php` — comparison table (used on package archive)
- `empty.php` — empty-state UI

## Backend (inc/)

### Bootstrap order (functions.php)
1. `inc/icons.php`               — SVG icon helper
2. `inc/options-schema.php`      — schema + defaults (≈1094 lines, 16 tabs, 423 options)
3. `inc/options.php`             — `sanirma_opt/rows/is_on/update_options`, palette map
4. `inc/fonts.php`               — local font registration + preload
5. `inc/setup.php`               — theme supports, nav menus, sidebars, body classes
6. `inc/enqueue.php`             — front-end assets, head/footer code, lazy images, block-library dequeuer
7. `inc/color.php`               — palette → WCAG-safe computed tokens (`--snr-on-*`, `--snr-accent-*`, `--snr-muted-*`)
8. `inc/dynamic-css.php`         — options → CSS custom properties, inline style for `sanirma-theme`
9. `inc/post-types.php`          — 6 CPTs: package, project, product, service, faq, lead
10. `inc/metaboxes.php`          — CPT metaboxes (specs, brand, capacity, duration, etc.)
11. `inc/template-helpers.php`   — `sanirma_url`, `sanirma_container`, `sanirma_grid_cols`, `sanirma_num`, page-resolver, breadcrumbs, image URL helper, etc.
12. `inc/nav-walker.php`         — custom Walker_Nav_Menu (mega menu, mobile off-canvas, divider, hover styles)
13. `inc/forms.php`              — front-end multi-step contact forms (counseling, quote, project) + AJAX submit + email + lead creation
14. `inc/form-builder.php`       — admin-side builder for the 3 contact-form tabs + custom fields
15. `inc/cart.php`               — inquiry cart (localStorage, 4-step checkout, INQ-YYYY-NNNN numbers, AJAX handlers)
16. `inc/demo-content.php`       — one-click demo import with/without images (writes pages, menu, CPT posts, options)
17. `inc/seo.php`                — title/meta patterns, canonical, noindex, Open Graph, Twitter Card, JSON-LD graph (Organization/LocalBusiness/WebSite/Breadcrumb/BlogPosting/Product/Service/FAQPage/ItemList), sitemap.xml, robots.txt, GA4, GTM, search-console verifications
18. `inc/performance.php`         — remove wp-embed/emoji scripts, remove unused head meta, defer scripts, prefetch LCP image, preload fonts
19. `inc/analytics.php`           — GA4 + GTM injection, `generate_lead` event on form success

**Admin-only (loaded via `is_admin()`):**
- `inc/admin/fields.php`         — field renderer for the 14 field types (text/textarea/code/number/range/toggle/color/select/radio/icon/image/repeater/sortable/info)
- `inc/admin/dashboard.php`     — menu registration, dashboard page, admin bar shortcut
- `inc/admin/tools.php`         — demo importer (calls `sanirma_demo_*`), JSON backup/restore, reset
- `inc/admin/leads.php`         — leads inbox, CSV export, status filter, quick-view popup, lead kind filter
- `inc/admin/seo-audit.php`     — SEO audit dashboard
- `inc/seo-metabox.php`         — per-post SEO metabox with Google preview + keyword analysis + SEO score column

## Database / Persistence

| Store | Used for |
|---|---|
| `wp_options.sanirma_options` | All 423 theme options (single option key, merged array with defaults) |
| `wp_options.sanirma_activated` | Activation timestamp |
| `wp_options.sanirma_inquiry_counter` | Auto-incrementing counter for `INQ-YYYY-NNNN` numbers |
| `wp_postmeta._sanirma_*` | CPT-specific fields (power, brand, capacity, etc.) |
| `wp_postmeta._sanirma_order_number`, `_sanirma_order_items`, `_sanirma_order_qty`, `_sanirma_lead_kind` | Inquiry order metadata |
| `wp_posts` (`sanirma_lead`) | Lead posts — non-public, no `create_posts` capability |

## Custom Post Types

| Type | Slug | Public | Taxonomy |
|---|---|---|---|
| `sanirma_package` | `/packages/` | yes | `package_type` |
| `sanirma_project` | `/projects/` | yes | `project_sector` |
| `sanirma_product` | `/products/` | yes | `product_cat_s` |
| `sanirma_service` | `/services/` | yes | (none) |
| `sanirma_faq` | `/faq/` | no (show_ui true) | (none) |
| `sanirma_lead` | `/leads/` | no (admin-only inbox) | (none) |

## Authentication

None directly — the theme relies on WordPress core user capabilities. Admin panel uses `manage_options`. Lead posts use `map_meta_cap` with `do_not_allow` create capability (no manual creation in admin — only via forms).

## Integrations / External Services

All optional and toggleable:

- **Google Search Console / Bing / Yandex verification codes** — meta tag injection
- **Google Analytics 4 + Google Tag Manager** — with `noscript` fallback, no admin tracking
- **`generate_lead` GA4 event** — fired on successful form/cart submission
- **Email** — `wp_mail` to `cart_sales_email` (configurable, falls back to `form_email` then `admin_email`)
- **External font stylesheet** — only if admin provides `font_url` in Typography tab

No other external requests are made. **Twemoji, wp-embed, Gravatar, block-library CSS are disabled.**

## Test / Verification

**No test runner ships in this zip.** README references (but they are NOT in the snapshot):
- `qa.js`, `qa-settings.js`, `qa-semantics.js`, `qa-seo.js`, `qa-privacy.js`, `qa-admin.js`, `qa-palette.js`, `qa-lpalette.js`, `qa-nav.js`, `qa-cart.js`, `qa-leads.js`, `qa-mobile.js`, `qa-contrast.js`, `qa-contrast-admin.js`, `qa-fixes.js`, `qa-interactions.js`, `qa-checkout.js`
- `_src/skill/run.js` (Node-based static + runtime analyzer with 11 analyzers)

If asked to "run tests", inform the user these tooling files are absent from the zip — request them before any verification claim. Use `php -l` and targeted grep/Read as the smallest useful verification set in the meantime.

## Important Data Flows

### Lead capture (front → admin inbox)
```
Visitor fills /contact forms (3 tabs) or cart checkout
  → JS validates client-side (sanirmaData.nonce, sanirmaData.i18n)
  → POST /admin-ajax.php?action=sanirma_*
  → inc/forms.php or inc/cart.php handler
  → verifies nonce + validates (phone 8-15 digits, email, required)
  → inserts `sanirma_lead` post (post_title = name + phone, post_content = full message)
  → writes meta: phone, email, kind, city, source page, custom fields
  → sends wp_mail to sales_email (and customer copy if enabled)
  → for cart: writes `_sanirma_order_number`, `_sanirma_order_items` (JSON), `_sanirma_lead_kind=inquiry`
  → triggers `generate_lead` GA event (inc/analytics.php)
  → returns tracking code (INQ-YYYY-NNNN for cart)
Admin:
  → `wp-admin/admin.php?page=…` lists leads (inc/admin/leads.php)
  → Quick-view popup + status change via AJAX + CSV export
```

### Option → CSS pipeline
```
Admin saves `sanirma_options` (single wp_options row, merged with defaults)
  → template calls sanirma_opt('color_solar') etc.
  → inc/color.php computes WCAG-safe variants (darken/lighten to 4.5:1)
  → inc/dynamic-css.php emits CSS custom properties (--snr-*)
  → wp_add_inline_style('sanirma-theme', ...) injects them
  → tailwind.css + theme.css consume the vars
  → body class also carries design choices (snr-menu-*, snr-sub-*, snr-menu-divider)
```

### SEO graph
```
Page render → inc/seo.php builds JSON-LD graph:
  Organization | LocalBusiness (address, phone, geo, hours, priceRange, social)
  + WebSite (with SearchAction = Google sitelinks search box)
  + BreadcrumbList
  + BlogPosting | Product | Service | CreativeWork | FAQPage | ItemList (per content type)
All emitted as one connected graph in <head> as application/ld+json.
Auto-disable: if Yoast/Rank Math/SEOPress/AIOSEO active, the whole engine skips to avoid duplicates.
```

## File Counts (this snapshot)

- 5 root PHP templates + 1 bootstrap = `style.css, rtl.css, functions.php, screenshot.png`
- 12 root WP templates (`header.php`, `footer.php`, `front-page.php`, `index.php`, `page.php`, `single.php`, `archive.php`, `search.php`, `searchform.php`, `404.php`, `comments.php`, `sidebar.php`)
- 9 CPT archive/single templates (4 CPTs × 2 + 1 home)
- 5 `templates/template-*.php`
- 12 `template-parts/home/*.php`
- 6 `template-parts/cards/*.php`
- 3 `template-parts/parts/*.php`
- 21 `inc/*.php` (including 6 admin)
- 3 CSS files compiled + 1 source (`assets/css/`)
- 3 JS files (`assets/js/`)
- 12 font files (`assets/fonts/`, woff2 only)
- 6 demo images + 1 JSON (`assets/demo/`)

Total PHP LOC (inc + functions + root templates): ~9,936 in `inc/` alone.
