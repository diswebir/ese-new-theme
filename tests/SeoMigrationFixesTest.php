<?php
/**
 * Regression tests for the erfansanat.com -> new theme SEO migration fixes:
 * 1. es_resolve_url() keeps scheme-less absolute URLs instead of gluing them onto home_url().
 * 2. SeoOverrides reads hand-written titles/descriptions (theme, then legacy Rank Math, then Yoast)
 *    and resolves their template variables.
 * 3. Legacy /en/ and /ar/ URLs map to their Persian path.
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$passed = 0;
$failed = 0;

function smf_assert(bool $cond, string $label, string $detail = ''): void {
    global $passed, $failed;
    if ($cond) {
        $passed++;
        echo " [PASS] {$label}\n";
    } else {
        $failed++;
        echo " [FAIL] {$label}" . ($detail !== '' ? " — {$detail}" : '') . "\n";
    }
}

echo "=== Running SEO Migration Fixes Suite ===\n\n";

// 1. es_resolve_url
$home = home_url('/');
$r = es_resolve_url('new.erfansanat.com/product_cat/strings-and-lighting-decorations/');
smf_assert(!str_contains($r, '/new.erfansanat.com/new.erfansanat.com') && str_ends_with($r, '://new.erfansanat.com/product_cat/strings-and-lighting-decorations/'), 'scheme-less absolute URL is not glued onto home_url()', $r);
smf_assert(es_resolve_url('/shop/') === home_url('/shop/'), 'root-relative path still resolves against home_url()');
smf_assert(es_resolve_url('product_cat/light-tree/') === home_url('/product_cat/light-tree/'), 'relative path without a host still resolves against home_url()', es_resolve_url('product_cat/light-tree/'));
smf_assert(es_resolve_url('https://erfansanat.com/x/') === 'https://erfansanat.com/x/', 'absolute URL unchanged');
smf_assert(!str_starts_with(es_resolve_url('hero.webp'), 'http://hero') && !str_starts_with(es_resolve_url('hero.webp'), 'https://hero'), 'bare asset filename is not mistaken for a host', es_resolve_url('hero.webp'));

// 2. SeoOverrides
$S = \ErfanSanat\Theme\SEO\SeoOverrides::class;
$GLOBALS['__es_post_meta'][501] = ['rank_math_title' => '%title% %sep% نورپردازی شهری و تزئینی پیشرفته', 'rank_math_description' => 'توضیح دستی رنک‌مث'];
smf_assert($S::rawValue('title', 'post', 501) === '%title% %sep% نورپردازی شهری و تزئینی پیشرفته', 'legacy rank_math_title is read');
smf_assert($S::rawValue('description', 'post', 501) === 'توضیح دستی رنک‌مث', 'legacy rank_math_description is read');
$GLOBALS['__es_post_meta'][501]['_es_seo_title'] = 'عنوان دستی قالب';
smf_assert($S::rawValue('title', 'post', 501) === 'عنوان دستی قالب', 'theme field wins over legacy Rank Math meta');
$GLOBALS['__es_post_meta'][502] = ['_yoast_wpseo_metadesc' => 'توضیح یوست'];
smf_assert($S::rawValue('description', 'post', 502) === 'توضیح یوست', 'legacy Yoast description is read as last resort');
smf_assert($S::rawValue('title', 'post', 503) === '', 'empty when nothing was written by hand');

$resolved = $S::resolveVariables('%title% %sep% نورپردازی شهری %unknown_var%', 'post', 501);
smf_assert($resolved === 'عنوان نمونه | نورپردازی شهری', 'Rank Math variables resolved and unknown ones dropped', $resolved);
$resolved = $S::resolveVariables('%title% %sep% %sitename%', 'post', 501);
smf_assert(str_starts_with($resolved, 'عنوان نمونه | ') && !str_contains($resolved, '%'), '%sitename% resolved', $resolved);
smf_assert($S::resolveVariables('بدون متغیر', 'post', 501) === 'بدون متغیر', 'plain text passes through');

// 3. Legacy language prefixes
$L = \ErfanSanat\Theme\SEO\LegacyLanguageRedirects::class;
smf_assert($L::strippedPath('/en/product/delsa-light-tree/') === '/product/delsa-light-tree/', '/en/product/... maps to the Persian product path');
smf_assert($L::strippedPath('/ar/') === '/', '/ar/ maps to home');
smf_assert($L::strippedPath('/en') === '/', '/en maps to home');
smf_assert($L::strippedPath('/energy-efficient-urban-lighting/') === null, 'paths that merely start with "en" are untouched');
smf_assert($L::strippedPath('/product/arya/?x=1') === null, 'normal paths untouched');

echo "\nSummary: {$passed} Passed, {$failed} Failed.\n";
exit($failed > 0 ? 1 : 0);
