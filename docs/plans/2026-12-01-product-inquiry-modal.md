# Product Inquiry Modal Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Replace the tel-only inquiry CTA in single product summary with an authenticated two-step inquiry modal that opens the existing header auth modal for guests and submits user/city/project details plus source page URL to `es_submit_inquiry`.

**Architecture:** Trigger button in `summary.php` checks `is_user_logged_in()`. Guests trigger the existing header auth modal (`auth-modal.php`); logged-in users open `template-parts/product/inquiry-modal.php` managed by `assets/js/single-product.js` and styled in `assets/css/woocommerce-custom.css`. Submissions go to `FormHandler::handleInquirySubmit()` and display in `SubmissionsManager`.

**Tech Stack:** PHP 8+, WordPress / WooCommerce, Vanilla ES6 JS, CSS (`woocommerce-custom.css`).

**Spec:** `docs/superpowers/specs/2026-12-01-product-inquiry-modal-design.md`

## Global Constraints
- Direct DB writes must escape outputs (`esc_html`, `esc_url`, `esc_attr`) and guard `defined('ABSPATH') || exit;`.
- Custom layout/modal styles go into `assets/css/woocommerce-custom.css` (do not depend on uncompiled Tailwind arbitrary classes).
- Preserve all existing form anti-spam checks (`FormHandler::validateSecurity`, `checkRateLimit`).

---

### Task 1: Automated Regression Test (TDD Red Phase)
**Files:**
- Create: `tests/ProductInquiryModalTest.php`

- [ ] Write assertions checking `summary.php`, `inquiry-modal.php`, `single-product.php`, `site-header.php`, `auth-modal.php`, `FormHandler.php`, `SubmissionsManager.php`, `single-product.js`, and `woocommerce-custom.css`.
- [ ] Run `php tests/ProductInquiryModalTest.php` and confirm it fails before implementation.

### Task 2: Inquiry Trigger & Auth Gate Wiring
**Files:**
- Modify: `template-parts/product/summary.php`
- Modify: `template-parts/header/site-header.php`
- Modify: `template-parts/header/auth-modal.php`
- Modify: `woocommerce/single-product.php`

- [ ] Update inquiry CTA in `summary.php` to `<button type="button" data-ese-inquiry-trigger="true">` with login state and prefill data attributes.
- [ ] Ensure `site-header.php` always renders `auth-modal.php` on single product pages for guests; preserve `_wp_http_referer` / `redirect_to` back to the product URL.
- [ ] Render `template-parts/product/inquiry-modal.php` in `woocommerce/single-product.php` when `is_user_logged_in()`.

### Task 3: Two-Step Inquiry Modal UI, CSS, & JS State Machine
**Files:**
- Create: `template-parts/product/inquiry-modal.php`
- Modify: `assets/css/woocommerce-custom.css`
- Modify: `assets/js/single-product.js`

- [ ] Build accessible RTL two-step modal markup with step progress indicator, Step 1 (name, phone, city, organization), Step 2 (page URL summary, inquiry type, quantity, notes), error banner, and success receipt card.
- [ ] Style modal, stepper, validation errors, and transitions in `assets/css/woocommerce-custom.css`.
- [ ] Wire open/close, Escape/backdrop handling, guest auth modal trigger + `sessionStorage` resume, Step 1 validation, Step 2 submit via `fetch` to `erfanSanatData.ajaxUrl` (`action=es_submit_inquiry`).

### Task 4: Backend Inquiry Persistence, Security & Admin Display
**Files:**
- Modify: `inc/Forms/FormHandler.php`
- Modify: `inc/Admin/SubmissionsManager.php`

- [ ] Extend `FormHandler::handleInquirySubmit()` to enforce `is_user_logged_in()` when `inquiry_source === 'product_modal'`, sanitize `city`, `organization`, `quantity`, `inquiry_type`, `page_url`, `product_id`, persist `_es_*` meta, return tracking code, and include full details in notification email.
- [ ] Update `SubmissionsManager.php` table row rendering to show city, inquiry type, and clickable page URL badge for product inquiries.

### Task 5: Full Verification (TDD Green Phase & Syntax Checks)
- [ ] Run `php -l` on all touched PHP files and `node --check assets/js/single-product.js`.
- [ ] Run `php tests/ProductInquiryModalTest.php` and verify 100% pass.
