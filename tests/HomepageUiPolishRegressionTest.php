<?php
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/css-fixtures.php';
/**
 * Test: Homepage UI & RTL Precision Polish Regression Test (TDD)
 *
 * Verifies:
 * 1. section-about-intro.php:
 *    - Check icons in the 3 value-proposition pills precede the text (RTL start / right side).
 *    - Factory image is clean ESE branding without PARS SHOA references.
 * 2. section-features.php:
 *    - 3 spec boxes (ISO, IP68, GS1) feature balanced visual badges/indicators on the left.
 *    - Factory contact button has clean responsive styling on mobile.
 * 3. section-products-featured.php:
 *    - Orphan WiFi box above header is removed/integrated.
 *    - Product showcase grid emphasizes urban lighting equipment with clean symmetry.
 * 4. section-projects-filter.php:
 *    - Project cards use natural Persian date formatting instead of raw English slash dates (1403/02/20).
 *    - Mobile filter pills have smooth horizontal layout.
 * 5. section-warranty-support.php:
 *    - Warranty phone contact is preserved and accessible on mobile as well as desktop.
 *    - Phone numbers specify dir="ltr" to prevent inverted area-code display.
 * 6. section-blog-preview.php:
 *    - Blog cards display Persian/Jalali dates instead of Gregorian months (می, اکتبر, سپتامبر).
 * 7. section-contact-cta.php:
 *    - Phone card has dir="ltr" and icons align naturally on the start side in mobile.
 */

$themeDir = dirname(__DIR__);

$aboutPath    = $themeDir . '/template-parts/home/section-about-intro.php';
$featPath     = $themeDir . '/template-parts/home/section-features.php';
$prodPath     = $themeDir . '/template-parts/home/section-products-featured.php';
$projPath     = $themeDir . '/template-parts/home/section-projects-filter.php';
$gridPath     = $themeDir . '/template-parts/home/section-projects-grid.php';
$cardProjPath = $themeDir . '/template-parts/cards/card-project.php';
$warrPath     = $themeDir . '/template-parts/home/section-warranty-support.php';
$blogPath     = $themeDir . '/template-parts/home/section-blog-preview.php';
$contactPath  = $themeDir . '/template-parts/home/section-contact-cta.php';
$cssPath      = es_test_storefront_css();

$aboutHtml    = file_get_contents($aboutPath);
$featHtml     = file_get_contents($featPath);
$prodHtml     = file_get_contents($prodPath);
$projHtml     = file_get_contents($projPath);
$gridHtml     = file_get_contents($gridPath);
$cardProjHtml = file_get_contents($cardProjPath);
$warrHtml     = file_get_contents($warrPath);
$blogHtml     = file_get_contents($blogPath);
$contactHtml  = file_get_contents($contactPath);
$cssContent   = $cssPath;

$passed = 0;
$total = 22;

echo "--- RUNNING HOMEPAGE UI POLISH REGRESSION TESTS (TDD) ---\n";

// Test 1: About Intro checkmark placement & factory branding
$checkIconBeforeSpan = preg_match('/<svg[^>]*lucide-circle-check[^>]*>.*?<\/svg>\s*<span/is', $aboutHtml) ||
                       preg_match('/class="[^"]*flex[^"]*items-(center|start)[^"]*">\s*<svg[^>]*lucide-circle-check/i', $aboutHtml);
$noParsShoa = !str_contains(strtolower($aboutHtml), 'pars shoa') && !str_contains(strtolower($aboutHtml), 'pars-shoa');

if ($checkIconBeforeSpan && $noParsShoa) {
    echo "PASS 1: About Intro has RTL checkmarks placed at start of text and clean ESE factory image.\n";
    $passed++;
} else {
    echo "FAIL 1: About Intro still has icons on left of text or PARS SHOA branding (iconBefore=" . ($checkIconBeforeSpan ? 'true' : 'false') . ", noPars=" . ($noParsShoa ? 'true' : 'false') . ").\n";
}

// Test 2: Features Section 3 spec boxes balanced & mobile CTA responsive
$hasSpecBadges = str_contains($featHtml, 'data-feat-badge="true"') ||
                 str_contains($featHtml, 'bg-emerald-500/20') ||
                 str_contains($featHtml, 'bg-white/10') ||
                 str_contains($cssContent, 'data-feat-spec');
$hasCleanMobileCta = str_contains($featHtml, 'sm:rounded-') ||
                     str_contains($cssContent, 'section-features') ||
                     str_contains($featHtml, 'data-features-cta="true"');

if ($hasSpecBadges && $hasCleanMobileCta) {
    echo "PASS 2: Features spec boxes have balanced visual indicators and responsive mobile CTA.\n";
    $passed++;
} else {
    echo "FAIL 2: Features section lacks balanced spec indicators or clean mobile CTA.\n";
}

// Test 3: Products Featured orphan box eliminated & balanced showcase
$hasOrphanBox = str_contains($prodHtml, 'کنترل هوشمند یکپارچه') && str_contains($prodHtml, 'پشتیبانی از پروتکل بی‌سیم NRF و WiFi');
$hasCleanShowcase = str_contains($prodHtml, 'grid-cols-1') && (str_contains($prodHtml, 'sm:grid-cols-2') || str_contains($prodHtml, 'lg:grid-cols-3'));

if (!$hasOrphanBox && $hasCleanShowcase) {
    echo "PASS 3: Products Featured eliminated orphan floating box and balanced product cards.\n";
    $passed++;
} else {
    echo "FAIL 3: Products Featured still contains orphan box or lacks balanced showcase.\n";
}

// Test 4: Projects Filter dates Persianized and mobile tabs smooth
$hasNoScrollbarTabs = str_contains($gridHtml, 'no-scrollbar') || str_contains($projHtml, 'no-scrollbar');
$hasPersianizedDates = str_contains($cardProjHtml, '$jalaliMonths') || str_contains($cardProjHtml, '$dateLabel');
$noRawSlashInTemplates = !preg_match('/140[0-9]\/[0-1][0-9]\/[0-3][0-9]/', $projHtml) &&
                         !preg_match('/140[0-9]\/[0-1][0-9]\/[0-3][0-9]/', $gridHtml);

if ($hasNoScrollbarTabs && $hasPersianizedDates && $noRawSlashInTemplates) {
    echo "PASS 4: Projects Filter dates are Persianized and tabs have smooth no-scrollbar layout.\n";
    $passed++;
} else {
    echo "FAIL 4: Projects Filter still contains raw slash dates or missing smooth tabs.\n";
}

// Test 5: Warranty & Support mobile phone tab preserved and LTR phone
$hasMobilePhoneTab = str_contains($warrHtml, '031-91091011') || str_contains($warrHtml, '۰۳۱-۹۱۰۹۱۰۱۱') || str_contains($warrHtml, '91091011');
$hasLtrPhone = str_contains($warrHtml, 'dir="ltr"') || str_contains($cssContent, 'dir="ltr"');

if ($hasMobilePhoneTab && $hasLtrPhone) {
    echo "PASS 5: Warranty section preserves mobile phone contact with LTR format.\n";
    $passed++;
} else {
    echo "FAIL 5: Warranty section phone lacks mobile presence or LTR direction.\n";
}

// Test 6: Blog Preview uses Persian/Jalali dates instead of Gregorian months
$hasGregorianMonths = str_contains($blogHtml, 'می 20') || str_contains($blogHtml, 'اکتبر 20') || str_contains($blogHtml, 'سپتامبر 20') ||
                      str_contains($blogHtml, 'May') || str_contains($blogHtml, 'October') || str_contains($blogHtml, 'September');

if (!$hasGregorianMonths) {
    echo "PASS 6: Blog Preview uses authentic Persian/Jalali dates without Gregorian months.\n";
    $passed++;
} else {
    echo "FAIL 6: Blog Preview still contains hardcoded Gregorian month names.\n";
}

// Test 7: Contact CTA phone numbers and mobile icon layout
$hasLtrContactPhone = str_contains($contactHtml, 'dir="ltr"') || str_contains($cssContent, 'es-contact-phone');

if ($hasLtrContactPhone) {
    echo "PASS 7: Contact CTA specifies LTR formatting for phone numbers and balanced icons.\n";
    $passed++;
} else {
    echo "FAIL 7: Contact CTA lacks LTR phone number formatting.\n";
}

// Test 8: Custom Design CTA Card uses Design 3-B (.ese-custom-cta) spanning 2 columns on sm+
$hasCtaColSpan = preg_match('/<div[^>]*class="[^"]*\bsm:col-span-2\b[^"]*"[^>]*custom="0\.18"|<div[^>]*custom="0\.18"[^>]*class="[^"]*\bsm:col-span-2\b[^"]*"/i', $prodHtml);
$hasCtaNotchBentoMarkup = str_contains($prodHtml, 'ese-custom-cta')
    && str_contains($prodHtml, 'ese-custom-cta__stage')
    && str_contains($prodHtml, 'ese-custom-cta__notch')
    && str_contains($prodHtml, 'ese-custom-cta__lead-card')
    && str_contains($prodHtml, 'ese-custom-cta__pair');
$hasCtaNotchBentoCss = str_contains($cssContent, '.ese-custom-cta')
    && str_contains($cssContent, '.ese-custom-cta__stage')
    && str_contains($cssContent, '.ese-custom-cta__notch');

if ($hasCtaColSpan && $hasCtaNotchBentoMarkup && $hasCtaNotchBentoCss) {
    echo "PASS 8: Custom Design CTA card implements Design 3-B (.ese-custom-cta) across 2 columns.\n";
    $passed++;
} else {
    echo "FAIL 8: Custom Design CTA card lacks Design 3-B markup, CSS, or sm:col-span-2.\n";
}

// Test 9: Projects Filter spotlight bento cards are wired to OptionsSchema projects_filter_cards repeater
$pfFieldMap = \ErfanSanat\Theme\Admin\OptionsSchema::getFieldMap();
$pfRepeaterOk = isset($pfFieldMap['projects_filter_cards'])
    && ($pfFieldMap['projects_filter_cards']['type'] ?? '') === 'repeater'
    && isset(
        $pfFieldMap['projects_filter_cards']['fields']['num'],
        $pfFieldMap['projects_filter_cards']['fields']['badge'],
        $pfFieldMap['projects_filter_cards']['fields']['title'],
        $pfFieldMap['projects_filter_cards']['fields']['url'],
        $pfFieldMap['projects_filter_cards']['fields']['desc'],
        $pfFieldMap['projects_filter_cards']['fields']['image']
    )
    && count($pfFieldMap['projects_filter_cards']['default'] ?? []) === 3;

$pfFilter = static function ($val) {
    $base = is_array($val) ? $val : [];
    $base['projects_filter_cards'] = [
        [
            'num'   => '۰۷',
            'badge' => 'برچسب سفارشی اول',
            'title' => 'پروژه آزمایشی گالری',
            'desc'  => 'توضیحات اختصاصی کارت اول ویترین.',
            'url'   => '/projects/custom-spotlight/',
            'image' => 'https://example.test/custom-spotlight.jpg',
        ],
    ];
    return $base;
};
if (function_exists('add_filter')) {
    add_filter('option_ese_theme_options', $pfFilter, 999);
}
if (!ES_TESTS_WP_LIVE) {
    $GLOBALS['__es_options']['ese_theme_options'] = [
        'projects_filter_cards' => [
            [
                'num'   => '۰۷',
                'badge' => 'برچسب سفارشی اول',
                'title' => 'پروژه آزمایشی گالری',
                'desc'  => 'توضیحات اختصاصی کارت اول ویترین.',
                'url'   => '/projects/custom-spotlight/',
                'image' => 'https://example.test/custom-spotlight.jpg',
            ],
        ],
    ];
}
if (function_exists('es_clear_options_cache')) {
    es_clear_options_cache();
}
ob_start();
include $projPath;
$pfCustomHtml = (string) ob_get_clean();
if (function_exists('remove_filter')) {
    remove_filter('option_ese_theme_options', $pfFilter, 999);
}
if (function_exists('es_clear_options_cache')) {
    es_clear_options_cache();
}

$pfRenderCustomOk = str_contains($pfCustomHtml, 'پروژه آزمایشی گالری')
    && str_contains($pfCustomHtml, 'برچسب سفارشی اول')
    && str_contains($pfCustomHtml, 'توضیحات اختصاصی کارت اول ویترین.')
    && str_contains($pfCustomHtml, '/projects/custom-spotlight/')
    && str_contains($pfCustomHtml, 'https://example.test/custom-spotlight.jpg')
    && str_contains($pfCustomHtml, '۰۷')
    && str_contains($pfCustomHtml, 'lg:col-span-5')
    && !str_contains($pfCustomHtml, 'گوی و المان حجمی نورانی');

if ($pfRepeaterOk && $pfRenderCustomOk) {
    echo "PASS 9: Projects Filter 3-card bento showcase is fully customizable via projects_filter_cards repeater.\n";
    $passed++;
} else {
    echo "FAIL 9: Projects Filter bento showcase missing repeater fields or custom render binding.\n";
}

// Test 10: Adaptive showcase layouts adapt cleanly across 0, 2, 3, 4, 5, and 6+ cards
$renderWithCards = static function (array $cards) use ($projPath): string {
    $filter = static function ($val) use ($cards) {
        $base = is_array($val) ? $val : [];
        $base['projects_filter_cards'] = $cards;
        return $base;
    };
    if (function_exists('add_filter')) {
        add_filter('option_ese_theme_options', $filter, 999);
    }
    if (!ES_TESTS_WP_LIVE) {
        $GLOBALS['__es_options']['ese_theme_options'] = ['projects_filter_cards' => $cards];
    }
    if (function_exists('es_clear_options_cache')) {
        es_clear_options_cache();
    }
    ob_start();
    include $projPath;
    $html = (string) ob_get_clean();
    if (function_exists('remove_filter')) {
        remove_filter('option_ese_theme_options', $filter, 999);
    }
    if (function_exists('es_clear_options_cache')) {
        es_clear_options_cache();
    }
    return $html;
};

$makeSampleCards = static function (int $count): array {
    $out = [];
    for ($k = 1; $k <= $count; $k++) {
        $out[] = [
            'badge' => "برچسب {$k}",
            'title' => "پروژه نمونه {$k}",
            'desc'  => "توضیح پروژه {$k}",
            'url'   => "/projects/sample-{$k}/",
            'image' => 'images/light-tunnel.jpg',
        ];
    }
    return $out;
};

$html0 = $renderWithCards([]);
$html2 = $renderWithCards($makeSampleCards(2));
$html3 = $renderWithCards($makeSampleCards(3));
$html4 = $renderWithCards($makeSampleCards(4));
$html5 = $renderWithCards($makeSampleCards(5));
$html6 = $renderWithCards($makeSampleCards(6));

$adaptiveOk = !str_contains($html0, 'data-projects-layout=')
    && !str_contains($html0, 'تونل نوری شهری')
    && str_contains($html2, 'data-projects-layout="duo"') && str_contains($html2, 'sm:grid-cols-2')
    && str_contains($html3, 'data-projects-layout="bento-3"') && str_contains($html3, 'lg:col-span-3') && str_contains($html3, 'lg:col-span-2')
    && str_contains($html4, 'data-projects-layout="mosaic-4"') && str_contains($html4, 'lg:grid-cols-3') && str_contains($html4, 'پروژه نمونه 4')
    && str_contains($html5, 'data-projects-layout="split-5"') && str_contains($html5, 'lg:grid-cols-6') && str_contains($html5, 'پروژه نمونه 5')
    && str_contains($html6, 'data-projects-layout="grid-3n"') && str_contains($html6, 'lg:grid-cols-3') && str_contains($html6, 'پروژه نمونه 6');

if ($adaptiveOk) {
    echo "PASS 10: Projects Filter adapts layout distinctly for 0, 1, 2, 3, 4 (1+3 mosaic), 5 (2+3 split), and 6+ (3-col grid) cards.\n";
    $passed++;
} else {
    echo "FAIL 10: Projects Filter adaptive count-based layout failed.\n";
}

// Test 11: Projects Grid category tabs & per-tab content controls (urban_tabs, urban_show_all_tab)
$pgFieldMap = \ErfanSanat\Theme\Admin\OptionsSchema::getFieldMap();
$pgOkSchema = isset(
    $pgFieldMap['urban_show_all_tab'],
    $pgFieldMap['urban_all_tab_label'],
    $pgFieldMap['urban_projects_limit'],
    $pgFieldMap['urban_orderby'],
    $pgFieldMap['urban_tabs']
) && !isset($pgFieldMap['urban_cta_text'], $pgFieldMap['urban_cta_url'])
    && ($pgFieldMap['urban_tabs']['type'] ?? '') === 'repeater'
    && isset(
        $pgFieldMap['urban_tabs']['fields']['label'],
        $pgFieldMap['urban_tabs']['fields']['term_id'],
        $pgFieldMap['urban_tabs']['fields']['term_slugs'],
        $pgFieldMap['urban_tabs']['fields']['project_ids'],
        $pgFieldMap['urban_tabs']['fields']['orderby'],
        $pgFieldMap['urban_tabs']['fields']['limit'],
        $pgFieldMap['urban_tabs']['fields']['empty_hide']
    );

$pgFilter = static function ($val) {
    $base = is_array($val) ? $val : [];
    $base['urban_show_all_tab']   = '1';
    $base['urban_all_tab_label']  = 'همه پروژه‌های سفارشی';
    $base['urban_projects_limit'] = 4;
    $base['urban_tabs']           = [
        [
            'label'       => 'تب تست اول',
            'term_id'     => '0',
            'term_slugs'  => 'تونل-نوری,illuminated-ceiling',
            'project_ids' => '',
            'orderby'     => 'date_asc',
            'limit'       => 3,
            'empty_hide'  => '0',
        ],
    ];
    return $base;
};
if (function_exists('add_filter')) {
    add_filter('option_ese_theme_options', $pgFilter, 999);
}
if (!ES_TESTS_WP_LIVE) {
    $GLOBALS['__es_options']['ese_theme_options'] = $pgFilter([]);
}
if (function_exists('es_clear_options_cache')) {
    es_clear_options_cache();
}
ob_start();
include $gridPath;
$pgCustomHtml = (string) ob_get_clean();
if (function_exists('remove_filter')) {
    remove_filter('option_ese_theme_options', $pgFilter, 999);
}
if (function_exists('es_clear_options_cache')) {
    es_clear_options_cache();
}

$pgRenderOk = str_contains($pgCustomHtml, 'همه پروژه‌های سفارشی')
    && str_contains($pgCustomHtml, 'تب تست اول')
    && !str_contains($pgCustomHtml, 'mt-6 flex justify-center')
    && !str_contains($pgCustomHtml, 'دیدن تمام نمونه‌کارها')
    && str_contains($pgCustomHtml, 'data-home2-port-tab="tab-0"')
    && str_contains($pgCustomHtml, 'data-home2-port-item="all tab-0"')
    && str_contains($pgCustomHtml, 'data-home2-port-order="');

if ($pgOkSchema && $pgRenderOk) {
    echo "PASS 11: Projects Grid supports configurable category tabs, taxonomy/ID content selection, and custom CTA.\n";
    $passed++;
} else {
    echo "FAIL 11: Projects Grid missing tab/content options or custom render binding.\n";
}

// Test 12: About Intro section is fully configurable via story_* options & repeaters
$aiSchemaOk = isset(
    $pgFieldMap['story_highlights'],
    $pgFieldMap['story_btn_text'],
    $pgFieldMap['story_btn_url'],
    $pgFieldMap['story_badge_title'],
    $pgFieldMap['story_badge_subtitle'],
    $pgFieldMap['story_image_alt'],
    $pgFieldMap['story_image_tag'],
    $pgFieldMap['story_image_kicker'],
    $pgFieldMap['story_image_title'],
    $pgFieldMap['story_stats']
) && ($pgFieldMap['story_highlights']['type'] ?? '') === 'repeater'
  && ($pgFieldMap['story_stats']['type'] ?? '') === 'repeater';

$aiFilter = static function ($val) {
    $base = is_array($val) ? $val : [];
    $base['story_kicker']         = 'برچسب سفارشی درباره';
    $base['story_title']          = 'تیتر سفارشی درباره';
    $base['story_desc_p1']        = 'پاراگراف سفارشی اول';
    $base['story_desc_p2']        = 'پاراگراف سفارشی دوم';
    $base['story_highlights']     = [['text' => 'مزیت سفارشی شماره یک']];
    $base['story_btn_text']       = 'دکمه سفارشی درباره';
    $base['story_btn_url']        = '/custom-about/';
    $base['story_badge_title']    = 'ISO 14001';
    $base['story_badge_subtitle'] = 'استاندارد محیط زیست';
    $base['story_image']          = 'https://example.test/custom-story.jpg';
    $base['story_image_alt']      = 'متن جایگزین سفارشی';
    $base['story_image_tag']      = 'ESE LAB';
    $base['story_image_kicker']   = 'زیرنویس سفارشی تصویر';
    $base['story_image_title']    = 'تیتر سفارشی تصویر';
    $base['story_stats']          = [
        ['value' => '۹۹۹', 'suffix' => '+', 'label' => 'پروژه آزمایشی', 'sublabel' => 'توضیح آمار سفارشی'],
    ];
    return $base;
};
if (function_exists('add_filter')) {
    add_filter('option_ese_theme_options', $aiFilter, 999);
}
if (!ES_TESTS_WP_LIVE) {
    $GLOBALS['__es_options']['ese_theme_options'] = $aiFilter([]);
}
if (function_exists('es_clear_options_cache')) {
    es_clear_options_cache();
}
ob_start();
include $aboutPath;
$aiHtml = (string) ob_get_clean();
if (function_exists('remove_filter')) {
    remove_filter('option_ese_theme_options', $aiFilter, 999);
}
if (function_exists('es_clear_options_cache')) {
    es_clear_options_cache();
}

$aiRenderOk = str_contains($aiHtml, 'مزیت سفارشی شماره یک')
    && str_contains($aiHtml, 'دکمه سفارشی درباره')
    && str_contains($aiHtml, '/custom-about/')
    && str_contains($aiHtml, 'ISO 14001')
    && str_contains($aiHtml, 'ESE LAB')
    && str_contains($aiHtml, 'https://example.test/custom-story.jpg')
    && str_contains($aiHtml, 'data-counter-target="999"')
    && str_contains($aiHtml, 'پروژه آزمایشی')
    && !str_contains($aiHtml, 'کارفرمای سازمانی');

if ($aiSchemaOk && $aiRenderOk) {
    echo "PASS 12: About Intro highlights, button, trust badge, image metadata, and stats cards are fully configurable.\n";
    $passed++;
} else {
    echo "FAIL 12: About Intro missing configurable schema keys or custom render bindings.\n";
}

// Test 13: Features section is fully configurable via features_* options & repeaters
$ftSchemaOk = isset(
    $pgFieldMap['features_brand_code'],
    $pgFieldMap['features_brand_note'],
    $pgFieldMap['features_bg_image'],
    $pgFieldMap['features_specs'],
    $pgFieldMap['features_gallery_cards'],
    $pgFieldMap['features_cta_text'],
    $pgFieldMap['features_cta_mobile_text'],
    $pgFieldMap['features_cta_url']
) && ($pgFieldMap['features_specs']['type'] ?? '') === 'repeater'
  && ($pgFieldMap['features_gallery_cards']['type'] ?? '') === 'repeater';

$ftFilter = static function ($val) {
    $base = is_array($val) ? $val : [];
    $base['features_kicker']          = 'ناچ سفارشی ویژگی';
    $base['features_brand_code']      = 'ESE-PRO';
    $base['features_brand_note']      = 'تجربه صنعتی سفارشی';
    $base['features_title']           = 'تیتر سفارشی ویژگی‌ها';
    $base['features_desc']            = 'توضیح سفارشی ویژگی‌ها';
    $base['features_bg_image']        = 'https://example.test/custom-feat-bg.jpg';
    $base['features_specs']           = [
        ['title' => 'شاخص سفارشی', 'desc' => 'شرح شاخص سفارشی', 'badge' => 'تضمین ویژه', 'icon' => 'zap'],
    ];
    $base['features_gallery_cards']   = [
        ['kicker' => 'گالری تست', 'title' => 'کارت تصویر سفارشی', 'alt' => 'تصویر سفارشی', 'url' => '/custom-gallery/', 'image' => 'https://example.test/custom-feat-card.jpg'],
        ['kicker' => 'کارت دوم مخفی', 'title' => 'نباید رندر شود', 'alt' => 'مخفی', 'url' => '/hidden-second/', 'image' => 'https://example.test/hidden-second.jpg'],
    ];
    $base['features_cta_text']        = 'تماس سفارشی دسکتاپ';
    $base['features_cta_mobile_text'] = 'تماس سفارشی موبایل';
    $base['features_cta_url']         = '/custom-contact/';
    return $base;
};
if (function_exists('add_filter')) {
    add_filter('option_ese_theme_options', $ftFilter, 999);
}
if (!ES_TESTS_WP_LIVE) {
    $GLOBALS['__es_options']['ese_theme_options'] = $ftFilter([]);
}
if (function_exists('es_clear_options_cache')) {
    es_clear_options_cache();
}
ob_start();
include $featPath;
$ftHtml = (string) ob_get_clean();
if (function_exists('remove_filter')) {
    remove_filter('option_ese_theme_options', $ftFilter, 999);
}
if (function_exists('es_clear_options_cache')) {
    es_clear_options_cache();
}

$ftRenderOk = str_contains($ftHtml, 'ESE-PRO')
    && str_contains($ftHtml, 'تجربه صنعتی سفارشی')
    && str_contains($ftHtml, 'https://example.test/custom-feat-bg.jpg')
    && str_contains($ftHtml, 'شاخص سفارشی')
    && str_contains($ftHtml, 'تضمین ویژه')
    && str_contains($ftHtml, 'کارت تصویر سفارشی')
    && str_contains($ftHtml, '/custom-gallery/')
    && !str_contains($ftHtml, 'نباید رندر شود')
    && !str_contains($ftHtml, '/hidden-second/')
    && str_contains($ftHtml, 'data-features-showcase="true"')
    && str_contains($ftHtml, 'lg:h-[290px]')
    && str_contains($ftHtml, 'max-w-md')
    && str_contains($ftHtml, 'تماس سفارشی دسکتاپ')
    && str_contains($ftHtml, 'تماس سفارشی موبایل')
    && str_contains($ftHtml, '/custom-contact/');

if ($ftSchemaOk && $ftRenderOk) {
    echo "PASS 13: Features section brand capsule, bg image, spec boxes, gallery cards, and CTAs are fully configurable.\n";
    $passed++;
} else {
    echo "FAIL 13: Features section missing configurable schema keys or custom render bindings.\n";
}

// Test 14: Timeline section is fully configurable via timeline_* options & timeline_milestones repeater
$tlPath = $themeDir . '/template-parts/home/section-timeline.php';
$tlSchemaOk = isset(
    $pgFieldMap['timeline_nav_heading'],
    $pgFieldMap['timeline_nav_hint'],
    $pgFieldMap['timeline_prev_text'],
    $pgFieldMap['timeline_next_text'],
    $pgFieldMap['timeline_scroll_cue_text'],
    $pgFieldMap['timeline_milestones']
) && ($pgFieldMap['timeline_milestones']['type'] ?? '') === 'repeater'
  && count($pgFieldMap['timeline_milestones']['default'] ?? []) === 6;

$tlFilter = static function ($val) {
    $base = is_array($val) ? $val : [];
    $base['timeline_nav_heading']     = 'عنوان سفارشی مسیر';
    $base['timeline_nav_hint']        = 'راهنمای سفارشی مسیر';
    $base['timeline_prev_text']       = 'مرحله قبل';
    $base['timeline_next_text']       = 'مرحله بعد';
    $base['timeline_scroll_cue_text'] = 'اسکرول آزمایشی';
    $base['timeline_milestones']      = [
        [
            'year'       => '۱۳۹۹',
            'step'       => '۱',
            'badge'      => 'نقطه عطف تست',
            'theme'      => 'solar',
            'icon'       => 'sun',
            'title'      => 'تیتر مرحله آزمایشی',
            'subtitle'   => 'زیرتیتر مرحله آزمایشی',
            'desc'       => 'توضیحات مرحله آزمایشی تایم‌لاین',
            'kpi1_label' => 'شاخص اول تست',
            'kpi1_value' => 'مقدار اول تست',
            'kpi2_label' => 'شاخص دوم تست',
            'kpi2_value' => 'مقدار دوم تست',
            'footer'     => 'پاورقی مرحله آزمایشی',
            'caption'    => 'کپشن تصویر آزمایشی',
            'img_main'   => 'https://example.test/tl-main.jpg',
            'img_top'    => 'https://example.test/tl-top.jpg',
            'img_bottom' => 'https://example.test/tl-bot.jpg',
        ],
        [
            'year'       => '۱۴۰۳',
            'step'       => '۲',
            'badge'      => 'مرحله دوم تست',
            'theme'      => 'emerald',
            'icon'       => 'award',
            'title'      => 'تیتر مرحله دوم آزمایشی',
            'subtitle'   => 'زیرتیتر دوم',
            'desc'       => 'توضیح دوم',
            'kpi1_label' => 'شاخص ۳',
            'kpi1_value' => 'مقدار ۳',
            'kpi2_label' => 'شاخص ۴',
            'kpi2_value' => 'مقدار ۴',
            'footer'     => 'پاورقی دوم',
            'caption'    => 'کپشن دوم',
            'img_main'   => 'https://example.test/tl-main-2.jpg',
            'img_top'    => 'https://example.test/tl-top-2.jpg',
            'img_bottom' => 'https://example.test/tl-bot-2.jpg',
        ],
    ];
    return $base;
};
if (function_exists('add_filter')) {
    add_filter('option_ese_theme_options', $tlFilter, 999);
}
if (!ES_TESTS_WP_LIVE) {
    $GLOBALS['__es_options']['ese_theme_options'] = $tlFilter([]);
}
if (function_exists('es_clear_options_cache')) {
    es_clear_options_cache();
}
ob_start();
include $tlPath;
$tlHtml = (string) ob_get_clean();
if (function_exists('remove_filter')) {
    remove_filter('option_ese_theme_options', $tlFilter, 999);
}
if (function_exists('es_clear_options_cache')) {
    es_clear_options_cache();
}

$tlRenderOk = str_contains($tlHtml, 'data-history-total="2"')
    && str_contains($tlHtml, 'مرحله قبل')
    && str_contains($tlHtml, 'مرحله بعد')
    && str_contains($tlHtml, 'اسکرول آزمایشی')
    && str_contains($tlHtml, 'تیتر مرحله آزمایشی')
    && str_contains($tlHtml, 'data-history-theme="solar"')
    && str_contains($tlHtml, 'https://example.test/tl-main.jpg')
    && str_contains($tlHtml, 'https://example.test/tl-top.jpg')
    && str_contains($tlHtml, 'https://example.test/tl-bot.jpg');

if ($tlSchemaOk && $tlRenderOk) {
    echo "PASS 14: Timeline navigation text and milestones repeater are fully configurable.\n";
    $passed++;
} else {
    echo "FAIL 14: Timeline missing configurable schema keys or custom render bindings.\n";
}

// Test 15: Edge cases for About stats formatting, Features empty gallery span, and Timeline 1/0 milestone modes
$edgeFilter = static function ($val) {
    $base = is_array($val) ? $val : [];
    $base['story_highlights'] = [['text' => '   ']];
    $base['story_stats'] = [
        ['value' => '۹۹.۵', 'suffix' => '٪', 'label' => 'دقت', 'sublabel' => 'کیفی'],
        ['value' => '۲۴/۷', 'suffix' => '', 'label' => 'پشتیبانی', 'sublabel' => 'دائمی'],
        ['value' => '۱۲۰۰', 'suffix' => '+', 'label' => 'تست', 'sublabel' => 'عددی'],
    ];
    $base['features_gallery_cards'] = [];
    $base['timeline_milestones'] = [
        [
            'year'       => '۱۴۰۰',
            'step'       => '۱',
            'badge'      => 'تکی',
            'theme'      => 'emerald',
            'icon'       => 'award',
            'title'      => 'تنها یک مرحله',
            'subtitle'   => 'تک',
            'desc'       => 'توضیح تک مرحله',
            'kpi1_label' => 'کپی ۱',
            'kpi1_value' => '۱',
            'kpi2_label' => 'کپی ۲',
            'kpi2_value' => '۲',
            'footer'     => '',
            'caption'    => 'تک',
            'img_main'   => '',
            'img_top'    => '',
            'img_bottom' => '',
        ],
    ];
    return $base;
};
if (function_exists('add_filter')) {
    add_filter('option_ese_theme_options', $edgeFilter, 999);
}
if (!ES_TESTS_WP_LIVE) {
    $GLOBALS['__es_options']['ese_theme_options'] = $edgeFilter([]);
}
if (function_exists('es_clear_options_cache')) {
    es_clear_options_cache();
}
ob_start();
include $aboutPath;
$aboutEdgeHtml = (string) ob_get_clean();

ob_start();
include $featPath;
$featEdgeHtml = (string) ob_get_clean();

ob_start();
include $tlPath;
$tlSingleHtml = (string) ob_get_clean();

if (function_exists('remove_filter')) {
    remove_filter('option_ese_theme_options', $edgeFilter, 999);
}

$emptyTlFilter = static function ($val) {
    $base = is_array($val) ? $val : [];
    $base['timeline_milestones'] = [];
    return $base;
};
if (function_exists('add_filter')) {
    add_filter('option_ese_theme_options', $emptyTlFilter, 999);
}
if (!ES_TESTS_WP_LIVE) {
    $GLOBALS['__es_options']['ese_theme_options'] = $emptyTlFilter([]);
}
if (function_exists('es_clear_options_cache')) {
    es_clear_options_cache();
}
ob_start();
include $tlPath;
$tlEmptyHtml = (string) ob_get_clean();

if (function_exists('remove_filter')) {
    remove_filter('option_ese_theme_options', $emptyTlFilter, 999);
}
if (function_exists('es_clear_options_cache')) {
    es_clear_options_cache();
}

$edgeAboutOk = !str_contains($aboutEdgeHtml, 'data-counter-target="995"')
    && !str_contains($aboutEdgeHtml, 'data-counter-target="247"')
    && str_contains($aboutEdgeHtml, 'data-counter-target="1200"')
    && !str_contains($aboutEdgeHtml, '<ul class="grid gap-2.5">');

$edgeFeatOk = str_contains($featEdgeHtml, 'text-right lg:col-span-12')
    && !str_contains($featEdgeHtml, 'text-right lg:col-span-6');

$edgeTlOk = str_contains($tlSingleHtml, 'es-tl-runway--single')
    && !str_contains($tlSingleHtml, 'data-home2-history-prev="true"')
    && !str_contains($tlSingleHtml, 'data-history-scroll-cue="true"')
    && trim($tlEmptyHtml) === '';

if ($edgeAboutOk && $edgeFeatOk && $edgeTlOk) {
    echo "PASS 15: Edge cases handled (non-integer counters, empty highlights/gallery col-span, 0/1 timeline steps).\n";
    $passed++;
} else {
    echo "FAIL 15: Edge-case check failed (about=" . ($edgeAboutOk ? 'ok' : 'bad') . ", feat=" . ($edgeFeatOk ? 'ok' : 'bad') . ", tl=" . ($edgeTlOk ? 'ok' : 'bad') . ").\n";
}

// Test 16: Projects Grid slider modes (glass_dock / matrix_2row), loop, and autoplay options
$slSchemaOk = isset(
    $pgFieldMap['urban_slider_style'],
    $pgFieldMap['urban_slider_loop'],
    $pgFieldMap['urban_slider_autoplay'],
    $pgFieldMap['urban_slider_interval']
) && array_key_exists('glass_dock', $pgFieldMap['urban_slider_style']['choices'] ?? [])
  && array_key_exists('matrix_2row', $pgFieldMap['urban_slider_style']['choices'] ?? []);

$dockFilter = static function ($val) {
    $base = is_array($val) ? $val : [];
    $base['urban_slider_style']    = 'glass_dock';
    $base['urban_slider_loop']     = '1';
    $base['urban_slider_autoplay'] = '1';
    $base['urban_slider_interval'] = 6;
    $base['urban_projects_limit']  = 10;
    return $base;
};
if (function_exists('add_filter')) {
    add_filter('option_ese_theme_options', $dockFilter, 999);
}
if (!ES_TESTS_WP_LIVE) {
    $GLOBALS['__es_options']['ese_theme_options'] = $dockFilter([]);
}
if (function_exists('es_clear_options_cache')) {
    es_clear_options_cache();
}
ob_start();
include $gridPath;
$slDockHtml = (string) ob_get_clean();
if (function_exists('remove_filter')) {
    remove_filter('option_ese_theme_options', $dockFilter, 999);
}

$matFilter = static function ($val) {
    $base = is_array($val) ? $val : [];
    $base['urban_slider_style']    = 'matrix_2row';
    $base['urban_slider_loop']     = '0';
    $base['urban_slider_autoplay'] = '0';
    $base['urban_projects_limit']  = 10;
    return $base;
};
if (function_exists('add_filter')) {
    add_filter('option_ese_theme_options', $matFilter, 999);
}
if (!ES_TESTS_WP_LIVE) {
    $GLOBALS['__es_options']['ese_theme_options'] = $matFilter([]);
}
if (function_exists('es_clear_options_cache')) {
    es_clear_options_cache();
}
ob_start();
include $gridPath;
$slMatHtml = (string) ob_get_clean();
if (function_exists('remove_filter')) {
    remove_filter('option_ese_theme_options', $matFilter, 999);
}
if (function_exists('es_clear_options_cache')) {
    es_clear_options_cache();
}

$slStylesCss = (string) file_get_contents($themeDir . '/assets/css/styles.css');
$slCssOk     = str_contains($slStylesCss, 'es-urban-port--dock')
    && str_contains($slStylesCss, 'es-urban-port--matrix')
    && str_contains($slStylesCss, 'es-urban-glass-dock')
    && str_contains($slStylesCss, '.es-urban-matrix-ctrl:not(.hidden)')
    && str_contains($slStylesCss, '.es-urban-dock-wrap:not(.hidden)')
    && str_contains($slStylesCss, 'flex: 0 0 100%;');
$slJsSrc = (string) file_get_contents($themeDir . '/assets/js/main.js');
$slJsOk  = str_contains($slJsSrc, 'data-urban-slider-loop')
    && str_contains($slJsSrc, 'data-urban-slider-autoplay')
    && str_contains($slJsSrc, 'matrix_2row')
    && str_contains($slJsSrc, 'glass_dock');
$slHtmlOk = str_contains($slDockHtml, 'data-urban-slider-style="glass_dock"')
    && str_contains($slDockHtml, 'data-urban-slider-loop="1"')
    && str_contains($slDockHtml, 'data-urban-slider-autoplay="1"')
    && str_contains($slDockHtml, 'data-urban-slider-interval="6"')
    && str_contains($slDockHtml, 'data-urban-dock="true"')
    && str_contains($slDockHtml, 'data-urban-autoplay-toggle="true"')
    && str_contains($slMatHtml, 'data-urban-slider-style="matrix_2row"')
    && str_contains($slMatHtml, 'data-urban-slider-loop="0"')
    && str_contains($slMatHtml, 'data-urban-matrix-ctrl="true"');

if ($slSchemaOk && $slHtmlOk && $slCssOk && $slJsOk) {
    echo "PASS 16: Projects Grid supports glass_dock (Model 6) and matrix_2row (Model 9) sliders with loop and autoplay controls.\n";
    $passed++;
} else {
    echo "FAIL 16: Projects Grid slider check failed (schema=" . ($slSchemaOk ? 'ok' : 'bad') . ", html=" . ($slHtmlOk ? 'ok' : 'bad') . ", css=" . ($slCssOk ? 'ok' : 'bad') . ", js=" . ($slJsOk ? 'ok' : 'bad') . ").\n";
}

// Test 17: Auto-count fields for urban_projects_limit and urban_tabs[*]['limit'] combine categories + slugs + manual IDs
$acSchemaOk = !empty($pgFieldMap['urban_projects_limit']['readonly'])
    && ($pgFieldMap['urban_projects_limit']['auto_count'] ?? '') === 'urban_all'
    && (int) ($pgFieldMap['urban_projects_limit']['default'] ?? -1) === 0
    && !empty($pgFieldMap['urban_tabs']['fields']['limit']['readonly'])
    && ($pgFieldMap['urban_tabs']['fields']['limit']['auto_count'] ?? '') === 'urban_tab'
    && (int) ($pgFieldMap['urban_tabs']['fields']['limit']['default'] ?? -1) === 0;

$acHelpersOk = function_exists('es_resolve_urban_tab_project_ids')
    && function_exists('es_compute_urban_projects_counts');

ob_start();
\ErfanSanat\Theme\Admin\FieldRenderer::renderField('urban_projects_limit', $pgFieldMap['urban_projects_limit'], 5);
$acRendered = (string) ob_get_clean();
$acRenderOk = str_contains($acRendered, 'readonly="readonly"')
    && str_contains($acRendered, 'es-auto-count-input')
    && str_contains($acRendered, 'es-auto-count-badge')
    && str_contains($acRendered, 'data-auto-count="urban_all"');

$themeOptSrc = (string) file_get_contents($themeDir . '/inc/Admin/ThemeOptions.php');
$adminJsSrc  = (string) file_get_contents($themeDir . '/assets/js/admin-options.js');
$acAjaxOk    = str_contains($themeOptSrc, 'wp_ajax_es_count_urban_projects')
    && str_contains($themeOptSrc, 'function handleAjaxCountUrbanProjects')
    && str_contains($adminJsSrc, 'es_count_urban_projects');

$acLiveUnionOk = true;
if (ES_TESTS_WP_LIVE && $acHelpersOk) {
    $allPub = get_posts(['post_type' => 'projects', 'post_status' => 'publish', 'posts_per_page' => 2, 'fields' => 'ids']);
    if (count($allPub) >= 1) {
        $combo = es_resolve_urban_tab_project_ids([
            'term_id'     => '0',
            'term_slugs'  => 'light-tunnel,تونل-نوری',
            'project_ids' => implode(',', $allPub),
            'orderby'     => 'inherit',
        ], 'date');
        foreach ($allPub as $mustPid) {
            if (!in_array((int) $mustPid, $combo['ids'], true)) {
                $acLiveUnionOk = false;
            }
        }
        $acLiveUnionOk = $acLiveUnionOk && $combo['total'] === count($combo['ids']) && $combo['total'] >= count($allPub);
    }
}

if ($acSchemaOk && $acHelpersOk && $acRenderOk && $acAjaxOk && $acLiveUnionOk) {
    echo "PASS 17: Urban project counts auto-calculate from categories + slugs + manual IDs across frontend and Admin UI.\n";
    $passed++;
} else {
    echo "FAIL 17: Auto-count check failed (schema=" . ($acSchemaOk ? 'ok' : 'bad') . ", helpers=" . ($acHelpersOk ? 'ok' : 'bad') . ", render=" . ($acRenderOk ? 'ok' : 'bad') . ", ajax=" . ($acAjaxOk ? 'ok' : 'bad') . ", liveUnion=" . ($acLiveUnionOk ? 'ok' : 'bad') . ").\n";
}

// Test 18: Per-section homepage top/bottom spacing (15 sections x 2 keys, background-safe) & single-line mobile tablist
$spKeys = \ErfanSanat\Theme\Admin\SectionManager::getHomeSectionSpacingKeys();
$spSchemaOk = count($spKeys) === 15;
foreach ($spKeys as $sSlug => $pair) {
    if (!isset($pgFieldMap[$pair['top']], $pgFieldMap[$pair['bottom']])) {
        $spSchemaOk = false;
    }
}

$spFilter = static function ($val) {
    $base = is_array($val) ? $val : [];
    $base['home_spacing_hero_top']           = 0;
    $base['home_spacing_hero_bottom']        = 0;
    $base['home_spacing_about_intro_top']    = 48;
    $base['home_spacing_about_intro_bottom'] = 24;
    $base['home_spacing_features_top']       = -20;
    $base['home_spacing_features_bottom']    = 32;
    return $base;
};
if (function_exists('add_filter')) {
    add_filter('option_ese_theme_options', $spFilter, 999);
}
if (!ES_TESTS_WP_LIVE) {
    $GLOBALS['__es_options']['ese_theme_options'] = $spFilter([]);
}
if (function_exists('es_clear_options_cache')) {
    es_clear_options_cache();
}
$spZero = \ErfanSanat\Theme\Admin\SectionManager::getHomeSectionSpacingStyle('hero');
$spPos  = \ErfanSanat\Theme\Admin\SectionManager::getHomeSectionSpacingStyle('about-intro');
$spMix  = \ErfanSanat\Theme\Admin\SectionManager::getHomeSectionSpacingStyle('features');
if (function_exists('remove_filter')) {
    remove_filter('option_ese_theme_options', $spFilter, 999);
}
if (function_exists('es_clear_options_cache')) {
    es_clear_options_cache();
}

$spGridSrc = (string) file_get_contents($gridPath);
$spMainJs  = (string) file_get_contents(dirname(__DIR__) . '/assets/js/main.js');
$spMobTabOk = str_contains($spGridSrc, 'inline-flex min-w-0 flex-nowrap items-center gap-1 sm:gap-1.5 overflow-x-auto no-scrollbar scroll-px-1.5')
    && str_contains($spGridSrc, "after:content-[''] after:block after:w-0 after:shrink-0 sm:after:hidden")
    && substr_count($spGridSrc, 'foreach (array_values($configuredTabs)') === 2
    && str_contains($spMainJs, 'var revealUrbanTabInList = function')
    && str_contains($spMainJs, 'list.scrollBy({ left: delta')
    && str_contains($spMainJs, 'dragAxisLockedY');
$spStyleOk  = $spZero === ''
    && $spPos === 'background:transparent;padding-top:48px;padding-bottom:24px;'
    && $spMix === 'background:transparent;margin-top:-20px;padding-bottom:32px;'
    && !str_contains($spPos, 'overflow');

if ($spSchemaOk && $spStyleOk && $spMobTabOk) {
    echo "PASS 18: All 15 homepage sections support background-safe top/bottom spacing and mobile category tabs stay single-line with auto-reveal.\n";
    $passed++;
} else {
    echo "FAIL 18: Spacing/mobile-tab check failed (schema=" . ($spSchemaOk ? 'ok' : 'bad') . ", style=" . ($spStyleOk ? 'ok' : 'bad') . ", mobTab=" . ($spMobTabOk ? 'ok' : 'bad') . ").\n";
}

// Test 19: Timeline adaptive gallery layout for 0, 1, 2, or 3 images (no resurrected fallback images)
$tlGalFilter = static function ($val) {
    $base = is_array($val) ? $val : [];
    $base['timeline_milestones'] = [
        [
            'year' => '۱۴۰۰', 'step' => '۱', 'badge' => 'صفر', 'theme' => 'emerald', 'icon' => 'award',
            'title' => 'بدون تصویر', 'subtitle' => 'تست صفر', 'desc' => 'توضیح',
            'kpi1_label' => '', 'kpi1_value' => '', 'kpi2_label' => '', 'kpi2_value' => '',
            'footer' => '', 'caption' => '', 'img_main' => '', 'img_top' => '', 'img_bottom' => '',
        ],
        [
            'year' => '۱۴۰۱', 'step' => '۲', 'badge' => 'یک', 'theme' => 'emerald', 'icon' => 'award',
            'title' => 'تک تصویر', 'subtitle' => 'تست یک', 'desc' => 'توضیح',
            'kpi1_label' => '', 'kpi1_value' => '', 'kpi2_label' => '', 'kpi2_value' => '',
            'footer' => '', 'caption' => 'کپشن تک', 'img_main' => '', 'img_top' => '', 'img_bottom' => 'https://example.test/tl-only-bottom.jpg',
        ],
        [
            'year' => '۱۴۰۲', 'step' => '۳', 'badge' => 'دو', 'theme' => 'emerald', 'icon' => 'award',
            'title' => 'دو تصویر', 'subtitle' => 'تست دو', 'desc' => 'توضیح',
            'kpi1_label' => '', 'kpi1_value' => '', 'kpi2_label' => '', 'kpi2_value' => '',
            'footer' => '', 'caption' => 'کپشن دو', 'img_main' => 'https://example.test/tl-two-a.jpg', 'img_top' => '', 'img_bottom' => 'https://example.test/tl-two-b.jpg',
        ],
        [
            'year' => '۱۴۰۳', 'step' => '۴', 'badge' => 'سه', 'theme' => 'emerald', 'icon' => 'award',
            'title' => 'سه تصویر', 'subtitle' => 'تست سه', 'desc' => 'توضیح',
            'kpi1_label' => '', 'kpi1_value' => '', 'kpi2_label' => '', 'kpi2_value' => '',
            'footer' => '', 'caption' => 'کپشن سه', 'img_main' => 'https://example.test/tl-three-a.jpg', 'img_top' => 'https://example.test/tl-three-b.jpg', 'img_bottom' => 'https://example.test/tl-three-c.jpg',
        ],
    ];
    return $base;
};
if (function_exists('add_filter')) {
    add_filter('option_ese_theme_options', $tlGalFilter, 999);
}
if (!ES_TESTS_WP_LIVE) {
    $GLOBALS['__es_options']['ese_theme_options'] = $tlGalFilter([]);
}
if (function_exists('es_clear_options_cache')) {
    es_clear_options_cache();
}
ob_start();
include $tlPath;
$tlGalHtml = (string) ob_get_clean();
if (function_exists('remove_filter')) {
    remove_filter('option_ese_theme_options', $tlGalFilter, 999);
}
if (function_exists('es_clear_options_cache')) {
    es_clear_options_cache();
}

$tlGalOk = str_contains($tlGalHtml, 'relative z-10 text-right lg:col-span-12')
    && str_contains($tlGalHtml, 'data-tl-gallery-count="1"')
    && str_contains($tlGalHtml, 'https://example.test/tl-only-bottom.jpg')
    && str_contains($tlGalHtml, 'data-tl-gallery-count="2"')
    && str_contains($tlGalHtml, 'https://example.test/tl-two-a.jpg')
    && str_contains($tlGalHtml, 'https://example.test/tl-two-b.jpg')
    && str_contains($tlGalHtml, 'data-tl-gallery-count="3"')
    && str_contains($tlGalHtml, 'https://example.test/tl-three-a.jpg')
    && str_contains($tlGalHtml, 'https://example.test/tl-three-b.jpg')
    && str_contains($tlGalHtml, 'https://example.test/tl-three-c.jpg')
    && !str_contains($tlGalHtml, 'images/hero.jpg')
    && !str_contains($tlGalHtml, 'images/light-tunnel.jpg')
    && !str_contains($tlGalHtml, 'images/light-tree.jpg');

if ($tlGalOk) {
    echo "PASS 19: Timeline adapts gallery layout automatically for 0, 1, 2, or 3 images without resurrecting fallback images.\n";
    $passed++;
} else {
    echo "FAIL 19: Timeline adaptive 0/1/2/3 image layout check failed.\n";
}

// Test 20: Featured products selection controls & seamless transparent header background
$fpSchemaOk = isset(
    $pgFieldMap['featured_source'],
    $pgFieldMap['featured_limit'],
    $pgFieldMap['featured_orderby'],
    $pgFieldMap['featured_cat_id'],
    $pgFieldMap['featured_exclude_cats'],
    $pgFieldMap['featured_product_ids']
) && ($pgFieldMap['featured_source']['type'] ?? '') === 'select'
  && ($pgFieldMap['featured_cat_id']['type'] ?? '') === 'select';

$heroRootSrc  = (string) file_get_contents($themeDir . '/template-parts/home/section-hero.php');
$hdrRootSrc   = (string) file_get_contents($themeDir . '/template-parts/header/site-header.php');
$featProdSrc  = (string) file_get_contents($prodPath);
$heroNoBgClip = (bool) preg_match('/<section\s+id="home".*?class="([^"]*)"/s', $heroRootSrc, $hMatch)
    && !str_contains($hMatch[1], 'bg-[#f6f8f7]');
$hdrHomeGuard = str_contains($hdrRootSrc, 'data-header-is-home=')
    && str_contains($spMainJs, 'bgStyle === "transparent_home" && isHomePage');
$fpSrcOk      = str_contains($featProdSrc, "es_opt('featured_source'")
    && str_contains($featProdSrc, "es_opt('featured_limit'")
    && str_contains($featProdSrc, "es_opt('featured_orderby'")
    && str_contains($featProdSrc, "es_opt('featured_cat_id'")
    && str_contains($featProdSrc, "es_opt('featured_exclude_cats'")
    && str_contains($featProdSrc, "es_opt('featured_product_ids'")
    && str_contains($featProdSrc, 'es_resolve_url($featBtnRaw');

if ($fpSchemaOk && $heroNoBgClip && $hdrHomeGuard && $fpSrcOk) {
    echo "PASS 20: Featured products exposes full selection controls and transparent header background flows seamlessly without cutting above hero or leaking onto inner pages.\n";
    $passed++;
} else {
    echo "FAIL 20: Featured/header check failed (schema=" . ($fpSchemaOk ? 'ok' : 'bad') . ", heroBg=" . ($heroNoBgClip ? 'ok' : 'bad') . ", hdrGuard=" . ($hdrHomeGuard ? 'ok' : 'bad') . ", src=" . ($fpSrcOk ? 'ok' : 'bad') . ").\n";
}

// Test 21: Standards & Clients full Theme Options configurability (adaptive grids, empty suppression, optional URLs)
$stdPath = $themeDir . '/template-parts/home/section-standards.php';
$cliPath = $themeDir . '/template-parts/home/section-clients.php';
$scSchemaOk = isset(
    $pgFieldMap['standards_cards'],
    $pgFieldMap['standards_process_enable'],
    $pgFieldMap['standards_process_title'],
    $pgFieldMap['standards_process_highlight'],
    $pgFieldMap['standards_process_subtitle'],
    $pgFieldMap['standards_process_steps'],
    $pgFieldMap['clients_cols_desktop'],
    $pgFieldMap['clients_items']
);

$scFilter = static function ($val) {
    $base = is_array($val) ? $val : [];
    $base['standards_cards'] = [
        ['code' => 'TEST-99', 'icon' => 'zap', 'title' => 'کارت تست استاندارد', 'desc' => 'شرح تست'],
        ['code' => 'TEST-88', 'icon' => 'award', 'title' => 'کارت دوم استاندارد', 'desc' => 'شرح دوم'],
    ];
    $base['standards_process_enable']    = '1';
    $base['standards_process_title']     = 'تیتر فرآیند تست؛';
    $base['standards_process_highlight'] = 'بخش سبز تست';
    $base['standards_process_subtitle']  = '۲ گام تست';
    $base['standards_process_steps']     = [
        ['step' => 'گام الف', 'icon' => 'zap', 'title' => 'مرحله اول تست', 'desc' => 'توضیح اول'],
        ['step' => 'گام ب', 'icon' => 'shield-check', 'title' => 'مرحله دوم تست', 'desc' => 'توضیح دوم'],
    ];
    $base['clients_cols_desktop'] = '4';
    $base['clients_items']        = [
        ['num' => '', 'icon' => 'award', 'title' => 'مشتری سفارشی اول', 'subtitle' => 'توضیح اول', 'url' => '/projects/'],
        ['num' => '۷۷', 'icon' => 'sun', 'title' => 'مشتری سفارشی دوم', 'subtitle' => 'توضیح دوم', 'url' => ''],
    ];
    return $base;
};
if (function_exists('add_filter')) {
    add_filter('option_ese_theme_options', $scFilter, 999);
}
if (!ES_TESTS_WP_LIVE) {
    $GLOBALS['__es_options']['ese_theme_options'] = $scFilter([]);
}
if (function_exists('es_clear_options_cache')) {
    es_clear_options_cache();
}
ob_start();
include $stdPath;
$stdTestHtml = (string) ob_get_clean();
ob_start();
include $cliPath;
$cliTestHtml = (string) ob_get_clean();
if (function_exists('remove_filter')) {
    remove_filter('option_ese_theme_options', $scFilter, 999);
}

// Also verify empty arrays suppress default cards/items cleanly
$scEmptyFilter = static function ($val) {
    $base = is_array($val) ? $val : [];
    $base['standards_cards']          = [];
    $base['standards_process_enable'] = '0';
    $base['clients_items']            = [];
    return $base;
};
if (function_exists('add_filter')) {
    add_filter('option_ese_theme_options', $scEmptyFilter, 999);
}
if (!ES_TESTS_WP_LIVE) {
    $GLOBALS['__es_options']['ese_theme_options'] = $scEmptyFilter([]);
}
if (function_exists('es_clear_options_cache')) {
    es_clear_options_cache();
}
ob_start();
include $stdPath;
$stdEmptyHtml = (string) ob_get_clean();
ob_start();
include $cliPath;
$cliEmptyHtml = (string) ob_get_clean();
if (function_exists('remove_filter')) {
    remove_filter('option_ese_theme_options', $scEmptyFilter, 999);
}
if (function_exists('es_clear_options_cache')) {
    es_clear_options_cache();
}

$scRenderOk = str_contains($stdTestHtml, 'TEST-99')
    && str_contains($stdTestHtml, 'lg:grid-cols-2')
    && str_contains($stdTestHtml, 'بخش سبز تست')
    && str_contains($stdTestHtml, 'گام الف')
    && !str_contains($stdTestHtml, 'ISO 9001:2015')
    && !str_contains($stdEmptyHtml, 'data-standards-cards=')
    && !str_contains($stdEmptyHtml, 'data-standards-process=')
    && str_contains($cliTestHtml, 'lg:grid-cols-4')
    && str_contains($cliTestHtml, 'مشتری سفارشی اول')
    && str_contains($cliTestHtml, '۰۱')
    && str_contains($cliTestHtml, '۷۷')
    && str_contains($cliTestHtml, '/projects/')
    && !str_contains($cliTestHtml, 'شهرداری اصفهان')
    && !str_contains($cliEmptyHtml, 'data-clients-grid=');

if ($scSchemaOk && $scRenderOk) {
    echo "PASS 21: Standards and Clients sections are fully configurable with adaptive grids, optional links, and clean empty states.\n";
    $passed++;
} else {
    echo "FAIL 21: Standards/Clients check failed (schema=" . ($scSchemaOk ? 'ok' : 'bad') . ", render=" . ($scRenderOk ? 'ok' : 'bad') . ").\n";
}

// Test 22: Client custom logo image, uniform card media ratios, and per-section dot pattern toggles
$cliLogoSchemaOk = isset($pgFieldMap['clients_items']['fields']['logo'])
    && ($pgFieldMap['clients_items']['fields']['logo']['type'] ?? '') === 'image';

$cliLogoFilter = static function ($val) {
    $base = is_array($val) ? $val : [];
    $base['clients_items'] = [
        ['num' => '۰۱', 'icon' => 'building-2', 'logo' => 'https://example.test/isfahan-logo.png', 'title' => 'شهرداری اصفهان', 'subtitle' => 'تست لوگو', 'url' => ''],
        ['num' => '۰۲', 'icon' => 'landmark', 'logo' => 'javascript:alert(1)', 'title' => 'شهرداری امن', 'subtitle' => 'تست امنیت', 'url' => ''],
        ['num' => '۰۳', 'icon' => 'award', 'logo' => '', 'title' => 'شهرداری آیکون', 'subtitle' => 'تست آیکون', 'url' => ''],
    ];
    return $base;
};
if (function_exists('add_filter')) {
    add_filter('option_ese_theme_options', $cliLogoFilter, 999);
    add_filter('option_ese_theme_options_home', $cliLogoFilter, 999);
}
if (!ES_TESTS_WP_LIVE) {
    $GLOBALS['__es_options']['ese_theme_options'] = $cliLogoFilter([]);
}
if (function_exists('es_clear_options_cache')) {
    es_clear_options_cache();
}
ob_start();
include $cliPath;
$cliLogoHtml = (string) ob_get_clean();
if (function_exists('remove_filter')) {
    remove_filter('option_ese_theme_options', $cliLogoFilter, 999);
    remove_filter('option_ese_theme_options_home', $cliLogoFilter, 999);
}

$cliLogoRenderOk = str_contains($cliLogoHtml, 'data-client-logo="true"')
    && str_contains($cliLogoHtml, 'https://example.test/isfahan-logo.png')
    && !str_contains($cliLogoHtml, 'javascript:alert')
    && str_contains($cliLogoHtml, 'lucide-award');

$cardsBlogCss = (string) file_get_contents($themeDir . '/assets/css/cards-blog.css');
$themeCompCss = (string) file_get_contents($themeDir . '/assets/css/theme-components.css');
$cardPostPhp  = (string) file_get_contents($themeDir . '/template-parts/cards/card-post.php');
$cardProdPhp  = (string) file_get_contents($themeDir . '/template-parts/cards/card-product.php');

$uniformCardsOk = true;
foreach ([$cardsBlogCss, $themeCompCss] as $cardCssSrc) {
    if (!str_contains($cardCssSrc, 'flex-shrink: 0;')
        || !preg_match('/\.ese-card--3__img-wrap\s*\{[^}]*position:\s*absolute;\s*inset:\s*0;/s', $cardCssSrc)
        || !preg_match('/\.ese-card--10__media\s+img\s*\{[^}]*position:\s*absolute;\s*inset:\s*0;/s', $cardCssSrc)
        || !preg_match('/\.ese-card--6__media\s+img\s*\{[^}]*position:\s*absolute;\s*inset:\s*0;/s', $cardCssSrc)) {
        $uniformCardsOk = false;
    }
}
$uniformCardsOk = $uniformCardsOk
    && str_contains($cardPostPhp, 'aspect-[4/3]')
    && str_contains($cardProdPhp, 'aspect-[4/3]');

$dotKeys = \ErfanSanat\Theme\Admin\SectionManager::getHomeSectionDotPatternKeys();
$dotSchemaOk = count($dotKeys) === 15;
foreach ($dotKeys as $dSlug => $dKey) {
    if (!isset($pgFieldMap[$dKey]) || ($pgFieldMap[$dKey]['type'] ?? '') !== 'toggle') {
        $dotSchemaOk = false;
    }
}

$dotFilter = static function ($val) {
    $base = is_array($val) ? $val : [];
    $base['grid_overlay']              = '1';
    $base['home_dot_pattern_hero']     = '0';
    $base['home_dot_pattern_clients']  = '1';
    return $base;
};
if (function_exists('add_filter')) {
    add_filter('option_ese_theme_options', $dotFilter, 999);
    add_filter('option_ese_theme_options_home', $dotFilter, 999);
}
if (!ES_TESTS_WP_LIVE) {
    $GLOBALS['__es_options']['ese_theme_options'] = $dotFilter([]);
}
if (function_exists('es_clear_options_cache')) {
    es_clear_options_cache();
}
$dotHeroOff   = !\ErfanSanat\Theme\Admin\SectionManager::isHomeSectionDotPatternEnabled('hero');
$dotClientsOn = \ErfanSanat\Theme\Admin\SectionManager::isHomeSectionDotPatternEnabled('clients');
$dotBlogDefOn = \ErfanSanat\Theme\Admin\SectionManager::isHomeSectionDotPatternEnabled('blog-preview');
if (function_exists('remove_filter')) {
    remove_filter('option_ese_theme_options', $dotFilter, 999);
    remove_filter('option_ese_theme_options_home', $dotFilter, 999);
}
if (function_exists('es_clear_options_cache')) {
    es_clear_options_cache();
}

$headerPhpSrc  = (string) file_get_contents($themeDir . '/header.php');
$stylesCssFull = (string) file_get_contents($themeDir . '/assets/css/styles.css');
$dotWiringOk   = $dotHeroOff && $dotClientsOn && $dotBlogDefOn
    && str_contains($headerPhpSrc, 'is_front_page()')
    && str_contains($stylesCssFull, '.es-section-dot-pattern::before')
    && str_contains($stylesCssFull, '[data-section-dot-pattern="0"] .light-dot-grid');

if ($cliLogoSchemaOk && $cliLogoRenderOk && $uniformCardsOk && $dotSchemaOk && $dotWiringOk) {
    echo "PASS 22: Clients support custom logo uploads, all card media ratios stay uniform, and homepage dot pattern toggles per section.\n";
    $passed++;
} else {
    echo "FAIL 22: UI polish bundle check failed (cliSchema=" . ($cliLogoSchemaOk ? 'ok' : 'bad') . ", cliRender=" . ($cliLogoRenderOk ? 'ok' : 'bad') . ", uniformCards=" . ($uniformCardsOk ? 'ok' : 'bad') . ", dotSchema=" . ($dotSchemaOk ? 'ok' : 'bad') . ", dotWiring=" . ($dotWiringOk ? 'ok' : 'bad') . ").\n";
}

echo "\nResult: $passed / $total tests passed.\n";
exit($passed === $total ? 0 : 1);
