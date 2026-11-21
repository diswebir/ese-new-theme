<?php
/**
 * Search Results Template (search.php).
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

get_header();

$searchQuery  = get_search_query();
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
            <nav aria-label="<?php esc_attr_e('مسیر صفحه', 'erfansanat'); ?>" class="inline-flex max-w-full flex-wrap items-center gap-x-1.5 gap-y-1.5 rounded-2xl px-4 py-2.5 text-[12.5px] font-semibold backdrop-blur border border-emerald-100 bg-white text-slate-500 shadow-[0_8px_24px_-16px_rgba(5,150,105,0.35)]">
                <a href="<?php echo esc_url(home_url('/')); ?>" class="flex shrink-0 items-center gap-1.5 rounded-lg px-1.5 py-0.5 transition-colors hover:bg-emerald-50 hover:text-emerald-700">
                    <span class="grid h-6 w-6 place-items-center rounded-lg bg-emerald-50 text-emerald-700">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5" aria-hidden="true"><path d="M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8"></path><path d="M3 10a2 2 0 0 1 .709-1.528l7-6a2 2 0 0 1 2.582 0l7 6A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path></svg>
                    </span>
                    <?php esc_html_e('صفحه اصلی', 'erfansanat'); ?>
                </a>
                <span class="flex min-w-0 items-center gap-1.5">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5 shrink-0 text-slate-300" aria-hidden="true"><path d="m15 18-6-6 6-6"></path></svg>
                    <span class="max-w-[16rem] truncate rounded-lg px-2 py-0.5 font-extrabold bg-emerald-50 text-emerald-800"><?php esc_html_e('نتایج جستجو', 'erfansanat'); ?></span>
                </span>
            </nav>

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
                while (have_posts()) :
                    the_post();
                    $postType = get_post_type();
                    if ($postType === 'product' && function_exists('es_is_wc_active') && es_is_wc_active()) {
                        get_template_part('template-parts/cards/card-product');
                    } elseif ($postType === 'projects') {
                        get_template_part('template-parts/cards/card-project');
                    } else {
                        get_template_part('template-parts/cards/card-post');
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
            <div class="rounded-3xl border border-dashed border-slate-300 bg-white p-12 text-center max-w-2xl mx-auto space-y-4">
                <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" class="mx-auto h-12 w-12 text-slate-300" aria-hidden="true"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                <h2 class="text-base font-extrabold text-slate-800"><?php esc_html_e('هیچ موردی مطابق با جستجوی شما یافت نشد', 'erfansanat'); ?></h2>
                <p class="text-xs text-slate-500 leading-6"><?php esc_html_e('لطفاً عبارت دیگری را جستجو کنید یا از طریق منوی بالای سایت به دسته‌بندی محصولات و پروژه‌ها مراجعه نمایید.', 'erfansanat'); ?></p>
                <a href="<?php echo esc_url(home_url('/')); ?>" class="inline-flex items-center gap-2 rounded-xl bg-emerald-700 px-5 py-2.5 text-xs font-extrabold text-white transition-colors hover:bg-emerald-800">
                    <?php esc_html_e('بازگشت به صفحه اصلی', 'erfansanat'); ?>
                </a>
            </div>
        <?php endif; ?>
    </section>

</main>

<?php
get_footer();
