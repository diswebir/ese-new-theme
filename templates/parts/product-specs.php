<?php
/**
 * Product specification table + identifiers + FAQ.
 *
 * @package ErfanSanat
 *
 * @var int    $post_id
 * @var string $title
 * @var bool   $compact
 */

defined( 'ABSPATH' ) || exit;

/* `$args` is provided by `get_template_part()`; `View::render()` extracts the same keys. */
$args = (array) ( $args ?? array() );

$post_id = (int) ( $post_id ?? $args['post_id'] ?? get_the_ID() );
$rows    = erfan_product_specs( $post_id );

if ( ! $rows ) {
	return;
}

$title = (string) ( $title ?? $args['title'] ?? __( 'شناسه‌های رسمی کالا', 'erfansanat' ) );
$compact = (bool) ( $compact ?? $args['compact'] ?? false );
?>
<div class="product-identifiers<?php echo $compact ? ' product-identifiers--compact' : ''; ?>">
	<?php if ( '' !== $title ) : ?>
		<h3 class="h5 mb-4"><?php echo esc_html( $title ); ?></h3>
	<?php endif; ?>

	<div class="spec-list overflow-hidden rounded-lg border border-border">
		<?php
		foreach ( $rows as $index => $row ) :
			$row_class = 'spec-list__row' . ( 0 === $index ? ' spec-list__row--first' : '' );
			?>
			<div class="<?php echo esc_attr( $row_class ); ?>">
				<span class="spec-list__key"><?php echo esc_html( $row['label'] ); ?></span>

				<span class="spec-list__value">
					<?php if ( 'national_code' === $row['key'] || 'gs1_id' === $row['key'] ) : ?>
						<span class="copy-row">
							<code class="copy-row__value" dir="ltr"><?php echo esc_html( $row['value'] ); ?></code>
							<button type="button" class="erfan-copy icon-btn icon-btn--plain icon-btn--sm" data-copy data-copy-text="<?php echo esc_attr( $row['value'] ); ?>">
								<?php echo erfan_icon( 'copy', array( 'size' => 15 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								<span class="screen-reader-text"><?php esc_html_e( 'کپی کد', 'erfansanat' ); ?></span>
							</button>
						</span>
					<?php else : ?>
						<?php echo esc_html( $row['value'] ); ?>
					<?php endif; ?>
				</span>
			</div>
		<?php endforeach; ?>
	</div>
</div>
