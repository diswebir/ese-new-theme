<?php
/**
 * Reza's audit, wave 1 (2026-12-28): items the first pass (SeoTemplateFixesTest) left open.
 * One block per item, each with the GOAL that must hold once it is fixed.
 *
 *   W1-1  Hand-written meta: Yoast is read too, and an active SEO plugin never silently switches the theme's SEO off.
 *   W1-2  Scheme-less links: any bare domain (with or without www / trailing slash) and TEL:/MAILTO: in any case
 *         resolve correctly, and links already saved broken in the database are repaired.
 *   W1-3  hreflang: real /en/ and /ar/ alternates are kept when translations exist; none are advertised when they don't.
 *   W1-4  The shop buying guide + FAQ appear on /shop/ only, never repeated on every category archive.
 *   W1-5  Cart: inquiry-only carts show no "payable amount" row, and the add button has one meaning.
 *   W1-6  Meta description: product short description beats full content, category text makes no IP68 claim,
 *         empty pages don't all share one description.
 *   W1-7  og:image: every archive (projects, blog, category without image) uses a real listing photo, with size.
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

putenv('ES_TESTS_FORCE_OFFLINE=1');

$GLOBALS['__w1'] = [
    'qid' => 0, 'tax' => '', 'pta' => '', 'cat' => false, 'archive' => false, 'product' => false,
    'posts' => [], 'thumbs' => [], 'attach' => [], 'term_title' => '', 'term_desc' => '', 'wc' => null,
];
function get_queried_object_id(): int { return (int) $GLOBALS['__w1']['qid']; }
function get_the_ID(): int { return (int) $GLOBALS['__w1']['qid']; }
function is_tax($tax = '', $term = ''): bool { $t = $GLOBALS['__w1']['tax']; return $t !== '' && ($tax === '' || in_array($t, (array) $tax, true)); }
function is_post_type_archive($types = ''): bool { $p = $GLOBALS['__w1']['pta']; return $p !== '' && ($types === '' || in_array($p, (array) $types, true)); }
function is_category($cat = ''): bool { return (bool) $GLOBALS['__w1']['cat']; }
function is_archive(): bool { return (bool) $GLOBALS['__w1']['archive']; }
function is_product(): bool { return (bool) $GLOBALS['__w1']['product']; }
function is_paged(): bool { return false; }
function wc_get_product($id = 0) { return $GLOBALS['__w1']['wc']; }
function get_post($post = null) { $id = is_object($post) ? (int) $post->ID : (int) ($post ?: $GLOBALS['__w1']['qid']); return $GLOBALS['__w1']['posts'][$id] ?? null; }
function single_term_title($prefix = '', $display = true) { return $GLOBALS['__w1']['term_title']; }
function term_description($term = 0, $taxonomy = '') { return $GLOBALS['__w1']['term_desc']; }
function has_excerpt($post = 0): bool { return false; }
function has_post_thumbnail($post = null): bool { return isset($GLOBALS['__w1']['thumbs'][(int) ($post ?: $GLOBALS['__w1']['qid'])]); }
function get_post_thumbnail_id($post = null): int { $id = is_object($post) ? (int) $post->ID : (int) ($post ?: $GLOBALS['__w1']['qid']); return (int) ($GLOBALS['__w1']['thumbs'][$id] ?? 0); }
function wp_get_attachment_image_src(int $id, $size = 'thumbnail') { return $GLOBALS['__w1']['attach'][$id] ?? false; }
function is_shop(): bool { return false; }

require_once __DIR__ . '/bootstrap.php';
require_once dirname(__DIR__) . '/inc/Helpers.php';

$root   = dirname(__DIR__);
$passed = 0;
$failed = 0;

function w1_check(bool $ok, string $label, string $detail = ''): void {
    global $passed, $failed;
    $ok ? $passed++ : $failed++;
    echo ($ok ? ' [PASS] ' : ' [FAIL] ') . $label . (!$ok && $detail !== '' ? " — {$detail}" : '') . "\n";
}
function w1_goal(string $id, string $goal): void { echo "\n{$id}\n GOAL: {$goal}\n"; }
function w1_reset(array $state = [], array $query = []): void {
    $GLOBALS['__w1'] = array_merge([
        'qid' => 0, 'tax' => '', 'pta' => '', 'cat' => false, 'archive' => false, 'product' => false,
        'posts' => [], 'thumbs' => [], 'attach' => [], 'term_title' => '', 'term_desc' => '', 'wc' => null,
    ], $state);
    $q = new WP_Query();
    foreach ($query as $k => $v) { $q->{$k} = $v; }
    $GLOBALS['wp_query'] = $q;
}
function w1_post(int $id, string $title, string $content = '', string $type = 'post'): object {
    return (object) ['ID' => $id, 'post_title' => $title, 'post_content' => $content, 'post_type' => $type, 'post_name' => 'p' . $id];
}

add_filter('erfansanat_enable_meta', static fn(): bool => true, 999);
$meta = new \ErfanSanat\Theme\SEO\MetaManager();
$M    = \ErfanSanat\Theme\SEO\MetaManager::class;

echo "=== SEO audit wave 1 (2026-12-28) ===\n";

// -----------------------------------------------------------------------------
w1_goal('W1-1', 'Yoast title/description are read like Rank Math; while an SEO plugin switches the theme SEO off, admins see a notice saying so (no silent loss of meta, schema, robots, sitemap).');
$ov = (string) file_get_contents($root . '/inc/SEO/SeoOverrides.php');
w1_check(str_contains($ov, '_yoast_wpseo_title') && str_contains($ov, '_yoast_wpseo_metadesc'), 'Yoast title + description keys are read');
w1_check(method_exists($M, 'renderExternalSeoNotice'), 'MetaManager::renderExternalSeoNotice() exists');
$mmSrc = (string) file_get_contents($root . '/inc/SEO/MetaManager.php');
w1_check(str_contains($mmSrc, "add_action('admin_notices', [self::class, 'renderExternalSeoNotice'])") || str_contains($mmSrc, "add_action('admin_notices', [__CLASS__, 'renderExternalSeoNotice'])"), 'notice hooked on admin_notices');
if (method_exists($M, 'renderExternalSeoNotice')) {
    ob_start(); $M::renderExternalSeoNotice(); $none = (string) ob_get_clean();
    w1_check(trim($none) === '', 'no notice while no SEO plugin is active');
}

// -----------------------------------------------------------------------------
w1_goal('W1-2', 'Every scheme-less domain (www or not, with or without a path) becomes one absolute URL, TEL:/MAILTO: pass through in any case, and saved option values with a doubled host are repaired once.');
$cases = [
    'instagram.com'                        => 'https://instagram.com',
    'www.instagram.com'                    => 'https://www.instagram.com',
    'www.aparat.com/erfansanat'            => 'https://www.aparat.com/erfansanat',
    'erfansanat.com/products/?a=1'         => 'https://erfansanat.com/products/?a=1',
    'TEL:+983133800000'                    => 'TEL:+983133800000',
    'Mailto:info@erfansanat.com'           => 'Mailto:info@erfansanat.com',
];
foreach ($cases as $in => $want) {
    $got = es_resolve_url($in);
    w1_check($got === $want, "'{$in}' → '{$want}'", $got);
}
w1_check(str_contains(es_resolve_url('hero.webp'), '/assets/'), 'theme image names stay theme assets');
w1_check(es_resolve_url('about.html') === home_url('/about/'), 'legacy .html page paths unchanged');
w1_check(function_exists('es_repair_doubled_host_urls'), 'es_repair_doubled_host_urls() exists');
if (function_exists('es_repair_doubled_host_urls')) {
    $in = [
        'a' => 'http://ese-new-theme.test/new.erfansanat.com/product_cat/x/',
        'b' => ['link' => 'https://new.erfansanat.com/new.erfansanat.com/shop/'],
        'c' => 'https://new.erfansanat.com/contact/',
        'd' => 'متن عادی',
    ];
    $out = es_repair_doubled_host_urls($in);
    w1_check($out['a'] === 'https://new.erfansanat.com/product_cat/x/', 'home_url + bare host → that host', (string) $out['a']);
    w1_check($out['b']['link'] === 'https://new.erfansanat.com/shop/', 'nested doubled host repaired', (string) $out['b']['link']);
    w1_check($out['c'] === $in['c'] && $out['d'] === $in['d'], 'healthy values untouched');
}
if (function_exists('es_repair_saved_doubled_host_urls')) {
    update_option('ese_theme_options', ['footer_link' => 'http://ese-new-theme.test/www.instagram.com/erfansanat/']);
    delete_option('ese_doubled_host_repair');
    es_repair_saved_doubled_host_urls();
    $saved = get_option('ese_theme_options');
    w1_check(($saved['footer_link'] ?? '') === 'https://www.instagram.com/erfansanat/', 'saved option repaired in place', (string) ($saved['footer_link'] ?? ''));
    w1_check(get_option('ese_doubled_host_repair') === '1', 'repair flags itself done (runs once)');
    update_option('ese_theme_options', []);
    es_option('__CLEAR_CACHE__');
}
$helpers = (string) file_get_contents($root . '/inc/Helpers.php');
w1_check(str_contains($helpers, 'es_repair_saved_doubled_host_urls') && str_contains($helpers, "'ese_doubled_host_repair'"), 'one-time repair of saved options is wired with a done-flag');

// -----------------------------------------------------------------------------
w1_goal('W1-3', 'hreflang alternates under /en/ or /ar/ are kept when a translation plugin (or the erfansanat_has_live_translations filter) says those pages are live; otherwise they are dropped.');
w1_check(method_exists($M, 'filterHreflangTarget'), 'MetaManager::filterHreflangTarget() exists');
if (method_exists($M, 'filterHreflangTarget')) {
    w1_check($M::filterHreflangTarget('https://erfansanat.com/en/about/') === '', 'no live translations → /en/ dropped');
    w1_check($M::filterHreflangTarget('/en/about/') === '', 'relative target dropped');
    w1_check($M::filterHreflangTarget('https://erfansanat.com/about/') === 'https://erfansanat.com/about/', 'Persian target kept');
    $live = static fn(): bool => true;
    add_filter('erfansanat_has_live_translations', $live);
    w1_check($M::filterHreflangTarget('https://erfansanat.com/en/about/') === 'https://erfansanat.com/en/about/', 'live translations → /en/ kept');
    remove_filter('erfansanat_has_live_translations', $live);
}
$header = (string) file_get_contents($root . '/header.php');
w1_check(str_contains($header, 'filterHreflangTarget('), 'header.php uses the shared filter');

// -----------------------------------------------------------------------------
w1_goal('W1-4', 'The generic buying guide and its 4 FAQs render on /shop/ page 1 only; category/tag/brand archives show only their own description and their own FAQ.');
$arc = (string) file_get_contents($root . '/woocommerce/archive-product.php');
w1_check((bool) preg_match('/\$isTaxCategory\s*=\s*\$isProductCat\s*\|\|.*is_product_taxonomy\(\)/', $arc), 'every product taxonomy counts as a category archive');
$guidePos = strpos($arc, '<article aria-labelledby="products-seo-guide"');
$branch   = $guidePos !== false ? substr($arc, 0, $guidePos) : '';
w1_check($guidePos !== false && (bool) preg_match('/elseif \(\$showSeoGuide[^)]*\)\s*:\s*\?>\s*<!--[^>]*-->\s*$/s', $branch), 'guide is the else-branch of the category block');
w1_check((bool) preg_match('/<\?php if \(!is_paged\(\)\) : \?>\s*<div[^>]*>\s*<\?php if \(\$isTaxCategory\) : \?>/s', $arc), 'category block is checked first, page 1 only');

// -----------------------------------------------------------------------------
w1_goal('W1-5', 'In an inquiry-only cart the totals table says the price comes after the inquiry instead of a "مبلغ قابل پرداخت" row; the add button reads "افزودن به سبد خرید" everywhere (old saved default is upgraded).');
$totals = (string) file_get_contents($root . '/woocommerce/cart/cart-totals.php');
w1_check(str_contains($totals, 'isInquiryOnlyCart(') && str_contains($totals, 'پس از استعلام'), 'totals switch to "پس از استعلام" for inquiry-only carts');
w1_check(function_exists('es_buy_button_text'), 'es_buy_button_text() exists');
if (function_exists('es_buy_button_text')) {
    w1_check(es_buy_button_text() === 'افزودن به سبد خرید', 'default label');
    update_option('ese_theme_options', ['btn_buy_text' => 'افزودن به سبد خرید و پیش‌فاکتور']);
    es_option('__CLEAR_CACHE__');
    w1_check(es_buy_button_text() === 'افزودن به سبد خرید', 'old saved default upgraded');
    update_option('ese_theme_options', ['btn_buy_text' => 'سفارش آنلاین']);
    es_option('__CLEAR_CACHE__');
    w1_check(es_buy_button_text() === 'سفارش آنلاین', 'a custom label the admin typed is respected');
    update_option('ese_theme_options', []);
    es_option('__CLEAR_CACHE__');
}
$all = '';
foreach (['inc/Core/Theme.php', 'inc/Admin/OptionsSchema.php', 'template-parts/product/summary.php'] as $f) {
    $all .= (string) file_get_contents($root . '/' . $f);
}
w1_check(substr_count($all, "'افزودن به سبد خرید و پیش‌فاکتور'") === 0, 'mixed "سبد خرید و پیش‌فاکتور" default gone from code');

// -----------------------------------------------------------------------------
w1_goal('W1-6', 'Products: short description beats full content. Category fallback names the category without IP68/warranty claims. Empty pages get a description that names the page.');
$short = 'ریسه سوزنی ضدآب برای نورپردازی تنه درختان.';
$wcProduct = new class($short) { public function __construct(private string $s) {} public function get_short_description(): string { return $this->s; } public function get_description(): string { return 'در دنیای امروز که نورپردازی شهری ...'; } };
w1_reset(['qid' => 601, 'product' => true, 'wc' => $wcProduct, 'posts' => [601 => w1_post(601, 'ریسه سوزنی', 'در دنیای امروز که نورپردازی شهری اهمیت زیادی دارد...', 'product')]], ['is_singular' => true]);
$d = $meta->getMetaDescription();
w1_check($d === $short, 'product short description wins over full content', $d);

w1_reset(['tax' => 'product_cat', 'archive' => true, 'term_title' => 'پایه چراغ پارکی'], []);
$d = $meta->getMetaDescription();
w1_check(str_contains($d, 'پایه چراغ پارکی'), 'category fallback names the category', $d);
w1_check(!str_contains($d, 'IP68') && !str_contains($d, 'گارانتی'), 'no IP68 / warranty claim for arbitrary categories', $d);

w1_reset(['qid' => 701, 'posts' => [701 => w1_post(701, 'شرایط همکاری', '', 'page')]], ['is_singular' => true]);
$d1 = $meta->getMetaDescription();
w1_reset(['qid' => 702, 'posts' => [702 => w1_post(702, 'نمایندگی‌ها', '', 'page')]], ['is_singular' => true]);
$d2 = $meta->getMetaDescription();
w1_check($d1 !== $d2, 'two empty pages get different descriptions', $d1);
w1_check(str_contains($d1, 'عنوان نمونه') || str_contains($d1, 'شرایط همکاری'), 'empty page description names the page', $d1);

// -----------------------------------------------------------------------------
w1_goal('W1-7', 'Projects archive, blog and categories without their own image use the first listed item\'s photo with width/height; the theme fallback image also carries its real size.');
$attach = [9101 => ['http://ese-new-theme.test/wp-content/uploads/project-1.jpg', 1200, 800]];
w1_reset(['pta' => 'projects', 'archive' => true, 'thumbs' => [801 => 9101], 'attach' => $attach], []);
$GLOBALS['wp_query']->posts = [w1_post(800, 'بدون عکس', '', 'projects'), w1_post(801, 'پروژه میدان', '', 'projects')];
$og = $meta->getOgImageData();
w1_check(str_contains($og['url'], 'project-1.jpg') && $og['width'] === 1200 && $og['height'] === 800, 'projects archive → first listed photo with size', $og['url']);

w1_reset(['thumbs' => [811 => 9101], 'attach' => $attach], ['is_home' => true]);
$GLOBALS['wp_query']->posts = [w1_post(811, 'مقاله')];
$og = $meta->getOgImageData();
w1_check(str_contains($og['url'], 'project-1.jpg'), 'blog index → first post photo', $og['url']);

w1_reset(['tax' => 'product_cat', 'archive' => true, 'qid' => 55, 'thumbs' => [821 => 9101], 'attach' => $attach], []);
$GLOBALS['wp_query']->posts = [w1_post(821, 'محصول', '', 'product')];
$og = $meta->getOgImageData();
w1_check(str_contains($og['url'], 'project-1.jpg'), 'category without its own image → first product photo', $og['url']);

w1_reset([], ['is_404' => true]);
$og = $meta->getOgImageData();
w1_check(str_contains($og['url'], 'hero') && $og['width'] > 0 && $og['height'] > 0, 'fallback hero image carries its real width/height', $og['url'] . " {$og['width']}x{$og['height']}");

echo "\nResult: {$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
