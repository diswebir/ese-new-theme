<?php
/** Classic theme footer.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$site_name = get_bloginfo( 'name' );
$site_name = is_string( $site_name ) && '' !== $site_name ? $site_name : __( 'عرفان صنعت', 'erfansanat-pro' );
$tagline   = get_bloginfo( 'description' );
$tagline   = is_string( $tagline ) && '' !== $tagline ? $tagline : __( 'راهکارهای مهندسی روشنایی و تجهیزات صنعتی', 'erfansanat-pro' );
$copyright = (int) wp_date( 'Y' );
?>
<footer class="es-site-footer bg-es-ink text-white">
	<div class="es-container grid gap-10 py-12 sm:grid-cols-2 lg:grid-cols-[1.3fr_1fr_1fr] lg:py-16">
		<div>
			<a class="es-footer-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>">
				<span class="es-brand__mark" aria-hidden="true">ES</span>
				<span><strong><?php echo esc_html( $site_name ); ?></strong><small><?php echo esc_html( $tagline ); ?></small></span>
			</a>
			<p class="mt-5 max-w-md text-sm leading-7 text-white/65"><?php echo esc_html( $tagline ); ?></p>
		</div>

		<?php if ( has_nav_menu( 'footer' ) ) : ?>
			<nav aria-label="<?php esc_attr_e( 'فهرست پایین صفحه', 'erfansanat-pro' ); ?>">
				<h2 class="mb-4 text-sm font-bold text-white"><?php esc_html_e( 'دسترسی سریع', 'erfansanat-pro' ); ?></h2>
				<?php
				wp_nav_menu(
					array(
						'theme_location' => 'footer',
						'container'      => false,
						'menu_class'     => 'es-footer-menu',
						'fallback_cb'    => false,
						'depth'          => 1,
					)
				);
				?>
			</nav>
		<?php else : ?>
			<div>
				<h2 class="mb-4 text-sm font-bold text-white"><?php esc_html_e( 'دسترسی سریع', 'erfansanat-pro' ); ?></h2>
				<ul class="es-footer-menu">
					<li><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'صفحهٔ اصلی', 'erfansanat-pro' ); ?></a></li>
					<?php if ( post_type_exists( 'projects' ) ) : ?>
						<?php $projects_link = get_post_type_archive_link( 'projects' ); ?>
						<?php if ( is_string( $projects_link ) ) : ?><li><a href="<?php echo esc_url( $projects_link ); ?>"><?php esc_html_e( 'پروژه‌ها', 'erfansanat-pro' ); ?></a></li><?php endif; ?>
					<?php endif; ?>
					<?php if ( class_exists( 'WooCommerce' ) ) : ?>
						<?php $shop_link = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : false; ?>
						<?php if ( is_string( $shop_link ) && '' !== $shop_link ) : ?><li><a href="<?php echo esc_url( $shop_link ); ?>"><?php esc_html_e( 'محصولات', 'erfansanat-pro' ); ?></a></li><?php endif; ?>
					<?php endif; ?>
				</ul>
			</div>
		<?php endif; ?>

		<div>
			<h2 class="mb-4 text-sm font-bold text-white"><?php esc_html_e( 'همراه شما در مسیر اجرا', 'erfansanat-pro' ); ?></h2>
			<p class="text-sm leading-7 text-white/65"><?php esc_html_e( 'برای دریافت راهنمایی فنی و انتخاب راهکار مناسب با کارشناسان ما در ارتباط باشید.', 'erfansanat-pro' ); ?></p>
			<?php if ( class_exists( 'WooCommerce' ) && function_exists( 'wc_get_page_permalink' ) ) : ?>
				<?php $catalog_link = wc_get_page_permalink( 'shop' ); ?>
				<?php if ( is_string( $catalog_link ) && '' !== $catalog_link ) : ?><a class="es-footer-cta" href="<?php echo esc_url( $catalog_link ); ?>"><?php esc_html_e( 'مشاهدهٔ محصولات', 'erfansanat-pro' ); ?> <span aria-hidden="true">←</span></a><?php endif; ?>
			<?php endif; ?>
		</div>
	</div>
	<div class="border-t border-white/10">
		<div class="es-container flex flex-wrap items-center justify-between gap-3 py-5 text-xs text-white/55">
			<p><?php echo esc_html( sprintf( __( 'تمامی حقوق برای %1$s محفوظ است.', 'erfansanat-pro' ), $site_name ) ); ?></p>
			<p><span><?php echo esc_html( number_format_i18n( $copyright ) ); ?></span> · <?php echo esc_html( $site_name ); ?></p>
		</div>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
