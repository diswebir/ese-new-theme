<?php
/** Universal published content card. @package ErfanSanatPro */
defined('ABSPATH') || exit;
$card_product = 'product' === get_post_type() && function_exists('wc_get_product') ? wc_get_product(get_the_ID()) : false;
if ($card_product && !$card_product->is_visible()) { return; }
if ('projects' === get_post_type()) {
	get_template_part('template-parts/project-card');
	return;
}
?>
<article <?php post_class('es-card overflow-hidden flex flex-col'); ?>>
	<?php if (has_post_thumbnail()) : ?><a href="<?php the_permalink(); ?>" class="block aspect-[4/3] overflow-hidden" tabindex="-1" aria-hidden="true"><?php the_post_thumbnail('erfansanat-project-card', array('class' => 'h-full w-full object-cover transition-transform duration-500 hover:scale-105')); ?></a><?php endif; ?>
	<div class="p-6 flex flex-col gap-4 flex-1">
		<h2 class="text-xl font-bold"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
		<?php if ($card_product) : ?><div class="text-brass-600 font-bold"><?php echo wp_kses_post($card_product->get_price_html()); ?></div><?php endif; ?>
		<p class="text-sm leading-7 text-graphite-600"><?php echo esc_html(wp_trim_words(get_the_excerpt(), 24)); ?></p>
		<a class="text-brass-600 font-semibold mt-auto" href="<?php the_permalink(); ?>"><?php esc_html_e('مشاهده جزئیات', 'erfansanat-pro'); ?> <span aria-hidden="true">←</span></a>
	</div>
</article>
