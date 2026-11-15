<?php
/** Reference-led project detail using the frozen legacy data contract. @package ErfanSanatPro */
use ErfanSanat\Theme\Views\Content;
use ErfanSanat\Theme\Meta\Keys;
use ErfanSanat\Theme\Meta\MetaStore;
defined('ABSPATH') || exit;
get_header();
while (have_posts()) : the_post();
if (post_password_required()) { echo '<div class="es-container py-12">' . get_the_password_form() . '</div>'; continue; }
?>
<article <?php post_class('es-container py-8'); ?>>
<header class="es-archive-hero"><nav class="mb-5 text-xs text-slate-500" aria-label="<?php esc_attr_e('مسیر صفحه', 'erfansanat-pro'); ?>"><a href="<?php echo esc_url(home_url('/')); ?>"><?php esc_html_e('صفحه اصلی', 'erfansanat-pro'); ?></a> / <a href="<?php echo esc_url(get_post_type_archive_link('projects')); ?>"><?php esc_html_e('پروژه‌ها', 'erfansanat-pro'); ?></a></nav><p class="es-eyebrow"><?php echo esc_html(wp_strip_all_tags(Content::term_links(get_the_ID(), 'project_type'))); ?></p><h1 class="es-archive-title"><?php the_title(); ?></h1></header>
<div class="grid items-start gap-8 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
<?php get_template_part('template-parts/gallery', null, array('images' => Content::gallery(get_the_ID()))); ?>
<aside class="es-card p-6 space-y-6"><h2 class="text-xl font-black"><?php esc_html_e('شناسنامه پروژه', 'erfansanat-pro'); ?></h2><dl class="space-y-5">
<?php foreach (array('project_type' => __('نوع پروژه', 'erfansanat-pro'), 'city' => __('موقعیت اجرا', 'erfansanat-pro')) as $taxonomy => $label) : $links = Content::term_links(get_the_ID(), $taxonomy); if (!$links) { continue; } ?><div><dt class="mb-2 text-xs text-slate-500"><?php echo esc_html($label); ?></dt><dd class="text-sm font-bold text-emerald-800"><?php echo wp_kses_post($links); ?></dd></div><?php endforeach; ?>
<?php $finish = MetaStore::get_string(get_the_ID(), Keys::PROJECT_FINISH_TIME); if ('' !== $finish) : ?><div><dt class="mb-2 text-xs text-slate-500"><?php esc_html_e('زمان تکمیل پروژه', 'erfansanat-pro'); ?></dt><dd class="text-sm font-bold"><?php echo esc_html($finish); ?></dd></div><?php endif; ?></dl><a class="es-btn es-btn-primary w-full" href="<?php echo esc_url(\ErfanSanat\Theme\Views\Reference::url('contact')); ?>"><?php esc_html_e('مشاوره برای پروژه مشابه', 'erfansanat-pro'); ?></a></aside>
</div>
<section class="es-card my-10 p-6 sm:p-8"><h2 class="mb-6 text-2xl font-black"><?php esc_html_e('شرح و جزئیات اجرای پروژه', 'erfansanat-pro'); ?></h2><div class="es-prose"><?php the_content(); ?></div><?php wp_link_pages(); ?></section>
<?php if (function_exists('wc_get_product')) : $related = Content::related(get_the_ID(), Keys::PROJECT_RELATED_PRODUCTS, 'product'); if ($related->have_posts()) : ?>
<section class="my-12"><h2 class="es-section-title mb-8"><?php esc_html_e('محصولات استفاده‌شده در این پروژه', 'erfansanat-pro'); ?></h2><div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3"><?php while ($related->have_posts()) : $related->the_post(); get_template_part('template-parts/card'); endwhile; ?></div></section>
<?php endif; wp_reset_postdata(); endif; ?>
</article>
<?php endwhile; get_footer();
