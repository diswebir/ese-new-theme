<?php
/**
 * Demo content importer.
 *
 * Downloads the demo imagery into the media library so the site never depends
 * on remote hotlinked files, then creates all posts, pages and menus.
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

/**
 * Load the packaged demo data.
 *
 * @return array
 */
function sanirma_demo_data() {
        $file = SANIRMA_DIR . '/assets/demo/demo-content.json';
        if ( ! file_exists( $file ) ) {
                return array();
        }
        $data = json_decode( file_get_contents( $file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions
        return is_array( $data ) ? $data : array();
}

/**
 * Download a remote image into the media library (cached by URL).
 *
 * @param string $url     Remote URL.
 * @param int    $post_id Post to attach to.
 * @param string $title   Attachment title.
 * @return int Attachment ID or 0.
 */
function sanirma_sideload_image( $url, $post_id = 0, $title = '' ) {
        if ( ! $url ) {
                return 0;
        }
        /* Theme-bundled files are copied straight from disk. */
        if ( false !== strpos( $url, 'assets/demo/images/' ) ) {
                $file_name = basename( wp_parse_url( $url, PHP_URL_PATH ) ? wp_parse_url( $url, PHP_URL_PATH ) : $url );
                $local     = SANIRMA_DIR . '/assets/demo/images/' . $file_name;
                if ( file_exists( $local ) ) {
                        $map = get_option( 'sanirma_media_map', array() );
                        $key = 'bundled-' . $file_name;
                        if ( isset( $map[ $key ] ) && sanirma_attachment_file_exists( (int) $map[ $key ] ) ) {
                                return (int) $map[ $key ];
                        }
                        require_once ABSPATH . 'wp-admin/includes/file.php';
                        require_once ABSPATH . 'wp-admin/includes/media.php';
                        require_once ABSPATH . 'wp-admin/includes/image.php';

                        $tmp = wp_tempnam( $file_name );
                        copy( $local, $tmp ); // phpcs:ignore WordPress.WP.AlternativeFunctions
                        $attachment_id = media_handle_sideload(
                                array( 'name' => $file_name, 'tmp_name' => $tmp ),
                                $post_id,
                                $title ? $title : null
                        );
                        if ( is_wp_error( $attachment_id ) ) {
                                if ( file_exists( $tmp ) ) {
                                        wp_delete_file( $tmp );
                                }
                                return 0;
                        }
                        $map[ $key ] = (int) $attachment_id;
                        update_option( 'sanirma_media_map', $map, false );
                        return (int) $attachment_id;
                }
        }
        if ( 0 !== strpos( $url, 'http' ) ) {
                return 0;
        }

        $map = get_option( 'sanirma_media_map', array() );
        if ( ! is_array( $map ) ) {
                $map = array();
        }
        $hash = md5( $url );

        if ( isset( $map[ $hash ] ) && sanirma_attachment_file_exists( (int) $map[ $hash ] ) ) {
                return (int) $map[ $hash ];
        }

        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';

        $tmp = download_url( $url, 30 );
        if ( is_wp_error( $tmp ) ) {
                return 0;
        }

        $name = sanitize_file_name( 'sanirma-' . substr( $hash, 0, 8 ) . '.jpg' );
        $file = array(
                'name'     => $name,
                'tmp_name' => $tmp,
        );

        $attachment_id = media_handle_sideload( $file, $post_id, $title ? $title : null );

        if ( is_wp_error( $attachment_id ) ) {
                if ( file_exists( $tmp ) ) {
                        wp_delete_file( $tmp );
                }
                return 0;
        }

        $map[ $hash ] = (int) $attachment_id;
        update_option( 'sanirma_media_map', $map, false );

        return (int) $attachment_id;
}

/**
 * Is the attachment still present on disk?
 *
 * Prevents "ghost" attachments (DB row without file) from breaking images.
 *
 * @param int $attachment_id Attachment ID.
 * @return bool
 */
function sanirma_attachment_file_exists( $attachment_id ) {
        if ( ! $attachment_id || ! get_post( $attachment_id ) ) {
                return false;
        }
        $file = get_attached_file( $attachment_id );
        return $file && file_exists( $file );
}

/**
 * Create a post if a post with the same slug does not exist yet.
 *
 * @param array  $args  Post args.
 * @param array  $meta  Meta values.
 * @param string $image Remote image URL to use as featured image.
 * @return int
 */
function sanirma_import_post( $args, $meta = array(), $image = '', $force_image = false ) {
        $existing = get_page_by_path( $args['post_name'], OBJECT, $args['post_type'] );
        if ( $existing ) {
                $post_id    = $existing->ID;
                $args['ID'] = $post_id;
                wp_update_post( $args );
        } else {
                $post_id = wp_insert_post( $args );
        }
        if ( is_wp_error( $post_id ) || ! $post_id ) {
                return 0;
        }

        foreach ( $meta as $key => $value ) {
                update_post_meta( $post_id, '_sanirma_' . $key, $value );
        }

        $thumb_missing = has_post_thumbnail( $post_id ) && ! sanirma_attachment_file_exists( (int) get_post_thumbnail_id( $post_id ) );
        if ( $image && ( $force_image || $thumb_missing || ! has_post_thumbnail( $post_id ) ) ) {
                $attachment_id = sanirma_sideload_image( $image, $post_id, $args['post_title'] );
                if ( $attachment_id ) {
                        set_post_thumbnail( $post_id, $attachment_id );
                }
        }

        return $post_id;
}

/**
 * Create or update a WooCommerce product from a demo entry.
 *
 * Phase G (v6.0.0): the catalog lives in WooCommerce. The post row and the
 * Sanirma custom fields (brand / warranty / stock text / specs / features)
 * go through sanirma_import_post() — the same idempotent slug lookup every
 * other section uses — and the commerce data (regular price, active sale
 * price, SKU, stock status, catalog visibility) is applied through the WC
 * CRUD API so lookup tables, caches and hooks stay consistent.
 *
 * @param array  $p     Demo product entry (id, name, price, salePrice, sku, …).
 * @param int    $i     Menu order.
 * @param string $image Resolved image URL ('' skips the thumbnail).
 * @return int Product ID or 0.
 */
function sanirma_import_wc_product( $p, $i, $image ) {
        $specs = array();
        foreach ( isset( $p['specs'] ) ? $p['specs'] : array() as $row ) {
                $specs[] = $row['k'] . ' | ' . $row['v'];
        }

        $post_id = sanirma_import_post(
                array(
                        'post_type'    => 'product',
                        'post_title'   => $p['name'],
                        'post_name'    => $p['id'],
                        'post_status'  => 'publish',
                        'menu_order'   => $i,
                        'post_excerpt' => $p['short'],
                        'post_content' => isset( $p['content'] ) && $p['content'] ? $p['content'] : $p['short'],
                ),
                array(
                        'brand'    => isset( $p['brand'] ) ? $p['brand'] : '',
                        'warranty' => isset( $p['warranty'] ) ? $p['warranty'] : '',
                        'stock'    => isset( $p['stock'] ) ? $p['stock'] : '',
                        'specs'    => implode( "\n", $specs ),
                        'features' => implode( "\n", isset( $p['features'] ) ? $p['features'] : array() ),
                ),
                $image
        );
        if ( ! $post_id ) {
                return 0;
        }

        /* Simple-product type term (wc_get_product() needs it on fresh rows). */
        wp_set_object_terms( $post_id, 'simple', 'product_type' );

        /* Shop category: the Persian label becomes a product_cat term. */
        if ( ! empty( $p['catLabel'] ) ) {
                wp_set_object_terms( $post_id, $p['catLabel'], 'product_cat' );
        }

        /* Commerce data — best-effort, never fatal to the whole import. */
        $product = function_exists( 'wc_get_product' ) ? wc_get_product( $post_id ) : false;
        if ( $product ) {
                $regular = isset( $p['price'] ) && '' !== $p['price'] ? (string) $p['price'] : '';
                $sale    = isset( $p['salePrice'] ) && '' !== $p['salePrice'] ? (string) $p['salePrice'] : '';
                try {
                        if ( $regular ) {
                                $product->set_regular_price( $regular );
                        }
                        if ( $sale && $regular && (float) $sale < (float) $regular ) {
                                $product->set_sale_price( $sale );
                                $product->set_price( $sale );
                        } elseif ( $regular ) {
                                $product->set_sale_price( '' );
                                $product->set_price( $regular );
                        }
                        if ( ! empty( $p['sku'] ) && ! $product->get_sku() ) {
                                $product->set_sku( sanitize_text_field( $p['sku'] ) );
                        }
                        $product->set_stock_status( 'instock' );
                        $product->set_manage_stock( false );
                        $product->set_virtual( false );
                        $product->set_catalog_visibility( 'visible' );
                        $product->save();
                } catch ( Exception $e ) {
                        /* A duplicate SKU or a locked data store must not abort the run —
                           the post + meta are already in place at this point. */
                }
        }

        return $post_id;
}

/**
 * Run the full demo import.
 *
 * @param bool $with_images Download images too.
 * @return array Report.
 */
function sanirma_import_demo_content( $with_images = true, $reset = false ) {
        @set_time_limit( 600 ); // phpcs:ignore
        $data   = sanirma_demo_data();
        $report = array();

        /* ------------------------------------------------------------ option content seed
         * Runs FIRST, before any post/image work, so theme settings (colours,
         * texts, dynamic sections) are applied even when a slow host kills
         * PHP mid-import. The bundled images are copied from disk, so no
         * remote downloads are involved anywhere in the import anymore. */
        sanirma_import_seed_options( $data, $reset, $report );

        /* ------------------------------------------------------------ packages */
        $count = 0;
        foreach ( isset( $data['packages'] ) ? $data['packages'] : array() as $i => $p ) {
                $extra = array();
                foreach ( isset( $p['extra'] ) ? $p['extra'] : array() as $row ) {
                        $extra[] = $row['label'] . ' | ' . $row['value'];
                }
                $id = sanirma_import_post(
                        array(
                                'post_type'    => 'sanirma_package',
                                'post_title'   => $p['name'] . ' ' . $p['power'],
                                'post_name'    => $p['id'],
                                'post_status'  => 'publish',
                                'menu_order'   => $i,
                                'post_excerpt' => $p['tagline'],
                                'post_content' => $p['tagline'],
                        ),
                        array(
                                'power'     => $p['power'],
                                'tagline'   => $p['tagline'],
                                'cat'       => $p['cat'],
                                'popular'   => ! empty( $p['popular'] ) ? '1' : '',
                                'fits'      => isset( $p['fits'] ) ? $p['fits'] : '',
                                'uses'      => implode( "\n", isset( $p['uses'] ) ? $p['uses'] : array() ),
                                'equipment' => implode( "\n", isset( $p['equipment'] ) ? $p['equipment'] : array() ),
                                'benefits'  => implode( "\n", isset( $p['benefits'] ) ? $p['benefits'] : array() ),
                                'extra'     => implode( "\n", $extra ),
                        ),
                        $with_images && ! empty( $p['image'] ) ? $p['image'] : ''
                );
                if ( $id ) {
                        $count++;
                }
        }
        $report['پکیج‌ها'] = $count;

        /* ------------------------------------------------------------ projects */
        $count = 0;
        foreach ( isset( $data['projects'] ) ? $data['projects'] : array() as $i => $p ) {
                $id = sanirma_import_post(
                        array(
                                'post_type'    => 'sanirma_project',
                                'post_title'   => $p['title'],
                                'post_name'    => $p['id'],
                                'post_status'  => 'publish',
                                'menu_order'   => $i,
                                'post_excerpt' => $p['desc'],
                                'post_content' => $p['desc'],
                        ),
                        array(
                                'location' => $p['location'],
                                'capacity' => $p['capacity'],
                                'type'     => $p['type'],
                                'sector'   => $p['sector'],
                                'result'   => $p['result'],
                        ),
                        $with_images && ! empty( $p['image'] ) ? $p['image'] : ''
                );
                if ( $id ) {
                        wp_set_object_terms( $id, $p['sector'], 'project_sector' );
                        $count++;
                }
        }
        $report['پروژه‌ها'] = $count;

        /* ------------------------------------------------------------- products
         *
         * Phase G (v6.0.0): products are imported as real WooCommerce products
         * with prices, SKUs, stock and product_cat categories. Without the
         * plugin there is no shop at all — pushing rows into the retired
         * sanirma_product CPT would only create invisible posts, so the
         * section is skipped with a clear Persian label instead.
         */
        $count         = 0;
        $images        = isset( $data['images'] ) ? $data['images'] : array();
        $product_items = isset( $data['products'] ) ? $data['products'] : array();

        if ( $product_items && sanirma_wc_active() ) {
                foreach ( $product_items as $i => $p ) {
                        /* Prefer the real product photos bundled with the theme. */
                        $image = '';
                        if ( ! empty( $p['image'] ) ) {
                                if ( 0 === strpos( $p['image'], 'http' ) ) {
                                        $image = $p['image'];
                                } else {
                                        $local = str_replace( array( 'images/', '.png' ), array( '', '.jpg' ), $p['image'] );
                                        $path  = SANIRMA_DIR . '/assets/demo/images/' . $local;
                                        if ( file_exists( $path ) ) {
                                                $image = SANIRMA_URI . '/assets/demo/images/' . $local;
                                        }
                                }
                        }
                        if ( ! $image ) {
                                $pool  = array_values( array_filter( $images, function ( $url ) {
                                        return 0 === strpos( $url, 'http' );
                                } ) );
                                $image = $pool ? $pool[ $i % count( $pool ) ] : '';
                        }

                        if ( sanirma_import_wc_product( $p, $i, $with_images ? $image : '' ) ) {
                                $count++;
                        }
                }
                $report['محصولات'] = $count;
        } elseif ( $product_items ) {
                $report['محصولات (نیازمند ووکامرس)'] = 0;
        }

        /* ------------------------------------------------------------ services */
        $count = 0;
        foreach ( isset( $data['services'] ) ? $data['services'] : array() as $i => $s ) {
                $id = sanirma_import_post(
                        array(
                                'post_type'    => 'sanirma_service',
                                'post_title'   => $s['title'],
                                'post_name'    => $s['id'],
                                'post_status'  => 'publish',
                                'menu_order'   => $i,
                                'post_excerpt' => $s['desc'],
                                'post_content' => $s['desc'],
                        ),
                        array(
                                'icon'         => $s['icon'],
                                'tagline'      => isset( $s['tagline'] ) ? $s['tagline'] : '',
                                'duration'     => isset( $s['duration'] ) ? $s['duration'] : '',
                                'price'        => isset( $s['price'] ) ? $s['price'] : '',
                                'points'       => implode( "\n", isset( $s['points'] ) ? $s['points'] : array() ),
                                'deliverables' => implode( "\n", isset( $s['deliverables'] ) ? $s['deliverables'] : array() ),
                                'steps'        => implode( "\n", isset( $s['steps'] ) ? $s['steps'] : array() ),
                                'stats'        => implode( "\n", isset( $s['stats'] ) ? $s['stats'] : array() ),
                                'faqs'         => implode( "\n", isset( $s['faqs'] ) ? $s['faqs'] : array() ),
                        )
                );
                if ( $id ) {
                        $count++;
                }
        }
        $report['خدمات'] = $count;

        /* ------------------------------------------------------------ articles */
        $count = 0;
        foreach ( isset( $data['articles'] ) ? $data['articles'] : array() as $a ) {
                $content = '<p>' . esc_html( $a['intro'] ) . '</p>';
                foreach ( isset( $a['sections'] ) ? $a['sections'] : array() as $sec ) {
                        $content .= "\n\n" . '<h2>' . esc_html( $sec['h'] ) . '</h2>' . "\n" . '<p>' . esc_html( $sec['p'] ) . '</p>';
                }
                if ( ! empty( $a['points'] ) ) {
                        $content .= "\n\n" . '<h2>نکات کلیدی</h2>' . "\n<ul>";
                        foreach ( $a['points'] as $point ) {
                                $content .= '<li>' . esc_html( $point ) . '</li>';
                        }
                        $content .= '</ul>';
                }
                $id = sanirma_import_post(
                        array(
                                'post_type'    => 'post',
                                'post_title'   => $a['title'],
                                'post_name'    => $a['id'],
                                'post_status'  => 'publish',
                                'post_excerpt' => $a['short'],
                                'post_content' => $content,
                        ),
                        array(
                                'tag_label' => $a['tag'],
                                'read'      => $a['read'],
                        ),
                        $with_images && ! empty( $a['image'] ) ? $a['image'] : ''
                );
                if ( $id ) {
                        wp_set_object_terms( $id, $a['tag'], 'category' );
                        $count++;
                }
        }
        $report['مقالات'] = $count;

        /* ------------------------------------------------------------ faq */
        $count = 0;
        foreach ( isset( $data['faq'] ) ? $data['faq'] : array() as $i => $f ) {
                $id = sanirma_import_post(
                        array(
                                'post_type'    => 'sanirma_faq',
                                'post_title'   => $f['q'],
                                'post_name'    => 'faq-' . ( $i + 1 ),
                                'post_status'  => 'publish',
                                'menu_order'   => $i,
                                'post_content' => $f['a'],
                        )
                );
                if ( $id ) {
                        $count++;
                }
        }
        $report['پرسش‌های متداول'] = $count;

        /* ------------------------------------------------------------ theme images */
        if ( $with_images ) {
                $theme_images = array(
                        'hero_image'    => isset( $images['hero'] ) ? $images['hero'] : '',
                        'cta_image'     => isset( $images['largeCta'] ) ? $images['largeCta'] : '',
                        'large_image'   => isset( $images['large'] ) ? $images['large'] : '',
                        'arc_pkg_image' => isset( $images['off5'] ) ? $images['off5'] : '',
                        'arc_prj_image' => isset( $images['proj5'] ) ? $images['proj5'] : '',
                        'arc_prd_image' => isset( $images['prodPanel'] ) ? $images['prodPanel'] : '',
                        'seo_og_image'  => isset( $images['hero'] ) ? $images['hero'] : '',
                );
                $updates = array();
                foreach ( $theme_images as $key => $url ) {
                        if ( ! $url ) {
                                continue;
                        }
                        $attachment_id = sanirma_sideload_image( $url, 0, 'Sanirma — ' . $key );
                        if ( $attachment_id ) {
                                $updates[ $key ] = wp_get_attachment_image_url( $attachment_id, 'full' );
                        }
                }

                /* Cluster card images. */
                $clusters = sanirma_rows( 'clusters_items' );
                $cluster_sources = array(
                        isset( $images['off1'] ) ? $images['off1'] : '',
                        isset( $images['on10'] ) ? $images['on10'] : '',
                        isset( $images['hybrid'] ) ? $images['hybrid'] : '',
                );
                foreach ( $clusters as $i => $row ) {
                        if ( ! empty( $row['image'] ) || empty( $cluster_sources[ $i ] ) ) {
                                continue;
                        }
                        $attachment_id = sanirma_sideload_image( $cluster_sources[ $i ], 0, 'Sanirma cluster ' . $i );
                        if ( $attachment_id ) {
                                $clusters[ $i ]['image'] = wp_get_attachment_image_url( $attachment_id, 'full' );
                        }
                }
                $updates['clusters_items'] = $clusters;

                if ( $updates ) {
                        sanirma_update_options( $updates );
                }
                $report['تصاویر'] = count( get_option( 'sanirma_media_map', array() ) );
        }

        /* ------------------------------------------------------------ pages */
        $report['صفحات'] = sanirma_create_pages( $reset );

        flush_rewrite_rules();

        return $report;
}

/**
 * Seed the theme options (settings, colours, dynamic sections, sales team,
 * contact info and form fields) from the packaged demo data.
 *
 * Extracted into its own step so it can run FIRST — before posts and
 * images — guaranteeing the theme settings are applied even if the host
 * terminates PHP while the import is still working on media.
 *
 * @param array $data   Demo data.
 * @param bool  $reset  Overwrite values the admin already customised.
 * @param array $report Report map (by reference).
 * @return void
 */
function sanirma_import_seed_options( $data, $reset, array &$report ) {
        $seed = array();

        if ( ! empty( $data['tables']['offgrid'] ) ) {
                $table = $data['tables']['offgrid'];
                $rows  = array();
                foreach ( $table['rows'] as $row ) {
                        $rows[] = array(
                                'label' => $row['label'],
                                'c1'    => isset( $row['v'][0] ) ? $row['v'][0] : '',
                                'c2'    => isset( $row['v'][1] ) ? $row['v'][1] : '',
                                'c3'    => isset( $row['v'][2] ) ? $row['v'][2] : '',
                        );
                }
                $seed['tbl_off_cols'] = implode( ',', $table['cols'] );
                $seed['tbl_off_rows'] = $rows;
        }

        if ( ! empty( $data['tables']['ongrid'] ) ) {
                $table = $data['tables']['ongrid'];
                $rows  = array();
                foreach ( $table['rows'] as $row ) {
                        $rows[] = array(
                                'label' => $row['label'],
                                'c1'    => isset( $row['v'][0] ) ? $row['v'][0] : '',
                                'c2'    => isset( $row['v'][1] ) ? $row['v'][1] : '',
                                'c3'    => isset( $row['v'][2] ) ? $row['v'][2] : '',
                        );
                }
                $seed['tbl_on_cols'] = implode( ',', $table['cols'] );
                $seed['tbl_on_rows'] = $rows;
        }

        if ( ! empty( $data['hybridBenefits'] ) ) {
                $rows = array();
                foreach ( $data['hybridBenefits'] as $benefit ) {
                        $rows[] = array( 'text' => $benefit );
                }
                $seed['hyb_benefits'] = $rows;
        }

        if ( ! empty( $data['processSteps'] ) ) {
                $rows = array();
                foreach ( $data['processSteps'] as $step ) {
                        $rows[] = array( 'title' => $step['t'], 'desc' => $step['d'] );
                }
                $seed['srv_steps'] = $rows;
        }

        if ( ! empty( $data['stats'] ) ) {
                $rows = array();
                foreach ( $data['stats'] as $stat ) {
                        $rows[] = array(
                                'value'  => (string) $stat['value'],
                                'suffix' => isset( $stat['suffix'] ) ? $stat['suffix'] : '',
                                'label'  => $stat['label'],
                        );
                }
                $seed['hero_stats'] = $rows;
        }

        if ( ! empty( $data['customers'] ) ) {
                $rows = array();
                foreach ( $data['customers'] as $customer ) {
                        $rows[] = array(
                                'icon'  => isset( $customer['icon'] ) ? $customer['icon'] : 'bolt',
                                'title' => $customer['t'],
                                'desc'  => $customer['d'],
                                'link'  => '',
                        );
                }
                $seed['aud_items'] = $rows;
        }

        if ( ! empty( $data['differentiators'] ) ) {
                $rows = array();
                foreach ( $data['differentiators'] as $item ) {
                        $rows[] = array(
                                'icon'  => isset( $item['icon'] ) ? $item['icon'] : 'shield',
                                'title' => $item['t'],
                                'desc'  => $item['d'],
                        );
                }
                $seed['why_items'] = $rows;
        }

        if ( ! empty( $data['contact'] ) ) {
                $c    = $data['contact'];
                $seed = array_merge(
                        $seed,
                        array(
                                'contact_phone'    => isset( $c['phone'] ) ? $c['phone'] : '',
                                'contact_phone_l'  => isset( $c['phoneLink'] ) ? $c['phoneLink'] : '',
                                'contact_mobile'   => isset( $c['mobile'] ) ? $c['mobile'] : '',
                                'contact_mobile_l' => isset( $c['mobileLink'] ) ? $c['mobileLink'] : '',
                                'contact_email'    => isset( $c['email'] ) ? $c['email'] : '',
                                'contact_address'  => isset( $c['address'] ) ? $c['address'] : '',
                                'contact_hours'    => isset( $c['hours'] ) ? $c['hours'] : '',
                                'social_whatsapp'  => isset( $c['whatsapp'] ) ? $c['whatsapp'] : '',
                                'social_eitaa'     => isset( $c['itaa'] ) ? $c['itaa'] : '',
                        )
                );
        }

        /* ------------------------------------------------------------ sales team */
        if ( ! empty( $data['salesTeam'] ) && function_exists( 'sanirma_sales_team_rows' ) ) {
                $rows = array();
                foreach ( $data['salesTeam'] as $person ) {
                        if ( empty( $person['name'] ) ) {
                                continue;
                        }
                        $photo = isset( $person['photo'] ) ? (string) $person['photo'] : '';
                        /* Bundled avatar: copy into the media library and store the
                           attachment id so the card keeps working forever. */
                        $photo_path = ltrim( $photo, '/' );
                        if ( $photo && 0 === strpos( $photo_path, 'assets/demo/images/' ) && file_exists( SANIRMA_DIR . '/' . $photo_path ) ) {
                                $attachment_id = sanirma_sideload_image( $photo, 0, 'تیم فروش — ' . $person['name'] );
                                $photo         = $attachment_id ? (string) $attachment_id : '';
                        }
                        $rows[] = array(
                                'photo'     => $photo,
                                'name'      => (string) $person['name'],
                                'role'      => isset( $person['role'] ) ? (string) $person['role'] : '',
                                'phone'     => isset( $person['phone'] ) ? (string) $person['phone'] : '',
                                'extension' => isset( $person['extension'] ) ? (string) $person['extension'] : '',
                                'whatsapp'  => isset( $person['whatsapp'] ) ? (string) $person['whatsapp'] : '',
                                'telegram'  => isset( $person['telegram'] ) ? (string) $person['telegram'] : '',
                                'eitaa'     => isset( $person['eitaa'] ) ? (string) $person['eitaa'] : '',
                                'email'     => isset( $person['email'] ) ? (string) $person['email'] : '',
                        );
                }
                if ( $rows ) {
                        $seed['sales_team'] = $rows;
                        $seed['sales_team_on'] = 1;
                }
        }

        /* The default form fields are seeded so the admin can edit them visually. */
        if ( function_exists( 'sanirma_default_form_fields' ) ) {
                $seed['form_fields'] = sanirma_default_form_fields();
        }

        if ( $seed ) {
                if ( ! $reset ) {
                        /* keep every value the admin already customised */
                        $stored = (array) get_option( SANIRMA_OPTION_KEY, array() );
                        foreach ( array_keys( $seed ) as $seed_key ) {
                                if ( isset( $stored[ $seed_key ] ) && '' !== $stored[ $seed_key ] && array() !== $stored[ $seed_key ] ) {
                                        unset( $seed[ $seed_key ] );
                                }
                        }
                }
                if ( $seed ) {
                        sanirma_update_options( $seed );
                }
        }
        $report['بخش‌های داینامیک'] = count( $seed );
}

/**
 * Theme-owned pages: slug => [title, template].
 *
 * The single source of truth for every page the theme needs. Used by the
 * demo importer, the "pages only" tool, and the version migration below —
 * add future pages here once and all three paths pick them up.
 *
 * @return array
 */
function sanirma_theme_pages() {
        return array(
                'home'    => array( 'خانه', 'templates/template-home.php' ),
                'about'   => array( 'درباره ما', 'templates/template-about.php' ),
                'contact' => array( 'تماس با ما', 'templates/template-contact.php' ),
                'faq'     => array( 'پرسش‌های متداول', 'templates/template-faq.php' ),
                'blog'    => array( 'مقالات', '' ),
                'cart'    => array( 'سبد خرید', 'templates/template-cart.php' ),
                'smart'   => array( 'سیستم‌های هوشمند', 'templates/template-smart.php' ),
                'loan'    => array( 'وام نیروگاه خورشیدی', 'templates/template-loan.php' ),
        );
}

/**
 * Create the default pages, front page and menus.
 *
 * @param bool $reset Replace an existing menu / widgets / options instead of keeping them.
 * @return int
 */
function sanirma_create_pages( $reset = false ) {
        $pages = sanirma_theme_pages();

        $ids = array();
        foreach ( $pages as $slug => $info ) {
                $existing = get_page_by_path( $slug );
                if ( $existing ) {
                        $ids[ $slug ] = $existing->ID;
                        if ( $info[1] ) {
                                update_post_meta( $existing->ID, '_wp_page_template', $info[1] );
                        }
                        continue;
                }
                $id = wp_insert_post(
                        array(
                                'post_type'   => 'page',
                                'post_title'  => $info[0],
                                'post_name'   => $slug,
                                'post_status' => 'publish',
                        )
                );
                if ( $id && ! is_wp_error( $id ) ) {
                        if ( $info[1] ) {
                                update_post_meta( $id, '_wp_page_template', $info[1] );
                        }
                        $ids[ $slug ] = $id;
                }
        }

        if ( ! empty( $ids['home'] ) ) {
                update_option( 'show_on_front', 'page' );
                update_option( 'page_on_front', $ids['home'] );
        }
        if ( ! empty( $ids['blog'] ) ) {
                update_option( 'page_for_posts', $ids['blog'] );
        }

        /* Remove the stock WordPress sample content so the demo looks clean. */
        $hello = get_page_by_path( 'hello-world', OBJECT, 'post' );
        if ( $hello ) {
                wp_delete_post( $hello->ID, true );
        }
        $sample = get_page_by_path( 'sample-page' );
        if ( $sample ) {
                wp_delete_post( $sample->ID, true );
        }
        $privacy = get_page_by_path( 'privacy-policy' );
        if ( $privacy && 'draft' === $privacy->post_status ) {
                wp_delete_post( $privacy->ID, true );
        }

        /* Clean the default widgets out of the theme sidebars — only on a first run
           or an explicit reset, so a second import never destroys the admin's work. */
        $sidebars = (array) get_option( 'sidebars_widgets', array() );
        $has_own  = ! empty( $sidebars['blog-sidebar'] ) || ! empty( $sidebars['footer-widgets'] );
        if ( $reset || ! $has_own ) {
                update_option(
                        'sidebars_widgets',
                        array(
                                'wp_inactive_widgets' => array(),
                                'blog-sidebar'        => array(),
                                'footer-widgets'      => array(),
                        )
                );
        }

        /* Phase G: localize the WooCommerce core pages while they still carry
           the English install defaults, so the demo admin does not mix languages.
           v6.1.0: missing WC pages are CREATED (fresh installs, hosts where the
           WC setup wizard was skipped, or pages deleted by accident) — otherwise
           /shop/, /checkout/ and /my-account/ would 404 after the import. */
        if ( function_exists( 'wc_get_page_id' ) && sanirma_wc_active() ) {
                $wc_page_titles = array(
                        'shop'      => array( 'فروشگاه', 'shop', '' ),
                        'cart'      => array( 'سبد خرید', 'cart', '[woocommerce_cart]' ),
                        'checkout'  => array( 'تسویه حساب', 'checkout', '[woocommerce_checkout]' ),
                        'myaccount' => array( 'حساب کاربری', 'my-account', '[woocommerce_my_account]' ),
                );
                $wc_defaults = array( 'Shop', 'Cart', 'Checkout', 'My account', 'My Account' );
                foreach ( $wc_page_titles as $wc_key => $info ) {
                        $fa_title   = $info[0];
                        $wc_slug    = $info[1];
                        $shortcode  = $info[2];
                        $wc_page_id = (int) wc_get_page_id( $wc_key );
                        $wc_page    = $wc_page_id > 0 ? get_post( $wc_page_id ) : null;

                        /* The configured page exists → rename the English default
                           title (when untouched) and move on. */
                        if ( $wc_page ) {
                                if ( in_array( $wc_page->post_title, $wc_defaults, true ) ) {
                                        wp_update_post(
                                                array(
                                                        'ID'         => $wc_page_id,
                                                        'post_title' => $fa_title,
                                                )
                                        );
                                }
                                /* Normalise the importer-owned slug to the WooCommerce
                                   default so /my-account/ keeps working. */
                                if ( 'myaccount' === $wc_key && 'myaccount' === $wc_page->post_name && $fa_title === $wc_page->post_title ) {
                                        wp_update_post(
                                                array(
                                                        'ID'         => $wc_page_id,
                                                        'post_name'  => 'my-account',
                                                )
                                        );
                                }
                                continue;
                        }

                        /* No valid page (fresh install / deleted / stale id):
                           reuse a page that already owns the slug — the theme cart
                           page is exactly the WC cart page — or create a new one. */
                        $by_slug = get_page_by_path( $wc_slug );
                        if ( ! $by_slug ) {
                                $new_id = wp_insert_post(
                                        array(
                                                'post_type'    => 'page',
                                                'post_status'  => 'publish',
                                                'post_title'   => $fa_title,
                                                'post_name'    => $wc_slug,
                                                'post_content' => $shortcode,
                                        )
                                );
                        } else {
                                $new_id = $by_slug->ID;
                        }
                        if ( $new_id && ! is_wp_error( $new_id ) ) {
                                update_option( 'woocommerce_' . $wc_key . '_page_id', (int) $new_id );
                        }
                }
        }

        /* Primary menu. */
        $menu_name = 'منوی اصلی سانیرما';
        $menu       = wp_get_nav_menu_object( $menu_name );
        $menu_items = $menu ? (array) wp_get_nav_menu_items( $menu->term_id ) : array();
        $skip_menu  = false;
        if ( ! $menu ) {
                $menu_id = wp_create_nav_menu( $menu_name );
        } else {
                $menu_id = $menu->term_id;
                if ( $reset ) {
                        foreach ( $menu_items as $item ) {
                                wp_delete_post( $item->ID, true );
                        }
                } elseif ( $menu_items ) {
                        /* the menu already has items (possibly customised: mega classes,
                           sub-items…) — leave it exactly as the admin built it */
                        $skip_menu = true;
                }
        }

        if ( ! is_wp_error( $menu_id ) && ! $skip_menu ) {
                $items = array(
                        array( 'خانه', home_url( '/' ) ),
                        array( 'پکیج‌ها و نیروگاه‌ها', get_post_type_archive_link( 'sanirma_package' ) ),
                        array( 'خدمات', get_post_type_archive_link( 'sanirma_service' ) ),
                        array( 'پروژه‌ها', get_post_type_archive_link( 'sanirma_project' ) ),
                        array(
                                'فروشگاه تجهیزات',
                                sanirma_wc_active() && function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : '',
                        ),
                        array( 'مقالات', ! empty( $ids['blog'] ) ? get_permalink( $ids['blog'] ) : home_url( '/blog' ) ),
                        array( 'وام نیروگاه خورشیدی', ! empty( $ids['loan'] ) ? get_permalink( $ids['loan'] ) : home_url( '/loan' ) ),
                        array( 'درباره ما', ! empty( $ids['about'] ) ? get_permalink( $ids['about'] ) : home_url( '/about' ) ),
                        array( 'تماس با ما', ! empty( $ids['contact'] ) ? get_permalink( $ids['contact'] ) : home_url( '/contact' ) ),
                );
                foreach ( $items as $i => $item ) {
                        if ( ! $item[1] ) {
                                continue;
                        }
                        wp_update_nav_menu_item(
                                $menu_id,
                                0,
                                array(
                                        'menu-item-title'    => $item[0],
                                        'menu-item-url'      => $item[1],
                                        'menu-item-status'   => 'publish',
                                        'menu-item-position' => $i + 1,
                                )
                        );
                }

        }

        if ( ! is_wp_error( $menu_id ) ) {
                $locations = get_theme_mod( 'nav_menu_locations', array() );
                if ( $reset || empty( $locations['primary'] ) ) {
                        $locations['primary'] = $menu_id;
                }
                if ( $reset || empty( $locations['footer'] ) ) {
                        $locations['footer'] = $menu_id;
                }
                set_theme_mod( 'nav_menu_locations', $locations );
        }

        return count( $ids );
}
