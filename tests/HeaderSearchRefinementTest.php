<?php
/**
 * Test Suite: Header Search Refinement (Backdrop, Floating Mega-Menu UI, Shimmer Bar & Persian Normalization)
 */

$testPassCount = 0;
$testFailCount = 0;

function assertCondition($condition, $message) {
    global $testPassCount, $testFailCount;
    if ($condition) {
        echo " [PASS] " . $message . "\n";
        $testPassCount++;
    } else {
        echo " [FAIL] " . $message . "\n";
        $testFailCount++;
    }
}

echo "\n=================================================================\n";
echo "  TDD TEST: HEADER SEARCH FLOATING UI & PERSIAN NORMALIZATION    \n";
echo "=================================================================\n\n";

$themeDir = dirname(__DIR__);
$siteHeaderFile = $themeDir . '/template-parts/header/site-header.php';
$searchHandlerFile = $themeDir . '/inc/Ajax/SearchHandler.php';
$mainJsFile = $themeDir . '/assets/js/main.js';
$optionsSchemaFile = $themeDir . '/inc/Admin/OptionsSchema.php';

$siteHeaderContent = file_get_contents($siteHeaderFile);
$searchHandlerContent = file_get_contents($searchHandlerFile);
$mainJsContent = file_get_contents($mainJsFile);
$optionsSchemaContent = file_get_contents($optionsSchemaFile);

// 1. Backdrop for click-outside placed OUTSIDE </header>
$headerClosePos = strpos($siteHeaderContent, '</header>');
$backdropPos = strpos($siteHeaderContent, 'data-search-backdrop="true"');

assertCondition(
    $backdropPos !== false && $headerClosePos !== false && $backdropPos > $headerClosePos,
    'Step 1: site-header.php contains search backdrop element OUTSIDE </header> to cover full page without trapping in header containing block'
);

// 2. Floating mega-menu container styling inside header
assertCondition(
    (strpos($siteHeaderContent, 'data-search-container="true"') !== false || strpos($siteHeaderContent, 'data-search-modal="true"') !== false) &&
    strpos($siteHeaderContent, 'max-w-[1300px]') !== false &&
    strpos($siteHeaderContent, 'rounded-3xl') !== false &&
    strpos($siteHeaderContent, 'top-full') !== false,
    'Step 2: Search modal uses floating mega-menu container (top-full, rounded-3xl, max-w-[1300px])'
);

// 3. Results wrapper is hidden initially
assertCondition(
    preg_match('/data-search-results-wrapper="true"[^>]*class="[^"]*\bhidden\b/', $siteHeaderContent) === 1,
    'Step 3: Search results wrapper is hidden by default in initial state'
);

// 4. Quick suggestions / initial helpful tags present
assertCondition(
    strpos($siteHeaderContent, 'data-search-suggestions="true"') !== false || strpos($siteHeaderContent, 'data-search-tag') !== false,
    'Step 4: Search modal contains quick suggestions / tags for clean initial state'
);

// 5. Thicker, vibrant progress bar
assertCondition(
    preg_match('/data-search-progress-bar="true"[^>]*class="[^"]*\bh-1\b/', $siteHeaderContent) === 1 &&
    strpos($siteHeaderContent, 'shadow-') !== false,
    'Step 5: Search progress bar is thicker (h-1) with shadow and gradient glow'
);

// 6. SearchHandler Persian normalization & variants
assertCondition(
    (strpos($searchHandlerContent, 'normalizePersian') !== false || strpos($searchHandlerContent, 'getSearchVariants') !== false) &&
    (strpos($searchHandlerContent, 'آ') !== false && strpos($searchHandlerContent, 'ا') !== false),
    'Step 6: SearchHandler implements Persian character normalization and variants (آ ↔ ا, etc.)'
);

// 7. main.js backdrop & outside click closing
assertCondition(
    strpos($mainJsContent, 'data-search-backdrop') !== false,
    'Step 7a: main.js binds click event to search backdrop'
);
assertCondition(
    strpos($mainJsContent, 'closeSearchModal') !== false,
    'Step 7b: main.js closes search modal on backdrop or outside click'
);
assertCondition(
    strpos($mainJsContent, 'searchBackdrop.classList.remove("hidden")') !== false || strpos($mainJsContent, 'searchBackdrop.classList.remove("block")') !== false,
    'Step 7c: main.js synchronizes searchBackdrop visibility on modal open/close'
);

// 8. main.js hides results wrapper when query < 3 and reveals on search
assertCondition(
    strpos($mainJsContent, 'resultsWrapper') !== false &&
    strpos($mainJsContent, 'resultsWrapper.classList.add("hidden")') !== false,
    'Step 8: main.js manages results wrapper visibility between initial, active, and empty states'
);

// 9. main.js handles quick suggestion tag clicks
assertCondition(
    strpos($mainJsContent, 'data-search-tag') !== false,
    'Step 9: main.js attaches click listener to quick suggestion tags'
);

// 10. Mobile Responsive Container Insets (< 500px support)
assertCondition(
    strpos($siteHeaderContent, 'inset-x-2') !== false &&
    strpos($siteHeaderContent, 'sm:inset-x-4') !== false,
    'Step 10: site-header.php uses responsive mobile container insets (inset-x-2 sm:inset-x-4)'
);

// 11. Vertical Bounding & Internal Scrollbar for Results
$containerPos = strpos($siteHeaderContent, 'data-search-container="true"');
$headerEndPos = strpos($siteHeaderContent, '</header>');
$searchModalSnippet = substr($siteHeaderContent, $containerPos, $headerEndPos - $containerPos);
assertCondition(
    (strpos($searchModalSnippet, 'max-height:') !== false || strpos($searchModalSnippet, 'max-h-') !== false) &&
    strpos($searchModalSnippet, 'overflow-y-auto') !== false &&
    strpos($searchModalSnippet, 'overscroll-contain') !== false,
    'Step 11: Search container prevents screen clipping with vertical bounding and overflow-y-auto overscroll-contain'
);

// 12. Responsive Padding and Border Radius on Mobile
assertCondition(
    strpos($siteHeaderContent, 'p-3') !== false &&
    strpos($siteHeaderContent, 'sm:p-5') !== false &&
    strpos($siteHeaderContent, 'rounded-2xl') !== false &&
    strpos($siteHeaderContent, 'sm:rounded-3xl') !== false,
    'Step 12: Search modal uses compact padding (p-3 sm:p-5) and radius (rounded-2xl sm:rounded-3xl)'
);

// 13. main.js renders items with flex-1 and badge styling
assertCondition(
    strpos($mainJsContent, 'flex-1 min-w-0') !== false &&
    strpos($mainJsContent, 'bg-emerald-50') !== false,
    'Step 13: main.js renders search results with flex-1 min-w-0 layout and polished price/action badge'
);

// 14. Prevent Horizontal Overflow / Scroll in Search Modal
assertCondition(
    strpos($siteHeaderContent, 'overflow-x-hidden') !== false &&
    preg_match('/data-search-results-wrapper="true"[^>]*class="[^"]*\bmin-w-0\b/', $siteHeaderContent) === 1,
    'Step 14: site-header.php enforces overflow-x-hidden and min-w-0 on results wrapper to prevent horizontal scroll'
);

// 15. Search items have w-full and min-w-0 without unbounded widths
assertCondition(
    strpos($mainJsContent, 'w-full min-w-0') !== false,
    'Step 15: main.js search item cards enforce w-full min-w-0 to stay completely within mobile screen width'
);

// 16. Search open buttons have pointer-events-none on SVGs to prevent click target desync
$allSearchButtonsHavePointerEventsNone = false;
if (preg_match_all('#<button[^>]*data-search-modal-open="true"[^>]*>(.*?)</button>#s', $siteHeaderContent, $btnMatches) && count($btnMatches[1]) >= 2) {
    $allSearchButtonsHavePointerEventsNone = true;
    foreach ($btnMatches[1] as $btnInner) {
        if (!preg_match('#<svg[^>]*class="[^"]*\bpointer-events-none\b#', $btnInner)) {
            $allSearchButtonsHavePointerEventsNone = false;
            break;
        }
    }
}
assertCondition(
    $allSearchButtonsHavePointerEventsNone,
    'Step 16: site-header.php search open buttons have pointer-events-none on SVG icons'
);

// 17. main.js stops propagation on search button click and uses pointer-events-none in dynamic SVG
assertCondition(
    strpos($mainJsContent, 'e.stopPropagation()') !== false &&
    strpos($mainJsContent, 'pointer-events-none') !== false &&
    strpos($mainJsContent, '!document.contains(e.target)') !== false,
    'Step 17: main.js stops propagation on search trigger and guards against detached DOM nodes in outside click'
);

// 18. OptionsSchema defines search_popular_tags_enable, search_popular_title, and search_popular_tags in header tab
assertCondition(
    strpos($optionsSchemaContent, "'search_popular_tags_enable'") !== false &&
    strpos($optionsSchemaContent, "'search_popular_title'") !== false &&
    strpos($optionsSchemaContent, "'search_popular_tags'") !== false,
    'Step 18: OptionsSchema.php defines search_popular_tags_enable, search_popular_title, and search_popular_tags in header tab'
);

// 19. site-header.php dynamically renders popular search tags from Theme Options
assertCondition(
    strpos($siteHeaderContent, 'search_popular_tags') !== false &&
    strpos($siteHeaderContent, 'search_popular_title') !== false &&
    strpos($siteHeaderContent, 'search_popular_tags_enable') !== false &&
    strpos($siteHeaderContent, 'preg_split') !== false,
    'Step 19: site-header.php dynamically binds popular search tags with line/comma parser'
);

echo "\n=================================================================\n";
echo "  TOTAL: {$testPassCount} PASSED / {$testFailCount} FAILED\n";
echo "=================================================================\n\n";

if ($testFailCount > 0) {
    exit(1);
}
