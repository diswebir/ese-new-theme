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

// Fallback to legacy galerry_produ meta key
if (empty($galleryIds)) {
    $rawGal = get_post_meta($productId, 'galerry_produ', true);
    if (!empty($rawGal)) {
        $decoded = \ErfanSanat\Theme\Admin\ProductMetaboxes::decodeMeta($rawGal);
        if (is_array($decoded)) {
            foreach ($decoded as $item) {
                if (is_numeric($item)) {
                    $galleryIds[] = (int) $item;
                } elseif (is_array($item) && isset($item['id'])) {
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

<div class="space-y-5">
    <!-- Card 1: Main Gallery & Lightbox -->
    <div class="space-y-4">
        <!-- Main Image Display -->
        <div class="group relative aspect-square w-full overflow-hidden rounded-3xl border border-slate-200/90 bg-slate-900 shadow-md">
            <img id="es-product-main-img" src="<?php echo esc_url($mainImgUrl); ?>" alt="<?php the_title_attribute(); ?>" class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105 cursor-zoom-in" />
            <div class="absolute inset-0 bg-gradient-to-t from-slate-950/70 via-transparent to-transparent pointer-events-none"></div>

            <!-- Badges -->
            <div class="absolute top-4 right-4 flex flex-wrap gap-2">
                <span class="rounded-xl border border-white/20 bg-slate-950/70 px-3 py-1 font-mono text-xs font-bold text-emerald-300 backdrop-blur-md">
                    ISO 9001:2015
                </span>
                <span class="rounded-xl border border-white/20 bg-slate-950/70 px-3 py-1 font-mono text-xs font-bold text-emerald-300 backdrop-blur-md">
                    GS1
                </span>
            </div>

            <!-- Zoom / Lightbox Trigger Button -->
            <button type="button" id="ese-prod-open-lightbox-btn" class="absolute bottom-4 start-4 z-10 flex items-center gap-1.5 rounded-xl bg-slate-950/70 px-3 py-1.5 text-xs font-bold text-white backdrop-blur-md transition-colors hover:bg-emerald-600 cursor-pointer" aria-label="بزرگنمایی تصویر کالا">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4"><path d="M15 3h6v6M9 21H3v-6M21 3l-7 7M3 21l7-7"/></svg>
                <span>مشاهده تصویر بزرگ</span>
            </button>
        </div>

        <!-- Thumbnail Strip -->
        <?php if (!empty($galleryIds)) : ?>
            <div class="grid grid-cols-4 sm:grid-cols-5 gap-2.5">
                <button type="button" class="relative aspect-square overflow-hidden rounded-xl border-2 border-emerald-500 bg-slate-900 cursor-pointer es-thumb-btn" data-img-url="<?php echo esc_url($mainImgUrl); ?>" data-index="0">
                    <img src="<?php echo esc_url($mainImgUrl); ?>" alt="<?php the_title_attribute(); ?>" class="h-full w-full object-cover">
                </button>
                <?php foreach ($galleryIds as $i => $gId) :
                    $thumbUrl = wp_get_attachment_image_url($gId, 'thumbnail');
                    $fullUrl  = wp_get_attachment_image_url($gId, 'full');
                    if (!$thumbUrl) continue;
                ?>
                    <button type="button" class="relative aspect-square overflow-hidden rounded-xl border border-slate-200 bg-slate-900 hover:border-emerald-400 transition-colors cursor-pointer es-thumb-btn" data-img-url="<?php echo esc_url($fullUrl); ?>" data-index="<?php echo (int) ($i + 1); ?>">
                        <img src="<?php echo esc_url($thumbUrl); ?>" alt="<?php the_title_attribute(); ?>" class="h-full w-full object-cover">
                    </button>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Card 2: Advantages & Features Grid -->
    <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-xs">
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

    <!-- Card 3: Project Types Application -->
    <div class="rounded-3xl border border-emerald-100 bg-emerald-50/40 p-6">
        <div class="mb-3 flex items-center gap-2 text-[13.5px] font-black text-emerald-950">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4.5 w-4.5 text-emerald-700" aria-hidden="true">
                <path d="M4 20h16a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.93a2 2 0 0 1-1.66-.9l-.82-1.2A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13c0 1.1.9 2 2 2Z"></path>
                <path d="M8 10v4"></path>
                <path d="M12 10v2"></path>
                <path d="M16 10v6"></path>
            </svg>
            <span>کاربرد این محصول در انواع پروژه‌های نورپردازی شهری:</span>
        </div>
        <div class="flex flex-wrap gap-2">
            <?php foreach ($projectTypes as $pt) : ?>
                <a href="<?php echo esc_url($pt['link']); ?>" class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-200 bg-white px-3.5 py-2 text-[12.5px] font-extrabold text-emerald-900 shadow-2xs transition-all hover:border-emerald-500 hover:bg-emerald-700 hover:text-white">
                    <span><?php echo esc_html($pt['name']); ?></span>
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5" aria-hidden="true">
                        <path d="M7 17V7h10"></path>
                        <path d="M17 17 7 7"></path>
                    </svg>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Product Lightbox Modal -->
    <div id="ese-prod-lightbox" class="fixed inset-0 z-[100] hidden items-center justify-center" role="dialog" aria-modal="true" aria-label="نمایش تصویر محصول">
        <div class="absolute inset-0 bg-slate-950/95 backdrop-blur-md ese-prod-lightbox-overlay cursor-pointer"></div>
        <button type="button" class="absolute top-5 end-5 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-white/10 text-white transition-colors hover:bg-emerald-600 cursor-pointer ese-prod-lightbox-close" aria-label="بستن">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-6 w-6"><path d="M18 6 6 18M6 6l12 12"/></svg>
        </button>
        <?php if (count($allProductImgs) > 1) : ?>
            <button type="button" class="absolute top-1/2 start-4 -translate-y-1/2 z-20 flex h-12 w-12 items-center justify-center rounded-full bg-white/10 text-white transition-colors hover:bg-emerald-600 cursor-pointer ese-prod-lightbox-prev" aria-label="قبلی">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-6 w-6"><path d="m15 18-6-6 6-6"/></svg>
            </button>
            <button type="button" class="absolute top-1/2 end-4 -translate-y-1/2 z-20 flex h-12 w-12 items-center justify-center rounded-full bg-white/10 text-white transition-colors hover:bg-emerald-600 cursor-pointer ese-prod-lightbox-next" aria-label="بعدی">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-6 w-6"><path d="m9 18 6-6-6-6"/></svg>
            </button>
        <?php endif; ?>
        <div class="relative z-10 max-h-[85vh] max-w-[90vw] p-2">
            <img id="ese-prod-lightbox-img" src="" alt="<?php the_title_attribute(); ?>" class="max-h-[85vh] max-w-full rounded-2xl object-contain shadow-2xl transition-all duration-200" />
        </div>
        <div class="absolute bottom-5 inset-x-0 z-20 text-center font-mono text-sm font-bold text-white/80 ese-prod-lightbox-counter"></div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const productImgs = <?php echo json_encode(array_values($allProductImgs)); ?>;
        let currentIndex = 0;

        const mainImg = document.getElementById('es-product-main-img');
        const expandBtn = document.getElementById('ese-prod-open-lightbox-btn');
        const thumbBtns = document.querySelectorAll('.es-thumb-btn');

        const lightbox = document.getElementById('ese-prod-lightbox');
        const lightboxImg = document.getElementById('ese-prod-lightbox-img');
        const lightboxCounter = document.querySelector('.ese-prod-lightbox-counter');
        const closeBtn = document.querySelector('.ese-prod-lightbox-close');
        const overlay = document.querySelector('.ese-prod-lightbox-overlay');
        const prevBtn = document.querySelector('.ese-prod-lightbox-prev');
        const nextBtn = document.querySelector('.ese-prod-lightbox-next');

        function updateLightbox(index) {
            if (!productImgs.length) return;
            currentIndex = (index + productImgs.length) % productImgs.length;
            if (lightboxImg) lightboxImg.src = productImgs[currentIndex];
            if (lightboxCounter) lightboxCounter.textContent = (currentIndex + 1) + ' از ' + productImgs.length;
        }

        function openLightbox(index) {
            if (!lightbox) return;
            updateLightbox(index);
            lightbox.classList.remove('hidden');
            lightbox.classList.add('flex');
            document.body.style.overflow = 'hidden';
        }

        function closeLightbox() {
            if (!lightbox) return;
            lightbox.classList.remove('flex');
            lightbox.classList.add('hidden');
            document.body.style.overflow = '';
        }

        if (mainImg) {
            mainImg.addEventListener('click', function() {
                openLightbox(currentIndex);
            });
        }

        if (expandBtn) {
            expandBtn.addEventListener('click', function() {
                openLightbox(currentIndex);
            });
        }

        thumbBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                thumbBtns.forEach(b => {
                    b.classList.remove('border-emerald-500', 'border-2');
                    b.classList.add('border-slate-200', 'border');
                });
                this.classList.remove('border-slate-200', 'border');
                this.classList.add('border-emerald-500', 'border-2');
                const idx = parseInt(this.dataset.index, 10);
                if (!isNaN(idx)) currentIndex = idx;
                if (mainImg && this.dataset.imgUrl) {
                    mainImg.src = this.dataset.imgUrl;
                }
            });
        });

        if (closeBtn) closeBtn.addEventListener('click', closeLightbox);
        if (overlay) overlay.addEventListener('click', closeLightbox);
        if (prevBtn) prevBtn.addEventListener('click', () => updateLightbox(currentIndex - 1));
        if (nextBtn) nextBtn.addEventListener('click', () => updateLightbox(currentIndex + 1));

        document.addEventListener('keydown', function(e) {
            if (!lightbox || lightbox.classList.contains('hidden')) return;
            if (e.key === 'Escape') closeLightbox();
            if (e.key === 'ArrowRight' || e.key === 'ArrowUp') updateLightbox(currentIndex + 1);
            if (e.key === 'ArrowLeft' || e.key === 'ArrowDown') updateLightbox(currentIndex - 1);
        });
    });
    </script>
</div>
