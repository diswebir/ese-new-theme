# DECISIONS.md — Sanirma Theme

Important architectural decisions, recorded so future agents don't relitigate them.

> Format: **Decision → Reason → Alternatives → Consequences**

---

## D-001 — Initialize project memory on first activation

**Decision:** Create `AGENTS.md`, `PROJECT_MAP.md`, `TASKS.md`, `DECISIONS.md`, `GLOSSARY.md`, `SESSION_SUMMARY.md` at theme root on first contact with the repository (no existing AI instructions found in `sanirma-v5.8.0.zip`).

**Reason:** The Orchestrator requires persistent project memory; the README references tooling and decisions scattered across 495 lines that future agents would otherwise have to re-read in full on every session. Persistent memory reduces redundant reads.

**Alternatives considered:**
- Read the README each session → cheap to set up but burns tokens every session.
- Put memory under `docs/` subfolder → splits memory from theme root, harder to spot.
- Skip memory entirely until first real task → violates Orchestrator "initialize on first activation".

**Consequences:**
- Six new `.md` files at theme root (≈28 KB total).
- Future agents read these first instead of the README.
- README stays the authoritative user-facing doc; memory files are agent-facing.
- Maintenance burden: memory files must be updated when architecture changes; flagged in `AGENTS.md` "Where to Look First" section.

---

## D-002 — Treat `qa-*.js` and `_src/skill/` as missing tooling

**Decision:** Do NOT claim any test/QA suite passes. Treat README's references to `qa.js`, `qa-settings.js`, `qa-semantics.js`, `qa-seo.js`, `qa-privacy.js`, `qa-admin.js`, `qa-palette.js`, `qa-lpalette.js`, `qa-nav.js`, `qa-cart.js`, `qa-leads.js`, `qa-mobile.js`, `qa-contrast.js`, `qa-contrast-admin.js`, `qa-fixes.js`, `qa-interactions.js`, `qa-checkout.js` and `_src/skill/run.js` (11 analyzers + `fullbugs.md` output) as **absent** until the user provides them.

**Reason:** A recursive `find` of the extracted zip confirms none of these paths exist. Claiming they pass without evidence would violate Orchestrator non-negotiable rules ("Never claim verification without actual evidence").

**Alternatives considered:**
- Reconstruct the QA scripts from the README description → speculative and risky; scripts of that complexity could not be reproduced faithfully from prose.
- Download from a public source → no link available; might not match v5.8.0 anyway.
- Ignore the gap and pretend tests exist → violates "evidence over assumptions".

**Consequences:**
- Verification set on this snapshot shrinks to: `php -l` (when PHP CLI is available — it is NOT in this sandbox), targeted grep/Read, manual review.
- In this sandbox specifically, even `php -l` is unavailable, so verification is limited to static analysis (`Read` + `Grep` + visual review). Documented honestly in `AGENTS.md` → "Environment limitations".
- If the user later asks "are tests passing?", the honest answer is "the test tooling is not in this zip — please provide it or accept unverified".
- Logged in `TASKS.md` backlog so a future agent can pick it up.

---

## D-003 — Theme uses `phpcs:ignore` for intentional raw output

**Decision:** Allow three specific admin-configured raw-HTML fields (`head_code`, `footer_code`, `custom_js`) and the `sanirma_esc_src()` data-URI helper to bypass output escaping, marked with `// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped`. Document this in `AGENTS.md`.

**Reason:** These fields are admin-only (require `manage_options`), the admin is the trusted user, and the use case is exactly "paste your GA4/GTM/Search Console code here". Forcing escape would break the feature.

**Alternatives considered:**
- Force `wp_kses` with a strict allowlist → too restrictive (would strip most analytics snippets).
- Block raw HTML entirely → kills a documented feature.
- Move to a Custom HTML block instead → different UX, breaks the admin panel flow.

**Consequences:**
- `phpcs` will show these three (and only these three) escape-violation warnings. They are expected; do not "fix" them by adding `esc_html` etc.
- Any new raw-output field MUST go through admin-trust review and be similarly documented.
- Data-URI SVG favicon and admin menu icon go through `sanirma_esc_src()` and `sanirma_admin_menu_icon()` respectively, both with `phpcs:ignore` and a comment explaining why.

---

## D-004 — Inquiry cart has no online payment

**Decision:** The "inquiry cart" looks like a checkout flow (4 steps, qty stepper, INQ-YYYY-NNNN number, success receipt) but performs **no payment**. Items are validated against real published products/packages, sent to a sales email, and stored as a `sanirma_lead` post with `_sanirma_lead_kind=inquiry`.

**Reason:** Solar EPC companies sell via consultative sales, not self-serve checkout. The flow gives users a familiar "cart" UX while routing the actual inquiry to sales.

**Alternatives considered:**
- Integrate WooCommerce → out of scope, contradicts "no plugins required".
- Real payment (Stripe/IR gateways) → out of scope, requires PCI/IRAN compliance.
- Plain contact form → already exists separately for counseling/quote; the cart is for multi-item inquiries.

**Consequences:**
- The price column shows "بدون پرداخت آنلاین / استعلام قیمت" (no online payment / price inquiry).
- Items are de-duplicated (one product → one line), qty is informational only.
- `_sanirma_order_items` stores an array of `{post_id, qty, title, brand}` JSON.
- Cart cleaning runs `sanirma_cart_check` on cart page load — drafts/trashed products auto-remove.

---

## D-005 — Local fonts only; no Google Fonts, no Gravatar, no twemoji

**Decision:** Vazirmatn (9 weights) + Lalezar ship as woff2 inside `assets/fonts/`. Admin Vazirmatn is enforced across wp-admin (toggleable). Gravatar replaced by local SVG avatar. WordPress emoji (twemoji from `s.w.org`) disabled site-wide.

**Reason:** The target market is Iran — Google Fonts and `gravatar.com` are slow/unreachable without VPN. Zero external requests is a documented selling point and is verified by `qa-privacy.js` (in the README; not present in this snapshot).

**Alternatives considered:**
- Use a CDN with Iran presence → adds a dependency and a privacy concern.
- Use system fonts only → loses the Vazirmatn brand identity.
- Keep Gravatar for users who set one → privacy regression.

**Consequences:**
- Any new external font/CDN/avatar URL must be admin-toggleable AND default off.
- Font preload tags are emitted for the two primary weights (Regular + SemiBold).
- All `get_avatar` calls filter through `sanirma_lazy_images` and produce local SVGs.

---

## D-006 — Color palette drives both dark and light mode

**Decision:** Selecting a palette (`solar`, `ocean`, `forest`, `violet`, `ruby`) writes **both** the dark and the light color sets at once. Light mode has its own palette picker (since v5.2) but the default keeps them in sync.

**Reason:** Without this, dark mode could be "solar" (orange) while light mode stayed "ocean" (blue) — a jarring jump on toggle. Default sync = a coherent brand identity across modes.

**Alternatives considered:**
- Keep them fully independent → user experience breaks the brand identity.
- Force only one palette → too restrictive.
- Hard-code colors in CSS → already tried pre-v5.1; abandoned because changes require editing CSS files.

**Consequences:**
- `inc/dynamic-css.php` emits two sets of `--snr-*` vars (one for `:root`, one for `.light`).
- `inc/color.php` computes WCAG-safe variants of each palette color for foreground/background pairs.
- Adding a new palette requires updating `sanirma_palettes()` in `inc/options.php` (both `dark` and `light` arrays).
- No hard-coded color values anywhere in CSS; everything reads from CSS vars.

---

## D-007 — SEO engine auto-disables on Yoast/Rank Math/SEOPress/AIOSEO

**Decision:** If any of the four major SEO plugins is active, Sanirma's SEO engine (meta tags, JSON-LD graph, sitemap, robots.txt rules) returns early and emits nothing.

**Reason:** Duplicate canonical/OG tags cause SEO problems worse than missing tags. Auto-disable is safer than asking the user to remember.

**Alternatives considered:**
- Force-disable Sanirma SEO with a manual toggle → user-unfriendly and easy to forget.
- Always emit Sanirma SEO → duplicate tags, harms rankings.
- Detect only the most popular plugin (Yoast) → incomplete coverage.

**Consequences:**
- `inc/seo.php` checks at the top of each output function with `class_exists()` for `WPSEO_Options`, `RankMath`, `seopress_init`, `aioseo()` — if any is present, return.
- Admin SEO metabox still works (it doesn't conflict), but its output is filtered out by `inc/seo.php` when a plugin is active.
- Documented in README §9 and `AGENTS.md`.

---

## D-012 — Page-level horizontal containment via `overflow-x: clip` on html; no vw math for already-full-bleed sections

**Decision (2026-09-06):** Horizontal overflow is contained at the root: `html { overflow-x: hidden; overflow-x: clip; overscroll-behavior-x: none; }` and `body { …; overflow-x: clip; }` in `assets/css/theme.css` (loads after compiled Tailwind, which keeps only its `hidden` fallback). Full-bleed children whose parent section already spans the viewport (`.sanirma-map--full`) must use `width: 100%` — never `100vw`/`calc(50% - 50vw)`. The `100vw` trick remains ONLY for `.alignfull` (blocks inside a constrained content wrapper) where the parent cannot be full-bleed.

**Reason:** `100vw` includes the vertical scrollbar width, so vw-sized elements overshoot the layout viewport whenever the scrollbar takes space (desktop "responsive mode", some Android) — the root of the reported side-scroll. `body{overflow-x:hidden}` was the only safety net and is a broken one: pairing `hidden` with `overflow-y: visible` computes y to `auto`, making BODY a scroll container (breaks `position: sticky` — used by `.sanirma-summary` and header — and on WebKit does not reliably stop touch panning). A fixed, backdrop-filter-composited bottom bar sits outside the body clip and visibly reveals the leak — why the bug was worst with the mobile bar ON. `clip` never creates a scroll container and cannot be panned at all; `hidden` before it keeps old engines (iOS < 16) at parity, never worse.

**Alternatives considered:**
- Strip the full-bleed trick from `.alignfull` too → breaks the WP block's intended edge-to-edge behavior inside constrained content.
- `overflow-x: hidden` on html only → still scrollable programmatically/scrollLeft persists; sticky quirks remain on iOS.
- `touch-action: pan-y` → kills legitimate horizontal panning inside map iframes and marquees.
- Adding `overflow:clip` to every decorative section → whack-a-mole; the offenders' parents already have `overflow-hidden`.

**Consequences:**
- Pinned by `tests/python/test_overflow_x.py` (5 source pins: fallback order, map has no vw, alignfull is the sole vw user, bar grid stays `minmax(0,1fr)`).
- On iOS < 16 the `hidden` fallback applies (same behavior as before the fix — no regression, no full cure).
- NOTE: D-008–D-010 live only in `TASKS.md` (map session) and D-011 in `SESSION_SUMMARY.md` (package naming) — DECISIONS.md was not updated for them; numbering resumes here.

---

## D-013 — Spam honeypot must be autofill-proof (`snr_hp` + readonly + marker class); frontend AJAX must emit buffer-clean JSON

**Decision (2026-09-06, v6.1.3):** The honeypot field is `name="snr_hp"`, `readonly`, marked with class `.sanirma-hp`, hidden by Tailwind's `hidden`. Server-side spam rejection reads ONLY `snr_hp`; the legacy name `website` stays in `$known` (suppressed from lead extra-lines) but is never a rejection reason. JS skips honeypots by marker class, not by name. Every frontend AJAX entry point (forms handler + 6 WC endpoints) calls `sanirma_ajax_capture_output()` and answers via `sanirma_send_json_success/error` wrappers that `ob_end_clean()` all buffers before sending.

**Reason:** A hidden text input named `website` is exactly what browser autofill and password managers target; when it got silently filled, EVERY legitimate submission (contact consultation, single forms, checkout place-order) was rejected as spam with the generic `form_error` string — invisible lead loss on a sales site. Separately, `wp_send_json_*` inherits any stray host output (display_errors notices), and the client's `res.json()` then throws into the same generic error — containment at the response layer fixes the whole class, all endpoints at once.

**Alternatives considered:**
- Client-side clearing of the honeypot before submit → disables the trap for JS-capable bots too; rejected.
- Time-trap only (min render-to-submit seconds) → weakens with aggressive cache warmers and still misses crafted POSTs; rejected as sole defense.
- Per-endpoint try/catch ob_start wrappers → 7 duplicated blocks; a shared helper pair is one pattern (WP core does the same in its own AJAX handlers).

**Consequences:**
- Old cached pages rendering `name="website"` are now accepted more leniently (never wrongly rejected); spam bots that blind-fill any input still trip `snr_hp`.
- `phpcs:ignore` comment on `ob_start()` per the theme's raw-output convention.
- Pinned by `tests/python/test_forms_ajx.py` (8 source pins: marker class, rename, capture count == 6 on WC endpoints, zero raw `wp_send_json_` on frontend paths, JS class-skip ×3, console diagnostic).

## D-014 — Frontend AJAX must use a same-origin relative URL, and best-effort mail must run after the response closes
Frontend endpoints localize `admin_url('admin-ajax.php')` verbatim: on forced-https/flexible-SSL hosts or domain aliases the absolute http(s) URL mismatches the page's origin and the browser blocks every request (mixed content) — symptom: one generic «ارسال انجام نشد» across ALL sections. Decision: always hand JS a relative URL (`set_url_scheme(admin_url('admin-ajax.php'), 'relative')`); fetch resolves it against the current origin and the mismatch class disappears. Same incident class on the server side: `wp_mail()` before `wp_send_json_*` means a hung host SMTP turns an already-stored lead into a client error. Decision: respond first (`sanirma_send_json_success_after_response()` — fastcgi/litespeed finish-request, flush fallback), run mail in a `Throwable`-guarded closure after the client has the answer; the lead (form-store) is never hostage to mail. Non-JSON responses (403 WAF / 500 fatal / cached HTML) must be visible: JS parses `res.text()` guarded and logs `[sanirma] admin-ajax HTTP <status>` + first 200 chars — UI strings stay admin-controlled (form_error), console carries the diagnosis.

## D-015 — RTL drawer defaults to `drawer-start` (right dock); hand-authored fixes live in unlayered theme.css, src is kept in sync
`drawer-end`/`drawer-start` are logical (inline-end/start) and the admin labels describe their RTL reading (start = right). A Persian RTL product must default to `drawer-start`; sites wanting the other edge flip the option. Built `assets/css/tailwind.css` is generated and can go stale/mirrored; rather than pretending a rebuild exists in-repo (no node_modules, no config), physical corrections are authored in unlayered `theme.css` — unlayered author CSS outranks the @layer utilities of the build regardless of specificity — while `src/tailwind-input.css` gets the identical fix so a future rebuild converges instead of conflicting. `is-open` gets `!important` so no variant (start/end/fullscreen/dropdown) or specificity race can leave the panel off its edge.

## D-016 — Default changes that must heal live installs need a one-shot migration, not just a new schema default
`sanirma_options()` = `array_merge(defaults, stored)` and the settings form persists every field on save: any install that saved once carries the OLD default as an explicit stored value, invisible to default bumps. Policy: when a default was wrong for the product's primary direction (RTL drawer dock = D-015), ship `add_action('after_setup_theme', ...)` guarded by a dedicated `sanirma_*_<ver>` flag option that flips ONLY the exact legacy value to the new default (never touching any other choice), flush-free since it runs before the options static cache fills. Admins re-picking the old value afterwards is preserved (flag prevents re-run).
