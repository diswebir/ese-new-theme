<?php
/**
 * TDD Test Suite for Mobile Shop Archive Toolbar & Full Admin-Editable Footer.
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use ErfanSanat\Theme\Admin\OptionsSchema;
use ErfanSanat\Theme\Admin\ThemeOptions;
use ErfanSanat\Theme\Admin\VisualCanvasMap;

$passed = 0;
$failed = 0;

function assertFat(bool $cond, string $gate, string $msg): void {
    global $passed, $failed;
    if ($cond) {
        $passed++;
        echo " [PASS] {$gate}: {$msg}\n";
    } else {
        $failed++;
        echo " [FAIL] {$gate}: {$msg}\n";
    }
}

$themeRoot = dirname(__DIR__);

// -----------------------------------------------------------------------------
// 1. Archive Mobile Toolbar Single-Line & Compact Labels
// -----------------------------------------------------------------------------
$archiveRaw = (string) file_get_contents($themeRoot . '/woocommerce/archive-product.php');

$hasToolbarBlock = (bool) preg_match(
    '/<div class="[^"]*\bw-full\b[^"]*\bflex-nowrap\b[^"]*\bsm:w-auto\b[^"]*">.*?id="product-sort-select".*?data-archive-drawer-open="true".*?<\/div>/s',
    $archiveRaw
);
assertFat($hasToolbarBlock, 'FAT-ARC-01', 'Archive toolbar controls wrapper uses w-full, flex-nowrap, and sm:w-auto');

$hasCompactSortLabel = (bool) preg_match(
    '/<div class="[^"]*\bmin-w-0\b[^"]*\bflex-1\b[^"]*\bsm:flex-initial\b[^"]*">.*?<label for="product-sort-select" class="[^"]*\bsr-only\b[^"]*\bsm:not-sr-only\b[^"]*">مرتب‌سازی:<\/label>/s',
    $archiveRaw
);
assertFat($hasCompactSortLabel, 'FAT-ARC-02', 'Sort pill shrinks cleanly on mobile with accessible sr-only sm:not-sr-only label');

$hasCompactFilterBtn = (bool) preg_match(
    '/data-archive-drawer-open="true"[^>]*class="[^"]*\bshrink-0\b[^"]*\bwhitespace-nowrap\b[^"]*">.*?<span class="sm:hidden">فیلترها<\/span>\s*<span class="hidden sm:inline">فیلتر و دسته‌بندی<\/span>/s',
    $archiveRaw
);
assertFat($hasCompactFilterBtn, 'FAT-ARC-03', 'Mobile filter trigger uses compact "فیلترها" on <sm and "فیلتر و دسته‌بندی" on sm+');

assertFat(
    str_contains($archiveRaw, 'data-product-sort="true"') && str_contains($archiveRaw, 'id="product-sort-select"'),
    'FAT-ARC-04',
    'Archive toolbar preserves live filter and sort hooks'
);

// -----------------------------------------------------------------------------
// 2. Footer Admin Schema & Coverage
// -----------------------------------------------------------------------------
$schema   = OptionsSchema::getSchema();
$fieldMap = OptionsSchema::getFieldMap();

$expectedFooterKeys = [
    'footer_back_to_top_enabled',
    'footer_logo_image',
    'footer_logo_text',
    'footer_brand_title',
    'footer_brand_tagline',
    'footer_about',
    'footer_badges_enabled',
    'footer_badges',
    'footer_quick_links_enabled',
    'footer_quick_links_title',
    'footer_quick_links',
    'footer_cats_enabled',
    'footer_cats_title',
    'footer_cats_links',
    'footer_contact_enabled',
    'footer_contact_title',
    'footer_address',
    'footer_phone_factory',
    'footer_sales_label',
    'sales_manager_name',
    'footer_phone_sales',
    'footer_email',
    'working_hours',
    'footer_copyright',
    'footer_back_to_top_text',
];

$missingFooterKeys = array_values(array_filter(
    $expectedFooterKeys,
    static fn(string $k): bool => !isset($fieldMap[$k])
));
assertFat(
    empty($missingFooterKeys),
    'FAT-SCH-01',
    'All expected footer keys exist in OptionsSchema (missing: ' . implode(', ', $missingFooterKeys) . ')'
);

$coverage = VisualCanvasMap::validateSchemaCoverage($schema);
assertFat(
    empty($coverage['missing']) && empty($coverage['duplicates']),
    'FAT-SCH-02',
    'VisualCanvasMap covers 100% of footer & theme panels without duplicates'
);

// -----------------------------------------------------------------------------
// 3. ThemeOptions Sanitization for Footer Repeaters & Media
// -----------------------------------------------------------------------------
$to = new ThemeOptions();
$sanitized = $to->sanitizeOptionsBySchema([
    'footer_logo_image'  => 'javascript:alert(1)',
    'footer_badges'      => [
        '__INDEX__' => ['enabled' => '1', 'label' => 'Template'],
        '0'         => ['enabled' => '1', 'label' => '<b>ISO 14001</b>'],
        '1'         => ['enabled' => '0', 'label' => 'نشان غیرفعال'],
    ],
    'footer_quick_links' => [
        '__INDEX__' => ['enabled' => '1', 'title' => 'T', 'url' => '/t/', 'new_tab' => '0'],
        '0'         => ['enabled' => '1', 'title' => 'برگه تست', 'url' => 'shop', 'new_tab' => '1'],
    ],
    'footer_cats_links'  => '',
]);

assertFat(
    ($sanitized['footer_logo_image'] ?? null) === '',
    'FAT-SAN-01',
    'footer_logo_image rejects dangerous javascript: URI'
);
assertFat(
    count($sanitized['footer_badges'] ?? []) === 2 && ($sanitized['footer_badges'][0]['label'] ?? '') === 'ISO 14001',
    'FAT-SAN-02',
    'footer_badges drops __INDEX__ and sanitizes badge label'
);
assertFat(
    count($sanitized['footer_quick_links'] ?? []) === 1
    && ($sanitized['footer_quick_links'][0]['title'] ?? '') === 'برگه تست'
    && ($sanitized['footer_quick_links'][0]['new_tab'] ?? '') === '1',
    'FAT-SAN-03',
    'footer_quick_links drops __INDEX__ and preserves sanitized link fields'
);
assertFat(
    array_key_exists('footer_cats_links', $sanitized) && $sanitized['footer_cats_links'] === [],
    'FAT-SAN-04',
    'Empty footer_cats_links payload sanitizes to empty array []'
);

// -----------------------------------------------------------------------------
// 4. Footer Runtime Rendering (Defaults, Full Overrides, Fallbacks, Empty & Toggles)
// -----------------------------------------------------------------------------
$renderFooterWith = static function (array $opts) use ($themeRoot): string {
    remove_all_filters('pre_option_ese_theme_options');
    add_filter('pre_option_ese_theme_options', static fn(): array => $opts);
    if (function_exists('es_clear_options_cache')) {
        es_clear_options_cache();
    }
    ob_start();
    include $themeRoot . '/template-parts/footer/site-footer.php';
    $html = (string) ob_get_clean();
    remove_all_filters('pre_option_ese_theme_options');
    if (function_exists('es_clear_options_cache')) {
        es_clear_options_cache();
    }
    return $html;
};

// 4A. Default rendering preserves existing footer content
$defaultHtml = $renderFooterWith([]);
assertFat(
    str_contains($defaultHtml, 'ISO 9001:2015')
    && str_contains($defaultHtml, 'دسترسی سریع')
    && str_contains($defaultHtml, 'فروشگاه محصولات')
    && str_contains($defaultHtml, 'دسته‌بندی محصولات')
    && str_contains($defaultHtml, 'پوینت لایت پیکسل LED (IP68)')
    && str_contains($defaultHtml, 'اطلاعات تماس کارخانه')
    && str_contains($defaultHtml, 'مدیر فروش')
    && str_contains($defaultHtml, 'بازگشت به بالا'),
    'FAT-RND-01',
    'Default footer renders all standard brand, badge, link, category, contact, and button texts'
);

// 4B. Full custom override rendering
$customHtml = $renderFooterWith([
    'footer_logo_image'          => 'https://cdn.example.test/footer-logo.png',
    'footer_logo_text'           => 'CUSTOM_LOGO_TXT',
    'footer_brand_title'         => 'عنوان سفارشی فوتر',
    'footer_brand_tagline'       => 'شعار سفارشی فوتر',
    'footer_about'               => 'متن معرفی سفارشی فوتر',
    'footer_badges'              => [
        ['enabled' => '1', 'label' => 'نشان اختصاصی اول'],
        ['enabled' => '0', 'label' => 'نشان مخفی فوتر'],
    ],
    'footer_quick_links_title'   => 'لینک‌های مهم سفارشی',
    'footer_quick_links'         => [
        ['enabled' => '1', 'title' => 'لینک فعال سفارشی', 'url' => '/custom-path/', 'new_tab' => '1'],
        ['enabled' => '0', 'title' => 'لینک غیرفعال سفارشی', 'url' => '/hidden-path/', 'new_tab' => '0'],
    ],
    'footer_cats_title'          => 'دسته سفارشی فوتر',
    'footer_cats_links'          => [
        ['enabled' => '1', 'title' => 'دسته فعال سفارشی', 'url' => '/custom-cat/', 'new_tab' => '0'],
        ['enabled' => '0', 'title' => 'دسته مخفی سفارشی', 'url' => '/hidden-cat/', 'new_tab' => '0'],
    ],
    'footer_contact_title'       => 'راه‌های ارتباطی سفارشی',
    'footer_address'             => 'آدرس کارخانه سفارشی فوتر',
    'footer_phone_factory'       => '۰۳۱-۹۹۸۸۷۷۶۶',
    'footer_sales_label'         => 'واحد فروش سازمانی',
    'sales_manager_name'         => 'مهندس رضایی',
    'footer_phone_sales'         => '۰۹۱۲۳۴۵۶۷۸۹',
    'footer_email'               => 'sales@custom-ese.test',
    'working_hours'              => 'شنبه تا چهارشنبه ۸ تا ۱۶',
    'footer_copyright'           => '© کپی‌رایت تست سفارشی',
    'footer_back_to_top_text'    => 'بالای صفحه',
]);

assertFat(
    str_contains($customHtml, 'https://cdn.example.test/footer-logo.png')
    && str_contains($customHtml, 'عنوان سفارشی فوتر')
    && str_contains($customHtml, 'شعار سفارشی فوتر')
    && str_contains($customHtml, 'متن معرفی سفارشی فوتر'),
    'FAT-RND-02',
    'Footer renders custom logo image, brand title, tagline, and about text'
);

assertFat(
    str_contains($customHtml, 'نشان اختصاصی اول')
    && !str_contains($customHtml, 'نشان مخفی فوتر')
    && !str_contains($customHtml, 'ISO 9001:2015'),
    'FAT-RND-03',
    'Footer renders enabled custom badges only and omits disabled/default badges'
);

assertFat(
    str_contains($customHtml, 'لینک‌های مهم سفارشی')
    && str_contains($customHtml, 'لینک فعال سفارشی')
    && str_contains($customHtml, '/custom-path/')
    && str_contains($customHtml, 'target="_blank" rel="noopener noreferrer"')
    && !str_contains($customHtml, 'لینک غیرفعال سفارشی')
    && !str_contains($customHtml, 'مجوزها و افتخارات'),
    'FAT-RND-04',
    'Footer renders custom quick links title, enabled links with target=_blank, and omits disabled/default links'
);

assertFat(
    str_contains($customHtml, 'دسته سفارشی فوتر')
    && str_contains($customHtml, 'دسته فعال سفارشی')
    && str_contains($customHtml, '/custom-cat/')
    && !str_contains($customHtml, 'دسته مخفی سفارشی')
    && !str_contains($customHtml, 'پوینت لایت پیکسل LED (IP68)'),
    'FAT-RND-05',
    'Footer renders custom category column title and items, omitting disabled/default items'
);

assertFat(
    str_contains($customHtml, 'راه‌های ارتباطی سفارشی')
    && str_contains($customHtml, 'آدرس کارخانه سفارشی فوتر')
    && str_contains($customHtml, '۰۳۱-۹۹۸۸۷۷۶۶')
    && str_contains($customHtml, 'tel:03199887766')
    && str_contains($customHtml, 'واحد فروش سازمانی (مهندس رضایی): ۰۹۱۲۳۴۵۶۷۸۹')
    && str_contains($customHtml, 'tel:09123456789')
    && str_contains($customHtml, 'sales@custom-ese.test')
    && str_contains($customHtml, 'mailto:sales@custom-ese.test')
    && str_contains($customHtml, 'شنبه تا چهارشنبه ۸ تا ۱۶')
    && str_contains($customHtml, '© کپی‌رایت تست سفارشی')
    && str_contains($customHtml, 'بالای صفحه'),
    'FAT-RND-06',
    'Footer renders custom contact title, address, phones, sales label, email, hours, copyright, and back-to-top label'
);

// 4C. Fallback to global options when footer-specific overrides are blank
$fallbackHtml = $renderFooterWith([
    'footer_logo_image'    => '',
    'footer_logo_text'     => '',
    'footer_brand_title'   => '',
    'footer_brand_tagline' => '',
    'footer_address'       => '',
    'footer_phone_factory' => '',
    'footer_phone_sales'   => '',
    'footer_email'         => '',
    'logo_text'            => 'GLB',
    'site_title'           => 'برند سراسری تست',
    'site_tagline'         => 'شعار سراسری تست',
    'address_factory'      => 'نشانی سراسری کارخانه',
    'phone_factory'        => '۰۳۱-۱۱۲۲۳۳۴۴',
    'phone_sales'          => '۰۹۱۳۱۱۱۲۲۳۳',
    'email_contact'        => 'global@example.test',
]);

assertFat(
    str_contains($fallbackHtml, 'GLB')
    && str_contains($fallbackHtml, 'برند سراسری تست')
    && str_contains($fallbackHtml, 'شعار سراسری تست')
    && str_contains($fallbackHtml, 'نشانی سراسری کارخانه')
    && str_contains($fallbackHtml, '۰۳۱-۱۱۲۲۳۳۴۴')
    && str_contains($fallbackHtml, '۰۹۱۳۱۱۱۲۲۳۳')
    && str_contains($fallbackHtml, 'global@example.test'),
    'FAT-RND-07',
    'Empty footer brand/contact overrides cleanly fall back to global site options'
);

// 4D. Emptied repeaters stay empty & footer_back_to_top_enabled toggle works
$emptyAndToggleOffHtml = $renderFooterWith([
    'footer_badges'              => [],
    'footer_quick_links'         => [],
    'footer_cats_links'          => [],
    'back_to_top'                => '1',
    'footer_back_to_top_enabled' => '0',
]);

assertFat(
    !str_contains($emptyAndToggleOffHtml, 'ISO 9001:2015')
    && !str_contains($emptyAndToggleOffHtml, 'فروشگاه محصولات')
    && !str_contains($emptyAndToggleOffHtml, 'پوینت لایت پیکسل LED (IP68)')
    && !str_contains($emptyAndToggleOffHtml, 'data-scroll-top="true"'),
    'FAT-RND-08',
    'Emptied repeaters do not revert to hardcoded defaults and footer_back_to_top_enabled=0 hides button'
);

echo "\nSummary: {$passed} Passed, {$failed} Failed.\n";
exit($failed > 0 ? 1 : 0);
