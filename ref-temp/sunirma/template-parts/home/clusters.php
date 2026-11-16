<?php
/**
 * Home: energy clusters section.
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

$cards     = sanirma_rows( 'clusters_items' );
$specs     = sanirma_rows( 'large_specs' );
$container = sanirma_container();
$tones     = array(
	array( 'text-moss', 'bg-moss/15' ),
	array( 'text-gold', 'bg-solar/15' ),
	array( 'text-solar', 'bg-solar/15' ),
);
?>
<section class="relative bg-cream text-ink py-20 md:py-28">
	<div class="<?php echo esc_attr( $container ); ?> mx-auto px-5 md:px-8">
		<?php
		sanirma_section_heading(
			array(
				'eyebrow' => sanirma_opt( 'clusters_eyebrow' ),
				'title1'  => sanirma_opt( 'clusters_title1' ),
				'title2'  => sanirma_opt( 'clusters_title2' ),
				'desc'    => sanirma_opt( 'clusters_desc' ),
				'light'   => true,
			)
		);
		?>

		<?php if ( $cards ) : ?>
			<div class="grid md:grid-cols-3 gap-6">
				<?php foreach ( $cards as $i => $card ) : ?>
					<?php
					$tone  = $tones[ $i % count( $tones ) ];
					$image = sanirma_image_url( sanirma_row( $card, 'image' ) );
					$tags  = sanirma_split( sanirma_row( $card, 'tags' ) );
					?>
					<div class="reveal" style="transition-delay:<?php echo (int) ( $i * 130 ); ?>ms;--y:26px">
						<a class="card-lift group block rounded-2xl overflow-hidden bg-night-900 text-cream border border-ink/10 h-full" href="<?php echo esc_url( sanirma_url( sanirma_row( $card, 'link', '/packages' ) ) ); ?>">
							<div class="relative h-44 overflow-hidden">
								<?php sanirma_img( $image, sanirma_row( $card, 'title' ), 'w-full h-full object-cover transition-transform duration-700 group-hover:scale-110' ); ?>
								<div class="absolute inset-0 bg-gradient-to-t from-night-900 via-night-900/30 to-transparent"></div>
								<span class="absolute top-4 start-4 grid place-items-center w-11 h-11 rounded-full backdrop-blur <?php echo esc_attr( $tone[0] . ' ' . $tone[1] ); ?>">
									<?php sanirma_icon( sanirma_row( $card, 'icon', 'bolt' ), 'w-6 h-6' ); ?>
								</span>
								<?php if ( sanirma_row( $card, 'kicker' ) ) : ?>
									<span class="absolute bottom-3 start-4 text-[11px] font-black tracking-wide text-gold"><?php echo esc_html( sanirma_row( $card, 'kicker' ) ); ?></span>
								<?php endif; ?>
							</div>
							<div class="p-6">
								<h3 class="font-display snr-h3"><?php echo esc_html( sanirma_row( $card, 'title' ) ); ?></h3>
								<p class="mt-3 text-[13px] leading-7 text-sage"><?php echo esc_html( sanirma_row( $card, 'desc' ) ); ?></p>
								<?php if ( $tags ) : ?>
									<div class="mt-4 flex flex-wrap gap-2">
										<?php foreach ( $tags as $tag ) : ?>
											<span class="inline-flex items-center gap-1.5 rounded-full border border-solar/30 bg-solar/10 px-3 py-1 text-[11px] font-semibold text-gold"><?php echo esc_html( $tag ); ?></span>
										<?php endforeach; ?>
									</div>
								<?php endif; ?>
								<span class="mt-5 inline-flex items-center gap-2 text-[13px] font-black text-gold">
									<?php echo esc_html( sanirma_opt( 'clusters_btn' ) ); ?><?php sanirma_icon( 'arrow', 'w-4 h-4 transition-transform duration-300 group-hover:-translate-x-1.5' ); ?>
								</span>
							</div>
						</a>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<?php if ( sanirma_is_on( 'large_enable' ) && sanirma_opt( 'large_title' ) ) : ?>
			<div class="reveal" style="transition-delay:200ms;--y:26px">
				<a class="group mt-6 grid lg:grid-cols-[2fr_1fr] gap-0 rounded-2xl overflow-hidden border border-ink/10 relative" href="<?php echo esc_url( sanirma_url( sanirma_opt( 'large_link' ) ) ); ?>">
					<div class="relative min-h-52 overflow-hidden">
						<?php sanirma_img( sanirma_image_url( sanirma_opt( 'large_image' ) ), sanirma_opt( 'large_title' ), 'absolute inset-0 w-full h-full object-cover transition-transform duration-700 group-hover:scale-105' ); ?>
						<div class="absolute inset-0 bg-gradient-to-l from-night-950/90 via-night-950/60 to-night-950/30"></div>
						<div class="relative p-7 md:p-9 text-cream">
							<span class="text-[11px] font-black tracking-widest text-gold"><?php echo esc_html( sanirma_opt( 'large_kicker' ) ); ?></span>
							<h3 class="font-display text-3xl md:text-4xl mt-2"><?php echo esc_html( sanirma_opt( 'large_title' ) ); ?></h3>
							<p class="mt-3 max-w-xl text-[13px] leading-7 text-cream/75"><?php echo esc_html( sanirma_opt( 'large_desc' ) ); ?></p>
							<span class="mt-5 inline-flex items-center gap-2 text-[13px] font-black text-gold">
								<?php echo esc_html( sanirma_opt( 'large_btn' ) ); ?><?php sanirma_icon( 'arrow', 'w-4 h-4 transition-transform duration-300 group-hover:-translate-x-1.5' ); ?>
							</span>
						</div>
					</div>
					<?php if ( $specs ) : ?>
						<div class="hidden lg:flex flex-col justify-center gap-4 p-8 bg-night-900">
							<?php foreach ( $specs as $spec ) : ?>
								<div class="border-s-2 border-solar ps-4">
									<div class="text-[11px] font-bold text-sage"><?php echo esc_html( sanirma_row( $spec, 'label' ) ); ?></div>
									<div class="text-sm font-black mt-1 text-cream"><?php echo esc_html( sanirma_row( $spec, 'value' ) ); ?></div>
								</div>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</a>
			</div>
		<?php endif; ?>
	</div>
</section>
