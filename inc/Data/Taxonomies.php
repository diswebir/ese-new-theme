<?php
/**
 * Taxonomies for `projects`: `project_type` and `city`.
 *
 * Both are hierarchical, exactly as the JetEngine-era site had them, so every
 * existing term ID — including the `usage_countr` product meta values that hold
 * `project_type` term IDs — keeps pointing at the right term.
 *
 * @package ErfanSanat
 */

namespace ErfanSanat\Data;

use ErfanSanat\Core\Module;
use ErfanSanat\Data\Meta\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the project taxonomies.
 */
final class Taxonomies implements Module {

	/**
	 * Attach hooks.
	 */
	public function register(): void {
		/*
		 * Taxonomy registration must run before term meta registration
		 * (Data\Meta\TermMeta), hence the explicit priorities.
		 */
		add_action( 'init', array( $this, 'register_taxonomies' ), 6 );
	}

	/**
	 * Register `project_type` and `city`.
	 */
	public function register_taxonomies(): void {
		register_taxonomy(
			Schema::TAX_PROJECT_TYPE,
			array( Schema::POST_TYPE_PROJECT ),
			array(
				'labels'            => array(
					'name'              => __( 'نوع پروژه', 'erfansanat' ),
					'singular_name'     => __( 'نوع پروژه', 'erfansanat' ),
					'search_items'      => __( 'جست‌وجوی نوع پروژه', 'erfansanat' ),
					'all_items'         => __( 'همهٔ انواع پروژه', 'erfansanat' ),
					'parent_item'       => __( 'نوع پروژهٔ والد', 'erfansanat' ),
					'parent_item_colon' => __( 'نوع پروژهٔ والد:', 'erfansanat' ),
					'edit_item'         => __( 'ویرایش نوع پروژه', 'erfansanat' ),
					'update_item'       => __( 'به‌روزرسانی نوع پروژه', 'erfansanat' ),
					'add_new_item'      => __( 'افزودن نوع پروژه', 'erfansanat' ),
					'new_item_name'     => __( 'نام نوع پروژهٔ جدید', 'erfansanat' ),
					'menu_name'         => __( 'انواع پروژه', 'erfansanat' ),
					'back_to_items'     => __( '→ بازگشت به انواع پروژه', 'erfansanat' ),
				),
				'description'       => __( 'دسته‌بندی صنعتی پروژه‌ها (کاربری نهایی)', 'erfansanat' ),
				'public'            => true,
				'publicly_queryable'=> true,
				'hierarchical'      => true,
				'show_ui'           => true,
				'show_admin_column' => true,
				'show_in_nav_menus' => true,
				'show_in_rest'      => true,
				'rest_base'         => Schema::TAX_PROJECT_TYPE,
				'rewrite'           => array(
					'slug'         => Schema::TAX_PROJECT_TYPE,
					'with_front'   => false,
					'hierarchical' => true,
				),
				'query_var'         => true,
				'capabilities'      => array(
					'manage_terms' => 'manage_categories',
					'edit_terms'   => 'manage_categories',
					'delete_terms' => 'manage_categories',
					'assign_terms' => 'edit_posts',
				),
			)
		);

		register_taxonomy(
			Schema::TAX_CITY,
			array( Schema::POST_TYPE_PROJECT ),
			array(
				'labels'            => array(
					'name'              => __( 'شهرها', 'erfansanat' ),
					'singular_name'     => __( 'شهر', 'erfansanat' ),
					'search_items'      => __( 'جست‌وجوی شهر', 'erfansanat' ),
					'all_items'         => __( 'همهٔ شهرها', 'erfansanat' ),
					'parent_item'       => __( 'استان/شهر والد', 'erfansanat' ),
					'parent_item_colon' => __( 'استان/شهر والد:', 'erfansanat' ),
					'edit_item'         => __( 'ویرایش شهر', 'erfansanat' ),
					'update_item'       => __( 'به‌روزرسانی شهر', 'erfansanat' ),
					'add_new_item'      => __( 'افزودن شهر', 'erfansanat' ),
					'new_item_name'     => __( 'نام شهر جدید', 'erfansanat' ),
					'menu_name'         => __( 'شهرها', 'erfansanat' ),
					'back_to_items'     => __( '→ بازگشت به شهرها', 'erfansanat' ),
				),
				'description'       => __( 'محل اجرای پروژه — قابل استفاده به‌صورت سلسله‌مراتبی (استان ← شهر)', 'erfansanat' ),
				'public'            => true,
				'publicly_queryable'=> true,
				'hierarchical'      => true,
				'show_ui'           => true,
				'show_admin_column' => true,
				'show_in_nav_menus' => true,
				'show_in_rest'      => true,
				'rest_base'         => Schema::TAX_CITY,
				'rewrite'           => array(
					'slug'         => Schema::TAX_CITY,
					'with_front'   => false,
					'hierarchical' => true,
				),
				'query_var'         => true,
				'capabilities'      => array(
					'manage_terms' => 'manage_categories',
					'edit_terms'   => 'manage_categories',
					'delete_terms' => 'manage_categories',
					'assign_terms' => 'edit_posts',
				),
			)
		);
	}

	/**
	 * Term meta shared with the legacy setup (`thumbnail`, `faq`, hreflang…).
	 */
	public function register_term_meta(): void {
		$taxonomies = array( Schema::TAX_PROJECT_TYPE, Schema::TAX_CITY );

		if ( taxonomy_exists( 'product_cat' ) ) {
			$taxonomies[] = 'product_cat';
		}

		/**
		 * Filters the taxonomies that receive theme term meta.
		 *
		 * @param string[] $taxonomies Taxonomy slugs.
		 */
		$taxonomies = (array) apply_filters( 'erfan_sanat/term_meta_taxonomies', $taxonomies );

		foreach ( $taxonomies as $taxonomy ) {
			/* Shared keys: hreflang URLs + view counters. */
			foreach ( Schema::shared() as $key => $definition ) {
				register_term_meta(
					$taxonomy,
					$key,
					array(
						'type'              => 'integer' === $definition['type'] ? 'integer' : 'string',
						'single'            => true,
						'default'           => 'integer' === $definition['type'] ? 0 : '',
						'show_in_rest'      => true,
						'sanitize_callback' => static fn ( $value ) => Schema::sanitize( $key, $value ),
						'auth_callback'     => static fn (): bool => current_user_can( 'manage_categories' ),
					)
				);
			}

			/* Term-specific keys. */
			foreach ( Schema::term() as $key => $definition ) {
				register_term_meta(
					$taxonomy,
					$key,
					array(
						'type'              => 'integer',
						'single'            => true,
						'default'           => 0,
						'show_in_rest'      => true,
						'sanitize_callback' => static fn ( $value ) => Schema::sanitize( $key, $value ),
						'auth_callback'     => static fn (): bool => current_user_can( 'manage_categories' ),
					)
				);
			}

			/* Repeaters are NOT registered as meta (they are associative arrays,
			 * which `register_term_meta` cannot describe accurately) — the theme
			 * reads/writes them through Data\Meta\Repeater, which is exactly what
			 * JetEngine does too. */
		}
	}
}
