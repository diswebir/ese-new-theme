<?php
/**
 * Elementor & Elementor Pro Compatibility Verification Test Suite.
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

define('ABSPATH', dirname(__DIR__) . '/');

// Minimal WordPress function stubs for isolated unit testing
if (!function_exists('add_action')) {
    function add_action(string $hook, $callback, int $priority = 10, int $args = 1): void {}
}
if (!function_exists('add_filter')) {
    function add_filter(string $hook, $callback, int $priority = 10, int $args = 1): void {}
}
if (!function_exists('add_theme_support')) {
    function add_theme_support(string $feature, $args = null): void {}
}
if (!function_exists('did_action')) {
    function did_action(string $hook): int { return 0; }
}
if (!function_exists('is_admin')) {
    function is_admin(): bool { return false; }
}
if (!function_exists('is_page_template')) {
    $GLOBALS['__es_test_page_template'] = '';
    function is_page_template($template = ''): bool {
        return $GLOBALS['__es_test_page_template'] === $template;
    }
}
if (!function_exists('is_singular')) {
    function is_singular($postTypes = ''): bool { return false; }
}
if (!function_exists('is_front_page')) {
    function is_front_page(): bool { return false; }
}
if (!function_exists('is_page')) {
    function is_page($page = ''): bool { return false; }
}
if (!function_exists('is_cart')) {
    function is_cart(): bool { return false; }
}
if (!function_exists('is_checkout')) {
    function is_checkout(): bool { return false; }
}
if (!function_exists('is_account_page')) {
    function is_account_page(): bool { return false; }
}
if (!function_exists('__')) {
    function __(string $text, string $domain = 'default'): string { return $text; }
}
if (!function_exists('get_option')) {
    function get_option(string $option, $default = false) { return $default; }
}
if (!function_exists('post_type_exists')) {
    function post_type_exists(string $postType): bool { return false; }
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

// 1. Helper functions exist and return safe defaults when Elementor is inactive
assertTrue(function_exists('es_is_elementor_active'), 'es_is_elementor_active() missing');
assertTrue(function_exists('es_is_built_with_elementor'), 'es_is_built_with_elementor() missing');
assertTrue(function_exists('es_is_elementor_preview'), 'es_is_elementor_preview() missing');
assertTrue(function_exists('es_elementor_has_location'), 'es_elementor_has_location() missing');
assertTrue(function_exists('es_elementor_do_location'), 'es_elementor_do_location() missing');

assertTrue(es_is_elementor_active() === false, 'es_is_elementor_active() should be false when Elementor is inactive');
assertTrue(es_is_built_with_elementor(123) === false, 'es_is_built_with_elementor() should be false when inactive');
assertTrue(es_is_elementor_preview() === false, 'es_is_elementor_preview() should be false when inactive');
assertTrue(es_elementor_has_location('header') === false, 'es_elementor_has_location() should be false when inactive');
assertTrue(es_elementor_do_location('header') === false, 'es_elementor_do_location() should be false when inactive');

// 2. Elementor Integration class instantiates & handles body_class / fonts safely
assertTrue(class_exists(\ErfanSanat\Theme\Integrations\Elementor::class), 'Elementor integration class missing');
\ErfanSanat\Theme\Integrations\Elementor::init();

$el = new \ErfanSanat\Theme\Integrations\Elementor();

$GLOBALS['__es_test_page_template'] = '';
$defaultClasses = $el->filterBodyClasses(['custom-class']);
assertTrue(in_array('bg-[#f6f8f7]', $defaultClasses, true), 'Default body_class missing bg-[#f6f8f7]');
assertTrue(in_array('text-[#1e293b]', $defaultClasses, true), 'Default body_class missing text-[#1e293b]');
assertTrue(in_array('antialiased', $defaultClasses, true), 'Default body_class missing antialiased');
assertTrue(in_array('es-has-fixed-header', $defaultClasses, true), 'Default body_class missing es-has-fixed-header');

$GLOBALS['__es_test_page_template'] = 'elementor_canvas';
$canvasClasses = $el->filterBodyClasses(['bg-[#f6f8f7]', 'text-[#1e293b]', 'antialiased', 'es-has-fixed-header', 'elementor-template-canvas']);
assertTrue(!in_array('bg-[#f6f8f7]', $canvasClasses, true), 'elementor_canvas must strip bg-[#f6f8f7]');
assertTrue(!in_array('text-[#1e293b]', $canvasClasses, true), 'elementor_canvas must strip text-[#1e293b]');
assertTrue(!in_array('es-has-fixed-header', $canvasClasses, true), 'elementor_canvas must strip es-has-fixed-header');
assertTrue(!in_array('es-preserve-theme-styles', $canvasClasses, true), 'elementor_canvas must strip es-preserve-theme-styles');
$GLOBALS['__es_test_page_template'] = '';

$groups = $el->registerFontGroups(['system' => 'System']);
$firstKey = array_key_first($groups);
assertTrue($firstKey === 'erfansanat', 'erfansanat font group should be registered first');

$fonts = $el->registerAdditionalFonts([]);
assertTrue(($fonts['Vazirmatn'] ?? '') === 'erfansanat', 'Vazirmatn should be registered under erfansanat font group');

// 3. CSS Cascade & Isolation Contracts
$compatCss = file_get_contents($themeRoot . '/assets/css/elementor-compat.css') ?: '';
assertTrue(str_contains($compatCss, 'body:where(.es-preserve-theme-styles)'), 'elementor-compat.css missing .es-preserve-theme-styles gate');
assertTrue(str_contains($compatCss, 'revert-layer'), 'elementor-compat.css missing revert-layer cascade protection');
assertTrue(str_contains($compatCss, 'overflow-x: clip'), 'elementor-compat.css missing body overflow-x: clip');
assertTrue(str_contains($compatCss, '.elementor-widget-text-editor ul'), 'elementor-compat.css missing Preflight list restoration');
assertTrue(str_contains($compatCss, 'body.elementor-template-full-width.es-has-fixed-header'), 'elementor-compat.css missing full-width fixed-header clearance');

$stylesCss = file_get_contents($themeRoot . '/assets/css/styles.css') ?: '';
assertTrue(!preg_match('/body\s*\{[^}]*overflow-x\s*:\s*hidden/', $stylesCss) && preg_match('/overflow-x\s*:\s*clip/', $stylesCss), 'styles.css should use overflow-x: clip on body');
assertTrue(str_contains($stylesCss, '.ese-prose') && str_contains($stylesCss, ':not(.elementor'), 'styles.css .ese-prose should exclude .elementor descendants');

$wcCss = file_get_contents($themeRoot . '/assets/css/woocommerce-custom.css') ?: '';
assertTrue(str_contains($wcCss, '.ese-product-prose') && str_contains($wcCss, ':not(.elementor'), 'woocommerce-custom.css .ese-product-prose should exclude .elementor descendants');

// 4. Core Theme, AssetManager, DeBloat & ThemeOptions Integration
$themePhp = file_get_contents($themeRoot . '/inc/Core/Theme.php') ?: '';
assertTrue(str_contains($themePhp, 'Integrations\Elementor::init()'), 'Theme.php must initialize Integrations\Elementor::init()');

$assetPhp = file_get_contents($themeRoot . '/inc/Core/AssetManager.php') ?: '';
assertTrue(str_contains($assetPhp, 'elementor-compat.css'), 'AssetManager.php must enqueue elementor-compat.css');

$debloatPhp = file_get_contents($themeRoot . '/inc/Core/DeBloat.php') ?: '';
assertTrue(str_contains($debloatPhp, 'es_is_elementor_preview') && str_contains($debloatPhp, 'pageHasWooCommerceWidgets'), 'DeBloat.php must guard WooCommerce assets for Elementor');

$optionsPhp = file_get_contents($themeRoot . '/inc/Admin/ThemeOptions.php') ?: '';
assertTrue(str_contains($optionsPhp, 'elementor_preserve_theme_styles'), 'ThemeOptions.php missing elementor_preserve_theme_styles');
assertTrue(str_contains($optionsPhp, 'elementor_protect_managed_pages'), 'ThemeOptions.php missing elementor_protect_managed_pages');
assertTrue(str_contains($optionsPhp, 'elementor_show_legacy_diagnostics'), 'ThemeOptions.php missing elementor_show_legacy_diagnostics');

// 5. Template Theme Builder & Fallback Contracts
$templateLocationChecks = [
    'header.php'          => "es_elementor_do_location('header')",
    'footer.php'          => "es_elementor_do_location('footer')",
    'page.php'            => "es_elementor_do_location('single')",
    'single.php'          => "es_elementor_do_location('single')",
    'single-projects.php' => "es_elementor_do_location('single')",
    '404.php'             => "es_elementor_do_location('single')",
    'archive.php'         => "es_elementor_do_location('archive')",
    'home.php'            => "es_elementor_do_location('archive')",
    'category.php'        => "es_elementor_do_location('archive')",
    'search.php'          => "es_elementor_do_location('archive')",
    'archive-projects.php'=> "es_elementor_do_location('archive')",
    'index.php'           => 'es_elementor_do_location(',
];

foreach ($templateLocationChecks as $file => $needle) {
    $src = file_get_contents($themeRoot . '/' . $file) ?: '';
    assertTrue(str_contains($src, $needle), "{$file} missing {$needle}");
}

$pagePhp = file_get_contents($themeRoot . '/page.php') ?: '';
assertTrue(str_contains($pagePhp, 'entry-title'), 'page.php missing .entry-title on h1');
assertTrue(str_contains($pagePhp, 'es_is_built_with_elementor'), 'page.php missing es_is_built_with_elementor check');

$headerPhp = file_get_contents($themeRoot . '/header.php') ?: '';
assertTrue(str_contains($headerPhp, '<body <?php body_class(); ?>>'), 'header.php should delegate default body classes to body_class filter');
assertTrue(str_contains($headerPhp, 'elementor_canvas'), 'header.php should guard ambient blobs and header on elementor_canvas');

$wcSinglePhp = file_get_contents($themeRoot . '/woocommerce/single-product.php') ?: '';
assertTrue(str_contains($wcSinglePhp, "es_elementor_do_location('single')"), 'woocommerce/single-product.php must support es_elementor_do_location(single)');

$wcArchivePhp = file_get_contents($themeRoot . '/woocommerce/archive-product.php') ?: '';
assertTrue(str_contains($wcArchivePhp, "es_elementor_do_location('archive')"), 'woocommerce/archive-product.php must support es_elementor_do_location(archive)');

$singleProjPhp = file_get_contents($themeRoot . '/single-projects.php') ?: '';
assertTrue(str_contains($singleProjPhp, '!is_admin() && !is_preview()'), 'single-projects.php must guard view counter against admin/preview');

if (!empty($failures)) {
    fwrite(STDERR, "ElementorCompatibilityTest FAILED (" . count($failures) . " failure(s)):\n");
    foreach ($failures as $fail) {
        fwrite(STDERR, "  - {$fail}\n");
    }
    exit(1);
}

echo "ElementorCompatibilityTest PASSED ({$assertions} assertions).\n";
exit(0);
