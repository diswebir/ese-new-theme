<?php
/**
 * Test for Task 6: Global Bindings (Header, Footer, WooCommerce, Dedicated Pages, SEO Scripts)
 */

$themeDir = dirname(__DIR__, 2);
echo "[TEST START] Running tests for Admin Dashboard Task 6 in {$themeDir}...\n";
$passed = true;
$errors = [];

// Stubs for standalone test execution
if (!function_exists('__')) {
    function __($text, $domain = 'default') { return $text; }
}
if (!function_exists('esc_html')) {
    function esc_html($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
}
if (!function_exists('esc_attr')) {
    function esc_attr($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
}
if (!function_exists('wp_kses_post')) {
    function wp_kses_post($s) { return (string)$s; }
}
if (!function_exists('wp_strip_all_tags')) {
    function wp_strip_all_tags($s) { return strip_tags((string)$s); }
}
if (!defined('ABSPATH')) {
    define('ABSPATH', $themeDir . '/');
}
if (!defined('ERFAN_SANAT_DIR')) {
    define('ERFAN_SANAT_DIR', $themeDir);
}

require_once $themeDir . '/inc/Helpers.php';
require_once $themeDir . '/inc/Admin/OptionsSchema.php';
require_once $themeDir . '/inc/Admin/ThemeOptions.php';

use ErfanSanat\Theme\Admin\ThemeOptions;

// Check 1: Header bindings
echo "- Checking condition 1 (Header site-header.php dynamic bindings)... ";
$headerFile = $themeDir . '/template-parts/header/site-header.php';
if (file_exists($headerFile)) {
    $headerContent = file_get_contents($headerFile);
    $hasTopbar = str_contains($headerContent, 'topbar_text');
    $hasSearch = str_contains($headerContent, 'search_placeholder');

    if ($hasTopbar && $hasSearch) {
        echo "OK\n";
    } else {
        $passed = false;
        $errors[] = "site-header.php missing topbar_text or search_placeholder dynamic binding.";
        echo "FAIL\n";
    }
} else {
    $passed = false;
    $errors[] = "site-header.php missing.";
    echo "FAIL\n";
}

// Check 2: Footer bindings
echo "- Checking condition 2 (Footer site-footer.php dynamic bindings)... ";
$footerFile = $themeDir . '/template-parts/footer/site-footer.php';
if (file_exists($footerFile)) {
    $footerContent = file_get_contents($footerFile);
    $hasAbout = str_contains($footerContent, 'footer_about');
    $hasCopy  = str_contains($footerContent, 'footer_copyright');
    $hasHours = str_contains($footerContent, 'working_hours');

    if ($hasAbout && $hasCopy && $hasHours) {
        echo "OK\n";
    } else {
        $passed = false;
        $errors[] = "site-footer.php missing footer_about, footer_copyright, or working_hours.";
        echo "FAIL\n";
    }
} else {
    $passed = false;
    $errors[] = "site-footer.php missing.";
    echo "FAIL\n";
}

// Check 3: WooCommerce bindings
echo "- Checking condition 3 (WooCommerce archive & single bindings)... ";
$wcArchive = $themeDir . '/woocommerce/archive-product.php';
$wcSingle  = $themeDir . '/woocommerce/single-product.php';
$wcSummary = $themeDir . '/template-parts/product/summary.php';

if (file_exists($wcArchive) && file_exists($wcSingle) && file_exists($wcSummary)) {
    $archContent = file_get_contents($wcArchive);
    $singContent = file_get_contents($wcSingle);
    $summContent = file_get_contents($wcSummary);

    $hasShopTitle = str_contains($archContent, 'shop_archive_title');
    $hasSpecsTab  = str_contains($singContent, 'specs_tab_title');
    $hasBuyBtn    = str_contains($summContent, 'btn_buy_text');
    $hasInqBtn    = str_contains($summContent, 'btn_inquiry_text');
    $hasCatalog   = str_contains($summContent, 'pdf_catalog_text');

    if ($hasShopTitle && $hasSpecsTab && $hasBuyBtn && $hasInqBtn && $hasCatalog) {
        echo "OK\n";
    } else {
        $passed = false;
        $errors[] = "WooCommerce templates missing one or more dynamic bindings.";
        echo "FAIL\n";
    }
} else {
    $passed = false;
    $errors[] = "One or more WooCommerce templates missing.";
    echo "FAIL\n";
}

// Check 4: Dedicated Page templates
echo "- Checking condition 4 (Dedicated page templates dynamic bindings)... ";
$pageAbout   = $themeDir . '/page-templates/page-about.php';
$pageContact = $themeDir . '/page-templates/page-contact.php';
$pageRecruit = $themeDir . '/page-templates/page-recruitment.php';
$pageWarranty= $themeDir . '/page-templates/page-warranty.php';
$pageArya    = $themeDir . '/page-templates/page-landing-arya.php';

$allPagesExist = file_exists($pageAbout) && file_exists($pageContact) && file_exists($pageRecruit) && file_exists($pageWarranty) && file_exists($pageArya);
if ($allPagesExist) {
    $cAbout   = file_get_contents($pageAbout);
    $cContact = file_get_contents($pageContact);
    $cRecruit = file_get_contents($pageRecruit);
    $cWarranty= file_get_contents($pageWarranty);
    $cArya    = file_get_contents($pageArya);

    $hasAboutHero   = str_contains($cAbout, 'about_hero_title');
    $hasContactHero = str_contains($cContact, 'contact_hero_title');
    $hasRecruitHero = str_contains($cRecruit, 'recruitment_hero_title');
    $hasWarrantyHero= str_contains($cWarranty, 'warranty_hero_title');
    $hasAryaHero    = str_contains($cArya, 'arya_kicker') && str_contains($cArya, 'arya_title');

    if ($hasAboutHero && $hasContactHero && $hasRecruitHero && $hasWarrantyHero && $hasAryaHero) {
        echo "OK\n";
    } else {
        $passed = false;
        $errors[] = "One or more dedicated page templates missing dynamic option bindings.";
        echo "FAIL\n";
    }
} else {
    $passed = false;
    $errors[] = "One or more dedicated page templates missing.";
    echo "FAIL\n";
}

// Check 5: Custom CSS and Scripts hooks
echo "- Checking condition 5 (ThemeOptions custom CSS & scripts methods)... ";
$controller = new ThemeOptions();
if (method_exists($controller, 'outputHeadScriptsAndCss') && method_exists($controller, 'outputFooterScripts')) {
    echo "OK\n";
} else {
    $passed = false;
    $errors[] = "ThemeOptions does not implement outputHeadScriptsAndCss() or outputFooterScripts().";
    echo "FAIL\n";
}

if ($passed) {
    echo "\n[TEST PASSED] Task 6 satisfied 100%!\n";
    exit(0);
} else {
    echo "\n[TEST FAILED] Errors occurred:\n";
    foreach ($errors as $e) echo "  - {$e}\n";
    exit(1);
}
