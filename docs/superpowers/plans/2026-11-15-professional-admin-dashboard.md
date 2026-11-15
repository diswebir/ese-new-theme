# Professional Component-Driven Admin Dashboard Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Build a comprehensive, ultra-professional, component-driven WordPress admin dashboard for «عرفان صنعت اصفهان» allowing 100% full visual and textual control over every title, section, badge, button, image, and page of the website with Vazirmatn Persian typography, drag-and-drop section reordering, and native media pickers.

**Architecture:** Inspired by the reference theme `sunirma`, the system uses a declarative schema (`OptionsSchema.php`), a modular field rendering engine (`FieldRenderer.php`) supporting 10+ field types (repeaters, media pickers, sortable lists, toggles, color pickers), an AJAX-capable options controller (`ThemeOptions.php`), dedicated Persian CSS/JS with Vazirmatn font (`admin-options.css` and `admin-options.js`), and direct template bindings across all 15 homepage sections, WooCommerce, and dedicated pages.

**Tech Stack:** PHP 8+, WordPress Settings & Media APIs, jQuery UI Sortable, Vazirmatn Woff2 typography, Vanilla JavaScript / AJAX, Tailwind-inspired Admin CSS.

**Spec:** User request dated 2026-11-15: Complete professional admin dashboard with Vazirmatn font, 100% site titles/headings editability, and drag-and-drop homepage section reordering/toggling.

## Global Constraints

- 100% Native WordPress code without external heavy framework dependencies (no Redux, no Codestar, no Elementor).
- Vazirmatn Persian typography applied across the entire admin dashboard.
- Every field MUST have safe default fallbacks matching existing template copy so blank options never break layout.
- Nonce protection (`wp_verify_nonce`), capability check (`manage_options`), and strict sanitization on all inputs.
- TDD validation: every task must carry an automated test script in `temp/admin-tests/`.

---

### Task 1: Options Schema Engine & Global Accessor Helpers

**Files:**
- Create: `inc/Admin/OptionsSchema.php`
- Modify: `inc/Helpers.php`
- Test: `temp/admin-tests/test-task-01-schema.php`

**Interfaces:**
- Produces:
  - `\ErfanSanat\Theme\Admin\OptionsSchema::getSchema(): array` (11 tabs with panels and fields)
  - `\ErfanSanat\Theme\Admin\OptionsSchema::getDefaults(): array`
  - Global function `es_opt(string $key, mixed $fallback = null): mixed`
  - Global function `es_is_on(string $key): bool`
  - Global function `es_rows(string $key): array`
  - Global function `es_row(array $row, string $key, mixed $fallback = ''): mixed`

- [ ] **Step 1: Write the failing test**
  - Verify `OptionsSchema.php` existence, valid syntax, and contains 11 tabs (`general`, `colors`, `typography`, `header`, `sections_order`, `home_content`, `woocommerce`, `projects`, `pages`, `footer`, `seo_scripts`).
  - Verify `es_opt`, `es_is_on`, `es_rows`, and `es_row` global helpers work with in-memory caching.

- [ ] **Step 2: Run test to observe failure**
  - Execute `php temp/admin-tests/test-task-01-schema.php` (fails).

- [ ] **Step 3: Implement `OptionsSchema.php` and update `Helpers.php`**
  - Build `inc/Admin/OptionsSchema.php` with all 11 tabs, panels, and hundreds of granular fields covering every single text/title across all 15 sections.
  - Implement `es_opt()`, `es_is_on()`, `es_rows()`, and `es_row()` in `inc/Helpers.php`.

- [ ] **Step 4: Run test to observe GREEN**
  - Verify `php temp/admin-tests/test-task-01-schema.php` passes 100%.

- [ ] **Step 5: Commit Task 1**
  - `git commit -m "feat(admin): implement OptionsSchema with 11 tabs and helper functions (Task 1)"`

---

### Task 2: Field Renderer Engine & Custom Admin Components

**Files:**
- Create: `inc/Admin/FieldRenderer.php`
- Test: `temp/admin-tests/test-task-02-renderer.php`

**Interfaces:**
- Produces:
  - `\ErfanSanat\Theme\Admin\FieldRenderer::renderField(string $key, array $field, mixed $value): void`
  - `\ErfanSanat\Theme\Admin\FieldRenderer::renderSortable(string $key, array $field, mixed $value): void`
  - `\ErfanSanat\Theme\Admin\FieldRenderer::renderRepeater(string $key, array $field, mixed $value): void`
  - `\ErfanSanat\Theme\Admin\FieldRenderer::renderImagePicker(string $key, array $field, mixed $value): void`

- [ ] **Step 1: Write the failing test**
  - Test rendering of `text`, `textarea`, `toggle`, `sortable`, `repeater`, `image`, `color`, `range`, `select`, `code`.

- [ ] **Step 2: Run test to observe failure**
  - Execute `php temp/admin-tests/test-task-02-renderer.php` (fails).

- [ ] **Step 3: Implement `FieldRenderer.php`**
  - Build clean HTML markup for all field controls.
  - Add drag-and-drop sortable list markup for homepage sections with on/off switch per item.
  - Add repeater markup with collapsible item cards, add row, remove row, and drag handles.
  - Add WordPress media library button with preview thumbnail.

- [ ] **Step 4: Run test to observe GREEN**
  - Verify `php temp/admin-tests/test-task-02-renderer.php` passes.

- [ ] **Step 5: Commit Task 2**
  - `git commit -m "feat(admin): implement FieldRenderer component engine (Task 2)"`

---

### Task 3: Admin CSS & JS with Vazirmatn Typography and UI Interactions

**Files:**
- Create: `assets/css/admin-options.css`
- Create: `assets/js/admin-options.js`
- Test: `temp/admin-tests/test-task-03-assets.php`

**Interfaces:**
- Produces:
  - `@font-face` Vazirmatn font integration for WP admin panel.
  - RTL design system with Emerald color scheme, tabs navigation, sticky save bar, and real-time search filter.
  - Sortable initialization with `jQuery.fn.sortable`.
  - Media uploader with `wp.media`.
  - Repeater row cloning and re-indexing.
  - Live search filter across all dashboard fields.

- [ ] **Step 1: Write the failing test**
  - Check file existence, Vazirmatn font-face, CSS rules for `.es-opt-*`, and JS event handlers.

- [ ] **Step 2: Run test to observe failure**
  - Execute `php temp/admin-tests/test-task-03-assets.php` (fails).

- [ ] **Step 3: Implement `assets/css/admin-options.css` & `assets/js/admin-options.js`**
  - Write polished RTL stylesheet with Vazirmatn font for all admin inputs, cards, tabs, and buttons.
  - Write modular JS for tab switching, search filtering, media frames, sortable list syncing, and AJAX saving.

- [ ] **Step 4: Run test to observe GREEN**
  - Verify `php temp/admin-tests/test-task-03-assets.php` passes.

- [ ] **Step 5: Commit Task 3**
  - `git commit -m "feat(admin): create admin CSS and JS with Vazirmatn font and interactions (Task 3)"`

---

### Task 4: ThemeOptions Controller, AJAX Save & Admin Menu Integration

**Files:**
- Modify: `inc/Admin/ThemeOptions.php`
- Modify: `inc/Core/Theme.php`
- Test: `temp/admin-tests/test-task-04-controller.php`

**Interfaces:**
- Produces:
  - Menu registration under "عرفان صنعت" (`es-options`)
  - Submenu pages matching tabs
  - Enqueue hooks for scripts, styles, `wp-media`, `jquery-ui-sortable`
  - AJAX save action `wp_ajax_es_save_theme_options` with Nonce & permissions validation
  - Sanitization pipeline for all scalar and repeater values

- [ ] **Step 1: Write the failing test**
  - Validate admin menu registration, AJAX endpoint hook, save handling, and sanitization logic.

- [ ] **Step 2: Run test to observe failure**
  - Execute `php temp/admin-tests/test-task-04-controller.php` (fails).

- [ ] **Step 3: Upgrade `ThemeOptions.php`**
  - Wire `OptionsSchema` and `FieldRenderer` into the main options page view.
  - Implement fast AJAX save handler with JSON response and cache flushing.

- [ ] **Step 4: Run test to observe GREEN**
  - Verify `php temp/admin-tests/test-task-04-controller.php` passes.

- [ ] **Step 5: Commit Task 4**
  - `git commit -m "feat(admin): upgrade ThemeOptions controller with AJAX save and schema integration (Task 4)"`

---

### Task 5: Dynamic Binding of Homepage 15 Sections & Reordering Integration

**Files:**
- Modify: `front-page.php`
- Modify: `template-parts/home/*.php` (all 15 section files)
- Test: `temp/admin-tests/test-task-05-homepage-binding.php`

**Interfaces:**
- Consumes:
  - `es_opt('home_sections_order')`
  - `es_is_on('section_*_enabled')`
  - `es_opt('hero_*')`, `es_opt('story_*')`, etc.

- [ ] **Step 1: Write the failing test**
  - Verify `front-page.php` respects sortable order from `es_opt('home_sections_order')` and toggles.
  - Verify all 15 sections bind to dynamic `es_opt()` keys with their default static fallbacks.

- [ ] **Step 2: Run test to observe failure**
  - Execute `php temp/admin-tests/test-task-05-homepage-binding.php` (fails).

- [ ] **Step 3: Bind `front-page.php` and 15 section template parts**
  - Update `front-page.php` to render sections in the dynamic order specified in options.
  - Update each section file in `template-parts/home/` to read its title, kicker, desc, button texts and URLs via `es_opt()`.

- [ ] **Step 4: Run test to observe GREEN**
  - Verify `php temp/admin-tests/test-task-05-homepage-binding.php` passes.

- [ ] **Step 5: Commit Task 5**
  - `git commit -m "feat(templates): connect dynamic options and sortable ordering across homepage 15 sections (Task 5)"`

---

### Task 6: Dynamic Binding for Header, Footer, WooCommerce & Dedicated Pages

**Files:**
- Modify: `template-parts/header/site-header.php`
- Modify: `template-parts/footer/site-footer.php`
- Modify: `woocommerce/single-product.php`
- Modify: `page-templates/*.php`
- Test: `temp/admin-tests/test-task-06-global-binding.php`
- Test Master: `temp/admin-tests/run-all-admin-tests.php`

- [ ] **Step 1: Write the failing test**
  - Verify header top-bar announcement, phone numbers, and search placeholder read from options.
  - Verify footer copyright, addresses, and hours read from options.
  - Verify WooCommerce inquiry/cart buttons and dedicated pages read from options.

- [ ] **Step 2: Run test to observe failure**
  - Execute `php temp/admin-tests/test-task-06-global-binding.php` (fails).

- [ ] **Step 3: Connect remaining templates to dynamic options**
  - Wire header, footer, WooCommerce templates, and 8 page templates to their respective option keys.

- [ ] **Step 4: Run test to observe GREEN**
  - Verify `php temp/admin-tests/test-task-06-global-binding.php` and `temp/admin-tests/run-all-admin-tests.php` pass 100%.

- [ ] **Step 5: Execute Master E2E Suite**
  - Run `php temp/run-all-phases-e2e.php` to ensure 100% GREEN backwards-compatibility across the entire repository.

- [ ] **Step 6: Commit Task 6 and Finalize**
  - `git commit -m "feat(templates): complete dynamic binding of header, footer, shop, and dedicated pages (Task 6)"`
