<?php
/**
 * Single Product Specifications Table Template Part.
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

$productId = get_the_ID();
$product   = function_exists('wc_get_product') ? wc_get_product($productId) : null;

// Collect technical specs rows
$specs = [];

// 1. WooCommerce attributes (pa_* and custom attributes)
if ($product && method_exists($product, 'get_attributes')) {
    $attributes = $product->get_attributes();
    if (!empty($attributes)) {
        foreach ($attributes as $attrKey => $attrObj) {
            $label = '';
            $value = '';

            if (is_a($attrObj, 'WC_Product_Attribute')) {
                $label = wc_attribute_label($attrObj->get_name());
                if ($attrObj->is_taxonomy()) {
                    $terms = wc_get_product_terms($productId, $attrObj->get_name(), ['fields' => 'names']);
                    $value = implode(', ', $terms);
                } else {
                    $options = $attrObj->get_options();
                    $value   = implode(', ', $options);
                }
            } elseif (is_string($attrObj)) {
                $label = wc_attribute_label($attrKey);
                $value = $attrObj;
            }

            if (!empty($label) && !empty($value)) {
                $specs[] = [
                    'label' => $label,
                    'value' => $value,
                ];
            }
        }
    }
}

// 2. Custom repeaters: product-feature2_copy (add-new-feature, vaule_of_variable)
$rawFeatures2 = get_post_meta($productId, 'product-feature2_copy', true);
if (!empty($rawFeatures2)) {
    $decoded = \ErfanSanat\Theme\Admin\ProductMetaboxes::decodeMeta($rawFeatures2);
    if (is_array($decoded)) {
        foreach ($decoded as $item) {
            if (is_array($item)) {
                $label = $item['add-new-feature'] ?? ($item['name'] ?? ($item['title'] ?? ''));
                $val   = $item['vaule_of_variable'] ?? ($item['value'] ?? ($item['desc'] ?? ''));
                if (!empty($label) && !empty($val)) {
                    $specs[] = [
                        'label' => $label,
                        'value' => $val,
                    ];
                }
            }
        }
    }
}

// Fallback specs if none present
if (empty($specs)) {
    $specs = [
        ['label' => 'بدنه و متریال', 'value' => 'پلی‌کربنات ضدضربه Anti-UV و آلومینیوم آنودایز'],
        ['label' => 'طیف رنگی', 'value' => '۱۶ میلیون رنگ (فول‌کالر RGB) و تک‌رنگ'],
        ['label' => 'پروتکل کنترل', 'value' => 'باکس کنترل مرکزی ESE / ریموت کنترل / نرم‌افزار هوشمند'],
        ['label' => 'درجه حفاظت محیطی (IP)', 'value' => 'IP67 / IP68 مقاوم در برابر نفوذ آب و گرد و غبار'],
        ['label' => 'طول عمر مفید', 'value' => 'حداقل ۵۰,۰۰۰ ساعت کاری پیوسته'],
        ['label' => 'گارانتی و خدمات', 'value' => '۲۴ ماه گارانتی تعویض + ۵ سال تامین قطعات و خدمات فنی'],
    ];
}

// Official legal identifiers
$sku          = $product ? $product->get_sku() : '';
$officialId   = get_post_meta($productId, 'product_id', true) ?: ($sku ?: 'ESE-' . $productId);
$gs1Id        = get_post_meta($productId, 'gs1_id', true) ?: '6260491807090';
$nationalCode = get_post_meta($productId, 'national_code', true) ?: '2901140800203';
$hsId         = get_post_meta($productId, 'hs_id', true) ?: '94053100';
$isicId       = get_post_meta($productId, 'isic_id', true) ?: '2740';
$cpcId        = get_post_meta($productId, 'cpc_id', true) ?: '46531';
?>

<div class="space-y-8">
    <!-- Specifications Table -->
    <div>
        <div class="mb-5 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-xl font-extrabold text-slate-900">
                    جدول کامل مشخصات فنی و مهندسی <?php the_title(); ?>
                </h2>
                <p class="mt-1 text-xs font-medium text-slate-500">
                    تولید و تست‌شده مطابق استانداردهای کنترل کیفیت کارخانه عرفان صنعت اصفهان
                </p>
            </div>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200">
            <?php foreach ($specs as $index => $row) :
                $bgClass = ($index % 2 === 0) ? 'bg-slate-50/70' : 'bg-white';
            ?>
                <div class="grid grid-cols-1 gap-1 px-5 py-4 sm:grid-cols-3 sm:gap-4 <?php echo esc_attr($bgClass); ?> border-b border-slate-100 last:border-b-0">
                    <div class="text-xs font-bold text-slate-500"><?php echo esc_html($row['label']); ?></div>
                    <div class="text-sm font-extrabold text-slate-900 sm:col-span-2"><?php echo esc_html($row['value']); ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Official Identifiers (سامانه ستاد، تدارکات دولتی و ایران‌کد) -->
    <div class="rounded-2xl border border-emerald-200/80 bg-emerald-50/40 p-6">
        <div class="mb-4">
            <h3 class="flex items-center gap-2 text-base font-black text-emerald-950">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5 text-emerald-700" aria-hidden="true"><path d="M3 5v14"></path><path d="M8 5v14"></path><path d="M12 5v14"></path><path d="M17 5v14"></path><path d="M21 5v14"></path></svg>
                <span>شناسه‌های رسمی کالا (ویژه سامانه ستاد، تدارکات دولتی و ایران‌کد)</span>
            </h3>
            <p class="mt-1 text-xs font-medium text-slate-600">
                کدهای ثبت‌شده محصول جهت درج در اسناد مناقصات، فاکتور رسمی و سامانه تدارکات الکترونیکی دولت
            </p>
        </div>

        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            <div class="rounded-xl border border-emerald-100 bg-white p-3.5">
                <span class="block text-[11px] font-bold text-slate-500">شناسه فنی محصول در کارخانه</span>
                <span dir="ltr" class="mt-1 block font-mono text-sm font-black text-slate-900 tabular-nums"><?php echo esc_html($officialId); ?></span>
            </div>
            <div class="rounded-xl border border-emerald-100 bg-white p-3.5">
                <span class="block text-[11px] font-bold text-slate-500">کد بین‌الملل GS1 (GTIN)</span>
                <span dir="ltr" class="mt-1 block font-mono text-sm font-black text-emerald-800 tabular-nums"><?php echo esc_html($gs1Id); ?></span>
            </div>
            <div class="rounded-xl border border-emerald-100 bg-white p-3.5">
                <span class="block text-[11px] font-bold text-slate-500">کد ملی کالا (ایران‌کد)</span>
                <span dir="ltr" class="mt-1 block font-mono text-sm font-black text-slate-900 tabular-nums"><?php echo esc_html($nationalCode); ?></span>
            </div>
            <div class="rounded-xl border border-emerald-100 bg-white p-3.5">
                <span class="block text-[11px] font-bold text-slate-500">کد تعرفه هماهنگ گمرکی (HS Code)</span>
                <span dir="ltr" class="mt-1 block font-mono text-sm font-black text-slate-900 tabular-nums"><?php echo esc_html($hsId); ?></span>
            </div>
            <div class="rounded-xl border border-emerald-100 bg-white p-3.5">
                <span class="block text-[11px] font-bold text-slate-500">کد آیسیک صنعتی (ISIC)</span>
                <span dir="ltr" class="mt-1 block font-mono text-sm font-black text-slate-900 tabular-nums"><?php echo esc_html($isicId); ?></span>
            </div>
            <div class="rounded-xl border border-emerald-100 bg-white p-3.5">
                <span class="block text-[11px] font-bold text-slate-500">کد طبقه‌بندی مرکزی محصول (CPC)</span>
                <span dir="ltr" class="mt-1 block font-mono text-sm font-black text-slate-900 tabular-nums"><?php echo esc_html($cpcId); ?></span>
            </div>
        </div>
    </div>
</div>
