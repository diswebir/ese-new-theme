<?php
/** Project archive with native taxonomy filters.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$raw_type = isset( $_GET['project_type'] ) ? wp_unslash( $_GET['project_type'] ) : '';
$raw_city = isset( $_GET['city'] ) ? wp_unslash( $_GET['city'] ) : '';
$type_slug = is_scalar( $raw_type ) ? sanitize_title( (string) $raw_type ) : '';
$city_slug = is_scalar( $raw_city ) ? sanitize_title( (string) $raw_city ) : '';

$project_types = taxonomy_exists( 'project_type' )
	? get_terms( array( 'taxonomy' => 'project_type', 'hide_empty' => false, 'orderby' => 'name', 'order' => 'ASC' ) )
	: array();
$cities = taxonomy_exists( 'city' )
	? get_terms( array( 'taxonomy' => 'city', 'hide_empty' => false, 'orderby' => 'name', 'order' => 'ASC' ) )
	: array();

$tax_query = array( 'relation' => 'AND' );
if ( '' !== $type_slug && taxonomy_exists( 'project_type' ) ) {
	$type_term = get_term_by( 'slug', $type_slug, 'project_type' );
	if ( $type_term instanceof WP_Term ) {
		$tax_query[] = array(
			'taxonomy' => 'project_type',
			'field'    => 'term_id',
			'terms'    => (int) $type_term->term_id,
		);
	} else {
		$type_slug = '';
	}
}
if ( '' !== $city_slug && taxonomy_exists( 'city' ) ) {
	$city_term = get_term_by( 'slug', $city_slug, 'city' );
	if ( $city_term instanceof WP_Term ) {
		$tax_query[] = array(
			'taxonomy' => 'city',
			'field'    => 'term_id',
			'terms'    => (int) $city_term->term_id,
		);
	} else {
		$city_slug = '';
	}
}

$archive_query_args = array(
	'post_type'           => 'projects',
	'post_status'         => 'publish',
	'posts_per_page'      => 12,
	'paged'               => max( 1, absint( get_query_var( 'paged' ) ) ),
	'ignore_sticky_posts' => true,
);
if ( count( $tax_query ) > 1 ) {
	$archive_query_args['tax_query'] = $tax_query;
}
$projects_query = new WP_Query( $archive_query_args );
$archive_url    = get_post_type_archive_link( 'projects' );
$archive_url    = is_string( $archive_url ) ? $archive_url : home_url( '/' );
$archive_title  = post_type_archive_title( '', false );
$archive_title  = is_string( $archive_title ) && '' !== $archive_title ? $archive_title : __( 'پروژه‌ها', 'erfansanat-pro' );

get_header();
?>
<main id="primary" class="es-site-main">
	<header class="es-archive-hero bg-es-ink text-white">
		<div class="es-container py-14 sm:py-20">
			<nav class="es-breadcrumbs" aria-label="<?php esc_attr_e( 'مسیر صفحه', 'erfansanat-pro' ); ?>">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'خانه', 'erfansanat-pro' ); ?></a>
				<span aria-hidden="true">/</span>
				<span><?php echo esc_html( $archive_title ); ?></span>
			</nav>
			<p class="es-eyebrow mt-7 text-es-brass-light"><?php esc_html_e( 'پروژه‌های روشنایی', 'erfansanat-pro' ); ?></p>
			<h1 class="mt-3 max-w-3xl text-4xl font-bold leading-tight text-white sm:text-5xl"><?php echo esc_html( $archive_title ); ?></h1>
			<p class="mt-5 max-w-2xl text-base leading-8 text-white/70"><?php esc_html_e( 'نمونه‌های پروژه را بر اساس نوع کاربری و محل اجرا مرور کنید.', 'erfansanat-pro' ); ?></p>
		</div>
	</header>

	<section class="es-section bg-es-paper" aria-labelledby="es-projects-list-title">
		<div class="es-container">
			<form class="es-project-filter" action="<?php echo esc_url( $archive_url ); ?>" method="get">
				<div class="es-project-filter__field">
					<label for="filter-project-type"><?php esc_html_e( 'نوع پروژه', 'erfansanat-pro' ); ?></label>
					<select id="filter-project-type" name="project_type">
						<option value=""><?php esc_html_e( 'همهٔ انواع پروژه', 'erfansanat-pro' ); ?></option>
						<?php if ( ! is_wp_error( $project_types ) && is_array( $project_types ) ) : ?>
							<?php foreach ( $project_types as $term ) : ?>
								<?php if ( $term instanceof WP_Term ) : ?>
									<option value="<?php echo esc_attr( $term->slug ); ?>" <?php selected( $type_slug, $term->slug ); ?>><?php echo esc_html( $term->name ); ?></option>
								<?php endif; ?>
							<?php endforeach; ?>
						<?php endif; ?>
					</select>
				</div>
				<div class="es-project-filter__field">
					<label for="filter-project-city"><?php esc_html_e( 'محل پروژه', 'erfansanat-pro' ); ?></label>
					<select id="filter-project-city" name="city">
						<option value=""><?php esc_html_e( 'همهٔ محل‌ها', 'erfansanat-pro' ); ?></option>
						<?php if ( ! is_wp_error( $cities ) && is_array( $cities ) ) : ?>
							<?php foreach ( $cities as $term ) : ?>
								<?php if ( $term instanceof WP_Term ) : ?>
									<option value="<?php echo esc_attr( $term->slug ); ?>" <?php selected( $city_slug, $term->slug ); ?>><?php echo esc_html( $term->name ); ?></option>
								<?php endif; ?>
							<?php endforeach; ?>
						<?php endif; ?>
					</select>
				</div>
				<button class="es-button--primary" type="submit"><?php esc_html_e( 'اعمال فیلتر', 'erfansanat-pro' ); ?></button>
				<?php if ( '' !== $type_slug || '' !== $city_slug ) : ?>
					<a class="es-filter-reset" href="<?php echo esc_url( $archive_url ); ?>"><?php esc_html_e( 'پاک‌کردن فیلترها', 'erfansanat-pro' ); ?></a>
				<?php endif; ?>
			</form>

			<div class="mt-10 flex items-end justify-between gap-4">
				<h2 id="es-projects-list-title" class="text-2xl font-bold text-es-ink"><?php esc_html_e( 'فهرست پروژه‌ها', 'erfansanat-pro' ); ?></h2>
				<p class="text-sm text-es-muted"><?php echo esc_html( number_format_i18n( (int) $projects_query->found_posts ) ); ?> <?php esc_html_e( 'پروژه', 'erfansanat-pro' ); ?></p>
			</div>

			<?php if ( $projects_query->have_posts() ) : ?>
				<div class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
					<?php while ( $projects_query->have_posts() ) : ?>
						<?php $projects_query->the_post(); ?>
						<article <?php post_class( 'es-card group' ); ?>>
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
								if ( is_array( $terms ) && isset( $terms[0] ) && $terms[0] instanceof WP_Term ) :
									?>
									<p class="text-xs font-semibold text-es-brass"><?php echo esc_html( $terms[0]->name ); ?></p>
								<?php endif; ?>
								<h3 class="mt-2 text-lg font-bold leading-7 text-es-ink"><a href="<?php the_permalink(); ?>" class="transition hover:text-es-brass"><?php echo esc_html( get_the_title() ); ?></a></h3>
								<p class="mt-2 line-clamp-3 text-sm leading-7 text-es-muted"><?php echo esc_html( get_the_excerpt() ); ?></p>
							</div>
						</article>
					<?php endwhile; ?>
				</div>

				<?php
				$pagination_args = array_filter(
					array(
						'project_type' => $type_slug,
						'city'         => $city_slug,
					)
				);
				$pagination = paginate_links(
					array(
						'total'      => (int) $projects_query->max_num_pages,
					'current'    => max( 1, absint( get_query_var( 'paged' ) ) ),
					'mid_size'   => 1,
					'prev_text'  => __( 'پروژه‌های جدیدتر', 'erfansanat-pro' ),
					'next_text'  => __( 'پروژه‌های قدیمی‌تر', 'erfansanat-pro' ),
					'add_args'   => $pagination_args,
					'type'       => 'list',
				)
				);
				if ( $pagination ) :
					?>
					<nav class="es-pagination mt-10" aria-label="<?php esc_attr_e( 'صفحه‌بندی پروژه‌ها', 'erfansanat-pro' ); ?>"><?php echo wp_kses_post( $pagination ); ?></nav>
				<?php endif; ?>
			<?php else : ?>
				<div class="es-empty-state mt-8">
					<h3 class="text-xl font-bold text-es-ink"><?php esc_html_e( 'پروژه‌ای با این فیلترها پیدا نشد', 'erfansanat-pro' ); ?></h3>
					<p class="mt-2 text-sm leading-7 text-es-muted"><?php esc_html_e( 'فیلترها را تغییر دهید یا همهٔ پروژه‌ها را ببینید.', 'erfansanat-pro' ); ?></p>
					<a class="es-button--primary mt-5" href="<?php echo esc_url( $archive_url ); ?>"><?php esc_html_e( 'نمایش همهٔ پروژه‌ها', 'erfansanat-pro' ); ?></a>
				</div>
			<?php endif; ?>
		</div>
	</section>
</main>
<?php
wp_reset_postdata();
get_footer();
