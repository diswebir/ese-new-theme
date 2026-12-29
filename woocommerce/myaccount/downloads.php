<?php
/**
 * Downloads
 *
 * Shows downloads on the account page.
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/myaccount/downloads.php.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 7.8.0
 */

if (!defined('ABSPATH')) {
    exit;
}

$downloads     = (function_exists('WC') && WC()->customer) ? WC()->customer->get_downloadable_products() : [];
$has_downloads = (bool) $downloads;

do_action('woocommerce_before_account_downloads', $has_downloads);
?>

<div class="es-downloads-page space-y-6">

    <!-- Header -->
    <div class="flex items-center justify-between border-b border-slate-100 pb-4">
        <div class="flex items-center gap-2.5">
            <span class="grid h-9 w-9 place-items-center rounded-xl bg-teal-50 text-teal-700">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4.5 w-4.5"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
            </span>
            <div>
                <h2 class="text-base font-black text-slate-900 sm:text-lg"><?php esc_html_e('اسناد مهندسی و کاتالوگ‌های دانلودی', 'erfansanat'); ?></h2>
                <p class="text-xs text-slate-500"><?php esc_html_e('فایل‌های شبیه‌سازی نور (IES)، نقشه‌های نصب و کاتالوگ‌های اختصاصی محصولات', 'erfansanat'); ?></p>
            </div>
        </div>
    </div>

    <?php if ($has_downloads) : ?>
        <?php
        do_action('woocommerce_before_available_downloads');

        // WOO-13: suppress WooCommerce core's default <table> so only custom cards render,
        // while keeping `woocommerce_available_downloads` active for extensions.
        $downloadsTablePriority = function_exists('has_action')
            ? has_action('woocommerce_available_downloads', 'woocommerce_order_downloads_table')
            : false;
        if ($downloadsTablePriority !== false && function_exists('remove_action')) {
            remove_action('woocommerce_available_downloads', 'woocommerce_order_downloads_table', (int) $downloadsTablePriority);
        }
        do_action('woocommerce_available_downloads', $downloads);
        if ($downloadsTablePriority !== false && function_exists('add_action')) {
            add_action('woocommerce_available_downloads', 'woocommerce_order_downloads_table', (int) $downloadsTablePriority);
        }
        ?>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <?php foreach ($downloads as $download) :
                $downloadUrl  = $download['download_url'];
                $productName  = $download['product_name'];
                $fileName     = $download['download_name'];
                $downloadsRemaining = $download['downloads_remaining'];
                $accessExpires      = $download['access_expires'];

                // File type icon detection
                $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            ?>
                <div class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-xs transition-all hover:border-teal-300 hover:shadow-sm flex flex-col justify-between gap-4">
                    <div class="flex items-start gap-3.5">
                        <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-teal-50 text-teal-700">
                            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>
                        </span>
                        <div class="min-w-0">
                            <h3 class="text-sm font-black text-slate-900 truncate">
                                <?php echo esc_html($fileName); ?>
                            </h3>
                            <p class="text-xs text-slate-500 truncate mt-0.5">
                                <?php esc_html_e('مربوط به محصول:', 'erfansanat'); ?> <?php echo esc_html($productName); ?>
                            </p>
                            <div class="mt-2 flex flex-wrap gap-2 text-[11px] text-slate-500 font-medium">
                                <span><?php esc_html_e('دانلودهای باقیمانده:', 'erfansanat'); ?> <?php echo is_numeric($downloadsRemaining) ? esc_html((string)$downloadsRemaining) : esc_html__('نامحدود', 'erfansanat'); ?></span>
                                <?php
                                $expiresTs = !empty($accessExpires) ? strtotime((string) $accessExpires) : false;
                                if ($expiresTs !== false) :
                                ?>
                                    <span><?php esc_html_e('· انقضا:', 'erfansanat'); ?> <?php echo esc_html(date_i18n(get_option('date_format'), $expiresTs)); ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div>
                        <a href="<?php echo esc_url($downloadUrl); ?>" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-teal-600 px-4 py-2.5 text-xs font-black text-white transition-colors hover:bg-teal-700 shadow-sm">
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                            <span><?php esc_html_e('دریافت مستقیم فایل', 'erfansanat'); ?></span>
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php do_action('woocommerce_after_available_downloads'); ?>

    <?php else : ?>
        <div class="rounded-2xl border border-dashed border-slate-200 bg-slate-50/50 p-12 text-center">
            <span class="mx-auto mb-3 grid h-12 w-12 place-items-center rounded-2xl bg-white text-slate-400 border border-slate-200">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-6 w-6"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
            </span>
            <p class="text-xs font-bold text-slate-700"><?php esc_html_e('در حال حاضر سند یا فایلی برای دانلود در حساب شما فعال نیست.', 'erfansanat'); ?></p>
            <p class="text-[11px] text-slate-500 mt-1"><?php esc_html_e('با خرید تجهیزات نوری دارای اسناد دیجیتال یا دانلود کاتالوگ‌های عمومی، فایل‌ها در این بخش درج می‌گردند.', 'erfansanat'); ?></p>
            <div class="mt-5">
                <a href="<?php echo esc_url(function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/shop/')); ?>" class="inline-flex items-center gap-1.5 rounded-xl bg-teal-700 px-5 py-2.5 text-xs font-black text-white transition-colors hover:bg-teal-800 shadow-sm">
                    <span><?php esc_html_e('مشاهده محصولات و دانلود کاتالوگ', 'erfansanat'); ?></span>
                </a>
            </div>
        </div>
    <?php endif; ?>

</div>

<?php
do_action('woocommerce_after_account_downloads', $has_downloads);
?>
