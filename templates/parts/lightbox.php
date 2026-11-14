<?php
/**
 * Gallery lightbox shell (filled by `assets/js`).
 *
 * @package ErfanSanat
 */

defined( 'ABSPATH' ) || exit;
?>
<div id="erfan-lightbox" class="erfan-lightbox" data-overlay role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'نمایش تصویر', 'erfansanat' ); ?>" hidden>
	<div class="erfan-backdrop" data-overlay-backdrop data-lightbox-close></div>

	<button type="button" class="erfan-lightbox__close icon-btn icon-btn--plain" data-overlay-close aria-label="<?php esc_attr_e( 'بستن تصویر', 'erfansanat' ); ?>">
		<?php echo erfan_icon( 'close', array( 'size' => 22 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	</button>

	<div class="erfan-lightbox__stage">
		<img class="erfan-lightbox__image" src="" alt="" data-lightbox-image>

		<button type="button" class="erfan-lightbox__nav erfan-lightbox__nav--prev" data-lightbox-prev aria-label="<?php esc_attr_e( 'تصویر قبلی', 'erfansanat' ); ?>">
			<?php echo erfan_icon( 'chevron-right', array( 'size' => 22 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</button>

		<button type="button" class="erfan-lightbox__nav erfan-lightbox__nav--next" data-lightbox-next aria-label="<?php esc_attr_e( 'تصویر بعدی', 'erfansanat' ); ?>">
			<?php echo erfan_icon( 'chevron-left', array( 'size' => 22 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</button>
	</div>

	<footer class="erfan-lightbox__footer">
		<p class="erfan-lightbox__counter" data-lightbox-counter></p>
		<p class="erfan-lightbox__caption" data-lightbox-caption></p>
	</footer>
</div>
