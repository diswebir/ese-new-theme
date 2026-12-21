<?php
/**
 * Lightweight GPU Motion System Regression Test Suite.
 *
 * Verifies:
 * - MOT-01: custom-theme.css defines compositor-only scroll-reveal states, tactile press, hover-gated micro-interactions, and reduced-motion override
 * - MOT-02: main.js & main.min.js implement initLightweightMotion() with IntersectionObserver, batched read/write, sticky guard, and will-change release
 * - MOT-03: live-filters.js hooks window.esObserveMotion() after AJAX grid updates
 * - MOT-04: Zero layout/paint-heavy properties (top/left/height/width/filter) inside motion reveal block
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$passed = 0;
$failed = 0;

function mot_assert(bool $cond, string $id, string $msg): void {
    global $passed, $failed;
    if ($cond) {
        $passed++;
        echo " [PASS] {$id}: {$msg}\n";
    } else {
        $failed++;
        echo " [FAIL] {$id}: {$msg}\n";
    }
}

$root = dirname(__DIR__);
echo "=== Running Lightweight GPU Motion System Tests ===\n\n";

$customCss = (string) file_get_contents($root . '/assets/css/src/custom-theme.css');
$stylesCss = (string) file_get_contents($root . '/assets/css/styles.css');
$mainJs    = (string) file_get_contents($root . '/assets/js/main.js');
$mainMinJs = (string) file_get_contents($root . '/assets/js/main.min.js');
$filterJs  = (string) file_get_contents($root . '/assets/js/live-filters.js');

$startMarker = '[Motion System: Lightweight GPU Scroll Reveal & Micro-Interactions]';
$endMarker   = '[/Motion System: Lightweight GPU Scroll Reveal & Micro-Interactions]';
$p1 = strpos($customCss, $startMarker);
$p2 = strpos($customCss, $endMarker);
$motionBlock = ($p1 !== false && $p2 !== false && $p2 > $p1)
    ? substr($customCss, $p1, $p2 - $p1)
    : '';

mot_assert(
    $motionBlock !== ''
        && str_contains($motionBlock, 'prefers-reduced-motion: no-preference')
        && str_contains($motionBlock, 'prefers-reduced-motion: reduce')
        && str_contains($motionBlock, 'hover: hover')
        && str_contains($motionBlock, 'pointer: fine')
        && str_contains($motionBlock, 'data-es-rv-state="pending"')
        && str_contains($motionBlock, 'data-es-rv-state="in"')
        && str_contains($stylesCss, 'es-motion-ready'),
    'MOT-01',
    'Motion CSS defines GPU reveal states, reduced-motion safety, pointer-fine hover gating, and compiles into styles.css'
);

mot_assert(
    str_contains($mainJs, 'function initLightweightMotion()')
        && str_contains($mainJs, 'window.esObserveMotion')
        && str_contains($mainJs, 'es-motion-ready')
        && str_contains($mainJs, 'data-es-rv-state", "done"')
        && str_contains($mainJs, 'sec.id === "home" || sec.id === "company-history"')
        && str_contains($mainJs, '.es-pdp-sticky')
        && str_contains($mainMinJs, 'initLightweightMotion')
        && str_contains($mainMinJs, 'esObserveMotion'),
    'MOT-02',
    'main.js and main.min.js implement initLightweightMotion() excluding #home/#company-history/sticky ancestors and releasing to done state'
);

mot_assert(
    str_contains($filterJs, 'esObserveMotion'),
    'MOT-03',
    'live-filters.js triggers window.esObserveMotion() after AJAX grid updates'
);

mot_assert(
    $motionBlock !== ''
        && !preg_match('/\b(filter|backdrop-filter)\s*:/i', $motionBlock)
        && !preg_match('/transition-property\s*:\s*[^;]*(width|height|margin|padding|top|left)/i', $motionBlock)
        && str_contains($motionBlock, ':where(#main-content .card-light')
        && str_contains($motionBlock, '@media (min-width: 1024px)')
        && str_contains($mainJs, 'if (seen.has(anc)) return;')
        && str_contains($mainJs, 'woocommerce-checkout'),
    'MOT-04',
    'Motion system is GPU-only, avoids ID-specificity transition clashes, prevents nested reveals, uses vertical-only mobile reveals, and skips transactional WC pages'
);

echo "\nSummary: {$passed} Passed, {$failed} Failed.\n";
exit($failed === 0 ? 0 : 1);
