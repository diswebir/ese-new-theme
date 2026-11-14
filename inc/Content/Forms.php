<?php
/**
 * Lead forms (تماس / استعلام قیمت / پیش‌فاکتور).
 *
 * Validates every submission server-side (the JavaScript layer is a
 * convenience, never the gate), stores the lead as a private `erfan_request`
 * entry so nothing is ever lost in an email, and notifies the sales inbox.
 *
 * @package ErfanSanat
 */

namespace ErfanSanat\Content;

defined( 'ABSPATH' ) || exit;

/**
 * Form handling.
 */
final class Forms {

	/**
	 * Maximum submissions per IP per window.
	 */
	private const RATE_LIMIT = 5;

	/**
	 * Rate-limit window, in seconds.
	 */
	private const RATE_WINDOW = 900;

	/**
	 * AJAX endpoint: `wp_ajax_erfan_contact`.
	 */
	public static function ajax(): void {
		check_ajax_referer( 'erfan_sanat_ajax', 'nonce' );

		$data   = self::sanitize( wp_unslash( $_POST ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitised per-field below.
		$errors = self::validate( $data );

		if ( $errors ) {
			wp_send_json_error(
				array(
					'message' => __( 'لطفاً خطاهای فرم را اصلاح کنید.', 'erfansanat' ),
					'errors'  => $errors,
				),
				422
			);
		}

		if ( self::is_rate_limited() ) {
			wp_send_json_error(
				array( 'message' => __( 'تعداد درخواست‌های شما زیاد بوده است. کمی بعد تلاش کنید.', 'erfansanat' ) ),
				429
			);
		}

		$lead_id = self::store( $data );

		self::notify( $data, $lead_id );

		wp_send_json_success(
			array(
				'message'  => self::success_message( (string) $data['form_type'] ),
				'leadId'   => $lead_id,
				'redirect' => (string) apply_filters( 'erfan_sanat/forms/redirect', '', $data, $lead_id ),
			)
		);
	}

	/**
	 * Per-field sanitising.
	 *
	 * @param array<string, mixed> $raw Raw request data.
	 * @return array<string, mixed>
	 */
	public static function sanitize( array $raw ): array {
		$province = isset( $raw['province'] ) ? sanitize_text_field( (string) $raw['province'] ) : '';

		return array(
			'form_type'   => isset( $raw['form_type'] ) ? sanitize_key( (string) $raw['form_type'] ) : 'contact',
			'name'        => isset( $raw['name'] ) ? sanitize_text_field( (string) $raw['name'] ) : '',
			'company'     => isset( $raw['company'] ) ? sanitize_text_field( (string) $raw['company'] ) : '',
			'phone'       => isset( $raw['phone'] ) ? sanitize_text_field( (string) $raw['phone'] ) : '',
			'email'       => isset( $raw['email'] ) ? sanitize_email( (string) $raw['email'] ) : '',
			'province'    => $province,
			'city'        => isset( $raw['city'] ) ? sanitize_text_field( (string) $raw['city'] ) : '',
			'quantity'    => isset( $raw['quantity'] ) ? sanitize_text_field( (string) $raw['quantity'] ) : '',
			'message'     => isset( $raw['message'] ) ? trim( wp_kses_post( (string) $raw['message'] ) ) : '',
			'product_id'  => isset( $raw['product_id'] ) ? absint( $raw['product_id'] ) : 0,
			'project_id'  => isset( $raw['project_id'] ) ? absint( $raw['project_id'] ) : 0,
			'items'       => isset( $raw['items'] ) ? sanitize_textarea_field( (string) $raw['items'] ) : '',
			'source'      => isset( $raw['source'] ) ? esc_url_raw( (string) $raw['source'] ) : '',
			'honeypot'    => isset( $raw['erfan_hp'] ) ? (string) $raw['erfan_hp'] : '',
			'elapsed'     => isset( $raw['erfan_ts'] ) ? (int) $raw['erfan_ts'] : 0,
			'consent'     => ! empty( $raw['consent'] ),
		);
	}

	/**
	 * Server-side validation (mirrors the JS rules).
	 *
	 * @param array<string, mixed> $data Sanitised data.
	 * @return array<string, string> Field => message.
	 */
	public static function validate( array $data ): array {
		$errors = array();

		/* Honeypot + submission speed: silently rejected, reported as success. */
		if ( '' !== (string) $data['honeypot'] ) {
			wp_send_json_success( array( 'message' => self::success_message( (string) $data['form_type'] ) ) );
		}

		if ( $data['elapsed'] > 0 && ( time() - (int) $data['elapsed'] ) < 2 ) {
			wp_send_json_error( array( 'message' => __( 'ارسال بسیار سریع بود؛ صفحه را دوباره بارگذاری کنید.', 'erfansanat' ) ), 400 );
		}

		if ( '' !== (string) $data['name'] && mb_strlen( (string) $data['name'] ) < 3 ) {
			$errors['name'] = __( 'نام و نام خانوادگی را کامل وارد کنید.', 'erfansanat' );
		}

		if ( '' === (string) $data['name'] ) {
			$errors['name'] = __( 'نام و نام خانوادگی الزامی است.', 'erfansanat' );
		}

		if ( '' === (string) $data['phone'] ) {
			$errors['phone'] = __( 'شماره تماس الزامی است.', 'erfansanat' );
		} elseif ( ! self::is_phone( (string) $data['phone'] ) ) {
			$errors['phone'] = __( 'شماره تماس معتبر نیست.', 'erfansanat' );
		}

		if ( '' !== (string) $data['email'] && ! is_email( (string) $data['email'] ) ) {
			$errors['email'] = __( 'نشانی ایمیل معتبر نیست.', 'erfansanat' );
		}

		if ( '' !== (string) $data['province'] && ! in_array( (string) $data['province'], erfan_provinces(), true ) ) {
			$errors['province'] = __( 'استان انتخاب‌شده معتبر نیست.', 'erfansanat' );
		}

		if ( 'quote' === (string) $data['form_type'] && '' === (string) $data['province'] ) {
			$errors['province'] = __( 'استان محل پروژه را انتخاب کنید.', 'erfansanat' );
		}

		if ( 'contact' === (string) $data['form_type'] && mb_strlen( wp_strip_all_tags( (string) $data['message'] ) ) < 10 ) {
			$errors['message'] = __( 'متن پیام را کامل‌تر بنویسید.', 'erfansanat' );
		}

		/**
		 * Filters the form validation errors.
		 *
		 * @param array<string, string> $errors Field => message.
		 * @param array<string, mixed>  $data   Sanitised data.
		 */
		return (array) apply_filters( 'erfan_sanat/forms/errors', $errors, $data );
	}

	/**
	 * Iranian mobile/landline validator.
	 *
	 * @param string $phone Raw value.
	 */
	public static function is_phone( string $phone ): bool {
		$digits = preg_replace( '/[^0-9+]/', '', erfan_fa_digits_to_latin( $phone ) ) ?? '';

		return 1 === preg_match( '/^(?:\+98|0098|98|0)?9\d{9}$/', $digits )
			|| 1 === preg_match( '/^0\d{9,10}$/', $digits );
	}

	/**
	 * Persist the lead as a private entry.
	 *
	 * @param array<string, mixed> $data Sanitised data.
	 * @return int Post ID (0 when storage failed).
	 */
	public static function store( array $data ): int {
		$title = sprintf(
			/* translators: 1: form type, 2: sender name. */
			__( '[%1$s] %2$s', 'erfansanat' ),
			self::form_label( (string) $data['form_type'] ),
			(string) $data['name']
		);

		$lines = array();

		foreach ( array( 'name', 'company', 'phone', 'email', 'province', 'city', 'quantity', 'product_id', 'project_id', 'message', 'items' ) as $key ) {
			if ( '' === (string) $data[ $key ] ) {
				continue;
			}

			$lines[] = sprintf( '%s: %s', $key, (string) $data[ $key ] );
		}

		$post_id = wp_insert_post(
			array(
				'post_type'    => 'erfan_request',
				'post_status'  => 'private',
				'post_title'   => $title,
				'post_content' => implode( "\n", $lines ),
				'meta_input'   => array(
					'erfan_form_type'  => (string) $data['form_type'],
					'erfan_name'       => (string) $data['name'],
					'erfan_phone'      => (string) $data['phone'],
					'erfan_email'      => (string) $data['email'],
					'erfan_company'    => (string) $data['company'],
					'erfan_province'   => (string) $data['province'],
					'erfan_product_id' => (int) $data['product_id'],
					'erfan_project_id' => (int) $data['project_id'],
					'erfan_source_url' => (string) $data['source'],
				),
			),
			true
		);

		return is_wp_error( $post_id ) ? 0 : (int) $post_id;
	}

	/**
	 * Notify the sales inbox (and acknowledge the sender).
	 *
	 * @param array<string, mixed> $data    Sanitised data.
	 * @param int                  $lead_id Stored lead ID.
	 */
	public static function notify( array $data, int $lead_id ): void {
		$to = (string) erfan_option( 'lead_email', (string) get_option( 'admin_email' ) );

		$body = array(
			sprintf( /* translators: %s: form label. */ __( 'نوع درخواست: %s', 'erfansanat' ), self::form_label( (string) $data['form_type'] ) ),
			sprintf( __( 'نام: %s', 'erfansanat' ), (string) $data['name'] ),
			sprintf( __( 'تلفن: %s', 'erfansanat' ), (string) $data['phone'] ),
			sprintf( __( 'ایمیل: %s', 'erfansanat' ), (string) $data['email'] ),
			sprintf( __( 'سازمان/شرکت: %s', 'erfansanat' ), (string) $data['company'] ),
			sprintf( __( 'استان: %s', 'erfansanat' ), (string) $data['province'] ),
			sprintf( __( 'محصول مرتبط: %s', 'erfansanat' ), $data['product_id'] > 0 ? (string) get_the_title( (int) $data['product_id'] ) : '—' ),
			sprintf( __( 'متراژ/تعداد: %s', 'erfansanat' ), (string) $data['quantity'] ),
			'',
			wp_strip_all_tags( (string) $data['items'] ),
			wp_strip_all_tags( (string) $data['message'] ),
			'',
			sprintf( __( 'صفحهٔ ارسال: %s', 'erfansanat' ), (string) $data['source'] ),
		);

		$headers = array( 'Content-Type: text/plain; charset=UTF-8' );

		if ( '' !== (string) $data['email'] && is_email( (string) $data['email'] ) ) {
			$headers[] = sprintf( 'Reply-To: %s <%s>', (string) $data['name'], (string) $data['email'] );
		}

		wp_mail(
			$to,
			sprintf(
				/* translators: %s: site name. */
				__( '[%s] درخواست جدید از وب‌سایت', 'erfansanat' ),
				get_bloginfo( 'name' )
			),
			implode( "\n", $body ),
			$headers
		);

		/* Auto-acknowledgement to the visitor. */
		if ( '' !== (string) $data['email'] && is_email( (string) $data['email'] ) ) {
			wp_mail(
				(string) $data['email'],
				sprintf(
					/* translators: %s: site name. */
					__( 'دریافت درخواست شما — %s', 'erfansanat' ),
					get_bloginfo( 'name' )
				),
				sprintf(
					/* translators: 1: sender name, 2: site name, 3: phone. */
					__( "%1\$s گرامی،\n\nدرخواست شما در %2\$s ثبت شد و کارشناسان ما در اسرع وقت با شما تماس می‌گیرند.\nشمارهٔ تماس دفتر: %3\$s\n\nبا تشکر", 'erfansanat' ),
					(string) $data['name'],
					(string) get_bloginfo( 'name' ),
					(string) erfan_company( 'phone' )
				),
				$headers
			);
		}

		/**
		 * Fires after a lead has been stored and notified.
		 *
		 * @param array<string, mixed> $data    Sanitised data.
		 * @param int                  $lead_id Stored lead ID.
		 */
		do_action( 'erfan_sanat/forms/submitted', $data, $lead_id );
	}

	/**
	 * Per-IP rate limit.
	 */
	private static function is_rate_limited(): bool {
		$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
		$key = 'erfan_form_' . md5( $ip );

		$count = (int) get_transient( $key );

		if ( $count >= self::RATE_LIMIT ) {
			return true;
		}

		set_transient( $key, $count + 1, self::RATE_WINDOW );

		return false;
	}

	/**
	 * Success copy per form type.
	 *
	 * @param string $type Form type.
	 */
	public static function success_message( string $type ): string {
		if ( 'quote' === $type ) {
			return __( 'درخواست پیش‌فاکتور شما ثبت شد. کارشناسان فروش حداکثر تا یک روز کاری تماس می‌گیرند.', 'erfansanat' );
		}

		return __( 'پیام شما دریافت شد. در اولین فرصت پاسخ می‌دهیم.', 'erfansanat' );
	}

	/**
	 * Human label for a form type.
	 *
	 * @param string $type Form type.
	 */
	public static function form_label( string $type ): string {
		return match ( $type ) {
			'quote'   => __( 'استعلام قیمت / پیش‌فاکتور', 'erfansanat' ),
			'product' => __( 'استعلام محصول', 'erfansanat' ),
			default   => __( 'تماس با ما', 'erfansanat' ),
		};
	}
}
