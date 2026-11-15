<?php
/**
 * Back-to-top button (revealed by JavaScript).
 *
 * @package ErfanSanat
 */

defined( 'ABSPATH' ) || exit;
?>
<button type="button" class="back-to-top" data-back-to-top hidden aria-label="<?php esc_attr_e( 'بازگشت به بالای صفحه', 'erfansanat' ); ?>">
	<?php echo erfan_icon( 'arrow-up', array( 'size' => 20 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
</button>
