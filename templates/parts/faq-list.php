<?php
/**
 * FAQ accordion.
 *
 * @package ErfanSanat
 *
 * @var array<int, array{question: string, answer: string}> $items
 * @var string $title
 * @var string $id
 */

defined( 'ABSPATH' ) || exit;

/* `$args` is provided by `get_template_part()`; `View::render()` extracts the same keys. */
$args = (array) ( $args ?? array() );

$items = (array) ( $items ?? $args['items'] ?? array() );

if ( ! $items ) {
	return;
}

$title = (string) ( $title ?? $args['title'] ?? __( 'پرسش‌های متداول', 'erfansanat' ) );
$id = (string) ( $id ?? $args['id'] ?? '' );
?>
<div class="faq-list"<?php echo '' !== $id ? ' id="' . esc_attr( $id ) . '"' : ''; ?>>
	<?php if ( '' !== $title ) : ?>
		<h3 class="h4 mb-5"><?php echo esc_html( $title ); ?></h3>
	<?php endif; ?>

	<div class="accordion" data-accordion="single">
		<?php foreach ( $items as $index => $item ) : ?>
			<?php
			$panel_id = 'erfan-faq-' . ( '' !== $id ? sanitize_html_class( $id ) . '-' : '' ) . ( (int) $index + 1 );
			$open     = 0 === (int) $index;
			?>
			<div class="accordion__item<?php echo $open ? ' is-open' : ''; ?>">
				<button
					type="button"
					class="accordion__trigger"
					id="<?php echo esc_attr( $panel_id ); ?>-trigger"
					aria-expanded="<?php echo $open ? 'true' : 'false'; ?>"
					aria-controls="<?php echo esc_attr( $panel_id ); ?>"
					data-accordion-trigger
				>
					<span class="accordion__label"><?php echo esc_html( $item['question'] ); ?></span>
					<?php echo erfan_icon( 'chevron-down', array( 'size' => 20, 'class' => 'accordion__icon' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</button>

				<div class="accordion__panel" id="<?php echo esc_attr( $panel_id ); ?>" role="region" aria-labelledby="<?php echo esc_attr( $panel_id ); ?>-trigger" data-accordion-panel data-open="<?php echo $open ? 'true' : 'false'; ?>">
					<div class="accordion__content entry-content">
						<?php echo wp_kses_post( wpautop( $item['answer'] ) ); ?>
					</div>
				</div>
			</div>
		<?php endforeach; ?>
	</div>
</div>
