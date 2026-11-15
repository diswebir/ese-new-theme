<?php
/**
 * Post card.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

$id = isset($args['id']) ? absint($args['id']) : (int) get_the_ID();
if ($id <= 0) {
    return;
}

$permalink = get_permalink($id);
$title     = get_the_title($id);
$thumb     = get_the_post_thumbnail($id, 'esp-card');
?>
<article class="esp-card-item">
    <a class="esp-card-item__media" href="<?php echo esc_url((string) $permalink); ?>">
        <?php echo $thumb !== '' ? $thumb : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
    </a>
    <div class="esp-card-item__body">
        <h3><a href="<?php echo esc_url((string) $permalink); ?>"><?php echo esc_html($title); ?></a></h3>
        <p class="esp-card-item__meta">
            <?php if (esp_bool('blog.show_date', true)) : ?>
                <time datetime="<?php echo esc_attr(get_the_date('c', $id)); ?>"><?php echo esc_html(get_the_date('', $id)); ?></time>
            <?php endif; ?>
            <?php if (esp_bool('blog.show_author', false)) : ?>
                <span><?php echo esc_html(get_the_author_meta('display_name', (int) get_post_field('post_author', $id))); ?></span>
            <?php endif; ?>
        </p>
        <p><?php echo esc_html(wp_trim_words(wp_strip_all_tags(get_post_field('post_excerpt', $id) ?: get_post_field('post_content', $id)), 22)); ?></p>
    </div>
</article>
