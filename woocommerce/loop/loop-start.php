<?php
/**
 * Product loop start.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

$cols = (int) wc_get_loop_prop('columns');
if ($cols < 2) {
    $cols = max(2, min(5, (int) ErfanSanatPro\Support\Options::int('shop.columns', 4)));
}
?>
<ul class="products columns-<?php echo esc_attr((string) $cols); ?> esp-cards esp-cards--<?php echo esc_attr((string) $cols); ?>">
