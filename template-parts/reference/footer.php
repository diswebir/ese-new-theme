<?php
/** footer: adapted from static-mirror/index.html at main 3eca7ea. @package ErfanSanatPro */
defined('ABSPATH') || exit;
?>
<footer class="relative overflow-hidden border-t border-emerald-100 bg-white">
<div class="pointer-events-none absolute inset-0 grid-Floor opacity-50">
</div>
<div class="pointer-events-none absolute -top-40 right-1/3 h-80 w-80 rounded-full bg-emerald-400/10 blur-[130px]">
</div>
<div class="relative mx-auto max-w-[1300px] px-5 pt-20 pb-10 lg:px-8">
<div class="grid gap-10 pb-14 md:grid-cols-2 lg:grid-cols-12">
<div class="space-y-4 lg:col-span-4">
<div class="flex items-center gap-3">
<div class="grid h-11 w-11 place-items-center rounded-xl border border-emerald-200 bg-emerald-50">
<span class="text-sm font-black text-emerald-700"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_footer_1')); ?></span>
</div>
<div>
<div class="text-base font-extrabold text-slate-900"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_footer_2')); ?></div>
<div class="text-xs text-emerald-700"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_footer_3')); ?></div>
</div>
</div>
<p class="text-[13px] leading-7 text-slate-600"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_footer_4')); ?></p>
<div class="flex flex-wrap gap-2 pt-1 text-[11px] font-bold text-emerald-800">
<span class="rounded-full bg-emerald-50 px-3 py-1"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_footer_5')); ?></span>
<span class="rounded-full bg-emerald-50 px-3 py-1"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_footer_6')); ?></span>
<span class="rounded-full bg-emerald-50 px-3 py-1"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_footer_7')); ?></span>
<span class="rounded-full bg-emerald-50 px-3 py-1"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_footer_8')); ?></span>
</div>
</div>
<div class="lg:col-span-2">
<h3 class="mb-4 text-sm font-extrabold text-slate-900"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_footer_9')); ?></h3>
<?php if (has_nav_menu(\ErfanSanat\Theme\Core\Setup::MENU_LANDING)) { wp_nav_menu(array('theme_location' => \ErfanSanat\Theme\Core\Setup::MENU_LANDING, 'container' => false, 'menu_class' => 'es-menu es-menu--reference-footer', 'depth' => 2, 'fallback_cb' => false)); } else { ?><ul class="space-y-2.5 text-[13px] text-slate-600">
<li>
<a href="<?php echo esc_url(\ErfanSanat\Theme\Admin\Settings::link('ref_footer_35')); ?>" class="transition-colors hover:text-emerald-700"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_footer_10')); ?></a>
</li>
<li>
<a href="<?php echo esc_url(\ErfanSanat\Theme\Admin\Settings::link('ref_footer_36')); ?>" class="transition-colors hover:text-emerald-700"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_footer_11')); ?></a>
</li>
<li>
<a href="<?php echo esc_url(\ErfanSanat\Theme\Admin\Settings::link('ref_footer_37')); ?>" class="transition-colors hover:text-emerald-700"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_footer_12')); ?></a>
</li>
<li>
<a href="<?php echo esc_url(\ErfanSanat\Theme\Admin\Settings::link('ref_footer_38')); ?>" class="transition-colors hover:text-emerald-700"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_footer_13')); ?></a>
</li>
<li>
<a href="<?php echo esc_url(\ErfanSanat\Theme\Admin\Settings::link('ref_footer_39')); ?>" class="transition-colors hover:text-emerald-700"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_footer_14')); ?></a>
</li>
<li>
<a href="<?php echo esc_url(\ErfanSanat\Theme\Admin\Settings::link('ref_footer_40')); ?>" class="transition-colors hover:text-emerald-700"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_footer_15')); ?></a>
</li>
<li>
<a href="<?php echo esc_url(\ErfanSanat\Theme\Admin\Settings::link('ref_footer_41')); ?>" class="transition-colors hover:text-emerald-700"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_footer_16')); ?></a>
</li>
<li>
<a href="<?php echo esc_url(\ErfanSanat\Theme\Admin\Settings::link('ref_footer_42')); ?>" class="transition-colors hover:text-emerald-700"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_footer_17')); ?></a>
</li>
</ul><?php } ?>
</div>
<div class="lg:col-span-3">
<h3 class="mb-4 text-sm font-extrabold text-slate-900"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_footer_18')); ?></h3>
<ul class="space-y-2.5 text-[13px] text-slate-600">
<li>
<a href="<?php echo esc_url(\ErfanSanat\Theme\Admin\Settings::link('ref_footer_43')); ?>" class="transition-colors hover:text-emerald-700"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_footer_19')); ?></a>
</li>
<li>
<a href="<?php echo esc_url(\ErfanSanat\Theme\Admin\Settings::link('ref_footer_44')); ?>" class="transition-colors hover:text-emerald-700"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_footer_20')); ?></a>
</li>
<li>
<a href="<?php echo esc_url(\ErfanSanat\Theme\Admin\Settings::link('ref_footer_45')); ?>" class="transition-colors hover:text-emerald-700"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_footer_21')); ?></a>
</li>
<li>
<a href="<?php echo esc_url(\ErfanSanat\Theme\Admin\Settings::link('ref_footer_46')); ?>" class="transition-colors hover:text-emerald-700"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_footer_22')); ?></a>
</li>
<li>
<a href="<?php echo esc_url(\ErfanSanat\Theme\Admin\Settings::link('ref_footer_47')); ?>" class="transition-colors hover:text-emerald-700"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_footer_23')); ?></a>
</li>
<li>
<a href="<?php echo esc_url(\ErfanSanat\Theme\Admin\Settings::link('ref_footer_48')); ?>" class="transition-colors hover:text-emerald-700"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_footer_24')); ?></a>
</li>
<li>
<a href="<?php echo esc_url(\ErfanSanat\Theme\Admin\Settings::link('ref_footer_49')); ?>" class="transition-colors hover:text-emerald-700"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_footer_25')); ?></a>
</li>
<li>
<a href="<?php echo esc_url(\ErfanSanat\Theme\Admin\Settings::link('ref_footer_50')); ?>" class="transition-colors hover:text-emerald-700"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_footer_26')); ?></a>
</li>
</ul>
</div>
<div class="space-y-3 text-[13px] text-slate-600 lg:col-span-3">
<h3 class="mb-4 text-sm font-extrabold text-slate-900"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_footer_27')); ?></h3>
<div class="flex items-start gap-2.5">
<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-map-pin mt-1 h-4 w-4 shrink-0 text-emerald-600" aria-hidden="true">
<path d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0">
</path>
<circle cx="12" cy="10" r="3">
</circle>
</svg>
<span class="leading-6"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_footer_28')); ?></span>
</div>
<div class="flex items-center gap-2.5">
<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-phone h-4 w-4 shrink-0 text-emerald-600" aria-hidden="true">
<path d="M13.832 16.568a1 1 0 0 0 1.213-.303l.355-.465A2 2 0 0 1 17 15h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2A18 18 0 0 1 2 4a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3a2 2 0 0 1-.8 1.6l-.468.351a1 1 0 0 0-.292 1.233 14 14 0 0 0 6.392 6.384">
</path>
</svg>
<a href="<?php echo esc_url(\ErfanSanat\Theme\Admin\Settings::link('ref_footer_address_1')); ?>" class="font-bold text-slate-800 hover:text-emerald-700"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_footer_29')); ?></a>
</div>
<div class="flex items-center gap-2.5">
<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-phone h-4 w-4 shrink-0 text-emerald-600" aria-hidden="true">
<path d="M13.832 16.568a1 1 0 0 0 1.213-.303l.355-.465A2 2 0 0 1 17 15h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2A18 18 0 0 1 2 4a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3a2 2 0 0 1-.8 1.6l-.468.351a1 1 0 0 0-.292 1.233 14 14 0 0 0 6.392 6.384">
</path>
</svg>
<a href="<?php echo esc_url(\ErfanSanat\Theme\Admin\Settings::link('ref_footer_address_2')); ?>" class="hover:text-emerald-700"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_footer_30')); ?></a>
</div>
<div class="flex items-center gap-2.5">
<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-mail h-4 w-4 shrink-0 text-emerald-600" aria-hidden="true">
<path d="m22 7-8.991 5.727a2 2 0 0 1-2.009 0L2 7">
</path>
<rect x="2" y="4" width="20" height="16" rx="2">
</rect>
</svg>
<a href="<?php echo esc_url(\ErfanSanat\Theme\Admin\Settings::link('ref_footer_address_3')); ?>" class="hover:text-emerald-700"><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_footer_31')); ?></a>
</div>
<div class="flex items-center gap-2.5">
<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-clock h-4 w-4 shrink-0 text-emerald-600" aria-hidden="true">
<path d="M12 6v6l4 2">
</path>
<circle cx="12" cy="12" r="10">
</circle>
</svg>
<span><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_footer_32')); ?></span>
</div>
</div>
</div>
<div class="flex flex-col items-center justify-between gap-4 border-t border-slate-200 pt-6 text-xs text-slate-500 sm:flex-row">
<div><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_footer_33')); ?></div>
<button type="button" data-scroll-top="true" class="flex items-center gap-2 rounded-full border border-emerald-200 bg-emerald-50 px-4 py-2 text-emerald-800 transition-colors hover:bg-emerald-100 cursor-pointer">
<span><?php echo esc_html(\ErfanSanat\Theme\Admin\Settings::get('ref_footer_34')); ?></span>
<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-up h-3.5 w-3.5" aria-hidden="true">
<path d="m5 12 7-7 7 7">
</path>
<path d="M12 19V5">
</path>
</svg>
</button>
</div>
</div>
</footer>
