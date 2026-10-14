<?php
/**
 * Base fallback template (blog index, archives and search results).
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

get_header();

$erfansanat_has_sidebar = is_active_sidebar('sidebar-blog');
?>
<div class="es-container py-12">
	<header class="mb-10 max-w-3xl">
		<?php if (is_home() && ! is_front_page()) : ?>
			<h1 class="es-section-title"><?php single_post_title(); ?></h1>
		<?php elseif (is_search()) : ?>
			<h1 class="es-section-title">
				<?php
				printf(
					/* translators: %s: search phrase. */
					esc_html__('نتایج جستجو برای «%s»', 'erfansanat-pro'),
					esc_html(get_search_query())
				);
				?>
			</h1>
		<?php elseif (is_archive()) : ?>
			<h1 class="es-section-title"><?php echo wp_kses_post(get_the_archive_title()); ?></h1>
			<?php
			$erfansanat_archive_description = get_the_archive_description();

			if ('' !== $erfansanat_archive_description) :
				?>
				<div class="mt-4 text-sm leading-7 text-graphite-600"><?php echo wp_kses_post($erfansanat_archive_description); ?></div>
			<?php endif; ?>
		<?php else : ?>
			<h1 class="es-section-title"><?php esc_html_e('آخرین مطالب', 'erfansanat-pro'); ?></h1>
		<?php endif; ?>
	</header>

	<div class="<?php echo $erfansanat_has_sidebar ? 'grid gap-10 lg:grid-cols-[2fr_1fr]' : ''; ?>">
		<div>
			<?php if (have_posts()) : ?>
				<div class="grid gap-6 sm:grid-cols-2 <?php echo $erfansanat_has_sidebar ? '' : 'lg:grid-cols-3'; ?>">
					<?php
					while (have_posts()) :
						the_post();
						?>
						<article id="post-<?php the_ID(); ?>" <?php post_class('es-card flex flex-col overflow-hidden'); ?>>
							<?php if (has_post_thumbnail()) : ?>
								<a class="block aspect-[16/10] overflow-hidden" href="<?php the_permalink(); ?>" aria-hidden="true" tabindex="-1">
									<?php the_post_thumbnail('erfansanat-project-card', array( 'class' => 'h-full w-full object-cover transition-transform duration-500 ease-luxury hover:scale-105' )); ?>
								</a>
							<?php endif; ?>

							<div class="flex flex-1 flex-col gap-3 p-5">
								<?php
								$erfansanat_terms = get_the_category();

								if (array() !== $erfansanat_terms) :
									?>
									<span class="es-badge self-start"><?php echo esc_html($erfansanat_terms[0]->name); ?></span>
								<?php endif; ?>

								<h2 class="text-base font-bold leading-7">
									<a class="hover:text-brass-600" href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
								</h2>

								<div class="text-sm leading-7 text-graphite-600">
									<?php echo esc_html(wp_trim_words(get_the_excerpt(), 24, '…')); ?>
								</div>

								<div class="mt-auto flex items-center justify-between pt-2 text-2xs text-graphite-400">
									<time datetime="<?php echo esc_attr(get_the_date(DATE_W3C)); ?>">
										<?php echo esc_html(\ErfanSanat\Theme\Core\Format::digits(get_the_date())); ?>
									</time>
									<a class="font-semibold text-brass-600 hover:text-brass-500" href="<?php the_permalink(); ?>">
										<?php esc_html_e('ادامه مطلب', 'erfansanat-pro'); ?>
									</a>
								</div>
							</div>
						</article>
						<?php
					endwhile;
					?>
				</div>

				<div class="mt-10">
					<?php
					the_posts_pagination(
						array(
							'mid_size'           => 1,
							'prev_text'          => esc_html__('قبلی', 'erfansanat-pro'),
							'next_text'          => esc_html__('بعدی', 'erfansanat-pro'),
							'screen_reader_text' => esc_html__('پیمایش نوشته‌ها', 'erfansanat-pro'),
						)
					);
					?>
				</div>
			<?php else : ?>
				<div class="es-card p-8 text-center">
					<p class="text-graphite-600"><?php esc_html_e('موردی مطابق جستجوی شما یافت نشد.', 'erfansanat-pro'); ?></p>
					<div class="mx-auto mt-6 max-w-md"><?php get_search_form(); ?></div>
				</div>
			<?php endif; ?>
		</div>

		<?php if ($erfansanat_has_sidebar) : ?>
			<aside class="es-sidebar space-y-6" aria-label="<?php esc_attr_e('ستون کناری', 'erfansanat-pro'); ?>">
				<?php dynamic_sidebar('sidebar-blog'); ?>
			</aside>
		<?php endif; ?>
	</div>
</div>
<?php
get_footer();
