<?php
/**
 * Applies appearance options (CSS variables, logo, favicon, fonts).
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanatPro\Core;

use ErfanSanatPro\Support\Options;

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
        add_action('wp_head', [$this, 'printCssVars'], 4);
        add_action('admin_head', [$this, 'printCssVars']);
        add_filter('theme_mod_custom_logo', [$this, 'filterLogo']);
        add_filter('get_site_icon_url', [$this, 'filterFavicon'], 10, 2);
        add_filter('body_class', [$this, 'bodyClass']);
    }

    public function printCssVars(): void
    {
        $primary     = Options::string('appearance.primary', '#c4a35a');
        $primaryDark = Options::string('appearance.primary_dark', '#9a7b32');
        $ink         = Options::string('appearance.ink', '#16181d');
        $muted       = Options::string('appearance.muted', '#6b7280');
        $bg          = Options::string('appearance.bg', '#f7f4ee');
        $font        = Options::string('appearance.font', 'vazirmatn');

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
        echo '}</style>' . "\n";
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

        if (Options::bool('header.sticky', true)) {
            $classes[] = 'esp-header-sticky';
        }
        if (Options::bool('header.show_topbar', true)) {
            $classes[] = 'esp-has-topbar';
        }
        if (Options::bool('shop.catalog_mode', false)) {
            $classes[] = 'esp-catalog-mode';
        }

        return $classes;
    }
}
