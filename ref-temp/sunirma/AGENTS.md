# AGENTS.md — Sanirma Theme

Operating rules and commands for AI agents working on this repository.

> ## 📌 Read `THEME-MAP.md` FIRST
>
> **[THEME-MAP.md](THEME-MAP.md) is the master orientation map for this theme.** It documents every
> subsystem, all 659 option keys across 19 admin tabs, the template hierarchy, the AJAX registry,
> the option→consumer map, data-flow diagrams, and — critically — **§21 *Update Checklist***, which
> tells you exactly which sections of that file must be updated whenever you change the code.
>
> This file (`AGENTS.md`) holds the *operating rules*; `THEME-MAP.md` holds the *map*. Read both.
> **When you change the code, update `THEME-MAP.md` in the same change** — a stale map is worse
> than no map.

## Project Purpose

Sanirma (Sanirma Solar) is a **Persian (fa-IR), RTL WordPress theme** for solar-energy EPC companies (design, supply, installation of solar power plants). It ships with a custom admin panel (`686 options in 20 tabs`), an internal SEO engine, multi-step contact forms, a WooCommerce-backed 4-step checkout (no payment required by the theme itself), a demo content importer, and **zero external requests** (fonts and avatars are self-hosted).

**Current version:** 6.3.0 (released — v6.3.0 adds the «دریافت وام نیروگاه خورشیدی» loan page + its admin tab, the `loan` lead kind, and the auto-menu `sanirma_add_loan_to_menu()`; v6.2.0 added the «سیستم‌های هوشمند / مانیتورینگ» section + page (T-110…T-120) and the one-shot missing-pages migration `sanirma_version_migrate()`). Includes D-012..D-016. **Rules: `node --check` after any assets/js edit (TestAssetsCompile); after CSS edits remember tailwind.css is a stale build — hand-fixes go in theme.css (unlayered wins) AND src/tailwind-input.css.**  |  **Author:** DisWeb (disweb.ir)

> ⚠️ **This file is stale in places.** Known drift is catalogued in `THEME-MAP.md` §20.1 — trust
> `THEME-MAP.md` over the counts quoted below.

## Stack

- **PHP 7.4+** (WordPress 6.0+ required, tested up to 6.7)
- **WordPress theme** (no parent theme, no plugins required)
- **Tailwind CSS v4** (compiled to `assets/css/tailwind.css` from `assets/css/src/tailwind-input.css`)
- **JavaScript** (vanilla, no framework — `assets/js/theme.js`, `assets/js/admin.js`, `assets/js/admin-seo.js`)
- **Local fonts:** Vazirmatn (9 weights) + Lalezar (woff2, preloaded)
- **No build step required to use the theme** — the compiled `tailwind.css` is committed. Build only when modifying utility classes.
- **Test suite present:** `tests/python/` — pytest, 404 tests collected (verified 2026-09-06; pins at 6.1.1). Source-inspection tests run anywhere: `THEME_DIR` env-overridable (`SANIRMA_THEME_DIR`, repo-relative default) in `test_phase_g_bug_hunter.py`/`test_wc_badge.py`/`test_demo_import.py`. Live-site tests need the WP sandbox — T-103 remainder. `qa-*.js` suites remain absent (historical).

## Important Commands

From the theme root (`/path/to/sanirma/`):

```bash
# Rebuild Tailwind only when src/tailwind-input.css changes
npm install
npm run build:css    # one-shot minified build
npm run watch:css    # watch mode

# Find a symbol quickly (search before read)
rg -n "function sanirma_<name>" --type php
rg -n "<option_key>" inc/options-schema.php

# PHP syntax check (smallest useful verification set) — REQUIRES PHP CLI
# NOTE: this sandbox does NOT have a PHP runtime installed as of 2026-08-26.
# If php is unavailable, fall back to: visual review + targeted grep for
# matching braces / parentheses / quote pairs.
#   php -l functions.php          # only if php is present
#   php -l inc/<file>.php
#   php -l inc/admin/<file>.php
```

There is no linter config. Do not invent commands. If a PHP CLI becomes available, `php -l <file>` is the minimum syntax check; otherwise verification is `Read` + `Grep` + review only, and must be labeled as such.

## Environment limitations (current workspace — /home/user, verified 2026-09-06)

- **No PHP CLI, no WordPress, no MySQL, no wp-cli** → cannot run `php -l`, cannot activate/render the theme.
- **Node v20.20.2 + npm 10.8.2 ARE available** → Tailwind rebuild is possible after `npm install` if `assets/css/src/tailwind-input.css` changes. Compiled `tailwind.css` stays authoritative otherwise.
- **Python 3.13 + pytest + httpx/bs4/lxml available.** Partial T-103 landed 2026-09-06: theme-root portable in the 3 pin-bearing files — source-inspection tests (incl. all version pins) PASS here. Remaining stale `/home/z` refs: `conftest.py` (PHP_BIN/TOGGLE/RUN_PHP/db), `test_smoke.py`, `test_sales_team.py`, `test_wc_checkout.py`, `test_wc_integration.py`, `test_wc_leads.py`, `test_seo_schema.py`, `tests/php/run-demo-import.php`.
- **Old sandbox assets are NOT in this snapshot:** `scripts/` (run-all-tests.sh, wc-toggle-light.php, supervisor), `download/` packages, the WP install, self-built PHP — all retired; git history ships as `development/git/sanirma-history.bundle` (+ COMMITS.md). No `.git` dir.
- Theme root here: `/home/user/sanirma2/sanirma` — extracted 2026-09-06 from user-supplied `sanirma2.png` (a mislabeled zip); copy kept at `/home/user/sanirma2.zip`.

Implication: version/source claims can now be backed by executed pytest here; anything needing the PHP/WP runtime (or the badge-class live gate) must still be labeled review-only until T-103 completes.

## Architecture Rules

1. **Option-driven.** Every visible string, color, font, image, button, and section is configurable. **Never hard-code** a string or color in a template — read it via `sanirma_opt('key')` or `sanirma_is_on('key')` from `inc/options.php`. The schema of all keys lives in `inc/options-schema.php` (1094+ lines).
2. **Escape everything.** Output goes through `esc_url`/`esc_attr`/`esc_html`/`esc_js` (except admin-supplied raw HTML fields such as `head_code`/`footer_code`/`custom_js`, which are intentionally unescaped and marked with `phpcs:ignore`).
3. **Conditional display.** Fields use `'condition' => array( 'key' => 'value' | '!empty' | array('a','b') )`. Respect this when adding new fields.
4. **Repeaters are JSON-encoded arrays** stored as one option. Use `sanirma_rows()` / `sanirma_row()` helpers; never read the raw option.
5. **Palettes drive colors.** Selecting a palette rewrites BOTH dark and light color sets. CSS holds no fixed color — everything goes through `--snr-*` CSS variables computed in `inc/dynamic-css.php`. Use the tokens, never hard-coded hex values.
6. **Zero external requests.** No Google Fonts, no Gravatar (replaced with local SVG), no twemoji. Any new external URL must be justified and configurable to be disableable.
7. **SEO auto-disables** if Yoast/Rank Math/SEOPress/AIOSEO is active. Do not duplicate SEO tags.
8. **WordPress coding style** — tab indentation in PHP, prefixed `sanirma_` for all functions and post-meta keys, snake_case, `defined('ABSPATH') || exit;` at top of every PHP file.
9. **Gutenberg-light.** Block-library CSS is dequeued on pages without blocks. Block editor gets `assets/css/editor.css` only.

## Security Rules

- Never expose API keys, passwords, or `DB_*` constants.
- All form submissions check nonce (`sanirma_form`) and `current_user_can` where appropriate.
- Lead posts (`sanirma_lead`) are non-public and use `do_not_allow` create capability.
- Items added to the inquiry cart are validated against published real products/packages before submission (`sanirma_cart_check`).
- Inquiry emails go to a configurable `cart_sales_email`, falling back to the form email then `get_option('admin_email')`.

## Conventions to Follow

- File header docblock: `/**\n * <purpose>.\n *\n * @package Sanirma\n */`
- All PHP files start with `defined( 'ABSPATH' ) || exit;`
- Function docblock includes `@return` and `@param` types.
- Strings passed to translators use `__()`/`_x()` with text domain `sanirma` (note: project is not yet translation-ready, but the domain is registered).
- Admin URL helper: `admin_url('admin.php?page=sanirma&tab=<tab_key>')`.
- Frontend URLs: use `sanirma_url('<slug>')` from `inc/template-helpers.php` — it resolves page assignments, CPT archives, fragments, and queries correctly.

## Where to Look First

**Read `THEME-MAP.md` first — it is the complete map.** The table below is a quick index into it.

| Question | File(s) to read |
|---|---|
| What does the bootstrap load? | `functions.php` (53 lines, full map) |
| What options exist? | `inc/options-schema.php` (20 tabs, 95 panels, 686 options) → `inc/options.php` (helpers) |
| What post types / taxonomies? | `inc/post-types.php` |
| How is a front-end asset loaded? | `inc/enqueue.php` |
| Where do colors / CSS vars come from? | `inc/color.php` + `inc/dynamic-css.php` |
| Where do lead forms live? | `inc/forms.php` + `inc/form-builder.php` |
| Inquiry cart logic? | `inc/cart.php` + `inc/wc-cart-adapter.php` + `inc/wc-checkout-ajax.php` |
| SEO engine? | `inc/seo.php` (1291 lines) + `inc/seo-metabox.php` + `inc/admin/seo-audit.php` |
| Admin dashboard / menu? | `inc/admin/dashboard.php` + `inc/admin/fields.php` |
| Lead inbox? | `inc/admin/leads.php` (866 lines) |
| Demo content importer? | `inc/admin/tools.php` + `inc/demo-content.php` + `assets/demo/demo-content.json` |
| Template rendering helpers? | `inc/template-helpers.php` (725 lines) |
| Front page sections? | `front-page.php` + `template-parts/home/*.php` (13 sections) |
| Single / archive templates? | `single-sanirma_*.php`, `archive-sanirma_*.php` |
| Cards? | `template-parts/cards/*.php` |
| Page templates? | `templates/template-*.php` |
| The loan page? | `templates/template-loan.php` + the `loan` admin tab |
| **Where is everything else?** | **`THEME-MAP.md`** |

## Workflow (from Orchestrator)

`DISCOVER → PLAN → IMPLEMENT → VERIFY → REVIEW → DOCUMENT`

For every meaningful change, also consult (in order when relevant): `AGENTS.md` → `TASKS.md` → `SESSION_SUMMARY.md` → `PROJECT_MAP.md` → task-specific files.
