<?php
/**
 * Site header.
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

$sanirma_container = sanirma_container();
?>
<!doctype html>
<html <?php language_attributes(); ?> dir="rtl">
<head>
        <meta charset="<?php bloginfo( 'charset' ); ?>" />
        <meta name="viewport" content="width=device-width, initial-scale=1.0" />
        <?php wp_head(); ?>
</head>
<body <?php body_class( 'min-h-screen bg-night-900 text-cream' ); ?>>
<?php wp_body_open(); ?>

<?php if ( sanirma_is_on( 'scroll_bar' ) ) : ?>
        <div class="fixed top-0 inset-x-0 h-[3px] z-[80] bg-transparent pointer-events-none">
                <div class="sanirma-progress h-full bg-gradient-to-l from-solar to-gold transition-[width] duration-150" style="width:0%"></div>
        </div>
<?php endif; ?>

<?php if ( sanirma_is_on( 'noise_overlay' ) ) : ?>
        <div class="noise-overlay"></div>
<?php endif; ?>

<a class="skip-link" href="#content">پرش به محتوای اصلی</a>

<?php if ( sanirma_is_on( 'topbar_enable' ) ) : ?>
        <div class="hidden md:block bg-night-950 border-b border-cream/5 text-[11px] text-sage">
                <div class="<?php echo esc_attr( $sanirma_container ); ?> mx-auto px-5 md:px-8 h-9 flex items-center justify-between">
                        <span class="flex items-center gap-2">
                                <?php sanirma_icon( 'clock', 'w-3.5 h-3.5 text-solar' ); ?>
                                <?php echo esc_html( sanirma_opt( 'topbar_hours' ) ); ?>
                        </span>
                        <div class="flex items-center gap-5">
                                <?php if ( sanirma_opt( 'topbar_email' ) ) : ?>
                                        <a class="flex items-center gap-1.5 hover:text-gold transition-colors" href="mailto:<?php echo esc_attr( sanirma_opt( 'topbar_email' ) ); ?>">
                                                <?php sanirma_icon( 'mail', 'w-3.5 h-3.5' ); ?><span dir="ltr"><?php echo esc_html( sanirma_opt( 'topbar_email' ) ); ?></span>
                                        </a>
                                <?php endif; ?>
                                <?php if ( sanirma_opt( 'topbar_whatsapp' ) ) : ?>
                                        <a class="flex items-center gap-1.5 hover:text-gold transition-colors" href="<?php echo esc_url( sanirma_opt( 'topbar_whatsapp' ) ); ?>" target="_blank" rel="noreferrer noopener">
                                                <?php sanirma_icon( 'whatsapp', 'w-3.5 h-3.5' ); ?>واتساپ
                                        </a>
                                <?php endif; ?>
                                <?php if ( sanirma_opt( 'topbar_eitaa' ) ) : ?>
                                        <a class="flex items-center gap-1.5 hover:text-gold transition-colors" href="<?php echo esc_url( sanirma_opt( 'topbar_eitaa' ) ); ?>" target="_blank" rel="noreferrer noopener">
                                                <?php sanirma_icon( 'eitaa', 'w-3.5 h-3.5' ); ?>ایتا
                                        </a>
                                <?php endif; ?>
                                <?php if ( sanirma_opt( 'topbar_phone' ) ) : ?>
                                        <a class="flex items-center gap-1.5 font-bold text-gold" href="<?php echo esc_url( sanirma_opt( 'topbar_phone_l' ) ); ?>">
                                                <?php sanirma_icon( 'phone', 'w-3.5 h-3.5' ); ?><?php echo esc_html( sanirma_opt( 'topbar_phone' ) ); ?>
                                        </a>
                                <?php endif; ?>
                        </div>
                </div>
        </div>
<?php endif; ?>

<?php
$sanirma_layout   = sanirma_opt( 'header_layout', 'classic' );
$sanirma_hdr_wrap = 'full' === sanirma_opt( 'header_width', 'container' ) ? 'w-full' : $sanirma_container;
$sanirma_hdr_bg   = sanirma_opt( 'header_bg', 'transparent' );
$sanirma_hdr_cls  = array( 'sanirma-header', 'z-[60]', 'transition-all', 'duration-300' );
$sanirma_hdr_cls[] = sanirma_is_on( 'header_sticky' ) ? 'sticky top-0' : 'relative';
$sanirma_hdr_cls[] = 'solid' === $sanirma_hdr_bg ? 'bg-night-950' : ( 'blur' === $sanirma_hdr_bg ? 'bg-night-950/80 backdrop-blur-md' : 'bg-transparent' );
$sanirma_hdr_cls[] = sanirma_is_on( 'header_border' ) ? 'border-b border-cream/10' : '';
$sanirma_hdr_cls[] = 'header-layout-' . $sanirma_layout;
?>
<header class="<?php echo esc_attr( implode( ' ', array_filter( $sanirma_hdr_cls ) ) ); ?>"
        style="padding-top:<?php echo (int) sanirma_opt( 'header_height', 16 ); ?>px;padding-bottom:<?php echo (int) sanirma_opt( 'header_height', 16 ); ?>px"
        data-shadow="<?php echo sanirma_is_on( 'header_shadow' ) ? '1' : '0'; ?>"
        data-hide-scroll="<?php echo sanirma_is_on( 'header_hide_scroll' ) ? '1' : '0'; ?>">

        <div class="snr-header-inner <?php echo esc_attr( $sanirma_hdr_wrap ); ?> mx-auto px-5 md:px-8 <?php echo 'centered' === $sanirma_layout ? 'grid gap-3 justify-items-center' : 'flex items-center justify-between gap-4'; ?>">

                <a class="flex items-center gap-3 shrink-0 group" href="<?php echo esc_url( sanirma_url( '/home' ) ); ?>" aria-label="<?php echo esc_attr( sanirma_opt( 'logo_text' ) ); ?>">
                        <?php
                        $sanirma_logo       = sanirma_image_url( sanirma_opt( 'logo_image' ) );
                        $sanirma_logo_light = sanirma_image_url( sanirma_opt( 'logo_image_light' ) );
                        ?>
                        <?php if ( $sanirma_logo ) : ?>
                                <img src="<?php echo esc_url( $sanirma_logo ); ?>" alt="<?php echo esc_attr( sanirma_opt( 'logo_text' ) ); ?>"
                                        style="width:<?php echo (int) sanirma_opt( 'logo_width', 150 ); ?>px" class="h-auto sanirma-logo sanirma-logo--dark" />
                                <?php if ( $sanirma_logo_light ) : ?>
                                        <img src="<?php echo esc_url( $sanirma_logo_light ); ?>" alt="<?php echo esc_attr( sanirma_opt( 'logo_text' ) ); ?>"
                                                style="width:<?php echo (int) sanirma_opt( 'logo_width', 150 ); ?>px" class="h-auto sanirma-logo sanirma-logo--light" />
                                <?php endif; ?>
                        <?php else : ?>
                                <span class="grid place-items-center w-11 h-11 rounded-full bg-solar/15 text-solar group-hover:bg-solar/25 transition-colors">
                                        <?php sanirma_icon( sanirma_opt( 'logo_icon', 'sun' ), 'w-6 h-6' ); ?>
                                </span>
                                <span class="leading-tight">
                                        <span class="block font-display text-xl text-cream"><?php echo esc_html( sanirma_opt( 'logo_text' ) ); ?></span>
                                        <span class="block text-[10.5px] tracking-widest text-sage"><?php echo esc_html( sanirma_opt( 'logo_sub' ) ); ?></span>
                                </span>
                        <?php endif; ?>
                </a>

                <nav class="sanirma-nav hidden xl:flex items-center" aria-label="منوی اصلی"
                        style="gap:<?php echo (int) sanirma_opt( 'menu_gap', 4 ); ?>px">
                        <?php
                        if ( has_nav_menu( 'primary' ) ) {
                                wp_nav_menu(
                                        array(
                                                'theme_location' => 'primary',
                                                'container'      => false,
                                                'items_wrap'     => '%3$s',
                                                'depth'          => 2,
                                                'walker'         => new Sanirma_Nav_Walker( false ),
                                        )
                                );
                        } else {
                                sanirma_menu_fallback();
                        }
                        ?>
                </nav>

                <div class="flex items-center gap-2.5">
                        <?php if ( sanirma_is_on( 'header_search' ) ) : ?>
                                <button type="button" class="sanirma-search-toggle grid place-items-center w-11 h-11 rounded-full border border-cream/15 text-cream/80 hover:border-solar hover:text-gold transition-colors" aria-label="جستجو" aria-expanded="false">
                                        <?php sanirma_icon( 'search', 'w-5 h-5' ); ?>
                                </button>
                        <?php endif; ?>

                        <?php if ( sanirma_is_on( 'header_dark_btn' ) ) : ?>
                                <button type="button" title="تغییر حالت شب و روز" aria-label="تغییر حالت نمایش"
                                        class="sanirma-theme-toggle group relative grid place-items-center rounded-full border border-cream/15 text-cream/80 hover:text-gold hover:border-solar bg-solar/5 hover:bg-solar/15 transition-all duration-300 overflow-hidden shrink-0 w-11 h-11">
                                        <span class="theme-icon-in relative z-10 sanirma-icon-moon"><?php sanirma_icon( 'moon', 'w-5 h-5' ); ?></span>
                                        <span class="theme-icon-in relative z-10 sanirma-icon-sun hidden"><?php sanirma_icon( 'sun', 'w-5 h-5' ); ?></span>
                                </button>
                        <?php endif; ?>

                        <?php if ( sanirma_is_on( 'header_cart' ) || sanirma_cart_active() ) : ?>
                                <a aria-label="سبد خرید" title="سبد خرید" class="relative grid place-items-center w-11 h-11 rounded-full border border-cream/15 text-cream/80 hover:border-solar hover:text-gold transition-colors" href="<?php echo esc_url( sanirma_url( sanirma_cart_active() ? '/cart' : sanirma_opt( 'header_cart_url' ) ) ); ?>">
                                        <?php sanirma_icon( 'cart', 'w-5 h-5' ); ?>
                                        <?php echo sanirma_wc_cart_badge_html( 'header' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped — Phase F unified renderer ?>
                                </a>
                        <?php endif; ?>

                        <?php if ( sanirma_opt( 'header_cta' ) ) : ?>
                                <a class="hidden sm:inline-flex items-center gap-2 rounded-full bg-solar text-night-950 px-5 py-2.5 text-[13px] font-black hover:bg-gold transition-colors snr-shadow-cta" href="<?php echo esc_url( sanirma_url( sanirma_opt( 'header_cta_url' ) ) ); ?>">
                                        <?php echo esc_html( sanirma_opt( 'header_cta' ) ); ?>
                                </a>
                        <?php endif; ?>

                        <button type="button" aria-label="باز کردن منو" aria-expanded="false" aria-controls="sanirma-mobile-menu"
                                class="sanirma-menu-toggle xl:hidden grid place-items-center w-11 h-11 rounded-full border border-cream/15 text-cream">
                                <?php sanirma_icon( 'menu', 'w-5 h-5' ); ?>
                        </button>
                </div>
        </div>

        <?php if ( 'centered' === $sanirma_layout ) : ?>
                <div class="<?php echo esc_attr( $sanirma_hdr_wrap ); ?> mx-auto px-5 md:px-8 mt-2 hidden xl:flex justify-center"></div>
        <?php endif; ?>

        <?php if ( sanirma_is_on( 'header_search' ) ) : ?>
                <div class="sanirma-search-panel hidden border-t border-cream/10 bg-night-950/95 backdrop-blur-md">
                        <div class="<?php echo esc_attr( $sanirma_container ); ?> mx-auto px-5 md:px-8 py-4">
                                <?php get_search_form(); ?>
                        </div>
                </div>
        <?php endif; ?>
</header>

<?php
/* -------------------------------------------------- mobile navigation drawer */
$sanirma_mmenu = sanirma_opt( 'mmenu_style', 'drawer-start' );
?>
<div class="sanirma-mobile-menu xl:hidden is-<?php echo esc_attr( $sanirma_mmenu ); ?>" id="sanirma-mobile-menu"
        data-style="<?php echo esc_attr( $sanirma_mmenu ); ?>" style="--snr-mmenu-w:<?php echo (int) sanirma_opt( 'mmenu_width', 320 ); ?>px" hidden>

        <?php if ( sanirma_is_on( 'mmenu_overlay' ) ) : ?>
                <div class="sanirma-mobile-menu__overlay" data-close></div>
        <?php endif; ?>

        <div class="sanirma-mobile-menu__panel" role="dialog" aria-modal="true" aria-label="منوی موبایل">
                <div class="sanirma-mobile-menu__head">
                        <?php if ( sanirma_is_on( 'mmenu_logo' ) ) : ?>
                                <a class="flex items-center gap-2.5" href="<?php echo esc_url( sanirma_url( '/home' ) ); ?>">
                                        <?php if ( $sanirma_logo ) : ?>
                                                <img src="<?php echo esc_url( $sanirma_logo ); ?>" alt="<?php echo esc_attr( sanirma_opt( 'logo_text' ) ); ?>" style="width:110px" class="h-auto" />
                                        <?php else : ?>
                                                <span class="grid place-items-center w-9 h-9 rounded-full bg-solar/15 text-solar"><?php sanirma_icon( sanirma_opt( 'logo_icon', 'sun' ), 'w-5 h-5' ); ?></span>
                                                <span class="font-display text-lg text-cream"><?php echo esc_html( sanirma_opt( 'logo_text' ) ); ?></span>
                                        <?php endif; ?>
                                </a>
                        <?php else : ?>
                                <span></span>
                        <?php endif; ?>
                        <button type="button" class="sanirma-mobile-menu__close" data-close aria-label="بستن منو">
                                <?php sanirma_icon( 'close', 'w-5 h-5' ); ?>
                        </button>
                </div>

                <?php if ( sanirma_is_on( 'mmenu_search' ) ) : ?>
                        <div class="sanirma-mobile-menu__search"><?php get_search_form(); ?></div>
                <?php endif; ?>

                <?php if ( function_exists( 'sanirma_wc_mobile_cart_row' ) ) : ?>
                        <div class="sanirma-mobile-menu__cart"><?php echo sanirma_wc_mobile_cart_row(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
                <?php endif; ?>

                <nav class="sanirma-mobile-menu__nav" aria-label="منوی موبایل">
                        <?php
                        if ( has_nav_menu( 'primary' ) ) {
                                wp_nav_menu(
                                        array(
                                                'theme_location' => 'primary',
                                                'container'      => false,
                                                'items_wrap'     => '%3$s',
                                                'depth'          => 3,
                                                'walker'         => new Sanirma_Nav_Walker( true ),
                                        )
                                );
                        } else {
                                sanirma_menu_fallback( array( 'sanirma_mobile' => true ) );
                        }
                        ?>
                </nav>

                <?php if ( sanirma_is_on( 'mmenu_cta' ) && sanirma_opt( 'header_cta' ) ) : ?>
                        <a class="sanirma-mobile-menu__cta" href="<?php echo esc_url( sanirma_url( sanirma_opt( 'header_cta_url' ) ) ); ?>">
                                <?php sanirma_icon( 'bolt', 'w-4 h-4' ); ?><?php echo esc_html( sanirma_opt( 'header_cta' ) ); ?>
                        </a>
                <?php endif; ?>

                <?php if ( sanirma_is_on( 'mmenu_contact' ) ) : ?>
                        <div class="sanirma-mobile-menu__contact">
                                <?php if ( sanirma_opt( 'contact_phone' ) ) : ?>
                                        <a href="<?php echo esc_url( sanirma_opt( 'contact_phone_l' ) ); ?>">
                                                <?php sanirma_icon( 'phone', 'w-4 h-4 text-solar' ); ?><span><?php echo esc_html( sanirma_opt( 'contact_phone' ) ); ?></span>
                                        </a>
                                <?php endif; ?>
                                <?php if ( sanirma_opt( 'contact_email' ) ) : ?>
                                        <a dir="ltr" href="mailto:<?php echo esc_attr( sanirma_opt( 'contact_email' ) ); ?>">
                                                <?php sanirma_icon( 'mail', 'w-4 h-4 text-solar' ); ?><span><?php echo esc_html( sanirma_opt( 'contact_email' ) ); ?></span>
                                        </a>
                                <?php endif; ?>
                                <?php if ( sanirma_opt( 'social_whatsapp' ) ) : ?>
                                        <a href="<?php echo esc_url( sanirma_opt( 'social_whatsapp' ) ); ?>" target="_blank" rel="noreferrer noopener">
                                                <?php sanirma_icon( 'whatsapp', 'w-4 h-4 text-moss' ); ?><span>گفتگو در واتساپ</span>
                                        </a>
                                <?php endif; ?>
                        </div>
                <?php endif; ?>

                <?php if ( sanirma_opt( 'mmenu_footer' ) ) : ?>
                        <p class="sanirma-mobile-menu__foot"><?php echo esc_html( sanirma_opt( 'mmenu_footer' ) ); ?></p>
                <?php endif; ?>
        </div>
</div>

<main id="content" tabindex="-1">
