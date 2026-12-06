<?php
/**
 * HKS-04: admin panel strings must go through the theme text domain without
 * changing stored keys or breaking harnesses that stub WordPress.
 */

declare(strict_types=1);
require_once __DIR__ . '/css-fixtures.php';

$root     = dirname(__DIR__);
$schema   = (string) file_get_contents($root . '/inc/Admin/OptionsSchema.php');
$renderer = (string) file_get_contents($root . '/inc/Admin/FieldRenderer.php');

$passed = 0;
$failed = 0;

function i18n_assert(bool $condition, string $label): void {
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo " [PASS] {$label}\n";
        return;
    }
    $failed++;
    echo " [FAIL] {$label}\n";
}

i18n_assert(str_contains($schema, 'protected static function t(string $text): string'), 'HKS-04 schema provides a textdomain-aware translator');
i18n_assert(substr_count($schema, 'self::t(') > 300, 'HKS-04 schema labels and choices are translated');
i18n_assert(
    !preg_match("/'(?:label|desc|button_label)'\s*=>\s*'[^']*[\x{0600}-\x{06FF}]/u", $schema),
    'HKS-04 no untranslated label/desc literals remain in the schema'
);
i18n_assert(str_contains($renderer, 'protected static function tr(string $text): string'), 'HKS-04 field renderer provides the same translator');
i18n_assert(substr_count($renderer, 'self::tr(') >= 8, 'HKS-04 renderer button labels are translated');
i18n_assert(
    !preg_match('/title="[\x{0600}-\x{06FF}]/u', $renderer),
    'HKS-04 no untranslated title attributes remain in the renderer'
);

require_once __DIR__ . '/bootstrap.php';

// Storage keys must be untouched by the i18n pass.
$schemaData = \ErfanSanat\Theme\Admin\OptionsSchema::getSchema();
$keys = [];
foreach ($schemaData as $tab) {
    foreach (($tab['panels'] ?? []) as $panel) {
        foreach (array_keys((array) ($panel['fields'] ?? [])) as $key) {
            $keys[] = $key;
        }
    }
}
i18n_assert(in_array('site_title', $keys, true) && in_array('shop_per_page', $keys, true), 'HKS-04 option keys are unchanged after translation');
i18n_assert(
    (string) \ErfanSanat\Theme\Admin\OptionsSchema::getDefaults()['shop_per_page'] !== '',
    'HKS-04 defaults still resolve after translation'
);

echo "\nTotal Passed: {$passed}, Failed: {$failed}\n";
exit($failed === 0 ? 0 : 1);
