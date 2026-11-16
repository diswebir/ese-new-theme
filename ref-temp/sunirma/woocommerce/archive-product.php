<?php
/**
 * The template for displaying product archives, including the main shop page.
 *
 * Sanirma override of WooCommerce's archive-product.php (Phase B, v6.0.0).
 *
 * Replaces WC's default shop markup with Sanirma's dark "solar" layout:
 *   - Sanirma page_hero (eyebrow + title + description + bg image)
 *   - Product grid using Tailwind tokens (bg-night-900, gap-5, rounded-2xl…)
 *   - WC hooks before/after the loop still fire, so result-count, ordering,
 *     notices and pagination behave correctly.
 *
 * @package Sanirma
 * @since   6.0.0
 * @version 1.0.0
 */

defined( 'ABSPATH' ) || exit;

get_header( 'shop' );

sanirma_page_hero(
        array(
                'eyebrow' => 'فروشگاه',
                'title'   => sanirma_opt( 'arc_prd_title', 'فروشگاه تجهیزات سانیرما' ),
                'desc'    => sanirma_opt( 'arc_prd_desc', 'منتخبی از پنل‌های خورشیدی، اینورتر و تجهیزات نصب' ),
                'image'   => sanirma_image_url( sanirma_opt( 'arc_prd_image' ) ),
        )
);

$container = sanirma_container();
$cols      = sanirma_grid_cols( sanirma_opt( 'wc_shop_columns', '3' ) );
?>
<section class="bg-night-900 py-14 md:py-20 sanirma-shop">
        <div class="<?php echo esc_attr( $container ); ?> mx-auto px-5 md:px-8">

                <?php
                /**
                 * woocommerce_before_main_content — fires WC's content wrapper + breadcrumb.
                 * We unhook the wrapper (inc/woocommerce.php) since we provide our own.
                 * The breadcrumb hook still fires inside.
                 */
                do_action( 'woocommerce_before_main_content' );
                ?>

                <?php do_action( 'woocommerce_shop_loop_header' ); ?>

                <?php if ( woocommerce_product_loop() ) : ?>

                        <?php
                        /**
                         * woocommerce_before_shop_loop — notices + result count + ordering.
                         */
                        do_action( 'woocommerce_before_shop_loop' );
                        ?>

                        <ul class="products grid <?php echo esc_attr( $cols ); ?> gap-5 list-none p-0 m-0 mt-10">
                                <?php
                                /**
                                 * Standard WC archive loop. The previous guard
                                 * `if ( wc_get_loop_prop( 'total' ) )` was a bug — the
                                 * Sanirma override never calls woocommerce_product_loop_start(),
                                 * so the `total` prop stays unset and the loop was always
                                 * skipped, producing an empty <ul> even when 11 published
                                 * products existed. woocommerce_product_loop() above is the
                                 * authoritative check; once it returns true we just iterate.
                                 */
                                while ( have_posts() ) {
                                        the_post();
                                        do_action( 'woocommerce_shop_loop' );
                                        wc_get_template_part( 'content', 'product' );
                                }
                                ?>
                        </ul>

                        <?php
                        /**
                         * woocommerce_after_shop_loop — pagination.
                         */
                        do_action( 'woocommerce_after_shop_loop' );
                        ?>

                <?php else : ?>

                        <?php do_action( 'woocommerce_no_products_found' ); ?>

                <?php endif; ?>

                <?php
                /**
                 * woocommerce_after_main_content — fires WC's content-wrapper-end (also unhooked).
                 */
                do_action( 'woocommerce_after_main_content' );
                ?>

        </div>
</section>

<?php
get_template_part( 'template-parts/home/cta' );
get_footer( 'shop' );
