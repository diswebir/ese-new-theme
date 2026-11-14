<?php
/**
 * Statistics band.
 *
 * @package ErfanSanat
 *
 * @var array<int, array{value: string, label: string, icon: string}> $stats
 */

defined( 'ABSPATH' ) || exit;

/* `$args` is provided by `get_template_part()`; `View::render()` extracts the same keys. */
$args = (array) ( $args ?? array() );

$stats = (array) ( $stats ?? $args['stats'] ?? \ErfanSanat\Content\FrontPage::stats() );

if ( ! $stats ) {
	return;
}
?>
<ul class="stats grid grid-cols-2 gap-6 lg:grid-cols-4">
	<?php foreach ( $stats as $stat ) : ?>
		<li class="stat">
			<span class="stat__icon" aria-hidden="true">
				<?php echo erfan_icon( (string) $stat['icon'], array( 'size' => 24 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</span>
			<span class="stat__value"><?php echo esc_html( (string) $stat['value'] ); ?></span>
			<span class="stat__label"><?php echo esc_html( (string) $stat['label'] ); ?></span>
		</li>
	<?php endforeach; ?>
</ul>
