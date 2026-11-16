<?php
/**
 * Home: featured packages.
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

$args = array();
if ( sanirma_is_on( 'pkg_only_popular' ) ) {
	$args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery
		array(
			'key'     => '_sanirma_popular',
			'value'   => '1',
			'compare' => '=',
		),
	);
}

$query = sanirma_query( 'sanirma_package', (int) sanirma_opt( 'pkg_count', 2 ), $args );
if ( ! $query->have_posts() ) {
	return;
}
$container = sanirma_container();
$cols      = sanirma_grid_cols( sanirma_opt( 'pkg_cols', '2' ) );
?>
<section class="bg-night-900 py-20 md:py-28">
	<div class="<?php echo esc_attr( $container ); ?> mx-auto px-5 md:px-8">
		<div class="flex flex-wrap items-end justify-between gap-6">
			<?php
			sanirma_section_heading(
				array(
					'eyebrow' => sanirma_opt( 'pkg_eyebrow' ),
					'title1'  => sanirma_opt( 'pkg_title1' ),
					'title2'  => sanirma_opt( 'pkg_title2' ),
				)
			);
			?>
			<div class="reveal mb-10 md:mb-14" style="transition-delay:150ms;--y:26px">
				<?php sanirma_button( sanirma_opt( 'pkg_btn' ), '/packages', 'ghost' ); ?>
			</div>
		</div>

		<div class="grid <?php echo esc_attr( $cols ); ?> gap-6">
			<?php
			$i = 0;
			while ( $query->have_posts() ) :
				$query->the_post();
				?>
				<div class="reveal" style="transition-delay:<?php echo (int) ( ( $i % 3 ) * 130 ); ?>ms;--y:26px">
					<?php get_template_part( 'template-parts/cards/package' ); ?>
				</div>
				<?php
				$i++;
			endwhile;
			wp_reset_postdata();
			?>
		</div>
	</div>
</section>
