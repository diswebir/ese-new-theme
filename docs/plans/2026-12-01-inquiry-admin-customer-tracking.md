# Inquiry Admin Outcome & Customer Profile Tracking Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Enable admins to record 4 standard outcomes + response notes (with email notification) for product inquiries in WP Admin and display each user's submitted inquiries and results in WooCommerce My Account.

**Architecture:** Extend `FormHandler::handleInquirySubmit()` to store initial `_es_inquiry_status = 'pending'` and fallback `_es_email` for logged-in users. Extend `SubmissionsManager` with `getInquiryStatuses()`, `save_inquiry_result` POST handling, admin UI controls, CSV export columns, and customer outcome emails. Update `woocommerce/myaccount/dashboard.php` to query user-scoped inquiries (`_es_user_id`) and render KPI totals, tracking cards, and admin responses.

**Tech Stack:** PHP 8+, WordPress / WooCommerce, HTML5 (`<details>`), `wp_mail`.

**Spec:** `docs/superpowers/specs/2026-12-01-inquiry-admin-customer-tracking-design.md`

---

### Task 1: Failing Regression Test (TDD Red Phase)
**Files:**
- Create: `tests/InquiryAdminAndCustomerTrackingTest.php`

- [x] Verify assertions covering `FormHandler.php`, `SubmissionsManager.php`, and `woocommerce/myaccount/dashboard.php`.
- [x] Run `php tests/InquiryAdminAndCustomerTrackingTest.php` and observe failures before implementation.

### Task 2: Initial Status & User Email Persistence in `FormHandler.php`
**Files:**
- Modify: `inc/Forms/FormHandler.php`

- [x] Store `_es_inquiry_status` (`pending`) and logged-in user email fallback `_es_email` on inquiry submission.

### Task 3: Admin Result Recording, Email Notification & CSV in `SubmissionsManager.php`
**Files:**
- Modify: `inc/Admin/SubmissionsManager.php`

- [x] Add `getInquiryStatuses()` public static helper returning 4 status definitions (`pending`, `in_progress`, `quoted`, `completed`).
- [x] Add `save_inquiry_result` POST handler with nonce + `manage_options` + post_type verification, optional `sendCustomerOutcomeEmail()`, and redirect notice.
- [x] Render current outcome badge + `<details>` form inside `inquiry` rows in admin table and include columns in `exportCsv()`.

### Task 4: Customer Inquiries List & Outcomes in `woocommerce/myaccount/dashboard.php`
**Files:**
- Modify: `woocommerce/myaccount/dashboard.php`

- [x] Query user-owned `inquiry` posts (`_es_user_id === $currentUserId`).
- [x] Update KPI card count + summary and render user inquiry cards with tracking ID, source page URL, status badge, and admin response note card inside `inquiries` panel.

### Task 5: Full Verification (TDD Green Phase & Syntax Checks)
- [x] Run `php -l` on modified PHP files and execute `php tests/InquiryAdminAndCustomerTrackingTest.php` and `php tests/ProductInquiryModalTest.php`.
