<?php
/**
 * Phone call button.
 *
 * @package ErfanSanat
 *
 * @var array{style?: string} $args Passed through `get_template_part()`.
 */

defined( 'ABSPATH' ) || exit;

$args = (array) ( $args ?? array() ); // phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis -- `$args` is provided by get_template_part().

$style = (string) ( $args['style'] ?? 'btn--outline' );
$phone = (string) erfan_company( 'phone' );

if ( '' === $phone ) {
	return;
}
?>
<a class="btn <?php echo esc_attr( $style ); ?> btn--lg" href="<?php echo esc_url( erfan_tel_link() ); ?>">
	<?php echo erfan_icon( 'phone', array( 'size' => 18 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	<strong dir="ltr"><?php echo esc_html( erfan_fa_digits( $phone ) ); ?></strong>
</a>
