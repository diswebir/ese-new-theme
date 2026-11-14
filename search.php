<?php
/**
 * Search results.
 *
 * @package ErfanSanat
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<div class="search-page">
	<header class="archive-header section section--tight">
		<div class="shell">
			<?php get_template_part( 'templates/parts/breadcrumbs' ); ?>

			<h1 class="archive-header__title h2 mt-4">
				<?php
				printf(
					/* translators: %s: search term. */
					esc_html__( 'نتایج جست‌وجو برای «%s»', 'erfansanat' ),
					esc_html( get_search_query() )
				);
				?>
			</h1>

			<p class="section-lead mt-3"><?php echo esc_html( \ErfanSanat\Content\Single::search_summary() ); ?></p>

			<div class="mt-6 max-w-xl"><?php erfan_search_form(); ?></div>
		</div>
	</header>

	<div class="section section--tight">
		<div class="shell">
			<?php if ( have_posts() ) : ?>
				<div class="grid gap-10 lg:grid-cols-[1fr_320px] lg:items-start">
					<div class="search-page__results">
						<ul class="search-results space-y-4">
							<?php
							while ( have_posts() ) :
								the_post();
								?>
								<li class="search-result">
									<?php if ( has_post_thumbnail() ) : ?>
										<a class="search-result__thumb" href="<?php echo esc_url( (string) get_permalink() ); ?>" tabindex="-1" aria-hidden="true">
											<?php the_post_thumbnail( 'erfan-product-thumb', array( 'loading' => 'lazy' ) ); ?>
										</a>
									<?php endif; ?>

									<div class="search-result__body">
										<span class="search-result__type text-xs text-content-muted"><?php echo esc_html( (string) get_post_type_object( get_post_type() )->labels->singular_name ); ?></span>

										<h2 class="search-result__title h6">
											<a href="<?php echo esc_url( (string) get_permalink() ); ?>"><?php the_title(); ?></a>
										</h2>

										<p class="search-result__meta text-sm text-content-muted"><?php echo esc_html( get_the_excerpt() ); ?></p>
									</div>
								</li>
							<?php endwhile; ?>
						</ul>

						<div class="mt-10">
							<?php erfan_pagination(); ?>
						</div>
					</div>

					<?php get_sidebar(); ?>
				</div>
			<?php else : ?>
				<?php
				get_template_part(
					'templates/parts/empty-state',
					null,
					array(
						'title'  => __( 'نتیجه‌ای یافت نشد', 'erfansanat' ),
						'text'   => __( 'عبارت دیگری را جست‌وجو کنید یا از دسته‌بندی‌های فروشگاه شروع کنید.', 'erfansanat' ),
						'action' => array(
							'label' => __( 'ورود به فروشگاه', 'erfansanat' ),
							'url'   => erfan_archive_url( 'shop' ),
						),
					)
				);
				?>

				<div class="max-w-2xl mx-auto mt-10">
					<?php get_template_part( 'templates/parts/form-lead', null, array( 'type' => 'contact', 'compact' => true ) ); ?>
				</div>
			<?php endif; ?>
		</div>
	</div>
</div>
<?php
get_footer();
