<?php
/**
 * Generic Archive Template (tag, author, date, taxonomy fallback).
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

get_header();

if (!function_exists('es_elementor_do_location') || !es_elementor_do_location('archive')) :

$blogUrl      = function_exists('es_get_blog_url') ? es_get_blog_url() : home_url('/');
$archiveTitle = get_the_archive_title();
$archiveDesc  = get_the_archive_description();
?>

<main id="main-content" class="min-h-screen bg-slate-50/50">

    <!-- Section 1: Hero Banner -->
    <section class="relative overflow-hidden bg-[#f6f8f7] pt-28 pb-12 lg:pt-36 lg:pb-16">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0">
            <div class="absolute inset-0" style="background-image:radial-gradient(1000px 500px at 78% -6%, rgba(0,177,64,0.1), transparent 60%)"></div>
            <div class="light-dot-grid absolute inset-0 opacity-50"></div>
        </div>

        <div class="relative z-10 mx-auto max-w-7xl px-5 lg:px-8">
            <?php
            get_template_part('template-parts/common/breadcrumb', null, [
                'items' => [
                    ['label' => __('وبلاگ', 'erfansanat'), 'url' => $blogUrl],
                    ['label' => wp_strip_all_tags($archiveTitle)],
                ],
            ]);
            ?>

            <div class="mt-6">
                <h1 class="text-2xl font-black text-slate-900 sm:text-3xl lg:text-4xl">
                    <?php the_archive_title(); ?>
                </h1>
                <?php if (!empty($archiveDesc) && !is_paged()) : ?>
                    <div class="mt-3 max-w-3xl text-sm leading-7 text-slate-600 sm:text-base">
                        <?php echo wp_kses_post($archiveDesc); ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Section 2: Archive Grid -->
    <section id="articles" class="mx-auto max-w-7xl px-5 py-12 lg:px-8 lg:py-16">
        <?php if (have_posts()) : ?>
            <h2 class="sr-only"><?php esc_html_e('فهرست مطالب آرشیو', 'erfansanat'); ?></h2>
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                <?php
                $arcProjStyle = function_exists('es_resolve_card_style')
                    ? es_resolve_card_style('archive_search_project_card_style', 'project_card_style', 'card-1')
                    : 'card-1';
                $arcProdStyle = function_exists('es_resolve_card_style')
                    ? es_resolve_card_style('archive_search_product_card_style', 'product_card_style', 'style-1')
                    : 'style-1';
                $arcPostStyle = function_exists('es_resolve_card_style')
                    ? es_resolve_card_style('archive_search_post_card_style', 'post_card_style', 'classic')
                    : 'classic';
                while (have_posts()) :
                    the_post();
                    $postType = get_post_type();
                    if ($postType === 'projects') {
                        get_template_part('template-parts/cards/card-project', null, ['style' => $arcProjStyle]);
                    } elseif ($postType === 'product' && function_exists('es_is_wc_active') && es_is_wc_active()) {
                        get_template_part('template-parts/cards/card-product', null, ['style' => $arcProdStyle]);
                    } else {
                        get_template_part('template-parts/cards/card-post', null, ['style' => $arcPostStyle]);
                    }
                endwhile;
                ?>
            </div>

            <div class="mt-12 flex justify-center">
                <?php
                the_posts_pagination([
                    'mid_size'           => 2,
                    'prev_text'          => '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 inline" aria-hidden="true"><polyline points="9 18 15 12 9 6"></polyline></svg> <span>' . esc_html__('قبلی', 'erfansanat') . '</span>',
                    'next_text'          => '<span>' . esc_html__('بعدی', 'erfansanat') . '</span> <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 inline" aria-hidden="true"><polyline points="15 18 9 12 15 6"></polyline></svg>',
                    'screen_reader_text' => __('صفحه‌بندی آرشیو', 'erfansanat'),
                ]);
                ?>
            </div>
        <?php else : ?>
            <div class="rounded-3xl border border-dashed border-slate-300 bg-white p-12 text-center">
                <h2 class="text-base font-extrabold text-slate-800"><?php esc_html_e('هنوز مطلبی در این آرشیو منتشر نشده است', 'erfansanat'); ?></h2>
                <p class="mt-2 text-xs text-slate-500"><?php esc_html_e('می‌توانید از منوی بالا یا صفحه اصلی به سایر بخش‌ها مراجعه کنید.', 'erfansanat'); ?></p>
            </div>
        <?php endif; ?>
    </section>

</main>

<?php
endif;
get_footer();
