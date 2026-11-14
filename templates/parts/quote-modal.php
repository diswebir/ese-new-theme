<?php
/**
 * Quote / consultation drawer, printed once in the footer.
 *
 * Opened by any `[data-overlay-open="erfan-quote"]` trigger; product buttons
 * pass `data-quote-product` (and optionally `data-quote-name`) so the form
 * knows which product the enquiry is about.
 *
 * @package ErfanSanat
 */

defined( 'ABSPATH' ) || exit;
?>
<div id="erfan-quote" class="erfan-drawer erfan-drawer--quote" data-overlay role="dialog" aria-modal="true" aria-labelledby="erfan-quote-title" hidden>
	<div class="erfan-backdrop" data-overlay-backdrop></div>

	<div class="erfan-drawer__panel">
		<header class="erfan-drawer__header">
			<h2 class="erfan-drawer__title h5" id="erfan-quote-title"><?php esc_html_e( 'استعلام قیمت و مشاوره', 'erfansanat' ); ?></h2>

			<button type="button" class="icon-btn icon-btn--plain" data-overlay-close>
				<?php echo erfan_icon( 'close', array( 'size' => 20 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span class="screen-reader-text"><?php esc_html_e( 'بستن', 'erfansanat' ); ?></span>
			</button>
		</header>

		<div class="erfan-drawer__body">
			<p class="quote-modal__product text-sm text-content-muted" data-quote-product-name hidden></p>

			<?php
			get_template_part(
				'templates/parts/form-lead',
				null,
				array(
					'type'     => 'quote',
					'title'    => '',
					'subtitle' => __( 'اطلاعات تماس و مشخصات پروژه را ثبت کنید؛ کارشناسان ما قیمت و زمان تحویل را اعلام می‌کنند.', 'erfansanat' ),
					'compact'  => true,
				)
			);
			?>
		</div>

		<footer class="erfan-drawer__footer">
			<?php get_template_part( 'templates/parts/contact-card' ); ?>
		</footer>
	</div>
</div>
