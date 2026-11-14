<?php
/**
 * 404 template — copy from pages.404_* options.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

get_header();

$title = esp_string('pages.404_title', __('صفحه پیدا نشد', 'erfansanat-pro'));
$text  = esp_string('pages.404_text');
$btn   = esp_string('pages.404_btn', __('بازگشت به خانه', 'erfansanat-pro'));
?>
<main id="primary" class="esp-main">
    <section class="esp-empty esp-empty--404">
        <p class="esp-kicker">404</p>
        <h1><?php echo esc_html($title); ?></h1>
        <?php if ($text !== '') : ?>
            <p><?php echo esc_html($text); ?></p>
        <?php endif; ?>
        <a class="esp-btn esp-btn--gold" href="<?php echo esc_url(home_url('/')); ?>"><?php echo esc_html($btn); ?></a>
    </section>
</main>
<?php
get_footer();
