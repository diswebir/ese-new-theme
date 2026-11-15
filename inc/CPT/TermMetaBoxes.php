<?php
/**
 * Term meta boxes.
 *
 * Adds the shared hreflang + view counter fields to every supported taxonomy,
 * plus the `thumbnail` media picker and the `faq` repeater for `product_cat` —
 * all stored in `wp_termmeta` exactly as the legacy stack stored them.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanat\Theme\CPT;

use ErfanSanat\Theme\Contracts\Bootable;
use ErfanSanat\Theme\Core\ViewCounter;
use ErfanSanat\Theme\Meta\FieldRenderer;
use ErfanSanat\Theme\Meta\Keys;
use ErfanSanat\Theme\Meta\MetaStore;

defined('ABSPATH') || exit;

/**
 * Registers and saves the taxonomy term fields.
 */
final class TermMetaBoxes implements Bootable {

	/** Nonce action for term meta saves. */
	private const NONCE_ACTION = 'erfansanat_pro_save_term_meta';

	/** Nonce field name. */
	private const NONCE_NAME = 'erfansanat_pro_term_meta_nonce';

	/** Request array name for term field values. */
	private const INPUT_PREFIX = FieldRenderer::TERM_PREFIX;

	/** Request key holding a "reset this counter" checkbox. */
	private const RESET_INPUT = 'erfansanat_reset_counter';

	/**
	 * Register hooks for every supported taxonomy.
	 */
	public function boot(): void {
		foreach ($this->taxonomies() as $taxonomy) {
			add_action($taxonomy . '_add_form_fields', array( $this, 'render_add_fields' ));
			add_action($taxonomy . '_edit_form_fields', array( $this, 'render_edit_fields' ), 10, 2);
			add_action('created_' . $taxonomy, array( $this, 'save' ), 10, 3);
			add_action('edited_' . $taxonomy, array( $this, 'save' ), 10, 3);
		}
	}

	/**
	 * Supported taxonomies that are actually registered on this site.
	 *
	 * @return array<int, string>
	 */
	private function taxonomies(): array {
		$taxonomies = array_filter(
			Keys::shared_taxonomies(),
			static fn( string $taxonomy ): bool => taxonomy_exists($taxonomy)
		);

		/**
		 * Filters the taxonomies that receive the native term fields.
		 *
		 * @param array<int, string> $taxonomies Taxonomy slugs.
		 */
		return array_values((array) apply_filters('erfansanat_pro/term_meta/taxonomies', array_values($taxonomies)));
	}

	/**
	 * Fields rendered on the "add term" screen.
	 *
	 * @param string $taxonomy Taxonomy slug.
	 */
	public function render_add_fields( string $taxonomy ): void {
		if (! $this->can_manage($taxonomy)) {
			return;
		}

		wp_nonce_field(self::NONCE_ACTION, self::NONCE_NAME);

		echo '<div class="es-term-panel es-term-panel--add">';
		// Built from escaped field markup — see FieldRenderer.
		echo FieldRenderer::render_fields($this->fields_for($taxonomy), 0, 'term', self::INPUT_PREFIX);
		echo '</div>';
	}

	/**
	 * Fields rendered on the "edit term" screen.
	 *
	 * @param \WP_Term|string $term     Term object (or slug on legacy screens).
	 * @param string          $taxonomy Taxonomy slug.
	 */
	public function render_edit_fields( $term, string $taxonomy = '' ): void {
		if (! $term instanceof \WP_Term) {
			return;
		}

		if ('' === $taxonomy) {
			$taxonomy = (string) $term->taxonomy;
		}

		if (! $this->can_manage($taxonomy)) {
			return;
		}

		echo '<tr class="form-field es-term-row"><td colspan="2" class="es-term-cell">';

		wp_nonce_field(self::NONCE_ACTION, self::NONCE_NAME);

		printf('<div class="es-term-panel">');
		// Built from escaped field markup — see FieldRenderer.
		echo FieldRenderer::render_fields($this->fields_for($taxonomy), (int) $term->term_id, 'term', self::INPUT_PREFIX);
		echo '</div></td></tr>';
	}

	/**
	 * Persist the submitted term fields.
	 *
	 * @param int   $term_id  Term ID.
	 * @param int   $tt_id    Term taxonomy ID.
	 * @param mixed $args     Extra arguments passed by WordPress.
	 */
	public function save( int $term_id, int $tt_id = 0, $args = null ): void {
		unset($tt_id, $args);

		$term = get_term($term_id);

		if (! $term instanceof \WP_Term) {
			return;
		}

		$taxonomy = (string) $term->taxonomy;

		if (! in_array($taxonomy, $this->taxonomies(), true) || ! $this->can_manage($taxonomy)) {
			return;
		}

		if (! isset($_POST[ self::NONCE_NAME ]) || !is_string($_POST[ self::NONCE_NAME ])) {
			return;
		}

		$nonce = sanitize_text_field(wp_unslash((string) $_POST[ self::NONCE_NAME ]));

		if (! wp_verify_nonce($nonce, self::NONCE_ACTION)) {
			return;
		}

		$raw = isset($_POST[ self::INPUT_PREFIX ]) && is_array($_POST[ self::INPUT_PREFIX ])
			? $_POST[ self::INPUT_PREFIX ] // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitised per field below.
			: array();

		foreach ($this->fields_for($taxonomy) as $field) {
			if (! isset($field['key'], $field['type'])) {
				continue;
			}

			if ('counters' === (string) $field['type']) {
				$this->maybe_reset_counters((int) $term->term_id, $field);

				continue;
			}

			MetaStore::save_field((int) $term->term_id, $field, $raw[ (string) $field['key'] ] ?? null, 'term');
		}
	}

	/**
	 * Which fields a taxonomy receives.
	 *
	 * @param string $taxonomy Taxonomy slug.
	 * @return array<int, array<string, mixed>>
	 */
	private function fields_for( string $taxonomy ): array {
		$fields = array();

		if ('product_cat' === $taxonomy) {
			$fields[] = array(
				'key'         => Keys::TERM_THUMBNAIL,
				'type'        => 'media',
				'label'       => __('تصویر شاخص دسته', 'erfansanat-pro'),
				'description' => __('شناسه تصویر در کلید thumbnail ذخیره می‌شود.', 'erfansanat-pro'),
				'width'       => 'half',
			);
		}

		$fields = array_merge($fields, $this->hreflang_fields(), array( $this->counters_field() ));

		if ('product_cat' === $taxonomy) {
			$fields[] = array(
				'key'         => Keys::REPEATER_FAQ,
				'type'        => 'repeater',
				'label'       => __('پرسش‌های متداول دسته', 'erfansanat-pro'),
				'description' => __('در کلید faq همین تاکسونومی با ساختار item-N ذخیره می‌شود.', 'erfansanat-pro'),
				'width'       => 'full',
				'subfields'   => array(
					array(
						'key'   => Keys::SUB_QUESTION,
						'type'  => 'text',
						'label' => __('پرسش', 'erfansanat-pro'),
						'width' => 'full',
					),
					array(
						'key'   => Keys::SUB_ANSWER,
						'type'  => 'textarea',
						'label' => __('پاسخ', 'erfansanat-pro'),
						'width' => 'full',
						'rows'  => 3,
					),
				),
			);
		}

		/**
		 * Filters the term fields of a taxonomy.
		 *
		 * @param array<int, array<string, mixed>> $fields   Field definitions.
		 * @param string                           $taxonomy Taxonomy slug.
		 */
		return (array) apply_filters('erfansanat_pro/term_meta/fields', $fields, $taxonomy);
	}

	/**
	 * Shared hreflang fields.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function hreflang_fields(): array {
		return array(
			array(
				'key'   => Keys::HREFLANG_EN,
				'type'  => 'url',
				'label' => __('نشانی نسخه انگلیسی (hreflang: en)', 'erfansanat-pro'),
				'width' => 'third',
				'dir'   => 'ltr',
			),
			array(
				'key'   => Keys::HREFLANG_AR,
				'type'  => 'url',
				'label' => __('نشانی نسخه عربی (hreflang: ar)', 'erfansanat-pro'),
				'width' => 'third',
				'dir'   => 'ltr',
			),
			array(
				'key'         => Keys::HREFLANG_FA,
				'type'        => 'url',
				'label'       => __('نشانی نسخه فارسی (hreflang: fa)', 'erfansanat-pro'),
				'description' => __('این نشانی به‌عنوان x-default نیز چاپ می‌شود.', 'erfansanat-pro'),
				'width'       => 'third',
				'dir'         => 'ltr',
			),
		);
	}

	/**
	 * Shared view counter field.
	 *
	 * @return array<string, mixed>
	 */
	private function counters_field(): array {
		return array(
			'key'         => 'term-view-counters',
			'type'        => 'counters',
			'label'       => __('شمارنده بازدید', 'erfansanat-pro'),
			'description' => __('شمارنده‌های تاکسونومی در همان کلیدهای متای قبلی ذخیره می‌شوند.', 'erfansanat-pro'),
			'width'       => 'full',
			'keys'        => Keys::view_counters(),
			'labels'      => array(
				Keys::VIEW_COUNT   => __('بازدید کل (number-viewc)', 'erfansanat-pro'),
				Keys::VIEW_COUNT_2 => __('بازدید دوم (number2-viewc)', 'erfansanat-pro'),
			),
			'reset'       => true,
		);
	}

	/**
	 * Zero the counter values when a reset box was ticked.
	 *
	 * @param int                  $term_id Term ID.
	 * @param array<string, mixed> $field   Field definition.
	 */
	private function maybe_reset_counters( int $term_id, array $field ): void {
		$resets = isset($_POST[ self::RESET_INPUT ]) && is_array($_POST[ self::RESET_INPUT ])
			? array_map('sanitize_key', wp_unslash($_POST[ self::RESET_INPUT ])) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitised by sanitize_key().
			: array();

		if (array() === $resets) {
			return;
		}

		$keys = isset($field['keys']) && is_array($field['keys']) ? array_map('strval', $field['keys']) : Keys::view_counters();

		foreach ($keys as $counter_key) {
			if (! isset($resets[ $counter_key ])) {
				continue;
			}

			ViewCounter::reset($term_id, 'term');

			return;
		}
	}

	/**
	 * Capability check for the current taxonomy.
	 *
	 * @param string $taxonomy Taxonomy slug.
	 */
	private function can_manage( string $taxonomy ): bool {
		$taxonomy_object = get_taxonomy($taxonomy);

		if (! $taxonomy_object instanceof \WP_Taxonomy) {
			return false;
		}

		return current_user_can($taxonomy_object->cap->edit_terms);
	}
}
