<?php
/**
 * Site header.
 *
 * @package ErfanSanatPro
 * @since   1.0.0
 */

declare( strict_types = 1 );

use ErfanSanatPro\Support\Site_Info;
use ErfanSanatPro\Theme;

$esp_phone    = Site_Info::phone();
$esp_mobile   = Site_Info::mobile();
$esp_email    = Site_Info::email();
$esp_hours    = Site_Info::hours();
$esp_contact  = Site_Info::contact_url();
$esp_has_meta = '' !== $esp_phone || '' !== $esp_mobile || '' !== $esp_email || '' !== $esp_hours;

// The top bar also carries the language switcher, so it is rendered whenever
// there is contact information *or* at least two language versions.
$esp_languages = \ErfanSanatPro\Hreflang\Alternate_Links::switcher_items();
$esp_has_bar   = $esp_has_meta || count( $esp_languages ) > 1;

?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>" />
	<meta name="viewport" content="width=device-width, initial-scale=1" />
	<link rel="profile" href="https://gmpg.org/xfn/11" />
	<?php wp_head(); ?>
</head>

<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<a class="esp-skip-link" href="#esp-main"><?php esc_html_e( 'پرش به محتوای اصلی', 'erfansanat-pro' ); ?></a>

<div id="esp-page" class="esp-site">

	<?php if ( $esp_has_bar ) : ?>
		<div class="esp-topbar">
			<div class="esp-container esp-topbar__inner">
				<ul class="esp-topbar__list">
					<?php if ( '' !== $esp_phone ) : ?>
						<li class="esp-topbar__item">
							<span class="esp-topbar__icon" aria-hidden="true">☎</span>
							<a class="esp-topbar__link" href="<?php echo esc_url( Site_Info::tel_link( $esp_phone ) ); ?>">
								<?php echo esc_html( $esp_phone ); ?>
							</a>
						</li>
					<?php endif; ?>

					<?php if ( '' !== $esp_mobile ) : ?>
						<li class="esp-topbar__item">
							<span class="esp-topbar__icon" aria-hidden="true">☏</span>
							<a class="esp-topbar__link" href="<?php echo esc_url( Site_Info::tel_link( $esp_mobile ) ); ?>">
								<?php echo esc_html( $esp_mobile ); ?>
							</a>
						</li>
					<?php endif; ?>

					<?php if ( '' !== $esp_email ) : ?>
						<li class="esp-topbar__item">
							<span class="esp-topbar__icon" aria-hidden="true">✉</span>
							<a class="esp-topbar__link" href="mailto:<?php echo esc_attr( $esp_email ); ?>">
								<?php echo esc_html( $esp_email ); ?>
							</a>
						</li>
					<?php endif; ?>
				</ul>

				<div class="esp-topbar__aside">
					<?php if ( '' !== $esp_hours ) : ?>
						<span class="esp-topbar__hours"><?php echo esc_html( $esp_hours ); ?></span>
					<?php endif; ?>

					<?php Theme::render( 'header/language-switcher', array( 'variant' => 'topbar' ) ); ?>
				</div>
			</div>
		</div>
	<?php endif; ?>

	<header id="esp-header" class="esp-header" data-esp-header>
		<div class="esp-container esp-header__inner">

			<div class="esp-header__brand">
				<?php if ( has_custom_logo() ) : ?>
					<?php the_custom_logo(); ?>
				<?php else : ?>
					<a class="esp-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
						<span class="esp-brand__mark" aria-hidden="true"></span>
						<span class="esp-brand__text">
							<span class="esp-brand__title"><?php bloginfo( 'name' ); ?></span>
							<?php
							$esp_tagline = get_bloginfo( 'description', 'display' );

							if ( '' !== $esp_tagline ) :
								?>
								<span class="esp-brand__tagline"><?php echo esc_html( $esp_tagline ); ?></span>
							<?php endif; ?>
						</span>
					</a>
				<?php endif; ?>
			</div>

			<nav class="esp-nav" aria-label="<?php esc_attr_e( 'منوی اصلی', 'erfansanat-pro' ); ?>">
				<?php Theme::render( 'header/navigation', array( 'context' => 'desktop' ) ); ?>
			</nav>

			<div class="esp-header__actions">
				<button
					type="button"
					class="esp-icon-btn"
					data-esp-search-toggle
					aria-expanded="false"
					aria-controls="esp-header-search"
					aria-label="<?php esc_attr_e( 'جستجو', 'erfansanat-pro' ); ?>"
				>
					<span aria-hidden="true">⌕</span>
				</button>

				<a class="esp-btn esp-btn--primary esp-header__cta" href="<?php echo esc_url( $esp_contact ); ?>">
					<?php esc_html_e( 'استعلام قیمت', 'erfansanat-pro' ); ?>
				</a>

				<button
					type="button"
					class="esp-icon-btn esp-header__burger"
					data-esp-nav-toggle
					aria-expanded="false"
					aria-controls="esp-mobile-nav"
					aria-label="<?php esc_attr_e( 'منو', 'erfansanat-pro' ); ?>"
				>
					<span class="esp-burger" aria-hidden="true"><span></span><span></span><span></span></span>
				</button>
			</div>
		</div>

		<div id="esp-header-search" class="esp-header__search" data-esp-search-panel hidden>
			<div class="esp-container">
				<?php get_search_form(); ?>
			</div>
		</div>

		<div id="esp-mobile-nav" class="esp-mobile-nav" data-esp-mobile-nav hidden>
			<div class="esp-mobile-nav__inner">
				<?php Theme::render( 'header/navigation', array( 'context' => 'mobile' ) ); ?>
				<?php Theme::render( 'header/language-switcher', array( 'variant' => 'mobile' ) ); ?>

				<a class="esp-btn esp-btn--primary esp-mobile-nav__cta" href="<?php echo esc_url( $esp_contact ); ?>">
					<?php esc_html_e( 'استعلام قیمت', 'erfansanat-pro' ); ?>
				</a>
			</div>
		</div>
	</header>

	<main id="esp-main" class="esp-main">
