<?php
/**
 * TDD Test Suite for Shop Archive Minimal Corporate Hero Redesign (Design 4).
 *
 * Verifies:
 * - Exact outer hero container class preservation
 * - Clean Architectural Split (Design 4) structure & museum image frame without floating clutter
 * - Explicit CSS rules in woocommerce-custom.css + WCAG/RTL contrast & reduced-motion support
 * - Full Theme Options, WooCommerce hooks, breadcrumb component, and subcategory compatibility
 * - Sidebar & #archive layout integrity preserved
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/css-fixtures.php';

echo "\n=================================================================\n";
echo "  SHOP HERO DESIGN 4 (ARCHITECTURAL SPLIT) — TDD SUITE           \n";
echo "=================================================================\n\n";

$pass = 0;
$fail = 0;

$check = function (bool $cond, string $id, string $desc) use (&$pass, &$fail): void {
    if ($cond) {
        $pass++;
        echo " [PASS] {$id}: {$desc}\n";
    } else {
        $fail++;
        echo " [FAIL] {$id}: {$desc}\n";
    }
};

$rootDir     = dirname(__DIR__);
$archivePath   = $rootDir . '/woocommerce/archive-product.php';
$archiveUiPath = $rootDir . '/assets/js/archive-ui.js';
$wcCssPath     = es_test_storefront_css();

$archiveRaw   = (string) file_get_contents($archivePath);
$archiveUiRaw = file_exists($archiveUiPath) ? (string) file_get_contents($archiveUiPath) : '';
$wcCssRaw     = (string) $wcCssPath;

// Isolate only the Hero Section block (between Section 1 comment / shop_hero_enabled and Section 2 #archive)
$heroStart = strpos($archiveRaw, "es_is_on('shop_hero_enabled'");
$heroEnd   = strpos($archiveRaw, 'id="archive"');
$heroBlock = ($heroStart !== false && $heroEnd !== false && $heroEnd > $heroStart)
    ? substr($archiveRaw, $heroStart, $heroEnd - $heroStart)
    : '';

// 1. Exact production hero section classes preserved
$check(
    str_contains($heroBlock, 'relative overflow-hidden bg-[#f6f8f7] pb-12 pt-28 lg:pb-16 lg:pt-36'),
    'HERO4-01',
    'Preserves exact outer hero classes (relative overflow-hidden bg-[#f6f8f7] pb-12 pt-28 lg:pb-16 lg:pt-36)'
);

// 2. Uses canonical Model 1 breadcrumb component
$check(
    str_contains($heroBlock, "get_template_part('template-parts/common/breadcrumb'"),
    'HERO4-02',
    'Uses shared template-parts/common/breadcrumb component matching site standards'
);

// 3. Architectural Split & Clean Museum Frame markup (Design 4) + BUG-UI-42 .ese-cat-hero-card compatibility
$check(
    str_contains($heroBlock, 'es-shop-hero__split')
    && str_contains($heroBlock, 'es-shop-hero__lead')
    && str_contains($heroBlock, 'es-shop-hero__specs')
    && str_contains($heroBlock, 'es-shop-hero__frame')
    && str_contains($heroBlock, 'ese-cat-hero-card')
    && str_contains($heroBlock, 'es-shop-hero__img-wrap')
    && str_contains($heroBlock, 'es-shop-hero__cap'),
    'HERO4-03',
    'Implements Design 4 Architectural Split markup with clean caption below image and .ese-cat-hero-card compat'
);

// 4. Removes old cluttered elements (pinging dots, heavy blur blobs, floating promo popovers, bottom curved notch)
$check(
    !str_contains($heroBlock, 'animate-ping')
    && !str_contains($heroBlock, 'blur-[110px]')
    && !str_contains($heroBlock, 'blur-[80px]')
    && !str_contains($heroBlock, 'موجود در انبار کارخانه')
    && !str_contains($heroBlock, 'پیشنهاد ویژه کارخانه')
    && !str_contains($heroBlock, 'rounded-t-[2.5rem] bg-white'),
    'HERO4-04',
    'Removes cluttered floating badges, animate-ping, ambient blur blobs, and bottom white fillet curve from hero'
);

// 5. Preserves WooCommerce hooks & Theme Options bindings
$helpersRawForCat = (string) file_get_contents($rootDir . '/inc/Helpers.php');
$check(
    str_contains($heroBlock, "do_action('woocommerce_shop_loop_header')")
    && str_contains($archiveRaw, "es_opt('shop_archive_title'")
    && str_contains($archiveRaw, "es_opt('shop_archive_desc'")
    && str_contains($archiveRaw, 'es_get_product_cat_image_url($currentTermId')
    && str_contains($helpersRawForCat, "get_term_meta(\$tid, 'thumbnail_id', true)")
    && str_contains($heroBlock, "es_is_on('shop_show_inquiry_btn'")
    && str_contains($heroBlock, "es_opt('shop_inquiry_btn_text'")
    && str_contains($heroBlock, "badge_ip68_text")
    && str_contains($heroBlock, "badge_warranty_text")
    && str_contains($heroBlock, '$childCategories'),
    'HERO4-05',
    'Preserves all WooCommerce hooks, subcategory ribbon, image fallback, and Theme Options bindings'
);

// 6. Dedicated CSS rules in assets/css/woocommerce-custom.css
$check(
    str_contains($wcCssRaw, '.es-shop-hero__split')
    && str_contains($wcCssRaw, '.es-shop-hero__frame')
    && str_contains($wcCssRaw, '.es-shop-hero__img-wrap')
    && str_contains($wcCssRaw, '.es-shop-hero__img')
    && str_contains($wcCssRaw, '.es-shop-hero__cap')
    && str_contains($wcCssRaw, 'aspect-ratio: 1 / 1'),
    'HERO4-06',
    'Defines dedicated Design 4 responsive architectural styles in woocommerce-custom.css'
);

// 7. Zero emojis in hero template block
$hasEmoji = (bool) preg_match('/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}]/u', $heroBlock);
$check(
    !$hasEmoji,
    'HERO4-07',
    'Zero emoji characters in hero template (SVG icons only)'
);

// 8. Archive section & sidebar untouched below hero
$check(
    str_contains($archiveRaw, 'data-products-archive="true"')
    && str_contains($archiveRaw, 'data-filters-ready="true"')
    && str_contains($archiveRaw, 'aria-label="<?php esc_attr_e(\'فیلتر و دسته‌بندی محصولات\', \'erfansanat\'); ?>"') // FE-17: translatable label
    && str_contains($archiveRaw, 'data-product-grid="true"'),
    'HERO4-08',
    'Sidebar filters and #archive product grid markup remain intact'
);

// 9. PHP syntax lint check on archive-product.php
$phpBin = PHP_BINARY ?: 'php';
$lintOut = [];
$lintCode = 0;
exec(escapeshellarg($phpBin) . ' -l ' . escapeshellarg($archivePath) . ' 2>&1', $lintOut, $lintCode);
$check(
    $lintCode === 0,
    'HERO4-09',
    'archive-product.php passes php -l syntax check'
);

// 10. Admin Options Schema has shop catalog download link, text, and toggle without duplicates
$optionsSchema = class_exists('\ErfanSanat\Theme\Admin\OptionsSchema')
    ? \ErfanSanat\Theme\Admin\OptionsSchema::getFieldMap()
    : [];
$check(
    isset($optionsSchema['shop_show_catalog_btn'])
    && isset($optionsSchema['shop_catalog_btn_text'])
    && isset($optionsSchema['shop_catalog_file_url']),
    'HERO4-10',
    'OptionsSchema defines shop_show_catalog_btn, shop_catalog_btn_text, and shop_catalog_file_url in Admin panel'
);

// 11. Helpers define production year extractor and recent project slides fetcher
$helpersRaw = (string) file_get_contents($rootDir . '/inc/Helpers.php');
$hasYearHelper = function_exists('es_extract_production_year') && function_exists('es_get_recent_project_slides');
$yearPersianOk = $hasYearHelper
    && es_extract_production_year('۱۴۰۴/۰۲/۱۵') === 'سال تولید ۱۴۰۴'
    && es_extract_production_year('1403/11/01') === 'سال تولید ۱۴۰۳'
    && es_extract_production_year('', 2025, 4, 10) === 'سال تولید ۱۴۰۴';
$check(
    $hasYearHelper && $yearPersianOk && str_contains($helpersRaw, 'es_get_recent_project_slides'),
    'HERO4-11',
    'Helpers provide es_extract_production_year (handling Jalali meta and Gregorian fallback) & es_get_recent_project_slides'
);

// 12. Hero renders 6-category slider viewport, left/right inside arrows, small bottom dots, synced title/count caption & admin catalog button
$check(
    str_contains($heroBlock, "'taxonomy'   => 'product_cat'")
    && str_contains($heroBlock, 'data-es-shop-slider="true"')
    && str_contains($heroBlock, 'data-es-slider-prev="true"')
    && str_contains($heroBlock, 'data-es-slider-next="true"')
    && str_contains($heroBlock, 'data-es-slider-dot=')
    && str_contains($heroBlock, 'data-es-slider-title="true"')
    && str_contains($heroBlock, 'data-es-slider-year="true"')
    && str_contains($heroBlock, 'shop_catalog_file_url')
    && str_contains($heroBlock, 'shop_catalog_btn_text')
    && str_contains($heroBlock, 'shop_show_catalog_btn')
    && str_contains($heroBlock, 'es-shop-hero__catalog-btn'),
    'HERO4-12',
    'Shop hero renders category slider, inside prev/next arrows, small indicator dots, synced title/count, and admin catalog button'
);

// 13. Autoplay uses shop_hero_slider_speed (default 4000ms) with hover/focus/hidden pause and reduced-motion guard
$check(
    str_contains($archiveRaw, 'shop_hero_slider_speed')
    && str_contains($archiveRaw, 'data-autoplay-ms')
    && str_contains($archiveRaw, '4000')
    && str_contains($archiveUiRaw, 'prefers-reduced-motion')
    && str_contains($archiveUiRaw, 'mouseenter')
    && str_contains($archiveUiRaw, 'focusin'),
    'HERO4-13',
    'Shop hero slider auto-advances using shop_hero_slider_speed (4000ms default) with hover/focus pause and reduced-motion respect'
);

// 14. Dedicated slider, arrows, dots, and smooth slide transition CSS exist in woocommerce-custom.css
$check(
    str_contains($wcCssRaw, '.es-shop-slider__slide')
    && str_contains($wcCssRaw, '.es-shop-slider__arrow')
    && str_contains($wcCssRaw, '.es-shop-slider__arrow--prev')
    && str_contains($wcCssRaw, '.es-shop-slider__arrow--next')
    && str_contains($wcCssRaw, '.es-shop-hero__dots')
    && str_contains($wcCssRaw, '.es-shop-hero__dot')
    && str_contains($wcCssRaw, '.es-shop-hero__catalog-btn'),
    'HERO4-14',
    'Defines smooth slider fade/scale, inside-image arrows, bottom indicator dots, and catalog button CSS in woocommerce-custom.css'
);

// 15. Hero status badge ("محصول موجود و آماده تحویل") is controlled by shop_hero_show_status toggle (default off)
$statusField = $optionsSchema['shop_hero_show_status'] ?? null;
$statusGuardPos = strpos($heroBlock, "es_is_on('shop_hero_show_status', false)");
$statusElemPos  = strpos($heroBlock, 'es-shop-hero__status');
$check(
    is_array($statusField)
    && ($statusField['type'] ?? '') === 'toggle'
    && empty($statusField['default'])
    && $statusGuardPos !== false
    && $statusElemPos !== false
    && $statusGuardPos < $statusElemPos,
    'HERO4-15',
    'Hero status badge is gated behind shop_hero_show_status toggle in OptionsSchema with default off'
);

// 16. Hero CTA buttons use concise labels and wrap cleanly inside mobile viewports
$inquiryField = $optionsSchema['shop_inquiry_btn_text'] ?? null;
$check(
    str_contains($heroBlock, 'مشاهده محصولات')
    && !str_contains($heroBlock, 'مرور محصولات فروشگاه')
    && str_contains($archiveRaw, "?: __('استعلام قیمت', 'erfansanat')")
    && is_array($inquiryField)
    && ($inquiryField['default'] ?? '') === 'استعلام قیمت'
    && (bool) preg_match('/@media\s*\(\s*max-width:\s*639px\s*\)\s*\{[\s\S]*?\.es-shop-hero__actions\s*\{[^}]*flex-wrap:\s*wrap/u', $wcCssRaw)
    && (bool) preg_match('/@media\s*\(\s*max-width:\s*639px\s*\)\s*\{[\s\S]*?\.es-shop-hero__btn-secondary[\s\S]*?max-width:\s*100%/u', $wcCssRaw),
    'HERO4-16',
    'Hero CTA buttons use concise labels and wrap cleanly without horizontal overflow on mobile viewports'
);

echo "\n=================================================================\n";
printf("  TOTAL: %d PASSED / %d FAILED\n", $pass, $fail);
echo "=================================================================\n\n";

exit($fail > 0 ? 1 : 0);
