<?php
/**
 * Unit & Contract Test Suite for ElementorDiagnosticsFixer.
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

define('ABSPATH', dirname(__DIR__) . '/');
if (!defined('MINUTE_IN_SECONDS')) {
    define('MINUTE_IN_SECONDS', 60);
}

// In-memory WordPress state stubs
$GLOBALS['__es_test_options']    = [];
$GLOBALS['__es_test_transients'] = [];
$GLOBALS['__es_test_posts']      = [];
$GLOBALS['__es_test_postmeta']   = [];

if (!function_exists('add_action')) {
    function add_action(string $hook, $callback, int $priority = 10, int $args = 1): void {}
}
if (!function_exists('add_filter')) {
    function add_filter(string $hook, $callback, int $priority = 10, int $args = 1): void {}
}
if (!function_exists('__')) {
    function __(string $text, string $domain = 'default'): string {
        return $text;
    }
}
if (!function_exists('esc_html')) {
    function esc_html(string $text): string {
        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('esc_attr')) {
    function esc_attr(string $text): string {
        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('esc_url')) {
    function esc_url(string $url): string {
        if (preg_match('/^\s*(javascript|data|vbscript):/i', $url)) {
            return '';
        }
        return htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('wp_kses_post')) {
    function wp_kses_post(string $data): string {
        return $data;
    }
}
if (!function_exists('get_option')) {
    function get_option(string $option, $default = false) {
        return array_key_exists($option, $GLOBALS['__es_test_options'])
            ? $GLOBALS['__es_test_options'][$option]
            : $default;
    }
}
if (!function_exists('update_option')) {
    function update_option(string $option, $value, $autoload = null): bool {
        $GLOBALS['__es_test_options'][$option] = $value;
        return true;
    }
}
if (!function_exists('delete_transient')) {
    function delete_transient(string $transient): bool {
        unset($GLOBALS['__es_test_transients'][$transient]);
        return true;
    }
}
if (!function_exists('get_transient')) {
    function get_transient(string $transient) {
        return $GLOBALS['__es_test_transients'][$transient] ?? false;
    }
}
if (!function_exists('set_transient')) {
    function set_transient(string $transient, $value, int $expiration = 0): bool {
        $GLOBALS['__es_test_transients'][$transient] = $value;
        return true;
    }
}
if (!function_exists('get_post')) {
    function get_post($post = null) {
        $id = is_object($post) ? (int) ($post->ID ?? 0) : (int) $post;
        return $GLOBALS['__es_test_posts'][$id] ?? null;
    }
}
if (!function_exists('wp_update_post')) {
    function wp_update_post(array $postarr, bool $wpError = false) {
        $id = (int) ($postarr['ID'] ?? 0);
        if ($id <= 0 || !isset($GLOBALS['__es_test_posts'][$id])) {
            return 0;
        }
        foreach ($postarr as $k => $v) {
            $GLOBALS['__es_test_posts'][$id]->$k = $v;
        }
        return $id;
    }
}
if (!function_exists('get_post_meta')) {
    function get_post_meta(int $postId, string $key = '', bool $single = false) {
        $meta = $GLOBALS['__es_test_postmeta'][$postId] ?? [];
        if ($key === '') {
            return $meta;
        }
        if (!array_key_exists($key, $meta)) {
            return $single ? '' : [];
        }
        return $single ? $meta[$key] : [$meta[$key]];
    }
}
if (!function_exists('update_post_meta')) {
    function update_post_meta(int $postId, string $metaKey, $metaValue): bool {
        if (!isset($GLOBALS['__es_test_postmeta'][$postId])) {
            $GLOBALS['__es_test_postmeta'][$postId] = [];
        }
        $GLOBALS['__es_test_postmeta'][$postId][$metaKey] = $metaValue;
        return true;
    }
}
if (!function_exists('delete_post_meta')) {
    function delete_post_meta(int $postId, string $metaKey): bool {
        unset($GLOBALS['__es_test_postmeta'][$postId][$metaKey]);
        return true;
    }
}
if (!function_exists('get_theme_file_path')) {
    function get_theme_file_path(string $file = ''): string {
        return dirname(__DIR__) . '/' . ltrim($file, '/');
    }
}
if (!function_exists('wp_get_attachment_image_url')) {
    function wp_get_attachment_image_url(int $attachmentId, string $size = 'large'): string {
        return $attachmentId > 0 ? "https://example.test/wp-content/uploads/img-{$attachmentId}.jpg" : '';
    }
}
if (!function_exists('is_wp_error')) {
    function is_wp_error($thing): bool {
        return false;
    }
}

$themeRoot = dirname(__DIR__);
require_once $themeRoot . '/inc/Core/Autoloader.php';
\ErfanSanat\Theme\Core\Autoloader::register();
require_once $themeRoot . '/inc/Helpers.php';

$assertions = 0;
$failures   = [];

function assertTrue(bool $cond, string $message): void {
    global $assertions, $failures;
    $assertions++;
    if (!$cond) {
        $failures[] = $message;
    }
}

// Reset helper
function resetMockState(): void {
    $GLOBALS['__es_test_options']    = [];
    $GLOBALS['__es_test_transients'] = ['es_elementor_legacy_diag_v1' => ['summary' => []]];
    $GLOBALS['__es_test_posts']      = [];
    $GLOBALS['__es_test_postmeta']   = [];
}

// 1. Elementor JSON -> Clean HTML conversion
$sampleElementor = [
    [
        'id'       => 'sec1',
        'elType'   => 'section',
        'elements' => [
            [
                'id'       => 'col1',
                'elType'   => 'column',
                'elements' => [
                    [
                        'id'         => 'w1',
                        'elType'     => 'widget',
                        'widgetType' => 'heading',
                        'settings'   => [
                            'title'       => 'عنوان اصلی تست',
                            'header_size' => 'h1',
                        ],
                    ],
                    [
                        'id'         => 'w2',
                        'elType'     => 'widget',
                        'widgetType' => 'text-editor',
                        'settings'   => [
                            'editor' => '<p>متن نمونه [elementor-template id="99"] داخل ویرایشگر</p>',
                        ],
                    ],
                    [
                        'id'         => 'w3',
                        'elType'     => 'widget',
                        'widgetType' => 'image',
                        'settings'   => [
                            'image' => ['id' => 45, 'url' => 'https://example.test/img.jpg', 'alt' => 'تصویر تست'],
                        ],
                    ],
                    [
                        'id'         => 'w4',
                        'elType'     => 'widget',
                        'widgetType' => 'icon-list',
                        'settings'   => [
                            'icon_list' => [
                                ['text' => 'مورد اول'],
                                ['text' => 'مورد دوم'],
                            ],
                        ],
                    ],
                    [
                        'id'         => 'w5',
                        'elType'     => 'widget',
                        'widgetType' => 'accordion',
                        'settings'   => [
                            'tabs' => [
                                ['tab_title' => 'سوال اول؟', 'tab_content' => '<p>پاسخ اول</p>'],
                            ],
                        ],
                    ],
                    [
                        'id'         => 'w6',
                        'elType'     => 'widget',
                        'widgetType' => 'button',
                        'settings'   => [
                            'text' => 'دکمه امن',
                            'link' => ['url' => 'https://example.test/contact'],
                        ],
                    ],
                    [
                        'id'         => 'w7',
                        'elType'     => 'widget',
                        'widgetType' => 'button',
                        'settings'   => [
                            'text' => 'دکمه مخرب',
                            'link' => ['url' => 'javascript:alert(1)'],
                        ],
                    ],
                ],
            ],
        ],
    ],
];

$html = \ErfanSanat\Theme\Admin\ElementorDiagnosticsFixer::extractCleanHtmlFromElementorData($sampleElementor);
assertTrue(str_contains($html, '<h2>عنوان اصلی تست</h2>'), 'heading h1 must be demoted to h2');
assertTrue(!str_contains($html, '<h1'), 'extracted HTML must never contain h1');
assertTrue(str_contains($html, 'متن نمونه') && !str_contains($html, '[elementor-template'), 'orphan [elementor-template] shortcode must be stripped');
assertTrue(str_contains($html, '<figure') && str_contains($html, 'wp-image-45'), 'image widget must render figure with wp-image-45');
assertTrue(str_contains($html, '<ul>') && str_contains($html, '<li>مورد اول</li>'), 'icon-list must render ul/li');
assertTrue(str_contains($html, '<details>') && str_contains($html, '<summary>سوال اول؟</summary>'), 'accordion must render details/summary');
assertTrue(str_contains($html, 'href="https://example.test/contact"'), 'safe button URL must be preserved');
assertTrue(!str_contains($html, 'javascript:alert'), 'javascript: URL in button must be rejected');

// 2. Managed Page fix & undo
resetMockState();
$GLOBALS['__es_test_posts'][10] = (object) [
    'ID'           => 10,
    'post_type'    => 'page',
    'post_status'  => 'publish',
    'post_title'   => 'درباره ما',
    'post_content' => '',
];
$GLOBALS['__es_test_postmeta'][10] = [
    '_elementor_edit_mode' => 'builder',
    '_wp_page_template'    => 'elementor_canvas',
    '_elementor_data'      => json_encode($sampleElementor),
];

$resPage = \ErfanSanat\Theme\Admin\ElementorDiagnosticsFixer::fixItem('managed_page', 10);
assertTrue(!empty($resPage['success']), 'managed_page fix should succeed');
assertTrue(get_post_meta(10, '_elementor_edit_mode', true) === '', '_elementor_edit_mode must be removed on managed_page');
assertTrue(get_post_meta(10, '_wp_page_template', true) === 'default', 'elementor_canvas must reset to default on managed_page');
assertTrue(get_post_meta(10, '_elementor_data', true) !== '', '_elementor_data must be preserved (Zero Data Loss)');
assertTrue(get_transient('es_elementor_legacy_diag_v1') === false, 'diag transient must be invalidated after fix');

$undoPage = \ErfanSanat\Theme\Admin\ElementorDiagnosticsFixer::undoItem('managed_page', 10);
assertTrue(!empty($undoPage['success']), 'managed_page undo should succeed');
assertTrue(get_post_meta(10, '_elementor_edit_mode', true) === 'builder', 'undo must restore _elementor_edit_mode');
assertTrue(get_post_meta(10, '_wp_page_template', true) === 'elementor_canvas', 'undo must restore _wp_page_template');

// 3. Product fix & undo (must NOT overwrite existing non-empty post_content)
resetMockState();
$GLOBALS['__es_test_posts'][20] = (object) [
    'ID'           => 20,
    'post_type'    => 'product',
    'post_status'  => 'publish',
    'post_title'   => 'چراغ پارکی',
    'post_content' => '<p>توضیحات اصلی محصول</p>',
];
$GLOBALS['__es_test_postmeta'][20] = [
    '_elementor_edit_mode' => 'builder',
    '_wp_page_template'    => 'elementor_header_footer',
    '_elementor_data'      => json_encode($sampleElementor),
];
$resProd = \ErfanSanat\Theme\Admin\ElementorDiagnosticsFixer::fixItem('product', 20);
assertTrue(!empty($resProd['success']), 'product fix should succeed');
assertTrue($GLOBALS['__es_test_posts'][20]->post_content === '<p>توضیحات اصلی محصول</p>', 'existing non-empty product post_content must not be overwritten');
assertTrue(get_post_meta(20, '_wp_page_template', true) === 'default', 'product elementor_header_footer must reset to default');
assertTrue(get_post_meta(20, '_elementor_edit_mode', true) === '', 'product _elementor_edit_mode must be removed');

// Empty product post_content should be populated from _elementor_data
$GLOBALS['__es_test_posts'][21] = (object) [
    'ID'           => 21,
    'post_type'    => 'product',
    'post_status'  => 'publish',
    'post_title'   => 'پروژکتور',
    'post_content' => '',
];
$GLOBALS['__es_test_postmeta'][21] = [
    '_elementor_edit_mode' => 'builder',
    '_wp_page_template'    => 'elementor_canvas',
    '_elementor_data'      => json_encode($sampleElementor),
];
$resProd2 = \ErfanSanat\Theme\Admin\ElementorDiagnosticsFixer::fixItem('product', 21);
assertTrue(!empty($resProd2['success']), 'empty product fix should succeed');
assertTrue(str_contains($GLOBALS['__es_test_posts'][21]->post_content, '<h2>عنوان اصلی تست</h2>'), 'empty product post_content should be populated from _elementor_data');

$undoProd2 = \ErfanSanat\Theme\Admin\ElementorDiagnosticsFixer::undoItem('product', 21);
assertTrue(!empty($undoProd2['success']), 'product undo should succeed');
assertTrue($GLOBALS['__es_test_posts'][21]->post_content === '', 'undo must restore empty product post_content');
assertTrue(get_post_meta(21, '_wp_page_template', true) === 'elementor_canvas', 'undo must restore product template');

// 4. Content post (regular page/post/project) fix & undo
resetMockState();
$GLOBALS['__es_test_posts'][30] = (object) [
    'ID'           => 30,
    'post_type'    => 'page',
    'post_status'  => 'publish',
    'post_title'   => 'قوانین و مقررات',
    'post_content' => '',
];
$GLOBALS['__es_test_postmeta'][30] = [
    '_elementor_edit_mode' => 'builder',
    '_wp_page_template'    => 'elementor_header_footer',
    '_elementor_data'      => json_encode($sampleElementor),
];
$resContent = \ErfanSanat\Theme\Admin\ElementorDiagnosticsFixer::fixItem('content_post', 30);
assertTrue(!empty($resContent['success']), 'content_post fix should succeed');
assertTrue(str_contains($GLOBALS['__es_test_posts'][30]->post_content, '<h2>عنوان اصلی تست</h2>'), 'content_post must receive clean HTML in post_content');
assertTrue(get_post_meta(30, '_elementor_edit_mode', true) === '', 'content_post _elementor_edit_mode must be removed');
assertTrue(get_post_meta(30, '_wp_page_template', true) === 'default', 'content_post template must reset to default');

$undoContent = \ErfanSanat\Theme\Admin\ElementorDiagnosticsFixer::undoItem('content_post', 30);
assertTrue(!empty($undoContent['success']), 'content_post undo should succeed');
assertTrue($GLOBALS['__es_test_posts'][30]->post_content === '', 'content_post undo must restore post_content');
assertTrue(get_post_meta(30, '_elementor_edit_mode', true) === 'builder', 'content_post undo must restore edit mode');

// 5. Theme Builder template fix & undo (Elementor Pro + EHF post_type)
resetMockState();
$GLOBALS['__es_test_posts'][40] = (object) [
    'ID'          => 40,
    'post_type'   => 'elementor_library',
    'post_status' => 'publish',
    'post_title'  => 'هدر قدیمی سایت',
];
$GLOBALS['__es_test_options']['elementor_pro_theme_builder_conditions'] = [
    'header' => [
        40 => ['include/general'],
    ],
    'footer' => [
        41 => ['include/general'],
    ],
];
$resTb = \ErfanSanat\Theme\Admin\ElementorDiagnosticsFixer::fixItem('tb_template', 40, [
    'location' => 'header',
    'source'   => 'theme_builder',
]);
assertTrue(!empty($resTb['success']), 'tb_template fix should succeed');
$tbConds = get_option('elementor_pro_theme_builder_conditions', []);
assertTrue(empty($tbConds['header']), 'header condition for template 40 must be removed');
assertTrue(!empty($tbConds['footer'][41]), 'unrelated footer condition must remain intact');
assertTrue($GLOBALS['__es_test_posts'][40]->post_status === 'draft', 'tb_template post_status must transition to draft');

$undoTb = \ErfanSanat\Theme\Admin\ElementorDiagnosticsFixer::undoItem('tb_template', 40, 'header');
assertTrue(!empty($undoTb['success']), 'tb_template undo should succeed');
$tbCondsRestored = get_option('elementor_pro_theme_builder_conditions', []);
assertTrue(!empty($tbCondsRestored['header'][40]), 'tb_template undo must restore condition');
assertTrue($GLOBALS['__es_test_posts'][40]->post_status === 'publish', 'tb_template undo must restore publish status');

// EHF post_type template fix & undo
$GLOBALS['__es_test_posts'][42] = (object) [
    'ID'          => 42,
    'post_type'   => 'elementor-hf',
    'post_status' => 'publish',
    'post_title'  => 'فوتر EHF',
];
$resEhf = \ErfanSanat\Theme\Admin\ElementorDiagnosticsFixer::fixItem('tb_template', 42, [
    'location' => 'type_footer',
    'source'   => 'post_type',
]);
assertTrue(!empty($resEhf['success']) && $GLOBALS['__es_test_posts'][42]->post_status === 'draft', 'EHF template must transition to draft');
$undoEhf = \ErfanSanat\Theme\Admin\ElementorDiagnosticsFixer::undoItem('tb_template', 42, 'type_footer');
assertTrue(!empty($undoEhf['success']) && $GLOBALS['__es_test_posts'][42]->post_status === 'publish', 'EHF undo must restore publish');

// 6. Security & AJAX wiring contracts in ThemeOptions.php
$themeOptionsPhp = file_get_contents($themeRoot . '/inc/Admin/ThemeOptions.php') ?: '';
assertTrue(str_contains($themeOptionsPhp, 'wp_ajax_es_fix_elementor_diag_item'), 'ThemeOptions must register wp_ajax_es_fix_elementor_diag_item');
assertTrue(str_contains($themeOptionsPhp, 'wp_ajax_es_undo_elementor_diag_item'), 'ThemeOptions must register wp_ajax_es_undo_elementor_diag_item');
assertTrue(str_contains($themeOptionsPhp, 'es-diag-fix-btn'), 'ThemeOptions must render .es-diag-fix-btn action buttons');

if (!empty($failures)) {
    fwrite(STDERR, "ElementorDiagnosticsFixerTest FAILED (" . count($failures) . " failure(s)):\n");
    foreach ($failures as $fail) {
        fwrite(STDERR, "  - {$fail}\n");
    }
    exit(1);
}

echo "ElementorDiagnosticsFixerTest PASSED ({$assertions} assertions).\n";
exit(0);
