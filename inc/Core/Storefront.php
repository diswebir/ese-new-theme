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
    private static string $virtualPath = '';

    public static function setVirtualPath(string $path): void
    {
        self::$virtualPath = trim($path, '/');
    }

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
     * Print a page <main> fragment. Returns false if missing or empty.
     */
    public static function printMain(string $name): bool
    {
        $html = self::fragment('main-' . $name);
        if (trim($html) === '') {
            return false;
        }

        echo '<!-- esp-skin:main-' . esc_html($name) . ' v' . esc_html(ERFAN_SANAT_PRO_VERSION) . ' -->';
        echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

        return true;
    }

    /**
     * Always print a <main> for the current request. Never leave the chrome empty.
     * URL path wins so /blog/ and /about/ work even when the WP query is a generic page.
     */
    public static function printBody(): bool
    {
        if (function_exists('is_cart') && (is_cart() || is_checkout() || is_account_page())) {
            return false;
        }
        if (function_exists('is_product') && is_product()) {
            return Singular::printProduct();
        }
        if (is_singular('projects')) {
            return Singular::printProject();
        }

        $fromUrl = self::fragmentForRequest();
        if ($fromUrl !== '') {
            $html = self::fragment($fromUrl);
            if (trim($html) !== '') {
                echo '<!-- esp-skin:' . esc_html($fromUrl) . ' v' . esc_html(ERFAN_SANAT_PRO_VERSION) . ' url -->';
                echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

                return true;
            }
        }

        if (is_front_page() && self::printMain('home')) {
            return true;
        }
        if ((is_home() || is_category() || is_tag()) && self::printMain('blog')) {
            return true;
        }

        if (self::printCurrent()) {
            return true;
        }

        $map  = self::pageSlugMap();
        $slug = '';
        if (is_page() || is_singular()) {
            $slug = (string) get_post_field('post_name', get_queried_object_id());
        }
        $path = self::requestPath();
        $last = $path !== '' ? (string) basename($path) : '';
        foreach ([$slug, $path, $last] as $key) {
            if ($key === '' || !isset($map[$key])) {
                continue;
            }
            if (self::printMain($map[$key])) {
                return true;
            }
        }

        self::printFallback();

        return true;
    }

    /**
     * Designed shell so a page is never a blank document.
     */
    public static function printFallback(): void
    {
        $title = wp_get_document_title();
        if (is_singular() || is_page()) {
            $maybe = get_the_title();
            if (is_string($maybe) && $maybe !== '') {
                $title = $maybe;
            }
        }

        echo '<main id="primary" class="relative bg-[#f6f8f7] pt-28 pb-16 lg:pt-36">';
        echo '<div class="relative z-10 mx-auto max-w-[1300px] px-5 lg:px-8">';
        echo '<article class="rounded-[2rem] border border-emerald-100 bg-white p-6 shadow-[0_20px_50px_-24px_rgba(5,150,105,0.16)] sm:p-10">';
        echo '<h1 class="text-3xl font-black tracking-tight text-slate-900 lg:text-[2.6rem]">' . esc_html($title) . '</h1>';
        echo '<div class="esp-entry__content mt-6 space-y-4 leading-8 text-slate-600">';

        $printed = false;
        if (have_posts()) {
            while (have_posts()) {
                the_post();
                $html = apply_filters('the_content', get_the_content());
                if (is_string($html) && trim(wp_strip_all_tags($html)) !== '') {
                    echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                    $printed = true;
                }
            }
        }
        if (!$printed) {
            echo '<p>' . esc_html__('این برگه هنوز متن جداگانه‌ای ندارد. محتوای طراحی‌شده قالب باید از فایل‌های پوسته خوانده شود.', 'erfansanat-pro') . '</p>';
            echo '<p><a class="inline-flex mt-4 rounded-2xl bg-emerald-700 px-5 py-3 text-sm font-extrabold text-white" href="' . esc_url(home_url('/')) . '">' . esc_html__('بازگشت به خانه', 'erfansanat-pro') . '</a></p>';
        }

        echo '</div></article></div></main>';
    }

    /**
     * Print the mirror <main> for the current WP query.
     */
    public static function printCurrent(): bool
    {
        if (function_exists('is_product') && is_product()) {
            return Singular::printProduct();
        }

        if (is_singular('projects')) {
            return Singular::printProject();
        }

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
            $html = self::fragment($name);
            if (trim($html) === '') {
                continue;
            }
            echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

            return true;
        }

        return false;
    }

    public static function rewrite(string $html): string
    {
        $uri = untrailingslashit(ERFAN_SANAT_PRO_URI);

        // Anchor to the opening quote of an attribute so a second pass cannot
        // rewrite the "assets/images" we just injected into an absolute URL.
        $html = preg_replace_callback(
            '#(\s(?:src|href|poster|srcset|action|data-[a-z0-9_-]+)=["\'])(?:(?:\.\./)+|/)?assets/#i',
            static function (array $m) use ($uri): string {
                return $m[1] . $uri . '/assets/';
            },
            $html
        ) ?? $html;

        $html = preg_replace_callback(
            '#(\s(?:src|href|poster|srcset|action|data-[a-z0-9_-]+)=["\'])(?:(?:\.\./)+|/)?images/#i',
            static function (array $m) use ($uri): string {
                return $m[1] . $uri . '/assets/images/';
            },
            $html
        ) ?? $html;

        $html = preg_replace_callback(
            '#((?:data-scene-href|href|action))=([\'"])(?:(?:\.\./)+)?/?([^\'"?]+?\.html)(\?[^\'"]*)?(\2)#',
            static function (array $m): string {
                $url = self::mapHtml($m[3]);
                if (isset($m[4]) && $m[4] !== '') {
                    $url .= $m[4];
                }

                return $m[1] . '=' . $m[2] . esc_url($url) . $m[5];
            },
            $html
        ) ?? $html;

        $html = preg_replace('/<main\b/', '<main id="primary"', $html, 1) ?? $html;
        $html = Skin::bind($html);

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

        if (preg_match('#^blog/(.+)\.html$#', $path, $m)) {
            $post = get_page_by_path($m[1], OBJECT, 'post');
            if ($post instanceof \WP_Post) {
                $link = get_permalink($post);
                if (is_string($link) && $link !== '') {
                    return $link;
                }
            }

            return home_url('/' . rawurlencode($m[1]) . '/');
        }

        if (preg_match('#^services/(.+)\\.html$#', $path, $m)) {
            foreach ([$m[1], 'services/' . $m[1]] as $pagePath) {
                $page = get_page_by_path($pagePath, OBJECT, 'page');
                if ($page instanceof \WP_Post) {
                    $link = get_permalink($page);
                    if (is_string($link) && $link !== '') {
                        return $link;
                    }
                }
            }
        }

        if (preg_match('#^product/(.+)\\.html$#', $path, $m)) {
            $product = get_page_by_path($m[1], OBJECT, 'product');
            if ($product instanceof \WP_Post) {
                $link = get_permalink($product);
                if (is_string($link) && $link !== '') {
                    return $link;
                }
            }
        }

        if (preg_match('#^projects/(.+)\\.html$#', $path, $m)) {
            $project = get_page_by_path($m[1], OBJECT, 'projects');
            if ($project instanceof \WP_Post) {
                $link = get_permalink($project);
                if (is_string($link) && $link !== '') {
                    return $link;
                }
            }
        }

        if (preg_match('#^product_cat/(.+)\\.html$#', $path, $m)) {
            $slug = $m[1];
            if ($slug === 'rise-point-lite-pixel') {
                $slug = 'rise-point-light-pixel';
            }
            $term = get_term_by('slug', $slug, 'product_cat');
            if (!$term instanceof \WP_Term) {
                $term = get_term_by('slug', $m[1], 'product_cat');
            }
            if ($term instanceof \WP_Term) {
                $link = get_term_link($term);
                if (is_string($link) && $link !== '') {
                    return $link;
                }
            }
        }

        if (preg_match('#^(project_type|city|category)/(.+)\\.html$#', $path, $m)) {
            $term = get_term_by('slug', $m[2], $m[1] === 'category' ? 'category' : $m[1]);
            if ($term instanceof \WP_Term) {
                $link = get_term_link($term);
                if (is_string($link) && $link !== '') {
                    return $link;
                }
            }
        }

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

    public static function fromFa(string $value): string
    {
        return strtr($value, [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);
    }

    /**
     * @return array<string, string> request/page slug => main-* short name
     */
    public static function pageSlugMap(): array
    {
        return [
            'home'                => 'home',
            'about'               => 'about',
            'about-us'            => 'about',
            'about_us'            => 'about',
            'درباره'              => 'about',
            'درباره-ما'           => 'about',
            'درباره-شرکت'         => 'about',
            'contact'             => 'contact',
            'contact-us'          => 'contact',
            'contact_us'          => 'contact',
            'تماس'                => 'contact',
            'تماس-با-ما'          => 'contact',
            'faq'                 => 'faq',
            'سوالات-متداول'       => 'faq',
            'پرسش-های-متداول'     => 'faq',
            'services'            => 'services',
            'خدمات'               => 'services',
            'recruitment'         => 'recruitment',
            'همکاری-با-ما'        => 'recruitment',
            'استخدام'             => 'recruitment',
            'licenses-and-honors' => 'licenses',
            'licenses'            => 'licenses',
            'مجوزها-و-افتخارات'   => 'licenses',
            'refund_returns'      => 'refund',
            'refund-returns'      => 'refund',
            'blog'                => 'blog',
            'news'                => 'blog',
            'وبلاگ'               => 'blog',
            'مقالات'              => 'blog',
            'اخبار'               => 'blog',
            'shop'                => 'shop',
            'products'            => 'shop',
            'فروشگاه'             => 'shop',
            'projects'            => 'projects',
            'پروژه-ها'            => 'projects',
            'پروژه‌ها'            => 'projects',
        ];
    }

    /**
     * Skin fragment for the current request path (404 fallback for missing WP pages).
     */
    public static function fragmentForRequest(): string
    {
        $path = self::requestPath();
        if ($path === '') {
            return '';
        }

        $map = self::pageSlugMap();
        $postsPage = (int) get_option('page_for_posts');
        if ($postsPage > 0) {
            $postsSlug = (string) get_post_field('post_name', $postsPage);
            if ($postsSlug !== '') {
                $map[$postsSlug] = 'blog';
            }
        }
        $nested = preg_match('#^(product|products|projects|product-category|product_cat|project_type|city|blog|category|services)/#', $path) === 1;
        $keys   = [$path];
        if (!$nested) {
            $keys[] = basename($path);
        }
        foreach ($keys as $key) {
            if ($key === '') {
                continue;
            }
            if (isset($map[$key])) {
                $file = 'main-' . $map[$key];
                if (self::has($file)) {
                    return $file;
                }
            }
            $direct = 'main-' . $key;
            if (self::has($direct)) {
                return $direct;
            }
        }
        if (preg_match('#^services/([^/]+)$#u', $path, $m) === 1) {
            $frag = 'services/' . $m[1];
            if (self::has($frag)) {
                return $frag;
            }
        }

        return '';
    }

    public static function requestPath(): string
    {
        $uri  = (string) ($_SERVER['REQUEST_URI'] ?? '');
        $path = (string) (wp_parse_url($uri, PHP_URL_PATH) ?: '');
        $path = rawurldecode($path);
        $home = (string) (wp_parse_url(home_url('/'), PHP_URL_PATH) ?: '/');
        $home = rawurldecode(rtrim($home, '/'));
        if ($home !== '' && $home !== '/' && str_starts_with($path, $home)) {
            $path = substr($path, strlen($home));
        }
        $path = trim($path, '/');
        if (str_starts_with($path, 'index.php/')) {
            $path = substr($path, strlen('index.php/'));
        }
        $path = preg_replace('#(?:^|/)page/\d+$#', '', $path) ?? $path;
        $path = preg_replace('#^(fa|en|ar)/#', '', $path) ?? $path;
        $path = preg_replace('/\\.html$/', '', $path) ?? $path;

        return trim($path, '/');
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
        if (function_exists('is_cart') && is_cart()) {
            return '';
        }
        if (function_exists('is_checkout') && is_checkout()) {
            return '';
        }
        if (function_exists('is_account_page') && is_account_page()) {
            return '';
        }
        if (is_post_type_archive('projects')) {
            return 'projects';
        }
        if (is_home()) {
            return 'blog';
        }

        if (is_page()) {
            $map  = self::pageSlugMap();
            $slug = (string) get_post_field('post_name', get_queried_object_id());
            if (isset($map[$slug])) {
                return $map[$slug];
            }
            $path = self::requestPath();
            if (isset($map[$path])) {
                return $map[$path];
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

        $fromUrl = self::fragmentForRequest();
        if ($fromUrl !== '') {
            $out[] = $fromUrl;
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

        $mobileOn  = 'border-emerald-200 bg-emerald-50 text-emerald-900';
        $mobileOff = 'border-slate-200/80 bg-white text-slate-900 hover:bg-slate-50';
        if (!is_front_page()) {
            $html = str_replace(
                $mobileOn . '"><span>صفحه اصلی</span>',
                $mobileOff . '"><span>صفحه اصلی</span>',
                $html
            );
        }

        $item = '';
        if (is_front_page()) {
            $item = 'home';
        } elseif (function_exists('is_shop') && (is_shop() || is_product() || is_product_taxonomy())) {
            $item = 'products';
        } elseif (is_post_type_archive('projects') || is_singular('projects') || is_tax('project_type') || is_tax('city')) {
            $item = 'projects';
        } elseif (is_home() || is_singular('post') || is_category() || is_tag() || is_page(['blog', 'news', 'وبلاگ'])) {
            $item = 'blog';
        } elseif (is_page(['contact', 'contact-us', 'تماس-با-ما'])) {
            $item = 'contact';
        } elseif (is_page(['about', 'about-us', 'درباره-ما', 'درباره-شرکت', 'licenses-and-honors', 'licenses', 'recruitment', 'faq', 'refund_returns', 'refund-returns', 'مجوزها-و-افتخارات'])) {
            $item = 'about';
        } elseif (is_page(['services', 'خدمات'])) {
            $item = 'services';
        } elseif (is_page()) {
            $parent = (string) get_post_field('post_name', (int) get_post_field('post_parent', get_queried_object_id()));
            if ($parent === 'services') {
                $item = 'services';
            }
        }

        if ($item === '' && self::$virtualPath !== '') {
            $base = self::$virtualPath;
            if (str_contains($base, '/')) {
                $base = explode('/', $base, 2)[0];
            }
            $virt = [
                'about'               => 'about',
                'about-us'            => 'about',
                'contact'             => 'contact',
                'faq'                 => 'faq',
                'services'            => 'services',
                'recruitment'         => 'about',
                'licenses-and-honors' => 'about',
                'licenses'            => 'about',
                'shop'                => 'products',
                'products'            => 'products',
                'projects'            => 'projects',
                'blog'                => 'blog',
                'home'                => 'home',
            ];
            if (isset($virt[$base])) {
                $item = $virt[$base];
            }
        }

        $map = [
            'home'     => ['صفحه اصلی', false],
            'products' => ['محصولات', true],
            'projects' => ["پروژه\u{200C}ها", true],
            'services' => ['خدمات', true],
            'about'    => ['درباره شرکت', true],
            'blog'     => ['وبلاگ', false],
            'contact'  => ['تماس با ما', false],
        ];

        if ($item !== '' && isset($map[$item])) {
            [$label, $wrapped] = $map[$item];
            $from = $wrapped
                ? $inactive . '"><span>' . $label . '</span>'
                : $inactive . '">' . $label;
            $to = $wrapped
                ? $active . '"><span>' . $label . '</span>'
                : $active . '">' . $label;
            $html = str_replace($from, $to, $html);
        }

        return $html;
    }
}
