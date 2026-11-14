<?php
/**
 * Blog index / fallback template.
 *
 * @package ErfanSanat
 */

defined( 'ABSPATH' ) || exit;

get_header();

$erfan_page_id = (int) get_option( 'page_for_posts' );
?>
<div class="blog-index">
	<header class="archive-header section section--tight">
		<div class="shell">
			<?php get_template_part( 'templates/parts/breadcrumbs' ); ?>

			<h1 class="archive-header__title h1 mt-4">
				<?php
				echo esc_html(
					$erfan_page_id > 0
						? get_the_title( $erfan_page_id )
						: __( 'مقالات و راهنمای نورپردازی', 'erfansanat' )
				);
				?>
			</h1>

			<?php if ( $erfan_page_id > 0 && has_excerpt( $erfan_page_id ) ) : ?>
				<p class="section-lead mt-3"><?php echo esc_html( get_the_excerpt( $erfan_page_id ) ); ?></p>
			<?php endif; ?>
		</div>
	</header>

	<div class="section section--tight">
		<div class="shell">
			<div class="grid gap-10 lg:grid-cols-[1fr_320px] lg:items-start">
				<div class="blog-index__results">
					<?php if ( have_posts() ) : ?>
						<div class="posts-grid grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
							<?php
							while ( have_posts() ) :
								the_post();
								get_template_part( 'templates/parts/card-post', null, array( 'post_id' => (int) get_the_ID() ) );
							endwhile;
							?>
						</div>

						<div class="mt-10">
							<?php erfan_pagination(); ?>
						</div>
					<?php else : ?>
						<?php
						get_template_part(
							'templates/parts/empty-state',
							null,
							array(
								'title' => __( 'هنوز مطلبی منتشر نشده است', 'erfansanat' ),
								'text'  => __( 'به‌زودی مقالات تخصصی نورپردازی در این بخش منتشر می‌شود.', 'erfansanat' ),
							)
						);
						?>
					<?php endif; ?>
				</div>

				<?php get_sidebar(); ?>
			</div>
		</div>
	</div>
</div>
<?php
get_footer();
