<?php
/**
 * The header template for Erfan Sanat theme.
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;
?><!doctype html>
<html <?php language_attributes(); ?> dir="rtl">
<head>
    <meta charset="<?php bloginfo('charset'); ?>" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <?php
    $postId = is_singular() ? get_the_ID() : 0;
    $hrefFa = $postId ? get_post_meta($postId, 'hrefmeta_fa', true) : '';
    $hrefEn = $postId ? get_post_meta($postId, 'hrefmeta_en', true) : '';
    $hrefAr = $postId ? get_post_meta($postId, 'hrefmeta_ar', true) : '';

    if (empty($hrefFa)) {
        $hrefFa = is_singular() ? get_permalink($postId) : home_url('/');
    }
    if (empty($hrefEn)) {
        $hrefEn = home_url('/en/');
    }
    if (empty($hrefAr)) {
        $hrefAr = home_url('/ar/');
    }
    ?>
    <link rel="alternate" hreflang="fa" href="<?php echo esc_url($hrefFa); ?>" />
    <link rel="alternate" hreflang="en" href="<?php echo esc_url($hrefEn); ?>" />
    <link rel="alternate" hreflang="ar" href="<?php echo esc_url($hrefAr); ?>" />
    <meta name="hreflang:fa" content="<?php echo esc_url($hrefFa); ?>" />
    <meta name="hreflang:en" content="<?php echo esc_url($hrefEn); ?>" />
    <meta name="hreflang:ar" content="<?php echo esc_url($hrefAr); ?>" />
    <?php wp_head(); ?>
</head>
<body <?php body_class('bg-[#f6f8f7] text-[#1e293b] antialiased'); ?>>
<?php wp_body_open(); ?>

<div id="root">
    <div id="site-wrapper" class="relative min-h-screen overflow-x-clip selection:bg-emerald-600 selection:text-white">
        <!-- Background light grids & ambient gradient blur blobs -->
        <div class="pointer-events-none fixed inset-0 z-0 overflow-hidden" aria-hidden="true">
            <div class="absolute -top-36 right-[5%] h-[36rem] w-[36rem] rounded-full bg-emerald-200/40 blur-[130px]"></div>
            <div class="absolute top-[32%] -left-32 h-[32rem] w-[32rem] rounded-full bg-teal-100/50 blur-[130px]"></div>
            <div class="absolute bottom-[10%] right-[18%] h-[34rem] w-[34rem] rounded-full bg-green-100/60 blur-[140px]"></div>
            <div class="light-dot-grid absolute inset-0 opacity-60"></div>
        </div>

        <div class="relative z-10">
            <?php get_template_part('template-parts/header/site-header'); ?>
