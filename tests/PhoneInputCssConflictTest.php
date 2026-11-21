<?php
/**
 * Test: Phone Input CSS Conflict Resolution & UI Integrity
 */

require_once dirname(__DIR__, 4) . '/wp-load.php';

$passed = 0;
$failed = 0;

function assertTest(string $gate, bool $condition, string $msg): void {
    global $passed, $failed;
    if ($condition) {
        echo " [PASS] {$gate}: {$msg}\n";
        $passed++;
    } else {
        echo " [FAIL] {$gate}: {$msg}\n";
        $failed++;
    }
}

echo "=================================================================\n";
echo "  TEST: PHONE INPUT CSS CONFLICT RESOLUTION                      \n";
echo "=================================================================\n\n";

$stylesCss = file_get_contents(dirname(__DIR__) . '/assets/css/styles.css');
$wcCustomCss = file_get_contents(dirname(__DIR__) . '/assets/css/woocommerce-custom.css');

// 1. In styles.css, verify #ese-sms-mobile is scoped to #ese-auth-modal to prevent leaking to my-account
$hasGlobalSmsMobile = preg_match('/(?<!#ese-auth-modal\s)#ese-sms-mobile\s*\{[^}]*border:\s*1\.5px/', $stylesCss);
assertTest('GATE-PHONE-01', !$hasGlobalSmsMobile, "styles.css does not apply unscoped global border: 1.5px to #ese-sms-mobile");

// 2. In woocommerce-custom.css, verify phone input inside .ese-phone-group has border: none, border-radius: 0, and transparent background
$hasCleanPhoneInput = str_contains($wcCustomCss, '.ese-phone-group #ese-sms-mobile')
    && str_contains($wcCustomCss, 'border: none')
    && str_contains($wcCustomCss, 'border-radius: 0')
    && str_contains($wcCustomCss, 'background: transparent');
assertTest('GATE-PHONE-02', $hasCleanPhoneInput, "woocommerce-custom.css explicitly strips inner border, radius and background from .ese-phone-group #ese-sms-mobile");

// 3. Verify placeholder and text alignment is left in LTR segmented group
$hasLtrAlignment = str_contains($wcCustomCss, 'text-align: left')
    && str_contains($wcCustomCss, 'direction: ltr');
assertTest('GATE-PHONE-03', $hasLtrAlignment, "woocommerce-custom.css defines clean left alignment for LTR phone input inside segmented group");

// 4. Verify .ese-phone-group container defines the single rounded outer border
$hasOuterGroup = str_contains($wcCustomCss, '.ese-phone-group {')
    && str_contains($wcCustomCss, 'border: 2px solid')
    && str_contains($wcCustomCss, 'border-radius: 1rem');
assertTest('GATE-PHONE-04', $hasOuterGroup, "woocommerce-custom.css maintains single 2px rounded outer border on .ese-phone-group");

echo "\nSummary: {$passed} Passed, {$failed} Failed.\n";
if ($failed > 0) {
    exit(1);
}
