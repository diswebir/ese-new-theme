<?php
/**
 * Tools page: demo import, export/import of settings, reset, diagnostics.
 *
 * @package Sanirma
 */

defined( 'ABSPATH' ) || exit;

/**
 * Tools screen.
 *
 * @return void
 */
function sanirma_tools_page() {
        $notice = '';
        $error  = '';

        if ( isset( $_POST['sanirma_tools_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sanirma_tools_nonce'] ) ), 'sanirma_tools' ) && current_user_can( 'manage_options' ) ) {

                if ( isset( $_POST['sanirma_import_demo'] ) || isset( $_POST['sanirma_import_demo_nomedia'] ) || isset( $_POST['sanirma_import_demo_reset'] ) ) {
                        $with_images = ! isset( $_POST['sanirma_import_demo_nomedia'] );
                        $reset       = isset( $_POST['sanirma_import_demo_reset'] );
                        $report      = sanirma_import_demo_content( $with_images, $reset );
                        $parts       = array();
                        foreach ( $report as $label => $count ) {
                                $parts[] = $label . ': ' . number_format_i18n( (int) $count );
                        }
                        $notice = ( $reset ? 'درون‌ریزی با بازنشانی انجام شد — ' : 'درون‌ریزی انجام شد (منو، ابزارک‌ها و تنظیمات سفارشی شما دست‌نخورده ماند) — ' ) . implode( '، ', $parts );
                }

                if ( isset( $_POST['sanirma_pages_only'] ) ) {
                        $created = sanirma_create_pages( false );
                        flush_rewrite_rules();
                        $notice  = $created ? 'صفحات، منو و تنظیمات نمایش ساخته شد.' : 'صفحات از قبل موجود بودند؛ چیزی ساخته نشد.';
                }

                if ( isset( $_POST['sanirma_import_missing'] ) ) {
                        $created = sanirma_migrate_missing_pages();
                        flush_rewrite_rules();
                        $notice  = $created ? 'برگه‌های ناموجود ساخته شد (' . number_format_i18n( count( $created ) ) . ' برگه).' : 'همهٔ برگه‌های قالب از قبل موجود بودند؛ چیزی ساخته نشد.';
                }

                /* One-shot: create ONLY the loan page (تسهیلات) and make sure it
                   is reachable from the primary menu. Used by installs that
                   already have every other theme page but not the new one. */
                if ( isset( $_POST['sanirma_create_loan'] ) ) {
                        $created = sanirma_migrate_missing_pages( array( 'loan' ) );
                        $menu    = function_exists( 'sanirma_add_loan_to_menu' ) ? sanirma_add_loan_to_menu() : false;
                        flush_rewrite_rules();
                        $parts = array();
                        if ( $created ) {
                                $parts[] = 'برگهٔ «وام نیروگاه خورشیدی» ساخته شد.';
                        } else {
                                $parts[] = 'برگهٔ «وام نیروگاه خورشیدی» از قبل موجود بود.';
                        }
                        if ( $menu ) {
                                $parts[] = 'لینک آن به منوی اصلی اضافه شد.';
                        } elseif ( false === $menu ) {
                                $parts[] = 'منوی اصلی در دسترس نبود.';
                        } else {
                                $parts[] = 'لینک آن از قبل در منوی اصلی بود.';
                        }
                        $notice = implode( ' ', $parts );
                }

                if ( isset( $_POST['sanirma_reset'] ) ) {
                        delete_option( SANIRMA_OPTION_KEY );
                        sanirma_options_flush_cache();
                        $notice = 'تنظیمات قالب به حالت پیش‌فرض بازگشت.';
                }

                if ( isset( $_POST['sanirma_flush'] ) ) {
                        flush_rewrite_rules();
                        $notice = 'پیوندهای یکتا بازنویسی شد.';
                }

                if ( isset( $_POST['sanirma_import_json'] ) ) {
                        $json    = isset( $_POST['sanirma_json'] ) ? wp_unslash( $_POST['sanirma_json'] ) : ''; // phpcs:ignore
                        $decoded = json_decode( $json, true );
                        if ( is_array( $decoded ) ) {
                                $clean = array_intersect_key( $decoded, sanirma_default_options() );
                                update_option( SANIRMA_OPTION_KEY, array_merge( sanirma_default_options(), $clean ) );
                                sanirma_options_flush_cache();
                                $notice = 'تنظیمات وارد شد (' . number_format_i18n( count( $clean ) ) . ' مورد).';
                        } else {
                                $error = 'فایل JSON معتبر نیست.';
                        }
                }
        }

        $export = wp_json_encode( get_option( SANIRMA_OPTION_KEY, array() ), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT );
        ?>
        <div class="wrap snr-wrap" dir="rtl">
                <div class="snr-topbar">
                        <div class="snr-topbar__brand">
                                <span class="snr-topbar__logo"><?php sanirma_icon( 'wrench', 'snr-svg' ); ?></span>
                                <div>
                                        <h1>ابزارها و مدیریت داده</h1>
                                        <p>درون‌ریزی محتوای نمونه، پشتیبان‌گیری از تنظیمات، بازنشانی و عیب‌یابی</p>
                                </div>
                        </div>
                        <div class="snr-topbar__actions">
                                <a class="snr-btn snr-btn--ghost" href="<?php echo esc_url( admin_url( 'admin.php?page=sanirma' ) ); ?>">بازگشت به پیشخوان</a>
                        </div>
                </div>

                <?php if ( $notice ) : ?>
                        <div class="notice notice-success"><p><?php echo esc_html( $notice ); ?></p></div>
                <?php endif; ?>
                <?php if ( $error ) : ?>
                        <div class="notice notice-error"><p><?php echo esc_html( $error ); ?></p></div>
                <?php endif; ?>

                <form method="post">
                        <?php wp_nonce_field( 'sanirma_tools', 'sanirma_tools_nonce' ); ?>

                        <div class="snr-panel">
                                <div class="snr-panel__head snr-panel__head--static"><h3>محتوای نمونه</h3></div>
                                <div class="snr-panel__body">
                                        <p style="line-height:2">با یک کلیک، پکیج‌ها، پروژه‌ها، محصولات، خدمات، مقالات، پرسش‌های متداول، صفحات اصلی و منوی سایت ساخته می‌شود.
                                        تصاویر نمونه نیز در کتابخانه رسانه شما دانلود می‌شوند تا سایت به هیچ سرور خارجی وابسته نباشد.</p>
                                        <p style="display:flex;gap:10px;flex-wrap:wrap">
                                                <button type="submit" name="sanirma_import_demo" class="snr-btn"><span class="dashicons dashicons-database-import" aria-hidden="true"></span> درون‌ریزی کامل (با تصاویر)</button>
                                                <button type="submit" name="sanirma_import_demo_nomedia" class="snr-btn snr-btn--ghost">درون‌ریزی بدون تصاویر (سریع)</button>
                                                <button type="submit" name="sanirma_import_demo_reset" class="snr-btn snr-btn--danger"
                                                        onclick="return confirm('منو، ابزارک‌ها و متن‌های سفارشی شما با نسخه دمو جایگزین می‌شود. ادامه می‌دهید؟');">
                                                        درون‌ریزی با بازنشانی کامل</button>
                                                <button type="submit" name="sanirma_pages_only" class="snr-btn snr-btn--ghost">فقط ساخت صفحات و منو</button>
                                                <?php $missing = function_exists( 'sanirma_missing_theme_pages' ) ? sanirma_missing_theme_pages() : array(); ?>
                                                <?php if ( $missing ) : ?>
                                                        <button type="submit" name="sanirma_import_missing" class="snr-btn">ساخت برگه‌های ناموجود (<?php echo esc_html( number_format_i18n( count( $missing ) ) ); ?>)</button>
                                                <?php endif; ?>
                                        </p>
                                        <?php if ( $missing ) : ?>
                                                <p class="snr-hint">این برگه‌ها در نسخهٔ جدید قالب اضافه شده‌اند ولی در سایت شما ساخته نشده‌اند: <?php echo esc_html( implode( '، ', wp_list_pluck( $missing, 'title' ) ) ); ?> — محتوای موجود شما دست‌نخورده می‌ماند.</p>
                                        <?php endif; ?>
                                        <p class="snr-hint">اگر هاست شما به اینترنت دسترسی ندارد، گزینه «بدون تصاویر» را انتخاب کنید و تصاویر را دستی آپلود کنید.</p>
                                </div>
                        </div>

                        <?php
                        $loan_missing = function_exists( 'sanirma_missing_theme_pages' ) ? sanirma_missing_theme_pages( array( 'loan' ) ) : array();
                        if ( $loan_missing ) :
                                ?>
                                <div class="snr-panel">
                                        <div class="snr-panel__head snr-panel__head--static"><h3>برگهٔ تسهیلات (وام نیروگاه خورشیدی)</h3></div>
                                        <div class="snr-panel__body">
                                                <p style="line-height:2">برگهٔ «دریافت وام نیروگاه خورشیدی خانگی» در این نسخهٔ قالب اضافه شده است ولی در سایت شما ساخته نشده.
                                                با یک کلیک ساخته می‌شود، قالب اختصاصی خود را می‌گیرد و لینکش به منوی اصلی (هدر و منوی موبایل) اضافه می‌شود.
                                                محتوای فعلی منو و برگه‌های شما دست‌نخورده می‌ماند.</p>
                                                <p><button type="submit" name="sanirma_create_loan" class="snr-btn"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span> ساخت برگهٔ تسهیلات و افزودن به منو</button></p>
                                        </div>
                                </div>
                        <?php endif; ?>

                        <div class="snr-panel">
                                <div class="snr-panel__head snr-panel__head--static"><h3>پشتیبان تنظیمات</h3></div>
                                <div class="snr-panel__body">
                                        <p>کد زیر شامل تمام تنظیمات فعلی قالب است؛ آن را ذخیره کنید یا برای بازیابی، JSON دیگری را جایگزین کرده و دکمه ورود را بزنید.</p>
                                        <textarea name="sanirma_json" rows="10" class="snr-code" style="width:100%"><?php echo esc_textarea( $export ); ?></textarea>
                                        <p><button type="submit" name="sanirma_import_json" class="snr-btn snr-btn--ghost">ورود تنظیمات از JSON</button></p>
                                </div>
                        </div>

                        <div class="snr-panel">
                                <div class="snr-panel__head snr-panel__head--static"><h3>عیب‌یابی</h3></div>
                                <div class="snr-panel__body">
                                        <table class="snr-table">
                                                <tbody>
                                                        <tr><th>نسخه قالب</th><td><?php echo esc_html( SANIRMA_VERSION ); ?></td></tr>
                                                        <tr><th>نسخه وردپرس</th><td><?php echo esc_html( get_bloginfo( 'version' ) ); ?></td></tr>
                                                        <tr><th>نسخه PHP</th><td><?php echo esc_html( PHP_VERSION ); ?></td></tr>
                                                        <tr><th>حافظه مجاز</th><td><?php echo esc_html( ini_get( 'memory_limit' ) ); ?></td></tr>
                                                        <tr><th>حداکثر حجم آپلود</th><td><?php echo esc_html( size_format( wp_max_upload_size() ) ); ?></td></tr>
                                                        <tr><th>پیوند یکتا</th><td><?php echo esc_html( get_option( 'permalink_structure' ) ? get_option( 'permalink_structure' ) : 'ساده (توصیه نمی‌شود)' ); ?></td></tr>
                                                        <tr><th>تصاویر درون‌ریزی‌شده</th><td><?php echo esc_html( number_format_i18n( count( (array) get_option( 'sanirma_media_map', array() ) ) ) ); ?></td></tr>
                                                        <tr><th>فونت‌های محلی</th><td><?php echo file_exists( SANIRMA_DIR . '/assets/fonts/Vazirmatn-Regular.woff2' ) ? 'نصب شده ✓' : 'یافت نشد ✗'; ?></td></tr>
                                                </tbody>
                                        </table>
                                        <p style="margin-top:14px"><button type="submit" name="sanirma_flush" class="snr-btn snr-btn--ghost">بازنویسی پیوندهای یکتا</button></p>
                                </div>
                        </div>

                        <div class="snr-panel snr-panel--danger">
                                <div class="snr-panel__head snr-panel__head--static"><h3>بازنشانی</h3></div>
                                <div class="snr-panel__body">
                                        <p>همه تنظیمات قالب حذف و مقادیر پیش‌فرض جایگزین می‌شود. محتوای سایت (پکیج‌ها، مقالات و…) حذف نمی‌شود.</p>
                                        <button type="submit" name="sanirma_reset" class="snr-btn snr-btn--danger" onclick="return confirm('مطمئن هستید؟ همه تنظیمات قالب پاک می‌شود.')">بازنشانی تنظیمات قالب</button>
                                </div>
                        </div>
                </form>
        </div>
        <?php
}

/**
 * Nudge the admin to import demo content on a fresh install.
 *
 * @return void
 */
function sanirma_setup_notice() {
        if ( ! current_user_can( 'manage_options' ) ) {
                return;
        }
        $screen = get_current_screen();
        if ( $screen && false !== strpos( (string) $screen->id, 'sanirma-tools' ) ) {
                return;
        }
        if ( get_option( 'sanirma_setup_dismissed' ) ) {
                return;
        }
        if ( (int) wp_count_posts( 'sanirma_package' )->publish > 0 ) {
                return;
        }
        ?>
        <div class="notice notice-info is-dismissible">
                <p>
                        <strong>قالب سانیرما فعال شد.</strong>
                        برای ساخت صفحات، منو و محتوای نمونه، به
                        <a href="<?php echo esc_url( admin_url( 'admin.php?page=sanirma-tools' ) ); ?>">ابزارهای قالب</a>
                        بروید و «درون‌ریزی محتوای نمونه» را بزنید.
                </p>
        </div>
        <?php
}
add_action( 'admin_notices', 'sanirma_setup_notice' );
