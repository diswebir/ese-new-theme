<?php
/**
 * Empty shop / category.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

defined('ABSPATH') || exit;
?>
<section class="esp-empty">
    <h2><?php esc_html_e('محصولی در این بخش نیست', 'erfansanat-pro'); ?></h2>
    <p><?php esc_html_e('دسته‌بندی دیگری را امتحان کنید یا از جستجو استفاده کنید.', 'erfansanat-pro'); ?></p>
    <a class="esp-btn esp-btn--primary" href="<?php echo esc_url(function_exists('wc_get_page_permalink') ? (string) wc_get_page_permalink('shop') : home_url('/')); ?>">
        <?php esc_html_e('بازگشت به فروشگاه', 'erfansanat-pro'); ?>
    </a>
</section>
