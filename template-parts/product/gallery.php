<?php
/**
 * Single Product Gallery Template Part.
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

$productId = get_the_ID();
$product   = function_exists('wc_get_product') ? wc_get_product($productId) : null;

// Collect gallery image IDs
$galleryIds = [];
if ($product) {
    $wcGallery = $product->get_gallery_image_ids();
    if (!empty($wcGallery)) {
        $galleryIds = $wcGallery;
    }
}

// Fallback to legacy galerry_produ meta key (supports arrays, JSON/serialized, or comma-separated IDs)
if (empty($galleryIds)) {
    $rawGal = get_post_meta($productId, 'galerry_produ', true);
    if (!empty($rawGal)) {
        $decoded = \ErfanSanat\Theme\Admin\ProductMetaboxes::decodeMeta($rawGal);
        if (is_string($decoded)) {
            $decoded = array_filter(array_map('trim', explode(',', (string) $rawGal)));
        }
        if (is_array($decoded)) {
            foreach ($decoded as $item) {
                if (is_numeric($item) && (int) $item > 0) {
                    $galleryIds[] = (int) $item;
                } elseif (is_array($item) && isset($item['id']) && (int) $item['id'] > 0) {
                    $galleryIds[] = (int) $item['id'];
                }
            }
        }
    }
}

$mainImgId  = get_post_thumbnail_id($productId);
$mainImgUrl = $mainImgId ? wp_get_attachment_image_url($mainImgId, 'full') : es_asset('images/light-tree.jpg');

// Deduplicate gallery image IDs to prevent main image duplication
if ($mainImgId) {
    $galleryIds = array_values(array_filter(array_unique($galleryIds), function($id) use ($mainImgId) {
        return (int) $id !== (int) $mainImgId;
    }));
}

// Build unified array of all full image URLs for lightbox
$allProductImgs = [$mainImgUrl];
foreach ($galleryIds as $gId) {
    $fullUrl = wp_get_attachment_image_url((int) $gId, 'full');
    if ($fullUrl && !in_array($fullUrl, $allProductImgs, true)) {
        $allProductImgs[] = $fullUrl;
    }
}

// English title and Subtitle
$englishTitle = get_post_meta($productId, 'english_titl', true);

// Decode product key features
$rawFeatures = get_post_meta($productId, 'product-feature', true);
$features    = [];
if (!empty($rawFeatures)) {
    $decoded = \ErfanSanat\Theme\Admin\ProductMetaboxes::decodeMeta($rawFeatures);
    if (is_array($decoded)) {
        foreach ($decoded as $item) {
            if (is_string($item) && !empty(trim($item))) {
                $features[] = trim($item);
            } elseif (is_array($item)) {
                $val = $item['add-new-feature'] ?? ($item['title'] ?? ($item['feature'] ?? ''));
                if (!empty($val)) {
                    $features[] = trim($val);
                }
            }
        }
    }
}
if (empty($features)) {
    $features = [
        'مصرف برق بسیار پایین و بازده نوری بالا',
        'نصب آسان و اتصال مستقیم به برق ۲۲۰ ولت',
        'جوش التراسونیک و عایق‌بندی کامل صنعتی (IP67)',
        'مقاوم در برابر اشعه UV خورشید و تغییرات جوی',
    ];
}

// Fetch project categories / types for links
$projectTypes = [];
if (taxonomy_exists('project_type')) {
    $terms = get_terms([
        'taxonomy'   => 'project_type',
        'hide_empty' => false,
        'number'     => 4,
    ]);
    if (!empty($terms) && !is_wp_error($terms)) {
        foreach ($terms as $t) {
            $projectTypes[] = [
                'name' => 'پروژه‌های ' . $t->name,
                'link' => get_term_link($t),
            ];
        }
    }
}
if (empty($projectTypes)) {
    $projectTypes = [
        ['name' => 'پروژه‌های نورپردازی پل', 'link' => home_url('/project_type/bridge-lighting/')],
        ['name' => 'پروژه‌های نورپردازی شهری', 'link' => home_url('/project_type/urban-lighting/')],
        ['name' => 'پروژه‌های تونل نوری', 'link' => home_url('/project_type/light-tunnel/')],
    ];
}
?>

<div class="es-prod-col-stack">
    <!-- Card 1: Clean Museum Product Gallery Stage + Integrated S-Curve Control Bar (Design 5) -->
    <div class="es-prod-gallery-card">
        <div class="es-prod-gallery-viewport group">
            <?php
            $mainTitleAttr = function_exists('get_the_title') ? get_the_title() : '';
            if (function_exists('es_render_image')) {
                echo es_render_image((int) $mainImgId, (string) $mainImgUrl, 'large', [
                    'id'            => 'es-product-main-img',
                    'alt'           => $mainTitleAttr,
                    'class'         => 'es-prod-gallery-main-img cursor-zoom-in',
                    'loading'       => 'eager',
                    'fetchpriority' => 'high',
                    'decoding'      => 'sync',
                ]);
            } else {
            ?>
                <img id="es-product-main-img" src="<?php echo esc_url($mainImgUrl); ?>" alt="<?php the_title_attribute(); ?>" class="es-prod-gallery-main-img cursor-zoom-in" fetchpriority="high" decoding="sync" />
            <?php } ?>

            <!-- Top Frosted Badges & Zoom Trigger -->
            <div class="es-prod-gallery-top">
                <span class="es-prod-gallery-badge" dir="ltr">ISO 9001:2015 · GS1</span>
                <button type="button" id="ese-prod-open-lightbox-btn" class="es-prod-gallery-zoom" aria-label="<?php esc_attr_e('مشاهده تصویر بزرگ', 'erfansanat'); ?>" title="<?php esc_attr_e('مشاهده تصویر بزرگ', 'erfansanat'); ?>">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" width="16" height="16" aria-hidden="true"><path d="M15 3h6v6M9 21H3v-6M21 3l-7 7M3 21l7-7"/></svg>
                </button>
            </div>

            <?php if (count($allProductImgs) > 1) :
                $prodImgCountFa = function_exists('es_fa_num') ? es_fa_num((string) count($allProductImgs)) : (string) count($allProductImgs);
            ?>
                <button type="button" id="ese-prod-slider-prev" class="es-shop-slider__arrow es-shop-slider__arrow--prev" aria-label="<?php esc_attr_e('تصویر قبلی', 'erfansanat'); ?>">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg>
                </button>
                <button type="button" id="ese-prod-slider-next" class="es-shop-slider__arrow es-shop-slider__arrow--next" aria-label="<?php esc_attr_e('تصویر بعدی', 'erfansanat'); ?>">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 18 9 12 15 6"/></svg>
                </button>

                <div class="es-shop-hero__dots-dock">
                    <div class="es-shop-hero__dots es-prod-gallery-pill" role="tablist" aria-label="<?php esc_attr_e('تصاویر محصول', 'erfansanat'); ?>">
                        <svg viewBox="0 0 36 26" preserveAspectRatio="none" aria-hidden="true" class="es-shop-hero__dots-fillet es-shop-hero__dots-fillet--left">
                            <path class="es-shop-hero__dots-fillet-fill" d="M 36 0.5 C 18.72 0.5, 17.28 25.5, 0 25.5 L 0 26 L 36 26 Z"></path>
                            <path class="es-shop-hero__dots-fillet-stroke" d="M 36 0.5 C 18.72 0.5, 17.28 25.5, 0 25.5" fill="none" vector-effect="non-scaling-stroke"></path>
                        </svg>
                        <svg viewBox="0 0 36 26" preserveAspectRatio="none" aria-hidden="true" class="es-shop-hero__dots-fillet es-shop-hero__dots-fillet--right">
                            <path class="es-shop-hero__dots-fillet-fill" d="M 0 0.5 C 17.28 0.5, 18.72 25.5, 36 25.5 L 36 26 L 0 26 Z"></path>
                            <path class="es-shop-hero__dots-fillet-stroke" d="M 0 0.5 C 17.28 0.5, 18.72 25.5, 36 25.5" fill="none" vector-effect="non-scaling-stroke"></path>
                        </svg>
                        <?php foreach ($allProductImgs as $dIdx => $imgUrlItem) :
                            $isFirstDot = ($dIdx === 0);
                            $dotNumFa   = function_exists('es_fa_num') ? es_fa_num((string) ($dIdx + 1)) : (string) ($dIdx + 1);
                        ?>
                            <button
                                type="button"
                                class="es-shop-hero__dot es-prod-gallery-dot<?php echo $isFirstDot ? ' is-active' : ''; ?>"
                                data-es-gallery-dot="<?php echo (int) $dIdx; ?>"
                                role="tab"
                                aria-selected="<?php echo $isFirstDot ? 'true' : 'false'; ?>"
                                aria-label="<?php echo esc_attr(sprintf(__('تصویر %s', 'erfansanat'), $dotNumFa)); ?>"
                            ><span aria-hidden="true"></span></button>
                        <?php endforeach; ?>
                        <span id="ese-prod-slider-counter" class="es-prod-gallery-counter" dir="rtl">۱ / <?php echo esc_html($prodImgCountFa); ?></span>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <?php if (count($allProductImgs) > 1) :
            $hasThumbSlider = count($allProductImgs) > 5;
        ?>
            <div class="es-prod-gallery-thumbs-wrap<?php echo $hasThumbSlider ? ' is-slider' : ''; ?>">
                <?php if ($hasThumbSlider) : ?>
                    <button type="button" id="ese-prod-thumbs-prev" class="es-prod-thumbs-arrow es-prod-thumbs-arrow--prev" aria-label="<?php esc_attr_e('تصاویر قبلی گالری', 'erfansanat'); ?>">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg>
                    </button>
                <?php endif; ?>
                <div id="ese-prod-thumbs-track" class="ese-prod-thumbs-track es-prod-gallery-thumbs no-scrollbar">
                    <button type="button" class="es-thumb-btn es-prod-gallery-thumb is-active" data-img-url="<?php echo esc_url($mainImgUrl); ?>" data-index="0" aria-label="<?php esc_attr_e('تصویر ۱', 'erfansanat'); ?>">
                        <?php
                        if (function_exists('es_render_image')) {
                            echo es_render_image((int) $mainImgId, (string) $mainImgUrl, 'medium', [
                                'alt'      => $mainTitleAttr,
                                'class'    => 'h-full w-full object-cover',
                                'loading'  => 'lazy',
                                'decoding' => 'async',
                            ]);
                        } else {
                        ?>
                            <img src="<?php echo esc_url($mainImgUrl); ?>" alt="<?php the_title_attribute(); ?>" class="h-full w-full object-cover" loading="lazy" decoding="async">
                        <?php } ?>
                    </button>
                    <?php foreach ($galleryIds as $i => $gId) :
                        $thumbUrl = wp_get_attachment_image_url($gId, 'medium') ?: wp_get_attachment_image_url($gId, 'thumbnail');
                        $fullUrl  = wp_get_attachment_image_url($gId, 'full');
                        if (!$thumbUrl) continue;
                        $tNumFa = function_exists('es_fa_num') ? es_fa_num((string) ($i + 2)) : (string) ($i + 2);
                    ?>
                        <button type="button" class="es-thumb-btn es-prod-gallery-thumb" data-img-url="<?php echo esc_url($fullUrl); ?>" data-index="<?php echo (int) ($i + 1); ?>" aria-label="<?php echo esc_attr(sprintf(__('تصویر %s', 'erfansanat'), $tNumFa)); ?>">
                            <?php
                            if (function_exists('es_render_image')) {
                                echo es_render_image((int) $gId, (string) $thumbUrl, 'medium', [
                                    'alt'      => $mainTitleAttr,
                                    'class'    => 'h-full w-full object-cover',
                                    'loading'  => 'lazy',
                                    'decoding' => 'async',
                                ]);
                            } else {
                            ?>
                                <img src="<?php echo esc_url($thumbUrl); ?>" alt="<?php the_title_attribute(); ?>" class="h-full w-full object-cover" loading="lazy" decoding="async">
                            <?php } ?>
                        </button>
                    <?php endforeach; ?>
                </div>
                <?php if ($hasThumbSlider) : ?>
                    <button type="button" id="ese-prod-thumbs-next" class="es-prod-thumbs-arrow es-prod-thumbs-arrow--next" aria-label="<?php esc_attr_e('تصاویر بعدی گالری', 'erfansanat'); ?>">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 18 9 12 15 6"/></svg>
                    </button>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Card 2: Advantages & Features Grid -->
    <div class="es-prod-features-card rounded-3xl border border-slate-200/80 bg-white p-6 shadow-xs">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2 text-sm font-extrabold text-slate-900">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4.5 w-4.5 text-emerald-600" aria-hidden="true">
                    <path d="M11.017 2.814a1 1 0 0 1 1.966 0l1.051 5.558a2 2 0 0 0 1.594 1.594l5.558 1.051a1 1 0 0 1 0 1.966l-5.558 1.051a2 2 0 0 0-1.594 1.594l-1.051 5.558a1 1 0 0 1-1.966 0l-1.051-5.558a2 2 0 0 0-1.594-1.594l-5.558-1.051a1 1 0 0 1 0-1.966l5.558-1.051a2 2 0 0 0 1.594-1.594z"></path>
                    <path d="M20 2v4"></path>
                    <path d="M22 4h-4"></path>
                    <circle cx="4" cy="20" r="2"></circle>
                </svg>
                <span><?php echo esc_html(function_exists('es_opt') ? (es_opt('spd_features', '') ?: es_opt('spd_features_title', 'مزایا و ویژگی‌های برجسته محصول')) : 'مزایا و ویژگی‌های برجسته محصول'); ?></span>
            </div>
            <?php if (!empty($englishTitle)) : ?>
                <span dir="ltr" class="rounded-lg bg-slate-100 px-2.5 py-1 font-mono text-[11px] font-bold text-slate-500"><?php echo esc_html($englishTitle); ?></span>
            <?php endif; ?>
        </div>
        <div class="grid gap-3 sm:grid-cols-2">
            <?php foreach ($features as $f) : ?>
                <div class="flex items-start gap-2.5 rounded-2xl bg-slate-50 px-4 py-3 text-[13px] font-semibold leading-6 text-slate-700">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" aria-hidden="true">
                        <circle cx="12" cy="12" r="10"></circle>
                        <path d="m9 12 2 2 4-4"></path>
                    </svg>
                    <span><?php echo esc_html($f); ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Product Lightbox Modal -->
<div id="ese-prod-lightbox" class="fixed inset-0 z-[100] hidden items-center justify-center" role="dialog" aria-modal="true" aria-label="نمایش تصویر محصول" data-gallery-images="<?php echo esc_attr(wp_json_encode(array_values($allProductImgs))); ?>">
    <div class="absolute inset-0 bg-slate-950/95 backdrop-blur-md ese-prod-lightbox-overlay cursor-pointer"></div>
    <button type="button" class="absolute top-5 end-5 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-white/10 text-white transition-colors hover:bg-emerald-600 cursor-pointer ese-prod-lightbox-close" aria-label="بستن">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-6 w-6"><path d="M18 6 6 18M6 6l12 12"/></svg>
    </button>
    <?php if (count($allProductImgs) > 1) : ?>
        <button type="button" class="absolute top-1/2 start-4 -translate-y-1/2 z-20 flex h-12 w-12 items-center justify-center rounded-full bg-white/10 text-white transition-colors hover:bg-emerald-600 cursor-pointer ese-prod-lightbox-prev" aria-label="قبلی">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-6 w-6"><path d="m9 18 6-6-6-6"/></svg>
        </button>
        <button type="button" class="absolute top-1/2 end-4 -translate-y-1/2 z-20 flex h-12 w-12 items-center justify-center rounded-full bg-white/10 text-white transition-colors hover:bg-emerald-600 cursor-pointer ese-prod-lightbox-next" aria-label="بعدی">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-6 w-6"><path d="m15 18-6-6 6-6"/></svg>
        </button>
    <?php endif; ?>
    <div class="relative z-10 max-h-[85vh] max-w-[90vw] p-2">
        <img id="ese-prod-lightbox-img" src="" alt="<?php the_title_attribute(); ?>" class="es-prod-lightbox-img max-h-[85vh] max-w-full rounded-2xl object-contain shadow-2xl" />
    </div>
    <div class="absolute bottom-5 inset-x-0 z-20 text-center font-mono text-sm font-bold text-white/80 ese-prod-lightbox-counter"></div>
</div>
