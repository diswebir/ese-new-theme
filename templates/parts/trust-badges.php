<?php
/**
 * Trust badges.
 *
 * @package ErfanSanat
 *
 * @var array<int, array{icon: string, title: string, text: string}> $badges
 * @var int $columns
 */

defined( 'ABSPATH' ) || exit;

/* `$args` is provided by `get_template_part()`; `View::render()` extracts the same keys. */
$args = (array) ( $args ?? array() );

$badges = (array) ( $badges ?? $args['badges'] ?? \ErfanSanat\Content\FrontPage::trust_badges() );
$columns = max( 1, min( 4, (int) ( $columns ?? 3 ) ) );

if ( ! $badges ) {
	return;
}

$grid = array(
	1 => 'grid-cols-1',
	2 => 'grid-cols-1 sm:grid-cols-2',
	3 => 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-3',
	4 => 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-4',
);
?>
<ul class="badges grid gap-5 <?php echo esc_attr( $grid[ $columns ] ); ?>">
	<?php foreach ( $badges as $badge ) : ?>
		<li class="badge feature">
			<span class="badge__icon feature__icon" aria-hidden="true">
				<?php echo erfan_icon( (string) $badge['icon'], array( 'size' => 26 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</span>

			<span class="badge__body">
				<strong class="feature__title"><?php echo esc_html( (string) $badge['title'] ); ?></strong>
				<span class="feature__text"><?php echo esc_html( (string) $badge['text'] ); ?></span>
			</span>
		</li>
	<?php endforeach; ?>
</ul>
