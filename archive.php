<?php
/**
 * Generic archive (categories, tags, authors, dates, custom taxonomies).
 *
 * @package ErfanSanat
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<div class="archive-page">
	<header class="archive-header section section--tight">
		<div class="shell">
			<?php get_template_part( 'templates/parts/breadcrumbs' ); ?>

			<h1 class="archive-header__title h1 mt-4"><?php echo esc_html( get_the_archive_title() ); ?></h1>

			<?php if ( '' !== (string) get_the_archive_description() ) : ?>
				<div class="archive-header__description entry-content mt-3"><?php echo wp_kses_post( get_the_archive_description() ); ?></div>
			<?php endif; ?>
		</div>
	</header>

	<div class="section section--tight">
		<div class="shell">
			<div class="grid gap-10 lg:grid-cols-[1fr_320px] lg:items-start">
				<div class="archive-page__results">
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
								'title'  => __( 'موردی یافت نشد', 'erfansanat' ),
								'text'   => __( 'به‌زودی محتوای این بخش منتشر می‌شود. برای مشاوره با ما تماس بگیرید.', 'erfansanat' ),
								'action' => array(
									'label' => __( 'استعلام قیمت', 'erfansanat' ),
									'url'   => erfan_quote_url(),
								),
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
