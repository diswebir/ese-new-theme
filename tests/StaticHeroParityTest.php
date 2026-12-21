<?php
/**
 * Test Suite: Static Mirror Hero Visual Parity & Backend Options Preservation
 *
 * Ensures template-parts/home/section-hero.php matches the exact visual styling
 * and compiled Tailwind classes of static-mirror/index.html while preserving all
 * dynamic Theme Options (es_opt) backend bindings.
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);
require_once __DIR__ . '/css-fixtures.php';

$passCount = 0;
$failCount = 0;

function assertHeroParity(bool $condition, string $message): void {
    global $passCount, $failCount;
    if ($condition) {
        echo " [PASS] {$message}\n";
        $passCount++;
    } else {
        echo " [FAIL] {$message}\n";
        $failCount++;
    }
}

echo "\n=================================================================\n";
echo "  TEST SUITE: STATIC HERO VISUAL PARITY & BACKEND PRESERVATION   \n";
echo "=================================================================\n\n";

$themeDir = dirname(__DIR__);
$heroFile = $themeDir . '/template-parts/home/section-hero.php';
$wcCss    = es_test_storefront_css();
$mainCss  = $themeDir . '/assets/css/styles.css';

$heroSrc = file_get_contents($heroFile);
$wcSrc   = $wcCss;
$cssClean = preg_replace('/\\\\(.)/', '$1', file_get_contents($mainCss));

// 1. Frame & outer container parity
assertHeroParity(
    str_contains($heroSrc, 'max-w-[1300px] px-4 sm:px-6 lg:px-8')
    && str_contains($heroSrc, 'rounded-[2.25rem] bg-slate-950 sm:rounded-[2.75rem]')
    && !str_contains($heroSrc, 'rounded-[2rem]'),
    'SHP-01: Outer container and hero frame match static px-4 and rounded-[2.25rem] sm:rounded-[2.75rem]'
);

// 2. Top-right notch parity: preserves organic S-curve corner & fillets with true glassmorphism & refined typography
assertHeroParity(
    str_contains($heroSrc, 'ese-hero-glass-notch')
    && str_contains($heroSrc, 'ese-hero-glass-notch__bg')
    && str_contains($heroSrc, 'ese-hero-glass-pill')
    && str_contains($heroSrc, 'ese-hero-glass-fillet--left')
    && str_contains($heroSrc, 'ese-hero-glass-fillet--bottom')
    && str_contains($wcSrc, '.ese-hero-glass-notch__bg')
    && str_contains($wcSrc, 'backdrop-filter')
    && str_contains($wcSrc, 'mask-composite'),
    'SHP-02: Top-right architectural notch preserves organic S-curve silhouette with masked glassmorphism and refined text styling'
);

// 3. Center ESE watermark & play button parity
assertHeroParity(
    str_contains($heroSrc, 'text-[68px] xs:text-[84px] leading-none font-black tracking-[0.16em] text-white/95 drop-shadow-[0_18px_42px_rgba(0,0,0,0.7)] sm:text-[124px] lg:text-[148px]')
    && str_contains($heroSrc, 'h-24 w-24 items-center justify-center rounded-full')
    && str_contains($heroSrc, 'grid h-11 w-11 place-items-center')
    && str_contains($heroSrc, 'lucide-play h-5 w-5 translate-x-[1px]'),
    'SHP-03: Center ESE typography and play button match static compiled sizes'
);

// 4. Scene switcher & bottom showcase tab parity
assertHeroParity(
    str_contains($heroSrc, 'inset-x-2 bottom-12 z-20 flex items-center justify-start sm:justify-center gap-1 overflow-x-auto no-scrollbar rounded-2xl border border-white/25 bg-slate-950/70 p-1.5')
    && str_contains($heroSrc, 'px-8 pt-3 pb-1.5 text-center')
    && str_contains($heroSrc, 'sm:px-14 sm:pt-3.5 sm:pb-2')
    && str_contains($heroSrc, 'inset-x-1 bottom-1 h-3 rounded-md bg-emerald-200/75')
    && str_contains($heroSrc, 'text-[15px] font-black text-slate-900 sm:text-lg lg:text-[20px]'),
    'SHP-04: Scene switcher tabs and bottom showcase tab match static padding, border, highlight, and typography'
);

// 5. Category cards parity
assertHeroParity(
    str_contains($heroSrc, 'grid-cols-2 gap-3 bg-[#f6f8f7] pt-7')
    && str_contains($heroSrc, 'rounded-2xl px-3 py-5 text-center col-span-1 last:col-span-2 sm:last:col-span-1')
    && str_contains($heroSrc, 'grid h-13 w-13 place-items-center')
    && str_contains($heroSrc, 'h-6 w-6 stroke-[1.75]')
    && str_contains($heroSrc, '<div class="mt-3.5">')
    && str_contains($heroSrc, 'text-[12.5px] font-extrabold')
    && str_contains($heroSrc, 'mt-1 text-[10.5px] font-medium')
    && str_contains($heroSrc, 'mt-3 inline-flex items-center gap-1 border-t border-slate-100 pt-2 text-[10.5px]'),
    'SHP-05: 7-card category grid and cards use exact static spacing, dimensions, and typography'
);

// 6. All backend es_opt() bindings preserved
$requiredOptions = [
    'hero_kicker',
    'hero_title_l1',
    'hero_title_l2',
    'hero_quick_tags',
    'hero_video_url',
    'hero_video_poster',
    'hero_teaser_title',
    'hero_teaser_btn_text',
    'hero_teaser_btn_url',
    'hero_scenes',
    'showcase_title',
    'hero_category_cards',
];
$allBound = true;
foreach ($requiredOptions as $optKey) {
    if (!str_contains($heroSrc, "es_opt('{$optKey}'") && !str_contains($heroSrc, "es_resolve_repeater_rows('{$optKey}'")) {
        echo "  -> Missing es_opt('{$optKey}')\n";
        $allBound = false;
    }
}
assertHeroParity($allBound, 'SHP-06: All 12 backend Theme Options (es_opt) bindings are preserved');

// 7. Every class used in section-hero.php (outside explicit custom/woocommerce-custom rules) exists in compiled CSS
$allowedCustomClasses = [
    'xs:text-[84px]', 'no-scrollbar', 'rounded-t-[1.15rem]', 'sm:rounded-t-[1.35rem]', 'sm:pt-3.5',
    'ese-bottom-fillet', 'ese-bottom-fillet--left', 'ese-bottom-fillet--right',
    '-left-[13px]', 'sm:-left-[17px]', 'h-[14px]', 'w-[14px]', 'sm:h-[18px]', 'sm:w-[18px]',
    '-right-[13px]', 'sm:-right-[17px]',
];
$cleanHtml = preg_replace('/<\?php.*?\?>/s', '', $heroSrc);
preg_match_all('/class="([^"]+)"/', $cleanHtml, $cm);
$uncompiled = [];
foreach ($cm[1] as $cstr) {
    foreach (preg_split('/\s+/', trim($cstr)) as $cls) {
        if ($cls === '' || str_starts_with($cls, 'lucide') || $cls === 'group' || in_array($cls, $allowedCustomClasses, true)) {
            continue;
        }
        $selectorToken = '.' . $cls;
        if (!str_contains($cssClean, $selectorToken . '{') && !str_contains($cssClean, $selectorToken . ':')) {
            if (!str_contains($cssClean, $selectorToken) && !str_contains($wcSrc, $selectorToken)) {
                $uncompiled[] = $cls;
            }
        }
    }
}
$uncompiled = array_values(array_unique($uncompiled));
if (!empty($uncompiled)) {
    echo '  -> Uncompiled classes: ' . implode(', ', $uncompiled) . "\n";
}
assertHeroParity(empty($uncompiled), 'SHP-07: Zero uncompiled/dead Tailwind utility classes remain in section-hero.php');

echo "\n=================================================================\n";
echo "  TOTAL: {$passCount} PASSED / {$failCount} FAILED\n";
echo "=================================================================\n\n";

if ($failCount > 0) {
    exit(1);
}
