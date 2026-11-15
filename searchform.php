<?php
/** Accessible, uniquely labelled search form. @package ErfanSanatPro */
defined('ABSPATH') || exit;
$search_id = wp_unique_id('es-search-');
?>
<form role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>" class="es-search-form" data-es-live-search>
<label class="screen-reader-text" for="<?php echo esc_attr($search_id); ?>"><?php esc_html_e('جستجو در سایت', 'erfansanat-pro'); ?></label>
<div class="flex gap-2"><input id="<?php echo esc_attr($search_id); ?>" type="search" name="s" value="<?php echo esc_attr(get_search_query(false)); ?>" class="es-input flex-1 min-w-0" autocomplete="off" placeholder="<?php esc_attr_e('محصول، پروژه یا مقاله…', 'erfansanat-pro'); ?>"><button type="submit" class="es-btn es-btn-primary"><?php esc_html_e('جستجو', 'erfansanat-pro'); ?></button></div>
<div class="es-live-results" data-es-live-results aria-live="polite" hidden></div>
</form>
