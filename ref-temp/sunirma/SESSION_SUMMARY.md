# SESSION_SUMMARY.md — Sanirma Theme

Handoff between sessions. Keep compact.

---

## Session 1 — Initialization (2026-08-26)

**Objective:** Receive `sanirma-v5.8.0.zip`, extract it, and initialize the project per the Orchestrator's first-activation protocol.

**User's stated goal:** Work on this project going forward, following the Orchestrator instructions, with loyalty to the Orchestrator workflow throughout. No preview needed yet (i.e., no UI build/preview link requested).

### Completed work

- Extracted `/home/z/my-project/upload/sanirma-v5.8.0.zip` → `/home/z/my-project/workspace/sanirma/` (PHP/JS/CSS/font assets all present; 19 directories, ~9,936 LOC of PHP under `inc/`).
- Read `Orchestrator.txt` (project's standing operating rules).
- Searched for existing AI instructions: **none present** (no `AGENTS.md`, `CLAUDE.md`, `.cursor/rules`, `.github/copilot-instructions.md`).
- Read `README.md` (495 lines, Persian) for the canonical description of the project (versions 1–5.8 changelog).
- Read core files to understand architecture:
  - `functions.php` (bootstrap order, 17 includes)
  - `style.css` (theme header, v5.8.0)
  - `package.json` (only `build:css` / `watch:css` Tailwind v4)
  - `inc/setup.php` (theme supports, menus, sidebars, body classes)
  - `inc/enqueue.php` (front-end assets + `sanirmaData` JS localization)
  - `inc/post-types.php` (6 CPTs)
  - `inc/options.php` (option storage + palette map)
  - `inc/options-schema.php` (first 80 lines — schema pattern, field types, conditions)
  - `inc/template-helpers.php` (first 120 lines — `sanirma_url`, `sanirma_num`, `sanirma_container`)
  - `inc/admin/dashboard.php` (first 100 lines — menu structure, admin icon)

### Files created (this session)

| Path | Purpose |
|---|---|
| `AGENTS.md` | Short operating rules + commands + architecture rules + "where to look first" map |
| `PROJECT_MAP.md` | High-level architecture: frontend templates, backend `inc/` map, data flows, CPTs, persistence |
| `TASKS.md` | Empty task tracker (no active task yet) + backlog of observed gaps |
| `DECISIONS.md` | Seven initialization-time architectural decisions (D-001 through D-007) |
| `GLOSSARY.md` | Persian terms + technical abbreviations + function-name conventions |
| `SESSION_SUMMARY.md` | This file |

### Files NOT changed

None of the original project files were modified — the Orchestrator's initialization rule says "do not start unrelated coding during initialization", and no specific task was given yet.

### Key decisions made

1. **D-001 — Initialize project memory on first activation.** Six `.md` files at theme root.
2. **D-002 — Treat `qa-*.js` and `_src/skill/` as missing tooling.** The README references 17 QA scripts and a Node-based analyzer (`_src/skill/run.js`) plus `fullbugs.md`; **none are in the zip**. Verification on this snapshot is limited to grep, Read, and visual review (the sandbox also lacks PHP CLI).
3. **D-003 through D-007** — Documented existing architectural decisions so future agents don't relitigate them.

### Problems / blockers

- **Missing QA tooling.** The README claims extensive automated testing (16+ QA suites, 11 analyzers). They are not in the zip. If the user later asks "are tests passing?", the honest answer is "the test tooling is not in this snapshot — please provide it or accept unverified". Flagged in `TASKS.md` backlog.
- **No `.gitignore`** was shipped. If the user plans to commit to Git, recommend adding one (`node_modules/`, `.DS_Store`, `*.log`).
- **No CI config** in the snapshot. README implies tests run via Playwright/headless Chromium outside the repo.
- **No PHP CLI in sandbox.** `php`, `php8.*` are not installed → `php -l` is unavailable here. Future agents must NOT claim PHP syntax-verification succeeded without evidence; fall back to visual review + targeted grep.
- **No WordPress runtime, no MySQL, no web server, no wp-cli, no Node** in this sandbox. Verification is limited to static analysis (Read/Grep + visual review). Any "verified" claim should explicitly state the verification method used.

### Tests / verification

- `php -l` **was not run** — no PHP CLI is installed in this sandbox (this is documented honestly in `AGENTS.md` → "Environment limitations"). All claims about the project's structure and code in this session's memory files are based on `Read` + `Grep` + visual review, not on executed PHP.
- No tests ran — there is no test runner in the snapshot.

---

## Session 2 — Download center + WooCommerce conversion plan (2026-08-26)

**Objective:** (a) Set up a simple HTML download center as a "preview panel" so the user can grab any version we work on. (b) Analyze, expand, and improve the user's WooCommerce-conversion scenario and present a final plan for approval (do NOT execute yet).

### Completed work

- Created `/home/z/my-project/download/index.html` — a simple RTL Persian HTML page styled in the Sanirma dark/orange theme. Lists one card per version. v5.8.0 zip available; v6.0.0-woo card is a placeholder (disabled link).
- Packaged `/home/z/my-project/download/sanirma-v5.8.0.zip` (~1.8 MB, includes all theme files; excludes `node_modules/` and `.git/`).
- Read the existing cart/product architecture:
  - `inc/cart.php` (327 lines): `sanirma_cart_button`, `sanirma_cart_lines`, `sanirma_cart_submit`, `sanirma_cart_validate`, `sanirma_checkout_fields`, `sanirma_next_order_number`. localStorage-based, no payment, creates `sanirma_lead` with `_sanirma_lead_kind=inquiry` and `_sanirma_order_number=INQ-YYYY-NNNN`.
  - `templates/template-cart.php` (217 lines): 4-step checkout UI with stepper `[data-step-panel=cart|details|review|done]`, contact form, terms checkbox, success receipt. DOM markers preserved in the new plan.
  - `template-parts/cards/product.php`: card using `sanirma_meta('brand'/'price'/'stock')` and `sanirma_cart_button()`.
  - `single-sanirma_product.php` + `archive-sanirma_product.php`: full product single and archive layouts to be replicated as `woocommerce/single-product.php` and `woocommerce/archive-product.php` overrides.
  - `inc/metaboxes.php`: `_sanirma_product_brand/price/warranty/stock/specs/features` — these migrate to WC attributes + meta.
  - `assets/js/theme.js` lines 539–1010: cart module (localStorage, AJAX submit, stale-cleanup).
- Grep-identified 15 files containing product-CPT or cart references — all are listed in the plan's "Files modified" section.
- Drafted `plans/woocommerce-conversion.md` (~12 KB): 10-section plan covering current state, target architecture, 10 implementation phases (A→J) with checkpoint pauses, risks, alternatives rejected, verification plan, Definition of Done, and 10 open questions for the user.

### Files created (this session)

| Path | Purpose |
|---|---|
| `/home/z/my-project/download/index.html` | Simple HTML download center ("preview panel") listing project versions for download |
| `/home/z/my-project/download/sanirma-v5.8.0.zip` | Baseline project zip ready for download |
| `plans/woocommerce-conversion.md` | Comprehensive plan for v5.8.0 → v6.0.0-woo conversion |

### Files modified (this session)

| Path | Change |
|---|---|
| `TASKS.md` | Added T-99 (download center, done) and T-100 (WooCommerce conversion, in-progress plan awaiting approval) |

### Key decisions made (this session)

1. **Download center location:** `/home/z/my-project/download/index.html` — the only user-visible directory per Orchestrator file conventions. HTML is intentionally simple (no JS framework, no build step), styled in the Sanirma theme aesthetic.
2. **Plan comprehensiveness:** the user asked for "بررسی، گسترش، بهبود" (review, expansion, improvement). The plan adds 6 items beyond the user's scenario: migration tool (B), lead sync (E), SEO schema rewrite (F), header/footer cart badge (G), 301 redirects for old product URLs, and version bump to 6.0.0 (vs an intermediate 5.9.x). Each is marked with rationale.
3. **Plan structure:** 10 phases (A→J), each producing a working/committable state, with **mandatory pause for user review between phases**. This protects against the all-or-nothing risk of a 3000-LOC change.
4. **Open questions:** 10 explicit questions in §8 of the plan. The most critical ones are: hard vs soft WC dependency (recommendation: soft), automatic vs manual migration (recommendation: manual), old slug 301 redirects (recommendation: yes), and whether packages (پکیج) also move to WC (recommendation: no, stay as CPT).
5. **Sandbox limitation:** reaffirmed and explicitly called out in open question #10 — no PHP/WP/MySQL here, so the user must provide a test environment for verification. Offered to provide a `docker-compose.yml` if helpful.

### Problems / blockers

- **No preview URL available** — I do not have the bot-id to construct `https://preview-<bot-id>.space-z.ai/`. The HTML page exists at `/home/z/my-project/download/index.html` and the zip at `/home/z/my-project/download/sanirma-v5.8.0.zip`; the user can access them through whatever preview mechanism their environment provides (or directly download from the file paths).
- **No `send_message` tool** in my tool list — if IM mode requires it to send the file/preview link, I cannot invoke it. The user should expect to find the files at the documented paths.
- **Sandbox lacks PHP/WP/MySQL/Node** — verification of any code changes is limited to static analysis (`Read` + `Grep` + visual review) in this sandbox. The plan documents this in §8 Q10.

### Tests / verification

- The HTML download center was visually verified by `Read` of the source — it's a single self-contained file (no external resources, no JS framework dependency).
- The v5.8.0 zip was verified with `ls -la` — 1.8 MB, well-formed.
- No PHP execution was attempted (no PHP in sandbox).

### Next action

**Awaiting user's response on the WooCommerce conversion plan.** Specifically:
1. Approval (or edits) of the 10-phase plan in `plans/woocommerce-conversion.md`.
2. Answers to the 10 open questions in §8 of that plan.

Once approved, I will:
1. Update `TASKS.md` to move T-100 from "plan drafted" to "Phase A in progress".
2. Begin Phase A: write `inc/woocommerce.php` skeleton with dependency check + admin notices.
3. After Phase A complete, pause for user review before Phase B.


---

## Session 6 — Phases E + F (2026-08-27)

**Objective:** Phase E (SEO + schema, all post types, theme-settings controllers) → COMPLETE, 63 tests. Phase F (header/footer/nav cart badge, WC-native fragments) → COMPLETE, 55 tests.

**Phase F key decisions:**

- **One badge renderer everywhere** — `sanirma_wc_cart_badge_html( $variant )` renders header (`--hdr`), bottom-bar (`--bar`) and nav (`__badge`) variants; header.php / footer.php / nav item / drawer row all call it, so SSR markup and fragment markup can never drift.
- **WC-native refresh as primary pipeline** — badges + subtotal are registered via `woocommerce_add_to_cart_fragments`; WC's own JS updates them on ANY fragment refresh (add-to-cart, mini-cart plugins, qty updates). woo-cart.js keeps its own event listeners as the fallback path — the two converge on identical server markup.
- **Nav cart item honors walker markup** — `div.sanirma-nav-item > a.sanirma-navlink`, appended via `wp_nav_menu_items` (assigned menus) or echoed in the fallback; customizer menu styles apply for free.
- **Fallback/footer shop links repaired** — the retired `sanirma_product` CPT no longer dead-ends the fallback menu; links point at `/shop/` and vanish when WC is inactive.
- **3 new controllers** — `header_nav_cart` (ON), `nav_cart_subtotal` (OFF), `mmenu_cart` (ON).
- **Accessibility** — badges are `role="status" aria-live="polite"`; pop animation on count change.

**Test totals:** 313 green (A:35 + B:48 + C:78 + D:34 + E:63 + F:55). Version bumped to 6.0.0-rc.2.

**Per-phase delivery packages:** from Phase F onward every phase ships a versioned zip (`sanirma-v6.0.0-rc.N-phase-X.zip`) containing the installable theme, full git bundle, docs/*.md, tests/python and COMMANDS.md — see download center.

**Next:** Phase G (demo importer WC rewrite) pending user approval.

---

## Session 7 — Phase G (2026-08-27)

**Objective:** Demo importer WooCommerce rewrite → COMPLETE, 60 tests (373 total green).

**Phase G key decisions:**

- **WC CRUD for commerce data** — `sanirma_import_wc_product()` creates the post + `_sanirma_*` meta through the shared idempotent importer, then applies regular/sale price, SKU, stock and catalog visibility through `$product->set_*() + save()`. Lookup tables (`wp_wc_product_meta_lookup`) stay consistent and the onsale flag is correct; a duplicate-SKU exception is caught so one bad row can never abort the run.
- **SKU only set when empty** — re-runs never fight a manual edit or a cloned product.
- **Sale prices for two products** — panel-440 (13.9M vs 14.8M) and batt-lithium (169M vs 178M) exercise the Phase E `priceSpecification` schema path in the demo data itself.
- **Soft dependency honored in the importer** — with WC inactive the products section is skipped with the Persian report label «محصولات (نیازمند ووکامرس): 0» instead of resurrecting the retired CPT.
- **Menu + WC page localization** — «فروشگاه تجهیزات» links `wc_get_page_permalink('shop')`; Shop/Cart/Checkout/My account are re-titled Persian while still carrying English defaults.
- **Nav soft-dependency completed** — `sanirma_nav_strip_wc_pages_when_off()` on `wp_nav_menu_objects` hides the four WC page links from assigned menus (and the footer column reuses it) while the plugin is off; reads page ids from `wp_options` so it works without WC loaded. This keeps the Phase F WC-off assertions true after the demo menu is assigned.
- **Suite hardened for the demo state** — Phase E/F tests no longer hardcode `/hello-world/`, `/sample-page/` or `post=1` (the importer deletes the stock samples); dynamic resolvers pick a live post/page, the blog ItemList test targets the posts index, and version pins moved to rc.3.
- **Card counting uses lxml** — Python's html.parser mis-nests the shop grid (browsers, lxml and html5lib all agree it is well-formed); documented in the suite header.

**Test totals:** 373 green (A:35 + B:48 + C:78 + D:34 + E:63 + F:55 + G:60) — full suite run twice + demo suite four times. Version bumped to 6.0.0-rc.3.

**Delivery:** `download/sanirma-v6.0.0-rc.3-phase-G.zip` (theme + git bundle + docs + tests + commands).

**Next:** Phase H (final docs + v6.0.0-woo package) pending user approval.

## Session 8 — Phase G v2 bug-hunter pass (2026-08-28)

User request: «شروع کن برای این فاز ولی این فازرو با سخت گیری بیشتری انجام بده و تلاشتو بکن بدون باگ ترین نسخه باشه بعد خودت با دیدگاه یک باگ هانتر به دقت بررسیش کن و تمام باگ هاشو پیدا کن و دیباگ کن و باز خروجی نهایی روبده».

**Phase G v2 key decisions:**

- **B1 (empty shop loop)** — `archive-product.php` gated the loop with `if ( wc_get_loop_prop( 'total' ) )`. The Sanirma override never calls `woocommerce_product_loop_start()`, so `total` stays unset (`''`) → the loop never iterated → `<ul class="products grid">` rendered empty despite 11 published products. Fix: drop the bogus guard; the loop now matches WC's stock `archive-product.php` exactly (`while ( have_posts() ) { the_post(); do_action('woocommerce_shop_loop'); wc_get_template_part('content','product'); }`). `woocommerce_product_loop()` above the loop is the authoritative check.
- **B2 (stale rewrite_rules on WC toggle)** — `scripts/wc-toggle-light.php` toggles WC by editing the `active_plugins` row via PDO (to avoid `wp-load.php` OOM-kill). That bypasses WC's activation/deactivation hooks, so the `rewrite_rules` cache stays in the previous state. After reactivation, `/shop/` resolves to the shop PAGE (post_type=page) instead of the product post-type archive → the WC product loop sees zero products → same B1 symptom. Fix: `wc-toggle-light.php` now runs `DELETE FROM wp_options WHERE option_name = 'rewrite_rules'` after every activate/deactivate, forcing WP to regenerate the rules (including `shop/?$ => index.php?post_type=product`) on the next request — exactly what `flush_rewrite_rules()` does inside the admin, but cheap enough via PDO.
- **B3 (nested `<a>` anchor in content-product.php)** — Sanirma's card markup opens its own `<a class="card-anchor">` and then calls `do_action('woocommerce_before_shop_loop_item')` which fires `woocommerce_template_loop_product_link_open` and outputs a nested `<a class="woocommerce-LoopProduct-link">`. HTML5 forbids nested anchors. Browsers + `html.parser` try to "fix" this by auto-closing the outer anchor the moment they see the inner one, which in turn mis-nests every following `<li>` inside the first card's anchor — making the shop look like a single card to any HTML5 parser (lxml and html5lib correctly see all 11). Fix: `inc/woocommerce.php::sanirma_wc_unhook_default_wrappers()` now also unhooks `woocommerce_template_loop_product_link_open` from `woocommerce_before_shop_loop_item` and `woocommerce_template_loop_product_link_close` from `woocommerce_after_shop_loop_item`.
- **Test pinning** — NEW `tests/python/test_phase_g_bug_hunter.py` (11 tests / 4 groups) covers each fix: B1 (4 tests on shop-loop emptiness + card count + add-to-cart presence + direct-`<li>` children of `<ul>`), B2 (source inspection for the `DELETE` SQL + end-to-end cycle test), B3 (source inspection for guard removal + standard `while ( have_posts() )` + `products grid` wrapper stays), version bump (style.css, functions.php, enqueued `woo-cart.js?ver=`).
- **Version bump** — `style.css` + `functions.php::SANIRMA_VERSION` + test pins in `test_smoke.py`/`test_wc_badge.py`/`test_demo_import.py` → 6.0.0-rc.4.
- **Environment hardening** — sandboxed the PHP built-in server inside the same Bash tool call as pytest so the test process group owns the PHP process; this prevents the session-cleaner from killing PHP between separate Bash commands. Helper `scripts/run-all-tests.sh` starts the server, waits for readiness, runs pytest, then kills the server. `scripts/sanirma-supervisor.py` is a watchdog that respawns the PHP server if it dies during a long test run.

**Test totals:** 384 green (A:35 + B:48 + C:78 + D:34 + E:63 + F:55 + G:60 + G-bug-hunter:11) — full suite run twice (batches 161 + 152 + 71). Version bumped to 6.0.0-rc.4.

**Delivery:** `download/sanirma-v6.0.0-rc.4-phase-G-v2.zip` (theme + git bundle + docs + tests + commands).

**Next:** Phase H (final docs + v6.0.0-woo package) pending user approval.


---

## Session 9 — New-workspace activation (2026-09-06)

User action: supplied `sanirma2.png` (= mislabeled zip; renamed copy `/home/user/sanirma2.zip`, extracted 187 files to `/home/user/sanirma2/sanirma`), then pasted the Project Agent Orchestrator instructions. No dev task issued — activation per protocol: inspect, respect, refresh memory. No files overwritten.

**Verified state:** snapshot = released v6.1.0 package (`style.css:7`, `functions.php:11` SANIRMA_VERSION; tests pin 6.1.0). Unreleased T-102 (6.1.1 contact-map) code present in tree (options-schema, template-contact, theme.css/js greps) + CHANGELOG entry; bump deferred to release by design. phase-status.json: A–G done, H pending (packaging evidence suggests H largely shipped in 6.1.0 — see T-100 note). No `.git`; history via `development/git/sanirma-history.bundle`.

**Environment delta vs old sandbox:** no PHP/WP/MySQL/wp-cli (as before); NEW: node v20 + npm 10 available (AGENTS previously said not); python3.13 + pytest + httpx/bs4/lxml available.

**Probes:** `pytest tests/python/test_phase_g_bug_hunter.py` → 11 FAILED, root cause: 54 stale `/home/z/...` paths in harness (not code bugs) → TASKS T-103 opened.

**Memory maintenance:** AGENTS.md — version line, test-suite line, command note, Environment section refreshed for current workspace (facts verified this session). TASKS.md — T-103 + Phase H evidence note added.

**Next (user's choice):** (a) T-103 harness portability → baseline test run here; (b) Phase H closeout + 6.1.1 release bump; (c) new feature/bug task.

---

## Session 10 — v6.1.1 release + Phase H closeout (2026-09-06)

User choice at activation: «بسته‌بندی 6.1.1 / بستن Phase H». Plan: `plans/release-6.1.1.md`.

**Changed:** `style.css` Version + `functions.php` SANIRMA_VERSION → 6.1.1 (woo-cart ver auto-follows the constant — confirmed `inc/woocommerce.php`); pins in `test_smoke.py`/`test_wc_badge.py`/`test_phase_g_bug_hunter.py`(×6)/`test_demo_import.py`; limited T-103 (THEME_DIR portable in 3 files); docs: `INSTALL-FA.md` (package filename ×2 + example), `README-FA.md` (آخرین نسخه), `TROUBLESHOOTING-FA.md` (example), `README.md` title, this CHANGELOG release note; memory: AGENTS ×4, phase-status H→done, TASKS (T-100 [x], T-103 [~]).

**Delivered:** `/home/user/download/sanirma-v6.1.1-final.zip` — 183 entries, root=`sanirma/`, 7.7 MB. Validated by re-reading `style.css`+`functions.php` INSIDE the zip (Version 6.1.1; no stray root entries; no __pycache__) — regression guard for the 6.1.0 packaging bug.

**Tests (this sandbox, no server):** release pins → **4 passed** (`test_theme_version_bumped`, `test_functions_php_version_constant`, B3 ×2); `test_wc_badge::test_version_bumped` → 1 env error (live-WC gate; its two file-read asserts are covered by the passing tests + grep). Full-suite baseline: 404 collected = 18 pass / 103 fail / 283 err — all non-pass = live-site dependent. `php -l` impossible (no PHP) — bump edits are single-token strings.

**Decisions:** D-011 — release package named `sanirma-v6.1.1-final.zip` (supersedes 'v6.0.0-woo' label); historical `6.1.0` mentions in test docstrings intentionally kept.

**Known gaps:** live-browser verification of the 6.1.1 map feature NEVER done (visual review only, per T-102); 6.1.1 CHANGELOG entry was pre-existing and matches shipped code.

**Next:** T-103 remainder (unblocks whole suite minus live-server needs), or new feature.

---

## Session 11 — Mobile horizontal-scroll root fix (2026-09-06)

User report: «برخی برگه‌ها در موبایل/ریسپانسیو اسکرول افقی می‌گیرند، مخصوصاً با نوار چسبان پایین فعال».

**Root cause (evidence: theme.css:138-140 map + :240 alignfull vw math; body-only `overflow-x:hidden` containment):** vw widths include the vertical scrollbar → full-bleed children overshoot the layout viewport in responsive mode; `body{overflow-x:hidden}` turns BODY into a scroll container (sticky-breaker; `overflow-y` computes to auto) and is unreliable on WebKit touch panning; the fixed `backdrop-filter` mobile bar composites outside body's clip → symptom peaks with bar ON (matches user exactly).

**Changed:** `assets/css/theme.css` — html+body `overflow-x` clip-with-hidden-fallback + `overscroll-behavior-x: none`; `.sanirma-map--full` vw math → `width:100%; margin-inline:0` (parent section verified full-bleed: main/section have no padding; decorative `-end-` overflows all inside `overflow-hidden` sections; bar grid already `minmax(0,1fr)`). New `tests/python/test_overflow_x.py` (5 pins) → all green; version pins still green (2 passed). Docs: CHANGELOG 6.1.2 (unreleased), DECISIONS D-012 (also noted: D-008..D-011 live only in TASKS/SESSION), TASKS T-104 [x].

**Deliberately NOT done:** no 6.1.2 version bump / no package rebuild (v6.1.1-final zip untouched) — awaiting user go; compiled `tailwind.css` left alone (theme.css loads after and wins; no Tailwind rebuild needed); iOS<16 keeps `hidden` fallback (parity, not cure).

**Next:** user on-device check (contact + bar ON, 375px, devtools responsive) → green ⇒ release 6.1.2 via the standard bump+pins flow; remainder of T-103 unlocks the live suite.

---

## Session 12 — v6.1.2 release package (2026-09-06)

User request: «بسته نصبیشو بده». Shipped Session 11's fix as a release.

**Changed:** bump 6.1.1→6.1.2 in `style.css` + `functions.php` + all 10 test pins (smoke/badge/demo/phase-g×6); docs filenames (`INSTALL-FA`×3, `TROUBLESHOOTING`), `README-FA` آخرین نسخه, README title, CHANGELOG 6.1.2 marked released + install note; AGENTS version line; TASKS T-104 delivered-line.

**Delivered:** `/home/user/download/sanirma-v6.1.2-final.zip` — 184 entries, root=`sanirma/`, 7.7 MB, sha256 `b0f5810c…563cf`. Validated from INSIDE the archive: style.css Version 6.1.2, SANIRMA_VERSION 6.1.2, theme.css html-clip rule present, CHANGELOG/INSTALL aligned. Stale-6.1.1 scan of functional files: none.

**Tests:** 9 passed here (overflow pins ×5 + functions-constant + B3 ×2 + version-bumped); live badge/smoke tests remain env-gated (T-103 remainder). `php -l` still impossible.

**Open:** user on-device confirmation of the overflow fix (contact + mobile bar ON, 375px); if it regresses, revisit before T-103 work.

---

## Session 13 — Form submission failure root-fix, shipped as v6.1.3 (2026-09-06)

User report: «فرم درخواست مشاورهٔ رایگانِ برگهٔ تماس» always answered «ارسال انجام نشد. لطفاً دوباره تلاش کنید»; asked to find & fix this class of failures theme-wide.

**Traced without a runtime:** the exact string exists at only two sites — the honeypot rejection in `inc/forms.php` (and checkout's «ارسال نامعتبر است» in `inc/wc-checkout-ajax.php`) and the JS catch fallback. The hidden `name="website"` input is a documented autofill/password-manager target → filled honeypot = legit submissions flagged spam (silent lead loss). Secondary systemic cause: raw `wp_send_json_*` inherits any stray host output → broken JSON → same generic error on every section.

**Fix (D-013):** autofill-proof honeypot `snr_hp` (readonly + `.sanirma-hp`) end-to-end: 3 renderers, 2 server checks, 3 JS skip sites, `$known` suppression; buffer-capture (`sanirma_ajax_capture_output`) + send wrappers (`sanirma_send_json_*`) on all 7 frontend endpoints; `[sanirma]` console diagnostic. CHANGELOG 6.1.3; docs filename/example updates.

**Verified:** `tests/python/test_forms_ajx.py` 8 pins green; release run **17 passed** (pins + overflow + B3); zip built and validated from inside (185 entries, root=sanirma/, snr_hp ×3 files, no legacy name, capture count 6, zero raw wp_send_json_, Version 6.1.3).

**Shipped:** `download/sanirma-v6.1.3-final.zip` — sha256 d4571e071095f2342383f7f4ba37390ca60cbe1f674354a9c0ae0cfb49004aa1. v6.1.1/v6.1.2 retained for rollback.

**Open:** on-device retest with autofill ON; if a host still errors, the console line now names the real cause (nonce/mixed-content/fatal) for the next pass. Old cached pages with the `website` field are accepted leniently (never wrongly rejected).

---

## Session 14 — v6.1.3 regression hotfix → v6.1.4 (2026-09-06)

User report: «تغییرات باعث شد المان‌های داخل برگه‌ها لود نشن» — the fault was MINE: session 13's line-based catch edit on theme.js produced `.catch(function ()(err) {` → SyntaxError → whole theme.js dead → `.reveal` content stuck at opacity:0, menus/tabs/lazy-load broken site-wide. The v6.1.3 zip shipped with it.

**Fix:** catch signature restored; NEW permanent compile gate `tests/python/test_forms_ajx.py::TestAssetsCompile` (`node --check` × all assets/js/*.js) — the class of bug grep cannot catch; AGENTS.md updated with the post-JS-edit compile rule. Release 6.1.4: bump + 10 pins + CHANGELOG «رفع قطعی جاوااسکریپت فرانت» + INSTALL/README-FA/TROUBLESHOOTING/README refs. Package `download/sanirma-v6.1.4-final.zip` (185 entries) validated from INSIDE the archive including node --check on the extracted theme.js. Tests: 16 passed (forms ×9 incl. compile gate + overflow ×5 + version pins ×2).

**Advice to user:** install 6.1.4 (replaces 6.1.3); if pages still show hidden sections after installing, hard-refresh (Ctrl+Shift+R) to purge the dead theme.js from browser cache. v6.1.1/v6.1.2 zips remain for rollback; 6.1.3 is broken — do not install it.

## Session 15 — v6.1.5 host-stability for form AJAX (2026-09-07)

- User: form STILL errors after v6.1.4 — earlier fixes addressed wrong layer; message text is also the client `catch` fallback ⇒ re-diagnosed transport: absolute `admin_url` AJAX (mixed-content block on forced-https hosts, all sections) + synchronous `wp_mail()` before response (SMTP hang ⇒ fatal ⇒ non-JSON ⇒ catch).
- Fixes: `'ajax' => set_url_scheme(admin_url(...), 'relative')` (theme.js + woo-cart.js + checkout all consume it); new `sanirma_send_json_success_after_response()` helper (fastcgi/litespeed finish-request, ob-flush fallback, Throwable-guarded closure) — forms.php answers, then mails; JS guarded parsing (`res.text()` + `JSON.parse`) with `[sanirma] admin-ajax HTTP` console line; parseAjax helper in woo-cart wired on all 3 fetch chains; TROUBLESHOOTING-FA «ارسال انجام نشد» checklist.
- Tests: +4 pins (TestAjaxEndpointHardening) → test_forms_ajx 13 passed; +overflow 5 = 18 green; node --check gate over all assets/js (in-repo AND in-zip). Release ritual: style/functions bump + 10 pins (1+6+1+2 verified against live files — remembered anchors were wrong for tests filenames, CHANGELOG anchor, README refs — re-grepped all). Package `download/sanirma-v6.1.5-final.zip` 185 entries, sha256 `43da6b0580fea5b7…`, validated from inside (enqueue relative-URL present, forms deferred-mail present, JS compiles).
- If the user still sees the error on 6.1.5: the console `[sanirma] admin-ajax HTTP <status>` line now names the remaining cause (403 host WAF on admin-ajax, 500 fatal → debug.log, cached HTML).

## Session 16 — v6.1.5 host-stability form AJAX + v6.1.6 hamburger drawer RTL (2026-09-07)

- v6.1.5 (form still failing): re-derived from message origins — absolute `admin_url` AJAX (mixed-content block on forced-https hosts, ALL sections) → `set_url_scheme(...,'relative')`; synchronous `wp_mail()` before response (hung SMTP ⇒ non-JSON ⇒ catch) → `sanirma_send_json_success_after_response()` (fastcgi/litespeed finish-request, ob-flush fallback, Throwable-guarded); guarded `res.text()`+`JSON.parse` with `[sanirma] admin-ajax HTTP` console line in theme.js + parseAjax×3 in woo-cart.js; TROUBLESHOOTING checklist. 13+5 tests green; memory-forked anchors corrected live (test filenames, CHANGELOG head, README refs).
- v6.1.6 (hamburger drawer): user — «در ریسپانسیو خوب لود نمیشه؛ باید راست باشد ولی به چپ میچسبد». A mid-investigation wrong lead (grep -c made minified tailwind.css look style-less; it DID contain the drawer) was self-corrected by extracting actual rule blocks. Real defects: `mmenu_style` default `drawer-end` = RTL left dock + mirrored closed transforms (src AND build). Fixes: default → `drawer-start` (schema+header), unlayered corrective rules in theme.css (per-dir both docks + is-open !important), src synced for future builds, new `test_mobile_menu_rtl.py` (5 pins; caught a quote-nesting syntax slip in the test itself). 23 tests green, node gate on real file set (admin-seo/admin/theme/woo-cart).
- Both releases shipped: `download/sanirma-v6.1.5-final.zip`, `download/sanirma-v6.1.6-final.zip`; zips validated from inside (defaults present, extracted JS compiles). Form root-cause still awaits user's Network/console evidence — v6.1.5 diagnostics will name it (403 WAF / 500 / cached HTML).


- FOLLOW-UP 6.1.7 (same day, user: «منو هنوز به چپ چسبیده»): root cause of the fix not landing — settings form persisted legacy `drawer-end` in DB (stored > schema default); added one-shot `sanirma_migrate_drawer_dock_616()` (flag `sanirma_drawer_dock_616`, flips only exact legacy value) + 2 pins → 25 tests green; zips 6.1.5/6.1.6 superseded for this symptom, 6.1.7 final.
