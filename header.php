<?php
/** Classic theme header.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$home_url    = home_url( '/' );
$site_name   = get_bloginfo( 'name' );
$site_name   = is_string( $site_name ) && '' !== $site_name ? $site_name : __( 'عرفان صنعت', 'erfansanat-pro' );
$description = get_bloginfo( 'description' );
$description = is_string( $description ) ? $description : '';
$logo_id     = (int) get_theme_mod( 'custom_logo' );
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'bg-es-paper text-es-ink antialiased' ); ?>>
<?php wp_body_open(); ?>
<a class="es-skip-link" href="#primary"><?php esc_html_e( 'رفتن به محتوای اصلی', 'erfansanat-pro' ); ?></a>
<header class="es-site-header sticky top-0 z-40 border-b border-es-line/80 bg-white/95 backdrop-blur" data-es-header>
	<div class="es-container relative flex min-h-[76px] items-center justify-between gap-4">
		<div class="flex min-w-0 items-center gap-3">
			<a class="es-brand" href="<?php echo esc_url( $home_url ); ?>" rel="home">
				<?php if ( $logo_id > 0 ) : ?>
					<?php echo wp_get_attachment_image( $logo_id, 'full', false, array( 'class' => 'es-brand__logo', 'alt' => $site_name, 'decoding' => 'async' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Generated and escaped by wp_get_attachment_image(). ?>
				<?php else : ?>
					<span class="es-brand__mark" aria-hidden="true">ES</span>
				<?php endif; ?>
				<span class="es-brand__text"><strong><?php echo esc_html( $site_name ); ?></strong><?php if ( '' !== $description ) : ?><small><?php echo esc_html( $description ); ?></small><?php endif; ?></span>
			</a>
		</div>

		<button class="es-menu-toggle" type="button" aria-controls="primary-navigation" aria-expanded="false" data-es-menu-toggle>
			<span class="sr-only"><?php esc_html_e( 'باز و بسته کردن فهرست', 'erfansanat-pro' ); ?></span>
			<svg aria-hidden="true" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 7h16M4 12h16M4 17h16" stroke-linecap="round"/></svg>
		</button>

		<nav id="primary-navigation" class="es-primary-navigation" aria-label="<?php esc_attr_e( 'فهرست اصلی', 'erfansanat-pro' ); ?>" data-es-navigation>
			<?php
			$menu_location = has_nav_menu( 'primary' )
				? 'primary'
				: ( has_nav_menu( 'main-mega-menu' ) ? 'main-mega-menu' : ( has_nav_menu( 'mobile-menu' ) ? 'mobile-menu' : '' ) );
			if ( '' !== $menu_location ) {
				wp_nav_menu(
					array(
						'theme_location' => $menu_location,
						'container'      => false,
						'menu_class'     => 'es-menu',
						'fallback_cb'    => false,
						'depth'          => 2,
						'items_wrap'     => '<ul class="%2$s">%3$s</ul>',
					)
				);
			} else {
				?>
				<ul class="es-menu">
					<li><a href="<?php echo esc_url( $home_url ); ?>"><?php esc_html_e( 'خانه', 'erfansanat-pro' ); ?></a></li>
					<?php if ( post_type_exists( 'projects' ) ) : ?>
						<?php $projects_link = get_post_type_archive_link( 'projects' ); ?>
						<?php if ( is_string( $projects_link ) ) : ?><li><a href="<?php echo esc_url( $projects_link ); ?>"><?php esc_html_e( 'پروژه‌ها', 'erfansanat-pro' ); ?></a></li><?php endif; ?>
					<?php endif; ?>
					<?php if ( class_exists( 'WooCommerce' ) ) : ?>
						<?php $shop_link = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : false; ?>
						<?php if ( is_string( $shop_link ) && '' !== $shop_link ) : ?><li><a href="<?php echo esc_url( $shop_link ); ?>"><?php esc_html_e( 'محصولات', 'erfansanat-pro' ); ?></a></li><?php endif; ?>
					<?php endif; ?>
				</ul>
				<?php
			}
			?>
		</nav>

		<?php if ( class_exists( 'WooCommerce' ) ) : ?>
			<?php $shop_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : false; ?>
			<?php if ( is_string( $shop_url ) && '' !== $shop_url ) : ?>
				<a class="es-header-cta" href="<?php echo esc_url( $shop_url ); ?>"><span><?php esc_html_e( 'فهرست محصولات', 'erfansanat-pro' ); ?></span><svg aria-hidden="true" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M5 12h14m-6-6 6 6-6 6" stroke-linecap="round" stroke-linejoin="round"/></svg></a>
			<?php endif; ?>
		<?php endif; ?>
	</div>
</header>
