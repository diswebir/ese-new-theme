<?php
/** Classic page. @package ErfanSanatPro */
defined('ABSPATH') || exit;
get_header();
while (have_posts()) : the_post(); ?>
<article id="post-<?php the_ID(); ?>" <?php post_class('es-container py-12'); ?>>
<header class="mb-10"><h1 class="es-section-title"><?php the_title(); ?></h1></header>
<div class="es-prose"><?php the_content(); ?></div>
<?php wp_link_pages(array('before' => '<nav class="es-pagination">', 'after' => '</nav>')); ?>
</article>
<?php if (comments_open() || get_comments_number()) { comments_template(); } ?>
<?php endwhile;
get_footer();
