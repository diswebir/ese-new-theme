<?php
/** Product labels and downloadable catalogue. @package ErfanSanatPro */
use ErfanSanat\Theme\Meta\MetaStore;
use ErfanSanat\Theme\Meta\Keys;
defined('ABSPATH') || exit;
foreach (array(Keys::PRODUCT_SUBTITLE, Keys::PRODUCT_ENGLISH_TITLE) as $key) {
	$value = MetaStore::get_string(get_the_ID(), $key);
	if ('' !== $value) { echo '<p class="text-graphite-600 my-3" dir="auto">' . esc_html($value) . '</p>'; }
}
if ('true' === MetaStore::get_string(get_the_ID(), Keys::PRODUCT_TRUE_SALE)) {
	$value = MetaStore::get_string(get_the_ID(), Keys::PRODUCT_BEFORE_SALE);
	if ('' !== $value) { echo '<div class="es-prose my-4">' . wp_kses_post(wpautop($value)) . '</div>'; }
}
$url = MetaStore::get_string(get_the_ID(), Keys::PRODUCT_CATALOG_FILE);
if ('' !== $url) : ?><a class="es-btn es-btn-outline my-4" href="<?php echo esc_url($url); ?>" target="_blank" rel="noopener"><?php esc_html_e('دریافت کاتالوگ محصول', 'erfansanat-pro'); ?></a><?php endif;
