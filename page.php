<?php
/**
 * Default page — mirror skin when a matching fragment exists.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

get_header();

$espWoo = function_exists('is_cart') && (is_cart() || is_checkout() || is_account_page());
if ($espWoo) {
    $espMainClass = 'relative bg-[#f6f8f7] pt-28 pb-16 lg:pt-36 esp-woo';
    if (function_exists('is_cart') && is_cart()) {
        $espMainClass .= ' esp-woo-cart-page';
    }
    if (function_exists('is_checkout') && is_checkout()) {
        $espMainClass .= ' esp-woo-checkout-page';
    }
    if (function_exists('is_account_page') && is_account_page()) {
        $espMainClass .= ' esp-woo-account-page';
    }
    ?>
<main id="primary" class="<?php echo esc_attr($espMainClass); ?>">
    <div class="relative z-10 mx-auto max-w-[1300px] px-5 lg:px-8">
        <?php
        if (function_exists('woocommerce_output_all_notices')) {
            woocommerce_output_all_notices();
        }
        while (have_posts()) :
            the_post();
            $title = get_the_title();
            if (function_exists('is_account_page') && is_account_page()) {
                $override = esp_string('pages.account_title');
                if ($override !== '') {
                    $title = $override;
                }
            }
            echo '<header class="mb-6"><h1 class="text-3xl font-black tracking-tight text-slate-900 lg:text-[2.6rem]">' . esc_html($title) . '</h1>';
            if (function_exists('is_account_page') && is_account_page()) {
                $intro = esp_string('pages.account_intro');
                if ($intro !== '') {
                    echo '<p class="mt-3 text-slate-600">' . esc_html($intro) . '</p>';
                }
            }
            echo '</header><div class="esp-woo-page">';
            the_content();
            echo '</div>';
        endwhile;
        ?>
    </div>
</main>
    <?php
    get_footer();
    return;
}

ErfanSanatPro\Core\Storefront::printBody();

get_footer();
