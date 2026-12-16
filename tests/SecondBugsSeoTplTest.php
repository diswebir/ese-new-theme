<?php
/**
 * Regression Tests for secondbugs.md (SEO-01..07 and TPL-01..11)
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$passed = 0;
$failed = 0;

function sb_assert(bool $condition, string $label, string $detail = ''): void {
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo " [PASS] {$label}\n";
    } else {
        $failed++;
        echo " [FAIL] {$label}" . ($detail !== '' ? " — {$detail}" : '') . "\n";
    }
}

echo "=== Running SecondBugs SEO & Template Regression Tests ===\n\n";

$themeDir = dirname(__DIR__);

// ---------------------------------------------------------------------------
// SEO-01: SchemaManager normalizes IRHT/IRHR and preserves foreign currencies
// ---------------------------------------------------------------------------
$schemaHelper = new class extends \ErfanSanat\Theme\SEO\SchemaManager {
    public function __construct() {}
    public function testOffer(float $rawPrice): array {
        return $this->normalizeOfferPrice($rawPrice);
    }
};

$schemaSource = (string) file_get_contents($themeDir . '/inc/SEO/SchemaManager.php');
sb_assert(
    str_contains($schemaSource, 'MetaManager::normalizeProductOgPrice($rawPrice, $wcCurrency)')
        && str_contains($schemaSource, "'priceCurrency'   => \$offer['currency']"),
    'SEO-01: SchemaManager uses MetaManager::normalizeProductOgPrice() and dynamic priceCurrency'
);

if (!ES_TESTS_WP_LIVE) {
    // Default mock get_woocommerce_currency() returns IRT
    $irtOffer = $schemaHelper->testOffer(150000.0);
    sb_assert(
        $irtOffer['amount'] === '1500000' && $irtOffer['currency'] === 'IRR',
        'SEO-01: IRT 150000 normalizes to 1500000 IRR'
    );
}
$irhtDirect = \ErfanSanat\Theme\SEO\MetaManager::normalizeProductOgPrice(150.0, 'IRHT');
$irhrDirect = \ErfanSanat\Theme\SEO\MetaManager::normalizeProductOgPrice(150.0, 'IRHR');
$usdDirect  = \ErfanSanat\Theme\SEO\MetaManager::normalizeProductOgPrice(249.5, 'USD');
sb_assert(
    $irhtDirect['amount'] === '1500000' && $irhtDirect['currency'] === 'IRR'
        && $irhrDirect['amount'] === '150000' && $irhrDirect['currency'] === 'IRR'
        && $usdDirect['amount'] === '249.5' && $usdDirect['currency'] === 'USD',
    'SEO-01: IRHT (*10000 -> IRR), IRHR (*1000 -> IRR), USD (preserved)'
);

// ---------------------------------------------------------------------------
// SEO-02: Canonical URL strips ?lang= unless a multilingual plugin is active
// ---------------------------------------------------------------------------
$metaSrc = (string) file_get_contents($themeDir . '/inc/SEO/MetaManager.php');
sb_assert(
    str_contains($metaSrc, 'self::isMultilingualActive()')
        && !\ErfanSanat\Theme\SEO\MetaManager::isMultilingualActive(),
    'SEO-02: MetaManager::isMultilingualActive() gates ?lang= preservation'
);
if (!ES_TESTS_WP_LIVE) {
    $prevGetLang = $_GET['lang'] ?? null;
    $_GET['lang'] = 'en';
    $metaMgr = new \ErfanSanat\Theme\SEO\MetaManager();
    $canonNoMultilingual = $metaMgr->getCanonicalUrl();
    sb_assert(
        is_string($canonNoMultilingual) && !str_contains($canonNoMultilingual, 'lang=en'),
        'SEO-02: getCanonicalUrl() strips ?lang=en when no multilingual plugin is active'
    );
    if ($prevGetLang === null) {
        unset($_GET['lang']);
    } else {
        $_GET['lang'] = $prevGetLang;
    }
}

// ---------------------------------------------------------------------------
// SEO-03: getFaqSchema() does not leak FAQPage onto non-page post types with slug "faq"
// ---------------------------------------------------------------------------
$blogFaqPost = new \WP_Post((object) [
    'ID'         => 999901,
    'post_type'  => 'post',
    'post_name'  => 'faq',
    'post_title' => 'FAQ Post',
]);
$schemaMgrForFaq = new \ErfanSanat\Theme\SEO\SchemaManager();
$leakedFaqSchema = $schemaMgrForFaq->getFaqSchema($blogFaqPost);
sb_assert(
    $leakedFaqSchema === null,
    'SEO-03: getFaqSchema() returns null for a blog post with post_name=faq'
);

// ---------------------------------------------------------------------------
// TPL-01: $isLoggedIn is initialized unconditionally at the top of site-header.php
// ---------------------------------------------------------------------------
$siteHeaderSrc = (string) file_get_contents($themeDir . '/template-parts/header/site-header.php');
$initPos       = strpos($siteHeaderSrc, '$isLoggedIn = is_user_logged_in();');
$accountCond   = strpos($siteHeaderSrc, "\$actionKey === 'account'");
$accountUsePos = strpos($siteHeaderSrc, 'data-auth-modal-open');
sb_assert(
    $initPos !== false && $accountCond !== false && $accountUsePos !== false && $initPos < $accountCond && $initPos < $accountUsePos,
    'TPL-01: $isLoggedIn is initialized before the account action branch in site-header.php'
);

// ---------------------------------------------------------------------------
// TPL-02: archive-projects.php uses es_clean_phone() for Persian digits
// ---------------------------------------------------------------------------
$archivePrjSrc = (string) file_get_contents($themeDir . '/archive-projects.php');
sb_assert(
    str_contains($archivePrjSrc, 'es_clean_phone((string) $prjPhoneForTel)')
        && (!function_exists('es_clean_phone') || es_clean_phone('۰۳۱-۹۱۰۹۱۰۱۱') === '03191091011'),
    'TPL-02: archive-projects.php normalizes Persian phone digits via es_clean_phone()'
);

// ---------------------------------------------------------------------------
// TPL-03: site-footer.php strips parenthetical notes before es_clean_phone()
// ---------------------------------------------------------------------------
$siteFooterSrc = (string) file_get_contents($themeDir . '/template-parts/footer/site-footer.php');
$strippedFooterPhone = (string) preg_replace('/\([^)]*\)/u', '', '۰۳۱ - ۹۱۰۹۱۰۱۱ (۱۰ خط ویژه)');
sb_assert(
    str_contains($siteFooterSrc, "preg_replace('/\\([^)]*\\)/u', '', \$phoneFactory)")
        && (!function_exists('es_clean_phone') || es_clean_phone($strippedFooterPhone) === '03191091011'),
    'TPL-03: site-footer.php strips parenthetical text before tel: cleaning (03191091011)'
);

// ---------------------------------------------------------------------------
// SEO-04: SchemaManager::outputJsonLdSchemas() skips noindex requests
// ---------------------------------------------------------------------------
$schemaSource = (string) file_get_contents($themeDir . '/inc/SEO/SchemaManager.php');
sb_assert(
    str_contains($schemaSource, 'MetaManager::isNoindexRequest()'),
    'SEO-04: SchemaManager::outputJsonLdSchemas() guards with MetaManager::isNoindexRequest()'
);

// ---------------------------------------------------------------------------
// SEO-05: Reviews query filters parent=0 & type=review and counts beyond 10
// ---------------------------------------------------------------------------
$schemaSource = (string) file_get_contents($themeDir . '/inc/SEO/SchemaManager.php');
sb_assert(
    str_contains($schemaSource, "'parent'  => 0")
        && str_contains($schemaSource, "'type'    => 'review'")
        && str_contains($schemaSource, '$textReviewCount++')
        && str_contains($schemaSource, "['reviewCount'] = \$textReviewCount"),
    'SEO-05: SchemaManager filters parent=0, type=review, and counts text reviews independently of 10-node cap'
);

// ---------------------------------------------------------------------------
// SEO-06: MetaManager & SchemaManager resolve relative URLs and numeric logo_image IDs
// ---------------------------------------------------------------------------
$metaSrc = (string) file_get_contents($themeDir . '/inc/SEO/MetaManager.php');
sb_assert(
    str_contains($metaSrc, 'es_resolve_url($imgUrl)')
        && str_contains($schemaSource, 'es_resolve_url($logo)')
        && str_contains($schemaSource, "es_option('logo_image', '')")
        && str_contains($schemaSource, 'is_numeric($optLogo)'),
    'SEO-06: MetaManager and SchemaManager use es_resolve_url() and resolve numeric logo_image IDs'
);

// ---------------------------------------------------------------------------
// TPL-04: Templates pass false to get_search_query(false) before esc_html/esc_attr
// ---------------------------------------------------------------------------
$searchPhpSrc = (string) file_get_contents($themeDir . '/search.php');
$homePhpSrc   = (string) file_get_contents($themeDir . '/home.php');
$archivePrjSrc = (string) file_get_contents($themeDir . '/archive-projects.php');
sb_assert(
    !str_contains($searchPhpSrc, 'get_search_query()')
        && !str_contains($homePhpSrc, 'get_search_query()')
        && !str_contains($archivePrjSrc, 'get_search_query()')
        && str_contains($searchPhpSrc, 'get_search_query(false)')
        && str_contains($homePhpSrc, 'get_search_query(false)')
        && str_contains($archivePrjSrc, 'get_search_query(false)'),
    'TPL-04: search.php, home.php, and archive-projects.php use get_search_query(false) to avoid double escaping'
);

// ---------------------------------------------------------------------------
// TPL-05: archive-projects.php gates mobile filter bar, FAB, and drawer on $filtersEnabled
// ---------------------------------------------------------------------------
$archivePrjSrc = (string) file_get_contents($themeDir . '/archive-projects.php');
sb_assert(
    substr_count($archivePrjSrc, 'if ($filtersEnabled)') >= 3,
    'TPL-05: archive-projects.php guards desktop sidebar, mobile trigger bar, and mobile FAB/drawer with $filtersEnabled'
);

// ---------------------------------------------------------------------------
// TPL-06: home.php checks blog_archive_cats_enabled in hero category pills too
// ---------------------------------------------------------------------------
$homePhpSrc = (string) file_get_contents($themeDir . '/home.php');
sb_assert(
    substr_count($homePhpSrc, "es_is_on('blog_archive_cats_enabled', true)") >= 2,
    'TPL-06: home.php guards both hero and non-hero category pills with blog_archive_cats_enabled'
);

// ---------------------------------------------------------------------------
// TPL-07 (PHP side): home.php adds tabindex="-1" to inactive hero slider links
// ---------------------------------------------------------------------------
$homePhpSrc = (string) file_get_contents($themeDir . '/home.php');
sb_assert(
    str_contains($homePhpSrc, 'tabindex="-1"') && str_contains($homePhpSrc, 'data-hero-slide='),
    'TPL-07: home.php sets tabindex="-1" on inactive hero slider links'
);

// ---------------------------------------------------------------------------
// TPL-08: card-post.php & card-project.php pass post ID and derive project ISO datetime
// ---------------------------------------------------------------------------
$cardPostSrc = (string) file_get_contents($themeDir . '/template-parts/cards/card-post.php');
$cardProjSrc = (string) file_get_contents($themeDir . '/template-parts/cards/card-project.php');
sb_assert(
    str_contains($cardPostSrc, "get_the_date('c', \$postId)")
        && !str_contains($cardPostSrc, "get_the_date('c')")
        && !str_contains($cardProjSrc, "get_the_date('c')")
        && str_contains($cardProjSrc, 'datetime="')
        && str_contains($cardProjSrc, '$dateIso'),
    'TPL-08: card-post.php passes $postId to get_the_date() and card-project.php derives $dateIso from finish-pro-time'
);

// ---------------------------------------------------------------------------
// TPL-09: Inner sections use es_resolve_url() for relative assets & tel:/mailto:
// ---------------------------------------------------------------------------
$tpl09Files = [
    $themeDir . '/template-parts/home/section-about-intro.php',
    $themeDir . '/template-parts/about/section-principles.php',
    $themeDir . '/template-parts/about/section-cta.php',
    $themeDir . '/template-parts/faq/section-cta.php',
    $themeDir . '/template-parts/licenses/section-tenders.php',
    $themeDir . '/template-parts/licenses/section-cta.php',
];
$tpl09AllOk = true;
foreach ($tpl09Files as $tpl09File) {
    $src = (string) file_get_contents($tpl09File);
    if (!str_contains($src, 'es_resolve_url(')) {
        $tpl09AllOk = false;
    }
}
sb_assert(
    $tpl09AllOk
        && (!function_exists('es_resolve_url') || (
            es_resolve_url('tel:03191091011') === 'tel:03191091011'
            && es_resolve_url('mailto:info@erfansanat.com') === 'mailto:info@erfansanat.com'
            && str_contains(es_resolve_url('images/light-element.jpg'), 'assets/images/light-element.')
        )),
    'TPL-09: Home/About/FAQ/Licenses sections use es_resolve_url() preserving tel:/mailto: and relative assets'
);

// ---------------------------------------------------------------------------
// SEO-07: archive-projects.php renders fallback <h1> when hero is disabled
// ---------------------------------------------------------------------------
$archivePrjSrc = (string) file_get_contents($themeDir . '/archive-projects.php');
sb_assert(
    str_contains($archivePrjSrc, '$showPrjHero')
        && str_contains($archivePrjSrc, 'if (!$showPrjHero)')
        && str_contains($archivePrjSrc, '<h1 '),
    'SEO-07: archive-projects.php renders a fallback <h1> when arc_prj_hero_enabled is disabled'
);

// ---------------------------------------------------------------------------
// TPL-10: single-projects.php gates related query and uses published post_count
// ---------------------------------------------------------------------------
$singlePrjSrc = (string) file_get_contents($themeDir . '/single-projects.php');
$relGuardPos  = strpos($singlePrjSrc, "es_is_on('spr_related_enabled', true)");
$relQueryPos  = strpos($singlePrjSrc, '$otherProjsQuery = new \WP_Query(');
sb_assert(
    $relGuardPos !== false && $relQueryPos !== false && $relGuardPos < $relQueryPos
        && str_contains($singlePrjSrc, "'no_found_rows'  => true")
        && str_contains($singlePrjSrc, '$usedProdCount = (int) $usedProdsQuery->post_count;'),
    'TPL-10: single-projects.php checks spr_related_enabled before querying and uses published post_count'
);

// ---------------------------------------------------------------------------
// TPL-11: home.php hides hero on paged pages and checks current-page post count
// ---------------------------------------------------------------------------
$homePhpSrc = (string) file_get_contents($themeDir . '/home.php');
sb_assert(
    str_contains($homePhpSrc, '$showBlogHero && !is_paged()')
        && str_contains($homePhpSrc, '$pagePostsCount > $slideCount')
        && str_contains($homePhpSrc, '!$showBlogHero || is_paged()'),
    'TPL-11: home.php hides hero on is_paged(), keeps H1, and checks current-page post count before skipping slider posts'
);

echo "\nSummary: {$passed} passed, {$failed} failed.\n";
exit($failed > 0 ? 1 : 0);
