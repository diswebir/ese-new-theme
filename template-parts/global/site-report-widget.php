<?php
/**
 * Floating Site Bug / Improvement Report Button & Modal.
 *
 * Fixed bottom-left compact red warning icon button that opens an accessible RTL modal
 * allowing any visitor or customer to submit bug reports or improvement suggestions
 * directly to the `es_site_report` WP Admin post type.
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

$esReportUserName    = '';
$esReportUserContact = '';
if (function_exists('is_user_logged_in') && is_user_logged_in() && function_exists('wp_get_current_user')) {
    $esCurrUser = wp_get_current_user();
    if ($esCurrUser && $esCurrUser->ID > 0) {
        $esReportUserName    = (string) $esCurrUser->display_name;
        $esReportUserContact = (string) $esCurrUser->user_email;
    }
}

$esReportNonceAction = class_exists('\ErfanSanat\Theme\PostTypes\SiteReports')
    ? \ErfanSanat\Theme\PostTypes\SiteReports::NONCE_ACTION
    : 'es_site_report_submit';
$esReportNonceField = class_exists('\ErfanSanat\Theme\PostTypes\SiteReports')
    ? \ErfanSanat\Theme\PostTypes\SiteReports::NONCE_FIELD
    : 'es_site_report_nonce';
$esReportHpField = class_exists('\ErfanSanat\Theme\PostTypes\SiteReports')
    ? \ErfanSanat\Theme\PostTypes\SiteReports::HONEYPOT_FIELD
    : 'es_report_hp_url';
?>
<button
    type="button"
    id="ese-site-report-fab"
    data-site-report-open="true"
    aria-label="<?php esc_attr_e('گزارش خطا یا پیشنهاد بهبود سایت', 'erfansanat'); ?>"
    aria-haspopup="dialog"
    aria-controls="ese-site-report-modal"
    title="<?php esc_attr_e('گزارش خطا یا پیشنهاد بهبود سایت', 'erfansanat'); ?>"
>
    <span class="ese-sr-fab-icon" aria-hidden="true">
        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
            <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"></path>
            <path d="M12 9v4"></path>
            <path d="M12 17h.01"></path>
        </svg>
    </span>
    <span class="ese-sr-fab-tooltip"><?php esc_html_e('گزارش خطا / بهبود', 'erfansanat'); ?></span>
</button>

<div
    id="ese-site-report-modal"
    role="dialog"
    aria-modal="true"
    aria-labelledby="ese-site-report-title"
    aria-hidden="true"
    hidden
>
    <div class="ese-sr-backdrop" data-site-report-close="true"></div>
    <div class="ese-sr-dialog" dir="rtl">
        <div class="ese-sr-mobile-handle" aria-hidden="true"></div>
        <div class="ese-sr-header">
            <div class="ese-sr-header-brand">
                <span class="ese-sr-header-icon" aria-hidden="true">
                    <svg xmlns="http://www.w3.org/2000/svg" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"></path>
                        <path d="M12 9v4"></path>
                        <path d="M12 17h.01"></path>
                    </svg>
                </span>
                <div class="ese-sr-header-text">
                    <h2 id="ese-site-report-title" class="ese-sr-title"><?php esc_html_e('گزارش خطا یا پیشنهاد بهبود سایت', 'erfansanat'); ?></h2>
                    <p class="ese-sr-subtitle"><?php esc_html_e('موردی که مشاهده کردید را بنویسید تا سریع‌تر برطرف یا بهبود دهیم.', 'erfansanat'); ?></p>
                </div>
            </div>
            <button type="button" class="ese-sr-close" data-site-report-close="true" aria-label="<?php esc_attr_e('بستن پنجره', 'erfansanat'); ?>">
                <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M18 6 6 18"></path>
                    <path d="m6 6 12 12"></path>
                </svg>
            </button>
        </div>

        <form id="ese-site-report-form" class="ese-sr-form" novalidate>
            <?php wp_nonce_field($esReportNonceAction, $esReportNonceField); ?>
            <input type="hidden" name="action" value="es_submit_site_report" />
            <input type="hidden" name="report_type" value="bug" />
            <input type="hidden" name="report_page_url" id="ese-sr-page-url-input" value="" />
            <input type="hidden" name="report_page_title" id="ese-sr-page-title-input" value="" />
            <input type="hidden" name="report_viewport" id="ese-sr-viewport-input" value="" />
            <div class="ese-sr-hp" aria-hidden="true">
                <label for="ese-sr-hp-input">Website</label>
                <input type="text" id="ese-sr-hp-input" name="<?php echo esc_attr($esReportHpField); ?>" tabindex="-1" autocomplete="off" value="" />
            </div>

            <div class="ese-sr-group">
                <label for="ese-sr-subject" class="ese-sr-label">
                    <?php esc_html_e('موضوع کوتاه', 'erfansanat'); ?>
                    <span class="ese-sr-optional"><?php esc_html_e('(اختیاری)', 'erfansanat'); ?></span>
                </label>
                <input
                    type="text"
                    id="ese-sr-subject"
                    name="report_subject"
                    maxlength="120"
                    placeholder="<?php esc_attr_e('مثلاً: دکمه سبد خرید در موبایل باز نمی‌شود', 'erfansanat'); ?>"
                />
            </div>

            <div class="ese-sr-group">
                <label for="ese-sr-message" class="ese-sr-label">
                    <?php esc_html_e('توضیحات خطا یا پیشنهاد شما', 'erfansanat'); ?>
                    <span class="ese-sr-req">*</span>
                </label>
                <textarea
                    id="ese-sr-message"
                    name="report_message"
                    rows="4"
                    required
                    maxlength="3000"
                    placeholder="<?php esc_attr_e('لطفاً توضیح دهید دقیقاً چه خطایی دیدید یا چه پیشنهادی برای بهبود این بخش دارید...', 'erfansanat'); ?>"
                ></textarea>
            </div>

            <div class="ese-sr-row-2">
                <div class="ese-sr-group">
                    <label for="ese-sr-name" class="ese-sr-label">
                        <?php esc_html_e('نام شما', 'erfansanat'); ?>
                        <span class="ese-sr-optional"><?php esc_html_e('(اختیاری)', 'erfansanat'); ?></span>
                    </label>
                    <input
                        type="text"
                        id="ese-sr-name"
                        name="reporter_name"
                        maxlength="100"
                        value="<?php echo esc_attr($esReportUserName); ?>"
                        placeholder="<?php esc_attr_e('نام و نام خانوادگی', 'erfansanat'); ?>"
                    />
                </div>
                <div class="ese-sr-group">
                    <label for="ese-sr-contact" class="ese-sr-label">
                        <?php esc_html_e('شماره تماس یا ایمیل', 'erfansanat'); ?>
                        <span class="ese-sr-optional"><?php esc_html_e('(اختیاری)', 'erfansanat'); ?></span>
                    </label>
                    <input
                        type="text"
                        id="ese-sr-contact"
                        name="reporter_contact"
                        maxlength="120"
                        dir="ltr"
                        value="<?php echo esc_attr($esReportUserContact); ?>"
                        placeholder="<?php esc_attr_e('0912... / email@...', 'erfansanat'); ?>"
                    />
                </div>
            </div>

            <div id="ese-sr-feedback" class="ese-sr-feedback" role="status" aria-live="polite" hidden></div>

            <div class="ese-sr-actions">
                <button type="submit" id="ese-sr-submit-btn" class="ese-sr-submit">
                    <span class="ese-sr-submit-label"><?php esc_html_e('ارسال گزارش', 'erfansanat'); ?></span>
                </button>
                <button type="button" class="ese-sr-cancel" data-site-report-close="true">
                    <?php esc_html_e('انصراف', 'erfansanat'); ?>
                </button>
            </div>
        </form>
    </div>
</div>
