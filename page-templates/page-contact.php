<?php
/**
 * Template Name: برگه تماس با ما (Contact Us)
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

get_header();

$phoneSales    = function_exists('es_option') ? es_option('phone_sales', '031-91091011') : '031-91091011';
$phoneClean    = preg_replace('/[^0-9+]/', '', $phoneSales);
$phoneSupport  = function_exists('es_option') ? es_option('phone_support', '031-91091011') : '031-91091011';
$email         = function_exists('es_option') ? es_option('company_email', 'info@erfansanat.com') : 'info@erfansanat.com';
$addrFactory   = function_exists('es_option') ? es_option('address_factory', 'اصفهان، شهرک صنعتی دولت آباد، بلوار امام رضا، خیابان شمس تبریزی') : 'اصفهان، شهرک صنعتی دولت آباد، بلوار امام رضا، خیابان شمس تبریزی';
$addrOffice    = function_exists('es_option') ? es_option('address_office', 'اصفهان، خیابان شیخ بهایی، مجتمع اداری تجاری شیخ بهایی') : 'اصفهان، خیابان شیخ بهایی، مجتمع اداری تجاری شیخ بهایی';
?>

<main id="main-content" class="min-h-screen bg-slate-50/50">

    <!-- Hero Banner -->
    <section class="relative overflow-hidden bg-[#f6f8f7] pt-28 pb-12 lg:pt-36 lg:pb-16">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0">
            <div class="absolute inset-0" style="background-image:radial-gradient(1000px 500px at 78% -6%, rgba(0,177,64,0.1), transparent 60%)"></div>
            <div class="light-dot-grid absolute inset-0 opacity-50"></div>
        </div>

        <div class="relative z-10 mx-auto max-w-7xl px-5 lg:px-8">
            <nav aria-label="مسیر صفحه" class="inline-flex max-w-full flex-wrap items-center gap-x-1.5 gap-y-1.5 rounded-2xl px-4 py-2.5 text-[12.5px] font-semibold backdrop-blur border border-emerald-100 bg-white text-slate-500 shadow-[0_8px_24px_-16px_rgba(5,150,105,0.35)]">
                <a href="<?php echo esc_url(home_url('/')); ?>" class="flex shrink-0 items-center gap-1.5 rounded-lg px-1.5 py-0.5 transition-colors hover:bg-emerald-50 hover:text-emerald-700">
                    <span class="grid h-6 w-6 place-items-center rounded-lg bg-emerald-50 text-emerald-700">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5" aria-hidden="true"><path d="M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8"></path><path d="M3 10a2 2 0 0 1 .709-1.528l7-6a2 2 0 0 1 2.582 0l7 6A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path></svg>
                    </span>
                    صفحه اصلی
                </a>
                <span class="flex min-w-0 items-center gap-1.5">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5 shrink-0 text-slate-300" aria-hidden="true"><path d="m15 18-6-6 6-6"></path></svg>
                    <span class="max-w-[16rem] truncate rounded-lg px-2 py-0.5 font-extrabold bg-emerald-50 text-emerald-800">تماس با ما</span>
                </span>
            </nav>

            <div class="mt-6">
                <h1 class="text-2xl font-black text-slate-900 sm:text-3xl lg:text-4xl">
                    <?php echo esc_html(es_opt('contact_hero_title', 'تماس با کارخانه و دفاتر مهندسی عرفان صنعت')); ?>
                </h1>
                <p class="mt-3 max-w-3xl text-sm leading-7 text-slate-600 sm:text-base">
                    <?php echo esc_html(es_opt('contact_hero_desc', 'مشاوره رایگان پروژه‌های نورپردازی شهری، استعلام پیش‌فاکتور رسمی سامانه ستاد و هماهنگی بازدید از خط تولید.')); ?>
                </p>
            </div>
        </div>
    </section>

    <!-- Contact Info & Form -->
    <section class="mx-auto max-w-7xl px-5 py-12 lg:px-8 lg:py-16">
        <div class="grid gap-10 lg:grid-cols-12">

            <!-- Contact Information Cards (Col 5) -->
            <div class="space-y-5 lg:col-span-5">
                <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-xs space-y-5">
                    <h2 class="text-base font-black text-slate-900 border-b border-slate-100 pb-3">راه‌های ارتباط مستقیم</h2>

                    <!-- Phone -->
                    <div class="flex items-start gap-3.5">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-700">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4.5 w-4.5"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
                        </span>
                        <div>
                            <span class="block text-xs font-bold text-slate-400">تلفن تماس مرکزی و مشاوره:</span>
                            <a href="tel:<?php echo esc_attr($phoneClean); ?>" class="font-mono text-sm font-black text-slate-900 hover:text-emerald-700 dir-ltr text-right inline-block"><?php echo esc_html($phoneSales); ?></a>
                        </div>
                    </div>

                    <!-- Email -->
                    <div class="flex items-start gap-3.5">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-700">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4.5 w-4.5"><rect width="20" height="16" x="2" y="4" rx="2"></rect><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"></path></svg>
                        </span>
                        <div>
                            <span class="block text-xs font-bold text-slate-400">پست الکترونیکی سازمانی:</span>
                            <a href="mailto:<?php echo esc_attr($email); ?>" class="font-mono text-xs font-bold text-slate-800 hover:text-emerald-700"><?php echo esc_html($email); ?></a>
                        </div>
                    </div>

                    <!-- Factory Address -->
                    <div class="flex items-start gap-3.5">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-700">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4.5 w-4.5"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"></path><circle cx="12" cy="10" r="3"></circle></svg>
                        </span>
                        <div>
                            <span class="block text-xs font-bold text-slate-400">نشانی کارخانه و خط تولید:</span>
                            <p class="text-xs leading-6 font-medium text-slate-700"><?php echo esc_html($addrFactory); ?></p>
                        </div>
                    </div>

                    <!-- Office Address -->
                    <div class="flex items-start gap-3.5">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-700">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4.5 w-4.5"><rect width="16" height="20" x="4" y="2" rx="2" ry="2"></rect><path d="M9 22v-4h6v4"></path><path d="M8 6h.01"></path><path d="M16 6h.01"></path><path d="M12 6h.01"></path><path d="M12 10h.01"></path><path d="M12 14h.01"></path><path d="M16 10h.01"></path><path d="M16 14h.01"></path><path d="M8 10h.01"></path><path d="M8 14h.01"></path></svg>
                        </span>
                        <div>
                            <span class="block text-xs font-bold text-slate-400">نشانی دفتر مرکزی و بازرگانی:</span>
                            <p class="text-xs leading-6 font-medium text-slate-700"><?php echo esc_html($addrOffice); ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Contact Form (Col 7) -->
            <div class="lg:col-span-7">
                <div class="rounded-3xl border border-slate-200/80 bg-white p-6 sm:p-8 lg:p-10 shadow-xs space-y-6">
                    <div>
                        <h2 class="text-xl font-black text-slate-900">فرم درخواست مشاوره و استعلام پروژه</h2>
                        <p class="mt-1 text-xs text-slate-500">مشخصات خود را ثبت نمایید؛ کارشناسان فنی ما در کوتاه‌ترین زمان با شما تماس می‌گیرند.</p>
                    </div>

                    <form id="contact-form" action="#" method="post" class="space-y-4">
                        <?php wp_nonce_field(\ErfanSanat\Theme\Forms\FormHandler::NONCE_ACTION, \ErfanSanat\Theme\Forms\FormHandler::NONCE_FIELD); ?>
                        <input type="text" name="<?php echo esc_attr(\ErfanSanat\Theme\Forms\FormHandler::HONEYPOT_FIELD); ?>" style="display:none !important;" tabindex="-1" autocomplete="off" />
                        <div id="contact-form-feedback" class="hidden text-xs font-bold p-3 rounded-xl"></div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="contact-name" class="block text-xs font-bold text-slate-700 mb-1.5">نام و نام خانوادگی / سازمان *</label>
                                <input type="text" id="contact-name" name="name" required placeholder="مثلاً: مهندس رضایی (شهرداری اصفهان)" class="w-full rounded-xl border border-slate-200 bg-slate-50/60 px-4 py-2.5 text-xs font-bold text-slate-800 focus:border-emerald-500 focus:bg-white focus:outline-none" />
                            </div>
                            <div>
                                <label for="contact-phone" class="block text-xs font-bold text-slate-700 mb-1.5">شماره تماس مستقیم *</label>
                                <input type="tel" id="contact-phone" name="phone" required placeholder="۰۹۱۲..." class="w-full rounded-xl border border-slate-200 bg-slate-50/60 px-4 py-2.5 text-xs font-bold text-slate-800 focus:border-emerald-500 focus:bg-white focus:outline-none" />
                            </div>
                        </div>

                        <div>
                            <label for="contact-subject" class="block text-xs font-bold text-slate-700 mb-1.5">موضوع درخواست</label>
                            <select id="contact-subject" name="subject" class="w-full rounded-xl border border-slate-200 bg-slate-50/60 px-4 py-2.5 text-xs font-bold text-slate-800 focus:border-emerald-500 focus:bg-white focus:outline-none">
                                <option value="قیمت و پیش‌فاکتور">استعلام قیمت و پیش‌فاکتور رسمی</option>
                                <option value="مشاوره نورپردازی شهری">مشاوره مهندسی و طراحی نورپردازی شهری</option>
                                <option value="نمایندگی فروش">درخواست عاملیت و نمایندگی فروش</option>
                                <option value="گارانتی و خدمات">پشتیبانی گارانتی و خدمات پس از فروش</option>
                            </select>
                        </div>

                        <div>
                            <label for="contact-message" class="block text-xs font-bold text-slate-700 mb-1.5">شرح درخواست و ابعاد پروژه *</label>
                            <textarea id="contact-message" name="message" rows="4" required placeholder="توضیحاتی در مورد متراژ، شهر محل اجرا، زمان‌بندی پروژه و تجهیزات مورد نیاز بنویسید..." class="w-full rounded-xl border border-slate-200 bg-slate-50/60 px-4 py-2.5 text-xs font-bold text-slate-800 focus:border-emerald-500 focus:bg-white focus:outline-none"></textarea>
                        </div>

                        <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-2xl bg-gradient-to-l from-emerald-700 via-emerald-600 to-emerald-700 px-6 py-3.5 text-xs font-black text-white shadow-md transition-all hover:from-emerald-800 hover:to-emerald-800 cursor-pointer">
                            <span>ارسال پیام و ثبت درخواست</span>
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4"><line x1="22" y1="2" x2="11" y2="13"></line><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon></svg>
                        </button>
                    </form>
                </div>
            </div>

        </div>
    </section>

</main>

<?php
get_footer();
