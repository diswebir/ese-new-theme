<?php
/**
 * Phase 1 Performance Optimization Regression Test Suite.
 *
 * Verifies:
 * 1. ThemeUpdater never triggers outbound HTTP requests on passive cache-miss reads.
 * 2. es_asset_version() uses fast stat-based hashing (no md5_file full disk reads) & stays 10-char hex.
 * 3. Frontend path avoids autoloading 450 KB OptionsSchema.php via cached defaults + footer helpers + class_exists(..., false).
 * 4. ThemeOptions::sanitizeOptionsBySchema() avoids O(N^2) per-field array_merge and purgeExternalPageCaches() avoids wp_cache_flush().
 * 5. Elementor::getCachedLegacyDbDiagnostics() & More Settings scans use transient caching.
 * 6. FormHandler registers async DEFERRED_MAIL_HOOK and enqueueOrSendMail() helper.
 * 7. admin-options.js lazily initializes jQuery UI .sortable() per active subpanel.
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

$themeDir = dirname(__DIR__);
$passed   = 0;
$failed   = 0;

function p1_assert(string $id, bool $cond, string $msg): void {
    global $passed, $failed;
    if ($cond) {
        $passed++;
        echo "  [PASS] {$id}: {$msg}\n";
    } else {
        $failed++;
        echo "  [FAIL] {$id}: {$msg}\n";
    }
}

echo "Running Phase 1 Performance Optimization Tests...\n";

// --- 1. Isolated ThemeUpdater HTTP-free cache-miss verification ---
if (!defined('ABSPATH')) {
    define('ABSPATH', $themeDir . '/');
}
if (!defined('ERFAN_SANAT_VERSION')) {
    define('ERFAN_SANAT_VERSION', '2.9.11');
}
if (!defined('ERFAN_SANAT_DIR')) {
    define('ERFAN_SANAT_DIR', $themeDir);
}
if (!defined('HOUR_IN_SECONDS')) {
    define('HOUR_IN_SECONDS', 3600);
}
if (!defined('MINUTE_IN_SECONDS')) {
    define('MINUTE_IN_SECONDS', 60);
}
if (!defined('DAY_IN_SECONDS')) {
    define('DAY_IN_SECONDS', 86400);
}

$GLOBALS['__p1_http_calls'] = 0;
$GLOBALS['__p1_transients'] = [];
$GLOBALS['__p1_options']    = [];

if (!function_exists('__')) {
    function __(string $text, string $domain = 'default'): string { return $text; }
}
if (!function_exists('get_option')) {
    function get_option(string $opt, $default = false) {
        return array_key_exists($opt, $GLOBALS['__p1_options']) ? $GLOBALS['__p1_options'][$opt] : $default;
    }
}
if (!function_exists('update_option')) {
    function update_option(string $opt, $val, $autoload = null): bool {
        $GLOBALS['__p1_options'][$opt] = $val;
        return true;
    }
}
if (!function_exists('delete_option')) {
    function delete_option(string $opt): bool {
        unset($GLOBALS['__p1_options'][$opt]);
        return true;
    }
}
if (!function_exists('get_transient')) {
    function get_transient(string $key) {
        return $GLOBALS['__p1_transients'][$key] ?? false;
    }
}
if (!function_exists('set_transient')) {
    function set_transient(string $key, $val, int $exp = 0): bool {
        $GLOBALS['__p1_transients'][$key] = $val;
        return true;
    }
}
if (!function_exists('delete_transient')) {
    function delete_transient(string $key): bool {
        unset($GLOBALS['__p1_transients'][$key]);
        return true;
    }
}
if (!function_exists('get_stylesheet')) {
    function get_stylesheet(): string { return 'ese-new-theme'; }
}
if (!function_exists('get_template')) {
    function get_template(): string { return 'ese-new-theme'; }
}
if (!function_exists('wp_remote_get')) {
    function wp_remote_get(string $url, array $args = []) {
        $GLOBALS['__p1_http_calls']++;
        return ['response' => ['code' => 500], 'body' => ''];
    }
}
if (!function_exists('wp_remote_retrieve_response_code')) {
    function wp_remote_retrieve_response_code($resp): int { return (int) ($resp['response']['code'] ?? 0); }
}
if (!function_exists('wp_remote_retrieve_body')) {
    function wp_remote_retrieve_body($resp): string { return (string) ($resp['body'] ?? ''); }
}

require_once $themeDir . '/inc/Helpers.php';
require_once $themeDir . '/inc/Core/Autoloader.php';
\ErfanSanat\Theme\Core\Autoloader::register();

// Cold cache: passive filterReadUpdateThemesTransient & getStatusSummary(false) must make ZERO HTTP calls
$updater = new \ErfanSanat\Theme\Core\ThemeUpdater();
$updater->filterReadUpdateThemesTransient(false);
$summaryCold = \ErfanSanat\Theme\Core\ThemeUpdater::getStatusSummary(false);

p1_assert(
    'P1-01',
    $GLOBALS['__p1_http_calls'] === 0 && $summaryCold['update_available'] === false && $summaryCold['error'] === '',
    'ThemeUpdater passive read & getStatusSummary(false) issue 0 outbound HTTP calls on cold cache'
);

// --- 2. es_asset_version() uses fast stat-based hash (no md5_file) ---
$helpersSrc = (string) file_get_contents($themeDir . '/inc/Helpers.php');
$verA       = es_asset_version($themeDir . '/assets/css/styles.css');
$verB       = es_asset_version($themeDir . '/assets/css/styles.css');
p1_assert(
    'P1-02',
    $verA !== '' && $verA === $verB && strlen($verA) === 10 && ctype_xdigit($verA)
        && !str_contains($helpersSrc, 'md5_file('),
    'es_asset_version() returns deterministic 10-char hex without full-file md5_file() reads'
);

// --- 3. Frontend defaults cache prevents autoloading OptionsSchema.php ---
$GLOBALS['__p1_transients'][es_defaults_transient_key()] = ['site_title' => 'Cached Default Title'];
es_get_schema_defaults(true);
$loadedVal = es_option('site_title');
p1_assert(
    'P1-03',
    $loadedVal === 'Cached Default Title' && !class_exists('\ErfanSanat\Theme\Admin\OptionsSchema', false),
    'es_option() resolves cached schema defaults without autoloading 450 KB OptionsSchema.php'
);

// --- 4. Theme.php guards OptionsSchema::clearCache() and site-footer.php avoids OptionsSchema ---
$themeSrc  = (string) file_get_contents($themeDir . '/inc/Core/Theme.php');
$footerSrc = (string) file_get_contents($themeDir . '/template-parts/footer/site-footer.php');
p1_assert(
    'P1-04',
    str_contains($themeSrc, "class_exists('\\ErfanSanat\\Theme\\Admin\\OptionsSchema', false)")
        && !str_contains($footerSrc, 'OptionsSchema')
        && str_contains($footerSrc, 'es_default_footer_badges')
        && str_contains($footerSrc, 'es_default_footer_quick_links')
        && str_contains($footerSrc, 'es_default_footer_categories'),
    'Theme::setupTheme() guards OptionsSchema::clearCache() and site-footer.php uses lightweight Helpers defaults'
);

// --- 5. ThemeOptions save path fixes O(N^2) copy & removes global wp_cache_flush() ---
$themeOptSrc = (string) file_get_contents($themeDir . '/inc/Admin/ThemeOptions.php');
p1_assert(
    'P1-05',
    !str_contains($themeOptSrc, 'array_merge($existingOptions, $clean)')
        && str_contains($themeOptSrc, '$mergedState[$cleanKey] = $sanitizedVal')
        && !str_contains($themeOptSrc, 'wp_cache_flush('),
    'ThemeOptions eliminates O(N^2) per-field array_merge and removes global wp_cache_flush()'
);

// --- 6. Elementor diagnostics & More Settings scans use transient caching ---
$elementorSrc = (string) file_get_contents($themeDir . '/inc/Integrations/Elementor.php');
p1_assert(
    'P1-06',
    str_contains($elementorSrc, 'function getCachedLegacyDbDiagnostics(')
        && str_contains($themeOptSrc, 'getCachedLegacyDbDiagnostics()')
        && str_contains($themeOptSrc, 'PAGES_SCAN_TRANSIENT')
        && str_contains($themeOptSrc, 'BUG_SCAN_TRANSIENT'),
    'Elementor diagnostics and More Settings scans use transient caching with explicit invalidation'
);

// --- 7. FontManager caches custom @font-face & admin typography CSS ---
$fontMgrSrc = (string) file_get_contents($themeDir . '/inc/Core/FontManager.php');
p1_assert(
    'P1-07',
    str_contains($fontMgrSrc, 'CUSTOM_FONTS_CSS_TRANSIENT')
        && str_contains($fontMgrSrc, 'ADMIN_TYPO_CSS_TRANSIENT')
        && str_contains($fontMgrSrc, 'function clearCache(): void'),
    'FontManager transient-caches generated font CSS and clears caches on mutation'
);

// --- 8. FormHandler & SubmissionsManager support non-blocking async email dispatch ---
$formSrc = (string) file_get_contents($themeDir . '/inc/Forms/FormHandler.php');
$subSrc  = (string) file_get_contents($themeDir . '/inc/Admin/SubmissionsManager.php');
p1_assert(
    'P1-08',
    str_contains($formSrc, 'DEFERRED_MAIL_HOOK')
        && str_contains($formSrc, 'function enqueueOrSendMail(')
        && str_contains($formSrc, 'as_enqueue_async_action')
        && str_contains($subSrc, 'FormHandler::enqueueOrSendMail('),
    'FormHandler & SubmissionsManager dispatch email asynchronously when fastcgi_finish_request() is unavailable'
);

// --- 9. admin-options.js lazily initializes jQuery UI .sortable() per active subpanel ---
$adminJsSrc = (string) file_get_contents($themeDir . '/assets/js/admin-options.js');
p1_assert(
    'P1-09',
    str_contains($adminJsSrc, 'function initSortablesIn(')
        && !str_contains($adminJsSrc, "$('.es-repeater__rows').sortable(")
        && !str_contains($adminJsSrc, "$('.es-sortable__list').sortable("),
    'admin-options.js lazily initializes .sortable() on active subpanels instead of all 57 lists on ready'
);

// --- 10. Admin screens resolve minified assets when SCRIPT_DEBUG is off ---
$pmbSrc = (string) file_get_contents($themeDir . '/inc/Admin/ProductMetaboxes.php');
$prjSrc = (string) file_get_contents($themeDir . '/inc/Admin/ProjectMetaboxes.php');
$navSrc = (string) file_get_contents($themeDir . '/inc/Navigation/NavMenuMetaBox.php');
p1_assert(
    'P1-10',
    str_contains($themeOptSrc, 'function resolveAdminAsset(')
        && str_contains($pmbSrc, 'resolveAdminAsset(')
        && str_contains($prjSrc, 'resolveAdminAsset(')
        && str_contains($navSrc, 'resolveAdminAsset('),
    'Admin screens enqueue minified CSS/JS assets via ThemeOptions::resolveAdminAsset()'
);

echo "\nTotal Passed: {$passed}, Failed: {$failed}\n";
exit($failed === 0 ? 0 : 1);
