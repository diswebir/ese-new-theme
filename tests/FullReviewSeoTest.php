<?php
/**
 * Full technical SEO & schema review (2026-12-29). One block per item with its GOAL.
 *
 *   SEO-R1   Thin-term noindex counts products/projects in child terms (hub categories stay indexable).
 *   SEO-R2   No JobPosting markup on the recruitment listing page.
 *   SEO-R3   No Product node when it has no offer and no review/aggregateRating (never a fake offer).
 *   SEO-R4   A hand-written/imported title keeps the "صفحه N" suffix on paginated archives.
 *   SEO-R5   robots.txt no longer Disallows parameter URLs that already carry noindex,follow.
 *   SEO-R6   Per-object noindex/canonical (theme field + legacy Rank Math/Yoast) are honoured.
 *   SEO-R7   review / aggregateRating only when the reviews tab (and ratings) are shown.
 *   SEO-R8   FAQ schema decodes JSON/serialized FAQ meta the same way the templates do.
 *   SEO-R9   Product.category is the primary/deepest category (same as the breadcrumb).
 *   SEO-R10  A WebPage/ItemPage node links Product/Article/Breadcrumb/FAQ together.
 *   SEO-R11  No invented SKU; priceValidUntil only from a real sale end date.
 *   SEO-R12  Paginated archives get a distinct meta description.
 *   SEO-R13  Contact links use es_get_page_url('contact').
 *   SEO-R14  Persian hreflang equals the canonical (hrefmeta_fa no longer overrides it).
 *   SEO-R15  Article author is the real WP author (no About-page url) or the Organization.
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

putenv('ES_TESTS_FORCE_OFFLINE=1');

$GLOBALS['__rv'] = [
    'is_product' => false, 'tax' => '', 'qid' => 0, 'the_id' => 0, 'paged_flag' => false,
    'terms' => [], 'term_by_id' => [], 'children' => [], 'ancestors' => [],
    'comments' => [], 'comment_meta' => [], 'opts' => [], 'posts' => [], 'authors' => [],
];
function rv_reset(): void {
    $GLOBALS['__rv'] = array_merge($GLOBALS['__rv'], [
        'is_product' => false, 'tax' => '', 'qid' => 0, 'the_id' => 0, 'paged_flag' => false,
        'terms' => [], 'term_by_id' => [], 'children' => [], 'ancestors' => [],
        'comments' => [], 'comment_meta' => [], 'opts' => [], 'posts' => [],
    ]);
    $GLOBALS['__es_post_meta'] = [];
    $GLOBALS['__es_term_meta'] = [];
    $q = new WP_Query();
    $GLOBALS['wp_query'] = $q;
    $_SERVER['REQUEST_URI'] = '/rv-' . mt_rand() . '/';
}
function is_product(): bool { return (bool) $GLOBALS['__rv']['is_product']; }
function is_tax($tax = '', $term = ''): bool {
    $cur = (string) $GLOBALS['__rv']['tax'];
    if ($cur === '') { return false; }
    return $tax === '' || $tax === [] || in_array($cur, (array) $tax, true);
}
function is_paged(): bool { return (bool) $GLOBALS['__rv']['paged_flag']; }
function get_queried_object_id(): int { return (int) $GLOBALS['__rv']['qid']; }
function get_queried_object() { return $GLOBALS['__rv']['term_by_id'][(int) $GLOBALS['__rv']['qid']] ?? null; }
function get_the_ID(): int { return (int) $GLOBALS['__rv']['the_id']; }
function get_post($post = null) {
    $id = is_object($post) ? (int) $post->ID : (int) ($post ?: $GLOBALS['__rv']['the_id']);
    return $GLOBALS['__rv']['posts'][$id] ?? null;
}
function get_permalink($post = 0): string {
    $id = is_object($post) ? (int) $post->ID : (int) ($post ?: $GLOBALS['__rv']['the_id']);
    return 'http://ese-new-theme.test/p/' . $id . '/';
}
function get_the_terms($post, string $taxonomy) { return $GLOBALS['__rv']['terms'][$taxonomy] ?? false; }
function get_term($term, string $taxonomy = '') { return $GLOBALS['__rv']['term_by_id'][(int) (is_object($term) ? $term->term_id : $term)] ?? null; }
function get_term_children(int $termId, string $taxonomy) { return $GLOBALS['__rv']['children'][$termId] ?? []; }
function get_ancestors(int $id, string $type = '', string $rt = ''): array { return $GLOBALS['__rv']['ancestors'][$id] ?? []; }
function get_term_link($term, string $taxonomy = '') {
    $id = is_object($term) ? (int) $term->term_id : (int) $term;
    return 'http://ese-new-theme.test/t/' . $id . '/';
}
function get_comments($args = []): array { return $GLOBALS['__rv']['comments']; }
function get_comment_meta(int $id, string $key = '', bool $single = false) { return $GLOBALS['__rv']['comment_meta'][$id][$key] ?? ''; }
function get_comment_date(string $f = '', $c = null): string { return '2026-12-01T10:00:00+03:30'; }
function get_the_author_meta(string $field = '', $userId = false): string { return (string) ($GLOBALS['__rv']['authors'][(int) $userId] ?? ''); }
function get_post_thumbnail_id($post = null): int { return 0; }
function get_the_category($id = false): array { return []; }
function get_comments_number($post = 0): int { return 0; }
function has_excerpt($post = 0): bool { return false; }
function term_description($term = 0): string { return ''; }
function single_term_title(string $p = '', bool $d = true): string { return 'دسته'; }
function is_serialized($data): bool { return is_string($data) && @unserialize($data, ['allowed_classes' => false]) !== false; }
function wc_get_product($id = 0) { return null; }
function get_woocommerce_currency(): string { return 'IRT'; }
function es_is_on(string $key, bool $default = false): bool {
    return array_key_exists($key, $GLOBALS['__rv']['opts']) ? (bool) $GLOBALS['__rv']['opts'][$key] : $default;
}

// Same as the bootstrap stubs, but accepting extra WP fields (post_author, query_vars).
#[\AllowDynamicProperties]
class WP_Post {
    public int $ID = 0;
    public string $post_title = '';
    public string $post_name = '';
    public string $post_content = '';
    public string $post_type = 'post';
    public string $post_status = 'publish';
    public int $post_author = 0;
    public function __construct(array|object $props = []) {
        foreach ((is_object($props) ? get_object_vars($props) : $props) as $k => $v) { $this->$k = $v; }
    }
}
#[\AllowDynamicProperties]
class WP_Query {
    public array $posts = [];
    public array $query_vars = [];
    public int $found_posts = 0;
    public int $max_num_pages = 1;
    public bool $is_404 = false;
    public bool $is_home = false;
    public bool $is_front_page = false;
    public bool $is_singular = false;
    public function __construct($args = []) {}
    public function have_posts(): bool { return false; }
    public function the_post(): void {}
    public function reset_postdata(): void {}
}

require_once __DIR__ . '/bootstrap.php';

if (!class_exists('WC_Product')) {
    class WC_Product {
        /** @param array<string, mixed> $p */
        public function __construct(public array $p = []) {}
        public function get_id(): int { return (int) ($this->p['id'] ?? 77); }
        public function get_name(): string { return 'ریسه بلوطی'; }
        public function get_short_description(): string { return 'توضیح کوتاه'; }
        public function get_description(): string { return ''; }
        public function get_image_id(): int { return 0; }
        public function get_gallery_image_ids(): array { return []; }
        public function get_sku(): string { return (string) ($this->p['sku'] ?? ''); }
        public function is_type(string $t): bool { return false; }
        public function get_price(): string { return (string) ($this->p['price'] ?? ''); }
        public function is_purchasable(): bool { return ($this->p['price'] ?? '') !== ''; }
        public function is_in_stock(): bool { return true; }
        public function get_rating_count(): int { return (int) ($this->p['rating_count'] ?? 0); }
        public function get_average_rating(): float { return (float) ($this->p['avg'] ?? 0); }
        public function get_date_on_sale_to() { return $this->p['sale_to'] ?? null; }
    }
}

use ErfanSanat\Theme\SEO\MetaManager;
use ErfanSanat\Theme\SEO\SchemaManager;
use ErfanSanat\Theme\SEO\SeoOverrides;

$root   = dirname(__DIR__);
$passed = 0;
$failed = 0;
function rv_check(bool $ok, string $label, string $detail = ''): void {
    global $passed, $failed;
    $ok ? $passed++ : $failed++;
    echo ($ok ? ' [PASS] ' : ' [FAIL] ') . $label . (!$ok && $detail !== '' ? " — {$detail}" : '') . "\n";
}
function rv_goal(string $id, string $goal): void { echo "\n{$id}\n GOAL: {$goal}\n"; }
function rv_src(string $rel): string { return (string) file_get_contents(dirname(__DIR__) . '/' . $rel); }
function rv_term(int $id, string $name, string $tax, int $count = 0, string $desc = ''): WP_Term {
    return new WP_Term(['term_id' => $id, 'name' => $name, 'slug' => 't' . $id, 'taxonomy' => $tax, 'count' => $count, 'description' => $desc]);
}
function rv_product_page(int $id = 77): void {
    $GLOBALS['__rv']['is_product'] = true;
    $GLOBALS['__rv']['the_id'] = $id;
    $GLOBALS['__rv']['qid'] = $id;
    $GLOBALS['__rv']['posts'][$id] = new WP_Post(['ID' => $id, 'post_type' => 'product', 'post_title' => 'ریسه بلوطی', 'post_name' => 'p' . $id]);
    $GLOBALS['wp_query']->is_singular = true;
}
function rv_review(int $id, int $rating, string $body = 'عالی بود'): object {
    $GLOBALS['__rv']['comment_meta'][$id]['rating'] = $rating;
    return (object) ['comment_ID' => $id, 'comment_content' => $body, 'comment_author' => 'علی'];
}
function rv_safe(callable $fn) {
    try { return $fn(); } catch (\Throwable $e) { return 'ERR: ' . $e->getMessage(); }
}

echo "=== Full SEO review fixes (2026-12-29) ===\n";

// -----------------------------------------------------------------------------
rv_goal('SEO-R1', 'A parent product_cat / project_type with no own products but products in child terms is indexable; a truly empty term stays thin.');
rv_reset();
$parent = rv_term(20, 'ریسه', 'product_cat', 0);
$GLOBALS['__es_term_meta'][20]['product_count_product_cat'] = '5';
rv_check(MetaManager::hasIndexableTermContent($parent) === true, 'product_cat uses product_count_product_cat (includes children)');
rv_reset();
$GLOBALS['__rv']['term_by_id'][21] = rv_term(21, 'ریسه بلوطی', 'product_cat', 3);
$GLOBALS['__rv']['children'][20] = [21];
rv_check(MetaManager::hasIndexableTermContent($parent) === true, 'product_cat with products only in a child term is indexable');
rv_reset();
rv_check(MetaManager::hasIndexableTermContent($parent) === false, 'empty product_cat with no children stays thin');
rv_reset();
$ptParent = rv_term(40, 'نورپردازی', 'project_type', 0);
$GLOBALS['__rv']['term_by_id'][41] = rv_term(41, 'نما', 'project_type', 2);
$GLOBALS['__rv']['children'][40] = [41];
rv_check(MetaManager::hasIndexableTermContent($ptParent) === true, 'project_type with projects only in a child term is indexable');

// -----------------------------------------------------------------------------
rv_goal('SEO-R2', 'The recruitment listing page outputs no JobPosting (no rolling validThrough).');
rv_check(!method_exists(SchemaManager::class, 'getJobPostingSchemas'), 'getJobPostingSchemas removed');
rv_check(!str_contains(rv_src('inc/SEO/SchemaManager.php'), "'JobPosting'"), 'no JobPosting node in SchemaManager');

// -----------------------------------------------------------------------------
rv_goal('SEO-R3', 'Inquiry-only product with no offer and no reviews → no Product node; priced product keeps it.');
rv_reset(); rv_product_page();
$sm = new SchemaManager();
$res = rv_safe(fn() => $sm->getProductSchema(new WC_Product(['price' => ''])));
rv_check($res === null, 'no Product node without offer/review/rating', is_array($res) ? 'got Product' : (string) $res);
$res = rv_safe(fn() => $sm->getProductSchema(new WC_Product(['price' => '1000'])));
rv_check(is_array($res) && isset($res['offers']), 'priced product keeps Product + offers');
$GLOBALS['__rv']['comments'] = [rv_review(501, 5)];
$res = rv_safe(fn() => $sm->getProductSchema(new WC_Product(['price' => '', 'rating_count' => 1, 'avg' => 5])));
rv_check(is_array($res) && !isset($res['offers']) && isset($res['aggregateRating']), 'inquiry product with a real rating keeps Product (no fake offer)');

// -----------------------------------------------------------------------------
rv_goal('SEO-R4', 'A manual/imported title on page N ends with "صفحه N" exactly once.');
rv_reset();
$GLOBALS['__rv']['tax'] = 'product_cat';
$GLOBALS['__rv']['qid'] = 30;
$GLOBALS['__rv']['term_by_id'][30] = rv_term(30, 'ریسه', 'product_cat', 4);
$GLOBALS['__es_term_meta'][30]['rank_math_title'] = 'خرید ریسه';
$GLOBALS['wp_query']->query_vars['paged'] = 3;
$t = (new SeoOverrides())->filterDocumentTitle('');
rv_check(str_starts_with($t, 'خرید ریسه') && str_contains($t, 'صفحه ' . es_fa_num('3')), 'page suffix kept', $t);
$GLOBALS['__es_term_meta'][30]['rank_math_title'] = 'خرید ریسه %sep% %page%';
$t = (new SeoOverrides())->filterDocumentTitle('');
rv_check(substr_count($t, 'صفحه') === 1, '%page% template not doubled', $t);
$GLOBALS['wp_query']->query_vars['paged'] = 1;
$GLOBALS['__es_term_meta'][30]['rank_math_title'] = 'خرید ریسه';
rv_check((new SeoOverrides())->filterDocumentTitle('') === 'خرید ریسه', 'page 1 unchanged');

// -----------------------------------------------------------------------------
rv_goal('SEO-R5', 'robots.txt does not Disallow filter/sort/search parameters (noindex,follow is the single mechanism).');
$sample = "User-agent: *\nDisallow: /wp-admin/\nAllow: /wp-admin/admin-ajax.php\n\nSitemap: http://ese-new-theme.test/wp-sitemap.xml\n";
$mm = new MetaManager();
$robots = method_exists($mm, 'filterRobotsTxt') ? $mm->filterRobotsTxt($sample, true) : (string) apply_filters('robots_txt', $sample, true);
rv_check(!str_contains($robots, '?orderby=') && !str_contains($robots, '?s=') && !str_contains($robots, 'filter_'), 'no parameter Disallow rules', $robots);
rv_check(str_contains($robots, 'Disallow: /wp-admin/') && str_contains($robots, 'Sitemap:'), 'core rules untouched');

// -----------------------------------------------------------------------------
rv_goal('SEO-R6', 'Per-object noindex and canonical from the theme metabox or legacy Rank Math / Yoast meta are output.');
$single = static function (int $id): void { rv_reset(); $GLOBALS['__rv']['the_id'] = $id; $GLOBALS['__rv']['qid'] = $id; $GLOBALS['wp_query']->is_singular = true; };
$single(81); $GLOBALS['__es_post_meta'][81]['rank_math_robots'] = ['noindex', 'nofollow'];
rv_check(MetaManager::isNoindexRequest() === true, 'rank_math_robots noindex');
$single(82); $GLOBALS['__es_post_meta'][82]['_yoast_wpseo_meta-robots-noindex'] = '1';
rv_check(MetaManager::isNoindexRequest() === true, 'Yoast noindex=1');
$single(83); $GLOBALS['__es_post_meta'][83]['_yoast_wpseo_meta-robots-noindex'] = '2';
rv_check(MetaManager::isNoindexRequest() === false, 'Yoast 2 (= index) stays indexable');
$single(84); $GLOBALS['__es_post_meta'][84]['_es_seo_noindex'] = '1';
rv_check(MetaManager::isNoindexRequest() === true, 'theme noindex field');
$single(85); $GLOBALS['__es_post_meta'][85]['rank_math_canonical_url'] = 'https://erfansanat.com/main/';
rv_check(method_exists($mm, 'filterCanonicalUrl') && $mm->filterCanonicalUrl('http://ese-new-theme.test/p/85/') === 'https://erfansanat.com/main/', 'Rank Math canonical on singular');
$single(86); $GLOBALS['__es_post_meta'][86]['_yoast_wpseo_canonical'] = 'https://erfansanat.com/y/';
rv_check(method_exists($mm, 'filterCanonicalUrl') && $mm->filterCanonicalUrl('http://x/') === 'https://erfansanat.com/y/', 'Yoast canonical on singular');
$single(87);
rv_check(method_exists($mm, 'filterCanonicalUrl') && $mm->filterCanonicalUrl('http://x/87/') === 'http://x/87/', 'no override → core canonical kept');
rv_reset();
$GLOBALS['__rv']['tax'] = 'product_cat'; $GLOBALS['__rv']['qid'] = 31;
$GLOBALS['__rv']['term_by_id'][31] = rv_term(31, 'ریسه', 'product_cat', 4);
$GLOBALS['__es_term_meta'][31]['rank_math_canonical_url'] = 'https://erfansanat.com/cat/main/';
rv_check($mm->getCanonicalUrl() === 'https://erfansanat.com/cat/main/', 'term canonical override', (string) $mm->getCanonicalUrl());
rv_check(str_contains(rv_src('inc/SEO/MetaManager.php'), "'get_canonical_url'"), 'core get_canonical_url filter hooked');
$single(88);
ob_start();
(new SeoOverrides())->renderMetabox(new WP_Post(['ID' => 88, 'post_type' => 'post']));
$box = (string) ob_get_clean();
rv_check(str_contains($box, 'name="es_seo_noindex"') && str_contains($box, 'name="es_seo_canonical"'), 'metabox has noindex + canonical fields');
$_POST = ['es_seo_overrides_nonce' => wp_create_nonce('es_seo_overrides_save'), 'es_seo_noindex' => '1', 'es_seo_canonical' => 'https://erfansanat.com/c/'];
(new SeoOverrides())->saveMetabox(88, new WP_Post(['ID' => 88, 'post_type' => 'post']));
rv_check(($GLOBALS['__es_post_meta'][88]['_es_seo_noindex'] ?? '') === '1' && ($GLOBALS['__es_post_meta'][88]['_es_seo_canonical'] ?? '') === 'https://erfansanat.com/c/', 'metabox saves both fields');
$_POST = ['es_seo_overrides_nonce' => wp_create_nonce('es_seo_overrides_save')];
(new SeoOverrides())->saveMetabox(88, new WP_Post(['ID' => 88, 'post_type' => 'post']));
rv_check(!isset($GLOBALS['__es_post_meta'][88]['_es_seo_noindex']) && !isset($GLOBALS['__es_post_meta'][88]['_es_seo_canonical']), 'clearing the fields deletes the meta');
$_POST = [];
$single(89); $GLOBALS['__es_post_meta'][89]['_es_seo_noindex'] = '1';
$off = static fn(): bool => false;
add_filter('erfansanat_enable_meta', $off, 99);
rv_check(MetaManager::isNoindexRequest() === false, 'ignored when theme SEO is off (external plugin)');
remove_filter('erfansanat_enable_meta', $off, 99);

// -----------------------------------------------------------------------------
rv_goal('SEO-R7', 'review[] / aggregateRating only when the reviews tab is shown; aggregateRating also needs ratings enabled.');
rv_reset(); rv_product_page();
$GLOBALS['__rv']['comments'] = [rv_review(601, 4)];
$priced = new WC_Product(['price' => '1000', 'rating_count' => 1, 'avg' => 4]);
$GLOBALS['__rv']['opts']['spd_reviews_tab_enabled'] = false;
$res = rv_safe(fn() => $sm->getProductSchema($priced));
rv_check(is_array($res) && !isset($res['review']) && !isset($res['aggregateRating']), 'tab off → no review / aggregateRating');
$GLOBALS['__rv']['opts']['spd_reviews_tab_enabled'] = true;
$GLOBALS['__es_options']['woocommerce_enable_review_rating'] = 'no';
$res = rv_safe(fn() => $sm->getProductSchema($priced));
rv_check(is_array($res) && isset($res['review']) && !isset($res['aggregateRating']), 'ratings off → review kept, no aggregateRating');
unset($GLOBALS['__es_options']['woocommerce_enable_review_rating']);
$res = rv_safe(fn() => $sm->getProductSchema($priced));
rv_check(is_array($res) && isset($res['review'], $res['aggregateRating']), 'both on → both output');

// -----------------------------------------------------------------------------
rv_goal('SEO-R8', 'FAQ stored as JSON or serialized strings with title/desc keys still produces FAQPage.');
rv_reset(); rv_product_page();
$GLOBALS['__es_post_meta'][77]['faq'] = json_encode([['title' => 'سؤال یک', 'desc' => 'پاسخ یک']], JSON_UNESCAPED_UNICODE);
$faq = rv_safe(fn() => $sm->getFaqSchema());
rv_check(is_array($faq) && count($faq['mainEntity'] ?? []) === 1, 'product FAQ JSON string with title/desc');
rv_reset();
$GLOBALS['__rv']['tax'] = 'product_cat'; $GLOBALS['__rv']['qid'] = 32;
$GLOBALS['__es_term_meta'][32]['faq'] = serialize([['question' => 'س', 'answer' => 'ج']]);
$faq = rv_safe(fn() => $sm->getFaqSchema());
rv_check(is_array($faq) && count($faq['mainEntity'] ?? []) === 1, 'category FAQ serialized string');
// #29.3: the FAQ page's legacy `faq` post-meta fallback decodes JSON like product/category.
rv_reset();
$GLOBALS['__rv']['opts']['faq_page_accordions_enabled'] = true;
// No usable option rows (one blank row, so the option defaults are not used) → the meta fallback is reached.
$__savedThemeOpts = $GLOBALS['__es_options']['ese_theme_options'] ?? null;
$GLOBALS['__es_options']['ese_theme_options'] = ['faq_page_items' => [['question' => '', 'answer' => '']]];
es_option('__CLEAR_CACHE__');
$faqPagePost = new WP_Post(['ID' => 55, 'post_type' => 'page', 'post_name' => 'faq']);
$GLOBALS['__rv']['posts'][55] = $faqPagePost;
$GLOBALS['__es_post_meta'][55]['faq'] = json_encode([['question' => 'سؤال قدیمی صفحه', 'answer' => 'پاسخ قدیمی صفحه']], JSON_UNESCAPED_UNICODE);
$faq = rv_safe(fn() => $sm->getFaqSchema($faqPagePost));
$names = is_array($faq) ? array_column((array) ($faq['mainEntity'] ?? []), 'name') : [];
rv_check(($faq['@type'] ?? '') === 'FAQPage' && in_array('سؤال قدیمی صفحه', $names, true), '#29.3 FAQ page legacy JSON faq meta → FAQPage node', json_encode($faq, JSON_UNESCAPED_UNICODE));
if ($__savedThemeOpts === null) { unset($GLOBALS['__es_options']['ese_theme_options']); } else { $GLOBALS['__es_options']['ese_theme_options'] = $__savedThemeOpts; }
es_option('__CLEAR_CACHE__');

// -----------------------------------------------------------------------------
rv_goal('SEO-R9', 'Product.category is the primary (deepest) category, same as the breadcrumb.');
rv_reset(); rv_product_page();
$other = rv_term(12, 'پرفروش‌ها', 'product_cat', 1);
$child = rv_term(11, 'ریسه بلوطی', 'product_cat', 1);
$GLOBALS['__rv']['terms']['product_cat'] = [$other, $child];
$GLOBALS['__rv']['ancestors'][11] = [10];
$res = rv_safe(fn() => $sm->getProductSchema(new WC_Product(['price' => '1000'])));
rv_check(is_array($res) && ($res['category'] ?? '') === 'ریسه بلوطی', 'deepest category used', is_array($res) ? (string) ($res['category'] ?? '') : (string) $res);

// -----------------------------------------------------------------------------
rv_goal('SEO-R10', 'An ItemPage/WebPage node with @id links Product/Article (mainEntity), BreadcrumbList and #website.');
rv_reset(); rv_product_page();
$url = get_permalink(77);
$res = rv_safe(fn() => $sm->getProductSchema(new WC_Product(['price' => '1000'])));
rv_check(is_array($res) && ($res['mainEntityOfPage']['@id'] ?? '') === $url . '#webpage', 'Product.mainEntityOfPage → #webpage');
$wp = method_exists($sm, 'getWebPageSchema') ? $sm->getWebPageSchema('ItemPage', $url, 'ریسه', $url . '#product', $url . '#breadcrumb') : null;
rv_check(is_array($wp) && $wp['@type'] === 'ItemPage' && $wp['@id'] === $url . '#webpage'
    && ($wp['isPartOf']['@id'] ?? '') === home_url('/#website')
    && ($wp['breadcrumb']['@id'] ?? '') === $url . '#breadcrumb'
    && ($wp['mainEntity']['@id'] ?? '') === $url . '#product', 'ItemPage node shape');
$GLOBALS['__rv']['posts'][90] = new WP_Post(['ID' => 90, 'post_type' => 'post', 'post_author' => 0, 'post_content' => 'متن']);
$art = rv_safe(fn() => $sm->getArticleSchema($GLOBALS['__rv']['posts'][90]));
rv_check(is_array($art) && ($art['mainEntityOfPage']['@id'] ?? '') === get_permalink(90) . '#webpage', 'Article.mainEntityOfPage → #webpage');
$srcOut = rv_src('inc/SEO/SchemaManager.php');
rv_check(str_contains($srcOut, '$this->getWebPageSchema('), 'outputJsonLdSchemas adds the WebPage node');
$GLOBALS['__es_post_meta'][77]['faq'] = [['question' => 'س', 'answer' => 'ج']];
$faq = rv_safe(fn() => $sm->getFaqSchema());
rv_check(is_array($faq) && ($faq['isPartOf']['@id'] ?? '') === $url . '#webpage', 'FAQPage isPartOf #webpage on product');

// -----------------------------------------------------------------------------
rv_goal('SEO-R11', 'No made-up SKU; priceValidUntil only from the real sale end date.');
rv_reset(); rv_product_page();
$res = rv_safe(fn() => $sm->getProductSchema(new WC_Product(['price' => '1000'])));
rv_check(is_array($res) && !array_key_exists('sku', $res), 'empty SKU omitted');
rv_check(is_array($res) && !isset($res['offers']['priceValidUntil']), 'no sale end → no priceValidUntil');
$saleTo = new class { public function date(string $f): string { return '2027-02-01'; } };
$res = rv_safe(fn() => $sm->getProductSchema(new WC_Product(['price' => '1000', 'sku' => 'R-1', 'sale_to' => $saleTo])));
rv_check(is_array($res) && ($res['sku'] ?? '') === 'R-1' && ($res['offers']['priceValidUntil'] ?? '') === '2027-02-01', 'real SKU and sale end date used');

// -----------------------------------------------------------------------------
rv_goal('SEO-R12', 'Paginated archive pages get a description distinct from page 1 (" — صفحه N").');
rv_reset();
$GLOBALS['wp_query']->is_home = true;
$d1 = $mm->getMetaDescription();
$GLOBALS['wp_query']->query_vars['paged'] = 2;
$d2 = $mm->getMetaDescription();
rv_check($d1 !== $d2 && str_ends_with($d2, ' — صفحه ' . es_fa_num('2')), 'page 2 description suffix', $d2);
rv_check(!str_contains($d1, 'صفحه ' . es_fa_num('2')), 'page 1 unchanged');
rv_reset();
$GLOBALS['__rv']['tax'] = 'product_cat'; $GLOBALS['__rv']['qid'] = 33;
$GLOBALS['__es_term_meta'][33]['rank_math_description'] = 'توضیح دستی دسته';
$GLOBALS['wp_query']->query_vars['paged'] = 4;
$d4 = $mm->getMetaDescription();
rv_check($d4 === 'توضیح دستی دسته — صفحه ' . es_fa_num('4'), 'hand-written description also gets the suffix', $d4);

// -----------------------------------------------------------------------------
rv_goal('SEO-R13', 'Contact links resolve through es_get_page_url("contact").');
foreach (['woocommerce/archive-product.php', 'woocommerce/single-product.php'] as $f) {
    $s = rv_src($f);
    rv_check(!str_contains($s, "home_url('/contact/')") && str_contains($s, "es_get_page_url('contact')"), $f);
}

// -----------------------------------------------------------------------------
rv_goal('SEO-R14', 'hreflang fa/x-default is the canonical URL, never a stale hrefmeta_fa.');
$hdr = rv_src('header.php');
rv_check(!str_contains($hdr, "'hrefmeta_fa'"), 'hrefmeta_fa no longer read');
rv_check(str_contains($hdr, 'SeoOverrides::currentCanonical()'), 'canonical override reused for the fa entry');
// #29.1: the dead field is gone from the project metabox (stored meta is left untouched: no delete call).
$pmb = rv_src('inc/Admin/ProjectMetaboxes.php');
rv_check(!str_contains($pmb, 'hrefmeta_fa'), '#29.1 ProjectMetaboxes no longer shows/saves hrefmeta_fa');
rv_check(str_contains($pmb, "'hrefmeta_en'") && str_contains($pmb, "'hrefmeta_ar'"), '#29.1 en/ar hreflang fields kept');

// -----------------------------------------------------------------------------
rv_goal('SEO-R15', 'Article author = real WP author (Person, no About-page url) or the Organization when none.');
rv_reset();
$GLOBALS['__rv']['authors'][5] = 'مریم احمدی';
$post = new WP_Post(['ID' => 91, 'post_type' => 'post', 'post_author' => 5, 'post_content' => 'متن']);
$art = rv_safe(fn() => $sm->getArticleSchema($post));
rv_check(is_array($art) && ($art['author']['@type'] ?? '') === 'Person' && ($art['author']['name'] ?? '') === 'مریم احمدی' && !isset($art['author']['url']), 'real author, no About url');
$post = new WP_Post(['ID' => 92, 'post_type' => 'post', 'post_author' => 0, 'post_content' => 'متن']);
$art = rv_safe(fn() => $sm->getArticleSchema($post));
rv_check(is_array($art) && ($art['author'] ?? null) === ['@id' => home_url('/#organization')], 'no author → Organization');

echo "\nResult: {$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
