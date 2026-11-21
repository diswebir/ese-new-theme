<?php
/**
 * TDD Test Suite: Single Product Gallery Slider & Full-Width Tabs Layout
 *
 * Verifies:
 * 1. Single product description tab is full width and usages section is placed underneath it (not side-by-side).
 * 2. Product gallery has slider navigation buttons (prev/next) and slide counter.
 * 3. Thumbnail gallery is a single-row horizontal slider track (not multi-line grid).
 * 4. single-product.js implements slider prev/next controls, counter updates, and thumbnail auto-scroll.
 * 5. woocommerce-custom.css contains styling for single-row slider and thumbnail transitions.
 */

$rootDir = dirname(__DIR__);
$passCount = 0;
$failCount = 0;

function testAssert($label, $condition, $message = '') {
    global $passCount, $failCount;
    if ($condition) {
        echo " [PASS] {$label}: {$message}\n";
        $passCount++;
    } else {
        echo " [FAIL] {$label}: {$message}\n";
        $failCount++;
    }
}

echo "\n=================================================================\n";
echo "  TDD TEST: SINGLE PRODUCT GALLERY SLIDER & TABS RESTRUCTURE     \n";
echo "=================================================================\n\n";

// 1. Single Product Description & Project Applications Layout
$singleProductFile = $rootDir . '/woocommerce/single-product.php';
$singleProductCode = file_exists($singleProductFile) ? file_get_contents($singleProductFile) : '';

$panelDescPos = strpos($singleProductCode, 'id="tab-panel-desc"');
$panelSpecsPos = strpos($singleProductCode, 'id="tab-panel-specs"');
$panelDescSub = ($panelDescPos !== false && $panelSpecsPos !== false) ? substr($singleProductCode, $panelDescPos, $panelSpecsPos - $panelDescPos) : '';

$hasNoSideBySideGrid = !str_contains($panelDescSub, 'lg:grid-cols-12') && !str_contains($panelDescSub, 'lg:col-span-7');
$contentPos = strpos($panelDescSub, 'the_content');
$oldUsagesRemoved = !str_contains($panelDescSub, 'کاربردهای اصلی در پروژه‌ها');
$newProjectTypesPresent = str_contains($panelDescSub, 'کاربرد این محصول در انواع پروژه‌های نورپردازی شهری');
$usagesUnderDescription = ($contentPos !== false && $newProjectTypesPresent && $oldUsagesRemoved && str_contains($panelDescSub, '$projectTypes as $pt'));

testAssert(
    'Step 1',
    $hasNoSideBySideGrid && $usagesUnderDescription,
    'Description panel removes "کاربردهای اصلی در پروژه‌ها" and replaces it with full-width "کاربرد این محصول در انواع پروژه‌های نورپردازی شهری:"'
);

// 2. Product Gallery Slider Controls (Prev, Next, Counter)
$galleryFile = $rootDir . '/template-parts/product/gallery.php';
$galleryCode = file_exists($galleryFile) ? file_get_contents($galleryFile) : '';

$hasPrevBtn = str_contains($galleryCode, 'id="ese-prod-slider-prev"') || str_contains($galleryCode, 'ese-prod-slider-prev');
$hasNextBtn = str_contains($galleryCode, 'id="ese-prod-slider-next"') || str_contains($galleryCode, 'ese-prod-slider-next');
$hasCounter = str_contains($galleryCode, 'id="ese-prod-slider-counter"') || str_contains($galleryCode, 'ese-prod-slider-counter');

testAssert(
    'Step 2',
    $hasPrevBtn && $hasNextBtn && $hasCounter,
    'Main gallery image features prev and next slider buttons and slide counter badge'
);

// 3. Thumbnail Gallery is Single-Row Horizontal Track (Not Multi-Line Grid)
$hasNoGridCols = !str_contains($galleryCode, 'grid-cols-4') && !str_contains($galleryCode, 'grid-cols-5');
$hasHorizontalTrack = (str_contains($galleryCode, 'overflow-x-auto') || str_contains($galleryCode, 'ese-prod-thumbs-track')) &&
                      str_contains($galleryCode, 'shrink-0');

testAssert(
    'Step 3',
    $hasNoGridCols && $hasHorizontalTrack,
    'Thumbnail container is a single-row horizontal slider track without multi-line wrapping grid'
);

// 4. single-product.js Slider Logic (Prev/Next, Counter, Auto-scroll Thumbnails)
$singleProductJs = file_exists($rootDir . '/assets/js/single-product.js') ? file_get_contents($rootDir . '/assets/js/single-product.js') : '';

$hasSliderPrevNextListeners = str_contains($singleProductJs, 'ese-prod-slider-prev') && str_contains($singleProductJs, 'ese-prod-slider-next');
$hasCounterUpdate = str_contains($singleProductJs, 'sliderCounter') || str_contains($singleProductJs, 'ese-prod-slider-counter');
$hasThumbAutoScroll = str_contains($singleProductJs, 'scrollIntoView') || str_contains($singleProductJs, 'scrollLeft');

testAssert(
    'Step 4',
    $hasSliderPrevNextListeners && $hasCounterUpdate && $hasThumbAutoScroll,
    'single-product.js implements slider prev/next controls, counter synchronization, and active thumbnail auto-scroll'
);

// 5. woocommerce-custom.css Styling for Gallery Slider & Thumbnails Track
$wcCustomCss = file_exists($rootDir . '/assets/css/woocommerce-custom.css') ? file_get_contents($rootDir . '/assets/css/woocommerce-custom.css') : '';

$hasGallerySliderCss = str_contains($wcCustomCss, 'ese-prod-thumbs-track') || str_contains($wcCustomCss, 'ese-gallery-track');

testAssert(
    'Step 5',
    $hasGallerySliderCss,
    'woocommerce-custom.css defines dedicated styling for single-product thumbnail track and slider'
);

echo "\n=================================================================\n";
echo "  TOTAL: {$passCount} PASSED / {$failCount} FAILED\n";
echo "=================================================================\n\n";

exit($failCount === 0 ? 0 : 1);
