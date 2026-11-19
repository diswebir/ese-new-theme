<?php
/**
 * Front chrome: header, footer, floats, queries. Driven entirely by theme options.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanatPro\Core;

use ErfanSanatPro\Support\Meta;
use ErfanSanatPro\Support\Options;
use ErfanSanatPro\WooCommerce\Commerce;

defined('ABSPATH') || exit;

final class Front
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
        add_action('wp_head', [$this, 'preloadHero'], 2);
        add_action('wp_body_open', [$this, 'preloader'], 4);
        add_action('wp_body_open', [$this, 'announcement'], 6);
        add_action('wp_footer', [$this, 'chrome'], 5);
        add_action('wp_footer', [$this, 'cookieBar'], 20);
        add_action('template_redirect', [$this, 'skinMissingPages'], 0);
        add_action('template_redirect', [$this, 'maintenance'], 0);
        add_filter('template_include', [$this, 'forceClassicTemplate'], PHP_INT_MAX);
        add_filter('elementor/theme/need_override_location', '__return_false', PHP_INT_MAX);
        add_action('admin_notices', [$this, 'missingSkinNotice']);
        add_action('pre_get_posts', [$this, 'queries']);
        add_action('admin_post_esp_newsletter', [$this, 'handleNewsletter']);
        add_action('admin_post_nopriv_esp_newsletter', [$this, 'handleNewsletter']);
        add_filter('get_search_form', [$this, 'filterSearchForm']);
        add_filter('navigation_markup_template', [$this, 'paginationTemplate']);
        add_filter('woocommerce_add_to_cart_fragments', [$this, 'cartFragment']);
    }

    public function missingSkinNotice(): void
    {
        if (!current_user_can('edit_theme_options')) {
            return;
        }
        $missing = [];
        foreach (['header', 'footer', 'chrome', 'main-home', 'main-blog', 'main-about', 'main-contact'] as $frag) {
            if (!Storefront::has($frag)) {
                $missing[] = $frag . '.html';
            }
        }
        if ($missing === []) {
            return;
        }
        echo '<div class="notice notice-error"><p><strong>' . esc_html__('عرفان صنعت پرو:', 'erfansanat-pro') . '</strong> ';
        echo esc_html__('فایل‌های اسکین پوسته ناقص‌اند؛ برگه‌ها خالی دیده می‌شوند. این فایل‌ها را از بسته قالب در template-parts/ese/ کپی کنید:', 'erfansanat-pro');
        echo ' <code>' . esc_html(implode(', ', $missing)) . '</code></p></div>';
    }

    /**
     * Beat Elementor / Jet Theme Builder page templates so storefront URLs
     * always render the classic hierarchy (and therefore the locked skin).
     */
    public function forceClassicTemplate(string $template): string
    {
        if (is_admin() || wp_doing_ajax() || is_feed() || is_embed()) {
            return $template;
        }
        if (function_exists('is_cart') && (is_cart() || is_checkout() || is_account_page())) {
            return $template;
        }
        if (function_exists('is_woocommerce') && is_woocommerce()) {
            return $template;
        }

        $locate = static function (string $slug) use ($template): string {
            $found = locate_template([$slug . '.php'], false, false);

            return is_string($found) && $found !== '' ? $found : $template;
        };

        if (is_front_page() && !is_home()) {
            return $locate('front-page');
        }
        if (is_home()) {
            return $locate('home');
        }
        if (is_post_type_archive('projects') || is_tax(['project_type', 'city'])) {
            return $locate('archive-projects');
        }
        if (is_singular('projects')) {
            return $locate('single-projects');
        }
        if (is_singular('post')) {
            return $locate('single');
        }
        if (is_page()) {
            $page = get_queried_object();
            if ($page instanceof \WP_Post) {
                $slug = (string) get_page_template_slug($page);
                if ($slug === 'template-contact.php') {
                    return $locate('template-contact');
                }
                if ($slug === 'template-landing.php') {
                    return $locate('template-landing');
                }
            }

            return $locate('page');
        }
        if (is_404()) {
            $url = Storefront::fragmentForRequest();
            if ($url !== '') {
                return $locate('page');
            }
        }

        $themeDir = function_exists('wp_normalize_path') ? wp_normalize_path(ERFAN_SANAT_PRO_DIR) : ERFAN_SANAT_PRO_DIR;
        $norm     = function_exists('wp_normalize_path') ? wp_normalize_path((string) $template) : (string) $template;
        if ($themeDir !== '' && $norm !== '' && !str_starts_with($norm, $themeDir)) {
            return $locate('index');
        }

        return $template;
    }

    public function skinMissingPages(): void
    {
        if (is_admin() || wp_doing_ajax() || is_feed() || !is_404()) {
            return;
        }

        $frag = Storefront::fragmentForRequest();
        if ($frag === '') {
            return;
        }

        status_header(200);
        nocache_headers();
        Storefront::setVirtualPath(Storefront::requestPath());
        global $wp_query;
        if ($wp_query instanceof \WP_Query) {
            $wp_query->is_404       = false;
            $wp_query->is_page      = true;
            $wp_query->is_singular  = true;
            $wp_query->is_home      = false;
            $wp_query->is_front_page = false;
        }

        get_header();
        Storefront::printBody();
        get_footer();
        exit;
    }

    public function queries(\WP_Query $query): void
    {
        if (is_admin() || !$query->is_main_query()) {
            return;
        }

        if ($query->is_home() || $query->is_category() || $query->is_tag() || $query->is_date()) {
            $query->set('posts_per_page', max(1, Options::int('blog.per_page', 9)));
        }

        if ($query->is_post_type_archive('projects') || $query->is_tax(['project_type', 'city'])) {
            $query->set('posts_per_page', max(1, Options::int('projects.per_page', 9)));
            $this->applyProjectFilters($query);
        }
    }

    private function applyProjectFilters(\WP_Query $query): void
    {
        $type = absint($_GET['project_type'] ?? 0);
        $city = absint($_GET['city'] ?? 0);
        if ($query->is_tax('project_type')) {
            $type = 0;
        }
        if ($query->is_tax('city')) {
            $city = 0;
        }

        $extra = [];
        if ($type > 0) {
            $extra[] = [
                'taxonomy' => 'project_type',
                'field'    => 'term_id',
                'terms'    => [$type],
            ];
        }
        if ($city > 0) {
            $extra[] = [
                'taxonomy' => 'city',
                'field'    => 'term_id',
                'terms'    => [$city],
            ];
        }
        if ($extra !== []) {
            $existing = $query->get('tax_query');
            $clauses  = [];
            if (is_array($existing) && $existing !== []) {
                if (isset($existing['taxonomy'])) {
                    $clauses[] = $existing;
                } else {
                    foreach ($existing as $key => $row) {
                        if ($key === 'relation' || !is_array($row)) {
                            continue;
                        }
                        $clauses[] = $row;
                    }
                }
            }
            $query->set('tax_query', array_merge(['relation' => 'AND'], $clauses, $extra));
        }

        $q = sanitize_text_field((string) wp_unslash($_GET['q'] ?? ''));
        if ($q !== '') {
            $query->set('s', $q);
        }
    }

    public function filterSearchForm(string $form): string
    {
        unset($form);

        return $this->searchFormHtml('widget');
    }

    public function paginationTemplate(string $template): string
    {
        unset($template);

        return '<nav class="esp-pagination navigation %1$s" aria-label="%4$s"><div class="nav-links">%3$s</div></nav>';
    }

    public function preloader(): void
    {
        if (!Options::bool('ux.preloader', false)) {
            return;
        }

        $text = Options::string('ux.preloader_text', __('در حال بارگذاری', 'erfansanat-pro'));
        if ($text === '') {
            $text = __('در حال بارگذاری', 'erfansanat-pro');
        }
        echo '<div class="esp-preloader" data-esp-preloader><span class="esp-preloader__mark" aria-hidden="true"></span><span class="screen-reader-text">' . esc_html($text) . '</span></div>';
    }

    public function announcement(): void
    {
        if (!Options::bool('announcement.enable', false)) {
            return;
        }

        $text = Options::string('announcement.text');
        if ($text === '') {
            return;
        }

        $url  = Options::string('announcement.url');
        $btn  = Options::string('announcement.button', __('مشاهده', 'erfansanat-pro'));
        $hash = substr(md5($text . '|' . $url), 0, 12);
        echo '<div class="esp-announce" role="status" data-esp-announce="' . esc_attr($hash) . '">';
        echo '<span>' . esc_html($text) . '</span>';
        if ($url !== '') {
            echo '<a href="' . esc_url($url) . '">' . esc_html($btn !== '' ? $btn : $url) . '</a>';
        }
        if (Options::bool('announcement.dismiss', false)) {
            echo '<button type="button" class="esp-announce__close" data-esp-announce-dismiss aria-label="' . esc_attr__('بستن', 'erfansanat-pro') . '">×</button>';
        }
        echo '</div>';
    }

    public function cookieBar(): void
    {
        if (!Options::bool('legal.cookie_enable', false)) {
            return;
        }

        $text = Options::string('legal.cookie_text', __('این سایت برای بهبود تجربه کاربری از کوکی استفاده می‌کند.', 'erfansanat-pro'));
        $btn  = Options::string('legal.cookie_btn', __('متوجه شدم', 'erfansanat-pro'));
        $link = Options::string('legal.cookie_url');
        echo '<div class="esp-cookie" data-esp-cookie hidden>';
        echo '<p>' . esc_html($text);
        if ($link !== '') {
            echo ' <a href="' . esc_url($link) . '">' . esc_html__('سیاست کوکی', 'erfansanat-pro') . '</a>';
        }
        echo '</p>';
        echo '<button type="button" class="esp-btn esp-btn--primary" data-esp-cookie-ok>' . esc_html($btn) . '</button>';
        echo '</div>';
    }

    public function maintenance(): void
    {
        if (!Options::bool('maintenance.enable', false) || is_admin()) {
            return;
        }
        if (current_user_can('edit_theme_options')) {
            return;
        }

        $title = Options::string('maintenance.title', __('سایت به‌زودی برمی‌گردد', 'erfansanat-pro'));
        $text  = Options::string('maintenance.text');
        $btn   = Options::string('maintenance.button', __('تماس با ما', 'erfansanat-pro'));
        $html  = '<div style="font-family:Vazirmatn,Tahoma,sans-serif;direction:rtl;text-align:center;padding:12vh 1.5rem;background:#f6f8f7;color:#1e293b;min-height:100vh">';
        $html .= '<h1 style="font-size:1.8rem">' . esc_html($title) . '</h1>';
        if ($text !== '') {
            $html .= '<p style="color:#64748b;max-width:36rem;margin:1rem auto">' . esc_html($text) . '</p>';
        }
        $cta = Options::string('header.cta_url');
        if ($cta === '') {
            $cta = home_url('/contact/');
        }
        $html .= '<p><a href="' . esc_url($cta) . '" style="display:inline-block;margin-top:1.5rem;background:#007d2d;color:#fff;padding:.75rem 1.4rem;border-radius:1rem;text-decoration:none;font-weight:800">' . esc_html($btn) . '</a></p>';
        $html .= '</div>';
        wp_die($html, $title, ['response' => 503]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }

    public function preloadHero(): void
    {
        if (!is_front_page()) {
            return;
        }

        $base = untrailingslashit(ERFAN_SANAT_PRO_URI) . '/assets/images/';
        foreach ([
            'light-tunnel.jpg',
            'light-sphere.jpg',
            'string-lights.jpg',
            'light-element.jpg',
            'hero.jpg',
            'sun-light.jpg',
            'light-tree.jpg',
            'factory.jpg',
        ] as $file) {
            echo '<link rel="preload" as="image" href="' . esc_url($base . $file) . '"/>' . "\n";
        }
    }

    public function renderHeader(): void
    {
        echo '<div id="root">';
        $wrapId = is_front_page() ? 'home' : 'site';
        echo '<div id="' . esc_attr($wrapId) . '" class="relative min-h-screen overflow-x-hidden selection:bg-emerald-600 selection:text-white">';
        Storefront::printFragment('blobs');
        echo '<div class="relative z-10">';
        Storefront::printFragment('header');
        Storefront::printFragment('chrome');
    }

    public function renderHeaderLegacy(): void
    {
        $sticky = Options::bool('header.sticky', true);
        $trans  = Options::bool('header.transparent_home', true) && is_front_page();
        $class  = 'esp-header';
        if ($sticky) {
            $class .= ' esp-header--sticky';
        }
        if ($trans) {
            $class .= ' esp-header--transparent';
        }

        if (Options::bool('header.show_topbar', true)) {
            $this->topbar();
        }

        echo '<header class="' . esc_attr($class) . '" data-esp-header>';
        echo '<div class="esp-container esp-header__inner">';

        echo '<button type="button" class="esp-header__menu" data-esp-drawer-open aria-expanded="false" aria-controls="esp-drawer">';
        echo $this->icon('menu');
        echo '<span class="screen-reader-text">' . esc_html__('منو', 'erfansanat-pro') . '</span></button>';

        $this->logo($trans);

        $navClass = 'esp-nav';
        if (Options::bool('header.mega_menu', true)) {
            $navClass .= ' esp-nav--mega';
        }
        echo '<nav class="' . esc_attr($navClass) . '" aria-label="' . esc_attr__('منوی اصلی', 'erfansanat-pro') . '">';
        wp_nav_menu([
            'theme_location' => 'main-mega-menu',
            'container'      => false,
            'menu_class'     => 'esp-nav__list',
            'fallback_cb'    => '__return_empty_string',
            'depth'          => 3,
        ]);
        echo '</nav>';

        echo '<div class="esp-header__tools">';

        if (Options::bool('header.show_search', true)) {
            echo '<button type="button" class="esp-iconbtn" data-esp-search-open aria-expanded="false">';
            echo $this->icon('search');
            echo '<span class="screen-reader-text">' . esc_html__('جستجو', 'erfansanat-pro') . '</span></button>';
        }

        if (Options::bool('header.show_account', false) && function_exists('wc_get_page_permalink')) {
            echo '<a class="esp-iconbtn" href="' . esc_url((string) wc_get_page_permalink('myaccount')) . '">';
            echo $this->icon('user');
            echo '<span class="screen-reader-text">' . esc_html__('حساب کاربری', 'erfansanat-pro') . '</span></a>';
        }

        $this->cartButton();

        if (Options::bool('header.show_phone', true)) {
            $phone = $this->primaryPhone();
            if ($phone !== '') {
                echo '<a class="esp-header__phone" href="' . esc_url('tel:' . $this->tel($phone)) . '">' . $this->icon('phone') . '<span>' . esc_html($phone) . '</span></a>';
            }
        }

        if (Options::bool('header.language_switcher', true) && Options::bool('hreflang.show_switcher', true)) {
            $this->languageSwitcher();
        }

        $ctaText = Options::string('header.cta_text', __('درخواست مشاوره', 'erfansanat-pro'));
        $ctaUrl  = Options::string('header.cta_url');
        if ($ctaText !== '') {
            $ctaTarget = Options::bool('header.cta_newtab', false) ? ' target="_blank" rel="noopener"' : '';
            echo '<a class="esp-btn esp-btn--primary esp-header__cta" href="' . esc_url($ctaUrl !== '' ? $ctaUrl : home_url('/contact')) . '"' . $ctaTarget . '>' . esc_html($ctaText) . '</a>';
        }

        echo '</div></div>';
        echo '</header>';

        $this->searchOverlay();
        $this->drawer();
    }

    public function renderFooter(): void
    {
        Storefront::printFragment('footer');
        echo '</div></div></div>';
    }

    public function renderFooterLegacy(): void
    {
        echo '<footer class="esp-footer">';
        echo '<div class="esp-container esp-footer__grid">';

        echo '<div class="esp-footer__col">';
        $this->logo(true);
        $title = Options::string('footer.col1_title');
        $text  = Options::string('footer.col1_text');
        if ($text === '') {
            $text = Options::string('brand.about_short');
        }
        if ($title !== '') {
            echo '<h3>' . esc_html($title) . '</h3>';
        }
        if ($text !== '') {
            echo '<p>' . esc_html($text) . '</p>';
        }
        if (Options::bool('footer.show_social', true)) {
            $this->social();
        }
        if (is_active_sidebar('footer-1')) {
            dynamic_sidebar('footer-1');
        }
        echo '</div>';

        echo '<div class="esp-footer__col">';
        $t2 = Options::string('footer.col2_title', __('دسترسی سریع', 'erfansanat-pro'));
        if ($t2 !== '') {
            echo '<h3>' . esc_html($t2) . '</h3>';
        }
        if (is_active_sidebar('footer-2')) {
            dynamic_sidebar('footer-2');
        }
        echo '</div>';

        echo '<div class="esp-footer__col">';
        $t3 = Options::string('footer.col3_title', __('محصولات', 'erfansanat-pro'));
        if ($t3 !== '') {
            echo '<h3>' . esc_html($t3) . '</h3>';
        }
        if (is_active_sidebar('footer-3')) {
            dynamic_sidebar('footer-3');
        }
        echo '</div>';

        echo '<div class="esp-footer__col">';
        if (Options::bool('footer.show_newsletter', true)) {
            $this->newsletter();
        }
        $this->trustBadges();
        echo '</div>';

        echo '</div>';

        echo '<div class="esp-footer__bottom">';
        echo '<div class="esp-container esp-footer__bottom-inner">';
        $copy = Options::string('footer.copyright');
        $copy = str_replace('{year}', (string) wp_date('Y'), $copy);
        echo '<p>' . esc_html($copy) . '</p>';
        echo '<nav class="esp-legal-links">';
        foreach ([
            'legal.privacy_url' => __('حریم خصوصی', 'erfansanat-pro'),
            'legal.terms_url'   => __('شرایط استفاده', 'erfansanat-pro'),
            'legal.refund_url'  => __('بازگشت کالا', 'erfansanat-pro'),
        ] as $key => $label) {
            $href = Options::string($key);
            if ($href === '') {
                continue;
            }
            echo '<a href="' . esc_url($href) . '">' . esc_html($label) . '</a>';
        }
        echo '</nav>';
        echo '</div></div>';
        echo '</footer>';
    }

    public function chrome(): void
    {
        $nl = isset($_GET['nl']) ? sanitize_text_field((string) wp_unslash($_GET['nl'])) : '';
        if ($nl === '1') {
            $msg = Options::string('footer.newsletter_success', __('ایمیل شما در خبرنامه ثبت شد.', 'erfansanat-pro'));
            echo '<div class="esp-front-toast" data-esp-front-toast>' . esc_html($msg !== '' ? $msg : __('ایمیل شما در خبرنامه ثبت شد.', 'erfansanat-pro')) . '</div>';
        }

        if (Options::bool('ux.bottom_nav', false)) {
            $this->bottomNav();
        }

        if (Options::bool('ux.whatsapp_float', false)) {
            $href = $this->whatsappHref();
            if ($href !== '') {
                $label = Options::string('ux.whatsapp_label', __('واتساپ', 'erfansanat-pro'));
                $side  = Options::string('ux.whatsapp_position', 'left') === 'right' ? 'esp-wa-float--right' : 'esp-wa-float--left';
                echo '<a class="esp-wa-float ' . esc_attr($side) . '" href="' . esc_url($href) . '" target="_blank" rel="noopener" aria-label="' . esc_attr($label !== '' ? $label : __('واتساپ', 'erfansanat-pro')) . '">';
                echo $this->icon('whatsapp');
                echo '</a>';
            }
        }
    }

    public static function breadcrumbs(string $current = ''): void
    {
        if (!Options::bool('seo.breadcrumbs', true)) {
            return;
        }

        echo '<nav class="esp-breadcrumb" aria-label="' . esc_attr__('مسیر صفحه', 'erfansanat-pro') . '">';
        echo '<a href="' . esc_url(home_url('/')) . '">' . esc_html__('خانه', 'erfansanat-pro') . '</a>';
        if ($current !== '') {
            echo '<span class="esp-breadcrumb__sep">/</span><span>' . esc_html($current) . '</span>';
        }
        echo '</nav>';
    }

    /**
     * Share buttons for products and projects.
     */
    public static function share(string $url, string $title): void
    {
        $url   = $url !== '' ? $url : home_url('/');
        $title = $title !== '' ? $title : get_bloginfo('name');
        $enc   = rawurlencode($url);
        $txt   = rawurlencode($title);

        echo '<div class="esp-share">';
        echo '<span>' . esc_html__('اشتراک‌گذاری', 'erfansanat-pro') . '</span>';
        echo '<button type="button" class="esp-iconbtn" data-esp-web-share data-url="' . esc_attr($url) . '" data-title="' . esc_attr($title) . '">' . self::instance()->icon('share') . '<span class="screen-reader-text">' . esc_html__('اشتراک', 'erfansanat-pro') . '</span></button>';
        echo '<a href="' . esc_url('https://t.me/share/url?url=' . $enc . '&text=' . $txt) . '" target="_blank" rel="noopener">' . self::instance()->icon('telegram') . '</a>';
        echo '<a href="' . esc_url('https://wa.me/?text=' . $txt . '%20' . $enc) . '" target="_blank" rel="noopener">' . self::instance()->icon('whatsapp') . '</a>';
        echo '<a href="' . esc_url('https://www.linkedin.com/sharing/share-offsite/?url=' . $enc) . '" target="_blank" rel="noopener">' . self::instance()->icon('linkedin') . '</a>';
        echo '<button type="button" data-esp-copy="' . esc_attr($url) . '" class="esp-iconbtn">' . self::instance()->icon('copy') . '<span class="screen-reader-text">' . esc_html__('کپی لینک', 'erfansanat-pro') . '</span></button>';
        echo '</div>';
    }

    public function searchFormHtml(string $context = 'header'): string
    {
        $ph   = Options::string('search.placeholder', __('جستجوی محصول، پروژه یا مقاله…', 'erfansanat-pro'));
        $ajax = Options::bool('search.ajax', true) ? 'ajax' : 'full';
        $q    = get_search_query();

        ob_start();
        echo '<form class="esp-search" role="search" method="get" action="' . esc_url(home_url('/')) . '" data-esp-search="' . esc_attr($ajax) . '" data-context="' . esc_attr($context) . '">';
        echo '<label class="screen-reader-text" for="esp-s-' . esc_attr($context) . '">' . esc_html__('جستجو', 'erfansanat-pro') . '</label>';
        echo '<input id="esp-s-' . esc_attr($context) . '" type="search" name="s" value="' . esc_attr($q) . '" placeholder="' . esc_attr($ph) . '" autocomplete="off" />';
        echo '<button type="submit">' . $this->icon('search') . '<span class="screen-reader-text">' . esc_html__('جستجو', 'erfansanat-pro') . '</span></button>';
        if ($ajax === 'ajax') {
            echo '<div class="esp-search__results" hidden></div>';
        }
        echo '</form>';

        return (string) ob_get_clean();
    }

    public function handleNewsletter(): void
    {
        $nonce = isset($_POST['esp_nl_nonce']) ? sanitize_text_field((string) wp_unslash($_POST['esp_nl_nonce'])) : '';
        if (!wp_verify_nonce($nonce, 'esp_newsletter')) {
            wp_safe_redirect(home_url('/'));
            exit;
        }

        $honeypot = sanitize_text_field((string) wp_unslash($_POST['website'] ?? ''));
        if ($honeypot !== '') {
            wp_safe_redirect(home_url('/'));
            exit;
        }

        $email = sanitize_email((string) wp_unslash($_POST['email'] ?? ''));
        if ($email === '' || !is_email($email)) {
            wp_safe_redirect(wp_get_referer() ?: home_url('/'));
            exit;
        }

        $to = Options::string('contact.form_to');
        if ($to === '' || !is_email($to)) {
            $to = Options::string('contact.email');
        }
        if ($to === '' || !is_email($to)) {
            $to = (string) get_option('admin_email');
        }

        wp_mail(
            $to,
            __('عضویت خبرنامه', 'erfansanat-pro'),
            sprintf(
                /* translators: %s subscriber email */
                __('ایمیل جدید برای خبرنامه: %s', 'erfansanat-pro'),
                $email
            )
        );

        wp_safe_redirect(add_query_arg('nl', '1', wp_get_referer() ?: home_url('/')));
        exit;
    }

    public function cartButton(): void
    {
        if (!Options::bool('header.show_cart', true) || Options::bool('shop.catalog_mode', false) || !function_exists('wc_get_cart_url')) {
            return;
        }

        $count = (function_exists('WC') && WC()->cart) ? (int) WC()->cart->get_cart_contents_count() : 0;
        echo '<a class="esp-iconbtn esp-cartbtn" href="' . esc_url((string) wc_get_cart_url()) . '">';
        echo $this->icon('cart');
        echo '<span class="esp-cartbtn__n"' . ($count > 0 ? '' : ' hidden') . '>' . esc_html((string) $count) . '</span>';
        echo '<span class="screen-reader-text">' . esc_html__('سبد خرید', 'erfansanat-pro') . '</span></a>';
    }

    public function cartButtonHtml(): string
    {
        ob_start();
        $this->cartButton();

        return (string) ob_get_clean();
    }

    /**
     * @param array<string, string> $fragments
     * @return array<string, string>
     */
    public function cartFragment(array $fragments): array
    {
        $html = $this->cartButtonHtml();
        if ($html !== '') {
            $fragments['a.esp-cartbtn'] = $html;
        }

        $count = (function_exists('WC') && WC()->cart) ? (int) WC()->cart->get_cart_contents_count() : 0;
        $fa    = Storefront::fa((string) $count);
        $hide  = $count > 0 ? '' : ' hidden';
        $fragments['[data-header-cart-badge]'] = '<span data-header-cart-badge="true" class="absolute -top-1.5 -right-1.5 grid h-4.5 min-w-4.5 place-items-center rounded-full bg-emerald-700 px-1 text-[10px] font-black text-white shadow-xs ring-2 ring-white tabular-nums xl:static xl:h-5 xl:min-w-5 xl:text-[10.5px] xl:shadow-none xl:ring-0"' . $hide . '>' . esc_html($fa) . '</span>';
        $fragments['[data-cart-modal-count]'] = '<span data-cart-modal-count="true" class="rounded-lg bg-emerald-100 px-2 py-0.5 text-[11px] font-black text-emerald-900 tabular-nums">' . esc_html($fa) . ' کالا</span>';

        return $fragments;
    }

    public function brandName(): string
    {
        $name = Options::string('brand.site_name_fa');

        return $name !== '' ? $name : get_bloginfo('name');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function galleryIds(int $postId, array $keys): array
    {
        $out = [];
        $featured = (int) get_post_thumbnail_id($postId);
        if ($featured > 0) {
            $out[] = $featured;
        }
        foreach ($keys as $key) {
            $id = absint(Meta::get($postId, $key, 'post', 0));
            if ($id > 0) {
                $out[] = $id;
            }
        }

        return array_values(array_unique($out));
    }

    private function topbar(): void
    {
        $text  = Options::string('header.topbar_text');
        $hours = Options::bool('header.show_hours', true) ? Options::string('contact.work_hours') : '';
        $phone = $this->primaryPhone();
        $email = Options::bool('header.show_email', false) ? Options::string('contact.email') : '';
        $link  = Options::string('header.topbar_link');
        $ltxt  = Options::string('header.topbar_link_text');

        if ($text === '' && $hours === '' && $phone === '' && $email === '' && $link === '') {
            return;
        }

        echo '<div class="esp-topbar"><div class="esp-container esp-topbar__inner">';
        if ($text !== '') {
            echo '<span>' . esc_html($text) . '</span>';
        }
        if ($link !== '' && $ltxt !== '') {
            echo ' <a href="' . esc_url($link) . '">' . esc_html($ltxt) . '</a>';
        }
        echo '<div class="esp-topbar__meta">';
        if ($hours !== '') {
            echo '<span>' . esc_html($hours) . '</span>';
        }
        if ($email !== '') {
            echo '<a href="' . esc_url('mailto:' . $email) . '">' . esc_html($email) . '</a>';
        }
        if ($phone !== '') {
            echo '<a href="' . esc_url('tel:' . $this->tel($phone)) . '">' . esc_html($phone) . '</a>';
        }
        echo '</div></div></div>';
    }

    private function logo(bool $light): void
    {
        $id = $light ? Options::int('brand.logo_light', 0) : Options::int('brand.logo', 0);
        if ($id <= 0) {
            $id = Options::int('brand.logo', 0);
        }
        $name = $this->brandName();

        echo '<a class="esp-logo" href="' . esc_url(home_url('/')) . '">';
        if ($id > 0) {
            echo wp_get_attachment_image($id, 'full', false, [
                'class'    => 'esp-logo__img',
                'alt'      => $name,
                'loading'  => 'eager',
                'decoding' => 'async',
            ]);
        } else {
            echo '<span class="esp-logo__text">' . esc_html($name) . '</span>';
        }
        echo '</a>';
    }

    private function languageSwitcher(): void
    {
        $map = array_filter(HreflangManager::switcherLinks());
        if (count($map) < 2) {
            return;
        }

        $labels = [
            'fa' => 'FA',
            'en' => 'EN',
            'ar' => 'AR',
        ];

        echo '<nav class="esp-lang" aria-label="' . esc_attr__('تغییر زبان', 'erfansanat-pro') . '">';
        foreach ($labels as $code => $label) {
            $href = $map[$code] ?? '';
            if ($href === '') {
                continue;
            }
            echo '<a href="' . esc_url($href) . '" hreflang="' . esc_attr($code) . '">' . esc_html($label) . '</a>';
        }
        echo '</nav>';
    }

    private function searchOverlay(): void
    {
        if (!Options::bool('header.show_search', true)) {
            return;
        }

        echo '<div class="esp-search-overlay" data-esp-search-overlay hidden>';
        echo '<div class="esp-search-overlay__card">';
        echo '<button type="button" class="esp-iconbtn" data-esp-search-close>' . $this->icon('close') . '<span class="screen-reader-text">' . esc_html__('بستن', 'erfansanat-pro') . '</span></button>';
        echo $this->searchFormHtml('overlay');
        echo '</div></div>';
    }

    private function drawer(): void
    {
        echo '<div class="esp-drawer" id="esp-drawer" data-esp-drawer hidden>';
        echo '<div class="esp-drawer__panel">';
        echo '<div class="esp-drawer__head">';
        $this->logo(false);
        echo '<button type="button" class="esp-iconbtn" data-esp-drawer-close>' . $this->icon('close') . '</button>';
        echo '</div>';
        echo '<nav class="esp-drawer__nav">';
        $loc = has_nav_menu('فهرست موبایل') ? 'فهرست موبایل' : 'main-mega-menu';
        wp_nav_menu([
            'theme_location' => $loc,
            'container'      => false,
            'menu_class'     => 'esp-drawer__list',
            'fallback_cb'    => '__return_empty_string',
            'depth'          => 2,
        ]);
        echo '</nav></div></div>';
    }

    private function social(): void
    {
        $map = [
            'whatsapp'  => 'whatsapp',
            'telegram'  => 'telegram',
            'instagram' => 'instagram',
            'linkedin'  => 'linkedin',
            'aparat'    => 'aparat',
            'youtube'   => 'youtube',
            'x'         => 'x',
            'eitaa'     => 'telegram',
            'bale'      => 'telegram',
            'rubika'    => 'telegram',
        ];

        echo '<ul class="esp-social">';
        foreach ($map as $key => $icon) {
            $url = Options::string('contact.' . $key);
            if ($url === '') {
                continue;
            }
            echo '<li><a href="' . esc_url($url) . '" target="_blank" rel="noopener">' . $this->icon($icon) . '<span class="screen-reader-text">' . esc_html($key) . '</span></a></li>';
        }
        echo '</ul>';
    }

    private function newsletter(): void
    {
        $title = Options::string('footer.newsletter_title', __('عضویت در خبرنامه', 'erfansanat-pro'));
        $ph    = Options::string('footer.newsletter_placeholder', __('ایمیل شما', 'erfansanat-pro'));

        echo '<h3>' . esc_html($title) . '</h3>';
        echo '<form class="esp-nl" method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        echo '<input type="hidden" name="action" value="esp_newsletter" />';
        wp_nonce_field('esp_newsletter', 'esp_nl_nonce');
        echo '<input type="text" name="website" class="esp-hp" tabindex="-1" autocomplete="off" />';
        echo '<input type="email" name="email" required placeholder="' . esc_attr($ph) . '" />';
        echo '<button type="submit" class="esp-btn esp-btn--primary">' . esc_html__('ارسال', 'erfansanat-pro') . '</button>';
        echo '</form>';
    }

    private function trustBadges(): void
    {
        $enamad    = Options::int('footer.enamad', 0);
        $samandehi = Options::int('footer.samandehi', 0);
        if ($enamad <= 0 && $samandehi <= 0) {
            return;
        }
        echo '<div class="esp-trust">';
        if ($enamad > 0) {
            echo wp_get_attachment_image($enamad, 'medium', false, ['alt' => __('اینماد', 'erfansanat-pro')]);
        }
        if ($samandehi > 0) {
            echo wp_get_attachment_image($samandehi, 'medium', false, ['alt' => __('ساماندهی', 'erfansanat-pro')]);
        }
        echo '</div>';
    }

    private function bottomNav(): void
    {
        $shop = function_exists('wc_get_page_permalink') ? (string) wc_get_page_permalink('shop') : home_url('/');
        $cart = function_exists('wc_get_cart_url') ? (string) wc_get_cart_url() : home_url('/');
        $cta  = Options::string('header.cta_url');
        if ($cta === '') {
            $cta = home_url('/contact');
        }

        echo '<nav class="esp-bottom-nav" aria-label="' . esc_attr__('منوی موبایل', 'erfansanat-pro') . '">';
        echo '<a href="' . esc_url(home_url('/')) . '">' . $this->icon('home') . '<span>' . esc_html__('خانه', 'erfansanat-pro') . '</span></a>';
        echo '<a href="' . esc_url($shop) . '">' . $this->icon('shop') . '<span>' . esc_html__('فروشگاه', 'erfansanat-pro') . '</span></a>';
        if (Options::bool('header.show_search', true)) {
            echo '<button type="button" data-esp-search-open>' . $this->icon('search') . '<span>' . esc_html__('جستجو', 'erfansanat-pro') . '</span></button>';
        }
        if (Commerce::usesCart()) {
            echo '<a href="' . esc_url($cart) . '">' . $this->icon('cart') . '<span>' . esc_html__('سبد', 'erfansanat-pro') . '</span></a>';
        }
        echo '<a href="' . esc_url($cta) . '">' . $this->icon('phone') . '<span>' . esc_html__('تماس', 'erfansanat-pro') . '</span></a>';
        echo '</nav>';
    }

    private function primaryPhone(): string
    {
        $phone = Options::string('contact.phone');
        if ($phone === '') {
            $phone = Options::string('contact.mobile');
        }

        return $phone;
    }

    private function tel(string $phone): string
    {
        return preg_replace('/[^0-9+]/', '', $phone) ?: $phone;
    }

    private function whatsappHref(): string
    {
        $url = Options::string('contact.whatsapp');
        $msg = Options::string('contact.whatsapp_message');

        if ($url === '') {
            $mobile = Options::string('contact.mobile');
            $digits = preg_replace('/\D+/', '', $mobile) ?: '';
            if ($digits === '') {
                return '';
            }
            if (str_starts_with($digits, '09')) {
                $digits = '98' . substr($digits, 1);
            }
            $url = 'https://wa.me/' . $digits;
        }

        if ($msg !== '') {
            $sep = str_contains($url, '?') ? '&' : '?';
            $url .= $sep . 'text=' . rawurlencode($msg);
        }

        return $url;
    }

    private function icon(string $name): string
    {
        $svg = match ($name) {
            'search'    => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/>',
            'cart'      => '<path d="M6 6h15l-1.5 9h-12z"/><path d="M6 6 5 3H2"/><circle cx="9" cy="20" r="1"/><circle cx="18" cy="20" r="1"/>',
            'user'      => '<circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 4-6 8-6s6.5 2 8 6"/>',
            'phone'     => '<path d="M6.5 3.5 9 6l-1.5 1.5a12 12 0 0 0 8 8L17 14l2.5 2.5-1 2c-6 2-13-5-11-11z"/>',
            'menu'      => '<path d="M4 7h16M4 12h16M4 17h16"/>',
            'close'     => '<path d="M6 6l12 12M18 6 6 18"/>',
            'arrow-up'  => '<path d="M12 19V5M5 12l7-7 7 7"/>',
            'home'      => '<path d="M4 11 12 4l8 7v9H4z"/><path d="M10 20v-6h4v6"/>',
            'shop'      => '<path d="M4 7h16l-1 13H5z"/><path d="M8 7V5a4 4 0 0 1 8 0v2"/>',
            'whatsapp'  => '<path d="M5 19l1.5-4A8 8 0 1 1 12 20a8 8 0 0 1-3-.6z"/><path d="M9 11c.3 2 2 3.5 4 4"/>',
            'telegram'  => '<path d="M21 5 3 12l6 2 2 6 3-4 5 3z"/>',
            'instagram' => '<rect x="4" y="4" width="16" height="16" rx="5"/><circle cx="12" cy="12" r="3.5"/><circle cx="17.5" cy="6.5" r=".8" fill="currentColor"/>',
            'linkedin'  => '<rect x="4" y="4" width="16" height="16" rx="2"/><path d="M8 11v6M8 8h.01M12 17v-4a2 2 0 0 1 4 0v4"/>',
            'youtube'   => '<rect x="3" y="6" width="18" height="12" rx="3"/><path d="m10 9 6 3-6 3z" fill="currentColor" stroke="none"/>',
            'aparat'    => '<circle cx="12" cy="12" r="8"/><circle cx="12" cy="12" r="3"/>',
            'x'         => '<path d="M5 5l14 14M19 5 5 19"/>',
            'copy'      => '<rect x="8" y="8" width="12" height="12" rx="2"/><path d="M4 16V6a2 2 0 0 1 2-2h10"/>',
            'share'     => '<circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="M8.6 13.5 15.4 17.5M15.4 6.5 8.6 10.5"/>',
            default     => '',
        };

        return '<svg class="esp-ico" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $svg . '</svg>';
    }
}
