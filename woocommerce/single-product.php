<?php
/** Thin WooCommerce detail wrapper; core owns purchasing and lifecycle hooks. @package ErfanSanatPro */
defined('ABSPATH') || exit;
if (!function_exists('wc_get_template_part')) { return; }
get_header('shop'); ?>
<div class="es-container py-10 woocommerce">
<?php do_action('woocommerce_before_main_content'); while (have_posts()) : the_post(); wc_get_template_part('content', 'single-product'); endwhile; do_action('woocommerce_after_main_content'); ?>
</div>
<?php get_footer('shop');
