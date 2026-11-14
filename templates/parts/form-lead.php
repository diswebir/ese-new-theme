<?php
/**
 * Lead form: تماس، استعلام قیمت و پیش‌فاکتور.
 *
 * Server-rendered, progressively enhanced by `assets/js/modules/forms.js`.
 * Every field is validated again on the server.
 *
 * @package ErfanSanat
 *
 * @var string $type       `contact`, `quote` or `newsletter`.
 * @var string $title
 * @var string $subtitle
 * @var string $button
 * @var int    $product_id
 * @var int    $project_id
 * @var bool   $compact
 * @var string $class
 */

defined( 'ABSPATH' ) || exit;

/* `$args` is provided by `get_template_part()`; `View::render()` extracts the same keys. */
$args = (array) ( $args ?? array() );

$type       = in_array( (string) ( $type ?? 'quote' ), array( 'contact', 'quote', 'newsletter' ), true ) ? (string) $type : 'quote';
$title = (string) ( $title ?? $args['title'] ?? __( 'استعلام قیمت و پیش‌فاکتور', 'erfansanat' ) );
$subtitle = (string) ( $subtitle ?? $args['subtitle'] ?? __( 'اطلاعات پروژه را ثبت کنید؛ کارشناسان ما قیمت و زمان تحویل را اعلام می‌کنند.', 'erfansanat' ) );
$button = (string) ( $button ?? $args['button'] ?? '' );
$product_id = (int) ( $product_id ?? $args['product_id'] ?? 0 );
$project_id = (int) ( $project_id ?? $args['project_id'] ?? 0 );
$compact = (bool) ( $compact ?? $args['compact'] ?? false );
$class = (string) ( $class ?? $args['class'] ?? '' );

$form_id = 'erfan-form-' . wp_unique_id();

if ( '' === $button ) {
	$button = 'newsletter' === $type
		? __( 'عضویت در خبرنامه', 'erfansanat' )
		: __( 'ثبت درخواست و دریافت مشاوره', 'erfansanat' );
}
?>
<div class="lead-form <?php echo esc_attr( $class ); ?>" id="<?php echo esc_attr( $form_id ); ?>">
	<?php if ( '' !== $title || '' !== $subtitle ) : ?>
		<div class="lead-form__head mb-6">
			<?php if ( '' !== $title ) : ?>
				<h3 class="h4"><?php echo esc_html( $title ); ?></h3>
			<?php endif; ?>

			<?php if ( '' !== $subtitle ) : ?>
				<p class="text-sm text-content-muted mt-2"><?php echo esc_html( $subtitle ); ?></p>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<form
		class="form-grid<?php echo $compact ? ' form-grid--compact' : ''; ?>"
		method="post"
		action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>"
		data-ajax-form
		data-form-type="<?php echo esc_attr( $type ); ?>"
		novalidate
	>
		<input type="hidden" name="action" value="erfan_contact">
		<input type="hidden" name="form_type" value="<?php echo esc_attr( $type ); ?>">
		<input type="hidden" name="source_url" value="<?php echo esc_url( home_url( add_query_arg( array() ) ) ); ?>">
		<input type="hidden" name="erfan_ts" value="<?php echo esc_attr( (string) time() ); ?>">

		<?php if ( $product_id > 0 ) : ?>
			<input type="hidden" name="product_id" value="<?php echo esc_attr( (string) $product_id ); ?>">
		<?php endif; ?>

		<?php if ( $project_id > 0 ) : ?>
			<input type="hidden" name="project_id" value="<?php echo esc_attr( (string) $project_id ); ?>">
		<?php endif; ?>

		<div class="form-grid__full sr-only" aria-hidden="true">
			<label for="<?php echo esc_attr( $form_id ); ?>-hp"><?php esc_html_e( 'این فیلد را خالی بگذارید', 'erfansanat' ); ?></label>
			<input type="text" id="<?php echo esc_attr( $form_id ); ?>-hp" name="erfan_hp" value="" tabindex="-1" autocomplete="off">
		</div>

		<?php if ( 'newsletter' === $type ) : ?>
			<div class="field form-grid__full">
				<label class="field__label" for="<?php echo esc_attr( $form_id ); ?>-email"><?php esc_html_e( 'نشانی ایمیل', 'erfansanat' ); ?> <span class="required">*</span></label>
				<input class="field__control" type="email" id="<?php echo esc_attr( $form_id ); ?>-email" name="email" required dir="ltr">
				<span class="field__error" data-field-error hidden></span>
			</div>
		<?php else : ?>
			<div class="field">
				<label class="field__label" for="<?php echo esc_attr( $form_id ); ?>-name"><?php esc_html_e( 'نام و نام خانوادگی', 'erfansanat' ); ?> <span class="required">*</span></label>
				<input class="field__control" type="text" id="<?php echo esc_attr( $form_id ); ?>-name" name="name" autocomplete="name" required>
				<span class="field__error" data-field-error hidden></span>
			</div>

			<div class="field">
				<label class="field__label" for="<?php echo esc_attr( $form_id ); ?>-phone"><?php esc_html_e( 'شمارهٔ تماس', 'erfansanat' ); ?> <span class="required">*</span></label>
				<input class="field__control" type="tel" id="<?php echo esc_attr( $form_id ); ?>-phone" name="phone" inputmode="tel" autocomplete="tel" dir="ltr" required>
				<span class="field__error" data-field-error hidden></span>
			</div>

			<div class="field">
				<label class="field__label" for="<?php echo esc_attr( $form_id ); ?>-company"><?php esc_html_e( 'سازمان / شرکت', 'erfansanat' ); ?></label>
				<input class="field__control" type="text" id="<?php echo esc_attr( $form_id ); ?>-company" name="company" autocomplete="organization">
				<span class="field__error" data-field-error hidden></span>
			</div>

			<?php if ( 'quote' === $type ) : ?>
				<div class="field">
					<?php
					erfan_province_select(
						'province',
						'',
						__( 'استان محل پروژه', 'erfansanat' ),
						true
					);
					?>
					<span class="field__error" data-field-error hidden></span>
				</div>

				<div class="field form-grid__full">
					<label class="field__label" for="<?php echo esc_attr( $form_id ); ?>-items"><?php esc_html_e( 'تعداد / متراژ تقریبی', 'erfansanat' ); ?></label>
					<input class="field__control" type="text" id="<?php echo esc_attr( $form_id ); ?>-items" name="items" placeholder="<?php esc_attr_e( 'مثال: ۱۲۰ متر ریسه بلوطی', 'erfansanat' ); ?>">
				</div>
			<?php else : ?>
				<div class="field form-grid__full">
					<label class="field__label" for="<?php echo esc_attr( $form_id ); ?>-email"><?php esc_html_e( 'نشانی ایمیل', 'erfansanat' ); ?></label>
					<input class="field__control" type="email" id="<?php echo esc_attr( $form_id ); ?>-email" name="email" dir="ltr">
					<span class="field__error" data-field-error hidden></span>
				</div>
			<?php endif; ?>

			<div class="field form-grid__full">
				<label class="field__label" for="<?php echo esc_attr( $form_id ); ?>-message"><?php echo 'quote' === $type ? esc_html__( 'توضیحات پروژه', 'erfansanat' ) : esc_html__( 'متن پیام', 'erfansanat' ); ?></label>
				<textarea class="field__control" id="<?php echo esc_attr( $form_id ); ?>-message" name="message" rows="5"<?php echo 'quote' === $type ? '' : ' required'; ?>></textarea>
				<span class="field__error" data-field-error hidden></span>
			</div>
		<?php endif; ?>

		<?php if ( 'newsletter' !== $type ) : ?>
			<label class="checkbox-row form-grid__full">
				<input type="checkbox" name="consent" value="1" required>
				<span><?php esc_html_e( 'با ثبت این فرم، با تماس کارشناسان عرفان صنعت موافقم.', 'erfansanat' ); ?></span>
			</label>
		<?php endif; ?>

		<div class="form-grid__full flex flex-wrap items-center gap-4">
			<button type="submit" class="btn btn--accent btn--lg">
				<?php echo erfan_icon( 'file', array( 'size' => 18 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span><?php echo esc_html( $button ); ?></span>
			</button>

			<?php get_template_part( 'templates/parts/phone-button', null, array( 'style' => 'btn--outline' ) ); ?>
		</div>

		<p class="form-grid__full form-feedback" data-form-feedback role="status" aria-live="polite" hidden></p>

		<p class="form-grid__full form-note text-xs text-content-muted">
			<?php esc_html_e( 'اطلاعات شما محرمانه می‌ماند و تنها برای پاسخ به همین درخواست استفاده می‌شود.', 'erfansanat' ); ?>
		</p>
	</form>
</div>
