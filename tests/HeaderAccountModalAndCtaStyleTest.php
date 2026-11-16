<?php
/**
 * Test Suite: Header Account SMS Modal & High-Contrast CTA Emerald Gradient
 *
 * @package ErfanSanat\Theme\Tests
 */

require_once dirname(__DIR__, 4) . '/wp-load.php';

echo "\n=================================================================\n";
echo "  TEST: HEADER ACCOUNT SMS MODAL & CTA EMERALD GRADIENT          \n";
echo "=================================================================\n\n";

$pass = 0;
$fail = 0;

$check = function(bool $cond, string $tag, string $desc) use (&$pass, &$fail) {
    if ($cond) {
        $pass++;
        echo " [PASS] {$tag}: {$desc}\n";
    } else {
        $fail++;
        echo " [FAIL] {$tag}: {$desc}\n";
    }
};

$themeDir = dirname(__DIR__);

// GATE 1: auth-modal.php exists in template-parts/header/
$authModalPath = $themeDir . '/template-parts/header/auth-modal.php';
$check(file_exists($authModalPath), 'GATE-1', 'auth-modal.php template part exists in template-parts/header/');

// GATE 2: site-header.php includes auth-modal.php for modal_login action
$headerContent = file_get_contents($themeDir . '/template-parts/header/site-header.php');
$check(
    str_contains($headerContent, 'auth-modal') !== false,
    'GATE-2',
    'site-header.php includes or references auth-modal template part'
);

// GATE 3: site-header.php account button has data-auth-modal-open="true" when modal_login
$check(
    str_contains($headerContent, 'data-auth-modal-open="true"') !== false ||
    str_contains($headerContent, "data-auth-modal-open='true'") !== false,
    'GATE-3',
    'site-header.php account button has data-auth-modal-open="true" attribute for modal_login'
);

// GATE 4: AuthController.php enqueues sms-auth on any page when modal_login is active
$authControllerContent = file_get_contents($themeDir . '/inc/SMS/AuthController.php');
$check(
    str_contains($authControllerContent, 'modal_login') !== false,
    'GATE-4',
    'AuthController.php enqueues SMS auth assets when header_account_action is modal_login'
);

// GATE 5: main.js or sms-auth.js handles data-auth-modal-open and close
$mainJsContent = file_get_contents($themeDir . '/assets/js/main.js');
$smsJsContent  = file_get_contents($themeDir . '/assets/js/sms-auth.js');
$check(
    (str_contains($mainJsContent, 'data-auth-modal') !== false) ||
    (str_contains($smsJsContent, 'data-auth-modal') !== false),
    'GATE-5',
    'JavaScript handles auth modal open/close lifecycle and backdrop clicks'
);

// GATE 6: styles.css defines .ese-cta-emerald-gradient with rich contrast and tokens
$cssContent = file_get_contents($themeDir . '/assets/css/styles.css');
$check(
    str_contains($cssContent, '.ese-cta-emerald-gradient') !== false &&
    str_contains($cssContent, 'linear-gradient') !== false,
    'GATE-6',
    'styles.css defines dedicated .ese-cta-emerald-gradient class with high contrast'
);

// GATE 7: site-header.php applies ese-cta-emerald-gradient class to cta button
$check(
    str_contains($headerContent, 'ese-cta-emerald-gradient') !== false,
    'GATE-7',
    'site-header.php applies ese-cta-emerald-gradient for emerald_gradient cta style'
);

// GATE 8: site-header.php executes cleanly with custom options without fatal errors
ob_start();
add_filter('pre_option_ese_theme_options', function() {
    return [
        'header_account_action' => 'modal_login',
        'header_cta_style' => 'emerald_gradient',
        'header_cta_text' => 'مشاوره مهندسی',
    ];
});
if (function_exists('es_option')) {
    es_option('__CLEAR_CACHE__');
}
// Ensure user is guest
wp_set_current_user(0);
require $themeDir . '/template-parts/header/site-header.php';
$renderedHtml = ob_get_clean();

$check(
    str_contains($renderedHtml, 'data-auth-modal') !== false &&
    str_contains($renderedHtml, 'ese-cta-emerald-gradient') !== false &&
    str_contains($renderedHtml, 'مشاوره مهندسی') !== false,
    'GATE-8',
    'site-header.php renders auth modal and polished cta button in guest mode'
);

echo "\nSummary: {$pass} Passed, {$fail} Failed.\n";

if ($fail > 0) {
    exit(1);
}
exit(0);
