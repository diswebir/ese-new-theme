<?php
/** Classic article template. @package ErfanSanatPro */
defined('ABSPATH') || exit;
get_header();
while (have_posts()) : the_post(); ?>
<article id="post-<?php the_ID(); ?>" <?php post_class('es-container max-w-4xl py-12'); ?>>
<header class="mb-8 space-y-4"><p class="text-sm text-graphite-500"><time datetime="<?php echo esc_attr(get_the_date(DATE_W3C)); ?>"><?php echo esc_html(get_the_date()); ?></time> · <?php echo esc_html(get_the_author()); ?></p><h1 class="es-section-title"><?php the_title(); ?></h1></header>
<?php if (has_post_thumbnail()) { the_post_thumbnail('erfansanat-project-cover', array('class' => 'w-full rounded-card mb-8')); } ?>
<div class="es-prose"><?php the_content(); ?></div>
<?php wp_link_pages(); the_tags('<div class="my-6">', ' · ', '</div>'); ?>
</article>
<div class="es-container max-w-4xl pb-12"><?php the_post_navigation(array('prev_text' => '%title', 'next_text' => '%title')); if (comments_open() || get_comments_number()) { comments_template(); } ?></div>
<?php endwhile;
get_footer();
