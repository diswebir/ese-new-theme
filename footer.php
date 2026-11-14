<?php
/**
 * Site footer.
 *
 * @package ErfanSanat
 */

defined( 'ABSPATH' ) || exit;
?>
	</main><!-- .site-main -->

	<?php get_template_part( 'templates/parts/cta-band' ); ?>

	<footer class="site-footer" role="contentinfo">
		<div class="shell">
			<div class="site-footer__grid grid gap-10 md:grid-cols-2 lg:grid-cols-5 py-14">

				<div class="site-footer__brand lg:col-span-2">
					<?php if ( has_custom_logo() ) : ?>
						<?php the_custom_logo(); ?>
					<?php else : ?>
						<p class="brand__title h4"><?php bloginfo( 'name' ); ?></p>
					<?php endif; ?>

					<p class="site-footer__about text-sm leading-7 text-content-muted"><?php bloginfo( 'description' ); ?></p>

					<?php if ( erfan_is_woocommerce() ) : ?>
						<p class="mt-4">
							<a class="btn btn--outline btn--sm" href="<?php echo esc_url( erfan_archive_url( 'shop' ) ); ?>">
								<?php echo erfan_icon( 'box', array( 'size' => 18 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								<span><?php esc_html_e( 'فروشگاه تجهیزات', 'erfansanat' ); ?></span>
							</a>
						</p>
					<?php endif; ?>
				</div>

				<div class="site-footer__col">
					<p class="site-footer__title h5"><?php esc_html_e( 'محصولات', 'erfansanat' ); ?></p>
					<?php erfan_menu( 'footer-products' ); ?>
				</div>

				<div class="site-footer__col">
					<p class="site-footer__title h5"><?php esc_html_e( 'خدمات', 'erfansanat' ); ?></p>
					<?php erfan_menu( 'footer-services' ); ?>
				</div>

				<div class="site-footer__col">
					<p class="site-footer__title h5"><?php esc_html_e( 'ارتباط با ما', 'erfansanat' ); ?></p>
					<?php get_template_part( 'templates/parts/contact-card' ); ?>
				</div>
			</div>

			<?php if ( is_active_sidebar( 'footer-widgets' ) ) : ?>
				<div class="site-footer__widgets py-8 border-t border-border/40">
					<?php dynamic_sidebar( 'footer-widgets' ); ?>
				</div>
			<?php endif; ?>

			<div class="site-footer__bottom flex flex-wrap items-center justify-between gap-4 border-t border-border/40 py-6 text-xs text-content-muted">
				<p>© <?php echo esc_html( erfan_jalali_year() ); ?> <?php echo esc_html( (string) erfan_company( 'legal_name' ) ); ?> — <?php esc_html_e( 'تمامی حقوق محفوظ است.', 'erfansanat' ); ?></p>

				<div class="flex items-center gap-4">
					<?php get_template_part( 'templates/parts/social-links' ); ?>
					<?php erfan_menu( 'footer-legal' ); ?>
				</div>
			</div>
		</div>
	</footer>
</div><!-- .site-shell -->

<?php get_template_part( 'templates/parts/search-overlay' ); ?>
<?php get_template_part( 'templates/parts/mobile-nav' ); ?>
<?php get_template_part( 'templates/parts/quote-modal' ); ?>
<?php get_template_part( 'templates/parts/lightbox' ); ?>
<?php get_template_part( 'templates/parts/back-to-top' ); ?>

<?php wp_footer(); ?>
</body>
</html>
