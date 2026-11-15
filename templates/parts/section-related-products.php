<?php
/**
 * Related products section (project single, product single).
 *
 * @package ErfanSanat
 *
 * @var string     $title
 * @var string     $subtitle
 * @var \WP_Post[] $products
 * @var \WP_Post[] $projects Legacy key used by the project single caller.
 * @var string     $nav_label
 * @var string     $nav_url
 */

defined( 'ABSPATH' ) || exit;

/* `$args` is provided by `get_template_part()`; `View::render()` extracts the same keys. */
$args = (array) ( $args ?? array() );

$items = (array) ( $products ?? $projects ?? array() );

if ( ! $items ) {
	return;
}

$title = (string) ( $title ?? $args['title'] ?? __( 'محصولات مرتبط', 'erfansanat' ) );
$subtitle = (string) ( $subtitle ?? $args['subtitle'] ?? '' );
$nav_label = (string) ( $nav_label ?? $args['nav_label'] ?? '' );
$nav_url = (string) ( $nav_url ?? $args['nav_url'] ?? '' );
?>
<section class="section section--tight">
	<div class="shell">
		<?php
		erfan_section_header(
			array(
				'title' => $title,
				'text'  => $subtitle,
				'link'  => $nav_url,
				'label' => '' !== $nav_label ? $nav_label : __( 'مشاهدهٔ همه', 'erfansanat' ),
			)
		);
		?>

		<div class="products-grid grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
			<?php foreach ( $items as $item ) : ?>
				<?php
				$item_id = $item instanceof \WP_Post ? (int) $item->ID : (int) $item;

				if ( 'product' === get_post_type( $item_id ) ) {
					get_template_part( 'templates/parts/card-product', null, array( 'post_id' => $item_id ) );
				} else {
					get_template_part( 'templates/parts/card-project', null, array( 'post_id' => $item_id ) );
				}
				?>
			<?php endforeach; ?>
		</div>
	</div>
</section>
