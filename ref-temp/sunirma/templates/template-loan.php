<?php
/**
 * Template Name: دریافت وام نیروگاه خورشیدی
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

get_header();

$container = sanirma_container();
$steps     = sanirma_rows( 'loan_steps' );
$services  = sanirma_rows( 'loan_services' );
$faqs      = sanirma_rows( 'loan_faq' );

/* The four headline loan terms. */
$terms = array(
	array( 'icon' => 'coin',   'value' => sanirma_opt( 'loan_amount' ),    'label' => 'سقف تسهیلات' ),
	array( 'icon' => 'gauge',  'value' => sanirma_opt( 'loan_interest' ),  'label' => 'نرخ سود' ),
	array( 'icon' => 'clock',  'value' => sanirma_opt( 'loan_installment' ), 'label' => 'مدت بازپرداخت' ),
	array( 'icon' => 'sunburst', 'value' => sanirma_opt( 'loan_grace' ),   'label' => 'دوره تنفس' ),
);

$input = 'mt-2 w-full rounded-xl bg-night-950/70 border border-cream/10 px-4 py-3 text-sm text-cream outline-none focus:border-solar transition-colors';
?>

<?php
if ( sanirma_is_on( 'loan_hero_enable' ) ) {
	sanirma_page_hero(
		array(
			'eyebrow' => sanirma_opt( 'loan_eyebrow' ),
			'title'   => sanirma_opt( 'loan_title' ),
			'desc'    => sanirma_opt( 'loan_desc' ),
			'image'   => sanirma_image_url( sanirma_opt( 'loan_image' ) ),
		)
	);
} else {
	?>
	<header class="bg-night-900 py-12 text-center">
		<h1 class="font-display snr-h1 text-cream"><?php echo esc_html( sanirma_opt( 'loan_title' ) ); ?></h1>
	</header>
	<?php
}
?>

<?php if ( sanirma_is_on( 'loan_terms_enable' ) ) : ?>
	<section class="bg-night-950 py-14 md:py-20 border-b border-cream/5">
		<div class="<?php echo esc_attr( $container ); ?> mx-auto px-5 md:px-8">
			<div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
				<?php foreach ( $terms as $term ) : ?>
					<?php if ( ! $term['value'] ) { continue; } ?>
					<div class="reveal rounded-2xl border border-cream/10 bg-night-900/70 p-5 text-center" style="--y:22px">
						<span class="inline-grid place-items-center w-11 h-11 rounded-xl bg-solar/12 text-solar mb-3">
							<?php sanirma_icon( $term['icon'], 'w-5 h-5' ); ?>
						</span>
						<div class="font-display text-xl text-cream"><?php echo esc_html( $term['value'] ); ?></div>
						<div class="mt-1 text-[12px] font-bold text-sage"><?php echo esc_html( $term['label'] ); ?></div>
					</div>
				<?php endforeach; ?>
			</div>
			<?php if ( sanirma_opt( 'loan_terms_note' ) ) : ?>
				<p class="mt-6 text-[12px] leading-7 text-sage max-w-4xl"><?php echo esc_html( sanirma_opt( 'loan_terms_note' ) ); ?></p>
			<?php endif; ?>
		</div>
	</section>
<?php endif; ?>

<?php if ( sanirma_is_on( 'loan_steps_enable' ) && $steps ) : ?>
	<section class="bg-cream text-ink py-20 md:py-24">
		<div class="<?php echo esc_attr( $container ); ?> mx-auto px-5 md:px-8">
			<?php
			sanirma_section_heading(
				array(
					'eyebrow' => 'مراحل کار',
					'title1'  => 'از ثبت درخواست تا',
					'title2'  => 'فروش برق تولیدی',
					'light'   => true,
					'center'  => true,
				)
			);
			?>
			<ol class="mt-12 grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
				<?php foreach ( $steps as $i => $step ) : ?>
					<li class="reveal relative rounded-2xl border border-ink/10 bg-white/60 p-6" style="--y:24px;transition-delay:<?php echo (int) ( $i * 70 ); ?>ms">
						<span class="font-display text-4xl text-ink/10"><?php echo esc_html( sprintf( '%02d', $i + 1 ) ); ?></span>
						<h3 class="font-display text-lg text-ink mt-2"><?php echo esc_html( sanirma_row( $step, 'title' ) ); ?></h3>
						<?php if ( sanirma_row( $step, 'desc' ) ) : ?>
							<p class="mt-2 text-[13px] leading-7 text-ink-2"><?php echo esc_html( sanirma_row( $step, 'desc' ) ); ?></p>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ol>
		</div>
	</section>
<?php endif; ?>

<?php if ( sanirma_is_on( 'loan_services_enable' ) && $services ) : ?>
	<section class="bg-night-900 py-20 md:py-24">
		<div class="<?php echo esc_attr( $container ); ?> mx-auto px-5 md:px-8">
			<?php
			sanirma_section_heading(
				array(
					'eyebrow' => 'خدمات سانیرما',
					'title1'  => 'در فرایند اخذ تسهیلات',
					'title2'  => 'کنار شما هستیم',
				)
			);
			?>
			<div class="mt-12 grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
				<?php foreach ( $services as $i => $service ) : ?>
					<div class="reveal card-lift h-full rounded-2xl border border-cream/10 bg-night-800/50 p-5" style="--y:24px;transition-delay:<?php echo (int) ( $i * 60 ); ?>ms">
						<span class="inline-grid place-items-center w-10 h-10 rounded-xl bg-moss/15 text-moss mb-3">
							<?php sanirma_icon( sanirma_row( $service, 'icon', 'check' ), 'w-5 h-5' ); ?>
						</span>
						<h3 class="font-display text-base text-cream leading-7"><?php echo esc_html( sanirma_row( $service, 'title' ) ); ?></h3>
						<?php if ( sanirma_row( $service, 'desc' ) ) : ?>
							<p class="mt-2 text-[12px] leading-6 text-sage"><?php echo esc_html( sanirma_row( $service, 'desc' ) ); ?></p>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	</section>
<?php endif; ?>

<?php if ( sanirma_is_on( 'loan_form_enable' ) ) : ?>
	<section id="loan-form" class="bg-night-950 py-20 md:py-24 border-t border-cream/5">
		<div class="<?php echo esc_attr( $container ); ?> mx-auto px-5 md:px-8">
			<div class="grid lg:grid-cols-[1fr_1.1fr] gap-10 lg:gap-14 items-start">
				<div class="reveal" style="--y:24px">
					<?php
					sanirma_section_heading(
						array(
							'eyebrow' => 'شروع فرایند',
							'title1'  => 'ثبت درخواست',
							'title2'  => 'به‌صورت غیرحضوری',
						)
					);
					?>
					<?php if ( sanirma_opt( 'loan_form_note' ) ) : ?>
						<p class="mt-5 text-[13px] leading-8 text-sage"><?php echo esc_html( sanirma_opt( 'loan_form_note' ) ); ?></p>
					<?php endif; ?>
					<ul class="mt-6 space-y-3">
						<?php
						$loan_bullets = array(
							'ثبت اطلاعات هویتی و مشخصات محل احداث نیروگاه',
							'بررسی شرایط فنی و مالی توسط کارشناسان',
							'اعلام مبلغ نهایی تسهیلات و تشکیل پرونده',
						);
						foreach ( $loan_bullets as $loan_bullet ) :
							?>
							<li class="flex items-start gap-3 text-[13px] leading-7 text-cream/85">
								<span class="mt-0.5 shrink-0 grid place-items-center w-5 h-5 rounded-full bg-moss/20 text-moss">
									<?php sanirma_icon( 'check', 'w-3 h-3' ); ?>
								</span>
								<span><?php echo esc_html( $loan_bullet ); ?></span>
							</li>
						<?php endforeach; ?>
					</ul>
				</div>

				<div class="reveal" style="--y:24px">
					<form class="sanirma-form rounded-2xl border border-cream/10 bg-night-800/70 p-6 md:p-8" novalidate>
						<h2 class="font-display text-2xl text-cream"><?php echo esc_html( sanirma_opt( 'loan_form_title' ) ); ?></h2>

						<input type="hidden" name="subject_tab" value="<?php echo esc_attr( sanirma_opt( 'loan_form_type' ) ); ?>" />

						<div class="mt-5 grid sm:grid-cols-2 gap-4">
							<label class="block">
								<span class="text-[12px] font-bold text-sage">نام و نام خانوادگی <span class="text-solar">*</span></span>
								<input type="text" name="name" required autocomplete="name" class="<?php echo esc_attr( $input ); ?>" />
								<span class="sanirma-form__field-error text-[11px] text-red-400 mt-1 block" data-for="name"></span>
							</label>
							<label class="block">
								<span class="text-[12px] font-bold text-sage">شماره تماس <span class="text-solar">*</span></span>
								<input type="tel" name="phone" required inputmode="tel" autocomplete="tel" dir="ltr" class="<?php echo esc_attr( $input ); ?> text-right" />
								<span class="sanirma-form__field-error text-[11px] text-red-400 mt-1 block" data-for="phone"></span>
							</label>
							<label class="block">
								<span class="text-[12px] font-bold text-sage">ایمیل</span>
								<input type="email" name="email" autocomplete="email" dir="ltr" class="<?php echo esc_attr( $input ); ?> text-right" />
								<span class="sanirma-form__field-error text-[11px] text-red-400 mt-1 block" data-for="email"></span>
							</label>
							<label class="block">
								<span class="text-[12px] font-bold text-sage">شهر / محل نیروگاه</span>
								<input type="text" name="city" class="<?php echo esc_attr( $input ); ?>" />
							</label>
							<label class="block">
								<span class="text-[12px] font-bold text-sage">نوع اتصال به شبکه</span>
								<select name="loan_type" class="<?php echo esc_attr( $input ); ?>">
									<option value="">انتخاب کنید</option>
									<option value="آن‌گرید">آن‌گرید (اتصال به شبکه)</option>
									<option value="هیبرید">هیبرید (شبکه + باتری)</option>
									<option value="آفگرید">آفگرید (مستقل از شبکه)</option>
									<option value="نامشخص">نامشخص — نیاز به مشاوره</option>
								</select>
							</label>
							<label class="block">
								<span class="text-[12px] font-bold text-sage">توان مورد نظر (کیلووات)</span>
								<input type="text" name="loan_capacity" inputmode="numeric" class="<?php echo esc_attr( $input ); ?>" />
							</label>
							<label class="block sm:col-span-2">
								<span class="text-[12px] font-bold text-sage">توضیحات</span>
								<textarea name="message" rows="4" class="<?php echo esc_attr( $input ); ?>"></textarea>
							</label>
						</div>

						<input type="text" name="snr_hp" class="sanirma-hp hidden" tabindex="-1" autocomplete="off" readonly aria-hidden="true" aria-label="این فیلد را خالی بگذارید" />
						<input type="hidden" name="source" value="<?php echo esc_url( home_url( add_query_arg( array() ) ) ); ?>" />

						<div class="mt-6 flex flex-wrap items-center gap-4">
							<button type="submit" class="sanirma-btn inline-flex items-center gap-2 rounded-full bg-solar text-night-950 px-6 py-3 text-sm font-black hover:bg-gold transition-colors disabled:opacity-60">
								<?php echo esc_html( sanirma_opt( 'loan_form_btn' ) ); ?>
								<?php sanirma_icon( 'arrow', 'w-4 h-4' ); ?>
							</button>
							<span class="sanirma-form__msg text-[12px] font-bold" role="status" aria-live="polite"></span>
						</div>

						<?php if ( sanirma_opt( 'loan_form_consent' ) ) : ?>
							<p class="mt-4 text-[11px] text-sage leading-6"><?php echo esc_html( sanirma_opt( 'loan_form_consent' ) ); ?></p>
						<?php endif; ?>
					</form>
				</div>
			</div>
		</div>
	</section>
<?php endif; ?>

<?php if ( sanirma_is_on( 'loan_faq_enable' ) && $faqs ) : ?>
	<section class="bg-cream text-ink py-20 md:py-24">
		<div class="max-w-4xl mx-auto px-5 md:px-8">
			<?php
			sanirma_section_heading(
				array(
					'eyebrow' => sanirma_opt( 'loan_faq_eyebrow' ),
					'title1'  => sanirma_opt( 'loan_faq_title1' ),
					'title2'  => sanirma_opt( 'loan_faq_title2' ),
					'light'   => true,
					'center'  => true,
				)
			);
			?>
			<div class="mt-10 space-y-3">
				<?php foreach ( $faqs as $i => $faq ) : ?>
					<?php
					$faq_q = sanirma_row( $faq, 'q' );
					$faq_a = sanirma_row( $faq, 'a' );
					if ( ! $faq_q ) {
						continue;
					}
					?>
					<div class="sanirma-acc rounded-2xl border border-ink/10 bg-night-900/5 overflow-hidden transition-colors reveal" style="--y:18px;transition-delay:<?php echo (int) ( $i * 50 ); ?>ms">
						<h3 class="m-0">
							<button type="button" class="sanirma-acc__btn w-full flex items-center justify-between gap-4 px-5 py-4 text-start" aria-expanded="false">
								<span class="font-bold text-[14px] text-ink"><?php echo esc_html( $faq_q ); ?></span>
								<span class="sanirma-acc__icon grid place-items-center w-8 h-8 rounded-full bg-solar/15 text-solar-deep shrink-0 transition-transform duration-300">
									<?php sanirma_icon( 'plus', 'w-4 h-4' ); ?>
								</span>
							</button>
						</h3>
						<div class="sanirma-acc__body max-h-0 overflow-hidden transition-[max-height] duration-500">
							<div class="px-5 pb-5 text-[13px] leading-8 text-ink-2"><?php echo esc_html( $faq_a ); ?></div>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	</section>
<?php endif; ?>

<?php
while ( have_posts() ) :
	the_post();
	if ( trim( wp_strip_all_tags( get_the_content() ) ) ) :
		?>
		<section class="bg-night-900 py-14">
			<div class="<?php echo esc_attr( $container ); ?> mx-auto px-5 md:px-8">
				<div class="sanirma-prose"><?php the_content(); ?></div>
			</div>
		</section>
		<?php
	endif;
endwhile;

get_template_part( 'template-parts/home/cta' );
get_footer();
