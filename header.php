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

<body <?php body_class('es-body es-reference'); ?>>
<?php wp_body_open(); ?>

<a class="screen-reader-text" href="#es-content"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_header_1')); ?></a>

<header class="es-header fixed inset-x-0 top-0 z-50 border-b border-slate-200/70 bg-white/95 backdrop-blur-md" data-es-header>
	<div class="hidden border-b border-emerald-100/70 bg-emerald-50/55 text-[11px] text-slate-600 lg:block"><div class="es-container flex justify-between items-center py-1.5"><span class="font-bold text-emerald-800"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_header_2')); ?> <span class="font-normal text-slate-600"> · <?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_header_3')); ?></span></span><div class="flex gap-4"><?php foreach (array('licenses-and-honors' => esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_header_4')), 'refund_returns' => esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_header_5')), 'recruitment' => esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_header_6')), 'my-account' => esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_header_7'))) as $path => $label) : ?><a href="<?php echo esc_url(\ErfanSanat\Theme\Views\Reference::url($path)); ?>"><?php echo esc_html($label); ?></a><?php endforeach; ?></div></div></div>
	<div class="es-container relative flex items-center justify-between gap-3 py-2.5">
		<div class="flex items-center gap-3">
			<?php if (has_custom_logo()) : ?>
				<div class="es-logo"><?php the_custom_logo(); ?></div>
			<?php else : ?>
				<a class="es-brand flex items-center gap-2.5 leading-tight" href="<?php echo esc_url(home_url('/')); ?>" rel="home">
					<span class="es-brand-mark" aria-hidden="true">ESE</span><span class="flex flex-col"><span class="text-[14px] sm:text-[15px] font-black text-slate-900"><?php bloginfo('name'); ?></span>
					<?php
					$erfansanat_tagline = get_bloginfo('description', 'display');

					if ('' !== $erfansanat_tagline) :
						?>
						<span class="text-[10px] leading-tight text-slate-500"><?php echo esc_html($erfansanat_tagline); ?></span>
					<?php endif; ?>
					</span>
				</a>
			<?php endif; ?>
		</div>

		<nav class="es-nav hidden lg:block" data-es-nav-primary aria-label="<?php echo esc_attr(\ErfanSanat\Theme\Admin\Settings::get('ref_header_8')); ?>">
			<?php
			wp_nav_menu(
				array(
					'theme_location' => $erfansanat_primary_menu,
					'container'      => false,
					'menu_class'     => 'es-menu es-menu--primary',
					'depth'          => 3,
					'fallback_cb'    => array(\ErfanSanat\Theme\Views\Navigation::class, 'fallback'),
					'walker' => new \ErfanSanat\Theme\Views\MenuWalker(),
				)
			);

			if (! has_nav_menu($erfansanat_primary_menu) && current_user_can('edit_theme_options')) {
				printf(
					'<a class="es-hint text-xs" href="%1$s">%2$s</a>',
					esc_url(admin_url('nav-menus.php?action=locations')),
					esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_header_9'))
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
				aria-label="<?php echo esc_attr(\ErfanSanat\Theme\Admin\Settings::get('ref_header_10')); ?>"
			>
				<span aria-hidden="true">⌕</span>
			</button>

			<?php if (function_exists('wc_get_cart_url')) : ?>
				<a class="es-icon-link es-cart-link" href="<?php echo esc_url(wc_get_cart_url()); ?>" aria-label="<?php echo esc_attr(\ErfanSanat\Theme\Admin\Settings::get('ref_header_11')); ?>">
					<span aria-hidden="true">◲</span>
					<span class="es-cart-count"><?php echo esc_html(\ErfanSanat\Theme\Core\Format::number($erfansanat_cart_count)); ?></span>
				</a>
			<?php endif; ?>

			<a class="es-btn-dark hidden md:inline-flex" href="<?php echo esc_url($erfansanat_cta_url); ?>">
				<?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_header_12')); ?>
			</a>

			<button
				type="button"
				class="es-icon-link lg:hidden"
				data-es-menu-toggle
				aria-expanded="false"
				aria-controls="es-mobile-drawer"
				aria-label="<?php echo esc_attr(\ErfanSanat\Theme\Admin\Settings::get('ref_header_13')); ?>"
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

	<div class="es-drawer__panel" role="dialog" aria-modal="true" aria-label="<?php echo esc_attr(\ErfanSanat\Theme\Admin\Settings::get('ref_header_14')); ?>">
		<div class="es-drawer__head">
			<span class="font-bold text-graphite-950"><?php bloginfo('name'); ?></span>
			<button type="button" class="es-icon-link" data-es-menu-close aria-label="<?php echo esc_attr(\ErfanSanat\Theme\Admin\Settings::get('ref_header_15')); ?>">
				<span aria-hidden="true">×</span>
			</button>
		</div>

		<div class="es-drawer__body">
			<nav aria-label="<?php echo esc_attr(\ErfanSanat\Theme\Admin\Settings::get('ref_header_16')); ?>">
				<?php
				wp_nav_menu(
					array(
						'theme_location' => has_nav_menu($erfansanat_mobile_menu) ? $erfansanat_mobile_menu : $erfansanat_primary_menu,
						'container'      => false,
						'menu_class'     => 'es-menu es-menu--mobile',
						'depth'          => 3,
						'fallback_cb'    => array(\ErfanSanat\Theme\Views\Navigation::class, 'fallback'),
						'walker' => new \ErfanSanat\Theme\Views\MenuWalker(),
					)
				);

				if (! has_nav_menu($erfansanat_mobile_menu) && current_user_can('edit_theme_options')) {
					printf(
						'<a class="es-hint text-xs" href="%1$s">%2$s</a>',
						esc_url(admin_url('nav-menus.php?action=locations')),
						esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_header_17'))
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

<main id="es-content" class="es-main <?php echo is_front_page() ? '' : 'pt-24 lg:pt-28'; ?>">
