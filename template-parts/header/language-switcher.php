<?php
/**
 * Language switcher driven by the legacy `hrefmeta_*` keys.
 *
 * @package ErfanSanatPro
 * @since   1.0.0
 *
 * @var array<string, mixed> $args Template arguments: `variant` => topbar|mobile.
 */

declare( strict_types = 1 );

use ErfanSanatPro\Hreflang\Alternate_Links;

$esp_variant = (string) ( $args['variant'] ?? 'topbar' );
$esp_items   = Alternate_Links::switcher_items();

if ( count( $esp_items ) < 2 ) {
	return;
}

$esp_current = '';

foreach ( $esp_items as $esp_item ) {
	if ( $esp_item['current'] ) {
		$esp_current = $esp_item['lang'];
		break;
	}
}

?>
<div class="esp-lang esp-lang--<?php echo esc_attr( $esp_variant ); ?>" data-esp-lang>
	<button
		type="button"
		class="esp-lang__toggle"
		data-esp-lang-toggle
		aria-expanded="false"
		aria-haspopup="true"
	>
		<span class="esp-lang__globe" aria-hidden="true">🌐</span>
		<span class="esp-lang__current">
			<?php
			foreach ( $esp_items as $esp_item ) {
				if ( $esp_item['lang'] === $esp_current ) {
					echo esc_html( $esp_item['label'] );
				}
			}
			?>
		</span>
	</button>

	<ul class="esp-lang__list" data-esp-lang-list hidden>
		<?php foreach ( $esp_items as $esp_item ) : ?>
			<li class="esp-lang__item">
				<a
					class="esp-lang__link<?php echo $esp_item['current'] ? ' is-current' : ''; ?>"
					href="<?php echo esc_url( $esp_item['url'] ); ?>"
					hreflang="<?php echo esc_attr( $esp_item['lang'] ); ?>"
					lang="<?php echo esc_attr( $esp_item['lang'] ); ?>"
					<?php echo $esp_item['current'] ? 'aria-current="true"' : ''; ?>
				>
					<?php echo esc_html( $esp_item['label'] ); ?>
				</a>
			</li>
		<?php endforeach; ?>
	</ul>
</div>
