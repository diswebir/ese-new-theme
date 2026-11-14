<?php
/**
 * Product card.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

$id = isset($args['id']) ? absint($args['id']) : (int) get_the_ID();
if ($id <= 0) {
    return;
}

$post = get_post($id);
if (!$post instanceof WP_Post) {
    return;
}

$permalink = get_permalink($id);
$title     = get_the_title($id);
$thumb     = get_the_post_thumbnail($id, 'esp-card');
$product   = function_exists('wc_get_product') ? wc_get_product($id) : null;
?>
<article class="esp-card-item">
    <a class="esp-card-item__media" href="<?php echo esc_url((string) $permalink); ?>">
        <?php
        echo $thumb !== '' ? $thumb : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        if ($product && $product->is_on_sale() && esp_bool('shop.sale_badge', true)) {
            echo '<span class="onsale">' . esc_html(esp_string('shop.sale_badge_text', __('فروش ویژه', 'erfansanat-pro'))) . '</span>';
        }
        ?>
    </a>
    <div class="esp-card-item__body">
        <h3><a href="<?php echo esc_url((string) $permalink); ?>"><?php echo esc_html($title); ?></a></h3>
        <?php
        if ($product && !esp_bool('shop.catalog_mode', false)) {
            echo '<div class="esp-card-item__price">' . wp_kses_post($product->get_price_html()) . '</div>';
        }
        ?>
    </div>
</article>
