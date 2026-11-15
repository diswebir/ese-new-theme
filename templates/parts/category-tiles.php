<?php
/**
 * Category tiles (project types + shop categories).
 *
 * @package ErfanSanat
 *
 * @var array<int, array{term: \WP_Term, url: string, image: string, count: int}> $tiles
 * @var int $columns
 */

defined( 'ABSPATH' ) || exit;

/* `$args` is provided by `get_template_part()`; `View::render()` extracts the same keys. */
$args = (array) ( $args ?? array() );

$tiles = (array) ( $tiles ?? $args['tiles'] ?? \ErfanSanat\Content\FrontPage::category_tiles() );

if ( ! $tiles ) {
	return;
}
?>
<ul class="tiles grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
	<?php foreach ( $tiles as $tile ) : ?>
		<li class="tile-card card card--interactive">
			<a class="tile-card__link" href="<?php echo esc_url( (string) $tile['url'] ); ?>">
				<?php if ( '' !== (string) $tile['image'] ) : ?>
					<span class="tile-card__media media-frame">
						<img src="<?php echo esc_url( (string) $tile['image'] ); ?>" alt="<?php echo esc_attr( $tile['term']->name ); ?>" loading="lazy" decoding="async">
					</span>
				<?php endif; ?>

				<span class="tile-card__body">
					<span class="tile-card__title h6"><?php echo esc_html( $tile['term']->name ); ?></span>

					<?php if ( '' !== trim( (string) $tile['term']->description ) ) : ?>
						<span class="tile-card__text clamp-2"><?php echo esc_html( wp_strip_all_tags( $tile['term']->description ) ); ?></span>
					<?php endif; ?>

					<span class="tile-card__count">
						<?php
						printf(
							/* translators: %s: number of items. */
							esc_html__( '%s مورد', 'erfansanat' ),
							esc_html( erfan_number( (int) $tile['count'] ) )
						);
						?>
						<?php echo erfan_icon( 'arrow-left', array( 'size' => 16 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</span>
				</span>
			</a>
		</li>
	<?php endforeach; ?>
</ul>
