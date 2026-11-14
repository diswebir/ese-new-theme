<?php
/**
 * Product card inside the shop loop.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

global $product;

if (!$product instanceof WC_Product || !$product->is_visible()) {
    return;
}
?>
<li <?php wc_product_class('', $product); ?>>
    <?php get_template_part('template-parts/card', 'product', ['id' => $product->get_id()]); ?>
</li>
