<?php
/**
 * Navigation walkers: desktop (with mega menu support) and mobile drawer.
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

/**
 * Desktop navigation walker.
 */
class Sanirma_Nav_Walker extends Walker_Nav_Menu {

        /**
         * Mobile variant flag.
         *
         * @var bool
         */
        public $mobile = false;

        /**
         * Whether the current top level item renders a mega menu.
         *
         * @var bool
         */
        protected $is_mega = false;

        /**
         * Constructor.
         *
         * @param bool $mobile Mobile variant.
         */
        public function __construct( $mobile = false ) {
                $this->mobile = $mobile;
        }

        /**
         * Start sub level.
         *
         * @param string $output Output.
         * @param int    $depth  Depth.
         * @param array  $args   Args.
         * @return void
         */
        public function start_lvl( &$output, $depth = 0, $args = null ) {
                if ( $this->mobile ) {
                        $output .= '<div class="sanirma-msub" hidden>';
                        return;
                }

                if ( $this->is_mega && 0 === $depth ) {
                        $cols    = max( 2, min( 5, (int) sanirma_opt( 'mega_cols', 3 ) ) );
                        $full    = 'full' === sanirma_opt( 'mega_width', 'container' );
                        $output .= '<div class="sanirma-sub sanirma-sub--mega' . ( $full ? ' is-full' : '' ) . '" style="--snr-mega-cols:' . $cols . '">';
                        $output .= '<div class="sanirma-sub__grid">';
                        return;
                }

                $output .= '<div class="sanirma-sub sanirma-sub--list">';
        }

        /**
         * End sub level.
         *
         * @param string $output Output.
         * @param int    $depth  Depth.
         * @param array  $args   Args.
         * @return void
         */
        public function end_lvl( &$output, $depth = 0, $args = null ) {
                if ( ! $this->mobile && $this->is_mega && 0 === $depth ) {
                        $output .= '</div>' . sanirma_mega_promo() . '</div>';
                        return;
                }
                $output .= '</div>';
        }

        /**
         * Start element.
         *
         * @param string  $output Output.
         * @param WP_Post $item   Item.
         * @param int     $depth  Depth.
         * @param array   $args   Args.
         * @param int     $id     ID.
         * @return void
         */
        public function start_el( &$output, $item, $depth = 0, $args = null, $id = 0 ) {
                $classes = (array) $item->classes;
                $active  = in_array( 'current-menu-item', $classes, true )
                        || in_array( 'current_page_item', $classes, true )
                        || in_array( 'current-menu-ancestor', $classes, true );
                $url     = esc_url( $item->url );
                $title   = esc_html( $item->title );
                $desc    = trim( (string) $item->description );
                $kids    = in_array( 'menu-item-has-children', $classes, true );

                if ( $this->mobile ) {
                        $class   = 'sanirma-mitem' . ( $active ? ' is-active' : '' );
                        $output .= '<div class="sanirma-mrow' . ( $kids ? ' has-children' : '' ) . '">';
                        $output .= '<a class="' . $class . '" href="' . $url . '"' . ( $active ? ' aria-current="page"' : '' ) . '>'
                                . '<span>' . $title . '</span>'
                                . ( $desc ? '<small>' . esc_html( $desc ) . '</small>' : '' )
                                . '</a>';
                        if ( $kids && $this->has_children && sanirma_is_on( 'mmenu_accordion' ) ) {
                                $output .= '<button type="button" class="sanirma-mtoggle" aria-expanded="false" aria-label="زیرمنوی ' . esc_attr( $item->title ) . '">'
                                        . sanirma_get_icon( 'chevron', 'w-4 h-4' ) . '</button>';
                        }
                        $output .= '</div>';
                        return;
                }

                if ( $depth > 0 ) {
                        $output .= '<a class="sanirma-subitem' . ( $active ? ' is-active' : '' ) . '" href="' . $url . '">'
                                . '<span class="sanirma-subitem__title">' . $title . '</span>'
                                . ( ( $desc && sanirma_is_on( 'submenu_desc' ) ) ? '<span class="sanirma-subitem__desc">' . esc_html( $desc ) . '</span>' : '' )
                                . '</a>';
                        return;
                }

                $this->is_mega = sanirma_is_on( 'mega_enable' ) && $kids && in_array( 'mega', $classes, true );

                $output .= '<div class="sanirma-nav-item' . ( $this->is_mega ? ' is-mega' : '' ) . ( $kids ? ' has-children' : '' ) . '">';
                $output .= '<a class="sanirma-navlink' . ( $active ? ' is-active' : '' ) . '" href="' . $url . '"' . ( $active ? ' aria-current="page"' : '' ) . '>';
                $output .= '<span>' . $title . '</span>';
                if ( $kids && sanirma_is_on( 'menu_caret' ) ) {
                        $output .= '<span class="sanirma-navlink__caret" aria-hidden="true">' . sanirma_get_icon( 'chevron', 'w-3.5 h-3.5' ) . '</span>';
                }
                $output .= '</a>';
        }

        /**
         * End element.
         *
         * @param string  $output Output.
         * @param WP_Post $item   Item.
         * @param int     $depth  Depth.
         * @param array   $args   Args.
         * @return void
         */
        public function end_el( &$output, $item, $depth = 0, $args = null ) {
                if ( ! $this->mobile && 0 === $depth ) {
                        $output .= '</div>';
                        $this->is_mega = false;
                }
        }
}

/**
 * Promo card rendered inside a mega menu.
 *
 * @return string
 */
function sanirma_mega_promo() {
        if ( ! sanirma_is_on( 'mega_promo' ) ) {
                return '';
        }
        $image = sanirma_image_url( sanirma_opt( 'mega_promo_img' ) );
        $html  = '<div class="sanirma-sub__promo">';
        if ( $image ) {
                $html .= '<span class="sanirma-sub__promo-img"><img src="' . esc_url( $image ) . '" alt="" loading="lazy" /></span>';
        }
        $html .= '<h3>' . esc_html( sanirma_opt( 'mega_promo_title' ) ) . '</h3>';
        $html .= '<p>' . esc_html( sanirma_opt( 'mega_promo_desc' ) ) . '</p>';
        if ( sanirma_opt( 'mega_promo_btn' ) ) {
                $html .= '<a class="sanirma-sub__promo-btn" href="' . esc_url( sanirma_url( sanirma_opt( 'mega_promo_url' ) ) ) . '">'
                        . esc_html( sanirma_opt( 'mega_promo_btn' ) ) . '</a>';
        }
        $html .= '</div>';
        return $html;
}

/**
 * Hide WooCommerce page links while the plugin is inactive (soft dependency).
 *
 * Phase G (v6.0.0): the demo importer (and many admins) put the shop link
 * into an ASSIGNED menu as a custom-URL item. When WooCommerce is switched
 * off those links would lead to empty shells — so they are stripped from
 * every rendered menu, mirroring what the fallback menu already does.
 *
 * Works without any WC function: the page ids survive in wp_options.
 *
 * @param array $items Sorted menu items.
 * @return array
 */
function sanirma_nav_strip_wc_pages_when_off( $items ) {
        if ( ! is_array( $items ) ) {
                return $items;
        }
        if ( ! function_exists( 'sanirma_wc_active' ) || sanirma_wc_active() ) {
                return $items;
        }

        $wc_page_ids = array();
        $shop_link   = '';
        foreach ( array( 'shop', 'cart', 'checkout', 'myaccount' ) as $page_key ) {
                $page_id = (int) get_option( 'woocommerce_' . $page_key . '_page_id', 0 );
                if ( $page_id > 0 ) {
                        $wc_page_ids[ $page_id ] = true;
                        if ( 'shop' === $page_key ) {
                                $shop_link = untrailingslashit( (string) get_permalink( $page_id ) );
                        }
                }
        }
        if ( ! $wc_page_ids ) {
                return $items;
        }

        $kept = array();
        foreach ( $items as $item ) {
                /* Page-object items pointing at a WC core page. */
                if ( ! empty( $item->object_id ) && isset( $wc_page_ids[ (int) $item->object_id ] ) ) {
                        continue;
                }
                /* Custom-URL items (the demo importer creates these). */
                if ( $shop_link && ! empty( $item->url )
                        && untrailingslashit( $item->url ) === $shop_link ) {
                        continue;
                }
                $kept[] = $item;
        }
        return $kept;
}
add_filter( 'wp_nav_menu_objects', 'sanirma_nav_strip_wc_pages_when_off', 20, 1 );

/**
 * Fallback menu when no menu is assigned.
 *
 * @param array $args Args.
 * @return void
 */
function sanirma_menu_fallback( $args = array() ) {
        $mobile = ! empty( $args['sanirma_mobile'] );
        /* sections without content are not linked in the fallback menu */
        $items = array( array( 'خانه', home_url( '/' ) ) );
        $maybe = array(
                array( 'پکیج‌ها و نیروگاه‌ها', '/packages', 'sanirma_package' ),
                array( 'خدمات', '/services', 'sanirma_service' ),
                array( 'پروژه‌ها', '/projects', 'sanirma_project' ),
        );
        /* Phase F: the legacy sanirma_product CPT is retired (Phase B) — the
           shop entry is now the WooCommerce product archive, and only when WC
           is actually active (soft dependency). */
        if ( function_exists( 'sanirma_wc_active' ) && sanirma_wc_active() ) {
                $maybe[] = array( 'فروشگاه تجهیزات', '/products', 'product' );
        }
        foreach ( $maybe as $entry ) {
                if ( sanirma_has_posts( $entry[2] ) ) {
                        $items[] = array( $entry[0], sanirma_url( $entry[1] ) );
                }
        }
        $items[] = array( 'مقالات', sanirma_url( '/blog' ) );
        $items[] = array( 'وام نیروگاه خورشیدی', sanirma_url( '/loan' ) );
        $items[] = array( 'درباره ما', sanirma_url( '/about' ) );
        $items[] = array( 'تماس با ما', sanirma_url( '/contact' ) );
        $current = untrailingslashit( home_url( add_query_arg( array() ) ) );

        foreach ( $items as $item ) {
                $active = untrailingslashit( $item[1] ) === $current;
                if ( $mobile ) {
                        printf(
                                '<div class="sanirma-mrow"><a class="sanirma-mitem%1$s" href="%2$s"><span>%3$s</span></a></div>',
                                $active ? ' is-active' : '',
                                esc_url( $item[1] ),
                                esc_html( $item[0] )
                        );
                        continue;
                }
                printf(
                        '<div class="sanirma-nav-item"><a class="sanirma-navlink%1$s" href="%2$s"><span>%3$s</span></a></div>',
                        $active ? ' is-active' : '',
                        esc_url( $item[1] ),
                        esc_html( $item[0] )
                );
        }

        /* Phase F: the desktop fallback menu also gets the live cart item
           (assigned menus get it via the wp_nav_menu_items filter). */
        if ( ! $mobile && function_exists( 'sanirma_wc_nav_cart_item' ) ) {
                echo sanirma_wc_nav_cart_item(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        }
}
