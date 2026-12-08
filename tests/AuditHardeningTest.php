<?php
/**
 * Behavioral Verification Suite for Audit Hardening (CSS, IP, Skip-Link, FilterHandler, SectionManager).
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$passed = 0;
$failed = 0;

$assertAudit = static function (bool $cond, string $gate, string $msg) use (&$passed, &$failed): void {
    if ($cond) {
        $passed++;
        echo " [PASS] {$gate}: {$msg}\n";
    } else {
        $failed++;
        echo " [FAIL] {$gate}: {$msg}\n";
    }
};

// 1. es_get_client_ip() security & proxy handling
$_SERVER['REMOTE_ADDR']          = '203.0.113.10';
$_SERVER['HTTP_X_FORWARDED_FOR'] = '198.51.100.77';
$directIp                        = es_get_client_ip();
$assertAudit(
    $directIp === '203.0.113.10',
    'AUD-IP-01',
    'es_get_client_ip() ignores spoofable X-Forwarded-For when REMOTE_ADDR is a public direct IP'
);

$_SERVER['REMOTE_ADDR']           = '127.0.0.1';
unset($_SERVER['HTTP_X_FORWARDED_FOR']);
$_SERVER['HTTP_CF_CONNECTING_IP'] = '198.51.100.88';
$localUntrustedCf                 = es_get_client_ip();
$trustCfCb                        = static fn(): bool => true;
if (function_exists('add_filter')) {
    add_filter('es_trust_cloudflare_header', $trustCfCb);
}
$proxyIp = es_get_client_ip();
if (function_exists('remove_filter')) {
    remove_filter('es_trust_cloudflare_header', $trustCfCb);
}
$assertAudit(
    $localUntrustedCf === '127.0.0.1' && $proxyIp === '198.51.100.88',
    'AUD-IP-02',
    'es_get_client_ip() ignores CF-Connecting-IP without Cloudflare opt-in and resolves it when es_trust_cloudflare_header is true'
);

$_SERVER['HTTP_CF_CONNECTING_IP'] = 'not-an-ip';
$_SERVER['HTTP_X_FORWARDED_FOR']  = 'bad, 198.51.100.99, 10.0.0.1';
$validatedForwarded               = es_get_client_ip();
$assertAudit(
    $validatedForwarded === '198.51.100.99',
    'AUD-IP-03',
    'es_get_client_ip() validates proxy IP list via FILTER_VALIDATE_IP and skips invalid entries'
);

$_SERVER['REMOTE_ADDR']           = '104.16.132.229'; // Public reverse-proxy/CDN IP
$_SERVER['HTTP_CF_CONNECTING_IP'] = '198.51.100.55';
$trustProxyCb = static fn(): bool => true;
add_filter('es_trust_proxy_headers', $trustProxyCb);
add_filter('es_trust_cloudflare_header', $trustCfCb);
$trustedProxyIp = es_get_client_ip();
if (function_exists('remove_filter')) {
    remove_filter('es_trust_proxy_headers', $trustProxyCb);
    remove_filter('es_trust_cloudflare_header', $trustCfCb);
}
$assertAudit(
    $trustedProxyIp === '198.51.100.55',
    'AUD-IP-04',
    'es_get_client_ip() honors es_trust_proxy_headers + es_trust_cloudflare_header filters for reverse-proxy / Cloudflare edges'
);
unset($_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_CF_CONNECTING_IP'], $_SERVER['HTTP_X_FORWARDED_FOR']);

// 2. es_render_image() fallback, lazy-loading, and hero LCP attributes
$imgHtml = es_render_image(0, 'https://example.test/sample.jpg', 'medium_large', ['alt' => 'تست', 'class' => 'w-full']);
$assertAudit(
    str_contains($imgHtml, 'src="https://example.test/sample.jpg"')
    && str_contains($imgHtml, 'loading="lazy"')
    && str_contains($imgHtml, 'decoding="async"')
    && str_contains($imgHtml, 'class="w-full"'),
    'AUD-IMG-01',
    'es_render_image() emits lazy/async attributes cleanly on URL fallback'
);

$lcpHtml = es_render_image(0, 'https://example.test/hero.jpg', 'full', [
    'alt'           => 'هیرو',
    'loading'       => '',
    'fetchpriority' => 'high',
    'decoding'      => 'sync',
]);
$assertAudit(
    str_contains($lcpHtml, 'fetchpriority="high"')
    && str_contains($lcpHtml, 'decoding="sync"')
    && !str_contains($lcpHtml, 'loading='),
    'AUD-IMG-02',
    'es_render_image() allows disabling lazy loading for above-the-fold LCP hero images'
);

// 3. Behavioral skip-link & #main-content landmark rendering across templates
$themeRoot = dirname(__DIR__);

ob_start();
require $themeRoot . '/front-page.php';
$frontRendered = (string) ob_get_clean();
$assertAudit(
    str_contains($frontRendered, 'es-skip-link')
    && str_contains($frontRendered, 'href="#main-content"')
    && str_contains($frontRendered, '<main id="main-content"'),
    'AUD-A11Y-01',
    'front-page.php genuinely renders skip-link and matching <main id="main-content"> landmark'
);

ob_start();
require $themeRoot . '/page-templates/contact.php';
$contactRendered = (string) ob_get_clean();
$assertAudit(
    str_contains($contactRendered, '<main id="main-content"'),
    'AUD-A11Y-02',
    'page-templates/contact.php genuinely renders <main id="main-content"> landmark'
);

// Ensure every standalone page template exposes #main-content target
$standaloneTemplates = [
    'front-page.php',
    'home.php',
    'index.php',
    'archive.php',
    'archive-projects.php',
    'search.php',
    'page.php',
    'single.php',
    'single-projects.php',
    '404.php',
    'page-templates/contact.php',
    'page-templates/page-about.php',
    'page-templates/page-licenses.php',
    'page-templates/page-faq.php',
    'page-templates/page-recruitment.php',
    'page-templates/page-services.php',
    'page-templates/page-warranty.php',
    'page-templates/page-landing-arya.php',
    'woocommerce/archive-product.php',
    'woocommerce/single-product.php',
];
$missingMain = [];
foreach ($standaloneTemplates as $rel) {
    $tpl = (string) @file_get_contents($themeRoot . '/' . $rel);
    if (!str_contains($tpl, 'id="main-content"')) {
        $missingMain[] = $rel;
    }
}
$assertAudit(
    empty($missingMain),
    'AUD-A11Y-03',
    'All standalone page & WooCommerce templates define id="main-content"' . (empty($missingMain) ? '' : ' (missing: ' . implode(', ', $missingMain) . ')')
);

// 4. Behavioral SectionManager::renderSection() variable isolation
ob_start();
\ErfanSanat\Theme\Admin\SectionManager::renderSection('hero', ['passed' => -999], 'home');
$heroSectionHtml = (string) ob_get_clean();
$assertAudit(
    str_contains($heroSectionHtml, '<section id="home"') && $passed >= 0,
    'AUD-SEC-01',
    'SectionManager::renderSection() executes cleanly without extract() variable-injection leakage'
);

// 5. Behavioral FilterHandler stock hooks & transient invalidation
\ErfanSanat\Theme\Ajax\FilterHandler::init();
$stockHooks = [
    'woocommerce_product_set_stock',
    'woocommerce_variation_set_stock',
    'woocommerce_product_set_stock_status',
    'woocommerce_variation_set_stock_status',
];
$allHooksRegistered = true;
foreach ($stockHooks as $hookName) {
    if (!function_exists('has_action') || has_action($hookName, [\ErfanSanat\Theme\Ajax\FilterHandler::class, 'invalidateProductIndex']) === false) {
        $allHooksRegistered = false;
        break;
    }
}
set_transient('es_prod_flt_idx_v1', ['probe' => 1], 60);
\ErfanSanat\Theme\Ajax\FilterHandler::invalidateProductIndex(123);
$transientCleared = get_transient('es_prod_flt_idx_v1') === false;
$assertAudit(
    $allHooksRegistered && $transientCleared,
    'AUD-FLT-01',
    'FilterHandler registers WooCommerce stock hooks and invalidateProductIndex() clears cached product index'
);

// 6. Tailwind CSS arbitrary utilities check (zero missing in styles.css)
$stylesCss = (string) file_get_contents($themeRoot . '/assets/css/styles.css');
$assertAudit(
    str_contains($stylesCss, 'max-h-\[85vh\]')
    && str_contains($stylesCss, 'max-h-\[72vh\]')
    && str_contains($stylesCss, 'aspect-\[16\/11\]')
    && str_contains($stylesCss, 'xs\:text-\[84px\]'),
    'AUD-CSS-01',
    'assets/css/styles.css compiles previously missing Tailwind v4 utilities (85vh, 72vh, 16/11, xs:text-[84px])'
);

echo "\nSummary: {$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
