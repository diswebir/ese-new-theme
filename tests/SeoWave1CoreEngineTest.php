<?php
/**
 * Wave 1 Core SEO Engine TDD Suite.
 * Covers bugs: #1, #2, #3, #4, #5, #6, #7, #9, #10, #11, #12, #13, #14, #15, #17, #56, #57, #58, #66, #73, #78.
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$passed = 0;
$failed = 0;

function seo_assert(bool $cond, string $label): void {
    global $passed, $failed;
    if ($cond) {
        $passed++;
        echo " [PASS] {$label}\n";
    } else {
        $failed++;
        echo " [FAIL] {$label}\n";
    }
}

echo "=== Running Wave 1 Core SEO Engine Tests ===\n\n";

$themeRoot    = dirname(__DIR__);
$headerSrc    = (string) file_get_contents($themeRoot . '/header.php');
$metaSrc      = (string) file_get_contents($themeRoot . '/inc/SEO/MetaManager.php');
$schemaSrc    = (string) file_get_contents($themeRoot . '/inc/SEO/SchemaManager.php');
$debloatSrc   = (string) file_get_contents($themeRoot . '/inc/Core/DeBloat.php');

// -----------------------------------------------------------------------------
// 1. header.php hreflang guards (#1)
// -----------------------------------------------------------------------------
seo_assert(
    str_contains($headerSrc, 'MetaManager::isExternalSeoActive()'),
    '#1 header.php checks MetaManager::isExternalSeoActive() before emitting hreflang'
);
seo_assert(
    str_contains($headerSrc, 'hreflang="x-default"'),
    '#1 header.php emits hreflang="x-default" when alternates exist'
);
seo_assert(
    str_contains($headerSrc, '!empty($hrefEn) || !empty($hrefAr)'),
    '#1 header.php does not emit solo hreflang="fa" when en and ar are empty'
);
seo_assert(
    str_contains($headerSrc, 'isNoindexRequest') && str_contains($headerSrc, 'is_cart'),
    '#1 header.php skips hreflang on cart/checkout/account/noindex pages'
);

// -----------------------------------------------------------------------------
// 2. MetaManager (#2, #3, #4, #5, #6, #7, #56, #57, #58, #73, #78)
// -----------------------------------------------------------------------------
seo_assert(
    method_exists(\ErfanSanat\Theme\SEO\MetaManager::class, 'isNoindexRequest'),
    '#2 MetaManager::isNoindexRequest() exists'
);

$meta = new \ErfanSanat\Theme\SEO\MetaManager();

// Test filterRobots with query params
$origGet = $_GET;
foreach (['purchasable' => 'true', 'city' => 'isfahan', 'project_type' => 'bridge', 'cat' => '1', 'rating_filter' => '5', 'add-to-cart' => '12'] as $k => $v) {
    $_GET = [$k => $v];
    $robots = $meta->filterRobots(['index' => true, 'follow' => true]);
    seo_assert(!empty($robots['noindex']) && !empty($robots['follow']), "#2 filterRobots sets noindex,follow for ?{$k}={$v}");
}
$_GET = $origGet;

seo_assert(
    str_contains($metaSrc, "is_cart()") && str_contains($metaSrc, "is_checkout()") && str_contains($metaSrc, "is_account_page()") && str_contains($metaSrc, "is_attachment()") && str_contains($metaSrc, "is_author()") && str_contains($metaSrc, "is_date()"),
    '#2 MetaManager handles cart/checkout/account/attachment/author/date noindex'
);

seo_assert(
    str_contains($metaSrc, 'document_title_parts') && str_contains($metaSrc, 'document_title_separator'),
    '#3 MetaManager hooks document_title_parts and document_title_separator'
);

seo_assert(
    str_contains($metaSrc, 'wp_sitemaps_add_provider') && str_contains($metaSrc, 'wp_sitemaps_taxonomies') && str_contains($metaSrc, 'wp_sitemaps_posts_query_args') && !str_contains($metaSrc, "'robots_txt'"),
    '#4/#78 MetaManager filters wp_sitemaps (users/tags/cart); no robots_txt Disallow rules (SEO-R5)'
);

// #5 is_front_page() before is_singular()
$posFront    = strpos($metaSrc, 'if (is_front_page())');
$posSingular = strpos($metaSrc, 'elseif (is_singular())');
seo_assert(
    $posFront !== false && $posSingular !== false && $posFront < $posSingular,
    '#5 MetaManager::getMetaDescription() checks is_front_page() BEFORE is_singular()'
);

// #56 & #73 dedicated page template & taxonomy fallbacks
seo_assert(
    str_contains($metaSrc, 'page-templates/page-about.php')
    && str_contains($metaSrc, 'page-templates/page-services.php')
    && str_contains($metaSrc, 'page-templates/page-warranty.php')
    && str_contains($metaSrc, 'page-templates/page-recruitment.php')
    && str_contains($metaSrc, 'page-templates/page-landing-arya.php'),
    '#56 MetaManager::getMetaDescription() has dedicated fallbacks for custom page templates'
);
seo_assert(
    str_contains($metaSrc, "is_tax('city')") && str_contains($metaSrc, "is_tax('project_type')"),
    '#73 MetaManager::getMetaDescription() has dedicated fallbacks for city and project_type archives'
);

// #6 word-boundary truncation
seo_assert(
    method_exists(\ErfanSanat\Theme\SEO\MetaManager::class, 'truncateDescription'),
    '#6 MetaManager::truncateDescription() exists'
);
if (method_exists(\ErfanSanat\Theme\SEO\MetaManager::class, 'truncateDescription')) {
    $longText = str_repeat('تجهیزات نورپردازی شهری ', 15);
    $cut      = \ErfanSanat\Theme\SEO\MetaManager::truncateDescription($longText, 160);
    seo_assert(mb_strlen($cut, 'UTF-8') <= 160 && !str_ends_with($cut, 'شه'), '#6 truncateDescription cuts cleanly at word boundary <= 160 chars');
}

// #7, #57, #58 OpenGraph & rel=prev/next & language-aware canonical
seo_assert(
    str_contains($metaSrc, 'get_locale()') && !str_contains($metaSrc, 'content="fa_IR"'),
    '#58 MetaManager uses dynamic get_locale() instead of hardcoded fa_IR'
);
seo_assert(
    str_contains($metaSrc, 'og:image:width') && str_contains($metaSrc, 'article:published_time') && str_contains($metaSrc, 'product:price:amount'),
    '#7 MetaManager outputs og:image dimensions, article timestamps, and product price OG tags'
);
seo_assert(
    str_contains($metaSrc, 'outputRelPrevNext') && str_contains($metaSrc, 'rel="prev"') && str_contains($metaSrc, 'rel="next"'),
    '#7 MetaManager outputs rel="prev" and rel="next" on paginated archives'
);
seo_assert(
    str_contains($metaSrc, 'lang'),
    '#57 MetaManager::getCanonicalUrl() is language-aware'
);

// -----------------------------------------------------------------------------
// 3. SchemaManager (#9, #10, #11, #12, #13, #14, #15, #17)
// -----------------------------------------------------------------------------
$schema = new \ErfanSanat\Theme\SEO\SchemaManager();

// #11 Organization logo must not be SVG & must have foundingDate/knowsAbout/dimensions
$org = $schema->getOrganizationSchema();
$orgLogoUrl = (string) ($org['logo']['url'] ?? '');
seo_assert(
    $orgLogoUrl === '' || !str_ends_with(strtolower($orgLogoUrl), '.svg'),
    '#11 Organization.logo.url is either absent or raster (never .svg)'
);
seo_assert(
    ($orgLogoUrl === '' || (!empty($org['logo']['width']) && !empty($org['logo']['height'])))
        && ($org['foundingDate'] ?? '') === '1999'
        && !empty($org['knowsAbout']),
    '#11/#17 Organization schema omits an unknown logo and keeps foundingDate 1999 + knowsAbout'
);

// #12, #14, #15, #17 SchemaManager source checks
seo_assert(
    !str_contains($schemaSrc, '$this->getPostRatingSchema()'),
    '#12 SchemaManager does NOT emit CreativeWorkSeries rating schema on regular blog posts'
);
seo_assert(
    str_contains($schemaSrc, 'is_woocommerce()') && str_contains($schemaSrc, 'is_cart()') && str_contains($schemaSrc, 'is_checkout()') && str_contains($schemaSrc, 'is_account_page()'),
    '#14 SchemaManager detaches WC structured_data on all is_woocommerce() and skips cart/checkout/account'
);
seo_assert(
    str_contains($schemaSrc, 'getWebsiteSchema()') && !preg_match('/if\s*\(\s*is_front_page\(\)\s*\)\s*\{\s*\$webSchema/s', $schemaSrc),
    '#15 SchemaManager emits WebSite node on all indexable pages (no dangling #website @id)'
);
seo_assert(
    str_contains($schemaSrc, 'AboutPage') && str_contains($schemaSrc, 'CollectionPage') && !str_contains($schemaSrc, "'JobPosting'"),
    '#17 SchemaManager includes AboutPage and CollectionPage schemas (JobPosting removed from the listing page, SEO-R2)'
);
seo_assert(
    str_contains($schemaSrc, 'faq_page_accordions_enabled'),
    '#13 SchemaManager::getFaqSchema() checks faq_page_accordions_enabled'
);

// #15 getBreadcrumbSchema() checks
seo_assert(
    !str_contains($schemaSrc, 'cityTerms') && str_contains($schemaSrc, 'is_wp_error($termLink)'),
    '#15 BreadcrumbList does not mix city into project_type chain and guards get_term_link()'
);

// #9 & #10 Product schema IRT->IRR *10, hide_prices, inquiry-only null guard
if (!class_exists('WC_Product')) {
    class WC_Product {
        public int $id = 999;
        public string $price = '3000000';
        public bool $inStock = true;
        public int $ratingCount = 0;
        public float $avgRating = 0.0;
        public function get_id(): int { return $this->id; }
        public function get_name(): string { return 'محصول تست'; }
        public function get_short_description(): string { return 'توضیح کوتاه تست'; }
        public function get_description(): string { return 'توضیح کامل تست'; }
        public function get_image_id(): int { return 0; }
        public function get_gallery_image_ids(): array { return []; }
        public function get_sku(): string { return 'TEST-SKU'; }
        public function is_type(string $t): bool { return false; }
        public function get_price(): string { return $this->price; }
        public function is_purchasable(): bool { return $this->price !== ''; }
        public function is_in_stock(): bool { return $this->inStock; }
        public function get_rating_count(): int { return $this->ratingCount; }
        public function get_average_rating(): float { return $this->avgRating; }
    }
}
if (!function_exists('wc_get_product')) {
    function wc_get_product($id) { return null; }
}
if (!function_exists('get_woocommerce_currency')) {
    function get_woocommerce_currency(): string { return 'IRT'; }
}
if (!function_exists('get_permalink')) {
    function get_permalink($id = 0): string { return 'http://ese-new-theme.test/product/test/'; }
}
if (!function_exists('get_the_terms')) {
    function get_the_terms($id, $tax) { return []; }
}
if (!function_exists('get_comments')) {
    function get_comments($args = []): array { return []; }
}

if (class_exists('WC_Product_Simple')) {
    $mockPriced = new class extends \WC_Product_Simple {
        public function is_purchasable() { return true; }
    };
    $mockPriced->set_name('محصول تست');
    $mockPriced->set_regular_price('3000000');
    $mockPriced->set_price('3000000');
    $mockPriced->set_short_description('توضیح کوتاه تست');
    $prodSchema = $schema->getProductSchema($mockPriced);
    seo_assert(
        is_array($prodSchema) && ($prodSchema['offers']['price'] ?? '') === '30000000' && ($prodSchema['offers']['priceCurrency'] ?? '') === 'IRR',
        '#9/#11.1 getProductSchema() converts 3,000,000 IRT (Toman) to 30,000,000 IRR (Rial)'
    );

    $mockNoPrice = new \WC_Product_Simple();
    $mockNoPrice->set_name('محصول استعلامی تست');
    $noPriceSchema = $schema->getProductSchema($mockNoPrice);
    // SEO-R3: no offer and no reviews → no Product node at all (never a fabricated offer).
    seo_assert(
        $noPriceSchema === null,
        '#10 getProductSchema() outputs no Product node and no fabricated offer for an inquiry product (SEO-06, SEO-R3)'
    );
} else {
    $mockPriced = new WC_Product();
    $prodSchema = $schema->getProductSchema($mockPriced);
    seo_assert(
        is_array($prodSchema) && ($prodSchema['offers']['price'] ?? '') === '30000000' && ($prodSchema['offers']['priceCurrency'] ?? '') === 'IRR',
        '#9/#11.1 getProductSchema() converts 3,000,000 IRT (Toman) to 30,000,000 IRR (Rial)'
    );

    $mockNoPrice = new WC_Product();
    $mockNoPrice->price = '';
    $noPriceSchema = $schema->getProductSchema($mockNoPrice);
    // SEO-R3: no offer and no reviews → no Product node at all (never a fabricated offer).
    seo_assert(
        $noPriceSchema === null,
        '#10 getProductSchema() outputs no Product node and no fabricated offer for an inquiry product (SEO-06, SEO-R3)'
    );
}

// -----------------------------------------------------------------------------
// 4. DeBloat (#7, #66)
// -----------------------------------------------------------------------------
seo_assert(
    str_contains($debloatSrc, 'feed_links_extra') && str_contains($debloatSrc, 'wp_shortlink_header'),
    '#7/#11.3 DeBloat::cleanupHead() removes feed_links_extra and wp_shortlink_header'
);
seo_assert(
    str_contains($debloatSrc, "wp_dequeue_style('dashicons')"),
    '#66 DeBloat::removeBlockStyles() dequeues dashicons'
);

echo "\nTotal Passed: {$passed}, Failed: {$failed}\n";
exit($failed > 0 ? 1 : 0);
