<?php
/**
 * Option storage helpers.
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

define( 'SANIRMA_OPTION_KEY', 'sanirma_options' );

/**
 * All stored options merged with defaults.
 *
 * @return array
 */
function sanirma_options() {
        $cached = _sanirma_options_static();
        if ( null !== $cached ) {
                return $cached;
        }
        $stored  = get_option( SANIRMA_OPTION_KEY, array() );
        if ( ! is_array( $stored ) ) {
                $stored = array();
        }
        $options = array_merge( sanirma_default_options(), $stored );
        _sanirma_options_static( true, $options );
        return $options;
}

/**
 * Static cache holder for the merged options — separated into its own
 * function so it can be reset in place (see sanirma_options_flush_cache()).
 *
 * @param bool  $set   True to overwrite the cached value.
 * @param mixed $value Value to cache (null clears).
 * @return mixed The cached options array or null.
 */
function _sanirma_options_static( $set = false, $value = null ) {
        static $options_cache = null;
        if ( $set ) {
                $options_cache = $value;
        }
        return $options_cache;
}

/**
 * Drop the static options cache.
 *
 * Called after sanirma_update_options() so long-running requests (demo
 * import, batch saves) read the freshly stored values instead of a stale
 * snapshot taken earlier in the same request.
 *
 * @return void
 */
function sanirma_options_flush_cache() {
        _sanirma_options_static( true, null );
}


/**
 * Get one option.
 *
 * Empty strings fall back to the schema default so a cleared field never
 * breaks the layout, unless an explicit fallback is provided.
 *
 * @param string $key      Option key.
 * @param mixed  $fallback Fallback when empty.
 * @return mixed
 */
function sanirma_opt( $key, $fallback = null ) {
        $all = sanirma_options();
        if ( ! array_key_exists( $key, $all ) ) {
                return $fallback;
        }
        $value = $all[ $key ];
        if ( ( '' === $value || null === $value ) && null !== $fallback ) {
                return $fallback;
        }
        return $value;
}

/**
 * Boolean helper for toggles.
 *
 * @param string $key Option key.
 * @return bool
 */
function sanirma_is_on( $key ) {
        $value = sanirma_opt( $key );
        return ! empty( $value ) && '0' !== (string) $value;
}

/**
 * Repeater option, always an array of rows.
 *
 * @param string $key Option key.
 * @return array
 */
function sanirma_rows( $key ) {
        $value = sanirma_opt( $key, array() );
        if ( is_string( $value ) ) {
                $decoded = json_decode( $value, true );
                $value   = is_array( $decoded ) ? $decoded : array();
        }
        if ( ! is_array( $value ) ) {
                return array();
        }
        // Drop rows that are completely empty.
        $rows = array();
        foreach ( $value as $row ) {
                if ( ! is_array( $row ) ) {
                        continue;
                }
                if ( '' === trim( implode( '', array_map( 'strval', $row ) ) ) ) {
                        continue;
                }
                $rows[] = $row;
        }
        return $rows;
}

/**
 * Read a single field from a repeater row with a default.
 *
 * @param array  $row      Row.
 * @param string $key      Key.
 * @param string $fallback Fallback.
 * @return string
 */
function sanirma_row( $row, $key, $fallback = '' ) {
        return isset( $row[ $key ] ) && '' !== $row[ $key ] ? $row[ $key ] : $fallback;
}

/**
 * Update a batch of options.
 *
 * @param array $values Values.
 * @return void
 */
function sanirma_update_options( $values ) {
        $stored = get_option( SANIRMA_OPTION_KEY, array() );
        if ( ! is_array( $stored ) ) {
                $stored = array();
        }
        update_option( SANIRMA_OPTION_KEY, array_merge( $stored, $values ) );
        sanirma_options_flush_cache();
}

/**
 * Colour palettes applied from the admin panel.
 *
 * @param string $name Palette name.
 * @return array
 */
function sanirma_palette_values( $name ) {
        $palettes = sanirma_palettes();
        if ( ! isset( $palettes[ $name ] ) ) {
                return array();
        }
        return array_merge( $palettes[ $name ]['dark'], $palettes[ $name ]['light'] );
}

/**
 * Full palette definitions: dark (default) colours plus the independent light
 * mode colours. Selecting a palette rewrites BOTH sets so every colour of the
 * site follows the chosen theme.
 *
 * @return array
 */
function sanirma_palettes() {
        return array(
                'solar'  => array(
                        'dark'  => array(
                                'color_solar' => '#f2a31b', 'color_solar_deep' => '#d9880b', 'color_gold' => '#ffc65c',
                                'color_moss' => '#2f9e6a', 'color_sage' => '#9fb1a4', 'color_night_950' => '#060a08',
                                'color_night_900' => '#0b110e', 'color_night_850' => '#0e1613', 'color_night_800' => '#121b17',
                                'color_night_700' => '#1a2620', 'color_cream' => '#f4efe4', 'color_ink' => '#161d19', 'color_ink_2' => '#3a463f',
                        ),
                        'light' => array(
                                'lcolor_solar' => '#d9880b', 'lcolor_solar_deep' => '#a76a08', 'lcolor_gold' => '#a76a08',
                                'lcolor_moss' => '#1e7a4e', 'lcolor_sage' => '#5c6c63', 'lcolor_bg' => '#f5eedd',
                                'lcolor_surface' => '#fbf6ea', 'lcolor_surface2' => '#f0e8d3', 'lcolor_border' => '#e5dcc0',
                                'lcolor_text' => '#1a221d', 'lcolor_section' => '#ede2c8', 'lcolor_section_tx' => '#1a221d',
                        ),
                ),
                'ocean'  => array(
                        'dark'  => array(
                                'color_solar' => '#1b9af2', 'color_solar_deep' => '#0b7ac9', 'color_gold' => '#5cc8ff',
                                'color_moss' => '#2f7f9e', 'color_sage' => '#9fb0bb', 'color_night_950' => '#04090f',
                                'color_night_900' => '#08121a', 'color_night_850' => '#0b1822', 'color_night_800' => '#0f1f2b',
                                'color_night_700' => '#162c3a', 'color_cream' => '#eef4f8', 'color_ink' => '#14202a', 'color_ink_2' => '#3c4c58',
                        ),
                        'light' => array(
                                'lcolor_solar' => '#0b7ac9', 'lcolor_solar_deep' => '#075a95', 'lcolor_gold' => '#075a95',
                                'lcolor_moss' => '#1d6b85', 'lcolor_sage' => '#56666f', 'lcolor_bg' => '#eaf2f8',
                                'lcolor_surface' => '#f6fafd', 'lcolor_surface2' => '#dfeaf3', 'lcolor_border' => '#cddeeb',
                                'lcolor_text' => '#12202a', 'lcolor_section' => '#dbe8f2', 'lcolor_section_tx' => '#12202a',
                        ),
                ),
                'forest' => array(
                        'dark'  => array(
                                'color_solar' => '#3faa54', 'color_solar_deep' => '#2c8540', 'color_gold' => '#8ede8f',
                                'color_moss' => '#2f9e6a', 'color_sage' => '#a3b5a5', 'color_night_950' => '#050d09',
                                'color_night_900' => '#0a1410', 'color_night_850' => '#0d1a14', 'color_night_800' => '#112018',
                                'color_night_700' => '#1a2e22', 'color_cream' => '#eef5ec', 'color_ink' => '#14201a', 'color_ink_2' => '#3b4a40',
                        ),
                        'light' => array(
                                'lcolor_solar' => '#2c8540', 'lcolor_solar_deep' => '#1f6530', 'lcolor_gold' => '#1f6530',
                                'lcolor_moss' => '#1e7a4e', 'lcolor_sage' => '#58685b', 'lcolor_bg' => '#edf4ec',
                                'lcolor_surface' => '#f7fbf6', 'lcolor_surface2' => '#e2ecdf', 'lcolor_border' => '#d0ddcc',
                                'lcolor_text' => '#14201a', 'lcolor_section' => '#dfeadb', 'lcolor_section_tx' => '#14201a',
                        ),
                ),
                'violet' => array(
                        'dark'  => array(
                                'color_solar' => '#8b5cf6', 'color_solar_deep' => '#6d3fe0', 'color_gold' => '#c4b5fd',
                                'color_moss' => '#22c1a4', 'color_sage' => '#a9a3bb', 'color_night_950' => '#07050d',
                                'color_night_900' => '#0d0a16', 'color_night_850' => '#120e1e', 'color_night_800' => '#181227',
                                'color_night_700' => '#241c38', 'color_cream' => '#f2effa', 'color_ink' => '#1a1626', 'color_ink_2' => '#443c5c',
                        ),
                        'light' => array(
                                'lcolor_solar' => '#6d3fe0', 'lcolor_solar_deep' => '#5429bd', 'lcolor_gold' => '#5429bd',
                                'lcolor_moss' => '#12836f', 'lcolor_sage' => '#625c72', 'lcolor_bg' => '#f1eefb',
                                'lcolor_surface' => '#f9f7fe', 'lcolor_surface2' => '#e7e1f7', 'lcolor_border' => '#d9d1ef',
                                'lcolor_text' => '#1a1626', 'lcolor_section' => '#e5def6', 'lcolor_section_tx' => '#1a1626',
                        ),
                ),
                'ruby'   => array(
                        'dark'  => array(
                                'color_solar' => '#e0455c', 'color_solar_deep' => '#bd2f45', 'color_gold' => '#ff8fa0',
                                'color_moss' => '#2f9e6a', 'color_sage' => '#bda3a7', 'color_night_950' => '#0c0507',
                                'color_night_900' => '#140a0d', 'color_night_850' => '#1b0e12', 'color_night_800' => '#221317',
                                'color_night_700' => '#331d23', 'color_cream' => '#faeef0', 'color_ink' => '#201417', 'color_ink_2' => '#523c42',
                        ),
                        'light' => array(
                                'lcolor_solar' => '#bd2f45', 'lcolor_solar_deep' => '#971f33', 'lcolor_gold' => '#971f33',
                                'lcolor_moss' => '#1e7a4e', 'lcolor_sage' => '#6e5c60', 'lcolor_bg' => '#fbeef0',
                                'lcolor_surface' => '#fdf7f8', 'lcolor_surface2' => '#f6e2e6', 'lcolor_border' => '#eed3d8',
                                'lcolor_text' => '#201417', 'lcolor_section' => '#f4dfe3', 'lcolor_section_tx' => '#201417',
                        ),
                ),
        );
}

/**
 * Palette map handed to the admin JavaScript (dark + light values per palette).
 *
 * @return array
 */
function sanirma_palette_js_map() {
        $out = array();
        foreach ( array_keys( sanirma_palettes() ) as $key ) {
                $out[ $key ] = sanirma_palette_values( $key );
        }
        return $out;
}

/**
 * Light-mode-only values of a palette (used by the light mode palette picker).
 *
 * @param string $name Palette name.
 * @return array
 */
function sanirma_palette_light_values( $name ) {
        $palettes = sanirma_palettes();
        return isset( $palettes[ $name ]['light'] ) ? $palettes[ $name ]['light'] : array();
}

/**
 * Light palette map handed to the admin JavaScript.
 *
 * @return array
 */
function sanirma_palette_light_js_map() {
        $out = array();
        foreach ( array_keys( sanirma_palettes() ) as $key ) {
                $out[ $key ] = sanirma_palette_light_values( $key );
        }
        return $out;
}

/**
 * One-shot repair for the RTL drawer dock (v6.1.6+).
 *
 * Older installs persisted mmenu_style='drawer-end' into the DB the first time
 * settings were saved, and a stored value outranks the schema default forever.
 * Flip the stored legacy default to 'drawer-start' exactly once; admins who
 * genuinely want the left edge can re-pick it afterwards (this never re-runs).
 *
 * @return void
 */
function sanirma_migrate_drawer_dock_616() {
	if ( get_option( 'sanirma_drawer_dock_616' ) ) {
		return;
	}
	add_option( 'sanirma_drawer_dock_616', 1, '', false );
	$stored = get_option( SANIRMA_OPTION_KEY, array() );
	if ( is_array( $stored ) && isset( $stored['mmenu_style'] ) && 'drawer-end' === $stored['mmenu_style'] ) {
		$stored['mmenu_style'] = 'drawer-start';
		update_option( SANIRMA_OPTION_KEY, $stored );
	}
}
add_action( 'after_setup_theme', 'sanirma_migrate_drawer_dock_616', 20 );

/**
 * Theme pages missing from an older install (never created).
 *
 * A page counts as present only when its URL works: a published page with
 * the same path, or a published page already using the matching template
 * (renamed/customized pages are never duplicated). Drafts, pending and
 * trashed pages do NOT count — the URL would 404.
 *
 * @param array $only Optional whitelist of slugs to inspect.
 * @return array Slug => [title, template].
 */
function sanirma_missing_theme_pages( $only = array() ) {
        $missing = array();
        $only    = (array) $only;
        foreach ( sanirma_theme_pages() as $slug => $info ) {
                if ( $only && ! in_array( $slug, $only, true ) ) {
                        continue;
                }
                // A page counts as owned when one exists with the same path —
                // but drafts/trashed pages are NOT enough: the URL must work.
                $by_path = get_page_by_path( $slug, OBJECT, 'page' );
                if ( $by_path && 'publish' === $by_path->post_status ) {
                        continue;
                }
                if ( $info[1] ) {
                        $by_tpl = get_posts(
                                array(
                                        'post_type'      => 'page',
                                        'post_status'    => 'publish',
                                        'posts_per_page' => 1,
                                        'fields'         => 'ids',
                                        'meta_key'       => '_wp_page_template', // phpcs:ignore WordPress.DB.SlowDBQuery
                                        'meta_value'     => $info[1], // phpcs:ignore WordPress.DB.SlowDBQuery
                                )
                        );
                        if ( $by_tpl ) {
                                continue;
                        }
                }
                $missing[ $slug ] = array( 'title' => $info[0], 'template' => $info[1] );
        }
        return $missing;
}

/**
 * Create only the theme pages that do not exist yet.
 *
 * Existing content, slugs and templates are never touched; the route option
 * (page_<slug>) is pointed at the existing page only when it is currently
 * empty, so a manual assignment is never overwritten. Rewrite rules are
 * flushed so the new URLs work immediately.
 *
 * @param array $only Optional whitelist of slugs to create.
 * @return array Created slug => page ID.
 */
function sanirma_migrate_missing_pages( $only = array() ) {
        $created = array();
        foreach ( sanirma_missing_theme_pages( $only ) as $slug => $info ) {
                // A non-published page already owns this slug: publish it in
                // place instead of inserting a "-2" duplicate.
                $stale = get_page_by_path( $slug, OBJECT, 'page' );
                if ( $stale && 'publish' !== $stale->post_status ) {
                        wp_update_post(
                                array(
                                        'ID'          => $stale->ID,
                                        'post_status' => 'publish',
                                )
                        );
                        $id = $stale->ID;
                } else {
                        $id = wp_insert_post(
                                array(
                                        'post_type'   => 'page',
                                        'post_title'  => $info['title'],
                                        'post_name'   => $slug,
                                        'post_status' => 'publish',
                                )
                        );
                }
                if ( ! $id || is_wp_error( $id ) ) {
                        continue;
                }
                if ( $info['template'] ) {
                        update_post_meta( $id, '_wp_page_template', $info['template'] );
                }
                $opt_key = 'page_' . $slug;
                if ( sanirma_get_field( $opt_key ) && ! (int) sanirma_opt( $opt_key ) ) {
                        sanirma_update_options( array( $opt_key => $id ) );
                }
                $created[ $slug ] = $id;
        }
        if ( $created ) {
                flush_rewrite_rules();
        }
        return $created;
}

/**
 * One-shot version migration (v6.2.0+): create missing pages, then remember.
 *
 * Runs on every admin load but writes at most once per version (flag option
 * sanirma_migrated_<version>), so it can never duplicate pages on re-visits.
 * A dismissible admin notice offers the same import from the Tools screen.
 *
 * @return void
 */
function sanirma_version_migrate() {
        if ( ! is_admin() || ! current_user_can( 'manage_options' ) ) {
                return;
        }
        $flag = 'sanirma_migrated_' . str_replace( '.', '_', SANIRMA_VERSION );
        if ( get_option( $flag ) ) {
                return;
        }
        add_option( $flag, 1, '', false );
        $created = sanirma_migrate_missing_pages();
        if ( $created ) {
                set_transient( 'sanirma_migrated_pages', $created, HOUR_IN_SECONDS );
        }
        /* A brand-new theme page also gets a menu entry, so the feature is
           reachable right after the update — without the admin hunting for
           it. Idempotent: never duplicates an existing item. */
        if ( function_exists( 'sanirma_add_loan_to_menu' ) ) {
                sanirma_add_loan_to_menu();
        }
}
add_action( 'admin_init', 'sanirma_version_migrate', 20 );

/**
 * Notice after an automatic version migration: what was created + opt-in link.
 *
 * Shown exactly once: the transient is consumed on first display, so later
 * refreshes stay quiet even though the core `is-dismissible` control only
 * hides the notice in the browser.
 *
 * @return void
 */
function sanirma_migrated_notice() {
        if ( ! current_user_can( 'manage_options' ) ) {
                return;
        }
        $created = get_transient( 'sanirma_migrated_pages' );
        if ( ! $created ) {
                return;
        }
        delete_transient( 'sanirma_migrated_pages' );
        ?>
        <div class="notice notice-success is-dismissible">
                <p>
                        <strong>قالب سانیرما به نسخهٔ <?php echo esc_html( SANIRMA_VERSION ); ?> به‌روز شد.</strong>
                        برگه‌های جدید این نسخه ساخته شدند: <?php echo esc_html( implode( '، ', array_map( function ( $slug ) { return sanirma_theme_pages()[ $slug ][0]; }, array_keys( (array) $created ) ) ) ); ?> —
                        محتوای قبلی شما دست‌نخورده ماند. برای مدیریت برگه‌ها به
                        <a href="<?php echo esc_url( admin_url( 'admin.php?page=sanirma-tools' ) ); ?>">ابزارهای قالب</a>
                        بروید.
                </p>
        </div>
        <?php
}
add_action( 'admin_notices', 'sanirma_migrated_notice' );

/**
 * Add the loan page (تسهیلات) to the primary menu without touching the rest.
 *
 * The primary menu may already be heavily customised (mega-menu classes,
 * sub-items, custom URLs). Nothing is deleted or reordered here: the helper
 * only appends one item when a link to the loan page is missing, and it
 * never touches the footer menu.
 *
 * @return bool|false True when an item was added, false when no menu was
 *                    found, false-but-present when the link already existed.
 */
function sanirma_add_loan_to_menu() {
        if ( ! function_exists( 'sanirma_url' ) ) {
                return false;
        }
        $url = sanirma_url( '/loan' );
        if ( ! $url ) {
                return false;
        }

        $locations = get_theme_mod( 'nav_menu_locations' );
        $menu_id   = 0;
        if ( is_array( $locations ) && ! empty( $locations['primary'] ) ) {
                $menu_id = (int) $locations['primary'];
        }
        if ( ! $menu_id ) {
                /* Fall back to the menu the theme creates by name. */
                $menu = wp_get_nav_menu_object( 'منوی اصلی سانیرما' );
                $menu_id = $menu ? (int) $menu->term_id : 0;
        }
        if ( ! $menu_id ) {
                return false;
        }

        /* Already linked? Then nothing to do (idempotent). */
        $items = (array) wp_get_nav_menu_items( $menu_id );
        foreach ( $items as $item ) {
                if ( 'post_type' === $item->type && 'page' === $item->object && 'loan' === $item->url ) {
                        return false;
                }
                if ( untrailingslashit( $item->url ) === untrailingslashit( $url ) ) {
                        return false;
                }
        }

        $position = count( $items ) + 1;
        wp_update_nav_menu_item(
                $menu_id,
                0,
                array(
                        'menu-item-title'     => 'وام نیروگاه خورشیدی',
                        'menu-item-url'       => $url,
                        'menu-item-status'    => 'publish',
                        'menu-item-position'  => $position,
                        'menu-item-type'      => 'custom',
                )
        );
        return true;
}
