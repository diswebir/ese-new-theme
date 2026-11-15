<?php
/** Native shop facets; AJAX remains optional for ordinary Woo navigation. @package ErfanSanatPro */
use ErfanSanat\Theme\Views\Content;
defined('ABSPATH') || exit;
$state = \ErfanSanat\Theme\Search\FilterState::current();
?>
<form method="get" action="<?php echo esc_url(wc_get_page_permalink('shop')); ?>" class="es-filter-bar flex-wrap" data-es-filters>
<?php wp_nonce_field('erfansanat_filters', 'es_filter_nonce', false); ?><input type="hidden" name="post_type" value="product">
<label><?php esc_html_e('جستجوی محصول', 'erfansanat-pro'); ?><input class="es-input w-full" type="search" name="search" value="<?php echo esc_attr($state['search']); ?>"></label>
<label><?php esc_html_e('دسته‌بندی', 'erfansanat-pro'); ?><select name="filter_product_cat" class="es-input w-full"><option value=""><?php esc_html_e('همه', 'erfansanat-pro'); ?></option><?php foreach (Content::terms('product_cat') as $term) : ?><option value="<?php echo esc_attr((string) $term->term_id); ?>" <?php selected($state['filter_product_cat'] ?: (is_product_category() ? get_queried_object_id() : 0), $term->term_id); ?>><?php echo esc_html($term->name); ?></option><?php endforeach; ?></select></label>
<label><?php esc_html_e('از قیمت', 'erfansanat-pro'); ?><input class="es-input w-full" type="number" min="0" step="any" name="price_from" value="<?php echo esc_attr($state['price_from']); ?>"></label>
<label><?php esc_html_e('تا قیمت', 'erfansanat-pro'); ?><input class="es-input w-full" type="number" min="0" step="any" name="price_to" value="<?php echo esc_attr($state['price_to']); ?>"></label>
<label><?php esc_html_e('مرتب‌سازی', 'erfansanat-pro'); ?><select class="es-input w-full" name="order"><option value="date" <?php selected($state['order'], 'date'); ?>><?php esc_html_e('جدیدترین', 'erfansanat-pro'); ?></option><option value="price" <?php selected($state['order'], 'price'); ?>><?php esc_html_e('ارزان‌ترین', 'erfansanat-pro'); ?></option><option value="price-desc" <?php selected($state['order'], 'price-desc'); ?>><?php esc_html_e('گران‌ترین', 'erfansanat-pro'); ?></option></select></label>
<button class="es-btn es-btn-primary" type="submit"><?php esc_html_e('اعمال فیلتر', 'erfansanat-pro'); ?></button>
</form>
