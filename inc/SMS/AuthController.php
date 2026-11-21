<?php
/**
 * SMS Authentication Controller.
 * Handles AJAX requests for OTP dispatch and verification, authenticates users,
 * integrates with WooCommerce customer accounts, enforces security policies,
 * intercepts wp-login.php, blocks password brute-forcing, and provides diagnostic tools.
 *
 * @package ErfanSanat\Theme\SMS
 */

namespace ErfanSanat\Theme\SMS;

defined('ABSPATH') || exit;

class AuthController {

    public const NONCE_ACTION = 'ese_sms_auth_nonce';
    public const META_MOBILE  = 'ese_mobile';
    public const DEFAULT_ROLE = 'customer';

    /**
     * Boot and register all action hooks.
     *
     * @return void
     */
    public static function init(): void {
        // Public & Logged-in AJAX endpoints
        add_action('wp_ajax_nopriv_ese_sms_send_otp',   [__CLASS__, 'ajaxSendOTP']);
        add_action('wp_ajax_ese_sms_send_otp',          [__CLASS__, 'ajaxSendOTP']);
        add_action('wp_ajax_nopriv_ese_sms_verify_otp', [__CLASS__, 'ajaxVerifyOTP']);
        add_action('wp_ajax_ese_sms_verify_otp',        [__CLASS__, 'ajaxVerifyOTP']);

        // Admin diagnostic & log management AJAX endpoints
        add_action('wp_ajax_ese_sms_test',              [__CLASS__, 'ajaxTestSMS']);
        add_action('wp_ajax_ese_sms_clear_logs',        [__CLASS__, 'ajaxClearLogs']);
        add_action('wp_ajax_ese_sms_get_credit',        [__CLASS__, 'ajaxGetCredit']);

        // Frontend script enqueue
        add_action('wp_enqueue_scripts',                [__CLASS__, 'enqueueFrontendAssets']);

        // Security enforcement: wp-login.php redirection, password disable, and XML-RPC disable
        add_action('login_init',                        [__CLASS__, 'handleWpLoginInterception'], 1);
        add_action('login_form',                        [__CLASS__, 'renderEmergencyKeyHiddenField']);
        add_filter('site_url',                          [__CLASS__, 'filterLoginPostUrl'], 10, 3);
        add_filter('login_url',                         [__CLASS__, 'filterLoginUrl'], 10, 2);
        add_filter('authenticate',                      [__CLASS__, 'filterPasswordAuthentication'], 30, 3);
        add_filter('xmlrpc_enabled',                    [__CLASS__, 'filterXmlrpcEnabled'], 20);
    }

    /**
     * Render hidden emergency_key field inside wp-login.php form so POST submissions preserve bypass access.
     *
     * @return void
     */
    public static function renderEmergencyKeyHiddenField(): void {
        $providedKey = (string) ($_REQUEST['emergency_key'] ?? '');
        if (!empty($providedKey)) {
            printf(
                '<input type="hidden" name="emergency_key" value="%s" />',
                esc_attr($providedKey)
            );
        }
    }

    /**
     * Ensure form action on wp-login.php keeps emergency_key in its query string.
     */
    public static function filterLoginPostUrl(string $url, string $path, ?string $scheme = null): string {
        if ($scheme === 'login_post' && !empty($_REQUEST['emergency_key'])) {
            $emergencyKey = function_exists('es_opt') ? (string) es_opt('sms_emergency_key', '') : '';
            if (!empty($emergencyKey) && hash_equals($emergencyKey, (string) $_REQUEST['emergency_key'])) {
                return add_query_arg('emergency_key', $emergencyKey, $url);
            }
        }
        return $url;
    }

    /**
     * Ensure login_url retains emergency_key parameter during emergency bypass session.
     */
    public static function filterLoginUrl(string $loginUrl, string $redirect = ''): string {
        if (!empty($_REQUEST['emergency_key'])) {
            $emergencyKey = function_exists('es_opt') ? (string) es_opt('sms_emergency_key', '') : '';
            if (!empty($emergencyKey) && hash_equals($emergencyKey, (string) $_REQUEST['emergency_key'])) {
                return add_query_arg('emergency_key', $emergencyKey, $loginUrl);
            }
        }
        return $loginUrl;
    }

    /**
     * Enqueue SMS authentication JavaScript and localized variables.
     * Only loaded on My Account page for non-logged-in users.
     *
     * @return void
     */
    public static function enqueueFrontendAssets(): void {
        if (is_user_logged_in()) {
            return;
        }

        if (!es_is_on('sms_enabled', true)) {
            return;
        }

        $isAccountPage = function_exists('is_account_page') && is_account_page();
        $isModalLogin  = function_exists('es_opt') && es_opt('header_account_action', 'link_account') === 'modal_login';

        if (!$isAccountPage && !$isModalLogin) {
            return;
        }

        $jsFile = ERFAN_SANAT_DIR . '/assets/js/sms-auth.js';
        $jsVer  = file_exists($jsFile) ? (string) filemtime($jsFile) : ERFAN_SANAT_VERSION;

        wp_enqueue_script(
            'ese-sms-auth',
            ERFAN_SANAT_ASSETS . '/js/sms-auth.js',
            [],
            $jsVer,
            [
                'strategy'  => 'defer',
                'in_footer' => true,
            ]
        );

        $digits   = function_exists('es_opt') ? (int) es_opt('sms_otp_digits', 5) : 5;
        $cooldown = function_exists('es_opt') ? (int) es_opt('sms_cooldown', 120) : 120;

        wp_localize_script('ese-sms-auth', 'eseSmsData', [
            'ajaxUrl'   => admin_url('admin-ajax.php'),
            'nonce'     => wp_create_nonce(self::NONCE_ACTION),
            'otpDigits' => max(4, min(8, $digits)),
            'cooldown'  => max(15, min(600, $cooldown)),
            'i18n'      => [
                'sending'       => __('در حال ارسال کد تایید...', 'erfansanat'),
                'verifying'     => __('در حال تایید و ورود...', 'erfansanat'),
                'invalidMobile' => __('لطفاً شماره موبایل معتبر با فرمت ۰۹۱۲۱۲۳۴۵۶۷ وارد فرمایید.', 'erfansanat'),
                'networkError'  => __('خطا در برقراری ارتباط با سرور. لطفاً مجدداً تلاش فرمایید.', 'erfansanat'),
                'resendReady'   => __('ارسال مجدد کد تایید', 'erfansanat'),
                'resendWait'    => __('ارسال مجدد تا {seconds} ثانیه دیگر', 'erfansanat'),
            ],
        ]);
    }

    /**
     * Intercept direct access to wp-login.php and redirect to /my-account/.
     * Preserves redirect_to query parameter. Allows bypass if emergency key is presented.
     *
     * @return void
     */
    public static function handleWpLoginInterception(): void {
        if (!es_is_on('sms_enabled', true) || !es_is_on('sms_redirect_wp_login', true)) {
            return;
        }

        // Allow logout, lostpassword, reset password actions
        $action = isset($_GET['action']) ? sanitize_key($_GET['action']) : '';
        if (in_array($action, ['logout', 'lostpassword', 'rp', 'resetpass', 'postpass'], true)) {
            return;
        }

        // Check Emergency Bypass Key (supports both GET and POST submissions)
        $emergencyKey = function_exists('es_opt') ? (string) es_opt('sms_emergency_key', '') : '';
        $providedKey  = (string) ($_REQUEST['emergency_key'] ?? '');
        if (!empty($emergencyKey) && !empty($providedKey) && hash_equals($emergencyKey, $providedKey)) {
            return; // Authorized administrator emergency access granted
        }

        // If user is already logged in, let WordPress handle standard redirect
        if (is_user_logged_in()) {
            return;
        }

        $myAccountUrl = function_exists('wc_get_page_permalink') ? wc_get_page_permalink('myaccount') : home_url('/my-account/');
        if (isset($_REQUEST['redirect_to']) && !empty($_REQUEST['redirect_to'])) {
            $validatedRedirect = wp_validate_redirect($_REQUEST['redirect_to'], $myAccountUrl);
            $myAccountUrl = add_query_arg('redirect_to', urlencode($validatedRedirect), $myAccountUrl);
        }

        wp_safe_redirect($myAccountUrl, 302);
        exit;
    }

    /**
     * Filter password authentication. If force mobile-only is enabled, completely block password login.
     *
     * @param \WP_User|\WP_Error|null $user
     * @param string                  $username
     * @param string                  $password
     * @return \WP_User|\WP_Error|null
     */
    public static function filterPasswordAuthentication($user, string $username, string $password): mixed {
        if (!es_is_on('sms_enabled', true) || !es_is_on('sms_force_mobile_only', true)) {
            return $user;
        }

        // Check Emergency Bypass Key
        $emergencyKey = function_exists('es_opt') ? (string) es_opt('sms_emergency_key', '') : '';
        if (!empty($emergencyKey) && isset($_REQUEST['emergency_key']) && hash_equals($emergencyKey, (string) $_REQUEST['emergency_key'])) {
            return $user; // Emergency override
        }

        // If someone is attempting to log in via username or password
        if (!empty($username) || !empty($password)) {
            return new \WP_Error(
                'password_login_disabled',
                __('ورود با نام‌کاربری و کلمه عبور در این سامانه غیرفعال شده است. لطفاً منحصراً از طریق شماره تلفن همراه خود وارد شوید.', 'erfansanat')
            );
        }

        return $user;
    }

    /**
     * Filter XML-RPC availability. Disable if configured to prevent brute force attacks.
     *
     * @param bool $enabled
     * @return bool
     */
    public static function filterXmlrpcEnabled(bool $enabled): bool {
        if (es_is_on('sms_enabled', true) && es_is_on('sms_block_xmlrpc', true)) {
            return false;
        }
        return $enabled;
    }

    /**
     * AJAX Step 1: Send OTP to provided mobile.
     *
     * @return void
     */
    public static function ajaxSendOTP(): void {
        // 1. Verify Nonce
        $nonce = $_POST['_nonce'] ?? $_REQUEST['_nonce'] ?? '';
        if (!wp_verify_nonce($nonce, self::NONCE_ACTION)) {
            wp_send_json_error(['message' => __('اعتبارسنجی امنیتی نامعتبر است. لطفاً صفحه را رفرش فرمایید.', 'erfansanat')], 403);
            return;
        }

        // 2. Validate Mobile
        $rawMobile = isset($_POST['mobile']) ? sanitize_text_field(wp_unslash($_POST['mobile'])) : '';
        if (!IPPanelClient::isValidMobile($rawMobile)) {
            wp_send_json_error(['message' => __('شماره موبایل وارد شده صحیح نمی‌باشد. لطفاً شماره معتبر ۱۱ رقمی وارد نمایید.', 'erfansanat')], 422);
            return;
        }

        $mobile = IPPanelClient::normalizeMobile($rawMobile);

        // 3. Check Temporary Lockout (Exceeded wrong attempts)
        $lockout = OTPManager::getLockoutStatus($mobile);
        if ($lockout['is_locked']) {
            $waitMinutes = ceil($lockout['remaining_seconds'] / 60);
            SMSLogger::log($mobile, 'locked_out', "Lockout active: {$waitMinutes}m remaining");
            wp_send_json_error([
                'message' => sprintf(__('این شماره به دلیل تلاش‌های مکرر اشتباه موقتاً مسدود شده است. لطفاً %d دقیقه دیگر تلاش فرمایید.', 'erfansanat'), $waitMinutes),
            ], 429);
            return;
        }

        // 4. Check Daily Send Quota per Phone Number (Anti-SMS Bombing)
        $daily = OTPManager::checkDailyLimit($mobile);
        if ($daily['limited']) {
            SMSLogger::log($mobile, 'rate_limited', "Daily limit exceeded: {$daily['count']}/{$daily['max']}");
            wp_send_json_error([
                'message' => __('سقف مجاز دریافت پیامک روزانه برای این شماره به پایان رسیده است. لطفاً ۲۴ ساعت دیگر مراجعه فرمایید.', 'erfansanat'),
            ], 429);
            return;
        }

        // 5. Rate Limit by Client IP
        $clientIp = sanitize_text_field($_SERVER['REMOTE_ADDR'] ?? '');
        if (OTPManager::isIPRateLimited($clientIp, 15)) {
            SMSLogger::log($mobile, 'rate_limited', 'IP Rate limit exceeded: ' . $clientIp);
            wp_send_json_error(['message' => __('تعداد درخواست‌های ارسالی از این آدرس بیش از حد مجاز است. لطفاً ساعتی دیگر مجدداً تلاش فرمایید.', 'erfansanat')], 429);
            return;
        }

        // 6. Mobile Cooldown Check
        $cooldown = OTPManager::checkCooldown($mobile);
        if ($cooldown['limited']) {
            wp_send_json_error([
                'message'   => sprintf(__('لطفاً %d ثانیه دیگر جهت دریافت کد جدید صبر فرمایید.', 'erfansanat'), $cooldown['remaining_seconds']),
                'remaining' => $cooldown['remaining_seconds'],
            ], 429);
            return;
        }

        // 7. Generate Secure OTP
        $otpCode = OTPManager::generate($mobile);

        // 8. Check Pattern Configuration
        $patternCode = function_exists('es_opt') ? (string) es_opt('sms_pattern_code', '') : '';
        if (empty($patternCode)) {
            SMSLogger::log($mobile, 'error', 'کد الگوی پیامک (Pattern Code) در تنظیمات پوسته وارد نشده است.');
            wp_send_json_error(['message' => __('سامانه ارسال پیامک هنوز از بخش مدیریت پوسته پیکربندی نشده است. لطفاً با پشتیبانی تماس بگیرید.', 'erfansanat')], 500);
            return;
        }

        // 9. Dispatch via IPPanelClient
        $client = IPPanelClient::fromOptions();
        $result = $client->sendPattern($mobile, $patternCode, ['code' => $otpCode]);

        SMSLogger::log($mobile, $result['success'] ? 'send' : 'error', $result['error'] ?? 'Message ID: ' . ($result['message_id'] ?? '-'));

        if (!$result['success']) {
            wp_send_json_error(['message' => sprintf(__('خطا در ارسال پیامک: %s', 'erfansanat'), $result['error'] ?? 'خطای ناشناخته')], 502);
            return;
        }

        $cooldownTime = function_exists('es_opt') ? (int) es_opt('sms_cooldown', 120) : 120;

        wp_send_json_success([
            'message'  => __('کد تایید با موفقیت به شماره همراه شما پیامک گردید.', 'erfansanat'),
            'cooldown' => max(15, min(600, $cooldownTime)),
        ]);
    }

    /**
     * AJAX Step 2: Verify OTP and Login or Register user.
     *
     * @return void
     */
    public static function ajaxVerifyOTP(): void {
        // 1. Verify Nonce
        $nonce = $_POST['_nonce'] ?? $_REQUEST['_nonce'] ?? '';
        if (!wp_verify_nonce($nonce, self::NONCE_ACTION)) {
            wp_send_json_error(['message' => __('اعتبارسنجی امنیتی نامعتبر است.', 'erfansanat')], 403);
            return;
        }

        // 2. Validate Inputs
        $rawMobile = isset($_POST['mobile']) ? sanitize_text_field(wp_unslash($_POST['mobile'])) : '';
        $otpCode   = isset($_POST['otp_code']) ? sanitize_text_field(wp_unslash($_POST['otp_code'])) : '';

        if (!IPPanelClient::isValidMobile($rawMobile)) {
            wp_send_json_error(['message' => __('شماره موبایل نامعتبر است.', 'erfansanat')], 422);
            return;
        }

        $mobile = IPPanelClient::normalizeMobile($rawMobile);

        if (empty($otpCode)) {
            wp_send_json_error(['message' => __('لطفاً کد تایید دریافتی را وارد فرمایید.', 'erfansanat')], 400);
            return;
        }

        // 3. Verify OTP Code
        $verification = OTPManager::verify($mobile, $otpCode);
        if (!$verification['valid']) {
            SMSLogger::log($mobile, 'verify_fail', $verification['error'] ?? 'Invalid code');
            wp_send_json_error(['message' => $verification['error']], 401);
            return;
        }

        // 4. Resolve or Provision User
        $user = self::findOrCreateUser($mobile);
        if (is_wp_error($user)) {
            SMSLogger::log($mobile, 'error', 'User registration failed: ' . $user->get_error_message());
            wp_send_json_error(['message' => sprintf(__('خطا در ایجاد یا بازیابی حساب کاربری: %s', 'erfansanat'), $user->get_error_message())], 500);
            return;
        }

        // 5. Authenticate and create WP session cookies
        wp_clear_auth_cookie();
        wp_set_current_user($user->ID);
        wp_set_auth_cookie($user->ID, true);
        do_action('wp_login', $user->user_login, $user);

        SMSLogger::log($mobile, 'verify_ok', sprintf('User #%d (%s) logged in successfully', $user->ID, $user->user_login));

        // 6. Calculate Safe Redirect URL
        $redirectUrl = self::calculateRedirectUrl();

        $welcomeMsg = function_exists('es_opt')
            ? es_opt('sms_welcome_new', __('با موفقیت وارد حساب کاربری شدید.', 'erfansanat'))
            : __('با موفقیت وارد حساب کاربری شدید.', 'erfansanat');

        wp_send_json_success([
            'message'  => $welcomeMsg,
            'redirect' => $redirectUrl,
            'is_new'   => !empty(get_user_meta($user->ID, 'ese_just_registered', true)),
        ]);
    }

    /**
     * Compute safe redirect URL after successful login.
     *
     * @return string Validated redirect URL.
     */
    private static function calculateRedirectUrl(): string {
        $defaultFallback = function_exists('wc_get_account_endpoint_url')
            ? wc_get_account_endpoint_url('dashboard')
            : home_url('/my-account/');

        // Priority 1: Request redirect_to parameter (e.g. from checkout or protected page)
        if (!empty($_REQUEST['redirect_to'])) {
            $validated = wp_validate_redirect(wp_unslash($_REQUEST['redirect_to']), false);
            if ($validated) {
                return $validated;
            }
        }

        // Priority 2: Theme Options configured destination
        $destination = function_exists('es_opt') ? (string) es_opt('sms_redirect_destination', 'myaccount') : 'myaccount';

        switch ($destination) {
            case 'cart':
                return function_exists('wc_get_cart_url') ? wc_get_cart_url() : home_url('/cart/');
            case 'home':
                return home_url('/');
            case 'custom':
                $customUrl = function_exists('es_opt') ? (string) es_opt('sms_redirect_custom_url', '') : '';
                $validatedCustom = wp_validate_redirect($customUrl, false);
                return $validatedCustom ?: $defaultFallback;
            case 'myaccount':
            default:
                return $defaultFallback;
        }
    }

    /**
     * Resolve existing user or register a new one based on normalized mobile.
     *
     * Resolution Priority:
     * 1. user_meta: ese_mobile (+989...)
     * 2. user_meta: billing_phone (09... or +989...)
     * 3. username: 09...
     * 4. wp_insert_user (new customer account)
     *
     * @param string $normalizedMobile E.164 normalized mobile (+989xxxxxxxxx).
     * @return \WP_User|\WP_Error
     */
    private static function findOrCreateUser(string $normalizedMobile): \WP_User|\WP_Error {
        $localMobile = '0' . substr($normalizedMobile, 3); // 09121234567

        // 1. Search by custom ese_mobile meta
        $byMeta = get_users([
            'meta_key'   => self::META_MOBILE,
            'meta_value' => $normalizedMobile,
            'number'     => 1,
            'fields'     => 'all',
        ]);
        if (!empty($byMeta) && $byMeta[0] instanceof \WP_User) {
            return $byMeta[0];
        }

        // 2. Search by WooCommerce billing_phone (local format)
        $byBillingLocal = get_users([
            'meta_key'   => 'billing_phone',
            'meta_value' => $localMobile,
            'number'     => 1,
            'fields'     => 'all',
        ]);
        if (!empty($byBillingLocal) && $byBillingLocal[0] instanceof \WP_User) {
            $user = $byBillingLocal[0];
            update_user_meta($user->ID, self::META_MOBILE, $normalizedMobile);
            return $user;
        }

        // 2b. Search by WooCommerce billing_phone (international format)
        $byBillingIntl = get_users([
            'meta_key'   => 'billing_phone',
            'meta_value' => $normalizedMobile,
            'number'     => 1,
            'fields'     => 'all',
        ]);
        if (!empty($byBillingIntl) && $byBillingIntl[0] instanceof \WP_User) {
            $user = $byBillingIntl[0];
            update_user_meta($user->ID, self::META_MOBILE, $normalizedMobile);
            return $user;
        }

        // 3. Search by username matching local mobile
        $byLogin = get_user_by('login', $localMobile);
        if ($byLogin instanceof \WP_User) {
            update_user_meta($byLogin->ID, self::META_MOBILE, $normalizedMobile);
            return $byLogin;
        }

        // 4. Provision a new WordPress user
        $randomPass = wp_generate_password(24, true, true);
        $userEmail  = $localMobile . '@sms.erfansanat.local';

        $userData = [
            'user_login'   => $localMobile,
            'user_pass'    => $randomPass,
            'user_email'   => $userEmail,
            'display_name' => $localMobile,
            'role'         => self::DEFAULT_ROLE,
        ];

        $userId = wp_insert_user($userData);

        if (is_wp_error($userId)) {
            // If email conflict, generate unique placeholder
            $userData['user_email'] = $localMobile . '.' . time() . '@sms.erfansanat.local';
            $userId = wp_insert_user($userData);
        }

        if (is_wp_error($userId)) {
            return $userId;
        }

        // Save metadata
        update_user_meta($userId, self::META_MOBILE, $normalizedMobile);
        update_user_meta($userId, 'billing_phone', $localMobile);
        update_user_meta($userId, 'ese_just_registered', '1');

        $newUser = get_user_by('id', $userId);
        return ($newUser instanceof \WP_User) ? $newUser : new \WP_Error('user_not_found', __('کاربر ایجاد شد اما بارگذاری نگردید.', 'erfansanat'));
    }

    /**
     * Admin diagnostic AJAX handler for sending a test SMS from Theme Options.
     *
     * @return void
     */
    public static function ajaxTestSMS(): void {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('دسترسی غیرمجاز.', 'erfansanat')], 403);
            return;
        }

        $nonce = $_POST['nonce'] ?? $_POST['es_nonce'] ?? '';
        if (!wp_verify_nonce($nonce, 'es_save_options_nonce') && !check_ajax_referer('es_save_options_nonce', 'nonce', false)) {
            wp_send_json_error(['message' => __('اعتبارسنجی امنیتی نامعتبر است.', 'erfansanat')], 403);
            return;
        }

        $testMobile = isset($_POST['mobile']) ? sanitize_text_field(wp_unslash($_POST['mobile'])) : '';
        if (empty($testMobile)) {
            $testMobile = function_exists('es_opt') ? (string) es_opt('sms_test_mobile', '') : '';
        }

        if (!IPPanelClient::isValidMobile($testMobile)) {
            wp_send_json_error(['message' => __('شماره موبایل تست نامعتبر است. لطفاً شماره معتبر وارد کنید.', 'erfansanat')], 422);
            return;
        }

        $patternCode = isset($_POST['pattern_code']) ? sanitize_text_field(wp_unslash($_POST['pattern_code'])) : '';
        if (empty($patternCode)) {
            $patternCode = function_exists('es_opt') ? (string) es_opt('sms_pattern_code', '') : '';
        }

        if (empty($patternCode)) {
            wp_send_json_error(['message' => __('کد الگوی پیامک (Pattern Code) مشخص نشده است.', 'erfansanat')], 400);
            return;
        }

        $normalizedMobile = IPPanelClient::normalizeMobile($testMobile);
        $client           = IPPanelClient::fromOptions();
        $testCode         = '12345';

        $result = $client->sendPattern($normalizedMobile, $patternCode, ['code' => $testCode]);

        SMSLogger::log($normalizedMobile, $result['success'] ? 'send' : 'error', 'Admin Test: ' . ($result['error'] ?? 'Success'));

        if (!$result['success']) {
            wp_send_json_error(['message' => sprintf(__('ارسال تست ناموفق بود: %s', 'erfansanat'), $result['error'])], 502);
            return;
        }

        $creditInfo = $client->getCredit();
        $creditText = '';
        if ($creditInfo !== false) {
            $creditRial = $creditInfo['credit'];
            $creditToman = floor($creditRial / 10);
            $creditText = sprintf(' (اعتبار باقی‌مانده: %s تومان / %s ریال)', number_format($creditToman), number_format($creditRial));
        }

        wp_send_json_success([
            'message' => sprintf(__('پیامک تست با کد تایید %s با موفقیت به %s ارسال گردید.%s', 'erfansanat'), $testCode, $testMobile, $creditText),
        ]);
    }

    /**
     * Admin AJAX handler to fetch current IPPanel credit balance.
     *
     * @return void
     */
    public static function ajaxGetCredit(): void {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('دسترسی غیرمجاز.', 'erfansanat')], 403);
            return;
        }

        $nonce = $_POST['nonce'] ?? $_POST['es_nonce'] ?? '';
        if (!wp_verify_nonce($nonce, 'es_save_options_nonce') && !check_ajax_referer('es_save_options_nonce', 'nonce', false)) {
            wp_send_json_error(['message' => __('اعتبارسنجی امنیتی نامعتبر است.', 'erfansanat')], 403);
            return;
        }

        $client     = IPPanelClient::fromOptions();
        $creditInfo = $client->getCredit();

        if ($creditInfo === false) {
            $err = $client->getLastError() ?: __('امکان دریافت اعتبار وجود ندارد. کلید API یا اتصال اینترنت را بررسی فرمایید.', 'erfansanat');
            wp_send_json_error(['message' => $err]);
            return;
        }

        $rial  = (float) $creditInfo['credit'];
        $toman = floor($rial / 10);

        wp_send_json_success([
            'credit_rial'  => $rial,
            'credit_toman' => $toman,
            'formatted'    => number_format($toman) . ' تومان (' . number_format($rial) . ' ریال)',
        ]);
    }

    /**
     * Admin AJAX handler to clear all SMS audit logs.
     *
     * @return void
     */
    public static function ajaxClearLogs(): void {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('دسترسی غیرمجاز.', 'erfansanat')], 403);
            return;
        }

        $nonce = $_POST['nonce'] ?? $_POST['es_nonce'] ?? '';
        if (!wp_verify_nonce($nonce, 'es_save_options_nonce') && !check_ajax_referer('es_save_options_nonce', 'nonce', false)) {
            wp_send_json_error(['message' => __('اعتبارسنجی امنیتی نامعتبر است.', 'erfansanat')], 403);
            return;
        }

        SMSLogger::clear();
        wp_send_json_success(['message' => __('تاریخچه رویدادهای پیامک با موفقیت پاکسازی شد.', 'erfansanat')]);
    }
}
