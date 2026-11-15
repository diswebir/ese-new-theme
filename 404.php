<?php
/**
 * 404 template.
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
<main id="primary" class="relative bg-[#f6f8f7] pt-32 pb-24 lg:pt-40">
    <section class="relative z-10 mx-auto max-w-3xl px-5 text-center">
        <p class="text-sm font-black tracking-[0.28em] text-emerald-700">404</p>
        <h1 class="mt-4 text-4xl font-black tracking-tight text-slate-900"><?php echo esc_html($title); ?></h1>
        <?php if ($text !== '') : ?>
            <p class="mt-4 text-slate-600"><?php echo esc_html($text); ?></p>
        <?php endif; ?>
        <a class="mt-8 inline-flex rounded-2xl bg-emerald-700 px-6 py-3 text-sm font-extrabold text-white shadow-[0_12px_28px_-10px_rgba(0,125,45,0.45)] hover:bg-emerald-800" href="<?php echo esc_url(home_url('/')); ?>">
            <?php echo esc_html($btn); ?>
        </a>
    </section>
</main>
<?php
get_footer();
