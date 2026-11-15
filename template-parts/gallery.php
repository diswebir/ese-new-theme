<?php
/** Progressive gallery: Swiper for slides, native dialog for zoom. @package ErfanSanatPro */
defined('ABSPATH') || exit;
$images = $args['images'] ?? array();
if (!$images) { return; }
?>
<div class="swiper rounded-3xl border border-slate-200 bg-white" data-es-slider='{"slidesPerView":1,"spaceBetween":0}' data-es-gallery>
<div class="swiper-wrapper"><?php foreach ($images as $image) : ?><a href="<?php echo esc_url(wp_get_attachment_image_url($image, 'full')); ?>" class="swiper-slide" data-es-zoom><?php echo wp_get_attachment_image($image, 'erfansanat-project-cover', false, array('class' => 'aspect-[4/3] w-full object-cover')); ?></a><?php endforeach; ?></div>
<?php if (count($images) > 1) : ?><button type="button" class="swiper-button-prev" aria-label="<?php esc_attr_e('تصویر قبلی', 'erfansanat-pro'); ?>"></button><button type="button" class="swiper-button-next" aria-label="<?php esc_attr_e('تصویر بعدی', 'erfansanat-pro'); ?>"></button><div class="swiper-pagination"></div><?php endif; ?>
<dialog class="es-gallery-dialog"><div class="mb-4 flex justify-between"><span><?php esc_html_e('نمای کامل تصویر', 'erfansanat-pro'); ?></span><button type="button" data-es-zoom-close aria-label="<?php esc_attr_e('بستن تصویر', 'erfansanat-pro'); ?>">✕</button></div><img alt=""></dialog>
</div>
