<?php
/**
 * Section heading block.
 *
 * @package ErfanSanat
 *
 * @var string $eyebrow
 * @var string $title
 * @var string $text
 * @var string $link
 * @var string $label
 * @var string $align
 * @var string $id
 */

defined( 'ABSPATH' ) || exit;

/* `$args` is provided by `get_template_part()`; `View::render()` extracts the same keys. */
$args = (array) ( $args ?? array() );

$eyebrow = (string) ( $eyebrow ?? $args['eyebrow'] ?? '' );
$title = (string) ( $title ?? $args['title'] ?? '' );
$text = (string) ( $text ?? $args['text'] ?? '' );
$link = (string) ( $link ?? $args['link'] ?? '' );
$label = (string) ( $label ?? $args['label'] ?? __( 'مشاهدهٔ همه', 'erfansanat' ) );
$align = (string) ( $align ?? $args['align'] ?? '' );
$id = (string) ( $id ?? $args['id'] ?? '' );

if ( '' === $title && '' === $eyebrow ) {
	return;
}
?>
<div class="section-head section-head--split<?php echo 'center' === $align ? ' section-head--center' : ''; ?>">
	<div class="section-head__text">
		<?php if ( '' !== $eyebrow ) : ?>
			<p class="eyebrow"><?php echo esc_html( $eyebrow ); ?></p>
		<?php endif; ?>

		<?php if ( '' !== $title ) : ?>
			<h2 class="section-title h3"<?php echo '' !== $id ? ' id="' . esc_attr( $id ) . '"' : ''; ?>><?php echo esc_html( $title ); ?></h2>
		<?php endif; ?>

		<?php if ( '' !== $text ) : ?>
			<p class="section-lead"><?php echo esc_html( $text ); ?></p>
		<?php endif; ?>
	</div>

	<?php if ( '' !== $link ) : ?>
		<a class="btn btn--ghost btn--sm section-head__link" href="<?php echo esc_url( $link ); ?>">
			<span><?php echo esc_html( $label ); ?></span>
			<?php echo erfan_icon( 'arrow-left', array( 'size' => 16 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</a>
	<?php endif; ?>
</div>
