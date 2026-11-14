<?php
/** Classic hierarchy fallback template.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>
<main id="primary" class="site-main es-container">
	<?php if ( have_posts() ) : ?>
		<?php if ( is_home() && ! is_front_page() ) : ?>
			<header class="page-header es-page-header">
				<h1 class="page-title"><?php single_post_title(); ?></h1>
			</header>
		<?php endif; ?>

		<div class="es-post-list">
			<?php while ( have_posts() ) : ?>
				<?php
				the_post();
				$show_full_content = is_singular();
				?>
				<article id="post-<?php the_ID(); ?>" <?php post_class( 'es-entry' ); ?>>
					<header class="es-entry__header">
						<?php if ( is_singular() ) : ?>
							<h1 class="es-entry__title"><?php echo esc_html( get_the_title() ); ?></h1>
						<?php else : ?>
						<h2 class="es-entry__title"><a href="<?php the_permalink(); ?>"><?php echo esc_html( get_the_title() ); ?></a></h2>
						<?php endif; ?>
						<?php if ( 'post' === get_post_type() ) : ?>
							<p class="es-entry__meta"><time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time></p>
						<?php endif; ?>
					</header>

					<?php if ( has_post_thumbnail() && ! is_singular() ) : ?>
						<a class="es-entry__thumbnail" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
							<?php the_post_thumbnail( 'erfansanat-card' ); ?>
						</a>
					<?php endif; ?>

					<div class="es-entry__content">
						<?php
						if ( $show_full_content ) {
							the_content();
							wp_link_pages(
								array(
									'before' => '<nav class="page-links" aria-label="' . esc_attr__( 'صفحه‌بندی محتوا', 'erfansanat-pro' ) . '">',
									'after'  => '</nav>',
								)
							);
						} else {
							the_excerpt();
						}
						?>
					</div>
				</article>
			<?php endwhile; ?>
		</div>

		<?php
		the_posts_pagination(
			array(
				'mid_size'           => 1,
				'prev_text'          => __( 'قبلی', 'erfansanat-pro' ),
				'next_text'          => __( 'بعدی', 'erfansanat-pro' ),
				'screen_reader_text' => __( 'پیمایش نوشته‌ها', 'erfansanat-pro' ),
			)
		);
		?>
	<?php else : ?>
		<section class="es-no-results">
			<h1><?php esc_html_e( 'محتوایی پیدا نشد', 'erfansanat-pro' ); ?></h1>
			<p><?php esc_html_e( 'در حال حاضر محتوایی برای نمایش وجود ندارد.', 'erfansanat-pro' ); ?></p>
			<?php get_search_form(); ?>
		</section>
	<?php endif; ?>
</main>
<?php
get_footer();
