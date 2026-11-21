<?php
/**
 * Category Archive Template (category.php).
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

get_header();

$currentCat = get_queried_object();
$categories = get_categories(['hide_empty' => true]);
$blogUrl    = function_exists('es_get_blog_url') ? es_get_blog_url() : home_url('/');
?>

<main id="main-content" class="min-h-screen bg-slate-50/50">

    <!-- Section 1: Hero Banner -->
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
                    <a href="<?php echo esc_url($blogUrl); ?>" class="truncate rounded-lg px-1.5 py-0.5 transition-colors hover:bg-emerald-50 hover:text-emerald-700"><?php esc_html_e('وبلاگ', 'erfansanat'); ?></a>
                </span>
                <span class="flex min-w-0 items-center gap-1.5">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5 shrink-0 text-slate-300" aria-hidden="true"><path d="m15 18-6-6 6-6"></path></svg>
                    <span class="max-w-[16rem] truncate rounded-lg px-2 py-0.5 font-extrabold bg-emerald-50 text-emerald-800"><?php echo esc_html(single_cat_title('', false)); ?></span>
                </span>
            </nav>

            <div class="mt-6">
                <h1 class="text-2xl font-black text-slate-900 sm:text-3xl lg:text-4xl">
                    <?php single_cat_title(); ?>
                </h1>
                <?php $catDesc = category_description(); if (!empty($catDesc)) : ?>
                    <div class="mt-3 max-w-3xl text-sm leading-7 text-slate-600 sm:text-base">
                        <?php echo wp_kses_post($catDesc); ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Section 2: Articles Grid -->
    <section id="articles" class="mx-auto max-w-7xl px-5 py-12 lg:px-8 lg:py-16">
        <h2 class="sr-only"><?php esc_html_e('فهرست مقالات دسته‌بندی', 'erfansanat'); ?></h2>

        <!-- Category Pills -->
        <?php if (!empty($categories) && !is_wp_error($categories)) : ?>
            <div class="mb-10 flex gap-2 overflow-x-auto no-scrollbar pb-2 sm:flex-wrap">
                <a href="<?php echo esc_url($blogUrl); ?>" class="flex shrink-0 items-center gap-2 rounded-2xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-extrabold text-slate-700 hover:border-emerald-300 hover:bg-emerald-50/50 transition-all">
                    <span><?php esc_html_e('همه مقالات', 'erfansanat'); ?></span>
                </a>
                <?php foreach ($categories as $cat) :
                    $isActive = ($currentCat && isset($currentCat->term_id) && (int) $currentCat->term_id === (int) $cat->term_id);
                ?>
                    <a href="<?php echo esc_url(get_category_link($cat)); ?>" class="flex shrink-0 items-center gap-2 rounded-2xl px-4 py-2.5 text-xs font-extrabold transition-all <?php echo $isActive ? 'bg-emerald-700 text-white shadow-sm' : 'border border-slate-200 bg-white text-slate-700 hover:border-emerald-300 hover:bg-emerald-50/50'; ?>">
                        <span><?php echo esc_html($cat->name); ?></span>
                        <span class="rounded-md <?php echo $isActive ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500'; ?> px-1.5 py-0.5 text-[10px] font-bold tabular-nums"><?php echo esc_html(function_exists('es_fa_num') ? es_fa_num($cat->count) : (string) $cat->count); ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- Posts Grid -->
        <?php if (have_posts()) : ?>
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                <?php
                while (have_posts()) :
                    the_post();
                    get_template_part('template-parts/cards/card-post');
                endwhile;
                ?>
            </div>

            <!-- Pagination -->
            <div class="mt-12 flex justify-center">
                <?php
                the_posts_pagination([
                    'mid_size'           => 2,
                    'prev_text'          => '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 inline" aria-hidden="true"><polyline points="9 18 15 12 9 6"></polyline></svg> <span>' . esc_html__('قبلی', 'erfansanat') . '</span>',
                    'next_text'          => '<span>' . esc_html__('بعدی', 'erfansanat') . '</span> <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 inline" aria-hidden="true"><polyline points="15 18 9 12 15 6"></polyline></svg>',
                    'screen_reader_text' => __('صفحه‌بندی مقالات', 'erfansanat'),
                ]);
                ?>
            </div>

        <?php else : ?>
            <div class="rounded-3xl border border-dashed border-slate-300 bg-white p-12 text-center">
                <h2 class="text-base font-extrabold text-slate-800"><?php esc_html_e('هنوز مقاله‌ای در این دسته‌بندی منتشر نشده است', 'erfansanat'); ?></h2>
            </div>
        <?php endif; ?>

    </section>

</main>

<?php
get_footer();
