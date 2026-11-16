<?php
/**
 * Single service — a full, configurable service landing page.
 *
 * Every section can be switched off or renamed from
 * «پیشخوان قالب → صفحات داخلی → صفحه تکی خدمات».
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();

	$service_id   = get_the_ID();
	$container    = sanirma_container();
	$tagline      = sanirma_meta( 'tagline', $service_id );
	$points       = sanirma_meta_lines( 'points', $service_id );
	$deliverables = sanirma_meta_pairs( 'deliverables', $service_id );
	$steps        = sanirma_meta_pairs( 'steps', $service_id );
	$stats        = sanirma_meta_pairs( 'stats', $service_id );
	$faqs         = sanirma_meta_pairs( 'faqs', $service_id );
	$duration     = sanirma_meta( 'duration', $service_id );
	$price        = sanirma_meta( 'price', $service_id );
	$icon         = sanirma_meta( 'icon', $service_id );

	if ( ! $steps ) {
		foreach ( sanirma_rows( 'svc_steps_default' ) as $row ) {
			$steps[] = array(
				'label' => sanirma_row( $row, 'title' ),
				'value' => sanirma_row( $row, 'desc' ),
			);
		}
	}

	sanirma_page_hero(
		array(
			'eyebrow' => 'خدمات',
			'title'   => get_the_title(),
			'desc'    => $tagline ? $tagline : get_the_excerpt(),
			'image'   => sanirma_thumb(),
		)
	);
	?>

	<article>
	<section class="bg-night-900 py-14 md:py-20">
		<div class="<?php echo esc_attr( $container ); ?> mx-auto px-5 md:px-8 grid lg:grid-cols-[1.35fr_0.65fr] gap-10 items-start">

			<div class="min-w-0">
				<?php if ( sanirma_is_on( 'svc_intro' ) ) : ?>
					<div class="reveal">
						<div class="flex items-start gap-4">
							<?php if ( $icon ) : ?>
								<span class="grid place-items-center w-14 h-14 rounded-2xl bg-solar/10 text-solar shrink-0">
									<?php sanirma_icon( $icon, 'w-7 h-7' ); ?>
								</span>
							<?php endif; ?>
							<div>
								<h2 class="snr-h2 font-display text-cream">درباره این خدمت</h2>
								<?php if ( $tagline ) : ?>
									<p class="mt-2 text-[13px] text-gold font-bold leading-7"><?php echo esc_html( $tagline ); ?></p>
								<?php endif; ?>
							</div>
						</div>

						<div class="mt-6">
							<?php if ( sanirma_has_real_content() ) : ?>
								<div class="sanirma-prose"><?php the_content(); ?></div>
							<?php else : ?>
								<p class="text-sage leading-8 text-sm"><?php echo esc_html( get_the_excerpt() ); ?></p>
							<?php endif; ?>
						</div>

						<?php if ( $stats ) : ?>
							<div class="mt-8 grid grid-cols-2 md:grid-cols-<?php echo esc_attr( min( 4, max( 2, count( $stats ) ) ) ); ?> gap-4">
								<?php foreach ( $stats as $stat ) : ?>
									<div class="rounded-2xl border border-cream/10 bg-night-800/50 p-5 text-center">
										<div class="font-display text-3xl text-solar"><?php echo esc_html( sanirma_num( $stat['label'] ) ); ?></div>
										<div class="mt-1 text-[12px] text-sage leading-6"><?php echo esc_html( $stat['value'] ); ?></div>
									</div>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>
					</div>
				<?php endif; ?>

				<?php if ( sanirma_is_on( 'svc_points_on' ) && $points ) : ?>
					<div class="mt-12 reveal">
						<h2 class="snr-h2 font-display text-cream gold-line"><?php echo esc_html( sanirma_opt( 'svc_points_title' ) ? sanirma_opt( 'svc_points_title' ) : sanirma_opt( 'sps_points' ) ); ?></h2>
						<ul class="mt-6 grid sm:grid-cols-2 gap-3">
							<?php foreach ( $points as $point ) : ?>
								<li class="flex items-start gap-3 rounded-xl border border-cream/10 bg-night-800/40 px-4 py-3.5 text-[13px] text-cream/85 leading-7">
									<?php sanirma_icon( 'check', 'w-4 h-4 text-moss shrink-0 mt-1' ); ?><?php echo esc_html( $point ); ?>
								</li>
							<?php endforeach; ?>
						</ul>
					</div>
				<?php endif; ?>

				<?php if ( sanirma_is_on( 'svc_deliv_on' ) && $deliverables ) : ?>
					<div class="mt-12 reveal">
						<h2 class="snr-h2 font-display text-cream gold-line"><?php echo esc_html( sanirma_opt( 'svc_deliv_title' ) ); ?></h2>
						<div class="mt-6 grid sm:grid-cols-2 gap-4">
							<?php foreach ( $deliverables as $item ) : ?>
								<div class="rounded-2xl border border-cream/10 bg-night-800/50 p-5 card-lift">
									<div class="flex items-center gap-2.5">
										<span class="grid place-items-center w-9 h-9 rounded-xl bg-moss/15 text-moss shrink-0"><?php sanirma_icon( 'check', 'w-4 h-4' ); ?></span>
										<h3 class="snr-h3 text-cream"><?php echo esc_html( $item['label'] ); ?></h3>
									</div>
									<?php if ( $item['value'] ) : ?>
										<p class="mt-3 text-[12.5px] text-sage leading-7"><?php echo esc_html( $item['value'] ); ?></p>
									<?php endif; ?>
								</div>
							<?php endforeach; ?>
						</div>
					</div>
				<?php endif; ?>

				<?php if ( sanirma_is_on( 'svc_steps_on' ) && $steps ) : ?>
					<div class="mt-12 reveal">
						<h2 class="snr-h2 font-display text-cream gold-line"><?php echo esc_html( sanirma_opt( 'svc_steps_title' ) ); ?></h2>
						<ol class="mt-6 relative border-s border-cream/10 ps-6 space-y-6">
							<?php foreach ( $steps as $index => $step ) : ?>
								<li class="relative">
									<span class="absolute -start-[34px] top-0 grid place-items-center w-8 h-8 rounded-full bg-solar text-night-950 text-[12px] font-black">
										<?php echo esc_html( sanirma_num( $index + 1 ) ); ?>
									</span>
									<h3 class="snr-h3 text-cream"><?php echo esc_html( $step['label'] ); ?></h3>
									<?php if ( $step['value'] ) : ?>
										<p class="mt-1.5 text-[12.5px] text-sage leading-7"><?php echo esc_html( $step['value'] ); ?></p>
									<?php endif; ?>
								</li>
							<?php endforeach; ?>
						</ol>
					</div>
				<?php endif; ?>

				<?php if ( sanirma_is_on( 'svc_faq_on' ) && $faqs ) : ?>
					<div class="mt-12 reveal">
						<h2 class="snr-h2 font-display text-cream gold-line"><?php echo esc_html( sanirma_opt( 'svc_faq_title' ) ); ?></h2>
						<div class="mt-6 grid gap-3">
							<?php foreach ( $faqs as $faq ) : ?>
								<details class="sanirma-acc group rounded-2xl border border-cream/10 bg-night-800/50 overflow-hidden">
									<summary class="flex items-center justify-between gap-4 cursor-pointer px-5 py-4 text-[13px] font-bold text-cream">
										<?php echo esc_html( $faq['label'] ); ?>
										<span class="text-solar transition-transform group-open:rotate-45">+</span>
									</summary>
									<div class="px-5 pb-5 text-[12.5px] text-sage leading-8"><?php echo esc_html( $faq['value'] ); ?></div>
								</details>
							<?php endforeach; ?>
						</div>
					</div>
				<?php endif; ?>
			</div>

			<!-- sidebar -->
			<aside class="lg:sticky lg:top-32 grid gap-5">
				<?php if ( $duration || $price ) : ?>
					<div class="rounded-2xl border border-cream/10 bg-night-800/50 p-5 grid gap-3">
						<?php if ( $duration ) : ?>
							<div class="flex items-center justify-between gap-3 text-[12.5px]">
								<span class="text-sage flex items-center gap-2"><?php sanirma_icon( 'clock', 'w-4 h-4 text-solar' ); ?>مدت زمان</span>
								<b class="text-cream"><?php echo esc_html( $duration ); ?></b>
							</div>
						<?php endif; ?>
						<?php if ( $price ) : ?>
							<div class="flex items-center justify-between gap-3 text-[12.5px]">
								<span class="text-sage flex items-center gap-2"><?php sanirma_icon( 'bolt', 'w-4 h-4 text-solar' ); ?>هزینه</span>
								<b class="text-cream"><?php echo esc_html( $price ); ?></b>
							</div>
						<?php endif; ?>
					</div>
				<?php endif; ?>

				<?php if ( sanirma_is_on( 'svc_form_on' ) ) : ?>
					<?php
					sanirma_render_form(
						array(
							'title'    => sanirma_opt( 'svc_form_title' ),
							'compact'  => true,
							'req_type' => 'درخواست خدمت — ' . get_the_title(),
							'note'     => sanirma_opt( 'svc_form_note' ),
						)
					);
					?>
				<?php else : ?>
					<div class="rounded-2xl border border-cream/10 bg-night-800/50 p-6">
						<?php sanirma_button( sanirma_opt( 'sps_btn' ), '/contact', 'primary', 'w-full' ); ?>
					</div>
				<?php endif; ?>

				<?php if ( sanirma_is_on( 'svc_contact_box' ) ) : ?>
					<div class="rounded-2xl border border-cream/10 bg-night-850 p-5">
						<h2 class="font-display text-lg text-cream">ارتباط سریع</h2>
						<div class="mt-4 grid gap-2.5 text-[12.5px]">
							<?php if ( sanirma_opt( 'contact_phone' ) ) : ?>
								<a class="flex items-center gap-2 text-cream/85 hover:text-gold transition-colors" href="<?php echo esc_url( sanirma_opt( 'contact_phone_l' ) ); ?>">
									<?php sanirma_icon( 'phone', 'w-4 h-4 text-solar' ); ?><?php echo esc_html( sanirma_opt( 'contact_phone' ) ); ?>
								</a>
							<?php endif; ?>
							<?php if ( sanirma_opt( 'social_whatsapp' ) ) : ?>
								<a class="flex items-center gap-2 text-cream/85 hover:text-gold transition-colors" href="<?php echo esc_url( sanirma_opt( 'social_whatsapp' ) ); ?>" target="_blank" rel="noreferrer noopener">
									<?php sanirma_icon( 'whatsapp', 'w-4 h-4 text-moss' ); ?>گفتگو در واتساپ
								</a>
							<?php endif; ?>
							<?php if ( sanirma_opt( 'contact_email' ) ) : ?>
								<a class="flex items-center gap-2 text-cream/85 hover:text-gold transition-colors" dir="ltr" href="mailto:<?php echo esc_attr( sanirma_opt( 'contact_email' ) ); ?>">
									<?php sanirma_icon( 'mail', 'w-4 h-4 text-solar' ); ?><?php echo esc_html( sanirma_opt( 'contact_email' ) ); ?>
								</a>
							<?php endif; ?>
						</div>
					</div>
				<?php endif; ?>
			</aside>
		</div>
	</section>

	<?php
	/* related projects */
	if ( sanirma_is_on( 'svc_projects_on' ) ) :
		$projects = sanirma_query( 'sanirma_project', 3 );
		if ( $projects->have_posts() ) :
			?>
			<section class="bg-night-950 py-14 md:py-16 border-t border-cream/5">
				<div class="<?php echo esc_attr( $container ); ?> mx-auto px-5 md:px-8">
					<h2 class="snr-h2 font-display text-cream gold-line"><?php echo esc_html( sanirma_opt( 'svc_projects_title' ) ); ?></h2>
					<div class="mt-8 grid md:grid-cols-3 gap-6">
						<?php
						while ( $projects->have_posts() ) :
							$projects->the_post();
							get_template_part( 'template-parts/cards/project' );
						endwhile;
						wp_reset_postdata();
						?>
					</div>
				</div>
			</section>
			<?php
		endif;
	endif;

	/* related services */
	if ( sanirma_is_on( 'svc_related_on' ) ) :
		$related = sanirma_query(
			'sanirma_service',
			(int) sanirma_opt( 'svc_related_count', 3 ),
			array( 'post__not_in' => array( $service_id ) )
		);
		if ( $related->have_posts() ) :
			?>
			<section class="bg-night-900 py-14 md:py-16 border-t border-cream/5">
				<div class="<?php echo esc_attr( $container ); ?> mx-auto px-5 md:px-8">
					<h2 class="snr-h2 font-display text-cream gold-line"><?php echo esc_html( sanirma_opt( 'svc_related_title' ) ); ?></h2>
					<div class="mt-8 grid md:grid-cols-3 gap-6">
						<?php
						while ( $related->have_posts() ) :
							$related->the_post();
							get_template_part( 'template-parts/cards/service' );
						endwhile;
						wp_reset_postdata();
						?>
					</div>
				</div>
			</section>
			<?php
		endif;
	endif;

	/* closing CTA */
	if ( sanirma_is_on( 'svc_cta_on' ) ) :
		?>
		<section class="relative bg-night-950 py-14 md:py-16 overflow-hidden">
			<div class="absolute inset-0 snr-glow-page"></div>
			<div class="relative <?php echo esc_attr( $container ); ?> mx-auto px-5 md:px-8 flex flex-col md:flex-row items-center justify-between gap-6 text-center md:text-start">
				<div>
					<h2 class="snr-h2 font-display text-cream"><?php echo esc_html( sanirma_opt( 'svc_cta_title' ) ); ?></h2>
					<p class="mt-2 text-[13px] text-sage leading-7"><?php echo esc_html( sanirma_opt( 'svc_cta_desc' ) ); ?></p>
				</div>
				<?php sanirma_button( sanirma_opt( 'svc_cta_btn' ), sanirma_opt( 'svc_cta_url' ), 'primary' ); ?>
			</div>
		</section>
		<?php
	endif;
	?>
	</article>
	<?php
endwhile;

get_footer();
