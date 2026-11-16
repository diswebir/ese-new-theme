# Single Product (PDP) Redesign & Bug Fix Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Eliminate all layout distortions, duplicated content, unstyled WooCommerce default hooks, and broken reviews from the Single Product page, aligning it 100% with the static-mirror design and ESE brand design system.

**Architecture:** 
1. Unhook all default WooCommerce rendering callbacks (`woocommerce_show_product_images`, `woocommerce_output_product_data_tabs`, `woocommerce_output_related_products`, `woocommerce_template_single_add_to_cart`, `woocommerce_template_single_meta`) in `inc/Core/Theme.php` while preserving WC hook entry points for third-party plugins.
2. Polish `woocommerce/single-product.php` and `template-parts/product/summary.php` to use ESE custom-crafted components exclusively.
3. Build a dedicated `template-parts/product/reviews.php` template matching the static mirror (score summary, verified reviews list, interactive star rating submission form).
4. Centralize all PDP scripts (tab switching, thumbnail switching, lightbox modal, review star selector) into `assets/js/single-product.js` and remove inline scripts.

**Tech Stack:** PHP 8+, WordPress 6.x, WooCommerce 8+, Tailwind CSS v4, Vanilla JavaScript.

**Spec:** Static mirror reference `static-mirror/product/artam-light-tree.html` and Gap Analysis report [single-product-gap-analysis.md](file:///C:/Users/1273146867/.gemini/antigravity/brain/96930451-06ff-4525-b95b-cd22a0b16b1f/single-product-gap-analysis.md).

## Global Constraints

- Preserve all existing JetEngine meta keys and compatibility fallbacks (`english_titl`, `zireonvan`, `true_sale`, `before-sale-c`, `product-catalog-file`, `product-install-guide`, `product-feature`, `product-feature2_copy`, `usage_product`, `mortabet_mahsole_2`, `project-ids`, `usage_countr`).
- Do not remove the `do_action` hooks themselves (`woocommerce_before_single_product_summary`, `woocommerce_single_product_summary`, `woocommerce_after_single_product_summary`) so third-party plugins (analytics, marketing, schema) continue to function; instead, unhook default WooCommerce view callbacks.
- All Persian strings and numbers must follow standard Persian locale conventions (`number_format_i18n` or Persian numerals where appropriate).
- Validate all PHP files with `php -l` before completing any task.

---

### Task 1: Complete WooCommerce Core Hook Detachment in Theme.php

**Files:**
- Modify: `inc/Core/Theme.php:110-135`
- Test: PHP syntax lint + inspection of hooked actions

**Interfaces:**
- Consumes: WordPress `remove_action` API
- Produces: Clean action queues for `woocommerce_before_single_product_summary`, `woocommerce_single_product_summary`, and `woocommerce_after_single_product_summary`

- [ ] **Step 1: Inspect all active WooCommerce single product callbacks**
Verify exact priorities and callback function names attached by WooCommerce core.

- [ ] **Step 2: Update unhookSingleProductSummary in inc/Core/Theme.php**
Add `remove_action` calls for:
- `woocommerce_before_single_product_summary`: `woocommerce_show_product_sale_flash` (10), `woocommerce_show_product_images` (20)
- `woocommerce_single_product_summary`: `woocommerce_template_single_add_to_cart` (30), `woocommerce_template_single_meta` (40), `woocommerce_template_single_sharing` (50)
- `woocommerce_after_single_product_summary`: `woocommerce_output_product_data_tabs` (10), `woocommerce_upsell_display` (15), `woocommerce_output_related_products` (20)

- [ ] **Step 3: Verify syntax**
Run `php -l inc/Core/Theme.php` to ensure zero syntax errors.

---

### Task 2: Refactor Section 2 & Summary Template Part

**Files:**
- Modify: `woocommerce/single-product.php:125-138`
- Modify: `template-parts/product/summary.php:95-145`

**Interfaces:**
- Consumes: `$product`, `$isTrueSale`, `$beforeSale`
- Produces: Clean summary markup without duplicated add-to-cart or broken containers

- [ ] **Step 1: Check Section 2 hook placement in single-product.php**
Ensure `do_action('woocommerce_before_single_product_summary')` and `do_action('woocommerce_after_single_product_summary')` remain cleanly outside the grid without injecting default markup.

- [ ] **Step 2: Audit summary.php for duplicate form elements**
Verify that `do_action('woocommerce_single_product_summary')` does not collide with the custom ESE purchase/inquiry form and quantity input. Ensure variable product options (`woocommerce_variable_add_to_cart()`) render in a well-styled Tailwind container.

- [ ] **Step 3: Verify PHP syntax**
Run `php -l woocommerce/single-product.php` and `php -l template-parts/product/summary.php`.

---

### Task 3: Build Custom WooCommerce Reviews Template Component

**Files:**
- Create: `template-parts/product/reviews.php`
- Modify: `woocommerce/single-product.php:375-388`

**Interfaces:**
- Consumes: `get_comments()`, `$product->get_average_rating()`, `$product->get_rating_count()`, `comment_form()`
- Produces: 2-column reviews UI matching `static-mirror/product/artam-light-tree.html` (score summary + verified review cards on the right; review submission form on the left)

- [ ] **Step 1: Extract and adapt review markup from static mirror**
Port the exact HTML structure and Tailwind classes from `static-mirror/product/artam-light-tree.html` into `template-parts/product/reviews.php`.

- [ ] **Step 2: Wire up dynamic WordPress / WooCommerce comments**
- Display actual WooCommerce reviews using `get_comments(['post_id' => $productId, 'status' => 'approve'])`.
- Read star rating meta (`get_comment_meta($comment->comment_ID, 'rating', true)`).
- Wire the review submission form to `site_url('/wp-comments-post.php')` with proper hidden fields (`comment_post_ID`, `rating`, nonce) so real WooCommerce reviews are saved.

- [ ] **Step 3: Include reviews template in single-product.php Tab 5**
Replace the bare `comments_template()` fallback with `get_template_part('template-parts/product/reviews')`.

- [ ] **Step 4: Verify syntax**
Run `php -l template-parts/product/reviews.php` and `php -l woocommerce/single-product.php`.

---

### Task 4: Consolidate & Enhance Single Product JavaScript

**Files:**
- Modify: `assets/js/single-product.js`
- Modify: `template-parts/product/gallery.php:231-310`

**Interfaces:**
- Consumes: DOM elements (`.es-pdp-tab-btn`, `.es-tab-panel`, `#es-product-main-img`, `.es-thumb-btn`, `#ese-prod-lightbox`, `[data-review-star]`)
- Produces: Unified, robust front-end behavior for tabs, gallery lightbox, and star rating selector

- [ ] **Step 1: Remove inline script from gallery.php**
Extract lightbox and thumbnail logic from `gallery.php` and relocate it cleanly into `assets/js/single-product.js`. Pass the image array via `data-product-images` JSON attribute on `#es-product-main-img` or container.

- [ ] **Step 2: Add interactive review rating star selection**
In `assets/js/single-product.js`, add star click/hover handler for the review submission form so selecting 1-5 stars updates the hidden rating input and highlights the stars.

- [ ] **Step 3: Test JavaScript logic**
Verify script is clean, handles missing elements defensively, and executes on `DOMContentLoaded`.

---

### Task 5: Style Polish & Content Prose Enhancement

**Files:**
- Modify: `woocommerce/single-product.php:180-210` (Tab 1 content container)
- Modify: `assets/css/woocommerce-custom.css` (if needed for variable product dropdowns or comment forms)

**Interfaces:**
- Consumes: Tailwind typography & custom styles
- Produces: Beautiful, readable typography for product descriptions with styled images and neon accents

- [ ] **Step 1: Style the_content() output in Tab 1**
Add modern prose styling with appropriate spacing, rounded borders for embedded photos, and responsive text.

- [ ] **Step 2: Verify all 5 tabs and sections**
Check that Description, Specs, Install, Docs, and Reviews all display properly with active tab states.

---

### Task 6: Final Verification & Smoke Test

**Files:**
- All modified PDP files

- [ ] **Step 1: Run comprehensive PHP lint across all theme files**
Run `php -l` on all modified files.

- [ ] **Step 2: Verify against static mirror**
Confirm that the isolated top image is gone, duplicate middle tabs are gone, duplicate related products are gone, and Tab 5 has the full review design.
