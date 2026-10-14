<?php
/**
 * Theme setup: supports, menus, image sizes, sidebars and WooCommerce wiring.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanat\Theme\Core;

use ErfanSanat\Theme\Contracts\Bootable;

defined('ABSPATH') || exit;

/**
 * Registers theme features and navigation menus.
 */
final class Setup implements Bootable {

	/** Primary mega-menu location slug. */
	public const MENU_PRIMARY = 'main-mega-menu';

	/** Mobile drawer menu location slug — displayed as «فهرست موبایل». */
	public const MENU_MOBILE = 'mobile-menu';

	/** Landing page menu location slug. */
	public const MENU_LANDING = 'landing';

	/**
	 * Register hooks.
	 */
	public function boot(): void {
		add_action('after_setup_theme', array( $this, 'configure_theme' ));
		add_action('after_setup_theme', array( $this, 'declare_woocommerce_support' ), 20 );
		add_action('widgets_init', array( $this, 'register_sidebars' ));
		add_filter('body_class', array( $this, 'body_classes' ));

		add_filter('excerpt_length', array( $this, 'excerpt_length' ), 20 );
		add_filter('excerpt_more', array( $this, 'excerpt_more' ));

		add_action('init', array( $this, 'configure_woocommerce_layout' ), 20 );
		add_filter('loop_shop_columns', array( $this, 'shop_columns' ));
		add_filter('woocommerce_output_related_products_args', array( $this, 'related_products_args' ));
		add_filter('woocommerce_product_thumbnails_columns', array( $this, 'thumbnails_columns' ));
	}

	/**
	 * Core theme supports, text domain, menus and image sizes.
	 */
	public function configure_theme(): void {
		load_theme_textdomain(ERFANSANAT_PRO_TEXTDOMAIN, ERFANSANAT_PRO_DIR . 'languages');

		add_theme_support('title-tag');
		add_theme_support('post-thumbnails');
		add_theme_support('automatic-feed-links');
		add_theme_support('customize-selective-refresh-widgets');
		add_theme_support('responsive-embeds');
		add_theme_support('align-wide');
		add_theme_support(
			'html5',
			array(
				'search-form',
				'comment-form',
				'comment-list',
				'gallery',
				'caption',
				'style',
				'script',
				'navigation-widgets',
			)
		);
		add_theme_support(
			'custom-logo',
			array(
				'height'               => 64,
				'width'                => 240,
				'flex-height'          => true,
				'flex-width'           => true,
				'unlink-homepage-logo' => false,
			)
		);

		register_nav_menus(
			array(
				self::MENU_PRIMARY => __('منوی اصلی (مگا منو)', 'erfansanat-pro'),
				self::MENU_MOBILE  => __('فهرست موبایل', 'erfansanat-pro'),
				self::MENU_LANDING => __('منو لندینگ', 'erfansanat-pro'),
			)
		);

		add_image_size('erfansanat-project-card', 720, 540, true);
		add_image_size('erfansanat-project-cover', 1600, 900, true);
		add_image_size('erfansanat-square', 800, 800, true);

		$GLOBALS['content_width'] = apply_filters('erfansanat_pro/content_width', 1280);
	}

	/**
	 * Declare WooCommerce support, including the native gallery features.
	 */
	public function declare_woocommerce_support(): void {
		add_theme_support(
			'woocommerce',
			array(
				'thumbnail_image_width' => 480,
				'single_image_width'    => 1024,
				'product_grid'          => array(
					'default_rows'    => 4,
					'min_rows'        => 1,
					'max_rows'        => 12,
					'default_columns' => 4,
					'min_columns'     => 2,
					'max_columns'     => 6,
				),
			)
		);

		add_theme_support('wc-product-gallery-zoom');
		add_theme_support('wc-product-gallery-lightbox');
		add_theme_support('wc-product-gallery-slider');
	}

	/**
	 * Detect whether this theme ships its own WooCommerce templates.
	 */
	private function has_native_woocommerce_templates(): bool {
		$templates = array(
			ERFANSANAT_PRO_DIR . 'woocommerce/archive-product.php',
			ERFANSANAT_PRO_DIR . 'woocommerce/single-product.php',
		);

		foreach ($templates as $template) {
			if (is_readable($template)) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Let WooCommerce know when the theme takes over the page wrappers.
	 *
	 * The default WooCommerce wrappers are only removed once this theme ships
	 * its own `woocommerce/*.php` templates, so a partially built deployment can
	 * never render an unwrapped, unstyled shop.
	 */
	public function configure_woocommerce_layout(): void {
		if (! class_exists('WooCommerce')) {
			return;
		}

		if (! $this->has_native_woocommerce_templates()) {
			return;
		}

		remove_action('woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10);
		remove_action('woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10);
		remove_action('woocommerce_sidebar', 'woocommerce_get_sidebar', 10);
	}

	/**
	 * Register the theme widget areas used by the blog and shop sidebars.
	 */
	public function register_sidebars(): void {
		$shared = array(
			'before_widget' => '<section id="%1$s" class="es-widget %2$s">',
			'after_widget'  => '</section>',
			'before_title'  => '<h2 class="es-widget__title">',
			'after_title'   => '</h2>',
		);

		register_sidebar(
			array_merge(
				$shared,
				array(
					'name'        => __('ستون کناری فروشگاه', 'erfansanat-pro'),
					'id'          => 'sidebar-shop',
					'description' => __('ابزارک‌های ستون کناری صفحات فروشگاه و دسته‌بندی محصولات.', 'erfansanat-pro'),
				)
			)
		);

		register_sidebar(
			array_merge(
				$shared,
				array(
					'name'        => __('ستون کناری وبلاگ', 'erfansanat-pro'),
					'id'          => 'sidebar-blog',
					'description' => __('ابزارک‌های ستون کناری نوشته‌ها و آرشیو وبلاگ.', 'erfansanat-pro'),
				)
			)
		);
	}

	/**
	 * Add theme state classes to the body element.
	 *
	 * @param array<int, string> $classes Existing body classes.
	 * @return array<int, string>
	 */
	public function body_classes( array $classes ): array {
		$classes[] = 'erfansanat-pro';

		if (is_rtl()) {
			$classes[] = 'es-rtl';
		}

		if (is_singular()) {
			$classes[] = 'es-singular';
		}

		if (function_exists('is_product') && is_product()) {
			$classes[] = 'es-single-product';
		}

		return array_values(array_unique($classes));
	}

	/**
	 * Persian-friendly excerpt length.
	 *
	 * @param int $length Default word count.
	 */
	public function excerpt_length( int $length ): int {
		return is_admin() ? $length : 28;
	}

	/**
	 * Excerpt suffix.
	 *
	 * @param string $more Default suffix.
	 */
	public function excerpt_more( string $more ): string {
		return is_admin() ? $more : '…';
	}

	/**
	 * Products per row in the catalogue grid.
	 *
	 * @param int $columns Default column count.
	 */
	public function shop_columns( int $columns ): int {
		return (int) apply_filters('erfansanat_pro/shop/columns', 4);
	}

	/**
	 * Related products grid configuration for `projects`/product cross-sells.
	 *
	 * @param array<string, mixed> $args Default related product query args.
	 * @return array<string, mixed>
	 */
	public function related_products_args( array $args ): array {
		$args['posts_per_page'] = (int) apply_filters('erfansanat_pro/shop/related_count', 4);
		$args['columns']        = (int) apply_filters('erfansanat_pro/shop/related_columns', 4);

		return $args;
	}

	/**
	 * Thumbnail column count on single product pages.
	 *
	 * @param int $columns Default thumbnail columns.
	 */
	public function thumbnails_columns( int $columns ): int {
		return 5;
	}
}
