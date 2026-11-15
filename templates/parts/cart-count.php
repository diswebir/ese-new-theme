<?php
/**
 * Cart item counter (fragment target).
 *
 * @package ErfanSanat
 *
 * @var array{count?: int} $args Rendered through `get_template_part()` or `View`.
 */

defined( 'ABSPATH' ) || exit;

$args = (array) ( $args ?? array() ); // phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis -- `$args` is provided by get_template_part().

$count = isset( $count ) ? (int) $count : (int) ( $args['count'] ?? erfan_cart_count() );
$count = max( 0, $count );
?>
<span class="icon-btn__count<?php echo 0 === $count ? ' is-empty' : ''; ?>" data-cart-count data-fragment-root aria-live="polite">
	<?php echo esc_html( erfan_number( $count ) ); ?>
</span>
