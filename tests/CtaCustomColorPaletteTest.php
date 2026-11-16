<?php
/**
 * Test Suite: Custom CTA Color Palette & Live Header Rendering
 */

require_once dirname(__DIR__, 4) . '/wp-load.php';

use ErfanSanat\Theme\Admin\OptionsSchema;

echo "\n=================================================================\n";
echo "  TEST: CUSTOM CTA COLOR PALETTE & LIVE HEADER RENDERING          \n";
echo "=================================================================\n\n";

$passed = 0;
$failed = 0;

function assertCheck($cond, $id, $msg) {
    global $passed, $failed;
    if ($cond) {
        echo " [PASS] $id: $msg\n";
        $passed++;
    } else {
        echo " [FAIL] $id: $msg\n";
        $failed++;
    }
}

$schema = OptionsSchema::getSchema();
$actionsFields = $schema['header']['panels'][2]['fields'] ?? [];

// 1. Schema has custom choice in header_cta_style
$ctaChoices = $actionsFields['header_cta_style']['choices'] ?? [];
assertCheck(isset($ctaChoices['custom']), 'GATE-1', "header_cta_style choices includes 'custom' option");

// 2. Schema has 3 color fields: header_cta_bg_color, header_cta_text_color, header_cta_icon_color
assertCheck(isset($actionsFields['header_cta_bg_color']) && $actionsFields['header_cta_bg_color']['type'] === 'color', 'GATE-2', "header_cta_bg_color exists with type 'color'");
assertCheck(isset($actionsFields['header_cta_text_color']) && $actionsFields['header_cta_text_color']['type'] === 'color', 'GATE-3', "header_cta_text_color exists with type 'color'");
assertCheck(isset($actionsFields['header_cta_icon_color']) && $actionsFields['header_cta_icon_color']['type'] === 'color', 'GATE-4', "header_cta_icon_color exists with type 'color'");

// 3. Defaults check
$defaults = OptionsSchema::getDefaults();
assertCheck(isset($defaults['header_cta_bg_color']), 'GATE-5', "header_cta_bg_color has default value defined");
assertCheck(isset($defaults['header_cta_text_color']), 'GATE-6', "header_cta_text_color has default value defined");
assertCheck(isset($defaults['header_cta_icon_color']), 'GATE-7', "header_cta_icon_color has default value defined");

// 4. Test live rendering with custom options using pre_option_ese_theme_options filter
function renderHeaderWithMock(array $mockOptions): string {
    add_filter('pre_option_ese_theme_options', fn() => $mockOptions);
    if (function_exists('es_option')) {
        es_option('__CLEAR_CACHE__');
    }
    
    ob_start();
    require dirname(__DIR__) . '/template-parts/header/site-header.php';
    $output = ob_get_clean();
    
    remove_all_filters('pre_option_ese_theme_options');
    if (function_exists('es_option')) {
        es_option('__CLEAR_CACHE__');
    }
    return $output;
}

$html = renderHeaderWithMock([
    'header_cta_style'      => 'custom',
    'header_cta_bg_color'   => '#2563eb',
    'header_cta_text_color' => '#f8fafc',
    'header_cta_icon_color' => '#93c5fd',
    'header_cta_text'       => 'استعلام ویژه تستی',
    'header_cta_url'        => '/custom-quote/',
]);

// Check if custom styles and colors are applied
assertCheck(str_contains($html, 'data-cta-style="custom"'), 'GATE-8', "CTA button has data-cta-style='custom'");
assertCheck(str_contains($html, '#2563eb'), 'GATE-9', "CTA button contains custom background color #2563eb");
assertCheck(str_contains($html, '#f8fafc'), 'GATE-10', "CTA button contains custom text color #f8fafc");
assertCheck(str_contains($html, '#93c5fd'), 'GATE-11', "CTA button SVG icon contains custom icon color #93c5fd");

echo "\nSummary: $passed Passed, $failed Failed.\n";
exit($failed > 0 ? 1 : 0);
