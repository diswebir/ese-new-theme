<?php
/** Blog widget area. @package ErfanSanatPro */
defined('ABSPATH') || exit;
if (is_active_sidebar('sidebar-blog')) : ?>
<aside class="es-sidebar space-y-6" aria-label="<?php esc_attr_e('ستون کناری', 'erfansanat-pro'); ?>"><?php dynamic_sidebar('sidebar-blog'); ?></aside>
<?php endif;
