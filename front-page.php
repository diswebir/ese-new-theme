<?php
/** Persian industrial-lighting homepage.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$projects_url = get_post_type_archive_link( 'projects' );
$projects_url = is_string( $projects_url ) ? $projects_url : home_url( '/' );
$shop_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : '';
if ( ! is_string( $shop_url ) || '' === $shop_url ) {
	$shop_url = post_type_exists( 'product' ) ? get_post_type_archive_link( 'product' ) : '';
}
if ( ! is_string( $shop_url ) ) {
	$shop_url = '';
}

$project_types = taxonomy_exists( 'project_type' )
	? get_terms(
		array(
			'taxonomy'   => 'project_type',
			'hide_empty' => true,
			'number'     => 4,
			'orderby'    => 'count',
			'order'      => 'DESC',
		)
	)
	: array();

$product_categories = taxonomy_exists( 'product_cat' )
	? get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => true,
			'number'     => 4,
			'orderby'    => 'count',
			'order'      => 'DESC',
		)
	)
	: array();

$projects_query = new WP_Query(
	array(
		'post_type'           => 'projects',
		'post_status'         => 'publish',
		'posts_per_page'      => 6,
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
	)
);

$products_query = false;
if ( post_type_exists( 'product' ) && function_exists( 'wc_get_product' ) ) {
	$products_query = new WP_Query(
		array(
			'post_type'           => 'product',
			'post_status'         => 'publish',
			'posts_per_page'      => 8,
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
			'orderby'             => array(
				'menu_order' => 'ASC',
				'date'       => 'DESC',
			),
		)
	);
}
$show_products = $products_query instanceof WP_Query && $products_query->have_posts();

get_header();
?>
<main id="primary" class="es-site-main">
	<section class="es-hero relative isolate min-h-[560px] overflow-hidden bg-es-ink text-white sm:min-h-[640px] lg:min-h-[700px]" aria-labelledby="es-hero-title">
		<div class="absolute inset-0 -z-20">
			<img class="h-full w-full object-cover object-center" src="<?php echo esc_url( get_theme_file_uri( '/assets/images/industrial-lighting-hero.jpg' ) ); ?>" alt="سالن صنعتی مجهز به چراغ‌های خطی LED" fetchpriority="high" decoding="async">
		</div>
		<div class="absolute inset-0 -z-10 bg-gradient-to-r from-slate-950/95 via-slate-950/70 to-slate-950/10" aria-hidden="true"></div>
		<div class="es-container flex min-h-[560px] items-center py-16 sm:min-h-[640px] lg:min-h-[700px]" dir="ltr">
			<div class="max-w-2xl text-right" dir="rtl">
				<p class="es-eyebrow text-es-brass-light">
					<span class="h-2 w-2 rounded-full bg-es-brass-light" aria-hidden="true"></span>
					<?php esc_html_e( 'عرفان صنعت اصفهان', 'erfansanat-pro' ); ?>
				</p>
				<h1 id="es-hero-title" class="mt-5 max-w-xl text-4xl font-bold leading-[1.3] tracking-tight text-white sm:text-5xl lg:text-6xl">
					<?php esc_html_e( 'روشنایی دقیق، برای فضاهای مهم', 'erfansanat-pro' ); ?>
				</h1>
				<p class="mt-6 max-w-xl text-base leading-8 text-white/75 sm:text-lg sm:leading-9">
					<?php esc_html_e( 'راهکارهای روشنایی صنعتی و تجاری، از انتخاب محصول تا طراحی متناسب با نیاز هر فضا.', 'erfansanat-pro' ); ?>
				</p>
				<div class="mt-8 flex flex-wrap items-center gap-3">
					<a class="es-button--primary" href="<?php echo esc_url( $projects_url ); ?>">
						<?php esc_html_e( 'مشاهده پروژه‌ها', 'erfansanat-pro' ); ?>
						<span aria-hidden="true">←</span>
					</a>
					<?php if ( '' !== $shop_url ) : ?><a class="es-button--light" href="<?php echo esc_url( $shop_url ); ?>"><?php esc_html_e( 'بررسی محصولات', 'erfansanat-pro' ); ?></a><?php endif; ?>
				</div>
				<div class="mt-12 flex flex-wrap gap-x-8 gap-y-3 border-t border-white/20 pt-6 text-sm text-white/75">
					<span><?php esc_html_e( 'نیازسنجی فنی', 'erfansanat-pro' ); ?></span>
					<span><?php esc_html_e( 'انتخاب تجهیزات', 'erfansanat-pro' ); ?></span>
					<span><?php esc_html_e( 'پشتیبانی پروژه', 'erfansanat-pro' ); ?></span>
				</div>
			</div>
		</div>
		<div class="pointer-events-none absolute bottom-0 left-0 right-0 h-24 bg-gradient-to-t from-es-ink/40 to-transparent" aria-hidden="true"></div>
	</section>

	<section class="border-b border-es-line bg-white" aria-label="زمینه‌های فعالیت">
		<div class="es-container grid gap-5 py-6 sm:grid-cols-3 sm:gap-8 sm:py-8">
			<div class="flex items-center gap-3">
				<span class="grid h-10 w-10 place-items-center rounded-full bg-es-paper text-es-brass" aria-hidden="true">01</span>
				<div><h2 class="text-sm font-bold text-es-ink"><?php esc_html_e( 'روشنایی صنعتی', 'erfansanat-pro' ); ?></h2><p class="mt-1 text-xs text-es-muted"><?php esc_html_e( 'برای سالن‌ها و محیط‌های کاری', 'erfansanat-pro' ); ?></p></div>
			</div>
			<div class="flex items-center gap-3">
				<span class="grid h-10 w-10 place-items-center rounded-full bg-es-paper text-es-brass" aria-hidden="true">02</span>
				<div><h2 class="text-sm font-bold text-es-ink"><?php esc_html_e( 'روشنایی تجاری', 'erfansanat-pro' ); ?></h2><p class="mt-1 text-xs text-es-muted"><?php esc_html_e( 'هماهنگ با کاربری هر فضا', 'erfansanat-pro' ); ?></p></div>
			</div>
			<div class="flex items-center gap-3">
				<span class="grid h-10 w-10 place-items-center rounded-full bg-es-paper text-es-brass" aria-hidden="true">03</span>
				<div><h2 class="text-sm font-bold text-es-ink"><?php esc_html_e( 'راهکار پروژه‌محور', 'erfansanat-pro' ); ?></h2><p class="mt-1 text-xs text-es-muted"><?php esc_html_e( 'انتخاب بر پایهٔ نیاز و مشخصات فنی', 'erfansanat-pro' ); ?></p></div>
			</div>
		</div>
	</section>

	<?php if ( ! is_wp_error( $project_types ) && ! empty( $project_types ) ) : ?>
		<section class="es-section bg-es-paper" aria-labelledby="es-project-types-title">
			<div class="es-container">
				<div class="flex flex-wrap items-end justify-between gap-5">
					<div>
						<p class="es-eyebrow"><?php esc_html_e( 'کاربری‌ها', 'erfansanat-pro' ); ?></p>
						<h2 id="es-project-types-title" class="es-heading"><?php esc_html_e( 'راهکار متناسب با هر پروژه', 'erfansanat-pro' ); ?></h2>
						<p class="es-lead"><?php esc_html_e( 'از میان دسته‌بندی پروژه‌ها، نمونه‌های نزدیک به نیاز خود را بررسی کنید.', 'erfansanat-pro' ); ?></p>
					</div>
					<a class="es-text-link" href="<?php echo esc_url( $projects_url ); ?>"><?php esc_html_e( 'همهٔ پروژه‌ها', 'erfansanat-pro' ); ?> <span aria-hidden="true">←</span></a>
				</div>
				<div class="mt-9 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
					<?php foreach ( $project_types as $project_type ) : ?>
						<?php if ( ! $project_type instanceof WP_Term ) { continue; } ?>
						<?php
						$project_type_link = get_term_link( $project_type );
						if ( is_wp_error( $project_type_link ) ) {
							continue;
						}
						?>
						<a class="es-type-card group" href="<?php echo esc_url( $project_type_link ); ?>">
							<span class="es-type-card__count"><?php echo esc_html( number_format_i18n( (int) $project_type->count ) ); ?></span>
							<h3 class="text-lg font-bold text-es-ink"><?php echo esc_html( $project_type->name ); ?></h3>
							<span class="mt-5 inline-flex items-center gap-2 text-sm font-semibold text-es-brass"><?php esc_html_e( 'مشاهده پروژه‌ها', 'erfansanat-pro' ); ?> <span aria-hidden="true">←</span></span>
						</a>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( ! is_wp_error( $product_categories ) && ! empty( $product_categories ) ) : ?>
		<section class="es-section bg-white" aria-labelledby="es-product-categories-title">
			<div class="es-container">
				<div class="flex flex-wrap items-end justify-between gap-5">
					<div>
						<p class="es-eyebrow"><?php esc_html_e( 'گروه‌های محصول', 'erfansanat-pro' ); ?></p>
						<h2 id="es-product-categories-title" class="es-heading"><?php esc_html_e( 'راهکار مناسب را پیدا کنید', 'erfansanat-pro' ); ?></h2>
						<p class="es-lead"><?php esc_html_e( 'محصولات روشنایی را بر پایهٔ نوع و کاربرد مرور کنید.', 'erfansanat-pro' ); ?></p>
					</div>
					<?php if ( '' !== $shop_url ) : ?><a class="es-text-link" href="<?php echo esc_url( $shop_url ); ?>"><?php esc_html_e( 'همهٔ محصولات', 'erfansanat-pro' ); ?> <span aria-hidden="true">←</span></a><?php endif; ?>
				</div>
				<div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
					<?php foreach ( $product_categories as $product_category ) : ?>
						<?php if ( ! $product_category instanceof WP_Term ) { continue; } ?>
						<?php
						$product_category_link = get_term_link( $product_category );
						if ( is_wp_error( $product_category_link ) ) {
							continue;
						}
						$category_image = get_term_meta( $product_category->term_id, 'thumbnail', true );
		$category_image_id = is_scalar( $category_image ) ? absint( $category_image ) : 0;
						?>
						<a class="es-product-category-card group" href="<?php echo esc_url( $product_category_link ); ?>">
							<?php if ( $category_image_id > 0 && wp_attachment_is_image( $category_image_id ) ) : ?>
								<?php echo wp_get_attachment_image( $category_image_id, 'erfansanat-card', false, array( 'class' => 'es-product-category-card__image', 'alt' => $product_category->name, 'loading' => 'lazy', 'decoding' => 'async' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Generated and escaped by wp_get_attachment_image(). ?>
							<?php else : ?>
								<span class="es-product-category-card__visual" aria-hidden="true"></span>
							<?php endif; ?>
							<span class="es-product-category-card__body">
								<span class="es-type-card__count"><?php echo esc_html( number_format_i18n( (int) $product_category->count ) ); ?></span>
								<strong><?php echo esc_html( $product_category->name ); ?></strong>
								<span class="es-product-category-card__link"><?php esc_html_e( 'مشاهده محصولات', 'erfansanat-pro' ); ?> <span aria-hidden="true">←</span></span>
							</span>
						</a>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( $projects_query->have_posts() ) : ?>
		<section class="es-section bg-white" aria-labelledby="es-featured-projects-title">
			<div class="es-container">
				<div class="mb-9 flex flex-wrap items-end justify-between gap-5">
					<div>
						<p class="es-eyebrow"><?php esc_html_e( 'نمونه‌کارها', 'erfansanat-pro' ); ?></p>
						<h2 id="es-featured-projects-title" class="es-heading"><?php esc_html_e( 'پروژه‌های روشنایی', 'erfansanat-pro' ); ?></h2>
						<p class="es-lead"><?php esc_html_e( 'نمونه‌هایی از راهکارهای اجراشده در کاربری‌های گوناگون.', 'erfansanat-pro' ); ?></p>
					</div>
					<div class="es-slider-controls">
						<button class="es-slider-button" type="button" data-project-prev aria-label="<?php esc_attr_e( 'پروژهٔ قبلی', 'erfansanat-pro' ); ?>">←</button>
						<button class="es-slider-button" type="button" data-project-next aria-label="<?php esc_attr_e( 'پروژهٔ بعدی', 'erfansanat-pro' ); ?>">→</button>
					</div>
				</div>
				<div class="swiper es-projects-swiper" data-es-swiper data-swiper-kind="projects">
					<div class="swiper-wrapper">
						<?php while ( $projects_query->have_posts() ) : ?>
							<?php $projects_query->the_post(); ?>
							<article <?php post_class( 'swiper-slide es-card group' ); ?>>
								<a class="block overflow-hidden" href="<?php the_permalink(); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'مشاهدهٔ پروژه: %s', 'erfansanat-pro' ), get_the_title() ) ); ?>">
									<?php if ( has_post_thumbnail() ) : ?>
										<?php the_post_thumbnail( 'erfansanat-card', array( 'class' => 'es-card__image', 'loading' => 'lazy', 'alt' => get_the_title() ) ); ?>
									<?php else : ?>
										<div class="es-project-card__visual" aria-hidden="true"></div>
									<?php endif; ?>
								</a>
								<div class="p-5">
									<?php
									$terms = get_the_terms( get_the_ID(), 'project_type' );
									if ( is_array( $terms ) && ! empty( $terms ) && $terms[0] instanceof WP_Term ) :
										?>
										<p class="text-xs font-semibold text-es-brass"><?php echo esc_html( $terms[0]->name ); ?></p>
									<?php endif; ?>
									<h3 class="mt-2 text-lg font-bold leading-7 text-es-ink"><a href="<?php the_permalink(); ?>" class="transition hover:text-es-brass"><?php echo esc_html( get_the_title() ); ?></a></h3>
									<p class="mt-2 line-clamp-2 text-sm leading-7 text-es-muted"><?php echo esc_html( get_the_excerpt() ); ?></p>
									<a class="mt-4 inline-flex items-center gap-2 text-sm font-bold text-es-brass" href="<?php the_permalink(); ?>"><?php esc_html_e( 'جزئیات پروژه', 'erfansanat-pro' ); ?> <span aria-hidden="true">←</span></a>
								</div>
							</article>
						<?php endwhile; ?>
					</div>
					<div class="es-slider-pagination" data-swiper-pagination aria-label="<?php esc_attr_e( 'صفحه‌بندی پروژه‌ها', 'erfansanat-pro' ); ?>"></div>
				</div>
			</div>
		</section>
		<?php wp_reset_postdata(); ?>
	<?php endif; ?>

	<?php if ( $show_products ) : ?>
		<section class="es-section bg-es-paper" aria-labelledby="es-featured-products-title">
			<div class="es-container">
				<div class="mb-9 flex flex-wrap items-end justify-between gap-5">
					<div>
						<p class="es-eyebrow"><?php esc_html_e( 'انتخاب تجهیزات', 'erfansanat-pro' ); ?></p>
						<h2 id="es-featured-products-title" class="es-heading"><?php esc_html_e( 'محصولات روشنایی', 'erfansanat-pro' ); ?></h2>
						<p class="es-lead"><?php esc_html_e( 'مشخصات فنی و گزینه‌های مناسب برای کاربری مورد نظر را بررسی کنید.', 'erfansanat-pro' ); ?></p>
					</div>
					<?php if ( '' !== $shop_url ) : ?><a class="es-text-link" href="<?php echo esc_url( $shop_url ); ?>"><?php esc_html_e( 'رفتن به فروشگاه', 'erfansanat-pro' ); ?> <span aria-hidden="true">←</span></a><?php endif; ?>
				</div>
				<div class="swiper es-products-swiper" data-es-swiper data-swiper-kind="products">
					<div class="swiper-wrapper">
						<?php while ( $products_query->have_posts() ) : ?>
							<?php
							$products_query->the_post();
							$product = wc_get_product( get_the_ID() );
							if ( ! $product ) {
								continue;
							}
							?>
							<article <?php post_class( 'swiper-slide es-card group' ); ?>>
								<a class="block overflow-hidden" href="<?php the_permalink(); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'مشاهدهٔ محصول: %s', 'erfansanat-pro' ), get_the_title() ) ); ?>">
									<?php if ( has_post_thumbnail() ) : ?>
										<?php the_post_thumbnail( 'woocommerce_thumbnail', array( 'class' => 'es-card__image bg-white', 'loading' => 'lazy', 'alt' => get_the_title() ) ); ?>
									<?php else : ?>
										<div class="es-product-card__visual" aria-hidden="true"></div>
									<?php endif; ?>
								</a>
								<div class="p-5">
									<h3 class="text-base font-bold leading-7 text-es-ink"><a href="<?php the_permalink(); ?>" class="transition hover:text-es-brass"><?php echo esc_html( get_the_title() ); ?></a></h3>
									<?php if ( $product->get_price_html() ) : ?>
										<div class="mt-3 text-sm font-semibold text-es-charcoal"><?php echo wp_kses_post( $product->get_price_html() ); ?></div>
									<?php endif; ?>
									<a class="mt-4 inline-flex items-center gap-2 text-sm font-bold text-es-brass" href="<?php the_permalink(); ?>"><?php esc_html_e( 'مشاهده مشخصات', 'erfansanat-pro' ); ?> <span aria-hidden="true">←</span></a>
								</div>
							</article>
						<?php endwhile; ?>
					</div>
					<div class="es-slider-pagination" data-swiper-pagination aria-label="<?php esc_attr_e( 'صفحه‌بندی محصولات', 'erfansanat-pro' ); ?>"></div>
				</div>
			</div>
		</section>
		<?php wp_reset_postdata(); ?>
	<?php endif; ?>

	<section class="es-section bg-es-ink text-white" aria-labelledby="es-process-title">
		<div class="es-container grid items-center gap-10 lg:grid-cols-[0.8fr_1.2fr]">
			<div>
				<p class="es-eyebrow text-es-brass-light"><?php esc_html_e( 'همراهی فنی', 'erfansanat-pro' ); ?></p>
				<h2 id="es-process-title" class="mt-3 text-3xl font-bold leading-tight text-white sm:text-4xl"><?php esc_html_e( 'از شناخت فضا تا انتخاب روشنایی', 'erfansanat-pro' ); ?></h2>
				<p class="mt-5 max-w-lg text-base leading-8 text-white/70"><?php esc_html_e( 'با درنظرگرفتن کاربری، شرایط نصب و نیاز نوری، مسیر انتخاب تجهیزات را روشن‌تر کنید.', 'erfansanat-pro' ); ?></p>
				<a class="es-button--primary mt-7" href="<?php echo esc_url( $projects_url ); ?>"><?php esc_html_e( 'شروع با بررسی پروژه‌ها', 'erfansanat-pro' ); ?></a>
			</div>
			<ol class="grid gap-4 sm:grid-cols-3">
				<li class="es-process-step"><span>01</span><h3><?php esc_html_e( 'شناخت نیاز', 'erfansanat-pro' ); ?></h3><p><?php esc_html_e( 'بررسی نوع فضا و شرایط بهره‌برداری', 'erfansanat-pro' ); ?></p></li>
				<li class="es-process-step"><span>02</span><h3><?php esc_html_e( 'انتخاب فنی', 'erfansanat-pro' ); ?></h3><p><?php esc_html_e( 'مقایسه مشخصات و گزینه‌های روشنایی', 'erfansanat-pro' ); ?></p></li>
				<li class="es-process-step"><span>03</span><h3><?php esc_html_e( 'تأمین و اجرا', 'erfansanat-pro' ); ?></h3><p><?php esc_html_e( 'هماهنگی تجهیزات با مسیر اجرای پروژه', 'erfansanat-pro' ); ?></p></li>
			</ol>
		</div>
	</section>
</main>
<?php
if ( $products_query instanceof WP_Query ) {
	wp_reset_postdata();
}
get_footer();
