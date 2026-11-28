<?php
/**
 * Comprehensive Admin Theme Options Full-Wiring, Schema Integrity & Sanitization Test Suite.
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use ErfanSanat\Theme\Admin\OptionsSchema;
use ErfanSanat\Theme\Admin\ThemeOptions;

$passed = 0;
$failed = 0;

function assertWire(bool $cond, string $gate, string $msg): void {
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
$schema    = OptionsSchema::getSchema();
$fieldMap  = OptionsSchema::getFieldMap();
$defaults  = OptionsSchema::getDefaults();
$allFields = array_merge($fieldMap, ThemeOptions::getElementorCompatFieldMap());

// GATE-WIRE-01: Zero duplicate field keys across all tabs & panels
$seenKeys = [];
$dups     = [];
foreach ($schema as $tabId => $tab) {
    foreach ($tab['panels'] ?? [] as $panel) {
        foreach ($panel['fields'] ?? [] as $fKey => $fDef) {
            if (isset($seenKeys[$fKey])) {
                $dups[] = "{$fKey} ({$tabId} vs {$seenKeys[$fKey]})";
            }
            $seenKeys[$fKey] = $tabId;
        }
    }
}
assertWire(empty($dups), 'GATE-WIRE-01', 'Zero duplicate field keys across OptionsSchema (' . implode(', ', $dups) . ')');

// GATE-WIRE-02: getDefaults() includes every sortable embedded toggle key
$missingToggleDefaults = [];
foreach ($fieldMap as $fKey => $fDef) {
    if (($fDef['type'] ?? '') === 'sortable' && !empty($fDef['toggles']) && is_array($fDef['toggles'])) {
        foreach ($fDef['toggles'] as $toggleKey) {
            if (!array_key_exists($toggleKey, $defaults)) {
                $missingToggleDefaults[] = $toggleKey;
            }
        }
    }
}
assertWire(empty($missingToggleDefaults), 'GATE-WIRE-02', 'getDefaults() includes all sortable toggle keys (missing: ' . implode(', ', $missingToggleDefaults) . ')');

// GATE-WIRE-03: 100% Option Wiring Audit across non-test theme PHP files
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($themeRoot, FilesystemIterator::SKIP_DOTS));
$usedKeys = [];
foreach ($it as $file) {
    $path = str_replace('\\', '/', $file->getPathname());
    $rel  = substr($path, strlen(str_replace('\\', '/', $themeRoot)) + 1);
    if (
        str_starts_with($rel, 'tests/')
        || str_starts_with($rel, '.git/')
        || str_starts_with($rel, 'static-mirror/')
        || str_starts_with($rel, '.superpowers/')
        || $file->getExtension() !== 'php'
    ) {
        continue;
    }
    $src = file_get_contents($path) ?: '';
    if ($rel === 'inc/Admin/OptionsSchema.php') {
        continue;
    }
    if ($rel === 'inc/Admin/ThemeOptions.php') {
        if (preg_match_all('/\bes_(?:opt|is_on|option|rows)\(\s*[\'"]([a-zA-Z0-9_\-]+)[\'"]/', $src, $mTO)) {
            foreach ($mTO[1] as $k) {
                $usedKeys[$k] = true;
            }
        }
        continue;
    }
    if (preg_match_all('/[\'"]([a-zA-Z0-9_\-]+)[\'"]/', $src, $mAll)) {
        foreach ($mAll[1] as $lit) {
            if (isset($allFields[$lit])) {
                $usedKeys[$lit] = true;
            }
        }
    }
}

$unwired = [];
foreach ($allFields as $k => $fDef) {
    $type = $fDef['type'] ?? 'text';
    if (in_array($type, ['heading', 'info', 'divider', 'html', 'custom'], true)) {
        continue;
    }
    if (isset($usedKeys[$k])) {
        continue;
    }
    if (preg_match('/^page_url_/', $k)) {
        continue; // dynamically resolved by es_get_page_url()
    }
    if (preg_match('/^(?:about_|licenses_)?section_[a-z0-9_]+_enabled$/', $k)) {
        continue; // dynamically resolved by SectionManager
    }
    if (in_array($k, ['home_sections_order', 'about_sections_order', 'licenses_sections_order'], true)) {
        continue; // dynamically resolved by SectionManager
    }
    $unwired[] = $k;
}
assertWire(empty($unwired), 'GATE-WIRE-03', 'All schema options are wired in theme code (unwired: ' . implode(', ', $unwired) . ')');

// GATE-WIRE-04: Sanitization Matrix across all field types including XSS payloads
$to = new ThemeOptions();
$sanitized = $to->sanitizeOptionsBySchema([
    'back_to_top'        => 'false',
    'logo_width'         => 9999,
    'color_primary'      => 'not-a-hex',
    'custom_css'         => '<style>body{}</style><script>alert(1)</script>.foo{color:red}',
    'contact_map_iframe' => '<script>evil()</script><iframe src="https://maps.google.com" width="100%"></iframe>',
    'contact_stats'      => [
        '__INDEX__' => ['value' => 'X', 'label' => 'Template'],
        '0'         => ['value' => '<b>10</b>', 'label' => 'Lines'],
    ],
    'unknown_bogus_key'  => 'should_be_dropped',
]);
assertWire(($sanitized['back_to_top'] ?? null) === '0', 'GATE-WIRE-04A', 'Toggle sanitizes "false" to "0"');
assertWire(($sanitized['logo_width'] ?? 0) <= 300, 'GATE-WIRE-04B', 'Range/number clamps logo_width to schema max');
assertWire(($sanitized['color_primary'] ?? '') === '#047857', 'GATE-WIRE-04C', 'Invalid hex color falls back to schema default');
assertWire(!str_contains((string) ($sanitized['custom_css'] ?? ''), '<style>'), 'GATE-WIRE-04D', 'custom_css strips <style> breakout tags');
assertWire(!str_contains((string) ($sanitized['contact_map_iframe'] ?? ''), '<script>') && str_contains((string) ($sanitized['contact_map_iframe'] ?? ''), '<iframe'), 'GATE-WIRE-04E', 'contact_map_iframe strips <script> and preserves <iframe>');
assertWire(count($sanitized['contact_stats'] ?? []) === 1 && ($sanitized['contact_stats'][0]['value'] ?? '') === '10', 'GATE-WIRE-04F', 'Repeater drops __INDEX__ and sanitizes subfields');
assertWire(!array_key_exists('unknown_bogus_key', $sanitized), 'GATE-WIRE-04G', 'Unknown keys not in schema are dropped');

// GATE-WIRE-05: Live Render Proof for newly wired options
add_filter('pre_option_ese_theme_options', static fn(): array => [
    'back_to_top'      => '0',
    'grid_overlay'     => '0',
    'ambient_blobs'    => '0',
    'urban_desc'       => 'توضیح تست گرید پروژه‌ها',
    'story_desc_p2'    => 'پاراگراف دوم تست داستان برند',
    'featured_btn_text'=> 'دکمه تست ویترین',
    'featured_btn_url' => '/custom-shop/',
    'catalog_file_url' => 'https://example.test/catalog.pdf',
    'warranty_kicker'  => 'برچسب تست گارانتی',
    'warranty_title'   => 'تیتر تست گارانتی',
    'warranty_desc'    => 'توضیح تست گارانتی',
    'consult_phone'    => '031-12345678',
    'consult_btn_text' => 'دکمه تست مشاوره',
    'consult_btn_url'  => '/custom-consult/',
    'branches_desc'    => 'توضیح تست شعب کارخانه',
    'sales_manager_name' => 'مدیر فروش تست',
]);
if (function_exists('es_clear_options_cache')) {
    es_clear_options_cache();
}

ob_start();
$to->outputFrontendThemeVars();
$varsCss = ob_get_clean();
assertWire(str_contains($varsCss, '.light-dot-grid') && str_contains($varsCss, 'display: none'), 'GATE-WIRE-05A', 'grid_overlay=0 outputs CSS hiding .light-dot-grid');

ob_start();
include $themeRoot . '/template-parts/footer/site-footer.php';
$footerHtml = ob_get_clean();
assertWire(!str_contains($footerHtml, 'data-scroll-top="true"'), 'GATE-WIRE-05B', 'back_to_top=0 hides scroll-to-top button in footer');
assertWire(str_contains($footerHtml, 'مدیر فروش تست'), 'GATE-WIRE-05C', 'sales_manager_name renders in footer');

ob_start();
include $themeRoot . '/template-parts/home/section-products-featured.php';
$featHtml = ob_get_clean();
assertWire(str_contains($featHtml, 'دکمه تست ویترین') && str_contains($featHtml, '/custom-shop/'), 'GATE-WIRE-05D', 'featured_btn_text and featured_btn_url render in section-products-featured');

ob_start();
include $themeRoot . '/template-parts/home/section-products-catalog.php';
$catHtml = ob_get_clean();
assertWire(str_contains($catHtml, 'https://example.test/catalog.pdf'), 'GATE-WIRE-05E', 'catalog_file_url renders in section-products-catalog');

ob_start();
include $themeRoot . '/template-parts/home/section-warranty-support.php';
$warHtml = ob_get_clean();
assertWire(str_contains($warHtml, 'برچسب تست گارانتی') && str_contains($warHtml, 'تیتر تست گارانتی') && str_contains($warHtml, 'توضیح تست گارانتی'), 'GATE-WIRE-05F', 'warranty_kicker/title/desc render in section-warranty-support');

ob_start();
include $themeRoot . '/template-parts/home/section-contact-cta.php';
$ctaHtml = ob_get_clean();
assertWire(str_contains($ctaHtml, '03112345678') && str_contains($ctaHtml, 'دکمه تست مشاوره') && str_contains($ctaHtml, '/custom-consult/'), 'GATE-WIRE-05G', 'consult_phone/btn_text/btn_url render in section-contact-cta');

ob_start();
include $themeRoot . '/template-parts/home/section-branches-info.php';
$brHtml = ob_get_clean();
assertWire(str_contains($brHtml, 'توضیح تست شعب کارخانه'), 'GATE-WIRE-05H', 'branches_desc renders in section-branches-info');

remove_all_filters('pre_option_ese_theme_options');
if (function_exists('es_clear_options_cache')) {
    es_clear_options_cache();
}

echo "\nSummary: {$passed} Passed, {$failed} Failed.\n";
exit($failed > 0 ? 1 : 0);
