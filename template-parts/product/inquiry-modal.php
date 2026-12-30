<?php
/**
 * Two-Step Authenticated Product Inquiry Modal Template Part.
 *
 * Rendered on single product pages for logged-in users when clicking
 * the "استعلام قیمت و مشاوره رسمی" CTA.
 *
 * @package ErfanSanat\Theme
 */

defined('ABSPATH') || exit;

$productId    = get_the_ID();
$productTitle = $productId ? get_the_title($productId) : __('محصول عرفان صنعت', 'erfansanat');
$pageUrl      = $productId ? (string) get_permalink($productId) : home_url(sanitize_text_field(wp_unslash($_SERVER['REQUEST_URI'] ?? '/')));

$currentUser  = wp_get_current_user();
$prefillName  = '';
$prefillPhone = '';
$prefillCity  = '';
$prefillOrg   = '';

if ($currentUser instanceof WP_User && $currentUser->ID > 0) {
    $fullName    = trim($currentUser->first_name . ' ' . $currentUser->last_name);
    $prefillName = $fullName !== '' ? $fullName : (string) $currentUser->display_name;
    $prefillPhone = (string) get_user_meta($currentUser->ID, 'billing_phone', true);
    if ($prefillPhone === '') {
        $prefillPhone = (string) get_user_meta($currentUser->ID, 'digits_phone_no', true);
    }
    $prefillCity = (string) get_user_meta($currentUser->ID, 'billing_city', true);
    $prefillOrg  = (string) get_user_meta($currentUser->ID, 'billing_company', true);
}
?>

<div
    id="ese-prod-inquiry-modal"
    data-inquiry-modal="true"
    aria-hidden="true"
    class="es-inquiry-modal hidden"
>
    <div data-inquiry-modal-backdrop="true" class="es-inquiry-backdrop"></div>

    <div
        role="dialog"
        aria-modal="true"
        aria-labelledby="ese-inquiry-modal-title"
        class="es-inquiry-dialog"
    >
        <!-- Top Header Strip -->
        <div class="es-inquiry-head">
            <div class="es-inquiry-head-top">
                <span class="es-inquiry-badge">
                    <span class="es-inquiry-badge-dot" aria-hidden="true"></span>
                    <span><?php esc_html_e('ثبت استعلام مستقیم از کارخانه', 'erfansanat'); ?></span>
                </span>
                <button
                    type="button"
                    data-inquiry-modal-close="true"
                    aria-label="<?php esc_attr_e('بستن پنجره استعلام', 'erfansanat'); ?>"
                    class="es-inquiry-close"
                >
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>

            <p id="ese-inquiry-modal-title" role="heading" aria-level="2" class="es-inquiry-title">
                <?php esc_html_e('استعلام قیمت و مشاوره رسمی', 'erfansanat'); ?>
            </p>
            <p class="es-inquiry-subtitle">
                <?php echo esc_html($productTitle); ?>
            </p>

            <!-- 2-Step Progress Bar -->
            <ol class="es-inquiry-stepper list-none m-0 p-0" aria-label="<?php esc_attr_e('مراحل ثبت استعلام', 'erfansanat'); ?>">
                <li class="es-inquiry-step-pill is-active" data-step-indicator="1">
                    <span class="es-inquiry-step-num"><?php esc_html_e('۱', 'erfansanat'); ?></span>
                    <span><?php esc_html_e('اطلاعات تماس و شهر', 'erfansanat'); ?></span>
                </li>
                <li class="es-inquiry-step-line" aria-hidden="true"></li>
                <li class="es-inquiry-step-pill" data-step-indicator="2">
                    <span class="es-inquiry-step-num"><?php esc_html_e('۲', 'erfansanat'); ?></span>
                    <span><?php esc_html_e('جزئیات پروژه و ارسال', 'erfansanat'); ?></span>
                </li>
            </ol>
        </div>

        <!-- Form Body -->
        <div class="es-inquiry-body">
            <div id="ese-inquiry-error" role="alert" class="es-inquiry-alert es-inquiry-alert--error hidden"></div>

            <form id="ese-prod-inquiry-form" novalidate>
                <?php wp_nonce_field(\ErfanSanat\Theme\Forms\FormHandler::NONCE_ACTION, \ErfanSanat\Theme\Forms\FormHandler::NONCE_FIELD, false); ?>
                <input type="text" name="<?php echo esc_attr(\ErfanSanat\Theme\Forms\FormHandler::HONEYPOT_FIELD); ?>" value="" tabindex="-1" autocomplete="off" class="es-inquiry-hp" aria-hidden="true" />
                <input type="hidden" name="inquiry_source" value="product_modal" />
                <input type="hidden" name="product_id" value="<?php echo esc_attr((string) $productId); ?>" />
                <input type="hidden" name="product" value="<?php echo esc_attr($productTitle); ?>" />
                <input type="hidden" name="page_url" value="<?php echo esc_url($pageUrl); ?>" />

                <!-- STEP 1: Identity & Location -->
                <div data-inquiry-step="1" class="es-inquiry-pane">
                    <div class="es-inquiry-grid">
                        <div class="es-inquiry-field es-inquiry-field--full">
                            <label for="ese-inq-name" class="es-inquiry-label">
                                <?php esc_html_e('نام و نام خانوادگی', 'erfansanat'); ?>
                                <span class="es-inquiry-req" aria-hidden="true">*</span>
                            </label>
                            <input
                                type="text"
                                id="ese-inq-name"
                                name="name"
                                value="<?php echo esc_attr($prefillName); ?>"
                                autocomplete="name"
                                required
                                placeholder="<?php esc_attr_e('مثلاً: مهندس رضا محمدی', 'erfansanat'); ?>"
                                class="es-inquiry-input"
                            />
                        </div>

                        <div class="es-inquiry-field">
                            <label for="ese-inq-phone" class="es-inquiry-label">
                                <?php esc_html_e('شماره تماس / موبایل', 'erfansanat'); ?>
                                <span class="es-inquiry-req" aria-hidden="true">*</span>
                            </label>
                            <input
                                type="tel"
                                id="ese-inq-phone"
                                name="phone"
                                dir="ltr"
                                value="<?php echo esc_attr($prefillPhone); ?>"
                                autocomplete="tel"
                                required
                                placeholder="09123456789"
                                class="es-inquiry-input es-inquiry-input--ltr"
                            />
                        </div>

                        <div class="es-inquiry-field">
                            <label for="ese-inq-city" class="es-inquiry-label">
                                <?php esc_html_e('استان و شهر پروژه', 'erfansanat'); ?>
                                <span class="es-inquiry-req" aria-hidden="true">*</span>
                            </label>
                            <input
                                type="text"
                                id="ese-inq-city"
                                name="city"
                                value="<?php echo esc_attr($prefillCity); ?>"
                                autocomplete="address-level2"
                                required
                                placeholder="<?php esc_attr_e('مثلاً: اصفهان', 'erfansanat'); ?>"
                                class="es-inquiry-input"
                            />
                        </div>

                        <div class="es-inquiry-field es-inquiry-field--full">
                            <label for="ese-inq-org" class="es-inquiry-label">
                                <?php esc_html_e('نام مجموعه، شهرداری یا شرکت (اختیاری)', 'erfansanat'); ?>
                            </label>
                            <input
                                type="text"
                                id="ese-inq-org"
                                name="organization"
                                value="<?php echo esc_attr($prefillOrg); ?>"
                                autocomplete="organization"
                                placeholder="<?php esc_attr_e('مثلاً: سازمان زیباسازی شهرداری / پیمانکاری نور', 'erfansanat'); ?>"
                                class="es-inquiry-input"
                            />
                        </div>
                    </div>

                    <div class="es-inquiry-footer">
                        <button type="button" id="ese-inquiry-next-step" class="es-inquiry-btn-primary">
                            <span><?php esc_html_e('مرحله بعد: جزئیات درخواست', 'erfansanat'); ?></span>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                        </button>
                    </div>
                </div>

                <!-- STEP 2: Project Scope & Page Reference -->
                <div data-inquiry-step="2" class="es-inquiry-pane hidden">
                    <div class="es-inquiry-source-box">
                        <div class="es-inquiry-source-label"><?php esc_html_e('محصول و آدرس صفحه ثبت‌شده همراه درخواست:', 'erfansanat'); ?></div>
                        <div class="es-inquiry-source-title"><?php echo esc_html($productTitle); ?></div>
                        <div class="es-inquiry-source-url" dir="ltr"><?php echo esc_html($pageUrl); ?></div>
                    </div>

                    <div class="es-inquiry-field">
                        <span class="es-inquiry-label"><?php esc_html_e('نوع درخواست شما', 'erfansanat'); ?></span>
                        <div class="es-inquiry-type-grid">
                            <label class="es-inquiry-radio-card">
                                <input type="radio" name="inquiry_type" value="پیش‌فاکتور رسمی / سامانه ستاد" checked />
                                <span><?php esc_html_e('پیش‌فاکتور رسمی / ستاد', 'erfansanat'); ?></span>
                            </label>
                            <label class="es-inquiry-radio-card">
                                <input type="radio" name="inquiry_type" value="استعلام قیمت و مشاوره فنی" />
                                <span><?php esc_html_e('استعلام قیمت و مشاوره فنی', 'erfansanat'); ?></span>
                            </label>
                        </div>
                    </div>

                    <div class="es-inquiry-field">
                        <label for="ese-inq-qty" class="es-inquiry-label">
                            <?php esc_html_e('تعداد یا متراژ تقریبی مورد نیاز (اختیاری)', 'erfansanat'); ?>
                        </label>
                        <input
                            type="text"
                            id="ese-inq-qty"
                            name="quantity"
                            placeholder="<?php esc_attr_e('مثلاً: ۳۵۰ عدد / ۱۲۰۰ متر ریسه', 'erfansanat'); ?>"
                            class="es-inquiry-input"
                        />
                    </div>

                    <div class="es-inquiry-field">
                        <label for="ese-inq-msg" class="es-inquiry-label">
                            <?php esc_html_e('توضیحات تکمیلی پروژه (اختیاری)', 'erfansanat'); ?>
                        </label>
                        <textarea
                            id="ese-inq-msg"
                            name="message"
                            rows="3"
                            placeholder="<?php esc_attr_e('رنگ نور مدنظر، زمان تحویل، محل نصب یا نکات فنی پروژه را بنویسید...', 'erfansanat'); ?>"
                            class="es-inquiry-input es-inquiry-textarea"
                        ></textarea>
                    </div>

                    <div class="es-inquiry-footer es-inquiry-footer--split">
                        <button type="button" id="ese-inquiry-prev-step" class="es-inquiry-btn-ghost">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                            <span><?php esc_html_e('بازگشت', 'erfansanat'); ?></span>
                        </button>
                        <button type="submit" id="ese-inquiry-submit-btn" class="es-inquiry-btn-primary">
                            <span data-inquiry-submit-text><?php esc_html_e('ثبت و ارسال نهایی استعلام', 'erfansanat'); ?></span>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5L20 7"/></svg>
                        </button>
                    </div>
                </div>
            </form>

            <!-- Success Receipt View -->
            <div id="ese-inquiry-success" class="es-inquiry-success hidden">
                <div class="es-inquiry-success-ico" aria-hidden="true">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5L20 7"/></svg>
                </div>
                <p role="heading" aria-level="3" class="es-inquiry-success-title"><?php esc_html_e('استعلام شما با موفقیت ثبت شد', 'erfansanat'); ?></p>
                <p id="ese-inquiry-success-msg" class="es-inquiry-success-desc"></p>
                <div class="es-inquiry-receipt-chip">
                    <span><?php esc_html_e('کد پیگیری:', 'erfansanat'); ?></span>
                    <strong id="ese-inquiry-tracking-code" dir="ltr">ES-RFQ</strong>
                </div>
                <button type="button" data-inquiry-modal-close="true" class="es-inquiry-btn-primary">
                    <span><?php esc_html_e('بستن و ادامه بررسی محصول', 'erfansanat'); ?></span>
                </button>
            </div>
        </div>
    </div>
</div>
