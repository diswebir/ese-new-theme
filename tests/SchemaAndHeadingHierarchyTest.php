<?php
/**
 * Regression Tests for Schema & Heading Hierarchy Fixes.
 *
 * Covers:
 * 1. Fallback <h1> in archive-product.php & home.php when hero is disabled
 * 2. Product category FAQ heading level (<h2> instead of <h3>) in archive-product.php
 * 3. es_is_valid_gtin() rejecting all-zero strings
 * 4. SchemaManager::getCollectionPageSchema() preserving /page/N/ pagination
 * 5. SchemaManager: no Product node without offer/reviews (SEO-R3) & single-product/single-projects breadcrumb hierarchy parity
 *
 * @package ErfanSanat\Theme
 */

declare(strict_types=1);

putenv('ES_TESTS_FORCE_OFFLINE=1');
require_once __DIR__ . '/bootstrap.php';

use ErfanSanat\Theme\SEO\SchemaManager;

$passed = 0;
$failed = 0;

function sh_assert(bool $condition, string $label, string $detail = ''): void {
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo " [PASS] {$label}\n";
    } else {
        $failed++;
        echo " [FAIL] {$label}" . ($detail !== '' ? " — {$detail}" : '') . "\n";
    }
}

echo "=== Running Schema & Heading Hierarchy Tests ===\n\n";

$themeDir = dirname(__DIR__);

// 1. All-zero GTINs must be rejected
sh_assert(
    es_is_valid_gtin('00000000') === false
    && es_is_valid_gtin('000000000000') === false
    && es_is_valid_gtin('0000000000000') === false
    && es_is_valid_gtin('00000000000000') === false
    && es_is_valid_gtin('۰۰۰۰۰۰۰۰') === false,
    'es_is_valid_gtin() rejects all-zero GTINs (ASCII and Persian digits)'
);
sh_assert(
    es_is_valid_gtin('4006381333931') === true
    && es_is_valid_gtin('036000291452') === true,
    'es_is_valid_gtin() still accepts valid EAN-13 and UPC-A codes'
);

// 2. SchemaManager: no Product node for an offer-less, review-less product (SEO-R3)
if (!class_exists('WC_Product')) {
    class WC_Product {
        public function get_id(): int { return 42; }
        public function get_name(): string { return 'تست'; }
        public function get_short_description(): string { return ''; }
        public function get_description(): string { return ''; }
        public function get_image_id(): int { return 0; }
        public function get_gallery_image_ids(): array { return []; }
        public function get_sku(): string { return ''; }
        public function is_type(string $t): bool { return false; }
        public function get_price(): string { return ''; }
        public function is_purchasable(): bool { return false; }
        public function is_in_stock(): bool { return true; }
        public function get_rating_count(): int { return 0; }
        public function get_average_rating(): float { return 0.0; }
    }
}
if (!function_exists('wc_get_product')) {
    function wc_get_product($id) { return null; }
}
if (!function_exists('get_woocommerce_currency')) {
    function get_woocommerce_currency(): string { return 'IRT'; }
}
if (!function_exists('get_permalink')) {
    function get_permalink($id = 0): string { return 'http://ese-new-theme.test/product/test-42/'; }
}
if (!function_exists('get_the_terms')) {
    function get_the_terms($id, $tax) { return []; }
}
if (!function_exists('get_comments')) {
    function get_comments($args = []): array { return []; }
}

$schemaMgr = new SchemaManager();
$noSkuProduct = new class extends \WC_Product {
    public function get_id(): int { return 42; }
    public function get_sku(): string { return ''; }
};
if (class_exists('WC_Product_Simple')) {
    $noSkuProduct = new \WC_Product_Simple();
    $noSkuProduct->set_name('محصول بدون SKU');
}
$prodSchema = $schemaMgr->getProductSchema($noSkuProduct);
// SEO-R3: a product with no offer and no reviews gets no Product node (so no SKU is published).
sh_assert(
    $prodSchema === null,
    'SchemaManager::getProductSchema() outputs no Product node for an offer-less, review-less product',
    'got: ' . json_encode($prodSchema)
);

// 3. SchemaManager::getCollectionPageSchema() includes /page/N/ when paged > 1
$schemaSrc = (string) file_get_contents($themeDir . '/inc/SEO/SchemaManager.php');
$colMethodStart = strpos($schemaSrc, 'public function getCollectionPageSchema');
$colMethodEnd   = strpos($schemaSrc, 'public function getWebsiteSchema');
$colMethodBody  = ($colMethodStart !== false && $colMethodEnd !== false)
    ? substr($schemaSrc, $colMethodStart, $colMethodEnd - $colMethodStart)
    : '';
sh_assert(
    $colMethodBody !== ''
    && str_contains($colMethodBody, "get_query_var('paged')")
    && str_contains($colMethodBody, "'page/'"),
    'SchemaManager::getCollectionPageSchema() appends /page/N/ on paginated archive pages'
);

// 4. archive-product.php & home.php provide fallback <h1> when hero is disabled, and archive-product.php uses <h2> for category FAQ
$archiveProdSrc = (string) file_get_contents($themeDir . '/woocommerce/archive-product.php');
$homeSrc        = (string) file_get_contents($themeDir . '/home.php');

$archiveSec2Pos = strpos($archiveProdSrc, 'id="archive"');
$archiveSec2    = $archiveSec2Pos !== false ? substr($archiveProdSrc, $archiveSec2Pos, 900) : '';
sh_assert(
    $archiveSec2 !== ''
    && str_contains($archiveSec2, "shop_hero_enabled")
    && str_contains($archiveSec2, '<h1'),
    'archive-product.php renders a fallback <h1> inside #archive when shop_hero_enabled is off'
);

// FE-17: the heading's text now goes through esc_html_e().
$faqTitlePos  = strpos($archiveProdSrc, "<?php esc_html_e('سوالات متداول درباره', 'erfansanat'); ?> <?php echo esc_html(\$pageTitle); ?>");
$faqSnippet   = $faqTitlePos !== false ? substr($archiveProdSrc, max(0, $faqTitlePos - 140), 220) : '';
sh_assert(
    $faqSnippet !== '' && str_contains($faqSnippet, '<h2') && !str_contains($faqSnippet, '<h3'),
    'archive-product.php category FAQ section uses <h2> instead of <h3>'
);

sh_assert(
    str_contains($homeSrc, '!$showBlogHero')
    && str_contains($homeSrc, '$articlesHeadingTag')
    && str_contains($homeSrc, "esc_html_e('آخرین مقالات و اخبار', 'erfansanat')"),
    'home.php renders <h1> for the articles heading when blog_archive_hero_enabled is off'
);

// 5. single-product.php & single-projects.php include parent term ancestors in visible breadcrumbs
$singleProdSrc = (string) file_get_contents($themeDir . '/woocommerce/single-product.php');
$singleProjSrc = (string) file_get_contents($themeDir . '/single-projects.php');
sh_assert(
    str_contains($singleProdSrc, "get_ancestors(\$primaryCat->term_id, 'product_cat'")
    || str_contains($singleProdSrc, "get_ancestors((int) \$primaryCat->term_id, 'product_cat'"),
    'single-product.php includes parent product_cat ancestors in visible breadcrumb'
);
sh_assert(
    str_contains($singleProjSrc, "get_ancestors(\$typeObj->term_id, 'project_type'")
    || str_contains($singleProjSrc, "get_ancestors((int) \$typeObj->term_id, 'project_type'"),
    'single-projects.php includes parent project_type ancestors in visible breadcrumb'
);

echo "\n=== Summary: {$passed} passed, {$failed} failed ===\n";
exit($failed > 0 ? 1 : 0);
