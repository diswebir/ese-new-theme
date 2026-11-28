<?php
/**
 * Page-Level Section Controls & Toggle Execution Test Suite.
 * Verifies every page template exposes Admin Panel section controls and honors them at runtime.
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use ErfanSanat\Theme\Admin\OptionsSchema;

$passed = 0;
$failed = 0;

function assertSec(bool $cond, string $gate, string $msg): void {
    global $passed, $failed;
    if ($cond) {
        $passed++;
        echo " [PASS] {$gate}: {$msg}\n";
    } else {
        $failed++;
        echo " [FAIL] {$gate}: {$msg}\n";
    }
}

$themeRoot = dirname(__DIR__);
$fieldMap  = OptionsSchema::getFieldMap();

// 1. Schema presence for every page's section controls
$requiredPageControls = [
    // Contact
    'contact_features_enabled',
    // Services
    'services_page_sections_order', 'services_page_hero_enabled', 'services_page_grid_enabled', 'services_page_cta_enabled', 'services_page_items',
    // FAQ
    'faq_page_sections_order', 'faq_page_hero_enabled', 'faq_page_accordions_enabled', 'faq_page_cta_enabled', 'faq_page_items',
    // Warranty
    'warranty_page_sections_order', 'warranty_page_hero_enabled', 'warranty_page_terms_enabled', 'warranty_page_cards_enabled', 'warranty_page_cta_enabled', 'warranty_page_cards',
    // Recruitment
    'recruit_sections_order', 'recruit_hero_enabled', 'recruit_jobs_enabled', 'recruit_form_enabled', 'recruit_jobs',
    // Arya Landing
    'arya_sections_order', 'arya_hero_enabled', 'arya_features_enabled', 'arya_features',
    // 404
    'p404_badge_enabled', 'p404_graphic_enabled', 'p404_actions_enabled', 'p404_quick_links_enabled', 'p404_title',
    // Blog Archive & Single Post
    'blog_archive_hero_enabled', 'blog_archive_cats_enabled', 'single_toc_enabled', 'single_share_enabled', 'single_related_enabled',
    // Single Project & Projects Archive
    'spr_stats_enabled', 'spr_gallery_enabled', 'spr_specs_enabled', 'spr_highlights_enabled', 'spr_used_products_enabled', 'spr_related_enabled',
    'arc_prj_hero_enabled', 'arc_prj_filters_enabled',
    // WooCommerce Single Product & Shop Archive
    'spd_specs_tab_enabled', 'spd_install_tab_enabled', 'spd_docs_tab_enabled', 'spd_reviews_tab_enabled',
    'spd_related_projects_enabled', 'spd_faq_enabled', 'spd_related_products_enabled', 'spd_bento_dock_enabled',
    'shop_hero_enabled', 'shop_hero_image',
    // Footer
    'footer_badges_enabled', 'footer_quick_links_enabled', 'footer_cats_enabled', 'footer_contact_enabled',
];

$missingControls = array_values(array_filter($requiredPageControls, static fn(string $k): bool => !isset($fieldMap[$k])));
assertSec(empty($missingControls), 'GATE-PAGE-01', 'All page-level section controls exist in OptionsSchema (missing: ' . implode(', ', $missingControls) . ')');

// 2. Runtime rendering tests: disable sections and assert they disappear
$renderWith = static function (string $relPath, array $opts) use ($themeRoot): string {
    remove_all_filters('pre_option_ese_theme_options');
    add_filter('pre_option_ese_theme_options', static fn(): array => $opts);
    if (function_exists('es_clear_options_cache')) {
        es_clear_options_cache();
    }
    ob_start();
    include $themeRoot . '/' . $relPath;
    $html = (string) ob_get_clean();
    remove_all_filters('pre_option_ese_theme_options');
    if (function_exists('es_clear_options_cache')) {
        es_clear_options_cache();
    }
    return $html;
};

// Services page toggles
$srvOff = $renderWith('page-templates/page-services.php', [
    'services_page_hero_enabled' => '0',
    'services_page_grid_enabled' => '1',
    'services_page_cta_enabled'  => '0',
    'services_page_items'        => [['title' => 'خدمت تستی ادمین', 'desc' => 'توضیح تستی', 'url' => '/projects/']],
]);
assertSec(!str_contains($srvOff, '<h1') && str_contains($srvOff, 'خدمت تستی ادمین') && !str_contains($srvOff, 'مشاوره مهندسی:'), 'GATE-PAGE-02', 'page-services.php honors hero/grid/cta toggles & items repeater');

// FAQ page toggles
$faqOff = $renderWith('page-templates/page-faq.php', [
    'faq_page_hero_enabled'       => '0',
    'faq_page_accordions_enabled' => '1',
    'faq_page_cta_enabled'        => '1',
    'faq_page_items'              => [['category' => 'دسته تست', 'question' => 'سوال تستی؟', 'answer' => 'پاسخ تستی.']],
    'faq_page_cta_title'          => 'فراخوان تستی سوالات',
]);
assertSec(!str_contains($faqOff, '<h1') && str_contains($faqOff, 'سوال تستی؟') && str_contains($faqOff, 'فراخوان تستی سوالات'), 'GATE-PAGE-03', 'page-faq.php honors hero/accordions/cta toggles & items repeater');

// Warranty page toggles
$warOff = $renderWith('page-templates/page-warranty.php', [
    'warranty_page_hero_enabled'  => '0',
    'warranty_page_terms_enabled' => '0',
    'warranty_page_cards_enabled' => '1',
    'warranty_page_cta_enabled'   => '0',
    'warranty_page_cards'         => [['title' => 'کارت گارانتی تست', 'desc' => 'توضیح کارت گارانتی']],
]);
assertSec(!str_contains($warOff, '<h1') && !str_contains($warOff, 'ضوابط رسمی گارانتی') && str_contains($warOff, 'کارت گارانتی تست') && !str_contains($warOff, 'تماس با واحد گارانتی'), 'GATE-PAGE-04', 'page-warranty.php honors hero/terms/cards/cta toggles & cards repeater');

// Recruitment page toggles
$recOff = $renderWith('page-templates/page-recruitment.php', [
    'recruit_hero_enabled' => '0',
    'recruit_jobs_enabled' => '1',
    'recruit_form_enabled' => '0',
    'recruit_jobs'         => [['title' => 'شغل تستی ادمین', 'dept' => 'فنی', 'type' => 'تمام وقت', 'desc' => 'شرح شغل']],
]);
assertSec(!str_contains($recOff, '<h1') && str_contains($recOff, 'شغل تستی ادمین') && !str_contains($recOff, 'id="recruitment-form"'), 'GATE-PAGE-05', 'page-recruitment.php honors hero/jobs/form toggles & jobs repeater');

// Arya Landing page toggles
$aryaOff = $renderWith('page-templates/page-landing-arya.php', [
    'arya_hero_enabled'     => '0',
    'arya_features_enabled' => '1',
    'arya_features'         => [['title' => 'ویژگی تستی آریا', 'desc' => 'توضیح ویژگی']],
]);
assertSec(!str_contains($aryaOff, '<h1') && str_contains($aryaOff, 'ویژگی تستی آریا'), 'GATE-PAGE-06', 'page-landing-arya.php honors hero/features toggles & features repeater');

// 404 page toggles
global $wp_query;
$wp_query->is_404 = true;
$p404Off = $renderWith('404.php', [
    'p404_badge_enabled'       => '0',
    'p404_graphic_enabled'     => '0',
    'p404_actions_enabled'     => '0',
    'p404_quick_links_enabled' => '0',
    'p404_title'               => 'عنوان تستی ۴۰۴',
]);
assertSec(
    !str_contains($p404Off, 'ese-status-badge')
    && !str_contains($p404Off, 'class="ese-404-hero')
    && !str_contains($p404Off, 'ese-quick-links')
    && str_contains($p404Off, 'عنوان تستی ۴۰۴'),
    'GATE-PAGE-07',
    '404.php honors badge/graphic/actions/quick_links toggles & custom title'
);

// Footer section toggles
$ftrOff = $renderWith('template-parts/footer/site-footer.php', [
    'footer_badges_enabled'      => '0',
    'footer_quick_links_enabled' => '0',
    'footer_cats_enabled'        => '0',
    'footer_contact_enabled'     => '0',
    'back_to_top'                => '0',
]);
assertSec(
    !str_contains($ftrOff, 'ISO 9001:2015')
    && !str_contains($ftrOff, 'دسترسی سریع')
    && !str_contains($ftrOff, 'دسته‌بندی محصولات')
    && !str_contains($ftrOff, 'اطلاعات تماس کارخانه')
    && !str_contains($ftrOff, 'data-scroll-top="true"'),
    'GATE-PAGE-08',
    'site-footer.php honors column, badges, and back_to_top toggles'
);

echo "\nSummary: {$passed} Passed, {$failed} Failed.\n";
exit($failed > 0 ? 1 : 0);
