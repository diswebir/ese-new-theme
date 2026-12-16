<?php
/**
 * Unit & UI Tests for Conditional Field Visibility Based on Admin Switchers (depends_on).
 *
 * @package ErfanSanat\Theme\Tests
 */

require_once __DIR__ . '/bootstrap.php';

echo "\n=================================================================\n";
echo "  AUDIT: ADMIN FIELD DEPENDENCIES (SWITCHER-BASED VISIBILITY)    \n";
echo "=================================================================\n\n";

$pass = 0;
$fail = 0;

$check = static function (bool $cond, string $tag, string $desc) use (&$pass, &$fail): void {
    if ($cond) {
        $pass++;
        echo " [PASS] {$tag}: {$desc}\n";
    } else {
        $fail++;
        echo " [FAIL] {$tag}: {$desc}\n";
    }
};

require_once dirname(__DIR__) . '/inc/Admin/OptionsSchema.php';
require_once dirname(__DIR__) . '/inc/Admin/FieldRenderer.php';

use ErfanSanat\Theme\Admin\FieldRenderer;
use ErfanSanat\Theme\Admin\OptionsSchema;

$schema  = OptionsSchema::getSchema();
$fieldMap = OptionsSchema::getFieldMap();

// DEP-1: Topbar panel fields depend on topbar_enable (plus nested cta/links dependencies)
$check(
    ($fieldMap['topbar_theme']['depends_on'] ?? null) === 'topbar_enable'
    && ($fieldMap['topbar_badge']['depends_on'] ?? null) === 'topbar_enable'
    && ($fieldMap['topbar_text']['depends_on'] ?? null) === 'topbar_enable'
    && ($fieldMap['topbar_cta_enable']['depends_on'] ?? null) === 'topbar_enable'
    && ($fieldMap['topbar_mobile_enable']['depends_on'] ?? null) === 'topbar_enable'
    && ($fieldMap['topbar_links_enable']['depends_on'] ?? null) === 'topbar_enable'
    && ($fieldMap['topbar_link_text']['depends_on'] ?? null) === ['topbar_enable', 'topbar_cta_enable']
    && ($fieldMap['topbar_link_url']['depends_on'] ?? null) === ['topbar_enable', 'topbar_cta_enable']
    && ($fieldMap['topbar_links_source']['depends_on'] ?? null) === ['topbar_enable', 'topbar_links_enable']
    && ($fieldMap['topbar_custom_links']['depends_on'] ?? null) === ['topbar_enable', 'topbar_links_enable'],
    'DEP-1',
    'Topbar panel wires topbar_enable and nested topbar_cta_enable / topbar_links_enable dependencies'
);

// DEP-2: Other major admin panels wire switcher dependencies cleanly
$check(
    ($fieldMap['header_phone_source']['depends_on'] ?? null) === 'header_show_phone_button'
    && ($fieldMap['search_popular_title']['depends_on'] ?? null) === 'search_popular_tags_enable'
    && ($fieldMap['services_autoplay_speed']['depends_on'] ?? null) === 'services_autoplay'
    && ($fieldMap['blog_btn_text']['depends_on'] ?? null) === 'blog_btn_enabled'
    && ($fieldMap['single_cta_title']['depends_on'] ?? null) === 'single_cta_enabled'
    && ($fieldMap['p404_badge_text']['depends_on'] ?? null) === 'p404_badge_enabled'
    && ($fieldMap['faq_page_search_placeholder']['depends_on'] ?? null) === 'faq_page_search_enabled'
    && ($fieldMap['schema_org_name']['depends_on'] ?? null) === 'schema_enable'
    && ($fieldMap['shop_hide_price_text']['depends_on'] ?? null) === 'shop_hide_prices',
    'DEP-2',
    'All major Admin Options switchers wire depends_on to their subordinate settings'
);

// DEP-3: FieldRenderer outputs data-depends-field and initial es-field--hidden when dependency is OFF
ob_start();
FieldRenderer::renderField(
    'topbar_text',
    ['type' => 'text', 'label' => 'متن پیام اعلان', 'depends_on' => 'topbar_enable', '_deps_active' => false],
    'سلام'
);
$hiddenFieldHtml = (string) ob_get_clean();

ob_start();
FieldRenderer::renderField(
    'topbar_text',
    ['type' => 'text', 'label' => 'متن پیام اعلان', 'depends_on' => 'topbar_enable', '_deps_active' => true],
    'سلام'
);
$visibleFieldHtml = (string) ob_get_clean();

$check(
    str_contains($hiddenFieldHtml, 'data-depends-field="topbar_enable"')
    && str_contains($hiddenFieldHtml, 'es-field--hidden')
    && str_contains($visibleFieldHtml, 'data-depends-field="topbar_enable"')
    && !str_contains($visibleFieldHtml, 'es-field--hidden'),
    'DEP-3',
    'FieldRenderer emits data-depends-field and toggles initial es-field--hidden cleanly without FOUC'
);

// DEP-4: Repeater field wrapper also emits data-depends-field and array dependencies serialize comma-separated
ob_start();
FieldRenderer::renderField(
    'topbar_custom_links',
    ['type' => 'repeater', 'label' => 'لینک‌ها', 'depends_on' => ['topbar_enable', 'topbar_links_enable'], '_deps_active' => false, 'fields' => []],
    []
);
$repeaterHtml = (string) ob_get_clean();
$check(
    str_contains($repeaterHtml, 'data-depends-field="topbar_enable,topbar_links_enable"')
    && str_contains($repeaterHtml, 'es-field--hidden'),
    'DEP-4',
    'Repeater fields also support multi-dependency data-depends-field and initial hidden state'
);

// DEP-5: admin-options.js and admin-options.css implement live dependency evaluation and hidden class
$adminJs  = file_get_contents(dirname(__DIR__) . '/assets/js/admin-options.js') ?: '';
$adminCss = file_get_contents(dirname(__DIR__) . '/assets/css/admin-options.css') ?: '';
$check(
    str_contains($adminJs, 'syncFieldDependencies')
    && str_contains($adminJs, 'data-depends-field')
    && str_contains($adminCss, '.es-field--hidden'),
    'DEP-5',
    'admin-options.js evaluates data-depends-field live and admin-options.css styles .es-field--hidden'
);

// DEP-6: Value-based dependency hides topbar_custom_links when topbar_links_source=wp_menu
ob_start();
FieldRenderer::renderField(
    'topbar_custom_links',
    [
        'type'              => 'repeater',
        'label'             => 'لینک‌ها',
        'depends_on'        => ['topbar_enable', 'topbar_links_enable'],
        'depends_on_values' => ['topbar_links_source' => 'custom'],
        '_deps_active'      => false,
        'fields'            => [],
    ],
    []
);
$valDepHtml = (string) ob_get_clean();

$depsOnValOk = ($fieldMap['topbar_custom_links']['depends_on_values'] ?? null) === ['topbar_links_source' => 'custom']
    && str_contains($valDepHtml, 'data-depends-values=')
    && str_contains($valDepHtml, 'es-field--hidden')
    && str_contains($adminJs, 'data-depends-values');

if (function_exists('wp_set_current_user')) {
    $admins = get_users(['role' => 'administrator', 'number' => 1, 'fields' => 'ID']);
    if (!empty($admins)) {
        wp_set_current_user((int) $admins[0]);
    }
}
$toInstance = new \ErfanSanat\Theme\Admin\ThemeOptions();
add_filter('pre_option_ese_theme_options', static fn(): array => [
    'topbar_enable'       => '1',
    'topbar_links_enable' => '1',
    'topbar_links_source' => 'wp_menu',
]);
es_clear_options_cache();
ob_start();
$_GET['tab']      = 'header';
$_GET['subpanel'] = 'topbar';
$toInstance->renderDashboardView();
$wpMenuDashHtml = (string) ob_get_clean();
remove_all_filters('pre_option_ese_theme_options');
es_clear_options_cache();

$wpMenuHidesRepeater = (bool) preg_match('/<div class="es-field es-field--repeater[^"]*es-field--hidden"[^>]*data-field="topbar_custom_links"/', $wpMenuDashHtml);

add_filter('pre_option_ese_theme_options', static fn(): array => [
    'topbar_enable'       => '1',
    'topbar_links_enable' => '1',
    'topbar_links_source' => 'custom',
]);
es_clear_options_cache();
ob_start();
$toInstance->renderDashboardView();
$customDashHtml = (string) ob_get_clean();
remove_all_filters('pre_option_ese_theme_options');
es_clear_options_cache();

$customShowsRepeater = (bool) preg_match('/<div class="es-field es-field--repeater(?![^"]*es-field--hidden)[^"]*"[^>]*data-field="topbar_custom_links"/', $customDashHtml);

$check(
    $depsOnValOk && $wpMenuHidesRepeater && $customShowsRepeater,
    'DEP-6',
    'depends_on_values hides topbar_custom_links when topbar_links_source=wp_menu and shows it when set to custom'
);

echo "\n=================================================================\n";
printf("  TOTAL: %d PASSED / %d FAILED\n", $pass, $fail);
echo "=================================================================\n\n";

if ($fail > 0) {
    exit(1);
}
