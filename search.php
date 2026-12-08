<?php
/**
 * Search Results Template (search.php).
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

get_header();

if (!function_exists('es_elementor_do_location') || !es_elementor_do_location('archive')) :

$searchQuery  = get_search_query(false);
$totalResults = (int) $GLOBALS['wp_query']->found_posts;
$faTotal      = function_exists('es_fa_num') ? es_fa_num($totalResults) : (string) $totalResults;
?>

<main id="main-content" class="min-h-screen bg-slate-50/50">

    <!-- Search Header Banner -->
    <section class="relative overflow-hidden bg-[#f6f8f7] pt-28 pb-12 lg:pt-36 lg:pb-16">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0">
            <div class="absolute inset-0" style="background-image:radial-gradient(1000px 500px at 78% -6%, rgba(0,177,64,0.1), transparent 60%)"></div>
            <div class="light-dot-grid absolute inset-0 opacity-50"></div>
        </div>

        <div class="relative z-10 mx-auto max-w-7xl px-5 lg:px-8">
            <?php get_template_part('template-parts/common/breadcrumb', null, ['items' => [['label' => __('نتایج جستجو', 'erfansanat')]]]); ?>

            <div class="mt-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-black text-slate-900 sm:text-3xl">
                        <?php if (trim((string) $searchQuery) !== '') : ?>
                            <?php printf(esc_html__('نتایج جستجو برای: %s', 'erfansanat'), '<span class="text-emerald-700">«' . esc_html($searchQuery) . '»</span>'); ?>
                        <?php else : ?>
                            <?php esc_html_e('جستجو در محصولات، پروژه‌ها و مقالات', 'erfansanat'); ?>
                        <?php endif; ?>
                    </h1>
                    <p class="mt-2 text-xs font-bold text-slate-500">
                        <?php printf(esc_html__('تعداد %s مورد یافت شد.', 'erfansanat'), esc_html($faTotal)); ?>
                    </p>
                </div>

                <!-- New Search Input -->
                <form role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>" class="relative w-full max-w-sm">
                    <label for="search-page-input" class="sr-only"><?php esc_html_e('عبارت جستجو', 'erfansanat'); ?></label>
                    <input id="search-page-input" type="text" name="s" value="<?php echo esc_attr($searchQuery); ?>" placeholder="<?php esc_attr_e('جستجوی مجدد...', 'erfansanat'); ?>" class="w-full rounded-2xl border border-slate-200 bg-white py-3 pr-4 pl-11 text-xs font-bold text-slate-800 shadow-2xs focus:border-emerald-500 focus:outline-none" />
                    <button type="submit" aria-label="<?php esc_attr_e('اجرای جستجو', 'erfansanat'); ?>" class="absolute left-2 top-1/2 -translate-y-1/2 grid h-8 w-8 place-items-center rounded-xl text-slate-500 transition-colors hover:bg-emerald-50 hover:text-emerald-700 cursor-pointer">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4" aria-hidden="true"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                    </button>
                </form>
            </div>
        </div>
    </section>

    <!-- Search Results Grid -->
    <section class="mx-auto max-w-7xl px-5 py-12 lg:px-8 lg:py-16">
        <?php if (have_posts()) : ?>
            <h2 class="sr-only"><?php esc_html_e('فهرست نتایج یافت‌شده', 'erfansanat'); ?></h2>
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                <?php
                $searchProdStyle = function_exists('es_resolve_card_style')
                    ? es_resolve_card_style('archive_search_product_card_style', 'product_card_style', 'style-1')
                    : 'style-1';
                $searchProjStyle = function_exists('es_resolve_card_style')
                    ? es_resolve_card_style('archive_search_project_card_style', 'project_card_style', 'card-1')
                    : 'card-1';
                $searchPostStyle = function_exists('es_resolve_card_style')
                    ? es_resolve_card_style('archive_search_post_card_style', 'post_card_style', 'classic')
                    : 'classic';
                while (have_posts()) :
                    the_post();
                    $postType = get_post_type();
                    if ($postType === 'product' && function_exists('es_is_wc_active') && es_is_wc_active()) {
                        get_template_part('template-parts/cards/card-product', null, ['style' => $searchProdStyle]);
                    } elseif ($postType === 'projects') {
                        get_template_part('template-parts/cards/card-project', null, ['style' => $searchProjStyle]);
                    } else {
                        get_template_part('template-parts/cards/card-post', null, ['style' => $searchPostStyle]);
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
                    'screen_reader_text' => __('صفحه‌بندی نتایج جستجو', 'erfansanat'),
                ]);
                ?>
            </div>

        <?php else : ?>
            <div class="py-6 sm:py-10">
                <div class="mx-auto max-w-xl rounded-3xl border border-slate-200/90 bg-white p-8 text-center shadow-xs sm:p-12 relative overflow-hidden">
                    <div class="pointer-events-none absolute -top-20 left-1/2 -translate-x-1/2 h-44 w-44 rounded-full bg-emerald-50/80 blur-2xl"></div>
                    <div class="relative mx-auto mb-5 inline-flex h-16 w-16 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600 ring-8 ring-emerald-50/50 shadow-2xs">
                        <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-7 w-7" aria-hidden="true">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                    </div>
                    <h2 class="relative text-lg font-black text-slate-900 sm:text-xl">
                        <?php esc_html_e('هیچ موردی مطابق با جستجوی شما یافت نشد', 'erfansanat'); ?>
                    </h2>
                    <p class="relative mt-2 text-xs font-semibold leading-relaxed text-slate-500 sm:text-sm">
                        <?php esc_html_e('لطفاً عبارت دیگری را جستجو کنید یا از طریق منوی بالای سایت به دسته‌بندی محصولات و پروژه‌ها مراجعه نمایید.', 'erfansanat'); ?>
                    </p>
                    <div class="relative mt-6 flex flex-wrap items-center justify-center gap-3">
                        <a href="<?php echo esc_url(home_url('/')); ?>" class="inline-flex items-center gap-2 rounded-xl bg-emerald-700 px-5 py-2.5 text-xs font-black text-white shadow-xs transition-all hover:bg-emerald-800 hover:shadow-md">
                            <span><?php esc_html_e('بازگشت به صفحه اصلی', 'erfansanat'); ?></span>
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5 rotate-180" aria-hidden="true">
                                <path d="m9 18 6-6-6-6"></path>
                            </svg>
                        </a>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </section>

</main>

<?php
endif;
get_footer();
