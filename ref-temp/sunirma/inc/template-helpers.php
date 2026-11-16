<?php
/**
 * Template helpers and reusable UI pieces.
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

/**
 * Convert latin digits to Persian digits when enabled.
 *
 * @param string|int $value Value.
 * @return string
 */
function sanirma_num( $value ) {
        $value = (string) $value;
        if ( ! sanirma_is_on( 'persian_nums' ) ) {
                return $value;
        }
        $en = array( '0', '1', '2', '3', '4', '5', '6', '7', '8', '9' );
        $fa = array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' );
        return str_replace( $en, $fa, $value );
}

/**
 * Container class from the options.
 *
 * @return string
 */
function sanirma_container() {
        $value = (string) sanirma_opt( 'container', 'max-w-7xl' );
        $map   = array(
                'max-w-6xl'        => 'max-w-6xl',
                'max-w-7xl'        => 'max-w-7xl',
                'max-w-\[1440px\]' => 'max-w-[1440px]',
                'max-w-full'       => 'max-w-full',
        );
        return isset( $map[ $value ] ) ? $map[ $value ] : 'max-w-7xl';
}

/**
 * Grid column classes helper.
 *
 * @param int|string $cols Column count.
 * @return string
 */
function sanirma_grid_cols( $cols ) {
        $map = array(
                '2' => 'sm:grid-cols-2',
                '3' => 'sm:grid-cols-2 lg:grid-cols-3',
                '4' => 'sm:grid-cols-2 lg:grid-cols-4',
        );
        $cols = (string) $cols;
        return isset( $map[ $cols ] ) ? $map[ $cols ] : $map['3'];
}

/**
 * Resolve an admin-entered link to a real URL.
 *
 * @param string $link Link value.
 * @return string
 */
function sanirma_url( $link ) {
        $link = trim( (string) $link );
        if ( '' === $link ) {
                return home_url( '/' );
        }
        if ( preg_match( '#^(https?:|tel:|mailto:|\#|//)#i', $link ) ) {
                return $link;
        }

        /* Keep a #fragment / ?query and resolve only the path part. */
        $suffix = '';
        if ( preg_match( '/^([^#?]*)([#?].*)$/', $link, $m ) ) {
                $link   = $m[1];
                $suffix = $m[2];
        }
        if ( '' === trim( $link, '/' ) && '' !== $suffix ) {
                return home_url( '/' ) . $suffix;
        }

        $slug = trim( $link, '/' );

        if ( '' === $slug || 'home' === $slug ) {
                $home = (int) sanirma_opt( 'page_home' );
                if ( $home && 'publish' === get_post_status( $home ) ) {
                        return (string) get_permalink( $home );
                }
                return home_url( '/' );
        }

        /* 1. An explicit page assigned in the admin always wins. */
        $assigned = sanirma_assigned_page( $slug );
        if ( $assigned ) {
                return (string) get_permalink( $assigned ) . $suffix;
        }

        /* 1b. Phase C (v6.0.0): when WooCommerce is active, the shop page IS
           the products archive (the sanirma_product CPT was removed in
           Phase B). Cart-page links like sanirma_url('/products') keep
           working and point at wc_get_page_permalink('shop'). */
        if ( 'products' === $slug && function_exists( 'sanirma_wc_active' ) && sanirma_wc_active() && function_exists( 'wc_get_page_permalink' ) ) {
                $shop = wc_get_page_permalink( 'shop' );
                if ( $shop ) {
                        return $shop . $suffix;
                }
        }

        /* 2. Custom post type archives. */
        $archives = array(
                'packages' => 'sanirma_package',
                'projects' => 'sanirma_project',
                'services' => 'sanirma_service',
        );

        if ( isset( $archives[ $slug ] ) ) {
                $url = get_post_type_archive_link( $archives[ $slug ] );
                if ( $url ) {
                        return $url . $suffix;
                }
        }

        if ( 'blog' === $slug ) {
                $page = (int) get_option( 'page_for_posts' );
                if ( $page ) {
                        return get_permalink( $page ) . $suffix;
                }
        }

        /* 3. A page with that slug. */
        $page = get_page_by_path( $slug );
        if ( $page && 'publish' === $page->post_status ) {
                return get_permalink( $page ) . $suffix;
        }

        /* 4. A page using the matching template (survives slug renames). */
        $template = sanirma_page_by_template( $slug );
        if ( $template ) {
                return (string) get_permalink( $template ) . $suffix;
        }

        return home_url( '/' . $slug . '/' ) . $suffix;
}

/**
 * Map of routable slugs to their option keys and page templates.
 *
 * @return array
 */
function sanirma_route_map() {
        return array(
                'about'    => array( 'option' => 'page_about', 'template' => 'templates/template-about.php', 'label' => 'درباره ما' ),
                'contact'  => array( 'option' => 'page_contact', 'template' => 'templates/template-contact.php', 'label' => 'تماس با ما' ),
                'faq'      => array( 'option' => 'page_faq', 'template' => 'templates/template-faq.php', 'label' => 'سؤالات متداول' ),
                'cart'     => array( 'option' => 'page_cart', 'template' => 'templates/template-cart.php', 'label' => 'سبد خرید' ),
                'smart'    => array( 'option' => 'page_smart', 'template' => 'templates/template-smart.php', 'label' => 'سیستم‌های هوشمند' ),
                'loan'     => array( 'option' => 'page_loan', 'template' => 'templates/template-loan.php', 'label' => 'وام نیروگاه خورشیدی' ),
                'blog'     => array( 'option' => 'page_blog', 'template' => '', 'label' => 'مقالات' ),
                'packages' => array( 'option' => 'page_packages', 'template' => '', 'label' => 'پکیج‌ها' ),
                'services' => array( 'option' => 'page_services', 'template' => '', 'label' => 'خدمات' ),
                'projects' => array( 'option' => 'page_projects', 'template' => '', 'label' => 'پروژه‌ها' ),
                'products' => array( 'option' => 'page_products', 'template' => '', 'label' => 'فروشگاه تجهیزات' ),
                'home'     => array( 'option' => 'page_home', 'template' => 'templates/template-home.php', 'label' => 'خانه' ),
        );
}

/**
 * The page ID an admin assigned to a route (0 when unset or deleted).
 *
 * @param string $slug Route slug.
 * @return int
 */
function sanirma_assigned_page( $slug ) {
        $map = sanirma_route_map();
        if ( ! isset( $map[ $slug ] ) ) {
                return 0;
        }
        $id = (int) sanirma_opt( $map[ $slug ]['option'] );
        if ( $id && 'publish' === get_post_status( $id ) ) {
                return $id;
        }
        return 0;
}

/**
 * Find a page that uses a given page template.
 *
 * @param string $slug Route slug.
 * @return int
 */
function sanirma_page_by_template( $slug ) {
        $map = sanirma_route_map();
        if ( empty( $map[ $slug ]['template'] ) ) {
                return 0;
        }
        $found = get_posts(
                array(
                        'post_type'      => 'page',
                        'post_status'    => 'publish',
                        'posts_per_page' => 1,
                        'fields'         => 'ids',
                        'meta_key'       => '_wp_page_template', // phpcs:ignore WordPress.DB.SlowDBQuery
                        'meta_value'     => $map[ $slug ]['template'], // phpcs:ignore WordPress.DB.SlowDBQuery
                )
        );
        return $found ? (int) $found[0] : 0;
}

/**
 * Admin report of where every theme route currently points.
 *
 * @return string
 */
function sanirma_routing_report() {
        $rows = '';
        foreach ( sanirma_route_map() as $slug => $route ) {
                $assigned = sanirma_assigned_page( $slug );
                $url      = sanirma_url( '/' . $slug );
                $how      = $assigned ? 'برگه انتخاب‌شده در پنل' : 'تشخیص خودکار';
                $broken   = ( ! $assigned && (int) sanirma_opt( $route['option'] ) ) ? ' <b style="color:#b32d2e">(برگه انتخاب‌شده حذف شده)</b>' : '';
                $rows    .= sprintf(
                        '<tr><td style="padding:6px 10px;font-weight:700">%1$s</td><td style="padding:6px 10px"><a href="%2$s" target="_blank" rel="noreferrer" dir="ltr">%2$s</a></td><td style="padding:6px 10px;color:#6b7280">%3$s%4$s</td></tr>',
                        esc_html( $route['label'] ),
                        esc_url( $url ),
                        esc_html( $how ),
                        $broken
                );
        }
        return '<table style="width:100%;border-collapse:collapse;font-size:12px">' . $rows . '</table>';
}

/**
 * Resolve an image value (URL or attachment ID) to a URL.
 *
 * @param mixed  $value Value.
 * @param string $size  Image size.
 * @return string
 */
function sanirma_image_url( $value, $size = 'full' ) {
        if ( is_numeric( $value ) && (int) $value > 0 ) {
                $src = wp_get_attachment_image_url( (int) $value, $size );
                return $src ? $src : '';
        }
        $value = trim( (string) $value );
        return $value;
}

/**
 * Escape an image src that may be a data: URI (esc_url strips those).
 *
 * @param string $src Source.
 * @return string
 */
function sanirma_esc_src( $src ) {
        $src = (string) $src;
        if ( 0 === strpos( $src, 'data:image/' ) ) {
                return esc_attr( $src );
        }
        return esc_url( $src );
}

/**
 * Inline SVG placeholder used when no image is available.
 *
 * @return string
 */
function sanirma_placeholder_image() {
        $fallback = sanirma_image_url( sanirma_opt( 'img_fallback' ) );
        if ( $fallback ) {
                return $fallback;
        }
        $solar = sanirma_opt( 'color_solar', '#f2a31b' );
        $night = sanirma_opt( 'color_night_800', '#121b17' );
        $svg   = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 600">'
                . '<rect width="800" height="600" fill="' . $night . '"/>'
                . '<g fill="none" stroke="' . $solar . '" stroke-width="10" opacity="0.5">'
                . '<circle cx="400" cy="300" r="70"/>'
                . '<path d="M400 170v-45M400 475v45M270 300h-45M575 300h45M310 210l-32-32M490 390l32 32M310 390l-32 32M490 210l32-32" stroke-linecap="round"/>'
                . '</g></svg>';
        return 'data:image/svg+xml;base64,' . base64_encode( $svg ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
}

/**
 * Featured image URL with graceful fallbacks.
 *
 * @param int    $post_id Post ID.
 * @param string $size    Size.
 * @return string
 */
function sanirma_thumb( $post_id = 0, $size = 'sanirma-wide' ) {
        $post_id = $post_id ? $post_id : get_the_ID();
        if ( $post_id && has_post_thumbnail( $post_id ) ) {
                $src = get_the_post_thumbnail_url( $post_id, $size );
                if ( $src ) {
                        return $src;
                }
        }
        $remote = $post_id ? get_post_meta( $post_id, '_sanirma_image', true ) : '';
        if ( $remote ) {
                return sanirma_image_url( $remote );
        }
        return sanirma_placeholder_image();
}

/**
 * Print an <img> tag with lazy-loading and a safe fallback.
 *
 * @param string $src   Source.
 * @param string $alt   Alt text.
 * @param string $class Classes.
 * @param array  $args  Extra args (eager => bool).
 * @return void
 */
function sanirma_img( $src, $alt = '', $class = '', $args = array() ) {
        $src   = $src ? $src : sanirma_placeholder_image();
        $eager = ! empty( $args['eager'] );

        /* Reuse the attachment when possible: gives srcset, sizes and dimensions. */
        $attachment_id = 0;
        if ( 0 !== strpos( $src, 'data:' ) ) {
                $attachment_id = ! empty( $args['id'] ) ? (int) $args['id'] : attachment_url_to_postid( $src );
        }

        if ( $attachment_id ) {
                $alt_text = $alt ? $alt : get_post_meta( $attachment_id, '_wp_attachment_image_alt', true );
                echo wp_get_attachment_image( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                        $attachment_id,
                        ! empty( $args['size'] ) ? $args['size'] : 'sanirma-wide',
                        false,
                        array(
                                'class'         => $class,
                                'alt'           => $alt_text,
                                'decoding'      => 'async',
                                'loading'       => $eager ? 'eager' : 'lazy',
                                'fetchpriority' => $eager ? 'high' : 'auto',
                        )
                );
                return;
        }

        $dimensions = '';
        if ( ! empty( $args['width'] ) && ! empty( $args['height'] ) ) {
                $dimensions = sprintf( ' width="%d" height="%d"', (int) $args['width'], (int) $args['height'] );
        }

        printf(
                '<img src="%1$s" alt="%2$s" class="%3$s"%6$s %4$s decoding="async" onerror="this.onerror=null;this.src=\'%5$s\';this.classList.add(\'snr-img-fallback\')" />',
                sanirma_esc_src( $src ),
                esc_attr( $alt ),
                esc_attr( $class ),
                $eager ? 'fetchpriority="high"' : 'loading="lazy"',
                sanirma_esc_src( sanirma_placeholder_image() ),
                $dimensions
        );
}

/**
 * Section eyebrow + two-line heading markup used across the design.
 *
 * @param array $args Arguments.
 * @return void
 */
function sanirma_section_heading( $args = array() ) {
        $a = wp_parse_args(
                $args,
                array(
                        'eyebrow' => '',
                        'title1'  => '',
                        'title2'  => '',
                        'desc'    => '',
                        'light'   => false,
                        'center'  => false,
                        'class'   => '',
                )
        );

        $muted   = $a['light'] ? 'snr-muted-ink' : 'text-sage';
        $title_c = $a['light'] ? 'text-ink' : 'text-cream gold-line';
        $eyebrow = $a['light'] ? 'snr-on-cream' : 'text-solar';
        $wrap    = $a['center'] ? 'max-w-2xl mx-auto text-center mb-10 md:mb-14' : 'max-w-2xl mb-10 md:mb-14';

        if ( ! $a['eyebrow'] && ! $a['title1'] && ! $a['title2'] && ! $a['desc'] ) {
                return;
        }
        ?>
        <div class="<?php echo esc_attr( $wrap . ' ' . $a['class'] ); ?>">
                <?php if ( $a['eyebrow'] ) : ?>
                        <div class="reveal" style="transition-delay:0ms;--y:26px">
                                <span class="inline-flex items-center gap-2 text-xs font-bold tracking-widest <?php echo esc_attr( $eyebrow ); ?>">
                                        <span class="w-8 h-px bg-current inline-block"></span><?php echo esc_html( $a['eyebrow'] ); ?>
                                </span>
                        </div>
                <?php endif; ?>
                <?php if ( $a['title1'] || $a['title2'] ) : ?>
                        <h2 class="font-display lines snr-h2 mt-3 <?php echo esc_attr( $title_c ); ?> <?php echo $a['center'] ? '' : 'inline-block'; ?>">
                                <?php if ( $a['title1'] ) : ?>
                                        <span class="mask-line"><span style="transition-delay:0ms"><?php echo esc_html( $a['title1'] ); ?></span></span>
                                <?php endif; ?>
                                <?php if ( $a['title2'] ) : ?>
                                        <span class="mask-line"><span style="transition-delay:140ms"><?php echo esc_html( $a['title2'] ); ?></span></span>
                                <?php endif; ?>
                        </h2>
                <?php endif; ?>
                <?php if ( $a['desc'] ) : ?>
                        <div class="reveal" style="transition-delay:150ms;--y:26px">
                                <p class="mt-5 text-sm md:text-base leading-8 <?php echo esc_attr( $muted ); ?>"><?php echo esc_html( $a['desc'] ); ?></p>
                        </div>
                <?php endif; ?>
        </div>
        <?php
}

/**
 * Primary / ghost button markup.
 *
 * @param string $label Label.
 * @param string $url   URL.
 * @param string $style primary|ghost|light|dark.
 * @param string $extra Extra classes.
 * @return void
 */
function sanirma_button( $label, $url, $style = 'primary', $extra = '' ) {
        if ( ! $label ) {
                return;
        }
        $base = 'sanirma-btn group inline-flex items-center justify-center gap-2 rounded-full px-6 py-3 text-sm font-bold transition-all duration-300 select-none ';
        $map  = array(
                'primary' => 'bg-solar text-night-950 hover:bg-gold snr-shadow-btn hover:-translate-y-0.5',
                'ghost'   => 'border border-cream/25 text-cream hover:border-solar hover:text-gold hover:-translate-y-0.5',
                'light'   => 'border border-ink/20 text-ink hover:border-solar-deep hover:text-solar-deep hover:-translate-y-0.5',
                'dark'    => 'bg-ink text-cream hover:bg-night-700 hover:-translate-y-0.5',
        );
        $class = $base . ( isset( $map[ $style ] ) ? $map[ $style ] : $map['primary'] ) . ' ' . $extra;
        printf(
                '<a class="%1$s" href="%2$s">%3$s%4$s</a>',
                esc_attr( $class ),
                esc_url( sanirma_url( $url ) ),
                esc_html( $label ),
                sanirma_get_icon( 'arrow', 'w-4 h-4 transition-transform duration-300 group-hover:-translate-x-1' ) // phpcs:ignore
        );
}

/**
 * Split a comma separated string into a trimmed array.
 *
 * @param string $value Value.
 * @return array
 */
function sanirma_split( $value ) {
        if ( is_array( $value ) ) {
                return $value;
        }
        $parts = explode( ',', (string) $value );
        return array_values( array_filter( array_map( 'trim', $parts ) ) );
}

/**
 * Query helper for theme content types.
 *
 * @param string $type  Post type.
 * @param int    $count Count.
 * @param array  $args  Extra args.
 * @return WP_Query
 */
function sanirma_query( $type, $count = 3, $args = array() ) {
        return new WP_Query(
                array_merge(
                        array(
                                'post_type'           => $type,
                                'posts_per_page'      => max( 1, (int) $count ),
                                'ignore_sticky_posts' => true,
                                'orderby'             => array( 'menu_order' => 'ASC', 'date' => 'DESC' ),
                                'no_found_rows'       => true,
                                'post_status'         => 'publish',
                        ),
                        $args
                )
        );
}

/**
 * Page hero used on inner pages.
 *
 * @param array $args Args.
 * @return void
 */
function sanirma_page_hero( $args = array() ) {
        $a = wp_parse_args(
                $args,
                array(
                        'eyebrow' => '',
                        'title'   => '',
                        'desc'    => '',
                        'image'   => '',
                        'compact' => false,
                )
        );
        $pad = $a['compact'] ? 'py-12 md:py-16' : 'py-16 md:py-24';
        ?>
        <section class="relative overflow-hidden bg-night-900 border-b border-cream/5">
                <div class="absolute inset-0 snr-glow-page"></div>
                <?php if ( $a['image'] ) : ?>
                        <img src="<?php echo sanirma_esc_src( $a['image'] ); // phpcs:ignore ?>" alt="" class="absolute inset-0 w-full h-full object-cover" style="opacity:<?php echo esc_attr( max( 5, min( 100, (int) sanirma_opt( 'hero_image_opacity', 20 ) ) ) / 100 ); ?>" loading="lazy" decoding="async" />
                        <div class="absolute inset-0 bg-gradient-to-t from-night-900 via-night-900/70 to-night-900/40"></div>
                <?php endif; ?>
                <div class="relative <?php echo esc_attr( sanirma_container() ); ?> mx-auto px-5 md:px-8 <?php echo esc_attr( $pad ); ?>">
                        <?php if ( $a['eyebrow'] ) : ?>
                                <span class="inline-flex items-center gap-2 rounded-full border border-solar/40 bg-solar/10 px-4 py-1.5 text-xs font-bold text-gold">
                                        <span class="w-1.5 h-1.5 rounded-full bg-solar animate-pulse-dot"></span><?php echo esc_html( $a['eyebrow'] ); ?>
                                </span>
                        <?php endif; ?>
                        <h1 class="font-display snr-h1 mt-5 text-cream"><?php echo esc_html( $a['title'] ); ?></h1>
                        <?php if ( $a['desc'] ) : ?>
                                <p class="mt-5 max-w-2xl text-sm md:text-base leading-8 text-sage"><?php echo esc_html( $a['desc'] ); ?></p>
                        <?php endif; ?>
                        <?php sanirma_breadcrumbs(); ?>
                </div>
        </section>
        <?php
}

/**
 * Breadcrumbs.
 *
 * @return void
 */
function sanirma_breadcrumbs() {
        if ( is_front_page() || ! sanirma_is_on( 'breadcrumbs' ) ) {
                return;
        }
        $items = function_exists( 'sanirma_breadcrumb_items' ) ? sanirma_breadcrumb_items() : array();
        if ( count( $items ) < 2 ) {
                return;
        }

        echo '<nav class="mt-6 flex flex-wrap items-center gap-2 text-[12px] text-sage" aria-label="مسیر راهنما">';
        foreach ( $items as $i => $item ) {
                if ( $i > 0 ) {
                        echo '<span class="opacity-40" aria-hidden="true">/</span>';
                }
                if ( ! empty( $item['url'] ) ) {
                        printf(
                                '<a class="hover:text-gold transition-colors" href="%1$s">%2$s</a>',
                                esc_url( $item['url'] ),
                                esc_html( $item['name'] )
                        );
                } else {
                        printf( '<span class="text-cream/80" aria-current="page">%s</span>', esc_html( wp_trim_words( $item['name'], 9 ) ) );
                }
        }
        echo '</nav>';
}

/**
 * Pagination markup.
 *
 * @return void
 */
function sanirma_pagination() {
        $links = paginate_links(
                array(
                        'type'      => 'array',
                        'prev_text' => '‹ قبلی',
                        'next_text' => 'بعدی ›',
                )
        );
        if ( ! $links ) {
                return;
        }
        echo '<nav class="mt-14 flex flex-wrap items-center justify-center gap-2" aria-label="صفحه‌بندی">';
        foreach ( $links as $link ) {
                $link = str_replace(
                        array( 'page-numbers current', 'page-numbers' ),
                        array( 'px-4 py-2 rounded-full bg-solar text-night-950 font-bold text-sm', 'px-4 py-2 rounded-full border border-cream/15 text-cream/80 hover:border-solar hover:text-gold text-sm font-bold transition-colors' ),
                        $link
                );
                echo wp_kses_post( $link );
        }
        echo '</nav>';
}

/**
 * Star rating markup.
 *
 * @param int $rating Rating 1-5.
 * @return void
 */
function sanirma_stars( $rating = 5 ) {
        $rating = max( 1, min( 5, (int) $rating ) );
        echo '<span class="flex items-center gap-0.5 text-solar" aria-label="' . esc_attr( $rating . ' از ۵' ) . '">';
        for ( $i = 0; $i < 5; $i++ ) {
                echo '<span class="' . ( $i < $rating ? 'opacity-100' : 'opacity-25' ) . '">★</span>';
        }
        echo '</span>';
}

/**
 * Are there posts of a given type?
 *
 * @param string $type Post type.
 * @return bool
 */
function sanirma_has_posts( $type ) {
        static $cache = array();
        if ( ! isset( $cache[ $type ] ) ) {
                $counts          = wp_count_posts( $type );
                $cache[ $type ] = $counts && isset( $counts->publish ) && (int) $counts->publish > 0;
        }
        return $cache[ $type ];
}

/**
 * Should the editor content block be rendered?
 *
 * Demo/imported items often duplicate the excerpt inside the content; in that
 * case we skip the block so the page does not repeat itself.
 *
 * @return bool
 */
function sanirma_has_real_content() {
        $content = trim( wp_strip_all_tags( get_the_content() ) );
        if ( '' === $content ) {
                return false;
        }
        $compare = array(
                trim( wp_strip_all_tags( get_the_excerpt() ) ),
                trim( sanirma_meta( 'tagline' ) ),
                trim( sanirma_meta( 'result' ) ),
        );
        foreach ( $compare as $other ) {
                if ( $other && $content === $other ) {
                        return false;
                }
        }
        return true;
}
/* ---------------------------------------------------------------- AJAX hardening */
/**
 * Keep stray PHP output (host notices, late plugin echoes) out of AJAX JSON.
 *
 * Entry point for every frontend AJAX handler; pairs with the send wrappers
 * below. Without this a single warning corrupts the payload and every form
 * on the site shows the generic submit error.
 *
 * @return void
 */
function sanirma_ajax_capture_output() {
	ob_start(); // phpcs:ignore
}

/**
 * Discard captured stray output before sending a JSON payload.
 *
 * @return void
 */
function sanirma_ajax_discard_output() {
	while ( ob_get_level() > 0 ) {
		ob_end_clean();
	}
}

/**
 * wp_send_json_success() with a guaranteed-clean buffer.
 *
 * @param mixed $data Optional payload.
 * @return void
 */
function sanirma_send_json_success( $data = null ) {
	sanirma_ajax_discard_output();
	wp_send_json_success( $data );
}

/**
 * wp_send_json_error() with a guaranteed-clean buffer.
 *
 * @param mixed $data Optional payload.
 * @return void
 */
function sanirma_send_json_error( $data = null ) {
	sanirma_ajax_discard_output();
	wp_send_json_error( $data );
}
/**
 * Send the success payload, close the response, then run deferred work.
 *
 * On flaky shared hosts wp_mail() can hang until the request timeout, so the
 * browser's fetch dies and the user sees the generic «ارسال انجام نشد» even
 * though the lead was already stored. Answering first (fastcgi/litespeed
 * finish-request when available) decouples the user-facing result from the
 * best-effort mail send.
 *
 * @param array    $data Payload shaped for wp_send_json_success().
 * @param callable $after Work to run after the client has the answer.
 * @return void
 */
function sanirma_send_json_success_after_response( $data, $after ) {
	sanirma_ajax_discard_output();
	header( 'Content-Type: application/json; charset=utf-8' );
	echo wp_json_encode(
		array(
			'success' => true,
			'data'    => $data,
		)
	);
	if ( function_exists( 'fastcgi_finish_request' ) ) {
		fastcgi_finish_request();
	} elseif ( function_exists( 'litespeed_finish_request' ) ) {
		litespeed_finish_request();
	} else {
		while ( ob_get_level() > 0 ) {
			ob_end_flush();
		}
		if ( function_exists( 'apache_setenv' ) ) {
			apache_setenv( 'no-gzip', '1' ); // phpcs:ignore
		}
		flush();
	}
	try {
		call_user_func( $after );
	} catch ( Throwable $e ) {
		error_log( 'sanirma deferred task failed: ' . $e->getMessage() ); // phpcs:ignore
	}
	die();
}
