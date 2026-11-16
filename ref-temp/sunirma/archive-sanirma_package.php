<?php
/**
 * Packages archive — sectioned layout matching the reference design.
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

get_header();

$container = sanirma_container();
$layout    = sanirma_opt( 'pkgpage_layout', 'sections' );
$card      = 'rich' === sanirma_opt( 'pkgpage_card', 'rich' ) ? 'template-parts/cards/package-rich' : 'template-parts/cards/package';

sanirma_page_hero(
	array(
		'eyebrow' => sanirma_opt( 'arc_pkg_eyebrow' ),
		'title'   => sanirma_opt( 'arc_pkg_title' ),
		'desc'    => sanirma_opt( 'arc_pkg_desc' ),
		'image'   => sanirma_image_url( sanirma_opt( 'arc_pkg_image' ) ),
	)
);

$groups = array(
	'offgrid' => array( 'آفگرید', 'pkg_off_eyebrow', 'pkg_off_title1', 'pkg_off_title2', 'pkg_off_desc', 'bg-night-900' ),
	'ongrid'  => array( 'آن‌گرید', 'pkg_on_eyebrow', 'pkg_on_title1', 'pkg_on_title2', 'pkg_on_desc', 'bg-night-950 border-y border-cream/5' ),
);

if ( sanirma_is_on( 'pkgpage_subnav' ) ) :
	$nav_items = array(
		'offgrid' => 'آفگرید',
		'ongrid'  => 'آن‌گرید',
		'hybrid'  => 'هیبرید',
		'large'   => 'مقیاس بزرگ',
	);
	?>
	<nav class="sanirma-subnav sticky top-[64px] z-40 bg-night-950/90 backdrop-blur-md border-b border-cream/10" aria-label="دسته‌های پکیج">
		<div class="<?php echo esc_attr( $container ); ?> mx-auto px-5 md:px-8 flex items-center gap-2 overflow-x-auto py-3">
			<?php foreach ( $nav_items as $slug => $label ) : ?>
				<a class="sanirma-subnav__item shrink-0 rounded-full border border-cream/15 px-4 py-2 text-[12.5px] font-bold text-cream/75 hover:border-solar hover:text-gold transition-colors" href="#<?php echo esc_attr( $slug ); ?>">
					<?php echo esc_html( $label ); ?>
				</a>
			<?php endforeach; ?>
		</div>
	</nav>
	<?php
endif;

if ( 'grid' === $layout ) {
	/* Simple filterable grid. */
	$cats = array( '' => 'همه پکیج‌ها', 'offgrid' => 'آفگرید', 'ongrid' => 'آن‌گرید', 'hybrid' => 'هیبرید', 'large' => 'مقیاس بزرگ' );
	?>
	<section class="bg-night-900 py-14 md:py-20">
		<div class="<?php echo esc_attr( $container ); ?> mx-auto px-5 md:px-8">
			<?php if ( sanirma_is_on( 'arc_pkg_filter' ) ) : ?>
				<div class="flex flex-wrap gap-2 mb-10" data-filter-group="packages">
					<?php foreach ( $cats as $key => $label ) : ?>
						<button type="button" class="sanirma-filter rounded-full border border-cream/15 px-4 py-2 text-[12.5px] font-bold text-cream/75 hover:border-solar hover:text-gold transition-colors <?php echo '' === $key ? 'is-active' : ''; ?>" data-filter="<?php echo esc_attr( $key ); ?>">
							<?php echo esc_html( $label ); ?>
						</button>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
			<div class="grid <?php echo esc_attr( sanirma_grid_cols( sanirma_opt( 'arc_pkg_cols', '3' ) ) ); ?> gap-6" data-filter-items>
				<?php
				while ( have_posts() ) :
					the_post();
					?>
					<div class="reveal h-full" style="--y:26px" data-cat="<?php echo esc_attr( sanirma_meta( 'cat' ) ); ?>">
						<?php get_template_part( $card ); ?>
					</div>
					<?php
				endwhile;
				?>
			</div>
			<p class="sanirma-empty-filter hidden mt-10 text-center text-sage">در این دسته پکیجی ثبت نشده است.</p>
			<?php sanirma_pagination(); ?>
		</div>
	</section>
	<?php
} else {
	/* Sectioned layout. */
	foreach ( $groups as $slug => $group ) :
		$query = sanirma_query(
			'sanirma_package',
			24,
			array(
				'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery
					array( 'key' => '_sanirma_cat', 'value' => $slug, 'compare' => '=' ),
				),
			)
		);
		if ( ! $query->have_posts() ) {
			continue;
		}
		?>
		<section id="<?php echo esc_attr( $slug ); ?>" class="scroll-mt-32 <?php echo esc_attr( $group[5] ); ?> py-16 md:py-24">
			<div class="<?php echo esc_attr( $container ); ?> mx-auto px-5 md:px-8">
				<?php
				sanirma_section_heading(
					array(
						'eyebrow' => sanirma_opt( $group[1] ),
						'title1'  => sanirma_opt( $group[2] ),
						'title2'  => sanirma_opt( $group[3] ),
						'desc'    => sanirma_opt( $group[4] ),
					)
				);
				?>
				<div class="grid md:grid-cols-2 lg:grid-cols-3 gap-6">
					<?php
					$i = 0;
					while ( $query->have_posts() ) :
						$query->the_post();
						?>
						<div class="reveal h-full" style="transition-delay:<?php echo (int) ( ( $i % 3 ) * 110 ); ?>ms;--y:26px">
							<?php get_template_part( $card ); ?>
						</div>
						<?php
						$i++;
					endwhile;
					wp_reset_postdata();
					?>
				</div>

				<?php
				$prefix = 'offgrid' === $slug ? 'tbl_off' : 'tbl_on';
				get_template_part(
					'template-parts/parts/compare-table',
					null,
					array(
						'title' => sanirma_opt( $prefix . '_title' ),
						'cols'  => sanirma_split( sanirma_opt( $prefix . '_cols' ) ),
						'rows'  => sanirma_rows( $prefix . '_rows' ),
					)
				);
				?>
			</div>
		</section>
		<?php
	endforeach;

	/* Hybrid section. */
	$hyb_flow     = sanirma_rows( 'hyb_flow' );
	$hyb_benefits = sanirma_rows( 'hyb_benefits' );
	if ( $hyb_flow || $hyb_benefits ) :
		?>
		<section id="hybrid" class="scroll-mt-32 bg-night-900 py-16 md:py-24">
			<div class="<?php echo esc_attr( $container ); ?> mx-auto px-5 md:px-8">
				<?php
				sanirma_section_heading(
					array(
						'eyebrow' => sanirma_opt( 'hyb_eyebrow' ),
						'title1'  => sanirma_opt( 'hyb_title1' ),
						'title2'  => sanirma_opt( 'hyb_title2' ),
						'desc'    => sanirma_opt( 'hyb_desc' ),
					)
				);
				?>

				<?php if ( $hyb_flow ) : ?>
					<div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
						<?php foreach ( $hyb_flow as $i => $step ) : ?>
							<div class="reveal" style="transition-delay:<?php echo (int) ( $i * 100 ); ?>ms;--y:26px">
								<div class="relative h-full rounded-2xl border border-cream/10 bg-night-800/50 p-6 text-center">
									<span class="mx-auto grid place-items-center w-14 h-14 rounded-2xl bg-solar/10 text-solar">
										<?php sanirma_icon( sanirma_row( $step, 'icon', 'bolt' ), 'w-7 h-7' ); ?>
									</span>
									<h3 class="mt-4 font-black text-[14px] text-cream"><?php echo esc_html( sanirma_row( $step, 'title' ) ); ?></h3>
									<p class="mt-1.5 text-[12px] text-sage"><?php echo esc_html( sanirma_row( $step, 'desc' ) ); ?></p>
									<?php if ( $i < count( $hyb_flow ) - 1 ) : ?>
										<span class="hidden lg:block absolute top-1/2 -start-3 text-solar/40" aria-hidden="true"><?php sanirma_icon( 'arrow', 'w-6 h-6' ); ?></span>
									<?php endif; ?>
								</div>
							</div>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>

				<?php if ( $hyb_benefits ) : ?>
					<div class="reveal mt-8 rounded-2xl border border-cream/10 bg-night-850 p-6 md:p-8" style="--y:26px">
						<h3 class="font-display text-xl text-cream mb-5">مزایای سیستم هیبرید</h3>
						<ul class="grid sm:grid-cols-2 gap-x-8 gap-y-3">
							<?php foreach ( $hyb_benefits as $benefit ) : ?>
								<li class="flex items-start gap-2 text-[13px] leading-7 text-cream/85">
									<?php sanirma_icon( 'check', 'w-4 h-4 text-moss shrink-0 mt-1.5' ); ?><?php echo esc_html( sanirma_row( $benefit, 'text' ) ); ?>
								</li>
							<?php endforeach; ?>
						</ul>
					</div>
				<?php endif; ?>
			</div>
		</section>
		<?php
	endif;

	/* Large scale section. */
	$large_items = sanirma_rows( 'lrg_items' );
	?>
	<section id="large" class="scroll-mt-32 bg-night-950 py-16 md:py-24 border-t border-cream/5">
		<div class="<?php echo esc_attr( $container ); ?> mx-auto px-5 md:px-8">
			<?php
			sanirma_section_heading(
				array(
					'eyebrow' => sanirma_opt( 'lrg_eyebrow' ),
					'title1'  => sanirma_opt( 'lrg_title1' ),
					'title2'  => sanirma_opt( 'lrg_title2' ),
					'desc'    => sanirma_opt( 'lrg_desc' ),
				)
			);
			?>
			<div class="grid lg:grid-cols-[1.1fr_0.9fr] gap-8 items-center">
				<div class="grid sm:grid-cols-2 gap-4">
					<?php foreach ( $large_items as $i => $item ) : ?>
						<div class="reveal" style="transition-delay:<?php echo (int) ( ( $i % 2 ) * 100 ); ?>ms;--y:26px">
							<div class="card-lift h-full rounded-2xl border border-cream/10 bg-night-800/50 p-5">
								<span class="grid place-items-center w-11 h-11 rounded-xl bg-solar/10 text-solar"><?php sanirma_icon( sanirma_row( $item, 'icon', 'bolt' ), 'w-6 h-6' ); ?></span>
								<h3 class="mt-4 font-black text-[14px] text-cream"><?php echo esc_html( sanirma_row( $item, 'title' ) ); ?></h3>
								<p class="mt-1.5 text-[12px] leading-6 text-sage"><?php echo esc_html( sanirma_row( $item, 'desc' ) ); ?></p>
							</div>
						</div>
					<?php endforeach; ?>
				</div>
				<div class="reveal snr-media relative overflow-hidden border border-cream/10 aspect-[4/3]" style="--y:26px">
					<?php sanirma_img( sanirma_image_url( sanirma_opt( 'large_image' ) ), sanirma_opt( 'lrg_title1' ), 'w-full h-full object-cover' ); ?>
					<div class="absolute inset-0 bg-gradient-to-t from-night-950/80 to-transparent"></div>
					<div class="absolute bottom-5 start-5 end-5 flex flex-wrap gap-3">
						<?php sanirma_button( sanirma_opt( 'large_btn' ), '/contact', 'primary' ); ?>
					</div>
				</div>
			</div>
		</div>
	</section>
	<?php
}

if ( sanirma_is_on( 'arc_pkg_cta' ) ) {
	get_template_part( 'template-parts/home/cta' );
}

get_footer();
