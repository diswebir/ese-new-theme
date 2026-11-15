<?php
/**
 * Product card (shop grid, carousels, related products).
 *
 * @package ErfanSanat
 *
 * @var int    $post_id
 * @var string $context
 * @var string $size
 */

defined( 'ABSPATH' ) || exit;

/* `$args` is provided by `get_template_part()`; `View::render()` extracts the same keys. */
$args = (array) ( $args ?? array() );

$post_id = (int) ( $post_id ?? $args['post_id'] ?? get_the_ID() );
$size = (string) ( $size ?? $args['size'] ?? 'erfan-product-card' );

if ( $post_id <= 0 || ! function_exists( 'wc_get_product' ) ) {
	return;
}

$product = wc_get_product( $post_id );

if ( ! $product instanceof \WC_Product ) {
	return;
}

$inquiry_only = erfan_is_inquiry_only( $post_id );
$is_on_sale   = $product->is_on_sale();
$is_new       = strtotime( (string) $product->get_date_created() ) > strtotime( '-45 days' );
$english      = \ErfanSanat\Data\Meta\ProductMeta::english_title( $post_id );
$subtitle     = \ErfanSanat\Data\Meta\ProductMeta::subtitle( $post_id );
$categories   = get_the_terms( $post_id, 'product_cat' );
$category     = ( is_array( $categories ) && $categories ) ? $categories[0] : null;
?>
<article <?php post_class( 'product-card card card--interactive', $post_id ); ?>>
	<div class="product-card__media card__media media-frame">
		<a class="product-card__link" href="<?php echo esc_url( (string) get_permalink( $post_id ) ); ?>" tabindex="-1" aria-hidden="true">
			<?php
			$thumb = $product->get_image( $size, array( 'class' => 'product-card__image', 'loading' => 'lazy' ) );

			if ( '' !== (string) $thumb ) {
				echo wp_kses_post( $thumb );
			} else {
				echo '<span class="product-card__placeholder"></span>';
			}
			?>
		</a>

		<div class="product-card__flags card__flags">
			<?php if ( $is_on_sale ) : ?>
				<span class="badge badge--sale"><?php esc_html_e( 'فروش ویژه', 'erfansanat' ); ?></span>
			<?php endif; ?>

			<?php if ( $is_new ) : ?>
				<span class="badge badge--new"><?php esc_html_e( 'جدید', 'erfansanat' ); ?></span>
			<?php endif; ?>

			<?php if ( $inquiry_only ) : ?>
				<span class="badge badge--out"><?php esc_html_e( 'استعلامی', 'erfansanat' ); ?></span>
			<?php endif; ?>

			<?php do_action( 'erfan_sanat/product/badges', $post_id ); ?>
		</div>

		<?php if ( '' !== (string) \ErfanSanat\Data\Meta\ProductMeta::sale_deadline_iso( $post_id ) && \ErfanSanat\Data\Meta\ProductMeta::has_active_deadline( $post_id ) ) : ?>
			<span
				class="product-card__countdown countdown countdown--sm"
				data-countdown
				data-deadline="<?php echo esc_attr( (string) \ErfanSanat\Data\Meta\ProductMeta::sale_deadline_iso( $post_id ) ); ?>"
			>
				<span class="countdown__label"><?php esc_html_e( 'پایان فروش ویژه', 'erfansanat' ); ?></span>
				<span class="countdown__units" data-countdown-units></span>
			</span>
		<?php endif; ?>
	</div>

	<div class="product-card__body card__body">
		<?php if ( $category instanceof \WP_Term ) : ?>
			<a class="product-card__cat" href="<?php echo esc_url( (string) get_term_link( $category ) ); ?>"><?php echo esc_html( $category->name ); ?></a>
		<?php endif; ?>

		<h3 class="product-card__title card__title h6">
			<a href="<?php echo esc_url( (string) get_permalink( $post_id ) ); ?>"><?php echo esc_html( $product->get_name() ); ?></a>
		</h3>

		<?php if ( '' !== $subtitle ) : ?>
			<p class="product-card__subtitle clamp-2"><?php echo esc_html( $subtitle ); ?></p>
		<?php elseif ( '' !== $english ) : ?>
			<p class="product-card__model label-latin" dir="ltr"><?php echo esc_html( $english ); ?></p>
		<?php endif; ?>

		<div class="product-card__footer card__footer">
			<?php
			if ( $inquiry_only ) {
				printf(
					'<span class="price price--on-request">%s</span>',
					esc_html__( 'استعلام قیمت', 'erfansanat' )
				);
			} else {
				echo wp_kses_post( $product->get_price_html() );
			}
			?>
		</div>
	</div>

	<div class="product-card__actions card__actions">
		<?php if ( $inquiry_only || ! $product->is_purchasable() || ! $product->is_in_stock() ) : ?>
			<a class="btn btn--accent btn--sm btn--block" href="<?php echo esc_url( erfan_quote_url( $post_id ) ); ?>">
				<?php echo erfan_icon( 'file', array( 'size' => 16 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span><?php esc_html_e( 'استعلام قیمت', 'erfansanat' ); ?></span>
			</a>
		<?php elseif ( $product->is_type( 'simple' ) ) : ?>
			<?php
			printf(
				'<button type="button" class="btn btn--primary btn--sm btn--block" data-add-to-cart data-product-id="%1$d" data-product-name="%2$s">%3$s<span>%4$s</span></button>',
				(int) $post_id,
				esc_attr( $product->get_name() ),
				erfan_icon( 'cart', array( 'size' => 16 ) ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				esc_html__( 'افزودن به سبد', 'erfansanat' )
			);
			?>
		<?php else : ?>
			<a class="btn btn--primary btn--sm btn--block" href="<?php echo esc_url( (string) get_permalink( $post_id ) ); ?>">
				<?php echo erfan_icon( 'sliders', array( 'size' => 16 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span><?php esc_html_e( 'انتخاب گزینه‌ها', 'erfansanat' ); ?></span>
			</a>
		<?php endif; ?>

		<a class="product-card__details link-arrow" href="<?php echo esc_url( (string) get_permalink( $post_id ) ); ?>">
			<span><?php esc_html_e( 'مشاهدهٔ جزئیات', 'erfansanat' ); ?></span>
		</a>
	</div>
</article>
