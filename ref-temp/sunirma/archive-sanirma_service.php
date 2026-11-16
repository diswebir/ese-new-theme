<?php
/**
 * Services archive — cards, step-by-step process and after-sales support.
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

get_header();

$container = sanirma_container();

sanirma_page_hero(
	array(
		'eyebrow' => sanirma_opt( 'arc_srv_eyebrow' ),
		'title'   => sanirma_opt( 'arc_srv_title' ),
		'desc'    => sanirma_opt( 'arc_srv_desc' ),
	)
);
?>

<section class="bg-night-900 py-14 md:py-20">
	<div class="<?php echo esc_attr( $container ); ?> mx-auto px-5 md:px-8">
		<?php if ( have_posts() ) : ?>
			<div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
				<?php
				$i = 0;
				while ( have_posts() ) :
					the_post();
					$points = sanirma_meta_lines( 'points' );
					?>
					<div class="reveal h-full" style="transition-delay:<?php echo (int) ( ( $i % 3 ) * 110 ); ?>ms;--y:26px">
						<article class="card-lift group h-full flex flex-col rounded-2xl border border-cream/10 bg-night-800/50 p-6 hover:border-solar/40">
							<div class="flex items-center justify-between">
								<span class="grid place-items-center w-12 h-12 rounded-xl bg-solar/10 text-solar transition-colors duration-300 group-hover:bg-solar group-hover:text-night-950">
									<?php sanirma_icon( sanirma_meta( 'icon' ) ? sanirma_meta( 'icon' ) : 'compass', 'w-6 h-6' ); ?>
								</span>
								<span class="font-display text-4xl text-cream/10 group-hover:text-solar/25 transition-colors duration-300">
									<?php echo esc_html( sanirma_num( str_pad( (string) ( $i + 1 ), 2, '0', STR_PAD_LEFT ) ) ); ?>
								</span>
							</div>
							<h2 class="mt-5 font-display text-2xl text-cream">
								<a class="hover:text-gold transition-colors" href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
							</h2>
							<p class="mt-2.5 text-[13px] leading-7 text-sage"><?php echo esc_html( get_the_excerpt() ); ?></p>

							<?php if ( $points ) : ?>
								<ul class="mt-4 space-y-2">
									<?php foreach ( array_slice( $points, 0, 4 ) as $point ) : ?>
										<li class="flex items-start gap-2 text-[12.5px] leading-6 text-cream/80">
											<?php sanirma_icon( 'check', 'w-4 h-4 text-moss shrink-0 mt-1' ); ?><?php echo esc_html( $point ); ?>
										</li>
									<?php endforeach; ?>
								</ul>
							<?php endif; ?>

							<a class="mt-auto pt-5 inline-flex items-center gap-2 text-[13px] font-black text-gold" href="<?php the_permalink(); ?>">
								جزئیات خدمت<?php sanirma_icon( 'arrow', 'w-4 h-4 transition-transform duration-300 group-hover:-translate-x-1.5' ); ?>
							</a>
						</article>
					</div>
					<?php
					$i++;
				endwhile;
				?>
			</div>
			<?php sanirma_pagination(); ?>
		<?php else : ?>
			<?php get_template_part( 'template-parts/parts/empty', null, array( 'text' => 'هنوز خدمتی ثبت نشده است.' ) ); ?>
		<?php endif; ?>
	</div>
</section>

<?php
$steps = sanirma_rows( 'srv_steps' );
if ( sanirma_is_on( 'srv_proc_enable' ) && $steps ) :
	?>
	<section class="bg-cream text-ink py-20 md:py-28">
		<div class="<?php echo esc_attr( $container ); ?> mx-auto px-5 md:px-8">
			<?php
			sanirma_section_heading(
				array(
					'eyebrow' => sanirma_opt( 'srv_proc_kicker' ),
					'title1'  => sanirma_opt( 'srv_proc_title1' ),
					'title2'  => sanirma_opt( 'srv_proc_title2' ),
					'light'   => true,
					'center'  => true,
				)
			);
			?>
			<ol class="grid sm:grid-cols-2 lg:grid-cols-5 gap-4">
				<?php foreach ( $steps as $i => $step ) : ?>
					<li class="reveal" style="transition-delay:<?php echo (int) ( ( $i % 5 ) * 80 ); ?>ms;--y:26px">
						<div class="card-lift h-full rounded-2xl bg-white/70 border border-ink/10 p-5">
							<span class="grid place-items-center w-9 h-9 rounded-full bg-solar text-night-950 font-display text-sm">
								<?php echo esc_html( sanirma_num( $i + 1 ) ); ?>
							</span>
							<h3 class="mt-3.5 font-black text-[14px]"><?php echo esc_html( sanirma_row( $step, 'title' ) ); ?></h3>
							<p class="mt-1.5 text-[12px] leading-6 text-ink-2"><?php echo esc_html( sanirma_row( $step, 'desc' ) ); ?></p>
						</div>
					</li>
				<?php endforeach; ?>
			</ol>
		</div>
	</section>
	<?php
endif;

$support = sanirma_rows( 'srv_sup_items' );
if ( sanirma_is_on( 'srv_sup_enable' ) && $support ) :
	?>
	<section class="bg-night-950 py-20 border-t border-cream/5">
		<div class="<?php echo esc_attr( $container ); ?> mx-auto px-5 md:px-8">
			<?php
			sanirma_section_heading(
				array(
					'eyebrow' => sanirma_opt( 'srv_sup_kicker' ),
					'title1'  => sanirma_opt( 'srv_sup_title1' ),
					'title2'  => sanirma_opt( 'srv_sup_title2' ),
				)
			);
			?>
			<div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
				<?php foreach ( $support as $i => $item ) : ?>
					<div class="reveal" style="transition-delay:<?php echo (int) ( ( $i % 4 ) * 90 ); ?>ms;--y:26px">
						<div class="card-lift h-full rounded-2xl border border-cream/10 bg-night-800/50 p-5">
							<span class="grid place-items-center w-11 h-11 rounded-xl bg-solar/10 text-solar"><?php sanirma_icon( sanirma_row( $item, 'icon', 'wrench' ), 'w-6 h-6' ); ?></span>
							<h3 class="mt-4 font-black text-[14px] text-cream"><?php echo esc_html( sanirma_row( $item, 'title' ) ); ?></h3>
							<p class="mt-1.5 text-[12px] leading-6 text-sage"><?php echo esc_html( sanirma_row( $item, 'desc' ) ); ?></p>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	</section>
	<?php
endif;

get_template_part( 'template-parts/home/cta' );
get_footer();
