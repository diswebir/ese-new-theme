<?php
/**
 * Front-end assets.
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

/**
 * Enqueue styles and scripts.
 *
 * @return void
 */
function sanirma_enqueue() {
        /* Optional external font stylesheet (only when the admin provides one). */
        $custom_url = sanirma_opt( 'font_url' );
        if ( $custom_url ) {
                wp_enqueue_style( 'sanirma-fonts-custom', esc_url_raw( $custom_url ), array(), null ); // phpcs:ignore
        }

        wp_enqueue_style( 'sanirma-tailwind', SANIRMA_URI . '/assets/css/tailwind.css', array(), SANIRMA_VERSION );
        wp_enqueue_style( 'sanirma-theme', SANIRMA_URI . '/assets/css/theme.css', array( 'sanirma-tailwind' ), SANIRMA_VERSION );
        wp_enqueue_style( 'sanirma-style', get_stylesheet_uri(), array( 'sanirma-theme' ), SANIRMA_VERSION );

        wp_add_inline_style( 'sanirma-theme', sanirma_dynamic_css() );

        wp_enqueue_script( 'sanirma-theme', SANIRMA_URI . '/assets/js/theme.js', array(), SANIRMA_VERSION, true );
        wp_localize_script(
                'sanirma-theme',
                'sanirmaData',
                array(
                        'ajax'        => set_url_scheme( admin_url( 'admin-ajax.php' ), 'relative' ), // same-origin: immune to http/https proxies, domain aliases, mixed-content blocks
                        'nonce'       => wp_create_nonce( 'sanirma_form' ),
                        'anim'        => sanirma_is_on( 'enable_anim' ) ? 1 : 0,
                        'persianNums' => sanirma_is_on( 'persian_nums' ) ? 1 : 0,
                        'lazy'        => sanirma_is_on( 'lazy_images' ) ? 1 : 0,
                        'defaultMode' => sanirma_opt( 'dark_default', 'dark' ),
                        'toastLife'   => (int) sanirma_opt( 'cart_toast', 5 ),
                        'i18n'        => array(
                                'cartAdded'    => sanirma_opt( 'cart_added', 'به سبد خرید اضافه شد ✓' ),
                                'cartRemoved'  => sanirma_opt( 'cart_removed_msg', 'از سبد خرید حذف شد' ),
                                'trackingCode' => sanirma_opt( 'forms_code_label', 'کد پیگیری:' ),
                                'remove'       => sanirma_opt( 'cart_remove', 'حذف' ),
                                'close'        => 'بستن',
                                'quotePending' => sanirma_opt( 'cart_line_note', 'قیمت: استعلام از کارشناس' ),
                                'acceptTerms'  => 'برای ثبت سفارش، شرایط را تأیید کنید.',
                                'qtyMinus'     => 'کاهش تعداد',
                                'qtyPlus'      => 'افزایش تعداد',
                                'qtyLabel'     => 'تعداد',
                                'cartStale'    => sanirma_opt( 'cart_stale', 'برخی اقلام دیگر در دسترس نیستند و از سبد حذف شدند.' ),
                                'fillField'    => 'لطفاً «%s» را کامل کنید.',
                                'fillRequired' => 'لطفاً فیلدهای الزامی را کامل کنید.',
                                'serverError'  => 'خطا در ارتباط با سرور',
                                'sending' => 'در حال ارسال…',
                                'success' => sanirma_opt( 'form_success' ),
                                'error'   => sanirma_opt( 'form_error' ),
                                'required' => 'این فیلد الزامی است.',
                                'phone'   => 'شماره تماس معتبر نیست.',
                                'email'   => 'ایمیل معتبر نیست.',
                        ),
                )
        );

        if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
                wp_enqueue_script( 'comment-reply' );
        }

        $custom_js = sanirma_opt( 'custom_js' );
        if ( $custom_js ) {
                wp_add_inline_script( 'sanirma-theme', $custom_js );
        }
}
add_action( 'wp_enqueue_scripts', 'sanirma_enqueue' );

/**
 * Drop the block-library stylesheet on pages that contain no blocks.
 *
 * @return void
 */
function sanirma_maybe_dequeue_block_styles() {
        if ( is_admin() ) {
                return;
        }
        $uses_blocks = false;
        if ( is_singular() ) {
                $post = get_post();
                $uses_blocks = $post && has_blocks( $post );
        }
        if ( $uses_blocks ) {
                return;
        }
        wp_dequeue_style( 'wp-block-library' );
        wp_dequeue_style( 'wp-block-library-theme' );
        wp_dequeue_style( 'global-styles' );
        wp_dequeue_style( 'classic-theme-styles' );
}
add_action( 'wp_enqueue_scripts', 'sanirma_maybe_dequeue_block_styles', 100 );

/**
 * Editor styles so the block editor matches the front-end.
 *
 * @return void
 */
function sanirma_editor_assets() {
        add_editor_style( 'assets/css/editor.css' );
}
add_action( 'admin_init', 'sanirma_editor_assets' );

/**
 * Output head code and meta.
 *
 * @return void
 */
function sanirma_head_code() {
        $favicon = sanirma_image_url( sanirma_opt( 'favicon' ) );
        if ( $favicon ) {
                echo '<link rel="icon" href="' . esc_url( $favicon ) . '" />' . "\n";
                echo '<link rel="apple-touch-icon" href="' . esc_url( $favicon ) . '" />' . "\n";
        }

        echo '<meta name="theme-color" content="' . esc_attr( sanirma_opt( 'color_night_900' ) ) . '" />' . "\n";

        /* Apply the saved colour mode before paint to avoid a flash. */
        $default_mode = sanirma_opt( 'dark_default', 'dark' );
        echo '<script>(function(){try{var d="' . esc_js( $default_mode ) . '";if(d==="auto"){d=window.matchMedia&&window.matchMedia("(prefers-color-scheme: light)").matches?"light":"dark";}var m=localStorage.getItem("sanirma-mode")||d;if(m==="light"){document.documentElement.classList.add("light");}}catch(e){}})();</script>' . "\n";

        $head = sanirma_opt( 'head_code' );
        if ( $head ) {
                echo $head; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        }
}
add_action( 'wp_head', 'sanirma_head_code', 5 );

/**
 * Footer code.
 *
 * @return void
 */
function sanirma_footer_code() {
        $code = sanirma_opt( 'footer_code' );
        if ( $code ) {
                echo $code; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        }
}
add_action( 'wp_footer', 'sanirma_footer_code', 99 );

/**
 * Add loading="lazy" and decoding hints to content images.
 *
 * @param string $html Image HTML.
 * @return string
 */
function sanirma_lazy_images( $html ) {
        if ( ! sanirma_is_on( 'lazy_images' ) || false !== strpos( $html, 'loading=' ) ) {
                return $html;
        }
        return str_replace( '<img ', '<img loading="lazy" decoding="async" ', $html );
}
add_filter( 'post_thumbnail_html', 'sanirma_lazy_images' );
add_filter( 'get_avatar', 'sanirma_lazy_images' );
