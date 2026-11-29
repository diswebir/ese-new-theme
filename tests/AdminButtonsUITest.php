<?php
/**
 * Admin Panel Buttons UI Regression Test (TDD).
 *
 * Verifies modern RTL SaaS button styling for:
 * - .es-repeater__footer, .es-repeater__add, .es-repeater__delete
 * - #es-btn-reset-options in sticky save bar
 * - .es-jump-tab-btn in empty sections notice
 * - .es-btn-delete-custom-font in Font Studio
 * - .es-menu-source-banner .button and .es-menu-loc-card__actions .button
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    define('ABSPATH', __DIR__ . '/../');
}

$passed = 0;
$failed = 0;

function assertAdminBtn(string $id, string $description, bool $condition, string $detail = ''): void {
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "  [PASS] {$id}: {$description}\n";
    } else {
        $failed++;
        echo "  [FAIL] {$id}: {$description}" . ($detail ? " — {$detail}" : '') . "\n";
    }
}

$adminCssPath = __DIR__ . '/../assets/css/admin-options.css';
$adminCss     = file_exists($adminCssPath) ? (string) file_get_contents($adminCssPath) : '';

echo "Running Admin Buttons UI Tests...\n";

// AB-01: .es-repeater__footer has explicit flex/container styling
$hasRepeaterFooter = (bool) preg_match('/\.es-repeater__footer\s*\{[^}]*display:\s*flex/s', $adminCss)
    && (bool) preg_match('/\.es-repeater__footer\s*\{[^}]*border-radius:/s', $adminCss);
assertAdminBtn(
    'AB-01',
    '.es-repeater__footer defines flex layout and rounded container styling',
    $hasRepeaterFooter,
    'Missing .es-repeater__footer layout/container rules in admin-options.css'
);

// AB-02: .es-repeater__add keeps inline-flex !important and has focus/active + dashicon alignment
$hasRepeaterAddBase  = (bool) preg_match('/\.es-repeater__add\s*\{[^}]*display:\s*inline-flex\s*!important[^}]*line-height:\s*1\s*!important/s', $adminCss);
$hasRepeaterAddIcon  = (bool) preg_match('/\.es-repeater__add\s+\.dashicons\s*\{[^}]*margin:\s*0\s*!important/s', $adminCss);
assertAdminBtn(
    'AB-02',
    '.es-repeater__add defines inline-flex, line-height: 1, and clean dashicons alignment',
    $hasRepeaterAddBase && $hasRepeaterAddIcon,
    'Missing line-height: 1 or .dashicons margin/alignment on .es-repeater__add'
);

// AB-03: .es-repeater__delete is styled as a modern square icon button (inline-flex + border + border-radius)
$hasRepeaterDelete = (bool) preg_match('/\.es-repeater__delete\s*\{[^}]*display:\s*inline-flex[^}]*align-items:\s*center[^}]*justify-content:\s*center[^}]*border-radius:\s*8px/s', $adminCss);
assertAdminBtn(
    'AB-03',
    '.es-repeater__delete is styled as a modern 8px-rounded inline-flex icon button',
    $hasRepeaterDelete,
    'Missing inline-flex / border-radius: 8px on .es-repeater__delete'
);

// AB-04: #es-btn-reset-options has cohesive danger-pill styling in .es-save-bar
$hasResetBtn = (bool) preg_match('/#es-btn-reset-options\s*\{[^}]*display:\s*inline-flex\s*!important[^}]*border-radius:\s*10px\s*!important/s', $adminCss);
assertAdminBtn(
    'AB-04',
    '#es-btn-reset-options defines modern inline-flex danger button styling',
    $hasResetBtn,
    'Missing #es-btn-reset-options styling in admin-options.css'
);

// AB-05: .es-jump-tab-btn has Emerald SaaS primary button styling
$hasJumpBtn = (bool) preg_match('/\.es-empty-sections-notice\s+\.es-jump-tab-btn\s*\{[^}]*display:\s*inline-flex\s*!important[^}]*background:\s*#047857\s*!important/s', $adminCss);
assertAdminBtn(
    'AB-05',
    '.es-jump-tab-btn uses Emerald (#047857) inline-flex button styling',
    $hasJumpBtn,
    'Missing Emerald styling on .es-empty-sections-notice .es-jump-tab-btn'
);

// AB-06: .es-btn-delete-custom-font and menu action buttons have modern styling
$hasFontDeleteBtn = (bool) preg_match('/\.es-btn-delete-custom-font\s*\{[^}]*display:\s*inline-flex\s*!important[^}]*border-radius:\s*8px\s*!important/s', $adminCss);
$hasMenuBtns      = (bool) preg_match('/\.es-menu-source-banner\s+\.button\s*\{[^}]*display:\s*inline-flex\s*!important/s', $adminCss)
    && (bool) preg_match('/\.es-menu-loc-card__actions\s+\.button\s*\{[^}]*display:\s*inline-flex\s*!important/s', $adminCss);
assertAdminBtn(
    'AB-06',
    '.es-btn-delete-custom-font and menu location/banner buttons are styled with inline-flex',
    $hasFontDeleteBtn && $hasMenuBtns,
    'Missing modern inline-flex styling for custom font delete or menu buttons'
);

echo "\nTotal Passed: {$passed}, Failed: {$failed}\n";
exit($failed === 0 ? 0 : 1);
