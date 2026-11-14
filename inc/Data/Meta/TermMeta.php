<?php
/**
 * Taxonomy term meta.
 *
 * `product_cat` (and every other public taxonomy the theme projects onto) keeps
 * the legacy keys: `thumbnail` for the term image and `faq` for the JetEngine
 * question/answer repeater — plus the shared hreflang and view-counter keys.
 *
 * @package ErfanSanat
 */

namespace ErfanSanat\Data\Meta;

use ErfanSanat\Core\Module;

defined( 'ABSPATH' ) || exit;

/**
 * Registers and reads term meta.
 */
final class TermMeta implements Module {

	/**
	 * Attach hooks.
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_meta' ), 15 );
	}

	/**
	 * Taxonomies that receive the shared term keys.
	 *
	 * @return string[]
	 */
	public static function taxonomies(): array {
		$taxonomies = get_taxonomies( array( 'public' => true ), 'names' );

		/**
		 * Filters which taxonomies receive the theme's term meta.
		 *
		 * @param string[] $taxonomies Taxonomy slugs.
		 */
		return array_values( (array) apply_filters( 'erfan_sanat/term_meta_taxonomies', $taxonomies ) );
	}

	/**
	 * Register the term meta keys.
	 */
	public function register_meta(): void {
		$shared = array_merge( Schema::term(), Schema::shared(), array( 'faq' => array() ) );

		foreach ( self::taxonomies() as $taxonomy ) {
			foreach ( $shared as $key => $definition ) {
				$sanitize = array( Schema::class, 'sanitize' );

				register_term_meta(
					(string) $taxonomy,
					(string) $key,
					array(
						'type'              => Schema::storage_type( (string) $key ),
						'description'       => (string) ( $definition['description'] ?? '' ),
						'single'            => true,
						'sanitize_callback' => static fn ( $value ) => Schema::sanitize( (string) $key, $value ),
						'auth_callback'     => static fn () => current_user_can( 'manage_categories' ),
						'show_in_rest'      => 'faq' === $key ? false : Schema::rest_schema( (string) $key ),
						'default'           => 'int' === ( $definition['format'] ?? '' ) || 'int_array' === ( $definition['format'] ?? '' ) ? 0 : '',
					)
				);

				unset( $sanitize );
			}
		}
	}

	/**
	 * Thumbnail attachment ID of a term.
	 *
	 * Handles the legacy JetEngine shapes too: a plain ID, an array of IDs, or
	 * an array-like image object stored as `['id' => 12, 'url' => '…']`.
	 *
	 * @param int    $term_id  Term ID.
	 * @param string $taxonomy Optional taxonomy (enables the WooCommerce fallback).
	 */
	public static function thumbnail_id( int $term_id, string $taxonomy = '' ): int {
		$value = get_term_meta( $term_id, 'thumbnail', true );

		$id = self::coerce_id( $value );

		if ( $id > 0 ) {
			return $id;
		}

		/* WooCommerce stores its own key; honour it as a fallback. */
		if ( '' === $taxonomy || 'product_cat' === $taxonomy ) {
			$woo = self::coerce_id( get_term_meta( $term_id, 'thumbnail_id', true ) );

			if ( $woo > 0 ) {
				return $woo;
			}
		}

		return 0;
	}

	/**
	 * Rendered term thumbnail markup.
	 *
	 * @param int                  $term_id  Term ID.
	 * @param string               $size     Image size.
	 * @param array<string, mixed> $attrs    Extra attributes.
	 * @param string               $taxonomy Optional taxonomy.
	 */
	public static function thumbnail( int $term_id, string $size = 'erfan-card', array $attrs = array(), string $taxonomy = '' ): string {
		$id = self::thumbnail_id( $term_id, $taxonomy );

		if ( $id <= 0 ) {
			return '';
		}

		$attrs = array_merge(
			array(
				'alt'     => (string) get_term_field( 'name', $term_id ),
				'loading' => 'lazy',
			),
			$attrs
		);

		return (string) wp_get_attachment_image( $id, $size, false, $attrs );
	}

	/**
	 * FAQ rows of a term.
	 *
	 * @param int $term_id Term ID.
	 * @return array<int, array{question: string, answer: string}>
	 */
	public static function faqs( int $term_id ): array {
		$rows = array();

		foreach ( Repeater::all( $term_id, 'faq', 'term' ) as $row ) {
			$question = trim( (string) ( $row['name_question'] ?? '' ) );
			$answer   = trim( (string) ( $row['answer_question'] ?? '' ) );

			if ( '' === $question || '' === $answer ) {
				continue;
			}

			$rows[] = array(
				'question' => $question,
				'answer'   => $answer,
			);
		}

		return $rows;
	}

	/**
	 * Stored hreflang URLs of a term.
	 *
	 * @param int $term_id Term ID.
	 * @return array<string, string>
	 */
	public static function hreflang( int $term_id ): array {
		$urls = array();

		foreach ( array( 'en', 'ar', 'fa' ) as $locale ) {
			$url = trim( (string) get_term_meta( $term_id, 'hrefmeta_' . $locale, true ) );

			if ( '' !== $url ) {
				$urls[ $locale ] = $url;
			}
		}

		return $urls;
	}

	/**
	 * Coerce any stored shape into an attachment ID.
	 *
	 * @param mixed $value Stored meta value.
	 */
	private static function coerce_id( $value ): int {
		if ( is_numeric( $value ) ) {
			return absint( $value );
		}

		if ( is_array( $value ) ) {
			if ( isset( $value['id'] ) ) {
				return absint( $value['id'] );
			}

			foreach ( $value as $item ) {
				$id = self::coerce_id( $item );

				if ( $id > 0 ) {
					return $id;
				}
			}
		}

		return 0;
	}
}
