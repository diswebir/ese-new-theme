<?php
/** history: adapted from static-mirror/index.html at main 3eca7ea. @package ErfanSanatPro */
defined('ABSPATH') || exit;
?>
<section data-history-scroll-track="true" data-history-total="6" aria-label="<?php echo esc_attr(\ErfanSanat\Theme\Admin\Settings::get('ref_history_1')); ?>" class="relative mx-auto max-w-[1300px] px-4 py-12 sm:px-6 sm:py-16 lg:px-8">
<div class="flex max-w-2xl flex-col gap-3 items-center text-center mx-auto">
<div>
<div class="inline-flex items-center gap-2 text-xs font-extrabold tracking-wide text-emerald-700 sm:text-[13px]">
<span aria-hidden="true" class="h-3.5 w-1 rounded-full bg-emerald-600">
</span>
<span><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_2')); ?></span>
</div>
</div>
<div>
<h2 class="text-2xl font-black leading-[1.32] tracking-tight text-slate-900 [text-wrap:balance] sm:text-3xl lg:text-[2.25rem]"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_3')); ?> <span class="text-emerald-700"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_4')); ?></span>
</h2>
</div>
<div>
<p class="text-sm leading-7 font-medium text-slate-600 sm:text-[15px] sm:leading-8"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_5')); ?></p>
</div>
</div>
<div data-history-stage="true" class="mt-8">
<div class="rounded-3xl border border-slate-200/85 bg-white p-3.5 shadow-sm sm:p-5">
<div class="mb-3.5 flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-3">
<div class="flex items-center gap-2 text-xs font-extrabold text-slate-700">
<span class="h-2.5 w-2.5 rounded-full bg-emerald-600">
</span>
<span><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_6')); ?></span>
<span class="text-slate-300"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_7')); ?></span>
<span data-history-step-label="true" class="font-black text-emerald-700 tabular-nums"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_8')); ?></span>
</div>
<div class="flex items-center gap-3">
<span class="hidden text-[11px] font-bold text-slate-400 sm:inline"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_9')); ?></span>
<div class="h-2 w-32 overflow-hidden rounded-full bg-slate-100 sm:w-44">
<div data-history-progress-bar="true" style="width:17%" class="h-full rounded-full bg-gradient-to-l from-emerald-500 to-emerald-700 transition-all duration-300">
</div>
</div>
</div>
</div>
<div class="grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-6" role="tablist" aria-label="<?php echo esc_attr(\ErfanSanat\Theme\Admin\Settings::get('ref_history_10')); ?>">
<button type="button" role="tab" aria-selected="true" data-home2-history-btn="0" class="group flex flex-col items-start justify-between rounded-2xl border px-3.5 py-2.5 text-right transition-all cursor-pointer border-emerald-700 bg-emerald-700 text-white shadow-sm">
<div class="flex w-full items-center justify-between gap-1.5">
<span class="text-sm sm:text-base font-black tabular-nums"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_11')); ?></span>
<span class="inline-flex h-5 w-5 items-center justify-center rounded-full text-[10px] font-black tabular-nums bg-white/20 text-white"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_12')); ?></span>
</div>
<span class="mt-1 line-clamp-1 text-[10.5px] font-bold text-emerald-100"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_13')); ?></span>
</button>
<button type="button" role="tab" aria-selected="false" data-home2-history-btn="1" class="group flex flex-col items-start justify-between rounded-2xl border px-3.5 py-2.5 text-right transition-all cursor-pointer border-slate-200/75 bg-[#f6f8f7] text-slate-700 hover:border-emerald-200 hover:bg-white">
<div class="flex w-full items-center justify-between gap-1.5">
<span class="text-sm sm:text-base font-black tabular-nums"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_14')); ?></span>
<span class="inline-flex h-5 w-5 items-center justify-center rounded-full text-[10px] font-black tabular-nums bg-slate-200/80 text-slate-600"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_15')); ?></span>
</div>
<span class="mt-1 line-clamp-1 text-[10.5px] font-bold text-slate-500"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_16')); ?></span>
</button>
<button type="button" role="tab" aria-selected="false" data-home2-history-btn="2" class="group flex flex-col items-start justify-between rounded-2xl border px-3.5 py-2.5 text-right transition-all cursor-pointer border-slate-200/75 bg-[#f6f8f7] text-slate-700 hover:border-emerald-200 hover:bg-white">
<div class="flex w-full items-center justify-between gap-1.5">
<span class="text-sm sm:text-base font-black tabular-nums"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_17')); ?></span>
<span class="inline-flex h-5 w-5 items-center justify-center rounded-full text-[10px] font-black tabular-nums bg-slate-200/80 text-slate-600"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_18')); ?></span>
</div>
<span class="mt-1 line-clamp-1 text-[10.5px] font-bold text-slate-500"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_19')); ?></span>
</button>
<button type="button" role="tab" aria-selected="false" data-home2-history-btn="3" class="group flex flex-col items-start justify-between rounded-2xl border px-3.5 py-2.5 text-right transition-all cursor-pointer border-slate-200/75 bg-[#f6f8f7] text-slate-700 hover:border-emerald-200 hover:bg-white">
<div class="flex w-full items-center justify-between gap-1.5">
<span class="text-sm sm:text-base font-black tabular-nums"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_20')); ?></span>
<span class="inline-flex h-5 w-5 items-center justify-center rounded-full text-[10px] font-black tabular-nums bg-slate-200/80 text-slate-600"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_21')); ?></span>
</div>
<span class="mt-1 line-clamp-1 text-[10.5px] font-bold text-slate-500"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_22')); ?></span>
</button>
<button type="button" role="tab" aria-selected="false" data-home2-history-btn="4" class="group flex flex-col items-start justify-between rounded-2xl border px-3.5 py-2.5 text-right transition-all cursor-pointer border-slate-200/75 bg-[#f6f8f7] text-slate-700 hover:border-emerald-200 hover:bg-white">
<div class="flex w-full items-center justify-between gap-1.5">
<span class="text-sm sm:text-base font-black tabular-nums"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_23')); ?></span>
<span class="inline-flex h-5 w-5 items-center justify-center rounded-full text-[10px] font-black tabular-nums bg-slate-200/80 text-slate-600"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_24')); ?></span>
</div>
<span class="mt-1 line-clamp-1 text-[10.5px] font-bold text-slate-500"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_25')); ?></span>
</button>
<button type="button" role="tab" aria-selected="false" data-home2-history-btn="5" class="group flex flex-col items-start justify-between rounded-2xl border px-3.5 py-2.5 text-right transition-all cursor-pointer border-slate-200/75 bg-[#f6f8f7] text-slate-700 hover:border-emerald-200 hover:bg-white">
<div class="flex w-full items-center justify-between gap-1.5">
<span class="text-sm sm:text-base font-black tabular-nums"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_26')); ?></span>
<span class="inline-flex h-5 w-5 items-center justify-center rounded-full text-[10px] font-black tabular-nums bg-slate-200/80 text-slate-600"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_27')); ?></span>
</div>
<span class="mt-1 line-clamp-1 text-[10.5px] font-bold text-slate-500"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_28')); ?></span>
</button>
</div>
</div>
<div data-home2-history-panel="0" class="grid card-light mt-5 items-center gap-6 rounded-3xl p-6 sm:p-8 lg:grid-cols-12 lg:gap-10">
<div class="text-right lg:col-span-6">
<div class="flex flex-wrap items-center gap-2">
<span class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-50 px-3 py-1 text-xs font-black text-emerald-800 tabular-nums">
<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-award h-4 w-4 text-emerald-600" aria-hidden="true">
<path d="m15.477 12.89 1.515 8.526a.5.5 0 0 1-.81.47l-3.58-2.687a1 1 0 0 0-1.197 0l-3.586 2.686a.5.5 0 0 1-.81-.469l1.514-8.526">
</path>
<circle cx="12" cy="8" r="6">
</circle>
</svg>
<span><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_29')); ?></span>
</span>
<span class="rounded-xl border border-emerald-200/80 bg-white px-3 py-1 text-[11px] font-extrabold text-emerald-700"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_30')); ?></span>
</div>
<h3 class="mt-3.5 text-xl font-black text-slate-900 sm:text-2xl"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_31')); ?></h3>
<div class="mt-1.5 text-xs font-extrabold text-emerald-700 sm:text-[13px]"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_32')); ?></div>
<p class="mt-3.5 text-right text-xs leading-7 font-medium text-slate-600 sm:text-[13.5px] sm:leading-7"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_33')); ?></p>
<div class="mt-5 grid grid-cols-2 gap-3">
<div class="rounded-2xl border border-slate-200/80 bg-[#f6f8f7] px-4 py-3">
<div class="text-[11px] font-semibold text-slate-500"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_34')); ?></div>
<div class="mt-0.5 text-xs font-black text-slate-900 sm:text-sm"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_35')); ?></div>
</div>
<div class="rounded-2xl border border-slate-200/80 bg-[#f6f8f7] px-4 py-3">
<div class="text-[11px] font-semibold text-slate-500"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_36')); ?></div>
<div class="mt-0.5 text-xs font-black text-slate-900 sm:text-sm"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_37')); ?></div>
</div>
</div>
<div class="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">
<span class="text-xs font-extrabold text-slate-500 tabular-nums"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_38')); ?> <span class="text-emerald-700"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_39')); ?></span>
</span>
<div class="flex items-center gap-2">
<button type="button" data-home2-history-prev="true" aria-label="<?php echo esc_attr(\ErfanSanat\Theme\Admin\Settings::get('ref_history_40')); ?>" class="inline-flex items-center gap-1 rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-extrabold text-slate-700 transition-colors hover:border-emerald-400 hover:text-emerald-700 cursor-pointer">
<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-right h-3.5 w-3.5" aria-hidden="true">
<path d="M5 12h14">
</path>
<path d="m12 5 7 7-7 7">
</path>
</svg>
<span><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_41')); ?></span>
</button>
<button type="button" data-home2-history-next="true" aria-label="<?php echo esc_attr(\ErfanSanat\Theme\Admin\Settings::get('ref_history_42')); ?>" class="inline-flex items-center gap-1 rounded-xl bg-emerald-700 px-3 py-1.5 text-xs font-extrabold text-white transition-colors hover:bg-emerald-800 cursor-pointer">
<span><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_43')); ?></span>
<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-3.5 w-3.5" aria-hidden="true">
<path d="m12 19-7-7 7-7">
</path>
<path d="M19 12H5">
</path>
</svg>
</button>
</div>
</div>
</div>
<div class="lg:col-span-6">
<div class="grid grid-cols-12 gap-3.5">
<div class="relative col-span-7 h-60 overflow-hidden rounded-2xl bg-slate-900 sm:h-72">
<img src="<?php echo esc_url(\ErfanSanat\Theme\Admin\Settings::asset('ref_history_143')); ?>" alt="<?php echo esc_attr(\ErfanSanat\Theme\Admin\Settings::get('ref_history_44')); ?>" class="h-full w-full object-cover" loading="lazy">
<div class="absolute inset-0 bg-gradient-to-t from-slate-950/80 via-transparent to-transparent">
</div>
<div class="absolute right-3.5 bottom-3 text-[11px] font-bold text-white"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_45')); ?></div>
</div>
<div class="col-span-5 flex flex-col gap-3.5">
<div class="h-[113px] overflow-hidden rounded-2xl bg-slate-900 sm:h-[137px]">
<img src="<?php echo esc_url(\ErfanSanat\Theme\Admin\Settings::asset('ref_history_144')); ?>" alt="<?php echo esc_attr(\ErfanSanat\Theme\Admin\Settings::get('ref_history_46')); ?>" class="h-full w-full object-cover" loading="lazy">
</div>
<div class="h-[113px] overflow-hidden rounded-2xl bg-slate-900 sm:h-[137px]">
<img src="<?php echo esc_url(\ErfanSanat\Theme\Admin\Settings::asset('ref_history_145')); ?>" alt="<?php echo esc_attr(\ErfanSanat\Theme\Admin\Settings::get('ref_history_47')); ?>" class="h-full w-full object-cover" loading="lazy">
</div>
</div>
</div>
</div>
</div>
<div data-home2-history-panel="1" class="hidden card-light mt-5 items-center gap-6 rounded-3xl p-6 sm:p-8 lg:grid-cols-12 lg:gap-10">
<div class="text-right lg:col-span-6">
<div class="flex flex-wrap items-center gap-2">
<span class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-50 px-3 py-1 text-xs font-black text-emerald-800 tabular-nums">
<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-award h-4 w-4 text-emerald-600" aria-hidden="true">
<path d="m15.477 12.89 1.515 8.526a.5.5 0 0 1-.81.47l-3.58-2.687a1 1 0 0 0-1.197 0l-3.586 2.686a.5.5 0 0 1-.81-.469l1.514-8.526">
</path>
<circle cx="12" cy="8" r="6">
</circle>
</svg>
<span><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_48')); ?></span>
</span>
<span class="rounded-xl border border-emerald-200/80 bg-white px-3 py-1 text-[11px] font-extrabold text-emerald-700"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_49')); ?></span>
</div>
<h3 class="mt-3.5 text-xl font-black text-slate-900 sm:text-2xl"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_50')); ?></h3>
<div class="mt-1.5 text-xs font-extrabold text-emerald-700 sm:text-[13px]"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_51')); ?></div>
<p class="mt-3.5 text-right text-xs leading-7 font-medium text-slate-600 sm:text-[13.5px] sm:leading-7"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_52')); ?></p>
<div class="mt-5 grid grid-cols-2 gap-3">
<div class="rounded-2xl border border-slate-200/80 bg-[#f6f8f7] px-4 py-3">
<div class="text-[11px] font-semibold text-slate-500"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_53')); ?></div>
<div class="mt-0.5 text-xs font-black text-slate-900 sm:text-sm"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_54')); ?></div>
</div>
<div class="rounded-2xl border border-slate-200/80 bg-[#f6f8f7] px-4 py-3">
<div class="text-[11px] font-semibold text-slate-500"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_55')); ?></div>
<div class="mt-0.5 text-xs font-black text-slate-900 sm:text-sm"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_56')); ?></div>
</div>
</div>
<div class="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">
<span class="text-xs font-extrabold text-slate-500 tabular-nums"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_57')); ?> <span class="text-emerald-700"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_58')); ?></span>
</span>
<div class="flex items-center gap-2">
<button type="button" data-home2-history-prev="true" aria-label="<?php echo esc_attr(\ErfanSanat\Theme\Admin\Settings::get('ref_history_59')); ?>" class="inline-flex items-center gap-1 rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-extrabold text-slate-700 transition-colors hover:border-emerald-400 hover:text-emerald-700 cursor-pointer">
<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-right h-3.5 w-3.5" aria-hidden="true">
<path d="M5 12h14">
</path>
<path d="m12 5 7 7-7 7">
</path>
</svg>
<span><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_60')); ?></span>
</button>
<button type="button" data-home2-history-next="true" aria-label="<?php echo esc_attr(\ErfanSanat\Theme\Admin\Settings::get('ref_history_61')); ?>" class="inline-flex items-center gap-1 rounded-xl bg-emerald-700 px-3 py-1.5 text-xs font-extrabold text-white transition-colors hover:bg-emerald-800 cursor-pointer">
<span><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_62')); ?></span>
<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-3.5 w-3.5" aria-hidden="true">
<path d="m12 19-7-7 7-7">
</path>
<path d="M19 12H5">
</path>
</svg>
</button>
</div>
</div>
</div>
<div class="lg:col-span-6">
<div class="grid grid-cols-12 gap-3.5">
<div class="relative col-span-7 h-60 overflow-hidden rounded-2xl bg-slate-900 sm:h-72">
<img src="<?php echo esc_url(\ErfanSanat\Theme\Admin\Settings::asset('ref_history_146')); ?>" alt="<?php echo esc_attr(\ErfanSanat\Theme\Admin\Settings::get('ref_history_63')); ?>" class="h-full w-full object-cover" loading="lazy">
<div class="absolute inset-0 bg-gradient-to-t from-slate-950/80 via-transparent to-transparent">
</div>
<div class="absolute right-3.5 bottom-3 text-[11px] font-bold text-white"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_64')); ?></div>
</div>
<div class="col-span-5 flex flex-col gap-3.5">
<div class="h-[113px] overflow-hidden rounded-2xl bg-slate-900 sm:h-[137px]">
<img src="<?php echo esc_url(\ErfanSanat\Theme\Admin\Settings::asset('ref_history_147')); ?>" alt="<?php echo esc_attr(\ErfanSanat\Theme\Admin\Settings::get('ref_history_65')); ?>" class="h-full w-full object-cover" loading="lazy">
</div>
<div class="h-[113px] overflow-hidden rounded-2xl bg-slate-900 sm:h-[137px]">
<img src="<?php echo esc_url(\ErfanSanat\Theme\Admin\Settings::asset('ref_history_148')); ?>" alt="<?php echo esc_attr(\ErfanSanat\Theme\Admin\Settings::get('ref_history_66')); ?>" class="h-full w-full object-cover" loading="lazy">
</div>
</div>
</div>
</div>
</div>
<div data-home2-history-panel="2" class="hidden card-light mt-5 items-center gap-6 rounded-3xl p-6 sm:p-8 lg:grid-cols-12 lg:gap-10">
<div class="text-right lg:col-span-6">
<div class="flex flex-wrap items-center gap-2">
<span class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-50 px-3 py-1 text-xs font-black text-emerald-800 tabular-nums">
<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-award h-4 w-4 text-emerald-600" aria-hidden="true">
<path d="m15.477 12.89 1.515 8.526a.5.5 0 0 1-.81.47l-3.58-2.687a1 1 0 0 0-1.197 0l-3.586 2.686a.5.5 0 0 1-.81-.469l1.514-8.526">
</path>
<circle cx="12" cy="8" r="6">
</circle>
</svg>
<span><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_67')); ?></span>
</span>
<span class="rounded-xl border border-emerald-200/80 bg-white px-3 py-1 text-[11px] font-extrabold text-emerald-700"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_68')); ?></span>
</div>
<h3 class="mt-3.5 text-xl font-black text-slate-900 sm:text-2xl"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_69')); ?></h3>
<div class="mt-1.5 text-xs font-extrabold text-emerald-700 sm:text-[13px]"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_70')); ?></div>
<p class="mt-3.5 text-right text-xs leading-7 font-medium text-slate-600 sm:text-[13.5px] sm:leading-7"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_71')); ?></p>
<div class="mt-5 grid grid-cols-2 gap-3">
<div class="rounded-2xl border border-slate-200/80 bg-[#f6f8f7] px-4 py-3">
<div class="text-[11px] font-semibold text-slate-500"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_72')); ?></div>
<div class="mt-0.5 text-xs font-black text-slate-900 sm:text-sm"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_73')); ?></div>
</div>
<div class="rounded-2xl border border-slate-200/80 bg-[#f6f8f7] px-4 py-3">
<div class="text-[11px] font-semibold text-slate-500"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_74')); ?></div>
<div class="mt-0.5 text-xs font-black text-slate-900 sm:text-sm"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_75')); ?></div>
</div>
</div>
<div class="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">
<span class="text-xs font-extrabold text-slate-500 tabular-nums"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_76')); ?> <span class="text-emerald-700"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_77')); ?></span>
</span>
<div class="flex items-center gap-2">
<button type="button" data-home2-history-prev="true" aria-label="<?php echo esc_attr(\ErfanSanat\Theme\Admin\Settings::get('ref_history_78')); ?>" class="inline-flex items-center gap-1 rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-extrabold text-slate-700 transition-colors hover:border-emerald-400 hover:text-emerald-700 cursor-pointer">
<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-right h-3.5 w-3.5" aria-hidden="true">
<path d="M5 12h14">
</path>
<path d="m12 5 7 7-7 7">
</path>
</svg>
<span><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_79')); ?></span>
</button>
<button type="button" data-home2-history-next="true" aria-label="<?php echo esc_attr(\ErfanSanat\Theme\Admin\Settings::get('ref_history_80')); ?>" class="inline-flex items-center gap-1 rounded-xl bg-emerald-700 px-3 py-1.5 text-xs font-extrabold text-white transition-colors hover:bg-emerald-800 cursor-pointer">
<span><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_81')); ?></span>
<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-3.5 w-3.5" aria-hidden="true">
<path d="m12 19-7-7 7-7">
</path>
<path d="M19 12H5">
</path>
</svg>
</button>
</div>
</div>
</div>
<div class="lg:col-span-6">
<div class="grid grid-cols-12 gap-3.5">
<div class="relative col-span-7 h-60 overflow-hidden rounded-2xl bg-slate-900 sm:h-72">
<img src="<?php echo esc_url(\ErfanSanat\Theme\Admin\Settings::asset('ref_history_149')); ?>" alt="<?php echo esc_attr(\ErfanSanat\Theme\Admin\Settings::get('ref_history_82')); ?>" class="h-full w-full object-cover" loading="lazy">
<div class="absolute inset-0 bg-gradient-to-t from-slate-950/80 via-transparent to-transparent">
</div>
<div class="absolute right-3.5 bottom-3 text-[11px] font-bold text-white"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_83')); ?></div>
</div>
<div class="col-span-5 flex flex-col gap-3.5">
<div class="h-[113px] overflow-hidden rounded-2xl bg-slate-900 sm:h-[137px]">
<img src="<?php echo esc_url(\ErfanSanat\Theme\Admin\Settings::asset('ref_history_150')); ?>" alt="<?php echo esc_attr(\ErfanSanat\Theme\Admin\Settings::get('ref_history_84')); ?>" class="h-full w-full object-cover" loading="lazy">
</div>
<div class="h-[113px] overflow-hidden rounded-2xl bg-slate-900 sm:h-[137px]">
<img src="<?php echo esc_url(\ErfanSanat\Theme\Admin\Settings::asset('ref_history_151')); ?>" alt="<?php echo esc_attr(\ErfanSanat\Theme\Admin\Settings::get('ref_history_85')); ?>" class="h-full w-full object-cover" loading="lazy">
</div>
</div>
</div>
</div>
</div>
<div data-home2-history-panel="3" class="hidden card-light mt-5 items-center gap-6 rounded-3xl p-6 sm:p-8 lg:grid-cols-12 lg:gap-10">
<div class="text-right lg:col-span-6">
<div class="flex flex-wrap items-center gap-2">
<span class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-50 px-3 py-1 text-xs font-black text-emerald-800 tabular-nums">
<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-award h-4 w-4 text-emerald-600" aria-hidden="true">
<path d="m15.477 12.89 1.515 8.526a.5.5 0 0 1-.81.47l-3.58-2.687a1 1 0 0 0-1.197 0l-3.586 2.686a.5.5 0 0 1-.81-.469l1.514-8.526">
</path>
<circle cx="12" cy="8" r="6">
</circle>
</svg>
<span><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_86')); ?></span>
</span>
<span class="rounded-xl border border-emerald-200/80 bg-white px-3 py-1 text-[11px] font-extrabold text-emerald-700"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_87')); ?></span>
</div>
<h3 class="mt-3.5 text-xl font-black text-slate-900 sm:text-2xl"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_88')); ?></h3>
<div class="mt-1.5 text-xs font-extrabold text-emerald-700 sm:text-[13px]"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_89')); ?></div>
<p class="mt-3.5 text-right text-xs leading-7 font-medium text-slate-600 sm:text-[13.5px] sm:leading-7"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_90')); ?></p>
<div class="mt-5 grid grid-cols-2 gap-3">
<div class="rounded-2xl border border-slate-200/80 bg-[#f6f8f7] px-4 py-3">
<div class="text-[11px] font-semibold text-slate-500"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_91')); ?></div>
<div class="mt-0.5 text-xs font-black text-slate-900 sm:text-sm"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_92')); ?></div>
</div>
<div class="rounded-2xl border border-slate-200/80 bg-[#f6f8f7] px-4 py-3">
<div class="text-[11px] font-semibold text-slate-500"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_93')); ?></div>
<div class="mt-0.5 text-xs font-black text-slate-900 sm:text-sm"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_94')); ?></div>
</div>
</div>
<div class="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">
<span class="text-xs font-extrabold text-slate-500 tabular-nums"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_95')); ?> <span class="text-emerald-700"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_96')); ?></span>
</span>
<div class="flex items-center gap-2">
<button type="button" data-home2-history-prev="true" aria-label="<?php echo esc_attr(\ErfanSanat\Theme\Admin\Settings::get('ref_history_97')); ?>" class="inline-flex items-center gap-1 rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-extrabold text-slate-700 transition-colors hover:border-emerald-400 hover:text-emerald-700 cursor-pointer">
<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-right h-3.5 w-3.5" aria-hidden="true">
<path d="M5 12h14">
</path>
<path d="m12 5 7 7-7 7">
</path>
</svg>
<span><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_98')); ?></span>
</button>
<button type="button" data-home2-history-next="true" aria-label="<?php echo esc_attr(\ErfanSanat\Theme\Admin\Settings::get('ref_history_99')); ?>" class="inline-flex items-center gap-1 rounded-xl bg-emerald-700 px-3 py-1.5 text-xs font-extrabold text-white transition-colors hover:bg-emerald-800 cursor-pointer">
<span><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_100')); ?></span>
<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-3.5 w-3.5" aria-hidden="true">
<path d="m12 19-7-7 7-7">
</path>
<path d="M19 12H5">
</path>
</svg>
</button>
</div>
</div>
</div>
<div class="lg:col-span-6">
<div class="grid grid-cols-12 gap-3.5">
<div class="relative col-span-7 h-60 overflow-hidden rounded-2xl bg-slate-900 sm:h-72">
<img src="<?php echo esc_url(\ErfanSanat\Theme\Admin\Settings::asset('ref_history_152')); ?>" alt="<?php echo esc_attr(\ErfanSanat\Theme\Admin\Settings::get('ref_history_101')); ?>" class="h-full w-full object-cover" loading="lazy">
<div class="absolute inset-0 bg-gradient-to-t from-slate-950/80 via-transparent to-transparent">
</div>
<div class="absolute right-3.5 bottom-3 text-[11px] font-bold text-white"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_102')); ?></div>
</div>
<div class="col-span-5 flex flex-col gap-3.5">
<div class="h-[113px] overflow-hidden rounded-2xl bg-slate-900 sm:h-[137px]">
<img src="<?php echo esc_url(\ErfanSanat\Theme\Admin\Settings::asset('ref_history_153')); ?>" alt="<?php echo esc_attr(\ErfanSanat\Theme\Admin\Settings::get('ref_history_103')); ?>" class="h-full w-full object-cover" loading="lazy">
</div>
<div class="h-[113px] overflow-hidden rounded-2xl bg-slate-900 sm:h-[137px]">
<img src="<?php echo esc_url(\ErfanSanat\Theme\Admin\Settings::asset('ref_history_154')); ?>" alt="<?php echo esc_attr(\ErfanSanat\Theme\Admin\Settings::get('ref_history_104')); ?>" class="h-full w-full object-cover" loading="lazy">
</div>
</div>
</div>
</div>
</div>
<div data-home2-history-panel="4" class="hidden card-light mt-5 items-center gap-6 rounded-3xl p-6 sm:p-8 lg:grid-cols-12 lg:gap-10">
<div class="text-right lg:col-span-6">
<div class="flex flex-wrap items-center gap-2">
<span class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-50 px-3 py-1 text-xs font-black text-emerald-800 tabular-nums">
<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-award h-4 w-4 text-emerald-600" aria-hidden="true">
<path d="m15.477 12.89 1.515 8.526a.5.5 0 0 1-.81.47l-3.58-2.687a1 1 0 0 0-1.197 0l-3.586 2.686a.5.5 0 0 1-.81-.469l1.514-8.526">
</path>
<circle cx="12" cy="8" r="6">
</circle>
</svg>
<span><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_105')); ?></span>
</span>
<span class="rounded-xl border border-emerald-200/80 bg-white px-3 py-1 text-[11px] font-extrabold text-emerald-700"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_106')); ?></span>
</div>
<h3 class="mt-3.5 text-xl font-black text-slate-900 sm:text-2xl"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_107')); ?></h3>
<div class="mt-1.5 text-xs font-extrabold text-emerald-700 sm:text-[13px]"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_108')); ?></div>
<p class="mt-3.5 text-right text-xs leading-7 font-medium text-slate-600 sm:text-[13.5px] sm:leading-7"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_109')); ?></p>
<div class="mt-5 grid grid-cols-2 gap-3">
<div class="rounded-2xl border border-slate-200/80 bg-[#f6f8f7] px-4 py-3">
<div class="text-[11px] font-semibold text-slate-500"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_110')); ?></div>
<div class="mt-0.5 text-xs font-black text-slate-900 sm:text-sm"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_111')); ?></div>
</div>
<div class="rounded-2xl border border-slate-200/80 bg-[#f6f8f7] px-4 py-3">
<div class="text-[11px] font-semibold text-slate-500"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_112')); ?></div>
<div class="mt-0.5 text-xs font-black text-slate-900 sm:text-sm"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_113')); ?></div>
</div>
</div>
<div class="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">
<span class="text-xs font-extrabold text-slate-500 tabular-nums"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_114')); ?> <span class="text-emerald-700"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_115')); ?></span>
</span>
<div class="flex items-center gap-2">
<button type="button" data-home2-history-prev="true" aria-label="<?php echo esc_attr(\ErfanSanat\Theme\Admin\Settings::get('ref_history_116')); ?>" class="inline-flex items-center gap-1 rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-extrabold text-slate-700 transition-colors hover:border-emerald-400 hover:text-emerald-700 cursor-pointer">
<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-right h-3.5 w-3.5" aria-hidden="true">
<path d="M5 12h14">
</path>
<path d="m12 5 7 7-7 7">
</path>
</svg>
<span><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_117')); ?></span>
</button>
<button type="button" data-home2-history-next="true" aria-label="<?php echo esc_attr(\ErfanSanat\Theme\Admin\Settings::get('ref_history_118')); ?>" class="inline-flex items-center gap-1 rounded-xl bg-emerald-700 px-3 py-1.5 text-xs font-extrabold text-white transition-colors hover:bg-emerald-800 cursor-pointer">
<span><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_119')); ?></span>
<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-3.5 w-3.5" aria-hidden="true">
<path d="m12 19-7-7 7-7">
</path>
<path d="M19 12H5">
</path>
</svg>
</button>
</div>
</div>
</div>
<div class="lg:col-span-6">
<div class="grid grid-cols-12 gap-3.5">
<div class="relative col-span-7 h-60 overflow-hidden rounded-2xl bg-slate-900 sm:h-72">
<img src="<?php echo esc_url(\ErfanSanat\Theme\Admin\Settings::asset('ref_history_155')); ?>" alt="<?php echo esc_attr(\ErfanSanat\Theme\Admin\Settings::get('ref_history_120')); ?>" class="h-full w-full object-cover" loading="lazy">
<div class="absolute inset-0 bg-gradient-to-t from-slate-950/80 via-transparent to-transparent">
</div>
<div class="absolute right-3.5 bottom-3 text-[11px] font-bold text-white"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_121')); ?></div>
</div>
<div class="col-span-5 flex flex-col gap-3.5">
<div class="h-[113px] overflow-hidden rounded-2xl bg-slate-900 sm:h-[137px]">
<img src="<?php echo esc_url(\ErfanSanat\Theme\Admin\Settings::asset('ref_history_156')); ?>" alt="<?php echo esc_attr(\ErfanSanat\Theme\Admin\Settings::get('ref_history_122')); ?>" class="h-full w-full object-cover" loading="lazy">
</div>
<div class="h-[113px] overflow-hidden rounded-2xl bg-slate-900 sm:h-[137px]">
<img src="<?php echo esc_url(\ErfanSanat\Theme\Admin\Settings::asset('ref_history_157')); ?>" alt="<?php echo esc_attr(\ErfanSanat\Theme\Admin\Settings::get('ref_history_123')); ?>" class="h-full w-full object-cover" loading="lazy">
</div>
</div>
</div>
</div>
</div>
<div data-home2-history-panel="5" class="hidden card-light mt-5 items-center gap-6 rounded-3xl p-6 sm:p-8 lg:grid-cols-12 lg:gap-10">
<div class="text-right lg:col-span-6">
<div class="flex flex-wrap items-center gap-2">
<span class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-50 px-3 py-1 text-xs font-black text-emerald-800 tabular-nums">
<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-sun h-4 w-4 text-amber-500" aria-hidden="true">
<circle cx="12" cy="12" r="4">
</circle>
<path d="M12 2v2">
</path>
<path d="M12 20v2">
</path>
<path d="m4.93 4.93 1.41 1.41">
</path>
<path d="m17.66 17.66 1.41 1.41">
</path>
<path d="M2 12h2">
</path>
<path d="M20 12h2">
</path>
<path d="m6.34 17.66-1.41 1.41">
</path>
<path d="m19.07 4.93-1.41 1.41">
</path>
</svg>
<span><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_124')); ?></span>
</span>
<span class="rounded-xl border border-emerald-200/80 bg-white px-3 py-1 text-[11px] font-extrabold text-emerald-700"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_125')); ?></span>
</div>
<h3 class="mt-3.5 text-xl font-black text-slate-900 sm:text-2xl"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_126')); ?></h3>
<div class="mt-1.5 text-xs font-extrabold text-emerald-700 sm:text-[13px]"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_127')); ?></div>
<p class="mt-3.5 text-right text-xs leading-7 font-medium text-slate-600 sm:text-[13.5px] sm:leading-7"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_128')); ?></p>
<div class="mt-5 grid grid-cols-2 gap-3">
<div class="rounded-2xl border border-slate-200/80 bg-[#f6f8f7] px-4 py-3">
<div class="text-[11px] font-semibold text-slate-500"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_129')); ?></div>
<div class="mt-0.5 text-xs font-black text-slate-900 sm:text-sm"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_130')); ?></div>
</div>
<div class="rounded-2xl border border-slate-200/80 bg-[#f6f8f7] px-4 py-3">
<div class="text-[11px] font-semibold text-slate-500"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_131')); ?></div>
<div class="mt-0.5 text-xs font-black text-slate-900 sm:text-sm"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_132')); ?></div>
</div>
</div>
<div class="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">
<span class="text-xs font-extrabold text-slate-500 tabular-nums"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_133')); ?> <span class="text-emerald-700"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_134')); ?></span>
</span>
<div class="flex items-center gap-2">
<button type="button" data-home2-history-prev="true" aria-label="<?php echo esc_attr(\ErfanSanat\Theme\Admin\Settings::get('ref_history_135')); ?>" class="inline-flex items-center gap-1 rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-extrabold text-slate-700 transition-colors hover:border-emerald-400 hover:text-emerald-700 cursor-pointer">
<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-right h-3.5 w-3.5" aria-hidden="true">
<path d="M5 12h14">
</path>
<path d="m12 5 7 7-7 7">
</path>
</svg>
<span><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_136')); ?></span>
</button>
<button type="button" data-home2-history-next="true" aria-label="<?php echo esc_attr(\ErfanSanat\Theme\Admin\Settings::get('ref_history_137')); ?>" class="inline-flex items-center gap-1 rounded-xl bg-emerald-700 px-3 py-1.5 text-xs font-extrabold text-white transition-colors hover:bg-emerald-800 cursor-pointer">
<span><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_138')); ?></span>
<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-3.5 w-3.5" aria-hidden="true">
<path d="m12 19-7-7 7-7">
</path>
<path d="M19 12H5">
</path>
</svg>
</button>
</div>
</div>
</div>
<div class="lg:col-span-6">
<div class="grid grid-cols-12 gap-3.5">
<div class="relative col-span-7 h-60 overflow-hidden rounded-2xl bg-slate-900 sm:h-72">
<img src="<?php echo esc_url(\ErfanSanat\Theme\Admin\Settings::asset('ref_history_158')); ?>" alt="<?php echo esc_attr(\ErfanSanat\Theme\Admin\Settings::get('ref_history_139')); ?>" class="h-full w-full object-cover" loading="lazy">
<div class="absolute inset-0 bg-gradient-to-t from-slate-950/80 via-transparent to-transparent">
</div>
<div class="absolute right-3.5 bottom-3 text-[11px] font-bold text-white"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_history_140')); ?></div>
</div>
<div class="col-span-5 flex flex-col gap-3.5">
<div class="h-[113px] overflow-hidden rounded-2xl bg-slate-900 sm:h-[137px]">
<img src="<?php echo esc_url(\ErfanSanat\Theme\Admin\Settings::asset('ref_history_159')); ?>" alt="<?php echo esc_attr(\ErfanSanat\Theme\Admin\Settings::get('ref_history_141')); ?>" class="h-full w-full object-cover" loading="lazy">
</div>
<div class="h-[113px] overflow-hidden rounded-2xl bg-slate-900 sm:h-[137px]">
<img src="<?php echo esc_url(\ErfanSanat\Theme\Admin\Settings::asset('ref_history_160')); ?>" alt="<?php echo esc_attr(\ErfanSanat\Theme\Admin\Settings::get('ref_history_142')); ?>" class="h-full w-full object-cover" loading="lazy">
</div>
</div>
</div>
</div>
</div>
</div>
</section>
