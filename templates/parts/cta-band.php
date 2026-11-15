<?php
/**
 * Closing call-to-action band (about the phone CTA on the live site).
 *
 * @package ErfanSanat
 */

defined( 'ABSPATH' ) || exit;

?>
<section class="cta-band section section--tight" aria-labelledby="erfan-cta-title">
	<div class="shell">
		<div class="cta-band__inner flex flex-col items-center gap-6 text-center md:flex-row md:justify-between md:text-right">
			<div class="cta-band__text">
				<p class="eyebrow"><?php esc_html_e( 'مشاورهٔ تخصصی', 'erfansanat' ); ?></p>
				<h2 class="cta-band__title h3" id="erfan-cta-title"><?php esc_html_e( 'پروژهٔ روشنایی دارید؟ ما طراحی و اجرا را انجام می‌دهیم.', 'erfansanat' ); ?></h2>
				<p class="text-content-muted"><?php esc_html_e( 'کارشناسان عرفان صنعت از انتخاب تجهیزات تا نصب نهایی همراه شما هستند.', 'erfansanat' ); ?></p>
			</div>

			<div class="cta-band__actions flex flex-wrap items-center justify-center gap-3">
				<a class="btn btn--accent btn--lg" href="<?php echo esc_url( erfan_quote_url() ); ?>">
					<?php echo erfan_icon( 'file', array( 'size' => 18 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span><?php esc_html_e( 'درخواست پیش‌فاکتور', 'erfansanat' ); ?></span>
				</a>

				<?php get_template_part( 'templates/parts/phone-button', null, array( 'style' => 'btn--outline-light' ) ); ?>
			</div>
		</div>
	</div>
</section>
