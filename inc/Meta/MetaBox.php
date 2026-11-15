<?php
/**
 * Abstract meta box runtime.
 *
 * Handles the whole registration + saving pipeline (nonce, capability, autosave
 * and revision guards, per-type sanitisation, counter resets) so that concrete
 * meta boxes only declare their boxes and fields.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanat\Theme\Meta;

use ErfanSanat\Theme\Contracts\Bootable;
use ErfanSanat\Theme\Core\ViewCounter;

defined('ABSPATH') || exit;

/**
 * Base class for every post meta box in the theme.
 */
abstract class MetaBox implements Bootable {

	/** Nonce action shared by every post meta box. */
	protected const NONCE_ACTION = 'erfansanat_pro_save_meta';

	/** Nonce field name. */
	protected const NONCE_NAME = 'erfansanat_pro_meta_nonce';

	/** Request key holding a "reset this counter" checkbox. */
	protected const RESET_INPUT = 'erfansanat_reset_counter';

	/** Request array name for field values. */
	protected const INPUT_PREFIX = FieldRenderer::DEFAULT_PREFIX;

	/**
	 * Register hooks.
	 */
	final public function boot(): void {
		add_action('add_meta_boxes', array( $this, 'register_boxes' ));
		add_action('save_post', array( $this, 'save' ), 10, 3);
	}

	/**
	 * Post types this meta box group is attached to.
	 *
	 * @return array<int, string>
	 */
	abstract protected function post_types(): array;

	/**
	 * Box definitions, each with an `id`, `title`, `context`, `priority` and `fields`.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	abstract protected function boxes(): array;

	/**
	 * Register every declared box on the matching post types.
	 */
	final public function register_boxes(): void {
		foreach ($this->post_types() as $post_type) {
			if (! post_type_exists($post_type)) {
				continue;
			}

			foreach ($this->boxes() as $box) {
				if (! isset($box['id'], $box['title'])) {
					continue;
				}

				add_meta_box(
					(string) $box['id'],
					(string) $box['title'],
					array( $this, 'render_box' ),
					$post_type,
					isset($box['context']) ? (string) $box['context'] : 'normal',
					isset($box['priority']) ? (string) $box['priority'] : 'default',
					array( 'box' => $box )
				);
			}
		}
	}

	/**
	 * Render one meta box.
	 *
	 * @param \WP_Post             $post Post being edited.
	 * @param array<string, mixed> $args Meta box callback arguments.
	 */
	final public function render_box( $post, array $args ): void {
		if (! $post instanceof \WP_Post) {
			return;
		}

		$box    = isset($args['args']['box']) && is_array($args['args']['box']) ? $args['args']['box'] : array();
		$fields = isset($box['fields']) && is_array($box['fields']) ? $box['fields'] : array();

		if (array() === $fields) {
			return;
		}

		wp_nonce_field(self::NONCE_ACTION, self::NONCE_NAME);

		printf('<div class="es-metabox es-metabox--%s">', esc_attr(sanitize_html_class((string) $box['id'])));

		if (! empty($box['description'])) {
			printf('<p class="es-metabox__intro">%s</p>', esc_html((string) $box['description']));
		}

		// Built from escaped field markup — see FieldRenderer.
		echo FieldRenderer::render_fields($fields, (int) $post->ID, 'post', self::INPUT_PREFIX);

		echo '</div>';
	}

	/**
	 * Persist the submitted field values.
	 *
	 * @param int      $post_id Post ID.
	 * @param \WP_Post $post    Post object.
	 * @param bool     $update  Whether this is an existing post being updated.
	 */
	final public function save( int $post_id, $post, $update ): void {
		if (! $post instanceof \WP_Post) {
			return;
		}

		if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
			return;
		}

		if (wp_is_post_autosave($post_id) || wp_is_post_revision($post_id)) {
			return;
		}

		if (! in_array($post->post_type, $this->post_types(), true)) {
			return;
		}

		if (! isset($_POST[ self::NONCE_NAME ]) || !is_string($_POST[ self::NONCE_NAME ])) {
			return;
		}

		$nonce = sanitize_text_field(wp_unslash((string) $_POST[ self::NONCE_NAME ]));

		if (! wp_verify_nonce($nonce, self::NONCE_ACTION)) {
			return;
		}

		if (! current_user_can('edit_post', $post_id)) {
			return;
		}

		/*
		 * Values stay slashed here: Sanitizer::field() unslashes each scalar as it
		 * sanitises it, which keeps array values (repeaters, ID lists) intact.
		 */
		$raw = isset($_POST[ self::INPUT_PREFIX ]) && is_array($_POST[ self::INPUT_PREFIX ])
			? $_POST[ self::INPUT_PREFIX ] // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitised per field below.
			: array();

		foreach ($this->boxes() as $box) {
			$fields = isset($box['fields']) && is_array($box['fields']) ? $box['fields'] : array();

			foreach ($fields as $field) {
				if (! isset($field['key'], $field['type'])) {
					continue;
				}

				$key = (string) $field['key'];

				if ('counters' === (string) $field['type']) {
					$this->maybe_reset_counters($post_id, $field);

					continue;
				}

				$value = $raw[ $key ] ?? null;

				MetaStore::save_field($post_id, $field, $value, 'post');
			}
		}

		/**
		 * Fires after a meta box group has been saved.
		 *
		 * @param int      $post_id Post ID.
		 * @param \WP_Post $post    Post object.
		 */
		do_action('erfansanat_pro/meta/saved', $post_id, $post);
	}

	/**
	 * Zero the counters of a `counters` field when its reset box was ticked.
	 *
	 * @param int                  $post_id Post ID.
	 * @param array<string, mixed> $field   Field definition.
	 */
	private function maybe_reset_counters( int $post_id, array $field ): void {
		$resets = isset($_POST[ self::RESET_INPUT ]) && is_array($_POST[ self::RESET_INPUT ])
			? array_map('sanitize_key', wp_unslash($_POST[ self::RESET_INPUT ])) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- keys are sanitised by sanitize_key().
			: array();

		if (array() === $resets) {
			return;
		}

		$keys = isset($field['keys']) && is_array($field['keys']) ? array_map('strval', $field['keys']) : Keys::view_counters();

		foreach ($keys as $counter_key) {
			if (! isset($resets[ $counter_key ])) {
				continue;
			}

			ViewCounter::reset($post_id, 'post');

			return;
		}
	}
}
