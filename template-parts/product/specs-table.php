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

// Official legal identifiers (genuine per-product meta only — never fabricate GTIN/IranCode)
$cleanMeta = static function (string $key) use ($productId): string {
    $val = trim((string) get_post_meta($productId, $key, true));
    if ($val === '' || in_array(strtolower($val), ['0', '-', '—', 'null', 'none', 'ن', 'ندارد'], true)) {
        return '';
    }
    return $val;
};
$sku          = $product ? $product->get_sku() : '';
$officialId   = $cleanMeta('product_id') ?: (string) $sku; // #29.2: no invented ESE-{ID}; empty row is filtered out below.
$gs1Id        = $cleanMeta('gs1_id');
$nationalCode = $cleanMeta('national_code');
$hsId         = $cleanMeta('hs_id');
$isicId       = $cleanMeta('isic_id');
$cpcId        = $cleanMeta('cpc_id');
$identifierRows = array_filter([
    ['label' => __('شناسه فنی محصول در کارخانه', 'erfansanat'), 'value' => $officialId, 'accent' => false],
    ['label' => __('کد بین‌الملل GS1 (GTIN)', 'erfansanat'), 'value' => $gs1Id, 'accent' => true],
    ['label' => __('کد ملی کالا (ایران‌کد)', 'erfansanat'), 'value' => $nationalCode, 'accent' => false],
    ['label' => __('کد تعرفه هماهنگ گمرکی (HS Code)', 'erfansanat'), 'value' => $hsId, 'accent' => false],
    ['label' => __('کد آیسیک صنعتی (ISIC)', 'erfansanat'), 'value' => $isicId, 'accent' => false],
    ['label' => __('کد طبقه‌بندی مرکزی محصول (CPC)', 'erfansanat'), 'value' => $cpcId, 'accent' => false],
], static fn(array $r): bool => $r['value'] !== '');
?>

<div class="space-y-8">
    <?php if (!empty($specs)) : ?>
    <!-- Specifications Table -->
    <div>
        <div class="mb-5 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-xl font-extrabold text-slate-900">
                    <?php esc_html_e('جدول کامل مشخصات فنی و مهندسی', 'erfansanat'); ?> <?php the_title(); ?>
                </h2>
                <p class="mt-1 text-xs font-medium text-slate-500">
                    <?php esc_html_e('تولید و تست‌شده مطابق استانداردهای کنترل کیفیت کارخانه عرفان صنعت اصفهان', 'erfansanat'); ?>

                </p>
            </div>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200">
            <table class="w-full border-collapse text-right">
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($specs as $index => $row) :
                        $bgClass = ($index % 2 === 0) ? 'bg-slate-50/70' : 'bg-white';
                    ?>
                        <tr class="<?php echo esc_attr($bgClass); ?>">
                            <th scope="row" class="w-1/3 px-5 py-4 text-xs font-bold text-slate-500 align-top"><?php echo esc_html($row['label']); ?></th>
                            <td class="px-5 py-4 text-sm font-extrabold text-slate-900 align-top"><?php echo esc_html($row['value']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

    <?php if (!empty($identifierRows)) : ?>
    <!-- Official Identifiers (سامانه ستاد، تدارکات دولتی و ایران‌کد) -->
    <div class="rounded-2xl border border-emerald-200/80 bg-emerald-50/40 p-6">
        <div class="mb-4">
            <h3 class="flex items-center gap-2 text-base font-black text-emerald-950">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5 text-emerald-700" aria-hidden="true"><path d="M3 5v14"></path><path d="M8 5v14"></path><path d="M12 5v14"></path><path d="M17 5v14"></path><path d="M21 5v14"></path></svg>
                <span><?php esc_html_e('شناسه‌های رسمی کالا (ویژه سامانه ستاد، تدارکات دولتی و ایران‌کد)', 'erfansanat'); ?></span>
            </h3>
            <p class="mt-1 text-xs font-medium text-slate-600">
                <?php esc_html_e('کدهای ثبت‌شده محصول جهت درج در اسناد مناقصات، فاکتور رسمی و سامانه تدارکات الکترونیکی دولت', 'erfansanat'); ?>

            </p>
        </div>

        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            <?php foreach ($identifierRows as $idRow) : ?>
                <div class="rounded-xl border border-emerald-100 bg-white p-3.5">
                    <span class="block text-[11px] font-bold text-slate-500"><?php echo esc_html($idRow['label']); ?></span>
                    <span dir="ltr" class="mt-1 block font-mono text-sm font-black <?php echo $idRow['accent'] ? 'text-emerald-800' : 'text-slate-900'; ?> tabular-nums"><?php echo esc_html($idRow['value']); ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
</div>
