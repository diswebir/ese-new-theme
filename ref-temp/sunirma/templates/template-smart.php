<?php
/**
 * Template Name: سیستم‌های هوشمند (مانیتورینگ)
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

get_header();

$features  = sanirma_rows( 'spage_features' );
$stats     = sanirma_rows( 'spage_stats' );
$faqs      = sanirma_rows( 'spage_faq' );
$problem   = sanirma_rows( 'spage_problem_rows' );
$steps     = sanirma_rows( 'spage_flow_steps' );
$params    = sanirma_rows( 'spage_dash_params' );
$kpis      = sanirma_rows( 'spage_kpis' );
$levels    = sanirma_rows( 'spage_dev_levels' );
$fin_rows  = sanirma_rows( 'spage_fin_params' );
$sec_cards = sanirma_rows( 'spage_sec_cards' );
$container = sanirma_container();

$sum_limits   = array_filter( preg_split( '/\r\n|\r|\n/', (string) sanirma_opt( 'spage_sum_limits' ) ) );
$fin_formula  = array_filter( preg_split( '/\r\n|\r|\n/', (string) sanirma_opt( 'spage_fin_formula' ) ) );

$level_class = array(
	'info'     => 'snr-mnt-level--info',
	'review'   => 'snr-mnt-level--review',
	'critical' => 'snr-mnt-level--critical',
);
?>
<div class="sanirma-smart-page">
<?php
if ( sanirma_is_on( 'spage_hero_enable' ) ) {
sanirma_page_hero(
	array(
		'eyebrow' => sanirma_opt( 'spage_eyebrow' ),
		'title'   => sanirma_opt( 'spage_title' ),
		'desc'    => sanirma_opt( 'spage_desc' ),
		'image'   => sanirma_image_url( sanirma_opt( 'spage_image' ) ),
	)
);

} else {
	?>
	<header class="bg-night-900 py-12 text-center"><h1 class="font-display snr-h1 text-cream"><?php echo esc_html( sanirma_opt( 'spage_title' ) ); ?></h1></header>
	<?php
	}
?>

<?php if ( sanirma_is_on( 'spage_problem_enable' ) ) : ?>
	<section class="bg-night-950 py-20 md:py-24 border-y border-cream/5">
		<div class="<?php echo esc_attr( $container ); ?> mx-auto px-5 md:px-8 grid lg:grid-cols-2 gap-10 lg:gap-16 items-center">
			<div class="reveal" style="--y:24px">
				<span class="snr-mnt-chip"><?php echo esc_html( sanirma_opt( 'spage_problem_eyebrow' ) ); ?></span>
				<h2 class="font-display snr-h2 text-cream mt-4"><?php echo esc_html( sanirma_opt( 'spage_problem_title' ) ); ?></h2>
				<p class="mt-4 text-[13px] leading-8 text-sage"><?php echo esc_html( sanirma_opt( 'spage_problem_desc' ) ); ?></p>
			</div>
			<?php if ( $problem ) : ?>
				<div class="reveal" style="--y:24px">
					<table class="snr-mnt-table">
						<thead>
							<tr><th><?php esc_html_e( 'محور', 'sanirma' ); ?></th><th><?php esc_html_e( 'خروجی مورد انتظار', 'sanirma' ); ?></th></tr>
						</thead>
						<tbody>
							<?php foreach ( $problem as $row ) : ?>
								<tr>
									<td><?php echo esc_html( sanirma_row( $row, 'axis' ) ); ?></td>
									<td><?php echo esc_html( sanirma_row( $row, 'output' ) ); ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php endif; ?>
		</div>
	</section>
<?php endif; ?>

<?php if ( sanirma_is_on( 'spage_features_enable' ) && $features ) : ?>
	<section class="bg-cream text-ink py-20 md:py-28">
		<div class="<?php echo esc_attr( $container ); ?> mx-auto px-5 md:px-8">
			<?php
			sanirma_section_heading(
				array(
					'eyebrow' => sanirma_opt( 'spage_features_eyebrow' ),
					'title1'  => sanirma_opt( 'spage_features_title' ),
					'desc'    => sanirma_opt( 'spage_features_desc' ),
					'light'   => true,
				)
			);
			?>
			<div class="space-y-14 md:space-y-20">
				<?php foreach ( $features as $i => $feature ) : ?>
					<?php
					$image  = sanirma_image_url( sanirma_row( $feature, 'image' ) );
					$points = array_filter( preg_split( '/\r\n|\r|\n/', (string) sanirma_row( $feature, 'points' ) ) );
					$flip   = sanirma_is_on( 'spage_alternate' ) && 1 === ( $i % 2 );
					?>
					<div class="snr-smart-feature reveal grid lg:grid-cols-2 gap-8 lg:gap-14 items-center" style="transition-delay:<?php echo (int) ( ( $i % 2 ) * 80 ); ?>ms;--y:26px">
						<div class="<?php echo $flip ? 'lg:order-2' : ''; ?>">
							<span class="snr-smart-feature-icon inline-flex items-center gap-3 rounded-2xl px-4 py-3 text-[12px] font-black mb-4">
								<?php sanirma_icon( sanirma_row( $feature, 'icon', 'gauge' ), 'w-6 h-6 shrink-0' ); ?><?php echo esc_html( sanirma_row( $feature, 'kicker' ) ); ?>
							</span>
							<h3 class="font-display snr-h3 text-ink"><?php echo esc_html( sanirma_row( $feature, 'title' ) ); ?></h3>
							<p class="mt-3 text-[13px] leading-8 text-ink-2"><?php echo esc_html( sanirma_row( $feature, 'desc' ) ); ?></p>
							<?php if ( $points ) : ?>
								<ul class="mt-5 space-y-2.5">
									<?php foreach ( $points as $point ) : ?>
										<li class="flex items-center gap-2.5 text-[13px] font-bold text-ink">
											<span class="grid place-items-center w-6 h-6 rounded-full snr-smart-point shrink-0"><?php sanirma_icon( sanirma_opt( 'spage_points_icon' ), 'w-3.5 h-3.5' ); ?></span>
											<?php echo esc_html( $point ); ?>
										</li>
									<?php endforeach; ?>
								</ul>
							<?php endif; ?>
						</div>
						<?php if ( $image ) : ?>
						<div class="<?php echo $flip ? 'lg:order-1' : ''; ?>">
							<div class="rounded-2xl overflow-hidden border border-ink/10 shadow-lg bg-night-900 <?php echo 'contain' === sanirma_row( $feature, 'image_fit' ) ? 'p-4 md:p-6' : 'aspect-[4/3]'; ?>">
								<?php sanirma_img( $image, sanirma_row( $feature, 'image_alt', sanirma_row( $feature, 'title' ) ), 'w-full h-full ' . ( 'contain' === sanirma_row( $feature, 'image_fit' ) ? 'object-contain' : 'object-cover' ) ); ?>
							</div>
						</div>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	</section>
<?php endif; ?>

<?php if ( sanirma_is_on( 'spage_flow_enable' ) ) : ?>
	<section class="bg-night-900 py-20 md:py-24">
		<div class="<?php echo esc_attr( $container ); ?> mx-auto px-5 md:px-8">
			<?php
			sanirma_section_heading(
				array(
					'eyebrow' => sanirma_opt( 'spage_flow_eyebrow' ),
					'title1'  => sanirma_opt( 'spage_flow_title' ),
					'desc'    => sanirma_opt( 'spage_flow_desc' ),
					'center'  => true,
				)
			);
			?>
			<?php $flow_image = sanirma_image_url( sanirma_opt( 'spage_flow_image' ) ); ?>
			<?php if ( $flow_image ) : ?>
				<figure class="reveal snr-mnt-shot mt-12" style="--y:24px">
					<?php sanirma_img( $flow_image, sanirma_opt( 'spage_flow_image_alt', sanirma_opt( 'spage_flow_title' ) ), 'w-full h-auto rounded-xl' ); ?>
				</figure>
			<?php endif; ?>
			<?php if ( $steps ) : ?>
				<div class="snr-mnt-flow mt-12">
					<?php foreach ( $steps as $i => $step ) : ?>
						<div class="snr-mnt-step reveal" style="transition-delay:<?php echo (int) ( $i * 80 ); ?>ms;--y:20px">
							<span class="snr-mnt-step-icon mx-auto"><?php sanirma_icon( sanirma_row( $step, 'icon', 'flowline' ), 'w-6 h-6' ); ?></span>
							<h3 class="font-display text-[14px] text-cream mt-4"><?php echo esc_html( sanirma_row( $step, 'title' ) ); ?></h3>
							<p class="text-[11px] leading-6 text-sage mt-2"><?php echo esc_html( sanirma_row( $step, 'desc' ) ); ?></p>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
	</section>
<?php endif; ?>

<?php if ( sanirma_is_on( 'spage_dash_enable' ) ) : ?>
	<section class="bg-cream text-ink py-20 md:py-24">
		<div class="<?php echo esc_attr( $container ); ?> mx-auto px-5 md:px-8">
			<?php
			sanirma_section_heading(
				array(
					'eyebrow' => sanirma_opt( 'spage_dash_eyebrow' ),
					'title1'  => sanirma_opt( 'spage_dash_title' ),
					'desc'    => sanirma_opt( 'spage_dash_desc' ),
					'light'   => true,
				)
			);
			?>
			<?php $dash_image = sanirma_image_url( sanirma_opt( 'spage_dash_image' ) ); ?>
			<?php if ( $dash_image ) : ?>
				<figure class="reveal snr-mnt-shot mt-12" style="--y:24px">
					<?php sanirma_img( $dash_image, sanirma_opt( 'spage_dash_image_alt', sanirma_opt( 'spage_dash_title' ) ), 'w-full h-auto rounded-xl' ); ?>
					<?php if ( sanirma_opt( 'spage_dash_caption' ) ) : ?>
						<figcaption class="text-center text-[11px] text-ink-2 mt-3"><?php echo esc_html( sanirma_opt( 'spage_dash_caption' ) ); ?></figcaption>
					<?php endif; ?>
				</figure>
			<?php endif; ?>
			<?php if ( $params ) : ?>
				<div class="reveal mt-12" style="--y:24px">
					<table class="snr-mnt-table">
						<thead>
							<tr><th class="!w-40"><?php esc_html_e( 'دسته', 'sanirma' ); ?></th><th><?php esc_html_e( 'نمونه پارامترها', 'sanirma' ); ?></th></tr>
						</thead>
						<tbody>
							<?php foreach ( $params as $row ) : ?>
								<tr>
									<td><?php echo esc_html( sanirma_row( $row, 'category' ) ); ?></td>
									<td class="!whitespace-normal" dir="auto"><?php echo esc_html( sanirma_row( $row, 'params' ) ); ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php endif; ?>
		</div>
	</section>
<?php endif; ?>

<?php if ( sanirma_is_on( 'spage_stats_enable' ) && $stats ) : ?>
	<section class="bg-night-950 py-16 border-y border-cream/5">
		<div class="<?php echo esc_attr( $container ); ?> mx-auto px-5 md:px-8 grid snr-smart-stats gap-8 text-center">
			<?php foreach ( $stats as $i => $stat ) : ?>
				<div class="reveal" style="transition-delay:<?php echo (int) ( $i * 100 ); ?>ms;--y:20px">
					<div class="font-display text-3xl md:text-4xl text-gold"><?php echo esc_html( sanirma_row( $stat, 'value' ) ); ?></div>
					<div class="mt-1.5 text-[12px] font-bold text-sage"><?php echo esc_html( sanirma_row( $stat, 'label' ) ); ?></div>
				</div>
			<?php endforeach; ?>
		</div>
	</section>
<?php endif; ?>

<?php if ( sanirma_is_on( 'spage_kpi_enable' ) && $kpis ) : ?>
	<section class="bg-night-900 py-20">
		<div class="<?php echo esc_attr( $container ); ?> mx-auto px-5 md:px-8">
			<?php
			sanirma_section_heading(
				array(
					'eyebrow' => sanirma_opt( 'spage_kpi_eyebrow' ),
					'title1'  => sanirma_opt( 'spage_kpi_title' ),
					'desc'    => sanirma_opt( 'spage_kpi_desc' ),
					'center'  => true,
				)
			);
			?>
			<div class="reveal mt-12 max-w-3xl mx-auto" style="--y:24px">
				<table class="snr-mnt-table">
					<thead>
						<tr><th><?php esc_html_e( 'شاخص', 'sanirma' ); ?></th><th><?php esc_html_e( 'کاربرد', 'sanirma' ); ?></th></tr>
					</thead>
					<tbody>
						<?php foreach ( $kpis as $row ) : ?>
							<tr>
								<td dir="auto"><?php echo esc_html( sanirma_row( $row, 'name' ) ); ?></td>
								<td><?php echo esc_html( sanirma_row( $row, 'usage' ) ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>
	</section>
<?php endif; ?>

<?php if ( sanirma_is_on( 'spage_dev_enable' ) ) : ?>
	<section class="bg-cream text-ink py-20 md:py-24">
		<div class="<?php echo esc_attr( $container ); ?> mx-auto px-5 md:px-8">
			<?php
			sanirma_section_heading(
				array(
					'eyebrow' => sanirma_opt( 'spage_dev_eyebrow' ),
					'title1'  => sanirma_opt( 'spage_dev_title' ),
					'desc'    => sanirma_opt( 'spage_dev_desc' ),
					'light'   => true,
				)
			);
			?>
			<?php if ( sanirma_opt( 'spage_dev_formula' ) ) : ?>
				<div class="reveal snr-mnt-formula mt-10" style="--y:20px"><?php echo esc_html( sanirma_opt( 'spage_dev_formula' ) ); ?></div>
			<?php endif; ?>
			<?php if ( $levels ) : ?>
				<div class="mt-12 grid md:grid-cols-3 gap-5">
					<?php foreach ( $levels as $i => $level ) : ?>
						<?php $lkey = isset( $level_class[ sanirma_row( $level, 'level', 'info' ) ] ) ? sanirma_row( $level, 'level', 'info' ) : 'info'; ?>
						<div class="reveal snr-mnt-level <?php echo esc_attr( $level_class[ $lkey ] ); ?>" style="transition-delay:<?php echo (int) ( $i * 80 ); ?>ms;--y:20px">
							<span class="snr-mnt-level-badge"><?php echo esc_html( sanirma_row( $level, 'title' ) ); ?></span>
							<p class="text-[12px] leading-7 mt-3"><?php echo esc_html( sanirma_row( $level, 'desc' ) ); ?></p>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
	</section>
<?php endif; ?>

<?php if ( sanirma_is_on( 'spage_fin_enable' ) ) : ?>
	<section class="bg-night-950 py-20 md:py-24 border-y border-cream/5">
		<div class="<?php echo esc_attr( $container ); ?> mx-auto px-5 md:px-8">
			<?php
			sanirma_section_heading(
				array(
					'eyebrow' => sanirma_opt( 'spage_fin_eyebrow' ),
					'title1'  => sanirma_opt( 'spage_fin_title' ),
				)
			);
			?>
			<div class="reveal mt-12 max-w-3xl mx-auto" style="--y:24px">
				<?php if ( $fin_formula ) : ?>
					<div class="space-y-3">
						<?php foreach ( $fin_formula as $formula ) : ?>
							<div class="snr-mnt-formula !bg-night-900 !text-cream"><?php echo esc_html( $formula ); ?></div>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
				<?php if ( sanirma_opt( 'spage_fin_note' ) ) : ?>
					<p class="text-[12px] leading-7 text-sage mt-6"><?php echo esc_html( sanirma_opt( 'spage_fin_note' ) ); ?></p>
				<?php endif; ?>
			</div>
			<?php if ( $fin_rows ) : ?>
				<div class="reveal mt-12" style="--y:24px">
					<table class="snr-mnt-table">
						<thead>
							<tr><th><?php esc_html_e( 'قابلیت', 'sanirma' ); ?></th><th><?php esc_html_e( 'پارامتر', 'sanirma' ); ?></th></tr>
						</thead>
						<tbody>
							<?php foreach ( $fin_rows as $row ) : ?>
								<tr>
									<td><?php echo esc_html( sanirma_row( $row, 'param' ) ); ?></td>
									<td><?php echo esc_html( sanirma_row( $row, 'value' ) ); ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php endif; ?>
		</div>
	</section>
<?php endif; ?>

<?php if ( sanirma_is_on( 'spage_sec_enable' ) && $sec_cards ) : ?>
	<section class="bg-cream text-ink py-20 md:py-24">
		<div class="<?php echo esc_attr( $container ); ?> mx-auto px-5 md:px-8">
			<?php
			sanirma_section_heading(
				array(
					'eyebrow' => sanirma_opt( 'spage_sec_eyebrow' ),
					'title1'  => sanirma_opt( 'spage_sec_title' ),
					'desc'    => sanirma_opt( 'spage_sec_desc' ),
					'light'   => true,
					'center'  => true,
				)
			);
			?>
			<?php $sec_image = sanirma_image_url( sanirma_opt( 'spage_sec_image' ) ); ?>
			<?php if ( $sec_image ) : ?>
				<figure class="reveal snr-mnt-shot mt-12 max-w-2xl mx-auto" style="--y:24px">
					<?php sanirma_img( $sec_image, sanirma_opt( 'spage_sec_image_alt', sanirma_opt( 'spage_sec_title' ) ), 'w-full h-auto rounded-xl' ); ?>
				</figure>
			<?php endif; ?>
			<div class="mt-12 grid sm:grid-cols-2 gap-6">
				<?php foreach ( $sec_cards as $i => $card ) : ?>
					<?php
					$points = array_filter( preg_split( '/\r\n|\r|\n/', (string) sanirma_row( $card, 'points' ) ) );
					?>
					<div class="reveal snr-smart-card rounded-2xl border border-ink/10 p-6" style="transition-delay:<?php echo (int) ( $i * 80 ); ?>ms;--y:20px">
						<span class="snr-smart-feature-icon inline-flex items-center gap-3 rounded-2xl px-4 py-3 text-[12px] font-black mb-4">
							<?php sanirma_icon( sanirma_row( $card, 'icon', 'shield' ), 'w-5 h-5 shrink-0' ); ?><?php echo esc_html( sanirma_row( $card, 'title' ) ); ?>
						</span>
						<?php if ( $points ) : ?>
							<ul class="space-y-2.5">
								<?php foreach ( $points as $point ) : ?>
									<li class="flex items-start gap-2.5 text-[13px] leading-7 text-ink-2">
										<span class="grid place-items-center w-5 h-5 rounded-full snr-smart-point shrink-0 mt-1.5"><?php sanirma_icon( sanirma_opt( 'spage_points_icon' ), 'w-3 h-3' ); ?></span>
										<?php echo esc_html( $point ); ?>
									</li>
								<?php endforeach; ?>
							</ul>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	</section>
<?php endif; ?>

<?php if ( sanirma_is_on( 'spage_sum_enable' ) ) : ?>
	<section class="bg-night-900 py-20">
		<div class="max-w-4xl mx-auto px-5 md:px-8">
			<?php
			sanirma_section_heading(
				array(
					'eyebrow' => sanirma_opt( 'spage_sum_eyebrow' ),
					'title1'  => sanirma_opt( 'spage_sum_title' ),
					'desc'    => sanirma_opt( 'spage_sum_desc' ),
					'center'  => true,
				)
			);
			?>
			<?php if ( $sum_limits ) : ?>
				<div class="mt-10 space-y-3">
					<?php foreach ( $sum_limits as $i => $limit ) : ?>
						<div class="reveal snr-smart-card flex items-start gap-3 rounded-2xl border border-cream/10 px-5 py-4" style="transition-delay:<?php echo (int) ( $i * 60 ); ?>ms;--y:16px">
							<span class="grid place-items-center w-6 h-6 rounded-full bg-cream/10 text-cream shrink-0 mt-0.5"><?php sanirma_icon( 'document', 'w-3.5 h-3.5' ); ?></span>
							<span class="text-[13px] leading-7 text-sage"><?php echo esc_html( $limit ); ?></span>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
			<?php if ( sanirma_opt( 'spage_sum_note' ) ) : ?>
				<div class="reveal snr-mnt-note mt-10" style="--y:16px"><?php echo esc_html( sanirma_opt( 'spage_sum_note' ) ); ?></div>
			<?php endif; ?>
		</div>
	</section>
<?php endif; ?>

<?php if ( sanirma_is_on( 'spage_faq_enable' ) && $faqs ) : ?>
	<section class="bg-cream text-ink py-20">
		<div class="max-w-4xl mx-auto px-5 md:px-8">
			<?php
			sanirma_section_heading(
				array(
					'eyebrow' => sanirma_opt( 'spage_faq_eyebrow' ),
					'title1'  => sanirma_opt( 'spage_faq_title' ),
					'desc'    => sanirma_opt( 'spage_faq_desc' ),
					'light'   => true,
					'center'  => true,
				)
			);
			?>
			<div class="space-y-3">
				<?php foreach ( $faqs as $i => $faq ) : ?>
					<div class="sanirma-acc snr-smart-faq rounded-2xl border border-ink/10 overflow-hidden transition-colors">
						<h3 class="m-0">
							<button type="button" class="sanirma-acc__btn w-full flex items-center justify-between gap-4 px-5 py-4 text-start" aria-expanded="false" aria-controls="smart-faq-<?php echo (int) $i; ?>">
								<span class="font-bold text-[14px] text-ink"><?php echo esc_html( sanirma_row( $faq, 'q' ) ); ?></span>
								<span class="sanirma-acc__icon grid place-items-center w-8 h-8 rounded-full bg-solar/15 text-solar shrink-0 transition-transform duration-300"><?php sanirma_icon( 'plus', 'w-4 h-4' ); ?></span>
							</button>
						</h3>
						<div id="smart-faq-<?php echo (int) $i; ?>" class="sanirma-acc__body max-h-0 overflow-hidden transition-[max-height] duration-500">
							<div class="px-5 pb-5 text-[13px] leading-8 text-ink-2"><?php echo esc_html( sanirma_row( $faq, 'a' ) ); ?></div>
						</div>
					</div>
				<?php endforeach; ?>
			</div>

		</div>
	</section>
<?php endif; ?>

<?php if ( sanirma_is_on( 'spage_cta_enable' ) ) : ?>
<section class="relative overflow-hidden bg-night-950">
	<?php if ( sanirma_is_on( 'spage_cta_icon_enable' ) ) : ?>
		<?php sanirma_icon( sanirma_opt( 'spage_cta_icon' ), 'snr-smart-decoration absolute -top-32 -end-32 w-[380px] h-[380px] pointer-events-none' ); ?>
	<?php endif; ?>
	<div class="relative <?php echo esc_attr( $container ); ?> mx-auto px-5 md:px-8 py-20 md:py-28 text-center">
		<h2 class="font-display snr-h2 text-cream"><?php echo esc_html( sanirma_opt( 'spage_cta_title' ) ); ?></h2>
		<?php if ( sanirma_opt( 'spage_cta_desc' ) ) : ?>
			<p class="mt-4 max-w-xl mx-auto text-[13px] leading-8 text-sage"><?php echo esc_html( sanirma_opt( 'spage_cta_desc' ) ); ?></p>
		<?php endif; ?>
		<?php if ( sanirma_opt( 'spage_cta_btn' ) ) : ?>
			<a class="snr-smart-button snr-smart-button--solar mt-8 inline-flex items-center gap-2 rounded-full px-8 py-4 text-[14px] font-black transition" href="<?php echo esc_url( sanirma_url( sanirma_opt( 'spage_cta_url', '/contact' ) ) ); ?>">
				<?php echo esc_html( sanirma_opt( 'spage_cta_btn' ) ); ?><?php sanirma_icon( sanirma_opt( 'spage_cta_btn_icon' ), 'w-4 h-4 shrink-0' ); ?>
			</a>
		<?php endif; ?>
	</div>
</section>
<?php endif; ?>

<section class="bg-night-900"><div class="max-w-4xl mx-auto px-5 md:px-8">
			<?php
			while ( have_posts() ) :
				the_post();
				if ( trim( wp_strip_all_tags( get_the_content() ) ) ) :
					?>
					<section class="bg-night-900 py-12"><div class="max-w-4xl mx-auto px-5 md:px-8 sanirma-prose"><?php the_content(); ?></div></section>
					<?php
				endif;
			endwhile;
			?>
</div></section>
</div>
<?php
get_footer();
