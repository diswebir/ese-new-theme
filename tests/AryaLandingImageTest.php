<?php
/**
 * Regression test for Arya Landing page (`page-templates/page-landing-arya.php`) image resolution
 * and intrinsic dimensions (`arya_image` supporting relative paths, attachment IDs, URLs, and width/height).
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$passed = 0;
$failed = 0;

function arya_assert(bool $cond, string $label): void {
    global $passed, $failed;
    if ($cond) {
        $passed++;
        echo " [PASS] {$label}\n";
        return;
    }
    $failed++;
    echo " [FAIL] {$label}\n";
}

$templatePath = dirname(__DIR__) . '/page-templates/page-landing-arya.php';
arya_assert(is_file($templatePath), 'page-landing-arya.php exists');

$overrideOptions = [];
add_filter('option_ese_theme_options', static function ($val) use (&$overrideOptions) {
    $base = is_array($val) ? $val : [];
    return array_merge($base, $overrideOptions);
}, 999);

$extractAryaImgTag = static function (string $html): string {
    if (preg_match('/<img[^>]*درب بازکن کارتی آریا[^>]*>|<img[^>]*class="[^"]*object-contain[^"]*"[^>]*>/u', $html, $m)) {
        // Prefer the img whose alt contains آریا if multiple match
        if (preg_match_all('/<img[^>]+>/u', $html, $all)) {
            foreach ($all[0] as $tag) {
                if (str_contains($tag, 'درب بازکن کارتی آریا') || str_contains($tag, 'h-full w-full object-contain')) {
                    return $tag;
                }
            }
        }
        return $m[0];
    }
    return '';
};

$renderAryaTemplate = static function (array $opts) use (&$overrideOptions, $templatePath, $extractAryaImgTag): array {
    $overrideOptions = $opts;
    if (!ES_TESTS_WP_LIVE) {
        $existing = is_array($GLOBALS['__es_options']['ese_theme_options'] ?? null)
            ? $GLOBALS['__es_options']['ese_theme_options']
            : [];
        $GLOBALS['__es_options']['ese_theme_options'] = array_merge($existing, $opts);
    }
    if (function_exists('es_clear_options_cache')) {
        es_clear_options_cache();
    }
    ob_start();
    include $templatePath;
    $html = (string) ob_get_clean();
    return [$html, $extractAryaImgTag($html)];
};

$expectedFallbackUrl = es_asset('images/light-sphere.jpg');
$expectedFallbackBase = basename((string) strtok($expectedFallbackUrl, '?#'));
$expectedHeroUrl = es_asset('images/hero.jpg');
$expectedHeroBase = basename((string) strtok($expectedHeroUrl, '?#'));

// 1. Default empty value -> light-sphere asset with intrinsic width & height attributes
[, $imgDefault] = $renderAryaTemplate(['arya_image' => '']);
arya_assert(
    $imgDefault !== '' && str_contains($imgDefault, $expectedFallbackBase),
    "Empty arya_image falls back to {$expectedFallbackBase}"
);
arya_assert(
    (bool) preg_match('/\bwidth="\d+"/i', $imgDefault) && (bool) preg_match('/\bheight="\d+"/i', $imgDefault),
    'Fallback arya_image renders explicit width and height attributes'
);

// 2. Relative theme asset path -> resolves to assets/images/hero.* with intrinsic dimensions
[, $imgRel] = $renderAryaTemplate(['arya_image' => 'images/hero.jpg']);
arya_assert(
    $imgRel !== '' && str_contains($imgRel, $expectedHeroBase),
    "Relative theme path arya_image (images/hero.jpg) resolves to {$expectedHeroBase}"
);
arya_assert(
    (bool) preg_match('/\bwidth="\d+"/i', $imgRel) && (bool) preg_match('/\bheight="\d+"/i', $imgRel),
    'Relative theme path arya_image outputs explicit width and height attributes'
);

// 3. Full valid URL -> preserved
[, $imgUrl] = $renderAryaTemplate(['arya_image' => 'https://cdn.example.com/arya-custom.webp']);
arya_assert(
    str_contains($imgUrl, 'https://cdn.example.com/arya-custom.webp'),
    'Full HTTPS URL arya_image is preserved'
);

// 4. Unsafe protocol -> blocked and falls back safely to light-sphere
[, $imgXss] = $renderAryaTemplate(['arya_image' => 'javascript:alert(1)']);
arya_assert(
    !str_contains($imgXss, 'javascript:') && str_contains($imgXss, $expectedFallbackBase),
    'Unsafe javascript: URL in arya_image is rejected safely'
);

// 5. Numeric non-existent attachment ID -> safe fallback to light-sphere
[, $imgBadId] = $renderAryaTemplate(['arya_image' => '999999999']);
arya_assert(
    str_contains($imgBadId, $expectedFallbackBase),
    'Non-existent numeric attachment ID falls back safely to light-sphere'
);

// 6. Real Media Library attachment ID (when live WP DB has an image attachment)
if (ES_TESTS_WP_LIVE && function_exists('get_posts')) {
    $attIds = get_posts([
        'post_type'      => 'attachment',
        'post_mime_type' => 'image',
        'post_status'    => 'inherit',
        'posts_per_page' => 1,
        'fields'         => 'ids',
    ]);
    if (!empty($attIds)) {
        $attId  = (int) $attIds[0];
        $attUrl = (string) wp_get_attachment_image_url($attId, 'large');
        [, $imgIdTag] = $renderAryaTemplate(['arya_image' => (string) $attId]);
        arya_assert(
            $attUrl !== '' && str_contains($imgIdTag, basename((string) strtok($attUrl, '?'))),
            "Numeric attachment ID ({$attId}) resolves to Media Library image URL"
        );
        arya_assert(
            (bool) preg_match('/\bwidth="\d+"/i', $imgIdTag) && (bool) preg_match('/\bheight="\d+"/i', $imgIdTag),
            "Numeric attachment ID ({$attId}) renders width and height attributes"
        );
    }
}

echo "\n---\nTotal Passed: {$passed}, Failed: {$failed}\n";
exit($failed === 0 ? 0 : 1);
