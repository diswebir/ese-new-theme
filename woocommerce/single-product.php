<?php
/** Classic WooCommerce single-product template wrapper.
 *
 * Keep the product content itself in WooCommerce's native template part so
 * extensions can continue using the standard WooCommerce hooks.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header( 'shop' );
?>
<div class="es-site-main es-woocommerce-single">
	<?php
	do_action( 'woocommerce_before_main_content' );

	while ( have_posts() ) :
		the_post();
		wc_get_template_part( 'content', 'single-product' );
	endwhile;

	do_action( 'woocommerce_after_main_content' );
	?>
</div>
<?php
get_footer( 'shop' );
