<?php
/**
 * Site Footer Template Part.
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

$footerAbout = es_option('footer_about', 'طراح و تولیدکننده تجهیزات نورپردازی پیشرفته، المان‌های نوری تزئینی، درختان نوری هوشمند، خورشیدنماها، ریسه‌های LED (بلوطی، فندقی، سوزنی IP68) و پوینت لایت پیکسل با ۲۴ ماه گارانتی تعویض و ۵ سال خدمات پس از فروش.');
$footerCopyright = es_option('footer_copyright', '© تمامی حقوق این وب‌سایت متعلق به شرکت دانش‌بنیان عرفان صنعت اصفهان است.');
$address = es_option('address_factory', 'اصفهان، شهرستان خمینی‌شهر، شهرک صنعتی برق و الکترونیک، بلوار الکترونیک، فرعی دوم، پلاک ۱۱۹');
$addressOffice = es_option('address_office', '');
$phoneFactory = es_option('phone_factory', '۰۳۱ - ۹۱۰۹۱۰۱۱ (۱۰ خط ویژه)');
$phoneSales = es_option('phone_sales', '۰۹۱۳۷۹۷۶۹۱۵');
$salesManagerName = es_option('sales_manager_name', 'آقای محمدعلی قربانی');
$email = es_option('email_contact', 'info@erfansanat.com');
$workingHours = es_option('working_hours', 'شنبه تا پنجشنبه — ۷ صبح تا ۴:۳۰ بعدازظهر');
$showBadges = !function_exists('es_is_on') || es_is_on('footer_badges_enabled', true);
$showQuickLinks = !function_exists('es_is_on') || es_is_on('footer_quick_links_enabled', true);
$showCats = !function_exists('es_is_on') || es_is_on('footer_cats_enabled', true);
$showContact = !function_exists('es_is_on') || es_is_on('footer_contact_enabled', true);
$showBackToTop = !function_exists('es_is_on') || es_is_on('back_to_top', true);
?>

<footer class="relative overflow-hidden border-t border-emerald-100 bg-white">
    <!-- Background grid & ambient glow -->
    <?php if (!function_exists('es_is_on') || es_is_on('grid_overlay', true)) : ?>
    <div class="pointer-events-none absolute inset-0 grid-Floor opacity-50"></div>
    <?php endif; ?>
    <?php if (!function_exists('es_is_on') || es_is_on('ambient_blobs', true)) : ?>
    <div class="pointer-events-none absolute -top-40 right-1/3 h-80 w-80 rounded-full bg-emerald-400/10 blur-[130px]"></div>
    <?php endif; ?>

    <div class="relative mx-auto max-w-[1300px] px-5 pt-20 pb-10 lg:px-8">
        <div class="grid gap-10 pb-14 md:grid-cols-2 lg:grid-cols-12">
            <!-- Company Info Column -->
            <div class="space-y-4 lg:col-span-4">
                <div class="flex items-center gap-3">
                    <div class="grid h-11 w-11 place-items-center rounded-xl border border-emerald-200 bg-emerald-50">
                        <span class="text-sm font-black text-emerald-700"><?php echo esc_html(es_option('logo_text', 'ESE')); ?></span>
                    </div>
                    <div>
                        <div class="text-base font-extrabold text-slate-900"><?php echo esc_html(es_option('site_title', 'عرفان صنعت اصفهان')); ?></div>
                        <div class="text-xs text-emerald-700"><?php echo esc_html(es_option('site_tagline', 'شرکت دانش‌بنیان نورپردازی شهری و صنعتی')); ?></div>
                    </div>
                </div>
                <p class="text-[13px] leading-7 text-slate-600">
                    <?php echo esc_html($footerAbout); ?>
                </p>
                <?php if ($showBadges) : ?>
                <div class="flex flex-wrap gap-2 pt-1 text-[11px] font-bold text-emerald-800">
                    <span class="rounded-full bg-emerald-50 px-3 py-1">ISO 9001:2015</span>
                    <span class="rounded-full bg-emerald-50 px-3 py-1">IP67 / IP68</span>
                    <span class="rounded-full bg-emerald-50 px-3 py-1">کد بین‌المللی GS1</span>
                    <span class="rounded-full bg-emerald-50 px-3 py-1">عرضه در سامانه ستاد</span>
                </div>
                <?php endif; ?>
            </div>

            <?php if ($showQuickLinks) : ?>
            <!-- Quick Access Column -->
            <div class="lg:col-span-2">
                <h3 class="mb-4 text-sm font-extrabold text-slate-900"><?php esc_html_e('دسترسی سریع', 'erfansanat'); ?></h3>
                <ul class="space-y-2.5 text-[13px] text-slate-600">
                    <li><a href="<?php echo esc_url(es_get_page_url('shop')); ?>" class="transition-colors hover:text-emerald-700"><?php esc_html_e('فروشگاه محصولات', 'erfansanat'); ?></a></li>
                    <li><a href="<?php echo esc_url(es_get_page_url('projects')); ?>" class="transition-colors hover:text-emerald-700"><?php esc_html_e('پروژه‌های اجراشده', 'erfansanat'); ?></a></li>
                    <li><a href="<?php echo esc_url(es_get_page_url('services')); ?>" class="transition-colors hover:text-emerald-700"><?php esc_html_e('خدمات نورپردازی', 'erfansanat'); ?></a></li>
                    <li><a href="<?php echo esc_url(es_get_page_url('licenses')); ?>" class="transition-colors hover:text-emerald-700"><?php esc_html_e('مجوزها و افتخارات', 'erfansanat'); ?></a></li>
                    <li><a href="<?php echo esc_url(es_get_page_url('faq')); ?>" class="transition-colors hover:text-emerald-700"><?php esc_html_e('سوالات متداول', 'erfansanat'); ?></a></li>
                    <li><a href="<?php echo esc_url(es_get_page_url('warranty')); ?>" class="transition-colors hover:text-emerald-700"><?php esc_html_e('شرایط گارانتی محصولات', 'erfansanat'); ?></a></li>
                    <li><a href="<?php echo esc_url(es_get_page_url('recruitment')); ?>" class="transition-colors hover:text-emerald-700"><?php esc_html_e('فرصت‌های شغلی و استخدام', 'erfansanat'); ?></a></li>
                    <li><a href="<?php echo esc_url(es_get_page_url('blog')); ?>" class="transition-colors hover:text-emerald-700"><?php esc_html_e('اخبار و مقالات', 'erfansanat'); ?></a></li>
                </ul>
            </div>
            <?php endif; ?>

            <?php if ($showCats) : ?>
            <!-- Product Categories Column -->
            <div class="lg:col-span-3">
                <h3 class="mb-4 text-sm font-extrabold text-slate-900"><?php esc_html_e('دسته‌بندی محصولات', 'erfansanat'); ?></h3>
                <ul class="space-y-2.5 text-[13px] text-slate-600">
                    <li><a href="<?php echo esc_url(home_url('/product_cat/point-light/')); ?>" class="transition-colors hover:text-emerald-700">پوینت لایت پیکسل LED (IP68)</a></li>
                    <li><a href="<?php echo esc_url(home_url('/product_cat/strings-and-lighting-decorations/')); ?>" class="transition-colors hover:text-emerald-700">ریسه و تزئینات نورپردازی شهری</a></li>
                    <li><a href="<?php echo esc_url(home_url('/product_cat/acorn-thread/')); ?>" class="transition-colors hover:text-emerald-700">ریسه بلوطی LED هفت‌رنگ</a></li>
                    <li><a href="<?php echo esc_url(home_url('/product_cat/needle-thread/')); ?>" class="transition-colors hover:text-emerald-700">ریسه سوزنی شهری ضدآب (IP68)</a></li>
                    <li><a href="<?php echo esc_url(home_url('/product_cat/light-tree/')); ?>" class="transition-colors hover:text-emerald-700">درخت نوری هوشمند (دلسا و آرتام)</a></li>
                    <li><a href="<?php echo esc_url(home_url('/product_cat/urban-lighting-elements/')); ?>" class="transition-colors hover:text-emerald-700">المان‌های نورپردازی و خورشیدنما</a></li>
                    <li><a href="<?php echo esc_url(home_url('/product_cat/wall-washer/')); ?>" class="transition-colors hover:text-emerald-700">لینیرلایت و والواشر نما</a></li>
                    <li><a href="<?php echo esc_url(home_url('/product_cat/control-box/')); ?>" class="transition-colors hover:text-emerald-700">باکس کنترل هوشمند نورپردازی</a></li>
                </ul>
            </div>
            <?php endif; ?>

            <?php if ($showContact) : ?>
            <!-- Contact Information Column -->
            <div class="space-y-3 text-[13px] text-slate-600 lg:col-span-3">
                <h3 class="mb-4 text-sm font-extrabold text-slate-900"><?php esc_html_e('اطلاعات تماس کارخانه', 'erfansanat'); ?></h3>
                <div class="flex items-start gap-2.5">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-map-pin mt-1 h-4 w-4 shrink-0 text-emerald-600" aria-hidden="true"><path d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0"></path><circle cx="12" cy="10" r="3"></circle></svg>
                    <span class="leading-6"><?php echo esc_html($address ?: $addressOffice); ?></span>
                </div>
                <div class="flex items-center gap-2.5">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-phone h-4 w-4 shrink-0 text-emerald-600" aria-hidden="true"><path d="M13.832 16.568a1 1 0 0 0 1.213-.303l.355-.465A2 2 0 0 1 17 15h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2A18 18 0 0 1 2 4a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3a2 2 0 0 1-.8 1.6l-.468.351a1 1 0 0 0-.292 1.233 14 14 0 0 0 6.392 6.384"></path></svg>
                    <a href="tel:<?php echo esc_attr(function_exists('es_clean_phone') ? es_clean_phone($phoneFactory) : preg_replace('/[^0-9+]/', '', $phoneFactory)); ?>" class="font-bold text-slate-800 hover:text-emerald-700"><?php echo esc_html($phoneFactory); ?></a>
                </div>
                <div class="flex items-center gap-2.5">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-phone h-4 w-4 shrink-0 text-emerald-600" aria-hidden="true"><path d="M13.832 16.568a1 1 0 0 0 1.213-.303l.355-.465A2 2 0 0 1 17 15h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2A18 18 0 0 1 2 4a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3a2 2 0 0 1-.8 1.6l-.468.351a1 1 0 0 0-.292 1.233 14 14 0 0 0 6.392 6.384"></path></svg>
                    <a href="tel:<?php echo esc_attr(function_exists('es_clean_phone') ? es_clean_phone($phoneSales) : preg_replace('/[^0-9+]/', '', $phoneSales)); ?>" class="hover:text-emerald-700"><?php echo esc_html(sprintf('مدیر فروش (%s): %s', $salesManagerName, $phoneSales)); ?></a>
                </div>
                <div class="flex items-center gap-2.5">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-mail h-4 w-4 shrink-0 text-emerald-600" aria-hidden="true"><path d="m22 7-8.991 5.727a2 2 0 0 1-2.009 0L2 7"></path><rect x="2" y="4" width="20" height="16" rx="2"></rect></svg>
                    <a href="mailto:<?php echo esc_attr($email); ?>" class="hover:text-emerald-700"><?php echo esc_html($email); ?></a>
                </div>
                <div class="flex items-center gap-2.5">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-clock h-4 w-4 shrink-0 text-emerald-600" aria-hidden="true"><path d="M12 6v6l4 2"></path><circle cx="12" cy="12" r="10"></circle></svg>
                    <span><?php echo esc_html($workingHours); ?></span>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Bottom Copyright Row -->
        <div class="flex flex-col items-center justify-between gap-4 border-t border-slate-200 pt-6 text-xs text-slate-500 sm:flex-row">
            <div><?php echo esc_html($footerCopyright); ?></div>
            <?php if ($showBackToTop) : ?>
            <button type="button" data-scroll-top="true" class="flex items-center gap-2 rounded-full border border-emerald-200 bg-emerald-50 px-4 py-2 text-emerald-800 transition-colors hover:bg-emerald-100 cursor-pointer">
                <span><?php esc_html_e('بازگشت به بالا', 'erfansanat'); ?></span>
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-up h-3.5 w-3.5" aria-hidden="true"><path d="m5 12 7-7 7 7"></path><path d="M12 19V5"></path></svg>
            </button>
            <?php endif; ?>
        </div>
    </div>
</footer>
