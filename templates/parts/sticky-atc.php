<?php
/**
 * Sticky add-to-cart bar for product pages.
 *
 * @package ErfanSanat
 *
 * @var int    $post_id
 * @var string $price
 */

defined( 'ABSPATH' ) || exit;

/* `$args` is provided by `get_template_part()`; `View::render()` extracts the same keys. */
$args = (array) ( $args ?? array() );

$post_id = (int) ( $post_id ?? $args['post_id'] ?? get_the_ID() );

if ( $post_id <= 0 ) {
	return;
}

$inquiry = erfan_is_inquiry_only( $post_id );
?>
<div class="sticky-atc" data-sticky-atc aria-hidden="true">
	<div class="shell">
		<div class="sticky-atc__inner flex items-center justify-between gap-4">
			<div class="sticky-atc__info">
				<span class="sticky-atc__title clamp-1"><?php echo esc_html( get_the_title( $post_id ) ); ?></span>

				<?php if ( $inquiry ) : ?>
					<span class="sticky-atc__price price price--on-request"><?php esc_html_e( 'استعلام قیمت', 'erfansanat' ); ?></span>
				<?php else : ?>
					<?php echo wp_kses_post( erfan_price_html( $post_id, false ) ); ?>
				<?php endif; ?>
			</div>

			<?php if ( $inquiry ) : ?>
				<a class="btn btn--accent" href="<?php echo esc_url( erfan_quote_url( $post_id ) ); ?>">
					<?php echo erfan_icon( 'file', array( 'size' => 18 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span><?php esc_html_e( 'استعلام قیمت', 'erfansanat' ); ?></span>
				</a>
			<?php else : ?>
				<button type="button" class="btn btn--accent" data-sticky-atc-action>
					<?php echo erfan_icon( 'cart', array( 'size' => 18 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span><?php esc_html_e( 'افزودن به سبد خرید', 'erfansanat' ); ?></span>
				</button>
			<?php endif; ?>
		</div>
	</div>
</div>
