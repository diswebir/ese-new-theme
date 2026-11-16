<?php
/**
 * Site footer.
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

$sanirma_container = sanirma_container();
?>
</main>

<footer class="relative bg-night-950 border-t border-cream/10 overflow-x-clip">
        <div class="absolute -top-40 start-1/2 -translate-x-1/2 w-[600px] h-[600px] rounded-full bg-solar/5 blur-3xl pointer-events-none" aria-hidden="true"></div>

        <div class="relative <?php echo esc_attr( $sanirma_container ); ?> mx-auto px-5 md:px-8 py-16">
                <div class="grid gap-10 md:grid-cols-2 lg:grid-cols-4">

                        <div>
                                <a class="flex items-center gap-3 shrink-0 group" href="<?php echo esc_url( home_url( '/' ) ); ?>">
                                        <?php $sanirma_logo = sanirma_image_url( sanirma_opt( 'logo_image' ) ); ?>
                                        <?php if ( $sanirma_logo ) : ?>
                                                <img src="<?php echo esc_url( $sanirma_logo ); ?>" alt="<?php echo esc_attr( sanirma_opt( 'logo_text' ) ); ?>" style="width:<?php echo (int) sanirma_opt( 'logo_width', 150 ); ?>px" loading="lazy" />
                                        <?php else : ?>
                                                <span class="relative grid place-items-center w-11 h-11 rounded-full bg-solar/15 border border-solar/40 text-solar">
                                                        <?php sanirma_icon( sanirma_opt( 'logo_icon', 'sun' ), 'w-6 h-6 transition-transform duration-700 group-hover:rotate-90' ); ?>
                                                </span>
                                                <span class="leading-none">
                                                        <span class="font-display text-2xl text-cream block"><?php echo esc_html( sanirma_opt( 'logo_text' ) ); ?></span>
                                                        <span class="text-[10px] font-semibold tracking-[0.2em] text-sage block mt-1"><?php echo esc_html( sanirma_opt( 'logo_sub' ) ); ?></span>
                                                </span>
                                        <?php endif; ?>
                                </a>

                                <p class="mt-5 text-[13px] leading-7 text-sage"><?php echo esc_html( sanirma_opt( 'footer_about' ) ); ?></p>

                                <?php if ( sanirma_opt( 'footer_badge' ) ) : ?>
                                        <div class="mt-5 flex items-center gap-2">
                                                <span class="inline-flex items-center gap-1.5 rounded-full border border-moss/40 bg-moss/10 px-3 py-1 text-[11px] font-bold text-moss">
                                                        <span class="w-1.5 h-1.5 rounded-full bg-moss animate-pulse-dot"></span><?php echo esc_html( sanirma_opt( 'footer_badge' ) ); ?>
                                                </span>
                                        </div>
                                <?php endif; ?>

                                <?php if ( sanirma_is_on( 'footer_newsletter' ) ) : ?>
                                        <form class="sanirma-form sanirma-form--newsletter mt-6" data-compact="1">
                                                <label class="text-[12px] font-bold text-sage"><?php echo esc_html( sanirma_opt( 'footer_newsletter_title' ) ); ?></label>
                                                <div class="mt-2 flex gap-2">
                                                        <input type="hidden" name="name" value="عضو خبرنامه" />
                                                        <input type="email" name="email" required placeholder="ایمیل شما" class="flex-1 rounded-xl bg-night-900 border border-cream/10 px-4 py-2.5 text-[13px] text-cream outline-none focus:border-solar transition-colors" />
                                                        <input type="hidden" name="phone" value="خبرنامه" />
                                                        <input type="hidden" name="subject_tab" value="عضویت در خبرنامه" />
                                                        <input type="hidden" name="source" value="<?php echo esc_url( home_url( add_query_arg( array() ) ) ); ?>" />
                                                        <input type="text" name="website" class="hidden" tabindex="-1" autocomplete="off" aria-hidden="true" aria-label="این فیلد را خالی بگذارید" />
                                                        <button type="submit" class="rounded-xl bg-solar text-night-950 px-4 py-2.5 text-[13px] font-black hover:bg-gold transition-colors">عضویت</button>
                                                </div>
                                                <span class="sanirma-form__msg mt-2 block text-[11px] font-bold"></span>
                                        </form>
                                <?php endif; ?>
                        </div>

                        <div>
                                <h2 class="font-display text-lg text-gold mb-4"><?php echo esc_html( sanirma_opt( 'footer_col1_title' ) ); ?></h2>
                                <ul class="space-y-2.5 text-[13px]">
                                        <?php
                                        $sanirma_footer_items = array();
                                        if ( has_nav_menu( 'footer' ) ) {
                                                $locations = get_nav_menu_locations();
                                                $menu_id   = isset( $locations['footer'] ) ? $locations['footer'] : 0;
                                                $items     = $menu_id ? wp_get_nav_menu_items( $menu_id ) : array();
                                                /* Phase G: hide WooCommerce page links while the
                                                   plugin is off (same rule as the main nav). */
                                                if ( $items && function_exists( 'sanirma_nav_strip_wc_pages_when_off' ) ) {
                                                        $items = sanirma_nav_strip_wc_pages_when_off( $items );
                                                }
                                                foreach ( (array) $items as $item ) {
                                                        if ( (int) $item->menu_item_parent ) {
                                                                continue;
                                                        }
                                                        $sanirma_footer_items[] = array( $item->title, $item->url );
                                                }
                                        }
                                        if ( ! $sanirma_footer_items ) {
                                                $sanirma_footer_items = array(
                                                        array( 'پکیج‌ها و نیروگاه‌ها', sanirma_url( '/packages' ) ),
                                                        array( 'خدمات', sanirma_url( '/services' ) ),
                                                        array( 'پروژه‌ها', sanirma_url( '/projects' ) ),
                                                );
                                                /* Phase F: the shop link is the WC product archive —
                                                   only linked when WooCommerce is actually active. */
                                                if ( function_exists( 'sanirma_wc_active' ) && sanirma_wc_active() ) {
                                                        $sanirma_footer_items[] = array( 'فروشگاه تجهیزات', sanirma_url( '/products' ) );
                                                }
                                                $sanirma_footer_items[] = array( 'مقالات', sanirma_url( '/blog' ) );
                                                $sanirma_footer_items[] = array( 'وام نیروگاه خورشیدی', sanirma_url( '/loan' ) );
                                                $sanirma_footer_items[] = array( 'درباره ما', sanirma_url( '/about' ) );
                                                $sanirma_footer_items[] = array( 'تماس با ما', sanirma_url( '/contact' ) );
                                        }
                                        foreach ( $sanirma_footer_items as $item ) {
                                                printf(
                                                        '<li><a class="text-sage hover:text-gold transition-colors inline-flex items-center gap-2" href="%1$s"><span class="w-1 h-1 rounded-full bg-solar"></span>%2$s</a></li>',
                                                        esc_url( $item[1] ),
                                                        esc_html( $item[0] )
                                                );
                                        }
                                        ?>
                                </ul>
                        </div>

                        <div>
                                <h2 class="font-display text-lg text-gold mb-4"><?php echo esc_html( sanirma_opt( 'footer_col2_title' ) ); ?></h2>
                                <ul class="space-y-2.5 text-[13px] text-sage">
                                        <?php
                                        $sanirma_packages = sanirma_query( 'sanirma_package', 5 );
                                        if ( $sanirma_packages->have_posts() ) :
                                                while ( $sanirma_packages->have_posts() ) :
                                                        $sanirma_packages->the_post();
                                                        ?>
                                                        <li><a class="hover:text-gold transition-colors" href="<?php the_permalink(); ?>"><?php the_title(); ?></a></li>
                                                        <?php
                                                endwhile;
                                                wp_reset_postdata();
                                        else :
                                                ?>
                                                <li><a class="hover:text-gold transition-colors" href="<?php echo esc_url( sanirma_url( '/packages' ) ); ?>">پکیج‌های آفگرید</a></li>
                                                <li><a class="hover:text-gold transition-colors" href="<?php echo esc_url( sanirma_url( '/packages' ) ); ?>">پکیج‌های آن‌گرید</a></li>
                                                <li><a class="hover:text-gold transition-colors" href="<?php echo esc_url( sanirma_url( '/products' ) ); ?>">فروش تجهیزات خورشیدی</a></li>
                                        <?php endif; ?>
                                </ul>
                        </div>

                        <div>
                                <h2 class="font-display text-lg text-gold mb-4"><?php echo esc_html( sanirma_opt( 'footer_col3_title' ) ); ?></h2>
                                <address class="not-italic"><ul class="space-y-3.5 text-[13px] text-sage">
                                        <?php if ( sanirma_opt( 'contact_address' ) ) : ?>
                                                <li class="flex gap-3"><?php sanirma_icon( 'pin', 'w-5 h-5 text-solar shrink-0 mt-0.5' ); ?><?php echo esc_html( sanirma_opt( 'contact_address' ) ); ?></li>
                                        <?php endif; ?>
                                        <?php if ( sanirma_opt( 'contact_phone' ) ) : ?>
                                                <li class="flex gap-3 items-center"><?php sanirma_icon( 'phone', 'w-5 h-5 text-solar shrink-0' ); ?>
                                                        <a class="hover:text-gold transition-colors" href="<?php echo esc_url( sanirma_opt( 'contact_phone_l' ) ); ?>"><?php echo esc_html( sanirma_opt( 'contact_phone' ) ); ?></a>
                                                </li>
                                        <?php endif; ?>
                                        <?php if ( sanirma_opt( 'contact_email' ) ) : ?>
                                                <li class="flex gap-3 items-center"><?php sanirma_icon( 'mail', 'w-5 h-5 text-solar shrink-0' ); ?>
                                                        <a class="hover:text-gold transition-colors" dir="ltr" href="mailto:<?php echo esc_attr( sanirma_opt( 'contact_email' ) ); ?>"><?php echo esc_html( sanirma_opt( 'contact_email' ) ); ?></a>
                                                </li>
                                        <?php endif; ?>
                                        <li>
                                                <div class="flex flex-wrap gap-2 pt-1">
                                                        <?php
                                                        $sanirma_socials = array(
                                                                array( 'social_whatsapp', 'whatsapp', 'واتساپ' ),
                                                                array( 'social_eitaa', 'eitaa', 'ایتا' ),
                                                                array( 'social_telegram', 'eitaa', 'تلگرام' ),
                                                                array( 'social_instagram', 'target', 'اینستاگرام' ),
                                                                array( 'social_linkedin', 'users', 'لینکدین' ),
                                                                array( 'social_aparat', 'target', 'آپارات' ),
                                                        );
                                                        foreach ( $sanirma_socials as $social ) {
                                                                $url = sanirma_opt( $social[0] );
                                                                if ( ! $url ) {
                                                                        continue;
                                                                }
                                                                printf(
                                                                        '<a aria-label="%1$s" title="%1$s" class="grid place-items-center w-10 h-10 rounded-full border border-cream/15 hover:border-solar hover:text-gold transition-colors" href="%2$s" target="_blank" rel="noreferrer noopener">%3$s</a>',
                                                                        esc_attr( $social[2] ),
                                                                        esc_url( $url ),
                                                                        sanirma_get_icon( $social[1], 'w-5 h-5' ) // phpcs:ignore
                                                                );
                                                        }
                                                        ?>
                                                </div>
                                        </li>
                                </ul>

                                <?php if ( is_active_sidebar( 'footer-widgets' ) ) : ?>
                                        <div class="mt-6"><?php dynamic_sidebar( 'footer-widgets' ); ?></div>
                                <?php endif; ?>
                        </div>
                </div>
        </div>

        <div class="relative border-t border-cream/10">
                <div class="<?php echo esc_attr( $sanirma_container ); ?> mx-auto px-5 md:px-8 py-5 flex flex-col md:flex-row items-center justify-between gap-3 text-[12px] text-sage/70">
                        <span><?php echo esc_html( str_replace( '{year}', sanirma_num( wp_date( 'Y' ) ), (string) sanirma_opt( 'footer_copy' ) ) ); ?></span>
                        <span class="flex items-center gap-2">
                                <?php sanirma_icon( 'sun', 'w-4 h-4 text-solar' ); ?><?php echo esc_html( sanirma_opt( 'footer_tagline' ) ); ?>
                        </span>
                </div>
        </div>
</footer>

<?php if ( sanirma_is_on( 'back_to_top' ) ) : ?>
        <button type="button" class="sanirma-top fixed bottom-6 start-6 z-[70] grid place-items-center w-12 h-12 rounded-full bg-solar text-night-950 shadow-lg opacity-0 pointer-events-none transition-all duration-300" aria-label="بازگشت به بالا">
                <?php sanirma_icon( 'arrow', 'w-5 h-5 rotate-90' ); ?>
        </button>
<?php endif; ?>

<?php if ( sanirma_is_on( 'float_whatsapp' ) && sanirma_opt( 'float_whatsapp_link' ) ) : ?>
        <a href="<?php echo esc_url( sanirma_opt( 'float_whatsapp_link' ) ); ?>" target="_blank" rel="noreferrer noopener" aria-label="گفتگو در واتساپ"
                class="sanirma-float hidden md:grid fixed bottom-6 end-6 z-[70] place-items-center w-12 h-12 rounded-full bg-moss text-night-950 shadow-lg hover:scale-110 transition-transform">
                <?php sanirma_icon( 'whatsapp', 'w-6 h-6' ); ?>
        </a>
<?php endif; ?>

<?php if ( sanirma_is_on( 'float_call' ) ) : ?>
        <a href="<?php echo esc_url( sanirma_opt( 'contact_phone_l' ) ); ?>" aria-label="تماس تلفنی"
                class="sanirma-float hidden md:grid fixed bottom-24 end-6 z-[70] place-items-center w-12 h-12 rounded-full bg-solar text-night-950 shadow-lg hover:scale-110 transition-transform">
                <?php sanirma_icon( 'phone', 'w-6 h-6' ); ?>
        </a>
<?php endif; ?>

<?php
/* ------------------------------------------------ sticky mobile action bar */
if ( sanirma_is_on( 'mobile_bar' ) ) :
        $sanirma_bar_items = sanirma_rows( 'mbar_items' );
        if ( $sanirma_bar_items ) :
                $sanirma_bar_style = sanirma_opt( 'mbar_style', 'blur' );
                $sanirma_bar_label = sanirma_opt( 'mbar_label_mode', 'all' );
                $sanirma_bar_cls   = array( 'sanirma-mobile-bar', 'md:hidden', 'fixed', 'inset-x-0', 'bottom-0', 'z-[75]' );
                $sanirma_bar_cls[] = 'is-' . $sanirma_bar_style;
                $sanirma_bar_cls[] = sanirma_is_on( 'mbar_labels' ) ? 'has-labels' : 'no-labels';
                $sanirma_bar_cls[] = 'active' === $sanirma_bar_label ? 'is-label-active' : 'is-label-all';

                /* Build the buttons first so the column count matches what is
                   actually printed (a cart item is skipped while WC is off). */
                $sanirma_bar_html  = '';
                $sanirma_bar_count = 0;

                foreach ( $sanirma_bar_items as $sanirma_bar_item ) {
                        $type  = sanirma_row( $sanirma_bar_item, 'type', 'link' );
                        $label = sanirma_row( $sanirma_bar_item, 'label' );
                        $icon  = sanirma_row( $sanirma_bar_item, 'icon', 'bolt' );
                        $hl    = '1' === (string) sanirma_row( $sanirma_bar_item, 'highlight', '0' );
                        $class = 'sanirma-mobile-bar__item' . ( $hl ? ' is-primary' : '' );
                        $badge = '';
                        $attrs = '';
                        $tag   = 'a';
                        $href  = '#';

                        switch ( $type ) {
                                case 'phone':
                                        $href = sanirma_opt( 'contact_phone_l' ) ? sanirma_opt( 'contact_phone_l' ) : 'tel:';
                                        break;
                                case 'whatsapp':
                                        $href  = sanirma_opt( 'social_whatsapp' ) ? sanirma_opt( 'social_whatsapp' ) : sanirma_opt( 'float_whatsapp_link' );
                                        $attrs = ' target="_blank" rel="noreferrer noopener"';
                                        break;
                                case 'cart':
                                        if ( ! sanirma_cart_active() ) {
                                                continue 2;
                                        }
                                        $href  = sanirma_url( '/cart' );
                                        $badge = function_exists( 'sanirma_wc_cart_badge_html' ) ? sanirma_wc_cart_badge_html( 'mobile' ) : ''; // Phase F unified renderer.
                                        break;
                                case 'menu':
                                        $tag   = 'button';
                                        $attrs = ' type="button" data-mmenu-open aria-controls="sanirma-mobile-menu"';
                                        break;
                                case 'top':
                                        $tag   = 'button';
                                        $attrs = ' type="button" data-scroll-top';
                                        break;
                                default:
                                        $href = sanirma_url( sanirma_row( $sanirma_bar_item, 'url', '/contact' ) );
                        }

                        if ( 'a' === $tag && ( ! $href || '#' === $href ) ) {
                                continue;
                        }

                        $sanirma_bar_html .= sprintf(
                                '<%1$s class="%2$s"%3$s%4$s aria-label="%5$s">%6$s%7$s%8$s</%1$s>',
                                esc_attr( $tag ),
                                esc_attr( $class ),
                                'a' === $tag ? ' href="' . esc_url( $href ) . '"' : '',
                                $attrs, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                                esc_attr( $label ),
                                sanirma_get_icon( $icon, 'w-5 h-5' ), // phpcs:ignore
                                sanirma_is_on( 'mbar_labels' ) ? '<span>' . esc_html( $label ) . '</span>' : '',
                                $badge // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                        );
                        ++$sanirma_bar_count;
                }

                if ( $sanirma_bar_count ) :
                        ?>
                        <nav class="<?php echo esc_attr( implode( ' ', $sanirma_bar_cls ) ); ?>" aria-label="نوار دسترسی سریع"
                                data-hide-scroll="<?php echo sanirma_is_on( 'mbar_hide_scroll' ) ? '1' : '0'; ?>"
                                data-cols="<?php echo (int) $sanirma_bar_count; ?>"
                                style="--snr-bar-cols:<?php echo (int) $sanirma_bar_count; ?>">
                                <?php echo $sanirma_bar_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        </nav>
                        <?php
                endif;
        endif;
endif;
?>

<?php wp_footer(); ?>
</body>
</html>
