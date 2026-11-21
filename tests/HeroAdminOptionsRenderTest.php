<?php
/**
 * Test: Hero Admin Options FieldRenderer Smoke Test
 */

require_once dirname(__DIR__, 4) . '/wp-load.php';
require_once dirname(__DIR__) . '/functions.php';

use ErfanSanat\Theme\Admin\OptionsSchema;
use ErfanSanat\Theme\Admin\FieldRenderer;

$schema = OptionsSchema::getSchema();
$heroPanel = null;
foreach ($schema['home_content']['panels'] as $panel) {
    if (str_contains($panel['title'] ?? '', 'هیرو')) {
        $heroPanel = $panel;
        break;
    }
}

if (!$heroPanel) {
    echo "FAIL: Hero panel not found\n";
    exit(1);
}

ob_start();
foreach ($heroPanel['fields'] as $k => $f) {
    $val = es_opt($k, $f['default'] ?? '');
    FieldRenderer::renderField($k, $f, $val, 'es_options');
}
$output = ob_get_clean();

echo "Hero panel: " . $heroPanel['title'] . "\n";
echo "Rendered length: " . strlen($output) . " bytes\n";
echo "Contains hero_quick_tags repeater: " . (str_contains($output, 'es-repeater-hero_quick_tags') ? 'YES' : 'NO') . "\n";
echo "Contains hero_scenes repeater: " . (str_contains($output, 'es-repeater-hero_scenes') ? 'YES' : 'NO') . "\n";
echo "Contains hero_category_cards repeater: " . (str_contains($output, 'es-repeater-hero_category_cards') ? 'YES' : 'NO') . "\n";

if (str_contains($output, 'es-repeater-hero_quick_tags') && str_contains($output, 'es-repeater-hero_scenes') && str_contains($output, 'es-repeater-hero_category_cards')) {
    echo "SUCCESS: All hero panel repeaters and controls render cleanly without error.\n";
    exit(0);
}

echo "FAIL: Incomplete output\n";
exit(1);
