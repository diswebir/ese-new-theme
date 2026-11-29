<?php
/**
 * Template Name: برگه سوالات متداول (FAQ)
 *
 * Modular FAQ page powered by SectionManager ('faq').
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

get_header();
?>

<main id="main-content" class="es-faq-page min-h-screen bg-slate-50/50">
    <?php \ErfanSanat\Theme\Admin\SectionManager::renderAllActive('faq'); ?>
</main>

<?php
get_footer();
