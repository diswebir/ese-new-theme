<?php
/**
 * Search form.
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;
?>
<form role="search" method="get" class="sanirma-searchform flex items-center gap-2" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label class="sr-only" for="snr-s-<?php echo esc_attr( wp_unique_id() ); ?>">جستجو</label>
	<input type="search" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="جستجو در سایت…"
		class="flex-1 rounded-full bg-night-900 border border-cream/15 px-5 py-3 text-sm text-cream outline-none focus:border-solar transition-colors" />
	<button type="submit" class="rounded-full bg-solar text-night-950 px-5 py-3 text-sm font-black hover:bg-gold transition-colors">جستجو</button>
</form>
