<?php
/**
 * SEO engine: titles, meta, canonical, robots, Open Graph, Twitter cards,
 * JSON-LD structured data, sitemap tuning and robots.txt rules.
 *
 * Automatically stands down when a dedicated SEO plugin is active so nothing
 * is ever duplicated.
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

/**
 * Is a third-party SEO plugin handling meta output?
 *
 * @return bool
 */
function sanirma_seo_plugin_active() {
        $active = defined( 'WPSEO_VERSION' )            // Yoast.
                || defined( 'RANK_MATH_VERSION' )           // Rank Math.
                || defined( 'SEOPRESS_VERSION' )            // SEOPress.
                || defined( 'AIOSEO_VERSION' )              // All in One SEO.
                || class_exists( 'The_SEO_Framework\\Load' );

        /**
         * Allow forcing the theme SEO engine on or off.
         *
         * @param bool $active Whether a plugin is handling SEO.
         */
        return (bool) apply_filters( 'sanirma_seo_plugin_active', $active );
}

/**
 * Should the theme output SEO meta?
 *
 * @return bool
 */
function sanirma_seo_enabled() {
        return sanirma_is_on( 'seo_enable' ) && ! sanirma_seo_plugin_active();
}


/* -------------------------------------------------------------------------
 * Locale + language attributes
 * ---------------------------------------------------------------------- */

/**
 * Force the document language so Persian sites are announced correctly even
 * when the WordPress installation itself runs in English.
 *
 * @param string $output Language attributes.
 * @return string
 */
function sanirma_language_attributes( $output ) {
        $locale = sanirma_opt( 'seo_locale', 'fa-IR' );
        if ( ! $locale ) {
                return $output;
        }
        $output = preg_replace( '/lang="[^"]*"/', 'lang="' . esc_attr( str_replace( '_', '-', $locale ) ) . '"', $output );
        if ( false === strpos( $output, 'lang=' ) ) {
                $output .= ' lang="' . esc_attr( str_replace( '_', '-', $locale ) ) . '"';
        }
        return $output;
}
add_filter( 'language_attributes', 'sanirma_language_attributes' );

/**
 * Persian titles for the core search / 404 screens, independent of the
 * installed WordPress language pack.
 *
 * @param array $parts Title parts.
 * @return array
 */
function sanirma_core_titles( $parts ) {
        if ( ! sanirma_seo_enabled() ) {
                return $parts;
        }
        if ( is_search() ) {
                $parts['title'] = sanirma_opt( 'search_title', 'نتایج جستجو' ) . ': ' . get_search_query();
        } elseif ( is_404() ) {
                $parts['title'] = sanirma_opt( 'e404_title', 'صفحه پیدا نشد' );
        } elseif ( is_author() ) {
                $parts['title'] = 'نوشته‌های ' . get_the_author();
        }
        return $parts;
}
add_filter( 'document_title_parts', 'sanirma_core_titles', 20 );

/* -------------------------------------------------------------------------
 * Helpers
 * ---------------------------------------------------------------------- */

/**
 * Per-post SEO meta value.
 *
 * @param string $key     Key (title|desc|canonical|noindex|nofollow|og_image|keyword).
 * @param int    $post_id Post ID.
 * @return string
 */
function sanirma_seo_meta( $key, $post_id = 0 ) {
        $post_id = $post_id ? $post_id : get_the_ID();
        if ( ! $post_id ) {
                return '';
        }
        return (string) get_post_meta( $post_id, '_sanirma_seo_' . $key, true );
}

/**
 * Replace the supported title/description variables.
 *
 * @param string $template Template string.
 * @param array  $extra    Extra replacements.
 * @return string
 */
function sanirma_seo_tokens( $template, $extra = array() ) {
        $replacements = array(
                '%title%'     => '',
                '%sitename%'  => get_bloginfo( 'name' ),
                '%tagline%'   => get_bloginfo( 'description' ),
                '%sep%'       => sanirma_opt( 'seo_sep', '|' ),
                '%page%'      => '',
                '%category%'  => '',
                '%excerpt%'   => '',
                '%brand%'     => sanirma_opt( 'logo_text' ),
                '%year%'      => wp_date( 'Y' ),
        );
        $replacements = array_merge( $replacements, $extra );

        $out = strtr( (string) $template, $replacements );
        $out = preg_replace( '/\s+/', ' ', $out );
        $out = preg_replace( '/(\s*' . preg_quote( sanirma_opt( 'seo_sep', '|' ), '/' ) . '\s*)+$/u', '', trim( $out ) );

        return trim( $out );
}

/**
 * Build a clean description from any text.
 *
 * @param string $text  Source text.
 * @param int    $limit Character limit.
 * @return string
 */
function sanirma_seo_clean_desc( $text, $limit = 160 ) {
        $text = wp_strip_all_tags( strip_shortcodes( (string) $text ), true );
        $text = preg_replace( '/\s+/u', ' ', $text );
        $text = trim( $text );
        if ( '' === $text ) {
                return '';
        }
        if ( function_exists( 'mb_strlen' ) && mb_strlen( $text ) > $limit ) {
                $text = rtrim( mb_substr( $text, 0, $limit - 1 ) ) . '…';
        }
        return $text;
}

/**
 * The document title parts.
 *
 * @param array $parts Title parts.
 * @return array
 */
function sanirma_document_title_parts( $parts ) {
        if ( ! sanirma_seo_enabled() ) {
                return $parts;
        }

        if ( is_front_page() ) {
                $template = sanirma_opt( 'seo_title_home' );
                if ( $template ) {
                        return array( 'title' => sanirma_seo_tokens( $template ) );
                }
                return $parts;
        }

        if ( is_singular() ) {
                $custom = sanirma_seo_meta( 'title' );
                if ( $custom ) {
                        return array( 'title' => sanirma_seo_tokens( $custom, array( '%title%' => get_the_title() ) ) );
                }
                $type     = get_post_type();
                $template = sanirma_opt( 'seo_title_' . ( 'post' === $type ? 'post' : 'single' ) );
                if ( $template ) {
                        return array(
                                'title' => sanirma_seo_tokens(
                                        $template,
                                        array(
                                                '%title%'    => get_the_title(),
                                                '%category%' => sanirma_primary_term_name(),
                                        )
                                ),
                        );
                }
        }

        if ( is_post_type_archive() || is_category() || is_tax() || is_tag() ) {
                $template = sanirma_opt( 'seo_title_archive' );
                if ( $template ) {
                        return array(
                                'title' => sanirma_seo_tokens(
                                        $template,
                                        array( '%title%' => wp_strip_all_tags( get_the_archive_title() ) )
                                ),
                        );
                }
        }

        return $parts;
}
add_filter( 'document_title_parts', 'sanirma_document_title_parts' );

/**
 * Title separator.
 *
 * @return string
 */
function sanirma_document_title_separator() {
        return sanirma_opt( 'seo_sep', '|' );
}
add_filter( 'document_title_separator', 'sanirma_document_title_separator' );

/**
 * Primary term name of the current post.
 *
 * @return string
 */
function sanirma_primary_term_name() {
        $taxonomies = get_object_taxonomies( get_post_type(), 'names' );
        foreach ( $taxonomies as $taxonomy ) {
                if ( in_array( $taxonomy, array( 'post_tag', 'post_format' ), true ) ) {
                        continue;
                }
                $terms = get_the_terms( get_the_ID(), $taxonomy );
                if ( $terms && ! is_wp_error( $terms ) ) {
                        return $terms[0]->name;
                }
        }
        return '';
}

/**
 * Resolve the description for the current view.
 *
 * @return string
 */
function sanirma_seo_description() {
        if ( is_front_page() ) {
                return sanirma_seo_clean_desc( sanirma_opt( 'seo_desc' ) );
        }

        if ( is_singular() ) {
                $custom = sanirma_seo_meta( 'desc' );
                if ( $custom ) {
                        return sanirma_seo_clean_desc( $custom );
                }

                /* Page templates carry their own intro copy in the theme options. */
                if ( is_page() ) {
                        $template_desc = array(
                                'templates/template-contact.php' => 'contact_desc',
                                'templates/template-about.php'   => 'ab_hero_desc',
                                'templates/template-cart.php'    => 'cart_desc',
                                'templates/template-home.php'    => 'seo_desc',
                        );
                        foreach ( $template_desc as $template => $option ) {
                                if ( is_page_template( $template ) && sanirma_opt( $option ) ) {
                                        return sanirma_seo_clean_desc( sanirma_opt( $option ) );
                                }
                        }
                        if ( is_page_template( 'templates/template-faq.php' ) ) {
                                return sanirma_seo_clean_desc( 'پاسخ کارشناسان ' . sanirma_opt( 'logo_text' ) . ' به پرتکرارترین پرسش‌ها درباره طراحی، هزینه، مجوز و بهره‌برداری نیروگاه خورشیدی.' );
                        }
                }

                /* Build an informative description from the structured fields. */
                $auto = sanirma_seo_auto_description();
                if ( function_exists( 'mb_strlen' ) && mb_strlen( $auto ) >= 70 ) {
                        return sanirma_seo_clean_desc( $auto );
                }

                $excerpt = get_the_excerpt();
                $content = wp_strip_all_tags( strip_shortcodes( get_the_content() ) );
                $combined = trim( $auto . ' ' . ( $excerpt ? $excerpt : '' ) . ' ' . $content );

                return sanirma_seo_clean_desc( $combined ? $combined : $excerpt );
        }

        if ( is_post_type_archive() ) {
                $object = get_queried_object();
                if ( $object instanceof WP_Post_Type ) {
                        $map = array(
                                'sanirma_package' => 'arc_pkg_desc',
                                'sanirma_project' => 'arc_prj_desc',
                                'sanirma_product' => 'arc_prd_desc',
                                'product'         => 'arc_prd_desc',
                                'sanirma_service' => 'arc_srv_desc',
                        );
                        if ( isset( $map[ $object->name ] ) ) {
                                return sanirma_seo_clean_desc( sanirma_opt( $map[ $object->name ] ) );
                        }
                }
        }

        if ( is_category() || is_tag() || is_tax() ) {
                $description = term_description();
                if ( $description ) {
                        return sanirma_seo_clean_desc( $description );
                }
                return sanirma_seo_clean_desc( single_term_title( '', false ) . ' — ' . get_bloginfo( 'name' ) );
        }

        if ( is_home() ) {
                return sanirma_seo_clean_desc( sanirma_opt( 'arc_blog_desc' ) );
        }

        if ( is_search() ) {
                return sanirma_seo_clean_desc( 'نتایج جستجو برای «' . get_search_query() . '»' );
        }

        return sanirma_seo_clean_desc( get_bloginfo( 'description' ) );
}

/**
 * Compose a description from the structured fields of the custom types.
 *
 * @return string
 */
function sanirma_seo_auto_description() {
        $type  = get_post_type();
        $title = wp_strip_all_tags( get_the_title() );
        $parts = array();

        switch ( $type ) {
                case 'sanirma_package':
                        $parts[] = $title;
                        if ( sanirma_meta( 'tagline' ) ) {
                                $parts[] = sanirma_meta( 'tagline' ) . '.';
                        }
                        if ( sanirma_meta( 'fits' ) ) {
                                $parts[] = 'مناسب ' . sanirma_meta( 'fits' ) . '.';
                        }
                        $uses = sanirma_meta_lines( 'uses' );
                        if ( $uses ) {
                                $parts[] = 'پاسخگوی ' . implode( '، ', array_slice( $uses, 0, 4 ) ) . '.';
                        }
                        $parts[] = 'استعلام قیمت و مشاوره رایگان از ' . sanirma_opt( 'logo_text' ) . '.';
                        break;

                case 'product':
                case 'sanirma_product':
                        $parts[] = $title . '.';
                        if ( sanirma_meta( 'brand' ) ) {
                                $parts[] = sanirma_meta( 'brand' ) . '.';
                        }
                        $parts[] = wp_strip_all_tags( get_the_excerpt() );
                        if ( sanirma_meta( 'warranty' ) ) {
                                $parts[] = 'گارانتی: ' . sanirma_meta( 'warranty' ) . '.';
                        }
                        break;

                case 'sanirma_project':
                        $parts[] = $title . '.';
                        $bits = array_filter(
                                array(
                                        sanirma_meta( 'capacity' ) ? 'ظرفیت ' . sanirma_meta( 'capacity' ) : '',
                                        sanirma_meta( 'type' ),
                                        sanirma_meta( 'location' ),
                                )
                        );
                        if ( $bits ) {
                                $parts[] = implode( ' — ', $bits ) . '.';
                        }
                        if ( sanirma_meta( 'result' ) ) {
                                $parts[] = sanirma_meta( 'result' ) . '.';
                        }
                        break;

                case 'sanirma_service':
                        $parts[] = $title . ' — ' . wp_strip_all_tags( get_the_excerpt() );
                        $points  = sanirma_meta_lines( 'points' );
                        if ( $points ) {
                                $parts[] = implode( '، ', array_slice( $points, 0, 3 ) ) . '.';
                        }
                        break;
        }

        return trim( implode( ' ', array_filter( $parts ) ) );
}

/**
 * Robots directives for the current view.
 *
 * @param array $robots Robots array.
 * @return array
 */
function sanirma_seo_robots( $robots ) {
        if ( ! sanirma_seo_enabled() ) {
                return $robots;
        }

        $noindex = false;

        if ( is_search() || is_404() ) {
                $noindex = true;
        }
        if ( is_author() && sanirma_is_on( 'seo_noindex_author' ) ) {
                $noindex = true;
        }
        if ( ( is_date() ) && sanirma_is_on( 'seo_noindex_date' ) ) {
                $noindex = true;
        }
        if ( is_paged() && sanirma_is_on( 'seo_noindex_paged' ) ) {
                $noindex = true;
        }
        if ( is_singular() && sanirma_seo_meta( 'noindex' ) ) {
                $noindex = true;
        }
        if ( is_singular( 'sanirma_faq' ) || is_singular( 'sanirma_lead' ) ) {
                $noindex = true;
        }

        if ( $noindex ) {
                $robots['noindex']  = true;
                $robots['nofollow'] = is_singular() && sanirma_seo_meta( 'nofollow' ) ? true : false;
                unset( $robots['index'] );
        } else {
                $robots['index']             = true;
                $robots['follow']            = true;
                $robots['max-image-preview'] = 'large';
                $robots['max-snippet']       = '-1';
                $robots['max-video-preview'] = '-1';
        }

        return $robots;
}
add_filter( 'wp_robots', 'sanirma_seo_robots' );

/**
 * Canonical override from the post meta.
 *
 * @param string $canonical Canonical URL.
 * @return string
 */
function sanirma_seo_canonical( $canonical ) {
        if ( ! sanirma_seo_enabled() || ! is_singular() ) {
                return $canonical;
        }
        $custom = sanirma_seo_meta( 'canonical' );
        return $custom ? esc_url( $custom ) : $canonical;
}
add_filter( 'get_canonical_url', 'sanirma_seo_canonical' );

/**
 * Output meta description, Open Graph, Twitter cards and verification tags.
 *
 * @return void
 */
function sanirma_seo_head() {
        if ( ! sanirma_seo_enabled() ) {
                return;
        }

        $description = sanirma_seo_description();
        $title       = wp_get_document_title();
        $url         = is_singular() ? get_permalink() : home_url( add_query_arg( array() ) );

        echo "\n<!-- Sanirma SEO -->\n";

        if ( $description ) {
                echo '<meta name="description" content="' . esc_attr( $description ) . '" />' . "\n";
        }

        /* Canonical for archives (core only handles singular). */
        if ( ! is_singular() && ! is_404() ) {
                echo '<link rel="canonical" href="' . esc_url( $url ) . '" />' . "\n";
        }

        /* Open Graph. */
        if ( sanirma_is_on( 'seo_og' ) ) {
                $og_image = sanirma_seo_share_image();

                echo '<meta property="og:locale" content="' . esc_attr( str_replace( '-', '_', sanirma_opt( 'seo_locale', 'fa-IR' ) ) ) . '" />' . "\n";
                echo '<meta property="og:site_name" content="' . esc_attr( get_bloginfo( 'name' ) ) . '" />' . "\n";
                echo '<meta property="og:type" content="' . esc_attr( is_singular( 'post' ) ? 'article' : ( ( is_singular( 'product' ) || is_singular( 'sanirma_product' ) ) ? 'product' : 'website' ) ) . '" />' . "\n";
                echo '<meta property="og:title" content="' . esc_attr( $title ) . '" />' . "\n";
                if ( $description ) {
                        echo '<meta property="og:description" content="' . esc_attr( $description ) . '" />' . "\n";
                }
                echo '<meta property="og:url" content="' . esc_url( $url ) . '" />' . "\n";

                if ( $og_image ) {
                        echo '<meta property="og:image" content="' . esc_url( $og_image['url'] ) . '" />' . "\n";
                        if ( ! empty( $og_image['width'] ) ) {
                                echo '<meta property="og:image:width" content="' . (int) $og_image['width'] . '" />' . "\n";
                                echo '<meta property="og:image:height" content="' . (int) $og_image['height'] . '" />' . "\n";
                        }
                        echo '<meta property="og:image:alt" content="' . esc_attr( $title ) . '" />' . "\n";
                }

                if ( is_singular( 'post' ) ) {
                        echo '<meta property="article:published_time" content="' . esc_attr( get_the_date( DATE_W3C ) ) . '" />' . "\n";
                        echo '<meta property="article:modified_time" content="' . esc_attr( get_the_modified_date( DATE_W3C ) ) . '" />' . "\n";
                        $primary = sanirma_primary_term_name();
                        if ( $primary ) {
                                echo '<meta property="article:section" content="' . esc_attr( $primary ) . '" />' . "\n";
                        }
                }

                /* Twitter. */
                echo '<meta name="twitter:card" content="' . esc_attr( $og_image ? 'summary_large_image' : 'summary' ) . '" />' . "\n";
                echo '<meta name="twitter:title" content="' . esc_attr( $title ) . '" />' . "\n";
                if ( $description ) {
                        echo '<meta name="twitter:description" content="' . esc_attr( $description ) . '" />' . "\n";
                }
                if ( $og_image ) {
                        echo '<meta name="twitter:image" content="' . esc_url( $og_image['url'] ) . '" />' . "\n";
                }
        }

        /* Site verification codes. */
        $verifications = array(
                'seo_verify_google' => 'google-site-verification',
                'seo_verify_bing'   => 'msvalidate.01',
                'seo_verify_yandex' => 'yandex-verification',
        );
        foreach ( $verifications as $option => $name ) {
                $value = sanirma_opt( $option );
                if ( $value ) {
                        echo '<meta name="' . esc_attr( $name ) . '" content="' . esc_attr( $value ) . '" />' . "\n";
                }
        }

        echo "<!-- /Sanirma SEO -->\n\n";
}
add_action( 'wp_head', 'sanirma_seo_head', 2 );

/**
 * Best share image for the current view.
 *
 * @return array|null
 */
function sanirma_seo_share_image() {
        $id = 0;

        if ( is_singular() ) {
                $custom = sanirma_seo_meta( 'og_image' );
                if ( $custom ) {
                        return array( 'url' => $custom, 'width' => 0, 'height' => 0 );
                }
                $id = get_post_thumbnail_id();
        }

        if ( ! $id ) {
                $fallback = sanirma_opt( 'seo_og_image' );
                if ( $fallback ) {
                        if ( is_numeric( $fallback ) ) {
                                $id = (int) $fallback;
                        } else {
                                return array( 'url' => $fallback, 'width' => 0, 'height' => 0 );
                        }
                }
        }

        if ( ! $id ) {
                return null;
        }

        $src = wp_get_attachment_image_src( $id, 'full' );
        if ( ! $src ) {
                return null;
        }
        return array( 'url' => $src[0], 'width' => $src[1], 'height' => $src[2] );
}

/* -------------------------------------------------------------------------
 * Structured data (JSON-LD)
 * ---------------------------------------------------------------------- */

/**
 * Print a JSON-LD graph for the current view.
 *
 * @return void
 */
function sanirma_seo_schema() {
        if ( ! sanirma_seo_enabled() || ! sanirma_is_on( 'seo_schema' ) ) {
                return;
        }

        $graph   = array();
        $home    = trailingslashit( home_url() );
        $org_id  = $home . '#organization';
        $site_id = $home . '#website';

        /* Organization / LocalBusiness. */
        $org = array(
                '@type'       => sanirma_is_on( 'seo_local' ) ? 'LocalBusiness' : 'Organization',
                '@id'         => $org_id,
                'name'        => sanirma_opt( 'logo_text', get_bloginfo( 'name' ) ),
                'url'         => $home,
                'description' => sanirma_seo_clean_desc( sanirma_opt( 'seo_desc' ), 300 ),
        );

        $logo = sanirma_image_url( sanirma_opt( 'logo_image' ) );
        if ( ! $logo ) {
                $logo = sanirma_image_url( sanirma_opt( 'seo_og_image' ) );
        }
        if ( $logo ) {
                $org['logo']  = array( '@type' => 'ImageObject', 'url' => $logo );
                $org['image'] = $logo;
        }

        $phone = str_replace( 'tel:', '', (string) sanirma_opt( 'contact_phone_l' ) );
        if ( $phone ) {
                $org['telephone'] = $phone;
                $org['contactPoint'] = array(
                        array(
                                '@type'             => 'ContactPoint',
                                'telephone'         => $phone,
                                'contactType'       => 'sales',
                                'areaServed'        => sanirma_opt( 'seo_area', 'IR' ),
                                'availableLanguage' => array( 'Persian', 'fa' ),
                        ),
                );
        }
        if ( sanirma_opt( 'contact_email' ) ) {
                $org['email'] = sanirma_opt( 'contact_email' );
        }
        if ( sanirma_opt( 'contact_address' ) ) {
                $org['address'] = array(
                        '@type'           => 'PostalAddress',
                        'streetAddress'   => sanirma_opt( 'contact_address' ),
                        'addressLocality' => sanirma_opt( 'seo_city' ),
                        'addressRegion'   => sanirma_opt( 'seo_region' ),
                        'postalCode'      => sanirma_opt( 'seo_postal' ),
                        'addressCountry'  => sanirma_opt( 'seo_country', 'IR' ),
                );
        }
        if ( sanirma_is_on( 'seo_local' ) ) {
                if ( sanirma_opt( 'seo_lat' ) && sanirma_opt( 'seo_lng' ) ) {
                        $org['geo'] = array(
                                '@type'     => 'GeoCoordinates',
                                'latitude'  => sanirma_opt( 'seo_lat' ),
                                'longitude' => sanirma_opt( 'seo_lng' ),
                        );
                }
                if ( sanirma_opt( 'seo_hours' ) ) {
                        $org['openingHours'] = sanirma_split( sanirma_opt( 'seo_hours' ) );
                }
                if ( sanirma_opt( 'seo_price_range' ) ) {
                        $org['priceRange'] = sanirma_opt( 'seo_price_range' );
                }
        }

        $socials = array();
        foreach ( array( 'social_instagram', 'social_linkedin', 'social_telegram', 'social_aparat', 'social_eitaa' ) as $key ) {
                $value = sanirma_opt( $key );
                if ( $value ) {
                        $socials[] = $value;
                }
        }
        if ( $socials ) {
                $org['sameAs'] = $socials;
        }
        $graph[] = $org;

        /* WebSite + search action. */
        $website = array(
                '@type'      => 'WebSite',
                '@id'        => $site_id,
                'url'        => $home,
                'name'       => get_bloginfo( 'name' ),
                'inLanguage' => get_bloginfo( 'language' ),
                'publisher'  => array( '@id' => $org_id ),
        );
        if ( sanirma_is_on( 'seo_searchbox' ) ) {
                $website['potentialAction'] = array(
                        '@type'       => 'SearchAction',
                        'target'      => array(
                                '@type'       => 'EntryPoint',
                                'urlTemplate' => $home . '?s={search_term_string}',
                        ),
                        'query-input' => 'required name=search_term_string',
                );
        }
        $graph[] = $website;

        /* Breadcrumbs. */
        if ( sanirma_is_on( 'seo_breadcrumb_schema' ) ) {
                $crumbs = sanirma_breadcrumb_items();
                if ( count( $crumbs ) > 1 ) {
                        $items = array();
                        foreach ( $crumbs as $i => $crumb ) {
                                $item = array(
                                        '@type'    => 'ListItem',
                                        'position' => $i + 1,
                                        'name'     => $crumb['name'],
                                );
                                if ( ! empty( $crumb['url'] ) ) {
                                        $item['item'] = $crumb['url'];
                                }
                                $items[] = $item;
                        }
                        $graph[] = array(
                                '@type'           => 'BreadcrumbList',
                                '@id'             => $home . '#breadcrumb',
                                'itemListElement' => $items,
                        );
                }
        }

        /* Per-view entities — every public post type gets its own schema node,
         * each gated by a dedicated controller under تنظیمات قالب → سئو. */
        if ( is_singular() ) {
                $entity = sanirma_schema_entity_for( get_post_type(), $org_id );
                if ( $entity ) {
                        $graph[] = $entity;
                }
        } elseif ( ( is_post_type_archive() || is_home() || is_category() || is_tax() ) && sanirma_is_on( 'seo_schema_list' ) ) {
                $list = sanirma_schema_item_list();
                if ( $list ) {
                        $graph[] = $list;
                }
        }

        /* FAQ. */
        if ( sanirma_is_on( 'seo_faq_schema' ) ) {
                $faq = sanirma_schema_faq();
                if ( $faq ) {
                        $graph[] = $faq;
                }
        }

        if ( ! $graph ) {
                return;
        }

        echo '<script type="application/ld+json">' .
                wp_json_encode(
                        array( '@context' => 'https://schema.org', '@graph' => $graph ),
                        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                ) .
                '</script>' . "\n";
}
add_action( 'wp_head', 'sanirma_seo_schema', 3 );

/**
 * Should structured data be emitted for one post type?
 *
 * Every public post type has its own controller under
 * تنظیمات قالب → سئو → داده ساختاریافته (seo_schema_article,
 * seo_schema_page, seo_schema_product, seo_schema_package,
 * seo_schema_service, seo_schema_project, seo_schema_list).
 *
 * @param string $post_type Post type slug.
 * @return bool
 */
function sanirma_schema_type_enabled( $post_type ) {
        $map = array(
                'post'            => 'seo_schema_article',
                'page'            => 'seo_schema_page',
                'product'         => 'seo_schema_product',
                'sanirma_product' => 'seo_schema_product',
                'sanirma_package' => 'seo_schema_package',
                'sanirma_service' => 'seo_schema_service',
                'sanirma_project' => 'seo_schema_project',
        );
        $key = isset( $map[ $post_type ] ) ? $map[ $post_type ] : '';
        if ( ! $key ) {
                return false;
        }
        /**
         * Filter the per-post-type schema controller result.
         *
         * @param bool   $enabled   Whether schema output is on for this type.
         * @param string $post_type Post type slug.
         */
        return (bool) apply_filters( 'sanirma_schema_type_enabled', sanirma_is_on( $key ), $post_type );
}

/**
 * Build the schema entity for a singular view of any supported post type.
 *
 * @param string $post_type Post type slug.
 * @param string $org_id    Organization @id.
 * @return array|null
 */
function sanirma_schema_entity_for( $post_type, $org_id ) {
        if ( ! sanirma_schema_type_enabled( $post_type ) ) {
                return null;
        }
        switch ( $post_type ) {
                case 'post':
                        return sanirma_schema_article( $org_id );
                case 'page':
                        return sanirma_schema_page( $org_id );
                case 'product':          // WooCommerce product (canonical since v6.0.0).
                case 'sanirma_product':  // Legacy CPT fallback (pre-6.0.0 posts).
                        return sanirma_schema_product( $org_id );
                case 'sanirma_package':
                        return sanirma_schema_package( $org_id );
                case 'sanirma_service':
                        return sanirma_schema_service( $org_id );
                case 'sanirma_project':
                        return sanirma_schema_project( $org_id );
        }
        /**
         * Custom entity for any other singular view.
         *
         * @param array|null $entity   Schema node.
         * @param string     $post_type Post type slug.
         * @param string     $org_id    Organization @id.
         */
        return apply_filters( 'sanirma_schema_entity', null, $post_type, $org_id );
}

/**
 * Article schema.
 *
 * @param string $org_id Organization id.
 * @return array
 */
function sanirma_schema_article( $org_id ) {
        $image  = get_the_post_thumbnail_url( null, 'full' );
        $schema = array(
                '@type'            => 'BlogPosting',
                '@id'              => get_permalink() . '#article',
                'headline'         => wp_strip_all_tags( get_the_title() ),
                'description'      => sanirma_seo_description(),
                'datePublished'    => get_the_date( DATE_W3C ),
                'dateModified'     => get_the_modified_date( DATE_W3C ),
                'inLanguage'       => get_bloginfo( 'language' ),
                'mainEntityOfPage' => array( '@type' => 'WebPage', '@id' => get_permalink() ),
                'author'           => array(
                        '@type' => 'Person',
                        'name'  => get_the_author_meta( 'display_name', (int) get_post_field( 'post_author' ) ),
                ),
                'publisher'        => array( '@id' => $org_id ),
        );
        if ( $image ) {
                $schema['image'] = $image;
        }
        $words = str_word_count( wp_strip_all_tags( get_the_content() ) );
        if ( $words ) {
                $schema['wordCount'] = $words;
        }
        $primary = sanirma_primary_term_name();
        if ( $primary ) {
                $schema['articleSection'] = $primary;
        }
        return $schema;
}

/**
 * Product schema — WooCommerce-aware (Phase E, v6.0.0).
 *
 * Live WC products emit price, sale price, stock status, SKU, gallery and
 * rating straight from wc_get_product(). The legacy CPT meta path is kept
 * as a fallback so nothing breaks when WooCommerce is inactive.
 *
 * @param string $org_id Organization id.
 * @return array
 */
function sanirma_schema_product( $org_id ) {
        $schema = array(
                '@type'       => 'Product',
                '@id'         => get_permalink() . '#product',
                'name'        => wp_strip_all_tags( get_the_title() ),
                'description' => sanirma_seo_description(),
                'url'         => get_permalink(),
                'brand'       => array(
                        '@type' => 'Brand',
                        'name'  => sanirma_meta( 'brand' ) ? sanirma_meta( 'brand' ) : sanirma_opt( 'logo_text' ),
                ),
                'seller'      => array( '@id' => $org_id ),
        );

        $image = get_the_post_thumbnail_url( null, 'full' );
        if ( $image ) {
                $schema['image'] = array( $image );
        }

        $specs = sanirma_meta_pairs( 'specs' );
        if ( $specs ) {
                $properties = array();
                foreach ( $specs as $spec ) {
                        $properties[] = array(
                                '@type' => 'PropertyValue',
                                'name'  => $spec['label'],
                                'value' => $spec['value'],
                        );
                }
                $schema['additionalProperty'] = $properties;
        }

        if ( sanirma_meta( 'warranty' ) ) {
                $schema['warranty'] = sanirma_meta( 'warranty' );
        }

        /* WooCommerce path — the canonical product store since v6.0.0. */
        if ( function_exists( 'wc_get_product' ) ) {
                $product = wc_get_product();
                if ( $product && in_array( $product->get_type(), array( 'simple', 'variable', 'external' ), true ) ) {
                        $sku = $product->get_sku();
                        if ( $sku ) {
                                $schema['sku'] = $sku;
                        }

                        $gallery = array();
                        foreach ( (array) $product->get_gallery_image_ids() as $gid ) {
                                $url = wp_get_attachment_image_url( $gid, 'full' );
                                if ( $url ) {
                                        $gallery[] = $url;
                                }
                        }
                        if ( $gallery ) {
                                $schema['image'] = array_values( array_unique( array_merge( (array) $schema['image'], $gallery ) ) );
                        }

                        if ( $product->get_review_count() && $product->get_average_rating() ) {
                                $schema['aggregateRating'] = array(
                                        '@type'       => 'AggregateRating',
                                        'ratingValue' => (float) $product->get_average_rating(),
                                        'reviewCount' => (int) $product->get_review_count(),
                                );
                        }

                        $schema['offers'] = sanirma_schema_offer_from_product( $product, $org_id );
                        return $schema;
                }
        }

        /* Legacy CPT fallback (WooCommerce inactive or pre-6.0.0 posts). */
        $price    = sanirma_meta( 'price' );
        $currency = sanirma_opt( 'seo_currency', 'IRR' );
        $stock    = sanirma_meta( 'stock' );

        $numeric_price = preg_replace( '/[^\d]/', '', sanirma_to_latin_digits( $price ) );
        $offer         = array(
                '@type'         => 'Offer',
                'url'           => get_permalink(),
                'priceCurrency' => $currency,
                'availability'  => ( $stock && false === mb_strpos( $stock, 'ناموجود' ) ) ? 'https://schema.org/InStock' : 'https://schema.org/PreOrder',
                'seller'        => array( '@id' => $org_id ),
        );
        if ( $numeric_price ) {
                $offer['price'] = $numeric_price;
        } else {
                $offer['@type']              = 'Offer';
                $offer['priceSpecification'] = array(
                        '@type'         => 'PriceSpecification',
                        'priceCurrency' => $currency,
                        'description'   => sanirma_opt( 'lbl_quote', 'استعلام قیمت' ),
                );
        }
        $schema['offers'] = $offer;

        return $schema;
}

/**
 * Offer node from a live WooCommerce product.
 *
 * @param WC_Product $product Product.
 * @param string     $org_id  Organization @id.
 * @return array
 */
function sanirma_schema_offer_from_product( $product, $org_id ) {
        $currency = sanirma_opt( 'seo_currency', 'IRR' );
        $offer    = array(
                '@type'         => 'Offer',
                'url'           => get_permalink(),
                'priceCurrency' => $currency,
                'seller'        => array( '@id' => $org_id ),
                'itemCondition' => 'https://schema.org/NewCondition',
        );

        $stock_status = $product->get_stock_status();
        if ( 'onbackorder' === $stock_status ) {
                $offer['availability'] = 'https://schema.org/PreOrder';
        } elseif ( $product->is_in_stock() ) {
                $offer['availability'] = 'https://schema.org/InStock';
        } else {
                $offer['availability'] = 'https://schema.org/OutOfStock';
        }

        $price = $product->get_price();
        if ( '' !== $price && null !== $price ) {
                $offer['price'] = wc_format_decimal( $price, wc_get_price_decimals(), true );
                if ( $product->is_on_sale() && $product->get_regular_price() ) {
                        $offer['priceSpecification'] = array(
                                '@type'         => 'PriceSpecification',
                                'price'         => wc_format_decimal( $product->get_regular_price(), wc_get_price_decimals(), true ),
                                'priceCurrency' => $currency,
                        );
                }
        } else {
                $offer['priceSpecification'] = array(
                        '@type'         => 'PriceSpecification',
                        'priceCurrency' => $currency,
                        'description'   => sanirma_opt( 'lbl_quote', 'استعلام قیمت' ),
                );
        }

        return $offer;
}

/**
 * WebPage schema for static pages (Phase E, v6.0.0).
 *
 * @param string $org_id Organization id.
 * @return array
 */
function sanirma_schema_page( $org_id ) {
        $schema = array(
                '@type'        => 'WebPage',
                '@id'          => get_permalink() . '#webpage',
                'url'          => get_permalink(),
                'name'         => wp_strip_all_tags( get_the_title() ),
                'description'  => sanirma_seo_description(),
                'inLanguage'   => get_bloginfo( 'language' ),
                'isPartOf'     => array( '@id' => trailingslashit( home_url() ) . '#website' ),
                'about'        => array( '@id' => $org_id ),
                'dateModified' => get_the_modified_date( DATE_W3C ),
        );

        $image = get_the_post_thumbnail_url( null, 'full' );
        if ( $image ) {
                $schema['primaryImageOfPage'] = array( '@type' => 'ImageObject', 'url' => $image );
        }

        return $schema;
}

/**
 * Package schema (offered service/product bundle).
 *
 * @param string $org_id Organization id.
 * @return array
 */
function sanirma_schema_package( $org_id ) {
        $schema = array(
                '@type'       => 'Service',
                '@id'         => get_permalink() . '#package',
                'name'        => wp_strip_all_tags( get_the_title() ),
                'description' => sanirma_seo_description(),
                'url'         => get_permalink(),
                'serviceType' => 'نصب و راه‌اندازی نیروگاه خورشیدی',
                'provider'    => array( '@id' => $org_id ),
                'areaServed'  => sanirma_opt( 'seo_area', 'IR' ),
        );
        $image = get_the_post_thumbnail_url( null, 'full' );
        if ( $image ) {
                $schema['image'] = $image;
        }
        $uses = sanirma_meta_lines( 'uses' );
        if ( $uses ) {
                $schema['serviceOutput'] = implode( '، ', $uses );
        }
        return $schema;
}

/**
 * Service schema.
 *
 * @param string $org_id Organization id.
 * @return array
 */
function sanirma_schema_service( $org_id ) {
        return array(
                '@type'       => 'Service',
                '@id'         => get_permalink() . '#service',
                'name'        => wp_strip_all_tags( get_the_title() ),
                'description' => sanirma_seo_description(),
                'url'         => get_permalink(),
                'provider'    => array( '@id' => $org_id ),
                'areaServed'  => sanirma_opt( 'seo_area', 'IR' ),
        );
}

/**
 * Project schema (case study).
 *
 * @param string $org_id Organization id.
 * @return array
 */
function sanirma_schema_project( $org_id ) {
        $schema = array(
                '@type'       => 'CreativeWork',
                '@id'         => get_permalink() . '#project',
                'name'        => wp_strip_all_tags( get_the_title() ),
                'description' => sanirma_seo_description(),
                'url'         => get_permalink(),
                'creator'     => array( '@id' => $org_id ),
        );
        $image = get_the_post_thumbnail_url( null, 'full' );
        if ( $image ) {
                $schema['image'] = $image;
        }
        if ( sanirma_meta( 'location' ) ) {
                $schema['locationCreated'] = array( '@type' => 'Place', 'name' => sanirma_meta( 'location' ) );
        }
        return $schema;
}

/**
 * ItemList schema for archives.
 *
 * @return array|null
 */
function sanirma_schema_item_list() {
        global $wp_query;
        if ( empty( $wp_query->posts ) ) {
                return null;
        }
        $items = array();
        foreach ( array_slice( $wp_query->posts, 0, 20 ) as $i => $post ) {
                $items[] = array(
                        '@type'    => 'ListItem',
                        'position' => $i + 1,
                        'url'      => get_permalink( $post ),
                        'name'     => wp_strip_all_tags( get_the_title( $post ) ),
                );
        }
        return array(
                '@type'           => 'ItemList',
                'itemListElement' => $items,
                'numberOfItems'   => count( $items ),
        );
}

/**
 * FAQ schema for pages that display the accordion.
 *
 * @return array|null
 */
function sanirma_schema_faq() {
        /* Service pages expose their own FAQ list. */
        if ( is_singular( 'sanirma_service' ) && sanirma_is_on( 'svc_faq_on' ) ) {
                $pairs = sanirma_meta_pairs( 'faqs', get_the_ID() );
                $items = array();
                foreach ( $pairs as $pair ) {
                        if ( '' === trim( (string) $pair['label'] ) || '' === trim( (string) $pair['value'] ) ) {
                                continue;
                        }
                        $items[] = array(
                                '@type'          => 'Question',
                                'name'           => wp_strip_all_tags( $pair['label'] ),
                                'acceptedAnswer' => array( '@type' => 'Answer', 'text' => wp_strip_all_tags( $pair['value'] ) ),
                        );
                }
                return $items ? array( '@type' => 'FAQPage', 'mainEntity' => $items ) : null;
        }

        $show = is_front_page() && sanirma_is_on( 'sec_faq' );
        $show = $show || is_page_template( 'templates/template-contact.php' ) && sanirma_is_on( 'contact_faq' );
        $show = $show || is_page_template( 'templates/template-faq.php' );
        if ( ! $show ) {
                return null;
        }

        $faqs = get_posts(
                array(
                        'post_type'      => 'sanirma_faq',
                        'posts_per_page' => 20,
                        'orderby'        => 'menu_order',
                        'order'          => 'ASC',
                )
        );
        if ( ! $faqs ) {
                return null;
        }

        $items = array();
        foreach ( $faqs as $faq ) {
                $answer = trim( wp_strip_all_tags( $faq->post_content ) );
                if ( ! $answer ) {
                        continue;
                }
                $items[] = array(
                        '@type'          => 'Question',
                        'name'           => wp_strip_all_tags( $faq->post_title ),
                        'acceptedAnswer' => array( '@type' => 'Answer', 'text' => $answer ),
                );
        }
        if ( ! $items ) {
                return null;
        }
        return array( '@type' => 'FAQPage', 'mainEntity' => $items );
}

/* -------------------------------------------------------------------------
 * Sitemap + robots.txt
 * ---------------------------------------------------------------------- */

/**
 * Remove helper post types from the core sitemap.
 *
 * @param array $post_types Post types.
 * @return array
 */
function sanirma_sitemap_post_types( $post_types ) {
        unset( $post_types['sanirma_lead'], $post_types['sanirma_faq'] );
        foreach ( sanirma_split( sanirma_opt( 'seo_sitemap_exclude' ) ) as $excluded ) {
                unset( $post_types[ $excluded ] );
        }
        return $post_types;
}
add_filter( 'wp_sitemaps_post_types', 'sanirma_sitemap_post_types' );

/**
 * Disable the core sitemap when asked (e.g. an SEO plugin provides one).
 *
 * @param bool $enabled Enabled.
 * @return bool
 */
function sanirma_sitemap_enabled( $enabled ) {
        if ( sanirma_seo_plugin_active() ) {
                return $enabled;
        }
        return sanirma_is_on( 'seo_sitemap' );
}
add_filter( 'wp_sitemaps_enabled', 'sanirma_sitemap_enabled' );

/**
 * Extra robots.txt rules.
 *
 * @param string $output Robots.txt content.
 * @param bool   $public Site visibility.
 * @return string
 */
function sanirma_robots_txt( $output, $public ) {
        if ( ! $public || ! sanirma_seo_enabled() ) {
                return $output;
        }

        $lines = array(
                'Disallow: /wp-admin/',
                'Allow: /wp-admin/admin-ajax.php',
                'Disallow: /?s=',
                'Disallow: /search/',
                'Disallow: /*?add-to-cart=',
        );
        $extra = sanirma_opt( 'seo_robots_extra' );
        if ( $extra ) {
                $lines[] = trim( wp_strip_all_tags( $extra ) );
        }

        $output .= implode( "\n", $lines ) . "\n";

        if ( sanirma_is_on( 'seo_sitemap' ) ) {
                $output .= "\nSitemap: " . esc_url( home_url( '/wp-sitemap.xml' ) ) . "\n";
        }

        return $output;
}
add_filter( 'robots_txt', 'sanirma_robots_txt', 10, 2 );

/**
 * Breadcrumb items shared by the visual trail and the schema.
 *
 * @return array
 */
function sanirma_breadcrumb_items() {
        $items = array( array( 'name' => 'خانه', 'url' => home_url( '/' ) ) );

        if ( is_singular() ) {
                $type = get_post_type_object( get_post_type() );
                if ( $type && $type->has_archive ) {
                        $items[] = array( 'name' => $type->labels->name, 'url' => get_post_type_archive_link( get_post_type() ) );
                } elseif ( is_singular( 'post' ) ) {
                        $blog = (int) get_option( 'page_for_posts' );
                        if ( $blog ) {
                                $items[] = array( 'name' => get_the_title( $blog ), 'url' => get_permalink( $blog ) );
                        }
                } elseif ( is_page() ) {
                        foreach ( array_reverse( get_post_ancestors( get_the_ID() ) ) as $ancestor ) {
                                $items[] = array( 'name' => get_the_title( $ancestor ), 'url' => get_permalink( $ancestor ) );
                        }
                }
                $items[] = array( 'name' => wp_strip_all_tags( get_the_title() ), 'url' => '' );
        } elseif ( is_archive() ) {
                $items[] = array( 'name' => wp_strip_all_tags( get_the_archive_title() ), 'url' => '' );
        } elseif ( is_search() ) {
                $items[] = array( 'name' => 'نتایج جستجو', 'url' => '' );
        } elseif ( is_404() ) {
                $items[] = array( 'name' => 'صفحه پیدا نشد', 'url' => '' );
        }

        return $items;
}
