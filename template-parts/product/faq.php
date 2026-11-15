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
                        'question' => trim($q),
                        'answer'   => trim($a),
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

<section class="mx-auto max-w-4xl px-5 pb-14 lg:px-8">
    <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-xs sm:p-8">
        <div class="mb-6 flex items-center gap-2.5">
            <span class="grid h-10 w-10 place-items-center rounded-xl bg-emerald-50 text-emerald-700">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"></path><path d="M12 17h.01"></path></svg>
            </span>
            <div>
                <h2 class="text-lg font-extrabold text-slate-900">
                    سوالات متداول درباره <?php the_title(); ?>
                </h2>
                <p class="text-xs text-slate-500">پاسخ به پرتکرارترین سوالات خریداران و کارفرمایان</p>
            </div>
        </div>

        <div data-faq-list="true" class="divide-y divide-slate-100">
            <?php foreach ($faqItems as $idx => $faq) :
                $isFirst = ($idx === 0);
            ?>
                <div class="py-3.5 first:pt-0 last:pb-0 es-faq-item">
                    <button type="button" data-faq-toggle="<?php echo esc_attr($idx); ?>" class="flex w-full items-center justify-between gap-4 py-2 text-right cursor-pointer es-faq-btn">
                        <span class="text-sm font-extrabold text-slate-800"><?php echo esc_html($faq['question']); ?></span>
                        <span data-faq-icon="<?php echo esc_attr($idx); ?>" class="grid h-7 w-7 shrink-0 place-items-center rounded-lg transition-all <?php echo $isFirst ? 'bg-emerald-800 text-white rotate-45' : 'bg-emerald-50 text-emerald-700'; ?>">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4" aria-hidden="true"><path d="M5 12h14"></path><path d="M12 5v14"></path></svg>
                        </span>
                    </button>
                    <div data-faq-body="<?php echo esc_attr($idx); ?>" class="<?php echo $isFirst ? 'block' : 'hidden'; ?> pt-2 pb-1 es-faq-body">
                        <p class="text-[13.5px] leading-7 text-slate-600">
                            <?php echo esc_html($faq['answer']); ?>
                        </p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const faqBtns = document.querySelectorAll('.es-faq-btn');
    faqBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const item = this.closest('.es-faq-item');
            const body = item.querySelector('.es-faq-body');
            const icon = this.querySelector('[data-faq-icon]');
            
            const isHidden = body.classList.contains('hidden');
            if (isHidden) {
                body.classList.remove('hidden');
                body.classList.add('block');
                icon.classList.remove('bg-emerald-50', 'text-emerald-700');
                icon.classList.add('bg-emerald-800', 'text-white', 'rotate-45');
            } else {
                body.classList.add('hidden');
                body.classList.remove('block');
                icon.classList.add('bg-emerald-50', 'text-emerald-700');
                icon.classList.remove('bg-emerald-800', 'text-white', 'rotate-45');
            }
        });
    });
});
</script>
