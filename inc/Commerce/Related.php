<?php
/**
 * Cross-linking between the shop and the project portfolio.
 *
 *  • On a project: «محصولات مورد استفاده در این پروژه» (from `mortabet_mahsole_2`).
 *  • On a product: «پروژه‌های اجراشده با این محصول» (from `project-ids`), then
 *    «محصولات مشابه» from the same categories.
 *
 * All sections render through the same card partials as the archives.
 *
 * @package ErfanSanat
 */

namespace ErfanSanat\Commerce;

use ErfanSanat\Core\Module;
use ErfanSanat\Core\View;
use ErfanSanat\Data\Meta\ProductMeta;
use ErfanSanat\Data\Meta\ProjectMeta;

defined( 'ABSPATH' ) || exit;

/**
 * Related content sections.
 */
final class Related implements Module {

	/**
	 * Attach hooks.
	 */
	public function register(): void {
		if ( ! erfan_is_woocommerce() ) {
			return;
		}

		/* Products used in a project — printed by single-projects.php. */
		add_action( 'erfan_sanat/project/related_products', array( $this, 'project_products' ) );

		/* Provide WooCommerce's own "related products" with a curated list. */
		add_filter( 'woocommerce_related_products', array( $this, 'curated_related' ), 10, 3 );
		add_filter( 'woocommerce_related_products_args', array( $this, 'related_args' ) );
		add_filter( 'woocommerce_output_related_products_args', array( $this, 'output_args' ) );
	}

	/**
	 * «محصولات مورد استفاده در این پروژه».
	 *
	 * @param int $project_id Project ID.
	 */
	public function project_products( int $project_id ): void {
		$products = ProjectMeta::related_products( $project_id );

		if ( ! $products ) {
			return;
		}

		View::display(
			'parts/section-related-products',
			array(
				'title'     => __( 'محصولات مورد استفاده در این پروژه', 'erfansanat' ),
				'subtitle'  => __( 'تجهیزات به‌کار‌رفته در این پروژه قابل سفارش هستند.', 'erfansanat' ),
				'projects'  => $products,
				'nav_label' => __( 'مشاهدهٔ فروشگاه', 'erfansanat' ),
				'nav_url'   => function_exists( 'wc_get_page_permalink' ) ? (string) wc_get_page_permalink( 'shop' ) : '',
			)
		);
	}

	/**
	 * Products from the project relation are used as "related" when present.
	 *
	 * @param int[] $related_ids Related product IDs.
	 * @param int   $product_id  Current product ID.
	 * @param array $args        Query args.
	 * @return int[]
	 */
	public function curated_related( array $related_ids, int $product_id, array $args ): array {
		$projects = ProductMeta::related_projects( $product_id, 6 );
		$curated  = array();

		foreach ( $projects as $project ) {
			foreach ( ProjectMeta::related_products( (int) $project->ID, 8 ) as $product ) {
				if ( (int) $product->ID !== $product_id ) {
					$curated[] = (int) $product->ID;
				}
			}
		}

		if ( ! $curated ) {
			return $related_ids;
		}

		return array_slice( array_values( array_unique( $curated ) ), 0, 8 );
	}

	/**
	 * Related products query arguments (4 columns, explicit ordering).
	 *
	 * @param array<string, mixed> $args Related args.
	 * @return array<string, mixed>
	 */
	public function related_args( array $args ): array {
		$args['orderby'] = 'views' === (string) ( $args['orderby'] ?? '' ) ? 'rand' : ( $args['orderby'] ?? 'rand' );

		return $args;
	}

	/**
	 * Output settings for the related products section.
	 *
	 * @param array<string, mixed> $args Output args.
	 * @return array<string, mixed>
	 */
	public function output_args( array $args ): array {
		$args['posts_per_page'] = 4;
		$args['columns']        = 4;

		return $args;
	}
}
