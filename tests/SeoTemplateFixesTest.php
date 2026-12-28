<?php
/**
 * SEO issues found in the old-vs-new site audit (2026-12-28), one block per issue.
 *
 * Every block states its GOAL: what the page must do once the issue is fixed.
 * The block passes only when that goal is met.
 *
 *   SEO-1  Hand-written SEO titles (Rank Math / theme field) are used, and editors can write one.
 *   SEO-2  A hand-written meta description wins over the auto-generated first sentence.
 *   SEO-3  The shop page's og:image is a product/shop photo, not the generic theme hero.
 *   SEO-4  A link typed without https:// never gets the domain glued twice (404).
 *   SEO-5  Old /en/... and /ar/... URLs 301 to their Persian path instead of a random page.
 *   SEO-6  Product "download" buttons only say download when a file really exists.
 *   SEO-7  Each timeline milestone title is in the HTML once, not repeated in every image alt.
 *   SEO-8  An inquiry-only cart offers "submit inquiry", not "complete purchase and pay".
 *
 * Runs offline (forced), so the stubs below are always the ones in effect.
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

putenv('ES_TESTS_FORCE_OFFLINE=1');

// ---- Controllable stubs (defined before bootstrap so its fallbacks don't win) ----
$GLOBALS['__seo_qid']        = 0;
$GLOBALS['__seo_is_shop']    = false;
$GLOBALS['__seo_thumbs']     = [];   // postId => attachmentId
$GLOBALS['__seo_attach']     = [];   // attachmentId => [url, w, h]
$GLOBALS['__seo_latest']     = [];   // get_posts() result for products
function get_queried_object_id(): int { return (int) $GLOBALS['__seo_qid']; }
function get_the_ID(): int { return (int) $GLOBALS['__seo_qid']; }
function is_shop(): bool { return (bool) $GLOBALS['__seo_is_shop']; }
function wc_get_page_id(string $page): int { return $page === 'shop' ? 50 : 0; }
function has_post_thumbnail($post = null): bool { return isset($GLOBALS['__seo_thumbs'][(int) ($post ?: $GLOBALS['__seo_qid'])]); }
function get_post_thumbnail_id($post = null): int { return (int) ($GLOBALS['__seo_thumbs'][(int) ($post ?: $GLOBALS['__seo_qid'])] ?? 0); }
function wp_get_attachment_image_src(int $id, $size = 'thumbnail') { return $GLOBALS['__seo_attach'][$id] ?? false; }
function get_posts(array $args = []): array { return ($args['post_type'] ?? '') === 'product' ? $GLOBALS['__seo_latest'] : []; }
function has_excerpt($post = 0): bool { return false; }

require_once __DIR__ . '/bootstrap.php';
require_once dirname(__DIR__) . '/inc/Helpers.php';

$root   = dirname(__DIR__);
$passed = 0;
$failed = 0;

function seo_check(bool $ok, string $label, string $detail = ''): void {
    global $passed, $failed;
    $ok ? $passed++ : $failed++;
    echo ($ok ? ' [PASS] ' : ' [FAIL] ') . $label . (!$ok && $detail !== '' ? " — {$detail}" : '') . "\n";
}

function seo_goal(string $id, string $goal): void {
    echo "\n{$id}\n GOAL: {$goal}\n";
}

function seo_query(array $flags): void {
    $q = new WP_Query();
    foreach ($flags as $k => $v) {
        $q->{$k} = $v;
    }
    $GLOBALS['wp_query'] = $q;
}

add_filter('erfansanat_enable_meta', '__return_true', 999);

echo "=== SEO template fixes (audit 2026-12-28) ===\n";

$overridesFile = $root . '/inc/SEO/SeoOverrides.php';
$redirectsFile = $root . '/inc/SEO/LegacyLanguageRedirects.php';
foreach ([$overridesFile, $redirectsFile] as $f) {
    if (is_file($f)) {
        require_once $f;
    }
}
$meta = new \ErfanSanat\Theme\SEO\MetaManager();
$themeBoot = (string) file_get_contents($root . '/inc/Core/Theme.php');

// -----------------------------------------------------------------------------
seo_goal('SEO-1', 'A product with rank_math_title shows that title in <title>; %title% / %sep% / %sitename% are resolved; editors get a title + description box on posts, pages, products and projects.');
$hasOverrides = class_exists(\ErfanSanat\Theme\SEO\SeoOverrides::class);
seo_check($hasOverrides, 'SeoOverrides class exists');
seo_check(str_contains($themeBoot, 'SeoOverrides::init()'), 'SeoOverrides is booted in Theme.php');
if ($hasOverrides) {
    $O = \ErfanSanat\Theme\SEO\SeoOverrides::class;
    update_post_meta(101, 'rank_math_title', 'ریسه سوزنی IP68 %sep% %sitename%');
    seo_query(['is_singular' => true]);
    $GLOBALS['__seo_qid'] = 101;
    $title = (new $O())->filterDocumentTitle('عنوان خودکار | عرفان صنعت اصفهان');
    seo_check(str_starts_with($title, 'ریسه سوزنی IP68 |'), 'legacy rank_math_title becomes the document title', $title);
    seo_check(!str_contains($title, '%'), 'template variables are resolved', $title);

    update_post_meta(101, '_es_seo_title', 'عنوان دستی جدید');
    seo_check((new $O())->filterDocumentTitle('x') === 'عنوان دستی جدید', 'theme field wins over legacy Rank Math');

    update_post_meta(102, 'x', 'y');
    $GLOBALS['__seo_qid'] = 102;
    seo_check((new $O())->filterDocumentTitle('عنوان خودکار') === 'عنوان خودکار', 'no hand-written title → automatic title untouched');

    seo_query(['is_404' => true, 'is_singular' => true]);
    $GLOBALS['__seo_qid'] = 101;
    seo_check((new $O())->filterDocumentTitle('برگه پیدا نشد') === 'برگه پیدا نشد', '404 pages keep their own title');

    $src = (string) file_get_contents($overridesFile);
    seo_check(str_contains($src, "add_filter('pre_get_document_title'"), 'title filter is registered');
    seo_check(str_contains($src, "add_meta_box(") && str_contains($src, "'product'") && str_contains($src, "'projects'"), 'metabox registered for products and projects');
    seo_check(str_contains($src, 'wp_verify_nonce') && str_contains($src, "current_user_can('edit_post'"), 'metabox save checks nonce and capability');
}

// -----------------------------------------------------------------------------
seo_goal('SEO-2', 'When a page has a hand-written description (theme field or rank_math_description), <meta name="description"> uses it (≤160 chars) instead of the first sentence of the content.');
seo_query(['is_singular' => true]);
$GLOBALS['__seo_qid'] = 201;
update_post_meta(201, 'rank_math_description', 'تولیدکننده ریسه سوزنی ضدآب IP68 برای نورپردازی درختان و میادین شهری.');
$desc = $meta->getMetaDescription();
seo_check($desc === 'تولیدکننده ریسه سوزنی ضدآب IP68 برای نورپردازی درختان و میادین شهری.', 'legacy rank_math_description is the meta description', $desc);
update_post_meta(201, '_es_seo_description', str_repeat('توضیح دستی بلند ', 20));
$desc = $meta->getMetaDescription();
seo_check(str_starts_with($desc, 'توضیح دستی بلند') && mb_strlen($desc) <= 163, 'theme field wins and is truncated to ~160 chars', (string) mb_strlen($desc));

// -----------------------------------------------------------------------------
seo_goal('SEO-3', 'On /shop/ og:image is the shop page\'s featured image, else the newest product photo; the generic hero image is only the last resort.');
seo_query([]);
$GLOBALS['__seo_is_shop'] = true;
$GLOBALS['__seo_qid']     = 50;
$GLOBALS['__seo_latest']  = [301];
$GLOBALS['__seo_thumbs']  = [301 => 9001];
$GLOBALS['__seo_attach']  = [9001 => ['http://ese-new-theme.test/wp-content/uploads/product-tree.jpg', 1024, 768], 9002 => ['http://ese-new-theme.test/wp-content/uploads/shop-cover.jpg', 1200, 630]];
$og = $meta->getOgImageData();
seo_check(str_contains($og['url'], 'product-tree.jpg'), 'shop without its own image → newest product photo', $og['url']);
seo_check($og['width'] === 1024 && $og['height'] === 768, 'og:image width/height come from that photo');
$GLOBALS['__seo_thumbs'][50] = 9002;
$og = $meta->getOgImageData();
seo_check(str_contains($og['url'], 'shop-cover.jpg'), 'shop page featured image wins', $og['url']);
$GLOBALS['__seo_is_shop'] = false;
$GLOBALS['__seo_thumbs']  = [];
$og = $meta->getOgImageData();
seo_check(!str_contains($og['url'], 'product-tree.jpg'), 'non-shop pages are not affected');

// -----------------------------------------------------------------------------
seo_goal('SEO-4', 'es_resolve_url() turns "new.erfansanat.com/product_cat/x/" into "http(s)://new.erfansanat.com/product_cat/x/" (one domain), while relative paths and theme assets keep working.');
$home = home_url('/');
$r = es_resolve_url('new.erfansanat.com/product_cat/light-tree/');
seo_check($r === 'https://new.erfansanat.com/product_cat/light-tree/', 'bare address gets https://, not home_url() in front', $r);
seo_check(substr_count($r, 'erfansanat.com') === 1, 'domain appears only once', $r);
$r2 = es_resolve_url('ese-new-theme.test/contact/');
seo_check($r2 === 'http://ese-new-theme.test/contact/', 'bare address of this site keeps the site scheme', $r2);
$r = es_resolve_url('www.instagram.com/erfansanat/');
seo_check($r === 'https://www.instagram.com/erfansanat/', 'bare external address becomes https', $r);
seo_check(es_resolve_url('/contact/') === home_url('/contact/'), 'root-relative path unchanged');
seo_check(es_resolve_url('about.html') === home_url('/about/'), '.html page path unchanged');
seo_check(es_resolve_url('https://erfansanat.com/x/') === 'https://erfansanat.com/x/', 'full URL unchanged');
seo_check(!str_starts_with(es_resolve_url('hero.webp'), 'http://hero.webp'), 'image file name is still treated as a theme asset');
seo_check(es_resolve_url('products/light-tree/') === home_url('/products/light-tree/'), 'relative slug unchanged');

// -----------------------------------------------------------------------------
seo_goal('SEO-5', '/en/... and /ar/... that do not exist 301 to the same path without the language prefix (its Persian page); WordPress no longer guesses an unrelated page for them.');
$hasRedirects = class_exists(\ErfanSanat\Theme\SEO\LegacyLanguageRedirects::class);
seo_check($hasRedirects, 'LegacyLanguageRedirects class exists');
seo_check(str_contains($themeBoot, 'LegacyLanguageRedirects::init()'), 'LegacyLanguageRedirects is booted in Theme.php');
if ($hasRedirects) {
    $L = \ErfanSanat\Theme\SEO\LegacyLanguageRedirects::class;
    seo_check($L::strippedPath('/en/') === '/', '/en/ → /');
    seo_check($L::strippedPath('/en') === '/', '/en → /');
    seo_check($L::strippedPath('/ar/products/light-tree/?utm=x') === '/products/light-tree/', '/ar/products/... → /products/...');
    seo_check($L::strippedPath('/EN/about/') === '/about/', 'prefix match is case-insensitive');
    seo_check($L::strippedPath('/energy-efficient-urban-lighting/') === null, 'paths that merely start with "en" are untouched');
    seo_check($L::strippedPath('/arya/') === null, 'paths that merely start with "ar" are untouched');
    $_SERVER['REQUEST_URI'] = '/en/';
    seo_check((new $L())->filterGuess(true) === false, '404 guessing is off for /en/ URLs');
    $_SERVER['REQUEST_URI'] = '/some-old-slug/';
    seo_check((new $L())->filterGuess(true) === true, '404 guessing unchanged for other URLs');
    $src = (string) file_get_contents($redirectsFile);
    seo_check(str_contains($src, 'wp_safe_redirect(') && str_contains($src, ', 301'), 'redirect is a 301 through wp_safe_redirect');
}

// -----------------------------------------------------------------------------
seo_goal('SEO-6', 'Catalog and installation cards say "download" only when a file URL exists; otherwise they say "request" (they lead to the contact page).');
$sp = (string) file_get_contents($root . '/woocommerce/single-product.php');
seo_check((bool) preg_match('/!empty\(\$catalogUrl\)\s*\?[^;]*:\s*\'درخواست کاتالوگ فنی\'/u', $sp), 'catalog label switches to "درخواست کاتالوگ فنی" without a file');
seo_check((bool) preg_match('/!empty\(\$installUrl\)\s*\?\s*\'دریافت راهنمای نصب\'\s*:\s*\'درخواست راهنمای نصب\'/u', $sp), 'install label switches to "درخواست راهنمای نصب" without a file');
seo_check(str_contains($sp, 'درخواست فایل DWG'), 'DWG card already says "request"');

// -----------------------------------------------------------------------------
seo_goal('SEO-7', 'In the home timeline each milestone title appears once (its <h3>); images do not repeat the title in alt text.');
ob_start();
include $root . '/template-parts/home/section-timeline.php';
$tl = (string) ob_get_clean();
$firstTitle = 'تاسیس مجموعه و آغاز تولید صنعتی';
$count = substr_count($tl, $firstTitle);
seo_check($count === 1, 'first milestone title appears exactly once', "found {$count}");
preg_match_all('/<img[^>]*\balt="([^"]*)"/u', $tl, $alts);
$altsWithTitles = array_filter($alts[1], static fn(string $a): bool => str_contains($a, 'تاسیس مجموعه') || str_contains($a, 'راه‌اندازی خط تزریق'));
seo_check($altsWithTitles === [], 'no image alt repeats a milestone title', implode(' | ', array_slice($altsWithTitles, 0, 2)));
seo_check(substr_count($tl, '<h3') >= 6, 'every milestone keeps its heading');

// -----------------------------------------------------------------------------
seo_goal('SEO-8', 'When every item in the cart is inquiry-only (no public price), the cart buttons say "ثبت درخواست استعلام" instead of "تکمیل خرید و پرداخت"; carts with priced items keep the purchase wording.');
$S = \ErfanSanat\Theme\WooCommerce\ShopManager::class;
$hasHelpers = method_exists($S, 'isInquiryOnlyCart') && method_exists($S, 'checkoutCtaLabel');
seo_check($hasHelpers, 'ShopManager::isInquiryOnlyCart() and checkoutCtaLabel() exist');
if ($hasHelpers) {
    seo_check($S::checkoutCtaLabel(true) === 'ثبت درخواست استعلام', 'inquiry-only label');
    seo_check($S::checkoutCtaLabel(false) === 'تکمیل خرید و پرداخت', 'purchase label unchanged');
    seo_check($S::isInquiryOnlyCart([]) === false, 'empty cart is not inquiry-only');
    update_option('ese_theme_options', ['shop_catalog_mode' => '1']);
    es_option('__CLEAR_CACHE__');
    $items = [['product_id' => 1, 'data' => new stdClass()], ['product_id' => 2, 'data' => new stdClass()]];
    seo_check($S::isInquiryOnlyCart($items) === true, 'catalog mode → every item is inquiry-only');
    update_option('ese_theme_options', []);
    es_option('__CLEAR_CACHE__');
    $priced = new class { public function is_in_stock(): bool { return true; } };
    update_post_meta(801, 'true_sale', 'true');
    update_post_meta(802, 'true_sale', 'false');
    seo_check($S::isInquiryOnlyCart([['product_id' => 801, 'data' => $priced], ['product_id' => 802, 'data' => $priced]]) === false, 'one sellable item → keeps purchase wording');
    seo_check($S::isInquiryOnlyCart([['product_id' => 802, 'data' => $priced]]) === true, 'only inquiry items → inquiry wording');
}
$modal = (string) file_get_contents($root . '/template-parts/header/cart-modal.php');
seo_check(str_contains($modal, 'checkoutCtaLabel(') && !str_contains($modal, "esc_html_e('تکمیل خرید و پرداخت'"), 'header cart modal uses the shared label');
$btn = (string) file_get_contents($root . '/woocommerce/cart/proceed-to-checkout-button.php');
seo_check(str_contains($btn, 'isInquiryOnlyCart('), 'cart page button switches wording for inquiry-only carts');

echo "\nResult: {$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
