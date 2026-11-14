<?php
/**
 * Front page — every section is gated by home.* theme options.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

use ErfanSanatPro\Support\Meta;

get_header();
?>
<main id="primary" class="esp-main esp-home">
<?php
if (esp_bool('home.hero_enable', true)) {
    $slides = Meta::normalizeRepeater(esp_option('home.hero', []));
    if ($slides !== []) {
        $auto = esp_bool('home.hero_autoplay', true) ? '1' : '0';
        $loop = esp_bool('home.hero_loop', true) ? '1' : '0';
        $delay = max(2, esp_int('home.hero_delay', 5)) * 1000;
        echo '<section class="esp-hero" data-esp-hero data-autoplay="' . esc_attr($auto) . '" data-loop="' . esc_attr($loop) . '" data-delay="' . esc_attr((string) $delay) . '">';
        echo '<div class="esp-hero__track">';
        $i = 0;
        foreach ($slides as $slide) {
            $imgId = absint($slide['image'] ?? 0);
            $src   = $imgId > 0 ? wp_get_attachment_image_url($imgId, 'esp-project-hero') : '';
            $title = (string) ($slide['title'] ?? '');
            $sub   = (string) ($slide['subtitle'] ?? '');
            $btn   = (string) ($slide['button_text'] ?? '');
            $url   = (string) ($slide['button_url'] ?? '');
            echo '<article class="esp-hero__slide' . ($i === 0 ? ' is-active' : '') . '"' . ($src ? ' style="--esp-hero:url(' . esc_url($src) . ')"' : '') . '>';
            echo '<div class="esp-container esp-hero__copy">';
            if ($title !== '') {
                $tag = $i === 0 ? 'h1' : 'h2';
                echo '<' . $tag . '>' . esc_html($title) . '</' . $tag . '>';
            }
            if ($sub !== '') {
                echo '<p>' . esc_html($sub) . '</p>';
            }
            if ($btn !== '' && $url !== '') {
                echo '<a class="esp-btn esp-btn--gold" href="' . esc_url($url) . '">' . esc_html($btn) . '</a>';
            }
            echo '</div></article>';
            $i++;
        }
        echo '</div>';
        if (count($slides) > 1) {
            echo '<div class="esp-hero__nav"><button type="button" data-esp-hero-prev aria-label="' . esc_attr__('اسلاید قبل', 'erfansanat-pro') . '">‹</button>';
            echo '<button type="button" data-esp-hero-next aria-label="' . esc_attr__('اسلاید بعد', 'erfansanat-pro') . '">›</button></div>';
            echo '<div class="esp-hero__dots" data-esp-hero-dots></div>';
        }
        echo '</section>';
    }
}

if (esp_bool('home.about_enable', true)) {
    $title = esp_string('home.about_title');
    $text  = esp_string('home.about_text');
    $img   = esp_int('home.about_image', 0);
    if ($title !== '' || $text !== '') {
        echo '<section class="esp-section"><div class="esp-container esp-about">';
        echo '<div>';
        if ($title !== '') {
            echo '<h2>' . esc_html($title) . '</h2>';
        }
        if ($text !== '') {
            echo '<p>' . esc_html($text) . '</p>';
        }
        echo '</div>';
        if ($img > 0) {
            echo wp_get_attachment_image($img, 'esp-card', false, ['class' => 'esp-about__img']);
        }
        echo '</div></section>';
    }
}

if (esp_bool('home.products_enable', true) && post_type_exists('product')) {
    $q = new WP_Query([
        'post_type'           => 'product',
        'posts_per_page'      => max(2, esp_int('home.products_count', 8)),
        'post_status'         => 'publish',
        'ignore_sticky_posts' => true,
        'no_found_rows'       => true,
    ]);
    if ($q->have_posts()) {
        echo '<section class="esp-section"><div class="esp-container">';
        echo '<header class="esp-section__head"><h2>' . esc_html(esp_string('home.products_title', __('محصولات منتخب', 'erfansanat-pro'))) . '</h2></header>';
        echo '<div class="esp-cards esp-cards--' . esc_attr((string) max(2, min(5, esp_int('shop.columns', 4)))) . '">';
        while ($q->have_posts()) {
            $q->the_post();
            get_template_part('template-parts/card', 'product');
        }
        echo '</div></div></section>';
        wp_reset_postdata();
    }
}

if (esp_bool('home.projects_enable', true)) {
    $q = new WP_Query([
        'post_type'           => 'projects',
        'posts_per_page'      => max(2, esp_int('home.projects_count', 6)),
        'post_status'         => 'publish',
        'ignore_sticky_posts' => true,
        'no_found_rows'       => true,
    ]);
    if ($q->have_posts()) {
        echo '<section class="esp-section"><div class="esp-container">';
        echo '<header class="esp-section__head"><h2>' . esc_html(esp_string('home.projects_title', __('پروژه‌های اجراشده', 'erfansanat-pro'))) . '</h2></header>';
        echo '<div class="esp-cards esp-cards--' . esc_attr((string) max(2, min(4, esp_int('projects.columns', 3)))) . '">';
        while ($q->have_posts()) {
            $q->the_post();
            get_template_part('template-parts/card', 'project');
        }
        echo '</div></div></section>';
        wp_reset_postdata();
    }
}

if (esp_bool('home.stats_enable', true)) {
    $stats = Meta::normalizeRepeater(esp_option('home.stats', []));
    if ($stats !== []) {
        echo '<section class="esp-section esp-section--ink"><div class="esp-container esp-stats-row">';
        foreach ($stats as $row) {
            echo '<div><strong>' . esc_html((string) ($row['number'] ?? '')) . '</strong><span>' . esc_html((string) ($row['label'] ?? '')) . '</span></div>';
        }
        echo '</div></section>';
    }
}

if (esp_bool('home.video_enable', false)) {
    $url    = esp_string('home.video_url');
    $poster = esp_int('home.video_poster', 0);
    $embed  = '';
    if ($url !== '' && preg_match('#(?:youtu\.be/|youtube\.com/(?:watch\?v=|embed/))([A-Za-z0-9_-]+)#', $url, $m)) {
        $embed = 'https://www.youtube.com/embed/' . rawurlencode($m[1]);
    } elseif ($url !== '' && preg_match('#aparat\.com/v/([A-Za-z0-9_-]+)#', $url, $m)) {
        $embed = 'https://www.aparat.com/video/video/embed/videohash/' . rawurlencode($m[1]) . '/vt/frame';
    }
    if ($embed !== '') {
        echo '<section class="esp-section"><div class="esp-container">';
        echo '<div class="esp-video">';
        if ($poster > 0) {
            echo wp_get_attachment_image($poster, 'esp-project-hero', false, ['class' => 'esp-video__poster']);
        }
        echo '<iframe src="' . esc_url($embed) . '" title="' . esc_attr__('ویدئو معرفی', 'erfansanat-pro') . '" loading="lazy" allowfullscreen></iframe>';
        echo '</div></div></section>';
    }
}

if (esp_bool('home.testimonials_enable', false)) {
    $items = Meta::normalizeRepeater(esp_option('home.testimonials', []));
    if ($items !== []) {
        echo '<section class="esp-section"><div class="esp-container">';
        echo '<header class="esp-section__head"><h2>' . esc_html__('نظرات مشتریان', 'erfansanat-pro') . '</h2></header>';
        echo '<div class="esp-cards esp-cards--3">';
        foreach ($items as $row) {
            echo '<blockquote class="esp-quote">';
            echo '<p>' . esc_html((string) ($row['text'] ?? '')) . '</p>';
            echo '<footer><strong>' . esc_html((string) ($row['name'] ?? '')) . '</strong>';
            $role = (string) ($row['role'] ?? '');
            if ($role !== '') {
                echo '<span>' . esc_html($role) . '</span>';
            }
            echo '</footer></blockquote>';
        }
        echo '</div></div></section>';
    }
}

if (esp_bool('home.certificates_enable', false)) {
    $ids = Meta::toIdArray(esp_option('home.certificates', ''));
    if ($ids !== []) {
        echo '<section class="esp-section"><div class="esp-container">';
        echo '<header class="esp-section__head"><h2>' . esc_html__('گواهی‌ها و استانداردها', 'erfansanat-pro') . '</h2></header>';
        echo '<div class="esp-logos">';
        foreach ($ids as $id) {
            echo wp_get_attachment_image($id, 'medium');
        }
        echo '</div></div></section>';
    }
}

if (esp_bool('home.brands_enable', true)) {
    $ids = Meta::toIdArray(esp_option('home.brands', ''));
    if ($ids !== []) {
        echo '<section class="esp-section"><div class="esp-container">';
        echo '<header class="esp-section__head"><h2>' . esc_html__('مشتریان', 'erfansanat-pro') . '</h2></header>';
        echo '<div class="esp-logos">';
        foreach ($ids as $id) {
            echo wp_get_attachment_image($id, 'medium');
        }
        echo '</div></div></section>';
    }
}

if (esp_bool('home.blog_enable', true)) {
    $q = new WP_Query([
        'post_type'           => 'post',
        'posts_per_page'      => max(1, esp_int('home.blog_count', 3)),
        'post_status'         => 'publish',
        'ignore_sticky_posts' => true,
        'no_found_rows'       => true,
    ]);
    if ($q->have_posts()) {
        echo '<section class="esp-section"><div class="esp-container">';
        echo '<header class="esp-section__head"><h2>' . esc_html(esp_string('home.blog_title', __('آخرین مقالات', 'erfansanat-pro'))) . '</h2></header>';
        echo '<div class="esp-cards esp-cards--3">';
        while ($q->have_posts()) {
            $q->the_post();
            get_template_part('template-parts/card', 'post');
        }
        echo '</div></div></section>';
        wp_reset_postdata();
    }
}

if (esp_bool('home.cta_enable', true)) {
    $title = esp_string('home.cta_title');
    $text  = esp_string('home.cta_text');
    $btn   = esp_string('home.cta_btn', __('تماس با ما', 'erfansanat-pro'));
    $url   = esp_string('home.cta_url');
    if ($title !== '' || $text !== '') {
        echo '<section class="esp-section esp-section--gold"><div class="esp-container esp-cta-banner">';
        if ($title !== '') {
            echo '<h2>' . esc_html($title) . '</h2>';
        }
        if ($text !== '') {
            echo '<p>' . esc_html($text) . '</p>';
        }
        if ($btn !== '') {
            echo '<a class="esp-btn esp-btn--ink" href="' . esc_url($url !== '' ? $url : home_url('/contact')) . '">' . esc_html($btn) . '</a>';
        }
        echo '</div></section>';
    }
}
?>
</main>
<?php
get_footer();
