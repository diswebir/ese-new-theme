<?php
/**
 * Sanirma admin dashboard.
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

/**
 * Self-hosted SVG icon for the theme menu (no dashicon exists for our brand,
 * and «dashicons-sun-alt» is not part of the dashicons set — it rendered blank).
 *
 * @return string data URI
 */
function sanirma_admin_menu_icon() {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="#a7aaad" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">'
                . '<circle cx="12" cy="12" r="4"/>'
                . '<path d="M12 2v2.6M12 19.4V22M2 12h2.6M19.4 12H22M4.9 4.9l1.9 1.9M17.2 17.2l1.9 1.9M4.9 19.1l1.9-1.9M17.2 6.8l1.9-1.9"/>'
                . '</svg>';
        return 'data:image/svg+xml;base64,' . base64_encode( $svg ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
}

/**
 * Register admin menu.
 *
 * @return void
 */
function sanirma_admin_menu() {
        add_menu_page(
                'پیشخوان قالب سانیرما',
                'قالب سانیرما',
                'manage_options',
                'sanirma',
                'sanirma_dashboard_page',
                sanirma_admin_menu_icon(),
                3
        );

        add_submenu_page( 'sanirma', 'پیشخوان قالب', 'پیشخوان', 'manage_options', 'sanirma', 'sanirma_dashboard_page' );

        /* Per-tab entries keep deep section links out of the 404 state: the slug
           must be a plain menu slug — never a full admin.php?... URL. The tab
           itself is selected by sanirma_submenu_highlight() below. */
        foreach ( sanirma_options_schema() as $tab_key => $tab ) {
                add_submenu_page( 'sanirma', $tab['label'], $tab['label'], 'manage_options', 'sanirma-' . $tab_key, 'sanirma_dashboard_page' );
        }

        add_submenu_page( 'sanirma', 'ابزارها و درون‌ریزی', 'ابزارها و دمو', 'manage_options', 'sanirma-tools', 'sanirma_tools_page' );
        add_submenu_page( 'sanirma', 'درخواست‌های مشاوره', 'درخواست‌ها', 'manage_options', 'edit.php?post_type=sanirma_lead', '' );
}
add_action( 'admin_menu', 'sanirma_admin_menu' );

/**
 * Highlight the active submenu entry.
 *
 * @param string $file Submenu file.
 * @return string
 */
function sanirma_submenu_highlight( $file ) {
        if ( isset( $_GET['page'] ) && is_string( $_GET['page'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
                $page = sanitize_key( wp_unslash( $_GET['page'] ) ); // phpcs:ignore
                if ( 'sanirma' === $page ) {
                        $tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : ''; // phpcs:ignore
                        return $tab && array_key_exists( $tab, sanirma_options_schema() ) ? 'sanirma-' . $tab : 'sanirma';
                }
                if ( 0 === strpos( $page, 'sanirma-' ) ) {
                        return $page;
                }
        }
        return $file;
}
add_filter( 'submenu_file', 'sanirma_submenu_highlight' );

/**
 * Admin bar shortcut.
 *
 * @param WP_Admin_Bar $bar Admin bar.
 * @return void
 */
function sanirma_admin_bar( $bar ) {
        if ( ! current_user_can( 'manage_options' ) ) {
                return;
        }
        $bar->add_node(
                array(
                        'id'    => 'sanirma-options',
                        'title' => '<span class="ab-icon dashicons dashicons-sun" aria-hidden="true"></span> تنظیمات قالب',
                        'href'  => admin_url( 'admin.php?page=sanirma' ),
                )
        );
        foreach ( sanirma_options_schema() as $key => $tab ) {
                $bar->add_node(
                        array(
                                'id'     => 'sanirma-' . $key,
                                'parent' => 'sanirma-options',
                                'title'  => $tab['label'],
                                'href'   => admin_url( 'admin.php?page=sanirma&tab=' . $key ),
                        )
                );
        }
}
add_action( 'admin_bar_menu', 'sanirma_admin_bar', 90 );

/**
 * Enqueue admin assets.
 *
 * @param string $hook Hook suffix.
 * @return void
 */
function sanirma_admin_assets( $hook ) {
        $screen          = get_current_screen();
        $is_theme_screen = ( false !== strpos( $hook, 'sanirma' ) );
        $is_theme_cpt    = $screen && false !== strpos( (string) $screen->post_type, 'sanirma' );
        $is_seo_screen   = $screen && 'post' === $screen->base && function_exists( 'sanirma_seo_post_types' )
                && in_array( (string) $screen->post_type, sanirma_seo_post_types(), true );

        if ( ! $is_theme_screen && ! $is_theme_cpt && ! $is_seo_screen ) {
                return;
        }

        wp_enqueue_media();
        wp_enqueue_style( 'sanirma-admin', SANIRMA_URI . '/assets/css/admin.css', array(), SANIRMA_VERSION );
        wp_enqueue_script( 'jquery-ui-sortable' );
        wp_enqueue_script( 'sanirma-admin', SANIRMA_URI . '/assets/js/admin.js', array( 'jquery', 'jquery-ui-sortable' ), SANIRMA_VERSION, true );

        $screen = get_current_screen();
        if ( $screen && 'post' === $screen->base ) {
                wp_enqueue_script( 'sanirma-admin-seo', SANIRMA_URI . '/assets/js/admin-seo.js', array(), SANIRMA_VERSION, true );
        }
        wp_localize_script(
                'sanirma-admin',
                'sanirmaAdmin',
                array(
                        'icons'    => sanirma_icon_svg_map(),
                        'palettes'  => sanirma_palette_js_map(),
                        'lpalettes' => sanirma_palette_light_js_map(),
                        'i18n'     => array(
                                'unsaved'    => 'تغییرات ذخیره‌نشده دارید.',
                                'confirm'    => 'این ردیف حذف شود؟',
                                'row'        => 'ردیف جدید',
                                'rows'       => 'ردیف',
                                'maxRows'    => 'حداکثر {max} ردیف مجاز است؛ برای افزودن بیشتر ابتدا یک ردیف را حذف کنید.',
                                'minRows'    => 'حداقل {min} ردیف باید بماند؛ برای حذف بیشتر ابتدا یک ردیف دیگر اضافه کنید.',
                                'pickImage'  => 'انتخاب تصویر',
                                'useImage'   => 'استفاده از این تصویر',
                                'saving'     => 'در حال ذخیره…',
                                'saved'      => 'ذخیره شد ✓',
                                'saveFailed' => 'ذخیره نشد',
                                'loading'    => 'در حال بارگذاری…',
                                'error'      => 'خطا در ارتباط با سرور',
                                'close'      => 'بستن',
                                'titleLen'   => 'طول عنوان:',
                                'descLen'    => 'طول توضیحات:',
                                'words'      => 'تعداد کلمات محتوا:',
                                'kwTitle'    => 'کلیدواژه در عنوان',
                                'kwDesc'     => 'کلیدواژه در توضیحات متا',
                                'kwBody'     => 'کلیدواژه در متن محتوا',
                                'kwMissing'  => 'کلیدواژه اصلی تعیین نشده است',
                                'thumb'      => 'تصویر شاخص',
                        ),
                )
        );
}
add_action( 'admin_enqueue_scripts', 'sanirma_admin_assets' );

/**
 * SVG markup map for admin previews.
 *
 * @return array
 */
function sanirma_icon_svg_map() {
        $out = array();
        foreach ( array_keys( sanirma_icon_library() ) as $name ) {
                $out[ $name ] = sanirma_get_icon( $name, 'snr-svg' );
        }
        return $out;
}

/**
 * Handle saving options.
 *
 * @return bool True when a save happened.
 */
function sanirma_handle_save() {
        if ( ! isset( $_POST['sanirma_nonce'] ) ) {
                return false;
        }
        if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sanirma_nonce'] ) ), 'sanirma_save' ) || ! current_user_can( 'manage_options' ) ) {
                add_settings_error( 'sanirma', 'nope', 'اعتبارسنجی ناموفق بود؛ دوباره تلاش کنید.', 'error' );
                return false;
        }

        $raw   = isset( $_POST['sanirma'] ) ? wp_unslash( $_POST['sanirma'] ) : array(); // phpcs:ignore
        $clean = array();

        /* Repeaters present on the page but fully emptied must be saved as empty. */
        $present_repeaters = isset( $_POST['sanirma_repeaters'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['sanirma_repeaters'] ) ) : array(); // phpcs:ignore
        foreach ( $present_repeaters as $repeater_key ) {
                if ( ! isset( $raw[ $repeater_key ] ) ) {
                        $raw[ $repeater_key ] = array();
                }
        }

        foreach ( $raw as $key => $value ) {
                $field = sanirma_get_field( $key );
                $type  = $field ? $field['type'] : 'text';

                switch ( $type ) {
                        case 'repeater':
                                $rows = array();
                                if ( is_array( $value ) ) {
                                        foreach ( $value as $row ) {
                                                if ( ! is_array( $row ) ) {
                                                        continue;
                                                }
                                                $clean_row = array();
                                                foreach ( $field['fields'] as $sub_key => $sub ) {
                                                        $sub_val               = isset( $row[ $sub_key ] ) ? $row[ $sub_key ] : '';
                                                        $clean_row[ $sub_key ] = 'textarea' === $sub['type']
                                                                ? sanitize_textarea_field( $sub_val )
                                                                : sanitize_text_field( $sub_val );
                                                }
                                                if ( '' !== trim( implode( '', $clean_row ) ) ) {
                                                        $rows[] = $clean_row;
                                                }
                                        }
                                }
                                $clean[ $key ] = $rows;
                                break;

                        case 'code':
                                $clean[ $key ] = is_string( $value ) ? trim( $value ) : '';
                                break;

                        case 'textarea':
                                $clean[ $key ] = sanitize_textarea_field( $value );
                                break;

                        case 'toggle':
                        case 'hidden_toggle':
                                $clean[ $key ] = $value ? 1 : 0;
                                break;

                        case 'color':
                                $color         = trim( (string) $value );
                                $clean[ $key ] = preg_match( '/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/', $color ) ? $color : ( isset( $field['default'] ) ? $field['default'] : '' );
                                break;

                        case 'number':
                        case 'range':
                                $number = is_numeric( $value ) ? $value + 0 : ( isset( $field['default'] ) ? $field['default'] : 0 );
                                if ( isset( $field['min'] ) ) {
                                        $number = max( $field['min'], $number );
                                }
                                if ( isset( $field['max'] ) ) {
                                        $number = min( $field['max'], $number );
                                }
                                $clean[ $key ] = $number;
                                break;

                        case 'select':
                        case 'radio':
                        case 'palette':
                                $choices       = isset( $field['choices'] ) ? array_keys( $field['choices'] ) : array();
                                $clean[ $key ] = in_array( (string) $value, array_map( 'strval', $choices ), true ) ? $value : $field['default'];
                                break;

                        case 'sortable':
                                $allowed       = isset( $field['choices'] ) ? array_keys( $field['choices'] ) : array();
                                $items         = array_filter( array_map( 'sanitize_key', explode( ',', (string) $value ) ) );
                                $items         = array_values( array_intersect( $items, $allowed ) );
                                $clean[ $key ] = implode( ',', array_unique( array_merge( $items, array_diff( $allowed, $items ) ) ) );
                                break;

                        case 'page':
                                $clean[ $key ] = max( 0, (int) $value );
                                break;

                        case 'image':
                                $clean[ $key ] = is_numeric( $value ) ? (int) $value : esc_url_raw( trim( (string) $value ) );
                                break;

                        default:
                                $clean[ $key ] = sanitize_text_field( $value );
                }
        }

        /* A palette selection overwrites the individual colours. */
        if ( isset( $clean['palette'] ) ) {
                $previous = sanirma_opt( 'palette' );
                $forced   = ! empty( $_POST['sanirma_palette_apply'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
                if ( $forced || $clean['palette'] !== $previous ) {
                        $clean               = array_merge( $clean, sanirma_palette_values( $clean['palette'] ) );
                        /* Keep the light mode picker in sync with the master palette. */
                        $clean['lpalette']   = $clean['palette'];
                }
        }

        /* A light-mode palette selection rewrites the 12 light colours only. */
        if ( isset( $clean['lpalette'] ) ) {
                $prev_light   = sanirma_opt( 'lpalette' );
                $forced_light = ! empty( $_POST['sanirma_lpalette_apply'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
                if ( $forced_light || $clean['lpalette'] !== $prev_light ) {
                        $clean = array_merge( $clean, sanirma_palette_light_values( $clean['lpalette'] ) );
                }
        }

        sanirma_update_options( $clean );
        add_settings_error( 'sanirma', 'saved', 'تنظیمات با موفقیت ذخیره شد.', 'success' );
        return true;
}

/**
 * Dashboard page controller.
 *
 * @return void
 */
function sanirma_dashboard_page() {
        $saved = sanirma_handle_save();
        if ( $saved ) {
                // Reload fresh values after saving.
                wp_cache_flush();
        }

        $schema  = sanirma_options_schema();
        $tabs    = array_keys( $schema );
        /* Tabs are also registered as sanirma-<tab> submenu slugs, so derive
           the current tab from the page slug when ?tab= is absent. */
        $page    = isset( $_GET['page'] ) && is_string( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore
        if ( 0 === strpos( $page, 'sanirma-' ) ) {
                $from_slug = substr( $page, strlen( 'sanirma-' ) );
                if ( in_array( $from_slug, $tabs, true ) && ! isset( $_GET['tab'] ) ) { // phpcs:ignore
                        $_GET['tab'] = $from_slug;
                }
        }
        $current = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'home'; // phpcs:ignore
        if ( 'home' !== $current && ! in_array( $current, $tabs, true ) ) {
                $current = 'home';
        }
        $options = get_option( SANIRMA_OPTION_KEY, array() );
        $options = is_array( $options ) ? array_merge( sanirma_default_options(), $options ) : sanirma_default_options();
        ?>
        <div class="wrap snr-wrap" dir="rtl">

                <div class="snr-topbar">
                        <div class="snr-topbar__brand">
                                <span class="snr-topbar__logo"><?php sanirma_icon( 'sun', 'snr-svg' ); ?></span>
                                <div>
                                        <h1>پیشخوان قالب سانیرما</h1>
                                        <p>مدیریت کامل ظاهر، محتوا و رفتار قالب — نسخه <?php echo esc_html( SANIRMA_VERSION ); ?></p>
                                </div>
                        </div>
                        <div class="snr-topbar__actions">
                                <input type="search" class="snr-search" placeholder="جستجو در تنظیمات…" aria-label="جستجو در تنظیمات" />
                                <a class="snr-btn snr-btn--ghost" href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener">مشاهده سایت <span class="dashicons dashicons-external" aria-hidden="true"></span></a>
                        </div>
                </div>

                <?php settings_errors( 'sanirma' ); ?>

                <div class="snr-layout">
                        <nav class="snr-nav">
                                <a class="snr-nav__item <?php echo 'home' === $current ? 'is-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=sanirma' ) ); ?>">
                                        <span class="dashicons dashicons-dashboard"></span> پیشخوان
                                </a>
                                <?php foreach ( $schema as $key => $tab ) : ?>
                                        <a class="snr-nav__item <?php echo $current === $key ? 'is-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=sanirma&tab=' . $key ) ); ?>">
                                                <span class="dashicons <?php echo esc_attr( $tab['icon'] ); ?>"></span> <?php echo esc_html( $tab['label'] ); ?>
                                        </a>
                                <?php endforeach; ?>
                                <a class="snr-nav__item" href="<?php echo esc_url( admin_url( 'admin.php?page=sanirma-tools' ) ); ?>">
                                        <span class="dashicons dashicons-admin-tools"></span> ابزارها و دمو
                                </a>
                        </nav>

                        <div class="snr-content">
                                <?php if ( 'home' === $current ) : ?>
                                        <?php sanirma_dashboard_overview(); ?>
                                <?php else : ?>
                                        <form method="post" class="snr-form" id="snr-form">
                                                <?php wp_nonce_field( 'sanirma_save', 'sanirma_nonce' ); ?>

                                                <div class="snr-content__head">
                                                        <div>
                                                                <h2><?php echo esc_html( $schema[ $current ]['label'] ); ?></h2>
                                                                <span class="snr-content__hint">تغییرات پس از ذخیره بلافاصله روی سایت اعمال می‌شوند.</span>
                                                        </div>
                                                        <div class="snr-content__actions">
                                                                <span class="snr-dirty" hidden><span class="snr-dot" aria-hidden="true"></span> تغییرات ذخیره‌نشده</span>
                                                                <button type="submit" class="snr-btn"><span class="dashicons dashicons-saved" aria-hidden="true"></span> ذخیره تغییرات</button>
                                                        </div>
                                                </div>

                                                <?php foreach ( $schema[ $current ]['panels'] as $panel_index => $panel ) : ?>
                                                        <div class="snr-panel" data-panel="<?php echo esc_attr( $panel_index ); ?>">
                                                                <button type="button" class="snr-panel__head">
                                                                        <h3><?php echo esc_html( $panel['title'] ); ?></h3>
                                                                        <?php if ( ! empty( $panel['desc'] ) ) : ?>
                                                                                <span class="snr-panel__desc"><?php echo esc_html( $panel['desc'] ); ?></span>
                                                                        <?php endif; ?>
                                                                        <span class="snr-panel__chev dashicons dashicons-arrow-up-alt2"></span>
                                                                </button>
                                                                <div class="snr-panel__body">
                                                                        <?php
                                                                        foreach ( $panel['fields'] as $key => $field ) {
                                                                                $value = isset( $options[ $key ] ) ? $options[ $key ] : '';
                                                                                sanirma_render_field( $key, $field, $value );
                                                                        }
                                                                        ?>
                                                                </div>
                                                        </div>
                                                <?php endforeach; ?>

                                                <div class="snr-sticky-save">
                                                        <span class="snr-sticky-save__text">تنظیمات «<?php echo esc_html( $schema[ $current ]['label'] ); ?>»</span>
                                                        <button type="submit" class="snr-btn"><span class="dashicons dashicons-saved" aria-hidden="true"></span> ذخیره تغییرات</button>
                                                </div>
                                        </form>
                                <?php endif; ?>
                        </div>
                </div>
        </div>
        <?php
}

/**
 * Overview screen.
 *
 * @return void
 */
function sanirma_dashboard_overview() {
        /*
         * Phase B (v6.0.0): products are WooCommerce 'product' posts now —
         * the legacy sanirma_product CPT was removed. When WC is inactive we
         * show a dash instead of a broken count.
         */
        $product_count = '—';
        if ( function_exists( 'sanirma_wc_active' ) && sanirma_wc_active() ) {
                $product_counts = wp_count_posts( 'product' );
                $product_count  = isset( $product_counts->publish ) ? $product_counts->publish : 0;
        }
        $counts = array(
                'پکیج‌ها'    => array( isset( wp_count_posts( 'sanirma_package' )->publish ) ? wp_count_posts( 'sanirma_package' )->publish : 0, 'edit.php?post_type=sanirma_package', 'dashicons-superhero' ),
                'پروژه‌ها'   => array( isset( wp_count_posts( 'sanirma_project' )->publish ) ? wp_count_posts( 'sanirma_project' )->publish : 0, 'edit.php?post_type=sanirma_project', 'dashicons-portfolio' ),
                'محصولات'    => array( $product_count, 'edit.php?post_type=product', 'dashicons-cart' ),
                'خدمات'      => array( isset( wp_count_posts( 'sanirma_service' )->publish ) ? wp_count_posts( 'sanirma_service' )->publish : 0, 'edit.php?post_type=sanirma_service', 'dashicons-hammer' ),
                'مقالات'     => array( isset( wp_count_posts( 'post' )->publish ) ? wp_count_posts( 'post' )->publish : 0, 'edit.php', 'dashicons-admin-post' ),
                'درخواست‌ها' => array( isset( wp_count_posts( 'sanirma_lead' )->publish ) ? wp_count_posts( 'sanirma_lead' )->publish : 0, 'edit.php?post_type=sanirma_lead', 'dashicons-email-alt' ),
        );

        $checks = sanirma_health_checks();
        ?>
        <div class="snr-cards">
                <?php foreach ( $counts as $label => $data ) : ?>
                        <a class="snr-card" href="<?php echo esc_url( admin_url( $data[1] ) ); ?>">
                                <span class="snr-card__icon"><span class="dashicons <?php echo esc_attr( $data[2] ); ?>"></span></span>
                                <span class="snr-card__num"><?php echo esc_html( number_format_i18n( (int) $data[0] ) ); ?></span>
                                <span class="snr-card__label"><?php echo esc_html( $label ); ?></span>
                        </a>
                <?php endforeach; ?>
        </div>

        <div class="snr-grid2">
                <div class="snr-panel">
                        <div class="snr-panel__head snr-panel__head--static"><h3>وضعیت قالب</h3></div>
                        <div class="snr-panel__body">
                                <ul class="snr-health">
                                        <?php foreach ( $checks as $check ) : ?>
                                                <li class="snr-health__item is-<?php echo esc_attr( $check['status'] ); ?>">
                                                        <span class="dashicons <?php echo 'ok' === $check['status'] ? 'dashicons-yes-alt' : ( 'warn' === $check['status'] ? 'dashicons-warning' : 'dashicons-dismiss' ); ?>"></span>
                                                        <span class="snr-health__text">
                                                                <strong><?php echo esc_html( $check['title'] ); ?></strong>
                                                                <em><?php echo wp_kses_post( $check['desc'] ); ?></em>
                                                        </span>
                                                        <?php if ( ! empty( $check['action'] ) ) : ?>
                                                                <a class="snr-btn snr-btn--ghost" style="padding:5px 12px;font-size:12px" href="<?php echo esc_url( $check['action'][1] ); ?>"><?php echo esc_html( $check['action'][0] ); ?></a>
                                                        <?php endif; ?>
                                                </li>
                                        <?php endforeach; ?>
                                </ul>
                        </div>
                </div>

                <div class="snr-panel">
                        <div class="snr-panel__head snr-panel__head--static"><h3>آخرین درخواست‌های مشاوره</h3></div>
                        <div class="snr-panel__body">
                                <?php
                                $leads = get_posts( array( 'post_type' => 'sanirma_lead', 'posts_per_page' => 6 ) );
                                if ( ! $leads ) {
                                        echo '<p class="snr-empty">هنوز درخواستی ثبت نشده است.</p>';
                                } else {
                                        echo '<table class="snr-table"><thead><tr><th>نام و تماس</th><th>تاریخ</th><th></th></tr></thead><tbody>';
                                        foreach ( $leads as $lead ) {
                                                echo '<tr><td>' . esc_html( $lead->post_title ) . '</td><td>' . esc_html( get_the_date( 'Y/m/d H:i', $lead ) ) . '</td>';
                                                echo '<td><a class="snr-btn snr-btn--ghost" style="padding:5px 12px;font-size:12px" href="' . esc_url( get_edit_post_link( $lead->ID ) ) . '">مشاهده</a></td></tr>';
                                        }
                                        echo '</tbody></table>';
                                        echo '<p><a class="snr-btn snr-btn--ghost" href="' . esc_url( admin_url( 'edit.php?post_type=sanirma_lead' ) ) . '">همه درخواست‌ها</a> ';
                                        echo '<a class="snr-btn snr-btn--ghost" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=sanirma_export_leads' ), 'sanirma_leads' ) ) . '">خروجی CSV</a></p>';
                                }
                                ?>
                        </div>
                </div>
        </div>

        <div class="snr-panel">
                <div class="snr-panel__head snr-panel__head--static"><h3>دسترسی سریع</h3></div>
                <div class="snr-panel__body snr-quick">
                        <?php
                        $quick = array(
                                array( 'dashicons-art', 'رنگ‌ها و پالت', 'پالت آماده، رنگ برند، گردی گوشه‌ها و سایه', admin_url( 'admin.php?page=sanirma&tab=colors' ) ),
                                array( 'dashicons-editor-textcolor', 'فونت و تایپوگرافی', 'فونت‌های همراه قالب، اندازه و ارتفاع خط', admin_url( 'admin.php?page=sanirma&tab=typography' ) ),
                                array( 'dashicons-format-image', 'هیرو صفحه اصلی', 'عنوان، تصویر، دکمه‌ها و آمار', admin_url( 'admin.php?page=sanirma&tab=hero' ) ),
                                array( 'dashicons-layout', 'چیدمان بخش‌ها', 'ترتیب و روشن/خاموش کردن بخش‌ها', admin_url( 'admin.php?page=sanirma&tab=sections' ) ),
                                array( 'dashicons-admin-page', 'صفحات داخلی', 'سربرگ آرشیوها، تماس، ۴۰۴ و جستجو', admin_url( 'admin.php?page=sanirma&tab=pages' ) ),
                                array( 'dashicons-database-import', 'محتوای نمونه', 'ساخت پکیج‌ها، پروژه‌ها، صفحات و منو', admin_url( 'admin.php?page=sanirma-tools' ) ),
                                array( 'dashicons-menu', 'مدیریت منوها', 'ویرایش منوی اصلی و فوتر', admin_url( 'nav-menus.php' ) ),
                                array( 'dashicons-admin-appearance', 'ابزارک‌ها', 'ستون کناری وبلاگ و فوتر', admin_url( 'widgets.php' ) ),
                        );
                        foreach ( $quick as $item ) :
                                ?>
                                <a class="snr-quick__item" href="<?php echo esc_url( $item[3] ); ?>">
                                        <span class="dashicons <?php echo esc_attr( $item[0] ); ?>"></span>
                                        <strong><?php echo esc_html( $item[1] ); ?></strong>
                                        <em><?php echo esc_html( $item[2] ); ?></em>
                                </a>
                        <?php endforeach; ?>
                </div>
        </div>
        <?php
}

/**
 * Health checks shown on the dashboard.
 *
 * @return array
 */
function sanirma_health_checks() {
        $checks = array();

        $front = (int) get_option( 'page_on_front' );
        $checks[] = array(
                'title'  => 'صفحه اصلی',
                'status' => ( 'page' === get_option( 'show_on_front' ) && $front ) ? 'ok' : 'warn',
                'desc'   => ( 'page' === get_option( 'show_on_front' ) && $front ) ? 'صفحه اصلی روی قالب سانیرما تنظیم شده است.' : 'صفحه اصلی ثابت تنظیم نشده؛ از ابزارها محتوای نمونه را درون‌ریزی کنید.',
                'action' => ( 'page' === get_option( 'show_on_front' ) && $front ) ? null : array( 'تنظیم', admin_url( 'options-reading.php' ) ),
        );

        $has_menu = has_nav_menu( 'primary' );
        $checks[] = array(
                'title'  => 'منوی اصلی',
                'status' => $has_menu ? 'ok' : 'warn',
                'desc'   => $has_menu ? 'منوی اصلی به جایگاه هدر متصل است.' : 'هیچ منویی به جایگاه «منوی اصلی» متصل نیست؛ فعلاً منوی پیش‌فرض نمایش داده می‌شود.',
                'action' => $has_menu ? null : array( 'ساخت منو', admin_url( 'nav-menus.php' ) ),
        );

        $permalink = get_option( 'permalink_structure' );
        $checks[] = array(
                'title'  => 'پیوندهای یکتا',
                'status' => $permalink ? 'ok' : 'error',
                'desc'   => $permalink ? 'ساختار پیوند یکتا مناسب است.' : 'ساختار «ساده» انتخاب شده؛ آرشیوهای قالب بدون پیوند یکتا کار نمی‌کنند.',
                'action' => $permalink ? null : array( 'اصلاح', admin_url( 'options-permalink.php' ) ),
        );

        $packages = (int) wp_count_posts( 'sanirma_package' )->publish;
        $checks[] = array(
                'title'  => 'محتوای اولیه',
                'status' => $packages ? 'ok' : 'warn',
                'desc'   => $packages ? 'محتوای پکیج‌ها موجود است.' : 'هنوز محتوایی ثبت نشده؛ می‌توانید محتوای نمونه را درون‌ریزی کنید.',
                'action' => $packages ? null : array( 'درون‌ریزی', admin_url( 'admin.php?page=sanirma-tools' ) ),
        );

        $fonts_ok = file_exists( SANIRMA_DIR . '/assets/fonts/Vazirmatn-Regular.woff2' );
        $checks[] = array(
                'title'  => 'فونت‌ها',
                'status' => $fonts_ok ? 'ok' : 'error',
                'desc'   => $fonts_ok ? 'فونت‌های وزیرمتن و لاله‌زار به‌صورت محلی روی سرور شما بارگذاری می‌شوند.' : 'فایل فونت‌ها در پوشه assets/fonts پیدا نشد.',
        );

        $uploads = wp_upload_dir();
        $checks[] = array(
                'title'  => 'پوشه بارگذاری',
                'status' => ( ! $uploads['error'] && wp_is_writable( $uploads['basedir'] ) ) ? 'ok' : 'warn',
                'desc'   => ( ! $uploads['error'] && wp_is_writable( $uploads['basedir'] ) ) ? 'امکان آپلود تصاویر وجود دارد.' : 'پوشه uploads قابل نوشتن نیست؛ درون‌ریزی تصاویر ممکن نیست.',
        );

        return $checks;
}

/**
 * CSV export of the stored leads.
 *
 * @return void
 */
function sanirma_export_leads() {
        if ( ! current_user_can( 'manage_options' ) || ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'sanirma_leads' ) ) {
                wp_die( 'دسترسی مجاز نیست.' );
        }
        /* exported in batches so a large inbox can never exhaust the memory limit */
        $batch = 500;
        $page  = 1;
        $leads = get_posts( array( 'post_type' => 'sanirma_lead', 'posts_per_page' => $batch, 'paged' => $page ) );

        header( 'Content-Type: text/csv; charset=utf-8' );
        header( 'Content-Disposition: attachment; filename=sanirma-leads.csv' );
        echo "\xEF\xBB\xBF"; // UTF-8 BOM for Excel.
        $out = fopen( 'php://output', 'w' );
        fputcsv( $out, array( 'عنوان', 'تلفن', 'نوع درخواست', 'وضعیت', 'تاریخ', 'متن' ) );
        while ( $leads ) {
                foreach ( $leads as $lead ) {
                        fputcsv(
                                $out,
                                array(
                                        $lead->post_title,
                                        sanirma_meta( 'lead_phone', $lead->ID ),
                                        function_exists( 'sanirma_lead_kind_label' ) ? sanirma_lead_kind_label( $lead->ID ) : '',
                                        function_exists( 'sanirma_lead_status' ) ? sanirma_lead_status( $lead->ID ) : '',
                                        get_the_date( 'Y-m-d H:i', $lead ),
                                        wp_strip_all_tags( $lead->post_content ),
                                )
                        );
                }
                if ( count( $leads ) < $batch ) {
                        break;
                }
                $page++;
                $leads = get_posts( array( 'post_type' => 'sanirma_lead', 'posts_per_page' => $batch, 'paged' => $page ) );
        }
        fclose( $out ); // phpcs:ignore
        exit;
}
add_action( 'admin_post_sanirma_export_leads', 'sanirma_export_leads' );
