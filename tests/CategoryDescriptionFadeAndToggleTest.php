<?php
/**
 * Test: Category SEO Description Fade Overlay & Seamless Toggle Button
 */

require_once __DIR__ . '/bootstrap.php';

$passed = 0;
$failed = 0;

function assertTest(string $gate, bool $condition, string $msg): void {
    global $passed, $failed;
    if ($condition) {
        echo " [PASS] {$gate}: {$msg}\n";
        $passed++;
    } else {
        echo " [FAIL] {$gate}: {$msg}\n";
        $failed++;
    }
}

echo "=================================================================\n";
echo "  TEST: CATEGORY DESCRIPTION FADE OVERLAY & SEAMLESS TOGGLE      \n";
echo "=================================================================\n\n";

$archiveProductPhp = file_get_contents(dirname(__DIR__) . '/woocommerce/archive-product.php');
$archiveUiJs = file_exists(dirname(__DIR__) . '/assets/js/archive-ui.js') ? (string) file_get_contents(dirname(__DIR__) . '/assets/js/archive-ui.js') : '';
$wcCustomCss = file_get_contents(dirname(__DIR__) . '/assets/css/woocommerce-custom.css');

// 1. Check woocommerce-custom.css has explicit .es-cat-desc-fade rules with linear-gradient and explicit height
$hasFadeCss = str_contains($wcCustomCss, '.es-cat-desc-fade')
    && str_contains($wcCustomCss, 'linear-gradient')
    && (str_contains($wcCustomCss, 'height: 140px') || str_contains($wcCustomCss, 'height: 130px') || str_contains($wcCustomCss, 'height: 150px') || str_contains($wcCustomCss, 'height: 120px'))
    && str_contains($wcCustomCss, 'pointer-events: none');
assertTest('GATE-FADE-01', $hasFadeCss, "assets/css/woocommerce-custom.css defines explicit height, gradient and positioning for .es-cat-desc-fade");

// 2. Check harsh border-t border-slate-100 on es-cat-desc-btn-wrap is eliminated from collapsed markup
$hasHarshBorder = str_contains($archiveProductPhp, 'es-cat-desc-btn-wrap mt-5 pt-3 text-center border-t border-slate-100');
assertTest('GATE-FADE-02', !$hasHarshBorder, "archive-product.php removes harsh disconnected border-t border-slate-100 from collapsed button wrapper");

// 3. Check woocommerce-custom.css styles .es-cat-desc-btn-wrap to overlap/integrate with fade gradient
$hasBtnWrapCss = str_contains($wcCustomCss, '.es-cat-desc-btn-wrap')
    && (str_contains($wcCustomCss, 'margin-top: -') || str_contains($wcCustomCss, 'transform: translateY'))
    && str_contains($wcCustomCss, '.es-cat-desc-btn-wrap.is-expanded');
assertTest('GATE-FADE-03', $hasBtnWrapCss, "assets/css/woocommerce-custom.css positions .es-cat-desc-btn-wrap into the gradient fade when collapsed and adjusts on .is-expanded");

// 4. Check JS toggles .is-expanded class on btnWrap (externalized to archive-ui.js)
$hasJsClassToggle = str_contains($archiveUiJs, "btnWrap.classList.add('is-expanded')")
    || str_contains($archiveUiJs, "btnWrap.classList.toggle('is-expanded'");
assertTest('GATE-FADE-04', $hasJsClassToggle, "archive-ui.js JS toggles .is-expanded on btnWrap during expand/collapse");

// 5. Check toggle button has prominent button affordance and emerald styling
$hasButtonAffordance = str_contains($wcCustomCss, '.es-cat-desc-toggle')
    && str_contains($wcCustomCss, 'box-shadow');
assertTest('GATE-FADE-05', $hasButtonAffordance, "woocommerce-custom.css defines polished button affordance and shadow for .es-cat-desc-toggle");

// 6. Check archive-product.php preserves full SEO content and accessibility attributes
$hasSeoStructure = str_contains($archiveProductPhp, 'es-cat-desc-wrapper')
    && str_contains($archiveProductPhp, 'es-cat-desc-content')
    && str_contains($archiveProductPhp, 'aria-expanded');
assertTest('GATE-FADE-06', $hasSeoStructure, "archive-product.php preserves SEO content container and aria-expanded accessibility");

echo "\nSummary: {$passed} Passed, {$failed} Failed.\n";
if ($failed > 0) {
    exit(1);
}
