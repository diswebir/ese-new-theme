<?php
/**
 * The header template for Erfan Sanat theme.
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <?php
    $hreflangEnabled = function_exists('es_is_on') ? es_is_on('hreflang_enable', true) : true;
    if ($hreflangEnabled && !is_404() && !is_search() && apply_filters('erfansanat_enable_hreflang', true)) {
        $hrefFa = '';
        $hrefEn = '';
        $hrefAr = '';

        if (is_singular()) {
            $postId = get_the_ID();
            $hrefFa = (string) get_post_meta($postId, 'hrefmeta_fa', true);
            $hrefEn = (string) get_post_meta($postId, 'hrefmeta_en', true);
            $hrefAr = (string) get_post_meta($postId, 'hrefmeta_ar', true);
            if (empty($hrefFa)) {
                $hrefFa = get_permalink($postId) ?: '';
            }
        } elseif (is_tax() || is_category() || is_tag()) {
            $termId = get_queried_object_id();
            if ($termId) {
                $hrefFa = (string) get_term_meta($termId, 'hrefmeta_fa', true);
                $hrefEn = (string) get_term_meta($termId, 'hrefmeta_en', true);
                $hrefAr = (string) get_term_meta($termId, 'hrefmeta_ar', true);
                if (empty($hrefFa)) {
                    $termLink = get_term_link($termId);
                    if (!is_wp_error($termLink)) {
                        $hrefFa = $termLink;
                    }
                }
            }
        } elseif (is_front_page()) {
            $hrefFa = home_url('/');
        } elseif (function_exists('is_shop') && is_shop()) {
            $shopId = function_exists('wc_get_page_id') ? wc_get_page_id('shop') : 0;
            $hrefFa = $shopId > 0 ? get_permalink($shopId) : home_url('/shop/');
        } elseif (is_post_type_archive('projects')) {
            $hrefFa = get_post_type_archive_link('projects') ?: home_url('/projects/');
        } elseif (is_home()) {
            $hrefFa = function_exists('es_get_blog_url') ? es_get_blog_url() : home_url('/');
        } else {
            global $wp;
            $req = isset($wp->request) ? trim((string) $wp->request, '/') : '';
            $hrefFa = home_url($req ? '/' . $req . '/' : '/');
        }

        if (!empty($hrefFa)) {
            echo '<link rel="alternate" hreflang="fa" href="' . esc_url($hrefFa) . "\" />\n";
        }
        if (!empty($hrefEn)) {
            echo '<link rel="alternate" hreflang="en" href="' . esc_url($hrefEn) . "\" />\n";
        }
        if (!empty($hrefAr)) {
            echo '<link rel="alternate" hreflang="ar" href="' . esc_url($hrefAr) . "\" />\n";
        }
    }
    ?>
    <?php wp_head(); ?>
</head>
<?php
$esIsCanvas = function_exists('is_page_template') && is_page_template('elementor_canvas');
?>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="es-skip-link screen-reader-text" href="#main-content"><?php esc_html_e('پرش به محتوای اصلی', 'erfansanat'); ?></a>

<div id="root">
    <div id="site-wrapper" class="relative min-h-screen overflow-x-clip selection:bg-emerald-600 selection:text-white">
        <?php if (!$esIsCanvas) : ?>
        <!-- Background light grids & ambient gradient blur blobs -->
        <div class="pointer-events-none fixed inset-0 z-0 overflow-hidden" aria-hidden="true">
            <?php if (!function_exists('es_is_on') || es_is_on('ambient_blobs', true)) : ?>
            <div class="absolute -top-36 right-[5%] h-[36rem] w-[36rem] rounded-full bg-emerald-200/40 blur-[130px]"></div>
            <div class="absolute top-[32%] -left-32 h-[32rem] w-[32rem] rounded-full bg-teal-100/50 blur-[130px]"></div>
            <div class="absolute bottom-[10%] right-[18%] h-[34rem] w-[34rem] rounded-full bg-green-100/60 blur-[140px]"></div>
            <?php endif; ?>
            <?php if (!function_exists('es_is_on') || es_is_on('grid_overlay', true)) : ?>
            <div class="light-dot-grid absolute inset-0 opacity-60"></div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <div class="relative z-10">
            <?php
            if (!$esIsCanvas && (!function_exists('es_elementor_do_location') || !es_elementor_do_location('header'))) {
                get_template_part('template-parts/header/site-header');
            }
            ?>
