<?php
/**
 * Inline search form (sidebar / 404 pages).
 *
 * @package ErfanSanat
 *
 * @var string $placeholder
 * @var string $label
 */

defined( 'ABSPATH' ) || exit;

$args = (array) ( $args ?? array() ); // phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis -- `$args` is provided by get_template_part().

$placeholder = (string) ( $args['placeholder'] ?? __( 'جست‌وجو…', 'erfansanat' ) );
$label       = (string) ( $args['label'] ?? __( 'جست‌وجو در سایت', 'erfansanat' ) );
?>
<form class="search-form" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label class="screen-reader-text" for="erfan-search-<?php echo esc_attr( (string) wp_unique_id() ); ?>"><?php echo esc_html( $label ); ?></label>

	<div class="search-form__inner flex items-center">
		<input
			class="search-form__input field__control"
			id="erfan-search-<?php echo esc_attr( (string) wp_unique_id() ); ?>"
			type="search"
			name="s"
			value="<?php echo esc_attr( get_search_query() ); ?>"
			placeholder="<?php echo esc_attr( $placeholder ); ?>"
		>

		<button class="btn btn--primary search-form__submit" type="submit">
			<?php echo erfan_icon( 'search', array( 'size' => 18 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<span class="screen-reader-text"><?php esc_html_e( 'جست‌وجو', 'erfansanat' ); ?></span>
		</button>
	</div>
</form>
