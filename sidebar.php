<?php
/**
 * Sidebar.
 *
 * @package ErfanSanat
 */

defined( 'ABSPATH' ) || exit;

$erfan_sidebar = ( function_exists( 'is_woocommerce' ) && ( is_shop() || is_product_taxonomy() ) ) ? 'sidebar-shop' : 'sidebar-blog';

if ( ! is_active_sidebar( $erfan_sidebar ) ) {
	?>
	<aside class="sidebar" aria-label="<?php esc_attr_e( 'نوار کناری', 'erfansanat' ); ?>">
		<div class="widget">
			<h2 class="widget__title"><?php esc_html_e( 'جست‌وجو', 'erfansanat' ); ?></h2>
			<?php get_template_part( 'templates/parts/search-form' ); ?>
		</div>

		<div class="widget">
			<h2 class="widget__title"><?php esc_html_e( 'مشاورهٔ رایگان', 'erfansanat' ); ?></h2>
			<?php get_template_part( 'templates/parts/contact-card' ); ?>

			<p class="mt-4">
				<a class="btn btn--accent btn--sm btn--block" href="<?php echo esc_url( erfan_quote_url() ); ?>">
					<span><?php esc_html_e( 'درخواست پیش‌فاکتور', 'erfansanat' ); ?></span>
				</a>
			</p>
		</div>
	</aside>
	<?php
	return;
}
?>
<aside class="sidebar" aria-label="<?php esc_attr_e( 'نوار کناری', 'erfansanat' ); ?>">
	<?php dynamic_sidebar( $erfan_sidebar ); ?>
</aside>
