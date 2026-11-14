<?php
/**
 * View counters.
 *
 * The legacy site counted views in `number-viewc` and mirrored the value into
 * `number2-viewc`. Both are preserved verbatim, throttled per visitor per post,
 * and never counted for bots, feeds, REST or previews.
 *
 * @package ErfanSanat
 */

namespace ErfanSanat\Data\Meta;

use ErfanSanat\Core\Module;

defined( 'ABSPATH' ) || exit;

/**
 * Increments and reads the view counters.
 */
final class Views implements Module {

	/**
	 * Primary counter key.
	 */
	public const KEY = 'number-viewc';

	/**
	 * Mirrored counter key (legacy).
	 */
	public const SECONDARY = 'number2-viewc';

	/**
	 * Throttle window in seconds (6 hours).
	 */
	private const THROTTLE = 21600;

	/**
	 * Attach hooks.
	 */
	public function register(): void {
		add_action( 'wp', array( $this, 'maybe_count' ) );

		add_filter( 'manage_posts_columns', array( $this, 'column' ), 20, 2 );
		add_action( 'manage_posts_custom_column', array( $this, 'column_value' ), 10, 2 );
		add_filter( 'manage_edit-projects_sortable_columns', array( $this, 'sortable_column' ) );
		add_action( 'pre_get_posts', array( $this, 'order_by_views' ) );
	}

	/**
	 * Count a view when the current request qualifies.
	 */
	public function maybe_count(): void {
		if ( ! is_singular() || is_preview() || is_feed() || is_robots() || is_trackback() ) {
			return;
		}

		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return;
		}

		if ( wp_doing_ajax() || wp_doing_cron() ) {
			return;
		}

		$post_id = (int) get_queried_object_id();

		if ( $post_id <= 0 ) {
			return;
		}

		/**
		 * Filters whether the current request should increment a view counter.
		 *
		 * @param bool $count   Whether to count.
		 * @param int  $post_id Post ID.
		 */
		if ( ! (bool) apply_filters( 'erfan_sanat/views/should_count', true, $post_id ) ) {
			return;
		}

		$user = wp_get_current_user();

		if ( $user->exists() && ! erfan_option( 'count_admin_views', false ) ) {
			return;
		}

		if ( self::is_bot() ) {
			return;
		}

		$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
		$key = 'erfan_view_' . md5( $ip . '|' . $post_id );

		if ( false !== get_transient( $key ) ) {
			return;
		}

		set_transient( $key, 1, self::THROTTLE );

		$this->increment( $post_id );
	}

	/**
	 * Increment both counters.
	 *
	 * @param int $post_id Post ID.
	 */
	public function increment( int $post_id ): void {
		$current = self::get( $post_id );
		$next    = $current + 1;

		update_post_meta( $post_id, self::KEY, $next );

		/**
		 * Filters whether the legacy mirror counter is written too.
		 *
		 * @param bool $mirror  Whether to write `number2-viewc`.
		 * @param int  $post_id Post ID.
		 */
		if ( (bool) apply_filters( 'erfan_sanat/views/mirror_secondary', true, $post_id ) ) {
			update_post_meta( $post_id, self::SECONDARY, $next );
		}

		/**
		 * Fires after a view has been counted.
		 *
		 * @param int $post_id Post ID.
		 * @param int $next    New count.
		 */
		do_action( 'erfan_sanat/views/counted', $post_id, $next );
	}

	/**
	 * Raw count.
	 *
	 * @param int|null $post_id Post ID.
	 */
	public static function get( ?int $post_id = null ): int {
		$post_id = $post_id ?? (int) get_the_ID();

		if ( $post_id <= 0 ) {
			return 0;
		}

		$value = (int) get_post_meta( $post_id, self::KEY, true );

		if ( 0 === $value ) {
			/* Fall back to the mirror for content that only has the old key. */
			$value = (int) get_post_meta( $post_id, self::SECONDARY, true );
		}

		return max( 0, $value );
	}

	/**
	 * Formatted counter with Persian digits and thousands separator.
	 *
	 * @param int|null $post_id Post ID.
	 */
	public static function formatted( ?int $post_id = null ): string {
		return erfan_number( self::get( $post_id ) );
	}

	/**
	 * Overwrite both counters (admin corrections / imports).
	 *
	 * @param int $post_id Post ID.
	 * @param int $value   New value.
	 */
	public static function set( int $post_id, int $value ): void {
		$value = max( 0, $value );

		update_post_meta( $post_id, self::KEY, $value );
		update_post_meta( $post_id, self::SECONDARY, $value );
	}

	/**
	 * Views column in the posts list table.
	 *
	 * @param array<string, string> $columns Existing columns.
	 * @param string                $post_type Post type.
	 * @return array<string, string>
	 */
	public function column( array $columns, string $post_type = '' ): array {
		if ( ! in_array( $post_type, array( 'post', 'page', 'projects', 'product' ), true ) ) {
			return $columns;
		}

		$new = array();

		foreach ( $columns as $key => $label ) {
			$new[ $key ] = $label;

			if ( 'title' === $key ) {
				$new['erfan_views'] = __( 'بازدید', 'erfansanat' );
			}
		}

		return $new;
	}

	/**
	 * Render the views column.
	 *
	 * @param string $column  Column key.
	 * @param int    $post_id Post ID.
	 */
	public function column_value( string $column, int $post_id ): void {
		if ( 'erfan_views' !== $column ) {
			return;
		}

		echo esc_html( erfan_number( self::get( $post_id ) ) );
	}

	/**
	 * Make the views column sortable.
	 *
	 * @param array<string, string> $columns Sortable columns.
	 * @return array<string, string>
	 */
	public function sortable_column( array $columns ): array {
		$columns['erfan_views'] = 'erfan_views';

		return $columns;
	}

	/**
	 * Handle sorting by views.
	 *
	 * @param \WP_Query $query Query.
	 */
	public function order_by_views( $query ): void {
		if ( ! $query instanceof \WP_Query || ! is_admin() || ! $query->is_main_query() ) {
			return;
		}

		if ( 'erfan_views' !== $query->get( 'orderby' ) ) {
			return;
		}

		$query->set( 'meta_key', self::KEY ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
		$query->set( 'orderby', 'meta_value_num' );
	}

	/**
	 * Very light bot detection (only used to skip counting).
	 */
	private static function is_bot(): bool {
		$agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? strtolower( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) ) : '';

		if ( '' === $agent ) {
			return true;
		}

		$signatures = array( 'bot', 'crawler', 'spider', 'slurp', 'bingpreview', 'facebookexternalhit', 'ahrefs', 'semrush', 'yandex', 'baidu', 'headless', 'python-requests', 'curl/', 'wget/' );

		foreach ( $signatures as $signature ) {
			if ( false !== strpos( $agent, $signature ) ) {
				return true;
			}
		}

		return false;
	}
}
