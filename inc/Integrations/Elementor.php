<?php
/**
 * Elementor & Elementor Pro Compatibility Integration Layer.
 * Registers Theme Builder locations, projects CPT support, body classes,
 * theme fonts in Elementor Editor/Preview, WooCommerce widget detection,
 * and non-destructive legacy DB diagnostics & managed-page safeguards.
 *
 * @package ErfanSanat\Theme\Integrations
 */

namespace ErfanSanat\Theme\Integrations;

defined('ABSPATH') || exit;

class Elementor {

    /**
     * Singleton instance.
     */
    private static ?self $instance = null;

    /**
     * Ensure Elementor-specific hooks are registered at most once.
     */
    private bool $elementorHooksRegistered = false;

    /**
     * Request-scoped cache for pageHasWooCommerceWidgets().
     *
     * @var array<string, bool>
     */
    private static array $wcWidgetCache = [];

    /**
     * Initialize Elementor integration safely.
     */
    public static function init(): void {
        if (self::$instance === null) {
            self::$instance = new self();
            self::$instance->registerHooks();
        }
    }

    /**
     * Register WordPress and Elementor hooks.
     */
    public function registerHooks(): void {
        // Unconditional WordPress hooks (zero-overhead when Elementor is inactive)
        add_filter('body_class', [$this, 'filterBodyClasses'], 20);
        add_action('registered_post_type', [$this, 'addProjectsSupportOnRegister'], 10, 1);
        add_action('init', [$this, 'ensureProjectsSupport'], 9);

        if (is_admin()) {
            add_action('admin_notices', [$this, 'renderAdminDiagnosticsNotice']);
            add_action('wp_ajax_es_dismiss_elementor_diag', [$this, 'handleAjaxDismissNotice']);
        }

        if (function_exists('es_is_elementor_active') && es_is_elementor_active()) {
            $this->registerElementorHooks();
        } else {
            add_action('elementor/loaded', [$this, 'registerElementorHooks']);
        }
    }

    /**
     * Register hooks that apply only when Elementor is loaded.
     */
    public function registerElementorHooks(): void {
        if ($this->elementorHooksRegistered) {
            return;
        }
        $this->elementorHooksRegistered = true;

        add_action('elementor/theme/register_locations', [$this, 'registerThemeLocations'], 10);
        add_filter('elementor/fonts/groups', [$this, 'registerFontGroups']);
        add_filter('elementor/fonts/additional_fonts', [$this, 'registerAdditionalFonts']);
        add_action('elementor/editor/before_enqueue_scripts', [$this, 'enqueueEditorFonts']);
        add_action('elementor/preview/enqueue_styles', [$this, 'enqueuePreviewFonts']);

        // Non-destructive legacy DB safeguards for theme-managed pages
        add_filter('elementor/theme/need_override_location', [$this, 'guardManagedPagesOverride'], 20, 2);
        add_filter('template_include', [$this, 'restoreManagedPageTemplate'], 20);
        add_action('wp', [$this, 'guardManagedPageContentFilter'], 20);
    }

    /**
     * Register all Elementor Pro Theme Builder core locations
     * so Elementor Pro does not hijack get_header()/get_footer() globally.
     *
     * @param object $locationManager ElementorPro\Modules\ThemeBuilder\Classes\Locations_Manager
     */
    public function registerThemeLocations(object $locationManager): void {
        if (method_exists($locationManager, 'register_all_core_location')) {
            $locationManager->register_all_core_location();
        }
    }

    /**
     * Add Elementor support as soon as the 'projects' CPT is registered.
     */
    public function addProjectsSupportOnRegister(string $postType): void {
        if ($postType === 'projects' && function_exists('add_post_type_support')) {
            add_post_type_support('projects', 'elementor');
        }
    }

    /**
     * Ensure 'projects' supports 'elementor' before Elementor PageTemplates runs at init priority 10.
     */
    public function ensureProjectsSupport(): void {
        if (function_exists('post_type_exists') && post_type_exists('projects') && function_exists('add_post_type_support')) {
            add_post_type_support('projects', 'elementor');
        }
    }

    /**
     * Manage theme body classes centrally (canvas safety, fixed-header clearance, Kit isolation toggle).
     *
     * @param array<int, string> $classes
     * @return array<int, string>
     */
    public function filterBodyClasses(array $classes): array {
        $isCanvas = function_exists('is_page_template') && is_page_template('elementor_canvas');
        if ($isCanvas && (!function_exists('es_is_on') || es_is_on('elementor_protect_managed_pages', true))) {
            $ctx = $this->getManagedPageContext();
            if (!empty($ctx['managed'])) {
                $isCanvas = false;
            }
        }
        $baseClasses = ['bg-[#f6f8f7]', 'text-[#1e293b]', 'antialiased'];

        if ($isCanvas) {
            $classes = array_values(array_diff($classes, $baseClasses));
        } else {
            foreach ($baseClasses as $baseClass) {
                if (!in_array($baseClass, $classes, true)) {
                    $classes[] = $baseClass;
                }
            }
        }

        $stickyMode         = function_exists('es_opt') ? (string) es_opt('header_sticky_mode', 'fixed') : 'fixed';
        $hasElementorHeader = function_exists('es_elementor_has_location') && es_elementor_has_location('header');
        $hasFixedHeader     = ($stickyMode !== 'static') && !$isCanvas && !$hasElementorHeader;

        if ($hasFixedHeader) {
            $classes[] = 'es-has-fixed-header';
        } else {
            $classes = array_values(array_diff($classes, ['es-has-fixed-header']));
        }

        $elementorActive = function_exists('es_is_elementor_active') && es_is_elementor_active();
        $preserveStyles  = function_exists('es_is_on') ? es_is_on('elementor_preserve_theme_styles', true) : true;

        if ($elementorActive && $preserveStyles && !$isCanvas) {
            $classes[] = 'es-preserve-theme-styles';
        } else {
            $classes = array_values(array_diff($classes, ['es-preserve-theme-styles']));
        }

        return array_values(array_unique($classes));
    }

    /**
     * Register the Erfan Sanat font group at the top of Elementor typography dropdowns.
     *
     * @param array<string, string> $groups
     * @return array<string, string>
     */
    public function registerFontGroups(array $groups): array {
        return ['erfansanat' => __('فونت‌های قالب عرفان صنعت', 'erfansanat')] + $groups;
    }

    /**
     * Register Vazirmatn and FontManager custom uploaded fonts in Elementor.
     *
     * @param array<string, string> $fonts
     * @return array<string, string>
     */
    public function registerAdditionalFonts(array $fonts): array {
        $fonts['Vazirmatn'] = 'erfansanat';

        if (class_exists('\ErfanSanat\Theme\Core\FontManager')) {
            foreach (\ErfanSanat\Theme\Core\FontManager::getCustomFonts() as $customFont) {
                if (!empty($customFont['family']) && is_string($customFont['family'])) {
                    $fonts[$customFont['family']] = 'erfansanat';
                }
            }
        }

        return $fonts;
    }

    /**
     * Enqueue theme fonts + custom @font-face declarations inside Elementor Editor.
     */
    public function enqueueEditorFonts(): void {
        $this->enqueueVazirmatnStylesheet();

        if (class_exists('\ErfanSanat\Theme\Core\FontManager')) {
            $customCss = \ErfanSanat\Theme\Core\FontManager::buildCustomFontFacesCss();
            if ($customCss !== '' && function_exists('wp_add_inline_style')) {
                wp_add_inline_style('erfansanat-fonts', $customCss);
            }
        }
    }

    /**
     * Enqueue theme fonts inside Elementor Preview iframe.
     */
    public function enqueuePreviewFonts(): void {
        $this->enqueueVazirmatnStylesheet();
    }

    /**
     * Shared helper to enqueue assets/css/fonts.css idempotently.
     */
    private function enqueueVazirmatnStylesheet(): void {
        if (!function_exists('wp_enqueue_style') || !function_exists('get_theme_file_path')) {
            return;
        }

        $fontsCssFile = get_theme_file_path('assets/css/fonts.css');
        if (!file_exists($fontsCssFile)) {
            return;
        }

        $fontsCssVer = function_exists('es_asset_version')
            ? es_asset_version($fontsCssFile)
            : (substr((string) @md5_file($fontsCssFile), 0, 10) ?: ERFAN_SANAT_VERSION);
        wp_enqueue_style(
            'erfansanat-fonts',
            get_theme_file_uri('assets/css/fonts.css'),
            [],
            $fontsCssVer
        );
    }

    /**
     * Check whether the current singular Elementor document or active Theme Builder
     * location documents contain Elementor WooCommerce widgets or WC shortcodes.
     */
    public static function pageHasWooCommerceWidgets(): bool {
        if (!function_exists('es_is_elementor_active') || !es_is_elementor_active()) {
            return false;
        }

        $postIds = [];
        if (function_exists('is_singular') && is_singular()) {
            $singularId = function_exists('get_queried_object_id') ? (int) get_queried_object_id() : 0;
            if ($singularId > 0 && function_exists('es_is_built_with_elementor') && es_is_built_with_elementor($singularId)) {
                $postIds[] = $singularId;
            }
        }

        if (class_exists('\ElementorPro\Modules\ThemeBuilder\Module', false)) {
            $tb = \ElementorPro\Modules\ThemeBuilder\Module::instance();
            if ($tb && method_exists($tb, 'get_conditions_manager')) {
                $cm = $tb->get_conditions_manager();
                if ($cm && method_exists($cm, 'get_documents_for_location')) {
                    foreach (['header', 'footer', 'single', 'archive'] as $location) {
                        $docs = $cm->get_documents_for_location($location);
                        if (!is_array($docs)) {
                            continue;
                        }
                        foreach ($docs as $doc) {
                            if (is_object($doc) && method_exists($doc, 'get_main_id')) {
                                $docId = (int) $doc->get_main_id();
                                if ($docId > 0) {
                                    $postIds[] = $docId;
                                }
                            }
                        }
                    }
                }
            }
        }

        $postIds = array_values(array_unique(array_filter($postIds, static fn(int $id): bool => $id > 0)));
        if (empty($postIds)) {
            return false;
        }

        $cacheKey = implode(',', $postIds);
        if (array_key_exists($cacheKey, self::$wcWidgetCache)) {
            return self::$wcWidgetCache[$cacheKey];
        }

        $found = false;
        foreach ($postIds as $docId) {
            if (self::documentHasWooCommerceWidgets($docId)) {
                $found = true;
                break;
            }
        }

        self::$wcWidgetCache[$cacheKey] = $found;
        return $found;
    }

    /**
     * Inspect a single post's _elementor_data (or document elements) for WooCommerce widgets/shortcodes.
     */
    private static function documentHasWooCommerceWidgets(int $postId): bool {
        if ($postId <= 0 || !function_exists('get_post_meta')) {
            return false;
        }

        $raw = get_post_meta($postId, '_elementor_data', true);
        if (is_string($raw) && $raw !== '') {
            if (
                str_contains($raw, '"widgetType":"wc-')
                || str_contains($raw, '"widgetType":"woocommerce-')
                || str_contains($raw, '[woocommerce_')
                || str_contains($raw, '[products')
                || str_contains($raw, '[add_to_cart')
            ) {
                return true;
            }

            $decoded = json_decode($raw, true);
            if (is_array($decoded) && self::elementsArrayHasWooCommerceWidget($decoded)) {
                return true;
            }
        } elseif (is_array($raw) && self::elementsArrayHasWooCommerceWidget($raw)) {
            return true;
        }

        if (function_exists('get_post_field')) {
            $content = (string) get_post_field('post_content', $postId);
            if (
                $content !== ''
                && (
                    str_contains($content, '[woocommerce_')
                    || str_contains($content, '[products')
                    || str_contains($content, '[add_to_cart')
                )
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * Recursively inspect Elementor elements array for wc-* or woocommerce-* widget types.
     *
     * @param array<int, mixed> $elements
     */
    private static function elementsArrayHasWooCommerceWidget(array $elements): bool {
        foreach ($elements as $element) {
            if (!is_array($element)) {
                continue;
            }
            $widgetType = isset($element['widgetType']) ? (string) $element['widgetType'] : '';
            if (
                $widgetType !== ''
                && (str_starts_with($widgetType, 'wc-') || str_starts_with($widgetType, 'woocommerce-'))
            ) {
                return true;
            }
            if (!empty($element['elements']) && is_array($element['elements'])) {
                if (self::elementsArrayHasWooCommerceWidget($element['elements'])) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Read-only diagnostic scanner for stale _elementor_edit_mode on managed pages/products
     * and legacy active Elementor Pro Theme Builder conditions.
     * Performs ZERO DELETE/UPDATE/INSERT queries.
     *
     * @return array{
     *     stale_pages: array<int, array<string, mixed>>,
     *     stale_products: array<int, array<string, mixed>>,
     *     stale_content_posts: array<int, array<string, mixed>>,
     *     legacy_tb_conditions: array<string, array<int, array<string, mixed>>>,
     *     summary: array{
     *         stale_pages_count: int,
     *         stale_products_count: int,
     *         stale_content_posts_count: int,
     *         tb_templates_count: int,
     *         has_conflicts: bool
     *     }
     * }
     */
    public static function getLegacyDbDiagnostics(): array {
        $stalePages         = [];
        $staleProducts      = [];
        $staleContentPosts  = [];
        $legacyTbConditions = [];
        $tbTemplatesCount   = 0;

        global $wpdb;
        $hasDb = isset($wpdb) && is_object($wpdb) && isset($wpdb->posts, $wpdb->postmeta);

        // 1. Inspect managed pages with stale _elementor_edit_mode = 'builder' or Elementor page template
        if ($hasDb && function_exists('get_option')) {
            $roleMap = [
                'page_on_front'                => __('صفحه اصلی', 'erfansanat'),
                'page_for_posts'               => __('برگه وبلاگ / نوشته‌ها', 'erfansanat'),
                'woocommerce_shop_page_id'     => __('فروشگاه ووکامرس', 'erfansanat'),
                'woocommerce_cart_page_id'     => __('سبد خرید ووکامرس', 'erfansanat'),
                'woocommerce_checkout_page_id' => __('تسویه‌حساب ووکامرس', 'erfansanat'),
                'woocommerce_myaccount_page_id'=> __('حساب کاربری ووکامرس', 'erfansanat'),
            ];

            $managedIdsById = [];
            foreach ($roleMap as $optKey => $label) {
                $pid = (int) get_option($optKey, 0);
                if ($pid > 0) {
                    $managedIdsById[$pid] = $label;
                }
            }

            // Also scan custom page-templates/* pages and slug-matched managed pages ('about', 'licenses-and-honors', 'faq', 'recruitment')
            $templatePagesSql = $wpdb->prepare(
                "SELECT DISTINCT p.ID, p.post_title, p.post_name,
                        pm_mode.meta_value AS edit_mode,
                        pm_tpl.meta_value AS page_template
                 FROM {$wpdb->posts} p
                 LEFT JOIN {$wpdb->postmeta} pm_mode
                     ON pm_mode.post_id = p.ID AND pm_mode.meta_key = %s
                 LEFT JOIN {$wpdb->postmeta} pm_tpl
                     ON pm_tpl.post_id = p.ID AND pm_tpl.meta_key = %s
                 WHERE p.post_type = %s
                   AND p.post_status IN ('publish', 'draft', 'pending', 'private')
                   AND (
                       pm_mode.meta_value = %s
                       OR pm_tpl.meta_value IN ('elementor_header_footer', 'elementor_canvas')
                   )
                 ORDER BY p.ID ASC",
                '_elementor_edit_mode',
                '_wp_page_template',
                'page',
                'builder'
            );

            $pageRows = $wpdb->get_results($templatePagesSql, ARRAY_A);
            if (is_array($pageRows)) {
                foreach ($pageRows as $row) {
                    $pid         = (int) ($row['ID'] ?? 0);
                    $postName    = (string) ($row['post_name'] ?? '');
                    $tpl         = (string) ($row['page_template'] ?? '');
                    $isSpecial   = isset($managedIdsById[$pid])
                        || ($tpl !== '' && str_starts_with($tpl, 'page-templates/'))
                        || in_array($postName, ['about', 'licenses-and-honors', 'faq', 'recruitment'], true);

                    if (!$isSpecial) {
                        continue;
                    }

                    $roleLabel = $managedIdsById[$pid]
                        ?? ($tpl !== '' && str_starts_with($tpl, 'page-templates/')
                            ? __('برگه قالب اختصاصی', 'erfansanat')
                            : __('برگه ماژولار قالب', 'erfansanat'));

                    $stalePages[$pid] = [
                        'ID'         => $pid,
                        'post_title' => (string) ($row['post_title'] ?? ''),
                        'post_name'  => $postName,
                        'template'   => $tpl !== '' ? $tpl : 'default',
                        'role_label' => $roleLabel,
                        'edit_url'   => function_exists('get_edit_post_link') ? (string) get_edit_post_link($pid, 'raw') : '',
                    ];
                }
            }

            // Inspect WooCommerce transactional pages for corrupted/leaked snapshot HTML even when
            // _elementor_edit_mode has already been cleared (e.g. saved checkout/my-account HTML).
            if (class_exists(\ErfanSanat\Theme\WooCommerce\TransactionalPageGuard::class) && function_exists('get_post')) {
                $wcRoleMap = [
                    'woocommerce_cart_page_id'      => 'cart',
                    'woocommerce_checkout_page_id'  => 'checkout',
                    'woocommerce_myaccount_page_id' => 'myaccount',
                ];
                foreach ($wcRoleMap as $optKey => $wcType) {
                    $wcPid = (int) get_option($optKey, 0);
                    if ($wcPid <= 0 || isset($stalePages[$wcPid])) {
                        continue;
                    }
                    $wcPost = get_post($wcPid);
                    if (!is_object($wcPost)) {
                        continue;
                    }
                    $wcContent = isset($wcPost->post_content) ? (string) $wcPost->post_content : '';
                    if (!\ErfanSanat\Theme\WooCommerce\TransactionalPageGuard::isCorruptedTransactionalContent($wcContent, $wcType)) {
                        continue;
                    }
                    $wcTpl = function_exists('get_post_meta') ? (string) get_post_meta($wcPid, '_wp_page_template', true) : '';
                    $stalePages[$wcPid] = [
                        'ID'         => $wcPid,
                        'post_title' => isset($wcPost->post_title) ? (string) $wcPost->post_title : '',
                        'post_name'  => isset($wcPost->post_name) ? (string) $wcPost->post_name : '',
                        'template'   => $wcTpl !== '' ? $wcTpl : 'default',
                        'role_label' => $roleMap[$optKey] . ' (' . __('محتوای فاسد/نشت‌یافته', 'erfansanat') . ')',
                        'edit_url'   => function_exists('get_edit_post_link') ? (string) get_edit_post_link($wcPid, 'raw') : '',
                    ];
                }
            }

            // 2. Inspect products with stale _elementor_edit_mode = 'builder' or Elementor page template
            $productsSql = $wpdb->prepare(
                "SELECT DISTINCT p.ID, p.post_title, p.post_name,
                        pm_mode.meta_value AS edit_mode,
                        pm_tpl.meta_value AS page_template
                 FROM {$wpdb->posts} p
                 LEFT JOIN {$wpdb->postmeta} pm_mode
                     ON pm_mode.post_id = p.ID AND pm_mode.meta_key = %s
                 LEFT JOIN {$wpdb->postmeta} pm_tpl
                     ON pm_tpl.post_id = p.ID AND pm_tpl.meta_key = %s
                 WHERE p.post_type = %s
                   AND p.post_status IN ('publish', 'draft', 'pending', 'private')
                   AND (
                       pm_mode.meta_value = %s
                       OR pm_tpl.meta_value IN ('elementor_header_footer', 'elementor_canvas')
                   )
                 ORDER BY p.ID ASC",
                '_elementor_edit_mode',
                '_wp_page_template',
                'product',
                'builder'
            );

            $productRows = $wpdb->get_results($productsSql, ARRAY_A);
            if (is_array($productRows)) {
                foreach ($productRows as $row) {
                    $pid = (int) ($row['ID'] ?? 0);
                    if ($pid <= 0) {
                        continue;
                    }
                    $tpl = (string) ($row['page_template'] ?? '');
                    $staleProducts[] = [
                        'ID'         => $pid,
                        'post_title' => (string) ($row['post_title'] ?? ''),
                        'post_name'  => (string) ($row['post_name'] ?? ''),
                        'template'   => $tpl !== '' ? $tpl : 'default',
                        'edit_mode'  => (string) ($row['edit_mode'] ?? ''),
                        'edit_url'   => function_exists('get_edit_post_link') ? (string) get_edit_post_link($pid, 'raw') : '',
                    ];
                }
            }

            // 2b. Inspect regular pages, blog posts, and projects built with Elementor
            $contentPostsSql = $wpdb->prepare(
                "SELECT DISTINCT p.ID, p.post_title, p.post_name, p.post_type,
                        pm_mode.meta_value AS edit_mode,
                        pm_tpl.meta_value AS page_template
                 FROM {$wpdb->posts} p
                 LEFT JOIN {$wpdb->postmeta} pm_mode
                     ON pm_mode.post_id = p.ID AND pm_mode.meta_key = %s
                 LEFT JOIN {$wpdb->postmeta} pm_tpl
                     ON pm_tpl.post_id = p.ID AND pm_tpl.meta_key = %s
                 WHERE p.post_type IN ('page', 'post', 'projects')
                   AND p.post_status IN ('publish', 'draft', 'pending', 'private')
                   AND (
                       pm_mode.meta_value = %s
                       OR pm_tpl.meta_value IN ('elementor_header_footer', 'elementor_canvas')
                   )
                 ORDER BY p.ID ASC",
                '_elementor_edit_mode',
                '_wp_page_template',
                'builder'
            );

            $contentRows = $wpdb->get_results($contentPostsSql, ARRAY_A);
            if (is_array($contentRows)) {
                $typeLabels = [
                    'page'     => __('برگه', 'erfansanat'),
                    'post'     => __('نوشته', 'erfansanat'),
                    'projects' => __('پروژه', 'erfansanat'),
                ];
                foreach ($contentRows as $row) {
                    $pid = (int) ($row['ID'] ?? 0);
                    if ($pid <= 0 || isset($stalePages[$pid])) {
                        continue;
                    }
                    $pt  = (string) ($row['post_type'] ?? 'page');
                    $tpl = (string) ($row['page_template'] ?? '');
                    $staleContentPosts[] = [
                        'ID'              => $pid,
                        'post_title'      => (string) ($row['post_title'] ?? ''),
                        'post_name'       => (string) ($row['post_name'] ?? ''),
                        'post_type'       => $pt,
                        'post_type_label' => $typeLabels[$pt] ?? $pt,
                        'template'        => $tpl !== '' ? $tpl : 'default',
                        'edit_mode'       => (string) ($row['edit_mode'] ?? ''),
                        'edit_url'        => function_exists('get_edit_post_link') ? (string) get_edit_post_link($pid, 'raw') : '',
                    ];
                }
            }
        }

        // 3. Inspect legacy Elementor Pro Theme Builder conditions & EHF/Jet header-footer templates
        $seenTbIds = [];
        if (function_exists('get_option')) {
            $tbConditions = get_option('elementor_pro_theme_builder_conditions', []);
            if (is_array($tbConditions)) {
                foreach ($tbConditions as $location => $templates) {
                    if (!is_array($templates) || empty($templates)) {
                        continue;
                    }
                    $locKey = (string) $location;
                    foreach ($templates as $tplId => $conditions) {
                        $tplId = (int) $tplId;
                        if ($tplId <= 0) {
                            continue;
                        }
                        $post = function_exists('get_post') ? get_post($tplId) : null;
                        if (!$post || $post->post_type !== 'elementor_library' || $post->post_status !== 'publish') {
                            continue;
                        }
                        $legacyTbConditions[$locKey][] = [
                            'id'         => $tplId,
                            'title'      => (string) $post->post_title,
                            'conditions' => is_array($conditions) ? array_values(array_map('strval', $conditions)) : [],
                            'source'     => 'theme_builder',
                            'edit_url'   => function_exists('get_edit_post_link') ? (string) get_edit_post_link($tplId, 'raw') : '',
                        ];
                        $seenTbIds[$tplId] = true;
                        $tbTemplatesCount++;
                    }
                }
            }
        }

        if ($hasDb) {
            $ehfSql = $wpdb->prepare(
                "SELECT p.ID, p.post_title, p.post_type, pm_type.meta_value AS ehf_type
                 FROM {$wpdb->posts} p
                 LEFT JOIN {$wpdb->postmeta} pm_type
                     ON pm_type.post_id = p.ID AND pm_type.meta_key = %s
                 WHERE p.post_type IN ('elementor-hf', 'jet-theme-core')
                   AND p.post_status = %s
                 ORDER BY p.ID ASC",
                '_ehf_template_type',
                'publish'
            );
            $ehfRows = $wpdb->get_results($ehfSql, ARRAY_A);
            if (is_array($ehfRows)) {
                foreach ($ehfRows as $row) {
                    $tplId = (int) ($row['ID'] ?? 0);
                    if ($tplId <= 0 || isset($seenTbIds[$tplId])) {
                        continue;
                    }
                    $pt     = (string) ($row['post_type'] ?? 'elementor-hf');
                    $locKey = !empty($row['ehf_type']) ? (string) $row['ehf_type'] : $pt;
                    $legacyTbConditions[$locKey][] = [
                        'id'         => $tplId,
                        'title'      => (string) ($row['post_title'] ?? ''),
                        'conditions' => [$pt],
                        'source'     => 'post_type',
                        'edit_url'   => function_exists('get_edit_post_link') ? (string) get_edit_post_link($tplId, 'raw') : '',
                    ];
                    $seenTbIds[$tplId] = true;
                    $tbTemplatesCount++;
                }
            }
        }

        $stalePagesList        = array_values($stalePages);
        $stalePagesCount       = count($stalePagesList);
        $staleProdsCount       = count($staleProducts);
        $staleContentPostsCount = count($staleContentPosts);
        $hasConflicts          = ($stalePagesCount > 0 || $staleProdsCount > 0 || $staleContentPostsCount > 0 || $tbTemplatesCount > 0);

        return [
            'stale_pages'          => $stalePagesList,
            'stale_products'       => $staleProducts,
            'stale_content_posts'  => $staleContentPosts,
            'legacy_tb_conditions' => $legacyTbConditions,
            'summary'              => [
                'stale_pages_count'         => $stalePagesCount,
                'stale_products_count'      => $staleProdsCount,
                'stale_content_posts_count' => $staleContentPostsCount,
                'tb_templates_count'        => $tbTemplatesCount,
                'has_conflicts'             => $hasConflicts,
            ],
        ];
    }

    /**
     * Return cached legacy DB diagnostics (10-minute transient) to avoid running
     * 4 posts×postmeta JOIN scans on every wp-admin / es-options render.
     *
     * @return array<string, mixed>
     */
    public static function getCachedLegacyDbDiagnostics(bool $forceRefresh = false): array {
        $cacheKey = 'es_elementor_legacy_diag_v1';
        if (!$forceRefresh && function_exists('get_transient')) {
            $cached = get_transient($cacheKey);
            if (is_array($cached) && isset($cached['summary'])) {
                return $cached;
            }
        }

        $diag = self::getLegacyDbDiagnostics();
        if (function_exists('set_transient')) {
            set_transient($cacheKey, $diag, 10 * MINUTE_IN_SECONDS);
        }

        return $diag;
    }

    /**
     * Clear the cached Elementor legacy DB diagnostic transient.
     */
    public static function clearLegacyDbDiagnosticsCache(): void {
        if (function_exists('delete_transient')) {
            delete_transient('es_elementor_legacy_diag_v1');
        }
    }

    /**
     * Render non-destructive WP Admin diagnostic notice when Elementor is active
     * and legacy DB conflicts are detected.
     */
    public function renderAdminDiagnosticsNotice(): void {
        if (!function_exists('current_user_can') || !current_user_can('manage_options')) {
            return;
        }
        if (!function_exists('es_is_elementor_active') || !es_is_elementor_active()) {
            return;
        }
        if (function_exists('es_is_on') && !es_is_on('elementor_show_legacy_diagnostics', true)) {
            return;
        }

        $userId = function_exists('get_current_user_id') ? (int) get_current_user_id() : 0;
        if ($userId > 0 && function_exists('get_user_meta') && get_user_meta($userId, 'es_elementor_diag_dismissed', true)) {
            return;
        }

        $diag = self::getCachedLegacyDbDiagnostics();

        $summary = $diag['summary'];
        if (empty($summary['has_conflicts'])) {
            return;
        }

        $diagUrl = admin_url('admin.php?page=es-options&tab=more_settings#es-elementor-diagnostics');
        $nonce   = wp_create_nonce('es_dismiss_elementor_diag');

        $parts = [];
        if ($summary['stale_pages_count'] > 0) {
            $parts[] = sprintf(__('%d برگه اختصاصی با متادیتای قدیمی المنتور', 'erfansanat'), $summary['stale_pages_count']);
        }
        if ($summary['stale_products_count'] > 0) {
            $parts[] = sprintf(__('%d محصول با تنظیمات المنتور', 'erfansanat'), $summary['stale_products_count']);
        }
        if (!empty($summary['stale_content_posts_count'])) {
            $parts[] = sprintf(__('%d برگه/نوشته/پروژه با محتوای المنتور', 'erfansanat'), (int) $summary['stale_content_posts_count']);
        }
        if ($summary['tb_templates_count'] > 0) {
            $parts[] = sprintf(__('%d شرط فعال Theme Builder', 'erfansanat'), $summary['tb_templates_count']);
        }
        ?>
        <div id="es-elementor-diag-notice" class="notice notice-warning is-dismissible" data-nonce="<?php echo esc_attr($nonce); ?>">
            <p>
                <strong><?php esc_html_e('گزارش سازگاری المنتور (قالب عرفان صنعت):', 'erfansanat'); ?></strong>
                <?php echo esc_html(implode('، ', $parts)); ?>
                <?php esc_html_e('در دیتابیس شناسایی شد. هیچ داده‌ای به صورت خودکار حذف نشده و حالت محافظت غیرتخریبی فعال است.', 'erfansanat'); ?>
                <a href="<?php echo esc_url($diagUrl); ?>" style="margin-inline-start: 8px; font-weight: 700;">
                    <?php esc_html_e('مشاهده جزئیات و تنظیمات سازگاری', 'erfansanat'); ?>
                </a>
            </p>
        </div>
        <script>
        (function(){
            var notice = document.getElementById('es-elementor-diag-notice');
            if (!notice || typeof ajaxurl === 'undefined') { return; }
            notice.addEventListener('click', function(e) {
                if (e.target && e.target.classList && e.target.classList.contains('notice-dismiss')) {
                    var data = new URLSearchParams();
                    data.append('action', 'es_dismiss_elementor_diag');
                    data.append('nonce', notice.getAttribute('data-nonce') || '');
                    fetch(ajaxurl, { method: 'POST', credentials: 'same-origin', body: data });
                }
            });
        })();
        </script>
        <?php
    }

    /**
     * AJAX handler to dismiss the Elementor legacy DB diagnostic notice per user.
     */
    public function handleAjaxDismissNotice(): void {
        if (!function_exists('current_user_can') || !current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('دسترسی غیرمجاز.', 'erfansanat')], 403);
            return;
        }

        check_ajax_referer('es_dismiss_elementor_diag', 'nonce');

        $userId = function_exists('get_current_user_id') ? (int) get_current_user_id() : 0;
        if ($userId > 0 && function_exists('update_user_meta')) {
            update_user_meta($userId, 'es_elementor_diag_dismissed', '1');
        }

        wp_send_json_success();
    }

    /**
     * Public helper so Theme::filterHeaderBodyClasses() respects managed-page protection.
     */
    public static function isProtectedManagedPage(): bool {
        if (function_exists('es_is_on') && !es_is_on('elementor_protect_managed_pages', true)) {
            return false;
        }
        $inst = self::$instance ?? new self();
        $ctx  = $inst->getManagedPageContext();
        return !empty($ctx['managed']);
    }

    /**
     * Determine whether the current request is a theme-managed page that must be
     * protected from stale _elementor_edit_mode or legacy Theme Builder single/archive overrides.
     *
     * @return array{managed: bool, type: string, template: string}
     */
    private function getManagedPageContext(): array {
        if (function_exists('es_is_elementor_preview') && es_is_elementor_preview()) {
            return ['managed' => false, 'type' => '', 'template' => ''];
        }

        if (function_exists('is_front_page') && is_front_page()) {
            return ['managed' => true, 'type' => 'front_page', 'template' => 'front-page.php'];
        }

        if (
            (function_exists('is_cart') && is_cart())
            || (function_exists('is_checkout') && is_checkout())
            || (function_exists('is_account_page') && is_account_page())
        ) {
            return ['managed' => true, 'type' => 'wc_core', 'template' => 'page.php'];
        }

        if (function_exists('is_page') && is_page()) {
            $postId = function_exists('get_queried_object_id') ? (int) get_queried_object_id() : 0;
            if ($postId > 0) {
                $assignedTpl = function_exists('get_post_meta') ? (string) get_post_meta($postId, '_wp_page_template', true) : '';
                if (
                    $assignedTpl !== ''
                    && str_starts_with($assignedTpl, 'page-templates/')
                    && function_exists('get_theme_file_path')
                    && file_exists(get_theme_file_path($assignedTpl))
                ) {
                    return ['managed' => true, 'type' => 'custom_template', 'template' => $assignedTpl];
                }

                $slug = function_exists('get_post_field') ? (string) get_post_field('post_name', $postId) : '';
                if ($slug === 'about') {
                    return ['managed' => true, 'type' => 'slug_template', 'template' => 'page-about.php'];
                }
                if ($slug === 'licenses-and-honors') {
                    return ['managed' => true, 'type' => 'slug_template', 'template' => 'page-licenses-and-honors.php'];
                }
                if ($slug === 'faq') {
                    return ['managed' => true, 'type' => 'slug_template', 'template' => 'page-faq.php'];
                }
                if ($slug === 'recruitment') {
                    return ['managed' => true, 'type' => 'slug_template', 'template' => 'page-recruitment.php'];
                }
            }
        }

        return ['managed' => false, 'type' => '', 'template' => ''];
    }

    /**
     * Prevent legacy Theme Builder 'single' or 'archive' conditions from overriding
     * theme-managed pages when elementor_protect_managed_pages is enabled.
     *
     * @param bool   $needOverride
     * @param string $location
     */
    public function guardManagedPagesOverride(bool $needOverride, string $location = ''): bool {
        if (!$needOverride) {
            return false;
        }
        if (function_exists('es_is_on') && !es_is_on('elementor_protect_managed_pages', true)) {
            return $needOverride;
        }
        if (!in_array($location, ['single', 'archive'], true)) {
            return $needOverride;
        }

        $ctx = $this->getManagedPageContext();
        if ($ctx['managed']) {
            return false;
        }

        return $needOverride;
    }

    /**
     * Non-destructively restore theme template on managed pages if Elementor replaced
     * $template with its header-footer.php or canvas.php page-template wrapper.
     */
    public function restoreManagedPageTemplate(string $template): string {
        if (function_exists('es_is_on') && !es_is_on('elementor_protect_managed_pages', true)) {
            return $template;
        }

        $ctx = $this->getManagedPageContext();
        if (!$ctx['managed']) {
            return $template;
        }

        $normalized = str_replace('\\', '/', $template);
        $isElementorTemplate = str_contains($normalized, '/modules/page-templates/templates/');
        if (!$isElementorTemplate) {
            return $template;
        }

        if ($ctx['type'] === 'front_page' && function_exists('get_front_page_template')) {
            $frontTpl = get_front_page_template();
            if (is_string($frontTpl) && $frontTpl !== '') {
                return $frontTpl;
            }
        }

        if (function_exists('locate_template')) {
            $candidates = array_values(array_unique([$ctx['template'], 'page.php', 'singular.php', 'index.php']));
            $located    = locate_template($candidates);
            if (is_string($located) && $located !== '') {
                return $located;
            }
        }

        return $template;
    }

    /**
     * Detach Elementor's the_content replacement on theme-managed pages when
     * stale _elementor_edit_mode='builder' exists in the DB.
     */
    public function guardManagedPageContentFilter(): void {
        if (function_exists('es_is_on') && !es_is_on('elementor_protect_managed_pages', true)) {
            return;
        }

        $ctx = $this->getManagedPageContext();
        if (!$ctx['managed']) {
            return;
        }

        if (
            class_exists('\Elementor\Plugin', false)
            && isset(\Elementor\Plugin::$instance->frontend)
            && is_object(\Elementor\Plugin::$instance->frontend)
        ) {
            $frontend = \Elementor\Plugin::$instance->frontend;
            $priority = has_filter('the_content', [$frontend, 'apply_builder_in_content']);
            if ($priority !== false) {
                remove_filter('the_content', [$frontend, 'apply_builder_in_content'], (int) $priority);
            }
        }
    }
}
