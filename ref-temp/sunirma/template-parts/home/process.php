<?php
/**
 * Home: service chain / process.
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

$query = sanirma_query( 'sanirma_service', (int) sanirma_opt( 'proc_count', 6 ) );
if ( ! $query->have_posts() ) {
	return;
}
$container = sanirma_container();
?>
<section class="bg-night-950 py-20 md:py-28 border-y border-cream/5">
	<div class="<?php echo esc_attr( $container ); ?> mx-auto px-5 md:px-8">
		<?php
		sanirma_section_heading(
			array(
				'eyebrow' => sanirma_opt( 'proc_eyebrow' ),
				'title1'  => sanirma_opt( 'proc_title1' ),
				'title2'  => sanirma_opt( 'proc_title2' ),
				'desc'    => sanirma_opt( 'proc_desc' ),
			)
		);
		?>
		<div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
			<?php
			$i = 0;
			while ( $query->have_posts() ) :
				$query->the_post();
				?>
				<div class="reveal" style="transition-delay:<?php echo (int) ( ( $i % 3 ) * 120 ); ?>ms;--y:26px">
					<?php get_template_part( 'template-parts/cards/service', null, array( 'index' => $i ) ); ?>
				</div>
				<?php
				$i++;
			endwhile;
			wp_reset_postdata();
			?>
		</div>
	</div>
</section>
