<?php
/**
 * Native view counter and Persian digit formatting.
 *
 * Replaces JetEngine's "Views Counter" without changing the stored keys:
 * `number-viewc` and `number2-viewc` are incremented together so every legacy
 * ordered-by-views query keeps working, and neither counter is ever reset.
 *
 * @package ErfanSanatPro
 * @since   1.0.0
 */

declare( strict_types = 1 );

namespace ErfanSanatPro\Views;

use ErfanSanatPro\Contracts\Bootable;
use ErfanSanatPro\Support\Meta;
use ErfanSanatPro\Support\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Counts and formats object views.
 */
final class Counter implements Bootable {

	/**
	 * Guards against a second increment within the same request.
	 */
	private static bool $counted = false;

	/**
	 * {@inheritDoc}
	 */
	public function id(): string {
		return 'views.counter';
	}

	/**
	 * {@inheritDoc}
	 */
	public function register(): void {
		add_action( 'template_redirect', array( $this, 'track_view' ), 5 );
	}

	/**
	 * {@inheritDoc}
	 */
	public function boot(): void {
		// Counting happens on `template_redirect`.
	}

	/* ---------------------------------------------------------------------
	 * Reading
	 * ------------------------------------------------------------------ */

	/**
	 * Total views of an object.
	 *
	 * @param int    $object_id Post or term ID.
	 * @param string $type      Object type: `post` or `term`.
	 */
	public static function get( int $object_id, string $type = 'post' ): int {
		return Meta::views( $object_id, Schema::M_VIEWS, $type );
	}

	/**
	 * Secondary legacy counter value.
	 *
	 * @param int    $object_id Post or term ID.
	 * @param string $type      Object type: `post` or `term`.
	 */
	public static function get_secondary( int $object_id, string $type = 'post' ): int {
		return Meta::views( $object_id, Schema::M_VIEWS_2, $type );
	}

	/**
	 * Formatted, localised view count with Persian digits.
	 *
	 * @param int    $object_id Post or term ID.
	 * @param string $type      Object type: `post` or `term`.
	 */
	public static function formatted( int $object_id, string $type = 'post' ): string {
		return self::to_persian_digits( number_format_i18n( self::get( $object_id, $type ) ) );
	}

	/**
	 * Convert ASCII digits to Persian digits for display.
	 *
	 * @param string $value Input string; numbers and separators are preserved.
	 *
	 * @return string
	 */
	public static function to_persian_digits( string $value ): string {
		/**
		 * Filters whether numbers are displayed with Persian digits.
		 *
		 * @param bool $enable Whether to convert digits.
		 */
		if ( ! apply_filters( 'erfansanat/persian_digits', true ) ) {
			return $value;
		}

		return str_replace(
			array( '0', '1', '2', '3', '4', '5', '6', '7', '8', '9' ),
			array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' ),
			$value
		);
	}

	/**
	 * IDs of the most viewed published posts of a type.
	 *
	 * @param int    $limit     Number of IDs.
	 * @param string $post_type Post type slug.
	 *
	 * @return list<int>
	 */
	public static function top_viewed( int $limit = 6, string $post_type = Schema::POST_TYPE_PROJECT ): array {
		if ( $limit <= 0 || ! post_type_exists( $post_type ) ) {
			return array();
		}

		$query = new \WP_Query(
			array(
				'post_type'              => $post_type,
				'post_status'            => 'publish',
				'posts_per_page'         => $limit,
				'fields'                 => 'ids',
				'no_found_rows'          => true,
				'ignore_sticky_posts'    => true,
				'update_post_term_cache' => false,
				'meta_key'               => Schema::M_VIEWS, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'orderby'                => 'meta_value_num',
				'order'                  => 'DESC',
			)
		);

		return array_map( 'intval', $query->posts );
	}

	/* ---------------------------------------------------------------------
	 * Counting
	 * ------------------------------------------------------------------ */

	/**
	 * Count a single view for the object being displayed.
	 */
	public function track_view(): void {
		if ( self::$counted || ! $this->should_count() ) {
			return;
		}

		$context = $this->current_object();

		if ( null === $context ) {
			return;
		}

		self::$counted = true;

		Meta::record_view( $context['id'], $context['type'] );

		/**
		 * Fires after a view has been recorded.
		 *
		 * @param int    $object_id Object ID.
		 * @param string $type      Object type.
		 */
		do_action( 'erfansanat/view_recorded', $context['id'], $context['type'] );
	}

	/**
	 * Whether the current request is a countable page view.
	 */
	private function should_count(): bool {
		if ( is_admin() || is_feed() || is_robots() || is_trackback() || is_preview() || is_404() ) {
			return false;
		}

		if ( is_paged() || wp_doing_ajax() || wp_doing_cron() ) {
			return false;
		}

		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return false;
		}

		if ( function_exists( 'is_favicon' ) && is_favicon() ) {
			return false;
		}

		$context = $this->current_object();

		if ( null === $context ) {
			return false;
		}

		if ( is_user_logged_in() && current_user_can( 'edit_posts' ) ) {
			/**
			 * Filters whether editors' own visits are counted.
			 *
			 * @param bool $count    Whether to count the view.
			 * @param int  $object_id Object ID.
			 * @param string $type   Object type.
			 */
			return (bool) apply_filters( 'erfansanat/count_editor_views', false, $context['id'], $context['type'] );
		}

		if ( $this->is_bot() ) {
			return false;
		}

		/**
		 * Filters whether the current request increments the view counter.
		 *
		 * @param bool   $count    Whether to count the view.
		 * @param int    $object_id Object ID.
		 * @param string $type     Object type.
		 */
		return (bool) apply_filters( 'erfansanat/count_view', true, $context['id'], $context['type'] );
	}

	/**
	 * Identify the object being viewed.
	 *
	 * @return array{id: int, type: string}|null
	 */
	private function current_object(): ?array {
		if ( is_singular() ) {
			$post_id = (int) get_queried_object_id();

			if ( $post_id > 0 && in_array( get_post_type( $post_id ), $this->countable_post_types(), true ) ) {
				return array(
					'id'   => $post_id,
					'type' => 'post',
				);
			}

			return null;
		}

		if ( is_tax( array( Schema::TAX_PROJECT_TYPE, Schema::TAX_CITY, Schema::TAX_PRODUCT_CAT ) ) ) {
			$term_id = (int) get_queried_object_id();

			if ( $term_id > 0 ) {
				return array(
					'id'   => $term_id,
					'type' => 'term',
				);
			}
		}

		return null;
	}

	/**
	 * Post types whose views are counted.
	 *
	 * @return list<string>
	 */
	private function countable_post_types(): array {
		$types = array( Schema::POST_TYPE_PROJECT, 'post', 'page' );

		if ( post_type_exists( Schema::POST_TYPE_PRODUCT ) ) {
			$types[] = Schema::POST_TYPE_PRODUCT;
		}

		/**
		 * Filters the post types whose views are counted.
		 *
		 * @param list<string> $types Countable post types.
		 */
		return (array) apply_filters( 'erfansanat/countable_post_types', $types );
	}

	/**
	 * Lightweight crawler detection so bots do not inflate the counters.
	 */
	private function is_bot(): bool {
		$agent = isset( $_SERVER['HTTP_USER_AGENT'] )
			? sanitize_text_field( wp_unslash( (string) $_SERVER['HTTP_USER_AGENT'] ) )
			: '';

		if ( '' === $agent ) {
			return true;
		}

		$pattern = '/bot|crawl|spider|slurp|bingpreview|facebookexternalhit|whatsapp|telegram|python|curl|wget|monitor|headless|lighthouse|gtmetrix|pingdom|ahrefs|semrush|mj12|dotbot|yandex|baidu|sogou|petal|applebot|uptimerobot/i';

		return (bool) preg_match( $pattern, $agent );
	}
}
