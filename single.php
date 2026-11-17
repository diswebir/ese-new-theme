<?php
/**
 * Single post.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

get_header();

if (ErfanSanatPro\Core\Storefront::printCurrent()) {
    get_footer();
    return;
}

$sidebar = esp_bool('blog.sidebar', true);
?>
<main id="primary" class="relative bg-[#f6f8f7] pt-28 pb-16 lg:pt-36">
    <div class="mx-auto max-w-[1300px] px-5 lg:px-8 esp-article<?php echo $sidebar ? ' esp-archive--split' : ''; ?>">
        <?php while (have_posts()) : the_post(); ?>
            <article id="post-<?php the_ID(); ?>" <?php post_class('esp-entry'); ?>>
                <header class="esp-entry__header">
                    <?php the_title('<h1 class="esp-entry__title">', '</h1>'); ?>
                    <p class="esp-entry__meta">
                        <?php if (esp_bool('blog.show_date', true)) : ?>
                            <time datetime="<?php echo esc_attr(get_the_date('c')); ?>"><?php echo esc_html(get_the_date()); ?></time>
                        <?php endif; ?>
                        <?php if (esp_bool('blog.show_author', false)) : ?>
                            <span><?php echo esc_html(get_the_author()); ?></span>
                        <?php endif; ?>
                        <?php if (esp_bool('blog.show_comments', false)) : ?>
                            <span><?php echo esc_html((string) get_comments_number()); ?></span>
                        <?php endif; ?>
                        <?php if (esp_bool('blog.reading_time', false)) : ?>
                            <?php
                            $words = preg_split('/\s+/u', wp_strip_all_tags((string) get_post_field('post_content', get_the_ID()))) ?: [];
                            $mins  = max(1, (int) ceil(count($words) / 200));
                            echo '<span>' . esc_html(sprintf(
                                /* translators: %d minutes */
                                _n('%d دقیقه مطالعه', '%d دقیقه مطالعه', $mins, 'erfansanat-pro'),
                                $mins
                            )) . '</span>';
                            ?>
                        <?php endif; ?>
                        <?php if (ErfanSanatPro\Core\ViewCounter::showOnFront()) : ?>
                            <span><?php echo esc_html((string) ErfanSanatPro\Core\ViewCounter::total(get_the_ID())); ?> <?php esc_html_e('بازدید', 'erfansanat-pro'); ?></span>
                        <?php endif; ?>
                    </p>
                </header>
                <?php if (has_post_thumbnail()) : ?>
                    <div class="esp-entry__hero"><?php the_post_thumbnail('esp-project-hero'); ?></div>
                <?php endif; ?>
                <div class="esp-entry__content">
                    <?php
                    the_content();
                    esp_link_pages();
                    ?>
                </div>
                <?php if (esp_bool('blog.show_tags', false)) : ?>
                    <p class="esp-entry__tags"><?php the_tags('', '، '); ?></p>
                <?php endif; ?>
                <?php
                if (esp_bool('blog.share', false)) {
                    ErfanSanatPro\Core\Front::share((string) get_permalink(), get_the_title());
                }
                if (comments_open() || get_comments_number()) {
                    comments_template();
                }
                ?>
            </article>
            <?php
            if (esp_bool('blog.related', true)) {
                $cats = wp_get_post_categories(get_the_ID());
                if ($cats !== []) {
                    $related = new WP_Query([
                        'post_type'           => 'post',
                        'posts_per_page'      => max(2, esp_int('blog.related_count', 3)),
                        'post__not_in'        => [get_the_ID()],
                        'category__in'        => $cats,
                        'ignore_sticky_posts' => true,
                        'no_found_rows'       => true,
                    ]);
                    if ($related->have_posts()) {
                        echo '<section class="esp-related"><h2>' . esc_html__('مطالب مرتبط', 'erfansanat-pro') . '</h2><div class="esp-cards esp-cards--3">';
                        while ($related->have_posts()) {
                            $related->the_post();
                            get_template_part('template-parts/card', 'post');
                        }
                        echo '</div></section>';
                        wp_reset_postdata();
                    }
                }
            }
            ?>
        <?php endwhile; ?>
        <?php if ($sidebar) : ?>
            <?php get_sidebar(); ?>
        <?php endif; ?>
    </div>
</main>
<?php
get_footer();
