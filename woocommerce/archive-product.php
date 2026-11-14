<?php
/**
 * Shop + product taxonomy archive.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

use ErfanSanatPro\Support\Meta;
use ErfanSanatPro\Support\Options;

get_header();

$sidebar = Options::bool('shop.sidebar', false);
$cols    = max(2, min(5, Options::int('shop.columns', 4)));
$term    = is_tax() ? get_queried_object() : null;
?>
<main id="primary" class="esp-main esp-woo">
    <header class="esp-archive-head">
        <div class="esp-container">
            <?php
            if (function_exists('woocommerce_breadcrumb')) {
                woocommerce_breadcrumb([
                    'wrap_before' => '<nav class="esp-breadcrumb">',
                    'wrap_after'  => '</nav>',
                    'delimiter'   => '<span class="esp-breadcrumb__sep">/</span>',
                ]);
            }
            ?>
            <h1><?php woocommerce_page_title(); ?></h1>
            <?php
            if ($term instanceof WP_Term && $term->taxonomy === 'product_cat') {
                $thumbId = absint(get_term_meta($term->term_id, 'thumbnail', true));
                if ($thumbId > 0) {
                    echo '<div class="esp-cat-hero">';
                    echo wp_get_attachment_image($thumbId, 'esp-project-hero', false, ['class' => 'esp-cat-hero__img']);
                    echo '</div>';
                }
            }
            do_action('woocommerce_archive_description');
            ?>
        </div>
    </header>

    <div class="esp-container<?php echo $sidebar ? ' esp-archive--split' : ''; ?>">
        <div class="esp-woo-loop">
            <?php if (woocommerce_product_loop()) : ?>
                <?php woocommerce_output_all_notices(); ?>
                <div class="esp-woo-toolbar">
                    <?php woocommerce_result_count(); ?>
                    <?php woocommerce_catalog_ordering(); ?>
                </div>
                <?php
                woocommerce_product_loop_start();
                if (wc_get_loop_prop('total')) {
                    while (have_posts()) {
                        the_post();
                        do_action('woocommerce_shop_loop');
                        wc_get_template_part('content', 'product');
                    }
                }
                woocommerce_product_loop_end();
                woocommerce_pagination();
                ?>
            <?php else : ?>
                <?php do_action('woocommerce_no_products_found'); ?>
            <?php endif; ?>

            <?php
            if ($term instanceof WP_Term && $term->taxonomy === 'product_cat' && Options::bool('shop.show_faq', true)) {
                $faq = Meta::getRepeater($term->term_id, 'faq', 'term');
                if ($faq !== []) {
                    echo '<section class="esp-cat-faq"><h2>' . esc_html__('سؤالات متداول این دسته', 'erfansanat-pro') . '</h2>';
                    echo '<div class="esp-faq" data-esp-faq>';
                    foreach ($faq as $row) {
                        $q = (string) ($row['name_question'] ?? '');
                        $a = (string) ($row['answer_question'] ?? '');
                        if ($q === '') {
                            continue;
                        }
                        echo '<details><summary>' . esc_html($q) . '</summary><div>' . wp_kses_post(wpautop($a)) . '</div></details>';
                    }
                    echo '</div></section>';
                }
            }
            ?>
        </div>
        <?php if ($sidebar) : ?>
            <?php get_sidebar(); ?>
        <?php endif; ?>
    </div>
</main>
<?php
unset($cols);
get_footer();
