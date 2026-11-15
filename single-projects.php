<?php
/**
 * Single project.
 *
 * Mirrors the live layout: title, specification box («اطلاعات این پروژه»),
 * gallery, description with show more/less, the products used in the project,
 * same-city projects, the project order form, previous/next navigation and
 * comments.
 *
 * @package ErfanSanat
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();

	$erfan_project_id = (int) get_the_ID();
	$erfan_gallery    = \ErfanSanat\Data\Meta\ProjectMeta::gallery( $erfan_project_id );
	$erfan_specs      = erfan_project_specs( $erfan_project_id );
	$erfan_products   = erfan_related_products( $erfan_project_id, 8 );
	$erfan_same_city  = \ErfanSanat\Content\Projects::same_city_projects( $erfan_project_id, 4 );
	$erfan_adjacent   = \ErfanSanat\Content\Projects::adjacent( $erfan_project_id );
	$erfan_cities     = get_the_terms( $erfan_project_id, 'city' );
	$erfan_city_name  = ( is_array( $erfan_cities ) && $erfan_cities ) ? $erfan_cities[0]->name : '';
	$erfan_content    = apply_filters( 'the_content', get_the_content() );
	?>
	<article <?php post_class( 'project-single' ); ?>>
		<header class="project-single__header section section--tight">
			<div class="shell">
				<?php get_template_part( 'templates/parts/breadcrumbs' ); ?>

				<h1 class="project-single__title h1 mt-4"><?php the_title(); ?></h1>

				<p class="project-single__meta text-sm text-content-muted mt-3">
					<time datetime="<?php echo esc_attr( (string) get_the_date( 'c' ) ); ?>"><?php echo esc_html( erfan_jalali_date( (string) get_the_date( 'Y-m-d H:i:s' ), 'j F Y' ) ); ?></time>
					<span aria-hidden="true">·</span>
					<?php
					printf(
						/* translators: %s: number of views. */
						esc_html__( 'بازدید : %s', 'erfansanat' ),
						esc_html( erfan_views( $erfan_project_id ) )
					);
					?>
				</p>
			</div>
		</header>

		<?php if ( $erfan_gallery ) : ?>
			<section class="section section--tight" aria-label="<?php esc_attr_e( 'گالری پروژه', 'erfansanat' ); ?>">
				<div class="shell">
					<div class="project-gallery">
						<figure class="project-gallery__lead media-frame media-frame--16x9">
							<?php
							echo wp_kses_post(
								(string) wp_get_attachment_image(
									(int) $erfan_gallery[0],
									'erfan-project-wide',
									false,
									array(
										'class'         => 'project-gallery__image',
										'alt'           => get_the_title( $erfan_project_id ),
										'fetchpriority' => 'high',
										'decoding'      => 'async',
									)
								)
							);
							?>
						</figure>

						<?php if ( count( $erfan_gallery ) > 1 ) : ?>
							<ul class="project-gallery__thumbs grid grid-cols-3 gap-3 sm:grid-cols-5">
								<?php foreach ( $erfan_gallery as $erfan_image_id ) : ?>
									<li class="project-gallery__item">
										<a
											href="<?php echo esc_url( (string) wp_get_attachment_image_url( (int) $erfan_image_id, 'erfan-project-wide' ) ); ?>"
											data-gallery-item
											data-gallery-group="project-<?php echo esc_attr( (string) $erfan_project_id ); ?>"
											data-gallery-full="<?php echo esc_url( (string) wp_get_attachment_image_url( (int) $erfan_image_id, 'full' ) ); ?>"
											data-gallery-caption="<?php echo esc_attr( get_the_title( $erfan_project_id ) ); ?>"
										>
											<?php
											echo wp_kses_post(
												(string) wp_get_attachment_image(
													(int) $erfan_image_id,
													'erfan-project-thumb',
													false,
													array(
														'class'   => 'project-gallery__thumb',
														'loading' => 'lazy',
														'alt'     => get_the_title( $erfan_project_id ),
													)
												)
											);
											?>
										</a>
									</li>
								<?php endforeach; ?>
							</ul>
						<?php endif; ?>
					</div>
				</div>
			</section>
		<?php endif; ?>

		<section class="section section--tight">
			<div class="shell">
				<div class="grid gap-10 lg:grid-cols-[1fr_360px] lg:items-start">
					<div class="project-single__content">
						<?php if ( $erfan_specs ) : ?>
							<div class="project-specs" aria-labelledby="erfan-project-specs-title">
								<h2 class="h5 mb-4" id="erfan-project-specs-title"><?php esc_html_e( 'اطلاعات این پروژه :', 'erfansanat' ); ?></h2>

								<dl class="project-specs__list spec-list overflow-hidden rounded-lg border border-border">
									<?php foreach ( $erfan_specs as $erfan_spec ) : ?>
										<div class="spec-list__row">
											<dt class="spec-list__key"><?php echo esc_html( $erfan_spec['label'] ); ?></dt>
											<dd class="spec-list__value">
												<?php if ( ! empty( $erfan_spec['url'] ) ) : ?>
													<a href="<?php echo esc_url( (string) $erfan_spec['url'] ); ?>"><?php echo esc_html( $erfan_spec['value'] ); ?></a>
												<?php else : ?>
													<?php echo esc_html( $erfan_spec['value'] ); ?>
												<?php endif; ?>
											</dd>
										</div>
									<?php endforeach; ?>
								</dl>
							</div>
						<?php endif; ?>

						<?php if ( '' !== trim( wp_strip_all_tags( $erfan_content ) ) ) : ?>
							<div class="project-single__description mt-10" data-collapse>
								<h2 class="h5 mb-4"><?php esc_html_e( 'توضیحات پروژه', 'erfansanat' ); ?></h2>

								<div class="entry-content" data-collapse-content>
									<?php echo wp_kses_post( $erfan_content ); ?>
								</div>

								<button type="button" class="btn btn--ghost btn--sm mt-4" data-collapse-toggle hidden>
									<span data-collapse-label><?php esc_html_e( 'نمایش بیشتر', 'erfansanat' ); ?></span>
								</button>
							</div>
						<?php endif; ?>

						<?php if ( $erfan_products ) : ?>
							<div class="mt-12">
								<h2 class="h5 mb-5"><?php esc_html_e( 'محصولات مورد استفاده در این پروژه', 'erfansanat' ); ?></h2>

								<ul class="project-products grid gap-4 sm:grid-cols-2">
									<?php foreach ( $erfan_products as $erfan_product ) : ?>
										<li class="project-products__item">
											<a class="project-products__link card card--interactive" href="<?php echo esc_url( (string) get_permalink( $erfan_product ) ); ?>">
												<span class="project-products__media media-frame media-frame--1x1">
													<?php echo wp_kses_post( (string) get_the_post_thumbnail( $erfan_product, 'erfan-product-thumb', array( 'loading' => 'lazy' ) ) ); ?>
												</span>

												<span class="project-products__body">
													<span class="project-products__title h6"><?php echo esc_html( get_the_title( $erfan_product ) ); ?></span>
													<span class="project-products__meta text-xs text-content-muted">
														<?php
														printf(
															/* translators: %s: number of views. */
															esc_html__( 'بازدید : %s', 'erfansanat' ),
															esc_html( erfan_views( (int) $erfan_product->ID ) )
														);
														?>
													</span>
												</span>
											</a>
										</li>
									<?php endforeach; ?>
								</ul>
							</div>
						<?php endif; ?>
					</div>

					<aside class="project-single__aside lg:sticky lg:top-24">
						<div class="card card--raised p-6">
							<h2 class="h6"><?php esc_html_e( 'سفارش پروژه‌ای مشابه', 'erfansanat' ); ?></h2>
							<p class="text-sm text-content-muted mt-2">
								<?php esc_html_e( 'برای پروژه‌های شهری، قیمت بر اساس متراژ و شرایط نصب تعیین می‌شود.', 'erfansanat' ); ?>
							</p>

							<div class="mt-5">
								<?php
								get_template_part(
									'templates/parts/form-lead',
									null,
									array(
										'type'      => 'quote',
										'title'     => '',
										'subtitle'  => '',
										'compact'   => true,
										'project_id' => $erfan_project_id,
										'class'     => 'lead-form--aside',
									)
								);
								?>
							</div>

							<div class="mt-5 flex flex-wrap gap-2">
								<?php get_template_part( 'templates/parts/phone-button', null, array( 'style' => 'btn--outline btn--sm' ) ); ?>

								<a class="btn btn--ghost btn--sm" href="<?php echo esc_url( erfan_whatsapp_link( sprintf( /* translators: %s: project title. */ __( 'سلام، دربارهٔ پروژهٔ «%s» سؤال داشتم.', 'erfansanat' ), get_the_title() ) ) ); ?>" target="_blank" rel="noopener noreferrer">
									<?php echo erfan_icon( 'whatsapp', array( 'size' => 16 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
									<span><?php esc_html_e( 'واتس‌اپ', 'erfansanat' ); ?></span>
								</a>
							</div>
						</div>
					</aside>
				</div>
			</div>
		</section>

		<?php if ( $erfan_same_city ) : ?>
			<section class="section section--muted" aria-labelledby="erfan-same-city-title">
				<div class="shell">
					<?php
					erfan_section_header(
						array(
							'title' => $erfan_city_name
								? sprintf( /* translators: %s: city name. */ __( 'پروژه‌های مشابه در %s', 'erfansanat' ), $erfan_city_name )
								: __( 'پروژه‌های مشابه', 'erfansanat' ),
							'id'    => 'erfan-same-city-title',
						)
					);
					?>

					<div class="projects-grid grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
						<?php foreach ( $erfan_same_city as $erfan_related ) : ?>
							<?php get_template_part( 'templates/parts/card-project', null, array( 'post_id' => (int) $erfan_related->ID ) ); ?>
						<?php endforeach; ?>
					</div>
				</div>
			</section>
		<?php endif; ?>

		<?php if ( $erfan_adjacent['previous'] || $erfan_adjacent['next'] ) : ?>
			<nav class="project-single__nav section section--tight" aria-label="<?php esc_attr_e( 'پیمایش پروژه‌ها', 'erfansanat' ); ?>">
				<div class="shell">
					<div class="project-single__nav-inner flex items-center justify-between gap-4">
						<?php if ( $erfan_adjacent['previous'] ) : ?>
							<a class="project-single__nav-link project-single__nav-link--prev" href="<?php echo esc_url( (string) get_permalink( $erfan_adjacent['previous'] ) ); ?>">
								<?php echo erfan_icon( 'arrow-right', array( 'size' => 18 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								<span class="clamp-1"><?php echo esc_html( get_the_title( $erfan_adjacent['previous'] ) ); ?></span>
							</a>
						<?php else : ?>
							<span></span>
						<?php endif; ?>

						<?php if ( $erfan_adjacent['next'] ) : ?>
							<a class="project-single__nav-link project-single__nav-link--next text-left" href="<?php echo esc_url( (string) get_permalink( $erfan_adjacent['next'] ) ); ?>">
								<span class="clamp-1"><?php echo esc_html( get_the_title( $erfan_adjacent['next'] ) ); ?></span>
								<?php echo erfan_icon( 'arrow-left', array( 'size' => 18 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</a>
						<?php endif; ?>
					</div>
				</div>
			</nav>
		<?php endif; ?>

		<?php if ( comments_open() || (int) get_comments_number() > 0 ) : ?>
			<section class="section section--tight">
				<div class="shell shell--narrow">
					<?php comments_template(); ?>
				</div>
			</section>
		<?php endif; ?>
	</article>
	<?php
endwhile;

get_footer();
