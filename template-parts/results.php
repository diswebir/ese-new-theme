<?php
/** Paginated card listing used by initial render and AJAX. @package ErfanSanatPro */
defined('ABSPATH') || exit;
if (have_posts()) : ?>
<div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
<?php while (have_posts()) : the_post(); get_template_part('template-parts/card'); endwhile; ?>
</div>
<div class="es-pagination mt-10"><?php the_posts_pagination(array('prev_text' => __('قبلی', 'erfansanat-pro'), 'next_text' => __('بعدی', 'erfansanat-pro'))); ?></div>
<?php else : ?><p class="es-card p-8"><?php esc_html_e('موردی یافت نشد.', 'erfansanat-pro'); ?></p><?php endif;
