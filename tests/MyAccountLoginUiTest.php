<?php
/**
 * Test Suite for Guest My Account Login & Register UI Redesign and WooCommerce CSS Isolation
 *
 * @package ErfanSanat\Theme\Tests
 */

require_once __DIR__ . '/bootstrap.php';

echo "\n=================================================================\n";
echo "  AUDIT: MY ACCOUNT GUEST LOGIN/REGISTER UI & CSS ISOLATION      \n";
echo "=================================================================\n\n";

$pass = 0;
$fail = 0;

$check = function (bool $cond, string $tag, string $desc) use (&$pass, &$fail): void {
    if ($cond) {
        $pass++;
        echo " [PASS] {$tag}: {$desc}\n";
    } else {
        $fail++;
        echo " [FAIL] {$tag}: {$desc}\n";
    }
};

$rootDir      = dirname(__DIR__);
$loginTplPath = $rootDir . '/woocommerce/myaccount/form-login.php';
$wcCssPath    = $rootDir . '/assets/css/woocommerce-custom.css';
$authJsPath   = $rootDir . '/assets/js/account-auth.js';
$assetMgrPath = $rootDir . '/inc/Core/AssetManager.php';

$loginTpl = file_exists($loginTplPath) ? (string) file_get_contents($loginTplPath) : '';
$wcCss    = file_exists($wcCssPath) ? (string) file_get_contents($wcCssPath) : '';
$authJs   = file_exists($authJsPath) ? (string) file_get_contents($authJsPath) : '';
$assetMgr = file_exists($assetMgrPath) ? (string) file_get_contents($assetMgrPath) : '';

// 1. Template structure, WooCommerce hooks, IDs, nonces, and no inline <script>
$hasAbspathGuard = (bool) preg_match('/defined\s*\(\s*[\'"]ABSPATH[\'"]\s*\)\s*\|\|\s*exit\s*;/', $loginTpl);
$requiredHooks   = [
    'woocommerce_before_customer_login_form',
    'woocommerce_login_form_start',
    'woocommerce_login_form',
    'woocommerce_login_form_end',
    'woocommerce_register_form_tag',
    'woocommerce_register_form_start',
    'woocommerce_register_form',
    'woocommerce_register_form_end',
    'woocommerce_after_customer_login_form',
];
$hasAllHooks = true;
foreach ($requiredHooks as $hook) {
    if (!str_contains($loginTpl, $hook)) {
        $hasAllHooks = false;
        break;
    }
}

$requiredTokens = [
    'customer_login',
    'tab-btn-login',
    'tab-btn-register',
    'ese-auth-login-panel',
    'ese-auth-register-panel',
    'ese-auth-login',
    'ese-auth-register',
    'woocommerce-login-nonce',
    'woocommerce-register-nonce',
    'ese-auth-page',
    'ese-auth-card',
];
$hasAllTokens = true;
foreach ($requiredTokens as $token) {
    if (!str_contains($loginTpl, $token)) {
        $hasAllTokens = false;
        break;
    }
}

$check(
    $hasAbspathGuard && $hasAllHooks && $hasAllTokens && !str_contains($loginTpl, '<script'),
    'TPL-1',
    'form-login.php has ABSPATH guard, all WC hooks/IDs/nonces, .ese-auth-page/.ese-auth-card, and no inline <script>'
);

// 2. CSS isolation rules in woocommerce-custom.css
$hasColReset = str_contains($wcCss, '#customer_login.ese-auth-card')
    && str_contains($wcCss, 'float: none')
    && str_contains($wcCss, 'width: 100%');
$hasFormReset = str_contains($wcCss, 'form.login')
    && str_contains($wcCss, 'form.register')
    && str_contains($wcCss, 'border: 0');
$hasPasswordIsolation = str_contains($wcCss, '.show-password-input')
    && str_contains($wcCss, 'display: none')
    && str_contains($wcCss, '.ese-auth-input--has-toggle');
$hasSubmitFlex = str_contains($wcCss, '.ese-auth-submit')
    && str_contains($wcCss, 'display: inline-flex');

$check(
    $hasColReset && $hasFormReset && $hasPasswordIsolation && $hasSubmitFlex,
    'CSS-1',
    'woocommerce-custom.css isolates #customer_login.ese-auth-card (.col-1/.col-2, form.login/register, .show-password-input, .ese-auth-submit)'
);

// 3. Dedicated JS module & AssetManager wiring
$hasAuthJs = file_exists($authJsPath)
    && str_contains($authJs, 'data-es-toggle-password')
    && str_contains($authJs, 'aria-pressed')
    && str_contains($authJs, 'is-visible')
    && str_contains($authJs, 'esSwitchAuthTab')
    && str_contains($authJs, 'aria-selected');

$hasAssetWiring = str_contains($assetMgr, 'erfansanat-account-auth')
    && str_contains($assetMgr, 'is_account_page')
    && str_contains($assetMgr, 'woocommerce-layout')
    && str_contains($assetMgr, 'woocommerce-smallscreen')
    && str_contains($assetMgr, 'woocommerce-general');

$check(
    $hasAuthJs && $hasAssetWiring,
    'JS-ASSET-1',
    'account-auth.js handles password toggle & tabs, and AssetManager enqueues it with WC style deps'
);

// 3b. Equal-height grid stack (zero layout shift between Login and Register tabs)
$hasEqualHeightMarkup = str_contains($loginTpl, 'ese-auth-panels')
    && str_contains($loginTpl, 'is-inactive')
    && str_contains($loginTpl, 'aria-hidden=')
    && str_contains($loginTpl, 'inert')
    && !preg_match('/id="ese-auth-register-panel"[^>]*\bhidden\b/', $loginTpl);

$hasEqualHeightCss = str_contains($wcCss, 'grid-area: 1 / 1')
    && str_contains($wcCss, '.ese-auth-panel.is-inactive')
    && str_contains($wcCss, 'visibility: hidden')
    && str_contains($wcCss, 'margin-top: auto');

$hasEqualHeightJs = str_contains($authJs, 'is-inactive')
    && str_contains($authJs, 'aria-hidden')
    && str_contains($authJs, 'inert');

$check(
    $hasEqualHeightMarkup && $hasEqualHeightCss && $hasEqualHeightJs,
    'HEIGHT-1',
    'Login and Register panels use CSS Grid Stack (grid-area: 1 / 1, is-inactive, inert) for 0px height shift'
);

// 4. Live WordPress guest rendering check
if (ES_TESTS_WP_LIVE) {
    wp_set_current_user(0);
    ob_start();
    echo do_shortcode('[woocommerce_my_account]');
    $guestHtml = (string) ob_get_clean();

    $hasLiveClasses = str_contains($guestHtml, 'ese-auth-page')
        && str_contains($guestHtml, 'ese-auth-card')
        && (str_contains($guestHtml, 'ese-auth-tabs') || str_contains($guestHtml, 'ese-auth-single-header'))
        && str_contains($guestHtml, 'ese-auth-input-wrap')
        && str_contains($guestHtml, 'ese-auth-submit')
        && !str_contains($guestHtml, 'function esSwitchAuthTab');

    $check(
        $hasLiveClasses,
        'LIVE-1',
        'Live guest [woocommerce_my_account] renders redesigned .ese-auth-* UI without inline tab script'
    );
} else {
    echo "[SKIP_DB_OFFLINE] Live guest rendering gate (LIVE-1) skipped while MySQL is offline.\n";
}

echo "\n=================================================================\n";
printf("  TOTAL: %d PASSED / %d FAILED\n", $pass, $fail);
echo "=================================================================\n\n";

if ($fail > 0) {
    exit(1);
}
