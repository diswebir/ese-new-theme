<?php
/**
 * Admin Submissions Manager Module.
 * Provides a dedicated WP Admin screen for managing form submissions,
 * viewing messages, securely downloading applicant resumes, and exporting sanitized CSV data.
 *
 * @package ErfanSanat\Theme
 */

namespace ErfanSanat\Theme\Admin;

use ErfanSanat\Theme\Forms\FormHandler;

defined('ABSPATH') || exit;

class SubmissionsManager {

    /**
     * Menu slug.
     */
    public const MENU_SLUG = 'es-submissions';
    public const UNREAD_COUNT_TRANSIENT = 'es_submissions_unread_count_v1';

    /**
     * Nonce action base.
     */
    public const NONCE_ACTION = 'es_submission_admin_action';

    /**
     * Canonical workflow statuses for product price inquiries.
     *
     * @return array<string, array{label:string,bg:string,color:string,border:string}>
     */
    public static function getInquiryStatuses(): array {
        return [
            'pending' => [
                'label'  => __('در انتظار بررسی', 'erfansanat'),
                'bg'     => '#fef3c7',
                'color'  => '#b45309',
                'border' => '#fde68a',
            ],
            'in_progress' => [
                'label'  => __('در حال بررسی و پیگیری', 'erfansanat'),
                'bg'     => '#e0f2fe',
                'color'  => '#0369a1',
                'border' => '#bae6fd',
            ],
            'quoted' => [
                'label'  => __('پاسخ داده شد / پیش‌فاکتور صادر شد', 'erfansanat'),
                'bg'     => '#ecfdf5',
                'color'  => '#047857',
                'border' => '#a7f3d0',
            ],
            'completed' => [
                'label'  => __('تایید نهایی / مختومه', 'erfansanat'),
                'bg'     => '#f1f5f9',
                'color'  => '#334155',
                'border' => '#cbd5e1',
            ],
        ];
    }

    /**
     * Initialize SubmissionsManager hooks.
     */
    public static function init(): void {
        $instance = new self();
        $instance->registerHooks();
    }

    /**
     * Register admin hooks.
     */
    public function registerHooks(): void {
        add_action('admin_menu', [$this, 'registerMenu']);
        add_action('admin_init', [$this, 'handleAdminActions']);
        add_action('admin_post_es_download_resume', [$this, 'handleDownloadResume']);
        add_action('wp_ajax_es_save_inquiry_result', [$this, 'handleAjaxSaveInquiryResult']);
        add_action('save_post_' . FormHandler::POST_TYPE, [$this, 'invalidateUnreadCount']);
        add_action('added_post_meta', [$this, 'invalidateUnreadCountOnMeta'], 10, 4);
        add_action('updated_post_meta', [$this, 'invalidateUnreadCountOnMeta'], 10, 4);
        add_action('deleted_post_meta', [$this, 'invalidateUnreadCountOnMeta'], 10, 4);
    }

    /**
     * Request-cached query for a customer's submitted price inquiries.
     *
     * @return \WP_Post[]
     */
    public static function getUserInquiries(int $userId, int $limit = 30): array {
        static $cache = [];
        if ($userId <= 0) {
            return [];
        }
        $cacheKey = $userId . '_' . $limit;
        if (array_key_exists($cacheKey, $cache)) {
            return $cache[$cacheKey];
        }

        $posts = get_posts([
            'post_type'      => FormHandler::POST_TYPE,
            'post_status'    => 'publish',
            'posts_per_page' => $limit,
            'orderby'        => 'date',
            'order'          => 'DESC',
            'meta_query'     => [
                'relation' => 'AND',
                [
                    'key'     => '_es_form_type',
                    'value'   => 'inquiry',
                    'compare' => '=',
                ],
                [
                    'key'     => '_es_user_id',
                    'value'   => (string) $userId,
                    'compare' => '=',
                ],
            ],
        ]);

        $cache[$cacheKey] = is_array($posts) ? $posts : [];
        return $cache[$cacheKey];
    }

    /**
     * Fetch grouped counts per form type in a single lightweight SQL query.
     *
     * @return array{all:int,contact:int,recruitment:int,inquiry:int}
     */
    protected function getFormTypeCounts(): array {
        global $wpdb;

        $counts = [
            'all'         => 0,
            'contact'     => 0,
            'recruitment' => 0,
            'inquiry'     => 0,
        ];

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT COALESCE(pm.meta_value, 'contact') AS form_type, COUNT(DISTINCT p.ID) AS total
                 FROM {$wpdb->posts} p
                 LEFT JOIN {$wpdb->postmeta} pm ON (p.ID = pm.post_id AND pm.meta_key = %s)
                 WHERE p.post_type = %s AND p.post_status = %s
                 GROUP BY pm.meta_value",
                '_es_form_type',
                FormHandler::POST_TYPE,
                'publish'
            )
        );

        if (is_array($rows)) {
            foreach ($rows as $row) {
                $total = (int) ($row->total ?? 0);
                $type  = (string) ($row->form_type ?? '');
                $counts['all'] += $total;
                if (isset($counts[$type])) {
                    $counts[$type] += $total;
                }
            }
        }

        return $counts;
    }

    /**
     * Fast submission count query without loading full post sets.
     */
    protected function countSubmissions(array $metaQuery = []): int {
        $args = [
            'post_type'              => FormHandler::POST_TYPE,
            'post_status'            => 'publish',
            'posts_per_page'         => 1,
            'fields'                 => 'ids',
            'no_found_rows'          => false,
            'update_post_meta_cache' => false,
            'update_post_term_cache' => false,
        ];
        if (!empty($metaQuery)) {
            $args['meta_query'] = $metaQuery;
        }
        $query = new \WP_Query($args);
        return (int) $query->found_posts;
    }

    /**
     * Build WP_Query meta_query clauses for submissions table and CSV export.
     *
     * @return array<int|string, mixed>
     */
    protected function buildSubmissionsMetaQuery(string $type, string $inqStatus = ''): array {
        $metaQuery = [];
        if ($type !== '' && $type !== 'all' && in_array($type, ['contact', 'recruitment', 'inquiry'], true)) {
            $metaQuery[] = [
                'key'     => '_es_form_type',
                'value'   => $type,
                'compare' => '=',
            ];
        }

        if ($type === 'inquiry' && $inqStatus !== '' && array_key_exists($inqStatus, self::getInquiryStatuses())) {
            $metaQuery['relation'] = 'AND';
            $metaQuery[] = [
                'key'     => '_es_inquiry_status',
                'value'   => $inqStatus,
                'compare' => '=',
            ];
        }

        return $metaQuery;
    }

    /**
     * Build a return URL that preserves the submissions tab, inquiry status filter, and pagination.
     */
    protected function getActionReturnUrl(string $notice = 'updated'): string {
        $type = isset($_POST['return_type']) ? sanitize_key(wp_unslash($_POST['return_type'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- only called from the POST row action after wp_verify_nonce('es_sub_action_' . $id)
        if (!in_array($type, ['contact', 'recruitment', 'inquiry'], true)) {
            $type = '';
        }
        $inqStatus = isset($_POST['return_inq_status']) ? sanitize_key(wp_unslash($_POST['return_inq_status'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- only called from the POST row action after wp_verify_nonce('es_sub_action_' . $id)
        if ($type !== 'inquiry' || !array_key_exists($inqStatus, self::getInquiryStatuses())) {
            $inqStatus = '';
        }
        $paged = isset($_POST['return_paged']) ? max(1, (int) $_POST['return_paged']) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- only called from the POST row action after wp_verify_nonce('es_sub_action_' . $id)
        $args  = [];
        if ($type !== '') {
            $args['type'] = $type;
        }
        if ($inqStatus !== '') {
            $args['inq_status'] = $inqStatus;
        }
        if ($paged > 1) {
            $args['paged'] = $paged;
        }
        if ($notice !== '') {
            $args[$notice] = 1;
        }

        $url = admin_url('admin.php?page=' . self::MENU_SLUG);
        return $args !== [] ? add_query_arg($args, $url) : $url;
    }

    /**
     * Format a Unix timestamp with a Jalali date and localized time.
     */
    protected function formatPersianDateTime(int $timestamp): string {
        if ($timestamp <= 0) {
            return '';
        }

        $date = function_exists('es_persian_date') ? es_persian_date($timestamp) : gmdate('Y/m/d', $timestamp);
        $time = function_exists('wp_date') ? wp_date('H:i', $timestamp) : gmdate('H:i', $timestamp);
        if (function_exists('es_fa_num')) {
            $time = es_fa_num($time);
        }

        return $date . ' · ' . $time;
    }

    /**
     * Parse a MySQL datetime string stored in the site's local timezone into a UTC Unix timestamp.
     */
    protected function parseLocalMysqlTimestamp(string $mysqlDateTime): int {
        $mysqlDateTime = trim($mysqlDateTime);
        if ($mysqlDateTime === '') {
            return 0;
        }

        $tz = function_exists('wp_timezone') ? wp_timezone() : new \DateTimeZone('UTC');
        $dt = \DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $mysqlDateTime, $tz);
        if ($dt instanceof \DateTimeImmutable) {
            return $dt->getTimestamp();
        }

        $ts = strtotime($mysqlDateTime);
        return $ts !== false ? $ts : 0;
    }

    /**
     * Invalidate the unread badge when a submission is created or its state changes.
     */
    public function invalidateUnreadCount(...$args): void {
        delete_transient(self::UNREAD_COUNT_TRANSIENT);
    }

    /**
     * Invalidate only when the unread/read status on a submission changes.
     */
    public function invalidateUnreadCountOnMeta($metaId, int $objectId, string $metaKey, $metaValue = null): void {
        if ($metaKey === '_es_status' && get_post_type($objectId) === FormHandler::POST_TYPE) {
            $this->invalidateUnreadCount();
        }
    }

    /**
     * Get count of unread submissions via a single lightweight COUNT SQL query.
     */
    protected function getUnreadCount(): int {
        $cached = get_transient(self::UNREAD_COUNT_TRANSIENT);
        if ($cached !== false) {
            return max(0, (int) $cached);
        }

        global $wpdb;
        if (isset($wpdb) && is_object($wpdb) && isset($wpdb->posts, $wpdb->postmeta) && method_exists($wpdb, 'get_var')) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $count = (int) $wpdb->get_var(
                $wpdb->prepare(
                    "SELECT COUNT(DISTINCT p.ID)
                     FROM {$wpdb->posts} p
                     INNER JOIN {$wpdb->postmeta} pm ON (p.ID = pm.post_id AND pm.meta_key = %s AND pm.meta_value = %s)
                     WHERE p.post_type = %s AND p.post_status = %s",
                    '_es_status',
                    'unread',
                    FormHandler::POST_TYPE,
                    'publish'
                )
            );
        } else {
            $count = $this->countSubmissions([
                [
                    'key'     => '_es_status',
                    'value'   => 'unread',
                    'compare' => '=',
                ],
            ]);
        }

        set_transient(self::UNREAD_COUNT_TRANSIENT, $count, MINUTE_IN_SECONDS);

        return $count;
    }

    /**
     * Validate that a stored resume path resolves strictly inside wp-content/uploads.
     */
    protected function resolveProtectedResumePath(int $submissionId): string {
        $rawPath = (string) get_post_meta($submissionId, '_es_resume_path', true);
        if ($rawPath === '') {
            return '';
        }

        $uploads = wp_upload_dir();
        if (empty($uploads['basedir'])) {
            return '';
        }

        $realBase = realpath($uploads['basedir']);
        $realFile = realpath($rawPath);
        if ($realBase === false || $realFile === false || !is_file($realFile)) {
            return '';
        }

        $normalizedBase = wp_normalize_path(untrailingslashit($realBase)) . '/';
        $normalizedFile = wp_normalize_path($realFile);

        if (!str_starts_with($normalizedFile, $normalizedBase)) {
            return '';
        }

        return $realFile;
    }

    /**
     * Escape dangerous spreadsheet formula prefixes in CSV cells.
     */
    protected function sanitizeCsvCell(mixed $val): string {
        $str = (string) $val;
        if ($str !== '' && preg_match('/^[=+\-@\t\r]/', $str)) {
            $str = "'" . $str;
        }
        return $str;
    }

    /**
     * Register Admin Menu Page.
     */
    public function registerMenu(): void {
        if (!current_user_can('manage_options')) {
            return;
        }

        $unread = $this->getUnreadCount();
        $badge = $unread > 0 ? sprintf(' <span class="update-plugins count-%1$d" style="background:#059669;color:#fff;border-radius:10px;padding:2px 7px;font-size:10px;font-weight:bold;"><span class="plugin-count">%1$d</span></span>', $unread) : '';

        add_menu_page(
            __('پیام‌ها و فرم‌ها', 'erfansanat'),
            __('پیام‌ها و فرم‌ها', 'erfansanat') . $badge,
            'manage_options',
            self::MENU_SLUG,
            [$this, 'renderPage'],
            'dashicons-email-alt',
            26
        );
    }

    /**
     * Handle Admin actions (POST for mutations, authenticated GET/POST for CSV export).
     */
    public function handleAdminActions(): void {
        $page = isset($_REQUEST['page']) ? sanitize_key(wp_unslash($_REQUEST['page'])) : '';
        if ($page !== self::MENU_SLUG) {
            return;
        }

        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('دسترسی غیرمجاز.', 'erfansanat'), '', ['response' => 403]);
        }

        // Handle POST row mutations with strict per-item nonce & post_type guard
        if (strtoupper(sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD'] ?? ''))) === 'POST' && isset($_POST['es_sub_action'])) {
            $action = sanitize_key(wp_unslash($_POST['es_sub_action']));
            $id     = isset($_POST['id']) ? (int) $_POST['id'] : 0;
            $nonce  = isset($_POST['_wpnonce']) ? sanitize_text_field(wp_unslash($_POST['_wpnonce'])) : '';

            if ($id <= 0 || !wp_verify_nonce($nonce, 'es_sub_action_' . $id)) {
                wp_die(esc_html__('اعتبارسنجی امنیتی نامعتبر است.', 'erfansanat'), '', ['response' => 403]);
            }

            if (get_post_type($id) !== FormHandler::POST_TYPE) {
                wp_die(esc_html__('شناسه پیام نامعتبر است.', 'erfansanat'), '', ['response' => 403]);
            }

            if ($action === 'delete') {
                $safeResumePath = $this->resolveProtectedResumePath($id);
                if ($safeResumePath !== '') {
                    @unlink($safeResumePath);
                }
                wp_delete_post($id, true);
                wp_safe_redirect($this->getActionReturnUrl('deleted'));
                exit;
            }

            if ($action === 'mark_read') {
                update_post_meta($id, '_es_status', 'read');
                wp_safe_redirect($this->getActionReturnUrl());
                exit;
            }

            if ($action === 'mark_unread') {
                update_post_meta($id, '_es_status', 'unread');
                wp_safe_redirect($this->getActionReturnUrl());
                exit;
            }

            if ($action === 'save_inquiry_result') {
                $rawStatus = isset($_POST['es_inquiry_status']) ? sanitize_key(wp_unslash($_POST['es_inquiry_status'])) : 'pending';
                $adminNote = isset($_POST['es_admin_note']) ? sanitize_textarea_field(wp_unslash($_POST['es_admin_note'])) : '';
                $notify    = !empty($_POST['es_notify_customer']);

                $result = $this->persistInquiryResult($id, $rawStatus, $adminNote);

                if ($notify) {
                    $this->sendCustomerOutcomeEmail($id, $result['status_key'], $result['admin_note']);
                }

                wp_safe_redirect($this->getActionReturnUrl());
                exit;
            }

            wp_die(esc_html__('عملیات نامعتبر است.', 'erfansanat'), '', ['response' => 400]);
        }

        // Export CSV action
        $getAction = isset($_GET['action']) ? sanitize_key(wp_unslash($_GET['action'])) : '';
        if ($getAction === 'export_csv') {
            $nonce = isset($_GET['_wpnonce']) ? sanitize_text_field(wp_unslash($_GET['_wpnonce'])) : '';
            if (!wp_verify_nonce($nonce, self::NONCE_ACTION . '_export_csv')) {
                wp_die(esc_html__('اعتبارسنجی امنیتی نامعتبر است.', 'erfansanat'), '', ['response' => 403]);
            }
            $this->exportCsv();
            exit;
        }
    }

    /**
     * Persist inquiry outcome status and admin response note cleanly.
     *
     * @return array{status_key:string,status_meta:array{label:string,bg:string,color:string,border:string},admin_note:string,responded_at:string}
     */
    protected function persistInquiryResult(int $id, string $rawStatus, string $adminNote): array {
        $statuses   = self::getInquiryStatuses();
        $newStatus  = array_key_exists($rawStatus, $statuses) ? $rawStatus : 'pending';
        $respondedAt = current_time('mysql');

        update_post_meta($id, '_es_inquiry_status', $newStatus);
        update_post_meta($id, '_es_admin_note', $adminNote);
        update_post_meta($id, '_es_responded_at', $respondedAt);
        update_post_meta($id, '_es_responded_by', get_current_user_id());
        update_post_meta($id, '_es_status', 'read');

        return [
            'status_key'   => $newStatus,
            'status_meta'  => $statuses[$newStatus],
            'admin_note'   => $adminNote,
            'responded_at' => $respondedAt,
        ];
    }

    /**
     * Instant AJAX handler for saving admin inquiry outcome & flushing before customer email.
     */
    public function handleAjaxSaveInquiryResult(): void {
        if (!is_user_logged_in() || !current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('دسترسی غیرمجاز.', 'erfansanat')], 403);
            return;
        }

        $nonce = isset($_POST['nonce']) ? sanitize_text_field(wp_unslash($_POST['nonce'])) : '';
        if (!wp_verify_nonce($nonce, 'es_admin_inquiry_nonce')) {
            wp_send_json_error(['message' => __('اعتبارسنجی امنیتی ناموفق بود.', 'erfansanat')], 403);
            return;
        }

        $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        if ($id <= 0 || get_post_type($id) !== FormHandler::POST_TYPE) {
            wp_send_json_error(['message' => __('شناسه استعلام نامعتبر است.', 'erfansanat')], 400);
            return;
        }

        $rawStatus = isset($_POST['es_inquiry_status']) ? sanitize_key(wp_unslash($_POST['es_inquiry_status'])) : 'pending';
        $adminNote = isset($_POST['es_admin_note']) ? sanitize_textarea_field(wp_unslash($_POST['es_admin_note'])) : '';
        $notify    = !empty($_POST['es_notify_customer']);

        $result               = $this->persistInquiryResult($id, $rawStatus, $adminNote);
        $respondedAtFormatted = $this->formatPersianDateTime($this->parseLocalMysqlTimestamp($result['responded_at']));

        FormHandler::flushJsonAndRun(
            [
                'id'           => $id,
                'status_key'   => $result['status_key'],
                'status_meta'  => $result['status_meta'],
                'admin_note'   => $result['admin_note'],
                'responded_at' => $respondedAtFormatted,
                'message'      => __('نتیجه و توضیحات با موفقیت ثبت شد.', 'erfansanat'),
            ],
            true,
            200,
            function () use ($id, $result, $notify): void {
                if ($notify) {
                    $this->sendCustomerOutcomeEmail($id, $result['status_key'], $result['admin_note']);
                }
            }
        );
    }

    /**
     * Resolve customer email from submission meta or linked WordPress user account.
     */
    protected function resolveCustomerEmail(int $submissionId): string {
        $email = sanitize_email((string) get_post_meta($submissionId, '_es_email', true));
        if (is_email($email)) {
            return $email;
        }

        $userId = (int) get_post_meta($submissionId, '_es_user_id', true);
        if ($userId > 0) {
            $user = get_userdata($userId);
            if ($user instanceof \WP_User && is_email($user->user_email)) {
                return sanitize_email($user->user_email);
            }
        }

        return '';
    }

    /**
     * Send outcome notification email to customer when admin updates an inquiry result.
     */
    protected function sendCustomerOutcomeEmail(int $id, string $statusKey, string $adminNote): void {
        $to = $this->resolveCustomerEmail($id);
        if (!is_email($to)) {
            return;
        }

        $statuses    = self::getInquiryStatuses();
        $statusLabel = $statuses[$statusKey]['label'] ?? __('به‌روزرسانی شد', 'erfansanat');
        $name        = (string) get_post_meta($id, '_es_name', true) ?: __('مشتری گرامی', 'erfansanat');
        $product     = (string) get_post_meta($id, '_es_subject', true) ?: __('استعلام محصول', 'erfansanat');
        $trackCode   = 'ES-RFQ-' . $id;
        $accountUrl  = function_exists('es_wc_account_url')
            ? add_query_arg('tab', 'inquiries', es_wc_account_url())
            : add_query_arg('tab', 'inquiries', home_url('/my-account/'));

        $siteTitle  = trim(preg_replace('/[\r\n]+/', ' ', wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES)));
        $adminEmail = (string) get_option('admin_email');
        $siteHost   = preg_replace('/[^a-zA-Z0-9.-]/', '', (string) wp_parse_url(home_url(), PHP_URL_HOST)) ?: 'localhost';
        $fromAddr   = is_email($adminEmail) ? $adminEmail : ('noreply@' . $siteHost);

        $subject = sprintf(__('[%s] به‌روزرسانی نتیجه استعلام %s', 'erfansanat'), $siteTitle, $trackCode);

        $noteHtml = $adminNote !== ''
            ? __('<tr><td style="padding:10px;font-weight:bold;border-bottom:1px solid #e2e8f0;width:140px;background:#f8fafc;">توضیحات کارشناس:</td><td style="padding:10px;border-bottom:1px solid #e2e8f0;">', 'erfansanat') . nl2br(esc_html($adminNote)) . '</td></tr>'
            : '';

        $body = sprintf(
            __('<div dir="rtl" style="font-family:Tahoma,Arial,sans-serif;font-size:14px;line-height:1.8;color:#1e293b;background:#f1f5f9;padding:24px;">
                <div style="max-width:600px;margin:0 auto;background:#fff;border-radius:12px;overflow:hidden;border:1px solid #e2e8f0;">
                    <div style="background:#047857;color:#fff;padding:20px 24px;">
                        <h2 style="margin:0;font-size:18px;font-weight:bold;">نتیجه استعلام قیمت شما به‌روزرسانی شد</h2>
                        <p style="margin:4px 0 0;font-size:12px;opacity:0.9;">کد پیگیری: %s</p>
                    </div>
                    <div style="padding:24px;">
                        <p style="margin:0 0 14px;">%s عزیز، سلام</p>
                        <table style="width:100%%;border-collapse:collapse;font-size:13px;">
                            <tbody>
                                <tr><td style="padding:10px;font-weight:bold;border-bottom:1px solid #e2e8f0;width:140px;background:#f8fafc;">محصول مورد نظر:</td><td style="padding:10px;border-bottom:1px solid #e2e8f0;">%s</td></tr>
                                <tr><td style="padding:10px;font-weight:bold;border-bottom:1px solid #e2e8f0;width:140px;background:#f8fafc;">وضعیت جدید:</td><td style="padding:10px;border-bottom:1px solid #e2e8f0;font-weight:bold;color:#047857;">%s</td></tr>
                                %s
                            </tbody>
                        </table>
                        <div style="margin-top:22px;text-align:center;">
                            <a href="%s" rel="noopener noreferrer" style="display:inline-block;background:#047857;color:#fff;text-decoration:none;padding:10px 20px;border-radius:8px;font-weight:bold;font-size:13px;">مشاهده در پروفایل کاربری</a>
                        </div>
                    </div>
                </div>
            </div>', 'erfansanat'),
            esc_html($trackCode),
            esc_html($name),
            esc_html($product),
            esc_html($statusLabel),
            $noteHtml,
            esc_url($accountUrl)
        );

        $headers = [
            'Content-Type: text/html; charset=UTF-8',
            'From: ' . $siteTitle . ' <' . $fromAddr . '>',
        ];

        if (function_exists('fastcgi_finish_request') && wp_doing_ajax()) {
            FormHandler::sendMailFast($to, $subject, $body, $headers);
        } else {
            FormHandler::enqueueOrSendMail($to, $subject, $body, $headers);
        }
    }

    /**
     * Authenticated admin proxy to stream protected resume files cleanly.
     */
    public function handleDownloadResume(): void {
        if (!is_user_logged_in() || !current_user_can('manage_options')) {
            wp_die(esc_html__('دسترسی غیرمجاز.', 'erfansanat'), '', ['response' => 403]);
        }

        $id    = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        $nonce = isset($_GET['_wpnonce']) ? sanitize_text_field(wp_unslash($_GET['_wpnonce'])) : '';

        if ($id <= 0 || !wp_verify_nonce($nonce, 'es_download_resume_' . $id)) {
            wp_die(esc_html__('اعتبارسنجی امنیتی نامعتبر است.', 'erfansanat'), '', ['response' => 403]);
        }

        if (get_post_type($id) !== FormHandler::POST_TYPE) {
            wp_die(esc_html__('شناسه پیام نامعتبر است.', 'erfansanat'), '', ['response' => 403]);
        }

        $safePath = $this->resolveProtectedResumePath($id);
        if ($safePath === '' || !is_readable($safePath)) {
            wp_die(esc_html__('فایل رزومه یافت نشد.', 'erfansanat'), '', ['response' => 404]);
        }

        $fileName = sanitize_file_name(wp_basename($safePath));
        $checked  = wp_check_filetype($fileName);
        $origName = sanitize_file_name((string) get_post_meta($id, '_es_resume_name', true));
        if ($origName !== '' && strtolower(pathinfo($origName, PATHINFO_EXTENSION)) === strtolower(pathinfo($fileName, PATHINFO_EXTENSION))) {
            $fileName = $origName;
        }
        $mimeType = !empty($checked['type']) ? $checked['type'] : 'application/octet-stream';

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        header('Content-Type: ' . $mimeType);
        header('X-Content-Type-Options: nosniff');
        header('Content-Disposition: ' . self::contentDispositionHeader($fileName));
        header('Content-Length: ' . (string) filesize($safePath));
        header('Cache-Control: private, no-store, max-age=0');

        readfile($safePath);
        exit;
    }

    /**
     * Content-Disposition value for a download name (RFC 6266 / RFC 5987):
     * an ASCII-only filename="" fallback for old clients plus filename*=UTF-8''
     * with the percent-encoded original, so Persian names survive in every browser.
     */
    public static function contentDispositionHeader(string $fileName): string {
        $ext      = strtolower((string) pathinfo($fileName, PATHINFO_EXTENSION));
        $base     = (string) pathinfo($fileName, PATHINFO_FILENAME);
        $fallback = trim((string) preg_replace('/[^A-Za-z0-9._-]+/', '-', $base), '-.');
        if ($fallback === '') {
            $fallback = 'resume';
        }
        if ($ext !== '' && preg_match('/^[a-z0-9]+$/', $ext) === 1) {
            $fallback .= '.' . $ext;
        }

        return 'attachment; filename="' . $fallback . '"; filename*=UTF-8\'\'' . rawurlencode($fileName);
    }

    /**
     * Export submissions to CSV with UTF-8 BOM and formula neutralization.
     */
    public function exportCsv(): void {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('دسترسی غیرمجاز.', 'erfansanat'), '', ['response' => 403]);
        }

        $type      = isset($_GET['type']) ? sanitize_key(wp_unslash($_GET['type'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only list filter / notice flag, no state change
        $inqStatus = isset($_GET['inq_status']) ? sanitize_key(wp_unslash($_GET['inq_status'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only list filter / notice flag, no state change
        $metaQuery = $this->buildSubmissionsMetaQuery($type, $inqStatus);

        $submissions = get_posts([
            'post_type'      => FormHandler::POST_TYPE,
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'orderby'        => 'date',
            'order'          => 'DESC',
            'meta_query'     => $metaQuery,
        ]);

        $filename = 'submissions-' . wp_date('Y-m-d-His') . '.csv';

        header('Content-Type: text/csv; charset=UTF-8');
        header('X-Content-Type-Options: nosniff');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $out = fopen('php://output', 'w');
        fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));

        fputcsv($out, [__('شناسه', 'erfansanat'), __('تاریخ ثبت', 'erfansanat'), __('نوع فرم', 'erfansanat'), __('نام و نام‌خانوادگی', 'erfansanat'), __('سازمان / شرکت', 'erfansanat'), __('شماره تماس', 'erfansanat'), __('ایمیل', 'erfansanat'), __('موضوع / موقعیت', 'erfansanat'), __('فایل رزومه', 'erfansanat'), __('وضعیت', 'erfansanat'), __('وضعیت استعلام', 'erfansanat'), __('نتیجه / توضیحات ادمین', 'erfansanat'), __('متن پیام', 'erfansanat')]);

        $inquiryStatuses = self::getInquiryStatuses();

        foreach ($submissions as $post) {
            $formType     = get_post_meta($post->ID, '_es_form_type', true) ?: __('تماس', 'erfansanat');
            $name         = get_post_meta($post->ID, '_es_name', true);
            $organization = get_post_meta($post->ID, '_es_organization', true);
            $phone        = get_post_meta($post->ID, '_es_phone', true);
            $email        = $this->resolveCustomerEmail((int) $post->ID);
            $subject      = get_post_meta($post->ID, '_es_subject', true);
            $resumeName   = get_post_meta($post->ID, '_es_resume_name', true)
                ?: ($this->resolveProtectedResumePath($post->ID) !== '' ? wp_basename((string) get_post_meta($post->ID, '_es_resume_path', true)) : '');
            $status       = get_post_meta($post->ID, '_es_status', true) === 'read' ? __('خوانده شده', 'erfansanat') : __('جدید', 'erfansanat');
            $inqStatusKey = (string) get_post_meta($post->ID, '_es_inquiry_status', true) ?: 'pending';
            $inqStatusLbl = $formType === 'inquiry' ? ($inquiryStatuses[$inqStatusKey]['label'] ?? $inqStatusKey) : '—';
            $adminNote    = $formType === 'inquiry' ? (string) get_post_meta($post->ID, '_es_admin_note', true) : '';
            $message      = get_post_meta($post->ID, '_es_message', true);

            fputcsv($out, [
                $this->sanitizeCsvCell($post->ID),
                $this->sanitizeCsvCell($this->formatPersianDateTime((int) get_post_time('U', true, $post))),
                $this->sanitizeCsvCell($formType),
                $this->sanitizeCsvCell($name),
                $this->sanitizeCsvCell($organization),
                $this->sanitizeCsvCell($phone),
                $this->sanitizeCsvCell($email),
                $this->sanitizeCsvCell($subject),
                $this->sanitizeCsvCell($resumeName),
                $this->sanitizeCsvCell($status),
                $this->sanitizeCsvCell($inqStatusLbl),
                $this->sanitizeCsvCell($adminNote),
                $this->sanitizeCsvCell($message),
            ]);
        }

        fclose($out);
        exit;
    }

    /**
     * Render Submissions Manager page.
     */
    public function renderPage(): void {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('دسترسی غیرمجاز.', 'erfansanat'), '', ['response' => 403]);
        }

        $currentTab = isset($_GET['type']) ? sanitize_key(wp_unslash($_GET['type'])) : 'all'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only list filter / notice flag, no state change
        if (!in_array($currentTab, ['all', 'contact', 'recruitment', 'inquiry'], true)) {
            $currentTab = 'all';
        }
        $inquiryStatuses = self::getInquiryStatuses();
        $inqFilter       = isset($_GET['inq_status']) ? sanitize_key(wp_unslash($_GET['inq_status'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only list filter / notice flag, no state change
        if ($inqFilter !== '' && !array_key_exists($inqFilter, $inquiryStatuses)) {
            $inqFilter = '';
        }
        $paged   = max(1, (int) ($_GET['paged'] ?? 1)); // phpcs:ignore WordPress.Security.NonceVerification.Recommended,WordPress.Security.ValidatedSanitizedInput.MissingUnslash,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- read-only page number, (int) cast
        $perPage = 20;

        $metaQuery = $this->buildSubmissionsMetaQuery($currentTab, $inqFilter);

        $query = new \WP_Query([
            'post_type'      => FormHandler::POST_TYPE,
            'post_status'    => 'publish',
            'posts_per_page' => $perPage,
            'paged'          => $paged,
            'orderby'        => 'date',
            'order'          => 'DESC',
            'meta_query'     => $metaQuery,
        ]);

        $totalSubmissions = (int) $query->found_posts;
        $totalPages       = (int) $query->max_num_pages;

        $typeCounts   = $this->getFormTypeCounts();
        $countAll     = $typeCounts['all'];
        $countContact = $typeCounts['contact'];
        $countRecruit = $typeCounts['recruitment'];
        $countInquiry = $typeCounts['inquiry'];
        ?>
        <div class="wrap" dir="rtl" style="font-family: inherit; max-width: 1320px;">
            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px; border-bottom: 1px solid #dcdcde; padding-bottom: 12px;">
                <h1 style="display: inline-flex; align-items: center; gap: 8px; font-weight: 800; font-size: 22px; color: #047857;">
                    <span class="dashicons dashicons-email-alt" style="font-size: 28px; width: 28px; height: 28px;"></span>
                    <?php esc_html_e('پیام‌ها و فرم‌های دریافتی', 'erfansanat'); ?>
                </h1>
                <div>
                    <a href="<?php echo esc_url(wp_nonce_url(admin_url('admin.php?page=' . self::MENU_SLUG . '&action=export_csv' . ($currentTab !== 'all' ? '&type=' . $currentTab : '') . ($currentTab === 'inquiry' && $inqFilter !== '' ? '&inq_status=' . $inqFilter : '')), self::NONCE_ACTION . '_export_csv')); ?>" class="button button-secondary" style="display: inline-flex; align-items: center; gap: 4px; border-color: #059669; color: #047857; font-weight: bold;">
                        <span class="dashicons dashicons-download" style="line-height: 1.4;"></span>
                        <?php esc_html_e('خروجی اکسل (CSV)', 'erfansanat'); ?>
                    </a>
                </div>
            </div>

            <?php if (isset($_GET['deleted'])): // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only list filter / notice flag, no state change ?>
                <div class="notice notice-success is-dismissible"><p><?php esc_html_e('پیام با موفقیت حذف گردید.', 'erfansanat'); ?></p></div>
            <?php elseif (isset($_GET['updated'])): // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only list filter / notice flag, no state change ?>
                <div class="notice notice-success is-dismissible"><p><?php esc_html_e('وضعیت پیام با موفقیت به‌روزرسانی شد.', 'erfansanat'); ?></p></div>
            <?php endif; ?>

            <ul class="subsubsub" style="margin-bottom: 12px; font-size: 13px;">
                <li><a href="<?php echo esc_url(admin_url('admin.php?page=' . self::MENU_SLUG)); ?>" class="<?php echo $currentTab === 'all' ? 'current' : ''; ?>">همه <span class="count">(<?php echo esc_html((string) $countAll); ?>)</span></a> |</li>
                <li><a href="<?php echo esc_url(admin_url('admin.php?page=' . self::MENU_SLUG . '&type=contact')); ?>" class="<?php echo $currentTab === 'contact' ? 'current' : ''; ?>">پیام‌های تماس <span class="count">(<?php echo esc_html((string) $countContact); ?>)</span></a> |</li>
                <li><a href="<?php echo esc_url(admin_url('admin.php?page=' . self::MENU_SLUG . '&type=recruitment')); ?>" class="<?php echo $currentTab === 'recruitment' ? 'current' : ''; ?>">استخدام و رزومه‌ها <span class="count">(<?php echo esc_html((string) $countRecruit); ?>)</span></a> |</li>
                <li><a href="<?php echo esc_url(admin_url('admin.php?page=' . self::MENU_SLUG . '&type=inquiry')); ?>" class="<?php echo $currentTab === 'inquiry' ? 'current' : ''; ?>">استعلام قیمت <span class="count">(<?php echo esc_html((string) $countInquiry); ?>)</span></a></li>
            </ul>

            <?php if ($currentTab === 'inquiry'): ?>
                <div style="clear:both; display:flex; flex-wrap:wrap; align-items:center; gap:6px; margin-bottom:14px; padding:10px 12px; background:#fff; border:1px solid #e2e8f0; border-radius:8px;">
                    <span style="font-size:12px; font-weight:bold; color:#334155; margin-left:4px;"><?php esc_html_e('فیلتر وضعیت استعلام:', 'erfansanat'); ?></span>
                    <a href="<?php echo esc_url(admin_url('admin.php?page=' . self::MENU_SLUG . '&type=inquiry')); ?>" class="button button-small <?php echo $inqFilter === '' ? 'button-primary' : ''; ?>"><?php esc_html_e('همه استعلام‌ها', 'erfansanat'); ?></a>
                    <?php foreach ($inquiryStatuses as $fKey => $fMeta): ?>
                        <a href="<?php echo esc_url(admin_url('admin.php?page=' . self::MENU_SLUG . '&type=inquiry&inq_status=' . $fKey)); ?>" class="button button-small <?php echo $inqFilter === $fKey ? 'button-primary' : ''; ?>">
                            <?php echo esc_html($fMeta['label']); ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="tablenav top">
                <div class="alignleft actions">
                    <span class="displaying-num"><?php printf(esc_html__('%d مورد', 'erfansanat'), (int) $totalSubmissions); ?></span>
                </div>
            </div>

            <table class="wp-list-table widefat fixed striped posts" style="border-radius: 8px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.06);">
                <thead>
                    <tr>
                        <th style="width: 50px; text-align: center;">شناسه</th>
                        <th style="width: 140px;">فرستنده</th>
                        <th style="width: 110px;">شماره تماس</th>
                        <th style="width: 90px; text-align: center;">نوع فرم</th>
                        <th style="width: 150px;">موضوع / سمت</th>
                        <th>شرح پیام / رزومه</th>
                        <th style="width: 120px; text-align: center;">تاریخ ثبت</th>
                        <th style="width: 70px; text-align: center;">وضعیت</th>
                        <th style="width: 110px; text-align: center;">عملیات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($query->have_posts()): ?>
                        <?php
                        while ($query->have_posts()): $query->the_post();
                            $id           = get_the_ID();
                            $formType     = get_post_meta($id, '_es_form_type', true) ?: 'contact';
                            $name         = get_post_meta($id, '_es_name', true) ?: get_the_title();
                            $organization = get_post_meta($id, '_es_organization', true);
                            $city         = get_post_meta($id, '_es_city', true);
                            $quantity     = get_post_meta($id, '_es_quantity', true);
                            $inquiryType  = get_post_meta($id, '_es_inquiry_type', true);
                            $pageUrl      = get_post_meta($id, '_es_page_url', true);
                            $inqStatusKey = (string) get_post_meta($id, '_es_inquiry_status', true) ?: 'pending';
                            if (!array_key_exists($inqStatusKey, $inquiryStatuses)) {
                                $inqStatusKey = 'pending';
                            }
                            $inqStatusMeta = $inquiryStatuses[$inqStatusKey];
                            $adminNote     = (string) get_post_meta($id, '_es_admin_note', true);
                            $respondedAtRaw = (string) get_post_meta($id, '_es_responded_at', true);
                            $respondedAtTs  = $this->parseLocalMysqlTimestamp($respondedAtRaw);
                            $respondedAt    = $respondedAtTs > 0 ? $this->formatPersianDateTime($respondedAtTs) : '';
                            $phone         = get_post_meta($id, '_es_phone', true) ?: '—';
                            $email         = $this->resolveCustomerEmail($id);
                            $subject       = get_post_meta($id, '_es_subject', true) ?: '—';
                            $message       = get_post_meta($id, '_es_message', true);
                            $hasResume     = $this->resolveProtectedResumePath($id) !== '';
                            $legacyUrl     = !$hasResume ? (string) get_post_meta($id, '_es_resume_url', true) : '';
                            $status        = get_post_meta($id, '_es_status', true) ?: 'unread';

                            $typeBadge = match ($formType) {
                                'recruitment' => __('<span style="background: #e0f2fe; color: #0284c7; padding: 2px 8px; border-radius: 6px; font-size: 11px; font-weight: bold;">استخدام</span>', 'erfansanat'),
                                'inquiry'     => __('<span style="background: #fef3c7; color: #b45309; padding: 2px 8px; border-radius: 6px; font-size: 11px; font-weight: bold;">استعلام</span>', 'erfansanat'),
                                default       => __('<span style="background: #ecfdf5; color: #047857; padding: 2px 8px; border-radius: 6px; font-size: 11px; font-weight: bold;">تماس</span>', 'erfansanat'),
                            };

                            $statusBadge = $status === 'read'
                                ? __('<span style="color: #64748b; font-size: 11px;">خوانده شده</span>', 'erfansanat')
                                : __('<span style="background: #ef4444; color: #fff; padding: 1px 6px; border-radius: 4px; font-size: 10px; font-weight: bold;">جدید</span>', 'erfansanat');

                            $inquiryPayload = ($formType === 'inquiry') ? [
                                'id'            => $id,
                                'tracking_code' => 'ES-RFQ-' . $id,
                                'date'          => $this->formatPersianDateTime((int) get_post_time('U', true)),
                                'name'          => (string) $name,
                                'phone'         => (string) $phone,
                                'email'         => (string) $email,
                                'city'          => (string) $city,
                                'organization'  => (string) $organization,
                                'subject'       => (string) $subject,
                                'inquiry_type'  => (string) $inquiryType,
                                'quantity'      => (string) $quantity,
                                'page_url'      => esc_url_raw((string) $pageUrl),
                                'message'       => (string) $message,
                                'status_key'    => $inqStatusKey,
                                'admin_note'    => $adminNote,
                                'responded_at'  => $respondedAt,
                                'has_email'     => is_email($email),
                            ] : null;
                        ?>
                            <tr data-es-sub-row="<?php echo esc_attr((string) $id); ?>" style="<?php echo $status === 'unread' ? 'background: #f0fdf4;' : ''; ?>">
                                <td style="text-align: center; font-family: monospace; font-weight: bold;"><?php echo esc_html((string) $id); ?></td>
                                <td>
                                    <strong><?php echo esc_html((string) $name); ?></strong>
                                    <?php if ($organization): ?>
                                        <div style="font-size: 11px; color: #047857; font-weight: 600;"><?php echo esc_html((string) $organization); ?></div>
                                    <?php endif; ?>
                                    <?php if ($city): ?>
                                        <div style="font-size: 11px; color: #334155; font-weight: 600;">شهر: <?php echo esc_html((string) $city); ?></div>
                                    <?php endif; ?>
                                    <?php if ($email): ?>
                                        <div style="font-size: 11px; color: #64748b; direction: ltr; text-align: right;"><?php echo esc_html((string) $email); ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php
                                    $phoneClean = function_exists('es_clean_phone')
                                        ? es_clean_phone((string) $phone)
                                        : (string) preg_replace('/[^0-9+]/', '', (string) $phone);
                                    if ($phoneClean !== '') :
                                    ?>
                                        <a href="tel:<?php echo esc_attr($phoneClean); ?>" style="font-family: monospace; font-weight: bold; color: #047857; direction: ltr; display: inline-block;">
                                            <?php echo esc_html((string) $phone); ?>
                                        </a>
                                    <?php else : ?>
                                        <span style="font-family: monospace; font-weight: bold; color: #64748b; direction: ltr; display: inline-block;">
                                            <?php echo esc_html((string) $phone); ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align: center;"><?php echo wp_kses_post($typeBadge); ?></td>
                                <td>
                                    <span style="font-size: 12px; font-weight: bold; color: #334155;"><?php echo esc_html((string) $subject); ?></span>
                                    <?php if ($inquiryType): ?>
                                        <div style="font-size: 10.5px; color: #b45309; font-weight: bold; margin-top: 2px;"><?php echo esc_html((string) $inquiryType); ?></div>
                                    <?php endif; ?>
                                    <?php if ($quantity): ?>
                                        <div style="font-size: 10.5px; color: #475569; margin-top: 2px;">تعداد/متراژ: <?php echo esc_html((string) $quantity); ?></div>
                                    <?php endif; ?>
                                    <?php if ($pageUrl): ?>
                                        <div style="margin-top: 4px;">
                                            <a href="<?php echo esc_url((string) $pageUrl); ?>" target="_blank" rel="noopener noreferrer" style="font-size: 10.5px; color: #047857; text-decoration: underline;">
                                                <?php esc_html_e('مشاهده صفحه مبدأ ↗', 'erfansanat'); ?>
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($hasResume):
                                        $dlUrl = wp_nonce_url(admin_url('admin-post.php?action=es_download_resume&id=' . $id), 'es_download_resume_' . $id);
                                    ?>
                                        <div style="margin-bottom: 4px;">
                                            <a href="<?php echo esc_url($dlUrl); ?>" rel="noopener noreferrer" class="button button-small" style="background: #0284c7; color: #fff; border: 0; font-weight: bold; font-size: 11px; border-radius: 4px;">
                                                <span class="dashicons dashicons-paperclip" style="font-size: 14px; vertical-align: middle;"></span>
                                                <?php esc_html_e('دانلود امن رزومه متقاضی', 'erfansanat'); ?>
                                            </a>
                                        </div>
                                    <?php elseif ($legacyUrl !== ''): ?>
                                        <div style="margin-bottom: 4px;">
                                            <a href="<?php echo esc_url($legacyUrl); ?>" target="_blank" rel="noopener noreferrer" class="button button-small" style="background: #64748b; color: #fff; border: 0; font-weight: bold; font-size: 11px; border-radius: 4px;">
                                                <span class="dashicons dashicons-paperclip" style="font-size: 14px; vertical-align: middle;"></span>
                                                <?php esc_html_e('دانلود رزومه (قدیمی)', 'erfansanat'); ?>
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                    <div style="font-size: 12px; color: #475569; max-height: 80px; overflow-y: auto; line-height: 1.6; white-space: pre-wrap;"><?php echo esc_html((string) $message); ?></div>
                                    <?php if ($formType === 'inquiry' && is_array($inquiryPayload)): ?>
                                        <div style="margin-top: 8px; padding-top: 8px; border-top: 1px dashed #e2e8f0;" data-es-inq-cell="<?php echo esc_attr((string) $id); ?>">
                                            <div style="display:flex; flex-wrap:wrap; align-items:center; gap:6px; margin-bottom:6px;">
                                                <span data-es-inq-badge style="display:inline-block; background: <?php echo esc_attr($inqStatusMeta['bg']); ?>; color: <?php echo esc_attr($inqStatusMeta['color']); ?>; border: 1px solid <?php echo esc_attr($inqStatusMeta['border']); ?>; padding: 2px 8px; border-radius: 9999px; font-size: 11px; font-weight: bold;">
                                                    <?php echo esc_html($inqStatusMeta['label']); ?>
                                                </span>
                                                <span style="font-family: monospace; font-size: 10.5px; color: #64748b;">ES-RFQ-<?php echo esc_html((string) $id); ?></span>
                                                <span data-es-inq-resp-at style="font-size: 10.5px; color: #64748b;<?php echo $respondedAt === '' ? ' display:none;' : ''; ?>">
                                                    (پاسخ: <?php echo esc_html($respondedAt); ?>)
                                                </span>
                                            </div>
                                            <div data-es-inq-note-preview style="background:#f8fafc; border-right:3px solid #059669; padding:5px 8px; font-size:11.5px; color:#1e293b; border-radius:4px; margin-bottom:7px; white-space:pre-wrap;<?php echo $adminNote === '' ? ' display:none;' : ''; ?>"><?php echo esc_html($adminNote); ?></div>
                                            <button
                                                type="button"
                                                class="button button-primary button-small es-open-inquiry-modal"
                                                data-inquiry-payload="<?php echo esc_attr((string) wp_json_encode($inquiryPayload)); ?>"
                                                style="background:#047857; border-color:#047857; font-weight:bold; display:inline-flex; align-items:center; gap:4px;"
                                            >
                                                <span class="dashicons dashicons-edit" style="font-size:14px; width:14px; height:14px; line-height:1.3;"></span>
                                                <span data-es-inq-btn-label><?php echo $adminNote !== '' ? esc_html__('مدیریت / ویرایش نتیجه', 'erfansanat') : esc_html__('مدیریت و ثبت نتیجه', 'erfansanat'); ?></span>
                                            </button>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align: center; font-size: 11px; color: #64748b;"><?php echo esc_html($this->formatPersianDateTime((int) get_post_time('U', true))); ?></td>
                                <td style="text-align: center;" data-es-read-badge><?php echo wp_kses_post($statusBadge); ?></td>
                                <td style="text-align: center;">
                                    <form method="post" action="<?php echo esc_url(admin_url('admin.php?page=' . self::MENU_SLUG)); ?>" style="display:inline-block;margin:0 2px;">
                                        <?php wp_nonce_field('es_sub_action_' . $id, '_wpnonce', false); ?>
                                        <input type="hidden" name="return_type" value="<?php echo esc_attr($currentTab); ?>" />
                                        <?php if ($currentTab === 'inquiry' && $inqFilter !== ''): ?>
                                            <input type="hidden" name="return_inq_status" value="<?php echo esc_attr($inqFilter); ?>" />
                                        <?php endif; ?>
                                        <input type="hidden" name="return_paged" value="<?php echo esc_attr((string) $paged); ?>" />
                                        <input type="hidden" name="id" value="<?php echo esc_attr((string) $id); ?>" />
                                        <input type="hidden" name="es_sub_action" value="<?php echo $status === 'unread' ? 'mark_read' : 'mark_unread'; ?>" />
                                        <button type="submit" title="<?php echo $status === 'unread' ? esc_attr__('علامت به عنوان خوانده شده', 'erfansanat') : esc_attr__('علامت به عنوان جدید', 'erfansanat'); ?>" style="background:none;border:0;padding:0;cursor:pointer;color:<?php echo $status === 'unread' ? '#059669' : '#94a3b8'; ?>;">
                                            <span class="dashicons <?php echo $status === 'unread' ? 'dashicons-yes-alt' : 'dashicons-undo'; ?>"></span>
                                        </button>
                                    </form>
                                    <form method="post" action="<?php echo esc_url(admin_url('admin.php?page=' . self::MENU_SLUG)); ?>" onsubmit="return confirm('<?php echo esc_js(__('آیا از حذف این پیام اطمینان دارید؟', 'erfansanat')); ?>');" style="display:inline-block;margin:0 2px;">
                                        <?php wp_nonce_field('es_sub_action_' . $id, '_wpnonce', false); ?>
                                        <input type="hidden" name="return_type" value="<?php echo esc_attr($currentTab); ?>" />
                                        <?php if ($currentTab === 'inquiry' && $inqFilter !== ''): ?>
                                            <input type="hidden" name="return_inq_status" value="<?php echo esc_attr($inqFilter); ?>" />
                                        <?php endif; ?>
                                        <input type="hidden" name="return_paged" value="<?php echo esc_attr((string) $paged); ?>" />
                                        <input type="hidden" name="id" value="<?php echo esc_attr((string) $id); ?>" />
                                        <input type="hidden" name="es_sub_action" value="delete" />
                                        <button type="submit" title="<?php esc_attr_e('حذف', 'erfansanat'); ?>" style="background:none;border:0;padding:0;cursor:pointer;color:#dc2626;">
                                            <span class="dashicons dashicons-trash"></span>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; wp_reset_postdata(); ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" style="text-align: center; padding: 30px; color: #64748b;">
                                <?php esc_html_e('هیچ پیامی در این بخش یافت نشد.', 'erfansanat'); ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <?php if ($totalPages > 1): ?>
                <div class="tablenav bottom">
                    <div class="tablenav-pages">
                        <?php
                        echo paginate_links([
                            'base'      => add_query_arg('paged', '%#%'),
                            'format'    => '',
                            'prev_text' => __('&laquo; قبلی', 'erfansanat'),
                            'next_text' => __('بعدی &raquo;', 'erfansanat'),
                            'total'     => $totalPages,
                            'current'   => $paged,
                        ]);
                        ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Spacious Two-Column Admin Inquiry Editor Modal (Instant AJAX Save) -->
        <div id="es-admin-inquiry-modal" style="display:none; position:fixed; inset:0; z-index:100100; align-items:center; justify-content:center; padding:20px; direction:rtl;">
            <div data-es-admin-modal-close style="position:fixed; inset:0; background:rgba(15,23,42,0.62); backdrop-filter:blur(3px);"></div>
            <div role="dialog" aria-modal="true" aria-labelledby="es-am-dialog-title" style="position:relative; z-index:2; width:100%; max-width:820px; max-height:92vh; display:flex; flex-direction:column; background:#fff; border-radius:14px; border:1px solid #cbd5e1; box-shadow:0 28px 70px -20px rgba(15,23,42,0.45); overflow:hidden;">
                <div style="display:flex; align-items:center; justify-content:space-between; padding:16px 22px; border-bottom:1px solid #e2e8f0; background:linear-gradient(135deg,#f4fbf7 0%,#fff 100%);">
                    <div>
                        <div style="display:flex; align-items:center; gap:8px;">
                            <span id="es-am-dialog-title" style="font-size:16px; font-weight:800; color:#0f172a;"><?php esc_html_e('مدیریت استعلام و ثبت نتیجه کارشناس', 'erfansanat'); ?></span>
                            <span id="es-am-tracking" style="font-family:monospace; background:#ecfdf5; color:#047857; border:1px solid #a7f3d0; padding:2px 8px; border-radius:9999px; font-size:11.5px; font-weight:800;"></span>
                        </div>
                        <div id="es-am-date" style="font-size:11.5px; color:#64748b; margin-top:3px;"></div>
                    </div>
                    <button type="button" data-es-admin-modal-close class="button button-secondary" style="border-radius:9999px; min-width:34px; height:34px; padding:0; display:inline-flex; align-items:center; justify-content:center;">
                        <span class="dashicons dashicons-no-alt"></span>
                    </button>
                </div>

                <div style="padding:20px 22px; overflow-y:auto; display:grid; grid-template-columns:repeat(auto-fit, minmax(290px, 1fr)); gap:20px;">
                    <!-- Right Column: Customer & Request Details -->
                    <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:16px;">
                        <h3 style="margin:0 0 12px; font-size:13.5px; font-weight:800; color:#065f46; border-bottom:1px solid #e2e8f0; padding-bottom:8px;">
                            <?php esc_html_e('اطلاعات ثبت‌شده متقاضی و محصول', 'erfansanat'); ?>
                        </h3>
                        <dl style="margin:0; display:grid; grid-template-columns:95px 1fr; gap:8px 10px; font-size:12px; line-height:1.7;">
                            <dt style="color:#64748b; font-weight:bold;"><?php esc_html_e('نام:', 'erfansanat'); ?></dt>
                            <dd id="es-am-name" style="margin:0; font-weight:800; color:#0f172a;"></dd>
                            <dt style="color:#64748b; font-weight:bold;"><?php esc_html_e('شماره تماس:', 'erfansanat'); ?></dt>
                            <dd style="margin:0;"><a id="es-am-phone" href="#" style="font-family:monospace; font-weight:bold; color:#047857; direction:ltr; display:inline-block;"></a></dd>
                            <dt style="color:#64748b; font-weight:bold;"><?php esc_html_e('استان / شهر:', 'erfansanat'); ?></dt>
                            <dd id="es-am-city" style="margin:0; color:#1e293b;"></dd>
                            <dt style="color:#64748b; font-weight:bold;"><?php esc_html_e('سازمان:', 'erfansanat'); ?></dt>
                            <dd id="es-am-org" style="margin:0; color:#1e293b;"></dd>
                            <dt style="color:#64748b; font-weight:bold;"><?php esc_html_e('ایمیل:', 'erfansanat'); ?></dt>
                            <dd id="es-am-email" style="margin:0; font-family:monospace; font-size:11.5px; color:#334155; direction:ltr; text-align:right;"></dd>
                            <dt style="color:#64748b; font-weight:bold;"><?php esc_html_e('محصول:', 'erfansanat'); ?></dt>
                            <dd id="es-am-subject" style="margin:0; font-weight:bold; color:#047857;"></dd>
                            <dt style="color:#64748b; font-weight:bold;"><?php esc_html_e('نوع درخواست:', 'erfansanat'); ?></dt>
                            <dd id="es-am-type" style="margin:0; color:#b45309; font-weight:bold;"></dd>
                            <dt style="color:#64748b; font-weight:bold;"><?php esc_html_e('تعداد/متراژ:', 'erfansanat'); ?></dt>
                            <dd id="es-am-qty" style="margin:0; color:#1e293b;"></dd>
                            <dt style="color:#64748b; font-weight:bold;"><?php esc_html_e('صفحه مبدأ:', 'erfansanat'); ?></dt>
                            <dd style="margin:0;"><a id="es-am-url" href="#" target="_blank" rel="noopener noreferrer" style="color:#047857; text-decoration:underline; word-break:break-all; font-size:11.5px;"><?php esc_html_e('باز کردن صفحه محصول ↗', 'erfansanat'); ?></a></dd>
                        </dl>
                        <div style="margin-top:12px; padding-top:10px; border-top:1px dashed #cbd5e1;">
                            <div style="font-size:11.5px; font-weight:bold; color:#64748b; margin-bottom:4px;"><?php esc_html_e('توضیحات مشتری:', 'erfansanat'); ?></div>
                            <div id="es-am-message" style="font-size:12px; color:#334155; background:#fff; border:1px solid #e2e8f0; border-radius:6px; padding:8px 10px; min-height:42px; white-space:pre-wrap; line-height:1.7;"></div>
                        </div>
                    </div>

                    <!-- Left Column: Outcome Editor Form -->
                    <form id="es-admin-inquiry-form" style="display:flex; flex-direction:column; gap:14px;">
                        <input type="hidden" id="es-am-id" name="id" value="" />
                        <div id="es-am-feedback" style="display:none; padding:8px 12px; border-radius:8px; font-size:12px; font-weight:bold;"></div>

                        <div>
                            <label style="display:block; font-size:12.5px; font-weight:800; color:#0f172a; margin-bottom:8px;">
                                <?php esc_html_e('انتخاب وضعیت نتیجه استعلام:', 'erfansanat'); ?>
                            </label>
                            <div style="display:grid; grid-template-columns:repeat(2, minmax(0, 1fr)); gap:8px;">
                                <?php foreach ($inquiryStatuses as $sKey => $sMeta): ?>
                                    <label style="display:flex; align-items:center; gap:6px; border:1px solid #cbd5e1; border-radius:8px; padding:8px 10px; cursor:pointer; background:#fff; font-size:12px; font-weight:700; color:#1e293b;">
                                        <input type="radio" name="es_inquiry_status" value="<?php echo esc_attr($sKey); ?>" />
                                        <span><?php echo esc_html($sMeta['label']); ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div>
                            <div style="display:flex; align-items:center; justify-content:space-between; gap:8px; margin-bottom:6px;">
                                <label for="es-am-note" style="font-size:12.5px; font-weight:800; color:#0f172a;">
                                    <?php esc_html_e('نتیجه و توضیحات برای نمایش در پروفایل کاربر:', 'erfansanat'); ?>
                                </label>
                            </div>
                            <div style="display:flex; flex-wrap:wrap; gap:5px; margin-bottom:8px;">
                                <button type="button" class="button button-small es-am-tpl" data-tpl-status="quoted" data-tpl-text="استعلام بررسی شد و پیش‌فاکتور رسمی صادر گردید. جهت هماهنگی نهایی و دریافت فایل پیش‌فاکتور با واحد فروش تماس بگیرید.">پاسخ: صدور پیش‌فاکتور</button>
                                <button type="button" class="button button-small es-am-tpl" data-tpl-status="in_progress" data-tpl-text="کارشناس فروش با شما تماس برقرار کرد و جزئیات فنی در حال استعلام از خط تولید است.">پاسخ: در حال پیگیری</button>
                                <button type="button" class="button button-small es-am-tpl" data-tpl-status="completed" data-tpl-text="توافق نهایی انجام شد و درخواست شما مختومه گردید.">پاسخ: تایید نهایی</button>
                            </div>
                            <textarea id="es-am-note" name="es_admin_note" rows="5" placeholder="<?php esc_attr_e('توضیحات فنی، قیمت اعلام‌شده، شرایط تحویل یا شماره پیش‌فاکتور را اینجا بنویسید...', 'erfansanat'); ?>" style="width:100%; border-radius:8px; padding:10px 12px; font-size:12.5px; line-height:1.75;"></textarea>
                        </div>

                        <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:10px; margin-top:auto; padding-top:10px; border-top:1px solid #e2e8f0;">
                            <label style="display:inline-flex; align-items:center; gap:6px; font-size:12px; font-weight:600; color:#334155; cursor:pointer;">
                                <input type="checkbox" id="es-am-notify" name="es_notify_customer" value="1" />
                                <span id="es-am-notify-label"><?php esc_html_e('ارسال ایمیل اطلاع‌رسانی به مشتری', 'erfansanat'); ?></span>
                            </label>
                            <div style="display:flex; align-items:center; gap:8px;">
                                <button type="button" data-es-admin-modal-close class="button button-secondary"><?php esc_html_e('انصراف', 'erfansanat'); ?></button>
                                <button type="submit" id="es-am-submit" class="button button-primary" style="background:#047857; border-color:#047857; font-weight:bold; padding:2px 18px;">
                                    <?php esc_html_e('ذخیره فوری نتیجه', 'erfansanat'); ?>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <script>
        (function() {
            const modal      = document.getElementById('es-admin-inquiry-modal');
            const form       = document.getElementById('es-admin-inquiry-form');
            if (!modal || !form) return;

            const ajaxUrl    = <?php echo wp_json_encode(admin_url('admin-ajax.php')); ?>;
            const ajaxNonce  = <?php echo wp_json_encode(wp_create_nonce('es_admin_inquiry_nonce')); ?>;
            const idInput    = document.getElementById('es-am-id');
            const noteInput  = document.getElementById('es-am-note');
            const notifyCb   = document.getElementById('es-am-notify');
            const notifyLbl  = document.getElementById('es-am-notify-label');
            const feedbackEl = document.getElementById('es-am-feedback');
            const submitBtn  = document.getElementById('es-am-submit');

            let activeRowBtn = null;

            function openModal(payload, triggerBtn) {
                activeRowBtn = triggerBtn;
                idInput.value = payload.id || '';
                document.getElementById('es-am-tracking').textContent = payload.tracking_code || '';
                document.getElementById('es-am-date').textContent     = payload.date || '';
                document.getElementById('es-am-name').textContent     = payload.name || '—';

                const phoneEl = document.getElementById('es-am-phone');
                phoneEl.textContent = payload.phone || '—';
                const cleanPhone = String(payload.phone || '')
                    .replace(/[۰-۹]/g, (d) => String(d.charCodeAt(0) - 0x06f0))
                    .replace(/[٠-٩]/g, (d) => String(d.charCodeAt(0) - 0x0660))
                    .replace(/[^0-9+]/g, '');
                if (cleanPhone) {
                    phoneEl.href = 'tel:' + cleanPhone;
                    phoneEl.style.pointerEvents = '';
                } else {
                    phoneEl.removeAttribute('href');
                    phoneEl.style.pointerEvents = 'none';
                }

                document.getElementById('es-am-city').textContent    = payload.city || '—';
                document.getElementById('es-am-org').textContent     = payload.organization || '—';
                document.getElementById('es-am-email').textContent   = payload.email || '—';
                document.getElementById('es-am-subject').textContent = payload.subject || '—';
                document.getElementById('es-am-type').textContent    = payload.inquiry_type || '—';
                document.getElementById('es-am-qty').textContent     = payload.quantity || '—';
                document.getElementById('es-am-message').textContent = payload.message || 'توضیح اضافه‌ای ثبت نشده است.';

                const urlEl = document.getElementById('es-am-url');
                if (payload.page_url) {
                    urlEl.href = payload.page_url;
                    urlEl.style.display = 'inline';
                } else {
                    urlEl.style.display = 'none';
                }

                const statusRadios = form.querySelectorAll('input[name="es_inquiry_status"]');
                statusRadios.forEach(r => { r.checked = (r.value === (payload.status_key || 'pending')); });
                noteInput.value = payload.admin_note || '';

                notifyCb.disabled = !payload.has_email;
                notifyCb.checked  = false;
                notifyLbl.textContent = payload.has_email
                    ? 'ارسال ایمیل اطلاع‌رسانی به مشتری'
                    : 'کاربر ایمیل ثبت‌شده ندارد';

                feedbackEl.style.display = 'none';
                modal.style.display = 'flex';
                setTimeout(() => noteInput.focus(), 40);
            }

            function closeModal() {
                modal.style.display = 'none';
                // SUB-03: return focus to the button that opened the dialog.
                if (activeRowBtn && typeof activeRowBtn.focus === 'function') {
                    activeRowBtn.focus();
                }
            }

            // Keep Tab inside the dialog while it is open.
            function trapFocus(event) {
                if (modal.style.display !== 'flex' || event.key !== 'Tab') {
                    return;
                }
                const focusable = modal.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]), select, textarea, [tabindex]:not([tabindex="-1"])');
                if (!focusable.length) {
                    return;
                }
                const first = focusable[0];
                const last  = focusable[focusable.length - 1];
                if (event.shiftKey && document.activeElement === first) {
                    event.preventDefault();
                    last.focus();
                } else if (!event.shiftKey && document.activeElement === last) {
                    event.preventDefault();
                    first.focus();
                }
            }

            document.querySelectorAll('.es-open-inquiry-modal').forEach(btn => {
                btn.addEventListener('click', function() {
                    try {
                        const data = JSON.parse(this.getAttribute('data-inquiry-payload') || '{}');
                        openModal(data, this);
                    } catch (e) {}
                });
            });

            modal.querySelectorAll('[data-es-admin-modal-close]').forEach(el => {
                el.addEventListener('click', closeModal);
            });

            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && modal.style.display === 'flex') {
                    closeModal();
                }
                trapFocus(e);
            });

            modal.querySelectorAll('.es-am-tpl').forEach(tplBtn => {
                tplBtn.addEventListener('click', function() {
                    const text = this.getAttribute('data-tpl-text') || '';
                    const st   = this.getAttribute('data-tpl-status') || '';
                    if (text) noteInput.value = text;
                    if (st) {
                        const targetRadio = form.querySelector('input[name="es_inquiry_status"][value="' + st + '"]');
                        if (targetRadio) targetRadio.checked = true;
                    }
                    noteInput.focus();
                });
            });

            form.addEventListener('submit', function(e) {
                e.preventDefault();
                submitBtn.disabled = true;
                const prevText = submitBtn.textContent;
                submitBtn.textContent = 'در حال ذخیره...';
                feedbackEl.style.display = 'none';

                const fd = new FormData(form);
                fd.append('action', 'es_save_inquiry_result');
                fd.append('nonce', ajaxNonce);

                fetch(ajaxUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    body: fd
                })
                .then(r => r.json())
                .then(res => {
                    if (res && res.success && res.data) {
                        const d = res.data;
                        feedbackEl.style.display = 'block';
                        feedbackEl.style.background = '#ecfdf5';
                        feedbackEl.style.color = '#065f46';
                        feedbackEl.style.border = '1px solid #a7f3d0';
                        feedbackEl.textContent = d.message || 'ذخیره شد.';

                        // Update table row in-place without reloading page
                        const row = document.querySelector('tr[data-es-sub-row="' + d.id + '"]');
                        if (row) {
                            row.style.background = '';
                            const readCell = row.querySelector('[data-es-read-badge]');
                            if (readCell) {
                                readCell.innerHTML = '<span style="color:#64748b;font-size:11px;">خوانده شده</span>';
                            }
                            const badge = row.querySelector('[data-es-inq-badge]');
                            if (badge && d.status_meta) {
                                badge.textContent = d.status_meta.label;
                                badge.style.background = d.status_meta.bg;
                                badge.style.color = d.status_meta.color;
                                badge.style.borderColor = d.status_meta.border;
                            }
                            const respAt = row.querySelector('[data-es-inq-resp-at]');
                            if (respAt && d.responded_at) {
                                respAt.textContent = '(پاسخ: ' + d.responded_at + ')';
                                respAt.style.display = 'inline';
                            }
                            const notePreview = row.querySelector('[data-es-inq-note-preview]');
                            if (notePreview) {
                                notePreview.textContent = d.admin_note || '';
                                notePreview.style.display = d.admin_note ? 'block' : 'none';
                            }
                            const btnLbl = row.querySelector('[data-es-inq-btn-label]');
                            if (btnLbl) {
                                btnLbl.textContent = d.admin_note ? 'مدیریت / ویرایش نتیجه' : 'مدیریت و ثبت نتیجه';
                            }
                        }

                        if (activeRowBtn) {
                            try {
                                const updated = JSON.parse(activeRowBtn.getAttribute('data-inquiry-payload') || '{}');
                                updated.status_key   = d.status_key;
                                updated.admin_note   = d.admin_note;
                                updated.responded_at = d.responded_at;
                                activeRowBtn.setAttribute('data-inquiry-payload', JSON.stringify(updated));
                            } catch (err) {}
                        }

                        setTimeout(closeModal, 450);
                    } else {
                        feedbackEl.style.display = 'block';
                        feedbackEl.style.background = '#fff1f2';
                        feedbackEl.style.color = '#be123c';
                        feedbackEl.style.border = '1px solid #fecdd3';
                        feedbackEl.textContent = (res && res.data && res.data.message) ? res.data.message : 'خطا در ذخیره‌سازی.';
                    }
                })
                .catch(() => {
                    feedbackEl.style.display = 'block';
                    feedbackEl.style.background = '#fff1f2';
                    feedbackEl.style.color = '#be123c';
                    feedbackEl.textContent = 'خطا در ارتباط با سرور.';
                })
                .finally(() => {
                    submitBtn.disabled = false;
                    submitBtn.textContent = prevText;
                });
            });
        })();
        </script>
        <?php
    }
}
