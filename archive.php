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

if (ErfanSanatPro\Core\Ux::useLiveBlog()) {
    ErfanSanatPro\Core\Ux::printBlogArchive();
    get_footer();
    return;
}

if (ErfanSanatPro\Core\Storefront::printCurrent()) {
    get_footer();
    return;
}

if (ErfanSanatPro\Core\Storefront::printMain('blog')) {
    get_footer();
    return;
}

$layout  = esp_string('blog.layout', 'grid');
$sidebar = esp_bool('blog.sidebar', true);
?>
<main id="primary" class="relative bg-[#f6f8f7] pt-28 pb-16 lg:pt-36">
    <header class="esp-archive-head">
        <div class="mx-auto max-w-[1300px] px-5 lg:px-8">
            <h1><?php the_archive_title(); ?></h1>
            <?php the_archive_description('<div class="esp-lede">', '</div>'); ?>
        </div>
    </header>
    <div class="mx-auto max-w-[1300px] px-5 lg:px-8 esp-archive<?php echo $sidebar ? ' esp-archive--split' : ''; ?>">
        <?php
        $cols = max(2, min(4, esp_int('blog.columns', 3)));
        $grid = $layout === 'list' ? 'esp-cards--list' : 'esp-cards--' . $cols;
        ?>
        <div class="esp-cards <?php echo esc_attr($grid); ?>">
            <?php if (have_posts()) : ?>
                <?php
                while (have_posts()) :
                    the_post();
                    get_template_part('template-parts/card', 'post');
                endwhile;
                ?>
            <?php else : ?>
                <?php
                ErfanSanatPro\Core\Ux::emptyCta(
                    esp_string('blog.empty_text', __('محتوایی یافت نشد', 'erfansanat-pro')),
                    home_url('/'),
                    __('بازگشت به خانه', 'erfansanat-pro')
                );
                ?>
            <?php endif; ?>
        </div>
        <?php if ($sidebar) : ?>
            <?php get_sidebar(); ?>
        <?php endif; ?>
    </div>
    <div class="mx-auto max-w-[1300px] px-5 lg:px-8"><?php the_posts_pagination(); ?></div>
</main>
<?php
get_footer();
