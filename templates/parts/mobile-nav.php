<?php
/**
 * Mobile navigation drawer.
 *
 * @package ErfanSanat
 */

defined( 'ABSPATH' ) || exit;

$erfan_location = has_nav_menu( 'mobile' ) ? 'mobile' : 'primary';
$erfan_searches = erfan_popular_searches();
?>
<div id="erfan-mobile-nav" class="erfan-drawer erfan-drawer--nav" data-overlay role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'منوی موبایل', 'erfansanat' ); ?>" hidden>
	<div class="erfan-backdrop" data-overlay-backdrop></div>

	<div class="erfan-drawer__panel">
		<header class="erfan-drawer__header">
			<p class="erfan-drawer__title h6"><?php esc_html_e( 'منو', 'erfansanat' ); ?></p>

			<button type="button" class="icon-btn icon-btn--plain" data-overlay-close>
				<?php echo erfan_icon( 'close', array( 'size' => 20 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span class="screen-reader-text"><?php esc_html_e( 'بستن منو', 'erfansanat' ); ?></span>
			</button>
		</header>

		<div class="erfan-drawer__body">
			<nav class="mobile-menu" aria-label="<?php esc_attr_e( 'منوی موبایل', 'erfansanat' ); ?>">
				<?php erfan_menu( $erfan_location, array( 'menu_class' => 'nav__list nav__list--mobile' ) ); ?>
			</nav>

			<?php if ( $erfan_searches ) : ?>
				<div class="mobile-menu__block mt-6">
					<p class="eyebrow"><?php esc_html_e( 'جست‌وجوهای پرطرفدار', 'erfansanat' ); ?></p>
					<ul class="flex flex-wrap gap-2 mt-3">
						<?php foreach ( $erfan_searches as $erfan_term ) : ?>
							<li>
								<a class="chip" href="<?php echo esc_url( add_query_arg( 's', $erfan_term, home_url( '/' ) ) ); ?>"><?php echo esc_html( $erfan_term ); ?></a>
							</li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endif; ?>
		</div>

		<footer class="erfan-drawer__footer">
			<?php get_template_part( 'templates/parts/contact-card' ); ?>

			<div class="mt-4 flex flex-wrap gap-2">
				<?php get_template_part( 'templates/parts/phone-button', null, array( 'style' => 'btn--accent btn--sm' ) ); ?>

				<a class="btn btn--outline btn--sm" href="<?php echo esc_url( erfan_quote_url() ); ?>">
					<span><?php esc_html_e( 'استعلام قیمت', 'erfansanat' ); ?></span>
				</a>
			</div>

			<?php get_template_part( 'templates/parts/social-links' ); ?>
		</footer>
	</div>
</div>
