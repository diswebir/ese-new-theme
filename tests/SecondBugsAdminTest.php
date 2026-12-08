<?php
/**
 * Regression Tests for Admin/Elementor/Nav Second-Round Bugs (ADM-01 .. ADM-18).
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$failures = [];
$passed   = 0;

$assert = static function (bool $condition, string $label) use (&$failures, &$passed): void {
    if ($condition) {
        $passed++;
        echo "[PASS] {$label}\n";
    } else {
        $failures[] = $label;
        echo "[FAIL] {$label}\n";
    }
};

// ---------------------------------------------------------------------------
// ADM-01: NavMenuMetaBox shared fields class & JS syncDepthVisibility
// ---------------------------------------------------------------------------
$navBoxPhp = (string) file_get_contents(__DIR__ . '/../inc/Navigation/NavMenuMetaBox.php');
$navBoxJs  = (string) file_get_contents(__DIR__ . '/../assets/js/admin-nav-menus.js');

$assert(
    str_contains($navBoxPhp, 'es-menu-shared-fields'),
    'ADM-01: NavMenuMetaBox renders es-menu-shared-fields container for icon/badge'
);
$assert(
    str_contains($navBoxJs, '.es-menu-shared-fields')
    && str_contains($navBoxJs, "\$shared.find(':input').prop('disabled', !touched)"),
    'ADM-01: admin-nav-menus.js re-enables shared fields when meta box is touched'
);

// ---------------------------------------------------------------------------
// ADM-02: admin-product-metabox.js restores detached <option>s on submit & uses option ref
// ---------------------------------------------------------------------------
$pmbJs = (string) file_get_contents(__DIR__ . '/../assets/js/admin-product-metabox.js');
$assert(
    str_contains($pmbJs, '_esPmbOptions')
    && str_contains($pmbJs, "form.addEventListener('submit'")
    && str_contains($pmbJs, 'option.selected = false')
    && !str_contains($pmbJs, 'list.options[i].selected = false'),
    'ADM-02: admin-product-metabox.js restores detached options on form submit and deselects via option reference'
);

echo "\nTotal: {$passed} passed, " . count($failures) . " failed.\n";
if (!empty($failures)) {
    exit(1);
}
