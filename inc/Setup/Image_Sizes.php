<?php
/**
 * Image sizes used by the projects, catalogue and shop templates.
 *
 * Sizes are declared once here and reused by `Project_Repository` and the
 * templates so a single change keeps every layout consistent.
 *
 * @package ErfanSanatPro
 * @since   1.0.0
 */

declare( strict_types = 1 );

namespace ErfanSanatPro\Setup;

use ErfanSanatPro\Contracts\Bootable;

defined( 'ABSPATH' ) || exit;

/**
 * Registers theme image sizes.
 */
final class Image_Sizes implements Bootable {

	/**
	 * Project card thumbnail (archive / related blocks).
	 */
	public const PROJECT_CARD = 'esp-project-card';

	/**
	 * Project gallery / lightbox slide.
	 */
	public const PROJECT_GALLERY = 'esp-project-gallery';

	/**
	 * Wide hero image for the front page and landing templates.
	 */
	public const HERO = 'esp-hero';

	/**
	 * Square crop used by product cards, swatches and category tiles.
	 */
	public const PRODUCT_CARD = 'esp-product-card';

	/**
	 * Product gallery lightbox image.
	 */
	public const PRODUCT_GALLERY = 'esp-product-gallery';

	/**
	 * {@inheritDoc}
	 */
	public function id(): string {
		return 'setup.image-sizes';
	}

	/**
	 * {@inheritDoc}
	 */
	public function register(): void {
		add_action( 'after_setup_theme', array( $this, 'add_sizes' ), 10 );
		add_filter( 'image_size_names_choose', array( $this, 'filter_media_choices' ) );
		add_filter( 'jpeg_quality', array( $this, 'filter_jpeg_quality' ) );
	}

	/**
	 * {@inheritDoc}
	 */
	public function boot(): void {
		// Sizes are registered on `after_setup_theme`.
	}

	/**
	 * Register every theme image size.
	 */
	public function add_sizes(): void {
		// Projects.
		add_image_size( self::PROJECT_CARD, 640, 480, true );
		add_image_size( self::PROJECT_GALLERY, 1440, 1080, false );

		// Hero / wide banners.
		add_image_size( self::HERO, 1920, 900, true );

		// Products.
		add_image_size( self::PRODUCT_CARD, 600, 600, true );
		add_image_size( self::PRODUCT_GALLERY, 1400, 1400, false );
	}

	/**
	 * Expose the theme sizes in the media modal with Persian labels.
	 *
	 * @param array<string, string> $sizes Existing size labels.
	 *
	 * @return array<string, string>
	 */
	public function filter_media_choices( array $sizes ): array {
		$sizes[ self::PROJECT_CARD ]    = __( 'کارت پروژه', 'erfansanat-pro' );
		$sizes[ self::PROJECT_GALLERY ] = __( 'گالری پروژه', 'erfansanat-pro' );
		$sizes[ self::HERO ]            = __( 'تصویر شاخص (هیرو)', 'erfansanat-pro' );
		$sizes[ self::PRODUCT_CARD ]    = __( 'کارت محصول', 'erfansanat-pro' );
		$sizes[ self::PRODUCT_GALLERY ] = __( 'گالری محصول', 'erfansanat-pro' );

		return $sizes;
	}

	/**
	 * Industrial product photography benefits from a slightly higher quality
	 * than the WordPress default of 82.
	 *
	 * @param int $quality Default JPEG quality.
	 */
	public function filter_jpeg_quality( int $quality ): int {
		return 86;
	}
}
