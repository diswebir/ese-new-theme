<?php
/**
 * `projects` post type and its taxonomies.
 *
 * Slugs, rewrite rules and archive behaviour mirror the production database
 * exactly (`projects`, `project_type`, `city`), so every existing permalink,
 * taxonomy term and JetEngine relation keeps resolving to the same URL.
 *
 * @package ErfanSanatPro
 * @since   1.0.0
 */

declare( strict_types = 1 );

namespace ErfanSanatPro\PostTypes;

use ErfanSanatPro\Compatibility\JetEngine;
use ErfanSanatPro\Contracts\Bootable;
use ErfanSanatPro\Support\Schema;
use ErfanSanatPro\Views\Counter;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the portfolio content model.
 */
final class Projects implements Bootable {

	/**
	 * {@inheritDoc}
	 */
	public function id(): string {
		return 'post-types.projects';
	}

	/**
	 * {@inheritDoc}
	 */
	public function register(): void {
		// Priority 11: late enough to detect a JetEngine registration that
		// already happened on `init` priority 10, early enough for queries.
		add_action( 'init', array( $this, 'register_post_type' ), 11 );
		add_action( 'init', array( $this, 'register_taxonomies' ), 11 );

		add_filter( 'manage_' . Schema::POST_TYPE_PROJECT . '_posts_columns', array( $this, 'filter_admin_columns' ) );
		add_action( 'manage_' . Schema::POST_TYPE_PROJECT . '_posts_custom_column', array( $this, 'render_admin_column' ), 10, 2 );
		add_filter( 'manage_edit-' . Schema::POST_TYPE_PROJECT . '_sortable_columns', array( $this, 'filter_sortable_columns' ) );
		add_action( 'pre_get_posts', array( $this, 'handle_admin_ordering' ) );

		add_filter( 'enter_title_here', array( $this, 'filter_title_placeholder' ), 10, 2 );
	}

	/**
	 * {@inheritDoc}
	 */
	public function boot(): void {
		// Registration happens on `init`; nothing else to boot.
	}

	/**
	 * Register the `projects` post type unless something else already owns it.
	 */
	public function register_post_type(): void {
		if ( JetEngine::is_registered_elsewhere( Schema::POST_TYPE_PROJECT ) ) {
			return;
		}

		$labels = array(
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
			'not_found'             => __( 'پروژه‌ای یافت نشد.', 'erfansanat-pro' ),
			'not_found_in_trash'    => __( 'پروژه‌ای در زباله‌دان یافت نشد.', 'erfansanat-pro' ),
			'featured_image'        => __( 'تصویر شاخص پروژه', 'erfansanat-pro' ),
			'set_featured_image'    => __( 'تعیین تصویر شاخص', 'erfansanat-pro' ),
			'remove_featured_image' => __( 'حذف تصویر شاخص', 'erfansanat-pro' ),
			'use_featured_image'    => __( 'استفاده به عنوان تصویر شاخص', 'erfansanat-pro' ),
			'archives'              => __( 'آرشیو پروژه‌ها', 'erfansanat-pro' ),
			'attributes'            => __( 'ویژگی‌های پروژه', 'erfansanat-pro' ),
			'insert_into_item'      => __( 'افزودن به پروژه', 'erfansanat-pro' ),
			'uploaded_to_this_item' => __( 'بارگذاری شده در این پروژه', 'erfansanat-pro' ),
			'filter_items_list'     => __( 'فیلتر فهرست پروژه‌ها', 'erfansanat-pro' ),
			'items_list_navigation' => __( 'پیمایش فهرست پروژه‌ها', 'erfansanat-pro' ),
			'items_list'            => __( 'فهرست پروژه‌ها', 'erfansanat-pro' ),
		);

		/**
		 * Filters the post type arguments of `projects`.
		 *
		 * @param array<string, mixed> $args Registration arguments.
		 */
		$args = apply_filters(
			'erfansanat/post_type/projects/args',
			array(
				'labels'                => $labels,
				'description'           => __( 'پروژه‌های اجرا شده عرفان صنعت اصفهان', 'erfansanat-pro' ),
				'public'                => true,
				'publicly_queryable'    => true,
				'show_ui'               => true,
				'show_in_menu'          => true,
				'show_in_nav_menus'     => true,
				'show_in_admin_bar'     => true,
				'show_in_rest'          => true,
				'rest_base'             => 'projects',
				'menu_position'         => 20,
				'menu_icon'             => 'dashicons-portfolio',
				'hierarchical'          => false,
				'has_archive'           => true,
				'rewrite'               => array(
					'slug'       => 'projects',
					'with_front' => false,
					'feeds'      => true,
					'pages'      => true,
				),
				'query_var'             => true,
				'capability_type'       => 'post',
				'map_meta_cap'          => true,
				'supports'              => array( 'title', 'editor', 'thumbnail', 'excerpt', 'author', 'revisions', 'custom-fields', 'page-attributes' ),
				'taxonomies'            => array( Schema::TAX_PROJECT_TYPE, Schema::TAX_CITY ),
				'delete_with_user'      => false,
				'exclude_from_search'   => false,
				'can_export'            => true,
			)
		);

		register_post_type( Schema::POST_TYPE_PROJECT, $args );
	}

	/**
	 * Register the `project_type` and `city` taxonomies.
	 */
	public function register_taxonomies(): void {
		$taxonomies = array(
			Schema::TAX_PROJECT_TYPE => array(
				'singular'     => __( 'نوع پروژه', 'erfansanat-pro' ),
				'plural'       => __( 'انواع پروژه', 'erfansanat-pro' ),
				'description'  => __( 'دسته‌بندی پروژه بر اساس نوع اجرا', 'erfansanat-pro' ),
				'rewrite_slug' => 'project_type',
			),
			Schema::TAX_CITY         => array(
				'singular'     => __( 'شهر', 'erfansanat-pro' ),
				'plural'       => __( 'شهرها', 'erfansanat-pro' ),
				'description'  => __( 'محل اجرای پروژه', 'erfansanat-pro' ),
				'rewrite_slug' => 'city',
			),
		);

		foreach ( $taxonomies as $slug => $config ) {
			if ( ! JetEngine::may_register_taxonomy( $slug ) ) {
				continue;
			}

			$labels = array(
				'name'              => $config['plural'],
				'singular_name'     => $config['singular'],
				'menu_name'         => $config['plural'],
				'all_items'         => sprintf( /* translators: %s: taxonomy plural name. */ __( 'همه %s', 'erfansanat-pro' ), $config['plural'] ),
				'edit_item'         => sprintf( /* translators: %s: taxonomy singular name. */ __( 'ویرایش %s', 'erfansanat-pro' ), $config['singular'] ),
				'view_item'         => sprintf( /* translators: %s: taxonomy singular name. */ __( 'مشاهده %s', 'erfansanat-pro' ), $config['singular'] ),
				'update_item'       => sprintf( /* translators: %s: taxonomy singular name. */ __( 'به‌روزرسانی %s', 'erfansanat-pro' ), $config['singular'] ),
				'add_new_item'      => sprintf( /* translators: %s: taxonomy singular name. */ __( 'افزودن %s جدید', 'erfansanat-pro' ), $config['singular'] ),
				'new_item_name'     => sprintf( /* translators: %s: taxonomy singular name. */ __( 'نام %s جدید', 'erfansanat-pro' ), $config['singular'] ),
				'search_items'      => sprintf( /* translators: %s: taxonomy plural name. */ __( 'جستجوی %s', 'erfansanat-pro' ), $config['plural'] ),
				'not_found'         => __( 'موردی یافت نشد.', 'erfansanat-pro' ),
				'back_to_items'     => sprintf( /* translators: %s: taxonomy plural name. */ __( 'بازگشت به %s', 'erfansanat-pro' ), $config['plural'] ),
				'parent_item'       => __( 'والد', 'erfansanat-pro' ),
				'parent_item_colon' => __( 'والد:', 'erfansanat-pro' ),
			);

			/**
			 * Filters the rewrite slug of a project taxonomy.
			 *
			 * @param string $slug     Rewrite slug.
			 * @param string $taxonomy Taxonomy slug.
			 */
			$rewrite_slug = (string) apply_filters( 'erfansanat/taxonomy_rewrite_slug', $config['rewrite_slug'], $slug );

			/**
			 * Filters the registration arguments of a project taxonomy.
			 *
			 * @param array<string, mixed> $args     Registration arguments.
			 * @param string               $taxonomy Taxonomy slug.
			 */
			$args = apply_filters(
				'erfansanat/taxonomy/args',
				array(
					'labels'             => $labels,
					'description'        => $config['description'],
					'public'             => true,
					'publicly_queryable' => true,
					'hierarchical'       => true,
					'show_ui'            => true,
					'show_in_menu'       => true,
					'show_in_nav_menus'  => true,
					'show_in_rest'       => true,
					'rest_base'          => $slug,
					'show_tagcloud'      => false,
					'show_admin_column'  => true,
					'show_in_quick_edit' => true,
					'query_var'          => true,
					'rewrite'            => array(
						'slug'         => $rewrite_slug,
						'with_front'   => false,
						'hierarchical' => true,
					),
					'capabilities'       => array(
						'manage_terms' => 'manage_categories',
						'edit_terms'   => 'manage_categories',
						'delete_terms' => 'manage_categories',
						'assign_terms' => 'edit_posts',
					),
				),
				$slug
			);

			register_taxonomy( $slug, array( Schema::POST_TYPE_PROJECT ), $args );
		}
	}

	/**
	 * Add project specific admin columns.
	 *
	 * @param array<string, string> $columns Existing columns.
	 *
	 * @return array<string, string>
	 */
	public function filter_admin_columns( array $columns ): array {
		$new = array();

		foreach ( $columns as $key => $label ) {
			$new[ $key ] = $label;

			if ( 'title' === $key ) {
				$new['esp_thumbnail'] = __( 'تصویر', 'erfansanat-pro' );
			}
		}

		$new['taxonomy-' . Schema::TAX_PROJECT_TYPE] = __( 'نوع پروژه', 'erfansanat-pro' );
		$new['taxonomy-' . Schema::TAX_CITY]         = __( 'شهر', 'erfansanat-pro' );
		$new['esp_finish_time']                      = __( 'زمان تحویل', 'erfansanat-pro' );
		$new['esp_related_products']                 = __( 'محصولات مرتبط', 'erfansanat-pro' );
		$new['esp_views']                            = __( 'بازدید', 'erfansanat-pro' );
		$new['esp_hreflang']                         = __( 'زبان‌ها', 'erfansanat-pro' );

		return $new;
	}

	/**
	 * Render the custom admin columns.
	 *
	 * @param string $column  Column key.
	 * @param int    $post_id Project ID.
	 */
	public function render_admin_column( string $column, int $post_id ): void {
		switch ( $column ) {
			case 'esp_thumbnail':
				$thumbnail = get_the_post_thumbnail( $post_id, array( 80, 60 ), array( 'style' => 'max-width:80px;height:auto;border-radius:4px;' ) );
				echo $thumbnail !== '' ? wp_kses_post( $thumbnail ) : '&mdash;';
				break;

			case 'esp_finish_time':
				$value = \ErfanSanatPro\Support\Meta::string( $post_id, Schema::M_PROJECT_FINISH_TIME );
				echo '' !== $value ? esc_html( $value ) : '&mdash;';
				break;

			case 'esp_related_products':
				$ids = \ErfanSanatPro\Support\Meta::ids( $post_id, Schema::M_PROJECT_RELATED_PRODUCTS );
				echo $ids === array() ? '&mdash;' : esc_html( number_format_i18n( count( $ids ) ) );
				break;

			case 'esp_views':
				echo esc_html( number_format_i18n( Counter::get( $post_id ) ) );
				break;

			case 'esp_hreflang':
				$urls  = \ErfanSanatPro\Support\Meta::hreflang( $post_id );
				$parts = array();

				foreach ( $urls as $lang => $url ) {
					$parts[] = sprintf(
						'<span title="%1$s" style="display:inline-block;padding:1px 6px;margin:1px;border-radius:3px;background:#eef2f7;font-size:11px;">%2$s</span>',
						esc_attr( $url ),
						esc_html( strtoupper( $lang ) )
					);
				}

				echo $parts === array()
					? '<span style="color:#b32d2e;">&mdash;</span>'
					: wp_kses_post( implode( ' ', $parts ) );
				break;
		}
	}

	/**
	 * Make the custom columns sortable.
	 *
	 * @param array<string, string> $columns Sortable columns.
	 *
	 * @return array<string, string>
	 */
	public function filter_sortable_columns( array $columns ): array {
		$columns['esp_views']       = 'esp_views';
		$columns['esp_finish_time'] = 'esp_finish_time';

		return $columns;
	}

	/**
	 * Apply the ordering of the custom sortable columns.
	 *
	 * @param \WP_Query $query Query being prepared.
	 */
	public function handle_admin_ordering( \WP_Query $query ): void {
		if ( ! is_admin() || ! $query->is_main_query() ) {
			return;
		}

		if ( Schema::POST_TYPE_PROJECT !== $query->get( 'post_type' ) ) {
			return;
		}

		switch ( $query->get( 'orderby' ) ) {
			case 'esp_views':
				$query->set( 'meta_key', Schema::M_VIEWS );
				$query->set( 'orderby', 'meta_value_num' );
				break;

			case 'esp_finish_time':
				$query->set( 'meta_key', Schema::M_PROJECT_FINISH_TIME );
				$query->set( 'orderby', 'meta_value' );
				break;
		}
	}

	/**
	 * Better placeholder inside the project title field.
	 *
	 * @param string   $text    Current placeholder.
	 * @param \WP_Post $post    Post being edited.
	 */
	public function filter_title_placeholder( string $text, \WP_Post $post ): string {
		if ( Schema::POST_TYPE_PROJECT === $post->post_type ) {
			return __( 'نام پروژه را وارد کنید', 'erfansanat-pro' );
		}

		return $text;
	}
}
