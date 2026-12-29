<?php
/**
 * Test Suite: Top Bar Visibility, Missing Compiled Utilities, Admin Bar Offset & Full Schema Audit
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);
require_once __DIR__ . '/css-fixtures.php';

if (!defined('ABSPATH')) {
    define('ABSPATH', true);
}

global $mock_theme_options;
$mock_theme_options = [];

if (!function_exists('do_action')) {
    // #33: site-header.php fires header action hooks (language switcher); no listeners here.
    function do_action($hookName, ...$args): void {}
}
if (!function_exists('__')) {
    function __($text, $domain = 'default') {
        return (string) $text;
    }
}
if (!function_exists('esc_html')) {
    function esc_html($text) {
        return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('esc_html__')) {
    function esc_html__($text, $domain = 'default') {
        return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('esc_html_e')) {
    function esc_html_e($text, $domain = 'default') {
        echo htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('esc_attr')) {
    function esc_attr($text) {
        return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('esc_attr_e')) {
    function esc_attr_e($text, $domain = 'default') {
        echo htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('esc_url')) {
    function esc_url($text) {
        return (string) $text;
    }
}
if (!function_exists('home_url')) {
    function home_url($path = '') {
        return 'http://ese-new-theme.test/' . ltrim((string) $path, '/');
    }
}
if (!function_exists('add_query_arg')) {
    function add_query_arg($key, $value = '', $url = '') {
        if (is_array($key)) {
            $url = (string) $value;
            $q   = http_build_query($key);
        } else {
            $q = rawurlencode((string) $key) . '=' . rawurlencode((string) $value);
        }
        $sep = str_contains((string) $url, '?') ? '&' : '?';
        return (string) $url . $sep . $q;
    }
}
if (!function_exists('has_nav_menu')) {
    function has_nav_menu($location = '') {
        return false;
    }
}
if (!function_exists('is_front_page')) {
    function is_front_page() {
        return true;
    }
}
if (!function_exists('is_user_logged_in')) {
    function is_user_logged_in() {
        return false;
    }
}
if (!function_exists('get_template_part')) {
    function get_template_part($slug, $name = null, $args = []) {
        // Lightweight stub for header modals
    }
}
if (!function_exists('es_opt')) {
    function es_opt($key = '', $default = '') {
        global $mock_theme_options;
        return $mock_theme_options[$key] ?? $default;
    }
}
if (!function_exists('es_is_on')) {
    function es_is_on($key = '', $default = false) {
        global $mock_theme_options;
        if (!array_key_exists($key, $mock_theme_options)) {
            return $default;
        }
        $val = $mock_theme_options[$key];
        if (is_bool($val)) {
            return $val;
        }
        $norm = strtolower(trim((string) $val));
        return !in_array($norm, ['0', 'false', 'off', 'no'], true);
    }
}
if (!function_exists('es_get_page_url')) {
    function es_get_page_url($slug = '') {
        return 'http://ese-new-theme.test/' . trim((string) $slug, '/') . '/';
    }
}
if (!function_exists('es_resolve_url')) {
    function es_resolve_url($url = '', $fallback = '') {
        return $url !== '' ? (string) $url : (string) $fallback;
    }
}
if (!function_exists('es_clean_phone')) {
    function es_clean_phone($phone = '') {
        return preg_replace('/[^\d+]/', '', (string) $phone);
    }
}

require_once __DIR__ . '/../inc/Admin/OptionsSchema.php';

use ErfanSanat\Theme\Admin\OptionsSchema;

class TopbarAndThemeCapabilitiesAuditTest {
    protected int $passed = 0;
    protected int $failed = 0;
    protected string $themeDir;

    public function __construct() {
        $this->themeDir = dirname(__DIR__);
    }

    protected function assert(bool $condition, string $code, string $message): void {
        if ($condition) {
            $this->passed++;
            echo " [PASS] {$code}: {$message}\n";
        } else {
            $this->failed++;
            echo " [FAIL] {$code}: {$message}\n";
        }
    }

    protected function renderHeader(array $options): string {
        global $mock_theme_options;
        $mock_theme_options = $options;
        ob_start();
        include $this->themeDir . '/template-parts/header/site-header.php';
        $html = (string) ob_get_clean();
        $mock_theme_options = [];
        return $html;
    }

    public function run(): void {
        echo "\n=================================================================\n";
        echo "  TEST SUITE: TOP BAR, UTILITIES, ADMINBAR & SCHEMA AUDIT        \n";
        echo "=================================================================\n\n";

        $this->testTca01TopbarRenderingAndOptionModes();
        $this->testTca02GlobalMissingUtilitiesAndNoBrokenHiddenCombos();
        $this->testTca03WordPressAdminBarFixedHeaderAndDrawerOffset();
        $this->testTca04SidebarOffFullWidthLayoutCompiled();
        $this->testTca05CompleteOptionsSchemaConsumption();
        $this->testTca06TopbarCtaAndQuickLinksControls();
        $this->testTca07LogoTextMobileAlignmentWpTopbarAndAmbientGlow();

        echo "\n=================================================================\n";
        printf("  TOTAL: %d PASSED / %d FAILED\n", $this->passed, $this->failed);
        echo "=================================================================\n\n";

        if ($this->failed > 0) {
            exit(1);
        }
    }

    protected function testTca01TopbarRenderingAndOptionModes(): void {
        // 1. Enabled, mobile off, custom values & slate_dark theme
        $htmlDesktop = $this->renderHeader([
            'topbar_enable'        => '1',
            'topbar_mobile_enable' => '0',
            'topbar_theme'         => 'slate_dark',
            'topbar_badge'         => 'سلام خوبی',
            'topbar_text'          => 'شرکت دانش بنیان عرفان صنعت اصفهان',
            'topbar_link_text'     => 'استعلام فوری',
            'topbar_link_url'      => '#fast-inquiry',
        ]);

        $desktopOk = str_contains($htmlDesktop, 'data-topbar="true"')
            && str_contains($htmlDesktop, 'data-topbar-mobile="false"')
            && str_contains($htmlDesktop, 'سلام خوبی')
            && str_contains($htmlDesktop, 'شرکت دانش بنیان عرفان صنعت اصفهان')
            && str_contains($htmlDesktop, 'استعلام فوری')
            && str_contains($htmlDesktop, '#fast-inquiry')
            && str_contains($htmlDesktop, 'bg-slate-900')
            && str_contains($htmlDesktop, 'hidden md:block');

        // 2. Enabled, mobile on
        $htmlMobile = $this->renderHeader([
            'topbar_enable'        => '1',
            'topbar_mobile_enable' => '1',
            'topbar_theme'         => 'emerald_dark',
        ]);

        $mobileOk = str_contains($htmlMobile, 'data-topbar="true"')
            && str_contains($htmlMobile, 'data-topbar-mobile="true"')
            && str_contains($htmlMobile, 'bg-emerald-900')
            && !str_contains($htmlMobile, 'hidden md:block');

        // 3. Other themes (emerald_soft, white_bordered)
        $htmlSoft  = $this->renderHeader(['topbar_enable' => '1', 'topbar_theme' => 'emerald_soft']);
        $htmlWhite = $this->renderHeader(['topbar_enable' => '1', 'topbar_theme' => 'white_bordered']);
        $themesOk  = str_contains($htmlSoft, 'bg-emerald-50/55') && str_contains($htmlWhite, 'border-slate-200 bg-white text-slate-700');

        // 4. Disabled
        $htmlOff = $this->renderHeader(['topbar_enable' => '0']);
        $offOk   = !str_contains($htmlOff, 'data-topbar="true"');

        $this->assert(
            $desktopOk && $mobileOk && $themesOk && $offOk,
            'TCA-01',
            'site-header.php renders data-topbar attributes, mobile visibility mode, all 4 themes, custom text/URL, and omits topbar when disabled'
        );
    }

    protected function testTca02GlobalMissingUtilitiesAndNoBrokenHiddenCombos(): void {
        $stylesCss = file_get_contents($this->themeDir . '/assets/css/styles.css') ?: '';
        $wcCss     = es_test_storefront_css();
        $allCss    = $stylesCss . "\n" . $wcCss;

        $requiredSelectors = [
            '.md\\:block',
            '.min-\\[420px\\]\\:block',
            '.min-\\[400px\\]\\:inline',
            '.min-\\[400px\\]\\:w-auto',
            '.min-\\[400px\\]\\:px-2\\.5',
            '.max-h-9',
            '.sm\\:max-h-none',
            '.md\\:col-span-2',
            '.lg\\:col-span-12',
            '.text-emerald-100\\/90',
            '.hover\\:bg-slate-800:hover',
            '.hover\\:opacity-95:hover',
        ];

        $missingSelectors = [];
        foreach ($requiredSelectors as $sel) {
            if (!str_contains($stylesCss, $sel)) {
                $missingSelectors[] = $sel;
            }
        }

        // Scan all frontend PHP templates for any `hidden ... <bp>:<display>` combo missing from CSS
        $dirs  = ['template-parts', 'page-templates', 'woocommerce'];
        $files = glob($this->themeDir . '/*.php') ?: [];
        foreach ($dirs as $d) {
            $dirPath = $this->themeDir . '/' . $d;
            if (!is_dir($dirPath)) {
                continue;
            }
            $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dirPath));
            foreach ($it as $f) {
                if ($f->isFile() && $f->getExtension() === 'php') {
                    $files[] = $f->getPathname();
                }
            }
        }

        $brokenCombos = [];
        foreach ($files as $f) {
            $src = file_get_contents($f) ?: '';
            if (preg_match_all('/\bhidden\b[^"\'<>]{0,80}?\b([a-z0-9\[\]\-]+:(?:block|inline-block|inline|flex|inline-flex|grid|inline-grid|table-cell))\b/', $src, $m)) {
                foreach (array_unique($m[1]) as $cls) {
                    $esc = preg_replace('/([:\/\[\]\.%])/', '\\\\$1', $cls);
                    if (!str_contains($allCss, '.' . $esc)) {
                        $brokenCombos[] = basename($f) . ':' . $cls;
                    }
                }
            }
        }

        $this->assert(
            empty($missingSelectors) && empty($brokenCombos),
            'TCA-02',
            'styles.css compiles all required responsive/header/layout utilities and zero broken hidden+<bp>:<display> combinations exist'
        );
    }

    protected function testTca03WordPressAdminBarFixedHeaderAndDrawerOffset(): void {
        $stylesCss = file_get_contents($this->themeDir . '/assets/css/styles.css') ?: '';
        $mainJs    = file_get_contents($this->themeDir . '/assets/js/main.js') ?: '';

        $ok = str_contains($stylesCss, 'body.admin-bar [data-navbar-header="true"]:not(.relative)')
            && str_contains($stylesCss, 'min-width: 783px')
            && str_contains($stylesCss, 'top: 32px')
            && str_contains($stylesCss, 'max-width: 782px')
            && str_contains($stylesCss, 'top: 46px')
            && str_contains($stylesCss, 'body.admin-bar [data-mobile-sidebar="true"]')
            && str_contains($stylesCss, ':not(.is-past-adminbar)')
            && str_contains($mainJs, 'is-past-adminbar');

        $this->assert(
            $ok,
            'TCA-03',
            'styles.css offsets fixed header and mobile drawer below #wpadminbar (32px desktop, 46px mobile) and main.js toggles is-past-adminbar'
        );
    }

    protected function testTca04SidebarOffFullWidthLayoutCompiled(): void {
        $stylesCss = file_get_contents($this->themeDir . '/assets/css/styles.css') ?: '';
        $ok        = false;
        $pos       = strpos($stylesCss, '.lg\\:col-span-12{grid-column:span 12/span 12}');
        if ($pos === false) {
            $pos = strpos($stylesCss, '.lg\\:col-span-12');
        }
        if ($pos !== false) {
            $mediaPos = strrpos(substr($stylesCss, 0, $pos), '@media');
            $header   = $mediaPos !== false ? substr($stylesCss, $mediaPos, 40) : '';
            $ruleOk   = (bool) preg_match('/\.lg\\\\:col-span-12\s*\{\s*grid-column:\s*span\s+12\s*\/\s*span\s+12/s', substr($stylesCss, $pos, 80));
            $ok       = $ruleOk && (bool) preg_match('/@media\s*\(\s*(?:min-width:\s*64rem|width\s*>=\s*64rem)\s*\)/', $header);
        }

        $this->assert(
            $ok,
            'TCA-04',
            'lg:col-span-12 is compiled in global styles.css for sidebar-off Shop, Projects, and Recruitment layouts'
        );
    }

    protected function testTca05CompleteOptionsSchemaConsumption(): void {
        $schema = OptionsSchema::getSchema();
        $keys   = [];
        foreach ($schema as $tab) {
            foreach (($tab['panels'] ?? []) as $panel) {
                foreach (($panel['fields'] ?? []) as $k => $field) {
                    $keys[] = (string) $k;
                }
            }
        }

        // Collect all PHP files excluding tests/ and admin schema/ui definitions
        $phpCorpus = '';
        $it        = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($this->themeDir));
        foreach ($it as $f) {
            if (!$f->isFile() || $f->getExtension() !== 'php') {
                continue;
            }
            $rel = str_replace('\\', '/', substr($f->getPathname(), strlen($this->themeDir) + 1));
            if (
                str_starts_with($rel, 'tests/')
                || str_starts_with($rel, 'inc/Admin/OptionsSchema')
            ) {
                continue;
            }
            $phpCorpus .= "\n" . (file_get_contents($f->getPathname()) ?: '');
        }

        $helpersSrc = file_get_contents($this->themeDir . '/inc/Helpers.php') ?: '';
        $secMgrSrc  = file_get_contents($this->themeDir . '/inc/Admin/SectionManager.php') ?: '';
        $hasDynamicPageUrl = str_contains($helpersSrc, "'page_url_' . \$pageKey");
        $hasDynamicOrder   = str_contains($secMgrSrc, "\$page . '_sections_order'");

        $unconsumed = [];
        foreach ($keys as $key) {
            if (str_contains($phpCorpus, $key)) {
                continue;
            }
            if ($hasDynamicPageUrl && str_starts_with($key, 'page_url_')) {
                continue;
            }
            if ($hasDynamicOrder && in_array($key, ['about_sections_order', 'licenses_sections_order'], true)) {
                continue;
            }
            $unconsumed[] = $key;
        }

        $this->assert(
            count($keys) >= 490 && empty($unconsumed),
            'TCA-05',
            sprintf('All %d OptionsSchema keys are consumed in theme PHP/dynamic resolvers (0 unconsumed)', count($keys))
        );
    }

    protected function testTca06TopbarCtaAndQuickLinksControls(): void {
        $schema       = OptionsSchema::getSchema();
        $topbarFields = $schema['header']['panels'][0]['fields'] ?? [];

        $schemaOk = isset(
            $topbarFields['topbar_cta_enable'],
            $topbarFields['topbar_links_enable'],
            $topbarFields['topbar_links_source'],
            $topbarFields['topbar_custom_links']
        )
            && ($topbarFields['topbar_custom_links']['type'] ?? '') === 'repeater'
            && count($topbarFields['topbar_custom_links']['default'] ?? []) === 4
            && isset(
                $topbarFields['topbar_custom_links']['fields']['enabled'],
                $topbarFields['topbar_custom_links']['fields']['title'],
                $topbarFields['topbar_custom_links']['fields']['url'],
                $topbarFields['topbar_custom_links']['fields']['highlight'],
                $topbarFields['topbar_custom_links']['fields']['new_tab']
            );

        $extractTopbar = static function (string $html): string {
            $start = strpos($html, 'data-topbar="true"');
            $end   = strpos($html, 'class="relative mx-auto');
            if ($start === false || $end === false || $end <= $start) {
                return '';
            }
            return substr($html, $start, $end - $start);
        };

        // 1. Default: CTA + 4 default links
        $tbDefault = $extractTopbar($this->renderHeader(['topbar_enable' => '1']));
        $defaultOk = str_contains($tbDefault, 'data-topbar-actions="true"')
            && str_contains($tbDefault, 'استعلام آنلاین')
            && str_contains($tbDefault, 'مجوزها و افتخارات')
            && str_contains($tbDefault, 'گارانتی ۲۴ ماهه')
            && str_contains($tbDefault, 'استخدام')
            && str_contains($tbDefault, 'پنل کاربری و سفارشات');

        // 2. CTA off, links on -> no CTA, no leading separator dot inside data-topbar-actions
        $tbCtaOff = $extractTopbar($this->renderHeader([
            'topbar_enable'     => '1',
            'topbar_cta_enable' => '0',
        ]));
        $ctaOffOk = !str_contains($tbCtaOff, 'استعلام آنلاین')
            && str_contains($tbCtaOff, 'مجوزها و افتخارات')
            && !preg_match('/data-topbar-actions="true"[^>]*>\s*<span class="text-slate-300">·<\/span>/', $tbCtaOff);

        // 3. CTA on, links off -> CTA only, no links, no trailing separator dot
        $tbLinksOff = $extractTopbar($this->renderHeader([
            'topbar_enable'       => '1',
            'topbar_links_enable' => '0',
        ]));
        $linksOffOk = str_contains($tbLinksOff, 'استعلام آنلاین')
            && !str_contains($tbLinksOff, 'مجوزها و افتخارات')
            && !str_contains($tbLinksOff, 'گارانتی ۲۴ ماهه')
            && !str_contains($tbLinksOff, 'استخدام')
            && !str_contains($tbLinksOff, 'پنل کاربری و سفارشات')
            && !(preg_match('/data-topbar-actions="true"[^>]*>(.*?)<\/div>/s', $tbLinksOff, $m) && str_contains($m[1], 'text-slate-300'));

        // 4. Both CTA and links off -> data-topbar-actions omitted completely
        $tbBothOff = $extractTopbar($this->renderHeader([
            'topbar_enable'       => '1',
            'topbar_cta_enable'   => '0',
            'topbar_links_enable' => '0',
        ]));
        $bothOffOk = $tbBothOff !== '' && !str_contains($tbBothOff, 'data-topbar-actions="true"');

        // 5. Custom repeater links: enabled/disabled, new_tab, page slug resolution, highlight
        $tbCustom = $extractTopbar($this->renderHeader([
            'topbar_enable'       => '1',
            'topbar_links_source' => 'custom',
            'topbar_custom_links' => [
                ['enabled' => '1', 'title' => 'کاتالوگ PDF', 'url' => '/catalog.pdf', 'highlight' => '0', 'new_tab' => '1'],
                ['enabled' => '0', 'title' => 'لینک غیرفعال', 'url' => '/hidden/', 'highlight' => '0', 'new_tab' => '0'],
                ['enabled' => '1', 'title' => 'پشتیبانی ویژه', 'url' => 'contact', 'highlight' => '1', 'new_tab' => '0'],
            ],
        ]));
        $customOk = str_contains($tbCustom, 'کاتالوگ PDF')
            && str_contains($tbCustom, 'target="_blank"')
            && str_contains($tbCustom, 'rel="noopener noreferrer"')
            && !str_contains($tbCustom, 'لینک غیرفعال')
            && str_contains($tbCustom, 'پشتیبانی ویژه')
            && str_contains($tbCustom, 'http://ese-new-theme.test/contact/')
            && !str_contains($tbCustom, 'مجوزها و افتخارات');

        $this->assert(
            $schemaOk && $defaultOk && $ctaOffOk && $linksOffOk && $bothOffOk && $customOk,
            'TCA-06',
            'Top Bar CTA & Quick Links controls exist in OptionsSchema and control visibility, separator, custom repeater links, new_tab, and page-slug URLs'
        );
    }

    protected function testTca07LogoTextMobileAlignmentWpTopbarAndAmbientGlow(): void {
        $htmlLogoWithText = $this->renderHeader([
            'logo_image'        => 'https://example.test/desktop-logo.png',
            'logo_image_mobile' => 'https://example.test/mobile-logo.png',
            'logo_width'        => 165,
            'logo_width_mobile' => 72,
            'logo_align_mobile' => 'center',
            'logo_show_text'    => '1',
            'site_title'        => 'عرفان صنعت اصفهان',
            'site_tagline'      => 'شرکت دانش‌بنیان نورپردازی شهری',
        ]);

        $logoTextOk = str_contains($htmlLogoWithText, 'https://example.test/desktop-logo.png')
            && str_contains($htmlLogoWithText, 'https://example.test/mobile-logo.png')
            && str_contains($htmlLogoWithText, '--es-logo-w:165px')
            && str_contains($htmlLogoWithText, '--es-logo-w-mobile:72px')
            && str_contains($htmlLogoWithText, 'data-mobile-logo-align="center"')
            && str_contains($htmlLogoWithText, 'عرفان صنعت اصفهان')
            && str_contains($htmlLogoWithText, 'شرکت دانش‌بنیان نورپردازی شهری');

        $htmlLogoHideText = $this->renderHeader([
            'logo_image'        => 'https://example.test/desktop-logo.png',
            'logo_align_mobile' => 'left',
            'logo_show_text'    => '0',
            'site_title'        => 'نام مخفی در تصویر',
            'site_tagline'      => 'شعار مخفی در تصویر',
        ]);
        $logoHideTextOk = str_contains($htmlLogoHideText, 'data-mobile-logo-align="left"')
            && !str_contains($htmlLogoHideText, 'es-header-brand-text');

        $htmlWpTopbar = $this->renderHeader([
            'topbar_enable'       => '1',
            'topbar_links_enable' => '1',
            'topbar_links_source' => 'wp_menu',
            'topbar_custom_links' => [
                ['enabled' => '1', 'title' => 'لینک دستی مخفی', 'url' => '/manual-hidden/'],
            ],
        ]);
        $wpTopbarNoManualLeak = !str_contains($htmlWpTopbar, 'لینک دستی مخفی');

        $stylesCss = file_get_contents($this->themeDir . '/assets/css/styles.css') ?: '';
        $headerPhp = file_get_contents($this->themeDir . '/header.php') ?: '';
        $footerPhp = file_get_contents($this->themeDir . '/template-parts/footer/site-footer.php') ?: '';

        $cssAndGlowOk = str_contains($stylesCss, '.es-header-logo-img')
            && str_contains($stylesCss, 'width: min(var(--es-logo-w-mobile, 56px), 62vw)')
            && str_contains($stylesCss, 'max-height: none;')
            && !str_contains($htmlLogoWithText, 'es-header-logo-img--mobile h-auto w-auto')
            && str_contains($stylesCss, 'data-mobile-logo-align')
            && str_contains($stylesCss, '.grid-Floor')
            && str_contains($stylesCss, '.es-ambient-blob')
            && str_contains($headerPhp, 'data-es-ambient-blobs="true"')
            && str_contains($footerPhp, 'data-es-ambient-blobs="true"')
            && str_contains($footerPhp, 'light-dot-grid');

        $wooCss    = file_get_contents($this->themeDir . '/assets/css/woocommerce-custom.css') ?: '';
        $themePhp  = file_get_contents($this->themeDir . '/inc/Core/Theme.php') ?: '';
        $mainJs    = file_get_contents($this->themeDir . '/assets/js/main.js') ?: '';

        $staticClearanceOk = str_contains($themePhp, 'es-static-header-active')
            && str_contains($stylesCss, 'body.es-static-header-active')
            && str_contains($stylesCss, '--es-nav-height')
            && str_contains($mainJs, '--es-nav-height')
            && str_contains($wooCss, 'body.es-static-header-active .es-prod-hero');

        $this->assert(
            $logoTextOk && $logoHideTextOk && $wpTopbarNoManualLeak && $cssAndGlowOk && $staticClearanceOk,
            'TCA-07',
            'Header renders title/tagline alongside logo_image, applies mobile logo width/alignment, prevents manual topbar leak in wp_menu mode, wires dot grid + ambient blobs, and normalizes static header top spacing'
        );
    }
}

$test = new TopbarAndThemeCapabilitiesAuditTest();
$test->run();
