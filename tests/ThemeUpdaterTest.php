<?php
/**
 * Unit & Contract Test Suite for GitHub Releases Theme Auto-Updater.
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

define('ABSPATH', dirname(__DIR__) . '/');
if (!defined('ERFAN_SANAT_VERSION')) {
    define('ERFAN_SANAT_VERSION', '2.6.6');
}
if (!defined('HOUR_IN_SECONDS')) {
    define('HOUR_IN_SECONDS', 3600);
}
if (!defined('MINUTE_IN_SECONDS')) {
    define('MINUTE_IN_SECONDS', 60);
}

$GLOBALS['__es_updater_options']    = [];
$GLOBALS['__es_updater_transients'] = [];

if (!function_exists('add_action')) {
    function add_action(string $hook, $callback, int $priority = 10, int $args = 1): void {}
}
if (!function_exists('add_filter')) {
    function add_filter(string $hook, $callback, int $priority = 10, int $args = 1): void {}
}
if (!function_exists('__')) {
    function __(string $text, string $domain = 'default'): string {
        return $text;
    }
}
if (!function_exists('get_option')) {
    function get_option(string $option, $default = false) {
        return array_key_exists($option, $GLOBALS['__es_updater_options'])
            ? $GLOBALS['__es_updater_options'][$option]
            : $default;
    }
}
if (!function_exists('update_option')) {
    function update_option(string $option, $value, $autoload = null): bool {
        $GLOBALS['__es_updater_options'][$option] = $value;
        return true;
    }
}
if (!function_exists('delete_option')) {
    function delete_option(string $option): bool {
        unset($GLOBALS['__es_updater_options'][$option]);
        return true;
    }
}
if (!function_exists('get_transient')) {
    function get_transient(string $transient) {
        return $GLOBALS['__es_updater_transients'][$transient] ?? false;
    }
}
if (!function_exists('set_transient')) {
    function set_transient(string $transient, $value, int $expiration = 0): bool {
        $GLOBALS['__es_updater_transients'][$transient] = $value;
        return true;
    }
}
if (!function_exists('delete_transient')) {
    function delete_transient(string $transient): bool {
        unset($GLOBALS['__es_updater_transients'][$transient]);
        return true;
    }
}
if (!function_exists('get_stylesheet')) {
    function get_stylesheet(): string {
        return 'ese-new-theme';
    }
}
if (!function_exists('get_template')) {
    function get_template(): string {
        return 'ese-new-theme';
    }
}
if (!function_exists('is_admin')) {
    function is_admin(): bool {
        return true;
    }
}
if (!function_exists('self_admin_url')) {
    function self_admin_url(string $path = ''): string {
        return 'https://new.erfansanat.com/wp-admin/' . ltrim($path, '/');
    }
}
if (!function_exists('wp_nonce_url')) {
    function wp_nonce_url(string $actionurl, $action = -1, string $name = '_wpnonce'): string {
        // Mirrors WordPress Core wp_nonce_url() which escapes '&' into '&amp;' via esc_html()
        $clean = str_replace('&amp;', '&', $actionurl);
        $sep   = str_contains($clean, '?') ? '&' : '?';
        return htmlspecialchars($clean . $sep . $name . '=4e628ca7e4', ENT_QUOTES, 'UTF-8');
    }
}
if (!class_exists('WP_Error')) {
    class WP_Error {
        public string $code;
        public string $message;
        public function __construct(string $code = '', string $message = '') {
            $this->code    = $code;
            $this->message = $message;
        }
        public function get_error_code(): string {
            return $this->code;
        }
        public function get_error_message(): string {
            return $this->message;
        }
    }
}
if (!function_exists('is_wp_error')) {
    function is_wp_error($thing): bool {
        return $thing instanceof WP_Error;
    }
}

$themeRoot = dirname(__DIR__);
require_once $themeRoot . '/inc/Core/Autoloader.php';
\ErfanSanat\Theme\Core\Autoloader::register();

$assertions = 0;
$failures   = [];

function assertTrue(bool $cond, string $message): void {
    global $assertions, $failures;
    $assertions++;
    if (!$cond) {
        $failures[] = $message;
    }
}

// 1. Version normalization
assertTrue(\ErfanSanat\Theme\Core\ThemeUpdater::normalizeVersion('v2.6.7') === '2.6.7', 'normalizeVersion should strip leading lowercase v');
assertTrue(\ErfanSanat\Theme\Core\ThemeUpdater::normalizeVersion(' V2.7.0 ') === '2.7.0', 'normalizeVersion should strip leading uppercase V and spaces');
assertTrue(\ErfanSanat\Theme\Core\ThemeUpdater::normalizeVersion('invalid') === '', 'normalizeVersion should reject invalid version strings');

// 2. Release payload parsing (private repo with token vs public repo without token)
$samplePayload = [
    'tag_name'     => 'v2.7.0',
    'name'         => 'Erfan Sanat Theme v2.7.0',
    'html_url'     => 'https://github.com/diswebir/ese-new-theme/releases/tag/v2.7.0',
    'published_at' => '2026-12-08T10:00:00Z',
    'draft'        => false,
    'prerelease'   => false,
    'body'         => "## [2.7.0]\n- قابلیت به‌روزرسانی خودکار قالب",
    'assets'       => [
        [
            'id'                   => 101,
            'name'                 => 'erfansanat-theme-2.7.0.zip',
            'url'                  => 'https://api.github.com/repos/diswebir/ese-new-theme/releases/assets/101',
            'browser_download_url' => 'https://github.com/diswebir/ese-new-theme/releases/download/v2.7.0/erfansanat-theme-2.7.0.zip',
        ],
        [
            'id'                   => 102,
            'name'                 => 'erfansanat-theme-2.7.0.zip.sha256',
            'url'                  => 'https://api.github.com/repos/diswebir/ese-new-theme/releases/assets/102',
            'browser_download_url' => 'https://github.com/diswebir/ese-new-theme/releases/download/v2.7.0/erfansanat-theme-2.7.0.zip.sha256',
        ],
    ],
];

$parsedPrivate = \ErfanSanat\Theme\Core\ThemeUpdater::parseReleasePayload($samplePayload, true);
assertTrue($parsedPrivate !== null, 'Valid release payload should parse');
assertTrue(($parsedPrivate['version'] ?? '') === '2.7.0', 'Parsed version should be 2.7.0');
assertTrue(($parsedPrivate['package'] ?? '') === 'https://api.github.com/repos/diswebir/ese-new-theme/releases/assets/101', 'Private mode must select GitHub API asset url');
assertTrue(($parsedPrivate['sha256_url'] ?? '') === 'https://api.github.com/repos/diswebir/ese-new-theme/releases/assets/102', 'Private mode must select GitHub API sha256 asset url');

$parsedPublic = \ErfanSanat\Theme\Core\ThemeUpdater::parseReleasePayload($samplePayload, false);
assertTrue(($parsedPublic['package'] ?? '') === 'https://github.com/diswebir/ese-new-theme/releases/download/v2.7.0/erfansanat-theme-2.7.0.zip', 'Public mode must select browser_download_url');

// Draft and prerelease must be rejected
$draftPayload = array_merge($samplePayload, ['draft' => true]);
assertTrue(\ErfanSanat\Theme\Core\ThemeUpdater::parseReleasePayload($draftPayload, true) === null, 'Draft release must be ignored');
$prePayload = array_merge($samplePayload, ['prerelease' => true]);
assertTrue(\ErfanSanat\Theme\Core\ThemeUpdater::parseReleasePayload($prePayload, true) === null, 'Prerelease must be ignored');

// 3. SHA-256 parsing & file checksum verification
$validHash = str_repeat('a1b2c3d4', 8);
assertTrue(\ErfanSanat\Theme\Core\ThemeUpdater::parseSha256Text("{$validHash}  erfansanat-theme-2.7.0.zip\n") === $validHash, 'parseSha256Text must extract 64-char hex hash');
assertTrue(\ErfanSanat\Theme\Core\ThemeUpdater::parseSha256Text('not-a-hash') === '', 'parseSha256Text must reject invalid string');

$tmpFile = tempnam(sys_get_temp_dir(), 'es_upd_');
assertTrue($tmpFile !== false, 'Temp file creation for checksum test');
if ($tmpFile !== false) {
    file_put_contents($tmpFile, 'erfan-sanat-theme-zip-content');
    $actualHash = hash_file('sha256', $tmpFile);
    assertTrue(\ErfanSanat\Theme\Core\ThemeUpdater::verifyFileChecksum($tmpFile, (string) $actualHash) === true, 'Matching SHA-256 must pass verification');
    assertTrue(\ErfanSanat\Theme\Core\ThemeUpdater::verifyFileChecksum($tmpFile, str_repeat('0', 64)) === false, 'Mismatched SHA-256 must fail verification');
    @unlink($tmpFile);
}

// 4. Transient update injection (newer vs current)
$transient = (object) [
    'checked'   => ['ese-new-theme' => '2.6.6'],
    'response'  => [],
    'no_update' => [],
];
$injected = \ErfanSanat\Theme\Core\ThemeUpdater::applyReleaseToTransient($transient, $parsedPrivate, '2.6.6', 'ese-new-theme');
assertTrue(isset($injected->response['ese-new-theme']), 'Newer release must populate transient->response');
assertTrue(($injected->response['ese-new-theme']['new_version'] ?? '') === '2.7.0', 'response new_version must be 2.7.0');
assertTrue(($injected->response['ese-new-theme']['package'] ?? '') === $parsedPrivate['package'], 'response package must match release asset');

$sameVersionRelease = array_merge($parsedPrivate, ['version' => '2.6.6']);
$injectedSame       = \ErfanSanat\Theme\Core\ThemeUpdater::applyReleaseToTransient($injected, $sameVersionRelease, '2.6.6', 'ese-new-theme');
assertTrue(!isset($injectedSame->response['ese-new-theme']), 'Current version must clear transient->response');
assertTrue(isset($injectedSame->no_update['ese-new-theme']), 'Current version must populate transient->no_update');

// 5. Managed package URL allow-list (never hijack unrelated theme/plugin downloads)
assertTrue(\ErfanSanat\Theme\Core\ThemeUpdater::isManagedPackageUrl('https://api.github.com/repos/diswebir/ese-new-theme/releases/assets/101'), 'Must match own API asset URL');
assertTrue(\ErfanSanat\Theme\Core\ThemeUpdater::isManagedPackageUrl('https://github.com/diswebir/ese-new-theme/releases/download/v2.7.0/erfansanat-theme-2.7.0.zip'), 'Must match own release download URL');
assertTrue(!\ErfanSanat\Theme\Core\ThemeUpdater::isManagedPackageUrl('https://downloads.wordpress.org/theme/twentytwentyfive.zip'), 'Must NOT match wordpress.org URLs');
assertTrue(!\ErfanSanat\Theme\Core\ThemeUpdater::isManagedPackageUrl('https://api.github.com/repos/other/repo/releases/assets/1'), 'Must NOT match other GitHub repos');

// 6. Secure Token storage isolation & masking
\ErfanSanat\Theme\Core\ThemeUpdater::saveToken('github_pat_1234567890abcdef');
assertTrue(\ErfanSanat\Theme\Core\ThemeUpdater::getToken() === 'github_pat_1234567890abcdef', 'Saved token must be retrievable');
assertTrue(empty($GLOBALS['__es_updater_options']['ese_theme_options']), 'Token must NEVER be stored inside ese_theme_options');
$masked = \ErfanSanat\Theme\Core\ThemeUpdater::getMaskedToken();
assertTrue($masked !== '' && !str_contains($masked, '1234567890'), 'Masked token must hide secret middle characters');
\ErfanSanat\Theme\Core\ThemeUpdater::deleteToken();
assertTrue(\ErfanSanat\Theme\Core\ThemeUpdater::getToken() === '', 'deleteToken must clear saved token');

// 7. Static integration & security contracts
$themePhp = file_get_contents($themeRoot . '/inc/Core/Theme.php') ?: '';
assertTrue(str_contains($themePhp, 'ThemeUpdater::init()'), 'Theme.php must boot ThemeUpdater::init()');

$themeOptionsPhp = file_get_contents($themeRoot . '/inc/Admin/ThemeOptions.php') ?: '';
assertTrue(str_contains($themeOptionsPhp, 'wp_ajax_es_check_theme_update'), 'ThemeOptions.php must register wp_ajax_es_check_theme_update');
assertTrue(str_contains($themeOptionsPhp, 'wp_ajax_es_save_github_update_token'), 'ThemeOptions.php must register wp_ajax_es_save_github_update_token');
assertTrue(str_contains($themeOptionsPhp, 'es-theme-updater'), 'ThemeOptions.php must render #es-theme-updater card');

// 8. Regression: upgrade_url must NEVER contain HTML-encoded '&amp;' entities (prevents broken update.php GET params)
set_transient(\ErfanSanat\Theme\Core\ThemeUpdater::CACHE_TRANSIENT, [
    'ok'          => true,
    'release'     => array_merge($parsedPrivate, ['version' => '99.0.0']),
    'error'       => '',
    'status_code' => 200,
    'checked_at'  => time(),
]);
$statusSummary = \ErfanSanat\Theme\Core\ThemeUpdater::getStatusSummary(false);
assertTrue($statusSummary['update_available'] === true, 'Status summary must detect newer cached release 99.0.0');
assertTrue($statusSummary['upgrade_url'] !== '', 'Status summary must generate upgrade_url');
assertTrue(!str_contains($statusSummary['upgrade_url'], '&amp;'), 'upgrade_url must NOT contain HTML-encoded &amp;');
assertTrue(str_contains($statusSummary['upgrade_url'], 'action=upgrade-theme&theme=ese-new-theme&_wpnonce='), 'upgrade_url must contain raw unescaped query separators');

// 9. Regression: filterReadUpdateThemesTransient populates response even when update_themes transient was false/missing
$updaterInstance = new \ErfanSanat\Theme\Core\ThemeUpdater();
$synthesized     = $updaterInstance->filterReadUpdateThemesTransient(false);
assertTrue(is_object($synthesized) && isset($synthesized->response['ese-new-theme']), 'Read filter must synthesize transient response for Theme_Upgrader when transient is missing');
assertTrue(!isset($synthesized->last_checked), 'Synthesized read transient must not set last_checked so WP core schedule remains intact');
\ErfanSanat\Theme\Core\ThemeUpdater::clearCache();

if (!empty($failures)) {
    fwrite(STDERR, "ThemeUpdaterTest FAILED (" . count($failures) . " failure(s)):\n");
    foreach ($failures as $fail) {
        fwrite(STDERR, "  - {$fail}\n");
    }
    exit(1);
}

echo "ThemeUpdaterTest PASSED ({$assertions} assertions).\n";
exit(0);
