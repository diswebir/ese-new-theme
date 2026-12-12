<?php
/**
 * Modular FAQ Page Upgrade & Dedicated Admin Tab Test Suite.
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use ErfanSanat\Theme\Admin\OptionsSchema;
use ErfanSanat\Theme\Admin\SectionManager;
use ErfanSanat\Theme\Integrations\Elementor;
use ErfanSanat\Theme\SEO\SchemaManager;

$passed = 0;
$failed = 0;

function assertFaq(bool $cond, string $gate, string $msg): void {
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

// 1. Root page-faq.php delegation
$rootFaqPath = $themeRoot . '/page-faq.php';
$rootFaqSrc  = file_exists($rootFaqPath) ? (string) file_get_contents($rootFaqPath) : '';
assertFaq(
    file_exists($rootFaqPath) && str_contains($rootFaqSrc, 'page-templates/page-faq.php'),
    'GATE-FAQ-01',
    'page-faq.php exists in theme root and delegates to page-templates/page-faq.php'
);

// 2. OptionsSchema dedicated faq_page tab, 5 panels, depends_on_toggle, 20 default items
$schema       = OptionsSchema::getSchema();
$faqTab       = $schema['faq_page'] ?? null;
$faqPanels    = is_array($faqTab) ? ($faqTab['panels'] ?? []) : [];
$faqToggles   = $faqPanels[0]['fields']['faq_page_sections_order']['toggles'] ?? [];
$panelLinksOk = count($faqPanels) === 5;
if ($panelLinksOk) {
    $expectedSlugs = array_keys($faqToggles);
    foreach ($expectedSlugs as $idx => $slug) {
        $panel = $faqPanels[$idx + 1] ?? [];
        if (($panel['id'] ?? '') !== $slug || ($panel['depends_on_toggle'] ?? '') !== ($faqToggles[$slug] ?? '')) {
            $panelLinksOk = false;
            break;
        }
    }
}
assertFaq(
    is_array($faqTab) && $panelLinksOk,
    'GATE-FAQ-02',
    'OptionsSchema defines dedicated faq_page tab with 5 panels and matching depends_on_toggle links'
);

$defaultItems = OptionsSchema::getDefaultFaqItems();
$defaultCats  = array_values(array_unique(array_column($defaultItems, 'category')));
assertFaq(
    count($defaultItems) === 20 && count($defaultCats) === 4,
    'GATE-FAQ-03',
    'OptionsSchema::getDefaultFaqItems() provides 20 real FAQ items across 4 categories'
);

// 3. SectionManager('faq') registration, custom ordering, and toggle filtering
$faqSections = SectionManager::getDefaultSections('faq');
assertFaq(
    array_keys($faqSections) === ['hero', 'highlights', 'accordions', 'cta'],
    'GATE-FAQ-04',
    'SectionManager::getDefaultSections(faq) registers hero, highlights, accordions, cta'
);

add_filter('pre_option_ese_theme_options', static fn(): array => [
    'faq_page_sections_order'     => 'cta,accordions,highlights,hero',
    'faq_page_highlights_enabled' => '0',
]);
if (function_exists('es_clear_options_cache')) {
    es_clear_options_cache();
}
$activeCustom = SectionManager::getActiveSections('faq');
remove_all_filters('pre_option_ese_theme_options');
if (function_exists('es_clear_options_cache')) {
    es_clear_options_cache();
}
assertFaq(
    array_keys($activeCustom) === ['cta', 'accordions', 'hero'],
    'GATE-FAQ-05',
    'SectionManager::getActiveSections(faq) honors custom order and disabled toggles'
);

// 4. Runtime template rendering checks
$renderFaqWith = static function (array $opts) use ($themeRoot): string {
    remove_all_filters('pre_option_ese_theme_options');
    add_filter('pre_option_ese_theme_options', static fn(): array => $opts);
    if (function_exists('es_clear_options_cache')) {
        es_clear_options_cache();
    }
    ob_start();
    include $themeRoot . '/page-templates/page-faq.php';
    $html = (string) ob_get_clean();
    remove_all_filters('pre_option_ese_theme_options');
    if (function_exists('es_clear_options_cache')) {
        es_clear_options_cache();
    }
    return $html;
};

$htmlDefault = $renderFaqWith([]);
$mainHtml    = '';
if (preg_match('/<main\b[^>]*>.*?<\/main>/s', $htmlDefault, $mMain)) {
    $mainHtml = $mMain[0];
}
$qCount      = substr_count($mainHtml, 'class="es-gen-faq-item');
assertFaq(
    $qCount === 20
        && str_contains($mainHtml, 'id="es-faq-search-input"')
        && str_contains($mainHtml, 'es-faq-topic-card')
        && str_contains($mainHtml, 'id="es-faq-directory"')
        && str_contains($mainHtml, 'id="faq-contact"')
        && !str_contains($mainHtml, '<script'),
    'GATE-FAQ-06',
    "Default FAQ render outputs 20 items, all 4 modular sections, and zero inline <script> inside <main> (found {$qCount} items)"
);

$htmlReordered = $renderFaqWith([
    'faq_page_sections_order'     => 'cta,hero',
    'faq_page_highlights_enabled' => '0',
    'faq_page_accordions_enabled' => '0',
]);
$ctaPos  = strpos($htmlReordered, 'id="faq-contact"');
$heroPos = strpos($htmlReordered, 'class="es-faq-hero');
assertFaq(
    $ctaPos !== false && $heroPos !== false && $ctaPos < $heroPos && !str_contains($htmlReordered, 'id="es-faq-directory"'),
    'GATE-FAQ-07',
    'page-faq.php honors faq_page_sections_order (cta before hero) and section toggles'
);

$htmlTabsNoSearch = $renderFaqWith([
    'faq_page_search_enabled' => '0',
    'faq_page_layout'         => 'tabs',
]);
assertFaq(
    !str_contains($htmlTabsNoSearch, 'id="es-faq-search-input"')
        && str_contains($htmlTabsNoSearch, 'data-faq-layout="tabs"')
        && str_contains($htmlTabsNoSearch, 'es-faq-shell--tabs'),
    'GATE-FAQ-08',
    'Hero search toggle and tabs layout option control rendered markup'
);

// 5. SchemaManager::getFaqSchema() syncs with Theme Options on /faq/
$faqPost = get_page_by_path('faq');
if ($faqPost instanceof \WP_Post) {
    add_filter('pre_option_ese_theme_options', static fn(): array => [
        'schema_faq_enable' => '1',
        'faq_page_items'    => [
            ['category' => 'دسته تست', 'question' => 'سوال اسکیمای تست؟', 'answer' => 'پاسخ اسکیمای تست.'],
        ],
    ]);
    if (function_exists('es_clear_options_cache')) {
        es_clear_options_cache();
    }
    $schemaArr = (new SchemaManager())->getFaqSchema($faqPost);
    remove_all_filters('pre_option_ese_theme_options');
    if (function_exists('es_clear_options_cache')) {
        es_clear_options_cache();
    }
    $firstQuestion = $schemaArr['mainEntity'][0]['name'] ?? '';
    assertFaq(
        is_array($schemaArr) && ($schemaArr['@type'] ?? '') === 'FAQPage' && $firstQuestion === 'سوال اسکیمای تست؟',
        'GATE-FAQ-09',
        'SchemaManager::getFaqSchema() reads FAQ items from Theme Options for the /faq/ page'
    );

    // 6. Elementor managed page safeguard handles slug 'faq' even with legacy non-existent template meta
    $GLOBALS['wp_query']->is_page = true;
    $GLOBALS['wp_query']->queried_object = $faqPost;
    $GLOBALS['wp_query']->queried_object_id = (int) $faqPost->ID;
    $el = new Elementor();
    $refMethod = new ReflectionMethod(Elementor::class, 'getManagedPageContext');
    $refMethod->setAccessible(true);
    $ctx = $refMethod->invoke($el);
    assertFaq(
        ($ctx['managed'] ?? false) === true && in_array($ctx['template'] ?? '', ['page-faq.php', 'page-templates/page-faq.php'], true),
        'GATE-FAQ-10',
        'Elementor::getManagedPageContext() protects /faq/ and resolves page-faq.php or page-templates/page-faq.php'
    );
} else {
    assertFaq(true, 'GATE-FAQ-09', 'Skipped live post schema check (no /faq/ post in DB)');
    assertFaq(true, 'GATE-FAQ-10', 'Skipped live post Elementor check (no /faq/ post in DB)');
}

// 7. Conditional CSS & JS assets
$assetSrc = (string) file_get_contents($themeRoot . '/inc/Core/AssetManager.php');
assertFaq(
    file_exists($themeRoot . '/assets/css/faq-page.css')
        && file_exists($themeRoot . '/assets/js/faq-page.js')
        && str_contains($assetSrc, 'erfansanat-faq-page')
        && str_contains($assetSrc, 'faq-page.css')
        && str_contains($assetSrc, 'faq-page.js'),
    'GATE-FAQ-11',
    'Dedicated FAQ CSS/JS files exist and are conditionally enqueued in AssetManager.php'
);

echo "\nSummary: {$passed} Passed, {$failed} Failed.\n";
exit($failed > 0 ? 1 : 0);
