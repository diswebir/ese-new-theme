const fs = require('fs');
let c = fs.readFileSync('template-parts/header/site-header.php', 'utf8');

// 1. Wrap topbar in es_is_on('topbar_enable', true)
const topbarBefore = '<div class="hidden border-b border-emerald-100/70 bg-emerald-50/55 text-[11px] text-slate-600 lg:block">';
const topbarAfter = '</div></div></div><div class="relative mx-auto flex max-w-[1300px] items-center justify-between gap-3 px-4 py-2.5 sm:px-5 lg:px-8">';

const topbarIdx1 = c.indexOf(topbarBefore);
const topbarIdx2 = c.indexOf(topbarAfter);

if (topbarIdx1 === -1 || topbarIdx2 === -1) {
    console.error('Could not locate topbar');
    process.exit(1);
}

const topbarContent = c.substring(topbarIdx1, topbarIdx2 + '</div></div></div>'.length);

const wrappedTopbar = `<?php if (function_exists('es_is_on') ? es_is_on('topbar_enable', true) : true) : ?>\n${topbarContent}\n<?php endif; ?>`;

c = c.substring(0, topbarIdx1) + wrappedTopbar + c.substring(topbarIdx2 + '</div></div></div>'.length);

// 2. Desktop branding
const brandBefore = '<a href="<?php echo esc_url(home_url(\'/\')); ?>" class="group flex shrink-0 items-center gap-2.5 whitespace-nowrap"><div class="grid h-9 w-9 place-items-center rounded-xl border border-emerald-200 bg-emerald-50/90 text-xs font-black tracking-tighter text-emerald-800 transition-colors group-hover:bg-emerald-700 group-hover:text-white sm:h-10 sm:w-10 sm:text-sm">ESE</div><div class="leading-tight"><div class="text-[14px] font-black tracking-tight text-slate-900 sm:text-[15px]">عرفان صنعت اصفهان</div><div class="text-[10px] font-semibold text-slate-500">نورپردازی شهری و المان‌های نوری</div></div></a>';

const dynamicDesktopBrand = `<a href="<?php echo esc_url(home_url('/')); ?>" class="group flex shrink-0 items-center gap-2.5 whitespace-nowrap">
<?php
$siteLogo = function_exists('es_opt') ? es_opt('logo_image', '') : '';
$logoW    = function_exists('es_opt') ? (int) es_opt('logo_width', 140) : 140;
if (!empty($siteLogo)) :
?>
    <img src="<?php echo esc_url($siteLogo); ?>" alt="<?php echo esc_attr(function_exists('es_opt') ? es_opt('site_title', 'عرفان صنعت اصفهان') : 'عرفان صنعت اصفهان'); ?>" class="h-auto object-contain" style="max-width:<?php echo $logoW > 0 ? $logoW : 140; ?>px;" />
<?php else : ?>
    <div class="grid h-9 w-9 place-items-center rounded-xl border border-emerald-200 bg-emerald-50/90 text-xs font-black tracking-tighter text-emerald-800 transition-colors group-hover:bg-emerald-700 group-hover:text-white sm:h-10 sm:w-10 sm:text-sm"><?php echo esc_html(function_exists('es_opt') ? es_opt('logo_text', 'ESE') : 'ESE'); ?></div>
    <div class="leading-tight">
        <div class="text-[14px] font-black tracking-tight text-slate-900 sm:text-[15px]"><?php echo esc_html(function_exists('es_opt') ? es_opt('site_title', 'عرفان صنعت اصفهان') : 'عرفان صنعت اصفهان'); ?></div>
        <div class="text-[10px] font-semibold text-slate-500"><?php echo esc_html(function_exists('es_opt') ? es_opt('site_tagline', 'نورپردازی شهری و المان‌های نوری') : 'نورپردازی شهری و المان‌های نوری'); ?></div>
    </div>
<?php endif; ?>
</a>`;

if (c.indexOf(brandBefore) === -1) {
    console.error('Could not locate desktop brand target');
    process.exit(1);
}
c = c.replace(brandBefore, dynamicDesktopBrand);

// 3. Mobile drawer branding
const mobileBrandBefore = '<div class="grid h-9 w-9 place-items-center rounded-xl border border-emerald-200 bg-emerald-50 text-xs font-black text-emerald-800">ESE</div><div><div class="text-sm font-black text-slate-900">عرفان صنعت اصفهان</div><div class="text-[10px] font-semibold text-emerald-700">شرکت دانش‌بنیان نورپردازی شهری</div></div></a>';

const dynamicMobileBrand = `<?php
$logoMob = function_exists('es_opt') ? (es_opt('logo_image_mobile', '') ?: es_opt('logo_image', '')) : '';
if (!empty($logoMob)) :
?>
    <img src="<?php echo esc_url($logoMob); ?>" alt="<?php echo esc_attr(function_exists('es_opt') ? es_opt('site_title', 'عرفان صنعت اصفهان') : 'عرفان صنعت اصفهان'); ?>" class="h-8 w-auto object-contain" />
<?php else : ?>
    <div class="grid h-9 w-9 place-items-center rounded-xl border border-emerald-200 bg-emerald-50 text-xs font-black text-emerald-800"><?php echo esc_html(function_exists('es_opt') ? es_opt('logo_text', 'ESE') : 'ESE'); ?></div>
<?php endif; ?>
<div><div class="text-sm font-black text-slate-900"><?php echo esc_html(function_exists('es_opt') ? es_opt('site_title', 'عرفان صنعت اصفهان') : 'عرفان صنعت اصفهان'); ?></div><div class="text-[10px] font-semibold text-emerald-700"><?php echo esc_html(function_exists('es_opt') ? es_opt('site_tagline', 'شرکت دانش‌بنیان نورپردازی شهری') : 'شرکت دانش‌بنیان نورپردازی شهری'); ?></div></div></a>`;

if (c.indexOf(mobileBrandBefore) === -1) {
    console.error('Could not locate mobile brand target');
    process.exit(1);
}
c = c.replace(mobileBrandBefore, dynamicMobileBrand);

// 4. Mobile drawer phone link
const phoneBefore = '<a href="tel:031-91091011" class="flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-700 py-2.5 text-xs font-black text-white shadow-sm"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-phone-call h-4 w-4" aria-hidden="true"><path d="M13 2a9 9 0 0 1 9 9"></path><path d="M13 6a5 5 0 0 1 5 5"></path><path d="M13.832 16.568a1 1 0 0 0 1.213-.303l.355-.465A2 2 0 0 1 17 15h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2A18 18 0 0 1 2 4a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3a2 2 0 0 1-.8 1.6l-.468.351a1 1 0 0 0-.292 1.233 14 14 0 0 0 6.392 6.384"></path></svg><span>تماس با کارخانه: ۰۳۱ - ۹۱۰۹۱۰۱۱</span></a>';

const dynamicPhone = `<?php
$factoryPhone = function_exists('es_opt') ? es_opt('phone_factory', '۰۳۱ - ۹۱۰۹۱۰۱۱') : '۰۳۱ - ۹۱۰۹۱۰۱۱';
$factoryPhoneClean = function_exists('es_clean_phone') ? es_clean_phone($factoryPhone) : '03191091011';
?>
<a href="tel:<?php echo esc_attr($factoryPhoneClean); ?>" class="flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-700 py-2.5 text-xs font-black text-white shadow-sm"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-phone-call h-4 w-4" aria-hidden="true"><path d="M13 2a9 9 0 0 1 9 9"></path><path d="M13 6a5 5 0 0 1 5 5"></path><path d="M13.832 16.568a1 1 0 0 0 1.213-.303l.355-.465A2 2 0 0 1 17 15h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2A18 18 0 0 1 2 4a2 2 0 0 1 2-2h3a2 2 0 0 1-.8 1.6l-.468.351a1 1 0 0 0-.292 1.233 14 14 0 0 0 6.392 6.384"></path></svg><span>تماس با کارخانه: <?php echo esc_html($factoryPhone); ?></span></a>`;

if (c.indexOf(phoneBefore) === -1) {
    console.error('Could not locate mobile drawer phone link');
    process.exit(1);
}
c = c.replace(phoneBefore, dynamicPhone);

fs.writeFileSync('template-parts/header/site-header.php', c, 'utf8');
console.log('Successfully updated site-header.php with BUG-UI-20 fixes!');
