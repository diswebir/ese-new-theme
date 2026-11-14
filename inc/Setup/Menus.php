<?php
/**
 * Navigation menus.
 *
 * @package ErfanSanat
 */

namespace ErfanSanat\Setup;

use ErfanSanat\Core\Module;
use ErfanSanat\UI\NavWalker;

defined( 'ABSPATH' ) || exit;

/**
 * Registers and renders the menu locations.
 */
final class Menus implements Module {

	/**
	 * Attach hooks.
	 */
	public function register(): void {
		add_action( 'after_setup_theme', array( $this, 'locations' ), 11 );
	}

	/**
	 * Menu locations.
	 */
	public function locations(): void {
		register_nav_menus(
			array(
				'primary'         => __( 'منوی اصلی (هدر)', 'erfansanat' ),
				'topbar'          => __( 'نوار بالای هدر', 'erfansanat' ),
				'footer-products' => __( 'فوتر — محصولات', 'erfansanat' ),
				'footer-services' => __( 'فوتر — خدمات', 'erfansanat' ),
				'footer-company'  => __( 'فوتر — دربارهٔ شرکت', 'erfansanat' ),
				'footer-legal'    => __( 'فوتر — قوانین و راهنما', 'erfansanat' ),
				'mobile'          => __( 'منوی موبایل', 'erfansanat' ),
			)
		);
	}

	/**
	 * Render a menu location with the theme's walker.
	 *
	 * @param string               $location Location slug.
	 * @param array<string, mixed> $args     Extra arguments.
	 */
	public static function render( string $location, array $args = array() ): void {
		if ( ! has_nav_menu( $location ) ) {
			self::fallback( $location );

			return;
		}

		$defaults = array(
			'theme_location' => $location,
			'container'      => false,
			'menu_class'     => 'nav__list nav__list--' . sanitize_html_class( $location ),
			'depth'          => 3,
			'fallback_cb'    => false,
			'walker'         => new NavWalker(),
		);

		wp_nav_menu( array_merge( $defaults, $args ) );
	}

	/**
	 * Sensible fallback so a fresh install is never empty.
	 *
	 * Composed from real content (projects, shop, blog) rather than dummy links.
	 *
	 * @param string $location Location slug.
	 */
	public static function fallback( string $location ): void {
		$links = array();

		if ( 'footer-legal' === $location ) {
			$links[] = array(
				'label' => __( 'قوانین و مقررات', 'erfansanat' ),
				'url'   => home_url( '/terms/' ),
			);
			$links[] = array(
				'label' => __( 'حریم خصوصی', 'erfansanat' ),
				'url'   => home_url( '/privacy/' ),
			);
		} elseif ( 'topbar' === $location ) {
			$links[] = array(
				'label' => __( 'دانلود کاتالوگ محصولات', 'erfansanat' ),
				'url'   => erfan_catalog_url(),
			);
			$links[] = array(
				'label' => __( 'تماس: ', 'erfansanat' ) . erfan_fa_digits( (string) erfan_company( 'phone' ) ),
				'url'   => (string) erfan_tel_link(),
			);
		} else {
			$links[] = array(
				'label' => __( 'پروژه‌ها', 'erfansanat' ),
				'url'   => erfan_archive_url( 'projects' ),
			);
			$links[] = array(
				'label' => __( 'فروشگاه', 'erfansanat' ),
				'url'   => erfan_archive_url( 'shop' ),
			);
			$links[] = array(
				'label' => __( 'مقالات', 'erfansanat' ),
				'url'   => erfan_archive_url( 'blog' ),
			);
			$links[] = array(
				'label' => __( 'استعلام قیمت', 'erfansanat' ),
				'url'   => erfan_quote_url(),
			);
		}

		/**
		 * Filters the fallback menu links.
		 *
		 * @param array  $links    Links (label/url).
		 * @param string $location Menu location.
		 */
		$links = (array) apply_filters( 'erfan_sanat/menu_fallback', $links, $location );

		if ( ! $links ) {
			return;
		}

		printf(
			'<ul class="nav__list nav__list--%s">',
			esc_attr( sanitize_html_class( $location ) )
		);

		foreach ( $links as $link ) {
			printf(
				'<li class="nav__item"><a class="nav__link" href="%s">%s</a></li>',
				esc_url( (string) $link['url'] ),
				esc_html( (string) $link['label'] )
			);
		}

		echo '</ul>';
	}
}
