<?php
/**
 * `projects` custom post type and its two hierarchical taxonomies.
 *
 * Slugs, rewrite rules and taxonomy names are byte-identical to the legacy
 * JetEngine registration so every existing permalink keeps resolving.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanat\Theme\CPT;

use ErfanSanat\Theme\Contracts\Bootable;
use ErfanSanat\Theme\Meta\Keys;

defined('ABSPATH') || exit;

/**
 * Registers `projects`, `project_type` and `city`, plus admin list filters.
 */
final class ProjectsCPT implements Bootable {

	/** Post type slug. */
	public const POST_TYPE = Keys::POST_TYPE_PROJECTS;

	/** Project type taxonomy slug. */
	public const TAX_PROJECT_TYPE = Keys::TAX_PROJECT_TYPE;

	/** Project location taxonomy slug. */
	public const TAX_CITY = Keys::TAX_CITY;

	/**
	 * Register hooks.
	 */
	public function boot(): void {
		add_action('init', array( $this, 'register' ), 5);
		add_action('restrict_manage_posts', array( $this, 'render_admin_filters' ));
	}

	/**
	 * Register the post type and both taxonomies.
	 */
	public function register(): void {
		register_post_type(self::POST_TYPE, $this->post_type_args());

		register_taxonomy(self::TAX_PROJECT_TYPE, array( self::POST_TYPE ), $this->project_type_args());
		register_taxonomy(self::TAX_CITY, array( self::POST_TYPE ), $this->city_args());
	}

	/**
	 * Post type arguments.
	 *
	 * @return array<string, mixed>
	 */
	private function post_type_args(): array {
		return array(
			'labels'             => $this->post_type_labels(),
			'description'        => __('پروژه‌های اجراشده و نمونه‌کارهای عرفان صنعت اصفهان.', 'erfansanat-pro'),
			'public'             => true,
			'publicly_queryable' => true,
			'show_ui'            => true,
			'show_in_menu'       => true,
			'show_in_nav_menus'  => true,
			'show_in_admin_bar'  => true,
			'show_in_rest'       => true,
			'rest_base'          => 'projects',
			'menu_position'      => 21,
			'menu_icon'          => 'dashicons-portfolio',
			'hierarchical'       => false,
			'has_archive'        => true,
			'rewrite'            => array(
				'slug'       => 'projects',
				'with_front' => true,
			),
			'query_var'          => true,
			'capability_type'    => 'post',
			'map_meta_cap'       => true,
			'can_export'         => true,
			'delete_with_user'   => false,
			'supports'           => array( 'title', 'editor', 'thumbnail', 'excerpt', 'revisions', 'page-attributes' ),
		);
	}

	/**
	 * Post type labels.
	 *
	 * @return array<string, string>
	 */
	private function post_type_labels(): array {
		return array(
			'name'                     => __('پروژه‌ها', 'erfansanat-pro'),
			'singular_name'            => __('پروژه', 'erfansanat-pro'),
			'menu_name'                => __('پروژه‌ها', 'erfansanat-pro'),
			'name_admin_bar'           => __('پروژه', 'erfansanat-pro'),
			'all_items'                => __('همه پروژه‌ها', 'erfansanat-pro'),
			'add_new'                  => __('افزودن پروژه', 'erfansanat-pro'),
			'add_new_item'             => __('افزودن پروژه جدید', 'erfansanat-pro'),
			'edit_item'                => __('ویرایش پروژه', 'erfansanat-pro'),
			'new_item'                 => __('پروژه جدید', 'erfansanat-pro'),
			'view_item'                => __('مشاهده پروژه', 'erfansanat-pro'),
			'view_items'               => __('مشاهده پروژه‌ها', 'erfansanat-pro'),
			'search_items'             => __('جستجوی پروژه‌ها', 'erfansanat-pro'),
			'not_found'                => __('پروژه‌ای یافت نشد.', 'erfansanat-pro'),
			'not_found_in_trash'       => __('پروژه‌ای در زباله‌دان یافت نشد.', 'erfansanat-pro'),
			'featured_image'           => __('تصویر شاخص پروژه', 'erfansanat-pro'),
			'set_featured_image'       => __('تعیین تصویر شاخص پروژه', 'erfansanat-pro'),
			'remove_featured_image'    => __('حذف تصویر شاخص پروژه', 'erfansanat-pro'),
			'use_featured_image'       => __('استفاده به‌عنوان تصویر شاخص پروژه', 'erfansanat-pro'),
			'archives'                 => __('آرشیو پروژه‌ها', 'erfansanat-pro'),
			'attributes'               => __('ویژگی‌های پروژه', 'erfansanat-pro'),
			'insert_into_item'         => __('درج در پروژه', 'erfansanat-pro'),
			'uploaded_to_this_item'    => __('بارگذاری‌شده در این پروژه', 'erfansanat-pro'),
			'items_list'               => __('فهرست پروژه‌ها', 'erfansanat-pro'),
			'items_list_navigation'    => __('پیمایش فهرست پروژه‌ها', 'erfansanat-pro'),
			'filter_items_list'        => __('فیلتر فهرست پروژه‌ها', 'erfansanat-pro'),
			'item_published'           => __('پروژه منتشر شد.', 'erfansanat-pro'),
			'item_updated'             => __('پروژه به‌روزرسانی شد.', 'erfansanat-pro'),
			'item_link'                => __('پیوند پروژه', 'erfansanat-pro'),
			'item_link_description'    => __('پیوندی به یک پروژه.', 'erfansanat-pro'),
		);
	}

	/**
	 * `project_type` taxonomy arguments.
	 *
	 * @return array<string, mixed>
	 */
	private function project_type_args(): array {
		return array_merge(
			$this->shared_taxonomy_args(),
			array(
				'labels' => array(
					'name'                       => __('انواع پروژه', 'erfansanat-pro'),
					'singular_name'              => __('نوع پروژه', 'erfansanat-pro'),
					'menu_name'                  => __('انواع پروژه', 'erfansanat-pro'),
					'all_items'                  => __('همه انواع پروژه', 'erfansanat-pro'),
					'edit_item'                  => __('ویرایش نوع پروژه', 'erfansanat-pro'),
					'view_item'                  => __('مشاهده نوع پروژه', 'erfansanat-pro'),
					'update_item'                => __('به‌روزرسانی نوع پروژه', 'erfansanat-pro'),
					'add_new_item'               => __('افزودن نوع پروژه جدید', 'erfansanat-pro'),
					'new_item_name'              => __('نام نوع پروژه جدید', 'erfansanat-pro'),
					'parent_item'                => __('نوع پروژه مادر', 'erfansanat-pro'),
					'parent_item_colon'          => __('نوع پروژه مادر:', 'erfansanat-pro'),
					'search_items'               => __('جستجوی انواع پروژه', 'erfansanat-pro'),
					'not_found'                  => __('نوع پروژه‌ای یافت نشد.', 'erfansanat-pro'),
					'no_terms'                   => __('نوع پروژه‌ای وجود ندارد.', 'erfansanat-pro'),
					'items_list'                 => __('فهرست انواع پروژه', 'erfansanat-pro'),
					'items_list_navigation'      => __('پیمایش فهرست انواع پروژه', 'erfansanat-pro'),
					'back_to_items'              => __('بازگشت به انواع پروژه', 'erfansanat-pro'),
					'filter_by_item'             => __('فیلتر بر اساس نوع پروژه', 'erfansanat-pro'),
					'separate_items_with_commas' => __('انواع پروژه را با کاما جدا کنید.', 'erfansanat-pro'),
					'add_or_remove_items'        => __('افزودن یا حذف انواع پروژه', 'erfansanat-pro'),
					'choose_from_most_used'      => __('انتخاب از پرکاربردترین انواع پروژه', 'erfansanat-pro'),
				),
			)
		);
	}

	/**
	 * `city` taxonomy arguments.
	 *
	 * @return array<string, mixed>
	 */
	private function city_args(): array {
		return array_merge(
			$this->shared_taxonomy_args(),
			array(
				'labels' => array(
					'name'                       => __('شهرها', 'erfansanat-pro'),
					'singular_name'              => __('شهر', 'erfansanat-pro'),
					'menu_name'                  => __('شهرها (محل پروژه)', 'erfansanat-pro'),
					'all_items'                  => __('همه شهرها', 'erfansanat-pro'),
					'edit_item'                  => __('ویرایش شهر', 'erfansanat-pro'),
					'view_item'                  => __('مشاهده شهر', 'erfansanat-pro'),
					'update_item'                => __('به‌روزرسانی شهر', 'erfansanat-pro'),
					'add_new_item'               => __('افزودن شهر جدید', 'erfansanat-pro'),
					'new_item_name'              => __('نام شهر جدید', 'erfansanat-pro'),
					'parent_item'                => __('مورد مادر (استان)', 'erfansanat-pro'),
					'parent_item_colon'          => __('مورد مادر (استان):', 'erfansanat-pro'),
					'search_items'               => __('جستجوی شهرها', 'erfansanat-pro'),
					'not_found'                  => __('شهری یافت نشد.', 'erfansanat-pro'),
					'no_terms'                   => __('شهری وجود ندارد.', 'erfansanat-pro'),
					'items_list'                 => __('فهرست شهرها', 'erfansanat-pro'),
					'items_list_navigation'      => __('پیمایش فهرست شهرها', 'erfansanat-pro'),
					'back_to_items'              => __('بازگشت به شهرها', 'erfansanat-pro'),
					'filter_by_item'             => __('فیلتر بر اساس شهر', 'erfansanat-pro'),
					'separate_items_with_commas' => __('شهرها را با کاما جدا کنید.', 'erfansanat-pro'),
					'add_or_remove_items'        => __('افزودن یا حذف شهرها', 'erfansanat-pro'),
					'choose_from_most_used'      => __('انتخاب از پرکاربردترین شهرها', 'erfansanat-pro'),
				),
			)
		);
	}

	/**
	 * Arguments shared by both project taxonomies.
	 *
	 * @return array<string, mixed>
	 */
	private function shared_taxonomy_args(): array {
		return array(
			'public'             => true,
			'publicly_queryable' => true,
			'hierarchical'       => true,
			'show_ui'            => true,
			'show_in_menu'       => true,
			'show_in_nav_menus'  => true,
			'show_in_rest'       => true,
			'show_admin_column'  => true,
			'query_var'          => true,
			'capabilities'       => array(
				'manage_terms' => 'manage_categories',
				'edit_terms'   => 'manage_categories',
				'delete_terms' => 'manage_categories',
				'assign_terms' => 'edit_posts',
			),
			'rewrite'            => array(
				'with_front' => true,
			),
		);
	}

	/**
	 * Dropdown filters on the `projects` admin list table.
	 *
	 * WordPress core reads taxonomy query vars from the list table request, so a
	 * select named exactly like the taxonomy filters the query natively.
	 *
	 * @param string $post_type Current list table post type.
	 */
	public function render_admin_filters( string $post_type ): void {
		if (self::POST_TYPE !== $post_type) {
			return;
		}

		if (! current_user_can('edit_posts')) {
			return;
		}

		$filters = array(
			self::TAX_PROJECT_TYPE => __('همه انواع پروژه', 'erfansanat-pro'),
			self::TAX_CITY         => __('همه شهرها', 'erfansanat-pro'),
		);

		foreach ($filters as $taxonomy => $all_label) {
			$this->render_taxonomy_dropdown($taxonomy, $all_label);
		}
	}

	/**
	 * Render one hierarchy-aware taxonomy dropdown.
	 *
	 * @param string $taxonomy  Taxonomy slug.
	 * @param string $all_label Label for the "all" option.
	 */
	private function render_taxonomy_dropdown( string $taxonomy, string $all_label ): void {
		if (! taxonomy_exists($taxonomy)) {
			return;
		}

		$terms = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => false,
				'orderby'    => 'name',
				'order'      => 'ASC',
			)
		);

		if (is_wp_error($terms) || array() === $terms) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only list table filter.
		$selected = isset($_GET[ $taxonomy ]) ? absint(wp_unslash($_GET[ $taxonomy ])) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		$taxonomy_object = get_taxonomy($taxonomy);
		$label           = $taxonomy_object instanceof \WP_Taxonomy
			? (string) $taxonomy_object->labels->singular_name
			: $taxonomy;

		printf(
			'<label class="screen-reader-text" for="erfansanat-filter-%1$s">%2$s</label>',
			esc_attr($taxonomy),
			esc_html(sprintf(/* translators: %s: taxonomy singular name. */ __('فیلتر بر اساس %s', 'erfansanat-pro'), $label))
		);

		printf(
			'<select name="%1$s" id="erfansanat-filter-%1$s" class="postform">',
			esc_attr($taxonomy)
		);

		/*
		 * The "all" option submits an empty value on purpose: WordPress core
		 * treats an empty taxonomy query var as "no filter", while `0` would be
		 * interpreted as a term ID and return an empty list.
		 */
		printf('<option value="">%s</option>', esc_html($all_label));

		foreach ($terms as $term) {
			printf(
				'<option value="%1$d"%2$s>%3$s</option>',
				(int) $term->term_id,
				selected($selected, (int) $term->term_id, false),
				esc_html($this->indent_term_name($term, $taxonomy))
			);
		}

		echo '</select>';
	}

	/**
	 * Indent nested terms so the hierarchy is visible inside a plain select.
	 *
	 * @param \WP_Term $term     Term object.
	 * @param string   $taxonomy Taxonomy slug.
	 */
	private function indent_term_name( \WP_Term $term, string $taxonomy ): string {
		$depth = count(get_ancestors($term->term_id, $taxonomy, 'taxonomy'));

		return $depth > 0 ? str_repeat('— ', $depth) . $term->name : $term->name;
	}
}
