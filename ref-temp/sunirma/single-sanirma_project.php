<?php
/**
 * Single project.
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();

	sanirma_page_hero(
		array(
			'eyebrow' => sanirma_meta( 'sector' ) ? sanirma_meta( 'sector' ) : 'پروژه اجراشده',
			'title'   => get_the_title(),
			'desc'    => get_the_excerpt(),
			'image'   => sanirma_thumb(),
		)
	);
	?>
	<section class="bg-night-900 py-16">
		<div class="<?php echo esc_attr( sanirma_container() ); ?> mx-auto px-5 md:px-8 grid lg:grid-cols-[1.2fr_0.8fr] gap-10 items-start">
			<div>
				<div class="snr-media overflow-hidden border border-cream/10">
					<?php sanirma_img( sanirma_thumb(), get_the_title(), 'w-full h-full object-cover', array( 'eager' => true ) ); ?>
				</div>
				<?php if ( sanirma_has_real_content() ) : ?><div class="mt-8 sanirma-prose"><?php the_content(); ?></div><?php endif; ?>

				<?php $description = sanirma_meta( 'description' ); ?>
				<?php if ( $description ) : ?>
					<div class="mt-10">
						<h2 class="font-display text-2xl text-cream mb-4"><?php echo esc_html__( 'درباره پروژه', 'sanirma' ); ?></h2>
						<div class="sanirma-prose"><?php echo wp_kses_post( nl2br( esc_html( $description ) ) ); ?></div>
					</div>
				<?php endif; ?>

				<?php
				$gallery_raw = get_post_meta( get_the_ID(), '_sanirma_gallery', true );
				$gallery     = array();
				if ( is_array( $gallery_raw ) ) {
					foreach ( $gallery_raw as $row ) {
						$img = is_array( $row ) ? ( $row['image'] ?? '' ) : (string) $row;
						$cap = is_array( $row ) ? ( $row['caption'] ?? '' ) : '';
						if ( $img ) {
							$gallery[] = array( 'image' => $img, 'caption' => $cap );
						}
					}
				} elseif ( $gallery_raw ) {
					// Legacy fallback for the old lines-based meta.
					foreach ( sanirma_meta_lines( 'gallery' ) as $img ) {
						$gallery[] = array( 'image' => $img, 'caption' => '' );
					}
				}
				?>
				<?php if ( $gallery ) : ?>
					<div class="mt-10">
						<h2 class="font-display text-2xl text-cream mb-4"><?php echo esc_html__( 'گالری تصاویر', 'sanirma' ); ?></h2>
						<div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
							<?php foreach ( $gallery as $i => $item ) : ?>
								<a href="<?php echo esc_url( $item['image'] ); ?>" class="sanirma-gallery-item group relative overflow-hidden rounded-xl border border-cream/10 aspect-[4/3] cursor-zoom-in" data-index="<?php echo (int) $i; ?>" aria-label="<?php echo esc_attr( $item['caption'] ? $item['caption'] : get_the_title() ); ?>">
									<img src="<?php echo esc_url( $item['image'] ); ?>" alt="<?php echo esc_attr( $item['caption'] ? $item['caption'] : ( get_the_title() . ' - تصویر ' . ( $i + 1 ) ) ); ?>" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-110" loading="lazy" />
									<span class="absolute inset-0 bg-night-950/0 group-hover:bg-night-950/30 transition-colors duration-300 flex items-center justify-center">
										<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-8 h-8 text-cream opacity-0 group-hover:opacity-100 transition-opacity duration-300"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/><path d="M11 8v6M8 11h6"/></svg>
									</span>
									<?php if ( $item['caption'] ) : ?>
										<span class="absolute bottom-0 inset-x-0 bg-night-950/80 text-cream text-[11px] px-2 py-1.5 line-clamp-2 opacity-0 group-hover:opacity-100 transition-opacity duration-300"><?php echo esc_html( $item['caption'] ); ?></span>
									<?php endif; ?>
								</a>
							<?php endforeach; ?>
						</div>
					</div>
				<?php endif; ?>

				<?php $video = sanirma_meta( 'video' ); ?>
				<?php if ( $video ) : ?>
					<div class="mt-10">
						<h2 class="font-display text-2xl text-cream mb-4"><?php echo esc_html__( 'ویدیو پروژه', 'sanirma' ); ?></h2>
						<div class="sanirma-video-wrapper rounded-xl overflow-hidden border border-cream/10 aspect-video bg-night-950">
							<iframe src="<?php echo esc_url( $video ); ?>" title="<?php echo esc_attr( get_the_title() ); ?>" allowfullscreen loading="lazy" referrerpolicy="strict-origin-when-cross-origin"></iframe>
						</div>
					</div>
				<?php endif; ?>
			</div>
			<div class="rounded-2xl border border-cream/10 bg-night-800/50 p-6 space-y-4">
				<h2 class="font-display text-xl text-cream mb-2"><?php echo esc_html( sanirma_opt( 'spr_specs' ) ); ?></h2>
				<?php
				$rows = array(
					array( 'ظرفیت', sanirma_meta( 'capacity' ) ),
					array( 'نوع سیستم', sanirma_meta( 'type' ) ),
					array( 'موقعیت', sanirma_meta( 'location' ) ),
					array( 'حوزه', sanirma_meta( 'sector' ) ),
					array( 'کارفرما', sanirma_meta( 'client' ) ),
					array( 'سال اجرا', sanirma_meta( 'year' ) ),
					array( 'نتیجه', sanirma_meta( 'result' ) ),
				);
				foreach ( $rows as $row ) :
					if ( ! $row[1] ) {
						continue;
					}
					?>
					<div class="border-s-2 border-solar ps-4">
						<div class="text-[11px] font-bold text-sage"><?php echo esc_html( $row[0] ); ?></div>
						<div class="text-[13.5px] font-black mt-1 text-cream leading-7"><?php echo esc_html( $row[1] ); ?></div>
					</div>
				<?php endforeach; ?>
				<div class="pt-2"><?php sanirma_button( sanirma_opt( 'spr_btn' ), '/contact', 'primary', 'w-full' ); ?></div>
			</div>
		</div>
	</section>

	<div id="sanirma-lightbox" class="fixed inset-0 z-[100] hidden" role="dialog" aria-modal="true" aria-label="<?php echo esc_attr__( 'نمایش تصویر', 'sanirma' ); ?>">
		<div class="absolute inset-0 bg-night-950/95 backdrop-blur-sm sanirma-lightbox-overlay"></div>
		<button type="button" class="absolute top-4 end-4 z-10 w-10 h-10 rounded-full bg-cream/10 text-cream hover:bg-solar hover:text-night-950 transition-colors flex items-center justify-center sanirma-lightbox-close" aria-label="<?php echo esc_attr__( 'بستن', 'sanirma' ); ?>">
			<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-6 h-6"><path d="M18 6 6 18M6 6l12 12"/></svg>
		</button>
		<button type="button" class="absolute top-1/2 start-4 -translate-y-1/2 z-10 w-10 h-10 rounded-full bg-cream/10 text-cream hover:bg-solar hover:text-night-950 transition-colors flex items-center justify-center sanirma-lightbox-prev" aria-label="<?php echo esc_attr__( 'قبلی', 'sanirma' ); ?>">
			<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-6 h-6"><path d="m15 18-6-6 6-6"/></svg>
		</button>
		<button type="button" class="absolute top-1/2 end-4 -translate-y-1/2 z-10 w-10 h-10 rounded-full bg-cream/10 text-cream hover:bg-solar hover:text-night-950 transition-colors flex items-center justify-center sanirma-lightbox-next" aria-label="<?php echo esc_attr__( 'بعدی', 'sanirma' ); ?>">
			<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-6 h-6"><path d="m9 18 6-6-6-6"/></svg>
		</button>
		<div class="relative z-[1] w-full h-full flex items-center justify-center p-4">
			<img id="sanirma-lightbox-img" src="" alt="" class="max-w-full max-h-[90vh] object-contain rounded-lg shadow-2xl" />
		</div>
		<div class="absolute bottom-4 left-0 right-0 text-center text-cream/70 text-sm sanirma-lightbox-counter"></div>
	</div>
	<?php
endwhile;

get_footer();
