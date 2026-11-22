<?php
/**
 * Template Name: برگه درباره ما (About Us)
 *
 * Modular About page powered by SectionManager ('about').
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

get_header();
?>

<main id="main-content">
    <?php \ErfanSanat\Theme\Admin\SectionManager::renderAllActive('about'); ?>
</main>

<?php
get_footer();
