<?php
/**
 * Template Name: درباره ما
 *
 * About page: company story, stats and trust badges.
 *
 * @package ErfanSanat
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<div class="page-about">
	<header class="page-header section section--tight">
		<div class="shell">
			<?php get_template_part( 'templates/parts/breadcrumbs' ); ?>

			<h1 class="page-header__title h1 mt-4"><?php the_title(); ?></h1>
		</div>
	</header>

	<div class="section section--tight">
		<div class="shell">
			<div class="grid gap-10 lg:grid-cols-[1fr_380px] lg:items-start">
				<article <?php post_class( 'entry-content' ); ?>>
					<?php
					while ( have_posts() ) {
						the_post();
						the_content();
					}
					?>
				</article>

				<aside aria-label="<?php esc_attr_e( 'آمار و مزیت‌ها', 'erfansanat' ); ?>">
					<?php get_template_part( 'templates/parts/stats-band' ); ?>
					<?php get_template_part( 'templates/parts/contact-card' ); ?>
				</aside>
			</div>
		</div>
	</div>

	<section class="section section--muted" aria-labelledby="erfan-about-badges-title">
		<div class="shell">
			<h2 class="section-title h5 text-center mb-8" id="erfan-about-badges-title"><?php esc_html_e( 'چرا عرفان صنعت؟', 'erfansanat' ); ?></h2>
			<?php get_template_part( 'templates/parts/trust-badges' ); ?>
		</div>
	</section>

	<?php get_template_part( 'templates/parts/cta-band' ); ?>
</div>
<?php
get_footer();
