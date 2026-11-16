<?php
/**
 * Home Section: section-blog-preview
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

$blogQuery = new \WP_Query([
    'post_type'      => 'post',
    'posts_per_page' => function_exists('es_opt') ? max(1, (int) es_opt('blog_count', 4)) : 4,
    'post_status'    => 'publish',
]);
?>
<section id="blog-preview" aria-label="ویترین مقالات کاربردی عرفان صنعت" class="mx-auto max-w-[1300px] px-4 py-12 sm:px-6 sm:py-16 lg:px-8">
    <div class="flex flex-col justify-between gap-6 lg:flex-row lg:items-end">
        <div class="flex max-w-2xl flex-col gap-3 items-start text-right">
            <div custom="0">
                <div class="inline-flex items-center gap-2 text-xs font-extrabold tracking-wide text-emerald-700 sm:text-[13px]">
                    <span aria-hidden="true" class="h-3.5 w-1 rounded-full bg-emerald-600"></span>
                    <span><?php echo esc_html(function_exists('es_opt') ? es_opt('blog_kicker', 'دانشنامه و مجله فنی') : 'دانشنامه و مجله فنی'); ?></span>
                </div>
            </div>
            <div custom="0.06">
                <h2 class="text-2xl font-black leading-[1.32] tracking-tight text-slate-900 [text-wrap:balance] sm:text-3xl lg:text-[2.25rem]">
                    <?php echo wp_kses_post(function_exists('es_opt') ? es_opt('blog_title', 'جدیدترین مقالات و <span class="text-emerald-700">راهنماهای تخصصی نورپردازی</span>') : 'جدیدترین مقالات و <span class="text-emerald-700">راهنماهای تخصصی نورپردازی</span>'); ?>
                </h2>
            </div>
            <div custom="0.12">
                <p class="text-sm leading-7 font-medium text-slate-600 sm:text-[15px] sm:leading-8">
                    <?php echo esc_html(function_exists('es_opt') ? es_opt('blog_desc', 'بررسی فنی تجهیزات LED، استانداردهای حفاظتی IP68 و راهنمای خرید المان‌های نوری شهری') : 'بررسی فنی تجهیزات LED، استانداردهای حفاظتی IP68 و راهنمای خرید المان‌های نوری شهری'); ?>
                </p>
            </div>
        </div>
        <a href="<?php echo esc_url(get_permalink(get_option('page_for_posts')) ?: home_url('/blog/')); ?>" class="group inline-flex w-fit items-center gap-2 rounded-xl border border-slate-200/90 bg-white px-5 py-2.5 text-xs font-extrabold text-slate-800 transition-colors hover:border-emerald-400 hover:text-emerald-800 sm:text-sm">
            <span><?php esc_html_e('مشاهده آرشیو مقالات', 'erfansanat'); ?></span>
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-4 w-4 text-emerald-700 transition-transform group-hover:-translate-x-0.5" aria-hidden="true"><path d="m12 19-7-7 7-7"></path><path d="M19 12H5"></path></svg>
        </a>
    </div>

    <div class="mt-8 sm:mt-10 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <?php
        if ($blogQuery->have_posts()) :
            while ($blogQuery->have_posts()) : $blogQuery->the_post();
                get_template_part('template-parts/cards/card-post', null, ['id' => get_the_ID()]);
            endwhile;
            wp_reset_postdata();
        else :
            // Static mirror fallbacks
            get_template_part('template-parts/cards/card-post', null, [
                'id'        => 0,
                'title'     => 'آشنایی جامع با انواع تونل نوری و راهنمای انتخاب بهترین تونل نوری شهری',
                'excerpt'   => 'تونل نوری یکی از جذاب‌ترین سازه‌های نورپردازی شهری است. در این راهنما انواع تونل نوری شامل کمانی، نیم‌آرک، ۹۰ درجه، مربعی و قلبی را با کاربردها و مزایای هر کدام بررسی می‌کنیم.',
                'image'     => es_asset('images/light-tunnel.jpg'),
                'permalink' => home_url('/blog/types-of-light-tunnel/'),
            ]);
            get_template_part('template-parts/cards/card-post', null, [
                'id'        => 0,
                'title'     => 'المان‌های نورپردازی شهری | راهنمای جامع خرید و استانداردهای فنی',
                'excerpt'   => 'المان‌های نورپردازی شهری بخشی از هویت بصری شهر هستند. در این مقاله ویژگی‌های کلیدی المان‌های نوری، استانداردهای IP67/IP68 و انواع محصولات درخت نوری، لوستر، خورشیدنما و ریسه را بررسی می‌کنیم.',
                'image'     => es_asset('images/light-element.jpg'),
                'permalink' => home_url('/blog/urban-lighting-elements/'),
            ]);
            get_template_part('template-parts/cards/card-post', null, [
                'id'        => 0,
                'title'     => 'ریسه بلوطی هفت رنگ | مشخصات فنی، قیمت و کاربردها در نورپردازی شهری',
                'excerpt'   => 'ریسه بلوطی هفت رنگ با مصرف تنها ۱ وات در ساعت برای هر شعله، طول عمر ۵۰ هزار ساعت و مقاومت IP67؛ از پرطرفدارترین محصولات نورپردازی شهری. مشخصات کامل و کاربردها را بخوانید.',
                'image'     => es_asset('images/string-lights.jpg'),
                'permalink' => home_url('/blog/baloti-seven-color-string/'),
            ]);
            get_template_part('template-parts/cards/card-post', null, [
                'id'        => 0,
                'title'     => 'بررسی و مقایسه خورشیدنما ۳۲ و ۴۸ پره | کدام گزینه برای پروژه شما مناسب‌تر است؟',
                'excerpt'   => 'خورشیدنما یکی از ماندگارترین المان‌های نورپردازی شهری است. در این مقاله مدل‌های ۳۲ و ۴۸ پره را از نظر قطر، تراکم پیکسلی، کنترل و کاربرد با هم مقایسه می‌کنیم.',
                'image'     => es_asset('images/sun-light.jpg'),
                'permalink' => home_url('/blog/sun-display-32-vs-48/'),
            ]);
        endif;
        ?>
    </div>
</section>
