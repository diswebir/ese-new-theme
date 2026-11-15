<?php
/**
 * Single product layout — gallery, summary, JetEngine-compatible extras.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

global $product;

if (!$product instanceof WC_Product) {
    return;
}

do_action('woocommerce_before_single_product');

if (post_password_required()) {
    echo get_the_password_form(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    return;
}
?>
<div id="product-<?php the_ID(); ?>" <?php wc_product_class('esp-product-single', $product); ?>>
    <div class="relative z-10 mx-auto max-w-[1300px] px-5 pb-16 pt-28 lg:px-8 lg:pt-34">
        <?php
        if (esp_bool('seo.breadcrumbs', true) && function_exists('woocommerce_breadcrumb')) {
            woocommerce_breadcrumb([
                'wrap_before' => '<nav class="esp-breadcrumb">',
                'wrap_after'  => '</nav>',
                'delimiter'   => '<span class="esp-breadcrumb__sep">/</span>',
            ]);
        }
        ?>
        <div class="esp-product-layout">
            <?php ErfanSanatPro\WooCommerce\ProductDisplay::renderGallery($product); ?>
            <div class="summary entry-summary">
                <?php do_action('woocommerce_single_product_summary'); ?>
            </div>
        </div>
        <?php do_action('woocommerce_after_single_product_summary'); ?>
    </div>
</div>
<?php
do_action('woocommerce_after_single_product');
