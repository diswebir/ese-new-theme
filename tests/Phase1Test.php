<?php
/**
 * Test runner for Phase 1 verification.
 */

// Mock WordPress functions
if (!function_exists('sanitize_key')) {
    function sanitize_key($key) {
        $key = strtolower($key);
        return preg_replace('/[^a-z0-9_\-]/', '', $key);
    }
}
if (!function_exists('sanitize_text_field')) {
    function sanitize_text_field($str) {
        return trim(strip_tags((string)$str));
    }
}
if (!function_exists('sanitize_textarea_field')) {
    function sanitize_textarea_field($str) {
        return trim(strip_tags((string)$str));
    }
}
if (!function_exists('esc_url_raw')) {
    function esc_url_raw($url) {
        $url = trim((string)$url);
        if (empty($url)) return '';
        if (!preg_match('~^(?:f|ht)tps?://~i', $url)) {
            $url = 'http://' . $url;
        }
        return filter_var($url, FILTER_SANITIZE_URL);
    }
}
if (!function_exists('wp_unslash')) {
    function wp_unslash($val) {
        if (is_array($val)) {
            return array_map('wp_unslash', $val);
        }
        return stripslashes((string)$val);
    }
}

$GLOBALS['mock_options'] = [];
if (!function_exists('get_option')) {
    function get_option($key, $default = false) {
        return $GLOBALS['mock_options'][$key] ?? $default;
    }
}
if (!function_exists('update_option')) {
    function update_option($key, $val) {
        $GLOBALS['mock_options'][$key] = $val;
        return true;
    }
}
if (!function_exists('esc_attr')) {
    function esc_attr($str) { return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8'); }
}
if (!function_exists('__')) {
    function __($text, $domain = 'default') { return $text; }
}
if (!function_exists('esc_html')) {
    function esc_html($str) { return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8'); }
}

define('ABSPATH', __DIR__ . '/../');
define('ERFAN_SANAT_DIR', dirname(__DIR__));
define('ERFAN_SANAT_ASSETS', '');
define('ERFAN_SANAT_VERSION', '2.6.3');

require_once __DIR__ . '/../inc/Helpers.php';
require_once __DIR__ . '/../inc/Admin/OptionsSchema.php';
require_once __DIR__ . '/../inc/Admin/FieldRenderer.php';
require_once __DIR__ . '/../inc/Admin/ThemeOptions.php';

echo "=== Running Phase 1 Verification Tests ===\n\n";

$passCount = 0;
$totalCount = 0;

function assertTest(string $name, bool $condition) {
    global $passCount, $totalCount;
    $totalCount++;
    if ($condition) {
        $passCount++;
        echo "  [PASS] {$name}\n";
    } else {
        echo "  [FAIL] {$name}\n";
    }
}

// 1. Test BUG-UX-05: es_clean_phone
$persianPhone = '۰۳۱ - ۹۱۰۹۱۰۱۱';
$cleanPhone = es_clean_phone($persianPhone);
assertTest('BUG-UX-05: es_clean_phone converts Persian digits to ASCII', $cleanPhone === '03191091011');

$mobileWithPlus = '+۹۸ ۹۱۳ ۷۹۷ ۶۹۱۵';
$cleanMobile = es_clean_phone($mobileWithPlus);
assertTest('BUG-UX-05: es_clean_phone preserves leading + for international dial', $cleanMobile === '+989137976915');

// 2. Test BUG-CACHE-22 & BUG-ARCH-06
es_set_option('site_title', 'عرفان صنعت اصفهان');
assertTest('BUG-ARCH-06: es_set_option writes to ese_theme_options', isset($GLOBALS['mock_options']['ese_theme_options']['site_title']));
assertTest('BUG-ARCH-06: es_opt retrieves site_title correctly', es_opt('site_title') === 'عرفان صنعت اصفهان');

// Change in DB and test cache invalidation
$GLOBALS['mock_options']['ese_theme_options']['site_title'] = 'عرفان صنعت جدید';
// Before cache clear, static cache should return old value
assertTest('BUG-CACHE-22: Static cache is active', es_opt('site_title') === 'عرفان صنعت اصفهان');
es_clear_options_cache();
assertTest('BUG-CACHE-22: es_clear_options_cache invalidates static cache', es_opt('site_title') === 'عرفان صنعت جدید');

// 3. Test ThemeOptions sanitization (BUG-SEC-01, BUG-DATA-02, BUG-UI-04)
// We test the sanitization logic directly
class TestableThemeOptions extends \ErfanSanat\Theme\Admin\ThemeOptions {
    public function testSanitize(array $options): array {
        $clean = $this->sanitizeOptionsBySchema($options);
        foreach ($options as $key => $val) {
            if ((string) $key === '__INDEX__') {
                continue;
            }
            if (!isset($clean[$key])) {
                if (is_array($val)) {
                    $cleanRows = [];
                    foreach ($val as $rKey => $rVal) {
                        if ((string) $rKey === '__INDEX__') {
                            continue;
                        }
                        $cleanRows[$rKey] = is_array($rVal) ? array_map('sanitize_text_field', $rVal) : sanitize_text_field((string) $rVal);
                    }
                    $clean[$key] = $cleanRows;
                } else {
                    $isUrl = str_ends_with($key, '_url') || str_starts_with((string)$val, 'http://') || str_starts_with((string)$val, 'https://');
                    $clean[$key] = $isUrl ? esc_url_raw((string) $val) : sanitize_text_field((string) $val);
                }
            }
        }
        return $clean;
    }
}
$to = new TestableThemeOptions();

// Test BUG-DATA-02: Text keys ending with _text or _title not converted to http://
$testData = [
    'topbar_link_text' => 'استعلام آنلاین و مشاوره',
    'topbar_link_url'  => 'https://erfansanat.com/inquiry',
    'image_alt'        => 'نورپردازی پل خواجو',
    'button_link_text' => 'مشاهده کاتالوگ',
    'company_name'     => 'شرکت "عرفان صنعت"',
];
$sanitized = $to->testSanitize($testData);
assertTest('BUG-DATA-02: topbar_link_text remains Persian text and not URL', $sanitized['topbar_link_text'] === 'استعلام آنلاین و مشاوره');
assertTest('BUG-DATA-02: image_alt remains text', $sanitized['image_alt'] === 'نورپردازی پل خواجو');
assertTest('BUG-DATA-02: button_link_text remains text', $sanitized['button_link_text'] === 'مشاهده کاتالوگ');
assertTest('BUG-DATA-02: topbar_link_url remains URL', $sanitized['topbar_link_url'] === 'https://erfansanat.com/inquiry');

// Test BUG-UI-04: __INDEX__ stripped
$repeaterWithTemplate = [
    'timeline' => [
        '0' => ['title' => 'تاسیس ۱۳۸۵'],
        '__INDEX__' => ['title' => 'قالب جدید'],
    ]
];
$sanitizedRep = $to->testSanitize($repeaterWithTemplate);
assertTest('BUG-UI-04: __INDEX__ row is removed from sanitized options', !isset($sanitizedRep['timeline']['__INDEX__']));
assertTest('BUG-UI-04: Valid row 0 is preserved', isset($sanitizedRep['timeline']['0']));

// 4. Test BUG-HTML-16: FieldRenderer unique IDs
ob_start();
\ErfanSanat\Theme\Admin\FieldRenderer::renderRepeater('timeline', [
    'fields' => [
        'title' => ['type' => 'text', 'label' => 'عنوان'],
        'year'  => ['type' => 'text', 'label' => 'سال'],
    ]
], [
    ['title' => 'رویداد ۱', 'year' => '1390'],
    ['title' => 'رویداد ۲', 'year' => '1395'],
]);
$html = ob_get_clean();

assertTest('BUG-HTML-16: Row 0 has unique ID', strpos($html, 'id="es-options-timeline-0-title"') !== false);
assertTest('BUG-HTML-16: Row 1 has unique ID', strpos($html, 'id="es-options-timeline-1-title"') !== false);
assertTest('BUG-HTML-16: Label for matches input id', strpos($html, 'for="es-options-timeline-0-title"') !== false && strpos($html, 'for="es-options-timeline-1-title"') !== false);
assertTest('BUG-UI-04: Template tag is used for repeater template', strpos($html, '<template class="es-repeater__template"') !== false);
assertTest('BUG-DATA-03: Hidden fallback input present for repeater', strpos($html, 'name="es_options[timeline]" value=""') !== false);

echo "\nSummary: {$passCount}/{$totalCount} tests passed.\n";
if ($passCount === $totalCount) {
    echo ">>> All Phase 1 Verification Tests PASSED! <<<\n";
    exit(0);
} else {
    echo ">>> Some tests FAILED! <<<\n";
    exit(1);
}
