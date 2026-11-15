<?php
/**
 * Test for Task 3: Admin CSS & JS with Vazirmatn Typography and UI Interactions
 */

$themeDir = dirname(__DIR__, 2);
echo "[TEST START] Running tests for Admin Dashboard Task 3 in {$themeDir}...\n";
$passed = true;
$errors = [];

$cssFile = $themeDir . '/assets/css/admin-options.css';
$jsFile  = $themeDir . '/assets/js/admin-options.js';

// Check 1: Existence of CSS and JS
echo "- Checking condition 1 (CSS and JS files existence)... ";
if (!file_exists($cssFile) || !file_exists($jsFile)) {
    $passed = false;
    $errors[] = "admin-options.css or admin-options.js does not exist.";
    echo "FAIL\n";
} else {
    echo "OK\n";
}

// Check 2: Vazirmatn font in CSS
echo "- Checking condition 2 (Vazirmatn font-face in CSS)... ";
if (file_exists($cssFile)) {
    $cssContent = file_get_contents($cssFile);
    $hasFontFace = str_contains($cssContent, '@font-face') && str_contains($cssContent, 'Vazirmatn');
    $hasFontRule = str_contains($cssContent, 'font-family:') || str_contains($cssContent, 'font-family :');

    if ($hasFontFace && $hasFontRule) {
        echo "OK\n";
    } else {
        $passed = false;
        $errors[] = "admin-options.css missing Vazirmatn @font-face or font-family rule.";
        echo "FAIL\n";
    }
} else {
    $passed = false;
    $errors[] = "CSS file missing.";
    echo "FAIL\n";
}

// Check 3: JS interactions (Tabs, Media, Sortable, Search)
echo "- Checking condition 3 (JS interactions for tabs, media, sortable, search)... ";
if (file_exists($jsFile)) {
    $jsContent = file_get_contents($jsFile);
    $hasTabs     = str_contains($jsContent, 'tab') || str_contains($jsContent, 'Tab');
    $hasSearch   = str_contains($jsContent, 'search') || str_contains($jsContent, 'filter');
    $hasSortable = str_contains($jsContent, 'sortable');
    $hasMedia    = str_contains($jsContent, 'wp.media') || str_contains($jsContent, 'media');

    if ($hasTabs && $hasSearch && $hasSortable && $hasMedia) {
        echo "OK\n";
    } else {
        $passed = false;
        $errors[] = "admin-options.js missing one or more required interactions (tabs, search, sortable, wp.media).";
        echo "FAIL\n";
    }
} else {
    $passed = false;
    $errors[] = "JS file missing.";
    echo "FAIL\n";
}

if ($passed) {
    echo "\n[TEST PASSED] Task 3 satisfied 100%!\n";
    exit(0);
} else {
    echo "\n[TEST FAILED] Errors occurred:\n";
    foreach ($errors as $e) echo "  - {$e}\n";
    exit(1);
}
