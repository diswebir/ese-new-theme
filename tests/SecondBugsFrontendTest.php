<?php
/**
 * Regression Tests for Second Audit Frontend JS, CSS & Build/CI Bugs (FE-01 .. FE-07).
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$passed = 0;
$failed = 0;

$assertFe = static function (bool $cond, string $id, string $msg) use (&$passed, &$failed): void {
    if ($cond) {
        $passed++;
        echo " [PASS] {$id}: {$msg}\n";
    } else {
        $failed++;
        echo " [FAIL] {$id}: {$msg}\n";
    }
};

$rootDir = dirname(__DIR__);
$mainJs = file_get_contents($rootDir . '/assets/js/main.js') ?: '';
$archiveUiJs = file_get_contents($rootDir . '/assets/js/archive-ui.js') ?: '';
$liveFiltersJs = file_get_contents($rootDir . '/assets/js/live-filters.js') ?: '';
$themeCompCss = file_get_contents($rootDir . '/assets/css/theme-components.css') ?: '';
$buildAssetsMjs = file_get_contents($rootDir . '/scripts/build-assets.mjs') ?: '';
$buildZipPy = file_get_contents($rootDir . '/scripts/build-release-zip.py') ?: '';
$releaseCiYml = file_get_contents($rootDir . '/.github/workflows/release-ci.yml') ?: '';

// FE-01: archive-ui.js guards data-drawer-ready and unifies body overflow scroll-lock
$assertFe(
    str_contains($archiveUiJs, "drawer.getAttribute('data-drawer-ready') !== 'true'")
    && str_contains($archiveUiJs, "document.body.style.overflow = 'hidden'")
    && str_contains($archiveUiJs, "document.body.style.overflow = ''")
    && !str_contains($archiveUiJs, "classList.add('overflow-hidden')"),
    'FE-01',
    'archive-ui.js guards data-drawer-ready and uses unified body.style.overflow scroll lock'
);

// FE-02: closeMobileDrawer is defined and used before opening search/auth modals
$assertFe(
    str_contains($mainJs, 'var closeMobileDrawer = null;')
    && str_contains($mainJs, 'closeMobileDrawer = function ()')
    && str_contains($mainJs, 'setMenuOpen(false);')
    && substr_count($mainJs, 'closeMobileDrawer();') >= 2,
    'FE-02',
    'main.js defines closeMobileDrawer via setMenuOpen(false) and invokes it for search/auth triggers'
);

// FE-03: search modal uses data-global-search-input and guards Escape key listener
$assertFe(
    str_contains($mainJs, "initialFocus: '[data-global-search-input=\"true\"]'")
    && !str_contains($mainJs, "initialFocus: '[data-search-input=\"true\"]'")
    && str_contains($mainJs, 'e.key === "Escape" && searchModal && !searchModal.classList.contains("hidden")'),
    'FE-03',
    'search modal focus-trap uses [data-global-search-input="true"] and guards Escape key listener'
);

// FE-04: fetch response guard, removeCartItem error handling, and full fragment node replacement
$assertFe(
    str_contains($mainJs, 'function parseJsonResponse(res)')
    && str_contains($mainJs, 'if (!res.ok)')
    && str_contains($liveFiltersJs, 'function parseJsonResponse(res)')
    && str_contains($mainJs, 'el.replaceWith(frag);')
    && str_contains($mainJs, 'Cart item remove error:'),
    'FE-04',
    'fetch calls validate res.ok/JSON, removeCartItem handles errors, and applyCartFragments replaces all nodes'
);

// FE-05: prefers-reduced-motion, visibilitychange, bGoTo tabindex sync, and CSS shimmer reduced motion
$assertFe(
    str_contains($mainJs, 'function prefersReducedMotion()')
    && str_contains($mainJs, 'visibilitychange')
    && str_contains($mainJs, "bSlides[i].setAttribute('tabindex', '-1');")
    && str_contains($mainJs, "bSlides[i].removeAttribute('tabindex');")
    && (bool) preg_match('/@media\s*\(prefers-reduced-motion:\s*reduce\)\s*\{\s*\.ese-hero-glass-title\s*\{/s', $themeCompCss),
    'FE-05',
    'sliders respect prefers-reduced-motion and visibilitychange, bGoTo syncs tabindex, and hero shimmer stops on reduce'
);

// FE-06: initProjectsArchive exits early when data-project-grid="true" is absent
$assertFe(
    (bool) preg_match('/function initProjectsArchive\(\)\s*\{[^}]*querySelector\(\'\[data-project-grid="true"\]\'\);\s*if\s*\(!gridEl\)\s*return;/s', $mainJs),
    'FE-06',
    'initProjectsArchive() checks for data-project-grid="true" before initializing drawer or legacy filters'
);

// FE-07: errorRecovery: false, CI assets sync check, and *bugs*.md check in verify_zip()
$assertFe(
    str_contains($buildAssetsMjs, 'errorRecovery: false')
    && !str_contains($buildAssetsMjs, 'errorRecovery: true')
    && str_contains($releaseCiYml, 'node scripts/build-assets.mjs')
    && str_contains($releaseCiYml, 'git diff --exit-code -- assets/')
    && str_contains($buildZipPy, '"*bugs*.md"'),
    'FE-07',
    'build-assets disables errorRecovery, release-ci verifies assets sync, and verify_zip checks *bugs*.md'
);

echo "\nResults: {$passed} passed, {$failed} failed.\n";
exit($failed > 0 ? 1 : 0);
