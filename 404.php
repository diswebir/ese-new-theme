<?php
/**
 * 404 page.
 *
 * @package ErfanSanat
 */

defined( 'ABSPATH' ) || exit;

get_header();

$erfan_popular = erfan_popular_searches();
?>
<div class="error-404 section">
	<div class="shell">
		<div class="error-404__inner max-w-3xl mx-auto text-center">
			<p class="eyebrow"><?php esc_html_e( 'خطای ۴۰۴', 'erfansanat' ); ?></p>

			<h1 class="h1 mt-3"><?php esc_html_e( 'صفحه‌ای که دنبالش بودید پیدا نشد.', 'erfansanat' ); ?></h1>

			<p class="section-lead mt-4">
				<?php esc_html_e( 'ممکن است نشانی تغییر کرده باشد. از جست‌وجو یا لینک‌های زیر استفاده کنید، یا مستقیماً با کارشناسان ما تماس بگیرید.', 'erfansanat' ); ?>
			</p>

			<div class="max-w-xl mx-auto mt-8"><?php erfan_search_form(); ?></div>

			<div class="flex flex-wrap items-center justify-center gap-3 mt-8">
				<a class="btn btn--accent" href="<?php echo esc_url( erfan_archive_url( 'projects' ) ); ?>">
					<?php echo erfan_icon( 'layers', array( 'size' => 18 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span><?php esc_html_e( 'پروژه‌ها', 'erfansanat' ); ?></span>
				</a>

				<a class="btn btn--outline" href="<?php echo esc_url( erfan_archive_url( 'shop' ) ); ?>">
					<?php echo erfan_icon( 'box', array( 'size' => 18 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span><?php esc_html_e( 'فروشگاه', 'erfansanat' ); ?></span>
				</a>

				<?php get_template_part( 'templates/parts/phone-button', null, array( 'style' => 'btn--ghost' ) ); ?>
			</div>

			<?php if ( $erfan_popular ) : ?>
				<div class="mt-10">
					<p class="eyebrow"><?php esc_html_e( 'جست‌وجوهای پرطرفدار', 'erfansanat' ); ?></p>
					<ul class="flex flex-wrap justify-center gap-2 mt-3">
						<?php foreach ( $erfan_popular as $erfan_term ) : ?>
							<li>
								<a class="chip" href="<?php echo esc_url( add_query_arg( 's', $erfan_term, home_url( '/' ) ) ); ?>"><?php echo esc_html( $erfan_term ); ?></a>
							</li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endif; ?>
		</div>

		<div class="mt-14">
			<?php get_template_part( 'templates/parts/contact-block' ); ?>
		</div>
	</div>
</div>
<?php
get_footer();
