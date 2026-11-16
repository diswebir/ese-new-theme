<?php
/**
 * Contact / consultation form handling.
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

/**
 * AJAX handler for the consultation form.
 *
 * @return void
 */
function sanirma_handle_form() {
	sanirma_ajax_capture_output();
	if ( ! check_ajax_referer( 'sanirma_form', 'nonce', false ) ) {
		sanirma_send_json_error( array( 'message' => 'نشست شما منقضی شده است؛ صفحه را تازه‌سازی کنید.' ) );
	}

	$name    = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
	$phone   = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
	$email_raw = isset( $_POST['email'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['email'] ) ) ) : '';
	$email     = $email_raw ? sanitize_email( $email_raw ) : '';
	$subject = isset( $_POST['subject'] ) ? sanitize_text_field( wp_unslash( $_POST['subject'] ) ) : '';
	$city    = isset( $_POST['city'] ) ? sanitize_text_field( wp_unslash( $_POST['city'] ) ) : '';
	$message = isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '';
	/* Legacy name kept in $known; the check itself moved to the autofill-proof snr_hp. */
	$honey   = isset( $_POST['snr_hp'] ) ? sanitize_text_field( wp_unslash( $_POST['snr_hp'] ) ) : '';
	$source  = isset( $_POST['source'] ) ? esc_url_raw( wp_unslash( $_POST['source'] ) ) : '';
	$req_type = isset( $_POST['subject_tab'] ) ? sanitize_text_field( wp_unslash( $_POST['subject_tab'] ) ) : '';

	/* Any extra fields defined by the admin in the form builder. */
	$extra_lines = array();
	$known       = array( 'action', 'nonce', 'name', 'phone', 'email', 'subject', 'city', 'message', 'website', 'snr_hp', 'source', 'subject_tab' );
	foreach ( (array) $_POST as $key => $value ) { // phpcs:ignore WordPress.Security.NonceVerification
		if ( in_array( $key, $known, true ) || is_array( $value ) ) {
			continue;
		}
		$clean = sanitize_text_field( wp_unslash( $value ) );
		if ( '' === trim( $clean ) ) {
			continue;
		}
		$extra_lines[] = $key . ': ' . $clean;
	}

	if ( $honey ) {
		sanirma_send_json_error( array( 'message' => sanirma_opt( 'form_error' ) ) );
	}

	$errors = array();
	if ( '' === trim( $name ) ) {
		$errors['name'] = 'نام را وارد کنید.';
	}
	$digits = preg_replace( '/\D+/', '', sanirma_to_latin_digits( $phone ) );
	if ( strlen( $digits ) < 8 && 'خبرنامه' !== $phone ) {
		$errors['phone'] = 'شماره تماس معتبر نیست.';
	}
	if ( '' !== $email_raw && ( ! $email || ! is_email( $email ) ) ) {
		$errors['email'] = 'ایمیل معتبر نیست.';
	}

	if ( $errors ) {
		sanirma_send_json_error(
			array(
				'message' => 'لطفاً خطاهای فرم را برطرف کنید.',
				'fields'  => $errors,
			)
		);
	}

	/* Flood protection: per visitor (IP + browser session), never for logged-in
	   editors, window configurable from the panel. Visitors behind one office
	   NAT no longer block each other. */
	$window = max( 0, (int) sanirma_opt( 'form_throttle', 20 ) );
	if ( $window && ! current_user_can( 'edit_posts' ) ) {
		$ip     = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'anon';
		$visitor = isset( $_COOKIE['sanirma_v'] ) ? sanitize_key( wp_unslash( $_COOKIE['sanirma_v'] ) ) : '';
		if ( ! $visitor ) {
			$visitor = wp_generate_password( 12, false );
			setcookie( 'sanirma_v', $visitor, time() + DAY_IN_SECONDS, COOKIEPATH ? COOKIEPATH : '/', COOKIE_DOMAIN, is_ssl(), true );
		}
		$key = 'sanirma_lead_' . md5( $ip . '|' . $visitor );
		if ( get_transient( $key ) ) {
			sanirma_send_json_error(
				array(
					'message' => sprintf( 'لطفاً %s ثانیه صبر کنید و دوباره تلاش کنید.', sanirma_num( $window ) ),
				)
			);
		}
		set_transient( $key, 1, $window );
	}

	$body = sprintf(
		"نوع درخواست: %s\nنام: %s\nتلفن: %s\nایمیل: %s\nموضوع: %s\nشهر: %s\nصفحه: %s\n%s\nپیام:\n%s",
		$req_type ? $req_type : 'فرم تماس',
		$name,
		$phone,
		$email,
		$subject,
		$city,
		$source,
		$extra_lines ? "\nاطلاعات تکمیلی:\n" . implode( "\n", $extra_lines ) . "\n" : '',
		$message
	);

	/* Structured payload for a clean admin view. */
	$data = array();
	$labels = array(
		'name'    => 'نام',
		'phone'   => 'تلفن',
		'email'   => 'ایمیل',
		'subject' => 'موضوع',
		'city'    => 'شهر / محل پروژه',
	);
	foreach ( $labels as $key => $label ) {
		$value = ${$key};
		if ( '' !== trim( (string) $value ) ) {
			$data[ $label ] = $value;
		}
	}
	foreach ( $extra_lines as $line ) {
		$parts = array_map( 'trim', explode( ':', $line, 2 ) );
		if ( 2 === count( $parts ) && '' !== $parts[1] ) {
			$data[ sanirma_form_field_label( $parts[0] ) ] = $parts[1];
		}
	}

	$lead_id = 0;
	if ( sanirma_is_on( 'form_store' ) ) {
		$lead_id = wp_insert_post(
			array(
				'post_type'    => 'sanirma_lead',
				'post_title'   => $name . ' — ' . $phone,
				'post_content' => $body,
				'post_status'  => 'publish',
			)
		);
		if ( $lead_id && ! is_wp_error( $lead_id ) ) {
			update_post_meta( $lead_id, '_sanirma_lead_phone', $phone );
			update_post_meta( $lead_id, '_sanirma_lead_email', $email );
			update_post_meta( $lead_id, '_sanirma_lead_subject', $subject );
			update_post_meta( $lead_id, '_sanirma_lead_city', $city );
			update_post_meta( $lead_id, '_sanirma_lead_source', $source );
			update_post_meta( $lead_id, '_sanirma_lead_status', 'new' );
			update_post_meta( $lead_id, '_sanirma_lead_data', wp_json_encode( $data, JSON_UNESCAPED_UNICODE ) );
			update_post_meta( $lead_id, '_sanirma_lead_message', $message );
			update_post_meta( $lead_id, '_sanirma_lead_type', $req_type );
			update_post_meta( $lead_id, '_sanirma_lead_kind', sanirma_lead_kind_from_type( $req_type ) );
			if ( $req_type ) {
				update_post_meta( $lead_id, '_sanirma_lead_subject', $req_type . ( $subject ? ' — ' . $subject : '' ) );
			}
		}
	}

	$payload = array(
		'message' => sanirma_opt( 'form_success' ),
		'code'    => sanirma_is_on( 'forms_code' ) ? sanirma_tracking_code() : '',
	);

	if ( sanirma_is_on( 'form_email' ) ) {
		$to = sanirma_opt( 'form_to' );
		if ( ! $to || ! is_email( $to ) ) {
			$to = get_option( 'admin_email' );
		}
		/* Answer the client FIRST, then mail. A hung host SMTP must never turn
		   a stored lead into a client-side «ارسال انجام نشد». */
		sanirma_send_json_success_after_response(
			$payload,
			function () use ( $to, $name, $body ) {
				wp_mail(
					$to,
					'درخواست جدید از سایت — ' . $name,
					$body,
					array( 'Content-Type: text/plain; charset=UTF-8' )
				);
			}
		);
	}

	sanirma_send_json_success( $payload );
}
add_action( 'wp_ajax_sanirma_form', 'sanirma_handle_form' );
add_action( 'wp_ajax_nopriv_sanirma_form', 'sanirma_handle_form' );

/**
 * Human label for a form field name (uses the admin form builder when set).
 *
 * @param string $name Field name.
 * @return string
 */
function sanirma_form_field_label( $name ) {
	static $map = null;
	if ( null === $map ) {
		$map  = array();
		$rows = sanirma_rows( 'form_fields' );
		if ( ! $rows && function_exists( 'sanirma_default_form_fields' ) ) {
			$rows = sanirma_default_form_fields();
		}
		foreach ( $rows as $row ) {
			$key = sanirma_row( $row, 'name' );
			if ( $key ) {
				$map[ $key ] = sanirma_row( $row, 'label', $key );
			}
		}
	}
	return isset( $map[ $name ] ) ? $map[ $name ] : $name;
}

/**
 * Convert Persian/Arabic digits to latin so validation works.
 *
 * @param string $value Value.
 * @return string
 */
function sanirma_to_latin_digits( $value ) {
	$fa = array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' );
	$ar = array( '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩' );
	$en = array( '0', '1', '2', '3', '4', '5', '6', '7', '8', '9' );
	return str_replace( array_merge( $fa, $ar ), array_merge( $en, $en ), (string) $value );
}

/**
 * Render the consultation form.
 *
 * @param array $args Args.
 * @return void
 */
function sanirma_render_form( $args = array() ) {
	$a = wp_parse_args(
		$args,
		array(
			'title'    => sanirma_opt( 'form_title' ),
			'light'    => false,
			'compact'  => false,
			'req_type' => '',
			'note'     => '',
		)
	);

	$subjects = $a['compact'] ? array() : sanirma_rows( 'form_subjects' );
	$input    = 'mt-2 w-full rounded-xl bg-night-950/70 border border-cream/10 px-4 py-3 text-sm text-cream outline-none focus:border-solar transition-colors';
	?>
	<form class="sanirma-form rounded-2xl border border-cream/10 bg-night-800/70 <?php echo esc_attr( $a['compact'] ? 'p-5' : 'p-6 md:p-8' ); ?>" novalidate>
		<?php if ( $a['title'] ) : ?>
			<h2 class="font-display <?php echo esc_attr( $a['compact'] ? 'text-xl' : 'text-2xl' ); ?> text-cream"><?php echo esc_html( $a['title'] ); ?></h2>
		<?php endif; ?>

		<?php if ( $a['req_type'] ) : ?>
			<input type="hidden" name="subject_tab" value="<?php echo esc_attr( $a['req_type'] ); ?>" />
		<?php endif; ?>

		<div class="mt-5 grid <?php echo esc_attr( $a['compact'] ? '' : 'sm:grid-cols-2' ); ?> gap-4">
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
			<?php if ( ! $a['compact'] ) : ?>
				<label class="block">
					<span class="text-[12px] font-bold text-sage">ایمیل</span>
					<input type="email" name="email" autocomplete="email" dir="ltr" class="<?php echo esc_attr( $input ); ?> text-right" />
					<span class="sanirma-form__field-error text-[11px] text-red-400 mt-1 block" data-for="email"></span>
				</label>
			<?php endif; ?>
			<label class="block">
				<span class="text-[12px] font-bold text-sage">شهر / محل پروژه</span>
				<input type="text" name="city" class="<?php echo esc_attr( $input ); ?>" />
			</label>
			<?php if ( $subjects ) : ?>
				<label class="block sm:col-span-2">
					<span class="text-[12px] font-bold text-sage">موضوع درخواست</span>
					<select name="subject" class="<?php echo esc_attr( $input ); ?>">
						<?php foreach ( $subjects as $subject ) : ?>
							<option value="<?php echo esc_attr( sanirma_row( $subject, 'text' ) ); ?>"><?php echo esc_html( sanirma_row( $subject, 'text' ) ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
			<?php endif; ?>
			<label class="block sm:col-span-2">
				<span class="text-[12px] font-bold text-sage">توضیحات</span>
				<textarea name="message" rows="4" class="<?php echo esc_attr( $input ); ?>"></textarea>
			</label>
		</div>

		<input type="text" name="snr_hp" class="sanirma-hp hidden" tabindex="-1" autocomplete="off" readonly aria-hidden="true" aria-label="این فیلد را خالی بگذارید" />
		<input type="hidden" name="source" value="<?php echo esc_url( home_url( add_query_arg( array() ) ) ); ?>" />

		<div class="mt-6 flex flex-wrap items-center gap-4">
			<button type="submit" class="sanirma-btn inline-flex items-center gap-2 rounded-full bg-solar text-night-950 px-6 py-3 text-sm font-black hover:bg-gold transition-colors disabled:opacity-60">
				<?php echo esc_html( sanirma_opt( 'form_btn' ) ); ?>
				<?php sanirma_icon( 'arrow', 'w-4 h-4' ); ?>
			</button>
			<span class="sanirma-form__msg text-[12px] font-bold" role="status" aria-live="polite"></span>
		</div>

		<?php if ( $a['note'] ) : ?>
			<p class="mt-4 text-[11px] text-sage leading-6"><?php echo esc_html( $a['note'] ); ?></p>
		<?php endif; ?>

		<?php if ( ! $a['compact'] && sanirma_opt( 'form_consent' ) ) : ?>
			<p class="mt-4 text-[11px] text-sage"><?php echo esc_html( sanirma_opt( 'form_consent' ) ); ?></p>
		<?php endif; ?>
	</form>
	<?php
}
