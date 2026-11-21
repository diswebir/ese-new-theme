<?php
/**
 * Single Product FAQ Accordion Template Part.
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

$productId = get_the_ID();
$rawFaq    = get_post_meta($productId, 'faq', true);
$faqItems  = [];

if (!empty($rawFaq)) {
    $decoded = \ErfanSanat\Theme\Admin\ProductMetaboxes::decodeMeta($rawFaq);
    if (is_array($decoded)) {
        foreach ($decoded as $item) {
            if (is_array($item)) {
                $q = $item['name_question'] ?? ($item['question'] ?? ($item['title'] ?? ''));
                $a = $item['answer_question'] ?? ($item['answer'] ?? ($item['desc'] ?? ''));
                if (!empty($q) && !empty($a)) {
                    $faqItems[] = [
                        'question' => trim(wp_strip_all_tags($q)),
                        'answer'   => trim(wp_strip_all_tags($a)),
                    ];
                }
            }
        }
    }
}

// Fallback FAQs if none configured for this specific product
if (empty($faqItems)) {
    $faqItems = [
        [
            'question' => 'شرایط گارانتی و خدمات پس از فروش این محصول چگونه است؟',
            'answer'   => 'تمامی محصولات عرفان صنعت دارای ۲۴ ماه گارانتی تعویض بی‌قید و شرط و ۵ سال خدمات پس از فروش و تامین قطعات اصلی در سراسر کشور هستند.',
        ],
        [
            'question' => 'آیا امکان تولید در ابعاد، متراژ یا رنگ‌بندی سفارشی وجود دارد؟',
            'answer'   => 'بله؛ از آنجا که عرفان صنعت تولیدکننده مستقیم است، امکان سفارشی‌سازی کامل متراژ، تعداد شعله، ارتفاع سازه و رنگ نور بر اساس نیاز پروژه شما فراهم است.',
        ],
        [
            'question' => 'نحوه ارسال به سایر شهرها و زمان تحویل چقدر است؟',
            'answer'   => 'ارسال به سراسر ایران از طریق باربری تخصصی و بیمه کامل بار انجام می‌شود. محصولات موجود در انبار ظرف ۲۴ تا ۴۸ ساعت و سفارش‌های اختصاصی طبق زمان‌بندی قرارداد ارسال می‌گردند.',
        ],
        [
            'question' => 'آیا نصب محصول نیاز به تیم تخصصی دارد؟',
            'answer'   => 'محصولاتی مانند ریسه‌ها به سادگی و با راهنمای فارسی قابل نصب هستند. برای المان‌های بزرگ شهری و پروژه‌های پیکسلی، تیم اجرایی عرفان صنعت آماده نصب و راه‌اندازی در محل پروژه شماست.',
        ],
    ];
}
?>

<section class="mx-auto max-w-[1300px] px-5 pb-14 lg:px-8">
    <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-xs sm:p-8 lg:p-10">
        <!-- Section Header with badge and count -->
        <div class="mb-8 flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 pb-6">
            <div class="flex items-center gap-3.5">
                <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl border border-emerald-100 bg-emerald-50 text-emerald-700 shadow-2xs">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-6 w-6" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"></path><path d="M12 17h.01"></path></svg>
                </span>
                <div>
                    <div class="flex items-center gap-2">
                        <span class="inline-block h-2 w-2 rounded-full bg-emerald-600"></span>
                        <span class="text-xs font-black tracking-wide text-emerald-800">راهنمای خریداران و کارفرمایان</span>
                    </div>
                    <h2 class="mt-1 text-xl font-black text-slate-900 sm:text-2xl">
                        سوالات متداول درباره <?php the_title(); ?>
                    </h2>
                    <p class="mt-1 text-xs text-slate-500 sm:text-[13px]">پاسخ به پرتکرارترین پرسش‌های فنی، شرایط استعلام و ضمانت کارخانه</p>
                </div>
            </div>
            <div class="inline-flex items-center gap-2 rounded-full border border-emerald-100 bg-emerald-50/70 px-3.5 py-1.5 text-xs font-bold text-emerald-900">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 text-emerald-700" aria-hidden="true"><path d="M14 9a2 2 0 0 1-2 2H6l-4 4V4c0-1.1.9-2 2-2h12a2 2 0 0 1 2 2v5Z"></path><path d="M18 9h2a2 2 0 0 1 2 2v11l-4-4h-6a2 2 0 0 1-2-2v-1"></path></svg>
                <span><?php echo esc_html(count($faqItems)); ?> سوال پاسخ داده شده</span>
            </div>
        </div>

        <!-- FAQ Items Accordion -->
        <div data-faq-list="true" class="divide-y divide-slate-100">
            <?php foreach ($faqItems as $idx => $faq) :
                $isFirst = ($idx === 0);
            ?>
                <div class="py-4.5 sm:py-5 first:pt-0 last:pb-0 es-faq-item">
                    <button type="button" 
                            data-faq-toggle="<?php echo esc_attr($idx); ?>" 
                            aria-expanded="<?php echo $isFirst ? 'true' : 'false'; ?>" 
                            aria-controls="es-faq-ans-<?php echo esc_attr($idx); ?>"
                            class="group flex w-full items-center justify-between gap-4 py-2 text-right cursor-pointer select-none es-faq-btn">
                        <span class="text-[15px] font-extrabold text-slate-800 transition-colors group-hover:text-emerald-700 sm:text-base">
                            <?php echo esc_html($faq['question']); ?>
                        </span>
                        <span data-faq-icon="<?php echo esc_attr($idx); ?>" 
                              class="grid h-8 w-8 shrink-0 place-items-center rounded-xl transition-all duration-200 <?php echo $isFirst ? 'bg-emerald-800 text-white rotate-45 shadow-sm' : 'bg-emerald-50 text-emerald-700 group-hover:bg-emerald-100 group-hover:text-emerald-800'; ?>">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4" aria-hidden="true"><path d="M5 12h14"></path><path d="M12 5v14"></path></svg>
                        </span>
                    </button>
                    <div id="es-faq-ans-<?php echo esc_attr($idx); ?>" 
                         data-faq-body="<?php echo esc_attr($idx); ?>" 
                         class="<?php echo $isFirst ? 'block' : 'hidden'; ?> pt-3 pb-2 es-faq-body">
                        <div class="es-faq-ans-box rounded-2xl bg-emerald-50/50 px-5 py-4 text-slate-700 sm:px-6 sm:py-4.5">
                            <p class="text-[14px] leading-8 sm:text-[15px] sm:leading-8 text-slate-700">
                                <?php echo esc_html($faq['answer']); ?>
                            </p>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
