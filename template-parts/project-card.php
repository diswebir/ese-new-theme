<?php
/** Image-overlay project card matching the reference archive. @package ErfanSanatPro */
use ErfanSanat\Theme\Views\Content;
defined('ABSPATH') || exit;
?>
<article <?php post_class('es-project-card group'); ?>>
<a href="<?php the_permalink(); ?>" class="relative flex min-h-80 h-full flex-col justify-end overflow-hidden rounded-2xl bg-slate-900 p-6">
<?php if (has_post_thumbnail()) { the_post_thumbnail('erfansanat-project-card', array('class' => 'absolute inset-0 h-full w-full object-cover transition-transform duration-700 group-hover:scale-105')); } ?>
<div class="absolute inset-0 bg-gradient-to-t from-slate-950 via-slate-950/25 to-transparent" aria-hidden="true"></div>
<div class="relative z-10"><p class="mb-3 text-xs font-bold text-emerald-200"><?php echo esc_html(wp_strip_all_tags(Content::term_links(get_the_ID(), 'city'))); ?></p><h2 class="text-lg font-extrabold leading-7 text-white"><?php the_title(); ?></h2><span class="mt-4 inline-flex items-center gap-3 text-xs font-bold text-white"><?php esc_html_e('مشاهده جزئیات پروژه', 'erfansanat-pro'); ?> ←</span></div>
</a>
</article>
