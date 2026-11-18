<?php
/**
 * Native metaboxes for WooCommerce products (JetEngine-compatible keys).
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanatPro\CPT;

use ErfanSanatPro\Admin\Fields;
use ErfanSanatPro\Support\Meta;

defined('ABSPATH') || exit;

final class ProductMetaBoxes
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
        add_action('add_meta_boxes_product', [$this, 'register']);
        add_action('save_post_product', [$this, 'save'], 20);
        add_action('woocommerce_process_product_meta', [$this, 'save'], 20);
        add_filter('manage_product_posts_columns', [$this, 'columns']);
        add_action('manage_product_posts_custom_column', [$this, 'columnValue'], 10, 2);
    }

    public function register(): void
    {
        add_meta_box(
            'esp_product_ids',
            __('شناسه‌های استاندارد محصول', 'erfansanat-pro'),
            [$this, 'renderIds'],
            'product',
            'normal',
            'high'
        );

        add_meta_box(
            'esp_product_info',
            __('اطلاعات فروش و کاتالوگ', 'erfansanat-pro'),
            [$this, 'renderInfo'],
            'product',
            'normal',
            'high'
        );

        add_meta_box(
            'esp_product_gallery',
            __('گالری اختصاصی محصول', 'erfansanat-pro'),
            [$this, 'renderGallery'],
            'product',
            'normal',
            'default'
        );

        add_meta_box(
            'esp_product_relations',
            __('پروژه‌ها و کاربرد', 'erfansanat-pro'),
            [$this, 'renderRelations'],
            'product',
            'normal',
            'default'
        );

        add_meta_box(
            'esp_product_features',
            __('ویژگی‌ها و موارد مصرف', 'erfansanat-pro'),
            [$this, 'renderFeatures'],
            'product',
            'normal',
            'default'
        );

        add_meta_box(
            'esp_product_faq',
            __('سؤالات متداول محصول', 'erfansanat-pro'),
            [$this, 'renderFaq'],
            'product',
            'normal',
            'default'
        );

        add_meta_box(
            'esp_product_hreflang',
            __('زبان‌های جایگزین (Hreflang)', 'erfansanat-pro'),
            [$this, 'renderHreflang'],
            'product',
            'normal',
            'low'
        );
    }

    public function renderIds(\WP_Post $post): void
    {
        Fields::setContext('post');
        Fields::nonce();

        echo '<div class="esp-metabox" dir="rtl">';
        Fields::section(
            __('کدهای رسمی کالا', 'erfansanat-pro'),
            __('کلیدها دقیقاً با متای JetEngine یکی هستند و در صفحه محصول تکی چاپ می‌شوند.', 'erfansanat-pro')
        );
        Fields::openGrid(3);
        Fields::text('gs1_id', __('شناسه GS1 / GTIN', 'erfansanat-pro'), Meta::get($post->ID, 'gs1_id'), [
            'dir'         => 'ltr',
            'placeholder' => '626xxxxxxxxx',
            'help'        => __('بارکد بین‌المللی کالا.', 'erfansanat-pro'),
        ]);
        Fields::text('national_code', __('شناسه ملی کالا', 'erfansanat-pro'), Meta::get($post->ID, 'national_code'), [
            'dir'  => 'ltr',
            'help' => __('شناسه ملی سامانه جامع تجارت.', 'erfansanat-pro'),
        ]);
        Fields::text('hs_id', __('کد HS', 'erfansanat-pro'), Meta::get($post->ID, 'hs_id'), [
            'dir'         => 'ltr',
            'placeholder' => '9405',
            'help'        => __('طبقه‌بندی گمرکی Harmonized System.', 'erfansanat-pro'),
        ]);
        Fields::text('isic_id', __('کد ISIC', 'erfansanat-pro'), Meta::get($post->ID, 'isic_id'), [
            'dir'  => 'ltr',
            'help' => __('طبقه‌بندی استاندارد بین‌المللی صنایع.', 'erfansanat-pro'),
        ]);
        Fields::text('cpc_id', __('کد CPC', 'erfansanat-pro'), Meta::get($post->ID, 'cpc_id'), [
            'dir'  => 'ltr',
            'help' => __('طبقه‌بندی مرکزی محصولات.', 'erfansanat-pro'),
        ]);
        Fields::text('product_id', __('شناسه فنی کارخانه', 'erfansanat-pro'), Meta::get($post->ID, 'product_id'), [
            'dir'  => 'ltr',
            'help' => __('کد داخلی تولید. اگر خالی باشد SKU ووکامرس نمایش داده می‌شود.', 'erfansanat-pro'),
        ]);
        Fields::closeGrid();
        echo '</div>';
    }

    public function renderInfo(\WP_Post $post): void
    {
        Fields::setContext('post');
        Fields::nonce();

        echo '<div class="esp-metabox" dir="rtl">';
        Fields::section(
            __('عنوان‌های تکمیلی و فروش', 'erfansanat-pro'),
            __('زیرعنوان و عنوان انگلیسی در هیرو صفحه محصول می‌آیند. فروش ویژه مقدار true یا false ذخیره می‌کند.', 'erfansanat-pro')
        );
        Fields::openGrid(2);
        Fields::text(
            'zireonvan',
            __('زیرعنوان', 'erfansanat-pro'),
            Meta::get($post->ID, 'zireonvan'),
            ['help' => __('یک خط توضیح زیر H1.', 'erfansanat-pro')]
        );
        Fields::text(
            'english_titl',
            __('عنوان انگلیسی', 'erfansanat-pro'),
            Meta::get($post->ID, 'english_titl'),
            [
                'dir'         => 'ltr',
                'placeholder' => 'Artam Light Tree',
                'help'        => __('املای کلید: english_titl', 'erfansanat-pro'),
            ]
        );
        Fields::text(
            'before-sale-c',
            __('قیمت قبل از فروش', 'erfansanat-pro'),
            Meta::get($post->ID, 'before-sale-c'),
            [
                'dir'  => 'ltr',
                'help' => __('متن آزاد قیمت قبلی؛ کلید before-sale-c.', 'erfansanat-pro'),
            ]
        );
        Fields::trueFalse(
            'true_sale',
            __('فروش ویژه', 'erfansanat-pro'),
            Meta::get($post->ID, 'true_sale', 'post', 'false'),
            [
                'on_label' => __('فعال (true)', 'erfansanat-pro'),
                'help'     => __('مقدار ذخیره‌شده دقیقاً true یا false است.', 'erfansanat-pro'),
            ]
        );
        $commerce = (string) get_post_meta($post->ID, \ErfanSanatPro\WooCommerce\Commerce::META, true);
        if (!in_array($commerce, ['inquiry', 'purchase'], true)) {
            $commerce = 'inherit';
        }
        Fields::select(
            '_esp_commerce',
            __('نحوه فروش این محصول', 'erfansanat-pro'),
            $commerce,
            [
                'inherit'  => __('پیش‌فرض فروشگاه', 'erfansanat-pro'),
                'inquiry'  => __('فقط استعلام قیمت', 'erfansanat-pro'),
                'purchase' => __('خرید آنلاین', 'erfansanat-pro'),
            ],
            ['help' => __('در حالت ترکیبی فروشگاه اعمال می‌شود. کلید: _esp_commerce', 'erfansanat-pro')]
        );
        Fields::closeGrid();
        Fields::fileUrl(
            'product-catalog-file',
            __('فایل کاتالوگ', 'erfansanat-pro'),
            Meta::get($post->ID, 'product-catalog-file'),
            ['help' => __('URL کامل فایل PDF یا کاتالوگ.', 'erfansanat-pro')]
        );
        echo '</div>';
    }

    public function renderGallery(\WP_Post $post): void
    {
        Fields::setContext('post');
        Fields::nonce();

        echo '<div class="esp-metabox" dir="rtl">';
        Fields::section(
            __('گالری اضافه بر ووکامرس', 'erfansanat-pro'),
            __('تصویر شاخص و گالری ووکامرس جدا هستند. این فیلد به همان گالری صفحه محصول الحاق می‌شود.', 'erfansanat-pro')
        );
        Fields::gallery(
            'galerry_produ',
            __('گالری محصول', 'erfansanat-pro'),
            Meta::get($post->ID, 'galerry_produ'),
            ['help' => __('شناسه پیوست‌ها با ویرگول در galerry_produ ذخیره می‌شود.', 'erfansanat-pro')]
        );
        echo '</div>';
    }

    public function renderRelations(\WP_Post $post): void
    {
        Fields::setContext('post');
        Fields::nonce();

        $projects = Meta::toIdArray(Meta::get($post->ID, 'project-ids', 'post', []));
        $usage    = Meta::toIdArray(Meta::get($post->ID, 'usage_countr', 'post', []));

        echo '<div class="esp-metabox" dir="rtl">';
        Fields::section(
            __('اتصال به پروژه‌ها', 'erfansanat-pro'),
            __('پروژه‌های مرتبط در صفحه محصول و کاربردها از ترم‌های نوع پروژه خوانده می‌شوند.', 'erfansanat-pro')
        );
        Fields::relation(
            'project-ids',
            __('پروژه‌های مرتبط', 'erfansanat-pro'),
            $projects,
            'projects',
            [
                'placeholder' => __('جستجوی پروژه…', 'erfansanat-pro'),
                'help'        => __('آرایه شناسه پست‌تایپ projects.', 'erfansanat-pro'),
            ]
        );
        Fields::terms(
            'usage_countr',
            __('نوع پروژه / کاربرد', 'erfansanat-pro'),
            $usage,
            ProjectsCPT::TAX_TYPE,
            ['help' => __('آرایه شناسه ترم‌های project_type در usage_countr.', 'erfansanat-pro')]
        );
        echo '</div>';
    }

    public function renderFeatures(\WP_Post $post): void
    {
        Fields::setContext('post');
        Fields::nonce();

        echo '<div class="esp-metabox" dir="rtl">';
        Fields::section(
            __('تکرارکننده‌های JetEngine', 'erfansanat-pro'),
            __('ردیف‌ها با کلیدهای item-0، item-1 ذخیره می‌شوند. املای ساب‌فیلدها عوض نشود.', 'erfansanat-pro')
        );
        Fields::repeater(
            'product-feature',
            __('ویژگی‌های محصول', 'erfansanat-pro'),
            Meta::getRepeater($post->ID, 'product-feature'),
            [
                [
                    'key'   => 'add-new-feature',
                    'label' => __('ویژگی', 'erfansanat-pro'),
                    'type'  => 'text',
                ],
            ],
            [
                'add_label' => __('افزودن ویژگی', 'erfansanat-pro'),
                'help'      => __('ساب‌فیلد: add-new-feature', 'erfansanat-pro'),
            ]
        );

        Fields::repeater(
            'product-feature2_copy',
            __('جدول مشخصات (کلید / مقدار)', 'erfansanat-pro'),
            Meta::getRepeater($post->ID, 'product-feature2_copy'),
            [
                [
                    'key'   => 'add-new-feature',
                    'label' => __('عنوان مشخصه', 'erfansanat-pro'),
                    'type'  => 'text',
                ],
                [
                    'key'   => 'vaule_of_variable',
                    'label' => __('مقدار', 'erfansanat-pro'),
                    'type'  => 'text',
                ],
            ],
            [
                'add_label' => __('افزودن ردیف مشخصات', 'erfansanat-pro'),
                'help'      => __('ساب‌فیلد مقدار با املای موجود vaule_of_variable ذخیره می‌شود.', 'erfansanat-pro'),
            ]
        );

        Fields::repeater(
            'usage_product',
            __('موارد مصرف', 'erfansanat-pro'),
            Meta::getRepeater($post->ID, 'usage_product'),
            [
                [
                    'key'   => 'add-new-usage',
                    'label' => __('مورد مصرف', 'erfansanat-pro'),
                    'type'  => 'text',
                ],
            ],
            [
                'add_label' => __('افزودن مورد مصرف', 'erfansanat-pro'),
                'help'      => __('ساب‌فیلد: add-new-usage', 'erfansanat-pro'),
            ]
        );
        echo '</div>';
    }

    public function renderFaq(\WP_Post $post): void
    {
        Fields::setContext('post');
        Fields::nonce();

        echo '<div class="esp-metabox" dir="rtl">';
        Fields::repeater(
            'faq',
            __('پرسش و پاسخ', 'erfansanat-pro'),
            Meta::getRepeater($post->ID, 'faq'),
            [
                [
                    'key'   => 'name_question',
                    'label' => __('سؤال', 'erfansanat-pro'),
                    'type'  => 'text',
                ],
                [
                    'key'   => 'answer_question',
                    'label' => __('پاسخ', 'erfansanat-pro'),
                    'type'  => 'textarea',
                ],
            ],
            [
                'add_label' => __('افزودن سؤال', 'erfansanat-pro'),
                'help'      => __('ساب‌فیلدها: name_question و answer_question', 'erfansanat-pro'),
            ]
        );
        echo '</div>';
    }

    public function renderHreflang(\WP_Post $post): void
    {
        Fields::setContext('post');
        Fields::nonce();

        echo '<div class="esp-metabox" dir="rtl">';
        Fields::section(
            __('آدرس نسخه‌های زبانی', 'erfansanat-pro'),
            __('در wp_head به‌صورت link rel="alternate" چاپ می‌شود.', 'erfansanat-pro')
        );
        Fields::openGrid(3);
        Fields::url('hrefmeta_fa', __('آدرس فارسی (fa)', 'erfansanat-pro'), Meta::get($post->ID, 'hrefmeta_fa'));
        Fields::url('hrefmeta_en', __('آدرس انگلیسی (en)', 'erfansanat-pro'), Meta::get($post->ID, 'hrefmeta_en'));
        Fields::url('hrefmeta_ar', __('آدرس عربی (ar)', 'erfansanat-pro'), Meta::get($post->ID, 'hrefmeta_ar'));
        Fields::closeGrid();
        echo '</div>';
    }

    /**
     * @param array<string, string> $columns
     * @return array<string, string>
     */
    public function columns(array $columns): array
    {
        $out = [];
        foreach ($columns as $key => $label) {
            $out[$key] = $label;
            if ($key === 'sku') {
                $out['esp_product_id'] = __('شناسه فنی', 'erfansanat-pro');
                $out['esp_true_sale']  = __('ویژه', 'erfansanat-pro');
                $out['esp_commerce']   = __('فروش', 'erfansanat-pro');
            }
        }
        if (!isset($out['esp_product_id'])) {
            $out['esp_product_id'] = __('شناسه فنی', 'erfansanat-pro');
            $out['esp_true_sale']  = __('ویژه', 'erfansanat-pro');
            $out['esp_commerce']   = __('فروش', 'erfansanat-pro');
        }

        return $out;
    }

    public function columnValue(string $column, int $post_id): void
    {
        if ($column === 'esp_product_id') {
            $code = (string) Meta::get($post_id, 'product_id');
            echo $code !== '' ? '<code dir="ltr">' . esc_html($code) . '</code>' : '—';

            return;
        }

        if ($column === 'esp_true_sale') {
            $on = (string) Meta::get($post_id, 'true_sale') === 'true';
            echo $on
                ? '<span class="esp-pill esp-pill--on">' . esc_html__('فعال', 'erfansanat-pro') . '</span>'
                : '—';

            return;
        }

        if ($column === 'esp_commerce') {
            $mode = \ErfanSanatPro\WooCommerce\Commerce::mode($post_id);
            echo $mode === 'purchase'
                ? '<span class="esp-pill esp-pill--on">' . esc_html__('خرید', 'erfansanat-pro') . '</span>'
                : esc_html__('استعلام', 'erfansanat-pro');
        }
    }

    public function save(int $post_id): void
    {
        if (!Meta::canSavePost($post_id)) {
            return;
        }

        static $saved = [];
        if (isset($saved[$post_id])) {
            return;
        }
        $saved[$post_id] = true;

        foreach (
            [
                'gs1_id',
                'national_code',
                'hs_id',
                'isic_id',
                'cpc_id',
                'product_id',
                'zireonvan',
                'english_titl',
                'before-sale-c',
            ] as $key
        ) {
            Meta::saveText($post_id, $key);
        }

        Meta::saveTrueFalse($post_id, 'true_sale');
        Meta::saveUrl($post_id, 'product-catalog-file');
        Meta::saveCommaIds($post_id, 'galerry_produ');
        Meta::saveIdArray($post_id, 'project-ids');
        Meta::saveIdArray($post_id, 'usage_countr');

        Meta::saveRepeaterFromPost($post_id, 'product-feature', ['add-new-feature']);
        Meta::saveRepeaterFromPost(
            $post_id,
            'product-feature2_copy',
            ['add-new-feature', 'vaule_of_variable']
        );
        Meta::saveRepeaterFromPost($post_id, 'usage_product', ['add-new-usage']);
        Meta::saveRepeaterFromPost(
            $post_id,
            'faq',
            ['name_question', 'answer_question'],
            ['answer_question' => 'html']
        );

        Meta::saveHreflang($post_id);

        if (isset($_POST['_esp_commerce'])) {
            $mode = sanitize_key((string) wp_unslash($_POST['_esp_commerce']));
            if ($mode === 'inquiry' || $mode === 'purchase') {
                update_post_meta($post_id, \ErfanSanatPro\WooCommerce\Commerce::META, $mode);
            } else {
                delete_post_meta($post_id, \ErfanSanatPro\WooCommerce\Commerce::META);
            }
        }
    }
}
