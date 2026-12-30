<?php
/**
 * Projects Custom Post Type Registration and Admin Columns.
 *
 * @package ErfanSanat\Theme\PostTypes
 */

namespace ErfanSanat\Theme\PostTypes;

defined('ABSPATH') || exit;

class Projects {

    /**
     * Post type slug.
     */
    public const POST_TYPE = 'projects';

    /**
     * Initialize Projects post type.
     */
    public static function init(): void {
        $instance = new self();
        $instance->registerHooks();
    }

    /**
     * Register WordPress hooks.
     */
    public function registerHooks(): void {
        add_action('init', [$this, 'registerPostType']);
        add_filter('manage_projects_posts_columns', [$this, 'customizeAdminColumns']);
        add_action('manage_projects_posts_custom_column', [$this, 'renderCustomColumns'], 10, 2);
        add_action('restrict_manage_posts', [$this, 'addTaxonomyFilters']);
    }

    /**
     * Register the 'projects' custom post type.
     */
    public function registerPostType(): void {
        $labels = [
            'name'                  => _x('پروژه‌ها', 'Post Type General Name', 'erfansanat'),
            'singular_name'         => _x('پروژه', 'Post Type Singular Name', 'erfansanat'),
            'menu_name'             => __('پروژه‌ها', 'erfansanat'),
            'name_admin_bar'        => __('پروژه', 'erfansanat'),
            'archives'              => __('آرشیو پروژه‌ها', 'erfansanat'),
            'attributes'            => __('ویژگی‌های پروژه', 'erfansanat'),
            'parent_item_colon'     => __('پروژه والد:', 'erfansanat'),
            'all_items'             => __('همه پروژه‌ها', 'erfansanat'),
            'add_new_item'          => __('افزودن پروژه جدید', 'erfansanat'),
            'add_new'               => __('افزودن جدید', 'erfansanat'),
            'new_item'              => __('پروژه جدید', 'erfansanat'),
            'edit_item'             => __('ویرایش پروژه', 'erfansanat'),
            'update_item'           => __('به‌روزرسانی پروژه', 'erfansanat'),
            'view_item'             => __('مشاهده پروژه', 'erfansanat'),
            'view_items'            => __('مشاهده پروژه‌ها', 'erfansanat'),
            'search_items'          => __('جستجوی پروژه', 'erfansanat'),
            'not_found'             => __('پروژه‌ای یافت نشد', 'erfansanat'),
            'not_found_in_trash'    => __('پروژه‌ای در سطل زباله یافت نشد', 'erfansanat'),
            'featured_image'        => __('تصویر شاخص پروژه', 'erfansanat'),
            'set_featured_image'    => __('تنظیم تصویر شاخص', 'erfansanat'),
            'remove_featured_image' => __('حذف تصویر شاخص', 'erfansanat'),
            'use_featured_image'    => __('استفاده به عنوان تصویر شاخص', 'erfansanat'),
            'insert_into_item'      => __('درج در پروژه', 'erfansanat'),
            'uploaded_to_this_item' => __('آپلود شده در این پروژه', 'erfansanat'),
            'items_list'            => __('لیست پروژه‌ها', 'erfansanat'),
            'items_list_navigation' => __('ناوبری لیست پروژه‌ها', 'erfansanat'),
            'filter_items_list'     => __('فیلتر لیست پروژه‌ها', 'erfansanat'),
        ];

        $args = [
            'label'                 => __('پروژه‌ها', 'erfansanat'),
            'description'           => __('پروژه‌های نورپردازی شهری و سازه‌های نوری اجرا شده', 'erfansanat'),
            'labels'                => $labels,
            'supports'              => ['title', 'editor', 'excerpt', 'thumbnail', 'comments', 'custom-fields', 'revisions'],
            'taxonomies'            => ['project_type', 'city'],
            'hierarchical'          => false,
            'public'                => true,
            'show_ui'               => true,
            'show_in_menu'          => true,
            'menu_position'         => 20,
            'menu_icon'             => 'dashicons-screenoptions',
            'show_in_admin_bar'     => true,
            'show_in_nav_menus'     => true,
            'can_export'            => true,
            'has_archive'           => true,
            'exclude_from_search'   => false,
            'publicly_queryable'    => true,
            'capability_type'       => 'post',
            'show_in_rest'          => true,
            'rewrite'               => [
                'slug'       => 'projects',
                'with_front' => false,
            ],
        ];

        register_post_type(self::POST_TYPE, $args);
    }

    /**
     * Customize admin table columns for projects.
     *
     * @param array $columns
     * @return array
     */
    public function customizeAdminColumns(array $columns): array {
        $newColumns = [];
        $insertedBeforeTitle = false;
        $insertedBeforeDate  = false;

        foreach ($columns as $key => $label) {
            if ($key === 'title' && !$insertedBeforeTitle) {
                $newColumns['thumbnail'] = __('تصویر', 'erfansanat');
                $insertedBeforeTitle     = true;
            }
            if ($key === 'date' && !$insertedBeforeDate) {
                $newColumns['taxonomy-project_type'] = $columns['taxonomy-project_type'] ?? __('نوع پروژه', 'erfansanat');
                $newColumns['taxonomy-city']         = $columns['taxonomy-city'] ?? __('شهر محل اجرا', 'erfansanat');
                $newColumns['finish_time']           = __('تاریخ تکمیل', 'erfansanat');
                $newColumns['same_key_hrefl']        = __('کلید Hreflang', 'erfansanat');
                $newColumns['views']                 = __('بازدید', 'erfansanat');
                $insertedBeforeDate                  = true;
            }
            if (!isset($newColumns[$key])) {
                $newColumns[$key] = $label;
            }
        }

        if (!$insertedBeforeTitle) {
            $newColumns['thumbnail'] = __('تصویر', 'erfansanat');
        }
        if (!$insertedBeforeDate) {
            $newColumns['finish_time']    = __('تاریخ تکمیل', 'erfansanat');
            $newColumns['same_key_hrefl'] = __('کلید Hreflang', 'erfansanat');
            $newColumns['views']          = __('بازدید', 'erfansanat');
        }

        return $newColumns;
    }

    /**
     * Render data in custom admin table columns.
     *
     * @param string $column
     * @param int $postId
     */
    public function renderCustomColumns(string $column, int $postId): void {
        switch ($column) {
            case 'thumbnail':
                if (has_post_thumbnail($postId)) {
                    echo get_the_post_thumbnail($postId, [60, 60], ['style' => 'border-radius: 6px; object-fit: cover;']);
                } else {
                    echo '<span style="color:#94a3b8;">—</span>';
                }
                break;

            case 'finish_time':
                $finish = get_post_meta($postId, 'finish-pro-time', true);
                echo $finish ? esc_html($finish) : '<span style="color:#94a3b8;">—</span>';
                break;

            case 'same_key_hrefl':
                $key = get_post_meta($postId, 'same_key_hrefl', true);
                echo $key ? '<code>' . esc_html($key) . '</code>' : '<span style="color:#94a3b8;">—</span>';
                break;

            case 'views':
                $views = get_post_meta($postId, 'number2-viewc', true);
                if (!$views) {
                    $views = get_post_meta($postId, 'number-viewc', true);
                }
                echo esc_html(number_format_i18n((int) $views));
                break;
        }
    }

    /**
     * Add dropdown taxonomy filters in projects admin list.
     *
     * @param string $postType
     */
    public function addTaxonomyFilters(string $postType): void {
        if ($postType !== self::POST_TYPE) {
            return;
        }

        $taxonomies = ['project_type', 'city'];
        foreach ($taxonomies as $taxonomy) {
            $selected = isset($_GET[$taxonomy]) ? sanitize_text_field(wp_unslash($_GET[$taxonomy])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only admin list filter, no state change
            $info = get_taxonomy($taxonomy);
            if (!$info) {
                continue;
            }

            wp_dropdown_categories([
                'show_option_all' => sprintf(__('همه %s', 'erfansanat'), $info->labels->name),
                'taxonomy'        => $taxonomy,
                'name'            => $taxonomy,
                'orderby'         => 'name',
                'selected'        => $selected,
                'show_count'      => true,
                'hide_empty'      => false,
                'value_field'     => 'slug',
            ]);
        }
    }
}
