<?php
/**
 * The template for displaying all pages.
 *
 * This is the template that displays all pages by default.
 * Please note that this is the WordPress construct of pages
 * and that other 'pages' on your WordPress site may use a
 * different template.
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

get_header();
?>

<main id="main-content" class="min-h-screen bg-slate-50/50">
    <?php
    while (have_posts()) :
        the_post();
    ?>
        <!-- Hero Banner & Breadcrumbs -->
        <section class="relative overflow-hidden bg-[#f6f8f7] pt-28 pb-10 lg:pt-36 lg:pb-12">
            <div aria-hidden="true" class="pointer-events-none absolute inset-0">
                <div class="absolute inset-0" style="background-image:radial-gradient(1000px 500px at 78% -6%, rgba(0,177,64,0.1), transparent 60%)"></div>
                <div class="light-dot-grid absolute inset-0 opacity-50"></div>
            </div>

            <div class="relative z-10 mx-auto max-w-5xl px-5 lg:px-8">
                <nav aria-label="<?php esc_attr_e('مسیر صفحه', 'erfansanat'); ?>" class="inline-flex max-w-full flex-wrap items-center gap-x-1.5 gap-y-1.5 rounded-2xl px-4 py-2.5 text-[12.5px] font-semibold backdrop-blur border border-emerald-100 bg-white text-slate-500 shadow-[0_8px_24px_-16px_rgba(5,150,105,0.35)]">
                    <a href="<?php echo esc_url(home_url('/')); ?>" class="flex shrink-0 items-center gap-1.5 rounded-lg px-1.5 py-0.5 transition-colors hover:bg-emerald-50 hover:text-emerald-700">
                        <span class="grid h-6 w-6 place-items-center rounded-lg bg-emerald-50 text-emerald-700">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5" aria-hidden="true"><path d="M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8"></path><path d="M3 10a2 2 0 0 1 .709-1.528l7-6a2 2 0 0 1 2.582 0l7 6A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path></svg>
                        </span>
                        <?php esc_html_e('صفحه اصلی', 'erfansanat'); ?>
                    </a>
                    <span class="flex min-w-0 items-center gap-1.5">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5 shrink-0 text-slate-300" aria-hidden="true"><path d="m15 18-6-6 6-6"></path></svg>
                        <span class="max-w-[16rem] truncate rounded-lg px-2 py-0.5 font-extrabold bg-emerald-50 text-emerald-800"><?php echo esc_html(get_the_title()); ?></span>
                    </span>
                </nav>

                <h1 class="mt-6 text-2xl font-black leading-tight text-slate-900 sm:text-3xl lg:text-4xl">
                    <?php the_title(); ?>
                </h1>
            </div>
        </section>

        <!-- Page Content -->
        <section class="mx-auto max-w-5xl px-5 py-10 lg:px-8 lg:py-14 space-y-8">
            <div class="rounded-3xl border border-slate-200/80 bg-white p-6 sm:p-8 lg:p-10 shadow-xs">
                <div class="ese-prose max-w-none">
                    <?php the_content(); ?>
                </div>

                <?php
                wp_link_pages([
                    'before'      => '<nav class="mt-8 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-5 text-xs font-bold text-slate-600" aria-label="' . esc_attr__('صفحه‌بندی برگه', 'erfansanat') . '"><span class="text-slate-400">' . esc_html__('صفحات:', 'erfansanat') . '</span>',
                    'after'       => '</nav>',
                    'link_before' => '<span class="rounded-lg border border-slate-200 px-3 py-1 hover:border-emerald-400 hover:text-emerald-700">',
                    'link_after'  => '</span>',
                ]);
                ?>
            </div>

            <?php
            if (comments_open() || get_comments_number()) {
                comments_template();
            }
            ?>
        </section>
    <?php endwhile; ?>
</main>

<?php
get_footer();
