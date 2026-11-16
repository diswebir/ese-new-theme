<?php
$headerPath = __DIR__ . '/../template-parts/header/site-header.php';
$content = file_get_contents($headerPath);

// 1. Locate search modal
$searchModalPos = strpos($content, '<div data-search-modal="true"');
$searchModalEnd = strpos($content, '</header>', $searchModalPos);

if ($searchModalPos !== false && $searchModalEnd !== false) {
    $newSearchModal = '<div data-search-modal="true" class="hidden border-t border-emerald-100 bg-white/98 py-5 shadow-2xl backdrop-blur-xl">
<div class="mx-auto max-w-[1300px] px-4 sm:px-5 lg:px-8">
    <div class="relative flex items-center">
        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-search pointer-events-none absolute right-4 h-5 w-5 text-emerald-600" aria-hidden="true"><path d="m21 21-4.34-4.34"></path><circle cx="11" cy="11" r="8"></circle></svg>
        <input type="search" data-global-search-input="true" placeholder="<?php echo esc_attr(es_opt(\'search_placeholder\', \'جستجوی سریع نام محصول یا شهر پروژه...\')); ?>" class="w-full rounded-2xl border border-emerald-200 bg-slate-50 py-3.5 pl-12 pr-12 text-sm font-bold text-slate-900 outline-none focus:border-emerald-500 focus:bg-white" value="" autocomplete="off"/>
        <div data-search-spinner="true" class="pointer-events-none absolute left-12 hidden h-5 w-5 animate-spin rounded-full border-2 border-emerald-600 border-t-transparent"></div>
        <button type="button" data-search-modal-close="true" class="absolute left-3 grid h-8 w-8 place-items-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700 cursor-pointer" aria-label="<?php esc_attr_e(\'بستن جستجو\', \'erfansanat\'); ?>">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-x h-4.5 w-4.5" aria-hidden="true"><path d="M18 6 6 18"></path><path d="m6 6 12 12"></path></svg>
        </button>
    </div>

    <!-- Live Search Hint & State -->
    <div data-search-hint="true" class="mt-3 text-xs font-semibold text-slate-500">
        <?php esc_html_e(\'برای جستجوی زنده، حداقل ۳ حرف تایپ کنید...\', \'erfansanat\'); ?>
    </div>

    <div data-search-results-wrapper="true" class="mt-4 grid gap-6 md:grid-cols-2">
        <div>
            <div class="mb-2 flex items-center justify-between text-xs font-extrabold text-slate-500">
                <span><?php esc_html_e(\'محصولات مرتبط\', \'erfansanat\'); ?></span>
                <a href="<?php echo esc_url(function_exists(\'wc_get_page_permalink\') ? wc_get_page_permalink(\'shop\') : home_url(\'/shop/\')); ?>" class="text-emerald-700 hover:underline"><?php esc_html_e(\'همه محصولات ←\', \'erfansanat\'); ?></a>
            </div>
            <div data-global-search-products="true" class="space-y-2">
                <div class="text-[11px] text-slate-400 py-3 text-center rounded-xl bg-slate-50/70"><?php esc_html_e(\'محصولی برای نمایش وجود ندارد\', \'erfansanat\'); ?></div>
            </div>
        </div>
        <div>
            <div class="mb-2 flex items-center justify-between text-xs font-extrabold text-slate-500">
                <span><?php esc_html_e(\'پروژه‌های اجراشده\', \'erfansanat\'); ?></span>
                <a href="<?php echo esc_url(get_post_type_archive_link(\'projects\') ?: home_url(\'/projects/\')); ?>" class="text-emerald-700 hover:underline"><?php esc_html_e(\'همه پروژه‌ها ←\', \'erfansanat\'); ?></a>
            </div>
            <div data-global-search-projects="true" class="space-y-2">
                <div class="text-[11px] text-slate-400 py-3 text-center rounded-xl bg-slate-50/70"><?php esc_html_e(\'پروژه‌ای برای نمایش وجود ندارد\', \'erfansanat\'); ?></div>
            </div>
        </div>
        <div data-search-no-results="true" class="hidden col-span-1 md:col-span-2 py-8 text-center text-xs font-black text-slate-500 rounded-2xl border border-dashed border-slate-200 bg-slate-50">
            <?php esc_html_e(\'هیچ نتیجه‌ای متناسب با جستجوی شما یافت نشد.\', \'erfansanat\'); ?>
        </div>
    </div>
</div>
</div>';

    $content = substr_replace($content, $newSearchModal, $searchModalPos, $searchModalEnd - $searchModalPos);
    echo "Replaced search modal successfully.\n";
} else {
    echo "Error: Search modal not found!\n";
}

// 2. Ensure cart modal is included at the end
if (strpos($content, "template-parts/header/cart-modal") === false) {
    $content .= "\n\n<?php get_template_part('template-parts/header/cart-modal'); ?>\n";
    echo "Appended cart-modal template part call.\n";
}

file_put_contents($headerPath, $content);
echo "Saved site-header.php successfully.\n";
