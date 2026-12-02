<?php
/**
 * Licenses Page Section: Licenses & Honors Cards Grid (with Certificate Images & Lightbox)
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

$defaultItems = [
    [
        'image'    => '',
        'category' => 'دانش‌بنیان و فناوری',
        'code'     => 'KB-9904182',
        'title'    => 'گواهی شرکت دانش‌بنیان (معاونت علمی و فناوری ریاست جمهوری)',
        'desc'     => 'احراز صلاحیت دانش‌بنیان در زمینه طراحی و تولید سیستم‌های کنترل هوشمند نورپردازی شهری، پوینت لایت‌های پیکسلی قابل آدرس‌دهی و المان‌های نوری مالتی‌مدیا.',
        'issuer'   => 'معاونت علمی، فناوری و اقتصاد دانش‌بنیان ریاست جمهوری',
        'year'     => '۱۴۰۰ — تمدید تاکنون',
    ],
    [
        'image'    => '',
        'category' => 'استاندارد بین‌المللی',
        'code'     => 'QMS-2015-88412',
        'title'    => 'گواهینامه بین‌المللی سیستم مدیریت کیفیت ISO 9001:2015',
        'desc'     => 'استقرار کامل استانداردهای کنترل کیفیت در خطوط تولید ریسه‌های LED، تزریق رزین، جوش التراسونیک و مونتاژ تابلوهای فرمان صنعتی.',
        'issuer'   => 'مؤسسه استاندارد و صدور گواهینامه‌های بین‌المللی',
        'year'     => '۱۳۹۸ — معتبر',
    ],
    [
        'image'    => '',
        'category' => 'آزمون فنی آزمایشگاهی',
        'code'     => 'LAB-IP68-4019',
        'title'    => 'گواهی آزمون درجه حفاظت نفوذپذیری IP67 و IP68',
        'desc'     => 'تأییدیه مقاومت کامل پوینت لایت‌های پیکسلی و ریسه‌های سوزنی و بلوطی عرفان صنعت در برابر غوطه‌وری در آب، نفوذ ریزگردها و شوک حرارتی.',
        'issuer'   => 'آزمایشگاه همکار سازمان ملی استاندارد ایران',
        'year'     => '۱۴۰۱',
    ],
    [
        'image'    => '',
        'category' => 'شناسه رسمی و صادرات',
        'code'     => 'GS1-62604918',
        'title'    => 'گواهی عضویت و کدگذاری بین‌المللی کالا (GS1 / ایران‌کد)',
        'desc'     => 'ثبت رسمی تمامی محصولات تولیدی با کدهای بین‌المللی GTIN، کد ملی کالا، HS و ISIC جهت عرضه در سامانه تدارکات الکترونیکی دولت (ستاد) و صادرات.',
        'issuer'   => 'مرکز ملی شماره‌گذاری کالا و خدمات ایران',
        'year'     => '۱۳۹۹',
    ],
    [
        'image'    => '',
        'category' => 'افتخارات اجرایی',
        'code'     => 'HON-1403-ESF',
        'title'    => 'لوح تقدیر مجری برتر پروژه‌های زیباسازی و نورپردازی شهری',
        'desc'     => 'تقدیر به‌پاس طراحی، ساخت و اجرای به موقع بیش از ۸۵۰ پروژه شاخص میدانگاهی، تونل نوری و نورپردازی پل در استان‌های اصفهان، البرز، خوزستان، خراسان و قم.',
        'issuer'   => 'سازمان‌های زیباسازی شهرداری‌های کشور',
        'year'     => '۱۴۰۲ و ۱۴۰۳',
    ],
    [
        'image'    => '',
        'category' => 'ثبت اختراع و طرح صنعتی',
        'code'     => 'PAT-1400-39104',
        'title'    => 'گواهی ثبت طرح صنعتی قاب نگهدارنده ضدسرقت پیکسل (PLT)',
        'desc'     => 'طراحی انحصاری ریل و قاب نگهدارنده PLT جهت نصب سریع، منظم و ضدسرقت پوینت لایت‌های پیکسلی در تونل‌های نوری و نماهای شهری.',
        'issuer'   => 'مرکز مالکیت معنوی قوه قضائیه',
        'year'     => '۱۴۰۰',
    ],
];

$items = es_opt('licenses_items', $defaultItems);
if (!is_array($items) || empty($items)) {
    $items = $defaultItems;
}
?>
<section class="mx-auto max-w-[1300px] px-5 pt-12 lg:px-8">
    <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
        <?php foreach (array_values($items) as $idx => $item) :
            $imgRaw = $item['image'] ?? '';
            $imgId  = (is_numeric($imgRaw) && (int) $imgRaw > 0) ? (int) $imgRaw : 0;
            $imgUrl = '';
            if ($imgId > 0) {
                $imgUrl = (string) wp_get_attachment_image_url($imgId, 'large');
            } elseif (is_string($imgRaw) && trim($imgRaw) !== '') {
                $imgUrl = trim($imgRaw);
            }

            $category = (string) ($item['category'] ?? '');
            $code     = (string) ($item['code'] ?? '');
            $title    = (string) ($item['title'] ?? '');
            $desc     = (string) ($item['desc'] ?? '');
            $issuer   = (string) ($item['issuer'] ?? '');
            $year     = (string) ($item['year'] ?? '');
            $delay    = 0.04 + (($idx % 3) * 0.06);
            ?>
            <div custom="<?php echo esc_attr((string) $delay); ?>">
                <article class="card-light flex h-full flex-col justify-between rounded-[1.75rem] border border-slate-200/80 bg-white p-6 transition-all hover:border-emerald-300">
                    <div>
                        <?php if ($imgUrl !== '') : ?>
                            <button type="button"
                                    data-license-zoom="<?php echo esc_url($imgUrl); ?>"
                                    data-license-title="<?php echo esc_attr($title); ?>"
                                    class="group relative mb-5 block w-full overflow-hidden rounded-2xl border border-slate-200/80 bg-slate-50/70 p-2 text-right transition-all hover:border-emerald-300 hover:shadow-md cursor-pointer"
                                    aria-label="<?php echo esc_attr(sprintf(__('بزرگ‌نمایی تصویر %s', 'erfansanat'), $title)); ?>">
                                <div class="relative overflow-hidden rounded-xl bg-white">
                                    <?php
                                    if (function_exists('es_render_image')) {
                                        echo es_render_image($imgId, $imgUrl, 'large', [
                                            'alt'      => $title,
                                            'class'    => 'h-52 w-full object-contain transition-transform duration-300 group-hover:scale-[1.03]',
                                            'loading'  => 'lazy',
                                            'decoding' => 'async',
                                        ]);
                                    } else {
                                    ?>
                                        <img src="<?php echo esc_url($imgUrl); ?>" alt="<?php echo esc_attr($title); ?>" class="h-52 w-full object-contain transition-transform duration-300 group-hover:scale-[1.03]" loading="lazy" decoding="async"/>
                                    <?php } ?>
                                    <span class="absolute bottom-2.5 left-2.5 inline-flex items-center gap-1 rounded-lg bg-slate-950/75 px-2.5 py-1 text-[11px] font-bold text-white backdrop-blur-xs opacity-90 group-hover:bg-emerald-700 transition-colors">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"></circle><path d="m21 21-4.3-4.3"></path><path d="M11 8v6"></path><path d="M8 11h6"></path></svg>
                                        <span><?php esc_html_e('بزرگ‌نمایی', 'erfansanat'); ?></span>
                                    </span>
                                </div>
                            </button>
                        <?php endif; ?>

                        <div class="mb-4 flex items-center justify-between gap-2">
                            <?php if ($category !== '') : ?>
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-[11.5px] font-extrabold text-emerald-800">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-award h-3.5 w-3.5 text-emerald-600" aria-hidden="true"><path d="m15.477 12.89 1.515 8.526a.5.5 0 0 1-.81.47l-3.58-2.687a1 1 0 0 0-1.197 0l-3.586 2.686a.5.5 0 0 1-.81-.469l1.514-8.526"></path><circle cx="12" cy="8" r="6"></circle></svg>
                                    <?php echo esc_html($category); ?>
                                </span>
                            <?php endif; ?>
                            <?php if ($code !== '') : ?>
                                <span dir="ltr" class="rounded-lg bg-slate-100 px-2.5 py-1 font-mono text-[11px] font-bold text-slate-600"><?php echo esc_html($code); ?></span>
                            <?php endif; ?>
                        </div>

                        <h2 class="text-[16.5px] font-black leading-8 text-slate-900">
                            <?php echo esc_html($title); ?>
                        </h2>

                        <?php if ($desc !== '') : ?>
                            <p class="mt-3 text-[13.5px] leading-7 text-slate-600">
                                <?php echo esc_html($desc); ?>
                            </p>
                        <?php endif; ?>
                    </div>

                    <div class="mt-6 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-4 text-[12px] font-bold text-slate-500">
                        <span class="flex items-center gap-1.5 text-slate-700">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-file-check2 lucide-file-check-2 h-4 w-4 shrink-0 text-emerald-600" aria-hidden="true"><path d="M4 22h14a2 2 0 0 0 2-2V7l-5-5H6a2 2 0 0 0-2 2v4"></path><path d="M14 2v4a2 2 0 0 0 2 2h4"></path><path d="m3 15 2 2 4-4"></path></svg>
                            <span><?php echo esc_html($issuer); ?></span>
                        </span>
                        <?php if ($year !== '') : ?>
                            <span class="text-emerald-700"><?php echo esc_html($year); ?></span>
                        <?php endif; ?>
                    </div>
                </article>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- Lightweight Certificate Lightbox Modal -->
<div id="ese-license-lightbox" class="fixed inset-0 z-[120] hidden items-center justify-center bg-slate-950/85 p-4 backdrop-blur-sm" role="dialog" aria-modal="true" aria-labelledby="ese-license-lightbox-title">
    <div class="relative w-full max-w-3xl overflow-hidden rounded-3xl border border-white/15 bg-white shadow-2xl">
        <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-3.5">
            <h3 id="ese-license-lightbox-title" class="truncate text-sm font-black text-slate-900"></h3>
            <button type="button" id="ese-license-lightbox-close" class="grid h-8 w-8 shrink-0 place-items-center rounded-xl bg-slate-100 text-slate-700 hover:bg-rose-50 hover:text-rose-700 cursor-pointer" aria-label="<?php esc_attr_e('بستن', 'erfansanat'); ?>">✕</button>
        </div>
        <div class="flex max-h-[80vh] items-center justify-center bg-slate-50 p-4">
            <img id="ese-license-lightbox-img" src="" alt="" class="max-h-[72vh] w-auto rounded-xl object-contain shadow-sm"/>
        </div>
    </div>
</div>
<script>
(function(){
    var modal = document.getElementById('ese-license-lightbox');
    if (!modal) return;
    var imgEl = document.getElementById('ese-license-lightbox-img');
    var titleEl = document.getElementById('ese-license-lightbox-title');
    var closeBtn = document.getElementById('ese-license-lightbox-close');

    function closeModal() {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        imgEl.src = '';
    }

    document.querySelectorAll('[data-license-zoom]').forEach(function(btn){
        btn.addEventListener('click', function(){
            imgEl.src = btn.getAttribute('data-license-zoom') || '';
            var t = btn.getAttribute('data-license-title') || '';
            imgEl.alt = t;
            titleEl.textContent = t;
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        });
    });

    if (closeBtn) closeBtn.addEventListener('click', closeModal);
    modal.addEventListener('click', function(e){ if (e.target === modal) closeModal(); });
    document.addEventListener('keydown', function(e){ if (e.key === 'Escape' && !modal.classList.contains('hidden')) closeModal(); });
})();
</script>
