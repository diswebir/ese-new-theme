<?php
/**
 * Generic archive (categories, tags, dates).
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

if (is_post_type_archive('projects') || is_tax(['project_type', 'city'])) {
    require __DIR__ . '/archive-projects.php';
    return;
}

get_header();

$layout  = esp_string('blog.layout', 'grid');
$sidebar = esp_bool('blog.sidebar', true);
?>
<main id="primary" class="esp-main">
    <header class="esp-archive-head">
        <div class="esp-container">
            <h1><?php the_archive_title(); ?></h1>
            <?php the_archive_description('<div class="esp-lede">', '</div>'); ?>
        </div>
    </header>
    <div class="esp-container esp-archive<?php echo $sidebar ? ' esp-archive--split' : ''; ?>">
        <div class="esp-cards <?php echo $layout === 'list' ? 'esp-cards--list' : 'esp-cards--3'; ?>">
            <?php if (have_posts()) : ?>
                <?php
                while (have_posts()) :
                    the_post();
                    get_template_part('template-parts/card', 'post');
                endwhile;
                ?>
            <?php else : ?>
                <section class="esp-empty">
                    <h2><?php esc_html_e('محتوایی یافت نشد', 'erfansanat-pro'); ?></h2>
                </section>
            <?php endif; ?>
        </div>
        <?php if ($sidebar) : ?>
            <?php get_sidebar(); ?>
        <?php endif; ?>
    </div>
    <div class="esp-container"><?php the_posts_pagination(); ?></div>
</main>
<?php
get_footer();
