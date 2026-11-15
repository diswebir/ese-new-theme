<?php
/** Native comments and moderated comment form. @package ErfanSanatPro */
defined('ABSPATH') || exit;
if (post_password_required()) { return; }
?>
<section id="comments" class="es-container max-w-4xl py-8 es-prose">
<?php if (have_comments()) : ?><h2><?php esc_html_e('دیدگاه‌ها', 'erfansanat-pro'); ?></h2><ol class="space-y-6"><?php wp_list_comments(array('style' => 'ol', 'short_ping' => true, 'avatar_size' => 48)); ?></ol><?php the_comments_pagination(); endif; ?>
<?php comment_form(); ?>
</section>
