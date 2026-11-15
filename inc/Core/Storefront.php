<?php
/**
 * Pixel-faithful storefront skin from static-mirror (Tailwind + emerald).
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanatPro\Core;

defined('ABSPATH') || exit;

final class Storefront
{
    /**
     * Trusted theme HTML fragment (already rewritten).
     */
    public static function fragment(string $name): string
    {
        $path = ERFAN_SANAT_PRO_DIR . 'template-parts/ese/' . $name . '.html';
        if (!is_readable($path)) {
            return '';
        }

        $html = (string) file_get_contents($path);

        return self::rewrite($html);
    }

    public static function has(string $name): bool
    {
        return is_readable(ERFAN_SANAT_PRO_DIR . 'template-parts/ese/' . $name . '.html');
    }

    public static function printFragment(string $name): void
    {
        echo self::fragment($name); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }

    /**
     * Print a page <main> fragment. Returns false if missing.
     */
    public static function printMain(string $name): bool
    {
        $file = 'main-' . $name;
        if (!self::has($file)) {
            return false;
        }

        self::printFragment($file);

        return true;
    }

    public static function rewrite(string $html): string
    {
        $uri = untrailingslashit(ERFAN_SANAT_PRO_URI);

        $html = preg_replace('#(?:(?:\.\./)+)?images/#', $uri . '/assets/images/', $html) ?? $html;
        $html = preg_replace('#(?:(?:\.\./)+)?assets/#', $uri . '/assets/', $html) ?? $html;

        $html = preg_replace_callback(
            '#(href|action)=([\'"])(?:(?:\.\./)+)?([^\'"]+?\.html)(\2)#',
            static function (array $m): string {
                return $m[1] . '=' . $m[2] . esc_url(self::mapHtml($m[3])) . $m[2];
            },
            $html
        ) ?? $html;

        $html = preg_replace('/<main\b/', '<main id="primary"', $html, 1) ?? $html;

        $count = 0;
        if (function_exists('WC') && WC()->cart) {
            $count = (int) WC()->cart->get_cart_contents_count();
        }
        $html = preg_replace(
            '/(<span data-header-cart-badge="true"[^>]*>)(.*?)(<\/span>)/u',
            '${1}' . self::fa((string) $count) . '${3}',
            $html,
            1
        ) ?? $html;

        return self::markActive($html);
    }

    public static function mapHtml(string $path): string
    {
        $path = ltrim($path, '/');

        $shop = function_exists('wc_get_page_permalink') ? (string) wc_get_page_permalink('shop') : home_url('/shop/');
        $cart = function_exists('wc_get_cart_url') ? (string) wc_get_cart_url() : home_url('/cart/');
        $checkout = function_exists('wc_get_checkout_url') ? (string) wc_get_checkout_url() : home_url('/checkout/');
        $account = function_exists('wc_get_page_permalink') ? (string) wc_get_page_permalink('myaccount') : home_url('/my-account/');

        $static = [
            'index.html'                => home_url('/'),
            'shop.html'                 => $shop,
            'products.html'             => $shop,
            'projects.html'             => get_post_type_archive_link('projects') ?: home_url('/projects/'),
            'about.html'                => home_url('/about/'),
            'contact.html'              => home_url('/contact/'),
            'blog.html'                 => get_permalink((int) get_option('page_for_posts')) ?: home_url('/blog/'),
            'services.html'             => home_url('/services/'),
            'faq.html'                  => home_url('/faq/'),
            'cart.html'                 => $cart,
            'checkout.html'             => $checkout,
            'my-account.html'           => $account,
            'recruitment.html'          => home_url('/recruitment/'),
            'licenses-and-honors.html'  => home_url('/licenses-and-honors/'),
            'refund_returns.html'       => home_url('/refund_returns/'),
        ];

        if (isset($static[$path])) {
            return $static[$path];
        }

        $rules = [
            '#^product/(.+)\.html$#'      => '/product/%s/',
            '#^products/(.+)\.html$#'     => '/product/%s/',
            '#^projects/(.+)\.html$#'     => '/projects/%s/',
            '#^product_cat/(.+)\.html$#'  => '/product-category/%s/',
            '#^project_type/(.+)\.html$#' => '/project_type/%s/',
            '#^city/(.+)\.html$#'         => '/city/%s/',
            '#^blog/(.+)\.html$#'         => '/%s/',
            '#^services/(.+)\.html$#'     => '/services/%s/',
            '#^category/(.+)\.html$#'     => '/category/%s/',
        ];

        foreach ($rules as $re => $fmt) {
            if (preg_match($re, $path, $m)) {
                return home_url(sprintf($fmt, rawurlencode($m[1])));
            }
        }

        $slug = preg_replace('/\.html$/', '', $path);

        return home_url('/' . $slug . '/');
    }

    public static function fa(string $value): string
    {
        return strtr($value, [
            '0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴',
            '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹',
        ]);
    }

    /**
     * Map a WP page/archive to a main-* fragment name.
     */
    public static function pageFragment(): string
    {
        if (is_front_page()) {
            return 'home';
        }
        if (function_exists('is_shop') && (is_shop() || is_product_taxonomy())) {
            return 'shop';
        }
        if (function_exists('is_cart') && is_cart()) {
            return 'cart';
        }
        if (function_exists('is_checkout') && is_checkout()) {
            return 'checkout';
        }
        if (function_exists('is_account_page') && is_account_page()) {
            return 'account';
        }
        if (is_post_type_archive('projects') || is_tax('project_type') || is_tax('city')) {
            return 'projects';
        }
        if (is_home()) {
            return 'blog';
        }

        if (is_page()) {
            $slug = get_post_field('post_name', get_queried_object_id());
            $map  = [
                'about'                => 'about',
                'about-us'             => 'about',
                'درباره-ما'            => 'about',
                'contact'              => 'contact',
                'تماس-با-ما'           => 'contact',
                'faq'                  => 'faq',
                'services'             => 'services',
                'خدمات'                => 'services',
                'recruitment'          => 'recruitment',
                'licenses-and-honors'  => 'licenses',
                'refund_returns'       => 'refund',
                'refund-returns'       => 'refund',
            ];
            if (isset($map[$slug])) {
                return $map[$slug];
            }
        }

        return '';
    }

    private static function markActive(string $html): string
    {
        $inactive = 'whitespace-nowrap text-slate-700 hover:bg-slate-50 hover:text-emerald-700';
        $active   = 'whitespace-nowrap bg-emerald-50 text-emerald-800';

        $html = str_replace(
            $active . '">صفحه اصلی',
            $inactive . '">صفحه اصلی',
            $html
        );

        $label = 'صفحه اصلی';
        if (function_exists('is_shop') && (is_shop() || is_product() || is_product_taxonomy())) {
            $label = '';
        } elseif (is_post_type_archive('projects') || is_singular('projects') || is_tax('project_type') || is_tax('city')) {
            $label = '';
        } elseif (is_home() || is_singular('post') || is_category() || is_tag()) {
            $label = 'وبلاگ';
        } elseif (is_page('contact') || is_page('تماس-با-ما')) {
            $label = 'تماس با ما';
        } elseif (is_page('about') || is_page('about-us') || is_page('درباره-ما')) {
            $label = 'درباره ما';
        } elseif (is_page('services') || is_page('خدمات')) {
            $label = 'خدمات';
        } elseif (is_front_page()) {
            $label = 'صفحه اصلی';
        } else {
            $label = '';
        }

        if ($label !== '') {
            $html = str_replace(
                $inactive . '">' . $label,
                $active . '">' . $label,
                $html
            );
        }

        return $html;
    }
}
