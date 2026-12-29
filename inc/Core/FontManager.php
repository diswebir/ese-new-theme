<?php
/**
 * Centralized Portable Font & Typography Manager.
 * Handles built-in & custom uploaded fonts, portable theme-relative path resolution,
 * legacy URL healing, binary font validation, dynamic @font-face & CSS token generation,
 * and smart WOFF2 preload selection.
 *
 * @package ErfanSanat\Theme
 */

namespace ErfanSanat\Theme\Core;

defined('ABSPATH') || exit;

class FontManager {

    public const SYSTEM_FONT_STACK = '-apple-system, BlinkMacSystemFont, "Segoe UI", Tahoma, sans-serif';
    public const MONO_FONT_STACK   = 'ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", monospace';
    public const MAX_FONT_BYTES             = 5242880; // 5 MB
    public const CUSTOM_FONTS_CSS_TRANSIENT  = 'es_custom_fonts_css_v1';
    public const ADMIN_TYPO_CSS_TRANSIENT    = 'es_admin_typo_css_v1';
    public const BUILTIN_FONTS_CSS_TRANSIENT = 'es_builtin_fonts_css_v1';

    /**
     * Request-scoped memo caches (cleared on font/options mutation).
     *
     * @var array<string, mixed>|null
     */
    private static ?array $availableFontsCache = null;

    /**
     * @var array<int, array<string, string>>
     */
    private static array $fontChoicesCache = [];

    /**
     * Clear in-memory and persistent transient caches for font metadata and generated CSS.
     */
    public static function clearCache(): void {
        self::$availableFontsCache = null;
        self::$fontChoicesCache    = [];
        if (function_exists('delete_transient')) {
            delete_transient(self::CUSTOM_FONTS_CSS_TRANSIENT);
            delete_transient(self::ADMIN_TYPO_CSS_TRANSIENT);
            delete_transient(self::BUILTIN_FONTS_CSS_TRANSIENT);
        }
    }

    /**
     * Allowed static font weights.
     *
     * @var array<int|string, string>
     */
    public const STATIC_WEIGHTS = [
        '100' => '100 (Thin)',
        '200' => '200 (ExtraLight)',
        '300' => '300 (Light)',
        '400' => '400 (Regular)',
        '500' => '500 (Medium)',
        '600' => '600 (SemiBold)',
        '700' => '700 (Bold)',
        '800' => '800 (ExtraBold)',
        '900' => '900 (Black)',
    ];

    /**
     * Allowed font file extensions and CSS format() names.
     *
     * @var array<string, string>
     */
    public const FONT_FORMATS = [
        'woff2' => 'woff2',
        'woff'  => 'woff',
        'ttf'   => 'truetype',
        'otf'   => 'opentype',
    ];

    /**
     * Initialize FontManager hooks.
     */
    public static function init(): void {
        add_action('admin_head', [self::class, 'outputAdminTypographyHead'], 30);
    }

    /**
     * Return built-in theme font definitions.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function getBuiltInFonts(): array {
        return [
            'Vazirmatn' => [
                'slug'   => 'vazirmatn',
                'label'  => __('وزیرمتن (Vazirmatn - بارگذاری محلی سریع)', 'erfansanat'),
                'family' => 'Vazirmatn',
                'mode'   => 'variable',
                'builtin'=> true,
                'files'  => [
                    'arabic' => ['woff2' => 'assets/fonts/vazirmatn-arabic.woff2'],
                    'latin'  => ['woff2' => 'assets/fonts/vazirmatn-latin.woff2'],
                ],
            ],
            'system' => [
                'slug'   => 'system',
                'label'  => __('فونت پیش‌فرض سیستم عامل', 'erfansanat'),
                'family' => 'system',
                'mode'   => 'system',
                'builtin'=> true,
                'files'  => [],
            ],
        ];
    }

    /**
     * Get sanitized custom fonts from options.
     *
     * @param array<string, mixed>|null $options Optional options array override (for tests).
     * @return array<int, array<string, mixed>>
     */
    public static function getCustomFonts(?array $options = null): array {
        $raw = $options !== null
            ? ($options['custom_fonts'] ?? [])
            : (function_exists('es_opt') ? es_opt('custom_fonts', []) : []);

        return self::sanitizeCustomFonts($raw);
    }

    /**
     * Get all available fonts (built-in + custom uploaded), keyed by CSS font-family / key.
     *
     * @param array<string, mixed>|null $options Optional options array override.
     * @return array<string, array<string, mixed>>
     */
    public static function getAvailableFonts(?array $options = null): array {
        if ($options === null && self::$availableFontsCache !== null) {
            return self::$availableFontsCache;
        }

        $fonts = self::getBuiltInFonts();

        foreach (self::getCustomFonts($options) as $font) {
            $family = (string) ($font['family'] ?? '');
            if ($family !== '') {
                $fonts[$family] = $font;
            }
        }

        if ($options === null) {
            self::$availableFontsCache = $fonts;
        }

        return $fonts;
    }

    /**
     * Get select choices array for Admin dropdowns.
     *
     * @param bool                      $includeInherit Whether to prepend 'inherit'.
     * @param array<string, mixed>|null $options        Optional options override.
     * @return array<string, string>
     */
    public static function getFontChoices(bool $includeInherit = false, ?array $options = null): array {
        $cacheSlot = $includeInherit ? 1 : 0;
        if ($options === null && isset(self::$fontChoicesCache[$cacheSlot])) {
            return self::$fontChoicesCache[$cacheSlot];
        }

        $choices = [];
        if ($includeInherit) {
            $choices['inherit'] = __('ارث‌بری از فونت پایه سایت', 'erfansanat');
        }

        foreach (self::getAvailableFonts($options) as $key => $font) {
            $label = (string) ($font['label'] ?? $key);
            if (empty($font['builtin'])) {
                $label .= __(' (فونت آپلودی)', 'erfansanat');
            }
            $choices[$key] = $label;
        }

        if ($options === null) {
            self::$fontChoicesCache[$cacheSlot] = $choices;
        }

        return $choices;
    }

    /**
     * Convert any theme/upload font URL or relative path into a portable relative path.
     * Rejects local file-scheme URIs, javascript:, data:, vbscript:, and directory traversal (..).
     */
    public static function toPortableFontPath(string $pathOrUrl): string {
        $trimmed = trim(str_replace('\\', '/', $pathOrUrl));
        if ($trimmed === '') {
            return '';
        }

        if (preg_match('/^\s*(file|javascript|data|vbscript):/i', $trimmed)) {
            return '';
        }

        if (str_contains($trimmed, '..')) {
            return '';
        }

        // Extract portable theme font path from any full or legacy theme URL
        if (preg_match('#(?:^|/)(?:wp-content/themes/[^/]+/)?(assets/fonts/[a-zA-Z0-9_./-]+)$#i', $trimmed, $m)) {
            $rel = ltrim($m[1], '/');
            return self::hasAllowedFontExtension($rel) ? $rel : '';
        }

        // Extract portable WordPress uploads path
        if (preg_match('#(?:^|/)wp-content/(uploads/[a-zA-Z0-9_./-]+)$#i', $trimmed, $m)) {
            $rel = ltrim($m[1], '/');
            return self::hasAllowedFontExtension($rel) ? $rel : '';
        }

        if (preg_match('#^uploads/[a-zA-Z0-9_./-]+$#i', $trimmed)) {
            return self::hasAllowedFontExtension($trimmed) ? $trimmed : '';
        }

        // Bare font filename inside assets/fonts/
        if (preg_match('#^[a-zA-Z0-9_-]+\.(woff2|woff|ttf|otf)$#i', $trimmed)) {
            return 'assets/fonts/' . $trimmed;
        }

        return '';
    }

    /**
     * Check if a path ends with an allowed font extension (ignoring query string).
     */
    protected static function hasAllowedFontExtension(string $path): bool {
        $clean = (string) strtok($path, '?#');
        $ext   = strtolower(pathinfo($clean, PATHINFO_EXTENSION));
        return array_key_exists($ext, self::FONT_FORMATS);
    }

    /**
     * Resolve a portable font path (or legacy theme font URL) into a valid runtime URL
     * with deterministic content-hash cache-busting when local file exists.
     */
    public static function resolveFontUrl(string $storedPath): string {
        $portable = self::toPortableFontPath($storedPath);
        if ($portable === '') {
            // Allow valid external https:// font URLs if explicitly stored, never local file-scheme URIs
            $trimmed = trim($storedPath);
            if (preg_match('#^https?://#i', $trimmed) && !preg_match('#/wp-content/themes/#i', $trimmed)) {
                return function_exists('esc_url_raw') ? esc_url_raw($trimmed) : $trimmed;
            }
            return '';
        }

        if (str_starts_with($portable, 'assets/fonts/')) {
            $fullPath = function_exists('get_theme_file_path')
                ? get_theme_file_path($portable)
                : (defined('ERFAN_SANAT_DIR') ? ERFAN_SANAT_DIR . '/' . $portable : '');
            $url = function_exists('get_theme_file_uri')
                ? get_theme_file_uri($portable)
                : (defined('ERFAN_SANAT_URI') ? ERFAN_SANAT_URI . '/' . $portable : $portable);

            if ($fullPath !== '' && file_exists($fullPath)) {
                $ver = function_exists('es_asset_version')
                    ? es_asset_version($fullPath)
                    : (substr((string) @md5_file($fullPath), 0, 10) ?: '1');
                return function_exists('add_query_arg') ? add_query_arg('v', $ver, $url) : ($url . '?v=' . $ver);
            }
            return $url;
        }

        if (str_starts_with($portable, 'uploads/') && function_exists('wp_upload_dir')) {
            $uploadDir = wp_upload_dir();
            $rel       = substr($portable, strlen('uploads/'));
            $baseUrl   = rtrim((string) ($uploadDir['baseurl'] ?? ''), '/');
            $baseDir   = rtrim((string) ($uploadDir['basedir'] ?? ''), '/\\');
            $fullPath  = $baseDir . '/' . $rel;
            $url       = $baseUrl . '/' . $rel;
            if ($baseDir !== '' && file_exists($fullPath)) {
                $ver = function_exists('es_asset_version')
                    ? es_asset_version($fullPath)
                    : (substr((string) @md5_file($fullPath), 0, 10) ?: '1');
                return function_exists('add_query_arg') ? add_query_arg('v', $ver, $url) : ($url . '?v=' . $ver);
            }
            return $url;
        }

        return '';
    }

    /**
     * Heal legacy hardcoded theme font URLs and strip local file-scheme URLs from custom CSS blocks.
     */
    public static function normalizeLegacyFontUrlsInCss(string $css): string {
        if ($css === '') {
            return '';
        }

        // Remove comma-separated local file-scheme url() entries cleanly
        $css = (string) preg_replace(
            '/\s*,\s*url\(\s*[\'"]?file:\/{3}[^)]*[\'"]?\s*\)(?:\s*format\(\s*[\'"][^\'"]*[\'"]\s*\))?/i',
            '',
            $css
        );
        $css = (string) preg_replace(
            '/url\(\s*[\'"]?file:\/{3}[^)]*[\'"]?\s*\)(?:\s*format\(\s*[\'"][^\'"]*[\'"]\s*\))?\s*,\s*/i',
            '',
            $css
        );
        $css = (string) preg_replace(
            '/url\(\s*[\'"]?file:\/{3}[^)]*[\'"]?\s*\)(?:\s*format\(\s*[\'"][^\'"]*[\'"]\s*\))?/i',
            'none',
            $css
        );

        // Rewrite legacy domain/host theme font URLs to current dynamic theme URI
        $css = (string) preg_replace_callback(
            '#https?://[^/"\'\s)]+/(?:[^"\'\s)]*/)?wp-content/themes/[^/"\'\s)]+/(assets/fonts/[a-zA-Z0-9_./-]+)#i',
            static function (array $m): string {
                $resolved = self::resolveFontUrl($m[1]);
                return $resolved !== '' ? $resolved : $m[0];
            },
            $css
        );

        return $css;
    }

    /**
     * Validate font file binary magic bytes against its extension.
     */
    public static function validateFontBinary(string $filePath, string $ext): bool {
        $ext = strtolower(trim($ext));
        if (!array_key_exists($ext, self::FONT_FORMATS) || !is_file($filePath) || !is_readable($filePath)) {
            return false;
        }

        $size = filesize($filePath);
        if ($size === false || $size < 12 || $size > self::MAX_FONT_BYTES) {
            return false;
        }

        $fh = fopen($filePath, 'rb');
        if ($fh === false) {
            return false;
        }
        $header = fread($fh, 12);
        fclose($fh);

        if ($header === false || strlen($header) < 4) {
            return false;
        }

        $magic4 = substr($header, 0, 4);

        return match ($ext) {
            'woff2' => $magic4 === 'wOF2',
            'woff'  => $magic4 === 'wOFF',
            'ttf'   => $magic4 === "\x00\x01\x00\x00" || $magic4 === 'true' || $magic4 === 'typ1',
            'otf'   => $magic4 === 'OTTO' || $magic4 === "\x00\x01\x00\x00",
            default => false,
        };
    }

    /**
     * Ensure custom fonts live outside the theme directory so theme updates
     * cannot remove them. The dedicated directory stays protected from PHP
     * execution, and only validated font files are stored there.
     */
    public static function ensureCustomFontsDirectory(): string {
        $uploadDir = function_exists('wp_upload_dir') ? wp_upload_dir() : [];
        $baseDir   = rtrim((string) ($uploadDir['basedir'] ?? ''), '/\\') . '/ese-fonts';
        if ($baseDir === '/ese-fonts' || $baseDir === 'ese-fonts') {
            return '';
        }

        if (!is_dir($baseDir)) {
            if (function_exists('wp_mkdir_p')) {
                wp_mkdir_p($baseDir);
            } else {
                @mkdir($baseDir, 0755, true);
            }
        }

        if (!is_dir($baseDir) || !is_writable($baseDir)) {
            return '';
        }

        $indexFile = $baseDir . '/index.php';
        if (!file_exists($indexFile)) {
            @file_put_contents($indexFile, "<?php\n// Silence is golden.\n");
        }

        $htaccessFile = $baseDir . '/.htaccess';
        if (!file_exists($htaccessFile)) {
            $rules  = "# Protect custom font directory from script execution\n";
            $rules .= "<FilesMatch \"\\.(php|phtml|php3|php4|php5|php7|php8|phar|cgi|pl|py|sh)$\">\n";
            $rules .= "    <IfModule mod_authz_core.c>\n        Require all denied\n    </IfModule>\n";
            $rules .= "    <IfModule !mod_authz_core.c>\n        Order allow,deny\n        Deny from all\n    </IfModule>\n";
            $rules .= "</FilesMatch>\n";
            @file_put_contents($htaccessFile, $rules);
        }

        return $baseDir;
    }

    /**
     * Handle custom font upload from admin AJAX request.
     *
     * @param array<string, mixed> $post
     * @param array<string, mixed> $files
     * @return array{success: bool, message: string, font?: array<string, mixed>}
     */
    public static function handleFontUpload(array $post, array $files): array {
        $label        = isset($post['font_label']) ? sanitize_text_field((string) $post['font_label']) : '';
        $family       = isset($post['font_family']) ? self::sanitizeFontFamilyIdentifier((string) $post['font_family']) : '';
        $mode         = isset($post['font_mode']) && $post['font_mode'] === 'static' ? 'static' : 'variable';
        $hasRangePost = array_key_exists('unicode_range', $post);
        $unicodeRange = ($hasRangePost && is_string($post['unicode_range']))
            ? self::sanitizeUnicodeRange($post['unicode_range'])
            : '';

        if ($label === '' || $family === '') {
            return [
                'success' => false,
                'message' => __('لطفاً نام نمایشی فونت و نام انگلیسی CSS (font-family) را به درستی وارد نمایید.', 'erfansanat'),
            ];
        }

        if (in_array(strtolower($family), ['vazirmatn', 'system', 'inherit', 'sans-serif', 'serif', 'monospace', 'dashicons'], true)) {
            return [
                'success' => false,
                'message' => __('این نام فونت رزرو شده است. لطفاً نام دیگری انتخاب کنید.', 'erfansanat'),
            ];
        }

        $slug = function_exists('sanitize_title') ? sanitize_title($family) : strtolower((string) preg_replace('/[^a-z0-9_-]+/i', '-', $family));
        $slug = trim($slug, '-');
        if ($slug === '') {
            return [
                'success' => false,
                'message' => __('نام خانواده فونت معتبر نیست.', 'erfansanat'),
            ];
        }

        $baseDir = self::ensureCustomFontsDirectory();
        if ($baseDir === '') {
            return [
                'success' => false,
                'message' => __('پوشه پایدار فونت‌ها در uploads در دسترس نیست.', 'erfansanat'),
            ];
        }
        $fontDir = $baseDir . '/' . $slug;
        if (!is_dir($fontDir)) {
            if (function_exists('wp_mkdir_p')) {
                wp_mkdir_p($fontDir);
            } else {
                @mkdir($fontDir, 0755, true);
            }
        }

        $savedFiles  = [];
        $stagedMoves = [];
        $errors      = [];

        if ($mode === 'variable') {
            $savedGroup = self::processUploadedWeightGroup('variable', $files, $fontDir, $slug, $errors, $stagedMoves);
            if (!empty($savedGroup)) {
                $savedFiles['variable'] = $savedGroup;
            }
        } else {
            foreach (array_keys(self::STATIC_WEIGHTS) as $weight) {
                $weightKey  = (string) $weight;
                $savedGroup = self::processUploadedWeightGroup($weightKey, $files, $fontDir, $slug, $errors, $stagedMoves);
                if (!empty($savedGroup)) {
                    $savedFiles[$weightKey] = $savedGroup;
                }
            }
        }

        if (!empty($errors)) {
            // Discard only staged .tmp files so existing live font files on disk remain intact.
            foreach ($stagedMoves as $move) {
                $stage = (string) ($move['stage'] ?? '');
                if ($stage !== '' && is_file($stage)) {
                    @unlink($stage);
                }
            }

            return [
                'success' => false,
                'message' => implode(' ', $errors),
            ];
        }

        if (empty($savedFiles)) {
            foreach ($stagedMoves as $move) {
                $stage = (string) ($move['stage'] ?? '');
                if ($stage !== '' && is_file($stage)) {
                    @unlink($stage);
                }
            }

            return [
                'success' => false,
                'message' => __('حداقل یک فایل فونت معتبر (woff2، woff یا ttf) انتخاب کنید.', 'erfansanat'),
            ];
        }

        foreach ($stagedMoves as $move) {
            $stage = (string) ($move['stage'] ?? '');
            $dest  = (string) ($move['dest'] ?? '');
            if ($stage === '' || $dest === '' || !@rename($stage, $dest)) {
                foreach ($stagedMoves as $cleanupMove) {
                    $cleanupStage = (string) ($cleanupMove['stage'] ?? '');
                    if ($cleanupStage !== '' && is_file($cleanupStage)) {
                        @unlink($cleanupStage);
                    }
                }
                return [
                    'success' => false,
                    'message' => __('انتقال نهایی فایل فونت به پوشه مقصد ناموفق بود.', 'erfansanat'),
                ];
            }
        }

        $existingFonts = self::getCustomFonts();
        $mergedFiles   = $savedFiles;

        // Merge with existing entry if re-uploading additional weights to same family
        $updated = [];
        $found   = false;
        foreach ($existingFonts as $item) {
            if (($item['slug'] ?? '') === $slug || strcasecmp((string) ($item['family'] ?? ''), $family) === 0) {
                $found = true;
                if (($item['mode'] ?? '') === $mode && isset($item['files']) && is_array($item['files'])) {
                    foreach ($item['files'] as $w => $fmts) {
                        if (!isset($mergedFiles[$w])) {
                            $mergedFiles[$w] = $fmts;
                        } else {
                            $mergedFiles[$w] = array_merge($fmts, $mergedFiles[$w]);
                        }
                    }
                }
                $existingRange  = self::sanitizeUnicodeRange((string) ($item['unicode_range'] ?? ''));
                $effectiveRange = $hasRangePost ? $unicodeRange : $existingRange;
                $entry          = [
                    'slug'   => $slug,
                    'label'  => $label,
                    'family' => $family,
                    'mode'   => $mode,
                    'files'  => $mergedFiles,
                ];
                if ($effectiveRange !== '') {
                    $entry['unicode_range'] = $effectiveRange;
                }
                $updated[] = $entry;
            } else {
                $updated[] = $item;
            }
        }

        if (!$found) {
            $entry = [
                'slug'   => $slug,
                'label'  => $label,
                'family' => $family,
                'mode'   => $mode,
                'files'  => $mergedFiles,
            ];
            if ($unicodeRange !== '') {
                $entry['unicode_range'] = $unicodeRange;
            }
            $updated[] = $entry;
        }

        self::persistCustomFonts($updated);

        $savedEntry = end($updated);
        foreach ($updated as $entry) {
            if (($entry['slug'] ?? '') === $slug) {
                $savedEntry = $entry;
                break;
            }
        }

        return [
            'success' => true,
            'message' => sprintf(__('فونت «%s» با موفقیت در uploads ذخیره و فعال شد.', 'erfansanat'), $label),
            'font'    => $savedEntry,
        ];
    }

    /**
     * Process uploaded font files for a single weight slot ('variable' or '100'..'900').
     *
     * @param string               $weightSlot
     * @param array<string, mixed>              $files
     * @param string                            $fontDir
     * @param string                            $slug
     * @param array<int, string>                $errors
     * @param array<int, array<string, string>> $stagedMoves
     * @return array<string, string>
     */
    protected static function processUploadedWeightGroup(
        string $weightSlot,
        array $files,
        string $fontDir,
        string $slug,
        array &$errors,
        array &$stagedMoves = []
    ): array {
        $saved = [];

        if (!isset($files['font_files']) || !is_array($files['font_files'])) {
            return $saved;
        }

        $ff = $files['font_files'];
        foreach (array_keys(self::FONT_FORMATS) as $ext) {
            if (!isset($ff['name'][$weightSlot][$ext]) || empty($ff['name'][$weightSlot][$ext])) {
                continue;
            }

            $errCode = (int) ($ff['error'][$weightSlot][$ext] ?? UPLOAD_ERR_NO_FILE);
            if ($errCode === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            if ($errCode !== UPLOAD_ERR_OK) {
                $errors[] = sprintf(__('خطا در آپلود فایل %s برای وزن %s.', 'erfansanat'), strtoupper($ext), $weightSlot);
                continue;
            }

            $tmpName  = (string) ($ff['tmp_name'][$weightSlot][$ext] ?? '');
            $origName = (string) ($ff['name'][$weightSlot][$ext] ?? '');
            $origExt  = strtolower(pathinfo($origName, PATHINFO_EXTENSION));

            if ($origExt !== $ext || !self::validateFontBinary($tmpName, $ext)) {
                $errors[] = sprintf(__('فایل «%s» ساختار باینری معتبر %s ندارد.', 'erfansanat'), esc_html($origName), strtoupper($ext));
                continue;
            }

            $destFilename = $slug . '-' . $weightSlot . '.' . $ext;
            $destPath     = $fontDir . '/' . $destFilename;
            $stagePath    = $destPath . '.tmp';

            if (!is_uploaded_file($tmpName)) {
                $errors[] = sprintf(__('فایل «%s» از مسیر آپلود معتبر دریافت نشد.', 'erfansanat'), esc_html($destFilename));
                continue;
            }
            $moved = @move_uploaded_file($tmpName, $stagePath);

            if (!$moved || !file_exists($stagePath)) {
                $errors[] = sprintf(__('ذخیره فایل «%s» در پوشه قالب ناموفق بود.', 'erfansanat'), esc_html($destFilename));
                continue;
            }

            $stagedMoves[] = [
                'stage' => $stagePath,
                'dest'  => $destPath,
            ];
            $saved[$ext]   = 'uploads/ese-fonts/' . $slug . '/' . $destFilename;
        }

        return $saved;
    }

    /**
     * Delete a custom font safely from options and disk (confined strictly to assets/fonts/custom/).
     *
     * @return array{success: bool, message: string}
     */
    public static function deleteCustomFont(string $slug): array {
        $cleanSlug = trim((string) preg_replace('/[^a-z0-9_-]/i', '', $slug));
        if ($cleanSlug === '') {
            return ['success' => false, 'message' => __('شناسه فونت نامعتبر است.', 'erfansanat')];
        }

        $existing  = self::getCustomFonts();
        $remaining = [];
        $found     = false;

        foreach ($existing as $item) {
            if (($item['slug'] ?? '') === $cleanSlug) {
                $found = true;
                continue;
            }
            $remaining[] = $item;
        }

        if (!$found) {
            return ['success' => false, 'message' => __('فونت مورد نظر یافت نشد.', 'erfansanat')];
        }

        // Delete only the dedicated slug folder, with canonical containment checks,
        // from both the durable uploads location and the legacy theme path (FNT-04).
        $fontRoots = [];
        if (function_exists('wp_upload_dir')) {
            $uploadDir = wp_upload_dir();
            $fontRoots[] = rtrim((string) ($uploadDir['basedir'] ?? ''), '/\\') . '/ese-fonts';
        }
        $fontRoots[] = (defined('ERFAN_SANAT_DIR') ? ERFAN_SANAT_DIR : dirname(__DIR__, 2)) . '/assets/fonts/custom';

        foreach ($fontRoots as $fontRoot) {
            $baseDir = realpath($fontRoot);
            if ($baseDir === false) {
                continue;
            }

            $targetDir = realpath($baseDir . '/' . $cleanSlug);
            if ($targetDir === false || !str_starts_with($targetDir, $baseDir . DIRECTORY_SEPARATOR)) {
                continue;
            }

            $entries = glob($targetDir . '/*') ?: [];
            foreach ($entries as $entry) {
                if (is_file($entry) && !is_link($entry)) {
                    @unlink($entry);
                }
            }
            @rmdir($targetDir);
        }

        self::persistCustomFonts($remaining);
        self::resetDeletedFontReferences($existing, $cleanSlug);

        return [
            'success' => true,
            'message' => __('فونت سفارشی با موفقیت حذف شد.', 'erfansanat'),
        ];
    }

    /**
     * Reset stored typography references to a removed custom family (FNT-04).
     *
     * The runtime sanitizer already falls back safely; updating these values
     * also prevents the options UI from pointing at a font that no longer exists.
     *
     * @param array<int, array<string, mixed>> $fonts
     */
    protected static function resetDeletedFontReferences(array $fonts, string $slug): void {
        if (!function_exists('es_opt') || !function_exists('es_set_option') || !class_exists('\\ErfanSanat\\Theme\\Admin\\OptionsSchema')) {
            return;
        }

        $deletedFamilies = [];
        foreach ($fonts as $font) {
            if (($font['slug'] ?? '') === $slug) {
                $deletedFamilies[] = strtolower((string) ($font['family'] ?? ''));
                break;
            }
        }
        if ($deletedFamilies === []) {
            return;
        }

        $defaults = \ErfanSanat\Theme\Admin\OptionsSchema::getDefaults();
        foreach ($defaults as $key => $default) {
            if ($key !== 'font_family' && !str_ends_with((string) $key, '_font_family')) {
                continue;
            }

            $current = (string) es_opt((string) $key, '');
            if (!in_array(strtolower($current), $deletedFamilies, true)) {
                continue;
            }

            es_set_option((string) $key, (string) $default);
        }
    }

    /**
     * Persist custom_fonts list into ese_theme_options and flush caches.
     *
     * @param array<int, array<string, mixed>> $fonts
     */
    protected static function persistCustomFonts(array $fonts): void {
        if (function_exists('es_set_option')) {
            es_set_option('custom_fonts', array_values($fonts));
        }
        self::clearCache();
        if (class_exists('\ErfanSanat\Theme\Admin\OptionsSchema', false)) {
            \ErfanSanat\Theme\Admin\OptionsSchema::clearCache();
        }
    }

    /**
     * Sanitize custom_fonts array structure.
     *
     * @param mixed $raw
     * @return array<int, array<string, mixed>>
     */
    public static function sanitizeCustomFonts(mixed $raw): array {
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw     = is_array($decoded) ? $decoded : [];
        }
        if (!is_array($raw)) {
            return [];
        }

        $clean = [];
        foreach ($raw as $item) {
            if (!is_array($item)) {
                continue;
            }
            $family = self::sanitizeFontFamilyIdentifier((string) ($item['family'] ?? ''));
            $label  = function_exists('sanitize_text_field')
                ? sanitize_text_field((string) ($item['label'] ?? $family))
                : trim(strip_tags((string) ($item['label'] ?? $family)));
            $slug   = trim((string) preg_replace('/[^a-z0-9_-]/i', '-', (string) ($item['slug'] ?? $family)), '-');
            $mode   = ($item['mode'] ?? 'variable') === 'static' ? 'static' : 'variable';

            if ($family === '' || $slug === '') {
                continue;
            }

            $filesClean = [];
            $rawFiles   = isset($item['files']) && is_array($item['files']) ? $item['files'] : [];
            foreach ($rawFiles as $weightKey => $formats) {
                $wKey = (string) $weightKey;
                if ($wKey !== 'variable' && !array_key_exists($wKey, self::STATIC_WEIGHTS)) {
                    continue;
                }
                if (!is_array($formats)) {
                    continue;
                }
                $fmtsClean = [];
                foreach ($formats as $ext => $path) {
                    $extKey = strtolower((string) $ext);
                    if (!array_key_exists($extKey, self::FONT_FORMATS)) {
                        continue;
                    }
                    $portable = self::toPortableFontPath((string) $path);
                    if ($portable !== '') {
                        $fmtsClean[$extKey] = $portable;
                    }
                }
                if (!empty($fmtsClean)) {
                    $filesClean[$wKey] = $fmtsClean;
                }
            }

            if (empty($filesClean)) {
                continue;
            }

            $entry = [
                'slug'   => strtolower($slug),
                'label'  => $label !== '' ? $label : $family,
                'family' => $family,
                'mode'   => $mode,
                'files'  => $filesClean,
            ];
            $unicodeRange = self::sanitizeUnicodeRange((string) ($item['unicode_range'] ?? ''));
            if ($unicodeRange !== '') {
                $entry['unicode_range'] = $unicodeRange;
            }
            $clean[] = $entry;
        }

        return $clean;
    }

    /**
     * Sanitize CSS font-family identifier (e.g. IRANSansXV, Yekan Bakh).
     */
    public static function sanitizeFontFamilyIdentifier(string $raw): string {
        $clean = preg_replace('/[^a-zA-Z0-9_\- ]+/', '', trim($raw)) ?? '';
        $clean = preg_replace('/\s+/', ' ', $clean) ?? '';
        return trim($clean);
    }

    /**
     * Sanitize a font family option value against available fonts.
     */
    public static function sanitizeFontFamilyValue(string $val, bool $allowInherit = true, ?array $options = null): string {
        $trimmed = trim($val);
        if ($allowInherit && ($trimmed === '' || $trimmed === 'inherit')) {
            return 'inherit';
        }
        $available = self::getAvailableFonts($options);
        if (array_key_exists($trimmed, $available)) {
            return $trimmed;
        }
        $cleanId = self::sanitizeFontFamilyIdentifier($trimmed);
        if ($cleanId !== '' && array_key_exists($cleanId, $available)) {
            return $cleanId;
        }
        return $allowInherit ? 'inherit' : 'Vazirmatn';
    }

    /**
     * Sanitize a comma-separated CSS selector list strictly to prevent CSS/HTML injection.
     */
    public static function sanitizeCssSelectorList(string $raw): string {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return '';
        }

        // Reject any CSS/HTML breakout or rule injection tokens (allow '>' child combinator)
        if (preg_match('/[{};<@`\\\\]|url\s*\(|expression\s*\(/i', $trimmed)) {
            return '';
        }

        $parts = array_filter(array_map('trim', explode(',', $trimmed)));
        $valid = [];

        foreach ($parts as $part) {
            if (preg_match('/^[a-zA-Z0-9_.\-#:\[\]="\'~\^\$\*\s>+(),]+$/', $part)) {
                $valid[] = preg_replace('/\s+/', ' ', $part);
            } else {
                return '';
            }
        }

        return implode(', ', $valid);
    }

    /**
     * Sanitize CSS font-size or line-height dimension safely.
     */
    public static function sanitizeCssDimension(string $raw): string {
        $trimmed = trim($raw);
        if ($trimmed === '' || $trimmed === 'inherit') {
            return '';
        }
        if (preg_match('/^\d+(?:\.\d+)?(?:px|rem|em|%)?$/i', $trimmed)) {
            return strtolower($trimmed);
        }
        return '';
    }

    /**
     * Build @font-face CSS declarations for all uploaded custom fonts.
     *
     * @param array<string, mixed>|null $options
     */
    public static function buildCustomFontFacesCss(?array $options = null): string {
        $useCache = ($options === null && function_exists('get_transient') && function_exists('set_transient'));
        if ($useCache) {
            $cached = get_transient(self::CUSTOM_FONTS_CSS_TRANSIENT);
            if (is_string($cached)) {
                return $cached;
            }
        }

        $customFonts = self::getCustomFonts($options);
        if (empty($customFonts)) {
            if ($useCache) {
                set_transient(self::CUSTOM_FONTS_CSS_TRANSIENT, '', DAY_IN_SECONDS);
            }
            return '';
        }

        $display = self::getFontDisplayMode($options);
        $css     = '';

        foreach ($customFonts as $font) {
            $family = (string) ($font['family'] ?? '');
            $mode   = (string) ($font['mode'] ?? 'variable');
            $files  = isset($font['files']) && is_array($font['files']) ? $font['files'] : [];
            if ($family === '' || empty($files)) {
                continue;
            }

            foreach ($files as $weightKey => $formats) {
                if (!is_array($formats) || empty($formats)) {
                    continue;
                }

                $srcParts = [];
                foreach (self::FONT_FORMATS as $ext => $cssFormat) {
                    if (empty($formats[$ext])) {
                        continue;
                    }
                    $url = self::resolveFontUrl((string) $formats[$ext]);
                    if ($url !== '') {
                        $srcParts[] = "url('" . $url . "') format('" . $cssFormat . "')";
                    }
                }

                if (empty($srcParts)) {
                    continue;
                }

                $weightCss = ($mode === 'variable' || $weightKey === 'variable') ? '100 900' : (string) $weightKey;

                $css .= "@font-face {\n";
                $css .= "  font-family: '" . $family . "';\n";
                $css .= "  src: " . implode(",\n       ", $srcParts) . ";\n";
                $css .= "  font-weight: {$weightCss};\n";
                $css .= "  font-style: normal;\n";
                $css .= "  font-display: {$display};\n";
                // FNT-03: an optional unicode-range avoids downloading a large
                // uploaded family for glyphs it does not contain.
                $range = self::sanitizeUnicodeRange((string) ($font['unicode_range'] ?? ''));
                if ($range !== '') {
                    $css .= "  unicode-range: {$range};\n";
                }
                $css .= "}\n";
            }
        }

        if ($useCache) {
            set_transient(self::CUSTOM_FONTS_CSS_TRANSIENT, $css, DAY_IN_SECONDS);
        }

        return $css;
    }

    /**
     * Validate an optional CSS unicode-range value (FNT-03).
     */
    public static function sanitizeUnicodeRange(string $range): string {
        $range = trim($range);
        if ($range === '' || strlen($range) > 512) {
            return '';
        }

        $parts = array_map('trim', explode(',', $range));
        foreach ($parts as $part) {
            if (!preg_match('/^(U\+[0-9A-Fa-f?]{1,6}(-[0-9A-Fa-f]{1,6})?)$/i', $part)) {
                return '';
            }
        }

        return implode(', ', $parts);
    }

    /**
     * Resolve font-display mode safely.
     */
    public static function getFontDisplayMode(?array $options = null): string {
        $raw = $options !== null
            ? (string) ($options['font_display_mode'] ?? 'swap')
            : (string) (function_exists('es_opt') ? es_opt('font_display_mode', 'swap') : 'swap');

        return in_array($raw, ['swap', 'optional', 'fallback', 'block'], true) ? $raw : 'swap';
    }

    /**
     * Build inline CSS for the built-in Vazirmatn @font-face declarations and metric-adjusted fallback.
     * Inlining avoids an extra render-blocking network round-trip before WOFF2 discovery while
     * dynamically applying the configured font-display strategy.
     *
     * @param array<string, mixed>|null $options
     */
    public static function buildBuiltinFontsCss(?array $options = null): string {
        $display = self::getFontDisplayMode($options);
        $baseUri = function_exists('get_theme_file_uri')
            ? rtrim((string) get_theme_file_uri('assets/fonts/'), '/')
            : (defined('ERFAN_SANAT_URI') ? rtrim((string) ERFAN_SANAT_URI, '/') . '/assets/fonts' : 'assets/fonts');

        $useCache = ($options === null) && function_exists('get_transient') && function_exists('set_transient');
        $cacheSig = md5($display . '|' . $baseUri);
        if ($useCache) {
            $cached = get_transient(self::BUILTIN_FONTS_CSS_TRANSIENT);
            if (is_array($cached) && ($cached['sig'] ?? '') === $cacheSig && isset($cached['css']) && is_string($cached['css'])) {
                return $cached['css'];
            }
        }

        $arabic   = esc_url($baseUri . '/vazirmatn-arabic.woff2');
        $latinExt = esc_url($baseUri . '/vazirmatn-latin-ext.woff2');
        $latin    = esc_url($baseUri . '/vazirmatn-latin.woff2');

        $css = "@font-face{font-family:'Vazirmatn';src:url('{$arabic}') format('woff2');font-weight:100 900;font-style:normal;font-display:{$display};unicode-range:U+0600-06FF,U+0750-077F,U+0870-088E,U+0890-0891,U+0897-08E1,U+08E3-08FF,U+200C-200E,U+2010-2011,U+204F,U+2E41,U+FB50-FDFF,U+FE70-FE74,U+FE76-FEFC}"
            . "@font-face{font-family:'Vazirmatn';src:url('{$latinExt}') format('woff2');font-weight:100 900;font-style:normal;font-display:{$display};unicode-range:U+0100-02BA,U+02BD-02C5,U+02C7-02CC,U+02CE-02D7,U+02DD-02FF,U+0304,U+0308,U+0329,U+1D00-1DBF,U+1E00-1E9F,U+1EF2-1EFF,U+2020,U+20A0-20AB,U+20AD-20C0,U+2113,U+2C60-2C7F,U+A720-A7FF}"
            . "@font-face{font-family:'Vazirmatn';src:url('{$latin}') format('woff2');font-weight:100 900;font-style:normal;font-display:{$display};unicode-range:U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD}"
            . "@font-face{font-family:'Vazirmatn-fallback';src:local('Tahoma'),local('Segoe UI'),local('Arial');size-adjust:103%;ascent-override:98%;descent-override:26%;line-gap-override:0%}"
            . ".es-tabular-nums{font-variant-numeric:tabular-nums}";

        if ($useCache) {
            set_transient(self::BUILTIN_FONTS_CSS_TRANSIENT, ['sig' => $cacheSig, 'css' => $css], 12 * HOUR_IN_SECONDS);
        }

        return $css;
    }

    /**
     * Build CSS font stack string for a selected font key.
     */
    public static function resolveFontStack(string $fontKey, string $fallbackStack = ''): string {
        if ($fontKey === 'system') {
            return self::SYSTEM_FONT_STACK;
        }
        if ($fontKey === '' || $fontKey === 'inherit') {
            return $fallbackStack !== '' ? $fallbackStack : '"Vazirmatn", "Vazirmatn-fallback", "Segoe UI", Tahoma, sans-serif';
        }
        $clean = self::sanitizeFontFamilyIdentifier($fontKey);
        if ($clean === '') {
            return '"Vazirmatn", "Vazirmatn-fallback", "Segoe UI", Tahoma, sans-serif';
        }
        if ($clean === 'Vazirmatn') {
            return '"Vazirmatn", "Vazirmatn-fallback", "Segoe UI", Tahoma, sans-serif';
        }
        return '"' . $clean . '", "Vazirmatn", "Vazirmatn-fallback", "Segoe UI", Tahoma, sans-serif';
    }

    /**
     * Helper to read an option from override array or es_opt().
     */
    protected static function opt(string $key, mixed $default, ?array $options = null): mixed {
        if ($options !== null) {
            return array_key_exists($key, $options) ? $options[$key] : $default;
        }
        return function_exists('es_opt') ? es_opt($key, $default) : $default;
    }

    /**
     * Generate complete frontend typography CSS tokens, section assignments, and custom selector rules.
     *
     * @param array<string, mixed>|null $options
     */
    public static function buildFrontendTypographyCss(?array $options = null): string {
        $bodyKey   = self::sanitizeFontFamilyValue((string) self::opt('font_family', 'Vazirmatn', $options), false, $options);
        $bodyStack = self::resolveFontStack($bodyKey);

        $baseFontSize = absint(self::opt('base_font_size', 14, $options));
        if ($baseFontSize < 12 || $baseFontSize > 20) {
            $baseFontSize = 14;
        }
        $bodyWeight     = (string) self::opt('body_font_weight', '400', $options);
        $bodyWeightCss  = array_key_exists($bodyWeight, self::STATIC_WEIGHTS) ? $bodyWeight : '400';
        $bodyLineHeight = self::sanitizeCssDimension((string) self::opt('body_line_height', '1.75', $options)) ?: '1.75';

        $headingKey   = self::sanitizeFontFamilyValue((string) self::opt('heading_font_family', 'inherit', $options), true, $options);
        $headingStack = $headingKey === 'inherit' ? 'var(--es-font-body)' : self::resolveFontStack($headingKey);
        $headingWeightRaw = (string) self::opt('heading_font_weight', 'inherit', $options);
        $headingWeightCss = ($headingWeightRaw !== 'inherit' && array_key_exists($headingWeightRaw, self::STATIC_WEIGHTS)) ? $headingWeightRaw : '';
        $headingLH        = self::sanitizeCssDimension((string) self::opt('heading_line_height', '', $options));

        $navKey     = self::sanitizeFontFamilyValue((string) self::opt('nav_font_family', 'inherit', $options), true, $options);
        $navStack   = $navKey === 'inherit' ? 'var(--es-font-body)' : self::resolveFontStack($navKey);
        $navWeightRaw = (string) self::opt('nav_font_weight', 'inherit', $options);
        $navWeightCss = ($navWeightRaw !== 'inherit' && array_key_exists($navWeightRaw, self::STATIC_WEIGHTS)) ? $navWeightRaw : '';

        $btnKey     = self::sanitizeFontFamilyValue((string) self::opt('button_font_family', 'inherit', $options), true, $options);
        $btnStack   = $btnKey === 'inherit' ? 'var(--es-font-body)' : self::resolveFontStack($btnKey);
        $btnWeightRaw = (string) self::opt('button_font_weight', 'inherit', $options);
        $btnWeightCss = ($btnWeightRaw !== 'inherit' && array_key_exists($btnWeightRaw, self::STATIC_WEIGHTS)) ? $btnWeightRaw : '';

        $shopKey    = self::sanitizeFontFamilyValue((string) self::opt('shop_font_family', 'inherit', $options), true, $options);
        $shopStack  = $shopKey === 'inherit' ? 'var(--es-font-body)' : self::resolveFontStack($shopKey);

        $priceKey   = self::sanitizeFontFamilyValue((string) self::opt('price_font_family', 'inherit', $options), true, $options);
        $priceStack = $priceKey === 'inherit' ? 'var(--es-font-shop)' : self::resolveFontStack($priceKey);

        $proseKey   = self::sanitizeFontFamilyValue((string) self::opt('prose_font_family', 'inherit', $options), true, $options);
        $proseStack = $proseKey === 'inherit' ? 'var(--es-font-body)' : self::resolveFontStack($proseKey);
        $proseSize  = absint(self::opt('prose_font_size', 15, $options));
        if ($proseSize < 13 || $proseSize > 22) {
            $proseSize = 15;
        }
        $proseLH    = self::sanitizeCssDimension((string) self::opt('prose_line_height', '2.25', $options)) ?: '2.25';

        $footerKey   = self::sanitizeFontFamilyValue((string) self::opt('footer_font_family', 'inherit', $options), true, $options);
        $footerStack = $footerKey === 'inherit' ? 'var(--es-font-body)' : self::resolveFontStack($footerKey);

        $monoKey   = self::sanitizeFontFamilyValue((string) self::opt('mono_font_family', 'inherit', $options), true, $options);
        $monoStack = $monoKey === 'inherit'
            ? ('"Vazirmatn", "Vazirmatn-fallback", ' . self::MONO_FONT_STACK)
            : ($monoKey === 'system' ? self::MONO_FONT_STACK : ('"' . self::sanitizeFontFamilyIdentifier($monoKey) . '", ' . self::MONO_FONT_STACK));

        $tabularOn = self::isTruthyFlag(self::opt('font_tabular_nums', '1', $options), true);

        $css  = ":root {\n";
        $css .= "  --es-base-font-size: {$baseFontSize}px;\n";
        $css .= "  --es-font-body: {$bodyStack};\n";
        $css .= "  --font-sans: var(--es-font-body);\n";
        $css .= "  --default-font-family: var(--es-font-body);\n";
        $css .= "  --es-font-heading: {$headingStack};\n";
        $css .= "  --es-font-nav: {$navStack};\n";
        $css .= "  --es-font-button: {$btnStack};\n";
        $css .= "  --es-font-shop: {$shopStack};\n";
        $css .= "  --es-font-price: {$priceStack};\n";
        $css .= "  --es-font-prose: {$proseStack};\n";
        $css .= "  --es-font-footer: {$footerStack};\n";
        $css .= "  --es-font-mono: {$monoStack};\n";
        $css .= "  --font-mono: var(--es-font-mono);\n";
        $css .= "}\n";

        $css .= "html body:not(.elementor-template-canvas) { font-family: var(--es-font-body); font-size: {$baseFontSize}px; font-weight: {$bodyWeightCss}; line-height: {$bodyLineHeight}; }\n";

        if ($headingKey !== 'inherit' || $headingWeightCss !== '' || $headingLH !== '') {
            $css .= 'html body:not(.elementor-template-canvas) :is(h1, h2, h3, h4, h5, h6):not(.elementor, .elementor *), .es-heading { font-family: var(--es-font-heading);';
            if ($headingWeightCss !== '') {
                $css .= " font-weight: {$headingWeightCss};";
            }
            if ($headingLH !== '') {
                $css .= " line-height: {$headingLH};";
            }
            $css .= " }\n";
        }

        if ($navKey !== 'inherit' || $navWeightCss !== '') {
            $css .= '[data-navbar-header="true"]:not(.elementor *), [data-navbar-header="true"]:not(.elementor *) nav, [data-navbar-header="true"]:not(.elementor *) .es-nav-link, #site-header, #site-header nav, #site-header .es-nav-link, [data-desktop-mega-panel], [data-mobile-menu="true"], #mobile-menu-drawer { font-family: var(--es-font-nav);';
            if ($navWeightCss !== '') {
                $css .= " font-weight: {$navWeightCss};";
            }
            $css .= " }\n";
        }

        if ($btnKey !== 'inherit' || $btnWeightCss !== '') {
            $css .= 'html body:not(.elementor-template-canvas) :is(button, .button, [type="submit"]):not(.elementor, .elementor *):not(.eicon):not([class*="eicon-"]):not(.fa):not(.fas):not(.far):not(.fab), .ese-cta-emerald-gradient, .ese-cta-emerald-pill { font-family: var(--es-font-button);';
            if ($btnWeightCss !== '') {
                $css .= " font-weight: {$btnWeightCss};";
            }
            $css .= " }\n";
        }

        if ($shopKey !== 'inherit') {
            $css .= ".woocommerce, .woocommerce-page, .card-product, .es-shop-grid { font-family: var(--es-font-shop); }\n";
        }

        if ($priceKey !== 'inherit') {
            $css .= ".price, .woocommerce-Price-amount, .amount, .es-price { font-family: var(--es-font-price); }\n";
        }

        $css .= ".ese-prose { font-family: var(--es-font-prose); font-size: {$proseSize}px; line-height: {$proseLH}; }\n";

        if ($footerKey !== 'inherit') {
            $css .= "html body:not(.elementor-template-canvas) footer:not(.elementor, .elementor *, .elementor-location-footer), #site-footer:not(.elementor, .elementor *) { font-family: var(--es-font-footer); }\n";
        }

        if ($tabularOn) {
            $css .= ".price, .woocommerce-Price-amount, .tabular-nums, .es-tabular-nums, .woocommerce-orders-table td { font-variant-numeric: tabular-nums; }\n";
        }

        // Custom CSS selector rules
        $rules = self::opt('custom_font_rules', [], $options);
        if (is_string($rules)) {
            $decoded = json_decode($rules, true);
            $rules   = is_array($decoded) ? $decoded : [];
        }

        if (is_array($rules)) {
            foreach ($rules as $rule) {
                if (!is_array($rule)) {
                    continue;
                }
                if (!self::isTruthyFlag($rule['enabled'] ?? '1', true)) {
                    continue;
                }
                $selector = self::sanitizeCssSelectorList((string) ($rule['selector'] ?? ''));
                if ($selector === '') {
                    continue;
                }

                $rFont = self::sanitizeFontFamilyValue((string) ($rule['font_family'] ?? ''), false, $options);
                $rStack = self::resolveFontStack($rFont);
                $imp    = self::isTruthyFlag($rule['important'] ?? '0', false) ? ' !important' : '';

                $props = ["font-family: {$rStack}{$imp}"];

                $rWeight = (string) ($rule['font_weight'] ?? 'inherit');
                if ($rWeight !== 'inherit' && array_key_exists($rWeight, self::STATIC_WEIGHTS)) {
                    $props[] = "font-weight: {$rWeight}{$imp}";
                }

                $rSize = self::sanitizeCssDimension((string) ($rule['font_size'] ?? ''));
                if ($rSize !== '') {
                    $props[] = "font-size: {$rSize}{$imp}";
                }

                $rLH = self::sanitizeCssDimension((string) ($rule['line_height'] ?? ''));
                if ($rLH !== '') {
                    $props[] = "line-height: {$rLH}{$imp}";
                }

                $css .= "{$selector} { " . implode('; ', $props) . "; }\n";
            }
        }

        return $css;
    }

    /**
     * Evaluate boolean-like option flags strictly so native PHP false never coerces to truthy ''.
     */
    protected static function isTruthyFlag(mixed $val, bool $default = true): bool {
        if (is_bool($val)) {
            return $val;
        }
        if ($val === null || $val === '') {
            return $default;
        }
        return !in_array(strtolower(trim((string) $val)), ['0', 'false', 'off', 'no'], true);
    }

    /**
     * Build dynamic admin CSS when custom admin font or scope is selected.
     *
     * @param array<string, mixed>|null $options
     */
    public static function buildAdminTypographyCss(?array $options = null): string {
        $useCache = ($options === null && function_exists('get_transient') && function_exists('set_transient'));
        if ($useCache) {
            $cached = get_transient(self::ADMIN_TYPO_CSS_TRANSIENT);
            if (is_string($cached)) {
                return $cached;
            }
        }

        $adminScope = (string) self::opt('admin_font_scope', 'all_admin', $options);
        $adminFont  = self::sanitizeFontFamilyValue((string) self::opt('admin_font_family', 'Vazirmatn', $options), false, $options);

        if (!in_array($adminScope, ['all_admin', 'theme_only', 'none'], true)) {
            $adminScope = 'all_admin';
        }

        $css = '';
        if ($adminScope !== 'none') {
            if ($adminFont !== 'system') {
                $css .= self::buildBuiltinFontsCss($options) . "\n";
            }
            $css .= self::buildCustomFontFacesCss($options);
        }

        $stack = $adminScope === 'none'
            ? self::SYSTEM_FONT_STACK
            : self::resolveFontStack($adminFont);

        if ($adminScope === 'all_admin') {
            $css .= "body.wp-admin, body.wp-admin #wpwrap, body.wp-admin #adminmenu, body.wp-admin #adminmenu a, body.wp-admin #adminmenu .wp-submenu a, body.wp-admin #wpadminbar, body.wp-admin.rtl h1, body.wp-admin.rtl h2, body.wp-admin.rtl h3, body.wp-admin.rtl h4, body.wp-admin.rtl h5, body.wp-admin.rtl h6, #es-theme-options-wrap, #erfansanat_product_details { --es-admin-font: {$stack}; font-family: {$stack} !important; }\n";
        } else {
            $css .= "#es-theme-options-wrap, #erfansanat_product_details, #erfansanat_product_details h2, #erfansanat_product_details h3, #erfansanat_product_details h4 { --es-admin-font: {$stack}; font-family: {$stack} !important; }\n";
        }
        $css .= ".dashicons, .dashicons-before::before { font-family: dashicons !important; }\n";

        if ($useCache) {
            set_transient(self::ADMIN_TYPO_CSS_TRANSIENT, $css, DAY_IN_SECONDS);
        }

        return $css;
    }

    /**
     * Output custom font faces & admin typography overrides in WP Admin <head>.
     */
    public static function outputAdminTypographyHead(): void {
        $css = self::buildAdminTypographyCss();
        if ($css !== '') {
            echo "\n<style id=\"ese-admin-typography\">\n" . $css . "</style>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS generated by the theme from sanitized font settings
        }
    }

    /**
     * Check whether Vazirmatn is used in any active frontend typography slot.
     *
     * @param array<string, mixed>|null $options
     */
    public static function isVazirmatnUsed(?array $options = null): bool {
        $body = self::sanitizeFontFamilyValue((string) self::opt('font_family', 'Vazirmatn', $options), false, $options);
        if ($body === 'Vazirmatn') {
            return true;
        }

        $sectionKeys = [
            'heading_font_family',
            'nav_font_family',
            'button_font_family',
            'shop_font_family',
            'price_font_family',
            'prose_font_family',
            'footer_font_family',
            'mono_font_family',
        ];
        foreach ($sectionKeys as $key) {
            if ((string) self::opt($key, 'inherit', $options) === 'Vazirmatn') {
                return true;
            }
        }

        $rules = self::opt('custom_font_rules', [], $options);
        if (is_string($rules)) {
            $decoded = json_decode($rules, true);
            $rules   = is_array($decoded) ? $decoded : [];
        }
        if (is_array($rules)) {
            foreach ($rules as $rule) {
                if (!is_array($rule)) {
                    continue;
                }
                if (!self::isTruthyFlag($rule['enabled'] ?? '1', true)) {
                    continue;
                }
                if (($rule['font_family'] ?? '') === 'Vazirmatn') {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Determine which WOFF2 font URLs should be preloaded in wp_head.
     *
     * @param array<string, mixed>|null $options
     * @return array<int, string>
     */
    public static function getPreloadFontItems(?array $options = null): array {
        if (!self::isTruthyFlag(self::opt('perf_preload_fonts', '1', $options), true)) {
            return [];
        }

        $activeKeys = [];
        $bodyKey    = self::sanitizeFontFamilyValue((string) self::opt('font_family', 'Vazirmatn', $options), false, $options);
        $activeKeys[] = $bodyKey;

        $headingKey = self::sanitizeFontFamilyValue((string) self::opt('heading_font_family', 'inherit', $options), true, $options);
        if ($headingKey !== 'inherit') {
            $activeKeys[] = $headingKey;
        }

        $activeKeys = array_values(array_unique(array_filter($activeKeys, static fn(string $k): bool => $k !== 'system')));
        if (empty($activeKeys)) {
            return [];
        }

        $available    = self::getAvailableFonts($options);
        $preloadLatin = self::isTruthyFlag(self::opt('perf_preload_latin_subset', '1', $options), true);
        $urls         = [];

        foreach ($activeKeys as $fontKey) {
            if (!isset($available[$fontKey])) {
                continue;
            }
            $font = $available[$fontKey];

            if ($fontKey === 'Vazirmatn') {
                $baseUri = function_exists('get_theme_file_uri')
                    ? get_theme_file_uri('assets/fonts/')
                    : (defined('ERFAN_SANAT_URI') ? rtrim((string) ERFAN_SANAT_URI, '/') . '/assets/fonts/' : 'assets/fonts/');
                $urls[] = rtrim($baseUri, '/') . '/vazirmatn-arabic.woff2';
                if ($preloadLatin) {
                    $urls[] = rtrim($baseUri, '/') . '/vazirmatn-latin.woff2';
                }
                continue;
            }

            $files = isset($font['files']) && is_array($font['files']) ? $font['files'] : [];
            if (isset($files['variable']['woff2'])) {
                $u = self::resolveFontUrl((string) $files['variable']['woff2']);
                if ($u !== '') {
                    $urls[] = $u;
                }
            } else {
                foreach (['400', '700', '500', '600'] as $w) {
                    if (isset($files[$w]['woff2'])) {
                        $u = self::resolveFontUrl((string) $files[$w]['woff2']);
                        if ($u !== '') {
                            $urls[] = $u;
                        }
                    }
                }
            }
        }

        return array_values(array_unique(array_filter($urls)));
    }
}
