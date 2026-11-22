<?php
/**
 * Template Name: برگه مجوزها و افتخارات (Licenses & Honors)
 *
 * Modular Licenses & Honors page powered by SectionManager ('licenses').
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

get_header();
?>

<main id="main-content" class="min-h-screen bg-slate-50/50">
    <?php \ErfanSanat\Theme\Admin\SectionManager::renderAllActive('licenses'); ?>
</main>

<?php
get_footer();
