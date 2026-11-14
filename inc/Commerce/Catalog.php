<?php
/**
 * Shop catalogue: toolbar, sorting, result counts and quick category tiles.
 *
 * Mirrors the live shop toolbar (ارزان‌ترین / گران‌ترین / پرفروش‌ترین /
 * محبوب‌ترین / جدیدترین) and wires the URL facets into WooCommerce's main
 * product query so filtering works without JavaScript.
 *
 * @package ErfanSanat
 */

namespace ErfanSanat\Commerce;

use ErfanSanat\Content\ArchiveFilters;
use ErfanSanat\Core\Module;

defined( 'ABSPATH' ) || exit;

/**
 * Catalogue presentation.
 */
final class Catalog implements Module {

	/**
	 * Attach hooks.
	 */
	public function register(): void {
		if ( ! erfan_is_woocommerce() ) {
			return;
		}

		add_filter( 'woocommerce_catalog_orderby', array( $this, 'orderby_options' ) );
		add_filter( 'woocommerce_default_catalog_orderby_options', array( $this, 'orderby_options' ) );
		add_filter( 'woocommerce_get_catalog_ordering_args', array( $this, 'ordering_args' ) );

		add_action( 'woocommerce_product_query', array( $this, 'shop_query' ) );
		add_filter( 'woocommerce_show_page_title', '__return_false' );

		/* Persian "showing X of Y" line. */
		add_filter( 'woocommerce_result_count', array( $this, 'result_count' ) );

		/* Quick tiles + inquiry band under the shop description. */
		add_action( 'woocommerce_archive_description', array( $this, 'shop_tiles' ), 20 );
	}

	/**
	 * Sorting options used by the shop toolbar.
	 *
	 * @param array<string, string> $options Current options.
	 * @return array<string, string>
	 */
	public function orderby_options( array $options ): array {
		return array(
			'menu_order' => __( 'پیش‌فرض', 'erfansanat' ),
			'popularity' => __( 'محبوب‌ترین', 'erfansanat' ),
			'views'      => __( 'پربازدیدترین', 'erfansanat' ),
			'total_sales' => __( 'پرفروش‌ترین', 'erfansanat' ),
			'date'       => __( 'جدیدترین', 'erfansanat' ),
			'price'      => __( 'ارزان‌ترین', 'erfansanat' ),
			'price-desc' => __( 'گران‌ترین', 'erfansanat' ),
		);
	}

	/**
	 * Translate the theme's sort keys into WooCommerce ordering arguments.
	 *
	 * @param array<string, mixed> $args Ordering arguments.
	 * @return array<string, mixed>
	 */
	public function ordering_args( array $args ): array {
		$orderby = isset( $_GET['orderby'] ) ? sanitize_key( wp_unslash( $_GET['orderby'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only sort.

		switch ( $orderby ) {
			case 'views':
				return array(
					'orderby'  => 'meta_value_num',
					'order'    => 'DESC',
					'meta_key' => 'number-viewc', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				);

			case 'total_sales':
				return array(
					'orderby'  => 'meta_value_num',
					'order'    => 'DESC',
					'meta_key' => 'total_sales', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				);

			case 'popularity':
				return array(
					'orderby'  => 'meta_value_num',
					'order'    => 'DESC',
					'meta_key' => 'total_sales', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				);
		}

		return $args;
	}

	/**
	 * Apply the theme's facets to WooCommerce's product query.
	 *
	 * @param \WP_Query $query Product query.
	 */
	public function shop_query( $query ): void {
		if ( $query instanceof \WP_Query ) {
			ArchiveFilters::apply_to_query( $query, 'product' );
		}
	}

	/**
	 * Persian result count with the "قابل سفارش" hint.
	 *
	 * @param string $markup Default markup.
	 */
	public function result_count( string $markup ): string {
		global $wp_query;

		$total = (int) ( $wp_query->found_posts ?? 0 );

		if ( 0 === $total ) {
			return '';
		}

		$per_page = (int) ( $wp_query->get( 'posts_per_page' ) ?: 12 );
		$paged    = max( 1, (int) get_query_var( 'paged' ) );
		$from     = ( ( $paged - 1 ) * $per_page ) + 1;
		$to       = min( $total, $paged * $per_page );

		return sprintf(
			'<p class="catalog-toolbar__count" aria-live="polite">%s</p>',
			sprintf(
				/* translators: 1: first item, 2: last item, 3: total items. */
				esc_html__( 'نمایش %1$s تا %2$s از %3$s محصول', 'erfansanat' ),
				esc_html( erfan_number( $from ) ),
				esc_html( erfan_number( $to ) ),
				esc_html( erfan_number( $total ) )
			)
		);
	}

	/**
	 * Quick tiles (ریسه‌های نورپردازی، المان‌های حجمی، پوینت لایت، مشاوره).
	 */
	public function shop_tiles(): void {
		if ( ! is_shop() || is_paged() ) {
			return;
		}

		$tiles = array(
			array(
				'slug'  => 'strings-and-lighting-decorations',
				'label' => __( 'ریسه‌های نورپردازی', 'erfansanat' ),
				'icon'  => 'cable',
			),
			array(
				'slug'  => 'urban-lighting-elements',
				'label' => __( 'المان‌های حجمی', 'erfansanat' ),
				'icon'  => 'tree',
			),
			array(
				'slug'  => 'point-light',
				'label' => __( 'پوینت لایت پیکسل', 'erfansanat' ),
				'icon'  => 'sparkle',
			),
		);

		echo '<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4 mb-10">';

		foreach ( $tiles as $tile ) {
			$term = get_term_by( 'slug', $tile['slug'], 'product_cat' );

			if ( ! $term instanceof \WP_Term ) {
				continue;
			}

			printf(
				'<a class="tile" href="%1$s">%2$s<span class="tile__label">%3$s</span><span class="tile__count">%4$s</span></a>',
				esc_url( (string) get_term_link( $term ) ),
				erfan_icon( $tile['icon'], array( 'size' => 26 ) ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				esc_html( $tile['label'] ),
				esc_html(
					sprintf(
						/* translators: %s: number of products. */
						__( '%s محصول', 'erfansanat' ),
						erfan_number( (int) $term->count )
					)
				)
			);
		}

		printf(
			'<a class="tile tile--accent" href="%1$s"><svg aria-hidden="true" width="26" height="26" viewBox="0 0 24 24" fill="none"><path d="M4 6h16M4 12h10M4 18h7" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg><span class="tile__label">%2$s</span><span class="tile__count">%3$s</span></a>',
			esc_url( erfan_quote_url() . '#pishfactor' ),
			esc_html__( 'مشاوره و پیش‌فاکتور', 'erfansanat' ),
			esc_html__( 'پاسخ در کمتر از یک روز کاری', 'erfansanat' )
		);

		echo '</div>';
	}
}
