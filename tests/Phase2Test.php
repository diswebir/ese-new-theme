<?php
/**
 * Phase 2 Automated Verification Tests.
 *
 * Verifies:
 * - BUG-CORE-09: Section toggles work without custom sort order
 * - BUG-ARCH-07: Schema matches 15 real sections
 * - BUG-INT-25: Singles tab exists with all single page controls
 * - BUG-WOO-10: Shop archive title & description precedence
 * - BUG-UI-20: Header branding & topbar dynamic control
 * - BUG-DATA-18: Branches address consistency & repeater binding
 * - BUG-ARCH-08: Homepage templates dynamic es_opt bindings
 */

// Mock WordPress environment if not already loaded
if (!defined('ABSPATH')) {
    define('ABSPATH', __DIR__ . '/../');
}

$mockOptions = [];

if (!function_exists('get_option')) {
    function get_option($key, $default = false) {
        global $mockOptions;
        return $mockOptions[$key] ?? $default;
    }
}

if (!function_exists('update_option')) {
    function update_option($key, $val) {
        global $mockOptions;
        $mockOptions[$key] = $val;
        return true;
    }
}

if (!function_exists('__')) {
    function __($s, $d = '') { return $s; }
}
if (!function_exists('_e')) {
    function _e($s, $d = '') { echo $s; }
}
if (!function_exists('esc_html_e')) {
    function esc_html_e($s, $d = '') { echo htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8'); }
}
if (!function_exists('esc_html')) {
    function esc_html($s) { return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8'); }
}
if (!function_exists('esc_attr')) {
    function esc_attr($s) { return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8'); }
}
if (!function_exists('esc_url')) {
    function esc_url($s) { return filter_var($s, FILTER_SANITIZE_URL); }
}
if (!function_exists('home_url')) {
    function home_url($p = '') { return 'https://example.com' . $p; }
}
if (!function_exists('wp_kses_post')) {
    function wp_kses_post($s) { return $s; }
}

require_once __DIR__ . '/../inc/Helpers.php';
require_once __DIR__ . '/../inc/Admin/OptionsSchema.php';
require_once __DIR__ . '/../inc/Admin/SectionManager.php';

use ErfanSanat\Theme\Admin\OptionsSchema;
use ErfanSanat\Theme\Admin\SectionManager;

$passed = 0;
$total = 0;

function assertTest($cond, $msg) {
    global $passed, $total;
    $total++;
    if ($cond) {
        $passed++;
        echo "[PASS] $msg\n";
    } else {
        echo "[FAIL] $msg\n";
    }
}

echo "========================================\n";
echo "Starting Phase 2 Verification Suite\n";
echo "========================================\n\n";

// 1. BUG-CORE-09: Section toggles without custom sort order
global $mockOptions;
$mockOptions = [];
es_clear_options_cache();
// Disabling hero section without touching home_sections_order
$mockOptions['ese_theme_options'] = [
    'section_hero_enabled' => 0,
    'section_clients_enabled' => 0,
];
$active = SectionManager::getActiveSections();
assertTest(!isset($active['hero']), "BUG-CORE-09: Disabled hero section is excluded when order is empty");
assertTest(!isset($active['clients']), "BUG-CORE-09: Disabled clients section is excluded when order is empty");
assertTest(isset($active['timeline']), "BUG-CORE-09: Other enabled sections (e.g. timeline) remain active");

// 2. BUG-ARCH-07: Schema matches 15 real sections
$schema = OptionsSchema::getSchema();
$homePanels = $schema['home_content']['panels'];
assertTest(count($homePanels) === 15, "BUG-ARCH-07: home_content has exactly 15 panels");
$panelTitles = array_map(fn($p) => $p['title'], $homePanels);
$hasHero = false;
$hasBranches = false;
$hasDeadVideo = false;
foreach ($panelTitles as $t) {
    if (str_contains($t, 'Hero')) $hasHero = true;
    if (str_contains($t, 'Branches')) $hasBranches = true;
    if (str_contains($t, 'Video') || str_contains($t, 'Arya') || str_contains($t, 'FAQ')) $hasDeadVideo = true;
}
assertTest($hasHero && $hasBranches, "BUG-ARCH-07: Panels include real sections Hero and Branches");
assertTest(!$hasDeadVideo, "BUG-ARCH-07: Dead panels (Video, Arya, FAQ) are removed");

// 3. BUG-INT-25: Singles tab in Schema
assertTest(isset($schema['singles']), "BUG-INT-25: 'singles' tab exists in OptionsSchema");
$singlesPanels = $schema['singles']['panels'] ?? [];
$hasProduct = false;
$hasProject = false;
$hasArchive = false;
foreach ($singlesPanels as $sp) {
    if (str_contains($sp['title'], 'Single Product')) $hasProduct = true;
    if (str_contains($sp['title'], 'Single Project')) $hasProject = true;
    if (str_contains($sp['title'], 'Projects Archive')) $hasArchive = true;
}
assertTest($hasProduct && $hasProject && $hasArchive, "BUG-INT-25: Singles tab contains Single Product, Single Project, and Archive Project panels");

// 4. BUG-WOO-10: Shop archive title precedence
$shopArchiveContent = file_get_contents(__DIR__ . '/../woocommerce/archive-product.php');
assertTest(str_contains($shopArchiveContent, "es_opt('shop_archive_title'"), "BUG-WOO-10: archive-product.php references shop_archive_title");
assertTest(str_contains($shopArchiveContent, "es_opt('shop_archive_desc'"), "BUG-WOO-10: archive-product.php references shop_archive_desc");

// 5. BUG-UI-20: Header branding and topbar dynamic control
$headerContent = file_get_contents(__DIR__ . '/../template-parts/header/site-header.php');
assertTest(str_contains($headerContent, "es_is_on('topbar_enable', true)"), "BUG-UI-20: Topbar wrapped in es_is_on('topbar_enable', true)");
assertTest(str_contains($headerContent, "es_opt('logo_image'"), "BUG-UI-20: Header checks logo_image");
assertTest(str_contains($headerContent, "es_opt('logo_width'"), "BUG-UI-20: Header applies logo_width");
assertTest(str_contains($headerContent, "es_opt('logo_text'"), "BUG-UI-20: Header fallbacks to logo_text");
assertTest(str_contains($headerContent, "es_opt('site_title'"), "BUG-UI-20: Header renders dynamic site_title");
assertTest(str_contains($headerContent, "es_clean_phone"), "BUG-UI-20: Mobile drawer uses es_clean_phone for phone link");

// 6. BUG-DATA-18: Branches address consistency
$branchesContent = file_get_contents(__DIR__ . '/../template-parts/home/section-branches-info.php');
assertTest(!str_contains($branchesContent, 'شهرک صنعتی جی'), "BUG-DATA-18: Contradictory 'شهرک صنعتی جی' removed from branches section");
assertTest(str_contains($branchesContent, "es_opt('address_factory'"), "BUG-DATA-18: Branches section binds to address_factory");
assertTest(str_contains($branchesContent, "es_rows('branches')"), "BUG-DATA-18: Branches section binds to repeater branches");

// 7. BUG-ARCH-08: Homepage sections bound to es_opt
$checkTemplates = [
    'section-projects-filter.php'   => 'projects_filter_',
    'section-projects-grid.php'     => 'urban_',
    'section-features.php'          => 'features_',
    'section-timeline.php'          => 'timeline_',
    'section-products-featured.php' => 'featured_',
    'section-products-catalog.php'  => 'catalog_',
    'section-services.php'          => 'services_',
    'section-standards.php'         => 'standards_',
    'section-clients.php'           => 'clients_',
    'section-blog-preview.php'      => 'blog_',
];

$allBound = true;
foreach ($checkTemplates as $file => $keyPrefix) {
    $c = file_get_contents(__DIR__ . '/../template-parts/home/' . $file);
    if (!str_contains($c, "es_opt('{$keyPrefix}")) {
        $allBound = false;
        echo "[DEBUG FAIL] $file does not contain es_opt('{$keyPrefix}')\n";
    }
}
assertTest($allBound, "BUG-ARCH-08: All 10 homepage sections are properly bound to es_opt");

echo "\n========================================\n";
echo "Phase 2 Suite Results: $passed / $total passed\n";
echo "========================================\n";

if ($passed === $total) {
    exit(0);
} else {
    exit(1);
}
