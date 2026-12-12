<?php
/**
 * Security Regression Tests for WooCommerce Transactional Page Integrity.
 *
 * Ensures frozen Elementor HTML snapshots (containing customer/admin PII,
 * account greetings, billing fields, or session nonces) can never leak on
 * My Account, Checkout, or Cart via frontend templates, the_content,
 * excerpts, MetaManager descriptions, REST API, oEmbed, search, or caches.
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use ErfanSanat\Theme\Admin\ElementorDiagnosticsFixer;
use ErfanSanat\Theme\Integrations\Elementor;
use ErfanSanat\Theme\SEO\MetaManager;
use ErfanSanat\Theme\WooCommerce\TransactionalPageGuard;

$passed = 0;
$failed = 0;

function tps_assert(bool $cond, string $label, string $detail = ''): void {
    global $passed, $failed;
    if ($cond) {
        $passed++;
        echo " [PASS] {$label}\n";
    } else {
        $failed++;
        echo " [FAIL] {$label}" . ($detail !== '' ? " — {$detail}" : '') . "\n";
    }
}

echo "=== Running Transactional Page Security Regression Suite ===\n\n";

$themeDir = dirname(__DIR__);

// Exact frozen Elementor My Account snapshot pattern from bug report & backup
$leakedMyAccountHtml = '<div class="elementor-element elementor-widget-woocommerce-my-account">'
    . '<div class="woocommerce"><nav class="woocommerce-MyAccount-navigation" aria-label="برگه های حساب کاربری">'
    . '<ul><li class="woocommerce-MyAccount-navigation-link woocommerce-MyAccount-navigation-link--customer-logout">'
    . '<a href="https://new.erfansanat.com/my-account/customer-logout/?_wpnonce=68dcfbb8b6">خروج</a></li></ul></nav>'
    . '<div class="woocommerce-MyAccount-content"><p>سلام <strong>رضا جنترانی</strong> '
    . '(<strong>رضا جنترانی</strong> نیستید؟ <a href="https://new.erfansanat.com/wp-login.php?action=logout'
    . '&redirect_to=https%3A%2F%2Ferfansanat.com%2Fmy-account%2F%3Felementor_wc_logout%3Dtrue'
    . '%26elementor_my_account_redirect%3Dhttps%3A%2F%2Ferfansanat.com%2Fmy-account%2F&_wpnonce=268e1ff8d7">'
    . 'خارج شوید</a>)</p></div></div></div>';

// Frozen Checkout snapshot pattern observed in post 14920
$leakedCheckoutHtml = '<form name="checkout" method="post" class="checkout woocommerce-checkout">'
    . '<div class="woocommerce-billing-fields">'
    . '<input type="text" name="billing_first_name" value="رضا" />'
    . '<input type="text" name="billing_last_name" value="جنترانی" />'
    . '<input type="tel" name="billing_phone" value="09368854045" />'
    . '<input type="email" name="billing_email" value="pchreza@gmail.com" />'
    . '</div><input type="hidden" id="woocommerce-process-checkout-nonce" name="woocommerce-process-checkout-nonce" value="3d35bdbd89" />'
    . '</form>';

// -----------------------------------------------------------------------------
// 1. Offline Snapshot Detection & Sanitization Unit Tests
// -----------------------------------------------------------------------------
tps_assert(
    TransactionalPageGuard::containsLeakedSnapshotMarkup($leakedMyAccountHtml),
    'Detects frozen My Account Elementor HTML with nonces and logout links'
);
tps_assert(
    TransactionalPageGuard::isCorruptedTransactionalContent($leakedMyAccountHtml, 'myaccount'),
    'Flags frozen My Account HTML as corrupted content'
);
tps_assert(
    TransactionalPageGuard::sanitizeContentForPage($leakedMyAccountHtml, 'myaccount') === '[woocommerce_my_account]',
    'Sanitizes leaked My Account snapshot to canonical shortcode'
);

tps_assert(
    TransactionalPageGuard::containsLeakedSnapshotMarkup($leakedCheckoutHtml),
    'Detects frozen Checkout HTML with customer billing fields and nonce'
);
tps_assert(
    TransactionalPageGuard::isCorruptedTransactionalContent($leakedCheckoutHtml, 'checkout'),
    'Flags frozen Checkout HTML as corrupted content'
);
tps_assert(
    TransactionalPageGuard::sanitizeContentForPage($leakedCheckoutHtml, 'checkout') === '[woocommerce_checkout]',
    'Sanitizes leaked Checkout snapshot to canonical shortcode'
);

tps_assert(
    TransactionalPageGuard::isCorruptedTransactionalContent('', 'cart')
        && TransactionalPageGuard::sanitizeContentForPage('', 'cart') === '[woocommerce_cart]',
    'Restores empty Cart content to [woocommerce_cart]'
);
tps_assert(
    TransactionalPageGuard::isCorruptedTransactionalContent('<p>محتوای استاتیک بدون شورت‌کد</p>', 'myaccount'),
    'Flags transactional content missing dynamic shortcode or WC block'
);

tps_assert(
    !TransactionalPageGuard::isCorruptedTransactionalContent('[woocommerce_my_account]', 'myaccount'),
    'Accepts canonical [woocommerce_my_account] shortcode'
);
tps_assert(
    !TransactionalPageGuard::isCorruptedTransactionalContent('[woocommerce_my_account]<h1 class="acc-extra-h1">تیتر اضافی</h1>', 'myaccount'),
    'Preserves valid [woocommerce_my_account] paired with benign heading markup'
);
tps_assert(
    !TransactionalPageGuard::isCorruptedTransactionalContent('[woocommerce_checkout]', 'checkout')
        && !TransactionalPageGuard::isCorruptedTransactionalContent('[woocommerce_cart]', 'cart')
        && !TransactionalPageGuard::isCorruptedTransactionalContent('<!-- wp:woocommerce/cart --><div class="wp-block-woocommerce-cart"></div><!-- /wp:woocommerce/cart -->', 'cart'),
    'Accepts canonical checkout/cart shortcodes and WooCommerce blocks without leak markers'
);

// -----------------------------------------------------------------------------
// 2. Post-render Safety Verification & REST Library Scrubber
// -----------------------------------------------------------------------------
if (function_exists('wp_set_current_user')) {
    wp_set_current_user(0);
}

tps_assert(
    TransactionalPageGuard::isRenderedAccountOutputUnsafe(''),
    'Empty My Account output flagged unsafe'
);
tps_assert(
    TransactionalPageGuard::isRenderedAccountOutputUnsafe('[woocommerce_my_account]'),
    'Unprocessed My Account shortcode flagged unsafe'
);
tps_assert(
    TransactionalPageGuard::isRenderedAccountOutputUnsafe('<div class="woocommerce"><a href="?elementor_wc_logout=true">exit</a></div>'),
    'elementor_wc_logout link flagged unsafe in My Account output'
);
tps_assert(
    TransactionalPageGuard::isRenderedAccountOutputUnsafe('<div class="es-myaccount-container"><nav class="woocommerce-MyAccount-navigation"></nav></div>'),
    'Authenticated My Account markup flagged unsafe when user is logged out'
);
tps_assert(
    !TransactionalPageGuard::isRenderedAccountOutputUnsafe('<section class="ese-auth-page"><form><input type="text" /></form></section>'),
    'Guest login/register UI passes My Account output safety check when logged out'
);

$fakeLibResp = (object) [
    'data' => [
        'content' => ['rendered' => $leakedMyAccountHtml, 'raw' => $leakedMyAccountHtml],
        'excerpt' => ['rendered' => '<p>سلام رضا جنترانی</p>'],
    ],
];
$fakeLibPost = (object) [
    'ID'           => 999999,
    'post_type'    => 'elementor_library',
    'post_content' => $leakedMyAccountHtml,
];
$filteredLibResp = TransactionalPageGuard::filterRestLibraryResponse($fakeLibResp, $fakeLibPost, null);
tps_assert(
    is_object($filteredLibResp)
        && ($filteredLibResp->data['content']['rendered'] ?? 'non-empty') === ''
        && !isset($filteredLibResp->data['content']['raw'])
        && ($filteredLibResp->data['excerpt']['rendered'] ?? 'non-empty') === '',
    'Scrubs leaked nonces/logout snapshots from elementor_library REST payloads for guests'
);

// -----------------------------------------------------------------------------
// 3. Structural Defense-in-Depth Checks Across Templates & Core Classes
// -----------------------------------------------------------------------------
$themePhp  = (string) file_get_contents($themeDir . '/inc/Core/Theme.php');
$pagePhp   = (string) file_get_contents($themeDir . '/page.php');
$indexPhp  = (string) file_get_contents($themeDir . '/index.php');
$metaPhp   = (string) file_get_contents($themeDir . '/inc/SEO/MetaManager.php');
$myAccPhp  = (string) file_get_contents($themeDir . '/woocommerce/myaccount/my-account.php');
$dashPhp   = (string) file_get_contents($themeDir . '/woocommerce/myaccount/dashboard.php');
$navPhp    = (string) file_get_contents($themeDir . '/woocommerce/myaccount/navigation.php');
$elemPhp   = (string) file_get_contents($themeDir . '/inc/Integrations/Elementor.php');
$fixerPhp  = (string) file_get_contents($themeDir . '/inc/Admin/ElementorDiagnosticsFixer.php');

tps_assert(
    str_contains($themePhp, 'TransactionalPageGuard::init()'),
    'Theme::boot() registers TransactionalPageGuard'
);
tps_assert(
    str_contains($pagePhp, 'TransactionalPageGuard::renderCurrentAccountContent()')
        && str_contains($pagePhp, 'elementor_protect_managed_pages'),
    'page.php protects WC core pages and renders account via TransactionalPageGuard'
);
tps_assert(
    str_contains($indexPhp, 'TransactionalPageGuard::renderCurrentAccountContent()')
        && str_contains($indexPhp, 'elementor_protect_managed_pages'),
    'index.php enforces identical WC core and My Account guard'
);
tps_assert(
    str_contains($metaPhp, 'resolveTransactionalPageType'),
    'MetaManager skips reading raw transactional post_content for meta descriptions'
);
tps_assert(
    str_contains($myAccPhp, 'is_user_logged_in()') && str_contains($myAccPhp, 'form-login.php'),
    'woocommerce/myaccount/my-account.php enforces login check with form-login fallback'
);
tps_assert(
    str_contains($dashPhp, 'is_user_logged_in()') && str_contains($navPhp, 'is_user_logged_in()'),
    'dashboard.php and navigation.php bail out early if user is not logged in'
);
tps_assert(
    str_contains($elemPhp, 'isCorruptedTransactionalContent') && str_contains($fixerPhp, 'isCorruptedTransactionalContent'),
    'Elementor diagnostics and auto-fixer detect and repair corrupted WC transactional pages'
);

if (function_exists('wp_set_current_user')) {
    wp_set_current_user(0);
}
if (!defined('ABSPATH')) {
    define('ABSPATH', __DIR__ . '/');
}

ob_start();
include $themeDir . '/woocommerce/myaccount/dashboard.php';
$guestDashOut = (string) ob_get_clean();

ob_start();
include $themeDir . '/woocommerce/myaccount/navigation.php';
$guestNavOut = (string) ob_get_clean();

tps_assert(
    $guestDashOut === '' && $guestNavOut === '',
    'Direct include of dashboard.php and navigation.php outputs nothing for unauthenticated visitors'
);

// -----------------------------------------------------------------------------
// 4. Live WordPress + WooCommerce Integration Tests
// -----------------------------------------------------------------------------
if (ES_TESTS_WP_LIVE && function_exists('wc_get_page_id')) {
    echo "\n--- Live WordPress/WooCommerce Assertions ---\n";

    // Force DB repair pass to confirm all WC transactional pages in DB are clean
    TransactionalPageGuard::maybeRepairTransactionalPages(true);

    $myAccountId = (int) wc_get_page_id('myaccount');
    $checkoutId  = (int) wc_get_page_id('checkout');
    $cartId      = (int) wc_get_page_id('cart');

    tps_assert(
        $myAccountId > 0 && $checkoutId > 0 && $cartId > 0,
        'Live WooCommerce page IDs resolved (myaccount=' . $myAccountId . ', checkout=' . $checkoutId . ', cart=' . $cartId . ')'
    );

    foreach (['myaccount' => $myAccountId, 'checkout' => $checkoutId, 'cart' => $cartId] as $key => $pid) {
        $p = get_post($pid);
        $raw = $p ? (string) $p->post_content : '';
        tps_assert(
            $p !== null
                && !TransactionalPageGuard::isCorruptedTransactionalContent($raw, $key)
                && !str_contains($raw, 'جنترانی')
                && !str_contains($raw, 'pchreza')
                && !str_contains($raw, '_wpnonce'),
            "Live DB post_content for {$key} (#{$pid}) is clean and free of PII/nonces"
        );
    }

    // Preserve globals around query simulation
    $origQuery = $GLOBALS['wp_query'] ?? null;
    $origPost  = $GLOBALS['post'] ?? null;
    $origUid   = get_current_user_id();

    try {
        wp_set_current_user(0);

        $accQuery = new \WP_Query(['page_id' => $myAccountId]);
        $GLOBALS['wp_query'] = $accQuery;
        $accPost = get_post($myAccountId);
        $GLOBALS['post'] = $accPost;
        if ($accPost) {
            setup_postdata($accPost);
        }

        // Simulate poisoned frozen Elementor HTML passed into the_content while unauthenticated
        $filteredContent = (string) apply_filters('the_content', $leakedMyAccountHtml);
        tps_assert(
            str_contains($filteredContent, 'ese-auth-page')
                && !str_contains($filteredContent, 'رضا جنترانی')
                && !str_contains($filteredContent, 'customer-logout')
                && !str_contains($filteredContent, '68dcfbb8b6')
                && !str_contains($filteredContent, '268e1ff8d7')
                && !str_contains($filteredContent, 'elementor_wc_logout'),
            'the_content neutralizes frozen My Account snapshot HTML and renders guest login UI when logged out'
        );

        // Simulate catastrophic late plugin filter injecting leaked HTML at priority 999
        $poisonFilter = static function () use ($leakedMyAccountHtml): string {
            return $leakedMyAccountHtml;
        };
        add_filter('the_content', $poisonFilter, 999);
        try {
            ob_start();
            TransactionalPageGuard::renderCurrentAccountContent();
            $guardedOutput = (string) ob_get_clean();
        } finally {
            remove_filter('the_content', $poisonFilter, 999);
        }

        tps_assert(
            str_contains($guardedOutput, 'ese-auth-page')
                && !str_contains($guardedOutput, 'رضا جنترانی')
                && !str_contains($guardedOutput, '68dcfbb8b6')
                && !str_contains($guardedOutput, 'elementor_wc_logout'),
            'renderCurrentAccountContent() catches late leaked markup and recovers guest login UI'
        );

        // Direct my-account.php template include when guest
        ob_start();
        wc_get_template('myaccount/my-account.php');
        $guestTemplateOut = (string) ob_get_clean();
        tps_assert(
            str_contains($guestTemplateOut, 'ese-auth-page')
                && !str_contains($guestTemplateOut, 'es-myaccount-container')
                && !str_contains($guestTemplateOut, 'customer-logout'),
            'wc_get_template(myaccount/my-account.php) blocks dashboard for unauthenticated users'
        );

        // REST API response for transactional pages while guest
        if (function_exists('rest_do_request')) {
            $restCheckout = rest_do_request(new \WP_REST_Request('GET', '/wp/v2/pages/' . $checkoutId));
            $checkoutData = $restCheckout->get_data();
            $restContent  = (string) ($checkoutData['content']['rendered'] ?? 'non-empty');
            $restExcerpt  = (string) ($checkoutData['excerpt']['rendered'] ?? 'non-empty');
            tps_assert(
                $restContent === '' && $restExcerpt === '' && !str_contains((string) wp_json_encode($checkoutData), 'جنترانی'),
                'REST API /wp/v2/pages/{checkout} strips content and excerpt for unauthenticated requests'
            );
        }

        // Excerpt & oEmbed filters on Checkout
        $checkoutPost = get_post($checkoutId);
        tps_assert(
            TransactionalPageGuard::filterTransactionalExcerpt('پیشنمایش نشت‌یافته', $checkoutPost) === '',
            'filterTransactionalExcerpt clears excerpt on transactional pages'
        );
        $oembedFiltered = TransactionalPageGuard::filterOembedResponseData(
            ['title' => 'پرداخت نهایی', 'html' => $leakedCheckoutHtml, 'description' => 'رضا جنترانی'],
            $checkoutPost
        );
        tps_assert(
            !isset($oembedFiltered['html']) && !isset($oembedFiltered['description']),
            'filterOembedResponseData strips html and description for transactional pages'
        );

        // No-cache HTTP headers on transactional request
        $hdrs = TransactionalPageGuard::filterTransactionalResponseHeaders([]);
        tps_assert(
            str_contains((string) ($hdrs['Cache-Control'] ?? ''), 'no-store')
                && ($hdrs['X-LiteSpeed-Cache-Control'] ?? '') === 'no-cache'
                && str_contains((string) ($hdrs['Vary'] ?? ''), 'Cookie'),
            'HTTP response headers enforce strict no-store/no-cache/Vary:Cookie on transactional pages'
        );

        // MetaManager meta description must stay free of leaked checkout/myaccount post_content
        $coQuery = new \WP_Query(['page_id' => $checkoutId]);
        $GLOBALS['wp_query'] = $coQuery;
        $GLOBALS['post']     = $checkoutPost;
        if ($checkoutPost) {
            setup_postdata($checkoutPost);
        }
        $metaMgr  = new MetaManager();
        $metaDesc = $metaMgr->getMetaDescription();
        tps_assert(
            !str_contains($metaDesc, 'جنترانی') && !str_contains($metaDesc, 'pchreza') && !str_contains($metaDesc, '09368854045'),
            'MetaManager::getMetaDescription never leaks transactional page content'
        );

        // Frontend search query excludes all transactional page IDs
        $searchQuery = new \WP_Query(['s' => 'جنترانی']);
        $origMain    = $GLOBALS['wp_the_query'] ?? null;
        $GLOBALS['wp_the_query'] = $searchQuery;
        try {
            TransactionalPageGuard::excludeTransactionalPagesFromSearch($searchQuery);
            $excludedIds = (array) $searchQuery->get('post__not_in');
            tps_assert(
                in_array($myAccountId, $excludedIds, true)
                    && in_array($checkoutId, $excludedIds, true)
                    && in_array($cartId, $excludedIds, true),
                'Frontend search pre_get_posts excludes myaccount, checkout, and cart IDs'
            );
        } finally {
            if ($origMain !== null) {
                $GLOBALS['wp_the_query'] = $origMain;
            }
        }

        // Logged-in rendering remains functional
        $testUserId = 7;
        $userObj    = get_userdata($testUserId);
        if (!$userObj) {
            $users = get_users(['number' => 1, 'fields' => ['ID']]);
            $testUserId = !empty($users[0]->ID) ? (int) $users[0]->ID : 0;
        }
        if ($testUserId > 0) {
            wp_set_current_user($testUserId);
            ob_start();
            wc_get_template('myaccount/my-account.php');
            $authOut = (string) ob_get_clean();
            tps_assert(
                str_contains($authOut, 'es-myaccount-container') && !str_contains($authOut, 'ese-auth-page'),
                'Authenticated user still renders custom Es-MyAccount dashboard cleanly'
            );
        }

        // Elementor Diagnostics + Fixer end-to-end check on isolated synthetic page
        $tmpPageId = wp_insert_post([
            'post_type'    => 'page',
            'post_status'  => 'draft',
            'post_title'   => 'Temp Corrupted Checkout Test',
            'post_content' => $leakedCheckoutHtml,
        ]);
        if (is_int($tmpPageId) && $tmpPageId > 0) {
            $overrideCheckout = static fn(): int => $tmpPageId;
            add_filter('pre_option_woocommerce_checkout_page_id', $overrideCheckout, 999);
            try {
                // Temporarily allow Elementor diagnostics scan to see temporary checkout ID even without _elementor_edit_mode
                $diag = (new Elementor())->getLegacyDbDiagnostics();
                $foundStale = false;
                foreach ((array) ($diag['stale_pages'] ?? []) as $row) {
                    if ((int) ($row['ID'] ?? 0) === $tmpPageId) {
                        $foundStale = true;
                        break;
                    }
                }
                tps_assert(
                    $foundStale,
                    'Elementor::getLegacyDbDiagnostics flags corrupted WC page even when _elementor_edit_mode is absent'
                );

                $fixRes    = ElementorDiagnosticsFixer::fixItem('managed_page', $tmpPageId, ['recommended_template' => 'default']);
                $fixedPost = get_post($tmpPageId);
                $backupKey = (string) ($fixRes['backup_key'] ?? '');
                $backups   = (array) get_option(ElementorDiagnosticsFixer::BACKUP_OPTION, []);
                $savedBkp  = $backups[$backupKey] ?? [];
                tps_assert(
                    !empty($fixRes['success'])
                        && $fixedPost !== null
                        && trim((string) $fixedPost->post_content) === '[woocommerce_checkout]'
                        && ($savedBkp['post_content'] ?? 'non-empty') === '',
                    'ElementorDiagnosticsFixer repairs corrupted WC page and never stores leaked PII in undo backup'
                );

                if ($backupKey !== '') {
                    $allBkps = (array) get_option(ElementorDiagnosticsFixer::BACKUP_OPTION, []);
                    unset($allBkps[$backupKey]);
                    update_option(ElementorDiagnosticsFixer::BACKUP_OPTION, $allBkps, false);
                }
            } finally {
                remove_filter('pre_option_woocommerce_checkout_page_id', $overrideCheckout, 999);
                wp_delete_post($tmpPageId, true);
            }
        }
    } finally {
        if ($origQuery instanceof \WP_Query) {
            $GLOBALS['wp_query'] = $origQuery;
        }
        if ($origPost) {
            $GLOBALS['post'] = $origPost;
        }
        wp_set_current_user($origUid);
        if (function_exists('wp_reset_postdata')) {
            wp_reset_postdata();
        }
    }
}

echo "\nSummary: {$passed} passed, {$failed} failed.\n";
exit($failed > 0 ? 1 : 0);
