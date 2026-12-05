<?php
/**
 * Licenses Page Section: 4 Key Highlights Strip
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

$defaultItems = [
    ['title' => __('شرکت دانش‌بنیان', 'erfansanat'), 'desc' => __('مورد تایید معاونت علمی ریاست جمهوری', 'erfansanat')],
    ['title' => 'ISO 9001:2015', 'desc' => __('گواهینامه بین‌المللی مدیریت کیفیت تولید', 'erfansanat')],
    ['title' => __('تست آزمایشگاهی IP68', 'erfansanat'), 'desc' => __('گواهی مقاومت کامل در برابر آب و گردوغبار', 'erfansanat')],
    ['title' => __('شناسه رسمی GS1 / ستاد', 'erfansanat'), 'desc' => __('کدگذاری بین‌المللی GTIN و ایران‌کد', 'erfansanat')],
];
$items = es_opt('licenses_highlights_items', $defaultItems);
if (!is_array($items) || empty($items)) {
    $items = $defaultItems;
}
?>
<section class="mx-auto max-w-[1300px] px-5 pt-12 lg:px-8" style="padding-top:3.5rem;">
    <h2 class="sr-only"><?php esc_html_e('شاخصه‌ها و افتخارات کلیدی', 'erfansanat'); ?></h2>
    <div data-custom="0">
        <div class="grid gap-4 rounded-[2rem] border border-emerald-100 bg-white p-6 shadow-[0_20px_50px_-28px_rgba(5,150,105,0.12)] sm:grid-cols-2 lg:grid-cols-4 lg:p-8">
            <?php foreach ($items as $item) :
                $title = (string) ($item['title'] ?? '');
                $desc  = (string) ($item['desc'] ?? '');
                if ($title === '' && $desc === '') {
                    continue;
                }
                ?>
                <div class="flex items-start gap-3.5 rounded-2xl border border-slate-100 bg-slate-50/70 p-4">
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-700 text-white shadow-xs">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-badge-check h-5 w-5" aria-hidden="true"><path d="M3.85 8.62a4 4 0 0 1 4.78-4.77 4 4 0 0 1 6.74 0 4 4 0 0 1 4.78 4.78 4 4 0 0 1 0 6.74 4 4 0 0 1-4.77 4.78 4 4 0 0 1-6.75 0 4 4 0 0 1-4.78-4.77 4 4 0 0 1 0-6.76Z"></path><path d="m9 12 2 2 4-4"></path></svg>
                    </span>
                    <div>
                        <h3 class="text-[14px] font-black text-slate-900"><?php echo esc_html($title); ?></h3>
                        <?php if ($desc !== '') : ?>
                            <p class="mt-1 text-[12px] leading-6 text-slate-600"><?php echo esc_html($desc); ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
