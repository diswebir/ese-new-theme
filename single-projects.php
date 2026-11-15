<?php
/** Project detail and legacy relationships. @package ErfanSanatPro */
use ErfanSanat\Theme\Views\Content;
use ErfanSanat\Theme\Meta\Keys;
use ErfanSanat\Theme\Meta\MetaStore;
defined('ABSPATH') || exit;
get_header();
while (have_posts()) : the_post(); if (post_password_required()) { echo '<div class="es-container py-12">' . get_the_password_form() . '</div>'; continue; } ?>
<article <?php post_class('es-container py-12'); ?>>
<header class="max-w-4xl mb-10 space-y-5"><a class="es-badge" href="<?php echo esc_url(get_post_type_archive_link('projects')); ?>"><?php esc_html_e('پروژه‌ها', 'erfansanat-pro'); ?></a><h1 class="es-section-title"><?php the_title(); ?></h1>
<div class="flex flex-wrap gap-4 text-sm"><?php echo wp_kses_post(Content::term_links(get_the_ID(), 'project_type')); ?><?php echo wp_kses_post(Content::term_links(get_the_ID(), 'city')); ?></div>
<?php $finish = MetaStore::get_string(get_the_ID(), Keys::PROJECT_FINISH_TIME); if ('' !== $finish) : ?><p><?php esc_html_e('زمان تکمیل پروژه:', 'erfansanat-pro'); ?> <?php echo esc_html($finish); ?></p><?php endif; ?></header>
<?php $gallery = Content::gallery(get_the_ID()); if ($gallery) : ?>
<div class="swiper mb-10" data-es-slider='{"slidesPerView":1,"spaceBetween":16}'><div class="swiper-wrapper">
<?php foreach ($gallery as $image_id) : ?><a href="<?php echo esc_url(wp_get_attachment_image_url($image_id, 'full')); ?>" class="swiper-slide"><?php echo wp_get_attachment_image($image_id, 'erfansanat-project-cover', false, array('class' => 'w-full h-full object-cover rounded-card')); ?></a><?php endforeach; ?>
</div><button class="swiper-button-prev" type="button" aria-label="<?php esc_attr_e('تصویر قبلی', 'erfansanat-pro'); ?>"></button><button class="swiper-button-next" type="button" aria-label="<?php esc_attr_e('تصویر بعدی', 'erfansanat-pro'); ?>"></button><div class="swiper-pagination"></div></div><?php endif; ?>
<div class="es-prose max-w-4xl"><?php the_content(); ?></div><?php wp_link_pages(); ?>
<?php if (function_exists('wc_get_product')) : $related = Content::related(get_the_ID(), Keys::PROJECT_RELATED_PRODUCTS, 'product'); if ($related->have_posts()) : ?>
<section class="mt-16"><h2 class="es-section-title mb-8"><?php esc_html_e('محصولات این پروژه', 'erfansanat-pro'); ?></h2><div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3"><?php while ($related->have_posts()) : $related->the_post(); get_template_part('template-parts/card'); endwhile; ?></div></section>
<?php endif; wp_reset_postdata(); endif; ?>
</article>
<?php endwhile; get_footer();
