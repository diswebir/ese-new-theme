<?php
/**
 * Default page (also cart / checkout / account via shortcode).
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

get_header();

$wooScreen = function_exists('is_cart') && (is_cart() || is_checkout() || is_account_page());
?>
<main id="primary" class="esp-main<?php echo $wooScreen ? ' esp-woo-page' : ''; ?>">
    <div class="esp-container">
        <?php while (have_posts()) : the_post(); ?>
            <article id="post-<?php the_ID(); ?>" <?php post_class('esp-entry'); ?>>
                <header class="esp-entry__header">
                    <?php
                    $title = get_the_title();
                    if (is_page('contact')) {
                        $override = esp_string('pages.contact_title');
                        if ($override !== '') {
                            $title = $override;
                        }
                    }
                    echo '<h1 class="esp-entry__title">' . esc_html($title) . '</h1>';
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
