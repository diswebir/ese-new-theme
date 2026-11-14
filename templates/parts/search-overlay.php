<?php
/**
 * Full-screen live search overlay.
 *
 * @package ErfanSanat
 */

defined( 'ABSPATH' ) || exit;
?>
<div id="erfan-search" class="erfan-search" data-overlay role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'جست‌وجوی محصولات و پروژه‌ها', 'erfansanat' ); ?>" hidden>
	<div class="erfan-search__backdrop" data-overlay-backdrop></div>

	<div class="erfan-search__panel">
		<form class="erfan-search__form" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>" data-live-search-form>
			<label class="screen-reader-text" for="erfan-search-input"><?php esc_html_e( 'عبارت جست‌وجو', 'erfansanat' ); ?></label>

			<span class="erfan-search__icon" aria-hidden="true">
				<?php echo erfan_icon( 'search', array( 'size' => 22 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</span>

			<input
				class="erfan-search__input"
				id="erfan-search-input"
				type="search"
				name="s"
				value=""
				autocomplete="off"
				enterkeyhint="search"
				placeholder="<?php esc_attr_e( 'نام محصول، پروژه یا دسته‌بندی را بنویسید…', 'erfansanat' ); ?>"
				data-live-search-input
				aria-controls="erfan-search-results"
				aria-autocomplete="list"
			>

			<button type="button" class="icon-btn icon-btn--plain" data-search-close>
				<?php echo erfan_icon( 'close', array( 'size' => 20 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span class="screen-reader-text"><?php esc_html_e( 'بستن جست‌وجو', 'erfansanat' ); ?></span>
			</button>
		</form>

		<div class="erfan-search__body">
			<p class="screen-reader-text" role="status" data-live-search-status></p>

			<div class="erfan-search__results" id="erfan-search-results" data-live-search-results></div>

			<a class="erfan-search__all btn btn--outline btn--sm" href="<?php echo esc_url( home_url( '/' ) ); ?>" data-live-search-all data-search-all="<?php echo esc_url( home_url( '/' ) ); ?>" hidden>
				<span><?php esc_html_e( 'مشاهدهٔ همهٔ نتایج', 'erfansanat' ); ?></span>
				<?php echo erfan_icon( 'arrow-left', array( 'size' => 16 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</a>
		</div>
	</div>
</div>
