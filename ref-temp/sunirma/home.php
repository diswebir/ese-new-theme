<?php
/**
 * Blog index / fallback.
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

get_header();

$blog_page = (int) get_option( 'page_for_posts' );
sanirma_page_hero(
	array(
		'eyebrow' => sanirma_opt( 'arc_blog_eyebrow' ),
		'title'   => $blog_page ? get_the_title( $blog_page ) : sanirma_opt( 'arc_blog_title' ),
		'desc'    => sanirma_opt( 'arc_blog_desc' ),
		'image'   => $blog_page ? sanirma_thumb( $blog_page ) : '',
	)
);

$container   = sanirma_container();
$has_sidebar = sanirma_is_on( 'blog_sidebar' ) && is_active_sidebar( 'blog-sidebar' );
$cols        = sanirma_grid_cols( sanirma_opt( 'blog_cols', '2' ) );
?>
<section class="bg-night-900 py-16 md:py-20">
	<div class="<?php echo esc_attr( $container ); ?> mx-auto px-5 md:px-8 grid <?php echo $has_sidebar ? 'lg:grid-cols-[1fr_320px]' : 'grid-cols-1'; ?> gap-10">
		<div>
			<?php if ( have_posts() ) : ?>
				<h2 class="sr-only">فهرست مقالات</h2>
			<div class="grid <?php echo esc_attr( $cols ); ?> gap-6">
					<?php
					while ( have_posts() ) :
						the_post();
						?>
						<div class="reveal" style="--y:26px"><?php get_template_part( 'template-parts/cards/post' ); ?></div>
						<?php
					endwhile;
					?>
				</div>
				<?php sanirma_pagination(); ?>
			<?php else : ?>
				<?php get_template_part( 'template-parts/parts/empty', null, array( 'text' => 'هنوز مقاله‌ای منتشر نشده است.' ) ); ?>
			<?php endif; ?>
		</div>
		<?php if ( $has_sidebar ) : ?>
			<aside class="sanirma-sidebar"><?php get_sidebar(); ?></aside>
		<?php endif; ?>
	</div>
</section>
<?php
get_footer();
