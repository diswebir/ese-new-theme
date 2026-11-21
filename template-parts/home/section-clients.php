<?php
/**
 * Home Section: section-clients
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;
?>
<section aria-label="مشتریان و سازمان‌های همکار عرفان صنعت" class="mx-auto max-w-[1300px] px-4 py-12 sm:px-6 sm:py-16 lg:px-8"><div class="flex max-w-2xl flex-col gap-3 items-center text-center mx-auto"><div custom="0"><div class="inline-flex items-center gap-2 text-xs font-extrabold tracking-wide text-emerald-700 sm:text-[13px]"><span aria-hidden="true" class="h-3.5 w-1 rounded-full bg-emerald-600"></span><span><?php echo esc_html(function_exists('es_opt') ? es_opt('clients_kicker', 'شبکه گسترده کارفرمایان') : 'شبکه گسترده کارفرمایان'); ?></span></div></div><div custom="0.06"><h2 class="text-2xl font-black leading-[1.32] tracking-tight text-slate-900 [text-wrap:balance] sm:text-3xl lg:text-[2.25rem]"><?php echo wp_kses_post(function_exists('es_opt') ? es_opt('clients_title', 'مشتریان و سازمان‌های <span class="text-emerald-700">همکار عرفان صنعت</span>') : 'مشتریان و سازمان‌های <span class="text-emerald-700">همکار عرفان صنعت</span>'); ?></h2></div><div custom="0.12"><p class="text-sm leading-7 font-medium text-slate-600 sm:text-[15px] sm:leading-8"><?php echo esc_html(function_exists('es_opt') ? es_opt('clients_desc', 'افتخار همراهی با بیش از ۱۸۰ شهرداری، سازمان زیباسازی و پیمانکار عمرانی در سراسر کشور') : 'افتخار همراهی با بیش از ۱۸۰ شهرداری، سازمان زیباسازی و پیمانکار عمرانی در سراسر کشور'); ?></p></div></div><div class="mt-8 sm:mt-10 grid grid-cols-2 gap-3.5 sm:grid-cols-3 lg:grid-cols-6">        <!-- 01: Isfahan -->
        <div class="card-light flex flex-col items-start justify-between rounded-2xl p-4 text-right transition-all hover:border-emerald-300">
            <div class="flex w-full items-center justify-between">
                <span class="grid h-9 w-9 place-items-center rounded-xl border border-emerald-100 bg-emerald-50/70 text-emerald-700">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-landmark h-4.5 w-4.5"><path d="M10 18v-7"></path><path d="M11.12 2.198a2 2 0 0 1 1.76.006l7.866 3.847c.476.233.31.949-.22.949H3.474c-.53 0-.695-.716-.22-.949z"></path><path d="M14 18v-7"></path><path d="M18 18v-7"></path><path d="M3 22h18"></path><path d="M6 18v-7"></path></svg>
                </span>
                <span class="font-mono text-[11px] font-bold text-slate-400 tabular-nums">۰۱</span>
            </div>
            <div class="mt-3">
                <div class="text-xs sm:text-[13px] font-extrabold text-slate-900">شهرداری اصفهان</div>
                <div class="mt-0.5 line-clamp-1 text-[10.5px] font-medium text-slate-500">پروژه‌های تونل و المان نوری</div>
            </div>
        </div>

        <!-- 02: Shiraz -->
        <div class="card-light flex flex-col items-start justify-between rounded-2xl p-4 text-right transition-all hover:border-emerald-300">
            <div class="flex w-full items-center justify-between">
                <span class="grid h-9 w-9 place-items-center rounded-xl border border-emerald-100 bg-emerald-50/70 text-emerald-700">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-trees h-4.5 w-4.5"><path d="M10 10v.2A3 3 0 0 1 8.9 16H5a3 3 0 0 1-1-5.8V10a3 3 0 0 1 6 0Z"></path><path d="M7 16v6"></path><path d="M13 19v3"></path><path d="M12 19h8.3a1 1 0 0 0 .7-1.7L18 14h.3a1 1 0 0 0 .7-1.7L16 9h.2a1 1 0 0 0 .8-1.7L13 3l-4 4.3a1 1 0 0 0 .8 1.7h.2l-3 3.3a1 1 0 0 0 .7 1.7H10l-3 3.3a1 1 0 0 0 .7 1.7H12Z"></path></svg>
                </span>
                <span class="font-mono text-[11px] font-bold text-slate-400 tabular-nums">۰۲</span>
            </div>
            <div class="mt-3">
                <div class="text-xs sm:text-[13px] font-extrabold text-slate-900">شهرداری شیراز</div>
                <div class="mt-0.5 line-clamp-1 text-[10.5px] font-medium text-slate-500">نورپردازی بلوار و بوستان‌ها</div>
            </div>
        </div>

        <!-- 03: Mashhad -->
        <div class="card-light flex flex-col items-start justify-between rounded-2xl p-4 text-right transition-all hover:border-emerald-300">
            <div class="flex w-full items-center justify-between">
                <span class="grid h-9 w-9 place-items-center rounded-xl border border-emerald-100 bg-emerald-50/70 text-emerald-700">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-sparkles h-4.5 w-4.5"><path d="M11.017 2.814a1 1 0 0 1 1.966 0l1.051 5.558a2 2 0 0 0 1.594 1.594l5.558 1.051a1 1 0 0 1 0 1.966l-5.558 1.051a2 2 0 0 0-1.594 1.594l-1.051 5.558a1 1 0 0 1-1.966 0l-1.051-5.558a2 2 0 0 0-1.594-1.594l-5.558-1.051a1 1 0 0 1 0-1.966l5.558-1.051a2 2 0 0 0 1.594-1.594z"></path><path d="M20 2v4"></path><path d="M22 4h-4"></path><circle cx="4" cy="20" r="2"></circle></svg>
                </span>
                <span class="font-mono text-[11px] font-bold text-slate-400 tabular-nums">۰۳</span>
            </div>
            <div class="mt-3">
                <div class="text-xs sm:text-[13px] font-extrabold text-slate-900">شهرداری مشهد</div>
                <div class="mt-0.5 line-clamp-1 text-[10.5px] font-medium text-slate-500">درختان نوری و ریسه IP68</div>
            </div>
        </div>

        <!-- 04: Karaj -->
        <div class="card-light flex flex-col items-start justify-between rounded-2xl p-4 text-right transition-all hover:border-emerald-300">
            <div class="flex w-full items-center justify-between">
                <span class="grid h-9 w-9 place-items-center rounded-xl border border-emerald-100 bg-emerald-50/70 text-emerald-700">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-building-2 h-4.5 w-4.5"><path d="M6 22V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v18Z"></path><path d="M6 12H4a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h2"></path><path d="M18 9h2a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-2"></path><path d="M10 6h4"></path><path d="M10 10h4"></path><path d="M10 14h4"></path><path d="M10 18h4"></path></svg>
                </span>
                <span class="font-mono text-[11px] font-bold text-slate-400 tabular-nums">۰۴</span>
            </div>
            <div class="mt-3">
                <div class="text-xs sm:text-[13px] font-extrabold text-slate-900">شهرداری کرج</div>
                <div class="mt-0.5 line-clamp-1 text-[10.5px] font-medium text-slate-500">تامین تجهیزات روشنایی</div>
            </div>
        </div>

        <!-- 05: Ahvaz -->
        <div class="card-light flex flex-col items-start justify-between rounded-2xl p-4 text-right transition-all hover:border-emerald-300">
            <div class="flex w-full items-center justify-between">
                <span class="grid h-9 w-9 place-items-center rounded-xl border border-emerald-100 bg-emerald-50/70 text-emerald-700">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-waves h-4.5 w-4.5"><path d="M2 6c.6.5 1.2 1 2.5 1C7 7 7 5 9.5 5c2.6 0 2.4 2 5 2 2.5 0 2.5-2 5-2 1.3 0 1.9.5 2.5 1"></path><path d="M2 12c.6.5 1.2 1 2.5 1 2.5 0 2.5-2 5-2 2.6 0 2.4 2 5 2 2.5 0 2.5-2 5-2 1.3 0 1.9.5 2.5 1"></path><path d="M2 18c.6.5 1.2 1 2.5 1 2.5 0 2.5-2 5-2 2.6 0 2.4 2 5 2 2.5 0 2.5-2 5-2 1.3 0 1.9.5 2.5 1"></path></svg>
                </span>
                <span class="font-mono text-[11px] font-bold text-slate-400 tabular-nums">۰۵</span>
            </div>
            <div class="mt-3">
                <div class="text-xs sm:text-[13px] font-extrabold text-slate-900">شهرداری اهواز</div>
                <div class="mt-0.5 line-clamp-1 text-[10.5px] font-medium text-slate-500">پروژه‌های ساحلی و پل‌ها</div>
            </div>
        </div>

        <!-- 06: Yazd -->
        <div class="card-light flex flex-col items-start justify-between rounded-2xl p-4 text-right transition-all hover:border-emerald-300">
            <div class="flex w-full items-center justify-between">
                <span class="grid h-9 w-9 place-items-center rounded-xl border border-emerald-100 bg-emerald-50/70 text-emerald-700">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-sun h-4.5 w-4.5"><circle cx="12" cy="12" r="4"></circle><path d="M12 2v2"></path><path d="M12 20v2"></path><path d="m4.93 4.93 1.41 1.41"></path><path d="m17.66 17.66 1.41 1.41"></path><path d="M2 12h2"></path><path d="M20 12h2"></path><path d="m6.34 17.66-1.41 1.41"></path><path d="m19.07 4.93-1.41 1.41"></path></svg>
                </span>
                <span class="font-mono text-[11px] font-bold text-slate-400 tabular-nums">۰۶</span>
            </div>
            <div class="mt-3">
                <div class="text-xs sm:text-[13px] font-extrabold text-slate-900">شهرداری یزد</div>
                <div class="mt-0.5 line-clamp-1 text-[10.5px] font-medium text-slate-500">المان‌های نوری بافت تاریخی</div>
            </div>
        </div>

        <!-- 07: Tabriz -->
        <div class="card-light flex flex-col items-start justify-between rounded-2xl p-4 text-right transition-all hover:border-emerald-300">
            <div class="flex w-full items-center justify-between">
                <span class="grid h-9 w-9 place-items-center rounded-xl border border-emerald-100 bg-emerald-50/70 text-emerald-700">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-shield-check h-4.5 w-4.5"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"></path><path d="m9 12 2 2 4-4"></path></svg>
                </span>
                <span class="font-mono text-[11px] font-bold text-slate-400 tabular-nums">۰۷</span>
            </div>
            <div class="mt-3">
                <div class="text-xs sm:text-[13px] font-extrabold text-slate-900">شهرداری تبریز</div>
                <div class="mt-0.5 line-clamp-1 text-[10.5px] font-medium text-slate-500">سازه‌های نوری مقاوم به سرما</div>
            </div>
        </div>

        <!-- 08: Setad Gov -->
        <div class="card-light flex flex-col items-start justify-between rounded-2xl p-4 text-right transition-all hover:border-emerald-300">
            <div class="flex w-full items-center justify-between">
                <span class="grid h-9 w-9 place-items-center rounded-xl border border-emerald-100 bg-emerald-50/70 text-emerald-700">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-file-badge-2 h-4.5 w-4.5"><path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"></path><polyline points="14 2 14 8 20 8"></polyline><path d="M12 18v-4"></path><path d="m9 15 3-3 3 3"></path></svg>
                </span>
                <span class="font-mono text-[11px] font-bold text-slate-400 tabular-nums">۰۸</span>
            </div>
            <div class="mt-3">
                <div class="text-xs sm:text-[13px] font-extrabold text-slate-900">سامانه ستاد دولت</div>
                <div class="mt-0.5 line-clamp-1 text-[10.5px] font-medium text-slate-500">تامین‌کننده رسمی ثبت‌شده</div>
            </div>
        </div>

        <!-- 09: GS1 Iran Code -->
        <div class="card-light flex flex-col items-start justify-between rounded-2xl p-4 text-right transition-all hover:border-emerald-300">
            <div class="flex w-full items-center justify-between">
                <span class="grid h-9 w-9 place-items-center rounded-xl border border-emerald-100 bg-emerald-50/70 text-emerald-700">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-barcode h-4.5 w-4.5"><path d="M3 5v14"></path><path d="M8 5v14"></path><path d="M12 5v14"></path><path d="M17 5v14"></path><path d="M21 5v14"></path></svg>
                </span>
                <span class="font-mono text-[11px] font-bold text-slate-400 tabular-nums">۰۹</span>
            </div>
            <div class="mt-3">
                <div class="text-xs sm:text-[13px] font-extrabold text-slate-900">مرکز ملی ایران‌کد</div>
                <div class="mt-0.5 line-clamp-1 text-[10.5px] font-medium text-slate-500">دارای کد ملی کالا GS1</div>
            </div>
        </div>

        <!-- 10: Varamin -->
        <div class="card-light flex flex-col items-start justify-between rounded-2xl p-4 text-right transition-all hover:border-emerald-300">
            <div class="flex w-full items-center justify-between">
                <span class="grid h-9 w-9 place-items-center rounded-xl border border-emerald-100 bg-emerald-50/70 text-emerald-700">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-columns-3 h-4.5 w-4.5"><rect width="18" height="18" x="3" y="3" rx="2"></rect><path d="M9 3v18"></path><path d="M15 3v18"></path></svg>
                </span>
                <span class="font-mono text-[11px] font-bold text-slate-400 tabular-nums">۱۰</span>
            </div>
            <div class="mt-3">
                <div class="text-xs sm:text-[13px] font-extrabold text-slate-900">شهرداری ورامین</div>
                <div class="mt-0.5 line-clamp-1 text-[10.5px] font-medium text-slate-500">لوسترهای ستون و بلوار</div>
            </div>
        </div>

        <!-- 11: Urmia -->
        <div class="card-light flex flex-col items-start justify-between rounded-2xl p-4 text-right transition-all hover:border-emerald-300">
            <div class="flex w-full items-center justify-between">
                <span class="grid h-9 w-9 place-items-center rounded-xl border border-emerald-100 bg-emerald-50/70 text-emerald-700">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-compass h-4.5 w-4.5"><circle cx="12" cy="12" r="10"></circle><polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"></polygon></svg>
                </span>
                <span class="font-mono text-[11px] font-bold text-slate-400 tabular-nums">۱۱</span>
            </div>
            <div class="mt-3">
                <div class="text-xs sm:text-[13px] font-extrabold text-slate-900">شهرداری ارومیه</div>
                <div class="mt-0.5 line-clamp-1 text-[10.5px] font-medium text-slate-500">نورپردازی پارک‌ها و معابر</div>
            </div>
        </div>

        <!-- 12: Urban Beautification -->
        <div class="card-light flex flex-col items-start justify-between rounded-2xl p-4 text-right transition-all hover:border-emerald-300">
            <div class="flex w-full items-center justify-between">
                <span class="grid h-9 w-9 place-items-center rounded-xl border border-emerald-100 bg-emerald-50/70 text-emerald-700">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-palette h-4.5 w-4.5"><circle cx="13.5" cy="6.5" r=".5" fill="currentColor"></circle><circle cx="17.5" cy="10.5" r=".5" fill="currentColor"></circle><circle cx="8.5" cy="7.5" r=".5" fill="currentColor"></circle><circle cx="6.5" cy="12.5" r=".5" fill="currentColor"></circle><path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10c.926 0 1.648-.746 1.648-1.688 0-.437-.18-.835-.437-1.125-.29-.289-.438-.652-.438-1.125a1.64 1.64 0 0 1 1.668-1.668h1.996c3.051 0 5.555-2.503 5.555-5.554C21.965 6.012 17.461 2 12 2z"></path></svg>
                </span>
                <span class="font-mono text-[11px] font-bold text-slate-400 tabular-nums">۱۲</span>
            </div>
            <div class="mt-3">
                <div class="text-xs sm:text-[13px] font-extrabold text-slate-900">سازمان زیباسازی</div>
                <div class="mt-0.5 line-clamp-1 text-[10.5px] font-medium text-slate-500">طراحی و ساخت المان حجمی</div>
            </div>
        </div></div></section>