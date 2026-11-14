<?php
/**
 * Custom post types.
 *
 * Registers the exact `projects` post type the site has always used (JetEngine
 * previously did this). Slug, rewrite slug and archive slug all match, so every
 * existing permalink keeps working — including URLs like
 * https://erfansanat.com/projects/چراغ-خياباني-…
 *
 * @package ErfanSanat
 */

namespace ErfanSanat\Data;

use ErfanSanat\Core\Module;
use ErfanSanat\Data\Meta\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Registers `projects`.
 */
final class PostTypes implements Module {

	/**
	 * Attach hooks.
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_post_types' ), 5 );
		add_action( 'init', array( $this, 'register_request_type' ), 5 );
		add_filter( 'post_type_link', array( $this, 'filter_permalink' ), 10, 2 );
		add_action( 'pre_get_posts', array( $this, 'archive_query' ) );
	}

	/**
	 * Private post type that stores inbound leads (contact / quote requests).
	 *
	 * Additive only — it never touches existing data and gives the site owner a
	 * permanent, searchable inbox that survives any plugin change.
	 */
	public function register_request_type(): void {
		register_post_type(
			'erfan_request',
			array(
				'labels'          => array(
					'name'          => __( 'درخواست‌های مشتریان', 'erfansanat' ),
					'singular_name' => __( 'درخواست', 'erfansanat' ),
					'menu_name'     => __( 'درخواست‌ها', 'erfansanat' ),
					'all_items'     => __( 'همهٔ درخواست‌ها', 'erfansanat' ),
					'edit_item'     => __( 'مشاهدهٔ درخواست', 'erfansanat' ),
					'search_items'  => __( 'جست‌وجوی درخواست', 'erfansanat' ),
					'not_found'     => __( 'درخواستی یافت نشد.', 'erfansanat' ),
				),
				'description'     => __( 'درخواست‌های ثبت‌شده از فرم‌های تماس، استعلام قیمت و پیش‌فاکتور.', 'erfansanat' ),
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => true,
				'menu_position'   => 26,
				'menu_icon'       => 'dashicons-email-alt',
				'supports'        => array( 'title', 'editor' ),
				'capability_type' => 'post',
				'map_meta_cap'    => true,
				'hierarchical'    => false,
				'rewrite'         => false,
				'query_var'       => false,
				'show_in_rest'    => false,
			)
		);
	}

	/**
	 * Register the post types.
	 */
	public function register_post_types(): void {
		$labels = array(
			'name'                  => __( 'پروژه‌ها', 'erfansanat' ),
			'singular_name'         => __( 'پروژه', 'erfansanat' ),
			'menu_name'             => __( 'پروژه‌ها', 'erfansanat' ),
			'name_admin_bar'        => __( 'پروژه', 'erfansanat' ),
			'add_new'               => __( 'افزودن پروژه', 'erfansanat' ),
			'add_new_item'          => __( 'افزودن پروژهٔ جدید', 'erfansanat' ),
			'new_item'              => __( 'پروژهٔ جدید', 'erfansanat' ),
			'edit_item'             => __( 'ویرایش پروژه', 'erfansanat' ),
			'view_item'             => __( 'مشاهدهٔ پروژه', 'erfansanat' ),
			'all_items'             => __( 'همهٔ پروژه‌ها', 'erfansanat' ),
			'search_items'          => __( 'جست‌وجوی پروژه', 'erfansanat' ),
			'not_found'             => __( 'پروژه‌ای یافت نشد.', 'erfansanat' ),
			'not_found_in_trash'    => __( 'پروژه‌ای در زباله‌دان نیست.', 'erfansanat' ),
			'featured_image'        => __( 'تصویر شاخص پروژه', 'erfansanat' ),
			'set_featured_image'    => __( 'انتخاب تصویر شاخص', 'erfansanat' ),
			'remove_featured_image' => __( 'حذف تصویر شاخص', 'erfansanat' ),
			'archives'              => __( 'آرشیو پروژه‌ها', 'erfansanat' ),
			'attributes'            => __( 'ویژگی‌های پروژه', 'erfansanat' ),
		);

		register_post_type(
			Schema::POST_TYPE_PROJECT,
			array(
				'labels'             => $labels,
				'description'        => __( 'پروژه‌های اجراشدهٔ عرفان صنعت اصفهان', 'erfansanat' ),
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
				/* The archive slug must equal the rewrite slug for old URLs to resolve. */
				'has_archive'        => Schema::POST_TYPE_PROJECT,
				'rewrite'            => array(
					'slug'       => Schema::POST_TYPE_PROJECT,
					'with_front' => false,
					'feeds'      => true,
					'pages'      => true,
				),
				'query_var'          => true,
				'capability_type'    => 'post',
				'map_meta_cap'       => true,
				'hierarchical'       => false,
				'supports'           => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'author', 'custom-fields' ),
				'taxonomies'         => array( Schema::TAX_PROJECT_TYPE, Schema::TAX_CITY ),
			)
		);
	}

	/**
	 * Keep project permalinks stable even if a plugin flushes rewrites wrongly.
	 *
	 * @param string  $permalink Generated permalink.
	 * @param WP_Post $post      Post object.
	 */
	public function filter_permalink( string $permalink, $post ): string {
		if ( $post instanceof \WP_Post && Schema::POST_TYPE_PROJECT === $post->post_type && '' === $permalink ) {
			return (string) get_post_type_archive_link( Schema::POST_TYPE_PROJECT );
		}

		return $permalink;
	}

	/**
	 * Default archive ordering + filters.
	 *
	 * Keeps the projects archive newest-first and lets `?project_type=` /
	 * `?city=` short links work exactly like the taxonomy archives.
	 *
	 * @param \WP_Query $query Query being prepared.
	 */
	public function archive_query( \WP_Query $query ): void {
		if ( is_admin() || ! $query->is_main_query() ) {
			return;
		}

		if ( ! $query->is_post_type_archive( Schema::POST_TYPE_PROJECT ) && ! $query->is_tax( array( Schema::TAX_PROJECT_TYPE, Schema::TAX_CITY ) ) ) {
			return;
		}

		if ( ! $query->get( 'orderby' ) ) {
			$query->set( 'orderby', array( 'menu_order' => 'ASC', 'date' => 'DESC' ) );
		}

		$query->set( 'posts_per_page', (int) erfan_option( 'projects_per_page', 12 ) ?: 12 );
	}
}
