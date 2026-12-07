<?php
/**
 * UI bugs: intrinsic image attributes for hand-written <img> tags (SEO-20 family).
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$passed = 0;
$failed = 0;

function img_assert(bool $ok, string $label): void {
    global $passed, $failed;
    if ($ok) {
        $passed++;
        echo " [PASS] {$label}\n";
        return;
    }
    $failed++;
    echo " [FAIL] {$label}\n";
}

// A local theme asset with a known intrinsic size must report it.
$attrs = es_image_size_attributes(ERFAN_SANAT_URI . '/assets/images/hero.jpg');
img_assert(
    str_contains($attrs, 'width="1536"') && str_contains($attrs, 'height="1024"'),
    'SEO-20 es_image_size_attributes() reports intrinsic size of a local theme image'
);

// The URL form with a cache-busting query must resolve identically.
$withQuery = es_image_size_attributes(ERFAN_SANAT_URI . '/assets/images/hero.jpg?v=123');
img_assert($withQuery === $attrs, 'SEO-20 query strings do not change the reported size');

// Unknown/remote images must not invent dimensions.
img_assert(
    es_image_size_attributes('https://cdn.example.com/unknown.jpg') === '',
    'SEO-20 unknown remote images produce no width/height attributes'
);
img_assert(es_image_size_attributes('') === '', 'SEO-20 an empty URL produces no attributes');

// Cached square images under wp_upload_dir()/es-square-cache/ must resolve intrinsic dimensions.
$uploads = wp_upload_dir();
$cacheDir = rtrim((string) $uploads['basedir'], '/\\') . DIRECTORY_SEPARATOR . 'es-square-cache';
$cacheFile = $cacheDir . DIRECTORY_SEPARATOR . 'sq-999-640.png';
$cacheUrl = rtrim((string) $uploads['baseurl'], '/') . '/es-square-cache/sq-999-640.png';
$createdCacheDir = !is_dir($cacheDir);
wp_mkdir_p($cacheDir);

if (function_exists('imagecreatetruecolor') && function_exists('imagepng')) {
    $im = imagecreatetruecolor(640, 640);
    imagepng($im, $cacheFile);
    imagedestroy($im);
} else {
    // Minimal valid 1x1 PNG fallback when GD is unavailable.
    file_put_contents(
        $cacheFile,
        base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=')
    );
}

try {
    $expectedDims = function_exists('imagecreatetruecolor') ? '640' : '1';
    $cacheAttrs = es_image_size_attributes($cacheUrl);
    img_assert(
        str_contains($cacheAttrs, 'width="' . $expectedDims . '"') && str_contains($cacheAttrs, 'height="' . $expectedDims . '"'),
        'es-square-cache URL under wp_upload_dir() reports intrinsic width/height'
    );

    $cacheAttrsQuery = es_image_size_attributes($cacheUrl . '?v=999');
    img_assert(
        $cacheAttrsQuery === $cacheAttrs,
        'es-square-cache URL with query string reports identical dimensions'
    );

    $renderedFallback = es_render_image(0, $cacheUrl, 'medium_large', ['alt' => 'Cached square']);
    img_assert(
        str_contains($renderedFallback, 'width="' . $expectedDims . '"') && str_contains($renderedFallback, 'height="' . $expectedDims . '"'),
        'es_render_image() fallback includes width/height for es-square-cache URLs'
    );

    $traversalUrl = rtrim((string) $uploads['baseurl'], '/') . '/es-square-cache/../../assets/images/hero.jpg';
    img_assert(
        es_image_size_attributes($traversalUrl) === '',
        'Path traversal segments under uploads URL are rejected'
    );
} finally {
    if (is_file($cacheFile)) {
        @unlink($cacheFile);
    }
    if ($createdCacheDir && is_dir($cacheDir)) {
        @rmdir($cacheDir);
    }
}

echo "\n---\nTotal Passed: {$passed}, Failed: {$failed}\n";
exit($failed === 0 ? 0 : 1);
