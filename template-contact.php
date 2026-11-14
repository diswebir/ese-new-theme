<?php
/**
 * Template Name: تماس با ما
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

get_header();

$title = esp_string('pages.contact_title');
if ($title === '') {
    $title = get_the_title();
}
?>
<main id="primary" class="esp-main">
    <div class="esp-container esp-contact">
        <header class="esp-entry__header">
            <h1 class="esp-entry__title"><?php echo esc_html($title); ?></h1>
        </header>
        <div class="esp-contact__grid">
            <div class="esp-contact__info">
                <?php
                $rows = [
                    'phone'      => __('تلفن', 'erfansanat-pro'),
                    'mobile'     => __('موبایل', 'erfansanat-pro'),
                    'fax'        => __('فکس', 'erfansanat-pro'),
                    'email'      => __('ایمیل', 'erfansanat-pro'),
                    'sales_email'=> __('ایمیل فروش', 'erfansanat-pro'),
                    'work_hours' => __('ساعات کاری', 'erfansanat-pro'),
                    'address'    => __('آدرس', 'erfansanat-pro'),
                ];
                echo '<ul class="esp-contact__list">';
                foreach ($rows as $key => $label) {
                    $val = esp_string('contact.' . $key);
                    if ($val === '') {
                        continue;
                    }
                    echo '<li><span>' . esc_html($label) . '</span><strong>' . esc_html($val) . '</strong></li>';
                }
                echo '</ul>';
                ?>
            </div>
            <div class="esp-contact__map">
                <?php
                $map = esp_string('contact.map_embed');
                if ($map !== '') {
                    echo wp_kses($map, [
                        'iframe' => [
                            'src'             => true,
                            'width'           => true,
                            'height'          => true,
                            'style'           => true,
                            'loading'         => true,
                            'referrerpolicy'  => true,
                            'allowfullscreen' => true,
                            'frameborder'     => true,
                            'allow'           => true,
                            'title'           => true,
                            'class'           => true,
                        ],
                    ]);
                }
                ?>
            </div>
        </div>
        <div class="esp-entry__content">
            <?php
            while (have_posts()) {
                the_post();
                the_content();
                esp_link_pages();
            }
            ?>
        </div>
    </div>
</main>
<?php
get_footer();
