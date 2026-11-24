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

    /**
     * Nonce action base.
     */
    public const NONCE_ACTION = 'es_submission_admin_action';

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
     * Get count of unread submissions.
     */
    protected function getUnreadCount(): int {
        return $this->countSubmissions([
            [
                'key'     => '_es_status',
                'value'   => 'unread',
                'compare' => '=',
            ],
        ]);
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
            wp_die(__('دسترسی غیرمجاز.', 'erfansanat'), '', ['response' => 403]);
        }

        // Handle POST row mutations with strict per-item nonce & post_type guard
        if (strtoupper($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['es_sub_action'])) {
            $action = sanitize_key(wp_unslash($_POST['es_sub_action']));
            $id     = isset($_POST['id']) ? (int) $_POST['id'] : 0;
            $nonce  = isset($_POST['_wpnonce']) ? sanitize_text_field(wp_unslash($_POST['_wpnonce'])) : '';

            if ($id <= 0 || !wp_verify_nonce($nonce, 'es_sub_action_' . $id)) {
                wp_die(__('اعتبارسنجی امنیتی نامعتبر است.', 'erfansanat'), '', ['response' => 403]);
            }

            if (get_post_type($id) !== FormHandler::POST_TYPE) {
                wp_die(__('شناسه پیام نامعتبر است.', 'erfansanat'), '', ['response' => 403]);
            }

            if ($action === 'delete') {
                $safeResumePath = $this->resolveProtectedResumePath($id);
                if ($safeResumePath !== '') {
                    @unlink($safeResumePath);
                }
                wp_delete_post($id, true);
                wp_safe_redirect(admin_url('admin.php?page=' . self::MENU_SLUG . '&deleted=1'));
                exit;
            }

            if ($action === 'mark_read') {
                update_post_meta($id, '_es_status', 'read');
                wp_safe_redirect(admin_url('admin.php?page=' . self::MENU_SLUG . '&updated=1'));
                exit;
            }

            if ($action === 'mark_unread') {
                update_post_meta($id, '_es_status', 'unread');
                wp_safe_redirect(admin_url('admin.php?page=' . self::MENU_SLUG . '&updated=1'));
                exit;
            }

            wp_die(__('عملیات نامعتبر است.', 'erfansanat'), '', ['response' => 400]);
        }

        // Export CSV action
        $getAction = isset($_GET['action']) ? sanitize_key(wp_unslash($_GET['action'])) : '';
        if ($getAction === 'export_csv') {
            $nonce = isset($_GET['_wpnonce']) ? sanitize_text_field(wp_unslash($_GET['_wpnonce'])) : '';
            if (!wp_verify_nonce($nonce, self::NONCE_ACTION . '_export_csv')) {
                wp_die(__('اعتبارسنجی امنیتی نامعتبر است.', 'erfansanat'), '', ['response' => 403]);
            }
            $this->exportCsv();
            exit;
        }
    }

    /**
     * Authenticated admin proxy to stream protected resume files cleanly.
     */
    public function handleDownloadResume(): void {
        if (!is_user_logged_in() || !current_user_can('manage_options')) {
            wp_die(__('دسترسی غیرمجاز.', 'erfansanat'), '', ['response' => 403]);
        }

        $id    = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        $nonce = isset($_GET['_wpnonce']) ? sanitize_text_field(wp_unslash($_GET['_wpnonce'])) : '';

        if ($id <= 0 || !wp_verify_nonce($nonce, 'es_download_resume_' . $id)) {
            wp_die(__('اعتبارسنجی امنیتی نامعتبر است.', 'erfansanat'), '', ['response' => 403]);
        }

        if (get_post_type($id) !== FormHandler::POST_TYPE) {
            wp_die(__('شناسه پیام نامعتبر است.', 'erfansanat'), '', ['response' => 403]);
        }

        $safePath = $this->resolveProtectedResumePath($id);
        if ($safePath === '' || !is_readable($safePath)) {
            wp_die(__('فایل رزومه یافت نشد.', 'erfansanat'), '', ['response' => 404]);
        }

        $fileName = sanitize_file_name(wp_basename($safePath));
        $checked  = wp_check_filetype($fileName);
        $mimeType = !empty($checked['type']) ? $checked['type'] : 'application/octet-stream';

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        header('Content-Type: ' . $mimeType);
        header('X-Content-Type-Options: nosniff');
        header('Content-Disposition: attachment; filename="' . $fileName . '"');
        header('Content-Length: ' . (string) filesize($safePath));
        header('Cache-Control: private, no-store, max-age=0');

        readfile($safePath);
        exit;
    }

    /**
     * Export submissions to CSV with UTF-8 BOM and formula neutralization.
     */
    public function exportCsv(): void {
        if (!current_user_can('manage_options')) {
            wp_die(__('دسترسی غیرمجاز.', 'erfansanat'), '', ['response' => 403]);
        }

        $type = isset($_GET['type']) ? sanitize_key(wp_unslash($_GET['type'])) : '';
        $metaQuery = [];
        if ($type !== '' && in_array($type, ['contact', 'recruitment', 'inquiry'], true)) {
            $metaQuery[] = [
                'key'     => '_es_form_type',
                'value'   => $type,
                'compare' => '=',
            ];
        }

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

        fputcsv($out, ['شناسه', 'تاریخ ثبت', 'نوع فرم', 'نام و نام‌خانوادگی', 'سازمان / شرکت', 'شماره تماس', 'ایمیل', 'موضوع / موقعیت', 'فایل رزومه', 'وضعیت', 'متن پیام']);

        foreach ($submissions as $post) {
            $formType     = get_post_meta($post->ID, '_es_form_type', true) ?: 'تماس';
            $name         = get_post_meta($post->ID, '_es_name', true);
            $organization = get_post_meta($post->ID, '_es_organization', true);
            $phone        = get_post_meta($post->ID, '_es_phone', true);
            $email        = get_post_meta($post->ID, '_es_email', true);
            $subject      = get_post_meta($post->ID, '_es_subject', true);
            $resumeName   = get_post_meta($post->ID, '_es_resume_name', true)
                ?: ($this->resolveProtectedResumePath($post->ID) !== '' ? wp_basename((string) get_post_meta($post->ID, '_es_resume_path', true)) : '');
            $status       = get_post_meta($post->ID, '_es_status', true) === 'read' ? 'خوانده شده' : 'جدید';
            $message      = get_post_meta($post->ID, '_es_message', true);

            fputcsv($out, [
                $this->sanitizeCsvCell($post->ID),
                $this->sanitizeCsvCell(get_the_date('Y/m/d H:i', $post)),
                $this->sanitizeCsvCell($formType),
                $this->sanitizeCsvCell($name),
                $this->sanitizeCsvCell($organization),
                $this->sanitizeCsvCell($phone),
                $this->sanitizeCsvCell($email),
                $this->sanitizeCsvCell($subject),
                $this->sanitizeCsvCell($resumeName),
                $this->sanitizeCsvCell($status),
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
            wp_die(__('دسترسی غیرمجاز.', 'erfansanat'), '', ['response' => 403]);
        }

        $currentTab = isset($_GET['type']) ? sanitize_key(wp_unslash($_GET['type'])) : 'all';
        if (!in_array($currentTab, ['all', 'contact', 'recruitment', 'inquiry'], true)) {
            $currentTab = 'all';
        }
        $paged   = max(1, (int) ($_GET['paged'] ?? 1));
        $perPage = 20;

        $metaQuery = [];
        if ($currentTab !== 'all') {
            $metaQuery[] = [
                'key'     => '_es_form_type',
                'value'   => $currentTab,
                'compare' => '=',
            ];
        }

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

        $countAll     = $this->countSubmissions();
        $countContact = $this->countSubmissions([['key' => '_es_form_type', 'value' => 'contact']]);
        $countRecruit = $this->countSubmissions([['key' => '_es_form_type', 'value' => 'recruitment']]);
        $countInquiry = $this->countSubmissions([['key' => '_es_form_type', 'value' => 'inquiry']]);
        ?>
        <div class="wrap" dir="rtl" style="font-family: inherit; max-width: 1300px;">
            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px; border-bottom: 1px solid #dcdcde; padding-bottom: 12px;">
                <h1 style="display: inline-flex; align-items: center; gap: 8px; font-weight: 800; font-size: 22px; color: #047857;">
                    <span class="dashicons dashicons-email-alt" style="font-size: 28px; width: 28px; height: 28px;"></span>
                    <?php esc_html_e('پیام‌ها و فرم‌های دریافتی', 'erfansanat'); ?>
                </h1>
                <div>
                    <a href="<?php echo esc_url(wp_nonce_url(admin_url('admin.php?page=' . self::MENU_SLUG . '&action=export_csv' . ($currentTab !== 'all' ? '&type=' . $currentTab : '')), self::NONCE_ACTION . '_export_csv')); ?>" class="button button-secondary" style="display: inline-flex; align-items: center; gap: 4px; border-color: #059669; color: #047857; font-weight: bold;">
                        <span class="dashicons dashicons-download" style="line-height: 1.4;"></span>
                        <?php esc_html_e('خروجی اکسل (CSV)', 'erfansanat'); ?>
                    </a>
                </div>
            </div>

            <?php if (isset($_GET['deleted'])): ?>
                <div class="notice notice-success is-dismissible"><p><?php esc_html_e('پیام با موفقیت حذف گردید.', 'erfansanat'); ?></p></div>
            <?php elseif (isset($_GET['updated'])): ?>
                <div class="notice notice-success is-dismissible"><p><?php esc_html_e('وضعیت پیام با موفقیت به‌روزرسانی شد.', 'erfansanat'); ?></p></div>
            <?php endif; ?>

            <ul class="subsubsub" style="margin-bottom: 16px; font-size: 13px;">
                <li><a href="<?php echo esc_url(admin_url('admin.php?page=' . self::MENU_SLUG)); ?>" class="<?php echo $currentTab === 'all' ? 'current' : ''; ?>">همه <span class="count">(<?php echo esc_html((string) $countAll); ?>)</span></a> |</li>
                <li><a href="<?php echo esc_url(admin_url('admin.php?page=' . self::MENU_SLUG . '&type=contact')); ?>" class="<?php echo $currentTab === 'contact' ? 'current' : ''; ?>">پیام‌های تماس <span class="count">(<?php echo esc_html((string) $countContact); ?>)</span></a> |</li>
                <li><a href="<?php echo esc_url(admin_url('admin.php?page=' . self::MENU_SLUG . '&type=recruitment')); ?>" class="<?php echo $currentTab === 'recruitment' ? 'current' : ''; ?>">استخدام و رزومه‌ها <span class="count">(<?php echo esc_html((string) $countRecruit); ?>)</span></a> |</li>
                <li><a href="<?php echo esc_url(admin_url('admin.php?page=' . self::MENU_SLUG . '&type=inquiry')); ?>" class="<?php echo $currentTab === 'inquiry' ? 'current' : ''; ?>">استعلام قیمت <span class="count">(<?php echo esc_html((string) $countInquiry); ?>)</span></a></li>
            </ul>

            <div class="tablenav top">
                <div class="alignleft actions">
                    <span class="displaying-num"><?php printf(esc_html__('%d مورد', 'erfansanat'), $totalSubmissions); ?></span>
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
                        <?php while ($query->have_posts()): $query->the_post();
                            $id           = get_the_ID();
                            $formType     = get_post_meta($id, '_es_form_type', true) ?: 'contact';
                            $name         = get_post_meta($id, '_es_name', true) ?: get_the_title();
                            $organization = get_post_meta($id, '_es_organization', true);
                            $phone        = get_post_meta($id, '_es_phone', true) ?: '—';
                            $email        = get_post_meta($id, '_es_email', true);
                            $subject      = get_post_meta($id, '_es_subject', true) ?: '—';
                            $message      = get_post_meta($id, '_es_message', true);
                            $hasResume    = $this->resolveProtectedResumePath($id) !== '';
                            $legacyUrl    = !$hasResume ? (string) get_post_meta($id, '_es_resume_url', true) : '';
                            $status       = get_post_meta($id, '_es_status', true) ?: 'unread';

                            $typeBadge = match ($formType) {
                                'recruitment' => '<span style="background: #e0f2fe; color: #0284c7; padding: 2px 8px; border-radius: 6px; font-size: 11px; font-weight: bold;">استخدام</span>',
                                'inquiry'     => '<span style="background: #fef3c7; color: #b45309; padding: 2px 8px; border-radius: 6px; font-size: 11px; font-weight: bold;">استعلام</span>',
                                default       => '<span style="background: #ecfdf5; color: #047857; padding: 2px 8px; border-radius: 6px; font-size: 11px; font-weight: bold;">تماس</span>',
                            };

                            $statusBadge = $status === 'read'
                                ? '<span style="color: #64748b; font-size: 11px;">خوانده شده</span>'
                                : '<span style="background: #ef4444; color: #fff; padding: 1px 6px; border-radius: 4px; font-size: 10px; font-weight: bold;">جدید</span>';
                        ?>
                            <tr style="<?php echo $status === 'unread' ? 'background: #f0fdf4;' : ''; ?>">
                                <td style="text-align: center; font-family: monospace; font-weight: bold;"><?php echo esc_html((string) $id); ?></td>
                                <td>
                                    <strong><?php echo esc_html((string) $name); ?></strong>
                                    <?php if ($organization): ?>
                                        <div style="font-size: 11px; color: #047857; font-weight: 600;"><?php echo esc_html((string) $organization); ?></div>
                                    <?php endif; ?>
                                    <?php if ($email): ?>
                                        <div style="font-size: 11px; color: #64748b; direction: ltr; text-align: right;"><?php echo esc_html((string) $email); ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="tel:<?php echo esc_attr(function_exists('es_clean_phone') ? es_clean_phone((string) $phone) : preg_replace('/[^0-9+]/', '', (string) $phone)); ?>" style="font-family: monospace; font-weight: bold; color: #047857; direction: ltr; display: inline-block;">
                                        <?php echo esc_html((string) $phone); ?>
                                    </a>
                                </td>
                                <td style="text-align: center;"><?php echo $typeBadge; ?></td>
                                <td><span style="font-size: 12px; font-weight: bold; color: #334155;"><?php echo esc_html((string) $subject); ?></span></td>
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
                                </td>
                                <td style="text-align: center; font-size: 11px; color: #64748b;"><?php echo esc_html(get_the_date('Y/m/d H:i')); ?></td>
                                <td style="text-align: center;"><?php echo $statusBadge; ?></td>
                                <td style="text-align: center;">
                                    <form method="post" action="<?php echo esc_url(admin_url('admin.php?page=' . self::MENU_SLUG)); ?>" style="display:inline-block;margin:0 2px;">
                                        <?php wp_nonce_field('es_sub_action_' . $id, '_wpnonce', false); ?>
                                        <input type="hidden" name="id" value="<?php echo esc_attr((string) $id); ?>" />
                                        <input type="hidden" name="es_sub_action" value="<?php echo $status === 'unread' ? 'mark_read' : 'mark_unread'; ?>" />
                                        <button type="submit" title="<?php echo $status === 'unread' ? esc_attr__('علامت به عنوان خوانده شده', 'erfansanat') : esc_attr__('علامت به عنوان جدید', 'erfansanat'); ?>" style="background:none;border:0;padding:0;cursor:pointer;color:<?php echo $status === 'unread' ? '#059669' : '#94a3b8'; ?>;">
                                            <span class="dashicons <?php echo $status === 'unread' ? 'dashicons-yes-alt' : 'dashicons-undo'; ?>"></span>
                                        </button>
                                    </form>
                                    <form method="post" action="<?php echo esc_url(admin_url('admin.php?page=' . self::MENU_SLUG)); ?>" onsubmit="return confirm('<?php echo esc_js(__('آیا از حذف این پیام اطمینان دارید؟', 'erfansanat')); ?>');" style="display:inline-block;margin:0 2px;">
                                        <?php wp_nonce_field('es_sub_action_' . $id, '_wpnonce', false); ?>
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
        <?php
    }
}
