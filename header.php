<?php
/**
 * Site header.
 *
 * Classic header template: topbar, brand, primary navigation with the theme's
 * mega-menu walker, search trigger and the cart button.
 *
 * @package ErfanSanat
 */

defined( 'ABSPATH' ) || exit;
?><!DOCTYPE html>
<html <?php language_attributes(); ?> dir="<?php echo is_rtl() ? 'rtl' : 'ltr'; ?>">
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
	<link rel="profile" href="https://gmpg.org/xfn/11">
	<?php wp_head(); ?>
</head>

<body <?php body_class( 'site' ); ?>>
<?php wp_body_open(); ?>

<a class="skip-link screen-reader-text" href="#main"><?php esc_html_e( 'پرش به محتوای اصلی', 'erfansanat' ); ?></a>

<div class="site-shell">
	<div data-header-sentinel aria-hidden="true"></div>

	<?php get_template_part( 'templates/parts/topbar' ); ?>

	<header class="site-header" data-header>
		<div class="shell">
			<div class="site-header__inner flex items-center gap-4 py-3">

				<div class="brand">
					<?php if ( has_custom_logo() ) : ?>
						<?php the_custom_logo(); ?>
					<?php else : ?>
						<a class="brand__link" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
							<span class="brand__title"><?php bloginfo( 'name' ); ?></span>
							<span class="brand__tagline"><?php bloginfo( 'description' ); ?></span>
						</a>
					<?php endif; ?>
				</div>

				<nav class="main-nav" aria-label="<?php esc_attr_e( 'منوی اصلی', 'erfansanat' ); ?>">
					<?php erfan_menu( 'primary' ); ?>
				</nav>

				<div class="header-actions">
					<button type="button" class="icon-btn" data-search-open aria-haspopup="dialog" aria-controls="erfan-search">
						<?php echo erfan_icon( 'search', array( 'size' => 20 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Generated internally. ?>
						<span class="screen-reader-text"><?php esc_html_e( 'جست‌وجو', 'erfansanat' ); ?></span>
					</button>

					<?php if ( erfan_is_woocommerce() ) : ?>
						<a class="icon-btn" href="<?php echo esc_url( erfan_archive_url( 'cart' ) ); ?>">
							<?php echo erfan_icon( 'cart', array( 'size' => 20 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<?php get_template_part( 'templates/parts/cart-count', null, array( 'count' => erfan_cart_count() ) ); ?>
							<span class="screen-reader-text"><?php esc_html_e( 'سبد خرید', 'erfansanat' ); ?></span>
						</a>
					<?php endif; ?>

					<a class="btn btn--accent btn--sm header-actions__cta hidden lg:inline-flex" href="<?php echo esc_url( erfan_quote_url() ); ?>">
						<?php echo erfan_icon( 'file', array( 'size' => 18 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<span><?php esc_html_e( 'استعلام قیمت', 'erfansanat' ); ?></span>
					</a>

					<button type="button" class="nav-toggle" data-nav-toggle aria-expanded="false" aria-controls="erfan-mobile-nav">
						<?php echo erfan_icon( 'menu', array( 'size' => 22 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<span class="screen-reader-text"><?php esc_html_e( 'منو', 'erfansanat' ); ?></span>
					</button>
				</div>
			</div>
		</div>
	</header>

	<main id="main" class="site-main">
