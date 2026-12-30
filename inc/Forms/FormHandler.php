<?php
/**
 * Custom Form Handler Module.
 * Processes Contact, Recruitment, and Project Inquiry forms with anti-spam,
 * protected file uploads, rate limiting, database persistence, and escaped email notifications.
 *
 * @package ErfanSanat\Theme
 */

namespace ErfanSanat\Theme\Forms;

defined('ABSPATH') || exit;

class FormHandler {

    /**
     * Nonce action name.
     */
    public const NONCE_ACTION = 'es_form_action';

    /**
     * Nonce field name.
     */
    public const NONCE_FIELD = 'es_form_nonce';

    /**
     * Honeypot field name.
     */
    public const HONEYPOT_FIELD = 'es_hp_check';

    /**
     * Submission post type.
     */
    public const POST_TYPE = 'es_submission';

    /**
     * Protected resume directory name inside wp-content/uploads.
     */
    public const RESUME_SUBDIR = 'ese-resumes';

    /**
     * Async hook name for non-blocking background email dispatch (Action Scheduler / WP-Cron).
     */
    public const DEFERRED_MAIL_HOOK = 'es_send_deferred_mail';

    /**
     * Initialize form handler hooks.
     */
    public static function init(): void {
        $instance = new self();
        $instance->registerHooks();
    }

    /**
     * Register WordPress hooks.
     */
    public function registerHooks(): void {
        add_action('init', [$this, 'registerPostType']);

        // Contact form AJAX hooks
        add_action('wp_ajax_es_submit_contact', [$this, 'handleContactSubmit']);
        add_action('wp_ajax_nopriv_es_submit_contact', [$this, 'handleContactSubmit']);

        // Recruitment form AJAX hooks
        add_action('wp_ajax_es_submit_recruitment', [$this, 'handleRecruitmentSubmit']);
        add_action('wp_ajax_nopriv_es_submit_recruitment', [$this, 'handleRecruitmentSubmit']);

        // General inquiry form AJAX hooks
        add_action('wp_ajax_es_submit_inquiry', [$this, 'handleInquirySubmit']);
        add_action('wp_ajax_nopriv_es_submit_inquiry', [$this, 'handleInquirySubmit']);

        // Background email dispatch worker (used on Apache/mod_php where fastcgi_finish_request is absent)
        add_action(self::DEFERRED_MAIL_HOOK, [self::class, 'handleDeferredMail'], 10, 4);
    }

    /**
     * Register private post type for storing submissions.
     */
    public function registerPostType(): void {
        register_post_type(self::POST_TYPE, [
            'labels' => [
                'name'          => __('پیام‌ها و فرم‌ها', 'erfansanat'),
                'singular_name' => __('پیام فرم', 'erfansanat'),
            ],
            'public'              => false,
            'publicly_queryable'  => false,
            'show_ui'             => false,
            'show_in_menu'        => false,
            'query_var'           => false,
            'rewrite'             => false,
            'capability_type'     => 'post',
            'has_archive'         => false,
            'hierarchical'        => false,
            'supports'            => ['title'],
            'exclude_from_search' => true,
        ]);
    }

    /**
     * Send JSON response to browser immediately, flush HTTP output, then run deferred work (e.g. wp_mail).
     *
     * @param array<string, mixed> $data
     * @param bool                 $success
     * @param int                  $statusCode
     * @param callable|null        $postSend
     */
    public static function flushJsonAndRun(array $data, bool $success = true, int $statusCode = 200, ?callable $postSend = null): void {
        if ($postSend === null) {
            if ($success) {
                wp_send_json_success($data, $statusCode);
            } else {
                wp_send_json_error($data, $statusCode);
            }
            return;
        }

        if (function_exists('ignore_user_abort')) {
            @ignore_user_abort(true);
        }
        @ini_set('zlib.output_compression', '0');
        if (function_exists('apache_setenv')) {
            @apache_setenv('no-gzip', '1');
        }

        while (ob_get_level() > 0) {
            @ob_end_clean();
        }

        $json = (string) wp_json_encode([
            'success' => $success,
            'data'    => $data,
        ]);

        if (!headers_sent()) {
            status_header($statusCode);
            header('Content-Type: application/json; charset=' . get_option('blog_charset', 'UTF-8'));
            header('X-Content-Type-Options: nosniff');
            header('Cache-Control: no-cache, must-revalidate, max-age=0');
            header('Connection: close');
            header('Content-Length: ' . strlen($json));
        }

        echo $json; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON body from wp_json_encode(), sent as application/json

        if (function_exists('fastcgi_finish_request')) {
            @fastcgi_finish_request();
        } else {
            @flush();
        }

        $postSend();
        exit;
    }

    /**
     * Execute a deferred background email queued via Action Scheduler or WP-Cron.
     *
     * @param string|array<int, string> $to
     * @param string                    $subject
     * @param string                    $body
     * @param array<int, string>        $headers
     */
    public static function handleDeferredMail(string|array $to, string $subject, string $body, array $headers = []): void {
        self::sendMailFast($to, $subject, $body, $headers);
    }

    /**
     * Queue an email asynchronously via WooCommerce Action Scheduler or WP-Cron so Apache/mod_php
     * requests never block on SMTP timeouts; falls back safely to sendMailFast() when unavailable.
     *
     * @param string|array<int, string> $to
     * @param string                    $subject
     * @param string                    $body
     * @param array<int, string>        $headers
     */
    public static function enqueueOrSendMail(string|array $to, string $subject, string $body, array $headers): bool {
        if (function_exists('as_enqueue_async_action')) {
            $actionId = as_enqueue_async_action(
                self::DEFERRED_MAIL_HOOK,
                [
                    'to'      => $to,
                    'subject' => $subject,
                    'body'    => $body,
                    'headers' => $headers,
                ],
                'ese-mail'
            );
            if (!empty($actionId)) {
                return true;
            }
        }

        if (function_exists('wp_schedule_single_event') && !(defined('DISABLE_WP_CRON') && DISABLE_WP_CRON)) {
            $scheduled = wp_schedule_single_event(time(), self::DEFERRED_MAIL_HOOK, [$to, $subject, $body, $headers]);
            if ($scheduled === true) {
                return true;
            }
        }

        return self::sendMailFast($to, $subject, $body, $headers);
    }

    /**
     * Dispatch wp_mail with a short SMTP timeout so dead local mail relays never hang workers.
     *
     * @param string|array<int, string> $to
     * @param string                    $subject
     * @param string                    $body
     * @param array<int, string>        $headers
     */
    public static function sendMailFast(string|array $to, string $subject, string $body, array $headers): bool {
        $timeoutHook = static function ($phpmailer): void {
            if (is_object($phpmailer)) {
                $phpmailer->Timeout   = 3;
                $phpmailer->Timelimit = 5;
            }
        };
        add_action('phpmailer_init', $timeoutHook, 999);
        $sent = wp_mail($to, $subject, $body, $headers);
        remove_action('phpmailer_init', $timeoutHook, 999);
        return (bool) $sent;
    }

    /**
     * Validate security strictly via POST nonce & honeypot.
     */
    protected function validateSecurity(bool $allowAjaxNonce = false): bool {
        if (strtoupper(sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD'] ?? ''))) !== 'POST') {
            return false;
        }

        // Honeypot trap check
        if (!empty($_POST[self::HONEYPOT_FIELD])) {
            return false;
        }

        $formNonce = isset($_POST[self::NONCE_FIELD]) && is_string($_POST[self::NONCE_FIELD])
            ? sanitize_text_field(wp_unslash($_POST[self::NONCE_FIELD]))
            : '';
        if ($formNonce !== '' && wp_verify_nonce($formNonce, self::NONCE_ACTION)) {
            return true;
        }

        if ($allowAjaxNonce) {
            $ajaxNonce = isset($_POST['nonce']) && is_string($_POST['nonce'])
                ? sanitize_text_field(wp_unslash($_POST['nonce']))
                : '';
            if ($ajaxNonce !== '' && (wp_verify_nonce($ajaxNonce, 'es_ajax_nonce') || wp_verify_nonce($ajaxNonce, 'erfansanat_nonce'))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Enforce IP-based submission throttling (max 5 requests per 10 minutes per form action).
     */
    protected function checkRateLimit(string $actionKey): bool {
        $ip      = function_exists('es_get_client_ip')
            ? es_get_client_ip()
            : sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'] ?? ''));
        $rateKey = 'es_form_rl_' . md5($ip . '|' . $actionKey);
        $hits    = (int) get_transient($rateKey);

        if ($hits >= 5) {
            return false;
        }

        set_transient($rateKey, $hits + 1, 10 * MINUTE_IN_SECONDS);
        return true;
    }

    /**
     * Ensure protected resume upload directory exists with .htaccess & index.php guard files.
     *
     * @return string Protected directory path or empty string on failure.
     */
    protected function ensureProtectedResumeDir(): string {
        $uploads = wp_upload_dir();
        if (!empty($uploads['error']) || empty($uploads['basedir'])) {
            return '';
        }

        $dir = trailingslashit($uploads['basedir']) . self::RESUME_SUBDIR;
        if (!wp_mkdir_p($dir)) {
            return '';
        }

        $htaccess = trailingslashit($dir) . '.htaccess';
        if (!file_exists($htaccess)) {
            $rules = "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nOrder deny,allow\nDeny from all\n</IfModule>\n";
            if (@file_put_contents($htaccess, $rules) === false) {
                // Files stay unguessable (random names), but surface the missing deny rule to the site owner.
                error_log(sprintf('[erfansanat] Could not write résumé .htaccess guard: %s', $htaccess));
            }
        }

        $indexFile = trailingslashit($dir) . 'index.php';
        if (!file_exists($indexFile)) {
            @file_put_contents($indexFile, "<?php\n// Silence is golden.\n");
        }

        return $dir;
    }

    /**
     * Handle Contact Form AJAX Submission.
     */
    public function handleContactSubmit(): void {
        if (!$this->validateSecurity(false)) {
            wp_send_json_error(['message' => __('اعتبارسنجی امنیتی ناموفق بود. لطفاً صفحه را مجدداً بارگذاری کنید.', 'erfansanat')], 403);
            return;
        }

        if (!$this->checkRateLimit('contact')) {
            wp_send_json_error(['message' => __('تعداد درخواست‌های ارسالی بیش از حد مجاز است. لطفاً چند دقیقه دیگر تلاش کنید.', 'erfansanat')], 429);
            return;
        }

        $name         = $this->getPostText('name');
        $phone        = $this->getPostText('phone');
        $organization = $this->getPostText('organization');
        $subjectRaw   = $this->getPostText('subject');
        $subject      = $subjectRaw !== '' ? $subjectRaw : __('تماس با ما', 'erfansanat');
        $message      = $this->getPostTextarea('message');
        $email        = $this->getPostEmail('email');

        if (empty($name) || empty($phone) || empty($message)) {
            wp_send_json_error(['message' => __('لطفاً تمام فیلدهای الزامی (نام، شماره تماس و شرح درخواست) را تکمیل فرمایید.', 'erfansanat')], 400);
            return;
        }

        $postId = wp_insert_post([
            'post_type'   => self::POST_TYPE,
            'post_status' => 'publish',
            'post_title'  => sprintf('%s - %s (%s)', $name, $subject, current_time('Y-m-d H:i')),
        ]);

        if (is_wp_error($postId) || !$postId) {
            wp_send_json_error(['message' => __('خطا در ثبت اطلاعات در سامانه. لطفاً بعداً تلاش فرمایید.', 'erfansanat')], 500);
            return;
        }

        update_post_meta($postId, '_es_form_type', 'contact');
        update_post_meta($postId, '_es_name', $name);
        update_post_meta($postId, '_es_phone', $phone);
        update_post_meta($postId, '_es_organization', $organization);
        update_post_meta($postId, '_es_email', $email);
        update_post_meta($postId, '_es_subject', $subject);
        update_post_meta($postId, '_es_message', $message);
        update_post_meta($postId, '_es_status', 'unread');
        update_post_meta($postId, '_es_ip', function_exists('es_get_client_ip') ? es_get_client_ip() : sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'] ?? '')));

        $contactEmailFields = [
            'نوع فرم'           => __('تماس و مشاوره', 'erfansanat'),
            'نام و نام‌خانوادگی' => $name,
            'شماره تماس'        => $phone,
            'سازمان / شهرداری'  => $organization ?: __('ثبت نشده', 'erfansanat'),
            'پست الکترونیکی'     => $email ?: __('ثبت نشده', 'erfansanat'),
            'موضوع'             => $subject,
            'متن پیام'           => $message,
        ];

        self::flushJsonAndRun(
            [
                'message' => __('درخواست شما با موفقیت ثبت گردید. کارشناسان فنی عرفان صنعت اصفهان در اسرع وقت با شما تماس خواهند گرفت.', 'erfansanat'),
            ],
            true,
            200,
            function () use ($contactEmailFields): void {
                $this->sendNotificationEmail(__('پیام تماس و مشاوره جدید', 'erfansanat'), $contactEmailFields);
            }
        );
    }

    /**
     * Handle Recruitment Form AJAX Submission.
     */
    public function handleRecruitmentSubmit(): void {
        if (!function_exists('is_user_logged_in') || !is_user_logged_in() || (int) get_current_user_id() <= 0) {
            wp_send_json_error([
                'message'       => __('برای ارسال رزومه و ثبت درخواست استخدام، ابتدا باید در سایت ثبت‌نام کنید یا وارد حساب کاربری خود شوید.', 'erfansanat'),
                'auth_required' => true,
            ], 401);
            return;
        }

        if (!$this->validateSecurity(false)) {
            wp_send_json_error(['message' => __('اعتبارسنجی امنیتی ناموفق بود. لطفاً صفحه را مجدداً بارگذاری کنید.', 'erfansanat')], 403);
            return;
        }

        if (!$this->checkRateLimit('recruitment')) {
            wp_send_json_error(['message' => __('تعداد درخواست‌های ارسالی بیش از حد مجاز است. لطفاً چند دقیقه دیگر تلاش کنید.', 'erfansanat')], 429);
            return;
        }

        $name     = $this->getPostText('name');
        $phone    = $this->getPostText('phone');
        $position = $this->getPostText('position', __('سایر تخصص‌ها', 'erfansanat'));
        $notes    = $this->getPostTextarea('notes');
        $email    = $this->getPostEmail('email');

        if (empty($name) || empty($phone)) {
            wp_send_json_error(['message' => __('لطفاً فیلدهای الزامی (نام و شماره تماس) را تکمیل فرمایید.', 'erfansanat')], 400);
            return;
        }

        $resumePath = '';
        $resumeName = '';

        if (isset($_FILES['resume']) && is_array($_FILES['resume']) && !empty($_FILES['resume']['name'])) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce verified by validateSecurity() at the top of the handler
            if (
                !is_string($_FILES['resume']['name'] ?? null) // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce verified by validateSecurity() at the top of the handler
                || !is_string($_FILES['resume']['tmp_name'] ?? null) // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce verified by validateSecurity() at the top of the handler
                || !is_scalar($_FILES['resume']['error'] ?? null) // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce verified by validateSecurity() at the top of the handler
                || !is_scalar($_FILES['resume']['size'] ?? null) // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce verified by validateSecurity() at the top of the handler
            ) {
                wp_send_json_error(['message' => __('ساختار فایل رزومه نامعتبر است.', 'erfansanat')], 400);
                return;
            }
            require_once ABSPATH . 'wp-admin/includes/file.php';

            $fileErr = (int) ($_FILES['resume']['error'] ?? UPLOAD_ERR_NO_FILE); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- nonce verified by validateSecurity(); (int) cast of the upload error/size
            if ($fileErr !== UPLOAD_ERR_OK) {
                wp_send_json_error(['message' => __('خطا در دریافت فایل رزومه.', 'erfansanat')], 400);
                return;
            }

            if ((int) ($_FILES['resume']['size'] ?? 0) > 5 * 1024 * 1024) { // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- nonce verified by validateSecurity(); (int) cast of the upload error/size
                wp_send_json_error(['message' => __('حجم فایل رزومه نمی‌تواند بیشتر از ۵ مگابایت باشد.', 'erfansanat')], 400);
                return;
            }

            $allowedMimes = [
                'pdf'  => 'application/pdf',
                'doc'  => 'application/msword',
                'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            ];

            $tmpName  = $_FILES['resume']['tmp_name'] ?? ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- nonce verified by validateSecurity(); PHP upload tmp path, checked by wp_check_filetype_and_ext()/wp_handle_upload()
            $rawName  = sanitize_file_name((string) ($_FILES['resume']['name'] ?? '')); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce verified by validateSecurity() at the top of the handler
            $checked  = wp_check_filetype_and_ext($tmpName, $rawName, $allowedMimes);
            if (empty($checked['ext']) || empty($checked['type']) || !isset($allowedMimes[strtolower($checked['ext'])])) {
                wp_send_json_error(['message' => __('فرمت فایل رزومه مجاز نیست. فقط PDF، DOC و DOCX پذیرفته می‌شود.', 'erfansanat')], 400);
                return;
            }

            $protectedDir = $this->ensureProtectedResumeDir();
            if ($protectedDir === '') {
                wp_send_json_error(['message' => __('امکان ایجاد مسیر ذخیره‌سازی امن وجود ندارد.', 'erfansanat')], 500);
                return;
            }

            $dirFilter = static function (array $dirs): array {
                $dirs['path']   = trailingslashit($dirs['basedir']) . self::RESUME_SUBDIR;
                $dirs['url']    = trailingslashit($dirs['baseurl']) . self::RESUME_SUBDIR;
                $dirs['subdir'] = '/' . self::RESUME_SUBDIR;
                return $dirs;
            };

            add_filter('upload_dir', $dirFilter);
            try {
                $movefile = wp_handle_upload($_FILES['resume'], [ // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce verified by validateSecurity() at the top of the handler
                    'test_form'                => false,
                    'mimes'                    => $allowedMimes,
                    // Unguessable stored name; the applicant's name is kept only in submission meta.
                    'unique_filename_callback' => static fn(string $dir, string $name, string $ext): string => wp_generate_password(32, false) . strtolower($ext),
                ]);
            } finally {
                remove_filter('upload_dir', $dirFilter);
            }

            if ($movefile && !isset($movefile['error']) && !empty($movefile['file'])) {
                $resumePath = (string) $movefile['file'];
                $resumeName = $rawName;
            } else {
                wp_send_json_error(['message' => sprintf(__('خطا در آپلود فایل رزومه: %s', 'erfansanat'), esc_html($movefile['error'] ?? __('فرمت فایل مجاز نیست', 'erfansanat')))], 400);
                return;
            }
        }

        $postId = wp_insert_post([
            'post_type'   => self::POST_TYPE,
            'post_status' => 'publish',
            'post_title'  => sprintf(__('رزومه: %s - %s (%s)', 'erfansanat'), $name, $position, current_time('Y-m-d H:i')),
        ]);

        if (is_wp_error($postId) || !$postId) {
            if ($resumePath !== '' && is_file($resumePath)) {
                @unlink($resumePath);
            }
            wp_send_json_error(['message' => __('خطا در ثبت اطلاعات در سامانه.', 'erfansanat')], 500);
            return;
        }

        update_post_meta($postId, '_es_form_type', 'recruitment');
        update_post_meta($postId, '_es_user_id', (int) get_current_user_id());
        update_post_meta($postId, '_es_name', $name);
        update_post_meta($postId, '_es_phone', $phone);
        update_post_meta($postId, '_es_email', $email);
        update_post_meta($postId, '_es_subject', $position);
        update_post_meta($postId, '_es_message', $notes);
        update_post_meta($postId, '_es_resume_url', '');
        update_post_meta($postId, '_es_resume_path', $resumePath);
        update_post_meta($postId, '_es_resume_name', $resumeName);
        update_post_meta($postId, '_es_status', 'unread');
        update_post_meta($postId, '_es_ip', function_exists('es_get_client_ip') ? es_get_client_ip() : sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'] ?? '')));

        $recruitEmailFields = [
            'نوع فرم'           => __('فرصت‌های شغلی و استخدام', 'erfansanat'),
            'نام و نام‌خانوادگی' => $name,
            'شماره تماس'        => $phone,
            'پست الکترونیکی'    => $email ?: __('ثبت نشده', 'erfansanat'),
            'موقعیت شغلی'       => $position,
            'توضیحات'           => $notes ?: __('ندارد', 'erfansanat'),
            'فایل رزومه'        => $resumeName !== '' ? sprintf(__('فایل %s پیوست شده و از بخش پیام‌ها در پیشخوان قابل دانلود است.', 'erfansanat'), $resumeName) : __('پیوست نشده', 'erfansanat'),
        ];

        self::flushJsonAndRun(
            [
                'message' => __('رزومه و درخواست همکاری شما با موفقیت ثبت شد. تیم منابع انسانی عرفان صنعت اصفهان اطلاعات شما را بررسی و در صورت انطباق با شما تماس خواهد گرفت.', 'erfansanat'),
            ],
            true,
            200,
            function () use ($recruitEmailFields): void {
                $this->sendNotificationEmail(__('درخواست همکاری و ارسال رزومه جدید', 'erfansanat'), $recruitEmailFields);
            }
        );
    }

    /**
     * Handle quick inquiry submission.
     */
    public function handleInquirySubmit(): void {
        if (!$this->validateSecurity(true)) {
            wp_send_json_error(['message' => __('اعتبارسنجی امنیتی ناموفق بود.', 'erfansanat')], 403);
            return;
        }

        if (!$this->checkRateLimit('inquiry')) {
            wp_send_json_error(['message' => __('تعداد درخواست‌های ارسالی بیش از حد مجاز است. لطفاً چند دقیقه دیگر تلاش کنید.', 'erfansanat')], 429);
            return;
        }

        $inquirySource = isset($_POST['inquiry_source']) && is_string($_POST['inquiry_source']) // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce verified by validateSecurity() at the top of the handler
            ? sanitize_key(wp_unslash($_POST['inquiry_source'])) // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce verified by validateSecurity() at the top of the handler
            : '';
        $productId = isset($_POST['product_id']) && is_scalar($_POST['product_id']) // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce verified by validateSecurity() at the top of the handler
            ? absint(wp_unslash($_POST['product_id'])) // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce verified by validateSecurity() at the top of the handler
            : 0;
        // #40: a named product makes this a product inquiry whatever product_id/inquiry_source say,
        // so a guest cannot skip the login and city rule by forging those two hints.
        $requiresAuthAndCity = ($productId > 0 || $inquirySource === 'product_modal' || $this->getPostText('product') !== '');

        if ($requiresAuthAndCity && !is_user_logged_in()) {
            wp_send_json_error(['message' => __('برای ثبت استعلام رسمی محصول ابتدا وارد حساب کاربری خود شوید.', 'erfansanat')], 401);
            return;
        }

        $name         = $this->getPostText('name');
        $phone        = $this->getPostText('phone');
        $city         = $this->getPostText('city');
        $organization = $this->getPostText('organization');
        $quantity     = $this->getPostText('quantity');
        $inquiryType  = $this->getPostText('inquiry_type');
        $product      = $this->getPostText('product', __('استعلام قیمت', 'erfansanat'));
        $rawPageUrl   = $this->getPostUrl('page_url');
        // #44: keep only a page of this site; an external link is never stored or emailed to the admin.
        if ($rawPageUrl !== '' && strtolower((string) wp_parse_url($rawPageUrl, PHP_URL_HOST)) !== strtolower((string) wp_parse_url(home_url(), PHP_URL_HOST))) {
            $rawPageUrl = '';
        }
        $pageUrl      = ($rawPageUrl !== '') ? $rawPageUrl : ($productId > 0 ? (string) get_permalink($productId) : '');
        $message      = $this->getPostTextarea('message');

        if (empty($name) || empty($phone)) {
            wp_send_json_error(['message' => __('لطفاً نام و شماره تماس خود را وارد فرمایید.', 'erfansanat')], 400);
            return;
        }

        if ($requiresAuthAndCity && empty($city)) {
            wp_send_json_error(['message' => __('لطفاً استان و شهر پروژه را وارد فرمایید.', 'erfansanat')], 400);
            return;
        }

        $metaInput = [
            '_es_form_type'      => 'inquiry',
            '_es_inquiry_status' => 'pending',
            '_es_name'           => $name,
            '_es_phone'          => $phone,
            '_es_subject'        => $product,
            '_es_message'        => $message,
            '_es_status'         => 'unread',
            '_es_ip'             => function_exists('es_get_client_ip')
                ? es_get_client_ip()
                : sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'] ?? '')),
        ];

        if ($city !== '') {
            $metaInput['_es_city'] = $city;
        }
        if ($organization !== '') {
            $metaInput['_es_organization'] = $organization;
        }
        if ($quantity !== '') {
            $metaInput['_es_quantity'] = $quantity;
        }
        if ($inquiryType !== '') {
            $metaInput['_es_inquiry_type'] = $inquiryType;
        }
        if ($pageUrl !== '') {
            $metaInput['_es_page_url'] = $pageUrl;
        }
        if ($productId > 0) {
            $metaInput['_es_product_id'] = $productId;
        }
        if (is_user_logged_in()) {
            $curUser = wp_get_current_user();
            $metaInput['_es_user_id'] = get_current_user_id();
            if ($curUser instanceof \WP_User && is_email($curUser->user_email)) {
                $metaInput['_es_email'] = sanitize_email($curUser->user_email);
            }
        }

        $postId = wp_insert_post([
            'post_type'   => self::POST_TYPE,
            'post_status' => 'publish',
            'post_title'  => sprintf(__('استعلام: %s - %s (%s)', 'erfansanat'), $name, $product, current_time('Y-m-d H:i')),
            'meta_input'  => $metaInput,
        ]);

        if (is_wp_error($postId) || !$postId) {
            wp_send_json_error(['message' => __('خطا در ثبت اطلاعات.', 'erfansanat')], 500);
            return;
        }

        $emailFields = [
            'نوع فرم'    => $inquiryType !== '' ? (__('استعلام محصول · ', 'erfansanat') . $inquiryType) : __('استعلام محصول', 'erfansanat'),
            'نام'        => $name,
            'شماره تماس' => $phone,
        ];
        if ($city !== '') {
            $emailFields[__('استان / شهر', 'erfansanat')] = $city;
        }
        if ($organization !== '') {
            $emailFields[__('مجموعه / سازمان', 'erfansanat')] = $organization;
        }
        $emailFields[__('محصول', 'erfansanat')] = $product;
        if ($quantity !== '') {
            $emailFields[__('تعداد / متراژ', 'erfansanat')] = $quantity;
        }
        if ($pageUrl !== '') {
            $emailFields[__('آدرس صفحه مبدأ', 'erfansanat')] = $pageUrl;
        }
        $emailFields[__('توضیحات', 'erfansanat')] = $message ?: __('ندارد', 'erfansanat');

        self::flushJsonAndRun(
            [
                'message'       => __('درخواست استعلام شما با موفقیت ثبت شد. کارشناسان فروش در اسرع وقت با شما تماس می‌گیرند.', 'erfansanat'),
                'tracking_code' => 'ES-RFQ-' . $postId,
            ],
            true,
            200,
            function () use ($emailFields): void {
                $this->sendNotificationEmail(__('استعلام قیمت جدید', 'erfansanat'), $emailFields);
            }
        );
    }

    /**
     * Send notification email to site admin.
     *
     * @param string $subjectTitle Email subject suffix.
     * @param array<string, string> $fields Key-value pairs.
     */
    protected function sendNotificationEmail(string $subjectTitle, array $fields): void {
        $configuredTo = function_exists('es_option') ? (string) es_option('email_contact', '') : '';
        $adminEmail   = (string) get_option('admin_email');
        $to           = is_email($configuredTo) ? $configuredTo : $adminEmail;
        if (!is_email($to)) {
            return;
        }

        $siteTitle = trim(preg_replace('/[\r\n]+/', ' ', wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES)));
        $cleanSubj = trim(preg_replace('/[\r\n]+/', ' ', $subjectTitle));
        $subject   = sprintf('[%s] %s', $siteTitle, $cleanSubj);

        $bodyRows = '';
        foreach ($fields as $label => $value) {
            $bodyRows .= sprintf(
                '<tr><td style="padding: 10px; font-weight: bold; border-bottom: 1px solid #e2e8f0; width: 140px; background: #f8fafc;">%s:</td><td style="padding: 10px; border-bottom: 1px solid #e2e8f0;">%s</td></tr>',
                esc_html((string) $label),
                nl2br(esc_html((string) $value))
            );
        }

        $body = sprintf(__('
            <div dir="rtl" style="font-family: Tahoma, Arial, sans-serif; font-size: 14px; line-height: 1.8; color: #1e293b; background: #f1f5f9; padding: 24px;">
                <div style="max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 12px; overflow: hidden; border: 1px solid #e2e8f0; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);">
                    <div style="background: #047857; color: #ffffff; padding: 20px 24px;">
                        <h2 style="margin: 0; font-size: 18px; font-weight: bold;">%s</h2>
                        <p style="margin: 4px 0 0; font-size: 12px; opacity: 0.9;">ارسال شده از طریق وب‌سایت عرفان صنعت اصفهان</p>
                    </div>
                    <div style="padding: 24px;">
                        <table style="width: 100%%; border-collapse: collapse; font-size: 13px;">
                            <tbody>
                                %s
                            </tbody>
                        </table>
                        <div style="margin-top: 24px; text-align: center;">
                            <a href="%s" rel="noopener noreferrer" style="display: inline-block; background: #047857; color: #ffffff; text-decoration: none; padding: 10px 20px; border-radius: 8px; font-weight: bold; font-size: 13px;">ورود به پیشخوان پیام‌ها در وردپرس</a>
                        </div>
                    </div>
                    <div style="background: #f8fafc; padding: 12px 24px; text-align: center; font-size: 11px; color: #64748b; border-top: 1px solid #e2e8f0;">
                        این ایمیل به صورت خودکار توسط سیستم مدیریت فرم‌های قالب عرفان صنعت ارسال شده است.
                    </div>
                </div>
            </div>
        ', 'erfansanat'), esc_html($cleanSubj), $bodyRows, esc_url(admin_url('admin.php?page=es-submissions')));

        $siteHost = preg_replace('/[^a-zA-Z0-9.-]/', '', (string) wp_parse_url(home_url(), PHP_URL_HOST)) ?: 'localhost';
        $fromAddr = is_email($adminEmail) ? $adminEmail : ('noreply@' . $siteHost);

        $headers = [
            'Content-Type: text/html; charset=UTF-8',
            'From: ' . $siteTitle . ' <' . $fromAddr . '>',
        ];

        if (function_exists('fastcgi_finish_request')) {
            self::sendMailFast($to, $subject, $body, $headers);
        } else {
            self::enqueueOrSendMail($to, $subject, $body, $headers);
        }
    }

    /**
     * Safely read and sanitize a single-line string POST field, ignoring array/non-string payloads.
     */
    private function getPostText(string $key, string $default = ''): string {
        if (!isset($_POST[$key]) || !is_string($_POST[$key])) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- private reader, only called after validateSecurity() verified the nonce
            return $default;
        }
        return sanitize_text_field(wp_unslash($_POST[$key])); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- private reader, only called after validateSecurity() verified the nonce
    }

    /**
     * Safely read and sanitize a multiline string POST field, ignoring array/non-string payloads.
     */
    private function getPostTextarea(string $key, string $default = ''): string {
        if (!isset($_POST[$key]) || !is_string($_POST[$key])) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- private reader, only called after validateSecurity() verified the nonce
            return $default;
        }
        return sanitize_textarea_field(wp_unslash($_POST[$key])); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- private reader, only called after validateSecurity() verified the nonce
    }

    /**
     * Safely read and sanitize an email POST field, ignoring array/non-string payloads.
     */
    private function getPostEmail(string $key): string {
        if (!isset($_POST[$key]) || !is_string($_POST[$key])) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- private reader, only called after validateSecurity() verified the nonce
            return '';
        }
        return sanitize_email(wp_unslash($_POST[$key])); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- private reader, only called after validateSecurity() verified the nonce
    }

    /**
     * Safely read and sanitize a URL POST field, ignoring array/non-string payloads.
     */
    private function getPostUrl(string $key): string {
        if (!isset($_POST[$key]) || !is_string($_POST[$key])) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- private reader, only called after validateSecurity() verified the nonce
            return '';
        }
        return esc_url_raw(trim((string) wp_unslash($_POST[$key]))); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- only called after validateSecurity(); esc_url_raw() sanitizes the URL
    }
}
