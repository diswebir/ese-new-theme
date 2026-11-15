<?php
/**
 * Image sizes.
 *
 * @package ErfanSanat
 */

namespace ErfanSanat\Setup;

use ErfanSanat\Core\Module;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the sizes the templates request.
 */
final class ImageSizes implements Module {

	/**
	 * Attach hooks.
	 */
	public function register(): void {
		add_action( 'after_setup_theme', array( $this, 'add' ), 12 );
		add_filter( 'image_size_names_choose', array( $this, 'names' ) );
	}

	/**
	 * Register the sizes.
	 */
	public function add(): void {
		$sizes = array(
			'erfan-project-card'  => array( 720, 540, true ),
			'erfan-project-wide'  => array( 1440, 900, true ),
			'erfan-project-thumb' => array( 240, 180, true ),
			'erfan-product-card'  => array( 640, 640, true ),
			'erfan-product-thumb' => array( 220, 220, true ),
			'erfan-product-zoom'  => array( 1400, 1400, false ),
			'erfan-card'          => array( 800, 500, true ),
			'erfan-hero'          => array( 1920, 1080, true ),
			'erfan-logo'          => array( 320, 160, false ),
		);

		/**
		 * Filters the registered image sizes.
		 *
		 * @param array<string, array{0: int, 1: int, 2: bool}> $sizes Sizes.
		 */
		foreach ( (array) apply_filters( 'erfan_sanat/image_sizes', $sizes ) as $name => $size ) {
			add_image_size( (string) $name, (int) $size[0], (int) $size[1], (bool) $size[2] );
		}
	}

	/**
	 * Human labels in the media modal.
	 *
	 * @param array<string, string> $names Existing names.
	 * @return array<string, string>
	 */
	public function names( array $names ): array {
		return array_merge(
			$names,
			array(
				'erfan-project-card' => __( 'کارت پروژه', 'erfansanat' ),
				'erfan-product-card' => __( 'کارت محصول', 'erfansanat' ),
				'erfan-hero'         => __( 'تصویر بزرگ (هدر)', 'erfansanat' ),
			)
		);
	}
}
