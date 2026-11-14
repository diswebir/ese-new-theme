<?php
/**
 * Projects archive — filters from projects.* options.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

get_header();

$layout = esp_string('projects.archive_layout', 'grid');
$cols   = max(2, min(4, esp_int('projects.columns', 3)));
?>
<main id="primary" class="esp-main">
    <header class="esp-archive-head">
        <div class="esp-container">
            <h1><?php the_archive_title(); ?></h1>
            <?php if (esp_bool('projects.show_filters', true)) : ?>
                <form class="esp-filters" method="get">
                    <?php
                    if (esp_bool('projects.filter_type', true)) {
                        wp_dropdown_categories([
                            'taxonomy'        => 'project_type',
                            'name'            => 'project_type',
                            'orderby'         => 'name',
                            'hierarchical'    => true,
                            'hide_empty'      => true,
                            'value_field'     => 'slug',
                            'selected'        => isset($_GET['project_type']) ? sanitize_title((string) wp_unslash($_GET['project_type'])) : '',
                            'show_option_all' => __('همه انواع پروژه', 'erfansanat-pro'),
                            'class'           => 'esp-select',
                        ]);
                    }
                    if (esp_bool('projects.filter_city', true)) {
                        wp_dropdown_categories([
                            'taxonomy'        => 'city',
                            'name'            => 'city',
                            'orderby'         => 'name',
                            'hierarchical'    => true,
                            'hide_empty'      => true,
                            'value_field'     => 'slug',
                            'selected'        => isset($_GET['city']) ? sanitize_title((string) wp_unslash($_GET['city'])) : '',
                            'show_option_all' => __('همه شهرها', 'erfansanat-pro'),
                            'class'           => 'esp-select',
                        ]);
                    }
                    ?>
                    <button type="submit" class="esp-btn esp-btn--gold"><?php esc_html_e('اعمال فیلتر', 'erfansanat-pro'); ?></button>
                </form>
            <?php endif; ?>
        </div>
    </header>
    <div class="esp-container esp-archive">
        <?php if (have_posts()) : ?>
            <div class="esp-cards <?php echo $layout === 'list' ? 'esp-cards--list' : 'esp-cards--' . esc_attr((string) $cols); ?>">
                <?php
                while (have_posts()) :
                    the_post();
                    get_template_part('template-parts/card', 'project');
                endwhile;
                ?>
            </div>
            <?php the_posts_pagination(); ?>
        <?php else : ?>
            <section class="esp-empty">
                <h2><?php esc_html_e('پروژه‌ای یافت نشد', 'erfansanat-pro'); ?></h2>
            </section>
        <?php endif; ?>
    </div>
</main>
<?php
get_footer();
