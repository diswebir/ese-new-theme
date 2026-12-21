<?php
/**
 * Test: Hero Admin Options Synchronization & UI Dynamic Rendering
 *
 * Verifies:
 * 1. OptionsSchema removed phantom fields (hero_btn1_*, hero_btn2_*, hero_stat*, hero_desc).
 * 2. OptionsSchema added customizable fields:
 *    - hero_quick_tags (repeater)
 *    - hero_video_url (text) & hero_video_poster (image)
 *    - hero_teaser_title (text), hero_teaser_btn_text (text), hero_teaser_btn_url (text)
 *    - hero_scenes (repeater)
 *    - showcase_title (text)
 *    - hero_category_cards (repeater)
 * 3. section-hero.php uses es_opt() for quick tags, scenes, teaser info, and category cards.
 * 4. Section hero renders valid HTML with dynamic options.
 * 5. main.js no longer appends .html to cleanHref.
 */

require_once __DIR__ . '/bootstrap.php';

use ErfanSanat\Theme\Admin\OptionsSchema;

$passed = 0;
$total = 6;

echo "--- RUNNING HERO ADMIN OPTIONS SYNC TEST ---\n";

// Test 1: OptionsSchema hero panel schema check
if (method_exists(OptionsSchema::class, 'clearCache')) {
    OptionsSchema::clearCache();
}
$schema = OptionsSchema::getSchema();
$heroPanel = null;

$homePanels = $schema['home_content']['panels'] ?? ($schema['homepage']['panels'] ?? []);
foreach ($homePanels as $panel) {
    if (str_contains($panel['title'] ?? '', 'هیرو') || ($panel['id'] ?? '') === 'hero') {
        $heroPanel = $panel;
        break;
    }
}

if (!$heroPanel) {
    echo "FAIL 1: Hero panel not found in OptionsSchema.\n";
} else {
    $fields = $heroPanel['fields'] ?? [];
    $phantomFields = ['hero_btn1_text', 'hero_btn1_url', 'hero_btn2_text', 'hero_btn2_url', 'hero_stat1_num', 'hero_stat1_txt', 'hero_stat2_num', 'hero_stat2_txt', 'hero_stat3_num', 'hero_stat3_txt', 'hero_desc'];
    $hasPhantom = false;
    foreach ($phantomFields as $pf) {
        if (isset($fields[$pf])) {
            $hasPhantom = true;
            echo "FAIL 1: Phantom field '$pf' still present in OptionsSchema.\n";
            break;
        }
    }
    if (!$hasPhantom) {
        echo "PASS 1: All phantom hero buttons and stats fields successfully removed from OptionsSchema.\n";
        $passed++;
    }
}

// Test 2: Verify newly added schema fields
$requiredNewFields = [
    'hero_quick_tags',
    'hero_video_url',
    'hero_video_poster',
    'hero_teaser_title',
    'hero_teaser_btn_text',
    'hero_teaser_btn_url',
    'hero_scenes',
    'showcase_title',
    'hero_category_cards',
];

$missingNewFields = [];
if ($heroPanel) {
    $fields = $heroPanel['fields'] ?? [];
    foreach ($requiredNewFields as $rf) {
        if (!isset($fields[$rf])) {
            $missingNewFields[] = $rf;
        }
    }
}

if (empty($missingNewFields)) {
    echo "PASS 2: All 9 required customizable hero fields exist in OptionsSchema.\n";
    $passed++;
} else {
    echo "FAIL 2: Missing required hero fields in schema: " . implode(', ', $missingNewFields) . "\n";
}

// Test 3: Check section-hero.php template uses dynamic es_opt calls
$heroTemplatePath = dirname(__DIR__) . '/template-parts/home/section-hero.php';
$heroHtml = file_get_contents($heroTemplatePath);

$usesQuickTags = str_contains($heroHtml, "es_opt('hero_quick_tags'") || str_contains($heroHtml, "es_resolve_repeater_rows('hero_quick_tags'");
$usesVideoUrl  = str_contains($heroHtml, "es_opt('hero_video_url'");
$usesScenes    = str_contains($heroHtml, "es_opt('hero_scenes'");
$usesCards     = str_contains($heroHtml, "es_opt('hero_category_cards'") || str_contains($heroHtml, "es_resolve_repeater_rows('hero_category_cards'");

if ($usesQuickTags && $usesVideoUrl && $usesScenes && $usesCards) {
    echo "PASS 3: section-hero.php dynamically reads hero_quick_tags, hero_video_url, hero_scenes, and hero_category_cards.\n";
    $passed++;
} else {
    echo "FAIL 3: section-hero.php missing dynamic option bindings. QuickTags: " . ($usesQuickTags ? 'YES' : 'NO') . ", VideoUrl: " . ($usesVideoUrl ? 'YES' : 'NO') . ", Scenes: " . ($usesScenes ? 'YES' : 'NO') . ", Cards: " . ($usesCards ? 'YES' : 'NO') . "\n";
}

// Test 4: Render section-hero.php and verify output
ob_start();
include $heroTemplatePath;
$renderedHtml = ob_get_clean();

$hasQuickTag = str_contains($renderedHtml, 'نورپردازی شهری') && str_contains($renderedHtml, 'تونل نوری');
$hasSceneBtn = str_contains($renderedHtml, 'البرز') && str_contains($renderedHtml, 'معرفی شرکت');
$hasCategoryCard = str_contains($renderedHtml, 'پوینت لایت پیکسل') && str_contains($renderedHtml, 'ریسه سوزنی IP68');

if ($hasQuickTag && $hasSceneBtn && $hasCategoryCard) {
    echo "PASS 4: Rendered hero output correctly includes quick tags, scene buttons, and category cards.\n";
    $passed++;
} else {
    echo "FAIL 4: Rendered hero output incomplete.\n";
}

// Test 5: Verify main.js does not corrupt links with .html
$mainJsPath = dirname(__DIR__) . '/assets/js/main.js';
$mainJs = file_get_contents($mainJsPath);
if (!str_contains($mainJs, 'cleanHref.endsWith(".html") ? cleanHref : cleanHref + ".html"')) {
    echo "PASS 5: main.js does not append .html to dynamic scene links.\n";
    $passed++;
} else {
    echo "FAIL 5: main.js still has static .html appending logic for cleanHref.\n";
}

// Test 6: Explicitly deleted/empty hero_scenes ([]) hides scene switcher without loading defaults
$emptySceneFilter = static function ($val) {
    $base = is_array($val) ? $val : [];
    $base['hero_scenes']    = [];
    $base['hero_video_url'] = 'https://example.test/company-intro.mp4';
    return $base;
};
if (function_exists('add_filter')) {
    add_filter('option_ese_theme_options', $emptySceneFilter, 999);
}
if (!ES_TESTS_WP_LIVE) {
    $GLOBALS['__es_options']['ese_theme_options'] = [
        'hero_scenes'    => [],
        'hero_video_url' => 'https://example.test/company-intro.mp4',
    ];
}
if (function_exists('es_clear_options_cache')) {
    es_clear_options_cache();
}
ob_start();
include $heroTemplatePath;
$emptyScenesHtml = (string) ob_get_clean();
if (function_exists('remove_filter')) {
    remove_filter('option_ese_theme_options', $emptySceneFilter, 999);
}
if (function_exists('es_clear_options_cache')) {
    es_clear_options_cache();
}

$emptyOk = !str_contains($emptyScenesHtml, 'data-home1-scene-btn=')
    && !str_contains($emptyScenesHtml, 'role="tablist"')
    && !str_contains($emptyScenesHtml, 'البرز')
    && str_contains($emptyScenesHtml, 'data-home1-scene-link="true"')
    && str_contains($emptyScenesHtml, 'https://example.test/company-intro.mp4');

if ($emptyOk) {
    echo "PASS 6: Empty hero_scenes ([]) hides scene switcher without re-injecting defaults while keeping teaser & company video.\n";
    $passed++;
} else {
    echo "FAIL 6: Empty hero_scenes still rendered default slides or dropped company teaser/video.\n";
}

echo "RESULT: $passed / $total TESTS PASSED\n";
exit($passed === $total ? 0 : 1);
