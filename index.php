<?php
/**
 * Main Fallback Template File.
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

get_header();

$esIndexLocation = is_singular() ? 'single' : 'archive';
if (!function_exists('es_elementor_do_location') || !es_elementor_do_location($esIndexLocation)) :
?>

<main id="main-content" class="min-h-screen bg-slate-50/50 pt-28 lg:pt-36 pb-16">
    <div class="mx-auto max-w-7xl px-5 lg:px-8">
        <?php if (have_posts()) : ?>
            <?php if (is_singular()) : ?>
                <?php
                while (have_posts()) :
                    the_post();
                    $esIsWcCore  = (function_exists('is_account_page') && is_account_page())
                        || (function_exists('is_cart') && is_cart())
                        || (function_exists('is_checkout') && is_checkout());
                    $esProtectWc = $esIsWcCore && (!function_exists('es_is_on') || es_is_on('elementor_protect_managed_pages', true));
                    if (function_exists('is_account_page') && is_account_page()) :
                        if (class_exists(\ErfanSanat\Theme\WooCommerce\TransactionalPageGuard::class)) {
                            \ErfanSanat\Theme\WooCommerce\TransactionalPageGuard::renderCurrentAccountContent();
                        } else {
                            the_content();
                        }
                    elseif (!$esProtectWc && function_exists('es_is_built_with_elementor') && es_is_built_with_elementor((int) get_the_ID())) :
                        the_content();
                    else :
                ?>
                    <article id="post-<?php the_ID(); ?>" <?php post_class('mx-auto max-w-4xl rounded-3xl border border-slate-200/80 bg-white p-6 sm:p-8 lg:p-10 shadow-xs space-y-6'); ?>>
                        <header class="border-b border-slate-100 pb-5">
                            <h1 class="entry-title text-2xl font-black leading-tight text-slate-900 sm:text-3xl">
                                <?php the_title(); ?>
                            </h1>
                        </header>
                        <div class="ese-prose max-w-none">
                            <?php the_content(); ?>
                        </div>
                        <?php
                        wp_link_pages([
                            'before'      => '<nav class="mt-6 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-4 text-xs font-bold text-slate-600" aria-label="' . esc_attr__('صفحه‌بندی نوشته', 'erfansanat') . '"><span class="text-slate-500">' . esc_html__('صفحات:', 'erfansanat') . '</span>',
                            'after'       => '</nav>',
                            'link_before' => '<span class="rounded-lg border border-slate-200 px-3 py-1 hover:border-emerald-400 hover:text-emerald-700">',
                            'link_after'  => '</span>',
                        ]);
                        ?>
                    </article>
                <?php
                    endif;
                endwhile; ?>
            <?php else : ?>
                <header class="mb-8">
                    <h1 class="text-2xl font-black text-slate-900 sm:text-3xl">
                        <?php
                        if (is_home() && !is_front_page()) {
                            echo esc_html(single_post_title('', false));
                        } elseif (is_archive()) {
                            the_archive_title();
                        } else {
                            esc_html_e('نوشته‌ها و مقالات', 'erfansanat');
                        }
                        ?>
                    </h1>
                </header>

                <h2 class="sr-only"><?php esc_html_e('فهرست مطالب', 'erfansanat'); ?></h2>
                <?php
                $indexPostStyle    = function_exists('es_resolve_card_style')
                    ? es_resolve_card_style('blog_archive_card_style', 'post_card_style', 'classic')
                    : 'classic';
                $indexBlogLayout   = function_exists('es_opt') ? (string) es_opt('blog_archive_layout', 'grid') : 'grid';
                $indexBlogCols     = function_exists('es_opt') ? (int) es_opt('blog_archive_columns', 3) : 3;
                $indexLayoutClasses = function_exists('es_blog_layout_classes')
                    ? es_blog_layout_classes($indexBlogLayout, $indexBlogCols, 'archive')
                    : 'ese-blog-layout ese-blog-layout--grid ese-blog-cols-3';
                ?>
                <div class="<?php echo esc_attr($indexLayoutClasses); ?>">
                    <?php
                    $postIdx = 0;
                    while (have_posts()) :
                        the_post();
                        $isFeatured = ($indexBlogLayout === 'magazine' && $postIdx === 0);
                        echo '<div class="ese-blog-item' . ($isFeatured ? ' ese-blog-item--featured' : '') . '">';
                        get_template_part('template-parts/cards/card-post', null, [
                            'style'    => $indexPostStyle,
                            'featured' => $isFeatured,
                        ]);
                        echo '</div>';
                        $postIdx++;
                    endwhile;
                    ?>
                </div>

                <div class="mt-12 flex justify-center">
                    <?php
                    the_posts_pagination([
                        'mid_size'           => 2,
                        'prev_text'          => '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 inline" aria-hidden="true"><polyline points="9 18 15 12 9 6"></polyline></svg> <span>' . esc_html__('قبلی', 'erfansanat') . '</span>',
                        'next_text'          => '<span>' . esc_html__('بعدی', 'erfansanat') . '</span> <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 inline" aria-hidden="true"><polyline points="15 18 9 12 15 6"></polyline></svg>',
                        'screen_reader_text' => __('صفحه‌بندی مطالب', 'erfansanat'),
                    ]);
                    ?>
                </div>
            <?php endif; ?>
        <?php else : ?>
            <div class="rounded-3xl border border-dashed border-slate-300 bg-white p-12 text-center text-slate-600">
                <h1 class="text-lg font-extrabold text-slate-800 mb-2"><?php esc_html_e('محتوایی برای نمایش یافت نشد.', 'erfansanat'); ?></h1>
                <a href="<?php echo esc_url(home_url('/')); ?>" class="mt-4 inline-flex items-center gap-2 rounded-xl bg-emerald-700 px-5 py-2.5 text-xs font-extrabold text-white transition-colors hover:bg-emerald-800">
                    <?php esc_html_e('بازگشت به صفحه اصلی', 'erfansanat'); ?>
                </a>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php
endif;
get_footer();
