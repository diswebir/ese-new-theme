<?php
/**
 * AJAX object search for the native multi-select fields.
 *
 * Powers the searchable product / project / term pickers used by the meta
 * boxes. Admin only, nonce protected and capability checked per object type.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanat\Theme\Meta;

use ErfanSanat\Theme\Contracts\Bootable;

defined('ABSPATH') || exit;

/**
 * Serves the type-ahead results for object pickers.
 */
final class AjaxSearch implements Bootable {

	/** AJAX action name. */
	public const ACTION = 'erfansanat_search_objects';

	/** Maximum number of results returned per request. */
	private const LIMIT = 25;

	/**
	 * Register hooks.
	 */
	public function boot(): void {
		add_action('wp_ajax_' . self::ACTION, array( $this, 'handle' ));
	}

	/**
	 * Handle the search request.
	 */
	public function handle(): void {
		check_ajax_referer('erfansanat_admin', 'nonce');

		$object   = isset($_POST['object']) ? sanitize_key(wp_unslash($_POST['object'])) : 'post';
		$search   = isset($_POST['search']) ? Sanitizer::text($_POST['search']) : '';
		$exclude  = isset($_POST['exclude']) ? Sanitizer::ids(wp_unslash($_POST['exclude'])) : array();

		if ('term' === $object) {
			$taxonomy = isset($_POST['taxonomy']) ? sanitize_key(wp_unslash($_POST['taxonomy'])) : '';

			$this->respond_terms($taxonomy, $search, $exclude);

			return;
		}

		$post_type = isset($_POST['post_type']) ? sanitize_key(wp_unslash($_POST['post_type'])) : '';

		$this->respond_posts($post_type, $search, $exclude);
	}

	/**
	 * Return matching posts of a given post type.
	 *
	 * @param string             $post_type Post type slug.
	 * @param string             $search    Search phrase.
	 * @param array<int, mixed>  $exclude   Object IDs to skip.
	 */
	private function respond_posts( string $post_type, string $search, array $exclude ): void {
		$post_type_object = get_post_type_object($post_type);

		if (! $post_type_object instanceof \WP_Post_Type) {
			wp_send_json_error(array( 'message' => __('نوع محتوا نامعتبر است.', 'erfansanat-pro') ), 400);
		}

		if (! current_user_can($post_type_object->cap->edit_posts)) {
			wp_send_json_error(array( 'message' => __('دسترسی کافی ندارید.', 'erfansanat-pro') ), 403);
		}

		$statuses = array( 'publish' );

		if (current_user_can($post_type_object->cap->edit_others_posts)) {
			$statuses = array( 'publish', 'draft', 'pending', 'private', 'future' );
		}

		$items = array();

		// A numeric search is almost always a direct ID lookup for catalogue work.
		if ('' !== $search && ctype_digit($search)) {
			$direct = get_post((int) $search);

			if ($direct instanceof \WP_Post && $direct->post_type === $post_type && ! in_array((int) $direct->ID, $exclude, true)) {
				$items[] = $this->format_post($direct);
			}
		}

		$posts = get_posts(
			array(
				'post_type'              => $post_type,
				'post_status'            => $statuses,
				's'                      => $search,
				'posts_per_page'         => self::LIMIT,
				'post__not_in'           => $exclude, // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- bounded picker list.
				'orderby'                => '' !== $search ? 'relevance' : 'date',
				'order'                  => 'DESC',
				'no_found_rows'          => true,
				'suppress_filters'       => false,
				'update_post_term_cache' => false,
			)
		);

		$seen = array();

		foreach ($posts as $post) {
			if (isset($seen[ $post->ID ])) {
				continue;
			}

			$seen[ $post->ID ] = true;
			$items[]           = $this->format_post($post);
		}

		wp_send_json_success(
			array(
				'items' => $items,
				'total' => count($items),
			)
		);
	}

	/**
	 * Return matching terms of a given taxonomy.
	 *
	 * @param string            $taxonomy Taxonomy slug.
	 * @param string            $search   Search phrase.
	 * @param array<int, mixed> $exclude  Term IDs to skip.
	 */
	private function respond_terms( string $taxonomy, string $search, array $exclude ): void {
		$taxonomy_object = get_taxonomy($taxonomy);

		if (! $taxonomy_object instanceof \WP_Taxonomy) {
			wp_send_json_error(array( 'message' => __('تاکسونومی نامعتبر است.', 'erfansanat-pro') ), 400);
		}

		if (! current_user_can($taxonomy_object->cap->manage_terms)) {
			wp_send_json_error(array( 'message' => __('دسترسی کافی ندارید.', 'erfansanat-pro') ), 403);
		}

		$terms = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => false,
				'search'     => $search,
				'number'     => self::LIMIT,
				'exclude'    => $exclude,
				'orderby'    => 'name',
				'order'      => 'ASC',
			)
		);

		if (is_wp_error($terms)) {
			wp_send_json_error(array( 'message' => $terms->get_error_message() ), 500);
		}

		$items = array();

		foreach ($terms as $term) {
			$items[] = array(
				'id'   => (int) $term->term_id,
				'text' => $term->name,
				'meta' => $this->term_meta_line($term),
			);
		}

		wp_send_json_success(
			array(
				'items' => $items,
				'total' => count($items),
			)
		);
	}

	/**
	 * Format a post for the picker.
	 *
	 * @param \WP_Post $post Post object.
	 * @return array<string, mixed>
	 */
	private function format_post( \WP_Post $post ): array {
		$title = '' !== $post->post_title
			? $post->post_title
			: sprintf(/* translators: %d: post ID. */ __('(بدون عنوان) #%d', 'erfansanat-pro'), $post->ID);

		return array(
			'id'   => (int) $post->ID,
			'text' => $title,
			'meta' => $this->post_meta_line($post),
		);
	}

	/**
	 * Secondary line shown under a post result.
	 *
	 * @param \WP_Post $post Post object.
	 */
	private function post_meta_line( \WP_Post $post ): string {
		$parts = array();

		if ('product' === $post->post_type) {
			$sku = (string) get_post_meta($post->ID, '_sku', true);

			if ('' !== $sku) {
				$parts[] = sprintf(/* translators: %s: product SKU. */ __('کد کالا: %s', 'erfansanat-pro'), $sku);
			}
		}

		if ('publish' !== $post->post_status) {
			$status = get_post_status_object($post->post_status);

			if ($status instanceof \stdClass && isset($status->label)) {
				$parts[] = (string) $status->label;
			}
		}

		return implode(' · ', $parts);
	}

	/**
	 * Secondary line shown under a term result.
	 *
	 * @param \WP_Term $term Term object.
	 */
	private function term_meta_line( \WP_Term $term ): string {
		$taxonomy = get_taxonomy($term->taxonomy);

		if (! $taxonomy instanceof \WP_Taxonomy) {
			return '';
		}

		return sprintf(
			/* translators: 1: taxonomy label, 2: term ID. */
			__('%1$s · شناسه %2$d', 'erfansanat-pro'),
			(string) $taxonomy->labels->singular_name,
			(int) $term->term_id
		);
	}
}
