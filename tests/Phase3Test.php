<?php
/**
 * Automated Verification Gate: Phase 3 (Internal Pages Parity & Refactor)
 * Tests BUG-INT-11, BUG-INT-12, BUG-INT-13, BUG-INT-14, BUG-INT-23, BUG-INT-24, BUG-INT-25, BUG-INT-26, BUG-INT-27, BUG-UI-28.
 */

$rootDir = dirname(__DIR__);
$passCount = 0;
$failCount = 0;

function assertCondition(bool $cond, string $desc): void {
    global $passCount, $failCount;
    if ($cond) {
        echo "[PASS] " . $desc . PHP_EOL;
        $passCount++;
    } else {
        echo "[FAIL] " . $desc . PHP_EOL;
        $failCount++;
    }
}

echo "=== Running Phase 3 Verification Suite ===" . PHP_EOL . PHP_EOL;

// --- 1. Single Product Verification (BUG-INT-11 & BUG-INT-26) ---
$spFile = $rootDir . '/woocommerce/single-product.php';
$summaryFile = $rootDir . '/template-parts/product/summary.php';
$spContent = file_get_contents($spFile);
$summaryContent = file_get_contents($summaryFile);

assertCondition(
    str_contains($spContent, "do_action('woocommerce_before_main_content')") &&
    str_contains($spContent, "do_action('woocommerce_before_single_product')") &&
    str_contains($spContent, "do_action('woocommerce_before_single_product_summary')") &&
    str_contains($spContent, "do_action('woocommerce_after_single_product_summary')") &&
    str_contains($spContent, "do_action('woocommerce_after_single_product')") &&
    str_contains($spContent, "do_action('woocommerce_after_main_content')"),
    "BUG-INT-11: All standard WooCommerce lifecycle hooks are present in single-product.php"
);

assertCondition(
    str_contains($spContent, "sp_related_title"),
    "BUG-INT-11: Related products title is bound to sp_related_title option"
);

assertCondition(
    str_contains($summaryContent, "do_action('woocommerce_single_product_summary')"),
    "BUG-INT-11: woocommerce_single_product_summary action is fired in summary.php"
);

assertCondition(
    str_contains($summaryContent, "woocommerce_variable_add_to_cart") &&
    str_contains($summaryContent, "is_type('variable')"),
    "BUG-INT-11: Variable products add-to-cart form is properly supported in summary.php"
);

assertCondition(
    str_contains($summaryContent, "spd_features") &&
    (str_contains($summaryContent, "spd_btn") || str_contains($summaryContent, "es_buy_button_text(")),
    "BUG-INT-11: Key features and purchase button in summary.php are bound to spd_features and spd_btn"
);

assertCondition(
    !str_contains($spContent, '<script') && !str_contains($spContent, '</script>'),
    "BUG-INT-26: Inline tab script completely removed from single-product.php"
);

assertCondition(
    file_exists($rootDir . '/assets/js/single-product.js'),
    "BUG-INT-26: Modular assets/js/single-product.js exists"
);

// --- 2. Single Project Verification (BUG-INT-12, BUG-INT-13, BUG-UI-28) ---
$prjFile = $rootDir . '/single-projects.php';
$prjContent = file_get_contents($prjFile);

assertCondition(
    str_contains($prjContent, 'id="ese-lightbox"') &&
    str_contains($prjContent, 'ese-lightbox-close') &&
    str_contains($prjContent, 'ese-lightbox-prev') &&
    str_contains($prjContent, 'ese-lightbox-next') &&
    str_contains($prjContent, 'ese-lightbox-counter'),
    "BUG-INT-12: Lightbox modal markup and elements are present in single-projects.php"
);

// The lightbox keyboard handler now lives in the enqueued script.
$prjJs = (string) file_get_contents($rootDir . '/assets/js/single-project.js');

assertCondition(
    str_contains($prjJs, "e.key === 'Escape'") &&
    str_contains($prjJs, 'ArrowRight') &&
    str_contains($prjJs, 'ArrowLeft'),
    "BUG-INT-12: Keyboard navigation (Escape, Arrow keys) supported by the project lightbox script"
);

assertCondition(
    str_contains($prjContent, 'spr_video_on') &&
    str_contains($prjContent, 'spr_video_title') &&
    str_contains($prjContent, 'aspect-video') &&
    str_contains($prjContent, 'aparat.com'),
    "BUG-INT-13: Project video section container with Aparat and MP4 support is implemented"
);

assertCondition(
    str_contains($prjContent, 'spr_specs') &&
    str_contains($prjContent, 'spr_btn') &&
    str_contains($prjContent, 'used_products_title') &&
    str_contains($prjContent, 'es_clean_phone'),
    "BUG-UI-28: Specs table, inquiry CTA button, and used products heading are dynamically bound"
);

// --- 3. Archive Projects Verification (BUG-INT-23 & BUG-INT-24) ---
$arcFile = $rootDir . '/archive-projects.php';
$arcContent = file_get_contents($arcFile);

assertCondition(
    str_contains($arcContent, 'arc_prj_cols') &&
    str_contains($arcContent, 'lg:grid-cols-2') &&
    str_contains($arcContent, 'lg:grid-cols-4') &&
    str_contains($arcContent, 'lg:grid-cols-3'),
    "BUG-INT-23: Dynamic grid columns (2, 3, 4) support implemented in archive-projects.php"
);

assertCondition(
    str_contains($arcContent, 'arc_prj_image') &&
    str_contains($arcContent, 'background-image'),
    "BUG-INT-23: Header background image support implemented in archive-projects.php"
);

assertCondition(
    str_contains($arcContent, 'arc_prj_cta') &&
    str_contains($arcContent, "get_template_part('template-parts/home/section-contact-cta')"),
    "BUG-INT-24: Bottom contact CTA section implemented in archive-projects.php"
);

// --- 4. My Account Verification (BUG-INT-14 & BUG-INT-27) ---
$loginFile = $rootDir . '/woocommerce/myaccount/form-login.php';
$navFile = $rootDir . '/woocommerce/myaccount/navigation.php';
$accFile = $rootDir . '/woocommerce/myaccount/my-account.php';

assertCondition(
    file_exists($loginFile),
    "BUG-INT-14: woocommerce/myaccount/form-login.php exists"
);

$loginContent = file_exists($loginFile) ? file_get_contents($loginFile) : '';
assertCondition(
    str_contains($loginContent, 'tab-btn-login') &&
    str_contains($loginContent, 'tab-btn-register') &&
    str_contains($loginContent, 'ese-auth-login') &&
    str_contains($loginContent, 'ese-auth-register') &&
    str_contains($loginContent, 'woocommerce-login-nonce') &&
    str_contains($loginContent, 'woocommerce-register-nonce'),
    "BUG-INT-14: Dual-tab login and register form with nonces implemented in form-login.php"
);

assertCondition(
    file_exists($navFile),
    "BUG-INT-27: woocommerce/myaccount/navigation.php exists"
);

$navContent = file_exists($navFile) ? file_get_contents($navFile) : '';
assertCondition(
    str_contains($navContent, 'wc_get_account_menu_items') &&
    str_contains($navContent, 'woocommerce-MyAccount-navigation') &&
    str_contains($navContent, '<svg'),
    "BUG-INT-27: Styled navigation cards with SVG icons implemented in navigation.php"
);

$accContent = file_get_contents($accFile);
assertCondition(
    str_contains($accContent, 'myaccount_support_phone') &&
    str_contains($accContent, 'es_clean_phone'),
    "BUG-INT-27: Dynamic and sanitized support phone number implemented in my-account.php"
);

assertCondition(
    file_exists($rootDir . '/assets/css/woocommerce-custom.css'),
    "BUG-INT-27: Custom WooCommerce styles for orders tables and status badges exists"
);

// --- 5. Asset Manager Enqueuing Verification ---
$assetFile = $rootDir . '/inc/Core/AssetManager.php';
$assetContent = file_get_contents($assetFile);

assertCondition(
    str_contains($assetContent, 'erfansanat-single-product') &&
    str_contains($assetContent, 'erfansanat-woocommerce-custom'),
    "AssetManager: Enqueues both single-product JS and woocommerce-custom CSS"
);

echo PHP_EOL . "=== Phase 3 Verification Results ===" . PHP_EOL;
echo "Passed: $passCount" . PHP_EOL;
echo "Failed: $failCount" . PHP_EOL;

if ($failCount > 0) {
    exit(1);
}
exit(0);
