<?php
/**
 * Site-wide SEO audit screen.
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the audit page.
 *
 * @return void
 */
function sanirma_seo_audit_menu() {
	add_submenu_page(
		'sanirma',
		'بررسی سئو',
		'بررسی سئو',
		'manage_options',
		'sanirma-seo-audit',
		'sanirma_seo_audit_page'
	);
}
add_action( 'admin_menu', 'sanirma_seo_audit_menu', 20 );

/**
 * Global (site level) SEO checks.
 *
 * @return array
 */
function sanirma_seo_site_checks() {
	$checks = array();

	$checks[] = array(
		'title'  => 'موتور سئوی قالب',
		'status' => sanirma_seo_enabled() ? 'ok' : 'warn',
		'desc'   => sanirma_seo_plugin_active()
			? 'یک افزونه سئو فعال است؛ قالب تگ‌های خود را غیرفعال کرده تا تکراری نشوند.'
			: ( sanirma_is_on( 'seo_enable' ) ? 'تگ‌های عنوان، توضیحات، کنونیکال و اسکیما توسط قالب تولید می‌شوند.' : 'موتور سئوی قالب خاموش است.' ),
		'action' => sanirma_is_on( 'seo_enable' ) ? null : array( 'روشن کردن', admin_url( 'admin.php?page=sanirma&tab=seo' ) ),
	);

	$permalink = get_option( 'permalink_structure' );
	$checks[] = array(
		'title'  => 'ساختار پیوند یکتا',
		'status' => $permalink ? 'ok' : 'error',
		'desc'   => $permalink ? 'پیوندها خوانا و مناسب سئو هستند: ' . esc_html( $permalink ) : 'ساختار «ساده» برای سئو مناسب نیست.',
		'action' => $permalink ? null : array( 'اصلاح', admin_url( 'options-permalink.php' ) ),
	);

	$blog_public = (int) get_option( 'blog_public' );
	$checks[] = array(
		'title'  => 'دیده‌شدن توسط موتورهای جستجو',
		'status' => $blog_public ? 'ok' : 'error',
		'desc'   => $blog_public ? 'موتورهای جستجو اجازه ایندکس دارند.' : 'گزینه «از موتورهای جستجو بخواه سایت را ایندکس نکنند» فعال است!',
		'action' => $blog_public ? null : array( 'اصلاح', admin_url( 'options-reading.php' ) ),
	);

	$https = 0 === strpos( home_url(), 'https' );
	$checks[] = array(
		'title'  => 'گواهی SSL',
		'status' => $https ? 'ok' : 'warn',
		'desc'   => $https ? 'سایت روی HTTPS اجرا می‌شود.' : 'سایت روی HTTP است؛ گوگل HTTPS را ترجیح می‌دهد.',
	);

	$sitemap = sanirma_is_on( 'seo_sitemap' );
	$checks[] = array(
		'title'  => 'نقشه سایت XML',
		'status' => $sitemap ? 'ok' : 'warn',
		'desc'   => $sitemap ? 'نقشه سایت فعال است: ' . home_url( '/wp-sitemap.xml' ) : 'نقشه سایت غیرفعال است.',
		'action' => $sitemap ? array( 'مشاهده', home_url( '/wp-sitemap.xml' ) ) : array( 'فعال‌سازی', admin_url( 'admin.php?page=sanirma&tab=seo' ) ),
	);

	$desc = sanirma_opt( 'seo_desc' );
	$len  = $desc ? mb_strlen( $desc ) : 0;
	$checks[] = array(
		'title'  => 'توضیحات متا صفحه اصلی',
		'status' => ( $len >= 70 && $len <= 170 ) ? 'ok' : ( $len ? 'warn' : 'error' ),
		'desc'   => $len ? 'طول فعلی: ' . number_format_i18n( $len ) . ' کاراکتر (بازه مناسب ۷۰ تا ۱۶۰).' : 'توضیحات متا تنظیم نشده است.',
		'action' => array( 'ویرایش', admin_url( 'admin.php?page=sanirma&tab=seo' ) ),
	);

	$checks[] = array(
		'title'  => 'تصویر اشتراک‌گذاری',
		'status' => sanirma_opt( 'seo_og_image' ) ? 'ok' : 'warn',
		'desc'   => sanirma_opt( 'seo_og_image' ) ? 'تصویر پیش‌فرض برای شبکه‌های اجتماعی تنظیم شده است.' : 'تصویر پیش‌فرض اشتراک‌گذاری تعیین نشده؛ لینک سایت در پیام‌رسان‌ها بدون تصویر دیده می‌شود.',
	);

	$checks[] = array(
		'title'  => 'اسکیمای کسب‌وکار محلی',
		'status' => ( sanirma_is_on( 'seo_local' ) && sanirma_opt( 'seo_lat' ) && sanirma_opt( 'seo_lng' ) ) ? 'ok' : 'warn',
		'desc'   => sanirma_is_on( 'seo_local' )
			? ( sanirma_opt( 'seo_lat' ) ? 'اطلاعات مکانی کامل است.' : 'مختصات جغرافیایی وارد نشده است.' )
			: 'اسکیمای کسب‌وکار محلی خاموش است.',
		'action' => array( 'تنظیم', admin_url( 'admin.php?page=sanirma&tab=seo' ) ),
	);

	$checks[] = array(
		'title'  => 'ابزار وبمستر',
		'status' => sanirma_opt( 'seo_verify_google' ) ? 'ok' : 'warn',
		'desc'   => sanirma_opt( 'seo_verify_google' ) ? 'کد تأیید گوگل سرچ کنسول ثبت شده است.' : 'سایت را در گوگل سرچ کنسول ثبت و کد تأیید را وارد کنید.',
	);

	/* Images in the media library without alt text. */
	$no_alt = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_mime_type' => 'image',
			'posts_per_page' => 100,
			'fields'         => 'ids',
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery
				'relation' => 'OR',
				array( 'key' => '_wp_attachment_image_alt', 'compare' => 'NOT EXISTS' ),
				array( 'key' => '_wp_attachment_image_alt', 'value' => '', 'compare' => '=' ),
			),
		)
	);
	$checks[] = array(
		'title'  => 'متن جایگزین تصاویر (alt)',
		'status' => $no_alt ? 'warn' : 'ok',
		'desc'   => $no_alt
			? number_format_i18n( count( $no_alt ) ) . ' تصویر بدون متن جایگزین در کتابخانه رسانه وجود دارد.'
			: 'همه تصاویر متن جایگزین دارند.',
		'action' => $no_alt ? array( 'مدیریت رسانه', admin_url( 'upload.php' ) ) : null,
	);

	if ( sanirma_is_on( 'perf_no_external' ) ) {
		$external = sanirma_seo_external_assets();
		$checks[] = array(
			'title'  => 'منابع خارجی',
			'status' => $external ? 'warn' : 'ok',
			'desc'   => $external
				? 'این آدرس‌های خارجی در صفحه اصلی بارگذاری می‌شوند: ' . esc_html( implode( '، ', array_slice( $external, 0, 4 ) ) )
				: 'هیچ فایل یا فونتی از دامنه خارجی بارگذاری نمی‌شود؛ سرعت و حریم خصوصی حفظ شده است.',
		);
	}

	return $checks;
}

/**
 * The audit screen.
 *
 * @return void
 */
function sanirma_seo_audit_page() {
	$checks = sanirma_seo_site_checks();
	$ok     = count( array_filter( $checks, function ( $c ) { return 'ok' === $c['status']; } ) );
	$total  = count( $checks );
	$health = $total ? round( ( $ok / $total ) * 100 ) : 0;

	/* Content scores. */
	$posts = get_posts(
		array(
			'post_type'      => sanirma_seo_post_types(),
			'posts_per_page' => 60,
			'post_status'    => 'publish',
			'orderby'        => 'modified',
		)
	);

	$scored = array();
	foreach ( $posts as $post ) {
		$score    = sanirma_seo_score( $post->ID );
		$scored[] = array( 'post' => $post, 'score' => $score['score'], 'issues' => $score['issues'] );
	}
	usort( $scored, function ( $a, $b ) { return $a['score'] <=> $b['score']; } );
	$average = $scored ? round( array_sum( wp_list_pluck( $scored, 'score' ) ) / count( $scored ) ) : 0;
	?>
	<div class="wrap snr-wrap" dir="rtl">
		<div class="snr-topbar">
			<div class="snr-topbar__brand">
				<span class="snr-topbar__logo"><?php sanirma_icon( 'target', 'snr-svg' ); ?></span>
				<div>
					<h1>بررسی سئوی سایت</h1>
					<p>وضعیت فنی سایت و امتیاز سئوی تک‌تک مطالب</p>
				</div>
			</div>
			<div class="snr-topbar__actions">
				<a class="snr-btn snr-btn--ghost" href="<?php echo esc_url( admin_url( 'admin.php?page=sanirma&tab=seo' ) ); ?>">تنظیمات سئو</a>
			</div>
		</div>

		<div class="snr-cards">
			<div class="snr-card">
				<span class="snr-card__num"><?php echo esc_html( number_format_i18n( $health ) ); ?>٪</span>
				<span class="snr-card__label">سلامت فنی سئو</span>
			</div>
			<div class="snr-card">
				<span class="snr-card__num"><?php echo esc_html( number_format_i18n( $average ) ); ?></span>
				<span class="snr-card__label">میانگین امتیاز محتوا</span>
			</div>
			<div class="snr-card">
				<span class="snr-card__num"><?php echo esc_html( number_format_i18n( count( $scored ) ) ); ?></span>
				<span class="snr-card__label">مطلب بررسی‌شده</span>
			</div>
			<div class="snr-card">
				<span class="snr-card__num"><?php echo esc_html( number_format_i18n( count( array_filter( $scored, function ( $s ) { return $s['score'] < 60; } ) ) ) ); ?></span>
				<span class="snr-card__label">نیازمند بهبود</span>
			</div>
		</div>

		<div class="snr-panel">
			<div class="snr-panel__head snr-panel__head--static"><h3>بررسی فنی سایت</h3></div>
			<div class="snr-panel__body">
				<ul class="snr-health">
					<?php foreach ( $checks as $check ) : ?>
						<li class="snr-health__item is-<?php echo esc_attr( $check['status'] ); ?>">
							<span class="dashicons <?php echo 'ok' === $check['status'] ? 'dashicons-yes-alt' : ( 'warn' === $check['status'] ? 'dashicons-warning' : 'dashicons-dismiss' ); ?>"></span>
							<span class="snr-health__text">
								<strong><?php echo esc_html( $check['title'] ); ?></strong>
								<em><?php echo esc_html( $check['desc'] ); ?></em>
							</span>
							<?php if ( ! empty( $check['action'] ) ) : ?>
								<a class="snr-btn snr-btn--ghost" style="padding:5px 12px;font-size:12px" href="<?php echo esc_url( $check['action'][1] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $check['action'][0] ); ?></a>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
		</div>

		<div class="snr-panel">
			<div class="snr-panel__head snr-panel__head--static"><h3>امتیاز سئوی مطالب (کم‌امتیازترین‌ها در بالا)</h3></div>
			<div class="snr-panel__body">
				<table class="snr-table">
					<thead>
						<tr><th>عنوان</th><th>نوع</th><th>امتیاز</th><th>مشکلات</th><th></th></tr>
					</thead>
					<tbody>
						<?php foreach ( array_slice( $scored, 0, 30 ) as $row ) : ?>
							<?php
							$color = $row['score'] >= 80 ? '#2f9e6a' : ( $row['score'] >= 50 ? '#d98b0b' : '#c0392b' );
							$type  = get_post_type_object( $row['post']->post_type );
							?>
							<tr>
								<td><strong><?php echo esc_html( wp_trim_words( $row['post']->post_title, 8 ) ); ?></strong></td>
								<td><?php echo esc_html( $type ? $type->labels->singular_name : '' ); ?></td>
								<td><span style="display:inline-block;min-width:40px;text-align:center;padding:3px 8px;border-radius:999px;background:<?php echo esc_attr( $color ); ?>1a;color:<?php echo esc_attr( $color ); ?>;font-weight:700"><?php echo esc_html( number_format_i18n( $row['score'] ) ); ?></span></td>
								<td style="color:#6b7280;font-size:11.5px"><?php echo esc_html( implode( '، ', $row['issues'] ) ); ?></td>
								<td><a class="snr-btn snr-btn--ghost" style="padding:4px 10px;font-size:11.5px" href="<?php echo esc_url( get_edit_post_link( $row['post']->ID ) ); ?>">ویرایش</a></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>
	</div>
	<?php
}

/**
 * Collect external (cross-domain) assets referenced by the front page.
 *
 * @return array
 */
function sanirma_seo_external_assets() {
	$response = wp_remote_get( home_url( '/' ), array( 'timeout' => 8, 'sslverify' => false ) );
	if ( is_wp_error( $response ) ) {
		return array();
	}
	$html = (string) wp_remote_retrieve_body( $response );
	$host = wp_parse_url( home_url( '/' ), PHP_URL_HOST );
	$out  = array();
	if ( preg_match_all( '#(?:src|href)=["\']((?:https?:)?//[^"\']+)["\']#i', $html, $m ) ) {
		foreach ( $m[1] as $url ) {
			$url_host = wp_parse_url( $url, PHP_URL_HOST );
			if ( $url_host && $url_host !== $host ) {
				$out[ $url_host ] = $url_host;
			}
		}
	}
	return array_values( $out );
}
