<?php
/**
 * Native metaboxes for the `projects` post type.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanatPro\CPT;

use ErfanSanatPro\Admin\Fields;
use ErfanSanatPro\Support\Meta;

defined('ABSPATH') || exit;

final class ProjectMetaBoxes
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
        add_action('add_meta_boxes_' . ProjectsCPT::POST_TYPE, [$this, 'register']);
        add_action('save_post_' . ProjectsCPT::POST_TYPE, [$this, 'save'], 20);
        add_filter('manage_' . ProjectsCPT::POST_TYPE . '_posts_columns', [$this, 'columns']);
        add_action('manage_' . ProjectsCPT::POST_TYPE . '_posts_custom_column', [$this, 'columnValue'], 10, 2);
    }

    public function register(): void
    {
        add_meta_box(
            'esp_project_gallery',
            __('تصاویر پروژه', 'erfansanat-pro'),
            [$this, 'renderGallery'],
            ProjectsCPT::POST_TYPE,
            'normal',
            'high'
        );

        add_meta_box(
            'esp_project_details',
            __('جزئیات پروژه', 'erfansanat-pro'),
            [$this, 'renderDetails'],
            ProjectsCPT::POST_TYPE,
            'normal',
            'high'
        );

        add_meta_box(
            'esp_project_hreflang',
            __('زبان‌های جایگزین (Hreflang)', 'erfansanat-pro'),
            [$this, 'renderHreflang'],
            ProjectsCPT::POST_TYPE,
            'normal',
            'default'
        );
    }

    public function renderGallery(\WP_Post $post): void
    {
        Fields::setContext('post');
        Fields::nonce();

        echo '<div class="esp-metabox" dir="rtl">';
        Fields::section(
            __('گالری تکمیلی', 'erfansanat-pro'),
            __('تصویر شاخص از باکس سمت چپ، تصویر اول گالری است. کلیدها دقیقاً با متای قبلی JetEngine یکسان‌اند — از جمله foure-image.', 'erfansanat-pro')
        );
        Fields::openGrid(3);
        Fields::media('second-image', __('تصویر دوم', 'erfansanat-pro'), Meta::get($post->ID, 'second-image'));
        Fields::media('three-image', __('تصویر سوم', 'erfansanat-pro'), Meta::get($post->ID, 'three-image'));
        Fields::media('foure-image', __('تصویر چهارم', 'erfansanat-pro'), Meta::get($post->ID, 'foure-image'), [
            'help' => __('املای کلید: foure-image', 'erfansanat-pro'),
        ]);
        Fields::media('five-image', __('تصویر پنجم', 'erfansanat-pro'), Meta::get($post->ID, 'five-image'));
        Fields::media('six-image', __('تصویر ششم', 'erfansanat-pro'), Meta::get($post->ID, 'six-image'));
        Fields::closeGrid();
        echo '</div>';
    }

    public function renderDetails(\WP_Post $post): void
    {
        Fields::setContext('post');
        Fields::nonce();

        $related = Meta::toIdArray(Meta::get($post->ID, 'mortabet_mahsole_2', 'post', []));

        echo '<div class="esp-metabox" dir="rtl">';
        Fields::section(
            __('زمان و محصولات استفاده‌شده', 'erfansanat-pro'),
            __('نوع پروژه و شهر از طبقه‌بندی‌های سمت چپ انتخاب می‌شوند. محصولات مرتبط در mortabet_mahsole_2 ذخیره می‌گردد.', 'erfansanat-pro')
        );
        Fields::text(
            'finish-pro-time',
            __('زمان اتمام پروژه', 'erfansanat-pro'),
            Meta::get($post->ID, 'finish-pro-time'),
            [
                'placeholder' => __('مثلاً ۱۴۰۳ یا زمستان ۲۰۲۴', 'erfansanat-pro'),
                'help'        => __('مقدار موجود بدون تغییر فرمت ذخیره می‌شود.', 'erfansanat-pro'),
            ]
        );
        Fields::relation(
            'mortabet_mahsole_2',
            __('محصولات مرتبط', 'erfansanat-pro'),
            $related,
            'product',
            [
                'placeholder' => __('جستجوی محصول برای اتصال به پروژه…', 'erfansanat-pro'),
                'help'        => __('آرایه‌ای از شناسه محصولات ووکامرس در mortabet_mahsole_2.', 'erfansanat-pro'),
            ]
        );
        echo '</div>';
    }

    public function renderHreflang(\WP_Post $post): void
    {
        Fields::setContext('post');
        Fields::nonce();

        echo '<div class="esp-metabox" dir="rtl">';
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
            if ($key === 'title') {
                $out['esp_finish']  = __('اتمام', 'erfansanat-pro');
                $out['esp_related'] = __('محصولات', 'erfansanat-pro');
            }
        }
        if (!isset($out['esp_finish'])) {
            $out['esp_finish']  = __('اتمام', 'erfansanat-pro');
            $out['esp_related'] = __('محصولات', 'erfansanat-pro');
        }

        return $out;
    }

    public function columnValue(string $column, int $post_id): void
    {
        if ($column === 'esp_finish') {
            $finish = (string) Meta::get($post_id, 'finish-pro-time');
            echo $finish !== '' ? esc_html($finish) : '—';

            return;
        }

        if ($column === 'esp_related') {
            $n = count(Meta::toIdArray(Meta::get($post_id, 'mortabet_mahsole_2', 'post', [])));
            echo $n > 0 ? esc_html((string) $n) : '—';
        }
    }

    public function save(int $post_id): void
    {
        if (!Meta::canSavePost($post_id)) {
            return;
        }

        foreach (['second-image', 'three-image', 'foure-image', 'five-image', 'six-image'] as $key) {
            Meta::saveInt($post_id, $key);
        }

        Meta::saveText($post_id, 'finish-pro-time');
        Meta::saveIdArray($post_id, 'mortabet_mahsole_2');
        Meta::saveHreflang($post_id);
    }
}
