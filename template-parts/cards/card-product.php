<?php
/**
 * Product Card Template Part.
 * Supports Style 1 (Industrial with IP rating) and Style 2 (Modern minimal single-line title with dynamic footer meta).
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

$productId = $args['id'] ?? get_the_ID();
$product   = function_exists('wc_get_product') ? wc_get_product($productId) : null;

$title     = $args['title'] ?? get_the_title($productId);
$permalink = $args['permalink'] ?? get_permalink($productId);
$imgUrl    = $args['image'] ?? (get_the_post_thumbnail_url($productId, 'large') ?: es_asset('images/light-tree.jpg'));

// Card style configuration
$cardStyle = $args['style'] ?? (function_exists('es_opt') ? es_opt('product_card_style', 'style-1') : 'style-1');
$isStyle2  = ($cardStyle === 'style-2');

// Meta keys
$subtitle  = $args['subtitle'] ?? get_post_meta($productId, 'zireonvan', true);
if (empty($subtitle)) {
    $subtitle = __('مدل‌های صنعتی و سفارشی', 'erfansanat');
}

// IP rating (Only in Style 1)
$ipRating = $args['ip'] ?? 'IP68';
if ($product) {
    $ipTerm = $product->get_attribute('pa_ip-rating');
    if ($ipTerm) {
        $ipRating = $ipTerm;
    }
}

// Footer text for Style 1
$footerText = $args['desc'] ?? __('تولید کارخانه با عایق‌بندی تزریق مستقیم پلیمری', 'erfansanat');

$isPurchasable = false;
$priceHtml = '';
if ($product) {
    $trueSale = get_post_meta($productId, 'true_sale', true);
    $isPurchasable = ($trueSale === '1' || $trueSale === 1 || $trueSale === 'yes') && $product->is_purchasable();
    if ($isPurchasable && $product->get_price()) {
        $priceHtml = $product->get_price_html();
    }
}

$colSpan = $args['col_span'] ?? '';
$customDelay = $args['delay'] ?? '0.04';
?>

<div class="<?php echo esc_attr($colSpan); ?>" custom="<?php echo esc_attr($customDelay); ?>">
    <a href="<?php echo esc_url($permalink); ?>" class="card-glow group relative flex h-full min-h-[260px] sm:min-h-[295px] flex-col justify-between overflow-hidden rounded-3xl border border-slate-200/80 bg-slate-950 <?php echo $isStyle2 ? 'p-3.5 sm:p-4 card-product--style-2' : 'p-5 sm:p-6 card-product--style-1'; ?> <?php echo $colSpan ? 'min-h-[320px] sm:min-h-[380px]' : ''; ?>">
        <img src="<?php echo esc_url($imgUrl); ?>" alt="<?php echo esc_attr($title); ?>" loading="lazy" class="absolute inset-0 h-full w-full object-cover transition-transform duration-700 ease-out group-hover:scale-105" />
        
        <?php if ($isStyle2) : ?>
            <!-- Style 2: Clear natural lighting overlay (top & middle transparent, bottom dark vignette for readability) -->
            <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-950/20 to-transparent"></div>
            
            <?php if ($isPurchasable) : ?>
                <div class="relative z-10 flex justify-end">
                    <span class="rounded-lg bg-emerald-600/95 px-2.5 py-1 text-[10.5px] font-extrabold text-white shadow-md backdrop-blur-xs"><?php esc_html_e('خرید آنلاین', 'erfansanat'); ?></span>
                </div>
            <?php else : ?>
                <div class="relative z-10"></div>
            <?php endif; ?>

            <!-- Style 2: Streamlined Frosted Glass Panel at Bottom (Compact with Arrow next to Title) -->
            <div class="relative z-10 mt-auto rounded-2xl border border-white/15 bg-slate-950/50 p-3 sm:p-3.5 backdrop-blur-md shadow-lg shadow-black/20 transition-all duration-300 group-hover:bg-slate-950/65 group-hover:border-white/25">
                <div class="es-card-title-row flex items-center justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11.5px] font-bold text-emerald-400"><?php echo esc_html($subtitle); ?></span>
                            <?php if ($priceHtml) : ?>
                                <span class="font-extrabold text-emerald-300 text-xs tabular-nums"><?php echo wp_kses_post($priceHtml); ?></span>
                            <?php endif; ?>
                        </div>
                        <h3 class="mt-0.5 text-base font-black tracking-tight text-white sm:text-lg truncate block whitespace-nowrap overflow-hidden text-ellipsis" title="<?php echo esc_attr($title); ?>">
                            <?php echo esc_html($title); ?>
                        </h3>
                    </div>
                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl border border-white/20 bg-white/10 text-white backdrop-blur-md transition-all duration-300 group-hover:scale-105 group-hover:border-emerald-400 group-hover:bg-emerald-600">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-up-left h-4 w-4" aria-hidden="true"><path d="M7 17V7h10"></path><path d="M17 17 7 7"></path></svg>
                    </span>
                </div>
            </div>

        <?php else : ?>
            <!-- Style 1: Industrial Card Layout with IP rating and top action -->
            <div class="absolute inset-0 bg-gradient-to-t from-slate-950/95 via-slate-950/45 to-slate-950/20"></div>
            
            <div class="relative z-10 flex items-center justify-between gap-2">
                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl border border-white/25 bg-slate-950/60 text-white backdrop-blur-md transition-colors duration-300 group-hover:border-emerald-400 group-hover:bg-emerald-600">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-up-left h-4 w-4" aria-hidden="true"><path d="M7 17V7h10"></path><path d="M17 17 7 7"></path></svg>
                </span>
                <div class="flex items-center gap-2 text-[11px] font-bold text-white/90">
                    <?php if ($isPurchasable) : ?>
                        <span class="rounded-lg bg-emerald-600/90 px-2.5 py-1 text-[10.5px] font-extrabold text-white backdrop-blur-xs"><?php esc_html_e('خرید آنلاین', 'erfansanat'); ?></span>
                    <?php endif; ?>
                    <?php if (!empty($ipRating)) : ?>
                        <span class="rounded-lg border border-white/20 bg-slate-950/60 px-2 py-0.5 font-mono text-[10.5px] font-bold text-emerald-300 backdrop-blur-xs"><?php echo esc_html($ipRating); ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="relative z-10 mt-auto pt-12">
                <div class="text-[11.5px] font-bold text-emerald-300"><?php echo esc_html($subtitle); ?></div>
                <h3 class="mt-1 text-lg font-black tracking-tight text-white sm:text-xl"><?php echo esc_html($title); ?></h3>
                <div class="mt-2.5 flex items-center justify-between gap-2 border-t border-white/15 pt-2.5 text-[11.5px] font-medium text-slate-300">
                    <span class="truncate" title="<?php echo esc_attr($footerText); ?>"><?php echo esc_html($footerText); ?></span>
                    <?php if ($priceHtml) : ?>
                        <span class="shrink-0 font-extrabold text-emerald-300 tabular-nums"><?php echo wp_kses_post($priceHtml); ?></span>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </a>
</div>
