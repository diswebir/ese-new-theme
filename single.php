<?php
/**
 * Single post.
 *
 * @package ErfanSanat
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();

	$erfan_categories = get_the_category();
	$erfan_content    = apply_filters( 'the_content', get_the_content() );
	?>
	<article <?php post_class( 'single-post' ); ?>>
		<header class="single-post__header section section--tight">
			<div class="shell shell--narrow">
				<?php get_template_part( 'templates/parts/breadcrumbs' ); ?>

				<?php if ( $erfan_categories ) : ?>
					<div class="flex flex-wrap gap-2 mt-4">
						<?php foreach ( $erfan_categories as $erfan_category ) : ?>
							<a class="chip chip--xs" href="<?php echo esc_url( (string) get_category_link( $erfan_category->term_id ) ); ?>"><?php echo esc_html( $erfan_category->name ); ?></a>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>

				<h1 class="single-post__title h1 mt-4"><?php the_title(); ?></h1>

				<?php get_template_part( 'templates/parts/post-meta' ); ?>
			</div>
		</header>

		<?php if ( has_post_thumbnail() ) : ?>
			<figure class="single-post__thumbnail section section--tight">
				<div class="shell">
					<div class="media-frame media-frame--16x9">
						<?php the_post_thumbnail( 'erfan-hero', array( 'class' => 'single-post__image', 'fetchpriority' => 'high', 'decoding' => 'async' ) ); ?>
					</div>
				</div>
			</figure>
		<?php endif; ?>

		<div class="section section--tight">
			<div class="shell">
				<div class="grid gap-10 lg:grid-cols-[1fr_320px] lg:items-start">
					<div class="single-post__content">
						<?php if ( $erfan_content ) : ?>
							<div class="entry-content" data-collapse>
								<div data-collapse-content><?php echo wp_kses_post( $erfan_content ); ?></div>

								<button type="button" class="btn btn--ghost btn--sm mt-4" data-collapse-toggle hidden>
									<span data-collapse-label><?php esc_html_e( 'نمایش بیشتر', 'erfansanat' ); ?></span>
								</button>
							</div>
						<?php endif; ?>

						<?php
						$erfan_tags = get_the_tags();

						if ( $erfan_tags ) :
							?>
							<div class="single-post__tags mt-8 flex flex-wrap gap-2">
								<?php foreach ( $erfan_tags as $erfan_tag ) : ?>
									<a class="chip" href="<?php echo esc_url( (string) get_tag_link( $erfan_tag->term_id ) ); ?>">#<?php echo esc_html( $erfan_tag->name ); ?></a>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>

						<?php get_template_part( 'templates/parts/share-row' ); ?>

						<?php
						$erfan_related = \ErfanSanat\Content\Single::related_posts( get_the_ID() );

						if ( $erfan_related ) :
							?>
							<section class="single-post__related section section--tight" aria-labelledby="erfan-related-posts">
								<?php
								erfan_section_header(
									array(
										'title' => __( 'مطالب مرتبط', 'erfansanat' ),
										'id'    => 'erfan-related-posts',
									)
								);
								?>

								<div class="posts-grid grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
									<?php foreach ( $erfan_related as $erfan_post ) : ?>
										<?php get_template_part( 'templates/parts/card-post', null, array( 'post_id' => (int) $erfan_post->ID ) ); ?>
									<?php endforeach; ?>
								</div>
							</section>
						<?php endif; ?>

						<?php if ( comments_open() || (int) get_comments_number() > 0 ) : ?>
							<div class="mt-12"><?php comments_template(); ?></div>
						<?php endif; ?>
					</div>

					<?php get_sidebar(); ?>
				</div>
			</div>
		</div>
	</article>
	<?php
endwhile;

get_footer();
