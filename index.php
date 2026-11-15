<?php
/**
 * Fallback template (classic hierarchy).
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
?>
<main id="primary" class="relative bg-[#f6f8f7] pt-28 pb-16 lg:pt-36">
    <?php if (have_posts()) : ?>
        <?php while (have_posts()) : the_post(); ?>
            <article id="post-<?php the_ID(); ?>" <?php post_class('esp-entry'); ?>>
                <header class="esp-entry__header">
                    <?php the_title('<h1 class="esp-entry__title">', '</h1>'); ?>
                </header>
                <div class="esp-entry__content">
                    <?php
                    the_content();
                    esp_link_pages();
                    ?>
                </div>
            </article>
        <?php endwhile; ?>
    <?php else : ?>
        <section class="esp-empty">
            <h1><?php esc_html_e('محتوایی یافت نشد', 'erfansanat-pro'); ?></h1>
        </section>
    <?php endif; ?>
</main>
<?php
get_footer();
