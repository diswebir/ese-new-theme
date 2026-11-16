<?php
/**
 * Admin Submissions Manager Module.
 * Provides a dedicated WP Admin screen for managing form submissions,
 * viewing messages, downloading applicant resumes, and exporting CSV data.
 *
 * @package ErfanSanat\Theme
 */

namespace ErfanSanat\Theme\Admin;

defined('ABSPATH') || exit;

class SubmissionsManager {

    /**
     * Menu slug.
     */
    public const MENU_SLUG = 'es-submissions';

    /**
     * Nonce action.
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
    }

    /**
     * Get count of unread submissions.
     */
    protected function getUnreadCount(): int {
        $query = new \WP_Query([
            'post_type'      => \ErfanSanat\Theme\Forms\FormHandler::POST_TYPE,
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'fields'         => 'ids',
            'meta_query'     => [
                [
                    'key'     => '_es_status',
                    'value'   => 'unread',
                    'compare' => '=',
                ],
            ],
        ]);

        return $query->found_posts;
    }

    /**
     * Register Admin Menu Page.
     */
    public function registerMenu(): void {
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
     * Handle Admin actions like delete, mark read, or export CSV.
     */
    public function handleAdminActions(): void {
        if (!isset($_GET['page']) || $_GET['page'] !== self::MENU_SLUG) {
            return;
        }

        $action = $_GET['action'] ?? '';
        $id     = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        $nonce  = $_GET['_wpnonce'] ?? '';

        if (empty($action)) {
            return;
        }

        if (!wp_verify_nonce($nonce, self::NONCE_ACTION)) {
            wp_die(__('اعتبارسنجی امنیتی نامعتبر است.', 'erfansanat'));
        }

        // Action: Delete
        if ($action === 'delete' && $id > 0) {
            // Delete attached resume file if exists
            $resumePath = get_post_meta($id, '_es_resume_path', true);
            if ($resumePath && file_exists($resumePath)) {
                @unlink($resumePath);
            }

            wp_delete_post($id, true);
            wp_safe_redirect(admin_url('admin.php?page=' . self::MENU_SLUG . '&deleted=1'));
            exit;
        }

        // Action: Mark Read
        if ($action === 'mark_read' && $id > 0) {
            update_post_meta($id, '_es_status', 'read');
            wp_safe_redirect(admin_url('admin.php?page=' . self::MENU_SLUG . '&updated=1'));
            exit;
        }

        // Action: Mark Unread
        if ($action === 'mark_unread' && $id > 0) {
            update_post_meta($id, '_es_status', 'unread');
            wp_safe_redirect(admin_url('admin.php?page=' . self::MENU_SLUG . '&updated=1'));
            exit;
        }

        // Action: Export CSV
        if ($action === 'export_csv') {
            $this->exportCsv();
            exit;
        }
    }

    /**
     * Export submissions to CSV with UTF-8 BOM.
     */
    protected function exportCsv(): void {
        if (!current_user_can('manage_options')) {
            wp_die(__('دسترسی غیرمجاز.', 'erfansanat'));
        }

        $type = sanitize_text_field($_GET['type'] ?? '');
        $metaQuery = [];
        if (!empty($type)) {
            $metaQuery[] = [
                'key'     => '_es_form_type',
                'value'   => $type,
                'compare' => '=',
            ];
        }

        $submissions = get_posts([
            'post_type'      => \ErfanSanat\Theme\Forms\FormHandler::POST_TYPE,
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'orderby'        => 'date',
            'order'          => 'DESC',
            'meta_query'     => $metaQuery,
        ]);

        $filename = 'submissions-' . date('Y-m-d-His') . '.csv';

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $out = fopen('php://output', 'w');
        // Write UTF-8 BOM for Microsoft Excel Persian support
        fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));

        fputcsv($out, ['شناسه', 'تاریخ ثبت', 'نوع فرم', 'نام و نام‌خانوادگی', 'شماره تماس', 'ایمیل', 'موضوع / موقعیت', 'لینک رزومه', 'وضعیت', 'متن پیام']);

        foreach ($submissions as $post) {
            $formType   = get_post_meta($post->ID, '_es_form_type', true) ?: 'تماس';
            $name       = get_post_meta($post->ID, '_es_name', true);
            $phone      = get_post_meta($post->ID, '_es_phone', true);
            $email      = get_post_meta($post->ID, '_es_email', true);
            $subject    = get_post_meta($post->ID, '_es_subject', true);
            $resumeUrl  = get_post_meta($post->ID, '_es_resume_url', true);
            $status     = get_post_meta($post->ID, '_es_status', true) === 'read' ? 'خوانده شده' : 'جدید';
            $message    = get_post_meta($post->ID, '_es_message', true);

            fputcsv($out, [
                $post->ID,
                get_the_date('Y/m/d H:i', $post),
                $formType,
                $name,
                $phone,
                $email,
                $subject,
                $resumeUrl,
                $status,
                $message,
            ]);
        }

        fclose($out);
        exit;
    }

    /**
     * Render Submissions Manager page.
     */
    public function renderPage(): void {
        $currentTab = sanitize_text_field($_GET['type'] ?? 'all');
        $paged      = max(1, (int) ($_GET['paged'] ?? 1));
        $perPage    = 20;

        $metaQuery = [];
        if ($currentTab !== 'all') {
            $metaQuery[] = [
                'key'     => '_es_form_type',
                'value'   => $currentTab,
                'compare' => '=',
            ];
        }

        $query = new \WP_Query([
            'post_type'      => \ErfanSanat\Theme\Forms\FormHandler::POST_TYPE,
            'post_status'    => 'publish',
            'posts_per_page' => $perPage,
            'paged'          => $paged,
            'orderby'        => 'date',
            'order'          => 'DESC',
            'meta_query'     => $metaQuery,
        ]);

        $totalSubmissions = $query->found_posts;
        $totalPages       = $query->max_num_pages;

        // Count queries for tabs
        $countAll = (new \WP_Query(['post_type' => \ErfanSanat\Theme\Forms\FormHandler::POST_TYPE, 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids']))->found_posts;
        $countContact = (new \WP_Query(['post_type' => \ErfanSanat\Theme\Forms\FormHandler::POST_TYPE, 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids', 'meta_query' => [['key' => '_es_form_type', 'value' => 'contact']]]))->found_posts;
        $countRecruit = (new \WP_Query(['post_type' => \ErfanSanat\Theme\Forms\FormHandler::POST_TYPE, 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids', 'meta_query' => [['key' => '_es_form_type', 'value' => 'recruitment']]]))->found_posts;
        $countInquiry = (new \WP_Query(['post_type' => \ErfanSanat\Theme\Forms\FormHandler::POST_TYPE, 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids', 'meta_query' => [['key' => '_es_form_type', 'value' => 'inquiry']]]))->found_posts;

        $nonce = wp_create_nonce(self::NONCE_ACTION);
        ?>
        <div class="wrap" dir="rtl" style="font-family: inherit; max-width: 1300px;">
            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px; border-bottom: 1px solid #dcdcde; padding-bottom: 12px;">
                <h1 style="display: inline-flex; align-items: center; gap: 8px; font-weight: 800; font-size: 22px; color: #047857;">
                    <span class="dashicons dashicons-email-alt" style="font-size: 28px; width: 28px; height: 28px;"></span>
                    <?php esc_html_e('پیام‌ها و فرم‌های دریافتی', 'erfansanat'); ?>
                </h1>
                <div>
                    <a href="<?php echo esc_url(wp_nonce_url(admin_url('admin.php?page=' . self::MENU_SLUG . '&action=export_csv' . ($currentTab !== 'all' ? '&type=' . $currentTab : '')), self::NONCE_ACTION)); ?>" class="button button-secondary" style="display: inline-flex; align-items: center; gap: 4px; border-color: #059669; color: #047857; font-weight: bold;">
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

            <!-- Navigation Tabs -->
            <ul class="subsubsub" style="margin-bottom: 16px; font-size: 13px;">
                <li><a href="<?php echo esc_url(admin_url('admin.php?page=' . self::MENU_SLUG)); ?>" class="<?php echo $currentTab === 'all' ? 'current' : ''; ?>">همه <span class="count">(<?php echo esc_html($countAll); ?>)</span></a> |</li>
                <li><a href="<?php echo esc_url(admin_url('admin.php?page=' . self::MENU_SLUG . '&type=contact')); ?>" class="<?php echo $currentTab === 'contact' ? 'current' : ''; ?>">پیام‌های تماس <span class="count">(<?php echo esc_html($countContact); ?>)</span></a> |</li>
                <li><a href="<?php echo esc_url(admin_url('admin.php?page=' . self::MENU_SLUG . '&type=recruitment')); ?>" class="<?php echo $currentTab === 'recruitment' ? 'current' : ''; ?>">استخدام و رزومه‌ها <span class="count">(<?php echo esc_html($countRecruit); ?>)</span></a> |</li>
                <li><a href="<?php echo esc_url(admin_url('admin.php?page=' . self::MENU_SLUG . '&type=inquiry')); ?>" class="<?php echo $currentTab === 'inquiry' ? 'current' : ''; ?>">استعلام قیمت <span class="count">(<?php echo esc_html($countInquiry); ?>)</span></a></li>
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
                            $id         = get_the_ID();
                            $formType   = get_post_meta($id, '_es_form_type', true) ?: 'contact';
                            $name       = get_post_meta($id, '_es_name', true) ?: get_the_title();
                            $phone      = get_post_meta($id, '_es_phone', true) ?: '—';
                            $email      = get_post_meta($id, '_es_email', true);
                            $subject    = get_post_meta($id, '_es_subject', true) ?: '—';
                            $message    = get_post_meta($id, '_es_message', true);
                            $resumeUrl  = get_post_meta($id, '_es_resume_url', true);
                            $status     = get_post_meta($id, '_es_status', true) ?: 'unread';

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
                                <td style="text-align: center; font-family: monospace; font-weight: bold;"><?php echo esc_html($id); ?></td>
                                <td>
                                    <strong><?php echo esc_html($name); ?></strong>
                                    <?php if ($email): ?>
                                        <div style="font-size: 11px; color: #64748b; direction: ltr; text-align: right;"><?php echo esc_html($email); ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="tel:<?php echo esc_attr(function_exists('es_clean_phone') ? es_clean_phone($phone) : preg_replace('/[^0-9+]/', '', $phone)); ?>" style="font-family: monospace; font-weight: bold; color: #047857; direction: ltr; display: inline-block;">
                                        <?php echo esc_html($phone); ?>
                                    </a>
                                </td>
                                <td style="text-align: center;"><?php echo $typeBadge; ?></td>
                                <td><span style="font-size: 12px; font-weight: bold; color: #334155;"><?php echo esc_html($subject); ?></span></td>
                                <td>
                                    <?php if ($resumeUrl): ?>
                                        <div style="margin-bottom: 4px;">
                                            <a href="<?php echo esc_url($resumeUrl); ?>" target="_blank" class="button button-small" style="background: #0284c7; color: #fff; border: 0; font-weight: bold; font-size: 11px; border-radius: 4px;">
                                                <span class="dashicons dashicons-paperclip" style="font-size: 14px; vertical-align: middle;"></span>
                                                دانلود رزومه متقاضی
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                    <div style="font-size: 12px; color: #475569; max-height: 80px; overflow-y: auto; line-height: 1.6; white-space: pre-wrap;"><?php echo esc_html($message); ?></div>
                                </td>
                                <td style="text-align: center; font-size: 11px; color: #64748b;"><?php echo esc_html(get_the_date('Y/m/d H:i')); ?></td>
                                <td style="text-align: center;"><?php echo $statusBadge; ?></td>
                                <td style="text-align: center;">
                                    <?php if ($status === 'unread'): ?>
                                        <a href="<?php echo esc_url(wp_nonce_url(admin_url('admin.php?page=' . self::MENU_SLUG . '&action=mark_read&id=' . $id), self::NONCE_ACTION)); ?>" title="علامت به عنوان خوانده شده" style="color: #059669; text-decoration: none; margin-left: 6px;">
                                            <span class="dashicons dashicons-yes-alt"></span>
                                        </a>
                                    <?php else: ?>
                                        <a href="<?php echo esc_url(wp_nonce_url(admin_url('admin.php?page=' . self::MENU_SLUG . '&action=mark_unread&id=' . $id), self::NONCE_ACTION)); ?>" title="علامت به عنوان جدید" style="color: #94a3b8; text-decoration: none; margin-left: 6px;">
                                            <span class="dashicons dashicons-undo"></span>
                                        </a>
                                    <?php endif; ?>
                                    <a href="<?php echo esc_url(wp_nonce_url(admin_url('admin.php?page=' . self::MENU_SLUG . '&action=delete&id=' . $id), self::NONCE_ACTION)); ?>" onclick="return confirm('آیا از حذف این پیام اطمینان دارید؟');" title="حذف" style="color: #dc2626; text-decoration: none;">
                                        <span class="dashicons dashicons-trash"></span>
                                    </a>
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

            <!-- Pagination -->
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
