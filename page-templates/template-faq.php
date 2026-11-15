<?php
/**
 * Template Name: پرسش‌های متداول
 *
 * FAQ page: page content plus the `faq` repeater stored on the page itself
 * (same `name_question` / `answer_question` shape as products and categories).
 *
 * @package ErfanSanat
 */

defined( 'ABSPATH' ) || exit;

get_header();

$erfan_faqs = \ErfanSanat\Data\Meta\ProductMeta::faqs( (int) get_the_ID() );
?>
<div class="page-faq">
	<header class="page-header section section--tight">
		<div class="shell">
			<?php get_template_part( 'templates/parts/breadcrumbs' ); ?>

			<h1 class="page-header__title h1 mt-4"><?php the_title(); ?></h1>

			<?php if ( '' !== trim( get_the_content() ) ) : ?>
				<div class="page-header__lead section-lead mt-3">
					<?php
					while ( have_posts() ) {
						the_post();
						the_content();
					}
					?>
				</div>
			<?php endif; ?>
		</div>
	</header>

	<?php if ( $erfan_faqs ) : ?>
		<section class="section section--tight" aria-labelledby="erfan-faq-title">
			<div class="shell">
				<h2 class="screen-reader-text" id="erfan-faq-title"><?php esc_html_e( 'پرسش‌های متداول', 'erfansanat' ); ?></h2>
				<?php get_template_part( 'templates/parts/faq-list', null, array( 'items' => $erfan_faqs, 'title' => '' ) ); ?>
			</div>
		</section>
	<?php endif; ?>

	<section class="section section--muted" aria-labelledby="erfan-faq-form-title">
		<div class="shell">
			<div class="grid gap-10 lg:grid-cols-2 lg:items-start">
				<div>
					<?php
					erfan_section_header(
						array(
							'eyebrow' => __( 'پاسخ‌گویی', 'erfansanat' ),
							'title'   => __( 'پرسش دیگری دارید؟', 'erfansanat' ),
							'text'    => __( 'سؤال خود را ثبت کنید؛ تیم پشتیبانی عرفان صنعت پاسخ‌گوی شماست.', 'erfansanat' ),
							'id'      => 'erfan-faq-form-title',
						)
					);
					?>
				</div>

				<?php get_template_part( 'templates/parts/form-lead', null, array( 'type' => 'contact' ) ); ?>
			</div>
		</div>
	</section>
</div>
<?php
get_footer();
