<?php
/**
 * Main Fallback Template File.
 *
 * @package ErfanSanat\Theme
 */

get_header();
?>

<main id="primary" class="site-main min-h-screen py-16">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <?php
        if (have_posts()) :
            while (have_posts()) :
                the_post();
                the_content();
            endwhile;
        else :
            ?>
            <div class="py-12 text-center text-slate-600">
                <p><?php esc_html_e('محتوایی برای نمایش یافت نشد.', 'erfansanat'); ?></p>
            </div>
            <?php
        endif;
        ?>
    </div>
</main>

<?php
get_footer();
