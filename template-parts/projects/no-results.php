<?php
/**
 * Empty state of the project archive and search results.
 *
 * @package ErfanSanatPro
 * @since   1.0.0
 *
 * @var array<string, mixed> $args Template arguments: `search`.
 */

declare( strict_types = 1 );

$esp_search = (string) ( $args['search'] ?? '' );
?>
<div class="esp-empty">
	<p class="esp-empty__icon" aria-hidden="true">◌</p>

	<h2 class="esp-empty__title"><?php esc_html_e( 'پروژه‌ای با این مشخصات یافت نشد', 'erfansanat-pro' ); ?></h2>

	<p class="esp-empty__text">
		<?php
		if ( '' !== $esp_search ) {
			printf(
				/* translators: %s: search phrase. */
				esc_html__( 'برای «%s» نتیجه‌ای وجود ندارد. فیلترها را تغییر دهید یا مستقیماً با ما تماس بگیرید.', 'erfansanat-pro' ),
				esc_html( $esp_search )
			);
		} else {
			esc_html_e( 'یکی از فیلترها را حذف کنید یا دامنه جستجوی خود را گسترده‌تر کنید.', 'erfansanat-pro' );
		}
		?>
	</p>

	<div class="esp-empty__actions">
		<a class="esp-btn esp-btn--outline" href="<?php echo esc_url( \ErfanSanatPro\Filters\Projects_Filter::archive_base_url() ); ?>">
			<?php esc_html_e( 'نمایش همه پروژه‌ها', 'erfansanat-pro' ); ?>
		</a>

		<a class="esp-btn esp-btn--primary" href="<?php echo esc_url( \ErfanSanatPro\Support\Site_Info::contact_url() ); ?>">
			<?php esc_html_e( 'تماس با کارشناس', 'erfansanat-pro' ); ?>
		</a>
	</div>
</div>
