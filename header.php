<?php
/**
 * Classic theme header.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

defined('ABSPATH') || exit;
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php if (is_singular() && pings_open(get_queried_object())) : ?>
        <link rel="pingback" href="<?php echo esc_url(get_bloginfo('pingback_url')); ?>">
    <?php endif; ?>
    <meta name="erfansanat-pro" content="<?php echo esc_attr(ERFAN_SANAT_PRO_VERSION); ?>" />
    <?php wp_head(); ?>
</head>
<body <?php body_class('bg-[#f6f8f7] text-[#1e293b] antialiased'); ?>>
<!-- erfansanat-pro <?php echo esc_html(ERFAN_SANAT_PRO_VERSION); ?> -->
<?php wp_body_open(); ?>
<a class="skip-link screen-reader-text" href="#primary"><?php esc_html_e('پرش به محتوا', 'erfansanat-pro'); ?></a>
<?php ErfanSanatPro\Core\Front::instance()->renderHeader(); ?>
