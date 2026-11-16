<?php
/**
 * The template for displaying all pages.
 *
 * This is the template that displays all pages by default.
 * Please note that this is the WordPress construct of pages
 * and that other 'pages' on your WordPress site may use a
 * different template.
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

get_header();
?>

<main id="primary" class="site-main min-h-screen pt-28 lg:pt-34 pb-16 bg-slate-50/60">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <?php
        while (have_posts()) :
            the_post();

            // Render page content
            the_content();

        endwhile;
        ?>
    </div>
</main>

<?php
get_footer();
