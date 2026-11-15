<?php
/**
 * Compact contact details (footer / sidebar).
 *
 * @package ErfanSanat
 */

defined( 'ABSPATH' ) || exit;

$erfan_phone = (string) erfan_company( 'phone' );
?>
<ul class="contact-list space-y-3 text-sm">
	<?php if ( '' !== $erfan_phone ) : ?>
		<li class="contact-list__item flex items-start gap-2">
			<?php echo erfan_icon( 'phone', array( 'size' => 18 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<a href="<?php echo esc_url( erfan_tel_link() ); ?>" dir="ltr"><?php echo esc_html( erfan_fa_digits( $erfan_phone ) ); ?></a>
		</li>
	<?php endif; ?>

	<?php if ( '' !== (string) erfan_company( 'email' ) ) : ?>
		<li class="contact-list__item flex items-start gap-2">
			<?php echo erfan_icon( 'mail', array( 'size' => 18 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<a href="mailto:<?php echo esc_attr( (string) erfan_company( 'email' ) ); ?>" dir="ltr"><?php echo esc_html( (string) erfan_company( 'email' ) ); ?></a>
		</li>
	<?php endif; ?>

	<?php if ( '' !== (string) erfan_company( 'address' ) ) : ?>
		<li class="contact-list__item flex items-start gap-2">
			<?php echo erfan_icon( 'pin', array( 'size' => 18 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<span><?php echo esc_html( (string) erfan_company( 'address' ) ); ?></span>
		</li>
	<?php endif; ?>

	<?php if ( '' !== (string) erfan_company( 'whatsapp' ) ) : ?>
		<li class="contact-list__item flex items-start gap-2">
			<?php echo erfan_icon( 'whatsapp', array( 'size' => 18 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<a href="<?php echo esc_url( erfan_whatsapp_link( __( 'سلام، برای مشاورهٔ نورپردازی پروژه می‌خواستم راهنمایی بگیرم.', 'erfansanat' ) ) ); ?>" target="_blank" rel="noopener noreferrer">
				<?php esc_html_e( 'مشاوره در واتس‌اپ', 'erfansanat' ); ?>
			</a>
		</li>
	<?php endif; ?>
</ul>
