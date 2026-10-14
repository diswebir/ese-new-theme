<?php
/**
 * Site header: document head, primary mega menu and the mobile drawer.
 *
 * This template opens `<main id="es-content">`; `footer.php` closes it.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

$erfansanat_primary_menu = \ErfanSanat\Theme\Core\Setup::MENU_PRIMARY;
$erfansanat_mobile_menu  = \ErfanSanat\Theme\Core\Setup::MENU_MOBILE;

$erfansanat_cart_count = 0;

if (function_exists('WC') && WC()->cart instanceof \WC_Cart) {
	$erfansanat_cart_count = (int) WC()->cart->get_cart_contents_count();
}

/*
 * Call-to-action target: the contact page when one exists, otherwise the shop
 * (or the home page on a site without WooCommerce). Overridable by filter.
 */
$erfansanat_cta_url = (string) apply_filters('erfansanat_pro/header/cta_url', '');

if ('' === $erfansanat_cta_url) {
	$erfansanat_contact = get_page_by_path('contact');

	if (! $erfansanat_contact instanceof \WP_Post) {
		$erfansanat_contact = get_page_by_path('تماس-با-ما');
	}

	if ($erfansanat_contact instanceof \WP_Post) {
		$erfansanat_cta_url = (string) get_permalink($erfansanat_contact);
	} elseif (function_exists('wc_get_page_permalink')) {
		$erfansanat_cta_url = (string) wc_get_page_permalink('shop');
	} else {
		$erfansanat_cta_url = home_url('/');
	}
}
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo('charset'); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<link rel="profile" href="https://gmpg.org/xfn/11">
	<?php wp_head(); ?>
</head>

<body <?php body_class('es-body bg-white'); ?>>
<?php wp_body_open(); ?>

<a class="screen-reader-text" href="#es-content"><?php esc_html_e('پرش به محتوای اصلی', 'erfansanat-pro'); ?></a>

<header class="es-header sticky top-0 z-50 border-b border-graphite-100 bg-white/95 backdrop-blur" data-es-header>
	<div class="es-container flex items-center justify-between gap-4 py-4">
		<div class="flex items-center gap-3">
			<?php if (has_custom_logo()) : ?>
				<div class="es-logo"><?php the_custom_logo(); ?></div>
			<?php else : ?>
				<a class="flex flex-col leading-tight" href="<?php echo esc_url(home_url('/')); ?>" rel="home">
					<span class="text-lg font-bold text-graphite-950"><?php bloginfo('name'); ?></span>
					<?php
					$erfansanat_tagline = get_bloginfo('description', 'display');

					if ('' !== $erfansanat_tagline) :
						?>
						<span class="text-2xs text-graphite-500"><?php echo esc_html($erfansanat_tagline); ?></span>
					<?php endif; ?>
				</a>
			<?php endif; ?>
		</div>

		<nav class="es-nav hidden lg:block" data-es-nav-primary aria-label="<?php esc_attr_e('منوی اصلی', 'erfansanat-pro'); ?>">
			<?php
			wp_nav_menu(
				array(
					'theme_location' => $erfansanat_primary_menu,
					'container'      => false,
					'menu_class'     => 'es-menu es-menu--primary',
					'depth'          => 3,
					'fallback_cb'    => false,
				)
			);

			if (! has_nav_menu($erfansanat_primary_menu) && current_user_can('edit_theme_options')) {
				printf(
					'<a class="es-hint text-xs" href="%1$s">%2$s</a>',
					esc_url(admin_url('nav-menus.php?action=locations')),
					esc_html__('تعیین منوی اصلی (مگا منو)', 'erfansanat-pro')
				);
			}
			?>
		</nav>

		<div class="flex items-center gap-2">
			<button
				type="button"
				class="es-icon-link"
				data-es-search-toggle
				aria-expanded="false"
				aria-controls="es-search-panel"
				aria-label="<?php esc_attr_e('جستجو در سایت', 'erfansanat-pro'); ?>"
			>
				<span aria-hidden="true">⌕</span>
			</button>

			<?php if (function_exists('wc_get_cart_url')) : ?>
				<a class="es-icon-link es-cart-link" href="<?php echo esc_url(wc_get_cart_url()); ?>" aria-label="<?php esc_attr_e('سبد خرید', 'erfansanat-pro'); ?>">
					<span aria-hidden="true">◲</span>
					<span class="es-cart-count"><?php echo esc_html(\ErfanSanat\Theme\Core\Format::number($erfansanat_cart_count)); ?></span>
				</a>
			<?php endif; ?>

			<a class="es-btn-dark hidden md:inline-flex" href="<?php echo esc_url($erfansanat_cta_url); ?>">
				<?php esc_html_e('استعلام قیمت', 'erfansanat-pro'); ?>
			</a>

			<button
				type="button"
				class="es-icon-link lg:hidden"
				data-es-menu-toggle
				aria-expanded="false"
				aria-controls="es-mobile-drawer"
				aria-label="<?php esc_attr_e('باز کردن منو', 'erfansanat-pro'); ?>"
			>
				<span aria-hidden="true">☰</span>
			</button>
		</div>
	</div>

	<div id="es-search-panel" class="es-search-panel" data-es-search-panel hidden>
		<div class="es-container py-4">
			<?php get_search_form(); ?>
		</div>
	</div>
</header>

<div id="es-mobile-drawer" class="es-drawer" data-es-drawer hidden>
	<div class="es-drawer__backdrop" data-es-menu-close></div>

	<div class="es-drawer__panel">
		<div class="es-drawer__head">
			<span class="font-bold text-graphite-950"><?php bloginfo('name'); ?></span>
			<button type="button" class="es-icon-link" data-es-menu-close aria-label="<?php esc_attr_e('بستن منو', 'erfansanat-pro'); ?>">
				<span aria-hidden="true">×</span>
			</button>
		</div>

		<div class="es-drawer__body">
			<nav aria-label="<?php esc_attr_e('فهرست موبایل', 'erfansanat-pro'); ?>">
				<?php
				wp_nav_menu(
					array(
						'theme_location' => $erfansanat_mobile_menu,
						'container'      => false,
						'menu_class'     => 'es-menu es-menu--mobile',
						'depth'          => 3,
						'fallback_cb'    => false,
					)
				);

				if (! has_nav_menu($erfansanat_mobile_menu) && current_user_can('edit_theme_options')) {
					printf(
						'<a class="es-hint text-xs" href="%1$s">%2$s</a>',
						esc_url(admin_url('nav-menus.php?action=locations')),
						esc_html__('تعیین فهرست موبایل', 'erfansanat-pro')
					);
				}
				?>
			</nav>

			<div class="es-drawer__search">
				<?php get_search_form(); ?>
			</div>
		</div>
	</div>
</div>

<main id="es-content" class="es-main">
