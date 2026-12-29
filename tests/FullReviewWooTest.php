<?php
/**
 * Full code-quality / WooCommerce review (2026-12-29), items WOO-R1 … WOO-R16.
 * One block per item with its GOAL; behaviour is exercised where the offline
 * harness can run the code, otherwise the source is checked.
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

putenv('ES_TESTS_FORCE_OFFLINE=1');

// Count transient writes (WOO-R14) — defined before bootstrap so it wins.
$GLOBALS['__fr_transient_writes'] = 0;
function set_transient(string $key, $value, int $expiration = 0): bool {
    $GLOBALS['__fr_transient_writes']++;
    $GLOBALS['__es_transients'][$key] = $value;
    return true;
}
function post_password_required($post = null): bool { return false; }

require_once __DIR__ . '/bootstrap.php';

use ErfanSanat\Theme\Admin\ProductMetaboxes;
use ErfanSanat\Theme\Ajax\CartHandler;
use ErfanSanat\Theme\Ajax\FilterHandler;
use ErfanSanat\Theme\Core\AssetManager;
use ErfanSanat\Theme\Core\CacheManager;
use ErfanSanat\Theme\Core\DeBloat;
use ErfanSanat\Theme\WooCommerce\ShopManager;

$passed = 0;
$failed = 0;
function fr_check(bool $ok, string $label, string $detail = ''): void {
    global $passed, $failed;
    $ok ? $passed++ : $failed++;
    echo ($ok ? ' [PASS] ' : ' [FAIL] ') . $label . (!$ok && $detail !== '' ? " — {$detail}" : '') . "\n";
}
function fr_goal(string $id, string $goal): void { echo "\n{$id}\n GOAL: {$goal}\n"; }
function fr_src(string $rel): string { return (string) file_get_contents(dirname(__DIR__) . '/' . $rel); }
function fr_options(array $opts): void { update_option('ese_theme_options', $opts); es_clear_options_cache(); }

class FrProduct {
    public function __construct(public int $id = 501, public string $price = '1000000') {}
    public function get_id(): int { return $this->id; }
    public function get_parent_id(): int { return 0; }
    public function get_price(): string { return $this->price; }
    public function is_purchasable(): bool { return $this->price !== ''; }
}

echo "=== Full review: WooCommerce / code quality (2026-12-29) ===\n";

// -----------------------------------------------------------------------------
fr_goal('WOO-R1', 'Guest nonces on LiteSpeed-cached pages stay valid: nonce actions are registered with litespeed_nonce, es_get_cart_fragments hands out fresh nonces, JS refreshes them and retries once on 403.');
$recorded = [];
add_action('litespeed_nonce', static function (string $action) use (&$recorded): void { $recorded[] = $action; });
$am = new AssetManager();
fr_check(method_exists($am, 'registerLiteSpeedNonces'), 'AssetManager::registerLiteSpeedNonces exists');
if (method_exists($am, 'registerLiteSpeedNonces')) {
    $am->registerLiteSpeedNonces();
    sort($recorded);
    fr_check($recorded === ['erfansanat_nonce', 'es_ajax_nonce'], 'both guest nonce actions registered with LiteSpeed', implode(',', $recorded));
}
$amSrc = fr_src('inc/Core/AssetManager.php');
fr_check((bool) preg_match("/add_action\('init',\s*\[\\\$this,\s*'registerLiteSpeedNonces'\]/", $amSrc), 'registration hooked on init');
fr_check(method_exists(CartHandler::class, 'freshNonces'), 'CartHandler::freshNonces exists');
if (method_exists(CartHandler::class, 'freshNonces')) {
    $n = CartHandler::freshNonces();
    fr_check(
        isset($n['erfansanat_nonce'], $n['es_ajax_nonce'])
        && wp_verify_nonce($n['erfansanat_nonce'], 'erfansanat_nonce')
        && wp_verify_nonce($n['es_ajax_nonce'], 'es_ajax_nonce'),
        'freshNonces returns valid erfansanat_nonce + es_ajax_nonce'
    );
}
$chSrc = fr_src('inc/Ajax/CartHandler.php');
preg_match('/function handleGetCartFragments\(\).*?\n    \}/s', $chSrc, $m);
fr_check(isset($m[0]) && str_contains($m[0], "'nonces'") && str_contains($m[0], 'freshNonces()'), 'es_get_cart_fragments response carries fresh nonces');
foreach (['assets/js/main.js', 'assets/js/main.min.js'] as $js) {
    $src = fr_src($js);
    fr_check(str_contains($src, 'esRefreshAjaxNonces') && str_contains($src, 'nonces') && str_contains($src, '403'), "{$js} refreshes nonces and retries on 403");
}
$main = fr_src('assets/js/main.js');
fr_check(!preg_match('/var ajaxNonce\s*=/', $main), 'cart code reads the current nonce per request (no captured ajaxNonce)');
foreach (['assets/js/live-filters.js', 'assets/js/live-filters.min.js'] as $js) {
    $src = fr_src($js);
    fr_check(str_contains($src, 'esRefreshAjaxNonces') && str_contains($src, '403'), "{$js} refreshes nonce and retries on 403");
}
fr_check(!preg_match('/const nonce\s*=\s*window\.es_ajax_object/', fr_src('assets/js/live-filters.js')), 'live-filters does not freeze the nonce at load');

// -----------------------------------------------------------------------------
fr_goal('WOO-R2', 'With shop_hide_prices on and catalog mode off, products are not purchasable and the PDP shows no add-to-cart, so hidden prices are never charged.');
fr_options(['shop_hide_prices' => true, 'shop_catalog_mode' => false]);
fr_check(ShopManager::filterIsPurchasable(true, new FrProduct()) === false, 'filterIsPurchasable is false while prices are hidden');
fr_options(['shop_hide_prices' => false, 'shop_catalog_mode' => false]);
fr_check(ShopManager::filterIsPurchasable(true, new FrProduct()) === true, 'filterIsPurchasable unchanged when prices are visible');
$summary = fr_src('template-parts/product/summary.php');
fr_check((bool) preg_match('/\$isOnlinePurchasable\s*=\s*\(!\$hidePrices\s*&&/', $summary), 'summary.php add-to-cart gated on !$hidePrices');

// -----------------------------------------------------------------------------
fr_goal('WOO-R3', 'A password-protected product shows only the password form, like WC content-single-product.');
$sp = fr_src('woocommerce/single-product.php');
$pwPos   = strpos($sp, 'post_password_required()');
$mainPos = strpos($sp, '<main id="main-content"');
fr_check($pwPos !== false && str_contains($sp, 'get_the_password_form()') && $pwPos < $mainPos, 'password check renders the form before any product content');

// -----------------------------------------------------------------------------
fr_goal('WOO-R4', 'isSaleEnabled() is false for a product with no price even when true_sale=true.');
update_post_meta(501, 'true_sale', 'true');
fr_check(ProductMetaboxes::isSaleEnabled(501, new FrProduct(501, '')) === false, 'true_sale=true + empty price → not on sale');
fr_check(ProductMetaboxes::isSaleEnabled(501, new FrProduct(501, '0')) === false, 'true_sale=true + zero price → not on sale');
fr_check(ProductMetaboxes::isSaleEnabled(501, new FrProduct(501, '250000')) === true, 'true_sale=true + price → on sale');

// -----------------------------------------------------------------------------
fr_goal('WOO-R5', 'Outdated overrides match WooCommerce 11.4.0.');
$cart = fr_src('woocommerce/cart/cart.php');
fr_check(str_contains($cart, '@version 11.4.0'), 'cart.php @version 11.4.0');
fr_check((bool) preg_match('/woocommerce_cart_item_remove_link.*?<a role="button"[^\']*rel="nofollow"/s', $cart), 'cart.php remove link has rel="nofollow"');
fr_check(str_contains(fr_src('woocommerce/global/quantity-input.php'), '@version 11.4.0'), 'quantity-input.php @version 11.4.0');
$addr = fr_src('woocommerce/myaccount/my-address.php');
fr_check(str_contains($addr, '@version 11.4.0'), 'my-address.php @version 11.4.0');
fr_check(str_contains($addr, 'WC_Form_Handler::get_copy_address_url') && str_contains($addr, 'woocommerce-Address-copy'), 'my-address.php offers the copy billing↔shipping link');

// -----------------------------------------------------------------------------
fr_goal('WOO-R6', 'jQuery is not deferred when inline code needs it (theme header/footer scripts or inline scripts attached to jQuery dependents).');
class FrScripts {
    public array $registered = [];
    private array $data = [];
    public function __construct() {
        foreach (['jquery-core' => [], 'jquery-migrate' => [], 'jquery' => ['jquery-core', 'jquery-migrate'], 'wc-add-to-cart' => ['jquery']] as $h => $d) {
            $this->registered[$h] = (object) ['deps' => $d, 'src' => $h === 'jquery' ? false : $h . '.js'];
        }
    }
    public function get_data(string $handle, string $key) { return $this->data[$handle][$key] ?? ''; }
    public function add_data(string $handle, string $key, $value): void { $this->data[$handle][$key] = $value; }
}
add_filter('es_defer_jquery_is_storefront', '__return_true');
if (!function_exists('__return_true')) { function __return_true(): bool { return true; } }
$debloat = new DeBloat();

fr_options(['footer_scripts' => '<script>jQuery(function($){ $(".x").hide(); });</script>']);
$s = new FrScripts();
$debloat->deferStorefrontJquery($s);
fr_check($s->get_data('jquery-core', 'strategy') === '', 'footer_scripts using jQuery → jQuery stays blocking');

fr_options(['header_scripts' => '<script>$(document).ready(function(){});</script>']);
$s = new FrScripts();
$debloat->deferStorefrontJquery($s);
fr_check($s->get_data('jquery-core', 'strategy') === '', 'header_scripts using $( → jQuery stays blocking');

fr_options([]);
$s = new FrScripts();
$s->add_data('wc-add-to-cart', 'after', ['jQuery(".a").trigger("x");']);
$debloat->deferStorefrontJquery($s);
fr_check($s->get_data('jquery-core', 'strategy') === '', 'inline "after" script on a jQuery dependent → jQuery stays blocking');

$s = new FrScripts();
$debloat->deferStorefrontJquery($s);
fr_check($s->get_data('jquery-core', 'strategy') === 'defer', 'no inline jQuery → still deferred (SEO-28 kept)');

// -----------------------------------------------------------------------------
fr_goal('WOO-R7', 'The shop max-price transient is cleared when products change.');
FilterHandler::resetInvalidationGuard();
$GLOBALS['__es_transients']['es_shop_max_price_v1'] = 9000000;
FilterHandler::invalidateProductIndex();
fr_check(get_transient('es_shop_max_price_v1') === false, 'invalidateProductIndex (save/update/delete product) drops es_shop_max_price_v1');

// -----------------------------------------------------------------------------
fr_goal('WOO-R8', 'Dashboard in-progress order count is the real total, not capped at 10.');
$dash = fr_src('woocommerce/myaccount/dashboard.php');
fr_check(!preg_match("/'status'\s*=>\s*\['processing', 'pending', 'on-hold'\],\s*'limit'\s*=>\s*10/", $dash) && str_contains($dash, "'paginate'") && str_contains($dash, '->total'), 'active orders counted via paginate total');

// -----------------------------------------------------------------------------
fr_goal('WOO-R9', 'Product reviews queries are capped; no unbounded fallback query.');
$rev = fr_src('template-parts/product/reviews.php');
preg_match_all('/get_comments\(\[(.*?)\]\)/s', $rev, $calls);
$allCapped = $calls[1] !== [];
foreach ($calls[1] as $body) {
    $allCapped = $allCapped && str_contains($body, "'number'");
}
fr_check($allCapped, 'every get_comments() call in reviews.php has a number cap', (string) count($calls[1]) . ' calls');

// -----------------------------------------------------------------------------
fr_goal('WOO-R10', 'Urban projects id queries are bounded (no posts_per_page -1).');
fr_check(!preg_match("/'posts_per_page'\s*=>\s*-1/", fr_src('inc/Helpers.php')), 'Helpers.php has no unbounded posts_per_page -1');

// -----------------------------------------------------------------------------
fr_goal('WOO-R11', 'Related-projects query on product pages skips SQL_CALC_FOUND_ROWS.');
fr_check((bool) preg_match("/\\\$projQueryArgs = \[[^\]]*'no_found_rows'\s*=>\s*true/s", $sp), 'projQueryArgs has no_found_rows => true');

// -----------------------------------------------------------------------------
fr_goal('WOO-R12', 'Product wrapper uses wc_product_class() so instock/sale/type classes reach CSS and plugins.');
fr_check(str_contains($sp, 'wc_product_class($productSectionClass, $product)') && !str_contains($sp, 'class="product mx-auto'), 'single-product.php uses wc_product_class (layout classes passed through)');

// -----------------------------------------------------------------------------
fr_goal('WOO-R13', 'Wrapper/breadcrumb unhooking lives only in Theme::unhookSingleProductSummary.');
fr_check(!str_contains($sp, "remove_action('woocommerce_before_main_content'"), 'single-product.php no longer duplicates remove_action');
fr_check(str_contains(fr_src('inc/Core/Theme.php'), "remove_action('woocommerce_before_main_content', 'woocommerce_breadcrumb', 20)"), 'Theme.php keeps the unhooking');

// -----------------------------------------------------------------------------
fr_goal('WOO-R14', 'Without a persistent object cache the rate limiter does not write a DB row per request, and limits still trip.');
mt_srand(7);
CacheManager::resetRequestState();
$GLOBALS['__fr_transient_writes'] = 0;
$last = 0;
for ($i = 0; $i < 200; $i++) {
    $last = CacheManager::increment('fr_rl_key', 60);
}
$writes = $GLOBALS['__fr_transient_writes'];
fr_check($writes < 100, '200 hits cause far fewer than 200 writes', "writes={$writes}");
fr_check($last > 60 && $last < 400, 'estimated count still exceeds the 60/min limit', "count={$last}");
add_filter('es_rate_limit_write_sample', static fn(): int => 1);
$c1 = CacheManager::increment('fr_rl_exact', 60);
$c2 = CacheManager::increment('fr_rl_exact', 60);
fr_check($c1 === 1 && $c2 === 2, 'sample rate 1 keeps exact counting', "{$c1},{$c2}");
remove_all_filters('es_rate_limit_write_sample');

// -----------------------------------------------------------------------------
fr_goal('WOO-R15', 'Never-called es_wc_* helpers are removed.');
$helpers = fr_src('inc/Helpers.php');
$dead = [];
foreach (['es_wc_cart_count', 'es_wc_cart_subtotal', 'es_wc_cart_url', 'es_wc_checkout_url', 'es_wc_endpoint_url', 'es_wc_format_price', 'es_wc_order_status_name', 'es_wc_product'] as $fn) {
    if (str_contains($helpers, "function {$fn}(")) {
        $dead[] = $fn;
    }
}
fr_check($dead === [], 'dead es_wc_* helpers gone', implode(',', $dead));
fr_check(function_exists('es_wc_account_url') && function_exists('es_wc_page_url'), 'used helpers es_wc_account_url / es_wc_page_url kept');

// -----------------------------------------------------------------------------
fr_goal('WOO-R16', 'PHPStan uses real WordPress/WooCommerce stubs and reports stale baseline entries.');
$composer = json_decode(fr_src('composer.json'), true);
$dev = $composer['require-dev'] ?? [];
fr_check(isset($dev['php-stubs/wordpress-stubs'], $dev['php-stubs/woocommerce-stubs'], $dev['szepeviktor/phpstan-wordpress']), 'composer require-dev has WP/WC stubs + phpstan-wordpress');
$neon = fr_src('phpstan.neon.dist');
fr_check(str_contains($neon, 'reportUnmatchedIgnoredErrors: true'), 'reportUnmatchedIgnoredErrors: true');
fr_check(str_contains($neon, 'szepeviktor/phpstan-wordpress/extension.neon') && str_contains($neon, 'woocommerce-stubs'), 'phpstan.neon.dist wires the extension and WC stubs');

echo "\n=== FullReviewWoo: {$passed} passed, {$failed} failed ===\n";
exit($failed > 0 ? 1 : 0);
