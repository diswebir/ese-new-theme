<?php
/**
 * Template Name: تماس با ما
 *
 * Contact page: details, map and the lead form.
 *
 * @package ErfanSanat
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<div class="page-contact">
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

	<section class="section section--tight" aria-labelledby="erfan-contact-title">
		<div class="shell">
			<h2 class="screen-reader-text" id="erfan-contact-title"><?php esc_html_e( 'راه‌های ارتباطی', 'erfansanat' ); ?></h2>
			<?php get_template_part( 'templates/parts/contact-block' ); ?>
		</div>
	</section>

	<section class="section section--muted" aria-labelledby="erfan-contact-form-title">
		<div class="shell">
			<div class="grid gap-10 lg:grid-cols-2 lg:items-start">
				<div>
					<?php
					erfan_section_header(
						array(
							'eyebrow' => __( 'فرم درخواست', 'erfansanat' ),
							'title'   => __( 'درخواست مشاوره و استعلام قیمت', 'erfansanat' ),
							'text'    => __( 'فرم زیر را تکمیل کنید؛ کارشناسان فروش عرفان صنعت در اولین فرصت با شما تماس می‌گیرند.', 'erfansanat' ),
							'id'      => 'erfan-contact-form-title',
						)
					);
					?>

					<?php get_template_part( 'templates/parts/form-lead', null, array( 'type' => 'contact' ) ); ?>
				</div>

				<div class="contact-map" data-map-facade>
					<?php
					$erfan_map_embed = (string) erfan_company( 'map_embed' );

					if ( '' !== $erfan_map_embed ) :
						?>
						<figure class="media-frame media-frame--4x3">
							<iframe
								title="<?php esc_attr_e( 'نقشهٔ محل شرکت عرفان صنعت اصفهان', 'erfansanat' ); ?>"
								src="<?php echo esc_url( $erfan_map_embed ); ?>"
								loading="lazy"
								referrerpolicy="no-referrer-when-downgrade"
								allowfullscreen
							></iframe>
						</figure>
					<?php else : ?>
						<figure class="media-frame media-frame--4x3 contact-map__placeholder">
							<span class="contact-map__pin"><?php echo erfan_icon( 'map', array( 'size' => 32 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
							<figcaption class="text-sm text-content-muted mt-2"><?php echo esc_html( (string) erfan_company( 'address' ) ); ?></figcaption>
						</figure>
					<?php endif; ?>
				</div>
			</div>
		</div>
	</section>
</div>
<?php
get_footer();
