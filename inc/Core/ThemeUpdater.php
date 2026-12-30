<?php
/**
 * Automatic GitHub Releases Theme Updater (Private & Public Repo Support).
 * Integrates natively with WordPress Theme_Upgrader (update-core.php & themes.php),
 * supports private GitHub Release asset downloads via 2-step signed URL resolution,
 * verifies SHA-256 checksums before installation, and exposes a clean status API
 * for the Erfan Sanat Theme Options dashboard.
 *
 * @package ErfanSanat\Theme\Core
 */

namespace ErfanSanat\Theme\Core;

defined('ABSPATH') || exit;

class ThemeUpdater {

    public const REPO_OWNER      = 'diswebir';
    public const REPO_NAME       = 'ese-new-theme';
    public const THEME_SLUG      = 'ese-new-theme';
    public const CACHE_TRANSIENT = 'es_github_release_cache_v1';
    public const TOKEN_OPTION    = 'es_github_update_token';
    public const CACHE_TTL       = 21600; // 6 hours
    public const ERROR_CACHE_TTL = 3600;  // 1 hour (avoids frequent retries on unreachable GitHub)
    public const REQUIRES_WP     = '6.5';
    public const REQUIRES_PHP    = '8.2';

    /**
     * Singleton instance.
     */
    private static ?self $instance = null;

    /**
     * Initialize ThemeUpdater in admin, cron, or WP-CLI contexts only (zero frontend overhead).
     */
    public static function init(): void {
        $isAdmin = function_exists('is_admin') && is_admin();
        $isCron  = function_exists('wp_doing_cron') && wp_doing_cron();
        $isCli   = defined('WP_CLI') && WP_CLI;

        if (!$isAdmin && !$isCron && !$isCli) {
            return;
        }

        if (self::$instance === null) {
            self::$instance = new self();
            self::$instance->registerHooks();
        }
    }

    /**
     * Register native WordPress theme update & upgrader hooks.
     */
    public function registerHooks(): void {
        if (!function_exists('add_filter') || !function_exists('add_action')) {
            return;
        }

        add_filter('pre_set_site_transient_update_themes', [$this, 'filterUpdateThemesTransient'], 20);
        add_filter('site_transient_update_themes', [$this, 'filterReadUpdateThemesTransient'], 20);
        add_filter('upgrader_pre_download', [$this, 'handlePrivatePackageDownload'], 10, 3);
        add_filter('upgrader_source_selection', [$this, 'normalizeSourceDirectory'], 10, 4);
        add_action('upgrader_process_complete', [$this, 'handleUpgradeComplete'], 10, 2);
    }

    /**
     * Check whether the GitHub token is locked via wp-config.php constant.
     */
    public static function isTokenConstantDefined(): bool {
        return defined('ES_GITHUB_UPDATE_TOKEN') && trim((string) constant('ES_GITHUB_UPDATE_TOKEN')) !== '';
    }

    /**
     * Retrieve the configured GitHub token (wp-config constant takes priority over isolated WP option).
     */
    public static function getToken(): string {
        if (self::isTokenConstantDefined()) {
            return trim((string) constant('ES_GITHUB_UPDATE_TOKEN'));
        }
        $raw = self::getThemeOption(self::TOKEN_OPTION, '');
        return is_string($raw) ? trim($raw) : '';
    }

    /**
     * Whether a GitHub token is currently configured.
     */
    public static function hasToken(): bool {
        return self::getToken() !== '';
    }

    /**
     * Save GitHub token into an isolated, non-autoloaded option (never inside ese_theme_options).
     */
    public static function saveToken(string $token): bool {
        $clean = trim((string) preg_replace('/\s+/', '', $token));
        if ($clean === '') {
            return self::deleteToken();
        }
        $saved = self::updateThemeOption(self::TOKEN_OPTION, $clean, false);
        self::clearCache();
        return $saved;
    }

    /**
     * Delete stored GitHub token and clear cached release data.
     */
    public static function deleteToken(): bool {
        self::deleteThemeOption(self::TOKEN_OPTION);
        self::clearCache();
        return true;
    }

    /**
     * Return a masked display string for the configured token (never exposes secret material).
     */
    public static function getMaskedToken(): string {
        $token = self::getToken();
        if ($token === '') {
            return '';
        }
        $len = strlen($token);
        if ($len >= 12) {
            return substr($token, 0, 4) . '••••••••••••' . substr($token, -4);
        }
        return '••••••••';
    }

    /**
     * Clear cached GitHub release metadata.
     */
    public static function clearCache(): void {
        self::deleteThemeTransient(self::CACHE_TRANSIENT);
    }

    /**
     * Return cached latest GitHub release version without triggering outbound HTTP requests.
     */
    public static function getCachedLatestVersion(): string {
        $cached = self::getThemeTransient(self::CACHE_TRANSIENT);
        if (is_array($cached) && !empty($cached['ok']) && isset($cached['release']) && is_array($cached['release'])) {
            return trim((string) ($cached['release']['version'] ?? ''));
        }
        return '';
    }

    /**
     * Normalize a GitHub release tag (e.g. "v2.6.7") into a clean semantic version string.
     */
    public static function normalizeVersion(string $tag): string {
        $clean = ltrim(trim($tag), "vV \t\n\r");
        if ($clean === '' || !preg_match('/^\d+(?:\.\d+)+$/', $clean)) {
            return '';
        }
        return $clean;
    }

    /**
     * Parse raw GitHub Releases API JSON array into normalized release metadata.
     *
     * @param array<string, mixed> $payload
     * @return array{
     *     version: string,
     *     tag_name: string,
     *     name: string,
     *     url: string,
     *     package: string,
     *     sha256_url: string,
     *     published_at: string,
     *     notes: string,
     *     requires: string,
     *     requires_php: string
     * }|null
     */
    public static function parseReleasePayload(array $payload, bool $usePrivateAssetUrl): ?array {
        if (!empty($payload['draft']) || !empty($payload['prerelease'])) {
            return null;
        }

        $tagName = isset($payload['tag_name']) ? trim((string) $payload['tag_name']) : '';
        $version = self::normalizeVersion($tagName);
        if ($version === '') {
            return null;
        }

        $expectedZipName = 'erfansanat-theme-' . $version . '.zip';
        $zipPackageUrl   = '';
        $sha256Url       = '';

        $assets = isset($payload['assets']) && is_array($payload['assets']) ? $payload['assets'] : [];
        foreach ($assets as $asset) {
            if (!is_array($asset)) {
                continue;
            }
            $name        = isset($asset['name']) ? (string) $asset['name'] : '';
            $apiUrl      = isset($asset['url']) ? (string) $asset['url'] : '';
            $browserUrl  = isset($asset['browser_download_url']) ? (string) $asset['browser_download_url'] : '';
            $selectedUrl = $usePrivateAssetUrl ? ($apiUrl !== '' ? $apiUrl : $browserUrl) : ($browserUrl !== '' ? $browserUrl : $apiUrl);

            if ($selectedUrl === '') {
                continue;
            }

            if ($name === $expectedZipName) {
                $zipPackageUrl = $selectedUrl;
            }

            // #29.4: only the checksum of the named package counts; any other .sha256 is ignored.
            if ($name === $expectedZipName . '.sha256') {
                $sha256Url = $selectedUrl;
            }
        }

        // Only the named release asset is installable (it has a published .sha256); never a zipball or other zip.
        if ($zipPackageUrl === '') {
            return null;
        }

        $repoReleasesUrl = 'https://github.com/' . self::REPO_OWNER . '/' . self::REPO_NAME . '/releases';
        $htmlUrl         = isset($payload['html_url']) && is_string($payload['html_url']) && $payload['html_url'] !== ''
            ? $payload['html_url']
            : $repoReleasesUrl;

        return [
            'version'      => $version,
            'tag_name'     => $tagName,
            'name'         => isset($payload['name']) && (string) $payload['name'] !== '' ? (string) $payload['name'] : ('v' . $version),
            'url'          => $htmlUrl,
            'package'      => $zipPackageUrl,
            'sha256_url'   => $sha256Url,
            'published_at' => isset($payload['published_at']) ? (string) $payload['published_at'] : '',
            'notes'        => isset($payload['body']) ? trim((string) $payload['body']) : '',
            'requires'     => self::REQUIRES_WP,
            'requires_php' => self::REQUIRES_PHP,
        ];
    }

    /**
     * Extract a valid 64-character lowercase SHA-256 hex digest from a .sha256 file body.
     */
    public static function parseSha256Text(string $text): string {
        if (preg_match('/\b([a-f0-9]{64})\b/i', trim($text), $m)) {
            return strtolower($m[1]);
        }
        return '';
    }

    /**
     * Verify a local file's SHA-256 checksum against an expected 64-char hex digest.
     */
    public static function verifyFileChecksum(string $filePath, string $expectedSha256): bool {
        $expected = strtolower(trim($expectedSha256));
        if ($expected === '' || !preg_match('/^[a-f0-9]{64}$/', $expected)) {
            return false;
        }
        if ($filePath === '' || !is_file($filePath)) {
            return false;
        }
        $actual = @hash_file('sha256', $filePath);
        if (!is_string($actual)) {
            return false;
        }
        return hash_equals($expected, strtolower($actual));
    }

    /**
     * Strict allow-list check so this updater only intercepts downloads for this exact repository.
     */
    public static function isManagedPackageUrl(string $url): bool {
        $repoPath = self::REPO_OWNER . '/' . self::REPO_NAME;
        $prefixes = [
            'https://api.github.com/repos/' . $repoPath . '/releases/assets/',
            'https://github.com/' . $repoPath . '/releases/download/',
        ];
        foreach ($prefixes as $prefix) {
            if (str_starts_with($url, $prefix)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Fetch latest GitHub Release metadata with transient caching.
     *
     * @param bool $forceRefresh Bypass cache and query GitHub live.
     * @param bool $cacheOnly    When true, return a cache-miss payload without making outbound HTTP requests.
     *
     * @return array{
     *     ok: bool,
     *     release: array<string, string>|null,
     *     error: string,
     *     status_code: int,
     *     checked_at: int,
     *     from_cache: bool
     * }
     */
    public static function getLatestRelease(bool $forceRefresh = false, bool $cacheOnly = false): array {
        if (!$forceRefresh) {
            $cached = self::getThemeTransient(self::CACHE_TRANSIENT);
            if (is_array($cached) && array_key_exists('ok', $cached)) {
                $cached['from_cache'] = true;
                return [
                    'ok'          => (bool) $cached['ok'],
                    'release'     => isset($cached['release']) && is_array($cached['release']) ? $cached['release'] : null,
                    'error'       => (string) ($cached['error'] ?? ''),
                    'status_code' => (int) ($cached['status_code'] ?? 0),
                    'checked_at'  => (int) ($cached['checked_at'] ?? 0),
                    'from_cache'  => true,
                ];
            }

            if ($cacheOnly) {
                return [
                    'ok'          => false,
                    'release'     => null,
                    'error'       => '',
                    'status_code' => 0,
                    'checked_at'  => 0,
                    'from_cache'  => false,
                ];
            }
        }

        $now = time();
        if (!function_exists('wp_remote_get') || !function_exists('wp_remote_retrieve_response_code') || !function_exists('wp_remote_retrieve_body')) {
            return [
                'ok'          => false,
                'release'     => null,
                'error'       => __('توابع ارتباط HTTP وردپرس در دسترس نیستند.', 'erfansanat'),
                'status_code' => 0,
                'checked_at'  => $now,
                'from_cache'  => false,
            ];
        }

        $token   = self::getToken();
        $apiUrl  = 'https://api.github.com/repos/' . self::REPO_OWNER . '/' . self::REPO_NAME . '/releases/latest';
        $headers = self::buildApiHeaders($token, 'application/vnd.github+json');

        $response = wp_remote_get($apiUrl, [
            'timeout' => $forceRefresh ? 10 : 5,
            'headers' => $headers,
        ]);

        if (function_exists('is_wp_error') && is_wp_error($response)) {
            $result = [
                'ok'          => false,
                'release'     => null,
                'error'       => sprintf(__('خطا در اتصال به GitHub: %s', 'erfansanat'), $response->get_error_message()),
                'status_code' => 0,
                'checked_at'  => $now,
                'from_cache'  => false,
            ];
            self::storeCache($result, self::ERROR_CACHE_TTL);
            return $result;
        }

        $code = (int) wp_remote_retrieve_response_code($response);
        $body = (string) wp_remote_retrieve_body($response);

        if ($code === 401) {
            $result = [
                'ok'          => false,
                'release'     => null,
                'error'       => __('توکن گیت‌هاب نامعتبر یا منقضی شده است (کد ۴۰۱). لطفاً توکن جدید با دسترسی Read-only به Contents وارد کنید.', 'erfansanat'),
                'status_code' => $code,
                'checked_at'  => $now,
                'from_cache'  => false,
            ];
            self::storeCache($result, self::ERROR_CACHE_TTL);
            return $result;
        }

        if ($code === 403) {
            $result = [
                'ok'          => false,
                'release'     => null,
                'error'       => __('محدودیت نرخ درخواست گیت‌هاب یا عدم دسترسی توکن (کد ۴۰۳).', 'erfansanat'),
                'status_code' => $code,
                'checked_at'  => $now,
                'from_cache'  => false,
            ];
            self::storeCache($result, self::ERROR_CACHE_TTL);
            return $result;
        }

        if ($code === 404) {
            $msg = $token === ''
                ? __('مخزن خصوصی است و GitHub Token تنظیم نشده (کد ۴۰۴). لطفاً توکن دسترسی مخزن را در بخش زیر ذخیره کنید.', 'erfansanat')
                : __('هیچ نسخه منتشرشده‌ای (Release) یافت نشد یا توکن به مخزن diswebir/ese-new-theme دسترسی ندارد (کد ۴۰۴).', 'erfansanat');
            $result = [
                'ok'          => false,
                'release'     => null,
                'error'       => $msg,
                'status_code' => $code,
                'checked_at'  => $now,
                'from_cache'  => false,
            ];
            self::storeCache($result, self::ERROR_CACHE_TTL);
            return $result;
        }

        if ($code < 200 || $code >= 300) {
            $result = [
                'ok'          => false,
                'release'     => null,
                'error'       => sprintf(__('پاسخ غیرمنتظره از سرور گیت‌هاب (کد HTTP %d).', 'erfansanat'), $code),
                'status_code' => $code,
                'checked_at'  => $now,
                'from_cache'  => false,
            ];
            self::storeCache($result, self::ERROR_CACHE_TTL);
            return $result;
        }

        $decoded = json_decode($body, true);
        if (!is_array($decoded)) {
            $result = [
                'ok'          => false,
                'release'     => null,
                'error'       => __('پاسخ JSON دریافت‌شده از گیت‌هاب نامعتبر است.', 'erfansanat'),
                'status_code' => $code,
                'checked_at'  => $now,
                'from_cache'  => false,
            ];
            self::storeCache($result, self::ERROR_CACHE_TTL);
            return $result;
        }

        $parsed = self::parseReleasePayload($decoded, $token !== '');
        if ($parsed === null) {
            $result = [
                'ok'          => false,
                'release'     => null,
                'error'       => __('ریلیز معتبر با بسته ZIP قالب در آخرین انتشار یافت نشد.', 'erfansanat'),
                'status_code' => $code,
                'checked_at'  => $now,
                'from_cache'  => false,
            ];
            self::storeCache($result, self::ERROR_CACHE_TTL);
            return $result;
        }

        $result = [
            'ok'          => true,
            'release'     => $parsed,
            'error'       => '',
            'status_code' => $code,
            'checked_at'  => $now,
            'from_cache'  => false,
        ];
        self::storeCache($result, self::CACHE_TTL);

        return $result;
    }

    /**
     * Inject update entry into WordPress's native `update_themes` site transient on write.
     *
     * @param mixed $transient
     * @return mixed
     */
    public function filterUpdateThemesTransient(mixed $transient): mixed {
        if (!is_object($transient)) {
            return $transient;
        }

        $checkedMap     = (isset($transient->checked) && is_array($transient->checked)) ? $transient->checked : [];
        $stylesheet     = self::getActiveThemeSlug();
        $currentVersion = self::getCurrentThemeVersion($checkedMap, $stylesheet);
        if ($currentVersion === '') {
            return $transient;
        }

        if (!isset($transient->checked) || !is_array($transient->checked)) {
            $transient->checked = [];
        }
        $transient->checked[$stylesheet] = $currentVersion;

        $check = self::getLatestRelease(false);
        if (!$check['ok'] || empty($check['release'])) {
            return $transient;
        }

        return self::applyReleaseToTransient($transient, $check['release'], $currentVersion, $stylesheet);
    }

    /**
     * Ensure `get_site_transient('update_themes')` always exposes our cached GitHub release entry
     * even on hosts where outbound calls to `api.wordpress.org` time out or have not completed yet.
     *
     * @param mixed $transient
     * @return mixed
     */
    public function filterReadUpdateThemesTransient(mixed $transient): mixed {
        $stylesheet     = self::getActiveThemeSlug();
        $checkedMap     = (is_object($transient) && isset($transient->checked) && is_array($transient->checked))
            ? $transient->checked
            : [];
        $currentVersion = self::getCurrentThemeVersion($checkedMap, $stylesheet);
        if ($currentVersion === '') {
            return $transient;
        }

        $check = self::getLatestRelease(false, true);
        if ((!$check['ok'] || empty($check['release'])) && self::isDirectThemeUpgradeRequest($stylesheet)) {
            $check = self::getLatestRelease(true);
        }
        if (!$check['ok'] || empty($check['release'])) {
            return $transient;
        }

        if (!is_object($transient)) {
            // Do not synthesize `last_checked` here so wp_update_themes() still checks other themes on schedule.
            $transient            = new \stdClass();
            $transient->checked   = [$stylesheet => $currentVersion];
            $transient->response  = [];
            $transient->no_update = [];
        }

        return self::applyReleaseToTransient($transient, $check['release'], $currentVersion, $stylesheet);
    }

    /**
     * Detect whether the current admin request is executing `update.php?action=upgrade-theme` for this theme.
     */
    private static function isDirectThemeUpgradeRequest(string $slug): bool {
        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only check of core's update.php request; core verifies its own nonce.
        $action = isset($_GET['action']) && is_string($_GET['action']) ? sanitize_text_field(wp_unslash($_GET['action'])) : '';
        $theme  = isset($_GET['theme']) && is_string($_GET['theme']) ? sanitize_text_field(wp_unslash($_GET['theme'])) : '';
        // phpcs:enable WordPress.Security.NonceVerification.Recommended
        return $action === 'upgrade-theme' && $theme === $slug;
    }

    /**
     * Pure helper: mutate a WP update_themes transient object with a parsed GitHub release.
     *
     * @param array<string, string> $release
     */
    public static function applyReleaseToTransient(
        object $transient,
        array $release,
        string $currentVersion,
        string $themeSlug
    ): object {
        $remoteVersion = (string) ($release['version'] ?? '');
        if ($remoteVersion === '') {
            return $transient;
        }

        if (!isset($transient->response) || !is_array($transient->response)) {
            $transient->response = [];
        }
        if (!isset($transient->no_update) || !is_array($transient->no_update)) {
            $transient->no_update = [];
        }

        $entry = [
            'theme'        => $themeSlug,
            'new_version'  => $remoteVersion,
            'url'          => (string) ($release['url'] ?? ''),
            'package'      => (string) ($release['package'] ?? ''),
            'requires'     => (string) ($release['requires'] ?? self::REQUIRES_WP),
            'requires_php' => (string) ($release['requires_php'] ?? self::REQUIRES_PHP),
        ];

        if (version_compare($remoteVersion, $currentVersion, '>')) {
            $transient->response[$themeSlug] = $entry;
            unset($transient->no_update[$themeSlug]);
        } else {
            unset($transient->response[$themeSlug]);
            $transient->no_update[$themeSlug] = $entry;
        }

        return $transient;
    }

    /**
     * Intercept Theme_Upgrader download for our private GitHub Release asset URL:
     * resolves the authenticated 302 redirect to a pre-signed URL cleanly (preventing S3 400 auth errors)
     * and validates the accompanying .sha256 checksum before WordPress extracts the ZIP.
     *
     * @param mixed  $reply
     * @param mixed  $package
     * @param object $upgrader
     * @return mixed
     */
    public function handlePrivatePackageDownload(mixed $reply, mixed $package, object $upgrader): mixed {
        if ($reply !== false || !is_string($package) || $package === '' || !self::isManagedPackageUrl($package)) {
            return $reply;
        }

        $tmpFile = self::downloadManagedAssetToTempFile($package);
        if (function_exists('is_wp_error') && is_wp_error($tmpFile)) {
            return $tmpFile;
        }
        if ($tmpFile === '' || !is_file($tmpFile)) {
            return new \WP_Error('es_download_failed', __('دانلود فایل بسته به‌روزرسانی از گیت‌هاب ناموفق بود.', 'erfansanat'));
        }

        // Verify package matches the active verified release and validate SHA-256 fail-closed (required)
        $check           = self::getLatestRelease(false);
        $expectedPackage = ($check['ok'] && !empty($check['release']['package']))
            ? (string) $check['release']['package']
            : '';
        if ($expectedPackage === '' || $expectedPackage !== $package) {
            @unlink($tmpFile);
            return new \WP_Error(
                'es_package_mismatch',
                __('بسته دانلودشده با آخرین نسخه تاییدشده مطابقت ندارد؛ عملیات به‌روزرسانی متوقف شد.', 'erfansanat')
            );
        }

        $sha256Url = !empty($check['release']['sha256_url'])
            ? (string) $check['release']['sha256_url']
            : '';

        if ($sha256Url === '') {
            @unlink($tmpFile);
            return new \WP_Error(
                'es_checksum_missing',
                __('این نسخه فایل چک‌سام SHA-256 ندارد و بدون اعتبارسنجی نصب نمی‌شود؛ عملیات به‌روزرسانی متوقف شد.', 'erfansanat')
            );
        }

        if (!self::isManagedPackageUrl($sha256Url)) {
            @unlink($tmpFile);
            return new \WP_Error(
                'es_checksum_unmanaged',
                __('آدرس فایل چک‌سام SHA-256 معتبر نیست؛ عملیات به‌روزرسانی متوقف شد.', 'erfansanat')
            );
        }

        $shaText = self::fetchManagedAssetText($sha256Url);
        if ($shaText === '') {
            @unlink($tmpFile);
            return new \WP_Error(
                'es_checksum_fetch_failed',
                __('دریافت فایل چک‌سام SHA-256 ناموفق بود؛ عملیات به‌روزرسانی متوقف شد.', 'erfansanat')
            );
        }

        $expectedHash = self::parseSha256Text($shaText);
        if ($expectedHash === '') {
            @unlink($tmpFile);
            return new \WP_Error(
                'es_checksum_invalid',
                __('فرمت فایل چک‌سام SHA-256 نامعتبر است؛ عملیات به‌روزرسانی متوقف شد.', 'erfansanat')
            );
        }

        if (!self::verifyFileChecksum($tmpFile, $expectedHash)) {
            @unlink($tmpFile);
            return new \WP_Error(
                'es_checksum_mismatch',
                __('اعتبارسنجی امنیتی SHA-256 بسته دانلودشده ناموفق بود؛ عملیات به‌روزرسانی متوقف شد.', 'erfansanat')
            );
        }

        return $tmpFile;
    }

    /**
     * Ensure extracted theme directory matches `ese-new-theme` (protects against source zipball folder names).
     *
     * @param string|\WP_Error     $source
     * @param string               $remoteSource
     * @param object               $upgrader
     * @param array<string, mixed> $hookExtra
     * @return string|\WP_Error
     */
    public function normalizeSourceDirectory(string|\WP_Error $source, string $remoteSource, object $upgrader, array $hookExtra = []): string|\WP_Error {
        if ((function_exists('is_wp_error') && is_wp_error($source)) || !is_string($source)) {
            return $source;
        }

        $targetTheme = isset($hookExtra['theme']) ? (string) $hookExtra['theme'] : '';
        $slug        = self::getActiveThemeSlug();
        if ($targetTheme !== $slug) {
            return $source;
        }

        $trimmedSource = rtrim($source, '/\\');
        $currentBase   = basename($trimmedSource);
        if ($currentBase === $slug) {
            return $source;
        }

        global $wp_filesystem;
        if (!is_object($wp_filesystem) || !method_exists($wp_filesystem, 'move')) {
            return $source;
        }

        $correctedSource = rtrim($remoteSource, '/\\') . '/' . $slug . '/';
        if ($wp_filesystem->move($source, $correctedSource, true)) {
            return $correctedSource;
        }

        return new \WP_Error('es_rename_failed', __('تغییر نام پوشه استخراج‌شده قالب به ese-new-theme ناموفق بود.', 'erfansanat'));
    }

    /**
     * Clear cached release metadata right after a theme upgrade completes.
     *
     * @param object               $upgrader
     * @param array<string, mixed> $hookExtra
     */
    public function handleUpgradeComplete(object $upgrader, array $hookExtra): void {
        if (($hookExtra['type'] ?? '') !== 'theme') {
            return;
        }
        $themes = [];
        if (!empty($hookExtra['themes']) && is_array($hookExtra['themes'])) {
            $themes = array_map('strval', $hookExtra['themes']);
        } elseif (!empty($hookExtra['theme'])) {
            $themes[] = (string) $hookExtra['theme'];
        }
        if (in_array(self::getActiveThemeSlug(), $themes, true)) {
            self::clearCache();
            if (function_exists('wp_clean_themes_cache')) {
                wp_clean_themes_cache(true);
            }
            self::flushThemeOpcache();
        }
    }

    /**
     * Invalidate PHP OPcache for all PHP files inside the active theme directory after upgrade
     * so shared/cPanel/LiteSpeed hosts never serve stale constants or classes from previous versions.
     */
    private static function flushThemeOpcache(): void {
        $canWpInvalidate = function_exists('wp_opcache_invalidate');
        $canRawInvalidate = function_exists('opcache_invalidate');
        if (!$canWpInvalidate && !$canRawInvalidate) {
            return;
        }

        $themeDir = function_exists('get_template_directory')
            ? (string) get_template_directory()
            : (defined('ERFAN_SANAT_DIR') ? (string) constant('ERFAN_SANAT_DIR') : '');
        if ($themeDir === '' || !is_dir($themeDir)) {
            return;
        }

        try {
            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($themeDir, \FilesystemIterator::SKIP_DOTS)
            );
            foreach ($iterator as $fileInfo) {
                if (!$fileInfo instanceof \SplFileInfo || !$fileInfo->isFile()) {
                    continue;
                }
                if (strtolower($fileInfo->getExtension()) !== 'php') {
                    continue;
                }
                $path = $fileInfo->getPathname();
                if ($canWpInvalidate) {
                    @wp_opcache_invalidate($path, true);
                } elseif ($canRawInvalidate) {
                    @opcache_invalidate($path, true);
                }
            }
        } catch (\Throwable) {
            // Safe no-op on restricted filesystems.
        }
    }

    /**
     * Build a UI-ready status summary for the Theme Options dashboard and AJAX checks.
     *
     * @return array{
     *     ok: bool,
     *     current_version: string,
     *     latest_version: string,
     *     update_available: bool,
     *     release_name: string,
     *     release_url: string,
     *     repo_url: string,
     *     published_at: string,
     *     published_fa: string,
     *     notes_html: string,
     *     upgrade_url: string,
     *     has_token: bool,
     *     token_via_constant: bool,
     *     masked_token: string,
     *     error: string,
     *     checked_at: int,
     *     checked_at_fa: string
     * }
     */
    public static function getStatusSummary(bool $forceRefresh = false): array {
        $slug           = self::getActiveThemeSlug();
        $currentVersion = self::getCurrentThemeVersion([], $slug);
        $check          = self::getLatestRelease($forceRefresh, !$forceRefresh);

        if ($forceRefresh && $check['ok'] && is_array($check['release']) && $currentVersion !== '') {
            self::syncWordPressUpdateTransient($check['release'], $currentVersion, $slug);
        }

        $release         = $check['release'];
        $latestVersion   = is_array($release) ? (string) ($release['version'] ?? '') : '';
        $updateAvailable = ($check['ok'] && $latestVersion !== '' && $currentVersion !== '' && version_compare($latestVersion, $currentVersion, '>'));

        $upgradeUrl = '';
        if ($updateAvailable && function_exists('wp_nonce_url')) {
            $canUpdate = !function_exists('current_user_can') || current_user_can('update_themes');
            if ($canUpdate) {
                $upgradePath = 'update.php?action=upgrade-theme&theme=' . rawurlencode($slug);
                if (self::isMultisite() && function_exists('network_admin_url')) {
                    $rawUpgradeUrl = network_admin_url($upgradePath);
                } elseif (function_exists('self_admin_url')) {
                    $rawUpgradeUrl = self_admin_url($upgradePath);
                } else {
                    $rawUpgradeUrl = '';
                }
                if ($rawUpgradeUrl !== '') {
                    // Decode HTML entities (`&amp;` / `&#038;`) added by wp_nonce_url() so JSON/JS
                    // consumers never navigate to `?action=upgrade-theme&amp;theme=...` while HTML
                    // attributes continue escaping safely via esc_url().
                    $upgradeUrl = html_entity_decode(
                        (string) wp_nonce_url($rawUpgradeUrl, 'upgrade-theme_' . $slug),
                        ENT_QUOTES,
                        'UTF-8'
                    );
                }
            }
        }

        $publishedAt = is_array($release) ? (string) ($release['published_at'] ?? '') : '';
        $publishedFa = ($publishedAt !== '' && function_exists('es_persian_date'))
            ? es_persian_date($publishedAt, 'j F Y')
            : $publishedAt;

        $checkedAt   = (int) ($check['checked_at'] ?? 0);
        $checkedAtFa = ($checkedAt > 0 && function_exists('es_persian_date'))
            ? es_persian_date($checkedAt, 'j F Y')
            : '';

        $notesRaw  = is_array($release) ? (string) ($release['notes'] ?? '') : '';
        $notesHtml = self::formatReleaseNotesHtml($notesRaw);

        return [
            'ok'                 => (bool) $check['ok'],
            'current_version'    => $currentVersion,
            'latest_version'     => $latestVersion,
            'update_available'   => $updateAvailable,
            'release_name'       => is_array($release) ? (string) ($release['name'] ?? '') : '',
            'release_url'        => is_array($release) ? (string) ($release['url'] ?? '') : ('https://github.com/' . self::REPO_OWNER . '/' . self::REPO_NAME . '/releases'),
            'repo_url'           => 'https://github.com/' . self::REPO_OWNER . '/' . self::REPO_NAME . '/releases',
            'published_at'       => $publishedAt,
            'published_fa'       => $publishedFa,
            'notes_html'         => $notesHtml,
            'upgrade_url'        => $upgradeUrl,
            'has_token'          => self::hasToken(),
            'token_via_constant' => self::isTokenConstantDefined(),
            'masked_token'       => self::getMaskedToken(),
            'error'              => (string) ($check['error'] ?? ''),
            'checked_at'         => $checkedAt,
            'checked_at_fa'      => $checkedAtFa,
        ];
    }

    /**
     * Format Markdown release notes safely into compact, escaped HTML.
     */
    public static function formatReleaseNotesHtml(string $markdown): string {
        $trimmed = trim($markdown);
        if ($trimmed === '') {
            return '';
        }

        $lines  = preg_split('/\r\n|\r|\n/', $trimmed) ?: [];
        $out    = [];
        $inList = false;

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || $line === '---') {
                if ($inList) {
                    $out[]  = '</ul>';
                    $inList = false;
                }
                continue;
            }

            if (preg_match('/^#{1,4}\s+(.+)$/', $line, $m)) {
                if ($inList) {
                    $out[]  = '</ul>';
                    $inList = false;
                }
                $out[] = '<h5>' . self::formatInlineMarkdown($m[1]) . '</h5>';
                continue;
            }

            if (preg_match('/^[-*]\s+(.+)$/', $line, $m)) {
                if (!$inList) {
                    $out[]  = '<ul>';
                    $inList = true;
                }
                $out[] = '<li>' . self::formatInlineMarkdown($m[1]) . '</li>';
                continue;
            }

            if ($inList) {
                $out[]  = '</ul>';
                $inList = false;
            }
            $out[] = '<p>' . self::formatInlineMarkdown($line) . '</p>';
        }

        if ($inList) {
            $out[] = '</ul>';
        }

        return implode("\n", $out);
    }

    /**
     * Safely format inline bold and code spans inside release notes.
     */
    private static function formatInlineMarkdown(string $text): string {
        $escaped = function_exists('esc_html')
            ? esc_html($text)
            : htmlspecialchars($text, ENT_QUOTES, 'UTF-8');

        $escaped = (string) preg_replace('/`([^`]+)`/', '<code>$1</code>', $escaped);
        $escaped = (string) preg_replace('/\*\*([^*]+)\*\*/', '<strong>$1</strong>', $escaped);

        return $escaped;
    }

    /**
     * Download a managed GitHub release asset to a temp file, resolving private API 302 redirects cleanly.
     *
     * @return string|\WP_Error
     */
    private static function downloadManagedAssetToTempFile(string $assetUrl): string|\WP_Error {
        if (!function_exists('download_url') && defined('ABSPATH')) {
            $filePhp = ABSPATH . 'wp-admin/includes/file.php';
            if (is_file($filePhp)) {
                require_once $filePhp;
            }
        }

        $token  = self::getToken();
        $isApi  = str_starts_with($assetUrl, 'https://api.github.com/');
        $accept = str_contains($assetUrl, '/zipball/')
            ? 'application/vnd.github+json'
            : 'application/octet-stream';

        if ($isApi && $token !== '' && function_exists('wp_remote_get') && function_exists('wp_remote_retrieve_response_code')) {
            // Step 1: Ask GitHub API for the signed redirect URL without auto-following so Authorization is never sent to AWS S3
            $res = wp_remote_get($assetUrl, [
                'timeout'     => 30,
                'redirection' => 0,
                'headers'     => self::buildApiHeaders($token, $accept),
            ]);

            if (function_exists('is_wp_error') && is_wp_error($res)) {
                return $res;
            }

            $code = (int) wp_remote_retrieve_response_code($res);
            if ($code >= 300 && $code < 400 && function_exists('wp_remote_retrieve_header')) {
                $location = self::normalizeHttpsRedirectUrl(wp_remote_retrieve_header($res, 'location'));
                if ($location !== '' && function_exists('download_url')) {
                    return download_url($location, 300);
                }
            }

            if ($code >= 200 && $code < 300 && function_exists('wp_tempnam') && function_exists('wp_remote_retrieve_body')) {
                $tmp = wp_tempnam($assetUrl);
                if (is_string($tmp) && $tmp !== '') {
                    $written = @file_put_contents($tmp, (string) wp_remote_retrieve_body($res));
                    if ($written !== false) {
                        return $tmp;
                    }
                    @unlink($tmp);
                }
            }

            return new \WP_Error(
                'es_github_asset_download_failed',
                sprintf(__('دانلود بسته از مخزن خصوصی گیت‌هاب ناموفق بود (کد HTTP %d).', 'erfansanat'), $code)
            );
        }

        if (function_exists('download_url')) {
            return download_url($assetUrl, 300);
        }

        return new \WP_Error('es_download_unavailable', __('تابع download_url وردپرس در دسترس نیست.', 'erfansanat'));
    }

    /**
     * Fetch small text asset (such as .sha256) from GitHub Releases cleanly.
     */
    private static function fetchManagedAssetText(string $assetUrl): string {
        if (!function_exists('wp_remote_retrieve_response_code') || !function_exists('wp_remote_retrieve_body')) {
            return '';
        }
        $httpGet = function_exists('wp_safe_remote_get') ? 'wp_safe_remote_get' : (function_exists('wp_remote_get') ? 'wp_remote_get' : '');
        if ($httpGet === '') {
            return '';
        }

        $token = self::getToken();
        $isApi = str_starts_with($assetUrl, 'https://api.github.com/');

        if ($isApi && $token !== '') {
            $res = $httpGet($assetUrl, [
                'timeout'     => 15,
                'redirection' => 0,
                'headers'     => self::buildApiHeaders($token, 'application/octet-stream'),
            ]);
            if (function_exists('is_wp_error') && is_wp_error($res)) {
                return '';
            }
            $code = (int) wp_remote_retrieve_response_code($res);
            if ($code >= 300 && $code < 400 && function_exists('wp_remote_retrieve_header')) {
                $location = self::normalizeHttpsRedirectUrl(wp_remote_retrieve_header($res, 'location'));
                if ($location === '') {
                    return '';
                }
                $signedRes = $httpGet($location, ['timeout' => 15]);
                if (function_exists('is_wp_error') && is_wp_error($signedRes)) {
                    return '';
                }
                return (int) wp_remote_retrieve_response_code($signedRes) === 200
                    ? (string) wp_remote_retrieve_body($signedRes)
                    : '';
            }
            return $code === 200 ? (string) wp_remote_retrieve_body($res) : '';
        }

        $res = $httpGet($assetUrl, ['timeout' => 15]);
        if (function_exists('is_wp_error') && is_wp_error($res)) {
            return '';
        }
        return (int) wp_remote_retrieve_response_code($res) === 200
            ? (string) wp_remote_retrieve_body($res)
            : '';
    }

    /**
     * Normalize a Location response header (string or array) and enforce HTTPS + SSRF validation.
     */
    private static function normalizeHttpsRedirectUrl(mixed $rawLocation): string {
        if (is_array($rawLocation)) {
            $rawLocation = reset($rawLocation);
        }
        if (!is_string($rawLocation)) {
            return '';
        }
        $location = trim($rawLocation);
        if ($location === '' || !str_starts_with(strtolower($location), 'https://')) {
            return '';
        }
        if (function_exists('wp_http_validate_url') && !wp_http_validate_url($location)) {
            return '';
        }
        return $location;
    }

    /**
     * Synchronize the verified GitHub release directly into WordPress's `update_themes` site transient
     * without blocking on `api.wordpress.org` during AJAX update checks.
     *
     * @param array<string, string> $release
     */
    private static function syncWordPressUpdateTransient(array $release, string $currentVersion, string $slug): void {
        if (!function_exists('get_site_transient') || !function_exists('set_site_transient')) {
            return;
        }

        $wpTransient = get_site_transient('update_themes');
        if (!is_object($wpTransient)) {
            $wpTransient               = new \stdClass();
            $wpTransient->last_checked = time();
            $wpTransient->checked      = [];
            $wpTransient->response     = [];
            $wpTransient->no_update    = [];
        }
        if (!isset($wpTransient->checked) || !is_array($wpTransient->checked)) {
            $wpTransient->checked = [];
        }
        $wpTransient->checked[$slug] = $currentVersion;
        if (!isset($wpTransient->last_checked)) {
            $wpTransient->last_checked = time();
        }

        $updated = self::applyReleaseToTransient($wpTransient, $release, $currentVersion, $slug);
        set_site_transient('update_themes', $updated);
    }

    /**
     * Build standard GitHub REST API headers.
     *
     * @return array<string, string>
     */
    private static function buildApiHeaders(string $token, string $accept): array {
        $ver = function_exists('es_theme_version')
            ? es_theme_version()
            : (defined('ERFAN_SANAT_VERSION') ? (string) ERFAN_SANAT_VERSION : '2.7.8');
        $headers = [
            'Accept'               => $accept,
            'User-Agent'           => 'ErfanSanat-Theme/' . $ver,
            'X-GitHub-Api-Version' => '2022-11-28',
        ];
        if ($token !== '') {
            $headers['Authorization'] = 'Bearer ' . $token;
        }
        return $headers;
    }

    /**
     * Save check result into transient cache.
     *
     * @param array<string, mixed> $result
     */
    private static function storeCache(array $result, int $ttl): void {
        self::setThemeTransient(self::CACHE_TRANSIENT, $result, $ttl);
    }

    /**
     * Whether WordPress is running in Multisite mode.
     */
    private static function isMultisite(): bool {
        return function_exists('is_multisite') && is_multisite();
    }

    /**
     * Read option using network-wide site option in Multisite, or single-site option otherwise.
     */
    private static function getThemeOption(string $option, mixed $default = false): mixed {
        if (self::isMultisite() && function_exists('get_site_option')) {
            return get_site_option($option, $default);
        }
        return function_exists('get_option') ? get_option($option, $default) : $default;
    }

    /**
     * Update option using network-wide site option in Multisite, or single-site option otherwise.
     */
    private static function updateThemeOption(string $option, mixed $value, bool $autoload = false): bool {
        if (self::isMultisite() && function_exists('update_site_option')) {
            return (bool) update_site_option($option, $value);
        }
        return function_exists('update_option') ? (bool) update_option($option, $value, $autoload) : false;
    }

    /**
     * Delete option using network-wide site option in Multisite, or single-site option otherwise.
     */
    private static function deleteThemeOption(string $option): bool {
        if (self::isMultisite() && function_exists('delete_site_option')) {
            return (bool) delete_site_option($option);
        }
        return function_exists('delete_option') ? (bool) delete_option($option) : false;
    }

    /**
     * Read transient using network-wide site transient in Multisite, or single-site transient otherwise.
     */
    private static function getThemeTransient(string $transient): mixed {
        if (self::isMultisite() && function_exists('get_site_transient')) {
            return get_site_transient($transient);
        }
        return function_exists('get_transient') ? get_transient($transient) : false;
    }

    /**
     * Write transient using network-wide site transient in Multisite, or single-site transient otherwise.
     */
    private static function setThemeTransient(string $transient, mixed $value, int $expiration = 0): bool {
        if (self::isMultisite() && function_exists('set_site_transient')) {
            return (bool) set_site_transient($transient, $value, $expiration);
        }
        return function_exists('set_transient') ? (bool) set_transient($transient, $value, $expiration) : false;
    }

    /**
     * Delete transient using network-wide site transient in Multisite, or single-site transient otherwise.
     */
    private static function deleteThemeTransient(string $transient): bool {
        if (self::isMultisite() && function_exists('delete_site_transient')) {
            return (bool) delete_site_transient($transient);
        }
        return function_exists('delete_transient') ? (bool) delete_transient($transient) : false;
    }

    /**
     * Resolve active theme slug safely.
     */
    private static function getActiveThemeSlug(): string {
        if (function_exists('get_template')) {
            $tpl = (string) get_template();
            if ($tpl !== '') {
                return $tpl;
            }
        }
        return self::THEME_SLUG;
    }

    /**
     * Resolve current installed theme version safely.
     *
     * @param array<string, mixed> $checkedMap
     */
    private static function getCurrentThemeVersion(array $checkedMap, string $slug): string {
        if (isset($checkedMap[$slug]) && is_string($checkedMap[$slug])) {
            $checkedVer = trim($checkedMap[$slug]);
            if ($checkedVer !== '') {
                return $checkedVer;
            }
        }
        if (function_exists('es_read_style_css_version')) {
            $themeDir = function_exists('get_template_directory')
                ? (string) get_template_directory()
                : (defined('ERFAN_SANAT_DIR') ? (string) constant('ERFAN_SANAT_DIR') : '');
            if ($themeDir !== '') {
                $directVer = es_read_style_css_version($themeDir . '/style.css');
                if ($directVer !== '') {
                    return $directVer;
                }
            }
        }
        if (function_exists('wp_get_theme')) {
            $theme = wp_get_theme($slug);
            if (is_object($theme) && (!method_exists($theme, 'exists') || $theme->exists()) && method_exists($theme, 'get')) {
                $themeVer = trim((string) $theme->get('Version'));
                if ($themeVer !== '') {
                    return $themeVer;
                }
            }
        }
        if (defined('ERFAN_SANAT_VERSION')) {
            $ver = trim((string) constant('ERFAN_SANAT_VERSION'));
            if ($ver !== '') {
                return $ver;
            }
        }
        return '';
    }
}
