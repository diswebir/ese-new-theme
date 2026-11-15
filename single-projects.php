<?php
/**
 * Single project — gallery, finish time, related products from options + native meta.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

use ErfanSanatPro\Core\Front;
use ErfanSanatPro\Core\ViewCounter;
use ErfanSanatPro\Support\Meta;

get_header();

if (ErfanSanatPro\Core\Storefront::printCurrent()) {
    get_footer();
    return;
}
?>
<main id="primary" class="relative bg-[#f6f8f7] pt-28 pb-16 lg:pt-36">
    <?php
    while (have_posts()) :
        the_post();
        $id = get_the_ID();
        ?>
        <article id="post-<?php the_ID(); ?>" <?php post_class('esp-project'); ?>>
            <header class="esp-archive-head">
                <div class="esp-container">
                    <?php the_title('<h1>', '</h1>'); ?>
                    <p class="esp-entry__meta">
                        <?php
                        $types = get_the_term_list($id, 'project_type', '', '، ');
                        $city  = get_the_term_list($id, 'city', '', '، ');
                        if (is_string($types) && $types !== '') {
                            echo '<span>' . wp_kses_post($types) . '</span>';
                        }
                        if (is_string($city) && $city !== '') {
                            echo '<span>' . wp_kses_post($city) . '</span>';
                        }
                        if (esp_bool('projects.show_finish_time', true)) {
                            $finish = (string) Meta::get($id, 'finish-pro-time');
                            if ($finish !== '') {
                                echo '<span>' . esc_html($finish) . '</span>';
                            }
                        }
                        if (ViewCounter::showOnFront()) {
                            echo '<span>' . esc_html((string) ViewCounter::total($id)) . ' ' . esc_html__('بازدید', 'erfansanat-pro') . '</span>';
                        }
                        ?>
                    </p>
                </div>
            </header>
            <div class="esp-container">
                <?php
                if (esp_bool('projects.show_gallery', true)) {
                    $ids = Front::galleryIds($id, ['second-image', 'three-image', 'foure-image', 'five-image', 'six-image']);
                    if ($ids !== []) {
                        echo '<div class="esp-gallery-view">';
                        foreach ($ids as $imgId) {
                            echo '<a href="' . esc_url((string) wp_get_attachment_image_url($imgId, 'full')) . '" data-esp-lightbox>';
                            echo wp_get_attachment_image($imgId, 'esp-card');
                            echo '</a>';
                        }
                        echo '</div>';
                    }
                } elseif (has_post_thumbnail()) {
                    the_post_thumbnail('esp-project-hero');
                }
                ?>
                <div class="esp-entry__content">
                    <?php the_content(); ?>
                </div>
                <?php
                if (esp_bool('projects.show_share', true)) {
                    Front::share((string) get_permalink(), get_the_title());
                }

                if (esp_bool('projects.show_related_products', true)) {
                    $pids = Meta::toIdArray(Meta::get($id, 'mortabet_mahsole_2', 'post', []));
                    if ($pids !== []) {
                        echo '<section class="esp-related">';
                        echo '<h2>' . esc_html(esp_string('projects.related_title', __('محصولات این پروژه', 'erfansanat-pro'))) . '</h2>';
                        echo '<div class="esp-cards esp-cards--4">';
                        $limit = max(1, esp_int('projects.related_count', 4));
                        $shown = 0;
                        foreach ($pids as $pid) {
                            if ($shown >= $limit) {
                                break;
                            }
                            $p = get_post($pid);
                            if (!$p instanceof WP_Post || $p->post_status !== 'publish') {
                                continue;
                            }
                            get_template_part('template-parts/card', 'product', ['id' => $pid]);
                            $shown++;
                        }
                        echo '</div></section>';
                    }
                }
                ?>
            </div>
        </article>
    <?php endwhile; ?>
</main>
<?php
get_footer();
