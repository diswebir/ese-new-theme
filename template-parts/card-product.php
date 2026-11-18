<?php
/**
 * Product card — static-mirror card-light skin, plus opt-in compact/editorial.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

use ErfanSanatPro\Core\Ux;
use ErfanSanatPro\Support\Meta;
use ErfanSanatPro\WooCommerce\Commerce;
use ErfanSanatPro\WooCommerce\ProductDisplay;

$id = isset($args['id']) ? absint($args['id']) : (int) get_the_ID();
if ($id <= 0) {
    return;
}

$permalink = get_permalink($id);
$title     = get_the_title($id);
$product   = function_exists('wc_get_product') ? wc_get_product($id) : null;
$sub       = esp_bool('shop.show_subtitle', true) ? (string) Meta::get($id, 'zireonvan') : '';
$en        = esp_bool('shop.card_show_english', true) ? (string) Meta::get($id, 'english_titl') : '';
$sku       = $product ? (string) $product->get_sku() : '';
$inStock   = $product ? $product->is_in_stock() : true;
$style     = Ux::cardStyle('shop');
$imgClass  = $style === 'compact'
    ? 'h-full w-full object-cover'
    : 'h-full w-full object-cover transition-transform duration-[1.2s] ease-[cubic-bezier(0.22,1,0.36,1)] group-hover:scale-110';
$thumb     = Ux::thumbnail($id, 'esp-card', $imgClass, $title);
$quick     = esp_bool('shop.quick_view', false);
$compare   = esp_bool('shop.compare', false);
$quote     = esp_bool('shop.catalog_mode', false) && esp_bool('shop.quote_catalog', false);
$purchase  = Commerce::isPurchase($id);
$newDays   = esp_int('shop.new_days', 0);
$isNew     = $newDays > 0 && (time() - (int) get_post_time('U', true, $id)) <= $newDays * DAY_IN_SECONDS;
$sale      = esp_bool('shop.sale_badge', true) && ProductDisplay::isSale($product, $id);

$badges = static function () use ($isNew, $sale, $purchase): void {
    if ($isNew) {
        echo '<span class="absolute right-3.5 top-3.5 rounded-full bg-slate-900 px-3 py-1 text-[10.5px] font-bold text-white">';
        esc_html_e('جدید', 'erfansanat-pro');
        echo '</span>';
    }
    if ($sale) {
        echo '<span class="absolute left-3.5 top-3.5 rounded-full bg-emerald-600 px-3 py-1 text-[10.5px] font-bold text-white shadow-lg shadow-emerald-600/25 backdrop-blur-md">';
        echo esc_html(esp_string('shop.sale_badge_text', __('فروش ویژه', 'erfansanat-pro')));
        echo '</span>';
    } elseif ($purchase && \ErfanSanatPro\WooCommerce\Commerce::globalMode() === 'mixed') {
        echo '<span class="absolute left-3.5 top-3.5 rounded-full bg-white/90 px-3 py-1 text-[10.5px] font-bold text-emerald-800 ring-1 ring-emerald-100">';
        esc_html_e('خرید آنلاین', 'erfansanat-pro');
        echo '</span>';
    }
};

$bodyBits = static function () use ($sku, $title, $en, $sub, $inStock, $product, $quote): void {
    if ($sku !== '' && esp_bool('shop.card_show_sku', false)) {
        echo '<div class="flex items-center justify-between text-[11px] font-bold text-slate-400">';
        echo '<span dir="ltr" class="font-mono text-slate-500">' . esc_html($sku) . '</span>';
        echo '</div>';
    }
    echo '<h3 class="text-[15px] font-extrabold leading-6 text-slate-900">' . esc_html($title) . '</h3>';
    if ($en !== '') {
        echo '<p dir="ltr" class="text-[11px] font-semibold text-slate-400">' . esc_html($en) . '</p>';
    }
    if ($sub !== '') {
        echo '<p class="line-clamp-2 text-[12.5px] leading-6 text-slate-500">' . esc_html($sub) . '</p>';
    }
    if (!$inStock) {
        echo '<p class="text-[12px] font-bold text-rose-600">' . esc_html(esp_string('shop.sold_out_text', __('ناموجود', 'erfansanat-pro'))) . '</p>';
    }
    if ($product && !esp_bool('shop.catalog_mode', false)) {
        echo '<div class="mt-auto pt-1 text-[15px] font-black text-emerald-800">';
        echo wp_kses_post($product->get_price_html());
        echo '</div>';
    }
    if ($quote) {
        $qtxt = esp_string('shop.inquiry_text', __('استعلام قیمت', 'erfansanat-pro'));
        echo '<div class="mt-auto pt-2"><span class="esp-btn esp-btn--primary">' . esc_html($qtxt !== '' ? $qtxt : __('استعلام قیمت', 'erfansanat-pro')) . '</span></div>';
    }
};

$tools = static function () use ($quick, $compare, $id): void {
    if (!$quick && !$compare) {
        return;
    }
    echo '<div class="esp-card-tools">';
    if ($quick) {
        echo '<button type="button" class="esp-card-tool" data-esp-qv-open="' . esc_attr((string) $id) . '">' . esc_html__('پیش‌نمایش', 'erfansanat-pro') . '</button>';
    }
    if ($compare) {
        echo '<button type="button" class="esp-card-tool" data-esp-compare-add="' . esc_attr((string) $id) . '">' . esc_html__('مقایسه', 'erfansanat-pro') . '</button>';
    }
    echo '</div>';
};

if ($style === 'compact') {
    ?>
<article class="esp-card-ui esp-card-ui--compact" data-esp-product="<?php echo esc_attr((string) $id); ?>">
    <a href="<?php echo esc_url((string) $permalink); ?>" class="esp-card-ui__link">
        <div class="esp-card-ui__media">
            <?php echo $thumb !== '' ? $thumb : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            <?php $badges(); ?>
        </div>
        <div class="esp-card-ui__body">
            <?php $bodyBits(); ?>
        </div>
    </a>
    <?php $tools(); ?>
</article>
    <?php
    return;
}

if ($style === 'editorial') {
    ?>
<article class="esp-card-ui esp-card-ui--editorial" data-esp-product="<?php echo esc_attr((string) $id); ?>">
    <a href="<?php echo esc_url((string) $permalink); ?>" class="esp-card-ui__link">
        <div class="esp-card-ui__media">
            <?php echo $thumb !== '' ? $thumb : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            <?php $badges(); ?>
        </div>
        <div class="esp-card-ui__body">
            <?php $bodyBits(); ?>
        </div>
    </a>
    <?php $tools(); ?>
</article>
    <?php
    return;
}
?>
<article data-esp-product="<?php echo esc_attr((string) $id); ?>">
    <a href="<?php echo esc_url((string) $permalink); ?>" class="card-light group flex h-full flex-col overflow-hidden rounded-[1.5rem]">
        <div class="relative h-52 overflow-hidden">
            <?php echo $thumb !== '' ? $thumb : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            <?php
            if ($isNew) :
                ?>
                <span class="absolute right-3.5 top-3.5 rounded-full bg-slate-900 px-3 py-1 text-[10.5px] font-bold text-white">
                    <?php esc_html_e('جدید', 'erfansanat-pro'); ?>
                </span>
            <?php endif; ?>
            <?php if ($sale) : ?>
                <span class="absolute left-3.5 top-3.5 rounded-full bg-emerald-600 px-3 py-1 text-[10.5px] font-bold text-white shadow-lg shadow-emerald-600/25 backdrop-blur-md">
                    <?php echo esc_html(esp_string('shop.sale_badge_text', __('فروش ویژه', 'erfansanat-pro'))); ?>
                </span>
            <?php endif; ?>
        </div>
        <div class="flex flex-1 flex-col gap-2.5 p-5">
            <?php if ($sku !== '' && esp_bool('shop.card_show_sku', false)) : ?>
                <div class="flex items-center justify-between text-[11px] font-bold text-slate-400">
                    <span dir="ltr" class="font-mono text-slate-500"><?php echo esc_html($sku); ?></span>
                </div>
            <?php endif; ?>
            <h3 class="text-[15px] font-extrabold leading-6 text-slate-900"><?php echo esc_html($title); ?></h3>
            <?php if ($en !== '') : ?>
                <p dir="ltr" class="text-[11px] font-semibold text-slate-400"><?php echo esc_html($en); ?></p>
            <?php endif; ?>
            <?php if ($sub !== '') : ?>
                <p class="line-clamp-2 text-[12.5px] leading-6 text-slate-500"><?php echo esc_html($sub); ?></p>
            <?php endif; ?>
            <?php if (!$inStock) : ?>
                <p class="text-[12px] font-bold text-rose-600"><?php echo esc_html(esp_string('shop.sold_out_text', __('ناموجود', 'erfansanat-pro'))); ?></p>
            <?php endif; ?>
            <?php
            if ($product && !esp_bool('shop.catalog_mode', false)) {
                echo '<div class="mt-auto pt-1 text-[15px] font-black text-emerald-800">';
                echo wp_kses_post($product->get_price_html());
                echo '</div>';
            }
            if ($quote) {
                $qtxt = esp_string('shop.inquiry_text', __('استعلام قیمت', 'erfansanat-pro'));
                echo '<div class="mt-auto pt-2"><span class="esp-btn esp-btn--primary">' . esc_html($qtxt !== '' ? $qtxt : __('استعلام قیمت', 'erfansanat-pro')) . '</span></div>';
            }
            ?>
        </div>
    </a>
    <?php if ($quick || $compare) : ?>
        <div class="esp-card-tools">
            <?php if ($quick) : ?>
                <button type="button" class="esp-card-tool" data-esp-qv-open="<?php echo esc_attr((string) $id); ?>"><?php esc_html_e('پیش‌نمایش', 'erfansanat-pro'); ?></button>
            <?php endif; ?>
            <?php if ($compare) : ?>
                <button type="button" class="esp-card-tool" data-esp-compare-add="<?php echo esc_attr((string) $id); ?>"><?php esc_html_e('مقایسه', 'erfansanat-pro'); ?></button>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</article>
