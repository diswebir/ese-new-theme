<?php
/**
 * Font Management & Portable Typography System Test Suite (TDD).
 *
 * @package ErfanSanat\Theme
 */

declare(strict_types=1);

require_once dirname(__DIR__, 4) . '/wp-load.php';

use ErfanSanat\Theme\Core\FontManager;
use ErfanSanat\Theme\Core\AssetManager;
use ErfanSanat\Theme\Admin\OptionsSchema;
use ErfanSanat\Theme\Admin\ThemeOptions;

$passed = 0;
$failed = 0;

function assertFontTest(string $gate, bool $condition, string $detail = ''): void {
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "  [PASS] {$gate}\n";
    } else {
        $failed++;
        echo "  [FAIL] {$gate}" . ($detail !== '' ? " — {$detail}" : '') . "\n";
    }
}

echo "Running Font Management & Portable Typography System Tests...\n\n";

$themeDir = dirname(__DIR__);

// 1. No hardcoded domain or file:/// font URLs in CSS or core PHP files
$scanFiles = array_merge(
    glob($themeDir . '/assets/css/*.css') ?: [],
    [$themeDir . '/header.php', $themeDir . '/functions.php']
);
$incIter = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($themeDir . '/inc'));
foreach ($incIter as $fileInfo) {
    if ($fileInfo->isFile() && $fileInfo->getExtension() === 'php') {
        $scanFiles[] = $fileInfo->getPathname();
    }
}

$hardcodedFound = [];
foreach ($scanFiles as $fPath) {
    $content = file_get_contents($fPath);
    if ($content === false) {
        continue;
    }
    if (preg_match('/file:\/\/\/|https?:\/\/ese-new-theme\.test\/wp-content\/themes\/ese-new-theme\/assets\/fonts/i', $content)) {
        $hardcodedFound[] = str_replace($themeDir . DIRECTORY_SEPARATOR, '', $fPath);
    }
}
assertFontTest(
    'FMT-01: No hardcoded local domain or file:/// font URLs in CSS or PHP files',
    empty($hardcodedFound),
    implode(', ', $hardcodedFound)
);

// 2. assets/css/fonts.css exists with relative paths & styles.css has no duplicate @font-face
$fontsCssPath = $themeDir . '/assets/css/fonts.css';
$fontsCss     = file_exists($fontsCssPath) ? (string) file_get_contents($fontsCssPath) : '';
$stylesCss    = (string) file_get_contents($themeDir . '/assets/css/styles.css');

assertFontTest(
    'FMT-02: assets/css/fonts.css exists and declares relative Vazirmatn @font-face rules with unicode-range',
    $fontsCss !== ''
        && str_contains($fontsCss, "../fonts/vazirmatn-arabic.woff2")
        && str_contains($fontsCss, "../fonts/vazirmatn-latin.woff2")
        && str_contains($fontsCss, "../fonts/vazirmatn-latin-ext.woff2")
        && str_contains($fontsCss, "unicode-range"),
    'fonts.css missing or incomplete'
);

assertFontTest(
    'FMT-03: assets/css/styles.css no longer contains duplicate @font-face declarations',
    !str_contains($stylesCss, '@font-face'),
    'styles.css still contains @font-face'
);

// 3. FontManager class & portable path methods
$fmExists = class_exists(FontManager::class);
assertFontTest('FMT-04: ErfanSanat\\Theme\\Core\\FontManager class exists', $fmExists);

if ($fmExists) {
    $portableTheme = FontManager::toPortableFontPath('http://ese-new-theme.test/wp-content/themes/ese-new-theme/assets/fonts/custom/iransans/iransans.woff2');
    assertFontTest(
        'FMT-05: toPortableFontPath converts full theme font URL to relative assets/fonts/...',
        $portableTheme === 'assets/fonts/custom/iransans/iransans.woff2',
        "Got: {$portableTheme}"
    );

    $rejectedFile = FontManager::toPortableFontPath('file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/assets/fonts/vazirmatn-arabic.woff2');
    assertFontTest(
        'FMT-06: toPortableFontPath normalizes or rejects file:/// URLs safely',
        !str_contains($rejectedFile, 'file:///'),
        "Got: {$rejectedFile}"
    );

    $rejectedTraversal = FontManager::toPortableFontPath('assets/fonts/../../wp-config.php');
    assertFontTest(
        'FMT-07: toPortableFontPath blocks directory traversal (..)',
        $rejectedTraversal === '',
        "Got: {$rejectedTraversal}"
    );

    $resolved = FontManager::resolveFontUrl('http://old-host.test/wp-content/themes/ese-new-theme/assets/fonts/vazirmatn-arabic.woff2');
    assertFontTest(
        'FMT-08: resolveFontUrl heals legacy domain font URL to current get_theme_file_uri()',
        str_starts_with($resolved, get_theme_file_uri('assets/fonts/vazirmatn-arabic.woff2')),
        "Got: {$resolved}"
    );

    $dirtyCss = "
        @font-face {
            font-family: 'Vazirmatn';
            src: url('http://old-legacy-host.example/wp-content/themes/ese-new-theme/assets/fonts/vazirmatn-arabic.woff2') format('woff2'),
                 url('file:///c:/laragon/www/ese-new-theme/wp-content/themes/ese-new-theme/assets/fonts/vazirmatn-arabic.woff2') format('woff2');
        }
    ";
    $cleanedCss = FontManager::normalizeLegacyFontUrlsInCss($dirtyCss);
    assertFontTest(
        'FMT-09: normalizeLegacyFontUrlsInCss removes file:/// and rewrites legacy host URLs',
        !str_contains($cleanedCss, 'file:///')
            && !str_contains($cleanedCss, 'old-legacy-host.example')
            && str_contains($cleanedCss, get_theme_file_uri('assets/fonts/vazirmatn-arabic.woff2')),
        $cleanedCss
    );

    // Binary validation tests
    $tmpDir = sys_get_temp_dir();
    $validWoff2 = $tmpDir . '/es_test_valid_' . uniqid() . '.woff2';
    $fakeWoff2  = $tmpDir . '/es_test_fake_' . uniqid() . '.woff2';
    $validWoff  = $tmpDir . '/es_test_valid_' . uniqid() . '.woff';
    $validTtf   = $tmpDir . '/es_test_valid_' . uniqid() . '.ttf';

    file_put_contents($validWoff2, "wOF2\x00\x01\x00\x00" . str_repeat("\x00", 32));
    file_put_contents($fakeWoff2, "<?php echo 'hacked'; ?>");
    file_put_contents($validWoff, "wOFF\x00\x01\x00\x00" . str_repeat("\x00", 32));
    file_put_contents($validTtf, "\x00\x01\x00\x00\x00\x0c" . str_repeat("\x00", 32));

    $v1 = FontManager::validateFontBinary($validWoff2, 'woff2');
    $v2 = FontManager::validateFontBinary($fakeWoff2, 'woff2');
    $v3 = FontManager::validateFontBinary($validWoff, 'woff');
    $v4 = FontManager::validateFontBinary($validTtf, 'ttf');

    @unlink($validWoff2);
    @unlink($fakeWoff2);
    @unlink($validWoff);
    @unlink($validTtf);

    assertFontTest(
        'FMT-10: validateFontBinary accepts valid WOFF2/WOFF/TTF and rejects fake PHP payload',
        $v1 && !$v2 && $v3 && $v4,
        "v1=" . ($v1 ? 'T' : 'F') . " v2=" . ($v2 ? 'T' : 'F') . " v3=" . ($v3 ? 'T' : 'F') . " v4=" . ($v4 ? 'T' : 'F')
    );

    // Custom @font-face generation (Variable + Static multi-weight)
    $mockOptions = [
        'font_display_mode' => 'swap',
        'custom_fonts'      => [
            [
                'slug'   => 'iransans-vf',
                'label'  => 'ایران‌سنس متغیر',
                'family' => 'IRANSansXV',
                'mode'   => 'variable',
                'files'  => [
                    'variable' => [
                        'woff2' => 'assets/fonts/custom/iransans-vf/iransans-vf.woff2',
                    ],
                ],
            ],
            [
                'slug'   => 'yekan-bakh',
                'label'  => 'یکان بخ',
                'family' => 'YekanBakh',
                'mode'   => 'static',
                'files'  => [
                    '400' => ['woff2' => 'assets/fonts/custom/yekan-bakh/yekan-400.woff2'],
                    '700' => ['woff2' => 'assets/fonts/custom/yekan-bakh/yekan-700.woff2'],
                    '900' => ['ttf'   => 'assets/fonts/custom/yekan-bakh/yekan-900.ttf'],
                ],
            ],
        ],
    ];

    $facesCss = FontManager::buildCustomFontFacesCss($mockOptions);
    assertFontTest(
        'FMT-11: buildCustomFontFacesCss generates valid @font-face for both variable and static multi-weight fonts',
        str_contains($facesCss, "font-family: 'IRANSansXV'")
            && str_contains($facesCss, 'font-weight: 100 900')
            && str_contains($facesCss, "font-family: 'YekanBakh'")
            && str_contains($facesCss, 'font-weight: 400')
            && str_contains($facesCss, 'font-weight: 700')
            && str_contains($facesCss, 'font-weight: 900')
            && str_contains($facesCss, "format('truetype')"),
        $facesCss
    );

    // Selector sanitization against CSS injection
    $goodSel = FontManager::sanitizeCssSelectorList('.hero-title, #promo-box > h2');
    $badSel1 = FontManager::sanitizeCssSelectorList('.evil { background: red; }');
    $badSel2 = FontManager::sanitizeCssSelectorList('body</style><script>alert(1)</script>');
    $badSel3 = FontManager::sanitizeCssSelectorList('@import url(evil.css)');
    assertFontTest(
        'FMT-12: sanitizeCssSelectorList permits valid selectors and blocks CSS/HTML injection',
        $goodSel === '.hero-title, #promo-box > h2' && $badSel1 === '' && $badSel2 === '' && $badSel3 === '',
        "good={$goodSel} bad1={$badSel1} bad2={$badSel2} bad3={$badSel3}"
    );

    // Frontend typography CSS tokens & section/custom rules
    $typoCss = FontManager::buildFrontendTypographyCss(array_merge($mockOptions, [
        'font_family'         => 'IRANSansXV',
        'heading_font_family' => 'YekanBakh',
        'heading_font_weight' => '800',
        'nav_font_family'     => 'YekanBakh',
        'button_font_family'  => 'IRANSansXV',
        'shop_font_family'    => 'YekanBakh',
        'price_font_family'   => 'IRANSansXV',
        'prose_font_family'   => 'IRANSansXV',
        'footer_font_family'  => 'YekanBakh',
        'mono_font_family'    => 'system',
        'font_tabular_nums'   => '1',
        'custom_font_rules'   => [
            [
                'enabled'     => '1',
                'label'       => 'تیتر بنر',
                'selector'    => '.hero-title, .promo-badge',
                'font_family' => 'YekanBakh',
                'font_weight' => '800',
                'font_size'   => '2rem',
                'line_height' => '1.4',
                'important'   => '1',
            ],
            [
                'enabled'     => '1',
                'label'       => 'تست مخرب',
                'selector'    => '.bad { color: red; }',
                'font_family' => 'YekanBakh',
            ],
        ],
    ]));

    assertFontTest(
        'FMT-13: buildFrontendTypographyCss emits section CSS variables, tabular-nums, and sanitized custom selector rules',
        str_contains($typoCss, '--es-font-body:')
            && str_contains($typoCss, '--es-font-heading:')
            && str_contains($typoCss, '--es-font-nav:')
            && str_contains($typoCss, '--es-font-button:')
            && str_contains($typoCss, '--es-font-shop:')
            && str_contains($typoCss, '--es-font-price:')
            && str_contains($typoCss, '--es-font-prose:')
            && str_contains($typoCss, '--es-font-footer:')
            && str_contains($typoCss, '--es-font-mono:')
            && str_contains($typoCss, 'tabular-nums')
            && str_contains($typoCss, '.hero-title, .promo-badge')
            && str_contains($typoCss, '!important')
            && !str_contains($typoCss, '.bad'),
        $typoCss
    );

    // Smart Preload items
    $preloadCustom = FontManager::getPreloadFontItems(array_merge($mockOptions, [
        'font_family'               => 'IRANSansXV',
        'heading_font_family'       => 'inherit',
        'perf_preload_fonts'        => '1',
        'perf_preload_latin_subset' => '1',
    ]));
    $preloadSystem = FontManager::getPreloadFontItems([
        'font_family'        => 'system',
        'perf_preload_fonts' => '1',
    ]);
    assertFontTest(
        'FMT-14: getPreloadFontItems preloads active custom woff2 and returns empty for system font',
        count($preloadCustom) === 1
            && str_contains($preloadCustom[0], 'iransans-vf.woff2')
            && empty($preloadSystem),
        'Custom count=' . count($preloadCustom) . ', System count=' . count($preloadSystem)
    );
}

// 4. Schema structure check
$schema = OptionsSchema::getSchema();
$hasTypoTab = isset($schema['typography']) && is_array($schema['typography']);
$typoPanels = $schema['typography']['panels'] ?? [];
$panelIds   = array_map(static fn(array $p): string => (string) ($p['id'] ?? ''), $typoPanels);
$defaults   = OptionsSchema::getDefaults();

assertFontTest(
    'FMT-15: OptionsSchema defines top-level typography tab with 4 subpanels and preserves font_family/base_font_size defaults',
    $hasTypoTab
        && $panelIds === ['font_library', 'section_typography', 'custom_selectors', 'font_performance']
        && isset($defaults['font_family'], $defaults['base_font_size'], $defaults['custom_fonts'], $defaults['custom_font_rules']),
    'Panels: ' . implode(',', $panelIds)
);

// 5. ThemeOptions AJAX & Font Library rendering check
$toReflection = new ReflectionClass(ThemeOptions::class);
$hasUploadMethod = $toReflection->hasMethod('handleAjaxUploadCustomFont');
$hasDeleteMethod = $toReflection->hasMethod('handleAjaxDeleteCustomFont');

if (function_exists('wp_set_current_user')) {
    $admins = get_users(['role' => 'administrator', 'number' => 1, 'fields' => 'ID']);
    if (!empty($admins)) {
        wp_set_current_user((int) $admins[0]);
    }
}

$adminHtml = '';
if (function_exists('current_user_can') && current_user_can('manage_options')) {
    ob_start();
    $themeOptions = new ThemeOptions();
    $themeOptions->renderDashboardView();
    $adminHtml = (string) ob_get_clean();
}

assertFontTest(
    'FMT-16: ThemeOptions provides AJAX font upload/delete handlers and renders Font Studio UI',
    $hasUploadMethod && $hasDeleteMethod
        && str_contains($adminHtml, 'es-font-studio')
        && str_contains($adminHtml, 'es-font-upload-form'),
    'UploadMethod=' . ($hasUploadMethod ? 'Y' : 'N') . ' DeleteMethod=' . ($hasDeleteMethod ? 'Y' : 'N') . ' AdminHtmlLen=' . strlen($adminHtml)
);

echo "\nSummary: {$passed} Passed, {$failed} Failed.\n";
exit($failed === 0 ? 0 : 1);
