<?php
/**
 * Template Name: لندینگ
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

get_header();
?>
<main id="primary" class="esp-main esp-landing">
    <?php if (has_nav_menu('landing')) : ?>
        <div class="esp-landing__nav">
            <div class="esp-container">
                <?php
                wp_nav_menu([
                    'theme_location' => 'landing',
                    'container'      => 'nav',
                    'container_class'=> 'esp-landing-menu',
                    'menu_class'     => 'esp-landing-menu__list',
                    'depth'          => 1,
                    'fallback_cb'    => '__return_empty_string',
                ]);
                ?>
            </div>
        </div>
    <?php endif; ?>
    <div class="esp-container">
        <?php while (have_posts()) : the_post(); ?>
            <article id="post-<?php the_ID(); ?>" <?php post_class('esp-entry'); ?>>
                <header class="esp-entry__header">
                    <?php
                    $landingTitle = esp_string('pages.landing_title');
                    echo '<h1 class="esp-entry__title">' . esc_html($landingTitle !== '' ? $landingTitle : get_the_title()) . '</h1>';
                    $cta = esp_string('pages.landing_cta');
                    if ($cta !== '') {
                        echo '<p><a class="esp-btn esp-btn--primary" href="' . esc_url(esp_string('header.cta_url', home_url('/contact'))) . '">' . esc_html($cta) . '</a></p>';
                    }
                    ?>
                </header>
                <div class="esp-entry__content">
                    <?php
                    the_content();
                    esp_link_pages();
                    ?>
                </div>
            </article>
        <?php endwhile; ?>
    </div>
</main>
<?php
get_footer();
