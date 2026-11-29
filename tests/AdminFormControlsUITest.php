<?php
/**
 * Admin Form Controls UI Regression Test (TDD).
 *
 * Verifies modern RTL SaaS styling for dropdowns, inputs, textareas, code boxes,
 * image & video pickers, color pickers, range sliders, repeaters, and Visual Site Studio controls.
 */

if (!defined('ABSPATH')) {
    define('ABSPATH', __DIR__ . '/../');
}

$passed = 0;
$failed = 0;

function assertFormControl(string $id, string $description, bool $condition, string $detail = ''): void {
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "  [PASS] {$id}: {$description}\n";
    } else {
        $failed++;
        echo "  [FAIL] {$id}: {$description}" . ($detail ? " — {$detail}" : '') . "\n";
    }
}

$adminCssPath  = __DIR__ . '/../assets/css/admin-options.css';
$studioCssPath = __DIR__ . '/../assets/css/admin-visual-studio.css';

$adminCss  = file_exists($adminCssPath) ? (string) file_get_contents($adminCssPath) : '';
$studioCss = file_exists($studioCssPath) ? (string) file_get_contents($studioCssPath) : '';

echo "Running Admin Form Controls UI Tests...\n";

// AFC-01: .es-select has appearance: none, 42px height, max-width: 100%, RTL left padding, and SVG chevron
$hasSelectRule = (bool) preg_match(
    '/\.es-select\s*\{[^}]*appearance:\s*none\s*!important[^}]*height:\s*42px\s*!important[^}]*padding:\s*0\s+14px\s+0\s+40px\s*!important[^}]*background-image:\s*url\("data:image\/svg\+xml/s',
    $adminCss
);
$hasMaxWidth = (bool) preg_match('/\.es-input,\s*\.es-textarea,\s*\.es-select\s*\{[^}]*max-width:\s*100%\s*!important/s', $adminCss);
assertFormControl(
    'AFC-01',
    '.es-select defines appearance:none, 42px height, max-width:100%, RTL padding, and SVG chevron',
    $hasSelectRule && $hasMaxWidth,
    'Missing .es-select custom chevron or height/padding rules'
);

// AFC-02: Hover & focus states with emerald #047857 and preserved .es-input--ltr
$hasFocusEmerald = (bool) preg_match('/\.es-input:focus,\s*\.es-textarea:focus,\s*\.es-select:focus\s*\{[^}]*border-color:\s*#047857\s*!important[^}]*box-shadow:/s', $adminCss);
$hasHoverState   = (bool) preg_match('/\.es-input:hover,\s*\.es-textarea:hover,\s*\.es-select:hover\s*\{[^}]*border-color:\s*#94a3b8\s*!important/s', $adminCss);
$hasLtrPreserved = (bool) preg_match('/\.es-input--ltr\s*\{[^}]*direction:\s*ltr\s*!important/s', $adminCss);
assertFormControl(
    'AFC-02',
    'Hover & emerald focus states exist for inputs/textareas/selects and .es-input--ltr is preserved',
    $hasFocusEmerald && $hasHoverState && $hasLtrPreserved,
    'Missing hover/focus states or .es-input--ltr'
);

// AFC-03: .es-video__pick and .es-video__remove have modern inline-flex styling matching image picker
$hasVideoPick   = (bool) preg_match('/\.es-video__pick\s*\{[^}]*display:\s*inline-flex\s*!important[^}]*align-items:\s*center[^}]*justify-content:\s*center/s', $adminCss);
$hasVideoRemove = (bool) preg_match('/\.es-video__remove\s*\{[^}]*display:\s*inline-flex\s*!important[^}]*align-items:\s*center[^}]*justify-content:\s*center/s', $adminCss);
assertFormControl(
    'AFC-03',
    '.es-video__pick and .es-video__remove are styled as modern inline-flex buttons',
    $hasVideoPick && $hasVideoRemove,
    'Missing .es-video__pick or .es-video__remove inline-flex button styles'
);

// AFC-04: .es-image__preview.has-image has subtle checkerboard background for transparent/white logos
$hasCheckerboard = (bool) preg_match('/\.es-image__preview\.has-image\s*\{[^}]*background-image:\s*linear-gradient\(45deg/s', $adminCss);
assertFormControl(
    'AFC-04',
    '.es-image__preview.has-image uses subtle checkerboard background for transparent/white logos',
    $hasCheckerboard,
    'Missing checkerboard linear-gradient on .es-image__preview.has-image'
);

// AFC-05: .es-color (:focus-within), .es-range__val pill, and .es-repeater__add button
$hasColorFocus   = str_contains($adminCss, '.es-color:focus-within');
$hasRangePill    = (bool) preg_match('/\.es-range__val\s*\{[^}]*background:\s*#ecfdf5[^}]*border-radius:\s*8px/s', $adminCss);
$hasRepeaterAdd  = (bool) preg_match('/\.es-repeater__add\s*\{[^}]*display:\s*inline-flex\s*!important/s', $adminCss);
assertFormControl(
    'AFC-05',
    '.es-color:focus-within, .es-range__val pill, and .es-repeater__add button are styled',
    $hasColorFocus && $hasRangePill && $hasRepeaterAdd,
    'Missing .es-color:focus-within, .es-range__val pill, or .es-repeater__add styles'
);

// AFC-06: Visual Site Studio .es-vs-page-sel SVG chevron and narrow-inspector overrides
$hasStudioPageSel = (bool) preg_match('/\.es-vs-page-sel\s*\{[^}]*appearance:\s*none\s*!important/s', $studioCss)
    && (bool) preg_match('/\.es-vs-page-sel\s*\{[^}]*background-image:\s*url\("data:image\/svg\+xml/s', $studioCss);
$hasStudioOverrides = str_contains($studioCss, '.es-vs-inspector .es-select')
    && str_contains($studioCss, '.es-vs-inspector .es-input')
    && str_contains($studioCss, '.es-vs-inspector .es-image')
    && str_contains($studioCss, '.es-vs-inspector .es-video');
assertFormControl(
    'AFC-06',
    'admin-visual-studio.css adds SVG chevron to .es-vs-page-sel and compact inspector overrides',
    $hasStudioPageSel && $hasStudioOverrides,
    'Missing .es-vs-page-sel chevron or .es-vs-inspector overrides'
);

echo "\nTotal Passed: {$passed}, Failed: {$failed}\n";
exit($failed === 0 ? 0 : 1);
