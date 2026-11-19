<?php
/**
 * Default page — mirror skin when a matching fragment exists.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

get_header();

if (ErfanSanatPro\Core\Storefront::printCurrent()) {
    get_footer();
    return;
}

$pageFrag = ErfanSanatPro\Core\Storefront::pageFragment();
if ($pageFrag !== '' && ErfanSanatPro\Core\Storefront::printMain($pageFrag)) {
    get_footer();
    return;
}

$espWoo = function_exists('is_cart') && (is_cart() || is_checkout() || is_account_page());
$espMainClass = 'relative bg-[#f6f8f7] pt-28 pb-16 lg:pt-36';
if ($espWoo) {
    $espMainClass .= ' esp-woo';
    if (function_exists('is_cart') && is_cart()) {
        $espMainClass .= ' esp-woo-cart-page';
    }
    if (function_exists('is_checkout') && is_checkout()) {
        $espMainClass .= ' esp-woo-checkout-page';
    }
    if (function_exists('is_account_page') && is_account_page()) {
        $espMainClass .= ' esp-woo-account-page';
    }
}
?>
<main id="primary" class="<?php echo esc_attr($espMainClass); ?>">
    <div class="relative z-10 mx-auto max-w-[1300px] px-5 lg:px-8">
        <?php
        if ($espWoo && function_exists('woocommerce_output_all_notices')) {
            woocommerce_output_all_notices();
        }
        ?>
        <?php while (have_posts()) : the_post(); ?>
            <?php if ($espWoo) : ?>
                <header class="mb-6">
                    <?php
                    $title = get_the_title();
                    if (function_exists('is_account_page') && is_account_page()) {
                        $override = esp_string('pages.account_title');
                        if ($override !== '') {
                            $title = $override;
                        }
                    }
                    echo '<h1 class="text-3xl font-black tracking-tight text-slate-900 lg:text-[2.6rem]">' . esc_html($title) . '</h1>';
                    if (function_exists('is_account_page') && is_account_page()) {
                        $intro = esp_string('pages.account_intro');
                        if ($intro !== '') {
                            echo '<p class="mt-3 text-slate-600">' . esc_html($intro) . '</p>';
                        }
                    }
                    ?>
                </header>
                <div class="esp-woo-page">
                    <?php the_content(); ?>
                </div>
            <?php else : ?>
                <article id="post-<?php the_ID(); ?>" <?php post_class('rounded-[2rem] border border-emerald-100 bg-white p-6 shadow-[0_20px_50px_-24px_rgba(5,150,105,0.16)] sm:p-10'); ?>>
                    <header class="mb-6">
                        <?php
                        $title = get_the_title();
                        $map   = [
                            'contact'             => 'pages.contact_title',
                            'about'               => 'pages.about_title',
                            'about-us'            => 'pages.about_title',
                            'services'            => 'pages.services_title',
                            'faq'                 => 'pages.faq_title',
                            'licenses'            => 'pages.licenses_title',
                            'licenses-and-honors' => 'pages.licenses_title',
                            'recruitment'         => 'pages.recruitment_title',
                            'account'             => 'pages.account_title',
                            'my-account'          => 'pages.account_title',
                            'refund'              => 'pages.refund_title',
                            'refund_returns'      => 'pages.refund_title',
                            'refund-returns'      => 'pages.refund_title',
                        ];
                        foreach ($map as $slug => $key) {
                            if (!is_page($slug)) {
                                continue;
                            }
                            $override = esp_string($key);
                            if ($override !== '') {
                                $title = $override;
                            }
                        }
                        echo '<h1 class="text-3xl font-black tracking-tight text-slate-900 lg:text-[2.6rem]">' . esc_html($title) . '</h1>';
                        $intros = [
                            'about'          => 'pages.about_intro',
                            'about-us'       => 'pages.about_intro',
                            'services'       => 'pages.services_intro',
                            'faq'            => 'pages.faq_intro',
                            'account'        => 'pages.account_intro',
                            'my-account'     => 'pages.account_intro',
                            'refund'         => 'pages.refund_intro',
                            'refund_returns' => 'pages.refund_intro',
                            'refund-returns' => 'pages.refund_intro',
                        ];
                        foreach ($intros as $slug => $key) {
                            if (!is_page($slug)) {
                                continue;
                            }
                            $intro = esp_string($key);
                            if ($intro !== '') {
                                echo '<p class="mt-3 text-slate-600">' . esc_html($intro) . '</p>';
                            }
                        }
                        ?>
                    </header>
                    <div class="esp-entry__content space-y-4 leading-8 text-slate-600">
                        <?php
                        the_content();
                        esp_link_pages();
                        ?>
                    </div>
                </article>
            <?php endif; ?>
        <?php endwhile; ?>
    </div>
</main>
<?php
get_footer();
