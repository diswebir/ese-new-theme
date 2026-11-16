<?php
/**
 * Automated Security & Multi-Layout Verification Test Suite for ESE SMS Authentication.
 *
 * @package ErfanSanat\Theme\Tests
 */

require_once dirname(__DIR__, 4) . '/wp-load.php';

echo "\n=================================================================\n";
echo "  AUDIT: ADVANCED SMS AUTH, MULTI-LAYOUTS & SECURITY GATES       \n";
echo "=================================================================\n\n";

$pass = 0;
$fail = 0;

$check = function (bool $cond, string $tag, string $desc) use (&$pass, &$fail) {
    if ($cond) {
        $pass++;
        echo " [PASS] {$tag}: {$desc}\n";
    } else {
        $fail++;
        echo " [FAIL] {$tag}: {$desc}\n";
    }
};

// 1. Verify Schema Updates
$schema = \ErfanSanat\Theme\Admin\OptionsSchema::getSchema();
$smsPanels = $schema['sms_auth']['panels'] ?? [];
$fieldsMap = [];
foreach ($smsPanels as $panel) {
    foreach ($panel['fields'] ?? [] as $k => $f) {
        $fieldsMap[$k] = $f;
    }
}

$check(
    isset($fieldsMap['sms_login_style'], $fieldsMap['sms_force_mobile_only'], $fieldsMap['sms_redirect_wp_login'], $fieldsMap['sms_block_xmlrpc'], $fieldsMap['sms_emergency_key']),
    'SEC-SCHEMA-1',
    'Advanced security and layout fields registered in OptionsSchema'
);

$check(
    isset($fieldsMap['sms_login_style']['choices']['style-modern-card'], $fieldsMap['sms_login_style']['choices']['style-split-editorial'], $fieldsMap['sms_login_style']['choices']['style-brand-banner']),
    'SEC-SCHEMA-2',
    'All 3 distinct login styles (modern-card, split-editorial, brand-banner) present in options'
);

$check(
    isset($fieldsMap['sms_style1_badge'], $fieldsMap['sms_split_author'], $fieldsMap['sms_style3_header_tagline'], $fieldsMap['sms_style3_trust1']),
    'SEC-SCHEMA-3',
    'Style-specific conditional options for all 3 layouts registered in schema'
);

// 2. Daily Limit Anti-SMS Bombing Test
$testMobile = '09120001122';
$norm = \ErfanSanat\Theme\SMS\IPPanelClient::normalizeMobile($testMobile);

// Reset daily transient for test
delete_transient('ese_otp_day_' . md5($norm));
$dailyInitial = \ErfanSanat\Theme\SMS\OTPManager::checkDailyLimit($testMobile);
$check(
    !$dailyInitial['limited'] && $dailyInitial['count'] === 0,
    'SEC-DAILY-1',
    'Initial daily send count is 0 and not limited'
);

// Simulate sending up to limit
set_transient('ese_otp_day_' . md5($norm), 15, DAY_IN_SECONDS);
$dailyExceeded = \ErfanSanat\Theme\SMS\OTPManager::checkDailyLimit($testMobile);
$check(
    $dailyExceeded['limited'] === true,
    'SEC-DAILY-2',
    'Daily limit activates and blocks when send quota is reached'
);
delete_transient('ese_otp_day_' . md5($norm));

// 3. Lockout on Repeated Failed Attempts Test
delete_transient('ese_otp_lock_' . md5($norm));
$lockStatusBefore = \ErfanSanat\Theme\SMS\OTPManager::getLockoutStatus($testMobile);
$check(
    $lockStatusBefore['is_locked'] === false,
    'SEC-LOCKOUT-1',
    'Phone is initially unlocked'
);

\ErfanSanat\Theme\SMS\OTPManager::lockoutPhone($norm);
$lockStatusAfter = \ErfanSanat\Theme\SMS\OTPManager::getLockoutStatus($testMobile);
$check(
    $lockStatusAfter['is_locked'] === true && $lockStatusAfter['remaining_seconds'] > 0,
    'SEC-LOCKOUT-2',
    "Phone is securely locked out ({$lockStatusAfter['remaining_seconds']}s remaining)"
);
delete_transient('ese_otp_lock_' . md5($norm));

// 4. Password Login Blocking in authenticate Filter
$dummyUser = new \WP_User(1);
$authBlocked = \ErfanSanat\Theme\SMS\AuthController::filterPasswordAuthentication($dummyUser, 'admin', 'password123');
$check(
    is_wp_error($authBlocked) && $authBlocked->get_error_code() === 'password_login_disabled',
    'SEC-AUTH-1',
    'Password authentication blocked with password_login_disabled error'
);

// 5. Emergency Bypass Key Test
$emergencyKey = (string) es_opt('sms_emergency_key', 'ese-admin-emergency-bypass');
$_REQUEST['emergency_key'] = $emergencyKey;
$authAllowedWithKey = \ErfanSanat\Theme\SMS\AuthController::filterPasswordAuthentication($dummyUser, 'admin', 'password123');
$check(
    !is_wp_error($authAllowedWithKey) && $authAllowedWithKey instanceof \WP_User,
    'SEC-EMERGENCY-1',
    'Emergency bypass key successfully overrides password lockout for disaster recovery'
);

// Verify Form Action and URL Filters preserve emergency_key on POST
$filteredLoginPost = \ErfanSanat\Theme\SMS\AuthController::filterLoginPostUrl('http://ese-new-theme.test/wp-login.php', '', 'login_post');
$check(
    str_contains($filteredLoginPost, 'emergency_key=' . $emergencyKey),
    'SEC-EMERGENCY-POST-1',
    'Login form action preserves emergency_key parameter for POST submission'
);

unset($_REQUEST['emergency_key']);

// 6. XML-RPC Disabling
$xmlrpcStatus = \ErfanSanat\Theme\SMS\AuthController::filterXmlrpcEnabled(true);
$check(
    $xmlrpcStatus === false,
    'SEC-XMLRPC-1',
    'XML-RPC authentication is blocked to stop credential brute-forcing'
);

// 7. Test All 3 UI Layouts Rendering
wp_set_current_user(0);

// Style 1: Modern Industrial Card
es_set_option('sms_login_style', 'style-modern-card');
es_set_option('sms_force_mobile_only', 1);
ob_start();
include dirname(__DIR__) . '/woocommerce/myaccount/form-login.php';
$htmlStyle1 = ob_get_clean();

$check(
    str_contains($htmlStyle1, 'id="ese-sms-auth-main"') &&
    str_contains($htmlStyle1, 'max-w-xl') &&
    !str_contains($htmlStyle1, 'id="ese-auth-fallback-toggle"'),
    'LAYOUT-1',
    'Style 1 (Modern Industrial Card) renders correctly and hides password fallback toggle'
);

// Style 2: Split-Screen Editorial Glass
es_set_option('sms_login_style', 'style-split-editorial');
ob_start();
include dirname(__DIR__) . '/woocommerce/myaccount/form-login.php';
$htmlStyle2 = ob_get_clean();

$check(
    str_contains($htmlStyle2, 'lg:grid-cols-12') &&
    str_contains($htmlStyle2, 'شرکت دانش‌بنیان عرفان صنعت') &&
    str_contains($htmlStyle2, 'ese-phone-group') &&
    str_contains($htmlStyle2, '۲۴ ماه'),
    'LAYOUT-2',
    'Style 2 (Split-Screen Editorial Glass) renders two-column layout with segmented phone group'
);

// Style 3: Executive Architectural Canvas (Light Luxury)
es_set_option('sms_login_style', 'style-brand-banner');
ob_start();
include dirname(__DIR__) . '/woocommerce/myaccount/form-login.php';
$htmlStyle3 = ob_get_clean();

$check(
    str_contains($htmlStyle3, 'ese-style3-wrapper') &&
    str_contains($htmlStyle3, 'ese-style3-sidebar') &&
    str_contains($htmlStyle3, 'ese-phone-group') &&
    str_contains($htmlStyle3, 'ese-style3-feature-card'),
    'LAYOUT-3',
    'Style 3 (Executive Architectural Canvas) renders structured two-column layout with feature cards and high contrast'
);

$check(
    str_contains($htmlStyle1, 'ese-phone-group') &&
    str_contains($htmlStyle1, 'ese-phone-prefix') &&
    str_contains($htmlStyle1, 'ese-phone-input') &&
    !str_contains($htmlStyle1, 'pl-20'),
    'LAYOUT-PHONE',
    'Segmented Phone Group eliminates text/flag overlap across login layouts'
);

// Reset options back to style-modern-card
es_set_option('sms_login_style', 'style-modern-card');

// 8. SMS Audit Log Clearing
\ErfanSanat\Theme\SMS\SMSLogger::log('09121112233', 'send', 'Sample before clear');
$check(
    count(\ErfanSanat\Theme\SMS\SMSLogger::getRecent(10)) > 0,
    'LOG-1',
    'Log entries recorded successfully'
);

\ErfanSanat\Theme\SMS\SMSLogger::clear();
$check(
    count(\ErfanSanat\Theme\SMS\SMSLogger::getRecent(10)) === 0,
    'LOG-2',
    'SMSLogger::clear() successfully flushes log entries'
);

$check(
    \ErfanSanat\Theme\SMS\IPPanelClient::normalizeMobile('9368854045') === '+989368854045' &&
    \ErfanSanat\Theme\SMS\IPPanelClient::normalizeMobile('09368854045') === '+989368854045' &&
    \ErfanSanat\Theme\SMS\IPPanelClient::normalizeMobile('۹۳۶۸۸۵۴۰۴۵') === '+989368854045',
    'MOBILE-FMT-1',
    'Both 10-digit (936...) and 11-digit (0936...) formats normalized cleanly without error'
);

// 9. Cleared Field Fallback vs Empty Value Test
es_set_option('sms_style1_badge', '');
$check(
    es_opt('sms_style1_badge') === '',
    'CLEARED-OPT-1',
    'Explicitly cleared option field returns empty string without falling back to default text'
);

ob_start();
include dirname(__DIR__) . '/woocommerce/myaccount/form-login.php';
$htmlCleared = ob_get_clean();
$check(
    !str_contains($htmlCleared, 'سامانه ورود امن مشتریان عرفان صنعت') &&
    !str_contains($htmlCleared, 'bg-emerald-100/80 px-3 py-1 text-[11px] font-black'),
    'CLEARED-RENDER-1',
    'Cleared badge field is completely omitted from the login card markup'
);

// 10. Emergency Link Generator in Admin FieldRenderer
ob_start();
\ErfanSanat\Theme\Admin\FieldRenderer::renderField('sms_emergency_key', [
    'type'  => 'text',
    'label' => 'Emergency Key',
], 'my-secret-key-123');
$htmlAdminField = ob_get_clean();
$check(
    str_contains($htmlAdminField, 'id="ese-emergency-link-input"') &&
    str_contains($htmlAdminField, 'emergency_key=my-secret-key-123') &&
    str_contains($htmlAdminField, 'id="ese-btn-copy-emergency"'),
    'EMERGENCY-LINK-BOX-1',
    'Admin field renderer outputs emergency bypass link box with copy button'
);

echo "\n-----------------------------------------------------------------\n";
echo "  RESULTS: {$pass} PASSED, {$fail} FAILED\n";
echo "=================================================================\n\n";

if ($fail > 0) {
    exit(1);
}
