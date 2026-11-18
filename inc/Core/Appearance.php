<?php
/**
 * Applies appearance options (CSS variables, logo, favicon, fonts).
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanatPro\Core;

use ErfanSanatPro\Support\Options;
use ErfanSanatPro\WooCommerce\Commerce;

defined('ABSPATH') || exit;

final class Appearance
{
    private static ?self $instance = null;

    public static function instance(): self
    {
        return self::$instance ??= new self();
    }

    private function __construct()
    {
    }

    public function hooks(): void
    {
        add_action('admin_head', [$this, 'printCssVars']);
        add_action('wp_head', [$this, 'printCssVars'], 20);
        add_filter('theme_mod_custom_logo', [$this, 'filterLogo']);
        add_filter('get_site_icon_url', [$this, 'filterFavicon'], 10, 2);
        add_filter('body_class', [$this, 'bodyClass']);
        add_filter('body_class', [$this, 'stripWooClasses'], 99);
        add_filter('body_class', [$this, 'mirrorBodyClass'], 1000);
        add_filter('language_attributes', [$this, 'languageAttributes']);
        add_filter('show_admin_bar', [$this, 'hideAdminBar']);
    }

    public function printCssVars(): void
    {
        $primary     = Options::string('appearance.primary', '#00b140');
        $primaryDark = Options::string('appearance.primary_dark', '#007d2d');
        $ink         = Options::string('appearance.ink', '#1e293b');
        $muted       = Options::string('appearance.muted', '#64748b');
        $bg          = Options::string('appearance.bg', '#f6f8f7');
        $font        = Options::string('appearance.font', 'vazirmatn');
        $container   = max(960, min(1600, Options::int('appearance.container', 1280)));
        $radius      = max(0, min(28, Options::int('appearance.radius', 12)));
        $logoHeight  = max(28, min(96, Options::int('appearance.logo_height', 48)));
        $fontSize    = max(14, min(20, Options::int('appearance.font_size', 16)));
        $headingW    = max(500, min(900, Options::int('appearance.heading_weight', 800)));
        $btnRadius   = max(0, min(28, Options::int('appearance.button_radius', 16)));
        $cardRadius  = max(0, min(40, Options::int('appearance.card_radius', 24)));
        $selection   = Options::string('appearance.selection', '#00b140');

        $stack = match ($font) {
            'iransans' => '"IRANSansX", Tahoma, sans-serif',
            'system'   => 'Tahoma, "Segoe UI", sans-serif',
            default    => '"Vazirmatn", Tahoma, sans-serif',
        };

        echo '<style id="esp-theme-vars">:root{';
        echo '--esp-gold:' . esc_html($primary) . ';';
        echo '--esp-gold-dark:' . esc_html($primaryDark) . ';';
        echo '--esp-ink:' . esc_html($ink) . ';';
        echo '--esp-muted:' . esc_html($muted) . ';';
        echo '--esp-bg:' . esc_html($bg) . ';';
        echo '--esp-font:' . $stack . ';';
        echo '--esp-container:' . esc_html((string) $container) . 'px;';
        echo '--esp-radius:' . esc_html((string) $radius) . 'px;';
        echo '--esp-logo-h:' . esc_html((string) $logoHeight) . 'px;';
        echo '--esp-font-size:' . esc_html((string) $fontSize) . 'px;';
        echo '--esp-heading-weight:' . esc_html((string) $headingW) . ';';
        echo '--esp-button-radius:' . esc_html((string) $btnRadius) . 'px;';
        echo '--esp-card-radius:' . esc_html((string) $cardRadius) . 'px;';
        echo '--esp-selection:' . esc_html($selection) . ';';
        echo '}';
        if (!is_admin()) {
            echo 'body.bg-\\[\\#f6f8f7\\],body{background-color:var(--esp-bg);color:var(--esp-ink);font-family:var(--esp-font);}';
            echo '::selection{background-color:color-mix(in oklab, var(--esp-selection) 25%, transparent);color:inherit;}';
            if ($primary !== '' && $primary !== '#00b140') {
                echo ':root{--color-emerald-600:' . esc_html($primary) . ';--color-emerald-700:' . esc_html($primaryDark !== '' ? $primaryDark : $primary) . ';}';
            }
        }
        echo '@media (prefers-reduced-motion:reduce){*,*::before,*::after{animation-duration:.01ms!important;animation-iteration-count:1!important;transition-duration:.01ms!important;scroll-behavior:auto!important;}}';
        if (is_admin()) {
            echo '.esp-theme-preview__btn,.esp-btn--gold,.esp-btn--primary{border-radius:var(--esp-button-radius);}';
            echo '.esp-theme-preview__page strong{font-weight:var(--esp-heading-weight);}';
        } elseif (Options::bool('ux.reduced_motion', false)) {
            echo '*{animation:none!important;transition:none!important;scroll-behavior:auto!important;}';
        }
        echo '</style>' . "\n";
    }

    public function filterLogo(mixed $value): mixed
    {
        $logo = Options::int('brand.logo', 0);
        return $logo > 0 ? $logo : $value;
    }

    public function filterFavicon(string $url, int $size): string
    {
        $id = Options::int('brand.favicon', 0);
        if ($id <= 0) {
            return $url;
        }

        $src = wp_get_attachment_image_url($id, [$size, $size]);
        return is_string($src) && $src !== '' ? $src : $url;
    }

    /**
     * @param array<int, string> $classes
     * @return array<int, string>
     */
    public function bodyClass(array $classes): array
    {
        $classes[] = 'esp-theme';
        $classes[] = 'esp-font-' . sanitize_html_class(Options::string('appearance.font', 'vazirmatn'));
        $classes[] = 'esp-thumbs-' . sanitize_html_class(Options::string('shop.thumbs_position', 'bottom'));
        $classes[] = 'esp-shop-cols-' . max(2, min(5, Options::int('shop.columns', 4)));
        $classes[] = 'esp-projects-' . sanitize_html_class(Options::string('projects.archive_layout', 'grid'));
        $classes[] = 'esp-projects-cols-' . max(2, min(4, Options::int('projects.columns', 3)));
        $classes[] = 'esp-blog-' . sanitize_html_class(Options::string('blog.layout', 'grid'));
        $card = Options::string('shop.card_style', 'light');
        if (!in_array($card, ['light', 'compact', 'editorial'], true)) {
            $card = 'light';
        }
        $classes[] = 'esp-card-' . sanitize_html_class($card);

        if (Options::bool('header.sticky', true)) {
            $classes[] = 'esp-header-sticky';
        }
        if (Options::bool('header.show_topbar', true)) {
            $classes[] = 'esp-has-topbar';
        }
        if (Options::bool('header.transparent_home', true) && is_front_page()) {
            $classes[] = 'esp-header-transparent';
        }
        if (Options::bool('ux.bottom_nav', false)) {
            $classes[] = 'esp-has-bottom-nav';
        }
        if (Commerce::globalMode() === 'inquiry') {
            $classes[] = 'esp-catalog-mode';
        }
        if (Options::bool('shop.sidebar', false)) {
            $classes[] = 'esp-shop-sidebar';
        }
        if (Options::bool('blog.sidebar', true)) {
            $classes[] = 'esp-blog-sidebar';
        }
        if (Options::bool('shop.swatches_enable', true)) {
            $classes[] = 'esp-swatches';
        }
        if (!Options::bool('shop.show_sku', true)) {
            $classes[] = 'esp-hide-sku';
        }
        if (Options::bool('header.show_mobile_cta', true)) {
            $classes[] = 'esp-mobile-cta';
        }
        if (Options::bool('header.logo_compress', false)) {
            $classes[] = 'esp-logo-compress';
        }
        if (Options::bool('shop.quote_catalog', false) && Options::bool('shop.catalog_mode', false)) {
            $classes[] = 'esp-quote-catalog';
        }

        if (!in_array('rtl', $classes, true)) {
            $classes[] = 'rtl';
        }

        return $classes;
    }

    /**
     * Mirror html tag is exactly lang="fa" dir="rtl".
     */
    public function languageAttributes(string $output): string
    {
        if (is_admin()) {
            return $output;
        }

        $locale = strtolower(str_replace('_', '-', (string) determine_locale()));
        $lang   = preg_replace('/^([a-z]{2,3}).*$/', '$1', $locale) ?: 'fa';
        $dir    = (function_exists('is_rtl') && is_rtl()) ? 'rtl' : 'ltr';

        return 'lang="' . esc_attr($lang) . '" dir="' . esc_attr($dir) . '"';
    }

    /**
     * WooCommerce body classes enable leftover .woocommerce a.button rules.
     *
     * @param array<int, string> $classes
     * @return array<int, string>
     */
    public function stripWooClasses(array $classes): array
    {
        if (function_exists('is_woocommerce') && is_woocommerce()) {
            return $classes;
        }
        if (function_exists('is_cart') && (is_cart() || is_checkout() || is_account_page())) {
            return $classes;
        }

        return array_values(array_filter(
            $classes,
            static fn(string $class): bool => !str_starts_with($class, 'woocommerce')
        ));
    }

    /**
     * Admin bar injects html { margin-top: 32px !important } and a 32px bar.
     * That is a guaranteed pixel miss vs static-mirror for logged-in users.
     */
    public function hideAdminBar(bool $show): bool
    {
        if (is_admin()) {
            return $show;
        }

        if (is_user_logged_in() && current_user_can('edit_posts')) {
            return $show;
        }

        return false;
    }

    /**
     * static-mirror body is exactly these three Tailwind utilities.
     *
     * @param array<int, string> $classes
     * @return array<int, string>
     */
    public function mirrorBodyClass(array $classes): array
    {
        $keep = [];
        foreach ($classes as $class) {
            if (
                $class === 'rtl'
                || $class === 'home'
                || $class === 'blog'
                || $class === 'archive'
                || $class === 'search'
                || $class === 'error404'
                || $class === 'logged-in'
                || $class === 'admin-bar'
                || $class === 'woocommerce'
                || $class === 'woocommerce-page'
                || $class === 'woocommerce-cart'
                || $class === 'woocommerce-checkout'
                || $class === 'woocommerce-account'
                || str_starts_with($class, 'esp-')
                || str_starts_with($class, 'single')
                || str_starts_with($class, 'page')
                || str_starts_with($class, 'postid-')
                || str_starts_with($class, 'term-')
                || str_starts_with($class, 'tax-')
                || str_starts_with($class, 'product')
                || str_starts_with($class, 'theme-')
            ) {
                $keep[] = $class;
            }
        }

        $base = ['bg-[#f6f8f7]', 'text-[#1e293b]', 'antialiased'];
        if (Options::bool('header.logo_compress', false)) {
            $base[] = 'esp-logo-compress';
        }
        if (Options::bool('shop.catalog_mode', false) && Options::bool('shop.quote_catalog', false)) {
            $base[] = 'esp-quote-catalog';
        }
        if (Options::bool('shop.catalog_mode', false)) {
            $base[] = 'esp-catalog-mode';
        }

        return array_values(array_unique(array_merge($base, $keep)));
    }
}
