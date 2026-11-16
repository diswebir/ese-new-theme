<?php
/**
 * Tabbed request forms (consult / quote / project).
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

/**
 * Default field definitions used when the admin has not customised them.
 *
 * @return array
 */
function sanirma_default_form_fields() {
	return array(
		/* consult */
		array( 'tab' => 'consult', 'name' => 'name', 'label' => 'نام و نام خانوادگی', 'type' => 'text', 'required' => '1', 'width' => 'half', 'ph' => 'مثلاً: رضا محمدی', 'options' => '' ),
		array( 'tab' => 'consult', 'name' => 'phone', 'label' => 'شماره موبایل', 'type' => 'tel', 'required' => '1', 'width' => 'half', 'ph' => '۰۹۱۲ ۱۱۱ ۲۲۳۳', 'options' => '' ),
		array( 'tab' => 'consult', 'name' => 'customer_type', 'label' => 'نوع مشتری', 'type' => 'select', 'required' => '1', 'width' => 'half', 'ph' => '', 'options' => 'خانگی / ویلا,تجاری و اداری,صنعتی / کارخانه,کشاورزی / گلخانه,سازمان و دولتی,سرمایه‌گذار,سایر' ),
		array( 'tab' => 'consult', 'name' => 'project_type', 'label' => 'نوع پروژه', 'type' => 'select', 'required' => '0', 'width' => 'half', 'ph' => '', 'options' => 'آفگرید (مستقل از شبکه),آن‌گرید (متصل به شبکه),هیبریدی,مقیاس بزرگ,تعیین‌نشده' ),
		array( 'tab' => 'consult', 'name' => 'city', 'label' => 'محل پروژه (استان، شهر)', 'type' => 'text', 'required' => '0', 'width' => 'half', 'ph' => 'مثلاً: اصفهان، شهرک صنعتی', 'options' => '' ),
		array( 'tab' => 'consult', 'name' => 'usage', 'label' => 'مصرف ماهانه تقریبی (kWh)', 'type' => 'select', 'required' => '0', 'width' => 'half', 'ph' => '', 'options' => 'کمتر از ۵۰۰,۵۰۰ تا ۲۰۰۰,۲۰۰۰ تا ۱۰ هزار,بیش از ۱۰ هزار,نمی‌دانم' ),
		array( 'tab' => 'consult', 'name' => 'capacity', 'label' => 'ظرفیت موردنظر (kW)', 'type' => 'select', 'required' => '0', 'width' => 'half', 'ph' => '', 'options' => '۱.۵ تا ۱۰,۱۰ تا ۵۰,۵۰ تا ۲۵۰,بیش از ۲۵۰ (مگاواتی),نمی‌دانم — نیاز به محاسبه' ),
		array( 'tab' => 'consult', 'name' => 'goal', 'label' => 'هدف از احداث نیروگاه', 'type' => 'select', 'required' => '0', 'width' => 'half', 'ph' => '', 'options' => 'کاهش هزینه انرژی,فروش برق به شبکه / درآمد,تأمین برق بدون قطعی,سرمایه‌گذاری,ترکیبی' ),
		array( 'tab' => 'consult', 'name' => 'message', 'label' => 'توضیحات تکمیلی', 'type' => 'textarea', 'required' => '0', 'width' => 'full', 'ph' => 'هر اطلاعاتی از فضا، پشت‌بام، بودجه و زمان‌بندی که دارید…', 'options' => '' ),

		/* quote */
		array( 'tab' => 'quote', 'name' => 'name', 'label' => 'نام و نام خانوادگی / نام مجموعه', 'type' => 'text', 'required' => '1', 'width' => 'half', 'ph' => 'نام شما یا شرکت', 'options' => '' ),
		array( 'tab' => 'quote', 'name' => 'phone', 'label' => 'شماره موبایل', 'type' => 'tel', 'required' => '1', 'width' => 'half', 'ph' => '۰۹۱۲ ۱۱۱ ۲۲۳۳', 'options' => '' ),
		array( 'tab' => 'quote', 'name' => 'email', 'label' => 'ایمیل', 'type' => 'email', 'required' => '0', 'width' => 'full', 'ph' => 'برای ارسال پیش‌فاکتور', 'options' => '' ),
		array( 'tab' => 'quote', 'name' => 'subject', 'label' => 'مورد استعلام', 'type' => 'select', 'required' => '1', 'width' => 'half', 'ph' => '', 'options' => 'تجهیزات خورشیدی (پنل، اینورتر، باتری…),پکیج خانگی ۱.۵ تا ۵ کیلووات,نیروگاه تجاری / صنعتی ۱۰ تا ۵۰ کیلووات,نیروگاه مقیاس بزرگ,سایر' ),
		array( 'tab' => 'quote', 'name' => 'city', 'label' => 'محل پروژه / تحویل', 'type' => 'text', 'required' => '0', 'width' => 'half', 'ph' => 'استان و شهر', 'options' => '' ),
		array( 'tab' => 'quote', 'name' => 'message', 'label' => 'جزئیات مورد استعلام (لیست تجهیزات، ظرفیت، تعداد)', 'type' => 'textarea', 'required' => '1', 'width' => 'full', 'ph' => 'مثلاً: ۲۴ پنل ۵۵۰ وات، ۲ اینورتر هیبرید ۵ کیلووات، ۴ باتری لیتیوم ۴۸V…', 'options' => '' ),
		array( 'tab' => 'quote', 'name' => 'proforma', 'label' => 'پس از اعلام قیمت، پیش‌فاکتور رسمی هم ارسال شود.', 'type' => 'checkbox', 'required' => '0', 'width' => 'full', 'ph' => '', 'options' => '' ),

		/* project */
		array( 'tab' => 'project', 'name' => 'name', 'label' => 'نام شرکت / شخص', 'type' => 'text', 'required' => '1', 'width' => 'half', 'ph' => 'نام کامل', 'options' => '' ),
		array( 'tab' => 'project', 'name' => 'phone', 'label' => 'شماره موبایل', 'type' => 'tel', 'required' => '1', 'width' => 'half', 'ph' => '۰۹۱۲ ۱۱۱ ۲۲۳۳', 'options' => '' ),
		array( 'tab' => 'project', 'name' => 'email', 'label' => 'ایمیل', 'type' => 'email', 'required' => '0', 'width' => 'half', 'ph' => 'اختیاری', 'options' => '' ),
		array( 'tab' => 'project', 'name' => 'city', 'label' => 'محل پروژه (استان، شهر، آدرس)', 'type' => 'text', 'required' => '1', 'width' => 'half', 'ph' => 'مثلاً: کرمان، شهرک صنعتی…', 'options' => '' ),
		array( 'tab' => 'project', 'name' => 'area', 'label' => 'فضای مفید قابل استفاده (متر مربع)', 'type' => 'select', 'required' => '0', 'width' => 'half', 'ph' => '', 'options' => 'تا ۵۰,۵۰ تا ۲۵۰,۲۵۰ تا ۲۵۰۰,بیشتر (زمین / پشت‌بام بزرگ),نمی‌دانم' ),
		array( 'tab' => 'project', 'name' => 'bill', 'label' => 'فاکتور ماهانه برق (تومان)', 'type' => 'select', 'required' => '0', 'width' => 'half', 'ph' => '', 'options' => 'تا ۵۰ میلیون,۵۰ تا ۲۰۰ میلیون,۲۰۰ میلیون تا ۱ میلیارد,بیش از ۱ میلیارد,نمی‌دانم' ),
		array( 'tab' => 'project', 'name' => 'timing', 'label' => 'زمان‌بندی موردنظر', 'type' => 'select', 'required' => '0', 'width' => 'half', 'ph' => '', 'options' => 'عجله دارم (زودتر از ۱ ماه),۱ تا ۳ ماه آینده,فصل بعد,در حال برآورد اولیه' ),
		array( 'tab' => 'project', 'name' => 'message', 'label' => 'توضیحات پروژه', 'type' => 'textarea', 'required' => '0', 'width' => 'full', 'ph' => 'هدف پروژه، نوع کاربری، فضا و هر نکته‌ای که می‌دانید…', 'options' => '' ),
	);
}

/**
 * Field rows grouped by tab.
 *
 * @return array
 */
function sanirma_form_fields_by_tab() {
	$rows = sanirma_rows( 'form_fields' );
	if ( ! $rows ) {
		$rows = sanirma_default_form_fields();
	}
	$out = array();
	foreach ( $rows as $row ) {
		$tab = sanirma_row( $row, 'tab', 'consult' );
		if ( ! isset( $out[ $tab ] ) ) {
			$out[ $tab ] = array();
		}
		$out[ $tab ][] = $row;
	}
	return $out;
}

/**
 * Render one field.
 *
 * @param array $field Field row.
 * @return void
 */
function sanirma_render_form_field( $field ) {
	$type     = sanirma_row( $field, 'type', 'text' );
	$name     = sanirma_row( $field, 'name', 'field' );
	$label    = sanirma_row( $field, 'label' );
	$required = '1' === (string) sanirma_row( $field, 'required', '0' );
	$width    = 'full' === sanirma_row( $field, 'width', 'half' ) ? 'sm:col-span-2' : '';
	$ph       = sanirma_row( $field, 'ph' );
	$input    = 'mt-2 w-full rounded-xl bg-night-950/70 border border-cream/10 px-4 py-3 text-sm text-cream outline-none focus:border-solar transition-colors';

	if ( 'checkbox' === $type ) {
		?>
		<label class="<?php echo esc_attr( $width ); ?> flex items-center gap-2.5 text-[12px] text-sage cursor-pointer select-none">
			<input type="checkbox" name="<?php echo esc_attr( $name ); ?>" value="1" class="w-4 h-4 accent-[color:var(--color-solar)]" <?php checked( true ); ?> />
			<?php echo esc_html( $label ); ?>
		</label>
		<?php
		return;
	}
	?>
	<label class="block <?php echo esc_attr( $width ); ?>">
		<span class="block text-[11.5px] font-bold text-sage">
			<?php echo esc_html( $label ); ?><?php echo $required ? ' <span class="text-solar">*</span>' : ''; ?>
		</span>

		<?php if ( 'textarea' === $type ) : ?>
			<textarea name="<?php echo esc_attr( $name ); ?>" rows="3" placeholder="<?php echo esc_attr( $ph ); ?>" <?php echo $required ? 'required' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static attribute ?> class="<?php echo esc_attr( $input ); ?>"></textarea>

		<?php elseif ( 'select' === $type ) : ?>
			<select name="<?php echo esc_attr( $name ); ?>" <?php echo $required ? 'required' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static attribute ?> class="<?php echo esc_attr( $input ); ?>">
				<option value="">انتخاب کنید</option>
				<?php foreach ( sanirma_split( sanirma_row( $field, 'options' ) ) as $option ) : ?>
					<option value="<?php echo esc_attr( $option ); ?>"><?php echo esc_html( $option ); ?></option>
				<?php endforeach; ?>
			</select>

		<?php else : ?>
			<input type="<?php echo esc_attr( 'tel' === $type ? 'tel' : ( 'email' === $type ? 'email' : 'text' ) ); ?>"
				name="<?php echo esc_attr( $name ); ?>" placeholder="<?php echo esc_attr( $ph ); ?>"
				<?php echo $required ? 'required' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static attribute ?>
				<?php echo in_array( $type, array( 'tel', 'email' ), true ) ? 'dir="ltr"' : ''; ?>
				class="<?php echo esc_attr( $input ); ?> <?php echo in_array( $type, array( 'tel', 'email' ), true ) ? 'text-right' : ''; ?>" />
		<?php endif; ?>

		<span class="sanirma-form__field-error text-[11px] text-red-400 mt-1 block" data-for="<?php echo esc_attr( $name ); ?>"></span>
	</label>
	<?php
}

/**
 * Render the full tabbed form block.
 *
 * @return void
 */
function sanirma_render_tabbed_form() {
	$tabs   = sanirma_rows( 'form_tabs' );
	$fields = sanirma_form_fields_by_tab();

	if ( ! $tabs ) {
		sanirma_render_form();
		return;
	}
	?>
	<div class="sanirma-tabform rounded-3xl border border-cream/10 bg-night-850 overflow-hidden">
		<div class="grid grid-cols-<?php echo esc_attr( min( 3, count( $tabs ) ) ); ?> border-b border-cream/10" role="tablist">
			<?php foreach ( $tabs as $i => $tab ) : ?>
				<button type="button" role="tab"
					class="sanirma-tabform__tab px-2 sm:px-3 py-3.5 text-[10.5px] sm:text-[11.5px] md:text-[12.5px] font-black leading-5 text-center transition-colors duration-300<?php echo 0 === $i ? ' is-active' : ''; ?>"
					data-tab="<?php echo esc_attr( sanirma_row( $tab, 'key', 'tab' . $i ) ); ?>"
					aria-selected="<?php echo 0 === $i ? 'true' : 'false'; ?>">
					<?php echo esc_html( sanirma_row( $tab, 'label' ) ); ?>
				</button>
			<?php endforeach; ?>
		</div>

		<div class="p-6 md:p-8">
			<?php foreach ( $tabs as $i => $tab ) : ?>
				<?php $key = sanirma_row( $tab, 'key', 'tab' . $i ); ?>
				<form class="sanirma-form sanirma-tabform__panel <?php echo 0 === $i ? '' : 'hidden'; ?> grid sm:grid-cols-2 gap-4"
					data-panel="<?php echo esc_attr( $key ); ?>" data-request-type="<?php echo esc_attr( sanirma_row( $tab, 'label' ) ); ?>" novalidate>

					<?php
					if ( isset( $fields[ $key ] ) ) {
						foreach ( $fields[ $key ] as $field ) {
							sanirma_render_form_field( $field );
						}
					}
					?>

					<input type="text" name="snr_hp" class="sanirma-hp hidden" tabindex="-1" autocomplete="off" readonly aria-hidden="true" aria-label="این فیلد را خالی بگذارید" />
					<input type="hidden" name="subject_tab" value="<?php echo esc_attr( sanirma_row( $tab, 'label' ) ); ?>" />
					<input type="hidden" name="source" value="<?php echo esc_url( home_url( add_query_arg( array() ) ) ); ?>" />

					<div class="sm:col-span-2 flex flex-wrap items-center gap-4 pt-2">
						<button type="submit" class="sanirma-btn group inline-flex items-center gap-2 rounded-full bg-solar text-night-950 px-8 py-3.5 text-sm font-black hover:bg-gold transition-colors snr-shadow-btn disabled:opacity-60">
							<?php echo esc_html( sanirma_row( $tab, 'btn', 'ثبت درخواست' ) ); ?>
						</button>
						<span class="text-[11px] text-sage"><?php echo esc_html( sanirma_opt( 'form_consent' ) ); ?></span>
						<span class="sanirma-form__msg text-[12px] font-bold w-full" role="status" aria-live="polite"></span>
					</div>
				</form>
			<?php endforeach; ?>

			<div class="sanirma-tabform__done hidden rounded-2xl border border-moss/30 bg-moss/5 p-10 text-center">
				<span class="mx-auto grid place-items-center w-16 h-16 rounded-full bg-moss/15 text-moss"><?php sanirma_icon( 'check', 'w-8 h-8' ); ?></span>
				<h3 class="mt-5 font-display text-3xl text-cream"><?php echo esc_html( sanirma_opt( 'forms_success_t' ) ); ?></h3>
				<p class="mt-3 text-[13.5px] leading-8 text-sage max-w-md mx-auto">
					<span class="sanirma-tabform__code block mb-2"></span>
					<?php echo esc_html( sanirma_opt( 'forms_success_d' ) ); ?>
				</p>
				<button type="button" class="sanirma-tabform__again mt-6 text-[12.5px] font-black text-gold hover:underline">
					<?php echo esc_html( sanirma_opt( 'forms_reset' ) ); ?>
				</button>
			</div>
		</div>
	</div>
	<?php
}
