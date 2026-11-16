<?php
/**
 * Single article.
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

get_header();

$container = sanirma_container();

while ( have_posts() ) :
	the_post();

	$tag         = sanirma_meta( 'tag_label' );
	$read        = sanirma_meta( 'read' );
	$has_sidebar = sanirma_is_on( 'post_sidebar' ) && is_active_sidebar( 'blog-sidebar' );
	$share_url   = rawurlencode( get_permalink() );
	$share_text  = rawurlencode( get_the_title() );
	?>
	<article>
		<?php
		sanirma_page_hero(
			array(
				'eyebrow' => $tag ? $tag : 'مقاله',
				'title'   => get_the_title(),
				'desc'    => wp_trim_words( get_the_excerpt(), 30 ),
				'image'   => has_post_thumbnail() ? sanirma_thumb() : '',
			)
		);
		?>

		<section class="bg-night-900 py-16">
			<div class="<?php echo esc_attr( $container ); ?> mx-auto px-5 md:px-8 grid <?php echo $has_sidebar ? 'lg:grid-cols-[1fr_320px]' : 'grid-cols-1 max-w-4xl'; ?> gap-10">
				<div>
					<div class="flex flex-wrap items-center gap-4 text-[12px] text-sage mb-8">
						<time class="flex items-center gap-1.5" datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php sanirma_icon( 'clock', 'w-4 h-4 text-solar' ); ?><?php echo esc_html( sanirma_num( get_the_date( 'j F Y' ) ) ); ?></time>
						<?php if ( $read ) : ?>
							<span class="flex items-center gap-1.5"><?php sanirma_icon( 'draft', 'w-4 h-4 text-solar' ); ?><?php echo esc_html( $read . ' ' . sanirma_opt( 'lbl_minutes' ) ); ?></span>
						<?php endif; ?>
						<?php
						$cats = get_the_category();
						if ( $cats ) :
							?>
							<span class="flex items-center gap-1.5">
								<?php sanirma_icon( 'layers', 'w-4 h-4 text-solar' ); ?>
								<a class="hover:text-gold transition-colors" href="<?php echo esc_url( get_category_link( $cats[0]->term_id ) ); ?>"><?php echo esc_html( $cats[0]->name ); ?></a>
							</span>
						<?php endif; ?>
					</div>

					<?php if ( has_post_thumbnail() ) : ?>
						<div class="snr-media overflow-hidden border border-cream/10 mb-8">
							<?php sanirma_img( sanirma_thumb(), get_the_title(), 'w-full object-cover', array( 'eager' => true ) ); ?>
						</div>
					<?php endif; ?>

					<div class="sanirma-prose"><?php the_content(); ?></div>

					<?php
					wp_link_pages(
						array(
							'before' => '<div class="mt-8 text-sage flex gap-2">صفحات: ',
							'after'  => '</div>',
						)
					);
					?>

					<?php if ( sanirma_is_on( 'post_share' ) ) : ?>
						<div class="mt-10 flex flex-wrap items-center gap-3">
							<span class="text-[12px] font-bold text-sage">اشتراک‌گذاری:</span>
							<a class="grid place-items-center w-10 h-10 rounded-full border border-cream/15 text-cream/80 hover:border-solar hover:text-gold transition-colors"
								href="https://wa.me/?text=<?php echo esc_attr( $share_text . '%20' . $share_url ); ?>" target="_blank" rel="noreferrer noopener" aria-label="اشتراک در واتساپ">
								<?php sanirma_icon( 'whatsapp', 'w-5 h-5' ); ?>
							</a>
							<a class="grid place-items-center w-10 h-10 rounded-full border border-cream/15 text-cream/80 hover:border-solar hover:text-gold transition-colors"
								href="https://t.me/share/url?url=<?php echo esc_attr( $share_url ); ?>&text=<?php echo esc_attr( $share_text ); ?>" target="_blank" rel="noreferrer noopener" aria-label="اشتراک در تلگرام">
								<?php sanirma_icon( 'eitaa', 'w-5 h-5' ); ?>
							</a>
							<a class="grid place-items-center w-10 h-10 rounded-full border border-cream/15 text-cream/80 hover:border-solar hover:text-gold transition-colors"
								href="mailto:?subject=<?php echo esc_attr( $share_text ); ?>&body=<?php echo esc_attr( $share_url ); ?>" aria-label="ارسال با ایمیل">
								<?php sanirma_icon( 'mail', 'w-5 h-5' ); ?>
							</a>
							<button type="button" class="sanirma-copy grid place-items-center w-10 h-10 rounded-full border border-cream/15 text-cream/80 hover:border-solar hover:text-gold transition-colors"
								data-url="<?php echo esc_url( get_permalink() ); ?>" aria-label="کپی لینک">
								<?php sanirma_icon( 'layers', 'w-5 h-5' ); ?>
							</button>
						</div>
					<?php endif; ?>

					<?php if ( sanirma_is_on( 'post_cta' ) ) : ?>
						<div class="mt-10 rounded-2xl border border-cream/10 bg-night-800/50 p-6 flex flex-wrap items-center justify-between gap-4">
							<div>
								<h2 class="font-display text-xl text-cream"><?php echo esc_html( sanirma_opt( 'post_cta_title' ) ); ?></h2>
								<p class="text-[12.5px] text-sage mt-1"><?php echo esc_html( sanirma_opt( 'post_cta_desc' ) ); ?></p>
							</div>
							<?php sanirma_button( sanirma_opt( 'post_cta_btn' ), '/contact', 'primary' ); ?>
						</div>
					<?php endif; ?>

					<?php
					if ( comments_open() || get_comments_number() ) {
						comments_template();
					}
					?>
				</div>

				<?php if ( $has_sidebar ) : ?>
					<aside class="sanirma-sidebar">
						<?php get_sidebar(); ?>

						<?php if ( sanirma_is_on( 'post_related' ) ) : ?>
							<?php
							$related = new WP_Query(
								array(
									'post_type'      => 'post',
									'posts_per_page' => (int) sanirma_opt( 'post_related_count', 3 ),
									'post__not_in'   => array( get_the_ID() ),
									'no_found_rows'  => true,
								)
							);
							if ( $related->have_posts() ) :
								?>
								<div class="mt-6 rounded-2xl border border-cream/10 bg-night-800/50 p-5">
									<h2 class="font-display text-lg text-cream mb-4"><?php echo esc_html( sanirma_opt( 'post_related_title' ) ); ?></h2>
									<div class="space-y-4">
										<?php
										while ( $related->have_posts() ) :
											$related->the_post();
											?>
											<a class="flex items-start gap-3 group" href="<?php the_permalink(); ?>">
												<span class="w-14 h-14 rounded-xl overflow-hidden shrink-0 bg-night-950">
													<?php sanirma_img( sanirma_thumb(), get_the_title(), 'w-full h-full object-cover transition-transform duration-500 group-hover:scale-110' ); ?>
												</span>
												<span class="text-[12.5px] leading-6 text-sage group-hover:text-gold transition-colors"><?php the_title(); ?></span>
											</a>
											<?php
										endwhile;
										wp_reset_postdata();
										?>
									</div>
								</div>
								<?php
							endif;
							?>
						<?php endif; ?>
					</aside>
				<?php endif; ?>
			</div>
		</section>
	</article>
	<?php
endwhile;

get_footer();
