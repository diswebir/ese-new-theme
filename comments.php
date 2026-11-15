<?php
/**
 * Comments template.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

if (post_password_required()) {
    return;
}
?>
<section id="comments" class="esp-comments">
    <?php if (have_comments()) : ?>
        <h2 class="esp-comments__title">
            <?php
            $count = (int) get_comments_number();
            printf(
                esc_html(_n('%s دیدگاه', '%s دیدگاه', $count, 'erfansanat-pro')),
                esc_html((string) $count)
            );
            ?>
        </h2>
        <ol class="esp-comments__list">
            <?php
            wp_list_comments([
                'style'      => 'ol',
                'short_ping' => true,
                'avatar_size'=> 48,
            ]);
            ?>
        </ol>
        <?php the_comments_pagination(); ?>
    <?php endif; ?>

    <?php if (!comments_open() && get_comments_number()) : ?>
        <p class="esp-comments__closed"><?php esc_html_e('ارسال دیدگاه بسته است.', 'erfansanat-pro'); ?></p>
    <?php endif; ?>

    <?php
    comment_form([
        'class_form'         => 'esp-comment-form',
        'title_reply'        => __('دیدگاه شما', 'erfansanat-pro'),
        'label_submit'       => __('ارسال دیدگاه', 'erfansanat-pro'),
        'comment_notes_after'=> '',
    ]);
    ?>
</section>
