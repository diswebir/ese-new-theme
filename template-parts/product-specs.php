<?php
/** Technical identifiers and JetEngine-compatible repeater rendering. @package ErfanSanatPro */
use ErfanSanat\Theme\Meta\Keys;
use ErfanSanat\Theme\Meta\MetaStore;
use ErfanSanat\Theme\Views\Content;
defined('ABSPATH') || exit;
$id = get_the_ID();
$specs = array();
foreach (array(Keys::PRODUCT_GS1_ID => __('شناسه GS1', 'erfansanat-pro'), Keys::PRODUCT_NATIONAL_CODE => __('کد ملی کالا', 'erfansanat-pro'), Keys::PRODUCT_HS_ID => __('کد تعرفه HS', 'erfansanat-pro'), Keys::PRODUCT_ISIC_ID => __('شناسه ISIC', 'erfansanat-pro'), Keys::PRODUCT_CPC_ID => __('شناسه CPC', 'erfansanat-pro'), Keys::PRODUCT_PRODUCT_ID => __('کد محصول', 'erfansanat-pro')) as $key => $label) {
	$value = MetaStore::get_string($id, $key);
	if ('' !== $value) { $specs[] = array($label, $value); }
}
foreach (Content::rows($id, Keys::REPEATER_PRODUCT_FEATURE_VALUE, array(Keys::SUB_FEATURE, Keys::SUB_FEATURE_VALUE)) as $row) {
	if ('' !== trim($row[Keys::SUB_FEATURE]) && '' !== trim($row[Keys::SUB_FEATURE_VALUE])) { $specs[] = array($row[Keys::SUB_FEATURE], $row[Keys::SUB_FEATURE_VALUE]); }
}
if ($specs) : ?>
<div class="overflow-x-auto"><table class="es-spec-table"><caption class="screen-reader-text"><?php esc_html_e('مشخصات فنی محصول', 'erfansanat-pro'); ?></caption><tbody><?php foreach ($specs as $spec) : ?><tr><th scope="row"><?php echo esc_html($spec[0]); ?></th><td dir="auto"><?php echo esc_html($spec[1]); ?></td></tr><?php endforeach; ?></tbody></table></div>
<?php endif;
foreach (array(Keys::REPEATER_PRODUCT_FEATURE => array(__('ویژگی‌های محصول', 'erfansanat-pro'), Keys::SUB_FEATURE), Keys::REPEATER_PRODUCT_USAGE => array(__('کاربردهای محصول', 'erfansanat-pro'), Keys::SUB_USAGE)) as $key => $definition) :
	$rows = Content::rows($id, $key, array($definition[1]));
	if (!$rows) { continue; } ?>
<section class="my-8"><h3 class="text-xl font-bold mb-4"><?php echo esc_html($definition[0]); ?></h3><ul class="list-disc ps-6 space-y-3"><?php foreach ($rows as $row) : if ('' === trim($row[$definition[1]])) { continue; } ?><li><?php echo esc_html($row[$definition[1]]); ?></li><?php endforeach; ?></ul></section>
<?php endforeach;
$terms = MetaStore::get_ids($id, Keys::PRODUCT_USAGE_TERMS);
if ($terms) : ?><div class="flex flex-wrap gap-3 my-6"><?php foreach ($terms as $term_id) : $term = get_term($term_id, 'project_type'); if (!$term || is_wp_error($term)) { continue; } $url = get_term_link($term); if (is_wp_error($url)) { continue; } ?><a class="es-badge" href="<?php echo esc_url($url); ?>"><?php echo esc_html($term->name); ?></a><?php endforeach; ?></div><?php endif;
