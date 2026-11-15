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
?>

<div class="space-y-4">
    <!-- Main Image Display -->
    <div class="relative aspect-square w-full overflow-hidden rounded-3xl border border-slate-200/90 bg-slate-900 shadow-md">
        <img id="es-product-main-img" src="<?php echo esc_url($mainImgUrl); ?>" alt="<?php the_title_attribute(); ?>" class="h-full w-full object-cover transition-transform duration-500 hover:scale-105" />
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
    </div>

    <!-- Thumbnail Strip -->
    <?php if (!empty($galleryIds)) : ?>
        <div class="grid grid-cols-4 sm:grid-cols-5 gap-2.5">
            <button type="button" class="relative aspect-square overflow-hidden rounded-xl border-2 border-emerald-500 bg-slate-900 cursor-pointer es-thumb-btn" data-img-url="<?php echo esc_url($mainImgUrl); ?>">
                <img src="<?php echo esc_url($mainImgUrl); ?>" alt="<?php the_title_attribute(); ?>" class="h-full w-full object-cover">
            </button>
            <?php foreach ($galleryIds as $gId) :
                $thumbUrl = wp_get_attachment_image_url($gId, 'thumbnail');
                $fullUrl  = wp_get_attachment_image_url($gId, 'full');
                if (!$thumbUrl) continue;
            ?>
                <button type="button" class="relative aspect-square overflow-hidden rounded-xl border border-slate-200 bg-slate-900 hover:border-emerald-400 transition-colors cursor-pointer es-thumb-btn" data-img-url="<?php echo esc_url($fullUrl); ?>">
                    <img src="<?php echo esc_url($thumbUrl); ?>" alt="<?php the_title_attribute(); ?>" class="h-full w-full object-cover">
                </button>
            <?php endforeach; ?>
        </div>

        <script>
        document.addEventListener('DOMContentLoaded', function() {
            const mainImg = document.getElementById('es-product-main-img');
            const btns = document.querySelectorAll('.es-thumb-btn');
            btns.forEach(btn => {
                btn.addEventListener('click', function() {
                    btns.forEach(b => {
                        b.classList.remove('border-emerald-500', 'border-2');
                        b.classList.add('border-slate-200', 'border');
                    });
                    this.classList.remove('border-slate-200', 'border');
                    this.classList.add('border-emerald-500', 'border-2');
                    if (mainImg && this.dataset.imgUrl) {
                        mainImg.src = this.dataset.imgUrl;
                    }
                });
            });
        });
        </script>
    <?php endif; ?>
</div>
