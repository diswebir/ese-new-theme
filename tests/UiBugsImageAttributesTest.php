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

echo "\n---\nTotal Passed: {$passed}, Failed: {$failed}\n";
exit($failed === 0 ? 0 : 1);
