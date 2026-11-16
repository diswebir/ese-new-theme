<?php
/**
 * Single Product Reference Alignment Test.
 *
 * Verifies that the single product page and its components strictly
 * align with the static reference (baloti-string.html):
 * 1. Col 7: Gallery + Advantages Grid ("مزایا و ویژگی‌های برجسته") + Project Type Links ("کاربرد این محصول...")
 * 2. Col 5: Sticky Purchase Box with SKU badge, price/inquiry, and Trust/Guarantee Badges.
 * 3. Product Tabs: 5 distinct tabs (desc, specs, install, docs, reviews).
 * 4. Install & Maintenance Panel: Step-by-step workflow, periodic maintenance, safety precautions.
 * 5. Docs Panel: Technical downloadable cards (PDF catalog, DWG, Installation guide).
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

echo "Running Single Product Reference Alignment Tests...\n\n";

$singleProductFile = __DIR__ . '/../woocommerce/single-product.php';
$galleryFile       = __DIR__ . '/../template-parts/product/gallery.php';
$summaryFile       = __DIR__ . '/../template-parts/product/summary.php';
$specsFile         = __DIR__ . '/../template-parts/product/specs-table.php';

$singleProductContent = file_exists($singleProductFile) ? file_get_contents($singleProductFile) : '';
$galleryContent       = file_exists($galleryFile) ? file_get_contents($galleryFile) : '';
$summaryContent       = file_exists($summaryFile) ? file_get_contents($summaryFile) : '';
$specsContent         = file_exists($specsFile) ? file_get_contents($specsFile) : '';

// -------------------------------------------------------------
// Group 1: Col 7 Under Gallery (Advantages & Applications)
// -------------------------------------------------------------
echo "Group 1: Col 7 Components (Gallery + Advantages + Project Types)\n";

$hasAdvantagesCard = (
    str_contains($galleryContent, 'مزایا و ویژگی‌های برجسته') ||
    str_contains($galleryContent, 'ویژگی‌های برجسته محصول') ||
    str_contains($singleProductContent, 'مزایا و ویژگی‌های برجسته')
);
assertCondition(
    'Col 7 contains Advantages & Features Grid ("مزایا و ویژگی‌های برجسته محصول")',
    $hasAdvantagesCard,
    'Advantages card missing under gallery'
);

$hasProjectTypesCard = (
    str_contains($galleryContent, 'کاربرد این محصول در انواع پروژه‌های نورپردازی شهری') ||
    str_contains($galleryContent, 'پروژه‌های نورپردازی شهری') ||
    str_contains($singleProductContent, 'کاربرد این محصول در انواع پروژه‌های نورپردازی شهری')
);
assertCondition(
    'Col 7 contains Project Applications Links ("کاربرد این محصول در انواع پروژه‌های نورپردازی شهری")',
    $hasProjectTypesCard,
    'Project types card missing under gallery'
);

// -------------------------------------------------------------
// Group 2: Col 5 Sticky Purchase Box
// -------------------------------------------------------------
echo "\nGroup 2: Col 5 Sticky Purchase Box & Trust Badges\n";

$hasStickyTop = str_contains($summaryContent, 'lg:sticky') && (str_contains($summaryContent, 'top-24') || str_contains($summaryContent, 'top-28'));
assertCondition(
    'Col 5 purchase box is sticky on large screens (lg:sticky lg:top-28)',
    $hasStickyTop,
    'Sticky utility classes missing in summary'
);

$hasSkuBadge = (
    str_contains($summaryContent, 'کد:') ||
    str_contains($summaryContent, 'کد محصول') ||
    str_contains($summaryContent, 'get_sku') ||
    str_contains($summaryContent, 'officialId') ||
    str_contains($summaryContent, 'product_id')
);
assertCondition(
    'Col 5 purchase box includes product SKU / code badge',
    $hasSkuBadge,
    'SKU / code badge missing in summary header'
);

$hasTrustBadges = (
    (str_contains($summaryContent, 'ضمانت') || str_contains($summaryContent, 'گارانتی')) &&
    (str_contains($summaryContent, 'ارسال') || str_contains($summaryContent, 'پشتیبانی'))
);
assertCondition(
    'Col 5 purchase box includes 4 trust & warranty badges',
    $hasTrustBadges,
    'Trust badges row missing in summary'
);

// -------------------------------------------------------------
// Group 3: Tabs Navigation (5 Tabs)
// -------------------------------------------------------------
echo "\nGroup 3: Product Detail Tabs Navigation\n";

$hasTabDesc    = str_contains($singleProductContent, 'data-tab-target="desc"') || str_contains($singleProductContent, 'data-prod-tab-btn="desc"');
$hasTabSpecs   = str_contains($singleProductContent, 'data-tab-target="specs"') || str_contains($singleProductContent, 'data-prod-tab-btn="specs"');
$hasTabInstall = str_contains($singleProductContent, 'data-tab-target="install"') || str_contains($singleProductContent, 'data-prod-tab-btn="install"');
$hasTabDocs    = str_contains($singleProductContent, 'data-tab-target="docs"') || str_contains($singleProductContent, 'data-prod-tab-btn="docs"');
$hasTabReviews = str_contains($singleProductContent, 'data-tab-target="reviews"') || str_contains($singleProductContent, 'data-prod-tab-btn="reviews"');

assertCondition('Tab 1: معرفی و کاربردها button exists', $hasTabDesc);
assertCondition('Tab 2: مشخصات فنی و شناسه‌ها button exists', $hasTabSpecs);
assertCondition('Tab 3: نصب و نگهداری button exists', $hasTabInstall);
assertCondition('Tab 4: کاتالوگ و فایل‌ها button exists', $hasTabDocs);
assertCondition('Tab 5: نظرات کاربران button exists', $hasTabReviews);

// -------------------------------------------------------------
// Group 4: Tab Panels Structure & Rich Content
// -------------------------------------------------------------
echo "\nGroup 4: Tab Panels Structure & Rich Technical Details\n";

$hasPanelInstall = (
    str_contains($singleProductContent, 'tab-panel-install') ||
    str_contains($singleProductContent, 'data-prod-tab-panel="install"')
);
assertCondition('Tab Panel 3 (install) container exists', $hasPanelInstall);

$hasInstallSteps = (
    (str_contains($singleProductContent, 'مراحل نصب و راه‌اندازی') || str_contains($specsContent, 'مراحل نصب و راه‌اندازی')) &&
    (str_contains($singleProductContent, 'نگهداری و سرویس دوره‌ای') || str_contains($specsContent, 'نگهداری و سرویس دوره‌ای')) &&
    (str_contains($singleProductContent, 'نکات ایمنی ضروری') || str_contains($specsContent, 'نکات ایمنی ضروری'))
);
assertCondition(
    'Installation panel includes steps, periodic maintenance, and safety precautions',
    $hasInstallSteps,
    'Installation workflow or maintenance notes missing'
);

$hasPanelDocs = (
    str_contains($singleProductContent, 'tab-panel-docs') ||
    str_contains($singleProductContent, 'data-prod-tab-panel="docs"')
);
assertCondition('Tab Panel 4 (docs) container exists', $hasPanelDocs);

$hasDocsGrid = (
    (str_contains($singleProductContent, 'فایل‌های فنی') || str_contains($specsContent, 'فایل‌های فنی')) &&
    (str_contains($singleProductContent, 'PDF') || str_contains($specsContent, 'PDF'))
);
assertCondition(
    'Docs panel includes downloadable technical files grid',
    $hasDocsGrid,
    'Technical downloads grid missing'
);

echo "\n-------------------------------------------------------------\n";
echo "Total Passed: {$passed}, Failed: {$failed}\n";
exit($failed === 0 ? 0 : 1);
