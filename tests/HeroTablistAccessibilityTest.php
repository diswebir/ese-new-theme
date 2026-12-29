<?php
/**
 * Test: Hero Scene Switcher Tablist Accessibility (TDD)
 *
 * Verifies that the homepage hero scene switcher (`role="tablist"`) contains
 * valid `role="tab"` child buttons with proper initial `aria-selected` states,
 * and that `assets/js/main.js` updates `aria-selected` on scene activation.
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$themeDir     = dirname(__DIR__);
$heroTemplate = $themeDir . '/template-parts/home/section-hero.php';
$mainJsPath   = $themeDir . '/assets/js/home-hero.js'; // FE-19c: hero JS split out of main.js

ob_start();
include $heroTemplate;
$renderedHtml = (string) ob_get_clean();

$mainJs = (string) file_get_contents($mainJsPath);

$dom = new DOMDocument();
libxml_use_internal_errors(true);
$dom->loadHTML('<?xml encoding="utf-8" ?>' . $renderedHtml);
libxml_clear_errors();
$xpath = new DOMXPath($dom);

$passed = 0;
$total  = 5;

echo "--- RUNNING HERO TABLIST ACCESSIBILITY TESTS (TDD) ---\n";

// 1. At least one role="tablist" exists in rendered hero HTML
$tablists = $xpath->query('//*[@role="tablist"]');
if ($tablists !== false && $tablists->length >= 1) {
    echo "PASS 1: Found {$tablists->length} role=\"tablist\" container(s) in section-hero.php.\n";
    $passed++;
} else {
    echo "[FAIL] 1: No role=\"tablist\" container found in rendered section-hero.php.\n";
}

// 2. Every direct child element of each role="tablist" has role="tab" and at least 2 tab buttons exist
$allChildrenAreTabs = ($tablists !== false && $tablists->length >= 1);
$tabButtonsCount    = 0;
$hasSceneZero       = false;

if ($tablists !== false) {
    foreach ($tablists as $tablist) {
        foreach ($tablist->childNodes as $child) {
            if (!($child instanceof DOMElement)) {
                continue;
            }
            $tabButtonsCount++;
            if ($child->getAttribute('role') !== 'tab') {
                $allChildrenAreTabs = false;
            }
            if ($child->getAttribute('data-home1-scene-btn') === '0') {
                $hasSceneZero = true;
            }
        }
    }
}

if ($allChildrenAreTabs && $tabButtonsCount >= 2 && $hasSceneZero) {
    echo "PASS 2: All {$tabButtonsCount} direct child elements of role=\"tablist\" have role=\"tab\" (including scene 0).\n";
    $passed++;
} else {
    echo "[FAIL] 2: Expected >= 2 direct children with role=\"tab\" including scene 0 (found {$tabButtonsCount}, allTabs=" . ($allChildrenAreTabs ? 'YES' : 'NO') . ").\n";
}

// 3. Button data-home1-scene-btn="0" has role="tab" and aria-selected="true"
$sceneZeroBtns = $xpath->query('//*[@data-home1-scene-btn="0"]');
$sceneZeroOk   = ($sceneZeroBtns !== false && $sceneZeroBtns->length === 1);
if ($sceneZeroOk) {
    /** @var DOMElement $btn0 */
    $btn0        = $sceneZeroBtns->item(0);
    $sceneZeroOk = ($btn0->getAttribute('role') === 'tab' && $btn0->getAttribute('aria-selected') === 'true');
}

if ($sceneZeroOk) {
    echo "PASS 3: Scene 0 button has role=\"tab\" and aria-selected=\"true\".\n";
    $passed++;
} else {
    echo "[FAIL] 3: Scene 0 button missing role=\"tab\" or aria-selected=\"true\".\n";
}

// 4. Every subsequent scene button (data-home1-scene-btn != "0") has role="tab" and aria-selected="false"
$otherSceneBtns = $xpath->query('//*[@data-home1-scene-btn and @data-home1-scene-btn!="0"]');
$otherScenesOk  = ($otherSceneBtns !== false && $otherSceneBtns->length >= 1);
if ($otherSceneBtns !== false) {
    foreach ($otherSceneBtns as $otherBtn) {
        if (!($otherBtn instanceof DOMElement)) {
            continue;
        }
        if ($otherBtn->getAttribute('role') !== 'tab' || $otherBtn->getAttribute('aria-selected') !== 'false') {
            $otherScenesOk = false;
            break;
        }
    }
}

if ($otherScenesOk) {
    echo "PASS 4: All subsequent scene buttons have role=\"tab\" and aria-selected=\"false\".\n";
    $passed++;
} else {
    echo "[FAIL] 4: One or more subsequent scene buttons missing role=\"tab\" or aria-selected=\"false\".\n";
}

// 5. assets/js/main.js updates aria-selected inside activateH1
$activateH1Pos = strpos($mainJs, 'var activateH1');
$activateH1End = $activateH1Pos !== false ? (strpos($mainJs, '/* Home 2:', $activateH1Pos) ?: strlen($mainJs)) : false;
$activateH1Src = ($activateH1Pos !== false && $activateH1End !== false)
    ? substr($mainJs, $activateH1Pos, $activateH1End - $activateH1Pos)
    : '';

if ($activateH1Src !== '' && str_contains($activateH1Src, 'h1Btns[i].setAttribute("aria-selected", isAct ? "true" : "false")')) {
    echo "PASS 5: assets/js/main.js updates aria-selected on scene activation.\n";
    $passed++;
} else {
    echo "[FAIL] 5: assets/js/main.js activateH1 does not update aria-selected.\n";
}

echo "\nResult: {$passed} / {$total} tests passed.\n";
exit($passed === $total ? 0 : 1);
