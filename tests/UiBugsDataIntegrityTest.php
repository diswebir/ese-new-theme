<?php
/**
 * UI Bugs data-integrity suite (uibugs.md wave 1).
 *
 * Covers:
 * - PMB-01 / MBX-02: Persian & Arabic digits normalize to ASCII at write time.
 * - SEO-09: postal code digits normalized before JSON-LD output.
 * - SEO-14: GTIN length + check digit validation.
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    define('ABSPATH', __DIR__ . '/');
}

require_once __DIR__ . '/../inc/Helpers.php';

$passed = 0;
$failed = 0;

function uibugs_assert(bool $condition, string $label): void {
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo " [PASS] {$label}\n";
        return;
    }
    $failed++;
    echo " [FAIL] {$label}\n";
}

// --- PMB-01: Persian/Arabic digit normalization -------------------------
uibugs_assert(es_ascii_digits('۸۴۱۸۱۴۸۶۷۸') === '8418148678', 'PMB-01 converts Persian digits to ASCII');
uibugs_assert(es_ascii_digits('٤٠٠٦٣٨١') === '4006381', 'PMB-01 converts Arabic-Indic digits to ASCII');
uibugs_assert(es_ascii_digits('کد ۸۵۴۰') === 'کد 8540', 'PMB-01 keeps surrounding text and converts digits');
uibugs_assert(es_ascii_digits('۰۵۴۳') === '0543', 'PMB-01 preserves leading zeros');
uibugs_assert(es_ascii_digits(' 4006381333931 ') === ' 4006381333931 ', 'PMB-01 leaves ASCII values untouched');

// --- SEO-14: GTIN validation -------------------------------------------
uibugs_assert(es_is_valid_gtin('4006381333931') === true, 'SEO-14 accepts a valid EAN-13 check digit');
uibugs_assert(es_is_valid_gtin('4006381333932') === false, 'SEO-14 rejects a wrong EAN-13 check digit');
uibugs_assert(es_is_valid_gtin('036000291452') === true, 'SEO-14 accepts a valid UPC-A (12 digits)');
uibugs_assert(es_is_valid_gtin('12345') === false, 'SEO-14 rejects unsupported lengths');
uibugs_assert(es_is_valid_gtin('400638133393') === false, 'SEO-14 rejects 12-digit values with bad check digit');
uibugs_assert(es_is_valid_gtin('abcdefghijklm') === false, 'SEO-14 rejects non-numeric input');
uibugs_assert(es_is_valid_gtin('۴۰۰۶۳۸۱۳۳۳۹۳۱') === true, 'SEO-14 normalizes Persian digits before validating');

// es_normalize_gtin() is the single entry point used by writes and schema output.
uibugs_assert(es_normalize_gtin('۴۰۰۶۳۸۱۳۳۳۹۳۱') === '4006381333931', 'SEO-14 normalize returns ASCII GTIN when valid');
uibugs_assert(es_normalize_gtin('4006381333932') === '', 'SEO-14 normalize drops invalid GTIN');
uibugs_assert(es_normalize_gtin('') === '', 'SEO-14 normalize keeps empty values empty');

// --- SEO-09: postal code normalization --------------------------------
uibugs_assert(es_ascii_digits('۸۴۱۸۱۴۸۶۷۸') === '8418148678', 'SEO-09 postal code digits can be normalized before output');

echo "\n---\nTotal Passed: {$passed}, Failed: {$failed}\n";
exit($failed === 0 ? 0 : 1);
