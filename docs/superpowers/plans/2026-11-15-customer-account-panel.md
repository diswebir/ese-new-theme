# Customer Account Panel (WooCommerce My Account) Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Transform the customer account area (`/my-account/`) into a high-end, responsive, industrial-grade engineering dashboard with dedicated metric cards, order timelines, address management, and dynamic theme options controls.

**Architecture:** WooCommerce standard template override hierarchy in `woocommerce/myaccount/` combined with dedicated Tailwind/BEM styles in `assets/css/woocommerce-custom.css` and dynamic customization options wired through `OptionsSchema.php` and `es_opt()`.

**Tech Stack:** PHP 8.2+, WordPress 6.x, WooCommerce 8+, Tailwind CSS / custom CSS, Vanilla JS.

**Spec:** Brainstormed customer account dashboard specification with 6 core sub-pages (Dashboard, Orders, View Order, Downloads, Addresses, Account Details, and Password Recovery).

## Global Constraints

- Full RTL support and Persian typography using Vazirmatn.
- WooCommerce standard hooks (`do_action`) MUST be strictly preserved in every template to support extensions and security nonces.
- Responsive design: Flawless layout on desktop (1280px+), tablet (768px-1024px), and mobile (<640px).
- Zero unescaped outputs (`esc_html`, `esc_url`, `esc_attr`).
- Theme Options dynamic configuration through `es_opt()` with safe defaults.
- TDD always: automated test suite created and executed with 100% pass before completion.

---

### Task 1: Theme Options Schema & Admin Customization for Customer Panel

**Files:**
- Modify: `inc/Admin/OptionsSchema.php`
- Test: `tests/CustomerAccountPanelTest.php`

**Interfaces:**
- Consumes: `OptionsSchema::getSchema()`
- Produces: `es_opt('myaccount_title')`, `es_opt('myaccount_desc')`, `es_opt('myaccount_support_phone')`, `es_opt('myaccount_support_desc')`, `es_opt('myaccount_inquiry_url')`, `es_opt('myaccount_catalog_url')`

- [ ] **Step 1: Write the failing test for Task 1 in `tests/CustomerAccountPanelTest.php`**
- [ ] **Step 2: Run test to confirm failure**
- [ ] **Step 3: Add customer account panel fields in `inc/Admin/OptionsSchema.php`**
- [ ] **Step 4: Run test to confirm passing**

---

### Task 2: Modern Account Dashboard Overview (`woocommerce/myaccount/dashboard.php`)

**Files:**
- Create: `woocommerce/myaccount/dashboard.php`
- Modify: `woocommerce/myaccount/my-account.php`
- Test: `tests/CustomerAccountPanelTest.php`

**Interfaces:**
- Consumes: Current logged-in `WP_User`, `wc_get_orders()`, `es_opt()`
- Produces: Metric cards (Total Orders, Pending Orders, Downloadable Catalogs, Shipping Address preview), Quick Actions, and Recent Orders summary

- [ ] **Step 1: Write the failing test for Task 2 in `tests/CustomerAccountPanelTest.php`**
- [ ] **Step 2: Run test to confirm failure**
- [ ] **Step 3: Implement `woocommerce/myaccount/dashboard.php` with metric cards, actions, and recent orders**
- [ ] **Step 4: Update `woocommerce/myaccount/my-account.php` to bind header title and description to `es_opt()`**
- [ ] **Step 5: Run test to confirm passing**

---

### Task 3: Orders List Template (`orders.php`) & View Order Template (`view-order.php`)

**Files:**
- Create: `woocommerce/myaccount/orders.php`
- Create: `woocommerce/myaccount/view-order.php`
- Test: `tests/CustomerAccountPanelTest.php`

**Interfaces:**
- Consumes: `$current_page`, `wc_get_order()`, `$order->get_items()`, `$order->get_status()`
- Produces: Polished order cards and tables, Persian status badges, order timeline stages (ثبت سفارش -> بررسی فنی -> کنترل کیفیت IP68 -> ارسال باربری -> تحویل)، item breakdown, and invoice button

- [ ] **Step 1: Write the failing test for Task 3 in `tests/CustomerAccountPanelTest.php`**
- [ ] **Step 2: Run test to confirm failure**
- [ ] **Step 3: Implement `woocommerce/myaccount/orders.php`**
- [ ] **Step 4: Implement `woocommerce/myaccount/view-order.php` with timeline and item details**
- [ ] **Step 5: Run test to confirm passing**

---

### Task 4: Downloads & Technical Documents Template (`downloads.php`)

**Files:**
- Create: `woocommerce/myaccount/downloads.php`
- Test: `tests/CustomerAccountPanelTest.php`

**Interfaces:**
- Consumes: `wc_get_customer_available_downloads()`
- Produces: Technical documents card list, file type badges (PDF/IES/DWG), download buttons, and empty state

- [ ] **Step 1: Write the failing test for Task 4 in `tests/CustomerAccountPanelTest.php`**
- [ ] **Step 2: Run test to confirm failure**
- [ ] **Step 3: Implement `woocommerce/myaccount/downloads.php`**
- [ ] **Step 4: Run test to confirm passing**

---

### Task 5: Addresses Management (`my-address.php` & `form-edit-address.php`)

**Files:**
- Create: `woocommerce/myaccount/my-address.php`
- Create: `woocommerce/myaccount/form-edit-address.php`
- Test: `tests/CustomerAccountPanelTest.php`

**Interfaces:**
- Consumes: `wc_get_account_formatted_address()`, `$address_type`, `WC_Countries`
- Produces: Side-by-side billing and shipping address cards, modern edit form with responsive inputs

- [ ] **Step 1: Write the failing test for Task 5 in `tests/CustomerAccountPanelTest.php`**
- [ ] **Step 2: Run test to confirm failure**
- [ ] **Step 3: Implement `woocommerce/myaccount/my-address.php` and `woocommerce/myaccount/form-edit-address.php`**
- [ ] **Step 4: Run test to confirm passing**

---

### Task 6: Account Details & Password Management (`form-edit-account.php`, `form-lost-password.php`, `form-reset-password.php`)

**Files:**
- Create: `woocommerce/myaccount/form-edit-account.php`
- Create: `woocommerce/myaccount/form-lost-password.php`
- Create: `woocommerce/myaccount/form-reset-password.php`
- Test: `tests/CustomerAccountPanelTest.php`

**Interfaces:**
- Consumes: `$user`, `woocommerce_edit_account_form`, `woocommerce_lost_password_form`
- Produces: User profile form with company/national ID fields, password change with toggle, and recovery modal

- [ ] **Step 1: Write the failing test for Task 6 in `tests/CustomerAccountPanelTest.php`**
- [ ] **Step 2: Run test to confirm failure**
- [ ] **Step 3: Implement `form-edit-account.php`, `form-lost-password.php`, and `form-reset-password.php`**
- [ ] **Step 4: Run test to confirm passing**

---

### Task 7: CSS Styles & Responsive Polishing (`assets/css/woocommerce-custom.css`)

**Files:**
- Modify: `assets/css/woocommerce-custom.css`
- Test: `tests/CustomerAccountPanelTest.php`

**Interfaces:**
- Consumes: BEM classes for account dashboard, timeline, status badges, metric cards, and address cards
- Produces: High-finish responsive styles, smooth animations, and hover states

- [ ] **Step 1: Write the failing test for Task 7 in `tests/CustomerAccountPanelTest.php`**
- [ ] **Step 2: Run test to confirm failure**
- [ ] **Step 3: Add complete custom CSS in `assets/css/woocommerce-custom.css`**
- [ ] **Step 4: Run test to confirm passing**

---

### Task 8: Master Regression Verification & Documentation

**Files:**
- Modify: `tests/AllBugsRegressionTest.php`
- Modify: `bugs.md`
- Test: Run both `tests/CustomerAccountPanelTest.php` and `tests/AllBugsRegressionTest.php`

- [ ] **Step 1: Integrate account panel gates into `tests/AllBugsRegressionTest.php`**
- [ ] **Step 2: Run master regression suite to verify all gates pass (65+ PASS / 0 FAIL)**
- [ ] **Step 3: Document completed features in `bugs.md`**
