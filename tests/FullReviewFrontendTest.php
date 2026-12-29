<?php
/**
 * Full frontend / a11y / i18n / performance review (2026-12-29). One block per item with its GOAL.
 * Source-level checks: the theme's JS/CSS/templates are read as text; PHP helpers run for real.
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

putenv('ES_TESTS_FORCE_OFFLINE=1');
require_once __DIR__ . '/bootstrap.php';

$root   = dirname(__DIR__);
$passed = 0;
$failed = 0;
function fe_check(bool $ok, string $label, string $detail = ''): void {
    global $passed, $failed;
    $ok ? $passed++ : $failed++;
    echo ($ok ? ' [PASS] ' : ' [FAIL] ') . $label . (!$ok && $detail !== '' ? " — {$detail}" : '') . "\n";
}
function fe_goal(string $id, string $goal): void { echo "\n{$id}\n GOAL: {$goal}\n"; }
function fe_src(string $rel): string { return (string) @file_get_contents(dirname(__DIR__) . '/' . $rel); }
/** Body of a JS function `name(...) {...}` by brace matching; '' when absent. */
function fe_js_fn(string $src, string $name): string {
    if (!preg_match('/function\s+' . preg_quote($name, '/') . '\s*\([^)]*\)\s*\{/', $src, $m, PREG_OFFSET_CAPTURE)) {
        return '';
    }
    $start = $m[0][1] + strlen($m[0][0]);
    $depth = 1;
    $len = strlen($src);
    for ($i = $start; $i < $len; $i++) {
        $c = $src[$i];
        if ($c === '{') { $depth++; }
        elseif ($c === '}') { $depth--; if ($depth === 0) { return substr($src, $start, $i - $start); } }
    }
    return '';
}
function fe_min_has(string $rel, string $needle): bool { return str_contains(fe_src($rel), $needle); }

echo "=== Full frontend review fixes (2026-12-29) ===\n";

// -----------------------------------------------------------------------------
fe_goal('FE-1', 'Product lightbox: opening moves focus into the dialog, Tab is trapped inside it, closing returns focus to the control that opened it.');
$sp = fe_src('assets/js/single-product.js');
$open = fe_js_fn($sp, 'openLightbox');
$close = fe_js_fn($sp, 'closeLightbox');
fe_check(str_contains($open, 'document.activeElement') && str_contains($open, '.focus('), 'openLightbox stores the opener and focuses inside the dialog');
fe_check(str_contains($close, '.focus()'), 'closeLightbox restores focus to the opener');
fe_check(fe_js_fn($sp, 'getLightboxFocusables') !== '' && (bool) preg_match("/e\.key === 'Tab'[\s\S]{0,400}getLightboxFocusables\(\)/", $sp), 'Tab is trapped inside the lightbox');
fe_check(fe_min_has('assets/js/single-product.min.js', '"Tab"'), 'minified bundle rebuilt');

// -----------------------------------------------------------------------------
fe_goal('FE-2', 'RFQ (inquiry) modal traps Tab while open and returns focus to the opener on close, via the shared main.js focus trap.');
$main = fe_src('assets/js/main.js');
fe_check((bool) preg_match('/window\.esFocusTrap\s*=\s*\{[^}]*enable:\s*enableModalFocusTrap[^}]*disable:\s*disableModalFocusTrap/', $main), 'main.js exposes enableModalFocusTrap/disableModalFocusTrap as window.esFocusTrap');
$sp = fe_src('assets/js/single-product.js');
fe_check(str_contains(fe_js_fn($sp, 'openInquiryModal'), 'esFocusTrap.enable(inquiryModal'), 'openInquiryModal enables the trap');
fe_check(str_contains(fe_js_fn($sp, 'closeInquiryModal'), 'esFocusTrap.disable(inquiryModal'), 'closeInquiryModal disables it (restores focus)');
fe_check(fe_min_has('assets/js/main.min.js', 'esFocusTrap') && fe_min_has('assets/js/single-product.min.js', 'esFocusTrap'), 'minified bundles rebuilt');

// -----------------------------------------------------------------------------
fe_goal('FE-3', 'Gallery thumbnails keep a visible keyboard focus ring (outline:none is paired with a :focus-visible style).');
$wc = fe_src('assets/css/woocommerce-custom.css');
fe_check((bool) preg_match('/\.es-thumb-btn:focus-visible\s*\{[^}]*outline:\s*2px solid/', $wc), 'woocommerce-custom.css has .es-thumb-btn:focus-visible outline');
fe_check(str_contains(fe_src('assets/css/woocommerce-custom.min.css'), '.es-thumb-btn:focus-visible'), 'minified CSS rebuilt');

//@@NEXT@@

echo "\nResult: {$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
