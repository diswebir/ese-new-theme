<?php
/** Single project detail template.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$project_id = get_the_ID();
$media_keys = array( 'second-image', 'three-image', 'foure-image', 'five-image', 'six-image' );
$gallery     = array();

foreach ( $media_keys as $meta_key ) {
	$value = get_post_meta( $project_id, $meta_key, true );
	if ( is_array( $value ) ) {
		if ( isset( $value['id'] ) || isset( $value['ID'] ) || isset( $value['attachment_id'] ) ) {
			$value = $value['id'] ?? $value['ID'] ?? $value['attachment_id'];
		} elseif ( isset( $value['url'] ) || isset( $value['src'] ) ) {
			$value = $value['url'] ?? $value['src'];
		}
	}

	if ( ! is_scalar( $value ) || '' === trim( (string) $value ) ) {
		continue;
	}

	if ( ctype_digit( trim( (string) $value ) ) ) {
		$attachment_id = absint( $value );
		$image_url     = $attachment_id > 0 ? wp_get_attachment_image_url( $attachment_id, 'large' ) : false;
		if ( $attachment_id > 0 && is_string( $image_url ) && '' !== $image_url ) {
			$gallery[] = array( 'id' => $attachment_id, 'url' => $image_url );
		}
	} else {
		$image_url = esc_url_raw( (string) $value, array( 'http', 'https' ) );
		if ( '' !== $image_url ) {
			$gallery[] = array( 'id' => 0, 'url' => $image_url );
		}
	}
}

$project_types = get_the_terms( $project_id, 'project_type' );
$cities        = get_the_terms( $project_id, 'city' );
$finish_time   = get_post_meta( $project_id, 'finish-pro-time', true );
$finish_time   = is_scalar( $finish_time ) ? (string) $finish_time : '';
$projects_url  = get_post_type_archive_link( 'projects' );
$projects_url  = is_string( $projects_url ) ? $projects_url : home_url( '/' );

$related_product_values = maybe_unserialize( get_post_meta( $project_id, 'mortabet_mahsole_2', true ) );
$related_products       = array();
if ( is_array( $related_product_values ) ) {
	foreach ( $related_product_values as $product_id ) {
		if ( is_int( $product_id ) || ( is_string( $product_id ) && ctype_digit( trim( $product_id ) ) ) ) {
			$product_id = absint( $product_id );
			if ( $product_id > 0 ) {
				$related_products[] = $product_id;
			}
		}
	}
	$related_products = array_values( array_unique( $related_products ) );
}
$related_products_query = false;
if ( ! empty( $related_products ) && post_type_exists( 'product' ) && function_exists( 'wc_get_product' ) ) {
	$related_products_query = new WP_Query(
		array(
			'post_type'           => 'product',
			'post_status'         => 'publish',
			'post__in'            => $related_products,
			'orderby'             => 'post__in',
			'posts_per_page'      => count( $related_products ),
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		)
	);
}

get_header();
?>
<main id="primary" class="es-site-main">
	<?php while ( have_posts() ) : ?>
		<?php the_post(); ?>
		<article id="post-<?php the_ID(); ?>" <?php post_class( 'es-project-single' ); ?>>
			<header class="es-project-hero bg-es-ink text-white">
				<div class="es-container py-8 sm:py-12">
					<nav class="es-breadcrumbs" aria-label="<?php esc_attr_e( 'مسیر صفحه', 'erfansanat-pro' ); ?>">
						<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'خانه', 'erfansanat-pro' ); ?></a>
						<span aria-hidden="true">/</span>
						<a href="<?php echo esc_url( $projects_url ); ?>"><?php esc_html_e( 'پروژه‌ها', 'erfansanat-pro' ); ?></a>
						<span aria-hidden="true">/</span>
						<span><?php echo esc_html( get_the_title() ); ?></span>
					</nav>

					<div class="mt-8 grid items-end gap-8 lg:grid-cols-[1fr_auto]">
						<div>
							<p class="es-eyebrow text-es-brass-light"><?php esc_html_e( 'مطالعهٔ پروژه', 'erfansanat-pro' ); ?></p>
							<h1 class="mt-3 max-w-4xl text-3xl font-bold leading-tight text-white sm:text-5xl"><?php echo esc_html( get_the_title() ); ?></h1>
							<?php if ( ! is_wp_error( $project_types ) && ! empty( $project_types ) ) : ?>
								<div class="mt-5 flex flex-wrap gap-2">
								<?php foreach ( $project_types as $term ) : ?>
									<?php
									if ( ! $term instanceof WP_Term ) {
										continue;
									}
									$term_link = get_term_link( $term );
									if ( is_wp_error( $term_link ) ) {
										continue;
									}
									?>
									<a class="es-chip" href="<?php echo esc_url( $term_link ); ?>"><?php echo esc_html( $term->name ); ?></a>
								<?php endforeach; ?>
								</div>
							<?php endif; ?>
						</div>
						<?php if ( '' !== $finish_time || ( ! is_wp_error( $cities ) && ! empty( $cities ) ) ) : ?>
							<dl class="es-project-facts">
								<?php if ( '' !== $finish_time ) : ?>
									<div><dt><?php esc_html_e( 'مدت اجرا', 'erfansanat-pro' ); ?></dt><dd><?php echo esc_html( $finish_time ); ?></dd></div>
								<?php endif; ?>
								<?php if ( ! is_wp_error( $cities ) && ! empty( $cities ) ) : ?>
									<div><dt><?php esc_html_e( 'محل پروژه', 'erfansanat-pro' ); ?></dt><dd><?php echo esc_html( implode( '، ', wp_list_pluck( $cities, 'name' ) ) ); ?></dd></div>
								<?php endif; ?>
							</dl>
						<?php endif; ?>
					</div>
				</div>
			</header>

			<?php if ( has_post_thumbnail() ) : ?>
				<div class="es-container -mt-3 sm:-mt-8">
					<div class="es-project-featured-image">
						<?php the_post_thumbnail( 'erfansanat-project-hero', array( 'alt' => get_the_title(), 'fetchpriority' => 'high', 'decoding' => 'async' ) ); ?>
					</div>
				</div>
			<?php endif; ?>

			<div class="es-container grid gap-12 py-12 lg:grid-cols-[minmax(0,1fr)_280px] lg:py-16">
				<div class="es-prose min-w-0">
					<?php the_content(); ?>
					<?php
					wp_link_pages(
						array(
							'before' => '<nav class="page-links" aria-label="' . esc_attr__( 'صفحه‌بندی محتوا', 'erfansanat-pro' ) . '">',
							'after'  => '</nav>',
						)
					);
					?>
				</div>
				<aside class="es-project-aside" aria-label="<?php esc_attr_e( 'اطلاعات پروژه', 'erfansanat-pro' ); ?>">
					<h2><?php esc_html_e( 'دربارهٔ این پروژه', 'erfansanat-pro' ); ?></h2>
					<?php if ( '' !== $finish_time ) : ?><p><span><?php esc_html_e( 'مدت اجرا', 'erfansanat-pro' ); ?></span><strong><?php echo esc_html( $finish_time ); ?></strong></p><?php endif; ?>
					<?php if ( ! is_wp_error( $cities ) && ! empty( $cities ) ) : ?><p><span><?php esc_html_e( 'محل اجرا', 'erfansanat-pro' ); ?></span><strong><?php echo esc_html( implode( '، ', wp_list_pluck( $cities, 'name' ) ) ); ?></strong></p><?php endif; ?>
					<a class="es-button--primary mt-4 w-full" href="<?php echo esc_url( $projects_url ); ?>"><?php esc_html_e( 'بازگشت به پروژه‌ها', 'erfansanat-pro' ); ?></a>
				</aside>
			</div>

			<?php if ( ! empty( $gallery ) ) : ?>
				<section class="es-section bg-es-paper" aria-labelledby="es-project-gallery-title">
					<div class="es-container">
						<p class="es-eyebrow"><?php esc_html_e( 'تصاویر', 'erfansanat-pro' ); ?></p>
						<h2 id="es-project-gallery-title" class="es-heading"><?php esc_html_e( 'نگاهی به جزئیات اجرا', 'erfansanat-pro' ); ?></h2>
						<div class="swiper es-project-gallery mt-8" data-es-swiper data-swiper-kind="gallery">
							<div class="swiper-wrapper">
								<?php foreach ( $gallery as $image ) : ?>
									<div class="swiper-slide es-project-gallery__slide">
										<?php if ( $image['id'] > 0 ) : ?>
											<?php echo wp_get_attachment_image( $image['id'], 'large', false, array( 'alt' => get_the_title(), 'loading' => 'lazy', 'decoding' => 'async' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Generated and escaped by wp_get_attachment_image(). ?>
										<?php else : ?>
											<img src="<?php echo esc_url( $image['url'] ); ?>" alt="<?php echo esc_attr( get_the_title() ); ?>" loading="lazy" decoding="async">
										<?php endif; ?>
									</div>
								<?php endforeach; ?>
							</div>
							<div class="es-slider-pagination" data-swiper-pagination aria-label="<?php esc_attr_e( 'صفحه‌بندی تصاویر پروژه', 'erfansanat-pro' ); ?>"></div>
						</div>
					</div>
				</section>
			<?php endif; ?>

			<?php if ( $related_products_query instanceof WP_Query && $related_products_query->have_posts() ) : ?>
				<section class="es-section bg-white" aria-labelledby="es-related-products-title">
					<div class="es-container">
						<p class="es-eyebrow"><?php esc_html_e( 'تجهیزات مرتبط', 'erfansanat-pro' ); ?></p>
						<h2 id="es-related-products-title" class="es-heading"><?php esc_html_e( 'محصولات استفاده‌شده یا پیشنهادی', 'erfansanat-pro' ); ?></h2>
						<div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
							<?php while ( $related_products_query->have_posts() ) : ?>
								<?php
								$related_products_query->the_post();
								$product = wc_get_product( get_the_ID() );
								if ( ! $product ) {
									continue;
								}
								?>
								<article <?php post_class( 'es-card group' ); ?>>
									<a class="block overflow-hidden" href="<?php the_permalink(); ?>">
										<?php if ( has_post_thumbnail() ) : ?>
											<?php the_post_thumbnail( 'woocommerce_thumbnail', array( 'class' => 'es-card__image bg-white', 'loading' => 'lazy', 'alt' => get_the_title() ) ); ?>
										<?php else : ?>
											<div class="es-product-card__visual" aria-hidden="true"></div>
										<?php endif; ?>
									</a>
									<div class="p-4">
										<h3 class="font-bold text-es-ink"><a href="<?php the_permalink(); ?>"><?php echo esc_html( get_the_title() ); ?></a></h3>
										<?php if ( $product->get_price_html() ) : ?><div class="mt-2 text-sm font-semibold"><?php echo wp_kses_post( $product->get_price_html() ); ?></div><?php endif; ?>
									</div>
								</article>
							<?php endwhile; ?>
						</div>
					</div>
				</section>
				<?php wp_reset_postdata(); ?>
			<?php endif; ?>
		</article>
	<?php endwhile; ?>
</main>
<?php
wp_reset_postdata();
get_footer();
