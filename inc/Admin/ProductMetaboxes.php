<?php
/**
 * Dedicated Product Metaboxes compatible with existing JetEngine database keys.
 *
 * @package ErfanSanat\Theme\Admin
 */

namespace ErfanSanat\Theme\Admin;

defined('ABSPATH') || exit;

class ProductMetaboxes {

    public const NONCE_ACTION = 'erfansanat_product_metabox_save';
    public const NONCE_NAME   = 'erfansanat_product_nonce';

    /**
     * One-shot migration guards and backups.
     */
    public const OPTION_GALLERY_MIGRATED = 'es_pmb_gallery_migrated';
    public const OPTION_GALLERY_BACKUP   = 'es_pmb_gallery_backup';
    public const OPTION_SALE_BACKFILLED  = 'es_pmb_true_sale_backfilled';
    public const OPTION_SALE_BACKUP      = 'es_pmb_true_sale_backup';

    /**
     * Public contract of permitted scalar meta keys (documentation only).
     *
     * Runtime source of truth is self::scalarFields(); `galerry_produ` was
     * retired once the legacy gallery was merged into the WooCommerce gallery.
     */
    public const ALLOWED_SCALAR_KEYS = [
        'zireonvan',
        'hero_lead',
        'factory_feature',
        'english_titl',
        'true_sale',
        'before-sale-c',
        'gs1_id',
        'national_code',
        'hs_id',
        'isic_id',
        'cpc_id',
        'product_id',
        'product-catalog-file',
        'product-install-guide',
        'project-ids',
        'usage_countr',
    ];

    /**
     * Public contract of permitted repeater meta keys (documentation only).
     */
    public const ALLOWED_REPEATER_KEYS = [
        'product-feature2_copy',
        'product-feature',
        'usage_product',
        'faq',
    ];

    /**
     * Initialize metaboxes.
     */
    public static function init(): void {
        $instance = new self();
        $instance->registerHooks();
    }

    /**
     * Register WordPress hooks.
     */
    public function registerHooks(): void {
        add_action('add_meta_boxes', [$this, 'registerMetaboxes']);
        add_action('admin_enqueue_scripts', [$this, 'enqueueAdminAssets']);
        add_action('save_post_product', [$this, 'saveProductMeta']);
        add_action('admin_notices', [$this, 'renderDroppedRowsNotice']);
        add_action('woocommerce_product_options_general_product_data', [$this, 'renderWarrantyDaysField']);
        add_action('woocommerce_process_product_meta', [$this, 'saveWarrantyDays']);
    }

    /**
     * #12: per-product warranty length (days) for MerchantReturnPolicy; empty = theme default.
     */
    public function renderWarrantyDaysField(): void {
        global $post;
        woocommerce_wp_text_input([
            'id'                => '_es_warranty_days',
            'label'             => __('مدت گارانتی این محصول (روز)', 'erfansanat'),
            'description'       => __('خالی = مقدار پیش‌فرض قالب', 'erfansanat'),
            'desc_tip'          => true,
            'type'              => 'number',
            'value'             => (string) get_post_meta((int) ($post->ID ?? 0), '_es_warranty_days', true),
            'custom_attributes' => ['min' => '0', 'step' => '1'],
        ]);
    }

    /**
     * Save `_es_warranty_days` behind WooCommerce's product meta nonce and edit_post.
     */
    public function saveWarrantyDays(int $postId): void {
        $nonce = isset($_POST['woocommerce_meta_nonce']) ? sanitize_text_field(wp_unslash((string) $_POST['woocommerce_meta_nonce'])) : '';
        if (!wp_verify_nonce($nonce, 'woocommerce_save_data') || !current_user_can('edit_post', $postId) || !isset($_POST['_es_warranty_days'])) {
            return;
        }
        $days = trim(sanitize_text_field(wp_unslash((string) $_POST['_es_warranty_days'])));
        if ($days === '') {
            delete_post_meta($postId, '_es_warranty_days');
            return;
        }
        update_post_meta($postId, '_es_warranty_days', absint($days));
    }

    /**
     * Tell the editor when half-filled repeater rows were not stored (PMB-02).
     */
    public function renderDroppedRowsNotice(): void {
        $screen = function_exists('get_current_screen') ? get_current_screen() : null;
        if (!$screen || $screen->post_type !== 'product') {
            return;
        }

        $key     = 'es_pmb_dropped_rows_' . get_current_user_id();
        $dropped = (int) get_transient($key);
        if ($dropped < 1) {
            return;
        }

        delete_transient($key);

        printf(
            '<div class="notice notice-warning is-dismissible"><p>%s</p></div>',
            esc_html(sprintf(
                /* translators: %d: number of incomplete repeater rows */
                __('%d ردیف ناقص بود؛ تغییرات فهرست مربوط ذخیره نشد. همه ستون‌ها را پر کنید و دوباره ذخیره کنید.', 'erfansanat'),
                $dropped
            ))
        );
    }

    /**
     * Enqueue scoped CSS/JS plus the media library on product edit screens only.
     */
    public function enqueueAdminAssets(string $hook): void {
        if (!in_array($hook, ['post.php', 'post-new.php'], true)) {
            return;
        }

        $screen = function_exists('get_current_screen') ? get_current_screen() : null;
        if (!$screen || $screen->post_type !== 'product') {
            return;
        }

        wp_enqueue_media();

        $fallback = function_exists('es_theme_version') ? es_theme_version() : (defined('ERFAN_SANAT_VERSION') ? ERFAN_SANAT_VERSION : '2.7.8');

        // Reuse the theme's canonical Vazirmatn declarations (same handle as AssetManager::enqueueFrontAssets).
        $fontsAsset = ThemeOptions::resolveAdminAsset('assets/css/fonts.css', $fallback);
        wp_enqueue_style('erfansanat-fonts', $fontsAsset['uri'], [], $fontsAsset['ver']);

        $cssAsset = ThemeOptions::resolveAdminAsset('assets/css/admin-product-metabox.css', $fallback);
        wp_enqueue_style('es-admin-product-metabox', $cssAsset['uri'], ['erfansanat-fonts'], $cssAsset['ver']);

        $jsAsset = ThemeOptions::resolveAdminAsset('assets/js/admin-product-metabox.js', $fallback);
        wp_enqueue_script('es-admin-product-metabox', $jsAsset['uri'], [], $jsAsset['ver'], true);

        global $post;
        $productId   = ($post instanceof \WP_Post) ? (int) $post->ID : 0;
        $purchasable = $productId > 0 ? self::isSaleEnabled($productId) : false;
        $note        = $purchasable ? __('در فروشگاه: قابل خرید', 'erfansanat') : __('در فروشگاه: استعلامی', 'erfansanat');

        wp_localize_script('es-admin-product-metabox', 'esPmbData', [
            'sale' => [
                'labels'  => [
                    'true'  => __('فعال — خرید آنلاین', 'erfansanat'),
                    'false' => __('غیرفعال — فقط استعلام قیمت', 'erfansanat'),
                    ''      => __('خودکار — بر اساس ووکامرس', 'erfansanat'),
                ],
                'notes'   => [
                    'true'  => __('در فروشگاه: قابل خرید', 'erfansanat'),
                    'false' => __('در فروشگاه: استعلامی', 'erfansanat'),
                    ''      => $note,
                ],
                'noPrice' => __('قیمت ثبت نشده است؛ در حالت فعال دکمه خرید بدون قیمت نمایش داده می‌شود.', 'erfansanat'),
            ],
            'i18n' => [
                'row'          => __('ردیف %s', 'erfansanat'),
                'moveUp'       => __('انتقال ردیف به بالا', 'erfansanat'),
                'moveDown'     => __('انتقال ردیف به پایین', 'erfansanat'),
                'selectAll'    => __('انتخاب همه نتایج', 'erfansanat'),
                'clear'        => __('پاک کردن انتخاب', 'erfansanat'),
                'copied'       => __('کپی شد', 'erfansanat'),
                'copyKey'      => __('کپی کلید متا', 'erfansanat'),
                'keysShow'     => __('نمایش کلیدهای متا', 'erfansanat'),
                'keysHide'     => __('پنهان کردن کلیدهای متا', 'erfansanat'),
                'dirty'        => __('تغییرات ذخیره‌نشده', 'erfansanat'),
                'warnNational' => __('کد ملی کالا باید ۱۳ رقم باشد (یا «0» برای ثبت‌نشده).', 'erfansanat'),
                'warnGs1'      => __('کد GS1 معمولاً ۸ تا ۱۴ رقم است.', 'erfansanat'),
                'warnUrl'      => __('نشانی معتبر نیست؛ باید با http یا https شروع شود.', 'erfansanat'),
                'picked'       => __('%s مورد انتخاب شده', 'erfansanat'),
                'open'         => __('مشاهده فایل', 'erfansanat'),
            ],
        ]);
    }

    /**
     * Register meta boxes on product edit screen.
     */
    public function registerMetaboxes(): void {
        add_meta_box(
            'erfansanat_product_details',
            __('مشخصات تخصصی و اطلاعات تکمیلی محصول (عرفان صنعت)', 'erfansanat'),
            [$this, 'renderMetaboxView'],
            'product',
            'normal',
            'high'
        );
    }

    /**
     * Decode meta value safely without allowing arbitrary object deserialization.
     *
     * @param mixed $raw
     * @return mixed
     */
    public static function decodeMeta(mixed $raw): mixed {
        if (is_array($raw)) {
            return $raw;
        }

        if (is_string($raw)) {
            $trimmed = trim($raw);
            if ($trimmed === '') {
                return [];
            }

            if (is_serialized($raw)) {
                $unserialized = @unserialize($raw, ['allowed_classes' => false]);
                if (is_array($unserialized)) {
                    return $unserialized;
                }
                return [];
            }

            $decoded = json_decode($raw, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return $decoded;
            }
        }

        return $raw;
    }

    /**
     * Explicit admin sale mode.
     *
     * @return string 'true' (online sale), 'false' (inquiry only) or '' (inherit).
     */
    public static function saleMode(int $productId): string {
        $raw = get_post_meta($productId, 'true_sale', true);
        if (is_array($raw)) {
            $raw = reset($raw);
        }

        $value = strtolower(trim((string) $raw));
        if (in_array($value, ['true', '1', 'yes', 'on'], true)) {
            return 'true';
        }
        if (in_array($value, ['false', '0', 'no', 'off'], true)) {
            return 'false';
        }

        return '';
    }

    /**
     * Single source of truth for "can this product be bought online?".
     *
     * Inherit mode falls back to WooCommerce purchasability, matching the
     * historical behaviour of the storefront, SEO and filter layers.
     */
    public static function isSaleEnabled(int $productId, ?object $product = null): bool {
        $mode = self::saleMode($productId);
        if ($mode === 'true') {
            // An explicit "sell online" still needs a price to sell at.
            $product ??= function_exists('wc_get_product') ? wc_get_product($productId) : null;
            if (is_object($product) && method_exists($product, 'get_price')) {
                $price = $product->get_price();
                return $price !== '' && $price !== null && (float) $price > 0;
            }
            return true;
        }
        if ($mode === 'false') {
            return false;
        }

        return self::woocommercePurchasable($productId, $product);
    }

    /**
     * Effective mode used for backfill, schema and filters: an explicit admin
     * choice always wins, otherwise the real WooCommerce state decides.
     *
     * @return string 'true' or 'false' (never '').
     */
    public static function effectiveSaleMode(int $productId): string {
        $mode = self::saleMode($productId);
        if ($mode !== '') {
            return $mode;
        }

        return self::woocommercePurchasable($productId) ? 'true' : 'false';
    }

    /**
     * WooCommerce purchasability for the inherit mode. A missing product (or a
     * store without WooCommerce) is inquiry-only, never an online offer.
     */
    private static function woocommercePurchasable(int $productId, ?object $product = null): bool {
        $product ??= function_exists('wc_get_product') ? wc_get_product($productId) : null;
        if (!$product || !method_exists($product, 'is_purchasable')) {
            return false;
        }

        if (!(bool) $product->is_purchasable()) {
            return false;
        }

        // Exclude zero-price products from the automatic online-sale mode.
        if (method_exists($product, 'get_price')) {
            $price = $product->get_price();
            if ($price === '' || $price === null || (float) $price <= 0) {
                return false;
            }
        }

        return true;
    }

    /**
     * Tabs shown in the metabox.
     *
     * @return array<string, array{label: string, icon: string}>
     */
    public static function tabs(): array {
        return [
            'commercial' => [
                'label' => __('عناوین و فروش', 'erfansanat'),
                'icon'  => 'dashicons-tag',
            ],
            'industrial' => [
                'label' => __('شناسه‌های صنعتی', 'erfansanat'),
                'icon'  => 'dashicons-barcode',
            ],
            'gallery'    => [
                'label' => __('کاتالوگ و گالری', 'erfansanat'),
                'icon'  => 'dashicons-format-gallery',
            ],
            'specs'      => [
                'label' => __('مشخصات فنی', 'erfansanat'),
                'icon'  => 'dashicons-editor-ul',
            ],
            'relations'  => [
                'label' => __('روابط و پروژه‌ها', 'erfansanat'),
                'icon'  => 'dashicons-networking',
            ],
            'faq'        => [
                'label' => __('سوالات متداول', 'erfansanat'),
                'icon'  => 'dashicons-editor-help',
            ],
        ];
    }

    /**
     * Section layout of every tab: the metabox renders one fieldset per
     * section, in this order. Keys missing here still render in a fallback
     * group, so adding a descriptor can never hide a field.
     *
     * @return array<string, array<string, array<string, mixed>>>
     */
    public static function sections(): array {
        return [
            'commercial' => [
                'titles' => [
                    'title'  => __('نام و متن معرفی', 'erfansanat'),
                    'desc'   => __('متن‌هایی که در هیرو صفحه محصول، کارت محصول و نتایج جست‌وجو دیده می‌شوند.', 'erfansanat'),
                    'fields' => ['zireonvan', 'english_titl', 'hero_lead'],
                ],
                'sale'   => [
                    'title'  => __('وضعیت فروش', 'erfansanat'),
                    'desc'   => __('تعیین می‌کند در فروشگاه دکمه «افزودن به سبد» نمایش داده شود یا فقط استعلام قیمت.', 'erfansanat'),
                    'fields' => ['true_sale', 'before-sale-c', 'factory_feature'],
                ],
            ],
            'industrial' => [
                'codes' => [
                    'title'  => __('کدهای استاندارد و شناسه‌ها', 'erfansanat'),
                    'desc'   => __('این کدها در داده ساختاریافته، فیلترها و نقشه سایت استفاده می‌شوند. اعداد را با ارقام انگلیسی وارد کنید.', 'erfansanat'),
                    'fields' => ['gs1_id', 'national_code', 'hs_id', 'isic_id', 'cpc_id', 'product_id'],
                ],
            ],
            'gallery' => [
                'files' => [
                    'title'  => __('فایل‌های دانلودی', 'erfansanat'),
                    'desc'   => __('فایل‌های PDF که در صفحه محصول به‌عنوان کاتالوگ و دستورالعمل نصب نمایش داده می‌شوند.', 'erfansanat'),
                    'fields' => ['product-catalog-file', 'product-install-guide'],
                ],
            ],
            'specs' => [
                'specs' => [
                    'title'     => __('جدول مشخصات فنی', 'erfansanat'),
                    'desc'      => __('ردیف‌های جدول مشخصات و فهرست کاربردها در صفحه محصول.', 'erfansanat'),
                    'fields'    => [],
                    'repeaters' => ['product-feature2_copy', 'product-feature', 'usage_product'],
                ],
            ],
            'relations' => [
                'relations' => [
                    'title'  => __('پروژه‌ها و زمینه‌های کاربرد', 'erfansanat'),
                    'desc'   => __('ارتباط این محصول با پروژه‌های اجراشده و دسته‌بندی کاربرد آن.', 'erfansanat'),
                    'fields' => ['project-ids', 'usage_countr'],
                ],
            ],
            'faq' => [
                'faq' => [
                    'title'     => __('پرسش و پاسخ‌های متداول', 'erfansanat'),
                    'desc'      => __('پرسش‌ها در برگه محصول و در داده ساختاریافته FAQ نمایش داده می‌شوند.', 'erfansanat'),
                    'fields'    => [],
                    'repeaters' => ['faq'],
                ],
            ],
        ];
    }

    /**
     * Presentation hints per scalar key: column width, soft character counter
     * and soft (non-blocking) validation rule.
     *
     * @return array<string, array{width?: string, counter?: int, min?: int, validate?: string}>
     */
    public static function uiHints(): array {
        return [
            'zireonvan'             => ['width' => 'half', 'counter' => 70],
            'english_titl'          => ['width' => 'half', 'counter' => 70],
            'hero_lead'             => ['width' => 'full', 'counter' => 160, 'min' => 60],
            'factory_feature'       => ['width' => 'full', 'counter' => 90],
            'true_sale'             => ['width' => 'full'],
            'before-sale-c'         => ['width' => 'full', 'counter' => 160],
            'gs1_id'                => ['width' => 'third', 'validate' => 'gs1'],
            'national_code'         => ['width' => 'third', 'validate' => 'national'],
            'hs_id'                 => ['width' => 'third'],
            'isic_id'               => ['width' => 'third'],
            'cpc_id'                => ['width' => 'third'],
            'product_id'            => ['width' => 'third'],
            'product-catalog-file'  => ['width' => 'full', 'validate' => 'url'],
            'product-install-guide' => ['width' => 'full', 'validate' => 'url'],
            'project-ids'           => ['width' => 'full'],
            'usage_countr'          => ['width' => 'full'],
        ];
    }

    /**
     * Filled/total indicators per tab, used by the tab badges.
     *
     * @param array{scalar: array<string, mixed>, repeaters: array<string, array<int, array<string, mixed>>>} $values
     * @return array<string, array{filled: int, total: int}>
     */
    public static function tabCounts(array $values): array {
        $counts = [];
        foreach (self::tabs() as $slug => $tab) {
            $filled = 0;
            $total  = 0;

            foreach (self::scalarFields() as $key => $args) {
                if (($args['tab'] ?? '') !== $slug) {
                    continue;
                }
                $total++;
                $value = $values['scalar'][$key] ?? '';
                if (is_array($value) ? $value !== [] : trim((string) $value) !== '') {
                    $filled++;
                }
            }

            foreach (self::repeaters() as $key => $args) {
                if (($args['tab'] ?? '') !== $slug) {
                    continue;
                }
                $total++;
                if (!empty($values['repeaters'][$key])) {
                    $filled++;
                }
            }

            $counts[$slug] = ['filled' => $filled, 'total' => $total];
        }

        return $counts;
    }

    /**
     * Open one section wrapper inside a tab panel.
     *
     * @param array<string, mixed> $section
     */
    private function openGroup(string $tab, string $slug, array $section): void {
        printf('<fieldset class="es-pmb-group" data-es-pmb-section="%s">', esc_attr($slug));
        echo '<legend class="es-pmb-group__head">';
        printf('<span class="es-pmb-group__title">%s</span>', esc_html((string) ($section['title'] ?? '')));
        if (!empty($section['desc'])) {
            printf('<span class="es-pmb-group__desc">%s</span>', esc_html((string) $section['desc']));
        }
        echo '</legend>';
        echo '<div class="es-pmb-fields">';
    }

    /**
     * Field descriptors for every scalar meta key (single source of truth).
     *
     * @return array<string, array<string, mixed>>
     */
    public static function scalarFields(): array {
        return [
            'zireonvan' => [
                'label'       => __('زیرعنوان فارسی محصول', 'erfansanat'),
                'tab'         => 'commercial',
                'control'     => 'text',
                'sanitize'    => 'text',
                'placeholder' => __('مثال: چراغ خیابانی LED ۱۰۰ وات با لنز SMD', 'erfansanat'),
                'desc'        => __('زیرعنوان کوتاه زیر نام محصول؛ در هیرو و کارت‌ها هم استفاده می‌شود.', 'erfansanat'),
            ],
            'factory_feature' => [
                'label'       => __('ویژگی فوتر کارت محصول', 'erfansanat'),
                'tab'         => 'commercial',
                'control'     => 'text',
                'sanitize'    => 'text',
                'placeholder' => __('مثال: تولید کارخانه با عایق‌بندی تزریق مستقیم پلیمری', 'erfansanat'),
                'desc'        => __('اگر خالی باشد، کارت محصول متن پیش‌فرض قالب را نشان می‌دهد.', 'erfansanat'),
            ],
            'english_titl' => [
                'label'       => __('عنوان انگلیسی محصول', 'erfansanat'),
                'tab'         => 'commercial',
                'control'     => 'text',
                'sanitize'    => 'text',
                'dir'         => 'ltr',
                'placeholder' => 'Example: 100W LED Street Light',
                'desc'        => __('برای نمایش در پنل انگلیسی و داده‌های ساختاریافته.', 'erfansanat'),
            ],
            'hero_lead' => [
                'label'       => __('متن معرفی بخش هیرو', 'erfansanat'),
                'tab'         => 'commercial',
                'control'     => 'textarea',
                'sanitize'    => 'textarea',
                'rows'        => 3,
                'placeholder' => __('مثال: تولید مستقیم کارخانه با رزین صنعتی و مقاومت کامل در برابر رطوبت.', 'erfansanat'),
                'desc'        => __('در بخش بالای صفحه محصول نمایش داده می‌شود؛ اگر خالی باشد از زیرعنوان یا خلاصه محصول استفاده می‌شود.', 'erfansanat'),
            ],
            'true_sale' => [
                'label'    => __('وضعیت فروش آنلاین', 'erfansanat'),
                'tab'      => 'commercial',
                'control'  => 'segmented',
                'sanitize' => 'sale',
                'options'  => [
                    ''      => __('خودکار (ووکامرس)', 'erfansanat'),
                    'true'  => __('فعال — خرید آنلاین', 'erfansanat'),
                    'false' => __('غیرفعال — استعلام قیمت', 'erfansanat'),
                ],
                'desc'     => __('این انتخاب در دکمه خرید صفحه محصول، نشان کارت، فیلترها و داده ساختاریافته قیمت اثر می‌گذارد.', 'erfansanat'),
            ],
            'before-sale-c' => [
                'label'       => __('اطلاعیه قبل از خرید', 'erfansanat'),
                'tab'         => 'commercial',
                'control'     => 'textarea',
                'sanitize'    => 'textarea',
                'rows'        => 2,
                'placeholder' => __('مثال: زمان تحویل ۳ تا ۵ روز کاری پس از تأیید سفارش.', 'erfansanat'),
                'desc'        => __('بالای دکمه خرید در ستون کنار نمایش داده می‌شود.', 'erfansanat'),
            ],
            'gs1_id' => [
                'label'    => __('کد GS1 / GTIN', 'erfansanat'),
                'tab'      => 'industrial',
                'control'  => 'text',
                'sanitize' => 'code',
                'dir'      => 'ltr',
                'desc'     => __('شناسه جهانی کالا (بارکد). در داده ساختاریافته به‌عنوان gtin استفاده می‌شود.', 'erfansanat'),
            ],
            'national_code' => [
                'label'       => __('کد ملی کالا', 'erfansanat'),
                'tab'         => 'industrial',
                'control'     => 'text',
                'sanitize'    => 'code',
                'dir'         => 'ltr',
                'placeholder' => __('۱۳ رقم', 'erfansanat'),
                'desc'        => __('شناسه کالای ایران‌کد؛ مقدار «0» به معنی ثبت‌نشده است.', 'erfansanat'),
            ],
            'hs_id' => [
                'label'    => __('کد تعرفه گمرکی HS', 'erfansanat'),
                'tab'      => 'industrial',
                'control'  => 'text',
                'sanitize' => 'code',
                'dir'      => 'ltr',
                'desc'     => __('برای اظهارنامه گمرکی و قیمت‌گذاری صادراتی.', 'erfansanat'),
            ],
            'isic_id' => [
                'label'    => __('کد فعالیت صنعتی ISIC', 'erfansanat'),
                'tab'      => 'industrial',
                'control'  => 'text',
                'sanitize' => 'code',
                'dir'      => 'ltr',
                'desc'     => __('طبقه‌بندی استاندارد بین‌المللی فعالیت‌های اقتصادی.', 'erfansanat'),
            ],
            'cpc_id' => [
                'label'    => __('کد طبقه‌بندی CPC', 'erfansanat'),
                'tab'      => 'industrial',
                'control'  => 'text',
                'sanitize' => 'code',
                'dir'      => 'ltr',
                'desc'     => __('طبقه‌بندی مرکزی محصولات سازمان ملل.', 'erfansanat'),
            ],
            'product_id' => [
                'label'       => __('شناسه محصول', 'erfansanat'),
                'tab'         => 'industrial',
                'control'     => 'text',
                'sanitize'    => 'code',
                'dir'         => 'ltr',
                'desc'        => __('شناسه داخلی عرفان صنعت؛ در صورت خالی بودن از SKU استفاده می‌شود.', 'erfansanat'),
            ],
            'product-catalog-file' => [
                'label'    => __('فایل کاتالوگ PDF', 'erfansanat'),
                'tab'      => 'gallery',
                'control'  => 'url',
                'sanitize' => 'url',
                'dir'      => 'ltr',
                'media'    => 'application/pdf',
                'desc'     => __('دکمه «دانلود کاتالوگ» در صفحه محصول از این آدرس استفاده می‌کند.', 'erfansanat'),
            ],
            'product-install-guide' => [
                'label'    => __('فایل دستورالعمل نصب PDF', 'erfansanat'),
                'tab'      => 'gallery',
                'control'  => 'url',
                'sanitize' => 'url',
                'dir'      => 'ltr',
                'media'    => 'application/pdf',
                'desc'     => __('اگر خالی باشد، کارت «دستورالعمل نصب» از کاتالوگ اصلی استفاده می‌کند.', 'erfansanat'),
            ],
            'project-ids' => [
                'label'    => __('پروژه‌های مرتبط', 'erfansanat'),
                'tab'      => 'relations',
                'control'  => 'picker-plural',
                'entity'   => 'projects',
                'sanitize' => 'id_list',
                'desc'     => __('پروژه‌هایی که این محصول در آن‌ها اجرا شده است؛ در برگه محصول نمایش داده می‌شود.', 'erfansanat'),
            ],
            'usage_countr' => [
                'label'    => __('زمینه‌های کاربرد', 'erfansanat'),
                'tab'      => 'relations',
                'control'  => 'picker-terms',
                'entity'   => 'project_type',
                'sanitize' => 'id_list',
                'desc'     => __('دسته‌بندی کاربرد محصول بر اساس نوع پروژه.', 'erfansanat'),
            ],
        ];
    }

    /**
     * Repeater descriptors.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function repeaters(): array {
        return [
            'product-feature2_copy' => [
                'tab'       => 'specs',
                'title'     => __('ویژگی‌های کلیدی دوتایی (عنوان / مقدار)', 'erfansanat'),
                'desc'      => __('هر ردیف یک ویژگی با عنوان و مقدار است؛ در جدول مشخصات بالای صفحه محصول نمایش داده می‌شود.', 'erfansanat'),
                'add_label' => __('افزودن ویژگی', 'erfansanat'),
                'type'      => 'pair',
                'columns'   => [
                    'add-new-feature'   => [
                        'label'       => __('عنوان', 'erfansanat'),
                        'placeholder' => __('مثال: گارانتی', 'erfansanat'),
                        'control'     => 'text',
                    ],
                    'vaule_of_variable' => [
                        'label'       => __('مقدار', 'erfansanat'),
                        'placeholder' => __('مثال: ۲۴ ماهه', 'erfansanat'),
                        'control'     => 'text',
                    ],
                ],
            ],
            'product-feature' => [
                'tab'       => 'specs',
                'title'     => __('مشخصات متنی تک‌خطی', 'erfansanat'),
                'desc'      => __('فهرست مشخصات کوتاه محصول؛ هر ردیف یک جمله.', 'erfansanat'),
                'add_label' => __('افزودن مشخصه', 'erfansanat'),
                'type'      => 'single',
                'columns'   => [
                    'add-new-feature' => [
                        'label'       => __('مشخصه', 'erfansanat'),
                        'placeholder' => __('مثال: بدنه آلومینیومی با آب‌بندی IP66', 'erfansanat'),
                        'control'     => 'text',
                    ],
                ],
            ],
            'usage_product' => [
                'tab'       => 'specs',
                'title'     => __('موارد مصرف و کاربردها', 'erfansanat'),
                'desc'      => __('کاربردهای محصول؛ هر ردیف یک مورد مصرف.', 'erfansanat'),
                'add_label' => __('افزودن کاربرد', 'erfansanat'),
                'type'      => 'single',
                'columns'   => [
                    'add-new-usage' => [
                        'label'       => __('کاربرد', 'erfansanat'),
                        'placeholder' => __('مثال: روشنایی محوطه کارخانه', 'erfansanat'),
                        'control'     => 'text',
                    ],
                ],
            ],
            'faq' => [
                'tab'       => 'faq',
                'title'     => __('سوالات متداول این محصول', 'erfansanat'),
                'desc'      => __('هر ردیف شامل عنوان سوال و پاسخ کوتاه آن است؛ ترتیب نمایش را می‌توانید با دکمه‌های بالا و پایین تغییر دهید.', 'erfansanat'),
                'add_label' => __('افزودن سوال', 'erfansanat'),
                'type'      => 'faq',
                'columns'   => [
                    'name_question'   => [
                        'label'       => __('سوال', 'erfansanat'),
                        'placeholder' => __('مثال: گارانتی این محصول چند سال است؟', 'erfansanat'),
                        'control'     => 'text',
                    ],
                    'answer_question' => [
                        'label'       => __('پاسخ', 'erfansanat'),
                        'placeholder' => __('پاسخ کامل و کوتاه...', 'erfansanat'),
                        'control'     => 'textarea',
                        'rows'        => 3,
                    ],
                ],
            ],
        ];
    }
    /* ---------------------------------------------------------------------
     * Rendering
     * ------------------------------------------------------------------ */

    /**
     * Render the metabox: header, tab list and one panel per tab.
     */
    public function renderMetaboxView(\WP_Post $post): void {
        if (!current_user_can('edit_post', $post->ID)) {
            return;
        }

        wp_nonce_field(self::NONCE_ACTION, self::NONCE_NAME);

        $tabs        = self::tabs();
        $firstTab    = (string) array_key_first($tabs);
        $values      = $this->fieldValues((int) $post->ID);
        $scalarMap   = self::scalarFields();
        $repeaterMap = self::repeaters();
        $sections    = self::sections();

        echo '<div class="es-pmb" dir="rtl" data-es-pmb="1">';

        $this->renderHeader((int) $post->ID);
        $this->renderTabList($tabs, $firstTab, self::tabCounts($values));

        echo '<div class="es-pmb__panels">';

        foreach ($tabs as $slug => $tab) {
            $isActive = ($slug === $firstTab);
            printf(
                '<section class="es-pmb__panel%s" id="es-pmb-panel-%s" role="tabpanel" aria-labelledby="es-pmb-tab-%s" data-es-pmb-panel="%s">',
                $isActive ? ' is-active' : '',
                esc_attr($slug),
                esc_attr($slug),
                esc_attr($slug)
            );
            printf('<h3 class="es-pmb__panel-title">%s</h3>', esc_html((string) $tab['label']));

            $placed = [];
            foreach ($sections[$slug] ?? [] as $sectionSlug => $section) {
                $open = false;
                foreach ((array) ($section['fields'] ?? []) as $key) {
                    if (!isset($scalarMap[$key])) {
                        continue;
                    }
                    if (!$open) {
                        $this->openGroup($slug, (string) $sectionSlug, $section);
                        $open = true;
                    }
                    $placed[$key] = true;
                    $this->renderField($key, $scalarMap[$key], $values['scalar'][$key] ?? '');
                }
                $isSoloRepeater = empty($section['fields']) && count((array) ($section['repeaters'] ?? [])) === 1;
                foreach ((array) ($section['repeaters'] ?? []) as $key) {
                    if (!isset($repeaterMap[$key])) {
                        continue;
                    }
                    if (!$open) {
                        $this->openGroup($slug, (string) $sectionSlug, $section);
                        $open = true;
                    }
                    $placed[$key] = true;
                    $this->renderRepeater($key, $repeaterMap[$key], (array) ($values['repeaters'][$key] ?? []), $isSoloRepeater);
                }
                if ($open) {
                    echo '</div></fieldset>';
                }
            }

            $orphans     = [];
            $orphanRepes = [];
            foreach ($scalarMap as $key => $args) {
                if (($args['tab'] ?? '') === $slug && !isset($placed[$key])) {
                    $orphans[$key] = $args;
                }
            }
            foreach ($repeaterMap as $key => $args) {
                if (($args['tab'] ?? '') === $slug && !isset($placed[$key])) {
                    $orphanRepes[$key] = $args;
                }
            }
            if ($orphans !== [] || $orphanRepes !== []) {
                $this->openGroup($slug, 'other', ['title' => __('سایر فیلدها', 'erfansanat')]);
                foreach ($orphans as $key => $args) {
                    $this->renderField($key, $args, $values['scalar'][$key] ?? '');
                }
                foreach ($orphanRepes as $key => $args) {
                    $this->renderRepeater($key, $args, (array) ($values['repeaters'][$key] ?? []));
                }
                echo '</div></fieldset>';
            }

            if ($slug === 'gallery') {
                $this->renderGalleryHint((int) $post->ID);
            }

            echo '</section>';
        }

        echo '</div>';
        echo '<p class="es-pmb__foot">' . esc_html__('کلید متای هر فیلد به‌صورت پیش‌فرض پنهان است؛ با دکمهٔ «نمایش کلیدهای متا» در بالای همین باکس می‌توانید آن‌ها را ببینید و با یک کلیک کپی کنید تا در کوئری‌ها، فیلترها و قالب‌ها استفاده شود.', 'erfansanat') . '</p>';
        echo '</div>';
    }
    /**
     * Header with the effective sale status of the product.
     */
    private function renderHeader(int $productId): void {
        $mode      = self::saleMode($productId);
        $effective = self::isSaleEnabled($productId);

        $labels = [
            'true'  => __('فعال — خرید آنلاین', 'erfansanat'),
            'false' => __('غیرفعال — فقط استعلام قیمت', 'erfansanat'),
            ''      => __('خودکار — بر اساس ووکامرس', 'erfansanat'),
        ];
        $classes = [
            'true'  => 'is-on',
            'false' => 'is-off',
            ''      => 'is-auto',
        ];

        $note = $effective ? __('در فروشگاه: قابل خرید', 'erfansanat') : __('در فروشگاه: استعلامی', 'erfansanat');

        echo '<div class="es-pmb__head">';
        echo '<div class="es-pmb__head-main">';
        echo '<span class="es-pmb__head-icon dashicons dashicons-products" aria-hidden="true"></span>';
        echo '<div class="es-pmb__head-text">';
        echo '<p class="es-pmb__head-title">' . esc_html__('داده‌های تخصصی محصول', 'erfansanat') . '</p>';
        echo '<p class="es-pmb__head-sub">' . esc_html__('این مقادیر در صفحه محصول، کارت محصول، فیلترها، نقشه سایت و داده ساختاریافته استفاده می‌شوند.', 'erfansanat') . '</p>';
        echo '</div>';
        echo '</div>';
        echo '<div class="es-pmb__head-side">';
        printf(
            '<p class="es-pmb__badge %s" data-es-pmb-sale-badge="1" data-es-pmb-sale-mode="%s" aria-live="polite">',
            esc_attr($classes[$mode] ?? 'is-auto'),
            esc_attr($mode)
        );
        echo '<span class="es-pmb__badge-label">' . esc_html__('وضعیت فروش در فروشگاه', 'erfansanat') . '</span>';
        echo '<strong class="es-pmb__badge-value" data-es-pmb-sale-label>' . esc_html($labels[$mode] ?? $labels['']) . '</strong>';
        echo '<span class="es-pmb__badge-note" data-es-pmb-sale-note>' . esc_html($note) . '</span>';
        echo '</p>';
        printf(
            '<button type="button" class="es-pmb__keys-toggle" data-es-pmb-keys-toggle aria-pressed="false"><span class="dashicons dashicons-editor-code" aria-hidden="true"></span><span data-es-pmb-keys-text>%s</span></button>',
            esc_html__('نمایش کلیدهای متا', 'erfansanat')
        );
        echo '</div>';
        echo '</div>';
    }

    /**
     * Tab list; keyboard navigation is handled by the admin script.
     *
     * @param array<string, array{label: string, icon: string}> $tabs
     */
    private function renderTabList(array $tabs, string $active, array $counts = []): void {
        echo '<div class="es-pmb__tabs" role="tablist" aria-orientation="horizontal">';
        foreach ($tabs as $slug => $tab) {
            $isActive = ($slug === $active);
            $filled   = (int) ($counts[$slug]['filled'] ?? 0);
            $total    = (int) ($counts[$slug]['total'] ?? 0);
            printf(
                '<button type="button" class="es-pmb__tab%1$s" id="es-pmb-tab-%2$s" role="tab" aria-controls="es-pmb-panel-%2$s" aria-selected="%3$s" tabindex="%4$s" data-es-pmb-tab="%2$s"><span class="dashicons %5$s" aria-hidden="true"></span><span class="es-pmb__tab-text">%6$s</span><span class="es-pmb__tab-count%7$s" data-es-pmb-tab-count="%2$s" data-es-pmb-total="%9$d" aria-hidden="true">%8$d/%9$d</span></button>',
                $isActive ? ' is-active' : '',
                esc_attr($slug),
                $isActive ? 'true' : 'false',
                $isActive ? '0' : '-1',
                esc_attr((string) $tab['icon']),
                esc_html((string) $tab['label']),
                ($total > 0 && $filled >= $total) ? ' is-complete' : '',
                (int) $filled,
                (int) $total
            );
        }
        echo '</div>';
    }
    /**
     * Current values for every descriptor field.
     *
     * @return array{scalar: array<string, mixed>, repeaters: array<string, array<int, array<string, mixed>>>}
     */
    private function fieldValues(int $productId): array {
        $scalar = [];

        foreach (self::scalarFields() as $key => $args) {
            $raw     = get_post_meta($productId, $key, true);
            $control = (string) ($args['control'] ?? 'text');

            if ($control === 'picker-plural' || $control === 'picker-terms') {
                $scalar[$key] = $this->parseIdList($raw);
                continue;
            }

            if (is_array($raw)) {
                $raw = reset($raw);
            }
            $scalar[$key] = is_scalar($raw) ? (string) $raw : '';
        }

        $repeaters = [];
        foreach (array_keys(self::repeaters()) as $key) {
            $repeaters[$key] = $this->parseRows(get_post_meta($productId, $key, true));
        }

        return ['scalar' => $scalar, 'repeaters' => $repeaters];
    }

    /**
     * Normalize a stored repeater value into a list of row arrays.
     *
     * @return array<int, array<string, mixed>>
     */
    private function parseRows(mixed $raw): array {
        $decoded = self::decodeMeta($raw);
        if (!is_array($decoded)) {
            return [];
        }

        $rows = [];
        foreach ($decoded as $row) {
            if (is_array($row)) {
                $rows[] = $row;
                continue;
            }
            if (is_scalar($row) && trim((string) $row) !== '') {
                $rows[] = ['_value' => (string) $row];
            }
        }

        return $rows;
    }

    /**
     * Render one scalar field with label, control and description.
     *
     * @param array<string, mixed> $args
     */
    private function renderField(string $key, array $args, mixed $value): void {
        $id      = 'es-pmb-' . $key;
        $control = (string) ($args['control'] ?? 'text');
        $hints   = self::uiHints()[$key] ?? [];
        $width   = (string) ($hints['width'] ?? 'full');
        $counter = isset($hints['counter']) ? max(0, (int) $hints['counter']) : 0;
        $min     = isset($hints['min']) ? max(0, (int) $hints['min']) : 0;
        $check   = (string) ($hints['validate'] ?? '');

        printf(
            '<div class="es-pmb-field%s" data-es-pmb-field="%s"%s>',
            esc_attr(in_array($width, ['half', 'third'], true) ? ' es-pmb-field--' . $width : ''),
            esc_attr($key),
            $check !== '' ? ' data-es-pmb-validate="' . esc_attr($check) . '"' : ''
        );

        echo '<div class="es-pmb-field__head">';
        if (in_array($control, ['segmented', 'picker-terms'], true)) {
            printf('<span class="es-pmb-field__label" id="%s-label">%s</span>', esc_attr($id), esc_html((string) $args['label']));
        } else {
            printf('<label class="es-pmb-field__label" for="%s">%s</label>', esc_attr($id), esc_html((string) $args['label']));
        }
        printf('<button type="button" class="es-pmb-field__key" data-es-pmb-copy title="%s">%s<span class="screen-reader-text"> — %s</span></button>', esc_attr__('کپی کلید متا', 'erfansanat'), esc_html($key), esc_html__('کپی کلید متا', 'erfansanat'));
        if ($counter > 0) {
            printf(
                '<span class="es-pmb-field__count" data-es-pmb-count="%d" data-es-pmb-count-min="%d" aria-live="polite"></span>',
                (int) $counter,
                (int) $min
            );
        }
        echo '</div>';

        $this->renderControl($key, $args, $value);

        if (!empty($args['desc'])) {
            printf('<p class="es-pmb-field__desc" id="%s-desc">%s</p>', esc_attr($id), esc_html((string) $args['desc']));
        }

        printf('<p class="es-pmb-field__warn" data-es-pmb-warn hidden></p>');

        echo '</div>';
    }

    /**
     * Render the input control described by a field descriptor.
     *
     * @param array<string, mixed> $args
     */
    private function renderControl(string $key, array $args, mixed $value): void {
        $control = (string) ($args['control'] ?? 'text');

        if ($control === 'picker-plural' || $control === 'picker-terms') {
            $this->renderPicker($key, $args, $value);
            return;
        }

        $id     = 'es-pmb-' . $key;
        $name   = 'es_meta[' . $key . ']';
        $dir    = !empty($args['dir']) ? ' dir="' . esc_attr((string) $args['dir']) . '"' : '';
        $descId = !empty($args['desc']) ? ' aria-describedby="' . esc_attr($id . '-desc') . '"' : '';
        $place  = isset($args['placeholder']) ? ' placeholder="' . esc_attr((string) $args['placeholder']) . '"' : '';
        $text   = is_scalar($value) ? (string) $value : '';

        if ($control === 'segmented') {
            printf(
                '<div class="es-pmb-segmented" role="radiogroup" aria-labelledby="%s" data-es-pmb-segmented="%s">',
                esc_attr($id . '-label'),
                esc_attr($key)
            );
            foreach ((array) ($args['options'] ?? []) as $optionValue => $optionLabel) {
                $optionValue = (string) $optionValue;
                $isCurrent   = ($text === $optionValue);
                printf(
                    '<label class="es-pmb-segmented__item%s"><input type="radio" class="es-pmb-segmented__radio" name="%s" value="%s"%s><span class="es-pmb-segmented__text">%s</span></label>',
                    $isCurrent ? ' is-checked' : '',
                    esc_attr($name),
                    esc_attr($optionValue),
                    checked($text, $optionValue, false),
                    esc_html((string) $optionLabel)
                );
            }
            echo '</div>';
            return;
        }

        if ($control === 'select') {
            printf('<select class="es-pmb-input es-pmb-select" id="%s" name="%s"%s>', esc_attr($id), esc_attr($name), $descId); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- pre-escaped attribute fragment (built with esc_attr() or a fixed literal)
            foreach ((array) ($args['options'] ?? []) as $optionValue => $optionLabel) {
                printf(
                    '<option value="%s"%s>%s</option>',
                    esc_attr((string) $optionValue),
                    selected($text, (string) $optionValue, false),
                    esc_html((string) $optionLabel)
                );
            }
            echo '</select>';
            return;
        }

        if ($control === 'textarea') {
            printf(
                '<textarea class="es-pmb-input es-pmb-textarea" id="%s" name="%s" rows="%d"%s%s%s>%s</textarea>',
                esc_attr($id),
                esc_attr($name),
                (int) max(2, (int) ($args['rows'] ?? 3)),
                $place, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- pre-escaped attribute fragment (built with esc_attr() or a fixed literal)
                $dir, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- pre-escaped attribute fragment (built with esc_attr() or a fixed literal)
                $descId, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- pre-escaped attribute fragment (built with esc_attr() or a fixed literal)
                esc_textarea($text)
            );
            return;
        }

        if ($control === 'url' && !empty($args['media'])) {
            $this->renderMediaInput($key, $args, $text);
            return;
        }

        printf(
            '<input class="es-pmb-input" type="%s" id="%s" name="%s" value="%s"%s%s%s>',
            $control === 'url' ? 'url' : 'text',
            esc_attr($id),
            esc_attr($name),
            esc_attr($text),
            $place, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- pre-escaped attribute fragment (built with esc_attr() or a fixed literal)
            $dir, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- pre-escaped attribute fragment (built with esc_attr() or a fixed literal)
            $descId // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- pre-escaped attribute fragment (built with esc_attr() or a fixed literal)
        );
    }

    /**
     * URL field with a media library picker.
     *
     * @param array<string, mixed> $args
     */
    private function renderMediaInput(string $key, array $args, string $value): void {
        $id     = 'es-pmb-' . $key;
        $descId = !empty($args['desc']) ? ' aria-describedby="' . esc_attr($id . '-desc') . '"' : '';

        echo '<div class="es-pmb-media" data-es-pmb-media="' . esc_attr((string) $args['media']) . '">';
        printf(
            '<input class="es-pmb-input es-pmb-media__input" type="url" id="%s" name="es_meta[%s]" value="%s" dir="ltr"%s>',
            esc_attr($id),
            esc_attr($key),
            esc_attr($value),
            $descId // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- pre-escaped attribute fragment (built with esc_attr() or a fixed literal)
        );
        echo '<div class="es-pmb-media__actions">';
        printf('<button type="button" class="button es-pmb-media__pick">%s</button>', esc_html__('انتخاب از کتابخانه', 'erfansanat'));
        printf('<button type="button" class="button-link es-pmb-media__clear">%s</button>', esc_html__('پاک کردن', 'erfansanat'));
        echo '</div>';
        printf('<p class="es-pmb-media__status" data-es-pmb-media-status>%s</p>', esc_html($value === '' ? __('فایلی انتخاب نشده است.', 'erfansanat') : __('فایل انتخاب شده است.', 'erfansanat')));
        echo '</div>';
    }
    /**
     * Multi-value picker: published projects, or project_type taxonomy terms.
     *
     * @param array<string, mixed> $args
     */
    private function renderPicker(string $key, array $args, mixed $value): void {
        $ids    = is_array($value) ? array_map('intval', $value) : $this->parseIdList($value);
        $entity = (string) ($args['entity'] ?? 'projects');
        $name   = 'es_meta[' . $key . '][]';
        $id     = 'es-pmb-' . $key;

        printf('<div class="es-pmb-picker" data-es-pmb-picker="%s">', esc_attr($entity));

        if ($entity === 'project_type') {
            $terms = get_terms([
                'taxonomy'   => 'project_type',
                'hide_empty' => false,
            ]);

            if (is_wp_error($terms) || !is_array($terms) || $terms === []) {
                // No marker: a picker that rendered no options must not be read
                // as "the admin cleared this field" on save (PMB-09).
                printf('<p class="es-pmb-picker__empty">%s</p>', esc_html__('هیچ دسته‌ای برای نوع پروژه ساخته نشده است.', 'erfansanat'));
                echo '</div>';
                return;
            }

            printf('<input type="hidden" name="es_meta_picker_present[%s]" value="1">', esc_attr($key));

            printf('<fieldset class="es-pmb-checkgrid" aria-labelledby="%s-label">', esc_attr($id));
            printf('<legend class="screen-reader-text">%s</legend>', esc_html((string) ($args['label'] ?? '')));
            foreach ($terms as $term) {
                if (!$term instanceof \WP_Term) {
                    continue;
                }
                printf(
                    '<label class="es-pmb-checkgrid__item"><input type="checkbox" name="%s" value="%d"%s> <span>%s</span></label>',
                    esc_attr($name),
                    (int) $term->term_id,
                    checked(in_array((int) $term->term_id, $ids, true), true, false),
                    esc_html($term->name)
                );
            }
            echo '</fieldset>';
            echo '</div>';
            return;
        }

        $options = $this->projectOptions($ids);

        echo '<div class="es-pmb-picker__tools">';
        printf(
            '<input type="search" class="es-pmb-input es-pmb-picker__filter" data-es-pmb-picker-filter placeholder="%s" aria-label="%s">',
            esc_attr__('جست‌وجوی نام پروژه…', 'erfansanat'),
            esc_attr__('جست‌وجوی پروژه', 'erfansanat')
        );
        printf('<span class="es-pmb-picker__count" data-es-pmb-picker-count aria-live="polite"></span>');
        echo '</div>';

        if ($options === []) {
            printf('<p class="es-pmb-picker__empty">%s</p>', esc_html__('هنوز پروژه‌ای منتشر نشده است.', 'erfansanat'));
            echo '</div>';
            return;
        }

        printf('<input type="hidden" name="es_meta_picker_present[%s]" value="1">', esc_attr($key));


        printf(
            '<select class="es-pmb-input es-pmb-select es-pmb-picker__list" id="%s" name="%s" multiple size="8">',
            esc_attr($id),
            esc_attr($name)
        );
        foreach ($options as $optionId => $label) {
            printf(
                '<option value="%d"%s>%s</option>',
                (int) $optionId,
                selected(in_array((int) $optionId, $ids, true), true, false),
                esc_html($label)
            );
        }
        echo '</select>';
        printf('<p class="es-pmb-field__hint">%s</p>', esc_html__('برای انتخاب چند مورد، کلید Ctrl (یا Command در مک) را نگه دارید.', 'erfansanat'));
        echo '</div>';
    }

    /**
     * Published projects plus any already-selected project id, keyed by id.
     *
     * @param array<int, int> $selected
     * @return array<int, string>
     */
    private function projectOptions(array $selected): array {
        $options = [];

        global $wpdb;
        if (isset($wpdb) && is_object($wpdb) && isset($wpdb->posts) && method_exists($wpdb, 'get_results')) {
            // Lightweight ID + title query avoids hydrating full WP_Post objects & HTML content for all projects.
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $rows = $wpdb->get_results(
                "SELECT ID, post_title FROM {$wpdb->posts} WHERE post_type = 'projects' AND post_status = 'publish' ORDER BY post_title ASC"
            );
            if (is_array($rows)) {
                foreach ($rows as $row) {
                    $title = trim((string) ($row->post_title ?? ''));
                    if ($title === '') {
                        continue;
                    }
                    $options[(int) $row->ID] = $title;
                }
            }
        } else {
            $projects = get_posts([
                'post_type'              => 'projects',
                'post_status'            => 'publish',
                'numberposts'            => -1,
                'orderby'                => 'title',
                'order'                  => 'ASC',
                'no_found_rows'          => true,
                'update_post_meta_cache' => false,
                'update_post_term_cache' => false,
            ]);

            foreach ($projects as $project) {
                $title = trim((string) get_the_title($project));
                if ($title === '') {
                    continue;
                }
                $options[(int) $project->ID] = $title;
            }
        }

        foreach ($selected as $id) {
            if (isset($options[$id])) {
                continue;
            }
            $post = get_post($id);
            if (!$post instanceof \WP_Post || $post->post_type !== 'projects') {
                continue;
            }
            $title = trim((string) get_the_title($post));
            if ($title === '') {
                continue;
            }
            $options[$id] = sprintf('%s (%s)', $title, __('منتشر نشده', 'erfansanat'));
        }

        return $options;
    }

    /**
     * Read-only summary of the product galleries on the gallery tab.
     */
    private function renderGalleryHint(int $productId): void {
        $native = $this->parseIdList(get_post_meta($productId, '_product_image_gallery', true));
        $legacy = $this->parseIdList(get_post_meta($productId, 'galerry_produ', true));
        $thumb  = (int) get_post_thumbnail_id($productId);

        echo '<div class="es-pmb-gallery" data-es-pmb-gallery>';
        printf('<h4 class="es-pmb-gallery__title">%s</h4>', esc_html__('گالری تصاویر محصول', 'erfansanat'));
        printf(
            '<p class="es-pmb-gallery__row">%s <strong>%d</strong></p>',
            esc_html__('تصاویر گالری ووکامرس:', 'erfansanat'),
            count($native)
        );
        printf(
            '<p class="es-pmb-gallery__row">%s <strong>%d</strong></p>',
            esc_html__('تصویر شاخص:', 'erfansanat'),
            $thumb > 0 ? 1 : 0
        );

        if ($legacy !== []) {
            printf(
                '<p class="es-pmb-gallery__note is-warning">%s</p>',
                esc_html(sprintf(
                    /* translators: %d: number of legacy gallery images still stored on the product. */
                    __('%d تصویر در کلید قدیمی «galerry_produ» باقی مانده است؛ با اجرای مهاجرت به گالری ووکامرس منتقل می‌شود.', 'erfansanat'),
                    count($legacy)
                ))
            );
        } else {
            printf(
                '<p class="es-pmb-gallery__note">%s</p>',
                esc_html__('گالری از «محصولات ← ویرایش محصول ← تصویر محصول» مدیریت می‌شود؛ کلید قدیمی حذف شده است.', 'erfansanat')
            );
        }

        if ($native !== []) {
            echo '<div class="es-pmb-gallery__thumbs">';
            foreach (array_slice($native, 0, 12) as $attachmentId) {
                $img = wp_get_attachment_image($attachmentId, 'thumbnail', false, ['loading' => 'lazy', 'alt' => '']);
                if ($img !== '') {
                    echo '<span class="es-pmb-gallery__thumb">' . $img . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup is generated by wp_get_attachment_image().
                }
            }
            echo '</div>';
        }

        echo '</div>';
    }
    /**
     * Repeater field: existing rows, an empty-state message, the add button and
     * a hidden <template> used by JS to create new rows.
     *
     * @param array<string, mixed>              $args
     * @param array<int, array<string, mixed>>  $rows
     */
    private function renderRepeater(string $key, array $args, array $rows, bool $isSolo = false): void {
        $columns = (array) ($args['columns'] ?? []);
        if ($columns === []) {
            return;
        }

        $type    = (string) ($args['type'] ?? 'single');
        $indexed = array_values(array_filter($rows, 'is_array'));

        printf(
            '<div class="es-pmb-repeater%s" data-es-pmb-repeater data-es-pmb-next-index="%d">',
            $isSolo ? ' es-pmb-repeater--solo' : '',
            count($indexed)
        );
        echo '<div class="es-pmb-repeater__head">';
        echo '<div class="es-pmb-repeater__head-main">';
        printf('<h4 class="es-pmb-repeater__title">%s</h4>', esc_html((string) ($args['title'] ?? '')));
        if (!empty($args['desc'])) {
            printf('<p class="es-pmb-repeater__desc">%s</p>', esc_html((string) $args['desc']));
        }
        echo '</div>';
        printf(
            '<span class="es-pmb-repeater__count" data-es-pmb-count aria-live="polite">%s</span>',
            esc_html(sprintf(
                /* translators: %d: number of repeater rows. */
                __('%d ردیف', 'erfansanat'),
                count($indexed)
            ))
        );
        echo '</div>';

        printf('<input type="hidden" name="es_meta_repeater_present[%s]" value="1">', esc_attr($key));

        echo '<div class="es-pmb-repeater__rows" data-es-pmb-rows>';

        $emptyClass = $indexed === [] ? '' : ' is-hidden';
        printf(
            '<p class="es-pmb-repeater__empty%s" data-es-pmb-empty>%s</p>',
            $emptyClass, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- pre-escaped attribute fragment (built with esc_attr() or a fixed literal)
            esc_html__('هنوز ردیفی ثبت نشده است.', 'erfansanat')
        );

        foreach ($indexed as $index => $row) {
            echo $this->renderRowMarkup($key, $columns, (string) $index, $type, $row); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside renderRowMarkup().
        }

        echo '</div>';

        echo '<div class="es-pmb-repeater__actions">';
        printf(
            '<button type="button" class="button button-secondary" data-es-pmb-add data-es-pmb-target="%s">%s</button>',
            esc_attr($key),
            esc_html((string) ($args['add_label'] ?? __('افزودن ردیف', 'erfansanat')))
        );
        echo '</div>';

        printf(
            '<template data-es-pmb-template="%s">%s</template>',
            esc_attr($key),
            $this->renderRowMarkup($key, $columns, '__INDEX__', $type, []) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- renderRowMarkup() escapes every value it builds
        );

        echo '</div>';
    }

    /**
     * Markup of one repeater row. `$index` may be the `__INDEX__` placeholder.
     *
     * @param array<string, array<string, mixed>> $columns
     * @param array<string, mixed>                $row
     */
    private function renderRowMarkup(string $key, array $columns, string $index, string $type, array $row): string {
        $html = '<div class="es-pmb-row es-pmb-row--' . esc_attr($type) . '" data-es-pmb-row>';
        $html .= '<div class="es-pmb-row__fields">';

        $position = 0;
        foreach ($columns as $column => $descriptor) {
            $control   = (string) ($descriptor['control'] ?? 'text');
            $fieldName = sprintf('es_meta[%s][%s][%s]', $key, $index, $column);
            $fieldId   = sprintf('es-pmb-%s-%s-%s', $key, $index, $column);
            $value     = $this->rowValue($row, (string) $column, $position);
            $rows      = max(2, (int) ($descriptor['rows'] ?? 2));
            $place     = isset($descriptor['placeholder']) ? ' placeholder="' . esc_attr((string) $descriptor['placeholder']) . '"' : '';

            $html .= '<div class="es-pmb-row__field">';
            $html .= sprintf(
                '<label class="es-pmb-row__label" for="%s">%s</label>',
                esc_attr($fieldId),
                esc_html((string) ($descriptor['label'] ?? $column))
            );

            if ($control === 'textarea') {
                $html .= sprintf(
                    '<textarea class="es-pmb-input es-pmb-textarea" id="%s" name="%s" rows="%d"%s>%s</textarea>',
                    esc_attr($fieldId),
                    esc_attr($fieldName),
                    $rows,
                    $place,
                    esc_textarea($value)
                );
            } else {
                $html .= sprintf(
                    '<input class="es-pmb-input" type="text" id="%s" name="%s" value="%s"%s>',
                    esc_attr($fieldId),
                    esc_attr($fieldName),
                    esc_attr($value),
                    $place
                );
            }

            $html .= '</div>';
            $position++;
        }

        $html .= '</div>';
        $html .= '<button type="button" class="button-link es-pmb-row__remove" data-es-pmb-remove>';
        $html .= '<span class="screen-reader-text">' . esc_html__('حذف این ردیف', 'erfansanat') . '</span>';
        $html .= '<span aria-hidden="true">&times;</span>';
        $html .= '</button>';
        $html .= '</div>';

        return $html;
    }

    /**
     * Read a column value, tolerating legacy alias keys and scalar-only rows.
     *
     * @param array<string, mixed> $row
     */
    private function rowValue(array $row, string $column, int $position): string {
        if (isset($row[$column]) && is_scalar($row[$column]) && trim((string) $row[$column]) !== '') {
            return (string) $row[$column];
        }

        $aliases = $position === 0
            ? ['name', 'title', 'question', 'label', 'feature', 'name_karbord', 'usage']
            : ['value', 'desc', 'answer', 'description', 'vaule'];

        foreach ($aliases as $alias) {
            if (isset($row[$alias]) && is_scalar($row[$alias]) && trim((string) $row[$alias]) !== '') {
                return (string) $row[$alias];
            }
        }

        $scalars = [];
        foreach ($row as $candidate) {
            if (is_scalar($candidate) && trim((string) $candidate) !== '') {
                $scalars[] = (string) $candidate;
            }
        }

        return (string) ($scalars[$position] ?? '');
    }
    /**
     * Persist the metabox payload. Nonce, capability and autosave are enforced
     * here; the metabox is the only place that prints the nonce.
     */
    public function saveProductMeta(int $postId): void {
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        if (wp_is_post_revision($postId) || wp_is_post_autosave($postId)) {
            return;
        }
        if (get_post_type($postId) !== 'product') {
            return;
        }

        // phpcs:disable WordPress.Security.NonceVerification.Missing -- nonce is verified below.
        if (!isset($_POST[self::NONCE_NAME])) {
            return;
        }
        $nonce = sanitize_text_field(wp_unslash((string) $_POST[self::NONCE_NAME]));
        if (!wp_verify_nonce($nonce, self::NONCE_ACTION)) {
            return;
        }
        if (!current_user_can('edit_post', $postId)) {
            return;
        }

        $raw         = (isset($_POST['es_meta']) && is_array($_POST['es_meta'])) ? wp_unslash($_POST['es_meta']) : []; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- array is sanitized per field by sanitizeScalar()/sanitizeIdList()/sanitizeRows() below
        $pickerSeen  = (isset($_POST['es_meta_picker_present']) && is_array($_POST['es_meta_picker_present'])) ? wp_unslash($_POST['es_meta_picker_present']) : []; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- array is sanitized per field by sanitizeScalar()/sanitizeIdList()/sanitizeRows() below
        $repeaterSeen = (isset($_POST['es_meta_repeater_present']) && is_array($_POST['es_meta_repeater_present'])) ? wp_unslash($_POST['es_meta_repeater_present']) : []; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- array is sanitized per field by sanitizeScalar()/sanitizeIdList()/sanitizeRows() below
        // phpcs:enable WordPress.Security.NonceVerification.Missing

        foreach (self::scalarFields() as $key => $args) {
            $args     = (array) $args;
            $control  = (string) ($args['control'] ?? 'text');
            $sanitize = (string) ($args['sanitize'] ?? 'text');

            if ($control === 'picker-plural' || $control === 'picker-terms') {
                if (!isset($pickerSeen[$key])) {
                    continue;
                }
                $existing = $this->parseIdList(get_post_meta($postId, $key, true));
                $ids = $this->sanitizeIdList($raw[$key] ?? [], (string) ($args['entity'] ?? ''), $existing);
                $this->persistValue($postId, (string) $key, $ids);
                continue;
            }

            if (!array_key_exists($key, $raw)) {
                continue;
            }

            $this->persistValue($postId, (string) $key, $this->sanitizeScalar($sanitize, $raw[$key]));
        }

        foreach (self::repeaters() as $key => $args) {
            if (!isset($repeaterSeen[$key])) {
                continue;
            }
            $rows = $this->sanitizeRows((array) $args, $raw[$key] ?? []);
            if ($rows !== null) {
                $this->persistValue($postId, (string) $key, $rows);
            }
        }
    }

    /**
     * Sanitize one scalar value by descriptor type.
     */
    private function sanitizeScalar(string $type, mixed $raw): string {
        if (is_array($raw)) {
            $raw = reset($raw);
        }

        $value = is_scalar($raw) ? (string) $raw : '';

        switch ($type) {
            case 'textarea':
                return sanitize_textarea_field($value);
            case 'url':
                return esc_url_raw(trim($value));
            case 'sale':
                $mode = strtolower(trim($value));
                return in_array($mode, ['true', 'false'], true) ? $mode : '';
            case 'code':
                // Industrial identifiers round-trip into JSON-LD, so Persian and
                // Arabic-Indic digits are normalized to ASCII at write time.
                return sanitize_text_field(
                    function_exists('es_ascii_digits') ? es_ascii_digits($value) : $value
                );
            case 'text':
            default:
                return sanitize_text_field($value);
        }
    }

    /**
     * Sanitize a multi-value id list, keeping order and dropping invalid ids.
     *
     * @return array<int, string>
     */
    private function sanitizeIdList(mixed $raw, string $entity = '', array $existing = []): array {
        $ids = $this->parseIdList($raw);
        if ($ids === []) {
            return [];
        }

        $valid = [];
        foreach ($ids as $id) {
            if ($entity === 'project_type') {
                if (!term_exists($id, 'project_type')) {
                    continue;
                }
            } elseif (get_post_type($id) !== 'projects') {
                continue;
            } elseif (get_post_status($id) !== 'publish' && !in_array($id, $existing, true)) {
                // Do not add an unpublished project, but retain existing relations.
                continue;
            }
            $valid[$id] = (string) $id;
        }

        return array_values($valid);
    }

    /**
     * Sanitize repeater rows down to the descriptor columns.
     *
     * @param array<string, mixed> $args
     * @return array<int, array<string, string>>|null
     */
    private function sanitizeRows(array $args, mixed $raw): ?array {
        if (!is_array($raw)) {
            return [];
        }

        $columns = (array) ($args['columns'] ?? []);
        $rows    = [];
        $dropped = 0;

        // Multi-column repeaters are only rendered on the storefront when every
        // column is filled, so a half-filled row must not be stored either (PMB-02).
        $requiresAllColumns = count($columns) > 1;

        foreach ($raw as $row) {
            if (!is_array($row)) {
                continue;
            }

            $clean      = [];
            $hasContent = false;
            $emptyCols  = 0;

            foreach ($columns as $column => $descriptor) {
                $descriptor = (array) $descriptor;
                $control    = (string) ($descriptor['control'] ?? 'text');
                $value      = isset($row[$column]) && is_scalar($row[$column]) ? (string) $row[$column] : '';
                $value      = $control === 'textarea' ? sanitize_textarea_field($value) : sanitize_text_field($value);

                if (trim($value) !== '') {
                    $hasContent = true;
                } else {
                    $emptyCols++;
                }

                $clean[(string) $column] = $value;
            }

            $complete = $hasContent && (!$requiresAllColumns || $emptyCols === 0);

            if (!$complete) {
                if ($hasContent) {
                    $dropped++;
                }
                continue;
            }

            $rows[] = $clean;
        }

        if ($dropped > 0) {
            // Reject the field as a whole rather than overwriting older rows.
            $noticeKey = 'es_pmb_dropped_rows_' . get_current_user_id();
            set_transient($noticeKey, (int) get_transient($noticeKey) + $dropped, 5 * MINUTE_IN_SECONDS);
            return null;
        }

        return $rows;
    }

    /**
     * Write the value, or delete the meta when the submitted value is empty.
     */
    private function persistValue(int $postId, string $key, mixed $value): void {
        $isEmpty = is_array($value)
            ? $value === []
            : trim((string) $value) === '';

        if ($isEmpty) {
            if (metadata_exists('post', $postId, $key)) {
                delete_post_meta($postId, $key);
            }
            return;
        }

        update_post_meta($postId, $key, $value);
    }
    /**
     * Public entry point for WP-CLI / verification scripts.
     *
     * @return array<string, mixed>
     */
    public static function runMigrationsNow(bool $force = true): array {
        $instance = new self();

        return $instance->runMigrations($force);
    }

    /**
     * Backfill the explicit sale mode, then merge the legacy gallery into the
     * WooCommerce gallery and drop the legacy meta key.
     *
     * @return array<string, mixed>
     */
    public function runMigrations(bool $force = false): array {
        $report = [
            'sale'    => [],
            'gallery' => [],
            'skipped' => [],
        ];

        if (!function_exists('wc_get_product')) {
            $report['skipped'][] = 'sale (WooCommerce unavailable)';
        } elseif ($force || !get_option(self::OPTION_SALE_BACKFILLED)) {
            $report['sale'] = $this->backfillSaleMode();
            update_option(
                self::OPTION_SALE_BACKFILLED,
                ['count' => count($report['sale']), 'at' => time()],
                false
            );
        } else {
            $report['skipped'][] = 'sale';
        }

        if ($force || !get_option(self::OPTION_GALLERY_MIGRATED)) {
            $report['gallery'] = $this->migrateGallery();
            update_option(
                self::OPTION_GALLERY_MIGRATED,
                ['count' => count($report['gallery']), 'at' => time()],
                false
            );
        } else {
            $report['skipped'][] = 'gallery';
        }

        return $report;
    }

    /**
     * Give every published product an explicit `true_sale` value so the new
     * single reader keeps the exact behaviour of the old consumers.
     *
     * @return array<int, string>
     */
    private function backfillSaleMode(): array {
        $backup  = (array) get_option(self::OPTION_SALE_BACKUP, []);
        $changed = [];

        foreach ($this->productIds() as $productId) {
            // Rows that already carry an explicit mode (including rows written by
            // an earlier backfill) are never recalculated (PMB-10).
            if (self::saleMode($productId) !== '') {
                continue;
            }

            // Write the *effective* value, not a blanket "true": a product that is
            // inquiry-only today must stay inquiry-only when a price is added later.
            $effective = self::effectiveSaleMode($productId);

            $previous = get_post_meta($productId, 'true_sale', true);
            update_post_meta($productId, 'true_sale', $effective);

            $backup[$productId] = [
                'previous' => is_scalar($previous) ? (string) $previous : '',
                'new'      => $effective,
            ];
            $changed[$productId] = $effective;
        }

        if ($changed !== []) {
            update_option(self::OPTION_SALE_BACKUP, $backup, false);
        }

        return $changed;
    }

    /**
     * Union of the native WooCommerce gallery and the legacy `galerry_produ`
     * list, written back to `_product_image_gallery`.
     *
     * @return array<int, array<string, int|bool>>
     */
    private function migrateGallery(): array {
        $backup = (array) get_option(self::OPTION_GALLERY_BACKUP, []);
        $report = [];

        foreach ($this->productIds() as $productId) {
            $native      = $this->parseIdList(get_post_meta($productId, '_product_image_gallery', true));
            $legacy      = $this->parseIdList(get_post_meta($productId, 'galerry_produ', true));
            $hasLegacy   = metadata_exists('post', $productId, 'galerry_produ');
            $thumbnail   = (int) get_post_thumbnail_id($productId);
            $merged      = $native;
            $added       = 0;

            foreach ($legacy as $attachmentId) {
                if ($attachmentId === $thumbnail || in_array($attachmentId, $merged, true)) {
                    continue;
                }
                if (get_post_type($attachmentId) !== 'attachment') {
                    continue;
                }
                if (!wp_attachment_is_image($attachmentId)) {
                    continue;
                }
                $merged[] = $attachmentId;
                $added++;
            }

            if (!$hasLegacy && $added === 0) {
                continue;
            }

            $backup[$productId] = [
                'native' => $native,
                'legacy' => $legacy,
            ];

            $written = $merged !== $native;
            if ($written) {
                update_post_meta($productId, '_product_image_gallery', implode(',', $merged));
                if (function_exists('wc_delete_product_transients')) {
                    wc_delete_product_transients($productId);
                }
            }

            if ($hasLegacy) {
                delete_post_meta($productId, 'galerry_produ');
            }

            $report[$productId] = [
                'added'   => $added,
                'native'  => count($native),
                'merged'  => count($merged),
                'written' => $written,
            ];
        }

        if ($report !== []) {
            update_option(self::OPTION_GALLERY_BACKUP, $backup, false);
        }

        return $report;
    }

    /**
     * Normalize any stored id list (array, serialized array, CSV or single id).
     *
     * @return array<int, int>
     */
    private function parseIdList(mixed $raw): array {
        $ids = [];
        $this->collectIds(self::decodeMeta($raw), $ids, 0);

        $unique = [];
        foreach ($ids as $id) {
            if ($id > 0) {
                $unique[$id] = $id;
            }
        }

        return array_values($unique);
    }

    /**
     * Recursively collect integer ids from a decoded meta value.
     *
     * @param array<int, int> $ids
     */
    private function collectIds(mixed $node, array &$ids, int $depth): void {
        if ($depth > 3) {
            return;
        }

        if (is_array($node)) {
            foreach ($node as $child) {
                $this->collectIds($child, $ids, $depth + 1);
            }
            return;
        }

        if (is_int($node) || is_float($node)) {
            $ids[] = (int) $node;
            return;
        }

        if (!is_string($node)) {
            return;
        }

        foreach (explode(',', $node) as $piece) {
            $piece = trim($piece);
            if ($piece !== '' && ctype_digit($piece)) {
                $ids[] = (int) $piece;
            }
        }
    }

    /**
     * Published product ids, paged so a large catalog never loads in one query.
     *
     * @return \Generator<int, int>
     */
    private function productIds(): \Generator {
        $page   = 1;
        $batch  = 100;

        do {
            $query = new \WP_Query([
                'post_type'              => 'product',
                'post_status'            => 'publish',
                'posts_per_page'         => $batch,
                'paged'                  => $page,
                'orderby'                => 'ID',
                'order'                  => 'ASC',
                'fields'                 => 'ids',
                'no_found_rows'          => true,
                'update_post_meta_cache' => false,
                'update_post_term_cache' => false,
            ]);

            $batchIds = array_map('intval', (array) $query->posts);
            yield from $batchIds;
            $page++;
        } while (count($batchIds) === $batch);
    }
}
