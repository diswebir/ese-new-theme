<?php
/**
 * Test: Hero Visual Style Switcher (Classic vs Liquid Glass) & LED Matrix ESE
 *
 * Verifies:
 * 1. OptionsSchema registers hero_style (classic / liquid_glass) and hero_ese_style (led_matrix / classic).
 * 2. Default rendering preserves classic hero while applying LED matrix ESE (Design 2).
 * 3. Selecting hero_style=liquid_glass renders Liquid Glass S-curve comet SVG, shield kicker icon, and ripple play orb.
 * 4. Selecting hero_ese_style=classic removes the LED matrix modifier class cleanly.
 * 5. Invalid hero_style / hero_ese_style values fall back safely to defaults.
 * 6. theme-components.css and main.js include the required Liquid Glass, comet edge, and LED matrix rules.
 */

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/css-fixtures.php';

use ErfanSanat\Theme\Admin\OptionsSchema;

$passed = 0;
$total  = 15;

function assertHeroVariant(bool $condition, string $label, int &$passed): void
{
    if ($condition) {
        echo " [PASS] {$label}\n";
        $passed++;
    } else {
        echo " [FAIL] {$label}\n";
    }
}

function renderHeroWithOptions(array $override, array $unsetKeys = []): string
{
    $heroTemplatePath = dirname(__DIR__) . '/template-parts/home/section-hero.php';
    $filter = static function ($val) use ($override, $unsetKeys) {
        $base = is_array($val) ? $val : [];
        foreach ($unsetKeys as $uk) {
            unset($base[$uk]);
        }
        return array_merge($base, $override);
    };
    $homeKey    = defined('ES_OPTIONS_HOME_KEY') ? ES_OPTIONS_HOME_KEY : 'ese_theme_options_home';
    $prevGlobal = $GLOBALS['__es_options']['ese_theme_options'] ?? null;
    $prevHome   = $GLOBALS['__es_options'][$homeKey] ?? null;
    if (function_exists('add_filter')) {
        add_filter('option_ese_theme_options', $filter, 999);
        add_filter('option_' . $homeKey, $filter, 999);
    }
    if (!ES_TESTS_WP_LIVE) {
        $GLOBALS['__es_options']['ese_theme_options'] = $override;
        $GLOBALS['__es_options'][$homeKey]            = $override;
    }
    if (function_exists('es_clear_options_cache')) {
        es_clear_options_cache();
    }
    ob_start();
    include $heroTemplatePath;
    $html = (string) ob_get_clean();
    if (function_exists('remove_filter')) {
        remove_filter('option_ese_theme_options', $filter, 999);
        remove_filter('option_' . $homeKey, $filter, 999);
    }
    if (!ES_TESTS_WP_LIVE) {
        if ($prevGlobal === null) {
            unset($GLOBALS['__es_options']['ese_theme_options']);
        } else {
            $GLOBALS['__es_options']['ese_theme_options'] = $prevGlobal;
        }
        if ($prevHome === null) {
            unset($GLOBALS['__es_options'][$homeKey]);
        } else {
            $GLOBALS['__es_options'][$homeKey] = $prevHome;
        }
    }
    if (function_exists('es_clear_options_cache')) {
        es_clear_options_cache();
    }
    return $html;
}

echo "\n--- RUNNING HERO VISUAL STYLE VARIANTS TESTS ---\n";

if (method_exists(OptionsSchema::class, 'clearCache')) {
    OptionsSchema::clearCache();
}
$fieldMap = OptionsSchema::getFieldMap();

// 1. OptionsSchema definitions
$styleField = $fieldMap['hero_style'] ?? null;
$eseField   = $fieldMap['hero_ese_style'] ?? null;
$schemaOk = is_array($styleField)
    && ($styleField['type'] ?? '') === 'select'
    && ($styleField['default'] ?? '') === 'classic'
    && isset($styleField['choices']['classic'], $styleField['choices']['liquid_glass'])
    && is_array($eseField)
    && ($eseField['type'] ?? '') === 'select'
    && ($eseField['default'] ?? '') === 'led_matrix'
    && isset($eseField['choices']['led_matrix'], $eseField['choices']['classic']);

assertHeroVariant(
    $schemaOk,
    'HVS-01: OptionsSchema registers hero_style (classic/liquid_glass) and hero_ese_style (led_matrix/classic)',
    $passed
);

// 2. Default rendering (when hero_style / hero_ese_style are unset): classic hero + LED matrix ESE
$defaultHtml = renderHeroWithOptions(
    ['hero_video_url' => 'https://example.test/teaser.mp4'],
    ['hero_style', 'hero_ese_style']
);
$defaultOk = str_contains($defaultHtml, 'data-hero-style="classic"')
    && str_contains($defaultHtml, 'ese-hero-style--classic')
    && str_contains($defaultHtml, 'ese-hero-ese--led')
    && str_contains($defaultHtml, 'eseCircleTextPath')
    && !str_contains($defaultHtml, 'ese-hero-liquid-svg');

assertHeroVariant(
    $defaultOk,
    'HVS-02: Default hero keeps classic notch & spinning play trigger with LED matrix ESE typography',
    $passed
);

// 3. Liquid Glass mode rendering
$liquidHtml = renderHeroWithOptions([
    'hero_style'     => 'liquid_glass',
    'hero_ese_style' => 'led_matrix',
    'hero_video_url' => 'https://example.test/teaser.mp4',
]);
$liquidOk = str_contains($liquidHtml, 'data-hero-style="liquid_glass"')
    && str_contains($liquidHtml, 'ese-hero-style--liquid')
    && str_contains($liquidHtml, 'ese-hero-liquid-svg')
    && str_contains($liquidHtml, 'ese-hero-liquid-svg__comet')
    && str_contains($liquidHtml, 'ese-hero-liquid-kicker__icon')
    && str_contains($liquidHtml, 'ese-hero-play--liquid')
    && str_contains($liquidHtml, 'ese-hero-play-ripple')
    && str_contains($liquidHtml, 'ese-hero-ese--led')
    && !str_contains($liquidHtml, 'eseCircleTextPath');

assertHeroVariant(
    $liquidOk,
    'HVS-03: hero_style=liquid_glass renders Liquid Glass S-curve comet SVG, shield kicker, ripple play orb, and LED ESE',
    $passed
);

// 4. Classic ESE option disables LED matrix class and canvas hook
$classicEseHtml = renderHeroWithOptions([
    'hero_style'     => 'liquid_glass',
    'hero_ese_style' => 'classic',
]);
$classicEseOk = str_contains($classicEseHtml, 'ese-hero-style--liquid')
    && !str_contains($classicEseHtml, 'ese-hero-ese--led')
    && !str_contains($classicEseHtml, 'data-hero-ese-led="true"')
    && !str_contains($classicEseHtml, 'ese-hero-ese__canvas');

assertHeroVariant(
    $classicEseOk,
    'HVS-04: hero_ese_style=classic renders standard white ESE without LED matrix class or canvas',
    $passed
);

// 5. Invalid values fall back safely
$invalidHtml = renderHeroWithOptions([
    'hero_style'     => 'unknown_mode',
    'hero_ese_style' => 'invalid_ese',
]);
$invalidOk = str_contains($invalidHtml, 'data-hero-style="classic"')
    && str_contains($invalidHtml, 'ese-hero-style--classic')
    && str_contains($invalidHtml, 'ese-hero-ese--led');

assertHeroVariant(
    $invalidOk,
    'HVS-05: Unknown option values safely fall back to classic hero style and led_matrix ESE',
    $passed
);

// 6. CSS & JS hooks exist (including 9-mode LED canvas engine and liquid pill backdrop)
$css    = es_test_storefront_css();
$mainJs = (string) file_get_contents(dirname(__DIR__) . '/assets/js/home-hero.js'); // FE-19c: hero JS split out of main.js
$assetsOk = str_contains($css, '.ese-hero-style--liquid .ese-hero-glass-notch__bg')
    && str_contains($css, '.ese-hero-liquid-svg__comet')
    && str_contains($css, '.ese-hero-play--liquid')
    && str_contains($css, '.ese-hero-ese--led')
    && str_contains($css, '.ese-hero-ese__canvas')
    && str_contains($css, '.ese-hero-ese--led.is-led-ready')
    && str_contains($css, 'rgba(2, 6, 23, 0.48)')
    && str_contains($mainJs, '.ese-hero-liquid-svg')
    && str_contains($mainJs, 'data-hero-liquid-edge')
    && str_contains($mainJs, 'initHeroEseLedMatrix')
    && str_contains($mainJs, 'data-ese-led-mode')
    && str_contains($mainJs, 'MODE_COUNT = 9');

assertHeroVariant(
    $assetsOk,
    'HVS-06: theme-components.css and main.js contain Liquid Glass pill backdrop, comet path sync, ripple play orb, and 9-mode LED canvas engine',
    $passed
);

// 7. Empty / whitespace hero_kicker omits .ese-hero-glass-kicker while keeping title & pill
$noKickerHtml = renderHeroWithOptions([
    'hero_kicker'   => '   ',
    'hero_title_l1' => 'عرفان صنعت',
    'hero_title_l2' => 'تولیدکننده نورپردازی',
]);
$noKickerOk = str_contains($noKickerHtml, 'ese-hero-glass-wrap')
    && !str_contains($noKickerHtml, 'ese-hero-glass-kicker')
    && str_contains($noKickerHtml, 'ese-hero-glass-title')
    && str_contains($noKickerHtml, 'ese-hero-glass-pill')
    && !str_contains($noKickerHtml, '<h1 class="sr-only">');

assertHeroVariant(
    $noKickerOk,
    'HVS-07: Empty/whitespace hero_kicker hides kicker badge while preserving brand title and activity pill',
    $passed
);

// 8. Empty hero_title_l1 omits .ese-hero-glass-title and outputs fallback sr-only H1
$noTitleHtml = renderHeroWithOptions([
    'hero_kicker'   => 'شرکت دانش‌بنیان',
    'hero_title_l1' => '',
    'hero_title_l2' => 'تولیدکننده نورپردازی شهری',
]);
$noTitleOk = str_contains($noTitleHtml, 'ese-hero-glass-wrap')
    && str_contains($noTitleHtml, 'ese-hero-glass-kicker')
    && !str_contains($noTitleHtml, 'ese-hero-glass-title')
    && str_contains($noTitleHtml, 'ese-hero-glass-pill')
    && str_contains($noTitleHtml, '<h1 class="sr-only">تولیدکننده نورپردازی شهری</h1>');

assertHeroVariant(
    $noTitleOk,
    'HVS-08: Empty hero_title_l1 hides notch title and emits fallback <h1 class="sr-only">',
    $passed
);

// 9. Empty hero_title_l2 omits .ese-hero-glass-pill
$noPillHtml = renderHeroWithOptions([
    'hero_kicker'   => 'شرکت دانش‌بنیان',
    'hero_title_l1' => 'عرفان صنعت اصفهان',
    'hero_title_l2' => '',
]);
$noPillOk = str_contains($noPillHtml, 'ese-hero-glass-wrap')
    && str_contains($noPillHtml, 'ese-hero-glass-kicker')
    && str_contains($noPillHtml, 'ese-hero-glass-title')
    && !str_contains($noPillHtml, 'ese-hero-glass-pill');

assertHeroVariant(
    $noPillOk,
    'HVS-09: Empty hero_title_l2 hides activity pill cleanly',
    $passed
);

// 10. All three notch fields empty removes the entire .ese-hero-glass-wrap notch while keeping sr-only H1
$emptyNotchHtml = renderHeroWithOptions([
    'hero_kicker'   => '',
    'hero_title_l1' => '',
    'hero_title_l2' => '',
]);
$emptyNotchOk = !str_contains($emptyNotchHtml, 'ese-hero-glass-wrap')
    && !str_contains($emptyNotchHtml, 'ese-hero-glass-notch')
    && str_contains($emptyNotchHtml, '<h1 class="sr-only">');

assertHeroVariant(
    $emptyNotchOk,
    'HVS-10: Empty kicker, title, and pill remove the entire S-curve notch wrapper and keep <h1 class="sr-only">',
    $passed
);

// 11. LED matrix markup renders data-hero-ese-led and canvas in led_matrix mode
$ledMarkupOk = str_contains($liquidHtml, 'data-hero-ese-led="true"')
    && str_contains($liquidHtml, 'ese-hero-ese__fallback')
    && str_contains($liquidHtml, 'ese-hero-ese__canvas')
    && str_contains($defaultHtml, 'data-hero-ese-led="true"')
    && str_contains($defaultHtml, 'ese-hero-ese__canvas');

assertHeroVariant(
    $ledMarkupOk,
    'HVS-11: led_matrix mode renders data-hero-ese-led, fallback span, and LED canvas in both hero styles',
    $passed
);

// 12. led_matrix renders animated company logo variant; led_ese preserves 9-mode LED ESE word
$ledWordHtml = renderHeroWithOptions([
    'hero_style'     => 'liquid_glass',
    'hero_ese_style' => 'led_ese',
]);
$variantOk = isset($eseField['choices']['led_ese'])
    && str_contains($defaultHtml, 'data-hero-ese-variant="logo"')
    && str_contains($defaultHtml, 'ese-hero-ese--logo')
    && str_contains($defaultHtml, 'aria-label="ESE RFAN"')
    && str_contains($ledWordHtml, 'data-hero-ese-variant="word"')
    && str_contains($ledWordHtml, 'ese-hero-ese--led')
    && str_contains($ledWordHtml, 'aria-label="ESE"')
    && !str_contains($ledWordHtml, 'ese-hero-ese--logo');

assertHeroVariant(
    $variantOk,
    'HVS-12: led_matrix renders animated company logo variant and led_ese preserves LED ESE word option',
    $passed
);

// 13. AssetManager conditionally enqueues hero-logo-led.js and CSS sizes logo container
$assetMgrSrc  = (string) file_get_contents(dirname(__DIR__) . '/inc/Core/AssetManager.php');
$heroLogoPath = dirname(__DIR__) . '/assets/js/hero-logo-led.js';
$heroLogoMin  = dirname(__DIR__) . '/assets/js/hero-logo-led.min.js';
$enqueueLogoOk = str_contains($assetMgrSrc, 'erfansanat-hero-logo-led')
    && str_contains($assetMgrSrc, 'assets/js/hero-logo-led.js')
    && str_contains($assetMgrSrc, "\$heroEseStyle === 'led_matrix'")
    && is_file($heroLogoPath)
    && is_file($heroLogoMin)
    && str_contains($css, '.ese-hero-ese--logo.is-led-ready')
    && str_contains($css, 'aspect-ratio: 88 / 28');

assertHeroVariant(
    $enqueueLogoOk,
    'HVS-13: AssetManager conditionally enqueues hero-logo-led.js (with minified sibling) and CSS sizes logo matrix',
    $passed
);

// 14. hero-logo-led.js contains 88x28 grid and exact 5 kept mode IDs (3, 6, 7, 9, 14) with smooth cross-fade; main.js skips logo variant
$heroLogoJs  = (string) file_get_contents($heroLogoPath);
$expectedIds = [3, 6, 7, 9, 14];
$removedIds  = [2, 4, 10, 11, 13, 23];
$idsOk = str_contains($heroLogoJs, 'GRID_COLS = 88')
    && str_contains($heroLogoJs, 'GRID_ROWS = 28')
    && str_contains($heroLogoJs, 'BLEND_MS = 1800')
    && str_contains($heroLogoJs, 'smootherstep');
foreach ($expectedIds as $mid) {
    if (preg_match('/\{\s*id:\s*' . $mid . '\s*,/', $heroLogoJs) !== 1) {
        $idsOk = false;
    }
}
foreach ($removedIds as $rid) {
    if (preg_match('/\{\s*id:\s*' . $rid . '\s*,/', $heroLogoJs) === 1) {
        $idsOk = false;
    }
}
$mainGuardOk = str_contains($mainJs, 'data-hero-ese-variant')
    && str_contains($mainJs, '=== "logo"')
    && str_contains($mainJs, 'MODE_COUNT = 9');

assertHeroVariant(
    $idsOk && $mainGuardOk,
    'HVS-14: hero-logo-led.js implements 88x28 logo with the 5 kept modes (3,6,7,9,14), 1800ms smootherstep cross-fade, and main.js skips logo variant',
    $passed
);

// 15. hero_ese_style=none hides center brand completely while keeping play button; ripple animation is slowed to 4.4s
$noneEseHtml = renderHeroWithOptions([
    'hero_style'     => 'liquid_glass',
    'hero_ese_style' => 'none',
]);
$noneOk = isset($eseField['choices']['none'])
    && str_contains($assetMgrSrc, "'none'")
    && !str_contains($noneEseHtml, 'data-hero-ese-led')
    && !str_contains($noneEseHtml, 'ese-hero-ese--logo')
    && !str_contains($noneEseHtml, 'ese-hero-ese__prepaint')
    && !str_contains($noneEseHtml, 'ese-hero-ese__canvas')
    && !str_contains($noneEseHtml, 'bottom-[62%]')
    && str_contains($noneEseHtml, 'data-home1-play-trigger="true"')
    && str_contains($css, 'animation: eseHeroPlayRipple 4.4s ease-out infinite;');

assertHeroVariant(
    $noneOk,
    'HVS-15: hero_ese_style=none hides center hero brand cleanly, AssetManager skips logo script, and play ripples run at 4.4s',
    $passed
);

echo "\nResult: {$passed} / {$total} passed.\n";
exit($passed === $total ? 0 : 1);
