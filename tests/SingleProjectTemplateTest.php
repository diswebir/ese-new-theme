<?php
/**
 * Test Suite: Single Project Reference Template Alignment (BUG-SPROJ-01 to 07)
 */

$testPassCount = 0;
$testFailCount = 0;

function assertSProj($condition, $message) {
    global $testPassCount, $testFailCount;
    if ($condition) {
        echo " [PASS] " . $message . "\n";
        $testPassCount++;
    } else {
        echo " [FAIL] " . $message . "\n";
        $testFailCount++;
    }
}

echo "\n=================================================================\n";
echo "  AUDIT: SINGLE PROJECT REFERENCE TEMPLATE (BUG-SPROJ-01 to 07)  \n";
echo "=================================================================\n\n";

$singleProjFile = __DIR__ . '/../single-projects.php';
$content = file_get_contents($singleProjFile);

// BUG-SPROJ-01: 2-Column Hero layout with pulsing category badge, H1, lead, hero image, and 'نمای اجراشده' badge
assertSProj(
    strpos($content, 'animate-pulse') !== false &&
    strpos($content, 'نمای اجراشده') !== false &&
    strpos($content, '#gallery') !== false &&
    preg_match('/lg:grid-cols-\[1fr_1\.05fr\]|lg:grid-cols-2|erfanpro-project-hero__grid/u', $content),
    'BUG-SPROJ-01: Hero section features 2-column layout with pulsing category badge, lead text, and framed hero image with badge'
);

// BUG-SPROJ-02: 4-Column Stat Strip below Hero (Location, Type/Building, Year, Equipment/Agency)
assertSProj(
    strpos($content, 'موقعیت پروژه') !== false &&
    strpos($content, 'سال بهره‌برداری') !== false &&
    preg_match('/lg:grid-cols-4|erfanpro-stat-strip/u', $content),
    'BUG-SPROJ-02: Features 4-column metric stat strip below hero with location, type, year, and production metrics'
);

// BUG-SPROJ-03: Responsive 8/4 Grid structure (Col 8 for Main Content, Col 4 for Sticky Aside)
assertSProj(
    strpos($content, 'lg:col-span-8') !== false &&
    strpos($content, 'lg:col-span-4') !== false,
    'BUG-SPROJ-03: Main layout uses 12-column grid divided into 8-column main area and 4-column sidebar'
);

// BUG-SPROJ-04: Main Column contains Gallery (#gallery), Description Box, Specs Table, and Features/Achievements
assertSProj(
    strpos($content, 'id="gallery"') !== false &&
    strpos($content, 'معرفی و شرح اجرای پروژه') !== false &&
    strpos($content, 'ویژگی‌های برجسته و دستاوردهای پروژه') !== false &&
    strpos($content, 'شناسنامه و مشخصات فنی پروژه') !== false,
    'BUG-SPROJ-04: Main column contains gallery slider, rich description, technical specifications, and key achievements'
);

// BUG-SPROJ-05: Sidebar contains enhanced Summary Card, Dark CTA Card, and 5-item auto-sliding compact feature strip
assertSProj(
    strpos($content, 'خلاصه پروژه') !== false &&
    strpos($content, 'پروژه مشابهی در ذهن دارید؟') !== false &&
    strpos($content, 'bg-emerald-950') !== false &&
    strpos($content, 'from-emerald-950') === false &&
    strpos($content, '۲۴ ماه گارانتی') !== false &&
    strpos($content, 'استاندارد IP68') !== false &&
    strpos($content, '۵ سال خدمات') !== false &&
    strpos($content, 'طراحی سه‌بعدی اختصاصی') !== false &&
    strpos($content, 'کنترل هوشمند سناریومحور') !== false &&
    strpos($content, 'id="ese-sidebar-feature-slider"') !== false &&
    strpos($content, 'ese-feature-slide') !== false &&
    strpos($content, 'bg-slate-300') !== false &&
    strpos($content, 'translate-y-4') !== false,
    'BUG-SPROJ-05: Aside contains enhanced project summary, dark CTA card with valid bg-emerald-950, and 5-feature compact auto-sliding card with compiled CSS classes'
);

// BUG-SPROJ-06: Video and Used Products integration preserved
assertSProj(
    strpos($content, 'projectVideo') !== false &&
    strpos($content, 'usedProdIds') !== false &&
    strpos($content, 'card-product') !== false,
    'BUG-SPROJ-06: Seamlessly preserves video showcase and used WooCommerce product cards'
);

// BUG-SPROJ-07: Interactive Lightbox Modal with keyboard controls and Related Projects section
assertSProj(
    strpos($content, 'ese-lightbox') !== false &&
    strpos($content, 'پروژه‌های مرتبط دیگر') !== false &&
    strpos($content, 'card-project') !== false,
    'BUG-SPROJ-07: Preserves interactive lightbox modal and related projects grid'
);

// BUG-SPROJ-08: 4-Column Stat Strip wrapper has balanced vertical padding (py-8 or pt-8 + pb-8) for vertical centering
assertSProj(
    preg_match('/class="[^"]*relative\s+z-20(?:\s+bg-[^\s"]+)?\s+py-8[^"]*"/u', $content) ||
    (preg_match('/class="[^"]*relative\s+z-20[^"]*pt-8[^"]*pb-8[^"]*"/u', $content)),
    'BUG-SPROJ-08: Stat strip container has balanced vertical padding to vertically center the metric boxes'
);

// BUG-SPROJ-09: Gallery slider clears responsive srcset/sizes before swapping image src
$singleProjJs = file_get_contents(__DIR__ . '/../assets/js/single-project.js');
assertSProj(
    strpos($singleProjJs, "removeAttribute('srcset')") !== false &&
    strpos($singleProjJs, "removeAttribute('sizes')") !== false,
    'BUG-SPROJ-09: Single project gallery script clears srcset and sizes when swapping gallery images'
);

echo "\n=================================================================\n";
echo "  TOTAL: {$testPassCount} PASSED / {$testFailCount} FAILED\n";
echo "=================================================================\n\n";

if ($testFailCount > 0) {
    exit(1);
}
