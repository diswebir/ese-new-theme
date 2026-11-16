<?php
/**
 * Test Suite: Minimal Emerald Pill CTA Style & Phone Label Refinement
 *
 * @package ErfanSanat\Theme\Tests
 */

require_once dirname(__DIR__, 4) . '/wp-load.php';

echo "\n=================================================================\n";
echo "  TEST: MINIMAL EMERALD PILL CTA & PHONE LABEL REFINEMENT        \n";
echo "=================================================================\n\n";

$pass = 0;
$fail = 0;

$check = function(bool $cond, string $tag, string $desc) use (&$pass, &$fail) {
    if ($cond) {
        $pass++;
        echo " [PASS] {$tag}: {$desc}\n";
    } else {
        $fail++;
        echo " [FAIL] {$tag}: {$desc}\n";
    }
};

$themeDir = dirname(__DIR__);

use ErfanSanat\Theme\Admin\OptionsSchema;

$schema = OptionsSchema::getSchema();
$actionsPanel = null;
foreach ($schema['header']['panels'] ?? [] as $panel) {
    if (($panel['id'] ?? '') === 'actions') {
        $actionsPanel = $panel;
        break;
    }
}

// GATE 1: emerald_pill choice exists in header_cta_style
$ctaChoices = $actionsPanel['fields']['header_cta_style']['choices'] ?? [];
$check(
    isset($ctaChoices['emerald_pill']),
    'GATE-1',
    'emerald_pill (سبز کپسولی مینیمال) option added to header_cta_style choices'
);

// GATE 2: header_phone_source sales label does not contain "قربانی"
$phoneChoices = $actionsPanel['fields']['header_phone_source']['choices'] ?? [];
$salesLabel = $phoneChoices['sales'] ?? '';
$check(
    !empty($salesLabel) && !str_contains($salesLabel, 'قربانی'),
    'GATE-2',
    'header_phone_source sales choice label does not contain "آقای قربانی"'
);

// GATE 3: phone_sales field label does not contain "قربانی"
$phoneSalesFieldLabel = $actionsPanel['fields']['phone_sales']['label'] ?? '';
$check(
    !empty($phoneSalesFieldLabel) && !str_contains($phoneSalesFieldLabel, 'قربانی'),
    'GATE-3',
    'phone_sales field label does not contain "آقای قربانی"'
);

// GATE 4: styles.css defines .ese-cta-emerald-pill with soft border-radius (0.75rem / 12px) to match header elements
$cssContent = file_get_contents($themeDir . '/assets/css/styles.css');
$check(
    str_contains($cssContent, '.ese-cta-emerald-pill') !== false &&
    preg_match('/\.ese-cta-emerald-pill\s*\{[^}]*border-radius:\s*(0\.75rem|12px)/s', $cssContent) === 1,
    'GATE-4',
    'styles.css defines .ese-cta-emerald-pill with soft rounded-xl (0.75rem/12px) matching header elements'
);

// GATE 5: site-header.php handles emerald_pill cta style
$headerContent = file_get_contents($themeDir . '/template-parts/header/site-header.php');
$check(
    str_contains($headerContent, 'emerald_pill') !== false &&
    str_contains($headerContent, 'ese-cta-emerald-pill') !== false,
    'GATE-5',
    'site-header.php maps emerald_pill cta style to ese-cta-emerald-pill class'
);

// GATE 6: site-header.php renders emerald_pill correctly
ob_start();
add_filter('pre_option_ese_theme_options', function() {
    return [
        'header_cta_style' => 'emerald_pill',
        'header_cta_text'  => 'استعلام قیمت پروژه',
    ];
});
if (function_exists('es_option')) {
    es_option('__CLEAR_CACHE__');
}
require $themeDir . '/template-parts/header/site-header.php';
$renderedHtml = ob_get_clean();

$check(
    str_contains($renderedHtml, 'ese-cta-emerald-pill') !== false &&
    str_contains($renderedHtml, 'data-cta-style="emerald_pill"') !== false &&
    str_contains($renderedHtml, 'استعلام قیمت پروژه') !== false,
    'GATE-6',
    'site-header.php renders minimal emerald pill button with custom text'
);

echo "\nSummary: {$pass} Passed, {$fail} Failed.\n";

if ($fail > 0) {
    exit(1);
}
exit(0);
