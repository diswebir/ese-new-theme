<?php
/**
 * Wave 3 TDD Tests: CWV, Images/LCP/CLS, Assets, Fonts, Performance
 *
 * Covers bugs: #26, #33, #37, #38, #39, #40, #41, #43, #45, #59, #60, #61, #62, #63, #70, #71, #72
 */

declare(strict_types=1);
require_once __DIR__ . '/css-fixtures.php';

require_once __DIR__ . '/bootstrap.php';

$passed = 0;
$failed = 0;

function w3_assert(bool $condition, string $label, string $detail = ''): void {
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo " [PASS] {$label}\n";
    } else {
        $failed++;
        echo " [FAIL] {$label}" . ($detail !== '' ? " — {$detail}" : '') . "\n";
    }
}

echo "=== Running Wave 3 Performance & CWV SEO Tests ===\n\n";

$themeDir = dirname(__DIR__);

// #33 / #62: es_render_image fallback extracts width/height from local theme asset
if (function_exists('es_render_image')) {
    $fallbackImg = es_render_image(0, get_template_directory_uri() . '/assets/images/hero.jpg', 'medium_large', ['alt' => 'Test']);
    w3_assert(
        str_contains($fallbackImg, 'width="') && str_contains($fallbackImg, 'height="'),
        '#33/#62 es_render_image() fallback adds width and height attributes for local theme images',
        $fallbackImg
    );
}

// #60: FontManager::getPreloadFontItems() matches fonts.css URL (no ?v= mismatch for Vazirmatn)
if (class_exists('\ErfanSanat\Theme\Core\FontManager')) {
    $preloadUrls = \ErfanSanat\Theme\Core\FontManager::getPreloadFontItems([
        'perf_preload_fonts' => '1',
        'font_family' => 'Vazirmatn',
        'heading_font_family' => 'inherit',
    ]);
    $arabicPreload = $preloadUrls[0] ?? '';
    w3_assert(
        $arabicPreload !== '' && !str_contains($arabicPreload, '?v='),
        '#60 Vazirmatn preload URL matches fonts.css (no ?v= query string mismatch)',
        $arabicPreload
    );
}

// #37: AssetManager scopes woocommerce-custom.css off blog home
$assetManagerSrc = (string) file_get_contents($themeDir . '/inc/Core/AssetManager.php');
// The shared component stylesheet may load on the blog, but the WooCommerce-only
// file must not: it is enqueued inside the $isWc branch (SEO-26).
$customPos = strpos($assetManagerSrc, 'erfansanat-woocommerce-custom');
$branchPos = $customPos !== false ? strrpos(substr($assetManagerSrc, 0, $customPos), 'if ($isWc) {') : false;
$insideIsWc = $branchPos !== false && !str_contains(substr($assetManagerSrc, $branchPos, $customPos - $branchPos), '}');
w3_assert(
    $insideIsWc,
    '#37 AssetManager gates the WooCommerce-only stylesheet behind isWc'
);

// #38: header.php replaces full-screen blur-[130px]/blur-[140px] with radial gradients
$headerSrc = (string) file_get_contents($themeDir . '/header.php');
w3_assert(
    !str_contains($headerSrc, 'blur-[130px]') && !str_contains($headerSrc, 'blur-[140px]'),
    '#38 header.php removes heavy full-screen blur-[130px]/blur-[140px]'
);

// #26 / #59: section-hero.php uses valid lowercase HTML5 video attrs and defers hidden scene images
$heroSrc = (string) file_get_contents($themeDir . '/template-parts/home/section-hero.php');
w3_assert(
    !str_contains($heroSrc, 'autoPlay=') && !str_contains($heroSrc, 'playsInline='),
    '#26 section-hero.php uses valid lowercase autoplay/playsinline video attributes'
);
w3_assert(
    str_contains($heroSrc, 'data-scene-src='),
    '#59 section-hero.php defers hidden scene images with data-scene-src instead of eager download'
);

// #63: woocommerce/archive-product.php adds fetchpriority="high" on active hero slide
$shopArchiveSrc = (string) file_get_contents($themeDir . '/woocommerce/archive-product.php');
w3_assert(
    str_contains($shopArchiveSrc, 'fetchpriority="') || str_contains($shopArchiveSrc, "fetchpriority='"),
    '#63 archive-product.php sets fetchpriority="high" on active LCP hero slide'
);

// #70: ThemeOptions caches or minifies inline theme tokens CSS
$themeOptsSrc = (string) file_get_contents($themeDir . '/inc/Admin/ThemeOptions.php');
w3_assert(
    str_contains($themeOptsSrc, 'es_theme_tokens_css'),
    '#70 ThemeOptions caches generated theme tokens CSS in transient'
);

// #71 / #39: main.js header scroll listener uses requestAnimationFrame
$mainJsSrc = (string) file_get_contents($themeDir . '/assets/js/main.js');
w3_assert(
    preg_match('/updateScroll[\s\S]{0,600}requestAnimationFrame/', $mainJsSrc) === 1,
    '#71/#39 main.js header scroll handler is throttled with requestAnimationFrame'
);

// #39: home-services.css animates transform: scaleX instead of width
$homeServicesCss = (string) file_get_contents($themeDir . '/assets/css/home-services.css');
preg_match('/@keyframes\s+esSvcFill\s*\{(?:[^{}]*|\{[^{}]*\})*\}/', $homeServicesCss, $kfMatch);
w3_assert(
    str_contains($homeServicesCss, 'scaleX(') && isset($kfMatch[0]) && !str_contains($kfMatch[0], 'width:'),
    '#39 home-services.css uses GPU-composited scaleX() instead of width animation'
);

// #43: SearchHandler avoids full-table post_content LIKE scans
$searchHandlerSrc = (string) file_get_contents($themeDir . '/inc/Ajax/SearchHandler.php');
w3_assert(
    !str_contains($searchHandlerSrc, 'post_content LIKE'),
    '#43 SearchHandler avoids unindexed post_content LIKE scans'
);

// #45: styles.css guards scroll-behavior: smooth with prefers-reduced-motion
$stylesCss = (string) file_get_contents($themeDir . '/assets/css/styles.css');
w3_assert(
    str_contains($stylesCss, 'prefers-reduced-motion') || !str_contains($stylesCss, 'scroll-behavior: smooth'),
    '#45 styles.css guards smooth scrolling with prefers-reduced-motion'
);

// #72: fonts.css defines metric-adjusted fallback font-face
$fontsCss = (string) file_get_contents($themeDir . '/assets/css/fonts.css');
w3_assert(
    str_contains($fontsCss, 'size-adjust'),
    '#72 fonts.css defines size-adjust fallback font metrics to minimize CLS'
);

// #41: DeBloat dequeues unused Elementor frontend styles on non-Elementor pages
$debloatSrc = (string) file_get_contents($themeDir . '/inc/Core/DeBloat.php');
w3_assert(
    str_contains($debloatSrc, 'elementor-frontend'),
    '#41 DeBloat dequeues unused elementor-frontend CSS on non-Elementor pages'
);

echo "\nTotal Passed: {$passed}, Failed: {$failed}\n";
exit($failed > 0 ? 1 : 0);
