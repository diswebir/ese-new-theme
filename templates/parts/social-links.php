<?php
/**
 * Social profile links built from the company settings.
 *
 * @package ErfanSanat
 */

defined( 'ABSPATH' ) || exit;

$erfan_socials = erfan_social_links();

if ( ! $erfan_socials ) {
	return;
}

$erfan_labels = array(
	'instagram' => __( 'اینستاگرام', 'erfansanat' ),
	'telegram'  => __( 'تلگرام', 'erfansanat' ),
	'linkedin'  => __( 'لینکدین', 'erfansanat' ),
	'whatsapp'  => __( 'واتس‌اپ', 'erfansanat' ),
);
?>
<ul class="socials flex items-center gap-2">
	<?php foreach ( $erfan_socials as $erfan_network => $erfan_url ) : ?>
		<?php if ( ! isset( $erfan_labels[ $erfan_network ] ) ) : ?>
			<?php continue; ?>
		<?php endif; ?>

		<li class="socials__item">
			<a class="icon-btn icon-btn--plain socials__link" href="<?php echo esc_url( (string) $erfan_url ); ?>" target="_blank" rel="noopener noreferrer nofollow">
				<?php echo erfan_icon( (string) $erfan_network, array( 'size' => 18 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span class="screen-reader-text"><?php echo esc_html( $erfan_labels[ $erfan_network ] ); ?></span>
			</a>
		</li>
	<?php endforeach; ?>
</ul>
