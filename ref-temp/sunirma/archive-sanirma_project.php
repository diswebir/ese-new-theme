<?php
/**
 * Projects archive.
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

get_header();

sanirma_page_hero(
	array(
		'eyebrow' => sanirma_opt( 'arc_prj_eyebrow' ),
		'title'   => sanirma_opt( 'arc_prj_title' ),
		'desc'    => sanirma_opt( 'arc_prj_desc' ),
		'image'   => sanirma_image_url( sanirma_opt( 'arc_prj_image' ) ),
	)
);

$container = sanirma_container();
$cols      = sanirma_grid_cols( sanirma_opt( 'arc_prj_cols', '3' ) );
?>
<section class="bg-night-900 py-14 md:py-20">
	<div class="<?php echo esc_attr( $container ); ?> mx-auto px-5 md:px-8">
		<?php if ( have_posts() ) : ?>
			<h2 class="sr-only">فهرست پروژه‌ها</h2>
			<div class="grid <?php echo esc_attr( $cols ); ?> gap-6">
				<?php
				while ( have_posts() ) :
					the_post();
					?>
					<div class="reveal" style="--y:26px"><?php get_template_part( 'template-parts/cards/project' ); ?></div>
					<?php
				endwhile;
				?>
			</div>
			<?php sanirma_pagination(); ?>
		<?php else : ?>
			<?php get_template_part( 'template-parts/parts/empty', null, array( 'text' => 'هنوز پروژه‌ای ثبت نشده است.' ) ); ?>
		<?php endif; ?>
	</div>
</section>
<?php
get_template_part( 'template-parts/home/cta' );
get_footer();
