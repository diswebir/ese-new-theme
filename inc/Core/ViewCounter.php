<?php
/**
 * Native view counters.
 *
 * Reads and increments the shared `number-viewc` / `number2-viewc` meta keys on
 * posts, pages, products, projects and on taxonomy terms — replacing the legacy
 * JetEngine counter widgets without changing the storage format.
 *
 * Counting model
 * --------------
 * A visit is counted server side while the page renders, and additionally by a
 * small beacon from the frontend script. Both paths funnel through the same
 * per-visitor transient guard, so a page that is served from a cache (where the
 * server-side path never runs) is still counted exactly once, and an uncached
 * page is never double counted.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanat\Theme\Core;

use ErfanSanat\Theme\Contracts\Bootable;
use ErfanSanat\Theme\Meta\Keys;

defined('ABSPATH') || exit;

/**
 * Increments and formats the legacy view counter meta keys.
 */
final class ViewCounter implements Bootable {

	/** Minimum seconds between two counted visits of the same object by one visitor. */
	private const DEDUPE_WINDOW = 12 * HOUR_IN_SECONDS;

	/** User agent fragments that must never inflate the counters. */
	private const BOT_PATTERN = '/bot|crawl|spider|slurp|bingpreview|facebookexternalhit|whatsapp|telegrambot|monitoring|uptime|curl|wget|python-requests|headless|lighthouse|gtmetrix|pingdom|semrush|ahrefs|preview/i';

	/**
	 * Register hooks.
	 */
	public function boot(): void {
		add_action('template_redirect', array( $this, 'maybe_track_visit' ), 20);
		add_action('wp_ajax_erfansanat_view_ping', array( $this, 'handle_ping' ));
		add_action('wp_ajax_nopriv_erfansanat_view_ping', array( $this, 'handle_ping' ));
	}

	/**
	 * Post types that carry the shared counters.
	 *
	 * @return array<int, string>
	 */
	public static function supported_post_types(): array {
		$post_types = array_filter(
			Keys::shared_post_types(),
			static fn( string $post_type ): bool => post_type_exists($post_type)
		);

		return array_values((array) apply_filters('erfansanat_pro/view_counter/post_types', array_values($post_types)));
	}

	/**
	 * Taxonomies that carry the shared counters.
	 *
	 * @return array<int, string>
	 */
	public static function supported_taxonomies(): array {
		$taxonomies = array_filter(
			Keys::shared_taxonomies(),
			static fn( string $taxonomy ): bool => taxonomy_exists($taxonomy)
		);

		return array_values((array) apply_filters('erfansanat_pro/view_counter/taxonomies', array_values($taxonomies)));
	}

	/**
	 * Read one counter value.
	 *
	 * @param int    $object_id   Post or term ID.
	 * @param string $key         Counter meta key.
	 * @param string $object_type Either `post` or `term`.
	 */
	public static function get( int $object_id, string $key = Keys::VIEW_COUNT, string $object_type = 'post' ): int {
		$object_id = absint($object_id);

		if ($object_id <= 0) {
			return 0;
		}

		$value = 'term' === $object_type
			? get_term_meta($object_id, $key, true)
			: get_post_meta($object_id, $key, true);

		return max(0, (int) $value);
	}

	/**
	 * Read every counter of an object at once.
	 *
	 * @param int    $object_id   Post or term ID.
	 * @param string $object_type Either `post` or `term`.
	 * @return array<string, int>
	 */
	public static function get_all( int $object_id, string $object_type = 'post' ): array {
		$counters = array();

		foreach (Keys::view_counters() as $key) {
			$counters[ $key ] = self::get($object_id, $key, $object_type);
		}

		return $counters;
	}

	/**
	 * Increment both shared counters by one.
	 *
	 * @param int    $object_id   Post or term ID.
	 * @param string $object_type Either `post` or `term`.
	 */
	public static function increment( int $object_id, string $object_type = 'post' ): void {
		$object_id = absint($object_id);

		if ($object_id <= 0) {
			return;
		}

		$object_type = 'term' === $object_type ? 'term' : 'post';

		foreach (Keys::view_counters() as $key) {
			self::bump($object_id, $object_type, $key);
		}
	}

	/**
	 * Reset both shared counters to zero.
	 *
	 * @param int    $object_id   Post or term ID.
	 * @param string $object_type Either `post` or `term`.
	 */
	public static function reset( int $object_id, string $object_type = 'post' ): void {
		$object_id = absint($object_id);

		if ($object_id <= 0) {
			return;
		}

		foreach (Keys::view_counters() as $key) {
			if ('term' === $object_type) {
				update_term_meta($object_id, $key, 0);
			} else {
				update_post_meta($object_id, $key, 0);
			}
		}
	}

	/**
	 * Format a counter for display, with Persian digits by default.
	 *
	 * @param int  $count          Raw counter value.
	 * @param bool $persian_digits Whether to convert to Persian numerals.
	 */
	public static function format( int $count, bool $persian_digits = true ): string {
		return Format::number($count, $persian_digits);
	}

	/**
	 * Count the current singular post or term archive view.
	 */
	public function maybe_track_visit(): void {
		if (! $this->is_trackable_request()) {
			return;
		}

		if (is_singular()) {
			$queried = get_queried_object();

			if (! $queried instanceof \WP_Post || ! in_array($queried->post_type, self::supported_post_types(), true)) {
				return;
			}

			$this->count_once((int) $queried->ID, 'post');

			return;
		}

		if ((is_tax() || is_category() || is_tag()) && ! is_paged()) {
			$queried = get_queried_object();

			if (! $queried instanceof \WP_Term || ! in_array($queried->taxonomy, self::supported_taxonomies(), true)) {
				return;
			}

			$this->count_once((int) $queried->term_id, 'term');
		}
	}

	/**
	 * AJAX beacon used for pages served from a full-page cache.
	 */
	public function handle_ping(): void {
		check_ajax_referer('erfansanat_public', 'nonce');

		$object_id   = isset($_POST['id']) ? absint(wp_unslash($_POST['id'])) : 0;
		$object_type = isset($_POST['objectType']) ? sanitize_key(wp_unslash($_POST['objectType'])) : 'post';
		$object_type = 'term' === $object_type ? 'term' : 'post';

		if ($object_id <= 0 || ! $this->is_valid_target($object_id, $object_type)) {
			wp_send_json_error(array( 'message' => __('شناسه نامعتبر است.', 'erfansanat-pro') ), 400);
		}

		if (! $this->is_bot()) {
			$this->count_once($object_id, $object_type);
		}

		wp_send_json_success(
			array(
				'id'     => $object_id,
				'counts' => self::get_all($object_id, $object_type),
			)
		);
	}

	/**
	 * Whether the object exists and is a supported counter target.
	 *
	 * @param int    $object_id   Post or term ID.
	 * @param string $object_type Either `post` or `term`.
	 */
	private function is_valid_target( int $object_id, string $object_type ): bool {
		if ('term' === $object_type) {
			$term = get_term($object_id);

			return $term instanceof \WP_Term && in_array($term->taxonomy, self::supported_taxonomies(), true);
		}

		$post = get_post($object_id);

		return $post instanceof \WP_Post && in_array($post->post_type, self::supported_post_types(), true);
	}

	/**
	 * Request-level guards for the server side counter.
	 */
	private function is_trackable_request(): bool {
		if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
			return false;
		}

		if (defined('REST_REQUEST') && REST_REQUEST) {
			return false;
		}

		if (is_404() || is_feed() || is_robots() || is_trackback() || is_preview() || is_customize_preview()) {
			return false;
		}

		// Administrators and editors browsing the site must not inflate counters.
		if (is_user_logged_in() && current_user_can('edit_posts')) {
			return false;
		}

		if ($this->is_bot()) {
			return false;
		}

		/**
		 * Filters whether the current request may increment view counters.
		 *
		 * @param bool $trackable Whether the visit is counted.
		 */
		return (bool) apply_filters('erfansanat_pro/view_counter/trackable', true);
	}

	/**
	 * Count a visit once per visitor, per object, within the dedupe window.
	 *
	 * @param int    $object_id   Post or term ID.
	 * @param string $object_type Either `post` or `term`.
	 */
	private function count_once( int $object_id, string $object_type ): void {
		$key = $this->dedupe_key($object_id, $object_type);

		if (get_transient($key)) {
			return;
		}

		set_transient($key, 1, self::DEDUPE_WINDOW);

		self::increment($object_id, $object_type);

		/**
		 * Fires after a view has been counted.
		 *
		 * @param int    $object_id   Post or term ID.
		 * @param string $object_type Either `post` or `term`.
		 */
		do_action('erfansanat_pro/view_counter/counted', $object_id, $object_type);
	}

	/**
	 * Build the per-visitor dedupe transient key.
	 *
	 * @param int    $object_id   Post or term ID.
	 * @param string $object_type Either `post` or `term`.
	 */
	private function dedupe_key( int $object_id, string $object_type ): string {
		$signature = $this->visitor_signature() . '|' . $object_type . '|' . $object_id;

		return 'es_vc_' . md5($signature . wp_salt('nonce'));
	}

	/**
	 * Privacy-preserving visitor signature (never stored in the database).
	 */
	private function visitor_signature(): string {
		$ip = isset($_SERVER['REMOTE_ADDR'])
			? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR']))
			: '';

		$agent = isset($_SERVER['HTTP_USER_AGENT'])
			? sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT']))
			: '';

		return md5($ip . '|' . $agent);
	}

	/**
	 * Lightweight bot detection for the counters.
	 */
	private function is_bot(): bool {
		$agent = isset($_SERVER['HTTP_USER_AGENT'])
			? sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT']))
			: '';

		if ('' === $agent) {
			return true;
		}

		return 1 === preg_match(self::BOT_PATTERN, $agent);
	}

	/**
	 * Atomically add one to a counter meta row.
	 *
	 * Uses a single SQL statement so concurrent visits cannot lose increments,
	 * and falls back to a fresh meta row the first time an object is counted.
	 *
	 * @param int    $object_id   Post or term ID.
	 * @param string $object_type Either `post` or `term`.
	 * @param string $meta_key    Counter meta key.
	 */
	private static function bump( int $object_id, string $object_type, string $meta_key ): void {
		global $wpdb;

		if ('term' === $object_type) {
			$table      = $wpdb->termmeta;
			$id_column  = 'term_id';
			$cache_group = 'term_meta';
		} else {
			$table      = $wpdb->postmeta;
			$id_column  = 'post_id';
			$cache_group = 'post_meta';
		}

		/*
		 * Table and column names are hard-coded above; only the ID and the meta
		 * key are interpolated, and both go through $wpdb->prepare().
		 */
		$updated = $wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare(
				"UPDATE {$table} SET meta_value = CAST(meta_value AS UNSIGNED) + 1 WHERE {$id_column} = %d AND meta_key = %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$object_id,
				$meta_key
			)
		);

		if (! $updated) {
			if ('term' === $object_type) {
				add_term_meta($object_id, $meta_key, 1, true);
			} else {
				add_post_meta($object_id, $meta_key, 1, true);
			}
		}

		// The direct query bypasses the meta cache: drop it so reads stay fresh.
		wp_cache_delete($object_id, $cache_group);
	}
}
