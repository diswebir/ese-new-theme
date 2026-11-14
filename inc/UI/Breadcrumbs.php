<?php
/**
 * Breadcrumbs.
 *
 * @package ErfanSanat
 */

namespace ErfanSanat\UI;

use ErfanSanat\Core\Module;
use ErfanSanat\Data\Meta\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Accessible breadcrumb trail.
 */
final class Breadcrumbs implements Module {

	/**
	 * Attach hooks.
	 */
	public function register(): void {
		/* Registered as a shortcode as well, so editors can drop it anywhere. */
		add_shortcode( 'erfan_breadcrumbs', array( $this, 'shortcode' ) );
	}

	/**
	 * Trail for the current request.
	 *
	 * @return array<int, array{label: string, url: string}>
	 */
	public static function items(): array {
		$items = array(
			array(
				'label' => __( 'خانه', 'erfansanat' ),
				'url'   => home_url( '/' ),
			),
		);

		if ( is_singular() ) {
			$post_type = (string) get_post_type();

			if ( 'post' === $post_type ) {
				$blog = erfan_archive_url( 'blog' );

				if ( '' !== $blog ) {
					$items[] = array(
						'label' => __( 'مقالات', 'erfansanat' ),
						'url'   => $blog,
					);
				}

				$categories = get_the_category();

				if ( $categories ) {
					$items[] = array(
						'label' => $categories[0]->name,
						'url'   => (string) get_category_link( $categories[0]->term_id ),
					);
				}
			} elseif ( 'product' === $post_type ) {
				$items[] = array(
					'label' => __( 'فروشگاه', 'erfansanat' ),
					'url'   => erfan_archive_url( 'shop' ),
				);

				$terms = get_the_terms( get_the_ID(), 'product_cat' );

				if ( is_array( $terms ) && $terms ) {
					$items[] = array(
						'label' => $terms[0]->name,
						'url'   => (string) get_term_link( $terms[0] ),
					);
				}
			} elseif ( Schema::POST_TYPE_PROJECT !== $post_type ) {
				$ancestors = array_reverse( get_post_ancestors( get_the_ID() ) );

				foreach ( $ancestors as $ancestor_id ) {
					$items[] = array(
						'label' => get_the_title( (int) $ancestor_id ),
						'url'   => (string) get_permalink( (int) $ancestor_id ),
					);
				}
			}

			$items[] = array(
				'label' => get_the_title( get_the_ID() ),
				'url'   => (string) get_permalink( get_the_ID() ),
			);
		} elseif ( is_category() || is_tag() || is_tax() ) {
			$term = get_queried_object();

			if ( $term instanceof \WP_Term ) {
				$parent = (int) $term->parent;

				while ( $parent > 0 ) {
					$parent_term = get_term( $parent, (string) $term->taxonomy );

					if ( ! $parent_term instanceof \WP_Term ) {
						break;
					}

					array_splice(
						$items,
						1,
						0,
						array(
							array(
								'label' => $parent_term->name,
								'url'   => (string) get_term_link( $parent_term ),
							),
						)
					);

					$parent = (int) $parent_term->parent;
				}

				$items[] = array(
					'label' => $term->name,
					'url'   => (string) get_term_link( $term ),
				);
			}
		} elseif ( is_archive() ) {
			$items[] = array(
				'label' => (string) get_the_archive_title(),
				'url'   => '',
			);
		} elseif ( is_search() ) {
			$items[] = array(
				'label' => sprintf(
					/* translators: %s: search term. */
					__( 'نتایج جست‌وجو برای «%s»', 'erfansanat' ),
					get_search_query()
				),
				'url'   => '',
			);
		} elseif ( is_404() ) {
			$items[] = array(
				'label' => __( 'صفحه پیدا نشد', 'erfansanat' ),
				'url'   => '',
			);
		}

		/**
		 * Filters the breadcrumb trail.
		 *
		 * @param array $items Trail items (label/url).
		 */
		$items = (array) apply_filters( 'erfan_sanat/breadcrumbs', $items );

		/* Drop duplicates produced by taxonomies on single views. */
		$seen = array();

		foreach ( $items as $key => $item ) {
			$label = trim( (string) $item['label'] );

			if ( '' === $label || isset( $seen[ $label ] ) ) {
				unset( $items[ $key ] );

				continue;
			}

			$seen[ $label ] = true;
			$items[ $key ]['label'] = $label;
		}

		return array_values( $items );
	}

	/**
	 * Render the trail.
	 *
	 * @param array<string, mixed> $args {
	 *     @type bool $show_current Wrap the last item in markup instead of a link.
	 * }
	 */
	public static function render( array $args = array() ): void {
		$args  = wp_parse_args( $args, array( 'show_current' => true ) );
		$items = self::items();

		if ( count( $items ) < 2 ) {
			return;
		}

		$last = count( $items ) - 1;

		echo '<nav class="breadcrumbs" aria-label="' . esc_attr__( 'مسیر راهنما', 'erfansanat' ) . '"><ol class="breadcrumbs__list">';

		foreach ( $items as $index => $item ) {
			$is_last = ( $index === $last );

			echo '<li class="breadcrumbs__item">';

			if ( $is_last || '' === (string) $item['url'] ) {
				printf(
					'<span class="breadcrumbs__current" aria-current="page">%s</span>',
					esc_html( (string) $item['label'] )
				);
			} else {
				printf(
					'<a class="breadcrumbs__link" href="%1$s">%2$s</a>',
					esc_url( (string) $item['url'] ),
					esc_html( (string) $item['label'] )
				);
			}

			if ( ! $is_last ) {
				echo '<span class="breadcrumbs__sep" aria-hidden="true">/</span>';
			}

			echo '</li>';
		}

		echo '</ol></nav>';
	}

	/**
	 * Return the trail as markup (shortcode).
	 *
	 * @param array<string, mixed> $atts Shortcode attributes.
	 */
	public function shortcode( $atts = array() ): string {
		ob_start();
		self::render( is_array( $atts ) ? $atts : array() );

		return (string) ob_get_clean();
	}

	/**
	 * BreadcrumbList schema data (used by `Seo\Schema`).
	 *
	 * @return array<int, array{position: int, name: string, item: string}>
	 */
	public static function schema_items(): array {
		$list = array();

		foreach ( self::items() as $index => $item ) {
			$list[] = array(
				'position' => $index + 1,
				'name'     => (string) $item['label'],
				'item'     => (string) $item['url'],
			);
		}

		return $list;
	}
}
