<?php
/**
 * Regression Tests for Recruitment Page Routing, Rich Job Accordion,
 * Dynamic Job Positions Setting, and Registration/Login Enforcement.
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use ErfanSanat\Theme\Admin\OptionsSchema;
use ErfanSanat\Theme\Admin\ThemeOptions;

$passed = 0;
$failed = 0;

function rec_assert(bool $cond, string $label, string $detail = ''): void {
    global $passed, $failed;
    if ($cond) {
        $passed++;
        echo " [PASS] {$label}\n";
    } else {
        $failed++;
        echo " [FAIL] {$label}" . ($detail !== '' ? " — {$detail}" : '') . "\n";
    }
}

echo "=== Running Recruitment Page, Accordion & Auth Gate Suite ===\n\n";

$themeDir = dirname(__DIR__);

// -----------------------------------------------------------------------------
// 1. Structural Template, AssetManager, Elementor, FormHandler & JS Wiring
// -----------------------------------------------------------------------------
$rootRecruitPhp = $themeDir . '/page-recruitment.php';
$rootRecruitSrc = is_file($rootRecruitPhp) ? (string) file_get_contents($rootRecruitPhp) : '';
rec_assert(
    $rootRecruitSrc !== ''
        && str_contains($rootRecruitSrc, "defined('ABSPATH')")
        && str_contains($rootRecruitSrc, 'page-templates/page-recruitment.php'),
    'Root page-recruitment.php exists with ABSPATH guard and delegates to page-templates/page-recruitment.php'
);

$assetMgrSrc = (string) file_get_contents($themeDir . '/inc/Core/AssetManager.php');
rec_assert(
    str_contains($assetMgrSrc, "is_page('recruitment')")
        && str_contains($assetMgrSrc, "is_page_template('page-templates/page-recruitment.php')"),
    'AssetManager enqueues live-filters.js for /recruitment/ slug and recruitment page template'
);

$elementorSrc = (string) file_get_contents($themeDir . '/inc/Integrations/Elementor.php');
rec_assert(
    str_contains($elementorSrc, "'recruitment'")
        && str_contains($elementorSrc, 'page-recruitment.php'),
    'Elementor integration registers recruitment slug as a theme-managed page'
);

$formHandlerSrc = (string) file_get_contents($themeDir . '/inc/Forms/FormHandler.php');
rec_assert(
    str_contains($formHandlerSrc, 'handleRecruitmentSubmit')
        && str_contains($formHandlerSrc, 'is_user_logged_in()')
        && str_contains($formHandlerSrc, "'auth_required' => true")
        && str_contains($formHandlerSrc, "'_es_user_id'"),
    'FormHandler::handleRecruitmentSubmit() enforces login (401 auth_required) and stores _es_user_id'
);

$liveFiltersJs = (string) file_get_contents($themeDir . '/assets/js/live-filters.js');
rec_assert(
    str_contains($liveFiltersJs, 'data-recruit-apply-position')
        && str_contains($liveFiltersJs, 'initRecruitmentAccordion')
        && str_contains($liveFiltersJs, 'data-recruit-accordion')
        && str_contains($liveFiltersJs, 'data-autoplay-ms'),
    'live-filters.js implements auto-advancing recruitment accordion and job-to-form apply wiring'
);

// -----------------------------------------------------------------------------
// 2. OptionsSchema & ThemeOptions Sanitization (Rich Jobs + Form Positions + Autoplay)
// -----------------------------------------------------------------------------
$flatFields = OptionsSchema::getFieldMap();

$jobSubFields = $flatFields['recruit_jobs']['fields'] ?? [];
rec_assert(
    isset(
        $jobSubFields['title'],
        $jobSubFields['dept'],
        $jobSubFields['type'],
        $jobSubFields['location'],
        $jobSubFields['experience'],
        $jobSubFields['salary'],
        $jobSubFields['desc'],
        $jobSubFields['responsibilities'],
        $jobSubFields['requirements'],
        $jobSubFields['benefits']
    ),
    'OptionsSchema recruit_jobs supports rich structured fields (location, experience, salary, responsibilities, requirements, benefits)'
);

rec_assert(
    isset($flatFields['recruit_accordion_autoplay'], $flatFields['recruit_accordion_interval'])
        && ($flatFields['recruit_accordion_interval']['depends_on'] ?? '') === 'recruit_accordion_autoplay',
    'OptionsSchema defines recruit_accordion_autoplay toggle and dependent recruit_accordion_interval'
);

rec_assert(
    isset($flatFields['recruit_form_positions'])
        && ($flatFields['recruit_form_positions']['type'] ?? '') === 'repeater'
        && isset($flatFields['recruit_form_positions']['fields']['title'])
        && isset($flatFields['recruit_form_positions']['fields']['value'])
        && isset($flatFields['recruit_form_allow_other'], $flatFields['recruit_form_other_label'])
        && ($flatFields['recruit_form_other_label']['depends_on'] ?? '') === 'recruit_form_allow_other',
    'OptionsSchema defines recruit_form_positions repeater and allow_other/other_label controls'
);

$sanitized = (new ThemeOptions())->sanitizeOptionsBySchema([
    'recruit_jobs' => [
        [
            'title'            => 'مهندس نورپردازی',
            'dept'             => 'طراحی',
            'type'             => 'تمام وقت',
            'location'         => 'اصفهان',
            'experience'       => '۳ سال',
            'salary'           => 'توافقی',
            'desc'             => 'معرفی کامل شغل',
            'responsibilities' => "وظیفه ۱\nوظیفه ۲",
            'requirements'     => "مهارت ۱\nمهارت ۲",
            'benefits'         => "بیمه تکمیلی\nپاداش",
        ],
    ],
    'recruit_accordion_autoplay' => '1',
    'recruit_accordion_interval' => '8',
    'recruit_form_positions'     => [
        ['title' => '<b>طراح صنعتی نورپردازی</b>', 'value' => 'industrial_lighting'],
        ['title' => 'کارشناس کنترل کیفیت', 'value' => ''],
    ],
    'recruit_form_allow_other'   => '1',
    'recruit_form_other_label'   => 'رزومه آزاد تخصصی',
]);

rec_assert(
    is_array($sanitized['recruit_jobs'] ?? null)
        && str_contains((string) ($sanitized['recruit_jobs'][0]['responsibilities'] ?? ''), "وظیفه ۱\nوظیفه ۲")
        && (int) ($sanitized['recruit_accordion_interval'] ?? 0) === 8
        && ($sanitized['recruit_form_positions'][0]['title'] ?? '') === 'طراح صنعتی نورپردازی'
        && ($sanitized['recruit_form_positions'][0]['value'] ?? '') === 'industrial_lighting',
    'ThemeOptions::sanitizeOptionsBySchema() preserves multiline job details, autoplay interval, and form positions'
);

// -----------------------------------------------------------------------------
// 3. Template Rendering: Guest Auth Gate, Logged-in Form, Rich Accordion & Autoplay
// -----------------------------------------------------------------------------
$renderRecruit = static function (array $overrides) use ($themeDir): string {
    $filter = static fn(): array => $overrides;
    add_filter('pre_option_ese_theme_options', $filter, 999);
    if (function_exists('es_clear_options_cache')) {
        es_clear_options_cache();
    }
    ob_start();
    try {
        include $themeDir . '/page-templates/page-recruitment.php';
    } finally {
        $html = (string) ob_get_clean();
        remove_filter('pre_option_ese_theme_options', $filter, 999);
        if (function_exists('es_clear_options_cache')) {
            es_clear_options_cache();
        }
    }
    return $html;
};

$origUid = function_exists('get_current_user_id') ? (int) get_current_user_id() : 0;

try {
    // 3a. Logged-out guest sees Auth Gate (NO <form> / <select>) + Rich Auto-advancing Accordion
    if (function_exists('wp_set_current_user')) {
        wp_set_current_user(0);
    }

    $guestHtml = $renderRecruit([
        'recruit_hero_enabled'       => '1',
        'recruit_jobs_enabled'       => '1',
        'recruit_form_enabled'       => '1',
        'recruit_accordion_autoplay' => '1',
        'recruit_accordion_interval' => '7',
        'recruit_jobs'               => [
            [
                'title'            => 'مهندس برق قدرت',
                'dept'             => 'فنی',
                'type'             => 'تمام وقت',
                'location'         => 'اصفهان — شهرک صنعتی',
                'experience'       => '۳ سال سابقه',
                'salary'           => 'توافقی + بیمه تکمیلی',
                'desc'             => 'شرح جامع موقعیت مهندس برق',
                'responsibilities' => "طراحی تابلو فرمان\nنظارت بر تست نهایی",
                'requirements'     => "تسلط بر AutoCAD Electrical\nآشنایی با استاندارد IP68",
                'benefits'         => "بیمه تکمیلی\nسرویس ایاب‌وذهاب",
            ],
            [
                'title'            => 'کارشناس فروش سازمانی',
                'dept'             => 'بازرگانی',
                'type'             => 'تمام وقت',
                'desc'             => 'توضیح شغل دوم',
            ],
        ],
        'recruit_form_positions'     => [
            ['title' => 'جایگاه اختصاصی ۱', 'value' => 'custom_role_1'],
        ],
    ]);

    rec_assert(
        str_contains($guestHtml, 'data-recruitment-auth-gate="true"')
            && !str_contains($guestHtml, '<form id="recruitment-form"')
            && !str_contains($guestHtml, 'id="recruit-position"'),
        'Logged-out visitors see registration/login gate instead of recruitment submission form'
    );

    rec_assert(
        str_contains($guestHtml, 'data-recruit-accordion="true"')
            && str_contains($guestHtml, 'data-autoplay-ms="7000"')
            && str_contains($guestHtml, 'aria-expanded="true"')
            && str_contains($guestHtml, 'aria-expanded="false"')
            && str_contains($guestHtml, 'data-recruit-accordion-progress="true"')
            && str_contains($guestHtml, 'طراحی تابلو فرمان')
            && str_contains($guestHtml, 'تسلط بر AutoCAD Electrical')
            && str_contains($guestHtml, 'سرویس ایاب‌وذهاب')
            && str_contains($guestHtml, '۳ سال سابقه'),
        'Recruitment page renders rich job fields inside auto-advancing accordion with 7000ms autoplay'
    );

    // 3b. Logged-in user sees full <form> with configured recruit_form_positions
    $authUid = 1;
    if (ES_TESTS_WP_LIVE && function_exists('get_users')) {
        $uList = get_users(['number' => 1, 'fields' => ['ID']]);
        if (!empty($uList[0]->ID)) {
            $authUid = (int) $uList[0]->ID;
        }
    }
    if (function_exists('wp_set_current_user')) {
        wp_set_current_user($authUid);
    }

    $loggedInHtml = $renderRecruit([
        'recruit_hero_enabled'       => '1',
        'recruit_jobs_enabled'       => '1',
        'recruit_form_enabled'       => '1',
        'recruit_accordion_autoplay' => '0',
        'recruit_jobs'               => [
            ['title' => 'مهندس برق قدرت', 'dept' => 'فنی', 'type' => 'تمام وقت', 'desc' => 'توضیح شغل'],
        ],
        'recruit_form_positions'     => [
            ['title' => 'جایگاه اختصاصی ۱', 'value' => 'custom_role_1'],
            ['title' => 'جایگاه اختصاصی ۲', 'value' => ''],
        ],
        'recruit_form_allow_other'   => '1',
        'recruit_form_other_label'   => 'همکاری آزاد و پروژه‌ای',
    ]);

    rec_assert(
        str_contains($loggedInHtml, '<form id="recruitment-form"')
            && !str_contains($loggedInHtml, 'data-recruitment-auth-gate="true"')
            && str_contains($loggedInHtml, 'value="custom_role_1">جایگاه اختصاصی ۱</option>')
            && str_contains($loggedInHtml, 'value="جایگاه اختصاصی ۲">جایگاه اختصاصی ۲</option>')
            && str_contains($loggedInHtml, '>همکاری آزاد و پروژه‌ای</option>')
            && str_contains($loggedInHtml, 'data-autoplay-ms="0"'),
        'Logged-in user sees full recruitment form with configured positions and honors autoplay=0'
    );

    // 3c. Logged-in user with empty recruit_form_positions inherits recruit_jobs titles + hides Other when off
    $fallbackHtml = $renderRecruit([
        'recruit_hero_enabled'     => '1',
        'recruit_jobs_enabled'     => '1',
        'recruit_form_enabled'     => '1',
        'recruit_jobs'             => [
            ['title' => 'مدیر پروژه نورپردازی', 'dept' => 'اجرا', 'type' => 'تمام وقت', 'desc' => 'توضیح'],
            ['title' => 'کارشناس بازرگانی خارجی', 'dept' => 'بازرگانی', 'type' => 'تمام وقت', 'desc' => 'توضیح'],
        ],
        'recruit_form_positions'   => [],
        'recruit_form_allow_other' => '0',
    ]);

    rec_assert(
        str_contains($fallbackHtml, 'value="مدیر پروژه نورپردازی">مدیر پروژه نورپردازی</option>')
            && str_contains($fallbackHtml, 'value="کارشناس بازرگانی خارجی">کارشناس بازرگانی خارجی</option>')
            && !str_contains($fallbackHtml, 'value="سایر"'),
        'Empty recruit_form_positions automatically inherits recruit_jobs titles and hides Other when toggled off'
    );
} finally {
    if (function_exists('wp_set_current_user')) {
        wp_set_current_user($origUid);
    }
}

echo "\nSummary: {$passed} passed, {$failed} failed.\n";
exit($failed > 0 ? 1 : 0);
