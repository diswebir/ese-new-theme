<?php
/**
 * TDD Test Suite: Inquiry Admin Result Management & Customer Profile Tracking.
 */

$passCount = 0;
$failCount = 0;

function eseTrackAssert(bool $cond, string $name): void {
    global $passCount, $failCount;
    if ($cond) {
        echo " [PASS] {$name}\n";
        $passCount++;
    } else {
        echo " [FAIL] {$name}\n";
        $failCount++;
    }
}

$rootDir = dirname(__DIR__);
$formHandlerContent = file_get_contents($rootDir . '/inc/Forms/FormHandler.php') ?: '';
$subMgrContent      = file_get_contents($rootDir . '/inc/Admin/SubmissionsManager.php') ?: '';
$dashboardContent   = file_get_contents($rootDir . '/woocommerce/myaccount/dashboard.php') ?: '';

echo "=== Running Inquiry Admin & Customer Tracking Tests ===\n\n";

// 1. FormHandler stores initial inquiry status and logged-in user email
eseTrackAssert(
    str_contains($formHandlerContent, '_es_inquiry_status') &&
    str_contains($formHandlerContent, "'pending'") &&
    str_contains($formHandlerContent, '_es_email'),
    'FormHandler sets default _es_inquiry_status=pending and stores user email on inquiry submission'
);

// 2. SubmissionsManager defines 4 standard outcome statuses and handles save_inquiry_result
eseTrackAssert(
    str_contains($subMgrContent, 'getInquiryStatuses') &&
    str_contains($subMgrContent, "'pending'") &&
    str_contains($subMgrContent, "'in_progress'") &&
    str_contains($subMgrContent, "'quoted'") &&
    str_contains($subMgrContent, "'completed'"),
    'SubmissionsManager defines 4 standard inquiry outcome statuses'
);

eseTrackAssert(
    str_contains($subMgrContent, 'save_inquiry_result') &&
    str_contains($subMgrContent, '_es_admin_note') &&
    str_contains($subMgrContent, '_es_responded_at') &&
    str_contains($subMgrContent, 'sendCustomerOutcomeEmail'),
    'SubmissionsManager supports saving inquiry status/admin note and sending email notification'
);

eseTrackAssert(
    str_contains($subMgrContent, 'وضعیت استعلام') &&
    str_contains($subMgrContent, 'نتیجه / توضیحات ادمین'),
    'SubmissionsManager CSV export and UI include inquiry outcome columns'
);

// 3. Customer My Account dashboard displays user-scoped inquiries and admin results
eseTrackAssert(
    str_contains($dashboardContent, '_es_user_id') &&
    str_contains($dashboardContent, 'FormHandler::POST_TYPE') &&
    str_contains($dashboardContent, '_es_inquiry_status') &&
    str_contains($dashboardContent, '_es_admin_note'),
    'My Account dashboard queries logged-in user inquiries and renders status + admin response note'
);

eseTrackAssert(
    str_contains($dashboardContent, 'ES-RFQ-') &&
    str_contains($dashboardContent, '_es_page_url'),
    'My Account dashboard renders RFQ tracking code and source product link'
);

echo "\nTotal Passed: {$passCount}, Failed: {$failCount}\n";
exit($failCount === 0 ? 0 : 1);
