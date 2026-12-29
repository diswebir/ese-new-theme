<?php
/**
 * Home Section: section-blog-preview
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

$blogCount = function_exists('es_opt') ? max(1, min(12, (int) es_opt('blog_count', 4))) : 4;
$blogLayout = function_exists('es_opt') ? (string) es_opt('home_blog_layout', 'grid') : 'grid';
if (!in_array($blogLayout, ['grid', 'carousel', 'masonry', 'magazine'], true)) {
    $blogLayout = 'grid';
}
$blogCols = function_exists('es_opt') ? (int) es_opt('home_blog_columns', 4) : 4;
if (!in_array($blogCols, [2, 3, 4], true)) {
    $blogCols = 4;
}
$homeBlogCardStyle = function_exists('es_resolve_card_style')
    ? es_resolve_card_style('home_blog_card_style', 'post_card_style', 'classic')
    : 'classic';

$blogOrderby = function_exists('es_opt') ? (string) es_opt('home_blog_orderby', 'date') : 'date';
if (!in_array($blogOrderby, ['date', 'modified', 'comment_count', 'rand'], true)) {
    $blogOrderby = 'date';
}
$blogCategory     = function_exists('es_opt') ? absint(es_opt('home_blog_category', 0)) : 0;
$carouselAutoplay = function_exists('es_is_on') && es_is_on('home_blog_carousel_autoplay', false);

$btnEnabled = !function_exists('es_is_on') || es_is_on('blog_btn_enabled', true);
$btnText    = function_exists('es_opt') ? (string) es_opt('blog_btn_text', __('مشاهده آرشیو مقالات', 'erfansanat')) : __('مشاهده آرشیو مقالات', 'erfansanat');
if ($btnText === '') {
    $btnText = __('مشاهده آرشیو مقالات', 'erfansanat');
}
$btnUrlRaw = function_exists('es_opt') ? trim((string) es_opt('blog_btn_url', '')) : '';
$defaultBlogUrl = function_exists('es_get_page_url') ? es_get_page_url('blog') : home_url('/blog/');
$btnUrl = $btnUrlRaw !== ''
    ? (function_exists('es_resolve_url') ? es_resolve_url($btnUrlRaw, $defaultBlogUrl) : $btnUrlRaw)
    : $defaultBlogUrl;

$queryArgs = [
    'post_type'           => 'post',
    'posts_per_page'      => $blogCount,
    'post_status'         => 'publish',
    'orderby'             => $blogOrderby,
    'order'               => 'DESC',
    'ignore_sticky_posts' => true,
    'no_found_rows'       => true,
];
if ($blogCategory > 0) {
    $queryArgs['cat'] = $blogCategory;
}
$blogQuery = new \WP_Query($queryArgs);

$layoutClasses = function_exists('es_blog_layout_classes')
    ? es_blog_layout_classes($blogLayout, $blogCols, 'home')
    : 'ese-blog-layout ese-blog-layout--grid ese-blog-cols-4';
?>
<section id="blog-preview"
         aria-label="<?php esc_attr_e('ویترین مقالات کاربردی عرفان صنعت', 'erfansanat'); ?>"
         class="mx-auto max-w-[1300px] px-4 py-12 sm:px-6 sm:py-16 lg:px-8"
         <?php if ($blogLayout === 'carousel') : ?>
             data-blog-carousel="true"
             data-autoplay="<?php echo $carouselAutoplay ? 'true' : 'false'; ?>"
         <?php endif; ?>>
    <div class="flex flex-col justify-between gap-6 lg:flex-row lg:items-end">
        <div class="flex max-w-2xl flex-col gap-3 items-start text-right">
            <div data-custom="0">
                <div class="inline-flex items-center gap-2 text-xs font-extrabold tracking-wide text-emerald-700 sm:text-[13px]">
                    <span aria-hidden="true" class="h-3.5 w-1 rounded-full bg-emerald-600"></span>
                    <span><?php echo esc_html(function_exists('es_opt') ? es_opt('blog_kicker') : __('دانش مهندسی روشنایی', 'erfansanat')); ?></span>
                </div>
            </div>
            <div data-custom="0.06">
                <h2 class="text-2xl font-black leading-[1.32] tracking-tight text-slate-900 [text-wrap:balance] sm:text-3xl lg:text-[2.25rem]">
                    <?php echo wp_kses_post(function_exists('es_opt') ? es_opt('blog_title') : __('جدیدترین مقالات و راهنماهای نورپردازی شهری', 'erfansanat')); ?>
                </h2>
            </div>
            <div data-custom="0.12">
                <p class="text-sm leading-7 font-medium text-slate-600 sm:text-[15px] sm:leading-8">
                    <?php echo esc_html(function_exists('es_opt') ? es_opt('blog_desc') : __('اصول طراحی نورپردازی، استانداردهای لوکس و بررسی تازه‌ترین فناوری‌های LED در جهان.', 'erfansanat')); ?>
                </p>
            </div>
        </div>

        <?php if ($btnEnabled || $blogLayout === 'carousel') : ?>
            <div class="flex flex-wrap items-center gap-3">
                <?php if ($blogLayout === 'carousel') : ?>
                    <div class="inline-flex items-center gap-1.5" role="group" aria-label="<?php esc_attr_e('کنترل اسلایدر مقالات', 'erfansanat'); ?>">
                        <button type="button" data-blog-carousel-prev="true" aria-label="<?php esc_attr_e('مقاله قبلی', 'erfansanat'); ?>" class="ese-blog-carousel-nav">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-right h-4 w-4" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg>
                        </button>
                        <button type="button" data-blog-carousel-next="true" aria-label="<?php esc_attr_e('مقاله بعدی', 'erfansanat'); ?>" class="ese-blog-carousel-nav">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-left h-4 w-4" aria-hidden="true"><path d="m15 18-6-6 6-6"></path></svg>
                        </button>
                    </div>
                <?php endif; ?>

                <?php if ($btnEnabled) : ?>
                    <a href="<?php echo esc_url($btnUrl); ?>" class="group inline-flex w-fit items-center gap-2 rounded-xl border border-slate-200/90 bg-white px-5 py-2.5 text-xs font-extrabold text-slate-800 transition-colors hover:border-emerald-400 hover:text-emerald-800 sm:text-sm">
                        <span><?php echo esc_html($btnText); ?></span>
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-4 w-4 text-emerald-700 transition-transform group-hover:-translate-x-0.5" aria-hidden="true"><path d="m12 19-7-7 7-7"></path><path d="M19 12H5"></path></svg>
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="mt-8 sm:mt-10 <?php echo esc_attr($layoutClasses); ?>"<?php echo $blogLayout === 'carousel' ? ' data-blog-carousel-track="true"' : ''; ?>>
        <?php
        if ($blogQuery->have_posts()) :
            $idx = 0;
            while ($blogQuery->have_posts()) :
                $blogQuery->the_post();
                $isFeatured = ($blogLayout === 'magazine' && $idx === 0);
                echo '<div class="ese-blog-item' . ($isFeatured ? ' ese-blog-item--featured' : '') . '">';
                get_template_part('template-parts/cards/card-post', null, [
                    'id'       => get_the_ID(),
                    'style'    => $homeBlogCardStyle,
                    'featured' => $isFeatured,
                ]);
                echo '</div>';
                $idx++;
            endwhile;
            wp_reset_postdata();
        else :
            $fallbacks = [
                [
                    'id'        => 0,
                    'title'     => __('آشنایی جامع با انواع تونل نوری و راهنمای انتخاب بهترین تونل نوری شهری', 'erfansanat'),
                    'excerpt'   => __('تونل نوری یکی از جذاب‌ترین سازه‌های نورپردازی شهری است. در این راهنما انواع تونل نوری شامل کمانی، نیم‌آرک، ۹۰ درجه، مربعی و قلبی را با کاربردها و مزایای هر کدام بررسی می‌کنیم.', 'erfansanat'),
                    'image'     => es_asset('images/light-tunnel.jpg'),
                    'permalink' => home_url('/blog/types-of-light-tunnel/'),
                ],
                [
                    'id'        => 0,
                    'title'     => __('المان‌های نورپردازی شهری | راهنمای جامع خرید و استانداردهای فنی', 'erfansanat'),
                    'excerpt'   => __('المان‌های نورپردازی شهری بخشی از هویت بصری شهر هستند. در این مقاله ویژگی‌های کلیدی المان‌های نوری، استانداردهای IP67/IP68 و انواع محصولات درخت نوری، لوستر، خورشیدنما و ریسه را بررسی می‌کنیم.', 'erfansanat'),
                    'image'     => es_asset('images/light-element.jpg'),
                    'permalink' => home_url('/blog/urban-lighting-elements/'),
                ],
                [
                    'id'        => 0,
                    'title'     => __('ریسه بلوطی هفت رنگ | مشخصات فنی، قیمت و کاربردها در نورپردازی شهری', 'erfansanat'),
                    'excerpt'   => __('ریسه بلوطی هفت رنگ با مصرف تنها ۱ وات در ساعت برای هر شعله، طول عمر ۵۰ هزار ساعت و مقاومت IP67؛ از پرطرفدارترین محصولات نورپردازی شهری. مشخصات کامل و کاربردها را بخوانید.', 'erfansanat'),
                    'image'     => es_asset('images/string-lights.jpg'),
                    'permalink' => home_url('/blog/baloti-seven-color-string/'),
                ],
                [
                    'id'        => 0,
                    'title'     => __('بررسی و مقایسه خورشیدنما ۳۲ و ۴۸ پره | کدام گزینه برای پروژه شما مناسب‌تر است؟', 'erfansanat'),
                    'excerpt'   => __('خورشیدنما یکی از ماندگارترین المان‌های نورپردازی شهری است. در این مقاله مدل‌های ۳۲ و ۴۸ پره را از نظر قطر، تراکم پیکسلی، کنترل و کاربرد با هم مقایسه می‌کنیم.', 'erfansanat'),
                    'image'     => es_asset('images/sun-light.jpg'),
                    'permalink' => home_url('/blog/sun-display-32-vs-48/'),
                ],
            ];
            $visibleFallbacks = array_slice($fallbacks, 0, min(count($fallbacks), $blogCount));
            foreach ($visibleFallbacks as $idx => $fb) :
                $isFeatured = ($blogLayout === 'magazine' && $idx === 0);
                echo '<div class="ese-blog-item' . ($isFeatured ? ' ese-blog-item--featured' : '') . '">';
                $fb['style']    = $homeBlogCardStyle;
                $fb['featured'] = $isFeatured;
                get_template_part('template-parts/cards/card-post', null, $fb);
                echo '</div>';
            endforeach;
        endif;
        ?>
    </div>
</section>
