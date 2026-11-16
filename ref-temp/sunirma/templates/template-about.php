<?php
/**
 * Template Name: درباره ما
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

get_header();

$container = sanirma_container();
$stats     = sanirma_rows( 'hero_stats' );
$points    = sanirma_rows( 'ab_points' );
$timeline  = sanirma_rows( 'ab_timeline' );

sanirma_page_hero(
	array(
		'eyebrow' => sanirma_opt( 'ab_hero_kicker' ),
		'title'   => sanirma_opt( 'ab_hero_title', get_the_title() ),
		'desc'    => sanirma_opt( 'ab_hero_desc' ),
		'image'   => has_post_thumbnail() ? sanirma_thumb() : '',
	)
);
?>

<section class="bg-night-900 py-16 md:py-24">
	<div class="<?php echo esc_attr( $container ); ?> mx-auto px-5 md:px-8 grid lg:grid-cols-2 gap-12 items-center">
		<div class="relative">
			<div class="reveal" style="--y:36px">
				<div class="snr-media relative overflow-hidden border border-cream/10">
					<?php sanirma_img( sanirma_image_url( sanirma_opt( 'ab_story_image' ) ), sanirma_opt( 'ab_story_title1' ), 'w-full h-80 object-cover kenburns' ); ?>
					<div class="absolute inset-0 bg-gradient-to-t from-night-950/70 to-transparent"></div>
				</div>
			</div>
			<?php if ( sanirma_opt( 'ab_badge_num' ) ) : ?>
				<div class="reveal" style="transition-delay:200ms;--y:26px">
					<div class="absolute -bottom-6 -start-3 md:-start-8 rounded-2xl bg-solar text-night-950 p-5 w-56 shadow-2xl">
						<div class="font-display text-4xl">
							<span class="sanirma-count" data-to="<?php echo esc_attr( (int) sanirma_opt( 'ab_badge_num' ) ); ?>"><?php echo esc_html( sanirma_num( sanirma_opt( 'ab_badge_num' ) ) ); ?>+</span>
						</div>
						<div class="text-[11.5px] font-black leading-5 mt-1"><?php echo esc_html( sanirma_opt( 'ab_badge_label' ) ); ?></div>
					</div>
				</div>
			<?php endif; ?>
		</div>

		<div>
			<?php
			sanirma_section_heading(
				array(
					'eyebrow' => sanirma_opt( 'ab_story_kicker' ),
					'title1'  => sanirma_opt( 'ab_story_title1' ),
					'title2'  => sanirma_opt( 'ab_story_title2' ),
					'desc'    => sanirma_opt( 'ab_story_desc' ),
				)
			);
			?>

			<?php if ( $points ) : ?>
				<div class="reveal" style="transition-delay:150ms;--y:26px">
					<ul class="space-y-3">
						<?php foreach ( $points as $point ) : ?>
							<li class="flex items-start gap-3 text-[13.5px] leading-7 text-cream/90">
								<span class="grid place-items-center w-6 h-6 rounded-full bg-moss/15 text-moss shrink-0 mt-1"><?php sanirma_icon( 'check', 'w-3.5 h-3.5' ); ?></span>
								<?php echo esc_html( sanirma_row( $point, 'text' ) ); ?>
							</li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endif; ?>

			<div class="reveal mt-8" style="transition-delay:250ms;--y:26px">
				<?php sanirma_button( sanirma_opt( 'ab_btn' ), sanirma_opt( 'ab_btn_url' ), 'primary' ); ?>
			</div>
		</div>
	</div>
</section>

<?php if ( $stats ) : ?>
	<section class="bg-night-950 border-y border-cream/5 py-12">
		<div class="<?php echo esc_attr( $container ); ?> mx-auto px-5 md:px-8 grid grid-cols-2 md:grid-cols-4 gap-8">
			<?php foreach ( $stats as $i => $stat ) : ?>
				<div class="reveal" style="transition-delay:<?php echo (int) ( $i * 100 ); ?>ms;--y:26px">
					<div class="text-center">
						<div class="font-display text-4xl md:text-5xl text-gold"><?php echo esc_html( sanirma_num( sanirma_row( $stat, 'value' ) ) . sanirma_row( $stat, 'suffix' ) ); ?></div>
						<div class="mt-2 text-[12px] font-bold text-sage"><?php echo esc_html( sanirma_row( $stat, 'label' ) ); ?></div>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	</section>
<?php endif; ?>

<?php if ( $timeline ) : ?>
	<section class="bg-cream text-ink py-20 md:py-28">
		<div class="max-w-5xl mx-auto px-5 md:px-8">
			<?php
			sanirma_section_heading(
				array(
					'eyebrow' => sanirma_opt( 'ab_tl_kicker' ),
					'title1'  => sanirma_opt( 'ab_tl_title1' ),
					'title2'  => sanirma_opt( 'ab_tl_title2' ),
					'light'   => true,
					'center'  => true,
				)
			);
			?>
			<div class="relative">
				<span class="absolute top-0 bottom-0 start-[19px] md:start-1/2 w-px bg-ink/15" aria-hidden="true"></span>
				<div class="space-y-8">
					<?php foreach ( $timeline as $i => $item ) : ?>
						<div class="reveal" style="transition-delay:<?php echo (int) ( $i * 90 ); ?>ms;--y:26px">
							<div class="relative flex gap-6 md:gap-0 <?php echo ( $i % 2 ) ? 'md:flex-row-reverse' : ''; ?>">
								<span class="relative z-10 grid place-items-center w-10 h-10 shrink-0 md:absolute md:start-1/2 md:translate-x-1/2 rounded-full bg-solar text-night-950 font-display text-sm">
									<?php echo esc_html( sanirma_num( sanirma_row( $item, 'year' ) ) ); ?>
								</span>
								<div class="md:w-1/2 <?php echo ( $i % 2 ) ? 'md:ps-12' : 'md:pe-12'; ?>">
									<div class="bg-white/70 border border-ink/10 rounded-2xl p-5 card-lift text-start h-full">
										<h3 class="font-black text-[15px]"><?php echo esc_html( sanirma_row( $item, 'title' ) ); ?></h3>
										<p class="mt-1.5 text-[12.5px] leading-6 text-ink-2"><?php echo esc_html( sanirma_row( $item, 'desc' ) ); ?></p>
									</div>
								</div>
							</div>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		</div>
	</section>
<?php endif; ?>

<?php
get_template_part( 'template-parts/home/why' );
get_template_part( 'template-parts/home/testimonials' );

/* Optional page content from the editor. */
while ( have_posts() ) :
	the_post();
	if ( sanirma_has_real_content() ) :
		?>
		<section class="bg-night-900 py-16">
			<div class="max-w-4xl mx-auto px-5 md:px-8 sanirma-prose"><?php the_content(); ?></div>
		</section>
		<?php
	endif;
endwhile;

get_template_part( 'template-parts/home/cta' );
get_footer();
