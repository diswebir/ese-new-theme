<?php
/**
 * Social sharing row.
 *
 * @package ErfanSanat
 */

defined( 'ABSPATH' ) || exit;

$erfan_links = erfan_share_links();

if ( ! $erfan_links ) {
	return;
}
?>
<div class="share-row flex flex-wrap items-center gap-3 mt-8">
	<span class="share-row__label text-sm text-content-muted"><?php esc_html_e( 'اشتراک‌گذاری:', 'erfansanat' ); ?></span>

	<ul class="flex items-center gap-2">
		<?php foreach ( $erfan_links as $erfan_key => $erfan_link ) : ?>
			<li>
				<a class="icon-btn icon-btn--plain" href="<?php echo esc_url( (string) $erfan_link['url'] ); ?>" target="_blank" rel="noopener noreferrer nofollow" aria-label="<?php echo esc_attr( (string) $erfan_link['label'] ); ?>">
					<?php echo erfan_icon( (string) $erfan_link['icon'], array( 'size' => 18 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</a>
			</li>
		<?php endforeach; ?>

		<li>
			<button type="button" class="icon-btn icon-btn--plain erfan-copy" data-copy data-copy-text="<?php echo esc_url( (string) get_permalink() ); ?>" aria-label="<?php esc_attr_e( 'کپی نشانی صفحه', 'erfansanat' ); ?>">
				<?php echo erfan_icon( 'copy', array( 'size' => 18 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</button>
		</li>
	</ul>
</div>
