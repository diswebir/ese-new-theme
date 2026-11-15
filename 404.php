<?php
/**
 * 404 Not Found Template (404.php).
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

get_header();
?>

<main id="main-content" class="min-h-[70vh] flex items-center justify-center bg-slate-50/50 px-5 py-24 lg:py-32">
    <div class="max-w-lg w-full text-center space-y-6">

        <!-- 404 Graphic -->
        <div class="relative mx-auto w-36 h-36 flex items-center justify-center rounded-3xl bg-emerald-50 border border-emerald-100 shadow-sm">
            <span class="text-6xl font-black text-emerald-800 tracking-tighter">۴۰۴</span>
        </div>

        <div class="space-y-2">
            <h1 class="text-2xl font-black text-slate-900 sm:text-3xl">
                صفحه مورد نظر یافت نشد!
            </h1>
            <p class="text-xs text-slate-500 leading-6 max-w-sm mx-auto">
                متأسفانه آدرسی که وارد کرده‌اید وجود ندارد، حذف شده یا تغییر مکان داده است.
            </p>
        </div>

        <!-- Search Form -->
        <form role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>" class="relative max-w-sm mx-auto">
            <input type="text" name="s" placeholder="جستجوی محصول یا پروژه در عرفان صنعت..." class="w-full rounded-2xl border border-slate-200 bg-white py-3 pr-11 pl-4 text-xs font-bold text-slate-800 shadow-2xs focus:border-emerald-500 focus:outline-none" />
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="pointer-events-none absolute right-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
        </form>

        <!-- Action Links -->
        <div class="flex items-center justify-center gap-3 pt-2">
            <a href="<?php echo esc_url(home_url('/')); ?>" class="inline-flex items-center gap-2 rounded-2xl bg-gradient-to-l from-emerald-700 via-emerald-600 to-emerald-700 px-6 py-3.5 text-xs font-black text-white shadow-md transition-all hover:from-emerald-800 hover:to-emerald-800">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4"><path d="M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8"></path><path d="M3 10a2 2 0 0 1 .709-1.528l7-6a2 2 0 0 1 2.582 0l7 6A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path></svg>
                <span>بازگشت به صفحه اصلی</span>
            </a>

            <a href="<?php echo esc_url(function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/shop/')); ?>" class="inline-flex items-center gap-2 rounded-2xl border border-slate-200 bg-white px-5 py-3.5 text-xs font-black text-slate-700 hover:border-emerald-300 hover:bg-slate-50 transition-colors">
                <span>فروشگاه محصولات</span>
            </a>
        </div>

    </div>
</main>

<?php
get_footer();
