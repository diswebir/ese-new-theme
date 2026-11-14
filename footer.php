<?php
/** Classic site footer.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<footer class="es-site-footer">
	<div class="es-container es-site-footer__inner">
		<p class="es-site-footer__copyright">
			<?php
			printf(
				/* translators: 1: current year, 2: site name. */
				esc_html__( '© %1$s %2$s. تمامی حقوق محفوظ است.', 'erfansanat-pro' ),
				esc_html( wp_date( 'Y' ) ),
				esc_html( get_bloginfo( 'name' ) )
			);
			?>
		</p>

		<?php if ( has_nav_menu( 'landing' ) ) : ?>
			<nav class="es-site-navigation es-site-navigation--landing" aria-label="<?php esc_attr_e( 'فهرست صفحات فرود', 'erfansanat-pro' ); ?>">
				<?php
				wp_nav_menu(
					array(
						'theme_location' => 'landing',
					'menu_class'     => 'es-menu es-menu--landing',
					'container'      => false,
					'depth'          => 1,
					'fallback_cb'    => false,
					'item_spacing'   => 'preserve',
					)
				);
				?>
			</nav>
		<?php endif; ?>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
