<?php
/**
 * Custom post type `projects` and hierarchical taxonomies `project_type`, `city`.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanatPro\CPT;

use ErfanSanatPro\Support\Options;

defined('ABSPATH') || exit;

final class ProjectsCPT
{
    private static ?self $instance = null;

    public const POST_TYPE = 'projects';

    public const TAX_TYPE = 'project_type';

    public const TAX_CITY = 'city';

    public static function instance(): self
    {
        return self::$instance ??= new self();
    }

    private function __construct()
    {
    }

    public function hooks(): void
    {
        add_action('init', [$this, 'register']);
        add_action('init', [$this, 'maybeFlushRewrites'], 20);
        add_action('restrict_manage_posts', [$this, 'adminFilters'], 10, 2);
        add_action('load-edit.php', [$this, 'normalizeFilters']);
        add_action('pre_get_posts', [$this, 'archiveQuery']);
    }

    public function register(): void
    {
        register_post_type(self::POST_TYPE, [
            'labels' => [
                'name'                     => __('پروژه‌ها', 'erfansanat-pro'),
                'singular_name'            => __('پروژه', 'erfansanat-pro'),
                'add_new'                  => __('افزودن پروژه', 'erfansanat-pro'),
                'add_new_item'             => __('افزودن پروژه جدید', 'erfansanat-pro'),
                'edit_item'                => __('ویرایش پروژه', 'erfansanat-pro'),
                'new_item'                 => __('پروژه جدید', 'erfansanat-pro'),
                'view_item'                => __('مشاهده پروژه', 'erfansanat-pro'),
                'view_items'               => __('مشاهده پروژه‌ها', 'erfansanat-pro'),
                'search_items'             => __('جستجوی پروژه‌ها', 'erfansanat-pro'),
                'not_found'                => __('پروژه‌ای یافت نشد.', 'erfansanat-pro'),
                'not_found_in_trash'       => __('پروژه‌ای در زباله‌دان یافت نشد.', 'erfansanat-pro'),
                'all_items'                => __('همه پروژه‌ها', 'erfansanat-pro'),
                'archives'                 => __('بایگانی پروژه‌ها', 'erfansanat-pro'),
                'attributes'               => __('ویژگی‌های پروژه', 'erfansanat-pro'),
                'insert_into_item'         => __('درج در پروژه', 'erfansanat-pro'),
                'uploaded_to_this_item'    => __('بارگذاری‌شده برای این پروژه', 'erfansanat-pro'),
                'featured_image'           => __('تصویر شاخص پروژه', 'erfansanat-pro'),
                'set_featured_image'       => __('تنظیم تصویر شاخص', 'erfansanat-pro'),
                'remove_featured_image'    => __('حذف تصویر شاخص', 'erfansanat-pro'),
                'use_featured_image'       => __('استفاده به‌عنوان تصویر شاخص', 'erfansanat-pro'),
                'menu_name'                => __('پروژه‌ها', 'erfansanat-pro'),
                'name_admin_bar'           => __('پروژه', 'erfansanat-pro'),
                'item_published'           => __('پروژه منتشر شد.', 'erfansanat-pro'),
                'item_published_privately' => __('پروژه به‌صورت خصوصی منتشر شد.', 'erfansanat-pro'),
                'item_reverted_to_draft'   => __('پروژه به پیش‌نویس برگشت.', 'erfansanat-pro'),
                'item_scheduled'           => __('انتشار پروژه زمان‌بندی شد.', 'erfansanat-pro'),
                'item_updated'             => __('پروژه به‌روزرسانی شد.', 'erfansanat-pro'),
                'filter_items_list'        => __('فیلتر فهرست پروژه‌ها', 'erfansanat-pro'),
            ],
            'public'             => true,
            'publicly_queryable' => true,
            'show_ui'            => true,
            'show_in_menu'       => true,
            'show_in_nav_menus'  => true,
            'show_in_admin_bar'  => true,
            'show_in_rest'       => true,
            'has_archive'        => true,
            'rewrite'            => [
                'slug'       => 'projects',
                'with_front' => false,
            ],
            'query_var'          => true,
            'capability_type'    => 'post',
            'map_meta_cap'       => true,
            'hierarchical'       => false,
            'menu_position'      => 6,
            'menu_icon'          => 'dashicons-lightbulb',
            'supports'           => [
                'title',
                'editor',
                'thumbnail',
                'excerpt',
                'custom-fields',
                'revisions',
                'author',
            ],
        ]);

        register_taxonomy(self::TAX_TYPE, [self::POST_TYPE], [
            'labels' => [
                'name'              => __('انواع پروژه', 'erfansanat-pro'),
                'singular_name'     => __('نوع پروژه', 'erfansanat-pro'),
                'search_items'      => __('جستجوی نوع پروژه', 'erfansanat-pro'),
                'all_items'         => __('همه انواع پروژه', 'erfansanat-pro'),
                'parent_item'       => __('نوع والد', 'erfansanat-pro'),
                'parent_item_colon' => __('نوع والد:', 'erfansanat-pro'),
                'edit_item'         => __('ویرایش نوع پروژه', 'erfansanat-pro'),
                'update_item'       => __('به‌روزرسانی نوع پروژه', 'erfansanat-pro'),
                'add_new_item'      => __('افزودن نوع پروژه', 'erfansanat-pro'),
                'new_item_name'     => __('نام نوع پروژه جدید', 'erfansanat-pro'),
                'menu_name'         => __('نوع پروژه', 'erfansanat-pro'),
                'not_found'         => __('نوع پروژه‌ای یافت نشد.', 'erfansanat-pro'),
                'back_to_items'     => __('بازگشت به انواع پروژه', 'erfansanat-pro'),
            ],
            'public'            => true,
            'hierarchical'      => true,
            'show_ui'           => true,
            'show_admin_column' => true,
            'show_in_nav_menus' => true,
            'show_in_rest'      => true,
            'show_tagcloud'     => false,
            'query_var'         => true,
            'rewrite'           => [
                'slug'         => 'project_type',
                'with_front'   => false,
                'hierarchical' => true,
            ],
        ]);

        register_taxonomy(self::TAX_CITY, [self::POST_TYPE], [
            'labels' => [
                'name'              => __('محل‌های پروژه', 'erfansanat-pro'),
                'singular_name'     => __('محل پروژه', 'erfansanat-pro'),
                'search_items'      => __('جستجوی محل پروژه', 'erfansanat-pro'),
                'all_items'         => __('همه محل‌های پروژه', 'erfansanat-pro'),
                'parent_item'       => __('محل والد', 'erfansanat-pro'),
                'parent_item_colon' => __('محل والد:', 'erfansanat-pro'),
                'edit_item'         => __('ویرایش محل پروژه', 'erfansanat-pro'),
                'update_item'       => __('به‌روزرسانی محل پروژه', 'erfansanat-pro'),
                'add_new_item'      => __('افزودن محل پروژه', 'erfansanat-pro'),
                'new_item_name'     => __('نام محل پروژه جدید', 'erfansanat-pro'),
                'menu_name'         => __('محل پروژه', 'erfansanat-pro'),
                'not_found'         => __('محل پروژه‌ای یافت نشد.', 'erfansanat-pro'),
                'back_to_items'     => __('بازگشت به محل‌های پروژه', 'erfansanat-pro'),
            ],
            'public'            => true,
            'hierarchical'      => true,
            'show_ui'           => true,
            'show_admin_column' => true,
            'show_in_nav_menus' => true,
            'show_in_rest'      => true,
            'show_tagcloud'     => false,
            'query_var'         => true,
            'rewrite'           => [
                'slug'         => 'city',
                'with_front'   => false,
                'hierarchical' => true,
            ],
        ]);
    }

    public function maybeFlushRewrites(): void
    {
        if (get_option('esp_rewrite_flushed') === ERFAN_SANAT_PRO_VERSION) {
            return;
        }

        flush_rewrite_rules(false);
        update_option('esp_rewrite_flushed', ERFAN_SANAT_PRO_VERSION, false);
    }

    public function normalizeFilters(): void
    {
        $postType = isset($_GET['post_type'])
            ? sanitize_key(wp_unslash((string) $_GET['post_type']))
            : '';

        if ($postType !== self::POST_TYPE) {
            return;
        }

        foreach ([self::TAX_TYPE, self::TAX_CITY] as $taxonomy) {
            if (!isset($_GET[$taxonomy])) {
                continue;
            }

            $value = sanitize_text_field(wp_unslash((string) $_GET[$taxonomy]));
            if ($value === '' || $value === '0') {
                unset($_GET[$taxonomy]);
            }
        }
    }

    public function adminFilters(string $post_type, string $which = ''): void
    {
        unset($which);

        if ($post_type !== self::POST_TYPE) {
            return;
        }

        $this->dropdown(self::TAX_TYPE, __('همه انواع پروژه', 'erfansanat-pro'));
        $this->dropdown(self::TAX_CITY, __('همه محل‌های پروژه', 'erfansanat-pro'));
    }

    private function dropdown(string $taxonomy, string $allLabel): void
    {
        $selected = isset($_GET[$taxonomy])
            ? sanitize_text_field(wp_unslash((string) $_GET[$taxonomy]))
            : '';

        wp_dropdown_categories([
            'taxonomy'        => $taxonomy,
            'name'            => $taxonomy,
            'orderby'         => 'name',
            'hierarchical'    => true,
            'show_count'      => true,
            'hide_empty'      => false,
            'value_field'     => 'slug',
            'selected'        => $selected,
            'show_option_all' => $allLabel,
            'class'           => 'esp-admin-filter postform',
        ]);
    }

    public function archiveQuery(\WP_Query $query): void
    {
        if (is_admin() || !$query->is_main_query()) {
            return;
        }

        if ($query->is_post_type_archive(self::POST_TYPE) || $query->is_tax([self::TAX_TYPE, self::TAX_CITY])) {
            $query->set('posts_per_page', max(1, Options::int('projects.per_page', 9)));
        }

        if ($query->is_post_type_archive(self::POST_TYPE)) {
            $taxQuery = ['relation' => 'AND'];
            $used     = false;

            foreach ([self::TAX_TYPE, self::TAX_CITY] as $taxonomy) {
                $slug = isset($_GET[$taxonomy])
                    ? sanitize_title((string) wp_unslash($_GET[$taxonomy]))
                    : '';
                if ($slug === '' || $slug === '0') {
                    continue;
                }
                $taxQuery[] = [
                    'taxonomy' => $taxonomy,
                    'field'    => 'slug',
                    'terms'    => $slug,
                ];
                $used = true;
            }

            if ($used) {
                $query->set('tax_query', $taxQuery);
            }
        }
    }
}
