<?php
/**
 * Top bar: catalogue download, working hours and the phone number.
 *
 * @package ErfanSanat
 */

defined( 'ABSPATH' ) || exit;

$erfan_topbar_menu = has_nav_menu( 'topbar' );
?>
<div class="topbar">
	<div class="shell">
		<div class="topbar__inner flex flex-wrap items-center justify-between gap-3 py-2 text-xs">

			<ul class="topbar__list">
				<li class="topbar__item">
					<?php echo erfan_icon( 'clock', array( 'size' => 15 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span><?php echo esc_html( (string) erfan_company( 'hours' ) ); ?></span>
				</li>
				<li class="topbar__item hidden sm:inline-flex">
					<?php echo erfan_icon( 'pin', array( 'size' => 15 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span><?php echo esc_html( (string) erfan_company( 'address' ) ); ?></span>
				</li>
			</ul>

			<div class="topbar__inner-actions flex items-center gap-4">
				<?php if ( '' !== (string) erfan_catalog_url() ) : ?>
					<a class="topbar__link" href="<?php echo esc_url( erfan_catalog_url() ); ?>" target="_blank" rel="noopener noreferrer">
						<?php echo erfan_icon( 'download', array( 'size' => 15 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<span><?php esc_html_e( 'دانلود کاتالوگ (PDF)', 'erfansanat' ); ?></span>
					</a>
				<?php endif; ?>

				<?php if ( $erfan_topbar_menu ) : ?>
					<?php erfan_menu( 'topbar', array( 'menu_class' => 'nav__list nav__list--inline' ) ); ?>
				<?php endif; ?>

				<a class="topbar__phone" href="<?php echo esc_url( erfan_tel_link() ); ?>" dir="ltr">
					<?php echo erfan_icon( 'phone', array( 'size' => 15 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span><?php echo esc_html( erfan_fa_digits( (string) erfan_company( 'phone' ) ) ); ?></span>
				</a>
			</div>
		</div>
	</div>
</div>
