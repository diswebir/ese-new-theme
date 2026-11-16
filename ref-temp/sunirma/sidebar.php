<?php
/**
 * Blog sidebar.
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

if ( ! is_active_sidebar( 'blog-sidebar' ) ) {
	return;
}
?>
<div class="sanirma-widgets space-y-6">
	<?php dynamic_sidebar( 'blog-sidebar' ); ?>
</div>
