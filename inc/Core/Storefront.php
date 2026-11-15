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
        $path = self::file($name);
        if ($path === '' || !is_readable($path)) {
            return '';
        }

        $html = (string) file_get_contents($path);

        return self::rewrite($html);
    }

    public static function has(string $name): bool
    {
        $path = self::file($name);

        return $path !== '' && is_readable($path);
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

    /**
     * Print the mirror <main> for the current WP query.
     */
    public static function printCurrent(): bool
    {
        foreach (self::candidates() as $name) {
            if ($name === '') {
                continue;
            }
            if (str_starts_with($name, 'main:')) {
                if (self::printMain(substr($name, 5))) {
                    return true;
                }
                continue;
            }
            if (self::has($name)) {
                self::printFragment($name);

                return true;
            }
        }

        return false;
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

        $shop     = function_exists('wc_get_page_permalink') ? (string) wc_get_page_permalink('shop') : home_url('/shop/');
        $cart     = function_exists('wc_get_cart_url') ? (string) wc_get_cart_url() : home_url('/cart/');
        $checkout = function_exists('wc_get_checkout_url') ? (string) wc_get_checkout_url() : home_url('/checkout/');
        $account  = function_exists('wc_get_page_permalink') ? (string) wc_get_page_permalink('myaccount') : home_url('/my-account/');

        $static = [
            'index.html'               => home_url('/'),
            'shop.html'                => $shop,
            'products.html'            => $shop,
            'projects.html'            => get_post_type_archive_link('projects') ?: home_url('/projects/'),
            'about.html'               => home_url('/about/'),
            'contact.html'             => home_url('/contact/'),
            'blog.html'                => get_permalink((int) get_option('page_for_posts')) ?: home_url('/blog/'),
            'services.html'            => home_url('/services/'),
            'faq.html'                 => home_url('/faq/'),
            'cart.html'                => $cart,
            'checkout.html'            => $checkout,
            'my-account.html'          => $account,
            'recruitment.html'         => home_url('/recruitment/'),
            'licenses-and-honors.html' => home_url('/licenses-and-honors/'),
            'refund_returns.html'      => home_url('/refund_returns/'),
        ];

        if (isset($static[$path])) {
            return $static[$path];
        }

        $catAlias = [
            'category-led-string-lights'      => 'strings-and-lighting-decorations',
            'category-led-wall-washer'        => 'wall-washer',
            'category-point-light-pixel'      => 'point-light',
            'category-smart-light-trees'      => 'light-tree',
            'category-urban-chandeliers'      => 'light-chandelier',
            'category-urban-light-elements'   => 'urban-lighting-elements',
            'category-urban-sunbursts'        => 'sun-light-elements',
        ];
        $typeAlias = [
            'type-bridge-lighting' => 'bridge-lighting',
            'type-light-element'   => 'luminous-elements',
            'type-light-tunnel'    => 'light-tunnel',
            'type-square-lighting' => 'square-lighting',
        ];

        if (preg_match('#^products/(.+)\.html$#', $path, $m)) {
            $slug = $m[1];
            if (isset($catAlias[$slug])) {
                return home_url('/product-category/' . rawurlencode($catAlias[$slug]) . '/');
            }

            return home_url('/product/' . rawurlencode($slug) . '/');
        }

        if (preg_match('#^projects/city-(.+)\.html$#', $path, $m)) {
            return home_url('/city/' . rawurlencode($m[1]) . '/');
        }

        if (preg_match('#^projects/(type-.+)\.html$#', $path, $m) && isset($typeAlias[$m[1]])) {
            return home_url('/project_type/' . rawurlencode($typeAlias[$m[1]]) . '/');
        }

        $rules = [
            '#^product/(.+)\.html$#'      => '/product/%s/',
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
        if (function_exists('is_shop') && is_shop()) {
            return 'shop';
        }
        if (function_exists('is_product_taxonomy') && is_product_taxonomy()) {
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
                'about'               => 'about',
                'about-us'            => 'about',
                'درباره-ما'           => 'about',
                'contact'             => 'contact',
                'تماس-با-ما'          => 'contact',
                'faq'                 => 'faq',
                'services'            => 'services',
                'خدمات'               => 'services',
                'recruitment'         => 'recruitment',
                'licenses-and-honors' => 'licenses',
                'refund_returns'      => 'refund',
                'refund-returns'      => 'refund',
            ];
            if (isset($map[$slug])) {
                return $map[$slug];
            }
        }

        return '';
    }

    /**
     * @return list<string>
     */
    private static function candidates(): array
    {
        $out  = [];
        $slug = static function (): string {
            $id = get_queried_object_id();

            return $id > 0 ? (string) get_post_field('post_name', $id) : '';
        };
        $termSlug = static function (): string {
            $obj = get_queried_object();

            return $obj instanceof \WP_Term ? $obj->slug : '';
        };

        if (function_exists('is_product') && is_product()) {
            $s = $slug();
            if ($s !== '') {
                $out[] = 'product/' . $s;
            }
        }

        if (is_singular('projects')) {
            $s = $slug();
            if ($s !== '') {
                $out[] = 'projects/' . $s;
            }
        }

        if (is_singular('post')) {
            $s = $slug();
            if ($s !== '') {
                $out[] = 'blog/' . $s;
            }
        }

        if (function_exists('is_tax') && is_tax('product_cat')) {
            $s = $termSlug();
            if ($s !== '') {
                $out[] = 'product_cat/' . $s;
            }
        }

        if (is_tax('project_type')) {
            $s = $termSlug();
            if ($s !== '') {
                $out[] = 'project_type/' . $s;
            }
        }

        if (is_tax('city')) {
            $s = $termSlug();
            if ($s !== '') {
                $out[] = 'city/' . $s;
            }
        }

        if (is_category()) {
            $s = $termSlug();
            if ($s !== '') {
                $out[] = 'category/' . $s;
            }
        }

        if (is_page()) {
            $s = $slug();
            if ($s !== '') {
                $out[] = 'services/' . $s;
            }
        }

        $page = self::pageFragment();
        if ($page !== '') {
            $out[] = 'main:' . $page;
        }

        return $out;
    }

    private static function file(string $name): string
    {
        $name = str_replace('\\', '/', $name);
        $name = preg_replace('#[^a-zA-Z0-9_./-]#', '', $name) ?? '';
        $name = str_replace('..', '', $name);
        $name = trim($name, '/');
        if ($name === '') {
            return '';
        }

        return ERFAN_SANAT_PRO_DIR . 'template-parts/ese/' . $name . '.html';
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

        $label = '';
        if (is_front_page()) {
            $label = 'صفحه اصلی';
        } elseif (function_exists('is_shop') && (is_shop() || is_product() || is_product_taxonomy())) {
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
        } elseif (is_page()) {
            $parent = (string) get_post_field('post_name', (int) get_post_field('post_parent', get_queried_object_id()));
            if ($parent === 'services') {
                $label = 'خدمات';
            }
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
