<?php
/**
 * Front page.
 *
 * Mirrors the live homepage structure: hero + product families, trust badges,
 * project grid, category tiles, statistics, featured products, the city band,
 * the latest articles and the lead form.
 *
 * @package ErfanSanat
 */

defined( 'ABSPATH' ) || exit;

get_header();

$erfan_projects = \ErfanSanat\Content\FrontPage::projects( 8 );
$erfan_products = \ErfanSanat\Content\FrontPage::featured_products();
$erfan_posts    = \ErfanSanat\Content\FrontPage::posts( 4 );
$erfan_sections = \ErfanSanat\Content\FrontPage::section( 'projects' );
?>
<div class="front-page">

	<?php get_template_part( 'templates/parts/hero' ); ?>

	<section class="section section--tight" aria-labelledby="erfan-badges-title">
		<div class="shell">
			<h2 class="section-title h5 text-center mb-8" id="erfan-badges-title"><?php esc_html_e( 'چرا عرفان صنعت؟', 'erfansanat' ); ?></h2>
			<?php do_action( 'erfan_sanat/front/trust_badges' ); ?>
		</div>
	</section>

	<?php if ( $erfan_projects ) : ?>
		<section class="section" aria-labelledby="erfan-projects-title">
			<div class="shell">
				<?php
				erfan_section_header(
					array(
						'eyebrow' => $erfan_sections['eyebrow'],
						'title'   => $erfan_sections['title'],
						'text'    => $erfan_sections['text'],
						'link'    => $erfan_sections['link'],
						'label'   => $erfan_sections['label'],
						'id'      => 'erfan-projects-title',
					)
				);
				?>

				<div class="projects-grid grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
					<?php foreach ( $erfan_projects as $erfan_project ) : ?>
						<?php get_template_part( 'templates/parts/card-project', null, array( 'post_id' => (int) $erfan_project->ID ) ); ?>
					<?php endforeach; ?>
				</div>

				<p class="mt-8 text-center">
					<a class="btn btn--outline btn--lg" href="<?php echo esc_url( erfan_archive_url( 'projects' ) ); ?>">
						<span><?php esc_html_e( 'مشاهدهٔ پروژه‌های بیشتر', 'erfansanat' ); ?></span>
						<?php echo erfan_icon( 'arrow-left', array( 'size' => 16 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</a>
				</p>
			</div>
		</section>
	<?php endif; ?>

	<section class="section section--muted" aria-labelledby="erfan-families-title">
		<div class="shell">
			<?php
			erfan_section_header(
				array(
					'eyebrow' => __( 'خانوادهٔ محصولات', 'erfansanat' ),
					'title'   => __( 'محصولات پرکاربرد پروژه‌های شهری', 'erfansanat' ),
					'text'    => __( 'ریسه بلوطی و فندقی، تونل و درخت نوری، گوی نورانی و خورشید نما — همه در گروه‌های زیر دسته‌بندی شده‌اند.', 'erfansanat' ),
					'id'      => 'erfan-families-title',
				)
			);
			?>

			<?php get_template_part( 'templates/parts/category-tiles' ); ?>
		</div>
	</section>

	<section class="section" aria-label="<?php esc_attr_e( 'آمار شرکت', 'erfansanat' ); ?>">
		<div class="shell">
			<?php get_template_part( 'templates/parts/stats-band' ); ?>
		</div>
	</section>

	<?php if ( $erfan_products ) : ?>
		<section class="section" aria-labelledby="erfan-featured-title">
			<div class="shell">
				<?php
				$erfan_product_section = \ErfanSanat\Content\FrontPage::section( 'products' );

				erfan_section_header(
					array(
						'eyebrow' => $erfan_product_section['eyebrow'],
						'title'   => $erfan_product_section['title'],
						'text'    => $erfan_product_section['text'],
						'link'    => $erfan_product_section['link'],
						'label'   => $erfan_product_section['label'],
						'id'      => 'erfan-featured-title',
					)
				);
				?>

				<div class="products-grid grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
					<?php foreach ( $erfan_products as $erfan_product ) : ?>
						<?php get_template_part( 'templates/parts/card-product', null, array( 'post_id' => (int) $erfan_product->ID ) ); ?>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<?php get_template_part( 'templates/parts/city-marquee' ); ?>

	<?php if ( $erfan_posts ) : ?>
		<section class="section" aria-labelledby="erfan-blog-title">
			<div class="shell">
				<?php
				$erfan_blog_section = \ErfanSanat\Content\FrontPage::section( 'blog' );

				erfan_section_header(
					array(
						'eyebrow' => $erfan_blog_section['eyebrow'],
						'title'   => $erfan_blog_section['title'],
						'text'    => $erfan_blog_section['text'],
						'link'    => $erfan_blog_section['link'],
						'label'   => $erfan_blog_section['label'],
						'id'      => 'erfan-blog-title',
					)
				);
				?>

				<div class="posts-grid grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
					<?php foreach ( $erfan_posts as $erfan_post ) : ?>
						<?php get_template_part( 'templates/parts/card-post', null, array( 'post_id' => (int) $erfan_post->ID ) ); ?>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<section class="section" id="pishfactor" aria-labelledby="erfan-home-form-title">
		<div class="shell">
			<div class="grid gap-10 lg:grid-cols-2 lg:items-start">
				<div>
					<?php
					erfan_section_header(
						array(
							'eyebrow' => __( 'پیش‌فاکتور', 'erfansanat' ),
							'title'   => __( 'قیمت‌گذاری پروژه‌ای و پیش‌فاکتور رسمی', 'erfansanat' ),
							'text'    => __( 'برای پروژه‌های شهری و سفارش‌های حجمی، بر اساس متراژ و شرایط نصب قیمت‌گذاری ویژه انجام می‌شود. فرم را پر کنید تا کارشناس فروش با شما تماس بگیرد.', 'erfansanat' ),
							'id'      => 'erfan-home-form-title',
						)
					);
					?>

					<?php get_template_part( 'templates/parts/trust-badges', null, array( 'columns' => 2, 'badges' => array_slice( \ErfanSanat\Content\FrontPage::trust_badges(), 0, 4 ) ) ); ?>
				</div>

				<?php
				get_template_part(
					'templates/parts/form-lead',
					null,
					array(
						'type'     => 'quote',
						'title'    => __( 'درخواست پیش‌فاکتور', 'erfansanat' ),
						'subtitle' => __( 'اطلاعات پروژه را ثبت کنید؛ حداکثر تا یک روز کاری پاسخ می‌دهیم.', 'erfansanat' ),
					)
				);
				?>
			</div>
		</div>
	</section>

	<?php get_template_part( 'templates/parts/contact-block' ); ?>
</div>
<?php
get_footer();
