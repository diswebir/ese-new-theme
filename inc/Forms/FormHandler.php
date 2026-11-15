<?php
/**
 * Custom Form Handler Module.
 * Processes Contact, Recruitment, and Project Inquiry forms with anti-spam,
 * secure file uploads, database persistence, and email notifications.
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
            'menu_position'       => null,
            'supports'            => ['title'],
            'exclude_from_search' => true,
        ]);
    }

    /**
     * Validate security (Nonce & Honeypot).
     */
    protected function validateSecurity(): bool {
        // Honeypot trap check
        if (!empty($_POST[self::HONEYPOT_FIELD])) {
            return false;
        }

        // Check Nonce
        $nonce = $_POST[self::NONCE_FIELD] ?? $_REQUEST['nonce'] ?? '';
        if (wp_verify_nonce($nonce, self::NONCE_ACTION) || wp_verify_nonce($nonce, 'es_ajax_nonce') || wp_verify_nonce($nonce, 'erfansanat_nonce')) {
            return true;
        }

        return false;
    }

    /**
     * Handle Contact Form AJAX Submission.
     */
    public function handleContactSubmit(): void {
        if (!$this->validateSecurity()) {
            wp_send_json_error(['message' => __('اعتبارسنجی امنیتی ناموفق بود. لطفاً صفحه را مجدداً بارگذاری کنید.', 'erfansanat')], 403);
            return;
        }

        $name    = isset($_POST['name']) ? sanitize_text_field(wp_unslash($_POST['name'])) : '';
        $phone   = isset($_POST['phone']) ? sanitize_text_field(wp_unslash($_POST['phone'])) : '';
        $subject = isset($_POST['subject']) ? sanitize_text_field(wp_unslash($_POST['subject'])) : 'تماس با ما';
        $message = isset($_POST['message']) ? sanitize_textarea_field(wp_unslash($_POST['message'])) : '';
        $email   = isset($_POST['email']) ? sanitize_email(wp_unslash($_POST['email'])) : '';

        if (empty($name) || empty($phone) || empty($message)) {
            wp_send_json_error(['message' => __('لطفاً تمام فیلدهای الزامی (نام، شماره تماس و شرح درخواست) را تکمیل فرمایید.', 'erfansanat')], 400);
            return;
        }

        // Save submission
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
        update_post_meta($postId, '_es_email', $email);
        update_post_meta($postId, '_es_subject', $subject);
        update_post_meta($postId, '_es_message', $message);
        update_post_meta($postId, '_es_status', 'unread');
        update_post_meta($postId, '_es_ip', sanitize_text_field($_SERVER['REMOTE_ADDR'] ?? ''));

        // Dispatch Email Notification
        $this->sendNotificationEmail('پیام تماس و مشاوره جدید', [
            'نوع فرم'          => 'تماس و مشاوره',
            'نام و نام‌خانوادگی' => $name,
            'شماره تماس'       => $phone,
            'پست الکترونیکی'    => $email ?: 'ثبت نشده',
            'موضوع'            => $subject,
            'متن پیام'          => $message,
        ]);

        wp_send_json_success([
            'message' => __('درخواست شما با موفقیت ثبت گردید. کارشناسان فنی عرفان صنعت اصفهان در اسرع وقت با شما تماس خواهند گرفت.', 'erfansanat'),
        ]);
    }

    /**
     * Handle Recruitment Form AJAX Submission.
     */
    public function handleRecruitmentSubmit(): void {
        if (!$this->validateSecurity()) {
            wp_send_json_error(['message' => __('اعتبارسنجی امنیتی ناموفق بود. لطفاً صفحه را مجدداً بارگذاری کنید.', 'erfansanat')], 403);
            return;
        }

        $name     = isset($_POST['name']) ? sanitize_text_field(wp_unslash($_POST['name'])) : '';
        $phone    = isset($_POST['phone']) ? sanitize_text_field(wp_unslash($_POST['phone'])) : '';
        $position = isset($_POST['position']) ? sanitize_text_field(wp_unslash($_POST['position'])) : 'سایر تخصص‌ها';
        $notes    = isset($_POST['notes']) ? sanitize_textarea_field(wp_unslash($_POST['notes'])) : '';
        $email    = isset($_POST['email']) ? sanitize_email(wp_unslash($_POST['email'])) : '';

        if (empty($name) || empty($phone)) {
            wp_send_json_error(['message' => __('لطفاً فیلدهای الزامی (نام و شماره تماس) را تکمیل فرمایید.', 'erfansanat')], 400);
            return;
        }

        // Handle secure resume upload if provided
        $resumeUrl  = '';
        $resumePath = '';

        if (!empty($_FILES['resume']['name'])) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
            require_once ABSPATH . 'wp-admin/includes/media.php';
            require_once ABSPATH . 'wp-admin/includes/image.php';

            // Validate file extension and mime type
            $allowedMimes = [
                'pdf'  => 'application/pdf',
                'doc'  => 'application/msword',
                'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            ];

            // Validate file size (max 5MB)
            if ($_FILES['resume']['size'] > 5 * 1024 * 1024) {
                wp_send_json_error(['message' => __('حجم فایل رزومه نمی‌تواند بیشتر از ۵ مگابایت باشد.', 'erfansanat')], 400);
                return;
            }

            $uploadOverrides = [
                'test_form' => false,
                'mimes'     => $allowedMimes,
            ];

            $movefile = wp_handle_upload($_FILES['resume'], $uploadOverrides);

            if ($movefile && !isset($movefile['error'])) {
                $resumeUrl  = $movefile['url'];
                $resumePath = $movefile['file'];
            } else {
                wp_send_json_error(['message' => sprintf(__('خطا در آپلود فایل رزومه: %s', 'erfansanat'), $movefile['error'] ?? 'فرمت فایل مجاز نیست')], 400);
                return;
            }
        }

        // Save submission
        $postId = wp_insert_post([
            'post_type'   => self::POST_TYPE,
            'post_status' => 'publish',
            'post_title'  => sprintf('رزومه: %s - %s (%s)', $name, $position, current_time('Y-m-d H:i')),
        ]);

        if (is_wp_error($postId) || !$postId) {
            wp_send_json_error(['message' => __('خطا در ثبت اطلاعات در سامانه.', 'erfansanat')], 500);
            return;
        }

        update_post_meta($postId, '_es_form_type', 'recruitment');
        update_post_meta($postId, '_es_name', $name);
        update_post_meta($postId, '_es_phone', $phone);
        update_post_meta($postId, '_es_email', $email);
        update_post_meta($postId, '_es_subject', $position);
        update_post_meta($postId, '_es_message', $notes);
        update_post_meta($postId, '_es_resume_url', $resumeUrl);
        update_post_meta($postId, '_es_resume_path', $resumePath);
        update_post_meta($postId, '_es_status', 'unread');
        update_post_meta($postId, '_es_ip', sanitize_text_field($_SERVER['REMOTE_ADDR'] ?? ''));

        // Dispatch Email Notification
        $this->sendNotificationEmail('درخواست همکاری و ارسال رزومه جدید', [
            'نوع فرم'          => 'فرصت‌های شغلی و استخدام',
            'نام و نام‌خانوادگی' => $name,
            'شماره تماس'       => $phone,
            'موقعیت شغلی'      => $position,
            'توضیحات'          => $notes ?: 'ندارد',
            'فایل رزومه'        => $resumeUrl ? sprintf('<a href="%s" target="_blank">دانلود فایل رزومه</a>', esc_url($resumeUrl)) : 'پیوست نشده',
        ]);

        wp_send_json_success([
            'message' => __('رزومه و درخواست همکاری شما با موفقیت ثبت شد. تیم منابع انسانی عرفان صنعت اصفهان اطلاعات شما را بررسی و در صورت انطباق با شما تماس خواهد گرفت.', 'erfansanat'),
        ]);
    }

    /**
     * Handle quick inquiry submission.
     */
    public function handleInquirySubmit(): void {
        if (!$this->validateSecurity()) {
            wp_send_json_error(['message' => __('اعتبارسنجی امنیتی ناموفق بود.', 'erfansanat')], 403);
            return;
        }

        $name    = isset($_POST['name']) ? sanitize_text_field(wp_unslash($_POST['name'])) : '';
        $phone   = isset($_POST['phone']) ? sanitize_text_field(wp_unslash($_POST['phone'])) : '';
        $product = isset($_POST['product']) ? sanitize_text_field(wp_unslash($_POST['product'])) : 'استعلام قیمت';
        $message = isset($_POST['message']) ? sanitize_textarea_field(wp_unslash($_POST['message'])) : '';

        if (empty($name) || empty($phone)) {
            wp_send_json_error(['message' => __('لطفاً نام و شماره تماس خود را وارد فرمایید.', 'erfansanat')], 400);
            return;
        }

        $postId = wp_insert_post([
            'post_type'   => self::POST_TYPE,
            'post_status' => 'publish',
            'post_title'  => sprintf('استعلام: %s - %s (%s)', $name, $product, current_time('Y-m-d H:i')),
        ]);

        if (is_wp_error($postId) || !$postId) {
            wp_send_json_error(['message' => __('خطا در ثبت اطلاعات.', 'erfansanat')], 500);
            return;
        }

        update_post_meta($postId, '_es_form_type', 'inquiry');
        update_post_meta($postId, '_es_name', $name);
        update_post_meta($postId, '_es_phone', $phone);
        update_post_meta($postId, '_es_subject', $product);
        update_post_meta($postId, '_es_message', $message);
        update_post_meta($postId, '_es_status', 'unread');
        update_post_meta($postId, '_es_ip', sanitize_text_field($_SERVER['REMOTE_ADDR'] ?? ''));

        $this->sendNotificationEmail('استعلام قیمت جدید', [
            'نوع فرم'    => 'استعلام محصول',
            'نام'        => $name,
            'شماره تماس' => $phone,
            'محصول'      => $product,
            'توضیحات'    => $message ?: 'ندارد',
        ]);

        wp_send_json_success([
            'message' => __('درخواست استعلام شما با موفقیت ثبت شد. واحد فروش به زودی با شما تماس می‌گیرد.', 'erfansanat'),
        ]);
    }

    /**
     * Send notification email to site admin.
     *
     * @param string $subjectTitle Email subject suffix.
     * @param array<string, string> $fields Key-value pairs.
     */
    protected function sendNotificationEmail(string $subjectTitle, array $fields): void {
        $to = function_exists('es_option') ? es_option('email_contact', get_option('admin_email')) : get_option('admin_email');
        if (empty($to)) {
            $to = get_option('admin_email');
        }

        $siteTitle = get_bloginfo('name');
        $subject = sprintf('[%s] %s', $siteTitle, $subjectTitle);

        $bodyRows = '';
        foreach ($fields as $label => $value) {
            $bodyRows .= sprintf(
                '<tr><td style="padding: 10px; font-weight: bold; border-bottom: 1px solid #e2e8f0; width: 140px; background: #f8fafc;">%s:</td><td style="padding: 10px; border-bottom: 1px solid #e2e8f0;">%s</td></tr>',
                esc_html($label),
                $value
            );
        }

        $body = sprintf('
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
                            <a href="%s" style="display: inline-block; background: #047857; color: #ffffff; text-decoration: none; padding: 10px 20px; border-radius: 8px; font-weight: bold; font-size: 13px;">ورود به پیشخوان پیام‌ها در وردپرس</a>
                        </div>
                    </div>
                    <div style="background: #f8fafc; padding: 12px 24px; text-align: center; font-size: 11px; color: #64748b; border-top: 1px solid #e2e8f0;">
                        این ایمیل به صورت خودکار توسط سیستم مدیریت فرم‌های قالب عرفان صنعت ارسال شده است.
                    </div>
                </div>
            </div>
        ', esc_html($subjectTitle), $bodyRows, esc_url(admin_url('admin.php?page=es-submissions')));

        $headers = [
            'Content-Type: text/html; charset=UTF-8',
            'From: ' . $siteTitle . ' <' . (get_option('admin_email') ?: 'noreply@' . ($_SERVER['HTTP_HOST'] ?? 'localhost')) . '>',
        ];

        wp_mail($to, $subject, $body, $headers);
    }
}
