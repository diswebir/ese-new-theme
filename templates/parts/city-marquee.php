<?php
/**
 * City marquee — the «مجری پروژه در شهرهای ایران» band.
 *
 * @package ErfanSanat
 *
 * @var string[] $cities
 * @var string   $title
 */

defined( 'ABSPATH' ) || exit;

/* `$args` is provided by `get_template_part()`; `View::render()` extracts the same keys. */
$args = (array) ( $args ?? array() );

$cities = (array) ( $cities ?? $args['cities'] ?? \ErfanSanat\Content\FrontPage::cities() );

if ( ! $cities ) {
	return;
}

$title = (string) ( $title ?? $args['title'] ?? __( 'اجرای پروژه در شهرهای مختلف ایران', 'erfansanat' ) );
?>
<section class="section section--tight section--muted" aria-labelledby="erfan-cities-title">
	<div class="shell">
		<h2 class="section-title h5 text-center" id="erfan-cities-title"><?php echo esc_html( $title ); ?></h2>
	</div>

	<div class="marquee" data-marquee>
		<div class="marquee__track">
			<?php
			/* The list is printed twice so the CSS animation loops seamlessly. */
			for ( $erfan_pass = 0; $erfan_pass < 2; $erfan_pass++ ) :
				?>
				<ul class="marquee__group"<?php echo $erfan_pass > 0 ? ' aria-hidden="true"' : ''; ?>>
					<?php foreach ( $cities as $erfan_city ) : ?>
						<?php
						$erfan_term = taxonomy_exists( 'city' ) ? get_term_by( 'name', (string) $erfan_city, 'city' ) : false;
						$erfan_url  = $erfan_term instanceof \WP_Term ? (string) get_term_link( $erfan_term ) : '';
						?>
						<li class="marquee__item">
							<?php if ( '' !== $erfan_url ) : ?>
								<a class="logo-tile" href="<?php echo esc_url( $erfan_url ); ?>">
									<span><?php echo esc_html( (string) $erfan_city ); ?></span>
								</a>
							<?php else : ?>
								<span class="logo-tile">
									<span><?php echo esc_html( (string) $erfan_city ); ?></span>
								</span>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endfor; ?>
		</div>
	</div>
</section>
