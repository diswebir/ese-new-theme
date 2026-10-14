<?php
/**
 * Meta box registration and shared meta key registration.
 *
 * The theme owns the full meta schema: every legacy key is registered with
 * `register_post_meta()` / `register_term_meta()` so it is typed, sanitised and
 * visible to the REST API under its original name.
 *
 * @package ErfanSanatPro
 * @since   1.0.0
 */

declare( strict_types = 1 );

namespace ErfanSanatPro\Meta;

use ErfanSanatPro\Compatibility\JetEngine;
use ErfanSanatPro\Contracts\Bootable;
use ErfanSanatPro\Meta\Fields\Renderer;
use ErfanSanatPro\Security\Sanitizer;
use ErfanSanatPro\Support\Schema;
use ErfanSanatPro\Theme;
use ErfanSanatPro\Views\Counter;

defined( 'ABSPATH' ) || exit;

/**
 * Renders the admin meta UI and registers the meta schema.
 */
final class Meta_Boxes implements Bootable {

	/**
	 * {@inheritDoc}
	 */
	public function id(): string {
		return 'meta.meta-boxes';
	}

	/**
	 * {@inheritDoc}
	 */
	public function register(): void {
		// Priority 20: after the post types and taxonomies have been registered.
		add_action( 'init', array( $this, 'register_schema_meta' ), 20 );
		add_action( 'add_meta_boxes', array( $this, 'add_meta_boxes' ), 10, 2 );

		add_filter( 'manage_product_posts_columns', array( $this, 'filter_product_columns' ) );
		add_action( 'manage_product_posts_custom_column', array( $this, 'render_product_column' ), 10, 2 );
		add_filter( 'manage_edit-product_sortable_columns', array( $this, 'filter_product_sortable_columns' ) );

		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
	}

	/**
	 * {@inheritDoc}
	 */
	public function boot(): void {
		// Everything happens on admin hooks.
	}

	/* ---------------------------------------------------------------------
	 * Meta boxes
	 * ------------------------------------------------------------------ */

	/**
	 * Register every meta box of the current screen.
	 *
	 * @param string   $post_type Screen post type.
	 * @param \WP_Post $post      Post being edited.
	 */
	public function add_meta_boxes( string $post_type, \WP_Post $post ): void {
		$boxes = Registry::boxes_for( $post_type );

		if ( array() === $boxes ) {
			return;
		}

		if ( ! JetEngine::theme_owns_meta_boxes() ) {
			// JetEngine still renders these keys; the theme stays out of the way.
			return;
		}

		foreach ( $boxes as $box_id => $box ) {
			add_meta_box(
				$box_id,
				(string) $box['title'],
				function () use ( $box, $box_id, $post ): void {
					Renderer::box( $box, (int) $post->ID, 'post', (string) $box_id );
				},
				$post_type,
				(string) ( $box['context'] ?? 'normal' ),
				(string) ( $box['priority'] ?? 'default' )
			);
		}
	}

	/**
	 * Register every meta key of the schema.
	 */
	public function register_schema_meta(): void {
		$this->register_post_meta_for( Schema::POST_TYPE_PROJECT );
		$this->register_post_meta_for( 'post' );
		$this->register_post_meta_for( 'page' );

		if ( post_type_exists( Schema::POST_TYPE_PRODUCT ) ) {
			$this->register_post_meta_for( Schema::POST_TYPE_PRODUCT );
		}

		foreach ( array( Schema::TAX_PRODUCT_CAT, Schema::TAX_PROJECT_TYPE, Schema::TAX_CITY ) as $taxonomy ) {
			$this->register_term_meta_for( $taxonomy );
		}
	}

	/**
	 * Register the meta keys that apply to a post type.
	 *
	 * @param string $post_type Post type slug.
	 */
	private function register_post_meta_for( string $post_type ): void {
		if ( ! post_type_exists( $post_type ) ) {
			return;
		}

		$fields = array();

		foreach ( Registry::boxes_for( $post_type ) as $box ) {
			foreach ( (array) ( $box['fields'] ?? array() ) as $meta_key => $field ) {
				$fields[ (string) $meta_key ] = (array) $field;
			}
		}

		$auth = static function ( bool $allowed, string $meta_key, int $object_id ): bool {
			unset( $meta_key );

			return $object_id > 0 && current_user_can( 'edit_post', $object_id );
		};

		foreach ( $fields as $meta_key => $field ) {
			register_post_meta(
				$post_type,
				$meta_key,
				$this->meta_args( $meta_key, (string) ( $field['type'] ?? 'text' ), $auth )
			);
		}
	}

	/**
	 * Register the meta keys that apply to a taxonomy.
	 *
	 * @param string $taxonomy Taxonomy slug.
	 */
	private function register_term_meta_for( string $taxonomy ): void {
		if ( ! taxonomy_exists( $taxonomy ) ) {
			return;
		}

		$auth = static function ( bool $allowed, string $meta_key, int $term_id ): bool {
			unset( $meta_key );

			return $term_id > 0 && current_user_can( 'edit_term', $term_id );
		};

		foreach ( Registry::term_fields_for( $taxonomy ) as $meta_key => $field ) {
			register_term_meta(
				$taxonomy,
				(string) $meta_key,
				$this->meta_args( (string) $meta_key, (string) ( $field['type'] ?? 'text' ), $auth )
			);
		}
	}

	/**
	 * Build registration arguments from a field definition.
	 *
	 * @param string   $meta_key Meta key.
	 * @param string   $type     Field type.
	 * @param callable $auth     Authorisation callback.
	 *
	 * @return array<string, mixed>
	 */
	private function meta_args( string $meta_key, string $type, callable $auth ): array {
		$is_repeater = Schema::is_repeater( $meta_key );
		$is_ids      = in_array(
			$meta_key,
			array( Schema::M_PROJECT_RELATED_PRODUCTS, Schema::M_PRODUCT_PROJECT_IDS, Schema::M_PRODUCT_USAGE_COUNTRY ),
			true
		);
		$is_counter  = in_array( $meta_key, array( Schema::M_VIEWS, Schema::M_VIEWS_2 ), true );

		if ( $is_repeater ) {
			$rest_type = 'object';
		} elseif ( $is_ids ) {
			$rest_type = 'array';
		} elseif ( $is_counter || 'thumbnail' === $meta_key ) {
			$rest_type = 'integer';
		} else {
			$rest_type = 'string';
		}

		$args = array(
			'type'              => $rest_type,
			'single'            => true,
			'show_in_rest'      => ! $is_repeater,
			'sanitize_callback' => static function ( mixed $value ) use ( $meta_key, $is_repeater ): mixed {
				if ( $is_repeater ) {
					return Sanitizer::repeater_rows( $meta_key, $value );
				}

				return Sanitizer::meta_value( $meta_key, $value );
			},
			'auth_callback'     => $auth,
		);

		if ( $is_ids ) {
			$args['show_in_rest'] = array(
				'schema' => array(
					'type'  => 'array',
					'items' => array( 'type' => 'integer' ),
				),
			);
		}

		if ( in_array( $meta_key, array_values( Schema::HREFLANG_KEYS ), true ) ) {
			$args['show_in_rest'] = array(
				'schema' => array(
					'type'   => 'string',
					'format' => 'uri',
				),
			);
		}

		return $args;
	}

	/* ---------------------------------------------------------------------
	 * Product list columns
	 * ------------------------------------------------------------------ */

	/**
	 * Add catalog mode, usage and view columns to the product list.
	 *
	 * @param array<string, string> $columns Existing columns.
	 *
	 * @return array<string, string>
	 */
	public function filter_product_columns( array $columns ): array {
		$new = array();

		foreach ( $columns as $key => $label ) {
			$new[ $key ] = $label;

			if ( 'name' === $key ) {
				$new['esp_sale_mode'] = __( 'وضعیت فروش', 'erfansanat-pro' );
			}
		}

		$new['esp_usage']    = __( 'کاربردها', 'erfansanat-pro' );
		$new['esp_projects'] = __( 'پروژه‌های مرتبط', 'erfansanat-pro' );
		$new['esp_views']    = __( 'بازدید', 'erfansanat-pro' );

		return $new;
	}

	/**
	 * Render the product list columns.
	 *
	 * @param string $column  Column key.
	 * @param int    $post_id Product ID.
	 */
	public function render_product_column( string $column, int $post_id ): void {
		switch ( $column ) {
			case 'esp_sale_mode':
				$inquiry_only = \ErfanSanatPro\Compatibility\WooCommerce::is_inquiry_only( $post_id );

				printf(
					'<span class="esp-badge esp-badge--%1$s">%2$s</span>',
					$inquiry_only ? 'inquiry' : 'sale',
					esc_html( $inquiry_only ? __( 'استعلام قیمت', 'erfansanat-pro' ) : __( 'فروش آنلاین', 'erfansanat-pro' ) )
				);
				break;

			case 'esp_usage':
				$usage = \ErfanSanatPro\Support\Meta::ids( $post_id, Schema::M_PRODUCT_USAGE_COUNTRY );
				$names = array();

				foreach ( $usage as $term_id ) {
					$term = get_term( $term_id, Schema::TAX_PROJECT_TYPE );

					if ( $term instanceof \WP_Term ) {
						$names[] = $term->name;
					}
				}

				echo $names === array() ? '&mdash;' : esc_html( implode( '، ', $names ) );
				break;

			case 'esp_projects':
				$projects = \ErfanSanatPro\Support\Meta::ids( $post_id, Schema::M_PRODUCT_PROJECT_IDS );

				echo $projects === array() ? '&mdash;' : esc_html( number_format_i18n( count( $projects ) ) );
				break;

			case 'esp_views':
				echo esc_html( number_format_i18n( Counter::get( $post_id ) ) );
				break;
		}
	}

	/**
	 * Allow sorting products by view count.
	 *
	 * @param array<string, string> $columns Sortable columns.
	 *
	 * @return array<string, string>
	 */
	public function filter_product_sortable_columns( array $columns ): array {
		$columns['esp_views'] = 'esp_views';

		return $columns;
	}

	/* ---------------------------------------------------------------------
	 * Admin assets
	 * ------------------------------------------------------------------ */

	/**
	 * Enqueue the admin meta UI assets on the screens that need them.
	 *
	 * @param string $hook_suffix Current admin page.
	 */
	public function enqueue_admin_assets( string $hook_suffix ): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( ! $screen ) {
			return;
		}

		$is_post_editor = in_array( $hook_suffix, array( 'post.php', 'post-new.php' ), true );
		$is_terms        = in_array( $screen->base, array( 'edit-tags', 'term' ), true );

		if ( ! $is_post_editor && ! $is_terms ) {
			return;
		}

		wp_enqueue_media();

		wp_enqueue_style(
			'esp-admin',
			Theme::asset( 'css/admin.css' ),
			array( 'wp-admin' ),
			null
		);

		wp_enqueue_script(
			'esp-admin',
			Theme::asset( 'js/admin.js' ),
			array( 'media-editor' ),
			null,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);

		wp_add_inline_script(
			'esp-admin',
			'window.ESP_ADMIN = ' . wp_json_encode(
				array(
					'ajaxUrl'  => esc_url_raw( admin_url( 'admin-ajax.php' ) ),
					'nonce'    => wp_create_nonce( 'esp_ajax' ),
					'maxItems' => 6,
					'strings'  => array(
						'selectImage'  => __( 'انتخاب تصویر', 'erfansanat-pro' ),
						'changeImage'  => __( 'تغییر تصویر', 'erfansanat-pro' ),
						'chooseImages' => __( 'انتخاب تصاویر', 'erfansanat-pro' ),
						'searching'    => __( 'در حال جستجو…', 'erfansanat-pro' ),
						'noResults'    => __( 'موردی یافت نشد.', 'erfansanat-pro' ),
						'error'        => __( 'خطا در ارتباط با سرور.', 'erfansanat-pro' ),
						'remove'       => __( 'حذف', 'erfansanat-pro' ),
						'up'           => __( 'انتقال به بالا', 'erfansanat-pro' ),
						'down'         => __( 'انتقال به پایین', 'erfansanat-pro' ),
						'confirmDelete'=> __( 'این مورد حذف شود؟', 'erfansanat-pro' ),
						'limitReached' => __( 'به سقف تعداد تصاویر رسیده‌اید.', 'erfansanat-pro' ),
					),
				),
				JSON_UNESCAPED_UNICODE
			) . ';',
			'before'
		);
	}
}
