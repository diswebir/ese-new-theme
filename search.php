<?php
/**
 * Search results — post types from search.in_* options.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

get_header();
?>
<main id="primary" class="relative bg-[#f6f8f7] pt-28 pb-16 lg:pt-36">
    <header class="esp-archive-head">
        <div class="mx-auto max-w-[1300px] px-5 lg:px-8">
            <?php ErfanSanatPro\Core\Front::breadcrumbs(__('جستجو', 'erfansanat-pro')); ?>
            <h1>
                <?php
                printf(
                    /* translators: %s search query */
                    esc_html__('نتایج جستجو برای «%s»', 'erfansanat-pro'),
                    esc_html(get_search_query())
                );
                ?>
            </h1>
            <?php echo ErfanSanatPro\Core\Front::instance()->searchFormHtml('page'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        </div>
    </header>
    <div class="mx-auto max-w-[1300px] px-5 lg:px-8 esp-archive">
        <?php if (have_posts()) : ?>
            <div class="esp-cards esp-cards--3">
                <?php
                while (have_posts()) :
                    the_post();
                    $type = get_post_type();
                    if ($type === 'product') {
                        get_template_part('template-parts/card', 'product');
                    } elseif ($type === 'projects') {
                        get_template_part('template-parts/card', 'project');
                    } else {
                        get_template_part('template-parts/card', 'post');
                    }
                endwhile;
                ?>
            </div>
            <?php the_posts_pagination(); ?>
        <?php else : ?>
            <?php
            ErfanSanatPro\Core\Ux::emptyCta(
                esp_string('search.empty_text', __('نتیجه‌ای پیدا نشد', 'erfansanat-pro')),
                function_exists('wc_get_page_permalink') ? (string) wc_get_page_permalink('shop') : home_url('/'),
                __('مشاهده فروشگاه', 'erfansanat-pro')
            );
            ?>
        <?php endif; ?>
    </div>
</main>
<?php
get_footer();
