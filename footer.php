<?php
/**
 * Site footer.
 *
 * Closes the `<main id="es-content">` element opened in `header.php`.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

$erfansanat_landing_menu = \ErfanSanat\Theme\Core\Setup::MENU_LANDING;
$erfansanat_contact_page  = get_page_by_path('contact');

if (! $erfansanat_contact_page instanceof \WP_Post) {
	$erfansanat_contact_page = get_page_by_path('تماس-با-ما');
}

$erfansanat_contact_url = $erfansanat_contact_page instanceof \WP_Post
	? (string) get_permalink($erfansanat_contact_page)
	: home_url('/');
?>
</main><!-- #es-content -->

<footer class="es-footer es-surface-dark mt-20">
	<div class="es-container grid gap-10 py-14 md:grid-cols-3">
		<div class="space-y-4">
			<span class="block text-lg font-bold text-white"><?php bloginfo('name'); ?></span>

			<?php
			$erfansanat_tagline = get_bloginfo('description', 'display');

			if ('' !== $erfansanat_tagline) :
				?>
				<p class="text-sm leading-7 text-graphite-300"><?php echo esc_html($erfansanat_tagline); ?></p>
			<?php endif; ?>

			<a class="es-btn-primary" href="<?php echo esc_url($erfansanat_contact_url); ?>">
				<?php esc_html_e('درخواست مشاوره و استعلام', 'erfansanat-pro'); ?>
			</a>
		</div>

		<nav aria-label="<?php esc_attr_e('منو لندینگ', 'erfansanat-pro'); ?>">
			<h2 class="mb-4 text-sm font-bold text-white"><?php esc_html_e('دسترسی سریع', 'erfansanat-pro'); ?></h2>

			<?php
			wp_nav_menu(
				array(
					'theme_location' => $erfansanat_landing_menu,
					'container'      => false,
					'menu_class'     => 'es-menu es-menu--footer',
					'depth'          => 2,
					'fallback_cb'    => false,
				)
			);

			if (! has_nav_menu($erfansanat_landing_menu) && current_user_can('edit_theme_options')) {
				printf(
					'<a class="es-hint text-xs" href="%1$s">%2$s</a>',
					esc_url(admin_url('nav-menus.php?action=locations')),
					esc_html__('تعیین منو لندینگ', 'erfansanat-pro')
				);
			}
			?>
		</nav>

		<div>
			<h2 class="mb-4 text-sm font-bold text-white"><?php esc_html_e('راه‌های ارتباطی', 'erfansanat-pro'); ?></h2>

			<ul class="space-y-3 text-sm text-graphite-300">
				<li>
					<a class="hover:text-brass-300" href="<?php echo esc_url(home_url('/')); ?>">
						<?php echo esc_html(wp_parse_url(home_url('/'), PHP_URL_HOST) ?: home_url('/')); ?>
					</a>
				</li>
				<li>
					<?php
					$erfansanat_email = (string) get_option('admin_email');

					if ('' !== $erfansanat_email) {
						printf(
							'<a class="hover:text-brass-300" href="mailto:%1$s">%2$s</a>',
							esc_attr(antispambot($erfansanat_email)),
							esc_html(antispambot($erfansanat_email))
						);
					}
					?>
				</li>
				<li>
					<a class="hover:text-brass-300" href="<?php echo esc_url($erfansanat_contact_url); ?>">
						<?php esc_html_e('فرم تماس و استعلام قیمت', 'erfansanat-pro'); ?>
					</a>
				</li>
			</ul>
		</div>
	</div>

	<div class="border-t border-white/10">
		<div class="es-container flex flex-col items-center justify-between gap-3 py-6 text-xs text-graphite-400 sm:flex-row">
			<p>
				<?php
				printf(
					/* translators: 1: current year, 2: site name. */
					esc_html__('© %1$s %2$s — تمامی حقوق محفوظ است.', 'erfansanat-pro'),
					esc_html(\ErfanSanat\Theme\Core\Format::digits(gmdate('Y'))),
					esc_html(get_bloginfo('name'))
				);
				?>
			</p>

			<button type="button" class="es-to-top" data-es-to-top hidden>
				<?php esc_html_e('بازگشت به بالا', 'erfansanat-pro'); ?>
				<span aria-hidden="true">↑</span>
			</button>
		</div>
	</div>
</footer>

<?php wp_footer(); ?>
</body>
</html>
