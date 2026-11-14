<?php
/**
 * Projects post type, project taxonomies, and admin list filters.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanat\Theme\CPT;

final class ProjectsCPT {
	public function __construct() {
		add_action( 'init', array( $this, 'register_content_types' ), 5 );
		add_action( 'restrict_manage_posts', array( $this, 'render_admin_filters' ), 10, 2 );
	}

	/** Register the legacy-compatible project post type and taxonomies. */
	public function register_content_types(): void {
		$project_labels = array(
			'name'                  => __( 'پروژه‌ها', 'erfansanat-pro' ),
			'singular_name'         => __( 'پروژه', 'erfansanat-pro' ),
			'menu_name'             => __( 'پروژه‌ها', 'erfansanat-pro' ),
			'name_admin_bar'        => __( 'پروژه', 'erfansanat-pro' ),
			'add_new'               => __( 'افزودن پروژه', 'erfansanat-pro' ),
			'add_new_item'          => __( 'افزودن پروژه جدید', 'erfansanat-pro' ),
			'new_item'              => __( 'پروژه جدید', 'erfansanat-pro' ),
			'edit_item'             => __( 'ویرایش پروژه', 'erfansanat-pro' ),
			'view_item'             => __( 'مشاهده پروژه', 'erfansanat-pro' ),
			'view_items'            => __( 'مشاهده پروژه‌ها', 'erfansanat-pro' ),
			'all_items'             => __( 'همه پروژه‌ها', 'erfansanat-pro' ),
			'search_items'          => __( 'جستجوی پروژه‌ها', 'erfansanat-pro' ),
			'not_found'             => __( 'پروژه‌ای پیدا نشد.', 'erfansanat-pro' ),
			'not_found_in_trash'    => __( 'پروژه‌ای در زباله‌دان نیست.', 'erfansanat-pro' ),
			'archives'              => __( 'بایگانی پروژه‌ها', 'erfansanat-pro' ),
			'attributes'            => __( 'ویژگی‌های پروژه', 'erfansanat-pro' ),
			'insert_into_item'      => __( 'درج در پروژه', 'erfansanat-pro' ),
			'uploaded_to_this_item' => __( 'بارگذاری‌شده برای این پروژه', 'erfansanat-pro' ),
			'filter_items_list'     => __( 'فیلتر فهرست پروژه‌ها', 'erfansanat-pro' ),
			'items_list_navigation' => __( 'پیمایش فهرست پروژه‌ها', 'erfansanat-pro' ),
			'items_list'            => __( 'فهرست پروژه‌ها', 'erfansanat-pro' ),
		);

		register_post_type(
			'projects',
			array(
				'labels'              => $project_labels,
				'public'              => true,
				'publicly_queryable'  => true,
				'show_ui'             => true,
				'show_in_menu'        => true,
				'show_in_rest'        => true,
				'rest_base'           => 'projects',
				'query_var'           => true,
				'rewrite'             => array(
					'slug'       => 'projects',
					'with_front' => false,
				),
				'has_archive'         => true,
				'hierarchical'        => false,
				'menu_position'       => 21,
				'menu_icon'           => 'dashicons-building',
				'supports'            => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions' ),
				'taxonomies'          => array( 'project_type', 'city' ),
				'capability_type'     => 'post',
				'map_meta_cap'        => true,
				'exclude_from_search' => false,
				'can_export'          => true,
			)
		);

		$this->register_project_taxonomy(
			'project_type',
			__( 'نوع پروژه', 'erfansanat-pro' ),
			__( 'انواع پروژه', 'erfansanat-pro' ),
			'project_type'
		);
		$this->register_project_taxonomy(
			'city',
			__( 'محل پروژه', 'erfansanat-pro' ),
			__( 'شهرها و محل‌های پروژه', 'erfansanat-pro' ),
			'city'
		);
	}

	/**
	 * Register one hierarchical project taxonomy.
	 *
	 * @param string $taxonomy Taxonomy name.
	 * @param string $singular Singular Persian label.
	 * @param string $plural   Plural Persian label.
	 * @param string $rewrite  Legacy rewrite slug.
	 */
	private function register_project_taxonomy( string $taxonomy, string $singular, string $plural, string $rewrite ): void {
		register_taxonomy(
			$taxonomy,
			array( 'projects' ),
			array(
				'labels' => array(
					'name'                       => $plural,
					'singular_name'              => $singular,
					'menu_name'                  => $plural,
					'all_items'                  => sprintf( __( 'همه %s', 'erfansanat-pro' ), $plural ),
					'edit_item'                  => sprintf( __( 'ویرایش %s', 'erfansanat-pro' ), $singular ),
					'view_item'                  => sprintf( __( 'مشاهده %s', 'erfansanat-pro' ), $singular ),
					'update_item'                => sprintf( __( 'به‌روزرسانی %s', 'erfansanat-pro' ), $singular ),
					'add_new_item'               => sprintf( __( 'افزودن %s جدید', 'erfansanat-pro' ), $singular ),
					'new_item_name'              => sprintf( __( 'نام %s جدید', 'erfansanat-pro' ), $singular ),
					'parent_item'                => sprintf( __( '%s والد', 'erfansanat-pro' ), $singular ),
					'parent_item_colon'          => sprintf( __( '%s والد:', 'erfansanat-pro' ), $singular ),
					'search_items'               => sprintf( __( 'جستجوی %s', 'erfansanat-pro' ), $plural ),
					'popular_items'              => sprintf( __( '%s پرکاربرد', 'erfansanat-pro' ), $plural ),
					'not_found'                  => sprintf( __( '%s پیدا نشد.', 'erfansanat-pro' ), $singular ),
					'no_terms'                   => sprintf( __( 'بدون %s', 'erfansanat-pro' ), $singular ),
					'items_list_navigation'      => sprintf( __( 'پیمایش فهرست %s', 'erfansanat-pro' ), $plural ),
					'items_list'                 => sprintf( __( 'فهرست %s', 'erfansanat-pro' ), $plural ),
					'back_to_items'              => sprintf( __( '← بازگشت به %s', 'erfansanat-pro' ), $plural ),
				'separate_items_with_commas' => __( 'موارد را با ویرگول جدا کنید', 'erfansanat-pro' ),
					'add_or_remove_items'         => __( 'افزودن یا حذف موارد', 'erfansanat-pro' ),
					'choose_from_most_used'       => __( 'انتخاب از موارد پرکاربرد', 'erfansanat-pro' ),
					'filter_by_item'              => sprintf( __( 'فیلتر بر اساس %s', 'erfansanat-pro' ), $singular ),
				),
				'public'            => true,
				'publicly_queryable'=> true,
				'hierarchical'      => true,
				'show_ui'           => true,
				'show_admin_column' => true,
				'show_in_rest'      => true,
				'query_var'         => true,
				'rewrite'           => array(
					'slug'         => $rewrite,
					'with_front'   => false,
					'hierarchical' => true,
				),
				'show_tagcloud'     => false,
				'show_in_quick_edit'=> true,
			)
		);
	}

	/** Add project-type and city dropdowns above the projects admin table. */
	public function render_admin_filters( string $post_type, string $which = 'top' ): void {
		if ( 'projects' !== $post_type || 'top' !== $which ) {
			return;
		}

		$filters = array(
			'project_type' => __( 'همه انواع پروژه', 'erfansanat-pro' ),
			'city'         => __( 'همه محل‌های پروژه', 'erfansanat-pro' ),
		);

		foreach ( $filters as $taxonomy => $label ) {
			if ( ! taxonomy_exists( $taxonomy ) ) {
				continue;
			}

			$raw_selected = isset( $_GET[ $taxonomy ] ) ? wp_unslash( $_GET[ $taxonomy ] ) : '';
			$selected     = is_scalar( $raw_selected ) ? sanitize_text_field( (string) $raw_selected ) : '';
			$dropdown = wp_dropdown_categories(
				array(
					'show_option_all' => $label,
					'taxonomy'        => $taxonomy,
					'name'            => $taxonomy,
					'id'              => 'filter-' . $taxonomy,
					'class'           => 'postform es-project-taxonomy-filter',
					'orderby'         => 'name',
					'order'           => 'ASC',
					'hierarchical'    => true,
					'hide_empty'      => false,
					'show_count'      => false,
					'value_field'     => 'slug',
					'selected'        => $selected,
					'echo'            => false,
				)
			);

			if ( is_string( $dropdown ) ) {
				echo $dropdown; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Generated by wp_dropdown_categories().
			}
		}
	}
}
