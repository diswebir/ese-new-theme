<?php
/**
 * Site search form.
 *
 * @package ErfanSanatPro
 * @since   1.0.0
 */

declare( strict_types = 1 );

$esp_unique_id = wp_unique_id( 'esp-search-' );

?>
<form
	role="search"
	method="get"
	class="esp-search"
	action="<?php echo esc_url( home_url( '/' ) ); ?>"
	data-esp-search
>
	<label class="screen-reader-text" for="<?php echo esc_attr( $esp_unique_id ); ?>">
		<?php esc_html_e( 'جستجو در سایت', 'erfansanat-pro' ); ?>
	</label>

	<input
		type="search"
		id="<?php echo esc_attr( $esp_unique_id ); ?>"
		class="esp-search__input"
		name="s"
		value="<?php echo esc_attr( get_search_query() ); ?>"
		placeholder="<?php esc_attr_e( 'نام محصول، پروژه یا کد کالا را جستجو کنید…', 'erfansanat-pro' ); ?>"
		autocomplete="off"
		data-esp-search-input
	/>

	<button type="submit" class="esp-search__submit">
		<span class="screen-reader-text"><?php esc_html_e( 'جستجو', 'erfansanat-pro' ); ?></span>
		<span aria-hidden="true">⌕</span>
	</button>
</form>
