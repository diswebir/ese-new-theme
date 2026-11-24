# Comprehensive Header Options & Sticky Segmented Sub-Tabs Implementation Plan

> **وضعیت:** ✅ تکمیل‌شده (Completed — 2026-11-16) | **پوشش تست:** `tests/HeaderOptionsAndSegmentedPillsTest.php`, `tests/HeaderOptionsFullE2ETest.php`

**Goal:** Implement 31 comprehensive header/navigation options and integrate the modern Sticky Segmented Sub-Tabs UI pattern into the theme options dashboard for seamless, non-scrolling panel segregation.

**Architecture:**
- Expand `OptionsSchema.php`'s `'header'` tab into 6 structured panels with 31 granular customization fields, including a sortable drag-and-drop actions order.
- Enhance `ThemeOptions.php` to render an elegant horizontal segmented pill bar (`es-segmented-bar`) for multi-panel tabs (`header` and `home_content`), allowing single-click instant switching between sub-panels.
- Update `assets/css/admin-options.css` and `assets/js/admin-options.js` for sticky glassmorphism sub-tabs, smooth fade transitions, active persistence, and live search integration.
- Update `template-parts/header/site-header.php` to dynamically reflect all 31 configuration options, including the reorderable sortable header buttons (search, account, cart, cta, phone).
- Verify everything end-to-end with automated PHPUnit/WordPress tests.

**Tech Stack:** PHP 8.4, WordPress Core API, Tailwind CSS, jQuery / Vanilla JS, CSS3 Transitions.

---

## Global Constraints
- Strictly preserve existing option keys (`topbar_enable`, `topbar_text`, `search_placeholder`, etc.) for backwards compatibility.
- Ensure all inputs are properly sanitized in `ThemeOptions::sanitizeOptionsRecursively()`.
- RTL-first design with Vazirmatn typography and emerald brand color palette.
- TDD always: write failing test before modifying implementation code.

---

### Task 1: Comprehensive Options Schema & Data Sanitization
**Files:**
- Modify: `inc/Admin/OptionsSchema.php`
- Modify: `inc/Admin/ThemeOptions.php`
- Test: `tests/HeaderOptionsAndSegmentedPillsTest.php`

- [x] **Step 1: Write failing test for new header schema and sub-panels**
- [x] **Step 2: Run test to confirm failure (RED)**
- [x] **Step 3: Update `OptionsSchema.php` with all 6 panels and 31 options**
- [x] **Step 4: Update `ThemeOptions.php` sanitization rules for new select and sortable options**
- [x] **Step 5: Run test to confirm PASS (GREEN)**

---

### Task 2: Sticky Segmented Sub-Tabs UI in Admin Dashboard
**Files:**
- Modify: `inc/Admin/ThemeOptions.php`
- Modify: `assets/css/admin-options.css`
- Modify: `assets/js/admin-options.js`
- Test: `tests/HeaderOptionsAndSegmentedPillsTest.php`

- [x] **Step 1: Add test assertions for segmented sub-tabs DOM markup and data attributes**
- [x] **Step 2: Update `ThemeOptions.php` to render `es-segmented-bar` when a tab has multiple panels**
- [x] **Step 3: Add CSS for sticky segmented pills bar, active emerald pill styling, and sub-panel transitions in `admin-options.css`**
- [x] **Step 4: Add JS logic in `admin-options.js` for switching sub-panels, saving active pill in localStorage, and auto-switching on search match**
- [x] **Step 5: Run test to confirm PASS (GREEN)**

---

### Task 3: Frontend Site Header Integration
**Files:**
- Modify: `template-parts/header/site-header.php`
- Test: `tests/HeaderOptionsAndSegmentedPillsTest.php`

- [x] **Step 1: Add frontend render assertions to test suite (testing sticky mode, density, sortable button order, etc.)**
- [x] **Step 2: Run test to confirm failure on unintegrated frontend features**
- [x] **Step 3: Update `site-header.php` to dynamically output according to `header_sticky_mode`, `header_container_width`, `header_density`, `header_bg_style`, `header_border_shadow`, and dynamic sortable loop for action items**
- [x] **Step 4: Implement mobile drawer options (`mobile_menu_show_search`, `mobile_menu_show_call_btns`, `mobile_menu_show_socials`)**
- [x] **Step 5: Run test to confirm all gates PASS (GREEN)**

---

### Task 4: Full Regression and Verification
**Files:**
- Test: `tests/HeaderOptionsAndSegmentedPillsTest.php`
- Test: `tests/AllBugsRegressionTest.php` (if existing)

- [x] **Step 1: Run complete test suite and verify 0 failures**
- [x] **Step 2: Lint PHP files for syntax validity**
- [x] **Step 3: Verify git status is clean and documented**
