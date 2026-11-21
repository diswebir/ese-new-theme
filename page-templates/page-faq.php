<?php
/**
 * Template Name: برگه سوالات متداول (FAQ)
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

get_header();

$faqCategories = [
    'orders' => [
        'title' => 'استعلام قیمت، پیش‌فاکتور و خرید سازمانی',
        'items' => [
            [
                'q' => 'نحوه استعلام قیمت و دریافت پیش‌فاکتور رسمی برای شهرداری‌ها چگونه است؟',
                'a' => 'شما می‌توانید اقلام مورد نظر خود را در سبد خرید اضافه نموده و دکمه «درخواست پیش‌فاکتور رسمی» را بزنید یا مستقیماً از طریق تماس با واحد فروش کارخانه یا سامانه ستاد، پیش‌فاکتور با کد اقتصادی و شناسه ملی دریافت نمایید.',
            ],
            [
                'q' => 'تفاوت محصولات «قابل خرید آنلاین» با محصولات «نیازمند استعلام» در فروشگاه چیست؟',
                'a' => 'محصولات استاندارد با متراژ و تعداد مشخص دارای قیمت مصوب کارخانه بوده و امکان خرید آنلاین دارند. المان‌های بزرگ، درختان نوری خاص و سازه‌های سفارشی نیازمند محاسبه متراژ و استعلام قیمت مهندسی هستند.',
            ],
        ],
    ],
    'warranty' => [
        'title' => 'شرایط گارانتی و خدمات پس از فروش',
        'items' => [
            [
                'q' => 'ضمانت تعویض ۲۴ ماهه محصولات شامل چه مواردی می‌شود؟',
                'a' => 'کلیه محصولات تولیدی عرفان صنعت دارای ۲۴ ماه ضمانت تعویض بی‌قید و شرط در برابر سوختگی LED، خرابی درایور، نفوذ آب (IP68) و تغییر رنگ بر اثر نور خورشید (Anti-UV) می‌باشند.',
            ],
            [
                'q' => 'تأمین قطعات پس از دوره ۲۴ ماهه گارانتی چگونه است؟',
                'a' => 'عرفان صنعت به عنوان تولیدکننده مستقیم، تأمین قطعات یدکی و خدمات فنی کلیه محصولات خود را تا حداقل ۵ سال پس از تاریخ تولید تضمین می‌نماید.',
            ],
        ],
    ],
    'shipping' => [
        'title' => 'ارسال، باربری و تحویل سفارش‌ها',
        'items' => [
            [
                'q' => 'نحوه ارسال محموله‌ها به شهرهای مختلف کشور چگونه است؟',
                'a' => 'ارسال کلیه بارها از انبار کارخانه در اصفهان از طریق باربری‌های تخصصی و معتبر با بارنامه رسمی و بیمه ۱۰۰٪ ارزش کالا انجام می‌شود.',
            ],
            [
                'q' => 'زمان تحویل سفارش‌ها از زمان ثبت چقدر است؟',
                'a' => 'محصولات موجود در انبار ظرف ۲۴ الی ۴۸ ساعت کاری و پروژه‌های سفارشی طبق زمان‌بندی قرارداد خط تولید (معمولاً ۳ الی ۷ روز کاری) ارسال می‌گردند.',
            ],
        ],
    ],
];
?>

<main id="main-content" class="min-h-screen bg-slate-50/50">

    <!-- Hero Banner -->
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
                    <span class="max-w-[16rem] truncate rounded-lg px-2 py-0.5 font-extrabold bg-emerald-50 text-emerald-800"><?php esc_html_e('سوالات متداول', 'erfansanat'); ?></span>
                </span>
            </nav>

            <div class="mt-6">
                <h1 class="text-2xl font-black text-slate-900 sm:text-3xl lg:text-4xl">
                    <?php esc_html_e('پرسش‌های متداول مشتریان و کارفرمایان', 'erfansanat'); ?>
                </h1>
                <p class="mt-3 max-w-3xl text-sm leading-7 text-slate-600 sm:text-base">
                    <?php esc_html_e('پاسخ به سوالات متداول در زمینه استعلام قیمت سامانه ستاد، گارانتی ۲۴ ماهه تعویض، مشخصات فنی و نحوه ارسال بار.', 'erfansanat'); ?>
                </p>
            </div>
        </div>
    </section>

    <!-- FAQ Accordions -->
    <section class="mx-auto max-w-5xl px-5 py-12 lg:px-8 lg:py-16 space-y-12">
        <?php foreach ($faqCategories as $catKey => $catData) : ?>
            <div class="space-y-4">
                <h2 class="text-lg font-black text-slate-900 flex items-center gap-2 border-b border-slate-200 pb-3">
                    <span class="h-2.5 w-2.5 rounded-full bg-emerald-600" aria-hidden="true"></span>
                    <span><?php echo esc_html($catData['title']); ?></span>
                </h2>

                <div class="divide-y divide-slate-100 rounded-3xl border border-slate-200/80 bg-white p-6 shadow-xs">
                    <?php foreach ($catData['items'] as $idx => $item) :
                        $uniqueId = sanitize_key("{$catKey}-{$idx}");
                        $btnId    = "faq-btn-{$uniqueId}";
                        $panelId  = "faq-panel-{$uniqueId}";
                    ?>
                        <div class="py-4 first:pt-0 last:pb-0 es-gen-faq-item">
                            <button type="button" id="<?php echo esc_attr($btnId); ?>" aria-expanded="false" aria-controls="<?php echo esc_attr($panelId); ?>" class="flex w-full items-center justify-between gap-4 py-1 text-right cursor-pointer es-gen-faq-btn">
                                <span class="text-sm font-extrabold text-slate-800"><?php echo esc_html($item['q']); ?></span>
                                <span class="grid h-7 w-7 shrink-0 place-items-center rounded-lg bg-emerald-50 text-emerald-700 transition-all" aria-hidden="true">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4" aria-hidden="true"><path d="M5 12h14"></path><path d="M12 5v14"></path></svg>
                                </span>
                            </button>
                            <div id="<?php echo esc_attr($panelId); ?>" role="region" aria-labelledby="<?php echo esc_attr($btnId); ?>" class="hidden pt-3 text-[13.5px] leading-7 text-slate-600 es-gen-faq-body">
                                <p><?php echo esc_html($item['a']); ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </section>

</main>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const btns = document.querySelectorAll('.es-gen-faq-btn');
    btns.forEach(btn => {
        btn.addEventListener('click', function() {
            const item = this.closest('.es-gen-faq-item');
            const body = item ? item.querySelector('.es-gen-faq-body') : null;
            const icon = this.querySelector('span:last-child');
            if (!body) return;

            const isHidden = body.classList.contains('hidden');
            if (isHidden) {
                body.classList.remove('hidden');
                this.setAttribute('aria-expanded', 'true');
                if (icon) {
                    icon.classList.remove('bg-emerald-50', 'text-emerald-700');
                    icon.classList.add('bg-emerald-800', 'text-white', 'rotate-45');
                }
            } else {
                body.classList.add('hidden');
                this.setAttribute('aria-expanded', 'false');
                if (icon) {
                    icon.classList.add('bg-emerald-50', 'text-emerald-700');
                    icon.classList.remove('bg-emerald-800', 'text-white', 'rotate-45');
                }
            }
        });
    });
});
</script>

<?php
get_footer();
