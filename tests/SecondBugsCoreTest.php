<?php
/**
 * Regression Tests for Second Audit Core/Security Bugs (CORE-01 .. CORE-22).
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$passed = 0;
$failed = 0;

$assertCore = static function (bool $cond, string $id, string $msg) use (&$passed, &$failed): void {
    if ($cond) {
        $passed++;
        echo " [PASS] {$id}: {$msg}\n";
    } else {
        $failed++;
        echo " [FAIL] {$id}: {$msg}\n";
    }
};

$rootDir = dirname(__DIR__);

// -----------------------------------------------------------------------------
// CORE-01: FormHandler::handleInquirySubmit() enforces auth & city for product_id > 0
// -----------------------------------------------------------------------------
$formHandlerSrc = file_get_contents($rootDir . '/inc/Forms/FormHandler.php') ?: '';
$assertCore(
    // #40: the rule also applies when a product is named; both original conditions must remain.
    str_contains($formHandlerSrc, '$requiresAuthAndCity = ($productId > 0 || $inquirySource === \'product_modal\' || $this->getPostText(\'product\') !== \'\');')
    && str_contains($formHandlerSrc, 'if ($requiresAuthAndCity && !is_user_logged_in())')
    && str_contains($formHandlerSrc, 'if ($requiresAuthAndCity && empty($city))'),
    'CORE-01',
    'FormHandler::handleInquirySubmit() enforces login and city whenever product_id > 0 or inquiry_source === product_modal'
);

// -----------------------------------------------------------------------------
// CORE-02: es_get_client_ip() fail-closed on empty REMOTE_ADDR, right-to-left XFF, gated CF header
// -----------------------------------------------------------------------------
unset($_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_CF_CONNECTING_IP'], $_SERVER['HTTP_X_REAL_IP'], $_SERVER['HTTP_X_FORWARDED_FOR']);
$_SERVER['HTTP_X_FORWARDED_FOR']  = '198.51.100.77';
$_SERVER['HTTP_CF_CONNECTING_IP'] = '198.51.100.88';
$assertCore(
    es_get_client_ip() === '',
    'CORE-02a',
    'es_get_client_ip() fails closed when REMOTE_ADDR is empty'
);

$_SERVER['REMOTE_ADDR']           = '127.0.0.1';
$_SERVER['HTTP_CF_CONNECTING_IP'] = '198.51.100.88';
$_SERVER['HTTP_X_FORWARDED_FOR']  = '203.0.113.1, 198.51.100.99, 10.0.0.2';
$assertCore(
    es_get_client_ip() === '198.51.100.99',
    'CORE-02b',
    'es_get_client_ip() ignores unverified CF-Connecting-IP and reads X-Forwarded-For right-to-left skipping private IPs'
);

$cfCb = static fn(): bool => true;
add_filter('es_trust_cloudflare_header', $cfCb);
$cfResolved = es_get_client_ip();
if (function_exists('remove_filter')) {
    remove_filter('es_trust_cloudflare_header', $cfCb);
}
$assertCore(
    $cfResolved === '198.51.100.88',
    'CORE-02c',
    'es_get_client_ip() accepts CF-Connecting-IP when es_trust_cloudflare_header filter returns true'
);
unset($_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_CF_CONNECTING_IP'], $_SERVER['HTTP_X_REAL_IP'], $_SERVER['HTTP_X_FORWARDED_FOR']);

// -----------------------------------------------------------------------------
// CORE-03: ThemeUpdater SHA-256 & package verification is fail-closed
// -----------------------------------------------------------------------------
$updaterSrc = str_replace("\r\n", "\n", file_get_contents($rootDir . '/inc/Core/ThemeUpdater.php') ?: '');
$assertCore(
    str_contains($updaterSrc, "new \\WP_Error(\n                'es_package_mismatch'")
    && str_contains($updaterSrc, "new \\WP_Error(\n                'es_checksum_missing'")
    && str_contains($updaterSrc, "new \\WP_Error(\n                'es_checksum_fetch_failed'")
    && str_contains($updaterSrc, "new \\WP_Error(\n                'es_checksum_invalid'"),
    'CORE-03',
    'ThemeUpdater::handlePrivatePackageDownload() fails closed on package mismatch, checksum fetch failure, and invalid checksum'
);

// -----------------------------------------------------------------------------
// CORE-04: ThemeUpdater Multisite-aware options, transients, and upgrade URL
// -----------------------------------------------------------------------------
$assertCore(
    str_contains($updaterSrc, 'get_site_option(')
    && str_contains($updaterSrc, 'update_site_option(')
    && str_contains($updaterSrc, 'delete_site_option(')
    && str_contains($updaterSrc, 'get_site_transient(')
    && str_contains($updaterSrc, 'set_site_transient(')
    && str_contains($updaterSrc, 'delete_site_transient($transient)')
    && str_contains($updaterSrc, 'network_admin_url(')
    && str_contains($updaterSrc, "current_user_can('update_themes')"),
    'CORE-04',
    'ThemeUpdater uses site options/transients and network_admin_url with update_themes capability check in Multisite'
);

// -----------------------------------------------------------------------------
// CORE-05: DeBloat::hasElementorThemeBuilderParts() uses es_elementor_has_location()
// -----------------------------------------------------------------------------
$debloatSrc = file_get_contents($rootDir . '/inc/Core/DeBloat.php') ?: '';
$assertCore(
    str_contains($debloatSrc, "function_exists('es_elementor_has_location')")
    && str_contains($debloatSrc, 'es_elementor_has_location($location)')
    && !str_contains($debloatSrc, 'get_documents_for_location'),
    'CORE-05',
    'DeBloat::hasElementorThemeBuilderParts() delegates to es_elementor_has_location() instead of nonexistent Documents_Manager method'
);

// -----------------------------------------------------------------------------
// CORE-06: ThemeUpdater zipball Accept header, HTTPS redirect validation, file_put_contents check
// -----------------------------------------------------------------------------
$updaterSrc = str_replace("\r\n", "\n", file_get_contents($rootDir . '/inc/Core/ThemeUpdater.php') ?: '');
$assertCore(
    str_contains($updaterSrc, "str_contains(\$assetUrl, '/zipball/')")
    && str_contains($updaterSrc, 'normalizeHttpsRedirectUrl(')
    && str_contains($updaterSrc, 'wp_safe_remote_get')
    && str_contains($updaterSrc, '$written !== false'),
    'CORE-06',
    'ThemeUpdater handles zipball Accept header, normalizes/validates HTTPS redirects, uses wp_safe_remote_get, and checks file_put_contents'
);

// -----------------------------------------------------------------------------
// CORE-07: FormHandler guards $_POST string fields against array TypeError
// -----------------------------------------------------------------------------
$formHandlerSrc = file_get_contents($rootDir . '/inc/Forms/FormHandler.php') ?: '';
$assertCore(
    str_contains($formHandlerSrc, 'private function getPostEmail(string $key): string')
    && str_contains($formHandlerSrc, 'private function getPostUrl(string $key): string')
    && str_contains($formHandlerSrc, '!isset($_POST[$key]) || !is_string($_POST[$key])'),
    'CORE-07',
    'FormHandler guards $_POST text, textarea, email, and page_url fields with is_string() to prevent TypeError on array payloads'
);

// -----------------------------------------------------------------------------
// CORE-08: ThemeUpdater accepts null $package and WP_Error $source without TypeError
// -----------------------------------------------------------------------------
$updaterObj = new \ErfanSanat\Theme\Core\ThemeUpdater();
$dlNull     = $updaterObj->handlePrivatePackageDownload(false, null, new \stdClass());
$errSource  = new \WP_Error('test_err', 'fail');
$normErr    = $updaterObj->normalizeSourceDirectory($errSource, '', new \stdClass(), []);
$assertCore(
    $dlNull === false && $normErr === $errSource,
    'CORE-08',
    'ThemeUpdater::handlePrivatePackageDownload() and normalizeSourceDirectory() handle null $package and WP_Error $source without TypeError'
);

// -----------------------------------------------------------------------------
// CORE-09: DeBloat::dashiconsInUse() inspects active queue + recursive deps, not all registered
// -----------------------------------------------------------------------------
$debloatSrc = file_get_contents($rootDir . '/inc/Core/DeBloat.php') ?: '';
$assertCore(
    str_contains($debloatSrc, 'queueDependsOnDashicons(')
    && str_contains($debloatSrc, '$dependencies->queue')
    && !str_contains($debloatSrc, '$styles->registered ?? []'),
    'CORE-09',
    'DeBloat::dashiconsInUse() checks active queue handles and recursive dependencies instead of all registered styles/scripts'
);

// -----------------------------------------------------------------------------
// CORE-10: FontManager::sanitizeCustomFonts() and handleFontUpload() preserve unicode_range
// -----------------------------------------------------------------------------
$sanitizedFonts = \ErfanSanat\Theme\Core\FontManager::sanitizeCustomFonts([
    [
        'slug'          => 'test-iran',
        'label'         => 'تست ایران',
        'family'        => 'TestIran',
        'mode'          => 'variable',
        'unicode_range' => 'U+0600-06FF, U+FB50-FDFF',
        'files'         => [
            'variable' => [
                'woff2' => 'uploads/erfan-sanat-fonts/test-iran/test-iran-variable.woff2',
            ],
        ],
    ],
]);
$assertCore(
    count($sanitizedFonts) === 1
    && ($sanitizedFonts[0]['unicode_range'] ?? '') === 'U+0600-06FF, U+FB50-FDFF',
    'CORE-10',
    'FontManager::sanitizeCustomFonts() preserves valid unicode_range for @font-face subsetting'
);

// -----------------------------------------------------------------------------
// CORE-11: FontManager::resetDeletedFontReferences() includes root font_family key
// -----------------------------------------------------------------------------
$fontManagerSrc = file_get_contents($rootDir . '/inc/Core/FontManager.php') ?: '';
$assertCore(
    str_contains($fontManagerSrc, "\$key !== 'font_family' && !str_ends_with((string) \$key, '_font_family')"),
    'CORE-11',
    'FontManager::resetDeletedFontReferences() resets primary font_family key in addition to *_font_family keys'
);

// -----------------------------------------------------------------------------
// CORE-12: FontManager stages uploaded font files to .tmp before replacing live files
// -----------------------------------------------------------------------------
$fontManagerSrc = file_get_contents($rootDir . '/inc/Core/FontManager.php') ?: '';
$assertCore(
    str_contains($fontManagerSrc, "\$stagePath    = \$destPath . '.tmp';")
    && str_contains($fontManagerSrc, '@rename($stage, $dest)')
    && str_contains($fontManagerSrc, '@unlink($stage)'),
    'CORE-12',
    'FontManager stages uploaded font weights to .tmp and only promotes them on full validation success'
);

// -----------------------------------------------------------------------------
// CORE-13: es_persian_date('now') uses UTC timestamp so wp_date() doesn't double-apply offset
// -----------------------------------------------------------------------------
$helpersSrc = file_get_contents($rootDir . '/inc/Helpers.php') ?: '';
$assertCore(
    str_contains($helpersSrc, "current_time('timestamp', true)")
    && !str_contains($helpersSrc, "current_time('timestamp')"),
    'CORE-13',
    "es_persian_date('now') uses UTC timestamp via current_time('timestamp', true) before wp_date()"
);

// -----------------------------------------------------------------------------
// CORE-14: FilterHandler::queryMatchingProducts() ignores non-purchasable prices in price sort
// -----------------------------------------------------------------------------
$filterHandlerSrc = file_get_contents($rootDir . '/inc/Ajax/FilterHandler.php') ?: '';
$assertCore(
    str_contains($filterHandlerSrc, "(!empty(\$a['purchasable']) && \$a['price'] > 0) ? \$a['price'] : PHP_INT_MAX")
    && str_contains($filterHandlerSrc, "(!empty(\$a['purchasable']) && \$a['price'] > 0) ? \$a['price'] : -1"),
    'CORE-14',
    'FilterHandler price-asc and price-desc sorting excludes non-purchasable items and places them at the end'
);

// -----------------------------------------------------------------------------
// CORE-15: FilterHandler::init() hooks variation, term, and sales events for cache invalidation
// -----------------------------------------------------------------------------
$filterHandlerSrc = file_get_contents($rootDir . '/inc/Ajax/FilterHandler.php') ?: '';
$assertCore(
    str_contains($filterHandlerSrc, 'woocommerce_save_product_variation')
    && str_contains($filterHandlerSrc, 'woocommerce_delete_product_variation')
    && str_contains($filterHandlerSrc, 'woocommerce_recorded_sales')
    && str_contains($filterHandlerSrc, 'delete_product_cat')
    && str_contains($filterHandlerSrc, 'set_object_terms')
    && str_contains($filterHandlerSrc, 'edited_pa_ip')
    && str_contains($filterHandlerSrc, 'edited_pa_ip-rating')
    && str_contains($filterHandlerSrc, 'edited_pa_voltage'),
    'CORE-15',
    'FilterHandler::init() invalidates product filter cache on variations, term assignments/edits/deletes, and recorded sales'
);

// -----------------------------------------------------------------------------
// CORE-16: SearchHandler::handleLiveSearch() rejects $_GET['nonce'] query string leakage
// -----------------------------------------------------------------------------
$searchHandlerSrc = file_get_contents($rootDir . '/inc/Ajax/SearchHandler.php') ?: '';
$assertCore(
    !str_contains($searchHandlerSrc, "\$_GET['nonce']")
    && str_contains($searchHandlerSrc, "\$_POST['nonce']"),
    'CORE-16',
    'SearchHandler::handleLiveSearch() reads nonce from POST/header only and no longer accepts $_GET[nonce]'
);

// -----------------------------------------------------------------------------
// CORE-17: ThemeUpdater::getCurrentThemeVersion() prioritizes $checkedMap[$slug] and wp_get_theme($slug)
// -----------------------------------------------------------------------------
$verMethod = new \ReflectionMethod(\ErfanSanat\Theme\Core\ThemeUpdater::class, 'getCurrentThemeVersion');
$verMethod->setAccessible(true);
$checkedWins = $verMethod->invoke(null, ['ese-new-theme' => '9.9.9'], 'ese-new-theme');
$updaterSrc  = file_get_contents($rootDir . '/inc/Core/ThemeUpdater.php') ?: '';
$assertCore(
    $checkedWins === '9.9.9' && str_contains($updaterSrc, 'wp_get_theme($slug)'),
    'CORE-17',
    'ThemeUpdater::getCurrentThemeVersion() checks $checkedMap[$slug] and wp_get_theme($slug) before ERFAN_SANAT_VERSION'
);

// -----------------------------------------------------------------------------
// CORE-18: FontManager::isVazirmatnUsed() decodes JSON rules and respects enabled flag
// -----------------------------------------------------------------------------
$jsonEnabled = json_encode([
    ['enabled' => '1', 'selector' => '.hero-title', 'font_family' => 'Vazirmatn'],
]);
$jsonDisabled = json_encode([
    ['enabled' => '0', 'selector' => '.hero-title', 'font_family' => 'Vazirmatn'],
]);
$assertCore(
    \ErfanSanat\Theme\Core\FontManager::isVazirmatnUsed([
        'font_family'       => 'system',
        'custom_font_rules' => $jsonEnabled,
    ]) === true
    && \ErfanSanat\Theme\Core\FontManager::isVazirmatnUsed([
        'font_family'       => 'system',
        'custom_font_rules' => $jsonDisabled,
    ]) === false,
    'CORE-18',
    'FontManager::isVazirmatnUsed() parses JSON custom_font_rules and ignores disabled rules'
);

// -----------------------------------------------------------------------------
// CORE-19: DeBloat::disableEmojisDnsPrefetch() handles array hints & modern emoji URLs
// -----------------------------------------------------------------------------
$debloatObj   = new \ErfanSanat\Theme\Core\DeBloat();
$filteredUrls = $debloatObj->disableEmojisDnsPrefetch(
    [
        'https://fonts.example.test',
        ['href' => 'https://cdn.example.test', 'crossorigin' => 'anonymous'],
        'https://s.w.org/images/core/emoji/15.0.3/svg/',
        ['href' => 'https://s.w.org/images/core/emoji/2/svg/'],
    ],
    'dns-prefetch'
);
$assertCore(
    count($filteredUrls) === 2
    && $filteredUrls[0] === 'https://fonts.example.test'
    && is_array($filteredUrls[1])
    && $filteredUrls[1]['href'] === 'https://cdn.example.test',
    'CORE-19',
    'DeBloat::disableEmojisDnsPrefetch() filters string and array emoji hints without PHP 8.2 Array to string conversion warnings'
);

// -----------------------------------------------------------------------------
// CORE-20: FilterHandler::buildThemePaginationHtml() uses esc_url_raw() for paginate_links base
// -----------------------------------------------------------------------------
$filterHandlerSrc = file_get_contents($rootDir . '/inc/Ajax/FilterHandler.php') ?: '';
$assertCore(
    str_contains($filterHandlerSrc, "'base'      => esc_url_raw(add_query_arg('paged', '%#%', \$targetBase))"),
    'CORE-20',
    'FilterHandler::buildThemePaginationHtml() uses esc_url_raw() instead of esc_url() for paginate_links base'
);

// -----------------------------------------------------------------------------
// CORE-21: SearchHandler::buildProductQueryArgs() only excludes exclude-from-search
// -----------------------------------------------------------------------------
$searchHandlerSrc = file_get_contents($rootDir . '/inc/Ajax/SearchHandler.php') ?: '';
$assertCore(
    str_contains($searchHandlerSrc, "\$visIds['exclude-from-search']")
    && !str_contains($searchHandlerSrc, "\$visIds['exclude-from-catalog']"),
    'CORE-21',
    'SearchHandler::buildProductQueryArgs() only filters exclude-from-search so search-only products remain visible'
);

// -----------------------------------------------------------------------------
// CORE-22: CartHandler::renderCartItemsList() resolves parent ID for variation categories
// -----------------------------------------------------------------------------
$cartHandlerSrc = file_get_contents($rootDir . '/inc/Ajax/CartHandler.php') ?: '';
$assertCore(
    str_contains($cartHandlerSrc, "method_exists(\$_product, 'is_type') && \$_product->is_type('variation')")
    && str_contains($cartHandlerSrc, '$_product->get_parent_id()'),
    'CORE-22',
    'CartHandler::renderCartItemsList() resolves parent product ID for variation product_cat terms'
);

echo "\nSummary: {$passed} passed, {$failed} failed.\n";
exit($failed > 0 ? 1 : 0);
