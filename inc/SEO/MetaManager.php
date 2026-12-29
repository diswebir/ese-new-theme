<?php
/**
 * SEO & Meta Manager Module.
 * Generates dynamic meta descriptions, canonical URLs, OpenGraph, Twitter Cards,
 * rel=prev/next, document titles, XML sitemap hygiene
 * and wp_robots directives when no external SEO plugin is active.
 *
 * @package ErfanSanat\Theme\SEO
 */

namespace ErfanSanat\Theme\SEO;

defined('ABSPATH') || exit;

class MetaManager {

    /**
     * Query parameters that make a listing a filtered/duplicate view: noindex,follow on the
     * page. filter_* is a prefix rule.
     *
     * SEO-02 / SEO-R5: these URLs are NOT disallowed in robots.txt. A Disallow stops
     * crawlers from ever fetching the page and seeing its noindex (robots/noindex
     * conflict), so linked parameter URLs could stay indexed as URL-only results.
     * noindex,follow is the single mechanism; the same holds for cart/checkout/account.
     */
    public const FILTER_QUERY_KEYS = [
        'orderby', 'min_price', 'max_price', 's', 'purchasable', 'city', 'project_type', 'cat',
        'product_cat', 'rating_filter', 'add-to-cart',
        // SEO-30: the shop filter form writes these parameters.
        'ip', 'voltage', 'purchase_mode', 'es_sort', 'es_q',
    ];


    /**
     * Initialize MetaManager hooks.
     */
    public static function init(): void {
        $instance = new self();
        $instance->registerHooks();
    }

    /**
     * Register hooks.
     */
    public function registerHooks(): void {
        add_action('admin_notices', [self::class, 'renderExternalSeoNotice']);
        add_action('wp_head', [$this, 'outputMetaAndOpenGraph'], 2);
        add_action('wp_head', [$this, 'outputRelPrevNext'], 3);
        add_filter('wp_robots', [$this, 'filterRobots'], 10, 1);
        add_filter('get_canonical_url', [$this, 'filterCanonicalUrl'], 20, 2);
        add_filter('document_title_parts', [$this, 'filterDocumentTitleParts'], 20, 1);
        add_filter('document_title_separator', [$this, 'filterDocumentTitleSeparator'], 20, 1);
        add_filter('wp_sitemaps_add_provider', [$this, 'filterSitemapsProvider'], 20, 2);
        add_filter('wp_sitemaps_taxonomies', [$this, 'filterSitemapsTaxonomies'], 20, 1);
        add_filter('wp_sitemaps_taxonomies_query_args', [$this, 'filterSitemapTermArgs'], 20, 2);
        add_filter('wp_sitemaps_posts_query_args', [$this, 'filterSitemapsPostsArgs'], 20, 2);
        add_filter('rest_endpoints', [$this, 'filterRestUserEndpoints'], 20, 1);
    }

    /**
     * SEO-04: hide the public user listing for anonymous requests.
     *
     * The author archives and the users sitemap are already noindex, so leaving
     * /wp-json/wp/v2/users open only exposes usernames to enumeration.
     *
     * @param array<string, mixed> $endpoints
     * @return array<string, mixed>
     */
    public function filterRestUserEndpoints(array $endpoints): array {
        if (function_exists('is_user_logged_in') && is_user_logged_in()) {
            return $endpoints;
        }

        foreach (['/wp/v2/users', '/wp/v2/users/(?P<id>[\d]+)'] as $route) {
            if (isset($endpoints[$route])) {
                unset($endpoints[$route]);
            }
        }

        return $endpoints;
    }

    /**
     * Detect if an external SEO plugin is active.
     */
    public static function isExternalSeoActive(): bool {
        return defined('SEOPRESS_VERSION')
            || defined('SEOPRESS_PRO_VERSION')
            || defined('WPSEO_VERSION')
            || defined('RANK_MATH_VERSION')
            || defined('AIOSEO_VERSION')
            || defined('THE_SEO_FRAMEWORK_VERSION')
            || function_exists('seopress_get_service');
    }

    /**
     * Warn admins that an active SEO plugin has switched the theme's own SEO layer off
     * (meta, Open Graph, schema, robots, sitemap tweaks), so it is never a silent loss.
     * Hand-written Rank Math / Yoast titles and descriptions are read without the plugin.
     */
    public static function renderExternalSeoNotice(): void {
        if (!self::isExternalSeoActive() || !current_user_can('manage_options')) {
            return;
        }
        $hybridSchema = defined('RANK_MATH_VERSION')
                && class_exists(SchemaManager::class)
            && SchemaManager::isThemeSchemaEnabled();
        if ($hybridSchema) {
echo '<div class="notice notice-info"><p>'
        . esc_html__('حالت ترکیبی (Rank Math + اسکیمای قالب) فعال است: مدیریت عنوان، توضیحات متا، canonical، robots، Open Graph و نقشه سایت بر عهده Rank Math است و اسکیمای JSON-LD قالب به‌صورت خودکار فعال می‌ماند (خروجی rank_math/json_ld مهار می‌شود). لطفاً برای جلوگیری از تداخل، ماژول‌های Schema، Local SEO، Breadcrumbs و llms.txt را در تنظیمات Rank Math خاموش نگه دارید.', 'erfansanat')
    . '</p></div>';
return;
        }
        
        echo '<div class="notice notice-warning"><p>'
            . esc_html__('یک افزونه سئو فعال است؛ سئوی داخلی قالب (متا، Open Graph، اسکیما، robots و نقشه سایت) خاموش شده و همه این‌ها به عهده آن افزونه است. قالب عنوان و توضیحات نوشته‌شده در Rank Math یا Yoast را بدون فعال بودن افزونه هم می‌خواند؛ اگر افزونه را فقط برای این فیلدها فعال کرده‌اید، غیرفعالش کنید.', 'erfansanat')
            . '</p></div>';
    }

    /**
     * Valid hreflang target or ''. Only absolute http(s) URLs qualify; /en/ and /ar/ targets
     * qualify only while those language pages are live (a translation plugin, or the
     * erfansanat_has_live_translations filter), since the old language sections were removed.
     */
    public static function filterHreflangTarget(string $url): string {
        $url = trim($url);
        if ($url === '' || !preg_match('#^https?://#i', $url)) {
            return '';
        }
        $path = (string) parse_url($url, PHP_URL_PATH);
        if (preg_match('#^/(en|ar)(/|$)#i', $path)
            && !apply_filters('erfansanat_has_live_translations', self::isMultilingualActive())) {
            return '';
        }
        return $url;
    }

    /**
     * Check if theme SEO meta is allowed to run.
     */
    public function isMetaEnabled(): bool {
        return (bool) apply_filters('erfansanat_enable_meta', !self::isExternalSeoActive());
    }

    /**
     * Determine whether the current request should be marked noindex, follow (request-memoized by query signature).
     */
    public static function isNoindexRequest(): bool {
        static $memo = [];
        $isTargetTax = function_exists('is_tax') && is_tax(['city', 'project_type', 'product_cat', 'product_brand']);
        $termSig     = '';
        if ($isTargetTax && function_exists('get_queried_object')) {
            $qObj = get_queried_object();
            if ($qObj instanceof \WP_Term) {
                $termSig = (int) $qObj->term_id . ':' . (int) $qObj->count . ':' . md5((string) $qObj->description);
            }
        }
        $sig = (string) ($_SERVER['REQUEST_URI'] ?? '') // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- only hashed into a cache signature
            . '|' . md5(serialize($_GET)) // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only query parameters used to choose robots/canonical, no state change
            . '|' . (function_exists('get_queried_object_id') ? (int) get_queried_object_id() : 0)
            . '|' . (int) (function_exists('is_404') && is_404())
            . '|' . (int) (function_exists('is_search') && is_search())
            . '|' . (int) $isTargetTax
            . '|' . $termSig;
        if (isset($memo[$sig])) {
            return $memo[$sig];
        }

        return $memo[$sig] = self::evaluateNoindexRequest();
    }

    /**
     * Evaluate noindex criteria for the active request.
     */
    private static function evaluateNoindexRequest(): bool {
        if (function_exists('is_404') && is_404()) {
            return true;
        }
        if (function_exists('is_search') && is_search()) {
            return true;
        }
        if ((function_exists('is_cart') && is_cart())
            || (function_exists('is_checkout') && is_checkout())
            || (function_exists('is_account_page') && is_account_page())) {
            return true;
        }
        // SEO-R6: noindex chosen per object (metabox, or legacy Rank Math / Yoast).
        if (SeoOverrides::currentNoindex()) {
            return true;
        }
        if ((function_exists('is_attachment') && is_attachment())
            || (function_exists('is_author') && is_author())
            || (function_exists('is_date') && is_date())
            || (function_exists('is_tag') && is_tag())
            || (function_exists('is_tax') && is_tax('product_tag'))) {
            return true;
        }

        if (is_tax(['city', 'project_type', 'product_cat', 'product_brand'])) {
            $term = get_queried_object();
            if ($term instanceof \WP_Term && !self::hasIndexableTermContent($term)) {
                return true;
            }
        }

        // #77: Mark untranslated /en/ and /ar/ prefix URLs as noindex until real multilingual routing exists
        $requestPath = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- path only compared, never output or stored
        if (preg_match('#^/(en|ar)(/|$)#i', $requestPath)) {
            return true;
        }

        // Combined or parameterized filter queries (Faceted Navigation strategy)
        foreach (self::FILTER_QUERY_KEYS as $key) {
            if (isset($_GET[$key]) && $_GET[$key] !== '') { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only query parameters used to choose robots/canonical, no state change
                return true;
            }
        }

        if (!empty($_GET)) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only query parameters used to choose robots/canonical, no state change
            foreach (array_keys($_GET) as $queryKey) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only query parameters used to choose robots/canonical, no state change
                if (str_starts_with((string) $queryKey, 'filter_')) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Truncate description cleanly on a word boundary.
     */
    public static function truncateDescription(string $desc, int $limit = 160): string {
        $clean = trim((string) preg_replace('/\s+/', ' ', wp_strip_all_tags(strip_shortcodes($desc))));
        if ($clean === '' || mb_strlen($clean, 'UTF-8') <= $limit) {
            return $clean;
        }

        $slice = mb_substr($clean, 0, $limit + 1, 'UTF-8');
        $lastSpace = mb_strrpos($slice, ' ', 0, 'UTF-8');
        if ($lastSpace !== false && $lastSpace > (int) ($limit * 0.6)) {
            return rtrim(mb_substr($slice, 0, $lastSpace, 'UTF-8'), " \t\n\r\0\x0B،؛.");
        }

        return mb_substr($clean, 0, $limit, 'UTF-8');
    }

    /**
     * Output Meta description, Canonical, OpenGraph, and Twitter tags in wp_head.
     */
    public function outputMetaAndOpenGraph(): void {
        if (!$this->isMetaEnabled()) {
            return;
        }

        if (is_404()) {
            return;
        }

        // 1. Meta Description
        $description = $this->getMetaDescription();
        if ($description !== '') {
            echo '<meta name="description" content="' . esc_attr($description) . "\" />\n";
        }

        // 2. Canonical Tag for non-singular indexable pages (WP core handles singular via rel_canonical)
        if (!is_singular() && !is_search() && !self::isNoindexRequest()) {
            $canonicalUrl = $this->getCanonicalUrl();
            if ($canonicalUrl) {
                echo '<link rel="canonical" href="' . esc_url($canonicalUrl) . "\" />\n";
            }
        }

        // 3. OpenGraph & Twitter Cards
        $ogEnabled = function_exists('es_is_on') ? es_is_on('meta_og_enable', true) : true;
        if ($ogEnabled && !is_search() && !self::isNoindexRequest()) {
            $this->outputOpenGraphAndTwitterTags($description);
        }
    }

    /**
     * Output rel="prev" and rel="next" link tags on paginated archives.
     */
    public function outputRelPrevNext(): void {
        if (!$this->isMetaEnabled() || is_singular() || is_404() || is_search() || self::isNoindexRequest()) {
            return;
        }

        global $wp_query;
        $maxPages = isset($wp_query->max_num_pages) ? (int) $wp_query->max_num_pages : 1;
        if ($maxPages <= 1) {
            return;
        }

        $paged = max(1, (int) get_query_var('paged'), (int) get_query_var('page'));
        if ($paged > 1 && function_exists('get_pagenum_link')) {
            echo '<link rel="prev" href="' . esc_url(get_pagenum_link($paged - 1)) . "\" />\n";
        }
        if ($paged < $maxPages && function_exists('get_pagenum_link')) {
            echo '<link rel="next" href="' . esc_url(get_pagenum_link($paged + 1)) . "\" />\n";
        }
    }

    /**
     * Generate dynamic meta description (up to 160 chars).
     */
    public function getMetaDescription(): string {
        // Hand-written description (theme field or legacy Rank Math/Yoast meta) wins.
        $custom = SeoOverrides::currentValue('description');
        if ($custom !== '') {
            return self::finishDescription($custom);
        }

        $desc = '';

        if (is_front_page()) {
            if (function_exists('es_opt')) {
                $desc = (string) es_opt('site_tagline', '');
            }
            if (empty($desc)) {
                $desc = get_bloginfo('description');
            }
        } elseif (is_singular()) {
            $postId          = (int) get_the_ID();
            $isTransactional = (function_exists('is_cart') && is_cart())
                || (function_exists('is_checkout') && is_checkout())
                || (function_exists('is_account_page') && is_account_page())
                || (class_exists(\ErfanSanat\Theme\WooCommerce\TransactionalPageGuard::class)
                    && \ErfanSanat\Theme\WooCommerce\TransactionalPageGuard::resolveTransactionalPageType($postId) !== '');

            if (!$isTransactional) {
                $isRecruitmentPage = is_page_template(['page-templates/page-recruitment.php', 'page-templates/recruitment.php']) || is_page('recruitment');
                // Products: the hand-written short description beats the long body text.
                $productShort = '';
                if (function_exists('is_product') && is_product() && function_exists('wc_get_product')) {
                    $wcProduct    = wc_get_product($postId);
                    $productShort = $wcProduct ? trim((string) $wcProduct->get_short_description()) : '';
                }
                if ($productShort !== '') {
                    $desc = $productShort;
                } elseif (has_excerpt($postId)) {
                    $desc = get_the_excerpt($postId);
                } elseif ($isRecruitmentPage && function_exists('es_opt')) {
                    $desc = (string) es_opt('recruit_desc');
                } else {
                    $post = get_post($postId);
                    $content = $post ? (string) $post->post_content : '';
                    if ($content !== '') {
                        $desc = strip_shortcodes($content);
                    }
                }
            }

            // Dedicated fallbacks for custom page templates (which do not use the_content())
            if (empty($desc) && function_exists('es_opt')) {
                if (is_page_template(['page-templates/contact.php', 'page-templates/page-contact.php']) || is_page('contact')) {
                    $desc = (string) es_opt('contact_hero_desc');
                } elseif (is_page_template('page-templates/page-about.php') || is_page('about')) {
                    $desc = (string) es_opt('about_hero_desc');
                } elseif (is_page_template('page-templates/page-faq.php') || is_page('faq')) {
                    // WIR-03: the schema key is faq_page_desc; faq_hero_desc never existed.
                    $desc = (string) es_opt('faq_page_desc');
                } elseif (is_page_template('page-templates/page-licenses.php') || is_page('licenses-and-honors') || is_page('licenses')) {
                    $desc = (string) es_opt('licenses_hero_desc');
                } elseif (is_page_template('page-templates/page-services.php') || is_page('services')) {
                    $desc = (string) es_opt('services_page_desc');
                } elseif (is_page_template('page-templates/page-warranty.php') || is_page('warranty') || is_page('refund_returns')) {
                    $desc = (string) es_opt('warranty_hero_desc');
                } elseif (is_page_template('page-templates/page-recruitment.php') || is_page('recruitment')) {
                    $desc = (string) es_opt('recruit_desc');
                } elseif (is_page_template('page-templates/page-landing-arya.php')) {
                    $desc = (string) es_opt('arya_desc');
                }
            }

            // Fallback for WooCommerce product short/long description
            if (empty($desc) && function_exists('is_product') && is_product() && function_exists('wc_get_product')) {
                $product = wc_get_product($postId);
                if ($product) {
                    $desc = $product->get_short_description() ?: $product->get_description();
                }
            }
        } elseif (is_tax('product_cat')) {
            $desc = term_description();
            if (empty($desc)) {
                $termName = single_term_title('', false);
                $desc = $termName !== ''
                    ? sprintf(__('خرید و استعلام قیمت %s از کارخانه عرفان صنعت اصفهان؛ مشخصات فنی، تصاویر و مشاوره انتخاب.', 'erfansanat'), $termName)
                    : (function_exists('es_opt') ? (string) es_opt('shop_archive_desc') : __('خرید آنلاین انواع ریسه ال‌ای‌دی، پوینت لایت، درختان نوری و کنترلرهای صنعتی با ارسال به سراسر کشور.', 'erfansanat'));
            }
        } elseif (is_tax('city')) {
            $desc = term_description();
            if (empty($desc)) {
                $termName = single_term_title('', false);
                $desc = sprintf(__('نمونه‌کارها و پروژه‌های نورپردازی شهری، المان‌های نوری و آذین‌بندی اجراشده در %s توسط عرفان صنعت اصفهان.', 'erfansanat'), $termName);
            }
        } elseif (is_tax('project_type')) {
            $desc = term_description();
            if (empty($desc)) {
                $termName = single_term_title('', false);
                $desc = sprintf(__('گزارش پروژه‌ها، تصاویر و مشخصات فنی اجرای %s توسط شرکت مهندسی عرفان صنعت اصفهان.', 'erfansanat'), $termName);
            }
        } elseif (is_tax('product_brand')) {
            $desc = term_description();
            if (empty($desc)) {
                $termName = single_term_title('', false);
                $desc = sprintf(__('لیست محصولات و تجهیزات نورپردازی برند %s همراه با مشخصات فنی و قیمت کارخانه.', 'erfansanat'), $termName);
            }
        } elseif (is_category()) {
            $desc = category_description();
            if (empty($desc)) {
                $catName = single_cat_title('', false);
                $desc = sprintf(__('مقالات تخصصی، راهنمای خرید و آموزش‌های فنی دسته‌بندی %s در مجله علمی عرفان صنعت اصفهان.', 'erfansanat'), $catName);
            }
        } elseif (is_tag() || is_tax()) {
            $desc = term_description();
            if (empty($desc)) {
                $termName = single_term_title('', false);
                $desc = $termName !== ''
                    ? sprintf(__('مجموعه مطالب و محصولات مرتبط با %s در وب‌سایت عرفان صنعت اصفهان.', 'erfansanat'), $termName)
                    : '';
            }
        } elseif (function_exists('is_shop') && is_shop()) {
            if (function_exists('es_opt')) {
                $desc = (string) es_opt('shop_archive_desc');
            }
            if (empty($desc)) {
                $desc = get_the_archive_description();
            }
            if (empty($desc)) {
                $desc = __('فروشگاه مستقیم تجهیزات نورپردازی شهری و صنعتی عرفان صنعت اصفهان؛ پوینت لایت، ریسه IP68، درخت نوری و والواشر با گارانتی ۲۴ ماهه.', 'erfansanat');
            }
        } elseif (is_post_type_archive('projects')) {
            if (function_exists('es_opt')) {
                $desc = (string) es_opt('arc_prj_desc', '');
            }
            if (empty($desc)) {
                $desc = __('کارنامه پروژه‌ها و تجهیزات نورپردازی شهری و صنعتی اجراشده توسط شرکت دانش‌بنیان عرفان صنعت اصفهان در سراسر کشور.', 'erfansanat');
            }
        } elseif (is_home()) {
            $postsPageId = (int) get_option('page_for_posts');
            if ($postsPageId > 0) {
                if (has_excerpt($postsPageId)) {
                    $desc = get_the_excerpt($postsPageId);
                } else {
                    $blogPage = get_post($postsPageId);
                    if ($blogPage && trim((string) $blogPage->post_content) !== '') {
                        $desc = strip_shortcodes((string) $blogPage->post_content);
                    }
                }
            }
            if (empty($desc) && function_exists('es_opt')) {
                $desc = (string) es_opt('blog_archive_desc');
            }
            if (empty($desc)) {
                $desc = __('مقالات تخصصی، راهنماهای خرید، اخبار و دانش فنی صنعت روشنایی شهری و صنعتی شرکت دانش‌بنیان عرفان صنعت اصفهان.', 'erfansanat');
            }
        } elseif (is_archive()) {
            $desc = get_the_archive_description();
            if (empty($desc)) {
                $desc = sprintf(__('آرشیو %s در وب‌سایت رسمی شرکت دانش‌بنیان عرفان صنعت اصفهان.', 'erfansanat'), wp_strip_all_tags(get_the_archive_title()));
            }
        }

        // Singular page with nothing to describe it: name the page so empty pages don't share one description.
        if (empty($desc) && is_singular()) {
            $fallbackPost  = get_post((int) get_the_ID());
            $fallbackTitle = $fallbackPost ? trim(wp_strip_all_tags((string) $fallbackPost->post_title)) : '';
            if ($fallbackTitle !== '') {
                $desc = sprintf('%s — %s', $fallbackTitle, get_bloginfo('name') ?: __('عرفان صنعت اصفهان', 'erfansanat'));
            }
        }

        // Global fallback
        if (empty($desc)) {
            if (function_exists('es_opt')) {
                $desc = (string) es_opt('site_tagline', '');
            }
            if (empty($desc)) {
                $desc = get_bloginfo('description') ?: __('شرکت دانش‌بنیان عرفان صنعت اصفهان - طراحی و تولید تجهیزات نورپردازی شهری و صنعتی', 'erfansanat');
            }
        }

        return self::finishDescription((string) $desc);
    }

    /**
     * Truncate to 160 chars; SEO-R12: paginated archives get " — صفحه N" so they
     * do not all share the page-1 description.
     */
    private static function finishDescription(string $desc): string {
        $paged = max(1, (int) get_query_var('paged'), (int) get_query_var('page'));
        if ($paged > 1 && !is_singular()) {
            $suffix = ' — ' . sprintf(__('صفحه %s', 'erfansanat'), function_exists('es_fa_num') ? es_fa_num((string) $paged) : (string) $paged);
            return self::truncateDescription($desc, 160 - mb_strlen($suffix, 'UTF-8')) . $suffix;
        }
        return self::truncateDescription($desc, 160);
    }

    /**
     * Check whether a multilingual plugin (WPML, Polylang, TranslatePress) is active.
     */
    public static function isMultilingualActive(): bool {
        return defined('ICL_SITEPRESS_VERSION')
            || function_exists('icl_object_id')
            || defined('POLYLANG_VERSION')
            || function_exists('pll_current_language')
            || function_exists('trp_get_languages');
    }

    /**
     * Resolve canonical URL for non-singular pages (language-aware).
     */
    public function getCanonicalUrl(): ?string {
        if (is_singular() || is_404() || is_search()) {
            return null;
        }

        // SEO-R6: a hand-written / legacy canonical wins (used as-is, like Rank Math / Yoast).
        $override = SeoOverrides::currentCanonical();
        if ($override !== '') {
            return $override;
        }

        $url = '';

        if (is_front_page()) {
            $url = home_url('/');
        } elseif (function_exists('is_shop') && is_shop()) {
            $shopId = function_exists('wc_get_page_id') ? wc_get_page_id('shop') : 0;
            $url    = $shopId > 0 ? get_permalink($shopId) : home_url('/shop/');
        } elseif (is_post_type_archive('projects')) {
            $url = get_post_type_archive_link('projects') ?: home_url('/projects/');
        } elseif (is_post_type_archive()) {
            $pt = get_query_var('post_type');
            if (is_array($pt)) {
                $pt = reset($pt);
            }
            $url = (is_string($pt) && $pt !== '') ? (get_post_type_archive_link($pt) ?: home_url('/')) : home_url('/');
        } elseif (is_tax() || is_category() || is_tag()) {
            $term = get_queried_object();
            if ($term && !is_wp_error($term)) {
                $termLink = get_term_link($term);
                if (!is_wp_error($termLink)) {
                    $url = $termLink;
                }
            }
        } elseif (is_home()) {
            $url = function_exists('es_get_blog_url') ? es_get_blog_url() : home_url('/');
        } else {
            global $wp;
            $req = isset($wp->request) ? trim((string) $wp->request, '/') : '';
            $req = (string) preg_replace('#(?:^|/)page/\d+$#', '', $req);
            $url = home_url($req ? '/' . $req . '/' : '/');
        }

        if (empty($url) || is_wp_error($url)) {
            return null;
        }

        // Preserve active language query parameter only when a multilingual plugin is active
        $activeLang = '';
        if (self::isMultilingualActive() && isset($_GET['lang']) && is_string($_GET['lang'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only query parameters used to choose robots/canonical, no state change
            $candidate = sanitize_key($_GET['lang']); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only query parameters used to choose robots/canonical, no state change
            if (in_array($candidate, ['fa', 'en', 'ar'], true)) {
                $activeLang = $candidate;
            }
        }

        // Clean query parameters from canonical URL
        $url = strtok((string) $url, '?');

        // Handle pagination (/page/N/)
        $paged = max((int) get_query_var('paged'), (int) get_query_var('page'));
        if ($paged > 1) {
            $baseUrl = (string) preg_replace('#/page/\d+/?$#', '', (string) $url);
            $url = trailingslashit($baseUrl) . 'page/' . $paged . '/';
        }

        $finalUrl = $url ? trailingslashit($url) : null;
        if ($finalUrl && $activeLang !== '') {
            $finalUrl = add_query_arg('lang', $activeLang, $finalUrl);
        }

        return $finalUrl;
    }

    /**
     * Resolve OpenGraph and Twitter image URL + dimensions + alt.
     *
     * @return array{url: string, width: int, height: int, alt: string}
     */
    public function getOgImageData(): array {
        $imgUrl = '';
        $width  = 0;
        $height = 0;
        $alt    = '';
        $thumbId = 0;

        if (is_singular() && has_post_thumbnail()) {
            $thumbId = (int) get_post_thumbnail_id();
            $src = wp_get_attachment_image_src($thumbId, 'large') ?: wp_get_attachment_image_src($thumbId, 'full');
            if (is_array($src) && !empty($src[0])) {
                $imgUrl = (string) $src[0];
                $width  = (int) ($src[1] ?? 0);
                $height = (int) ($src[2] ?? 0);
            }
            $alt = trim((string) get_post_meta($thumbId, '_wp_attachment_image_alt', true)) ?: wp_strip_all_tags(get_the_title());
        } elseif (is_tax() || is_category()) {
            $termId  = get_queried_object_id();
            $rawId   = get_term_meta($termId, 'thumbnail_id', true) ?: get_term_meta($termId, 'thumbnail', true);
            if (!empty($rawId)) {
                if (is_numeric($rawId)) {
                    $thumbId = (int) $rawId;
                    $src = wp_get_attachment_image_src($thumbId, 'large');
                    if (is_array($src) && !empty($src[0])) {
                        $imgUrl = (string) $src[0];
                        $width  = (int) ($src[1] ?? 0);
                        $height = (int) ($src[2] ?? 0);
                    }
                } else {
                    $imgUrl = (string) $rawId;
                }
            }
            $alt = single_term_title('', false);
        }

        // Shop archive: the shop page's own image, else the newest product photo,
        // instead of the generic theme hero.
        if (empty($imgUrl) && function_exists('is_shop') && is_shop()) {
            $shopThumb = function_exists('wc_get_page_id') ? (int) get_post_thumbnail_id((int) wc_get_page_id('shop')) : 0;
            if ($shopThumb <= 0) {
                $latest = get_posts([
                    'post_type'      => 'product',
                    'post_status'    => 'publish',
                    'posts_per_page' => 1,
                    'fields'         => 'ids',
                    'meta_key'       => '_thumbnail_id',
                    'no_found_rows'  => true,
                ]);
                $shopThumb = !empty($latest) ? (int) get_post_thumbnail_id((int) $latest[0]) : 0;
            }
            if ($shopThumb > 0) {
                $src = wp_get_attachment_image_src($shopThumb, 'large');
                if (is_array($src) && !empty($src[0])) {
                    $imgUrl = (string) $src[0];
                    $width  = (int) ($src[1] ?? 0);
                    $height = (int) ($src[2] ?? 0);
                    $alt    = trim((string) get_post_meta($shopThumb, '_wp_attachment_image_alt', true));
                }
            }
        }

        // Any listing (projects/blog/category without its own image): the first listed item's photo.
        if (empty($imgUrl) && !is_singular() && !is_404() && isset($GLOBALS['wp_query']) && is_object($GLOBALS['wp_query'])) {
            foreach ((array) ($GLOBALS['wp_query']->posts ?? []) as $listed) {
                $listedId = is_object($listed) ? (int) ($listed->ID ?? 0) : (int) $listed;
                $listedThumb = $listedId > 0 ? (int) get_post_thumbnail_id($listedId) : 0;
                if ($listedThumb <= 0) {
                    continue;
                }
                $src = wp_get_attachment_image_src($listedThumb, 'large');
                if (is_array($src) && !empty($src[0])) {
                    $imgUrl  = (string) $src[0];
                    $width   = (int) ($src[1] ?? 0);
                    $height  = (int) ($src[2] ?? 0);
                    $thumbId = $listedThumb;
                    break;
                }
            }
        }

        if (empty($imgUrl) && function_exists('es_option')) {
            $defaultOg = es_option('seo_default_og_image', '');
            if (!empty($defaultOg)) {
                if (is_numeric($defaultOg)) {
                    $src = wp_get_attachment_image_src((int) $defaultOg, 'full');
                    if (is_array($src) && !empty($src[0])) {
                        $imgUrl = (string) $src[0];
                        $width  = (int) ($src[1] ?? 0);
                        $height = (int) ($src[2] ?? 0);
                    }
                } else {
                    $imgUrl = (string) $defaultOg;
                }
            }
        }

        if (empty($imgUrl)) {
            if (function_exists('es_fallback_image')) {
                $imgUrl = es_fallback_image();
            } elseif (function_exists('es_asset')) {
                $imgUrl = es_asset('images/hero.jpg');
            } else {
                $imgUrl = home_url('/assets/images/hero.jpg');
            }
        }

        if ($imgUrl !== '' && !preg_match('#^https?://#i', $imgUrl)) {
            $imgUrl = function_exists('es_resolve_url') ? es_resolve_url($imgUrl) : home_url('/' . ltrim($imgUrl, '/'));
        }

        // Theme-bundled image (the hero fallback): read its real size from disk.
        if (($width <= 0 || $height <= 0) && function_exists('get_template_directory_uri')) {
            $themeUri = rtrim((string) get_template_directory_uri(), '/') . '/';
            $bareUrl  = (string) strtok($imgUrl, '?');
            if (str_starts_with($bareUrl, $themeUri)) {
                $file = rtrim((string) get_template_directory(), '/') . '/' . substr($bareUrl, strlen($themeUri));
                $size = is_file($file) ? @getimagesize($file) : false;
                if (is_array($size)) {
                    $width  = (int) $size[0];
                    $height = (int) $size[1];
                }
            }
        }

        if ($alt === '') {
            $alt = get_bloginfo('name');
        }

        return [
            'url'    => $imgUrl,
            'width'  => $width,
            'height' => $height,
            'alt'    => $alt,
        ];
    }

    /**
     * Backward-compatible wrapper returning only OG image URL.
     */
    public function getOgImage(): string {
        return $this->getOgImageData()['url'];
    }

    /**
     * Output OpenGraph and Twitter tags.
     */
    protected function outputOpenGraphAndTwitterTags(string $description): void {
        $siteName = function_exists('es_option')
            ? (es_option('site_title') ?: get_bloginfo('name'))
            : get_bloginfo('name');

        $title = function_exists('wp_get_document_title') ? wp_get_document_title() : get_bloginfo('name');
        if (empty($title)) {
            $title = $siteName;
        }

        $type = 'website';
        if (function_exists('is_product') && is_product()) {
            $type = 'product';
        } elseif (is_singular('post')) {
            $type = 'article';
        }

        $url = is_singular() ? get_permalink() : $this->getCanonicalUrl();
        if (empty($url)) {
            $url = home_url('/');
        }

        $locale = function_exists('get_locale') ? (string) get_locale() : 'fa_IR';
        if ($locale === '') {
            $locale = 'fa_IR';
        }

        $imgData  = $this->getOgImageData();
        $imageUrl = $imgData['url'];

        echo "<!-- OpenGraph / Facebook -->\n";
        echo '<meta property="og:locale" content="' . esc_attr($locale) . "\" />\n";
        echo '<meta property="og:type" content="' . esc_attr($type) . "\" />\n";
        echo '<meta property="og:title" content="' . esc_attr($title) . "\" />\n";
        if ($description !== '') {
            echo '<meta property="og:description" content="' . esc_attr($description) . "\" />\n";
        }
        echo '<meta property="og:url" content="' . esc_url($url) . "\" />\n";
        echo '<meta property="og:site_name" content="' . esc_attr($siteName) . "\" />\n";

        if ($imageUrl !== '') {
            echo '<meta property="og:image" content="' . esc_url($imageUrl) . "\" />\n";
            if ($imgData['width'] > 0 && $imgData['height'] > 0) {
                echo '<meta property="og:image:width" content="' . esc_attr((string) $imgData['width']) . "\" />\n";
                echo '<meta property="og:image:height" content="' . esc_attr((string) $imgData['height']) . "\" />\n";
            }
            if ($imgData['alt'] !== '') {
                echo '<meta property="og:image:alt" content="' . esc_attr($imgData['alt']) . "\" />\n";
            }
        }

        if ($type === 'article' && is_singular('post')) {
            echo '<meta property="article:published_time" content="' . esc_attr(get_the_date('c')) . "\" />\n";
            echo '<meta property="article:modified_time" content="' . esc_attr(get_the_modified_date('c')) . "\" />\n";
        } elseif ($type === 'product' && function_exists('wc_get_product')) {
            $product = wc_get_product(get_the_ID());
            $hidePrices = function_exists('es_is_on') && es_is_on('shop_hide_prices', false);
            $catalogMode = function_exists('es_is_on') && es_is_on('shop_catalog_mode', false);
            $isInquiry = !\ErfanSanat\Theme\Admin\ProductMetaboxes::isSaleEnabled((int) get_the_ID());
            if ($product && !$hidePrices && !$catalogMode && !$isInquiry) {
                $price = $product->get_price();
                if ($price !== '' && (float) $price > 0) {
                    $wcCurr  = function_exists('get_woocommerce_currency') ? (string) get_woocommerce_currency() : 'IRT';
                    $ogPrice = self::normalizeProductOgPrice((float) $price, $wcCurr);
                    echo '<meta property="product:price:amount" content="' . esc_attr($ogPrice['amount']) . "\" />\n";
                    echo '<meta property="product:price:currency" content="' . esc_attr($ogPrice['currency']) . "\" />\n";
                }
            }
        }

        echo "<!-- Twitter Cards -->\n";
        echo '<meta name="twitter:card" content="summary_large_image" />' . "\n";
        echo '<meta name="twitter:title" content="' . esc_attr($title) . "\" />\n";
        if ($description !== '') {
            echo '<meta name="twitter:description" content="' . esc_attr($description) . "\" />\n";
        }
        if ($imageUrl !== '') {
            echo '<meta name="twitter:image" content="' . esc_url($imageUrl) . "\" />\n";
        }
    }

    /**
     * Filter wp_robots directives.
     *
     * @param array<string, bool|string> $robots
     * @return array<string, bool|string>
     */
    public function filterRobots(array $robots): array {
        if (!$this->isMetaEnabled()) {
            return $robots;
        }

        if (self::isNoindexRequest()) {
            $robots['noindex'] = true;
            $robots['follow']  = true;
            unset($robots['index']);
        }

        return $robots;
    }

    /**
     * SEO-R6: core rel=canonical on singular pages uses the per-post canonical when set.
     */
    public function filterCanonicalUrl(string $url, mixed $post = null): string {
        if (!$this->isMetaEnabled()) {
            return $url;
        }
        $override = $post instanceof \WP_Post
            ? SeoOverrides::canonicalFor('post', (int) $post->ID)
            : SeoOverrides::currentCanonical();
        return $override !== '' ? $override : $url;
    }

    /**
     * Format document_title_parts cleanly for archives, CPTs, and paginated pages.
     *
     * @param array<string, string> $parts
     * @return array<string, string>
     */
    public function filterDocumentTitleParts(array $parts): array {
        if (!$this->isMetaEnabled()) {
            return $parts;
        }

        $paged = max((int) get_query_var('paged'), (int) get_query_var('page'));
        if ($paged > 1) {
            $faPage = function_exists('es_fa_num') ? es_fa_num((string) $paged) : (string) $paged;
            $parts['page'] = sprintf(__('صفحه %s', 'erfansanat'), $faPage);
        }

        if (is_post_type_archive('projects')) {
            $customTitle = function_exists('es_opt') ? trim((string) es_opt('arc_prj_title', '')) : '';
            $parts['title'] = $customTitle !== '' ? wp_strip_all_tags($customTitle) : __('پروژه‌های نورپردازی شهری و صنعتی', 'erfansanat');
        } elseif (is_tax('city')) {
            $term = single_term_title('', false);
            if ($term !== '') {
                $parts['title'] = sprintf(__('پروژه‌های نورپردازی در %s', 'erfansanat'), $term);
            }
        } elseif (is_tax('project_type')) {
            $term = single_term_title('', false);
            if ($term !== '') {
                $parts['title'] = sprintf(__('پروژه‌های %s', 'erfansanat'), $term);
            }
        }

        return $parts;
    }

    /**
     * Clean title separator.
     */
    public function filterDocumentTitleSeparator(string $sep): string {
        if (!$this->isMetaEnabled()) {
            return $sep;
        }
        return '|';
    }

    /**
     * Disable WordPress users XML sitemap to avoid author username exposure and thin author archives.
     *
     * @param mixed  $provider
     * @param string $name
     * @return mixed
     */
    public function filterSitemapsProvider(mixed $provider, string $name): mixed {
        if (!$this->isMetaEnabled()) {
            return $provider;
        }
        if ($name === 'users') {
            return false;
        }
        return $provider;
    }

    /**
     * Exclude thin tag taxonomies from core XML sitemap when theme SEO is active.
     *
     * @param array<string, mixed> $taxonomies
     * @return array<string, mixed>
     */
    public function filterSitemapsTaxonomies(array $taxonomies): array {
        if (!$this->isMetaEnabled()) {
            return $taxonomies;
        }
        unset($taxonomies['post_tag'], $taxonomies['product_tag']);
        return $taxonomies;
    }

    /**
     * Use the live term count (including child terms for product_cat / project_type);
     * adding or publishing an item restores eligibility.
     */
    public static function hasIndexableTermContent(\WP_Term $term): bool {
        // #45: a brand with no products is an empty page; its description alone does not make it indexable.
        if ($term->taxonomy === 'product_brand' && (int) $term->count === 0) {
            return false;
        }
        $description = html_entity_decode(wp_strip_all_tags((string) $term->description, true), ENT_QUOTES, 'UTF-8');
        if (preg_match('/[^\s\p{Z}\p{Cf}]/u', $description) === 1) {
            return true;
        }
        // A brand page listing a single product is a thin duplicate of that product.
        if ((int) $term->count >= ($term->taxonomy === 'product_brand' ? 2 : 1)) {
            return true;
        }
        // SEO-R1: term->count holds only directly assigned items; a hub term lists its children's too.
        if ($term->taxonomy === 'product_cat') {
            $wcCount = get_term_meta((int) $term->term_id, 'product_count_product_cat', true);
            if ($wcCount !== '' && $wcCount !== false && $wcCount !== null) {
                return (int) $wcCount >= 1;
            }
        }
        if (in_array($term->taxonomy, ['product_cat', 'project_type'], true) && function_exists('get_term_children')) {
            $children = get_term_children((int) $term->term_id, $term->taxonomy);
            foreach (is_array($children) ? $children : [] as $childId) {
                $child = get_term((int) $childId, $term->taxonomy);
                if ($child instanceof \WP_Term && (int) $child->count >= 1) {
                    return true;
                }
            }
        }
        return false;
    }

    public function filterSitemapTermArgs(array $args, string $taxonomy): array {
        if (!$this->isMetaEnabled() || !in_array($taxonomy, ['city', 'project_type', 'product_cat', 'product_brand'], true)) {
            return $args;
        }

        $terms = get_terms(['taxonomy' => $taxonomy, 'hide_empty' => false, 'update_term_meta_cache' => false]);
        if (is_wp_error($terms)) {
            return $args;
        }
        $exclude = (array) ($args['exclude'] ?? []);
        foreach ($terms as $term) {
            if ($term instanceof \WP_Term && !self::hasIndexableTermContent($term)) {
                $exclude[] = $term->term_id;
            }
        }

        $args['hide_empty'] = false;
        $args['exclude'] = array_values(array_unique($exclude));
        return $args;
    }

    /**
     * Exclude WooCommerce transactional pages (cart, checkout, my-account) from wp-sitemap.
     *
     * @param array<string, mixed> $args
     * @param string               $postType
     * @return array<string, mixed>
     */
    public function filterSitemapsPostsArgs(array $args, string $postType): array {
        if (!$this->isMetaEnabled() || $postType !== 'page' || !function_exists('wc_get_page_id')) {
            return $args;
        }

        $excludeIds = array_values(array_filter([
            (int) wc_get_page_id('cart'),
            (int) wc_get_page_id('checkout'),
            (int) wc_get_page_id('myaccount'),
        ], static fn(int $id): bool => $id > 0));

        if (!empty($excludeIds)) {
            $existing = isset($args['post__not_in']) && is_array($args['post__not_in']) ? $args['post__not_in'] : [];
            $args['post__not_in'] = array_values(array_unique(array_merge($existing, $excludeIds)));
        }

        return $args;
    }

    /**
     * Normalize WooCommerce product price and currency code for OpenGraph tags.
     *
     * @return array{amount: string, currency: string}
     */
    public static function normalizeProductOgPrice(float $price, string $wcCurrency): array {
        $curr = strtoupper(trim($wcCurrency));
        if ($curr === '') {
            $curr = 'IRT';
        }

        switch ($curr) {
            case 'IRT':
                $amount   = $price * 10;
                $currency = 'IRR';
                break;
            case 'IRHT':
                $amount   = $price * 10000;
                $currency = 'IRR';
                break;
            case 'IRHR':
                $amount   = $price * 1000;
                $currency = 'IRR';
                break;
            default:
                $amount   = $price;
                $currency = $curr;
                break;
        }

        return [
            'amount'   => (string) $amount,
            'currency' => $currency,
        ];
    }
}
