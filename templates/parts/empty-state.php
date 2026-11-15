<?php
/**
 * Empty results state.
 *
 * @package ErfanSanat
 *
 * @var string $title
 * @var string $text
 * @var array{label: string, url: string}|null $action
 */

defined( 'ABSPATH' ) || exit;

/* `$args` is provided by `get_template_part()`; `View::render()` extracts the same keys. */
$args = (array) ( $args ?? array() );

$title = (string) ( $title ?? $args['title'] ?? __( 'موردی یافت نشد', 'erfansanat' ) );
$text = (string) ( $text ?? $args['text'] ?? '' );
$action = $action ?? null;
?>
<div class="empty-state text-center py-16">
	<span class="empty-state__icon" aria-hidden="true">
		<?php echo erfan_icon( 'search', array( 'size' => 46 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	</span>

	<p class="empty-state__title h5 mt-5"><?php echo esc_html( $title ); ?></p>

	<?php if ( '' !== $text ) : ?>
		<p class="empty-state__text text-content-muted max-w-xl mx-auto mt-2"><?php echo esc_html( $text ); ?></p>
	<?php endif; ?>

	<?php if ( is_array( $action ) && ! empty( $action['url'] ) ) : ?>
		<p class="mt-6">
			<a class="btn btn--accent" href="<?php echo esc_url( (string) $action['url'] ); ?>">
				<?php echo erfan_icon( 'headset', array( 'size' => 18 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span><?php echo esc_html( (string) ( $action['label'] ?? __( 'بازگشت به فروشگاه', 'erfansanat' ) ) ); ?></span>
			</a>
		</p>
	<?php endif; ?>
</div>
