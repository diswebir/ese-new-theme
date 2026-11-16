<?php
/**
 * Automated Test Suite for SMS OTP Authentication & Admin Options Integration.
 *
 * @package ErfanSanat\Theme\Tests
 */

require_once dirname(__DIR__, 4) . '/wp-load.php';

echo "\n=================================================================\n";
echo "  AUDIT: SMS OTP AUTHENTICATION & IPPANEL INTEGRATION             \n";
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

// 1. Check Autoloader and Classes
$check(
    class_exists('\ErfanSanat\Theme\SMS\IPPanelClient'),
    'SMS-CLASS-1',
    'IPPanelClient class autoloaded successfully'
);

$check(
    class_exists('\ErfanSanat\Theme\SMS\OTPManager'),
    'SMS-CLASS-2',
    'OTPManager class autoloaded successfully'
);

$check(
    class_exists('\ErfanSanat\Theme\SMS\SMSLogger'),
    'SMS-CLASS-3',
    'SMSLogger class autoloaded successfully'
);

$check(
    class_exists('\ErfanSanat\Theme\SMS\AuthController'),
    'SMS-CLASS-4',
    'AuthController class autoloaded successfully'
);

// 2. Mobile Phone Normalization (E.164) & Persian Digits Support
$normalized1 = \ErfanSanat\Theme\SMS\IPPanelClient::normalizeMobile('09123456789');
$normalized2 = \ErfanSanat\Theme\SMS\IPPanelClient::normalizeMobile('۰۹۱۲۳۴۵۶۷۸۹'); // Persian digits
$normalized3 = \ErfanSanat\Theme\SMS\IPPanelClient::normalizeMobile('+989123456789');
$normalized4 = \ErfanSanat\Theme\SMS\IPPanelClient::normalizeMobile('00989123456789');
$invalid1    = \ErfanSanat\Theme\SMS\IPPanelClient::normalizeMobile('02188888888');

$check(
    $normalized1 === '+989123456789',
    'NORM-1',
    "Local 09123456789 normalized to {$normalized1}"
);

$check(
    $normalized2 === '+989123456789',
    'NORM-2',
    "Persian digits ۰۹۱۲۳۴۵۶۷۸۹ normalized to {$normalized2}"
);

$check(
    $normalized3 === '+989123456789' && $normalized4 === '+989123456789',
    'NORM-3',
    "International +98 and 0098 prefixes correctly normalized"
);

$check(
    empty($invalid1),
    'NORM-4',
    "Non-mobile numbers correctly rejected"
);

// 3. Schema & Admin Tab Check
$schema = \ErfanSanat\Theme\Admin\OptionsSchema::getSchema();
$hasSmsTab = isset($schema['sms_auth']);
$panels = $hasSmsTab ? ($schema['sms_auth']['panels'] ?? []) : [];
$allFields = [];
foreach ($panels as $p) {
    foreach ($p['fields'] ?? [] as $k => $f) {
        $allFields[$k] = $f;
    }
}

$check(
    $hasSmsTab,
    'SCHEMA-1',
    'sms_auth tab exists in OptionsSchema'
);

$check(
    isset($allFields['sms_enabled'], $allFields['sms_api_key'], $allFields['sms_line_number'], $allFields['sms_pattern_code']),
    'SCHEMA-2',
    'Core connection fields (sms_enabled, sms_api_key, sms_line_number, sms_pattern_code) present in schema'
);

$check(
    isset($allFields['sms_otp_digits'], $allFields['sms_otp_expiry'], $allFields['sms_otp_max_tries'], $allFields['sms_cooldown']),
    'SCHEMA-3',
    'Security fields (sms_otp_digits, sms_otp_expiry, sms_otp_max_tries, sms_cooldown) present in schema'
);

// 4. OTP Generation, Verification & Security
$testPhone = '09199990000';
$code = \ErfanSanat\Theme\SMS\OTPManager::generate($testPhone);

$check(
    !empty($code) && is_numeric($code) && strlen($code) >= 4,
    'OTP-1',
    "OTP generated successfully: {$code}"
);

// Check cooldown
$cooldown = \ErfanSanat\Theme\SMS\OTPManager::checkCooldown($testPhone);
$check(
    $cooldown['limited'] && $cooldown['remaining_seconds'] > 0,
    'OTP-2',
    "Cooldown active immediately after generation ({$cooldown['remaining_seconds']}s remaining)"
);

// Wrong code verification
$failVerify = \ErfanSanat\Theme\SMS\OTPManager::verify($testPhone, '00000');
$check(
    !$failVerify['valid'] && !empty($failVerify['error']),
    'OTP-3',
    "Wrong code rejected with message: {$failVerify['error']}"
);

// Correct code verification
$passVerify = \ErfanSanat\Theme\SMS\OTPManager::verify($testPhone, $code);
$check(
    $passVerify['valid'] === true,
    'OTP-4',
    "Correct code verified successfully"
);

// 5. SMS Audit Logger Test
\ErfanSanat\Theme\SMS\SMSLogger::log('+989123456789', 'send', 'Test automated suite log');
$recentLogs = \ErfanSanat\Theme\SMS\SMSLogger::getRecent(5);
$foundTestLog = false;
foreach ($recentLogs as $log) {
    if ($log['detail'] === 'Test automated suite log' && str_contains($log['mobile'], '***')) {
        $foundTestLog = true;
        break;
    }
}

$check(
    $foundTestLog,
    'LOGGER-1',
    'SMSLogger successfully records events and masks phone numbers for privacy'
);

// 6. Action Hooks Check
$check(
    has_action('wp_ajax_nopriv_ese_sms_send_otp') && has_action('wp_ajax_nopriv_ese_sms_verify_otp'),
    'HOOKS-1',
    'Public AJAX endpoints (ese_sms_send_otp, ese_sms_verify_otp) are registered'
);

$check(
    has_action('wp_ajax_ese_sms_test'),
    'HOOKS-2',
    'Admin test AJAX endpoint (ese_sms_test) is registered'
);

// 7. Template Rendering in /my-account/
wp_set_current_user(0);
ob_start();
include dirname(__DIR__) . '/woocommerce/myaccount/form-login.php';
$html = ob_get_clean();

$check(
    str_contains($html, 'id="ese-sms-auth-main"') && str_contains($html, 'id="ese-sms-step-mobile"'),
    'RENDER-1',
    'Login template contains modern SMS authentication step 1 (mobile input)'
);

$check(
    str_contains($html, 'id="ese-sms-step-otp"') && str_contains($html, 'id="ese-otp-inputs-container"'),
    'RENDER-2',
    'Login template contains SMS authentication step 2 (OTP container & timer)'
);

es_set_option('sms_force_mobile_only', 0);
ob_start();
include dirname(__DIR__) . '/woocommerce/myaccount/form-login.php';
$htmlFallback = ob_get_clean();

$check(
    str_contains($htmlFallback, 'id="ese-auth-fallback-toggle"') && str_contains($htmlFallback, 'id="ese-auth-classic-fallback"'),
    'RENDER-3',
    'Login template provides fallback toggle when force mobile-only is disabled'
);

es_set_option('sms_force_mobile_only', 1);
ob_start();
include dirname(__DIR__) . '/woocommerce/myaccount/form-login.php';
$htmlLocked = ob_get_clean();

$check(
    !str_contains($htmlLocked, 'id="ese-auth-fallback-toggle"') && !str_contains($htmlLocked, 'id="ese-auth-classic-fallback"'),
    'RENDER-4',
    'Login template completely strips password form and fallback when force mobile-only is enabled'
);

echo "\n-----------------------------------------------------------------\n";
echo "  RESULTS: {$pass} PASSED, {$fail} FAILED\n";
echo "=================================================================\n\n";

if ($fail > 0) {
    exit(1);
}
