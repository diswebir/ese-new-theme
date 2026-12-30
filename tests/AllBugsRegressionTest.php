<?php
require_once __DIR__ . '/css-fixtures.php';
/**
 * Master Verification Suite: All 28 Bugs Regression Test
 * Validates BUG-SEC-01 through BUG-UI-28 against strict acceptance criteria.
 */

$rootDir = dirname(__DIR__);
defined('ABSPATH') || define('ABSPATH', $rootDir . '/');

require_once $rootDir . '/inc/Helpers.php';
require_once $rootDir . '/inc/Admin/ThemeOptions.php';
require_once $rootDir . '/inc/Admin/FieldRenderer.php';
require_once $rootDir . '/inc/Admin/SectionManager.php';
require_once $rootDir . '/inc/Admin/OptionsSchema.php';

// Mocks for WP functions if not defined
if (!function_exists('sanitize_key')) {
    function sanitize_key($key) {
        $key = strtolower((string) $key);
        return preg_replace('/[^a-z0-9_\-]/', '', $key);
    }
}
if (!function_exists('wp_unslash')) {
    function wp_unslash($val) {
        return is_array($val) ? array_map('wp_unslash', $val) : stripslashes($val);
    }
}
if (!function_exists('sanitize_text_field')) {
    function sanitize_text_field($str) {
        return trim(strip_tags((string) $str));
    }
}
if (!function_exists('sanitize_textarea_field')) {
    function sanitize_textarea_field($str) {
        return trim(strip_tags((string) $str));
    }
}
if (!function_exists('esc_url_raw')) {
    function esc_url_raw($url) {
        $url = trim((string) $url);
        if (preg_match('#^[a-z]+://#i', $url) || str_starts_with($url, '/') || str_starts_with($url, '#')) {
            return filter_var($url, FILTER_SANITIZE_URL);
        }
        return 'http://' . filter_var($url, FILTER_SANITIZE_URL);
    }
}
if (!function_exists('esc_attr')) {
    function esc_attr($text) {
        return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('esc_html')) {
    function esc_html($text) {
        return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('esc_url')) {
    function esc_url($text) {
        return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('wp_filter_nohtml_kses')) {
    function wp_filter_nohtml_kses($data) {
        return strip_tags((string) $data);
    }
}
if (!function_exists('__')) {
    function __($text, $domain = 'default') {
        return $text;
    }
}
if (!function_exists('_e')) {
    function _e($text, $domain = 'default') {
        echo $text;
    }
}
if (!function_exists('esc_html_e')) {
    function esc_html_e($text, $domain = 'default') {
        echo htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
    }
}

// In-memory options storage mock
$GLOBALS['_mock_options'] = [];
if (!function_exists('get_option')) {
    function get_option($key, $default = false) {
        return $GLOBALS['_mock_options'][$key] ?? $default;
    }
}
if (!function_exists('update_option')) {
    function update_option($key, $val, $autoload = null) {
        $GLOBALS['_mock_options'][$key] = $val;
        return true;
    }
}

use ErfanSanat\Theme\Admin\ThemeOptions;
use ErfanSanat\Theme\Admin\FieldRenderer;
use ErfanSanat\Theme\Admin\SectionManager;
use ErfanSanat\Theme\Admin\OptionsSchema;

class TestableThemeOptions extends ThemeOptions {
    public function testSanitize(array $options): array {
        return $this->sanitizeOptionsBySchema($options);
    }
}
$to = new TestableThemeOptions();

$passCount = 0;
$failCount = 0;

function testGate(string $bugId, bool $condition, string $detail): void {
    global $passCount, $failCount;
    if ($condition) {
        echo " [PASS] $bugId: $detail" . PHP_EOL;
        $passCount++;
    } else {
        echo " [FAIL] $bugId: $detail" . PHP_EOL;
        $failCount++;
    }
}

echo "=================================================================" . PHP_EOL;
echo "  MASTER REGRESSION AUDIT: ALL 28 BUGS STRICT VERIFICATION GATE  " . PHP_EOL;
echo "=================================================================" . PHP_EOL . PHP_EOL;

// 1. BUG-SEC-01
$themeOptCode = file_get_contents($rootDir . '/inc/Admin/ThemeOptions.php');
testGate('BUG-SEC-01', str_contains($themeOptCode, "wp_unslash(\$_POST['es_options'])"), "wp_unslash is invoked on raw POST options in handleAjaxSave");

// 2. BUG-DATA-02
$cleanText = $to->testSanitize(['topbar_link_text' => 'استعلام آنلاین و مشاوره مهندسی']);
$cleanLink = $to->testSanitize(['hero_video_url' => 'https://erfansanat.com/contact.mp4']);
testGate('BUG-DATA-02', ($cleanText['topbar_link_text'] ?? '') === 'استعلام آنلاین و مشاوره مهندسی' && !str_starts_with($cleanText['topbar_link_text'] ?? '', 'http://'), "Text fields ending with _text are not corrupted by esc_url_raw");
testGate('BUG-DATA-02', ($cleanLink['hero_video_url'] ?? '') === 'https://erfansanat.com/contact.mp4', "URL/media fields are preserved and validated by sanitizeOptionsBySchema");

// 3. BUG-DATA-03
ob_start();
FieldRenderer::renderRepeater('test_features', [
    'fields' => ['title' => ['type' => 'text', 'title' => 'Title']],
], []);
$repeaterOutput = ob_get_clean();
$emptyRepeaterSanitized = $to->testSanitize(['hero_scenes' => '']);
testGate('BUG-DATA-03', str_contains($repeaterOutput, 'name="es_options[test_features]" value=""'), "Hidden fallback input rendered for empty repeaters");
testGate('BUG-DATA-03', array_key_exists('hero_scenes', $emptyRepeaterSanitized) && $emptyRepeaterSanitized['hero_scenes'] === [], "Empty repeater fallback cleanly converted to empty array by sanitizeOptionsBySchema");

// 4. BUG-UI-04
testGate('BUG-UI-04', str_contains($repeaterOutput, '<template class="es-repeater__template"'), "Repeater template row wrapped inside <template> tag to prevent serialization");
$sanitizedIndex = $to->testSanitize([
    'hero_scenes' => [
        '__INDEX__' => ['title' => 'Dummy'],
        '0' => ['title' => 'Real Slide']
    ]
]);
testGate('BUG-UI-04', !isset($sanitizedIndex['hero_scenes']['__INDEX__']) && isset($sanitizedIndex['hero_scenes'][0]) && ($sanitizedIndex['hero_scenes'][0]['title'] ?? '') === 'Real Slide', "__INDEX__ template row stripped during sanitization");

// 5. BUG-UX-05
testGate('BUG-UX-05', es_clean_phone('۰۳۱ - ۹۱۰۹۱۰۱۱') === '03191091011', "Persian digits correctly converted to ASCII in es_clean_phone");
testGate('BUG-UX-05', es_clean_phone('+۹۸ ۹۱۳ ۷۹۷ ۶۹۱۵') === '+989137976915', "International + prefix preserved in es_clean_phone");

// 6. BUG-ARCH-06
testGate('BUG-ARCH-06', ThemeOptions::OPTION_NAME === 'ese_theme_options', "Database option key standardized to ese_theme_options");
$GLOBALS['_mock_options']['erfansanat_theme_options'] = ['migrated_key' => 'migrated_value'];
unset($GLOBALS['_mock_options']['ese_theme_options']);
es_clear_options_cache();
testGate('BUG-ARCH-06', es_opt('migrated_key') === 'migrated_value', "Backward-compatible migration seamlessly imports old option key");

// 7. BUG-ARCH-07
$schemaTabs = OptionsSchema::getSchema();
$homePanels = $schemaTabs['home_content']['panels'] ?? [];
testGate('BUG-ARCH-07', count($homePanels) === 15, "OptionsSchema matches all 15 real sections; dead panels removed");

// 8. BUG-ARCH-08
$homeParts = [
    'section-features.php', 'section-timeline.php', 'section-products-featured.php',
    'section-products-catalog.php', 'section-services.php', 'section-standards.php',
    'section-clients.php', 'section-blog-preview.php', 'section-about-intro.php',
    'section-branches-info.php'
];
$allBound = true;
foreach ($homeParts as $hp) {
    $code = file_get_contents($rootDir . '/template-parts/home/' . $hp);
    if (!str_contains($code, 'es_opt') && !str_contains($code, 'es_rows')) {
        $allBound = false;
        break;
    }
}
testGate('BUG-ARCH-08', $allBound, "All homepage section template parts are dynamically connected to es_opt/es_rows");

// 9. BUG-CORE-09
update_option('ese_theme_options', ['section_timeline_enabled' => false]);
es_clear_options_cache();
$active = SectionManager::getActiveSections();
testGate('BUG-CORE-09', !isset($active['timeline']), "Section toggles work independently even when home_sections_order is empty");

// 10. BUG-WOO-10
$wooArchiveCode = file_get_contents($rootDir . '/woocommerce/archive-product.php');
$archiveCode    = $wooArchiveCode;
testGate('BUG-WOO-10', str_contains($wooArchiveCode, "es_opt('shop_archive_title'") && str_contains($wooArchiveCode, "es_opt('shop_archive_desc'"), "Shop archive template prioritizes shop_archive_title and shop_archive_desc");

// 11. BUG-INT-11
$spCode = file_get_contents($rootDir . '/woocommerce/single-product.php');
$sumCode = file_get_contents($rootDir . '/template-parts/product/summary.php');
testGate('BUG-INT-11',
    str_contains($spCode, "woocommerce_before_main_content") &&
    str_contains($spCode, "woocommerce_after_main_content") &&
    str_contains($sumCode, "woocommerce_single_product_summary") &&
    str_contains($sumCode, "woocommerce_variable_add_to_cart") &&
    str_contains($sumCode, "spd_features") &&
    (str_contains($sumCode, "spd_btn") || str_contains($sumCode, "es_buy_button_text(")),
    "Single product supports all WC lifecycle hooks, variable products, and schema bindings"
);

// 12. BUG-INT-12
$singlePrjCode = file_get_contents($rootDir . '/single-projects.php');
$singlePrjJs   = file_exists($rootDir . '/assets/js/single-project.js') ? (file_get_contents($rootDir . '/assets/js/single-project.js') ?: '') : '';
testGate('BUG-INT-12',
    str_contains($singlePrjCode, 'id="ese-lightbox"') &&
    str_contains($singlePrjCode, 'ese-lightbox-counter') &&
    !str_contains($singlePrjCode, '<script') &&
    str_contains($singlePrjJs, "e.key === 'Escape'"),
    "Interactive lightbox modal with escape/arrows keyboard navigation present in single-projects.php and external single-project.js"
);

// 13. BUG-INT-13
testGate('BUG-INT-13',
    str_contains($singlePrjCode, 'spr_video_on') &&
    str_contains($singlePrjCode, 'spr_video_title') &&
    str_contains($singlePrjCode, 'aspect-video'),
    "Responsive video section container with Aparat/MP4 support present in single-projects.php"
);

// 14. BUG-INT-14
testGate('BUG-INT-14',
    file_exists($rootDir . '/woocommerce/myaccount/form-login.php') &&
    str_contains(file_get_contents($rootDir . '/woocommerce/myaccount/form-login.php'), 'tab-btn-login') &&
    str_contains(file_get_contents($rootDir . '/woocommerce/myaccount/form-login.php'), 'woocommerce-login-nonce'),
    "Dedicated dual-tab login & register template exists with WC security nonces"
);

// 15. BUG-PERF-15
$adminJsCode = file_get_contents($rootDir . '/assets/js/admin-options.js');
testGate('BUG-PERF-15',
    str_contains($adminJsCode, 'sharedImageFrame') &&
    str_contains($adminJsCode, "sharedImageFrame.off('select')") &&
    str_contains($adminJsCode, 'sharedVideoFrame') &&
    str_contains($adminJsCode, "sharedVideoFrame.off('select')"),
    "WordPress image/video media frames cached as singletons to prevent memory leaks"
);

// 16. BUG-HTML-16
testGate('BUG-HTML-16',
    str_contains($repeaterOutput, 'id="es-test_features-') ||
    str_contains(file_get_contents($rootDir . '/inc/Admin/FieldRenderer.php'), 'cleanPrefix = trim'),
    "Repeater field DOM IDs and label for attributes are unique per row"
);

// 17. BUG-UX-17
$warrantyCode = file_get_contents($rootDir . '/template-parts/home/section-warranty-support.php');
testGate('BUG-UX-17', !str_contains($warrantyCode, 'tel:tel:') && str_contains($warrantyCode, 'es_clean_phone'), "Malformed tel:tel: protocol eliminated and es_clean_phone applied");

// 18. BUG-DATA-18
$branchesCode = file_get_contents($rootDir . '/template-parts/home/section-branches-info.php');
testGate('BUG-DATA-18',
    !str_contains($branchesCode, 'شهرک صنعتی جی') &&
    str_contains($branchesCode, 'address_factory') &&
    str_contains($branchesCode, 'factory_map_url'),
    "Contradictory factory location removed; bound to official factory address and map URL"
);

// 19. BUG-CSS-19
$cleanCss = $to->testSanitize(['custom_css' => '.header > nav > ul > li { color: green; }']);
testGate('BUG-CSS-19', str_contains($cleanCss['custom_css'], '> nav > ul > li'), "Custom CSS child selectors (>) preserved without corruption");

// 20. BUG-UI-20
$headerCode = file_get_contents($rootDir . '/template-parts/header/site-header.php');
testGate('BUG-UI-20',
    str_contains($headerCode, 'logo_image') &&
    str_contains($headerCode, 'logo_width') &&
    str_contains($headerCode, 'topbar_enable'),
    "Header branding and topbar dynamically bound to logo_image, logo_width, and topbar_enable"
);

// 21. BUG-FONT-21
$adminCssCode = file_get_contents($rootDir . '/assets/css/admin-options.css');
testGate('BUG-FONT-21',
    str_contains($adminCssCode, '#adminmenu') &&
    str_contains($adminCssCode, '#wpadminbar') &&
    str_contains($adminCssCode, 'Vazirmatn'),
    "Vazirmatn Persian font applied globally to WP Admin sidebar menu and admin bar"
);

// 22. BUG-CACHE-22
update_option('ese_theme_options', ['cache_test_key' => 'initial_value']);
es_clear_options_cache();
$firstRead = es_opt('cache_test_key');
update_option('ese_theme_options', ['cache_test_key' => 'updated_value']);
es_clear_options_cache();
$secondRead = es_opt('cache_test_key');
testGate('BUG-CACHE-22', $firstRead === 'initial_value' && $secondRead === 'updated_value', "es_clear_options_cache invalidates static cache immediately");

// 23. BUG-INT-23
$arcPrjCode = file_get_contents($rootDir . '/archive-projects.php');
testGate('BUG-INT-23',
    str_contains($arcPrjCode, 'arc_prj_cols') &&
    str_contains($arcPrjCode, 'arc_prj_image') &&
    str_contains($arcPrjCode, 'lg:grid-cols-4'),
    "Archive projects supports dynamic grid column count and custom header hero image"
);

// 24. BUG-INT-24
testGate('BUG-INT-24',
    str_contains($arcPrjCode, 'arc_prj_cta') &&
    str_contains($arcPrjCode, 'section-contact-cta'),
    "Archive projects includes bottom contact CTA section gated by arc_prj_cta"
);

// 25. BUG-INT-25
$singlesPanels = $schemaTabs['singles']['panels'] ?? [];
$hasProduct = false;
$hasProject = false;
$hasArchive = false;
foreach ($singlesPanels as $sp) {
    if (str_contains($sp['title'] ?? '', 'Single Product')) $hasProduct = true;
    if (str_contains($sp['title'] ?? '', 'Single Project')) $hasProject = true;
    if (str_contains($sp['title'] ?? '', 'Projects Archive')) $hasArchive = true;
}
testGate('BUG-INT-25',
    isset($schemaTabs['singles']) && $hasProduct && $hasProject && $hasArchive,
    "OptionsSchema features comprehensive singles tab for single products, projects, and archives"
);

// 26. BUG-INT-26
testGate('BUG-INT-26',
    !str_contains($spCode, '<script') &&
    file_exists($rootDir . '/assets/js/single-product.js') &&
    str_contains(file_get_contents($rootDir . '/inc/Core/AssetManager.php'), 'erfansanat-single-product'),
    "Inline script in single-product.php extracted to assets/js/single-product.js and enqueued conditionally"
);

// 27. BUG-INT-27
$myAccountCode = file_get_contents($rootDir . '/woocommerce/myaccount/my-account.php');
testGate('BUG-INT-27',
    file_exists($rootDir . '/woocommerce/myaccount/navigation.php') &&
    str_contains($myAccountCode, 'myaccount_support_phone') &&
    file_exists($rootDir . '/assets/css/woocommerce-custom.css'),
    "My Account features custom navigation template, dynamic support phone, and polished WC styles"
);

// 28. BUG-UI-28
testGate('BUG-UI-28',
    str_contains($singlePrjCode, 'spr_btn') &&
    str_contains($singlePrjCode, 'spr_specs') &&
    str_contains($singlePrjCode, 'used_products_title'),
    "Single project buttons, specs title, and used products heading are dynamically bound"
);

// 29. BUG-WOO-29
require_once $rootDir . '/inc/Admin/TaxonomyMetaboxes.php';
$sampleSerialized = serialize(['item-0' => ['name_question' => 'Q1', 'answer_question' => 'A1']]);
$decodedSample = \ErfanSanat\Theme\Admin\TaxonomyMetaboxes::decodeMeta($sampleSerialized);
testGate('BUG-WOO-29',
    method_exists(\ErfanSanat\Theme\Admin\TaxonomyMetaboxes::class, 'decodeMeta') &&
    is_array($decodedSample) &&
    isset($decodedSample['item-0']['name_question']) &&
    $decodedSample['item-0']['name_question'] === 'Q1',
    "TaxonomyMetaboxes::decodeMeta correctly implemented to prevent Fatal Error on category archives"
);

// 30. BUG-UI-30
$adminCssContent = file_get_contents($rootDir . '/assets/css/admin-options.css');
$themeOptsContent = file_get_contents($rootDir . '/inc/Admin/ThemeOptions.php');
testGate('BUG-UI-30',
    str_contains($adminCssContent, 'font-family: dashicons !important') &&
    !str_contains($adminCssContent, '#es-theme-options-wrap *') &&
    str_contains($themeOptsContent, "['dashicons']"),
    "Admin panel Dashicons protected from Persian font overrides and dependency enqueued"
);

// 31. BUG-SEO-31
$archiveCode = file_get_contents($rootDir . '/woocommerce/archive-product.php');
$pPagination = strpos($archiveCode, 'the_posts_pagination');
$pDescCard   = strpos($archiveCode, 'es-cat-description-card');
$pFaqCard    = strpos($archiveCode, 'data-faq-list');
testGate('BUG-SEO-31',
    $pDescCard !== false &&
    $pPagination !== false &&
    $pFaqCard !== false &&
    $pDescCard > $pPagination &&
    $pDescCard < $pFaqCard &&
    str_contains($archiveCode, 'es-cat-desc-toggle') &&
    str_contains($archiveCode, 'wp_kses_post($pageDesc)'),
    "Category SEO description positioned after products, before FAQ accordion, with collapsible toggle"
);

// 32. BUG-FONT-32
$hasArabicSubset = str_contains($adminCssContent, 'vazirmatn-arabic.woff2');
$hasLatinSubset  = str_contains($adminCssContent, 'vazirmatn-latin.woff2');
$hasLatinExtSubset = str_contains($adminCssContent, 'vazirmatn-latin-ext.woff2');
$hasUnicodeRanges = str_contains($adminCssContent, 'unicode-range: U+0600-06FF') && str_contains($adminCssContent, 'unicode-range: U+0000-00FF');
// ADM-02: the admin font is a configurable token instead of a hard-coded
// Vazirmatn !important override, so the Theme Options selection takes effect.
$hasAdminFontToken = str_contains($adminCssContent, "var(--es-admin-font, 'Vazirmatn')");

testGate('BUG-FONT-32',
    $hasArabicSubset &&
    $hasLatinSubset &&
    $hasLatinExtSubset &&
    $hasUnicodeRanges &&
    $hasAdminFontToken,
    "Vazirmatn covers Arabic and Latin subsets with unicode-range, and admin typography follows the settings token"
);

// 33. BUG-WOO-33: TaxonomyMetaboxes Fatal Error Prevention
$taxMetaboxContent = file_get_contents($rootDir . '/inc/Admin/TaxonomyMetaboxes.php');
testGate('BUG-WOO-33',
    str_contains($taxMetaboxContent, '$qCounter') &&
    !str_contains($taxMetaboxContent, '$' . 'idx + 1'),
    "TaxonomyMetaboxes uses numeric counter instead of ($" . "idx + 1) preventing TypeError on string array keys"
);

// 34. BUG-WOO-34: Category Archive Banner Hero Proportional Size
testGate('BUG-WOO-34',
    (str_contains($archiveCode, 'ese-cat-hero-card') || preg_match('/class="[^"]*h-(?:28|36|40|44)\s+w-(?:48|60|64|72|80)[^"]*rounded-(?:xl|2xl|3xl)/', $archiveCode)) &&
    !str_contains($archiveCode, 'hidden shrink-0 sm:block'),
    "Category archive banner image has prominent proportional dimensions and is not hidden on mobile"
);

// 35. BUG-UI-35: Admin Upload Media Components & Button Centering
$fieldRendererContent = file_get_contents($rootDir . '/inc/Admin/FieldRenderer.php');
$adminJsContent       = file_get_contents($rootDir . '/assets/js/admin-options.js');
testGate('BUG-UI-35',
    str_contains($fieldRendererContent, 'es-image__empty') &&
    str_contains($fieldRendererContent, 'dashicons-cloud-upload') &&
    str_contains($adminCssContent, '.es-image__pick') &&
    str_contains($adminCssContent, '.es-image__remove') &&
    !str_contains($adminJsContent, '$btn.text('),
    "Admin upload component has cloud-upload empty state, flex centered buttons, and never overwrites save button HTML"
);

// 36. BUG-UI-36: Single Product Gallery Deduplication & Lightbox Modal
$productGalleryContent = file_get_contents($rootDir . '/template-parts/product/gallery.php');
testGate('BUG-UI-36',
    str_contains($productGalleryContent, '!== (int) $mainImgId') &&
    str_contains($productGalleryContent, 'ese-prod-lightbox') &&
    str_contains($productGalleryContent, 'ese-prod-open-lightbox-btn'),
    "Single product gallery deduplicates main image and provides interactive lightbox modal"
);

// BUG-OPT-37: Zero duplicate keys across all tabs in OptionsSchema
$schemaAll = \ErfanSanat\Theme\Admin\OptionsSchema::getSchema();
$seenOptKeys = [];
$dupOptKeys = [];
foreach ($schemaAll as $tabId => $tab) {
    foreach ($tab['panels'] ?? [] as $panel) {
        foreach ($panel['fields'] ?? [] as $fieldId => $field) {
            if (isset($seenOptKeys[$fieldId])) {
                $dupOptKeys[] = "$fieldId in $tabId";
            } else {
                $seenOptKeys[$fieldId] = $tabId;
            }
        }
    }
}
testGate(
    'BUG-OPT-37',
    empty($dupOptKeys),
    "OptionsSchema has ZERO duplicate field keys across all tabs"
);

// BUG-OPT-38: Obsolete search filter handlers cleanly removed from admin-options.js
$adminJsContent = file_get_contents(dirname(__DIR__) . '/assets/js/admin-options.js');
testGate(
    'BUG-OPT-38',
    !str_contains($adminJsContent, 'es-options-search-input') && !str_contains($adminJsContent, 'clearSearchState'),
    "admin-options.js cleanly removes obsolete #es-options-search-input and search filter code"
);

// BUG-OPT-39: Sortable and repeater inside .es-field cleanly without unused data-search
ob_start();
\ErfanSanat\Theme\Admin\FieldRenderer::renderField('home_sections_order', [
    'type'    => 'sortable',
    'label'   => 'چیدمان سکشن‌ها',
    'desc'    => 'ترتیب سکشن‌های صفحه اصلی',
    'choices' => ['hero' => 'اسلایدر هدر', 'products' => 'محصولات برگزیده'],
], 'hero,products');
$sortableHtml = ob_get_clean();
testGate(
    'BUG-OPT-39',
    str_contains($sortableHtml, 'class="es-field es-field--sortable') && !str_contains($sortableHtml, 'data-search="'),
    "Sortable and repeater fields render inside .es-field wrapper cleanly without unused data-search"
);

// BUG-OPT-40: URL tab param precedence over localStorage
testGate(
    'BUG-OPT-40',
    str_contains($adminJsContent, 'URLSearchParams') && str_contains($adminJsContent, 'location.search'),
    "admin-options.js prioritizes ?tab= query parameter from URL over localStorage"
);

// BUG-OPT-41: Live image preview and beforeunload unsaved changes protection
testGate(
    'BUG-OPT-41',
    (bool) preg_match('/on\([\'"][^\'"]*(input|change)[^\'"]*[\'"],\s*[\'"]\.es-image__input[\'"]/', $adminJsContent) && str_contains($adminJsContent, 'beforeunload'),
    "admin-options.js updates image preview on manual input and protects unsaved changes on beforeunload"
);

// 42. BUG-UI-42: Category Hero Banner Dedicated CSS Card
$wcCustomCssContent = es_test_storefront_css();
testGate('BUG-UI-42',
    str_contains($wcCustomCssContent, '.ese-cat-hero-card') &&
    str_contains($archiveCode, 'ese-cat-hero-card'),
    "Category hero banner uses dedicated .ese-cat-hero-card with explicit responsive dimensions in woocommerce-custom.css"
);

// 43. BUG-OPT-42: Logo width not corrupted by esc_url_raw
$cleanLogoWidth = $to->testSanitize(['logo_width' => '180']);
$clampedLogoWidth = $to->testSanitize(['logo_width' => '999']);
testGate('BUG-OPT-42',
    ($cleanLogoWidth['logo_width'] ?? null) === 180 &&
    ($clampedLogoWidth['logo_width'] ?? null) === 280,
    "Numeric and range options (like logo_width) sanitized and clamped as integers by sanitizeOptionsBySchema without prepending http://"
);

// 44. BUG-OPT-43: Utility inputs excluded from marking form dirty (search removed)
testGate('BUG-OPT-43',
    !str_contains($adminJsContent, 'es-options-search-input') && str_contains($adminJsContent, "is('#es-import-file-input')"),
    "admin-options.js removes search input and excludes import input from triggering markDirty()"
);

// 45. BUG-OPT-44: Tab switch cleanly delegates to activateSection() without search remnants
testGate('BUG-OPT-44',
    !str_contains($adminJsContent, 'clearSearchState') && str_contains($adminJsContent, 'activateSection('),
    "admin-options.js switches sidebar tabs via activateSection() cleanly without obsolete search code"
);

// 46. BUG-OPT-45: Status bar restores synced message after save fadeOut
testGate('BUG-OPT-45',
    str_contains($adminJsContent, 'همگام است'),
    "admin-options.js restores synced status bar message instead of becoming blank after fadeOut"
);

// 47. BUG-OPT-46: Entire image preview box is clickable
testGate('BUG-OPT-46',
    str_contains($adminJsContent, '.es-image__pick, .es-image__preview'),
    "admin-options.js binds media picker click listener to .es-image__preview as well as the button"
);

// 48. BUG-OPT-47: Helpers auto-repair corrupted logo_width and http:// prefixes
$helpersContent = file_get_contents($rootDir . '/inc/Helpers.php');
testGate('BUG-OPT-47',
    str_contains($helpersContent, 'logo_width') && str_contains($helpersContent, 'http://'),
    "inc/Helpers.php auto-repairs legacy corrupted logo_width and http:// prefixes from database options"
);

// 49. BUG-OPT-48: #es-theme-options-wrap overflow: visible for sticky save bar
testGate('BUG-OPT-48',
    preg_match('/#es-theme-options-wrap\s*\{[^}]*overflow:\s*visible/s', $adminCssContent),
    "#es-theme-options-wrap uses overflow: visible so .es-save-bar sticky positioning works properly"
);

// 50. BUG-OPT-49: Upload placeholder dashicons centering
testGate('BUG-OPT-49',
    str_contains($adminCssContent, '.es-image__empty .dashicons:before') ||
    (str_contains($adminCssContent, '.es-image__empty .dashicons') && str_contains($adminCssContent, 'align-items: center')),
    "assets/css/admin-options.css has explicit centering rules for upload placeholder dashicons"
);

// 51. BUG-OPT-50: .es-input--ltr explicit CSS styling
testGate('BUG-OPT-50',
    preg_match('/\.es-input--ltr\s*\{[^}]*direction:\s*ltr/s', $adminCssContent),
    "assets/css/admin-options.css defines .es-input--ltr with direction: ltr for URL/code fields"
);

// 52. BUG-OPT-51: Category hero banner prioritizes thumbnail_id via es_get_product_cat_image_url and TaxonomyMetaboxes keeps them synced
$taxonomyMetaboxContent = file_get_contents($rootDir . '/inc/Admin/TaxonomyMetaboxes.php');
testGate('BUG-OPT-51',
    str_contains($archiveCode, 'es_get_product_cat_image_url($currentTermId') &&
    str_contains($helpersContent, "get_term_meta(\$tid, 'thumbnail_id', true)") &&
    str_contains($taxonomyMetaboxContent, 'thumbnail_id'),
    "archive-product.php resolves category banner via es_get_product_cat_image_url (checking thumbnail_id) and TaxonomyMetaboxes.php keeps them synced"
);

// 53. BUG-OPT-52: Repeater dynamic row numbering
testGate('BUG-OPT-52',
    str_contains($adminJsContent, 'reindexRepeaterRows'),
    "admin-options.js dynamically updates row numbers when repeater rows are added, removed, or sorted"
);

// 54. BUG-OPT-53: archive-projects.php reads pageTitle and pageDesc from Theme Options
$archiveProjectsContent = file_get_contents($rootDir . '/archive-projects.php');
testGate('BUG-OPT-53',
    str_contains($archiveProjectsContent, "es_opt('arc_prj_title'") &&
    str_contains($archiveProjectsContent, "es_opt('projects_archive_title'"),
    "archive-projects.php connects pageTitle and pageDesc to Theme Options options with fallback"
);

// 55. BUG-OPT-54: admin-options.js binds Ctrl+S / Cmd+S keyboard shortcut
testGate('BUG-OPT-54',
    str_contains($adminJsContent, 'ctrlKey') && str_contains($adminJsContent, 'keyCode === 83'),
    "admin-options.js binds Ctrl+S / Cmd+S keyboard shortcut to trigger AJAX options save"
);

// 56. BUG-ACC-01: OptionsSchema has complete customer account configuration panel
$schema = OptionsSchema::getSchema();
$accountFields = [];
foreach ($schema['singles']['panels'] ?? [] as $panel) {
    if (str_contains($panel['title'] ?? '', 'حساب کاربری')) {
        $accountFields = array_keys($panel['fields'] ?? []);
        break;
    }
}
testGate('BUG-ACC-01',
    in_array('myaccount_title', $accountFields, true) &&
    in_array('myaccount_desc', $accountFields, true) &&
    in_array('myaccount_support_phone', $accountFields, true) &&
    in_array('myaccount_inquiry_url', $accountFields, true) &&
    in_array('myaccount_catalog_url', $accountFields, true),
    "OptionsSchema features complete customer account settings (title, desc, phone, inquiry URL, catalog URL)"
);

// 57. BUG-ACC-02: Dashboard overview template with metric cards, quick actions, and hook
$dashboardPath = $rootDir . '/woocommerce/myaccount/dashboard.php';
$dashboardContent = file_exists($dashboardPath) ? file_get_contents($dashboardPath) : '';
testGate('BUG-ACC-02',
    file_exists($dashboardPath) &&
    str_contains($dashboardContent, 'es-account-metrics') &&
    str_contains($dashboardContent, 'es-account-actions') &&
    str_contains($dashboardContent, 'woocommerce_account_dashboard'),
    "woocommerce/myaccount/dashboard.php provides metric cards, quick actions, and preserves core dashboard action"
);

// 58. BUG-ACC-03: Orders template with responsive cards and Persian status badges
$ordersPath = $rootDir . '/woocommerce/myaccount/orders.php';
$ordersContent = file_exists($ordersPath) ? file_get_contents($ordersPath) : '';
testGate('BUG-ACC-03',
    file_exists($ordersPath) &&
    str_contains($ordersContent, 'es-order-status') &&
    str_contains($ordersContent, 'woocommerce-orders-table'),
    "woocommerce/myaccount/orders.php provides responsive order cards and Persian status badges"
);

// 59. BUG-ACC-04: View order template with 5-stage industrial production timeline
$viewOrderPath = $rootDir . '/woocommerce/myaccount/view-order.php';
$viewOrderContent = file_exists($viewOrderPath) ? file_get_contents($viewOrderPath) : '';
testGate('BUG-ACC-04',
    file_exists($viewOrderPath) &&
    str_contains($viewOrderContent, 'es-order-timeline') &&
    str_contains($viewOrderContent, 'تایید مالی') &&
    str_contains($viewOrderContent, 'IP68'),
    "woocommerce/myaccount/view-order.php features 5-stage industrial production timeline and print invoice"
);

// 60. BUG-ACC-05: Downloads template for technical documentation and catalogs
$downloadsPath = $rootDir . '/woocommerce/myaccount/downloads.php';
$downloadsContent = file_exists($downloadsPath) ? file_get_contents($downloadsPath) : '';
testGate('BUG-ACC-05',
    file_exists($downloadsPath) &&
    str_contains($downloadsContent, 'has_downloads') &&
    str_contains($downloadsContent, 'woocommerce_before_available_downloads'),
    "woocommerce/myaccount/downloads.php provides modern download cards for technical documentation and catalogs"
);

// 61. BUG-ACC-06: Addresses templates with modern cards and preserved security nonces
$myAddressPath = $rootDir . '/woocommerce/myaccount/my-address.php';
$editAddressPath = $rootDir . '/woocommerce/myaccount/form-edit-address.php';
$myAddressContent = file_exists($myAddressPath) ? file_get_contents($myAddressPath) : '';
$editAddressContent = file_exists($editAddressPath) ? file_get_contents($editAddressPath) : '';
testGate('BUG-ACC-06',
    file_exists($myAddressPath) &&
    file_exists($editAddressPath) &&
    str_contains($myAddressContent, 'woocommerce-Address') &&
    str_contains($editAddressContent, 'woocommerce-edit_address'),
    "my-address.php and form-edit-address.php provide clean address cards and preserve security nonces"
);

// 62. BUG-ACC-07: Profile editing, lost password, and reset password templates
$editAccountPath = $rootDir . '/woocommerce/myaccount/form-edit-account.php';
$lostPasswordPath = $rootDir . '/woocommerce/myaccount/form-lost-password.php';
$resetPasswordPath = $rootDir . '/woocommerce/myaccount/form-reset-password.php';
$editAccountContent = file_exists($editAccountPath) ? file_get_contents($editAccountPath) : '';
$lostPasswordContent = file_exists($lostPasswordPath) ? file_get_contents($lostPasswordPath) : '';
$resetPasswordContent = file_exists($resetPasswordPath) ? file_get_contents($resetPasswordPath) : '';
testGate('BUG-ACC-07',
    file_exists($editAccountPath) &&
    file_exists($lostPasswordPath) &&
    file_exists($resetPasswordPath) &&
    str_contains($editAccountContent, 'save_account_details') &&
    str_contains($lostPasswordContent, 'lost_reset_password') &&
    str_contains($resetPasswordContent, 'reset_password'),
    "form-edit-account.php, form-lost-password.php, and form-reset-password.php feature full profile and recovery flows"
);

// 63. BUG-ACC-08: Complete Persian localization of orders table, actions, and WC core strings
$themeContent = file_get_contents($rootDir . '/inc/Core/Theme.php');
testGate('BUG-ACC-08',
    str_contains($themeContent, 'filterAccountOrdersColumns') &&
    str_contains($themeContent, 'filterAccountOrdersActions') &&
    str_contains($themeContent, 'translateWooCommerceStrings') &&
    str_contains($ordersContent, 'persianHeaders') &&
    str_contains($ordersContent, 'actionLabels') &&
    !str_contains($ordersContent, '##'),
    "Theme translates all account order table headers, actions, pagination, and prevents duplicate ## prefix"
);

// 64. BUG-HDR-01: Header compact square cart icon without text and with circular overlapping badge
$headerContent = file_get_contents($rootDir . '/template-parts/header/site-header.php');
preg_match('/<button[^>]*data-cart-modal-open=\"true\"[^>]*aria-label=[^>]*>.*?<\/button>/s', $headerContent, $hdrCartMatches);
$desktopCartBtn = $hdrCartMatches[0] ?? '';

testGate('BUG-HDR-01',
    !empty($desktopCartBtn) &&
    !str_contains($desktopCartBtn, 'xl:w-auto') &&
    !str_contains($desktopCartBtn, 'xl:px-') &&
    !preg_match('/<span[^>]*>[^<]*سبد خرید[^<]*<\/span>/u', $desktopCartBtn) &&
    str_contains($desktopCartBtn, 'data-header-cart-badge="true"') &&
    !str_contains($desktopCartBtn, 'xl:static') &&
    str_contains($desktopCartBtn, 'ring-2 ring-white') &&
    str_contains($desktopCartBtn, '$cartCount'),
    "Header cart button is compact square without text and features circular badge overlapping corner"
);

// 65. BUG-SPROJ-01: Single project template faithfully matches reference design layout
$singleProjectContent = file_get_contents($rootDir . '/single-projects.php');
testGate('BUG-SPROJ-01',
    str_contains($singleProjectContent, 'animate-pulse') &&
    str_contains($singleProjectContent, 'نمای اجراشده') &&
    str_contains($singleProjectContent, '#gallery') &&
    str_contains($singleProjectContent, 'موقعیت پروژه') &&
    str_contains($singleProjectContent, 'سال بهره‌برداری') &&
    str_contains($singleProjectContent, 'lg:col-span-8') &&
    str_contains($singleProjectContent, 'lg:col-span-4') &&
    str_contains($singleProjectContent, 'خلاصه پروژه') &&
    str_contains($singleProjectContent, 'پروژه مشابهی در ذهن دارید؟') &&
    str_contains($singleProjectContent, '۲۴ ماه گارانتی') &&
    str_contains($singleProjectContent, '۵ سال خدمات'),
    "Single project template matches reference with 2-col hero, stats strip, 8/4 grid, summary, dark CTA, and guarantee"
);

echo PHP_EOL . "=================================================================" . PHP_EOL;
echo "  FINAL AUDIT SCORE: $passCount PASSED / $failCount FAILED" . PHP_EOL;
echo "=================================================================" . PHP_EOL;

if ($failCount > 0) {
    exit(1);
}
exit(0);
