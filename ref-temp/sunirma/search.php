<?php
/**
 * Search results.
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

get_header();

global $wp_query;
sanirma_page_hero(
	array(
		'eyebrow' => sanirma_opt( 'search_title', 'نتایج جستجو' ),
		'title'   => 'جستجو برای: ' . get_search_query(),
		'desc'    => sprintf( '%s نتیجه پیدا شد.', sanirma_num( (int) $wp_query->found_posts ) ),
		'compact' => true,
	)
);

$container = sanirma_container();
?>
<section class="bg-night-900 py-14 md:py-20">
	<div class="<?php echo esc_attr( $container ); ?> mx-auto px-5 md:px-8">
		<div class="max-w-xl mb-10"><?php get_search_form(); ?></div>

		<?php if ( have_posts() ) : ?>
			<div class="grid gap-4">
				<?php
				while ( have_posts() ) :
					the_post();
					$type_obj = get_post_type_object( get_post_type() );
					?>
					<a class="card-lift block rounded-2xl border border-cream/10 bg-night-800/50 p-6 hover:border-solar/40" href="<?php the_permalink(); ?>">
						<span class="text-[11px] font-bold text-solar"><?php echo esc_html( $type_obj ? $type_obj->labels->singular_name : '' ); ?></span>
						<h2 class="mt-1 font-bold text-lg text-cream"><?php the_title(); ?></h2>
						<p class="mt-2 text-[13px] leading-7 text-sage"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 30 ) ); ?></p>
					</a>
					<?php
				endwhile;
				?>
			</div>
			<?php sanirma_pagination(); ?>
		<?php else : ?>
			<?php get_template_part( 'template-parts/parts/empty', null, array( 'text' => 'نتیجه‌ای برای این عبارت پیدا نشد. عبارت دیگری را امتحان کنید یا با ما تماس بگیرید.' ) ); ?>
		<?php endif; ?>
	</div>
</section>
<?php
get_footer();
