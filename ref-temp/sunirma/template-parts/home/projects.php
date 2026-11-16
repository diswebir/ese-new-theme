<?php
/**
 * Home: recent projects.
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

$query = sanirma_query( 'sanirma_project', (int) sanirma_opt( 'proj_count', 3 ) );
if ( ! $query->have_posts() ) {
	return;
}
$container = sanirma_container();
?>
<section class="bg-night-950 py-20 md:py-28 border-t border-cream/5">
	<div class="<?php echo esc_attr( $container ); ?> mx-auto px-5 md:px-8">
		<div class="flex flex-wrap items-end justify-between gap-6">
			<?php
			sanirma_section_heading(
				array(
					'eyebrow' => sanirma_opt( 'proj_eyebrow' ),
					'title1'  => sanirma_opt( 'proj_title1' ),
					'title2'  => sanirma_opt( 'proj_title2' ),
				)
			);
			?>
			<div class="reveal mb-10 md:mb-14" style="transition-delay:150ms;--y:26px">
				<?php sanirma_button( sanirma_opt( 'proj_btn' ), '/projects', 'ghost' ); ?>
			</div>
		</div>
		<div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
			<?php
			$i = 0;
			while ( $query->have_posts() ) :
				$query->the_post();
				?>
				<div class="reveal" style="transition-delay:<?php echo (int) ( ( $i % 3 ) * 130 ); ?>ms;--y:26px">
					<?php get_template_part( 'template-parts/cards/project' ); ?>
				</div>
				<?php
				$i++;
			endwhile;
			wp_reset_postdata();
			?>
		</div>
	</div>
</section>
