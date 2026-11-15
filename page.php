<?php
/**
 * Generic page template.
 *
 * @package ErfanSanat
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<div class="page-single">
	<header class="page-header section section--tight">
		<div class="shell">
			<?php get_template_part( 'templates/parts/breadcrumbs' ); ?>

			<h1 class="page-header__title h1 mt-4"><?php the_title(); ?></h1>
		</div>
	</header>

	<div class="section section--tight">
		<div class="shell">
			<div class="page-layout grid gap-10 lg:grid-cols-[1fr_320px] lg:items-start">
				<article <?php post_class( 'page-content' ); ?>>
					<?php
					if ( has_post_thumbnail() ) {
						echo '<figure class="page-content__media media-frame media-frame--16x9 mb-8">';
						the_post_thumbnail( 'erfan-hero', array( 'loading' => 'eager', 'fetchpriority' => 'high' ) );
						echo '</figure>';
					}
					?>

					<div class="entry-content">
						<?php
						while ( have_posts() ) {
							the_post();
							the_content();
							wp_link_pages(
								array(
									'before' => '<nav class="page-links" aria-label="' . esc_attr__( 'صفحات', 'erfansanat' ) . '">',
									'after'  => '</nav>',
								)
							);
						}
						?>
					</div>
				</article>

				<aside class="page-layout__sidebar" aria-label="<?php esc_attr_e( 'اطلاعات تماس', 'erfansanat' ); ?>">
					<?php get_template_part( 'templates/parts/contact-card' ); ?>

					<?php if ( is_active_sidebar( 'sidebar-blog' ) ) : ?>
						<div class="page-layout__widgets mt-8">
							<?php dynamic_sidebar( 'sidebar-blog' ); ?>
						</div>
					<?php endif; ?>
				</aside>
			</div>
		</div>
	</div>

	<?php get_template_part( 'templates/parts/cta-band' ); ?>
</div>
<?php
get_footer();
