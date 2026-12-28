<?php
/**
 * TDD Suite: Live Search & Archive Price / Stock Visibility Guards
 *
 * Ensures shop_hide_prices, shop_catalog_mode, per-product true_sale (isSaleEnabled),
 * and shop_hide_out_of_stock are enforced consistently across SearchHandler,
 * FilterHandler, ShopManager, archive-product.php, and live-filters.js.
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

putenv('ES_TESTS_FORCE_OFFLINE=1');
require_once __DIR__ . '/bootstrap.php';

use ErfanSanat\Theme\Ajax\FilterHandler;
use ErfanSanat\Theme\Ajax\SearchHandler;
use ErfanSanat\Theme\WooCommerce\ShopManager;

$pass = 0;
$fail = 0;

function spvs_assert(bool $cond, string $tag, string $msg): void {
    global $pass, $fail;
    if ($cond) {
        $pass++;
        echo " [PASS] {$tag}: {$msg}\n";
    } else {
        $fail++;
        echo " [FAIL] {$tag}: {$msg}\n";
    }
}

function spvs_set_options(array $opts): void {
    update_option('ese_theme_options', $opts);
    es_clear_options_cache();
}

/** Minimal product fixture implementing WC_Product methods consumed by SearchHandler/ProductMetaboxes. */
class SpvsMockProduct {
    public int $id;
    public string $price;
    public string $regularPrice;
    public string $salePrice;
    public bool $purchasable;
    public bool $inStock;
    public bool $variable;
    public string $minVarPrice;
    public string $maxVarPrice;

    public function __construct(array $cfg = []) {
        $this->id           = (int) ($cfg['id'] ?? 101);
        $this->price        = (string) ($cfg['price'] ?? '1500000');
        $this->regularPrice = (string) ($cfg['regular_price'] ?? $this->price);
        $this->salePrice    = (string) ($cfg['sale_price'] ?? '');
        $this->purchasable  = (bool) ($cfg['purchasable'] ?? true);
        $this->inStock      = (bool) ($cfg['in_stock'] ?? true);
        $this->variable     = (bool) ($cfg['variable'] ?? false);
        $this->minVarPrice  = (string) ($cfg['min_var_price'] ?? $this->price);
        $this->maxVarPrice  = (string) ($cfg['max_var_price'] ?? $this->price);
    }

    public function get_id(): int { return $this->id; }
    public function get_price(): string { return $this->price; }
    public function get_regular_price(): string { return $this->regularPrice; }
    public function get_sale_price(): string { return $this->salePrice; }
    public function is_purchasable(): bool { return $this->purchasable; }
    public function is_in_stock(): bool { return $this->inStock; }
    public function is_type(string $type): bool { return $type === 'variable' ? $this->variable : !$this->variable; }
    public function get_variation_price(string $minOrMax = 'min', bool $forDisplay = false): string {
        return $minOrMax === 'max' ? $this->maxVarPrice : $this->minVarPrice;
    }
    public function get_price_html(): string {
        return $this->price !== '' ? ($this->price . ' تومان') : '';
    }
}

echo "\n=================================================================\n";
echo "  TDD: LIVE SEARCH & ARCHIVE PRICE / STOCK VISIBILITY            \n";
echo "=================================================================\n\n";

$themeDir   = dirname(__DIR__);
$archiveSrc = (string) file_get_contents($themeDir . '/woocommerce/archive-product.php');
$searchSrc  = (string) file_get_contents($themeDir . '/inc/Ajax/SearchHandler.php');
$filterSrc  = (string) file_get_contents($themeDir . '/inc/Ajax/FilterHandler.php');
$liveJsSrc  = (string) file_get_contents($themeDir . '/assets/js/live-filters.js');

// -----------------------------------------------------------------------------
// 1. SearchHandler behavior checks (requires testable shared API + real guards)
// -----------------------------------------------------------------------------
spvs_assert(
    method_exists(SearchHandler::class, 'buildProductQueryArgs')
        && method_exists(SearchHandler::class, 'formatProductSearchPrice'),
    'SRCH-API-01',
    'SearchHandler exposes buildProductQueryArgs() and formatProductSearchPrice() helpers'
);

if (method_exists(SearchHandler::class, 'buildProductQueryArgs')) {
    spvs_set_options(['shop_hide_out_of_stock' => '1']);
    $argsHiddenOos = SearchHandler::buildProductQueryArgs(['ریسه']);
    $metaJson      = json_encode($argsHiddenOos['meta_query'] ?? [], JSON_UNESCAPED_UNICODE) ?: '';
    spvs_assert(
        str_contains($metaJson, '_stock_status') && str_contains($metaJson, 'outofstock'),
        'SRCH-OOS-01',
        'SearchHandler::buildProductQueryArgs() excludes out-of-stock products when shop_hide_out_of_stock is enabled'
    );

    spvs_set_options(['shop_hide_out_of_stock' => '0']);
    $argsShownOos = SearchHandler::buildProductQueryArgs(['ریسه']);
    $shownJson    = json_encode($argsShownOos['meta_query'] ?? [], JSON_UNESCAPED_UNICODE) ?: '';
    spvs_assert(
        !str_contains($shownJson, 'outofstock'),
        'SRCH-OOS-02',
        'SearchHandler::buildProductQueryArgs() does not exclude out-of-stock products when shop_hide_out_of_stock is disabled'
    );
}

if (method_exists(SearchHandler::class, 'formatProductSearchPrice')) {
    // Product 201: purchasable, in stock, price 1,500,000, explicit true_sale = 'true'
    update_post_meta(201, 'true_sale', 'true');
    $prodNormal = new SpvsMockProduct(['id' => 201, 'price' => '1500000', 'purchasable' => true, 'in_stock' => true]);

    // Product 202: inquiry-only (true_sale = 'false') even though DB still holds _price = 2,500,000
    update_post_meta(202, 'true_sale', 'false');
    $prodInquiry = new SpvsMockProduct(['id' => 202, 'price' => '2500000', 'purchasable' => true, 'in_stock' => true]);

    // Product 203: out of stock, price 900,000
    update_post_meta(203, 'true_sale', 'true');
    $prodOos = new SpvsMockProduct(['id' => 203, 'price' => '900000', 'purchasable' => true, 'in_stock' => false]);

    // Product 204: variable product with range 1,200,000 - 2,400,000
    update_post_meta(204, 'true_sale', 'true');
    $prodVar = new SpvsMockProduct([
        'id'            => 204,
        'price'         => '1200000',
        'variable'      => true,
        'min_var_price' => '1200000',
        'max_var_price' => '2400000',
    ]);

    // Case A: shop_hide_prices = 1 -> hides all prices & returns configured fallback label
    spvs_set_options([
        'shop_hide_prices'     => '1',
        'shop_hide_price_text' => 'استعلام تلفنی',
        'shop_catalog_mode'    => '0',
    ]);
    $hiddenPriceLabel = SearchHandler::formatProductSearchPrice(201, $prodNormal);
    spvs_assert(
        $hiddenPriceLabel === 'استعلام تلفنی'
            && !str_contains($hiddenPriceLabel, '1')
            && !str_contains($hiddenPriceLabel, '۱')
            && !str_contains($hiddenPriceLabel, 'تومان'),
        'SRCH-PRC-01',
        'SearchHandler suppresses numeric price and uses shop_hide_price_text when shop_hide_prices is enabled'
    );

    // Case B: shop_catalog_mode = 1 -> suppresses numeric price cleanly
    spvs_set_options([
        'shop_hide_prices'  => '0',
        'shop_catalog_mode' => '1',
    ]);
    $catalogLabel = SearchHandler::formatProductSearchPrice(201, $prodNormal);
    spvs_assert(
        !str_contains($catalogLabel, '1') && !str_contains($catalogLabel, '۱') && !str_contains($catalogLabel, 'تومان'),
        'SRCH-PRC-02',
        'SearchHandler suppresses numeric price when shop_catalog_mode is enabled'
    );

    // Case C: Normal shop settings -> inquiry product & out-of-stock product must NOT leak numeric price
    spvs_set_options([
        'shop_hide_prices'          => '0',
        'shop_catalog_mode'         => '0',
        'shop_short_variable_price' => '1',
        'shop_variable_price_prefix' => 'از ',
    ]);
    $inquiryLabel = SearchHandler::formatProductSearchPrice(202, $prodInquiry);
    $oosLabel     = SearchHandler::formatProductSearchPrice(203, $prodOos);
    $normalLabel  = SearchHandler::formatProductSearchPrice(201, $prodNormal);
    $varLabel     = SearchHandler::formatProductSearchPrice(204, $prodVar);

    spvs_assert(
        !str_contains($inquiryLabel, '2') && !str_contains($inquiryLabel, '۲') && !str_contains($inquiryLabel, 'تومان'),
        'SRCH-PRC-03',
        'SearchHandler hides numeric price for inquiry-only (true_sale=false) products'
    );
    spvs_assert(
        !str_contains($oosLabel, '9') && !str_contains($oosLabel, '۹') && !str_contains($oosLabel, 'تومان'),
        'SRCH-PRC-04',
        'SearchHandler hides numeric purchase price for out-of-stock products'
    );
    spvs_assert(
        str_contains($normalLabel, 'تومان') && (str_contains($normalLabel, '1') || str_contains($normalLabel, '۱')),
        'SRCH-PRC-05',
        'SearchHandler displays formatted price with currency for purchasable in-stock products'
    );
    spvs_assert(
        str_contains($varLabel, 'از ') && str_contains($varLabel, 'تومان'),
        'SRCH-PRC-06',
        'SearchHandler formats variable range prices with prefix when min < max'
    );
}

// -----------------------------------------------------------------------------
// 2. Archive product template checks (hero slider price, OOS, price sliders, price sort)
// -----------------------------------------------------------------------------
$hasHeroPriceGuard = str_contains($archiveSrc, 'shop_hide_prices')
    && str_contains($archiveSrc, 'shop_catalog_mode')
    && (str_contains($archiveSrc, 'isSaleEnabled') || str_contains($archiveSrc, 'shouldShowArchiveSlidePrice') || str_contains($archiveSrc, 'shouldExposeProductPrice'));
spvs_assert(
    $hasHeroPriceGuard,
    'ARC-SLD-01',
    'archive-product.php guards category hero slider prices against shop_hide_prices, shop_catalog_mode, and ProductMetaboxes::isSaleEnabled'
);

spvs_assert(
    str_contains($archiveSrc, 'shop_hide_out_of_stock'),
    'ARC-OOS-01',
    'archive-product.php excludes out-of-stock products from category hero slider query when shop_hide_out_of_stock is enabled'
);

// Verify both desktop & mobile price slider blocks AND <noscript> max_price input are wrapped inside !$hidePriceControls / !$hidePrices && !$isCatalogMode
$rangeOccurrences = substr_count($archiveSrc, 'data-product-price-range="true"');
$priceGuardMatches = preg_match_all('/if\s*\(\s*!\$hidePriceControls\b|if\s*\(\s*!\$hidePrices\s*&&\s*!\$isCatalogMode\b/', $archiveSrc);
spvs_assert(
    $rangeOccurrences === 1 && $priceGuardMatches >= 4, // one shared filter panel (W4-2)
    'ARC-FLT-01',
    'archive-product.php gates desktop slider, mobile drawer slider, noscript max_price, and price sort options when prices/catalog mode disallow pricing'
);

// Check FilterHandler & ShopManager guard max_price / price sort when prices are hidden
spvs_assert(
    str_contains($filterSrc, 'shop_hide_prices') && method_exists(FilterHandler::class, 'sanitizeEffectivePriceFilters'),
    'FLT-PRC-01',
    'FilterHandler enforces shop_hide_prices & shop_catalog_mode to ignore max_price and price sort bypasses'
);

if (method_exists(FilterHandler::class, 'sanitizeEffectivePriceFilters')) {
    spvs_set_options(['shop_hide_prices' => '1', 'shop_catalog_mode' => '0']);
    $hiddenFilterRes = FilterHandler::sanitizeEffectivePriceFilters(5000000, 'price-asc');
    spvs_assert(
        ($hiddenFilterRes['max_price'] ?? -1) === 0 && ($hiddenFilterRes['sort'] ?? '') === 'default',
        'FLT-PRC-02',
        'FilterHandler::sanitizeEffectivePriceFilters disables max_price and price-asc when shop_hide_prices is active'
    );

    spvs_set_options(['shop_hide_prices' => '0', 'shop_catalog_mode' => '1']);
    $catFilterRes = FilterHandler::sanitizeEffectivePriceFilters(5000000, 'price-desc');
    spvs_assert(
        ($catFilterRes['max_price'] ?? -1) === 0 && ($catFilterRes['sort'] ?? '') === 'default',
        'FLT-PRC-03',
        'FilterHandler::sanitizeEffectivePriceFilters disables max_price and price-desc when shop_catalog_mode is active'
    );

    spvs_set_options(['shop_hide_prices' => '0', 'shop_catalog_mode' => '0']);
    $normalFilterRes = FilterHandler::sanitizeEffectivePriceFilters(5000000, 'price-desc');
    spvs_assert(
        ($normalFilterRes['max_price'] ?? 0) === 5000000 && ($normalFilterRes['sort'] ?? '') === 'price-desc',
        'FLT-PRC-04',
        'FilterHandler::sanitizeEffectivePriceFilters preserves max_price and price-desc in normal mode'
    );
}

// -----------------------------------------------------------------------------
// 3. Frontend live-filters.js handles hidden price slider & removed price sort gracefully
// -----------------------------------------------------------------------------
spvs_assert(
    str_contains($liveJsSrc, 'priceSliders.length > 0') || str_contains($liveJsSrc, 'hasPriceSlider'),
    'JS-FLT-01',
    'live-filters.js ignores stale URL max_price when price sliders are hidden from DOM'
);

echo "\n=================================================================\n";
printf("  TOTAL: %d PASSED / %d FAILED\n", $pass, $fail);
echo "=================================================================\n\n";

exit($fail > 0 ? 1 : 0);
