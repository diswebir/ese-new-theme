<?php
/**
 * Test Suite for Homepage History Timeline (Sticky Scrollytelling & UI Polish)
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

echo "\n=================================================================\n";
echo "  TEST: HOMEPAGE HISTORY TIMELINE SCROLLYTELLING & UI POLISH     \n";
echo "=================================================================\n\n";

$pass = 0;
$fail = 0;

$check = function (bool $cond, string $tag, string $desc) use (&$pass, &$fail): void {
    if ($cond) {
        $pass++;
        echo " [PASS] {$tag}: {$desc}\n";
    } else {
        $fail++;
        echo " [FAIL] {$tag}: {$desc}\n";
    }
};

$themeRoot    = dirname(__DIR__);
$templateFile = $themeRoot . '/template-parts/home/section-timeline.php';
$cssFile      = $themeRoot . '/assets/css/home-timeline.css'; // FE-19d: timeline styles split out of styles.css (front page only)
$jsFile       = $themeRoot . '/assets/js/home-timeline.js'; // FE-19b: split out of main.js (front page only)

$check(file_exists($templateFile), 'TL-01', 'section-timeline.php exists');
$check(file_exists($cssFile), 'TL-02', 'assets/css/home-timeline.css exists');
$check(file_exists($jsFile), 'TL-03', 'assets/js/home-timeline.js exists');

$tpl = (string) file_get_contents($templateFile);
$css = (string) file_get_contents($cssFile);
$js  = (string) file_get_contents($jsFile);

// Render section-timeline.php in isolation to verify actual HTML output
if (!defined('ABSPATH')) {
    define('ABSPATH', $themeRoot . '/');
}
if (!function_exists('esc_attr')) {
    function esc_attr($text) { return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8'); }
}
if (!function_exists('esc_html')) {
    function esc_html($text) { return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8'); }
}
if (!function_exists('esc_url')) {
    function esc_url($url) { return (string) $url; }
}
if (!function_exists('wp_kses_post')) {
    function wp_kses_post($text) { return (string) $text; }
}
// i18n shims: the template's UI strings go through the erfansanat text domain (FE-17).
if (!function_exists('esc_html_e')) {
    function esc_html_e($text, $domain = 'default') { echo esc_html($text); }
}
if (!function_exists('esc_attr_e')) {
    function esc_attr_e($text, $domain = 'default') { echo esc_attr($text); }
}
if (!function_exists('__')) {
    function __($text, $domain = 'default') { return $text; }
}
ob_start();
include $templateFile;
$rendered = (string) ob_get_clean();

// 1. Template checks
$check(
    str_contains($tpl, "defined('ABSPATH') || exit;"),
    'TL-04',
    'section-timeline.php enforces ABSPATH guard'
);

$check(
    str_contains($tpl, "es_opt('timeline_kicker'")
    && str_contains($tpl, "es_opt('timeline_title'")
    && str_contains($tpl, "es_opt('timeline_desc'"),
    'TL-05',
    'section-timeline.php preserves all timeline admin options'
);

$check(
    str_contains($rendered, 'data-history-scroll-track="true"')
    && str_contains($rendered, 'data-history-total="6"')
    && str_contains($rendered, 'data-history-runway="true"')
    && str_contains($rendered, 'data-history-sticky="true"')
    && str_contains($rendered, 'data-history-stage="true"')
    && str_contains($rendered, 'data-history-step-label="true"')
    && str_contains($rendered, 'data-history-orbit-arc="true"'),
    'TL-06',
    'section-timeline.php renders all sticky scrollytelling & orbital arc hooks'
);

$allTabsPresent   = true;
$allPanelsPresent = true;
for ($i = 0; $i < 6; $i++) {
    if (!str_contains($rendered, 'data-home2-history-btn="' . $i . '"')) {
        $allTabsPresent = false;
    }
    if (!str_contains($rendered, 'data-home2-history-panel="' . $i . '"')) {
        $allPanelsPresent = false;
    }
}

$check(
    $allTabsPresent && $allPanelsPresent,
    'TL-07',
    'section-timeline.php renders all 6 milestone tabs and 6 panels'
);

$check(
    str_contains($rendered, 'data-history-theme="solar"')
    && str_contains($rendered, 'data-history-reveal=')
    && str_contains($rendered, 'es-tl-watermark'),
    'TL-08',
    'section-timeline.php renders solar theme on 1405, reveal attributes, and watermarks'
);

$check(
    str_contains($rendered, 'data-home2-history-prev="true"')
    && str_contains($rendered, 'data-home2-history-next="true"'),
    'TL-09',
    'section-timeline.php preserves prev/next navigation controls'
);

// 2. CSS checks
$check(
    str_contains($css, '.es-tl-section')
    && str_contains($css, '.es-tl-runway')
    && str_contains($css, '.es-tl-sticky')
    && str_contains($css, '.es-tl-rail-fill')
    && str_contains($css, '.es-tl-panel')
    && str_contains($css, '.es-tl-panel.is-active')
    && str_contains($css, '.es-tl-watermark'),
    'TL-10',
    'styles.css defines sticky runway, rail, panel deck, and watermark classes'
);

$check(
    (str_contains($css, '[data-theme="solar"]') || str_contains($css, '[data-history-theme="solar"]'))
    && str_contains($css, '[data-history-reveal]')
    && str_contains($css, 'prefers-reduced-motion: reduce'),
    'TL-11',
    'styles.css defines entrance reveal, solar theme styling, and reduced-motion fallback'
);

// 3. JS checks
$jsSliceStart = strpos($js, 'data-history-scroll-track="true"');
$jsSlice      = $jsSliceStart !== false ? substr($js, max(0, $jsSliceStart - 200), 18000) : '';

$check(
    str_contains($jsSlice, 'IntersectionObserver')
    && str_contains($jsSlice, 'is-visible'),
    'TL-12',
    'main.js uses IntersectionObserver to reveal timeline section on scroll'
);

$check(
    str_contains($jsSlice, 'data-history-runway')
    && str_contains($jsSlice, 'requestAnimationFrame')
    && !str_contains($jsSlice, 'addEventListener("wheel"')
    && !str_contains($jsSlice, "addEventListener('wheel'"),
    'TL-13',
    'main.js uses rAF scroll-driven progression without wheel hijacking'
);

$check(
    str_contains($jsSlice, 'touchstart')
    && str_contains($jsSlice, 'touchend')
    // #30: arrow keys now come from the shared RTL-aware ARIA tabs helper (main.js esTabKeyNav,
    // behaviour-tested in FullReviewFrontendTest FE-12b) instead of a local Arrow-only handler.
    && ((str_contains($jsSlice, 'ArrowLeft') && str_contains($jsSlice, 'ArrowRight'))
        || (bool) preg_match('/esTabKeyNav\(h2HistBtns,/', $jsSlice)),
    'TL-14',
    'main.js supports mobile touch swipe and RTL keyboard navigation'
);

$stickyPos  = strpos($rendered, 'data-history-sticky="true"');
$headingPos = strpos($rendered, '<h2');
$check(
    $stickyPos !== false && $headingPos !== false && $stickyPos < $headingPos,
    'TL-15',
    'section-timeline.php places heading inside data-history-sticky so sticky starts at section top'
);

$check(
    str_contains($css, '.es-tl-panel:not(.is-active)')
    && str_contains($css, 'grid-template-columns: minmax(0, 1fr)'),
    'TL-16',
    'styles.css scopes inactive panel scale to :not(.is-active) and enforces full-width deck grid'
);

$check(
    str_contains($rendered, 'data-history-scroll-cue="true"')
    && str_contains($css, 'min-height: calc(100vh - var(--es-tl-sticky-top')
    && str_contains($css, 'justify-content: center'),
    'TL-17',
    'section-timeline.php and styles.css vertically center sticky stage and render scroll cue'
);

echo "\nSummary: {$pass} passed, {$fail} failed\n";
exit($fail > 0 ? 1 : 0);
