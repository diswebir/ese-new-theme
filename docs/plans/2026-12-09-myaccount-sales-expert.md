# My Account Sales Expert Management & Per-Customer Assignment Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Build unified admin management and per-customer assignment of sales experts (integrating "Contact Us" team members and custom account experts) across WordPress Theme Options, WP Users Admin, My Account sidebar, and the Inquiries (`?tab=inquiries`) banner card.

**Architecture:** Introduce `ErfanSanat\Theme\Admin\SalesExpertManager` as the single source of truth for merging `contact_sales_team` and `myaccount_sales_experts` into stable-ID expert records, handling WP User Profile fields + Users table column (`edit_users` capability + nonce), and resolving the effective expert/phone/SLA via `resolveForUser(int $userId)`. Wire `OptionsSchema`, `ThemeOptions`, `Theme`, `my-account.php`, and `dashboard.php` to it.

**Tech Stack:** PHP 8+, WordPress Options & User Meta APIs, WooCommerce My Account templates, existing `tests/run-all.php` custom CLI suite runner, headless Playwright.

**Spec:** [2026-12-09-myaccount-sales-expert-design.md](2026-12-09-myaccount-sales-expert-design.md)

## Global Constraints

- Preserve existing `myaccount_support_phone` and `sales_manager_name` options for full backward compatibility and existing tests.
- Enforce `current_user_can('edit_users')` and nonce verification (`NONCE_ACTION` / `NONCE_NAME`) on every user profile meta write.
- Keep `delete_user_meta` supported cleanly in `tests/bootstrap.php` offline stubs.
- Follow strict TDD: failing assertions first, minimal clean implementation, full suite verification.

---

### Task 1: Core Service `SalesExpertManager` + Offline Bootstrap Stub

**Files:**
- Create: `inc/Admin/SalesExpertManager.php`
- Modify: `tests/bootstrap.php` (add `delete_user_meta` offline stub)
- Modify: `inc/Core/Theme.php` (`SalesExpertManager::init()` inside `is_admin()`)
- Test: `tests/SalesExpertManagementTest.php`

**Interfaces:**
- Produces `\ErfanSanat\Theme\Admin\SalesExpertManager` with `init()`, `getAllExperts()`, `getSelectChoices()`, `findExpertById()`, `resolveForUser()`, `renderUserProfileSection()`, `saveUserProfileFields()`, `filterUsersColumns()`, `renderUsersColumn()`.

- [ ] **Step 1: Write failing unit & security tests in `tests/SalesExpertManagementTest.php`**
  Verify merging of `contact_sales_team` + `myaccount_sales_experts`, stable IDs, `resolveForUser()` priority chain (user meta -> default option -> legacy options, plus per-user phone/SLA overrides), fallback when an assigned expert is removed, and nonce/capability guard on `saveUserProfileFields()`.
- [ ] **Step 2: Run test to verify it fails**
  Run: `php tests/SalesExpertManagementTest.php`
  Expected: FAIL / class not found or assertion failure.
- [ ] **Step 3: Implement `inc/Admin/SalesExpertManager.php`, wire `Theme.php`, add `delete_user_meta` to `tests/bootstrap.php`**
- [ ] **Step 4: Run test to verify Task 1 gates pass**
  Run: `php tests/SalesExpertManagementTest.php`

---

### Task 2: Theme Options Integration (`OptionsSchema.php` & `ThemeOptions.php`)

**Files:**
- Modify: `inc/Admin/OptionsSchema.php` (My Account panel fields: `myaccount_default_sales_expert`, `myaccount_sales_experts` repeater, `myaccount_inq_expert_label`, `myaccount_inq_phone_label`, `myaccount_inq_response_label`, `myaccount_inq_response_value`)
- Modify: `inc/Admin/ThemeOptions.php` (`sanitizeFieldBySchema` dynamic `select` validation for `myaccount_default_sales_expert` and auto `expert_id` generation inside `myaccount_sales_experts`)
- Test: `tests/SalesExpertManagementTest.php` + existing `CustomerAccountPanelTest.php` & `AllBugsRegressionTest.php`

**Interfaces:**
- Consumes `SalesExpertManager::getSelectChoices()` and `SalesExpertManager::normalizeExpertSlug()`.

- [ ] **Step 1: Extend `tests/SalesExpertManagementTest.php` with OptionsSchema & ThemeOptions sanitization assertions**
- [ ] **Step 2: Run test to confirm new assertions fail**
- [ ] **Step 3: Add schema fields in `OptionsSchema.php` and dynamic sanitization in `ThemeOptions.php`**
- [ ] **Step 4: Run `php tests/SalesExpertManagementTest.php` and `php tests/CustomerAccountPanelTest.php`**

---

### Task 3: Frontend Templates Wiring (`my-account.php` & `dashboard.php`) & Verification

**Files:**
- Modify: `woocommerce/myaccount/my-account.php`
- Modify: `woocommerce/myaccount/dashboard.php`
- Test: `tests/SalesExpertManagementTest.php`, full suite `tests/run-all.php`, `npm run check:css`, live Playwright verification on `?tab=inquiries` & dashboard.

- [ ] **Step 1: Add template rendering assertions to `tests/SalesExpertManagementTest.php`**
- [ ] **Step 2: Run test to confirm template assertions fail**
- [ ] **Step 3: Wire `SalesExpertManager::resolveForUser()` into `woocommerce/myaccount/my-account.php` and `woocommerce/myaccount/dashboard.php`**
- [ ] **Step 4: Run `php -l`, `npm run check:css`, Playwright check on `my-account` & `?tab=inquiries`, and full `php tests/run-all.php`**
- [ ] **Step 5: Commit implementation & test updates cleanly**
