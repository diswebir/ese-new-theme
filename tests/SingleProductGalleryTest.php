<?php
/**
 * Single Product Gallery Lightbox & Deduplication Test.
 */

if (!defined('ABSPATH')) {
    define('ABSPATH', __DIR__ . '/../');
}

$passed = 0;
$failed = 0;

function assertCondition(string $name, bool $condition, string $detail = ''): void {
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "  [PASS] {$name}\n";
    } else {
        $failed++;
        echo "  [FAIL] {$name}" . ($detail ? " - {$detail}" : "") . "\n";
    }
}

echo "Running Single Product Gallery & Lightbox Tests...\n";

$galleryFile = __DIR__ . '/../template-parts/product/gallery.php';
$content = file_exists($galleryFile) ? file_get_contents($galleryFile) : '';

// Test 1: Deduplication logic exists for $mainImgId in $galleryIds
$hasDedup = str_contains($content, 'mainImgId') && (str_contains($content, 'array_diff') || str_contains($content, 'array_filter') || str_contains($content, '!== (int) $mainImgId'));
assertCondition(
    'Gallery deduplicates $galleryIds to prevent repeating $mainImgId',
    $hasDedup,
    'Deduplication logic missing'
);

// Test 2: Lightbox modal markup exists in single product gallery
$hasLightbox = str_contains($content, 'ese-prod-lightbox') || str_contains($content, 'ese-lightbox');
assertCondition(
    'Lightbox modal exists in product gallery',
    $hasLightbox,
    'Lightbox modal container missing'
);

// Test 3: Zoom button on main image exists
$hasZoomBtn = str_contains($content, 'open-lightbox-btn') || str_contains($content, 'cursor-zoom-in');
assertCondition(
    'Main image has zoom cursor or lightbox open button',
    $hasZoomBtn,
    'Zoom button or cursor missing on main image'
);

echo "\nTotal Passed: {$passed}, Failed: {$failed}\n";
exit($failed === 0 ? 0 : 1);
