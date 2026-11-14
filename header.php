<?php
/** Classic site header.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="screen-reader-text" href="#primary"><?php esc_html_e( 'رفتن به محتوای اصلی', 'erfansanat-pro' ); ?></a>
<header class="es-site-header">
	<div class="es-container es-site-header__inner">
		<div class="es-site-branding">
			<?php if ( has_custom_logo() ) : ?>
				<?php the_custom_logo(); ?>
			<?php else : ?>
				<a class="es-site-branding__title" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
					<?php echo esc_html( get_bloginfo( 'name' ) ); ?>
				</a>
			<?php endif; ?>
		</div>

		<?php if ( has_nav_menu( 'main-mega-menu' ) ) : ?>
			<nav class="es-site-navigation es-site-navigation--main" aria-label="<?php esc_attr_e( 'فهرست اصلی', 'erfansanat-pro' ); ?>">
				<?php
				wp_nav_menu(
					array(
						'theme_location' => 'main-mega-menu',
					'menu_class'     => 'es-menu es-menu--main',
					'container'      => false,
					'depth'          => 3,
					'fallback_cb'    => false,
					'item_spacing'   => 'preserve',
					)
				);
				?>
			</nav>
		<?php endif; ?>
	</div>

	<?php if ( has_nav_menu( 'mobile-menu' ) ) : ?>
		<nav class="es-site-navigation es-site-navigation--mobile" aria-label="<?php esc_attr_e( 'فهرست موبایل', 'erfansanat-pro' ); ?>">
			<div class="es-container">
				<?php
				wp_nav_menu(
					array(
						'theme_location' => 'mobile-menu',
						'menu_class'     => 'es-menu es-menu--mobile',
						'container'      => false,
						'depth'          => 3,
						'fallback_cb'    => false,
						'item_spacing'   => 'preserve',
					)
				);
				?>
			</div>
		</nav>
	<?php endif; ?>
</header>
