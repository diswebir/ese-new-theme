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

if (!function_exists('es_elementor_do_location') || !es_elementor_do_location('single')) :
    $esPageId       = function_exists('get_queried_object_id') ? (int) get_queried_object_id() : 0;
    $esIsWcCore     = (function_exists('is_account_page') && is_account_page())
        || (function_exists('is_cart') && is_cart())
        || (function_exists('is_checkout') && is_checkout());
    $esProtectWc    = $esIsWcCore && (!function_exists('es_is_on') || es_is_on('elementor_protect_managed_pages', true));
    $esIsElPage     = !$esProtectWc && function_exists('es_is_built_with_elementor') && es_is_built_with_elementor($esPageId);
    $esTopClearance = ($esIsElPage
        && (!function_exists('is_page_template') || (!is_page_template('elementor_header_footer') && !is_page_template('elementor_canvas')))
        && (!function_exists('es_elementor_has_location') || !es_elementor_has_location('header'))
        && (!function_exists('es_opt') || es_opt('header_sticky_mode', 'fixed') !== 'static'))
        ? ' pt-20 md:pt-28'
        : '';
?>

<main id="main-content" class="min-h-screen <?php echo $esIsElPage ? trim($esTopClearance) : 'bg-slate-50/50'; ?>">
    <?php
    while (have_posts()) :
        the_post();

        if (function_exists('is_account_page') && is_account_page()) :
            if (class_exists(\ErfanSanat\Theme\WooCommerce\TransactionalPageGuard::class)) {
                \ErfanSanat\Theme\WooCommerce\TransactionalPageGuard::renderCurrentAccountContent();
            } else {
                the_content();
            }
        elseif ($esIsElPage && function_exists('es_is_built_with_elementor') && es_is_built_with_elementor((int) get_the_ID())) :
            the_content();
        else :
    ?>
        <!-- Hero Banner & Breadcrumbs -->
        <section class="relative overflow-hidden bg-[#f6f8f7] pt-28 pb-10 lg:pt-36 lg:pb-12">
            <div aria-hidden="true" class="pointer-events-none absolute inset-0">
                <div class="absolute inset-0" style="background-image:radial-gradient(1000px 500px at 78% -6%, rgba(0,177,64,0.1), transparent 60%)"></div>
                <div class="light-dot-grid absolute inset-0 opacity-50"></div>
            </div>

            <div class="relative z-10 mx-auto max-w-5xl px-5 lg:px-8">
                <?php get_template_part('template-parts/common/breadcrumb', null, ['items' => [['label' => get_the_title()]]]); ?>

                <h1 class="entry-title mt-6 text-2xl font-black leading-tight text-slate-900 sm:text-3xl lg:text-4xl">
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
    <?php
        endif;
    endwhile;
    ?>
</main>

<?php
endif;
get_footer();
