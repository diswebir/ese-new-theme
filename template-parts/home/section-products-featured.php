<?php
/**
 * Home Section: section-products-featured
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

$prodQuery = new \WP_Query([
    'post_type'      => 'product',
    'posts_per_page' => 6,
    'post_status'    => 'publish',
    'tax_query'      => [
        [
            'taxonomy' => 'product_cat',
            'field'    => 'slug',
            'terms'    => ['control-box'],
            'operator' => 'NOT IN',
        ],
    ],
]);
?>
<section id="products" class="relative z-10 py-12 sm:py-16 lg:py-20" style="scroll-margin-top:5rem">
    <div class="mx-auto max-w-[1300px] px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
            <div class="flex max-w-2xl flex-col gap-3 items-start text-right">
                <div data-custom="0">
                    <div class="inline-flex items-center gap-2 text-xs font-extrabold tracking-wide text-emerald-700 sm:text-[13px]">
                        <span aria-hidden="true" class="h-3.5 w-1 rounded-full bg-emerald-600"></span>
                        <span><?php echo esc_html(function_exists('es_opt') ? es_opt('featured_kicker', 'تولیدات تخصصی کارخانه') : 'تولیدات تخصصی کارخانه'); ?></span>
                    </div>
                </div>
                <div data-custom="0.06">
                    <h2 class="text-2xl font-black leading-[1.32] tracking-tight text-slate-900 [text-wrap:balance] sm:text-3xl lg:text-[2.25rem]">
                        <?php echo wp_kses_post(function_exists('es_opt') ? es_opt('featured_title', 'منتخب محصولات <span class="text-emerald-700">عرفان صنعت اصفهان</span>') : 'منتخب محصولات <span class="text-emerald-700">عرفان صنعت اصفهان</span>'); ?>
                    </h2>
                </div>
                <div data-custom="0.12">
                    <p class="text-sm leading-7 font-medium text-slate-600 sm:text-[15px] sm:leading-8">
                        <?php echo esc_html(function_exists('es_opt') ? es_opt('featured_desc', 'تولید صنعتی تجهیزات نورپردازی شهری با عایق‌بندی تزریق مستقیم، بدنه پلی‌کربنات نشکن و کنترلرهای مرکزی بی‌سیم.') : 'تولید صنعتی تجهیزات نورپردازی شهری با عایق‌بندی تزریق مستقیم، بدنه پلی‌کربنات نشکن و کنترلرهای مرکزی بی‌سیم.'); ?>
                    </p>
                </div>
            </div>
            <div class="shrink-0" data-custom="0.12">
                <?php
                $featBtnText = function_exists('es_opt') ? es_opt('featured_btn_text', __('مشاهده کاتالوگ و تمام محصولات', 'erfansanat')) : __('مشاهده کاتالوگ و تمام محصولات', 'erfansanat');
                $featBtnUrl  = function_exists('es_opt') ? (es_opt('featured_btn_url', '') ?: es_get_page_url('shop')) : es_get_page_url('shop');
                ?>
                <a href="<?php echo esc_url($featBtnUrl); ?>" class="group inline-flex items-center gap-2 rounded-2xl border border-slate-200/90 bg-white px-5 py-3 text-xs font-black text-slate-800 shadow-2xs transition-all hover:border-emerald-600 hover:text-emerald-700 hover:shadow-xs">
                    <span><?php echo esc_html($featBtnText); ?></span>
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-4 w-4 text-emerald-600 transition-transform group-hover:-translate-x-1" aria-hidden="true"><path d="m12 19-7-7 7-7"></path><path d="M19 12H5"></path></svg>
                </a>
            </div>
        </div>

        <div class="mt-8 sm:mt-10 grid grid-cols-1 gap-4 sm:gap-5 sm:grid-cols-2 lg:grid-cols-4">
            <?php
            $homeProdCardStyle = function_exists('es_resolve_card_style')
                ? es_resolve_card_style('home_products_card_style', 'product_card_style', 'style-1')
                : 'style-1';
            if ($prodQuery->have_posts()) :
                $idx = 0;
                while ($prodQuery->have_posts()) : $prodQuery->the_post();
                    $colSpan = '';
                    $delay = number_format(0.04 + ($idx * 0.04), 2);
                    get_template_part('template-parts/cards/card-product', null, [
                        'id'       => get_the_ID(),
                        'style'    => $homeProdCardStyle,
                        'col_span' => $colSpan,
                        'delay'    => $delay,
                    ]);
                    $idx++;
                endwhile;
                wp_reset_postdata();
            else :
                // Static mirror fallbacks
                get_template_part('template-parts/cards/card-product', null, [
                    'id'        => 0,
                    'style'     => $homeProdCardStyle,
                    'title'     => 'درختان نوری هوشمند',
                    'subtitle'  => 'مدل‌های دلسا · آرتام · آتریسا · ایلومینا',
                    'image'     => es_asset('images/light-tree.jpg'),
                    'permalink' => home_url('/product/artam-light-tree/'),
                    'col_span'  => 'sm:col-span-2',
                    'delay'     => '0.04',
                ]);
            endif;
            ?>

            <!-- Custom Design CTA Card -->
            <div class="sm:col-span-2 h-full" data-custom="0.18">
                <div class="ese-custom-cta">
                    <div class="ese-custom-cta__content">
                        <div>
                            <div class="ese-custom-cta__kicker-row">
                                <span class="ese-custom-cta__kicker-ico">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-sparkles" aria-hidden="true"><path d="M11.017 2.814a1 1 0 0 1 1.966 0l1.051 5.558a2 2 0 0 0 1.594 1.594l5.558 1.051a1 1 0 0 1 0 1.966l-5.558 1.051a2 2 0 0 0-1.594 1.594l-1.051 5.558a1 1 0 0 1-1.966 0l-1.051-5.558a2 2 0 0 0-1.594-1.594l-5.558-1.051a1 1 0 0 1 0-1.966l5.558-1.051a2 2 0 0 0 1.594-1.594z"></path></svg>
                                </span>
                                <span class="ese-custom-cta__kicker"><?php esc_html_e('ساخت سفارشی', 'erfansanat'); ?></span>
                            </div>
                            <h3 class="ese-custom-cta__title">
                                <?php esc_html_e('طراحی و ساخت المان', 'erfansanat'); ?>
                                <span><?php esc_html_e('مطابق طرح اختصاصی شما', 'erfansanat'); ?></span>
                            </h3>
                            <p class="ese-custom-cta__desc">
                                <?php esc_html_e('واحد مهندسی و قالب‌سازی کارخانه آماده طراحی سه‌بعدی و ساخت سازه‌های نوری سفارشی برای میادین و بوستان‌هاست.', 'erfansanat'); ?>
                            </p>
                        </div>
                        <div class="ese-custom-cta__foot">
                            <a href="<?php echo esc_url(es_get_page_url('contact')); ?>" class="ese-custom-cta__btn">
                                <span class="ese-custom-cta__btn-orb">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-up-left" aria-hidden="true"><path d="M7 17V7h10"></path><path d="M17 17 7 7"></path></svg>
                                </span>
                                <span><?php esc_html_e('ثبت سفارش اختصاصی', 'erfansanat'); ?></span>
                            </a>
                            <span class="ese-custom-cta__trust"><?php esc_html_e('پاسخگویی مستقیم کارخانه', 'erfansanat'); ?></span>
                        </div>
                    </div>

                    <div class="ese-custom-cta__stage">
                        <span class="ese-custom-cta__notch"><?php esc_html_e('واحد R&D کارخانه', 'erfansanat'); ?></span>
                        <div class="ese-custom-cta__lead-card">
                            <div class="ese-custom-cta__lead-left">
                                <span class="ese-custom-cta__lead-ico">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"></path><path d="m3.3 7 8.7 5 8.7-5"></path><path d="M12 22V12"></path></svg>
                                </span>
                                <div>
                                    <div class="ese-custom-cta__lead-title"><?php esc_html_e('طراحی سه‌بعدی و شبیه‌سازی نوری', 'erfansanat'); ?></div>
                                    <div class="ese-custom-cta__lead-sub"><?php esc_html_e('ارائه رندر و نقشه‌های مهندسی پیش از قالب‌سازی', 'erfansanat'); ?></div>
                                </div>
                            </div>
                            <span class="ese-custom-cta__code" dir="ltr">3D CAD</span>
                        </div>

                        <div class="ese-custom-cta__pair">
                            <div class="ese-custom-cta__mini">
                                <strong dir="ltr">IP68</strong>
                                <span><?php esc_html_e('تزریق مستقیم پلیمری', 'erfansanat'); ?></span>
                            </div>
                            <div class="ese-custom-cta__mini">
                                <strong><?php esc_html_e('۲۴ ماه', 'erfansanat'); ?></strong>
                                <span><?php esc_html_e('گارانتی تعویض طلایی', 'erfansanat'); ?></span>
                            </div>
                        </div>

                        <div class="ese-custom-cta__bar">
                            <i aria-hidden="true"></i>
                            <span><?php esc_html_e('تولید ۱۰۰٪ بومی در کارخانه عرفان صنعت اصفهان', 'erfansanat'); ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
