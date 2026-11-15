<?php
/** Not found. @package ErfanSanatPro */
defined('ABSPATH') || exit;
get_header(); ?>
<section class="es-container py-24 text-center"><p class="text-6xl text-brass-500 mb-6" aria-hidden="true">۴۰۴</p><h1 class="es-section-title"><?php esc_html_e('این صفحه پیدا نشد', 'erfansanat-pro'); ?></h1><p class="my-6"><?php esc_html_e('از جستجو استفاده کنید یا به صفحهٔ اصلی برگردید.', 'erfansanat-pro'); ?></p><div class="mx-auto max-w-xl"><?php get_search_form(); ?></div><a class="es-btn es-btn-outline mt-8" href="<?php echo esc_url(home_url('/')); ?>"><?php esc_html_e('صفحهٔ اصلی', 'erfansanat-pro'); ?></a></section>
<?php get_footer();
