<?php
/**
 * Site Bug & Improvement Reports Custom Post Type, Admin Workflow & AJAX Handler.
 *
 * Allows any visitor or logged-in user to report a site bug or improvement idea
 * from a floating button on the frontend. Reports are saved in a dedicated private
 * post type (`es_site_report`) with quick status management in WP Admin.
 *
 * @package ErfanSanat\Theme\PostTypes
 */

namespace ErfanSanat\Theme\PostTypes;

defined('ABSPATH') || exit;

class SiteReports {

    public const POST_TYPE          = 'es_site_report';
    public const NONCE_ACTION       = 'es_site_report_submit';
    public const NONCE_FIELD        = 'es_site_report_nonce';
    public const HONEYPOT_FIELD     = 'es_report_hp_url';
    public const ADMIN_NONCE_ACTION = 'es_site_report_admin_nonce';
    public const OPEN_COUNT_CACHE   = 'es_site_reports_open_count_v1';

    /**
     * Initialize hooks.
     */
    public static function init(): void {
        $instance = new self();
        $instance->registerHooks();
    }

    /**
     * Register WordPress hooks for CPT, AJAX, and WP Admin UI.
     */
    public function registerHooks(): void {
        add_action('init', [$this, 'registerPostType']);

        // Frontend AJAX report submission (guests + logged-in users)
        add_action('wp_ajax_es_submit_site_report', [$this, 'handleAjaxSubmit']);
        add_action('wp_ajax_nopriv_es_submit_site_report', [$this, 'handleAjaxSubmit']);

        if (is_admin()) {
            add_filter('manage_' . self::POST_TYPE . '_posts_columns', [$this, 'customizeColumns']);
            add_action('manage_' . self::POST_TYPE . '_posts_custom_column', [$this, 'renderColumn'], 10, 2);
            add_action('restrict_manage_posts', [$this, 'renderAdminFilters']);
            add_action('pre_get_posts', [$this, 'applyAdminFilters']);
            add_filter('views_edit-' . self::POST_TYPE, [$this, 'addStatusViews']);
            add_filter('bulk_actions-edit-' . self::POST_TYPE, [$this, 'registerBulkActions']);
            add_filter('handle_bulk_actions-edit-' . self::POST_TYPE, [$this, 'handleBulkActions'], 10, 3);
            add_action('admin_notices', [$this, 'renderBulkActionNotice']);

            add_action('add_meta_boxes', [$this, 'registerMetaBoxes']);
            add_action('save_post_' . self::POST_TYPE, [$this, 'saveMetaBox'], 10, 2);
            add_action('wp_ajax_es_update_site_report_status', [$this, 'handleAjaxStatusUpdate']);

            add_action('admin_menu', [$this, 'appendMenuOpenCountBadge'], 99);
            add_action('admin_footer-edit.php', [$this, 'renderListTableAssets']);
            add_action('admin_head-edit.php', [$this, 'renderListTableStyles']);
            add_action('admin_head-post.php', [$this, 'renderEditScreenStyles']);
            add_action('admin_head-post-new.php', [$this, 'renderEditScreenStyles']);

            add_action('trashed_post', [$this, 'maybeInvalidateOpenCount']);
            add_action('untrashed_post', [$this, 'maybeInvalidateOpenCount']);
            add_action('deleted_post', [$this, 'maybeInvalidateOpenCount'], 10, 2);
        }
    }

    /**
     * Supported report types with Persian labels and badge colors.
     *
     * @return array<string, array{label:string,short:string,bg:string,color:string,border:string}>
     */
    public static function getTypes(): array {
        return [
            'bug' => [
                'label'  => __('گزارش خطا / مشکل فنی', 'erfansanat'),
                'short'  => __('خطا', 'erfansanat'),
                'bg'     => '#fef2f2',
                'color'  => '#b91c1c',
                'border' => '#fecaca',
            ],
            'improvement' => [
                'label'  => __('پیشنهاد بهبود سایت', 'erfansanat'),
                'short'  => __('پیشنهاد بهبود', 'erfansanat'),
                'bg'     => '#ecfdf5',
                'color'  => '#047857',
                'border' => '#a7f3d0',
            ],
            'ui' => [
                'label'  => __('مشکل ظاهری / نمایشی', 'erfansanat'),
                'short'  => __('ظاهری', 'erfansanat'),
                'bg'     => '#f5f3ff',
                'color'  => '#6d28d9',
                'border' => '#ddd6fe',
            ],
            'content' => [
                'label'  => __('اصلاح متن یا اطلاعات', 'erfansanat'),
                'short'  => __('اصلاح محتوا', 'erfansanat'),
                'bg'     => '#fffbeb',
                'color'  => '#b45309',
                'border' => '#fde68a',
            ],
        ];
    }

    /**
     * Supported workflow statuses with Persian labels and badge colors.
     *
     * @return array<string, array{label:string,bg:string,color:string,border:string}>
     */
    public static function getStatuses(): array {
        return [
            'new' => [
                'label'  => __('جدید', 'erfansanat'),
                'bg'     => '#fef2f2',
                'color'  => '#dc2626',
                'border' => '#fecaca',
            ],
            'needs_review' => [
                'label'  => __('نیاز به بررسی', 'erfansanat'),
                'bg'     => '#fef3c7',
                'color'  => '#b45309',
                'border' => '#fde68a',
            ],
            'in_progress' => [
                'label'  => __('در حال رفع / پیگیری', 'erfansanat'),
                'bg'     => '#e0f2fe',
                'color'  => '#0369a1',
                'border' => '#bae6fd',
            ],
            'resolved' => [
                'label'  => __('حل شده', 'erfansanat'),
                'bg'     => '#ecfdf5',
                'color'  => '#047857',
                'border' => '#a7f3d0',
            ],
            'wont_fix' => [
                'label'  => __('رد شده / بدون تغییر', 'erfansanat'),
                'bg'     => '#f1f5f9',
                'color'  => '#475569',
                'border' => '#cbd5e1',
            ],
        ];
    }

    /**
     * Register the private `es_site_report` post type in WP Admin.
     */
    public function registerPostType(): void {
        $labels = [
            'name'               => __('گزارش‌های خطا و بهبود', 'erfansanat'),
            'singular_name'      => __('گزارش سایت', 'erfansanat'),
            'menu_name'          => __('گزارش‌های سایت', 'erfansanat'),
            'name_admin_bar'     => __('گزارش سایت', 'erfansanat'),
            'all_items'          => __('همه گزارش‌ها', 'erfansanat'),
            'add_new'            => __('ثبت گزارش دستی', 'erfansanat'),
            'add_new_item'       => __('ثبت گزارش جدید', 'erfansanat'),
            'edit_item'          => __('بررسی و ویرایش گزارش', 'erfansanat'),
            'new_item'           => __('گزارش جدید', 'erfansanat'),
            'view_item'          => __('مشاهده گزارش', 'erfansanat'),
            'search_items'       => __('جستجو در گزارش‌ها', 'erfansanat'),
            'not_found'          => __('هنوز گزارشی ثبت نشده است.', 'erfansanat'),
            'not_found_in_trash' => __('گزارشی در زباله‌دان وجود ندارد.', 'erfansanat'),
        ];

        register_post_type(self::POST_TYPE, [
            'labels'              => $labels,
            'public'              => false,
            'publicly_queryable'  => false,
            'exclude_from_search' => true,
            'show_ui'             => true,
            'show_in_menu'        => true,
            'show_in_nav_menus'   => false,
            'show_in_admin_bar'   => false,
            'menu_position'       => 26,
            'menu_icon'           => 'dashicons-warning',
            'capability_type'     => 'post',
            'map_meta_cap'        => false,
            'capabilities'        => [
                'edit_post'              => 'manage_options',
                'read_post'              => 'manage_options',
                'delete_post'            => 'manage_options',
                'edit_posts'             => 'manage_options',
                'edit_others_posts'      => 'manage_options',
                'publish_posts'          => 'manage_options',
                'read_private_posts'     => 'manage_options',
                'delete_posts'           => 'manage_options',
                'delete_private_posts'   => 'manage_options',
                'delete_published_posts' => 'manage_options',
                'delete_others_posts'    => 'manage_options',
                'edit_private_posts'     => 'manage_options',
                'edit_published_posts'   => 'manage_options',
                'create_posts'           => 'manage_options',
            ],
            'hierarchical'        => false,
            'has_archive'         => false,
            'rewrite'             => false,
            'query_var'           => false,
            'supports'            => ['title', 'editor'],
            'show_in_rest'        => false,
        ]);
    }

    /**
     * Handle frontend AJAX report submission.
     */
    public function handleAjaxSubmit(): void {
        $nonce = isset($_POST[self::NONCE_FIELD]) ? sanitize_text_field((string) wp_unslash($_POST[self::NONCE_FIELD])) : '';
        if ($nonce === '' || !wp_verify_nonce($nonce, self::NONCE_ACTION)) {
            wp_send_json_error([
                'message' => __('نشست امنیتی منقضی شده است. لطفاً صفحه را رفرش کرده و مجدداً تلاش کنید.', 'erfansanat'),
            ], 403);
        }

        // Silent honeypot check for bots
        $hp = isset($_POST[self::HONEYPOT_FIELD]) ? trim((string) wp_unslash($_POST[self::HONEYPOT_FIELD])) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- honeypot value is only compared with '' and never stored
        if ($hp !== '') {
            wp_send_json_success([
                'message' => __('گزارش شما با موفقیت ثبت شد. سپاس از همراهی شما!', 'erfansanat'),
            ]);
        }

        // Per-IP rate limit (5 reports per 10 minutes; bypassed for admins)
        $isAdmin = function_exists('current_user_can') && current_user_can('manage_options');
        $clientIp = $this->getClientIp();
        if (!$isAdmin && $clientIp !== '') {
            $rlKey = 'es_sr_rl_' . md5($clientIp);
            $count = (int) get_transient($rlKey);
            if ($count >= 5) {
                wp_send_json_error([
                    'message' => __('تعداد گزارش‌های ارسالی شما در دقایق اخیر زیاد است. لطفاً چند دقیقه دیگر دوباره تلاش کنید.', 'erfansanat'),
                ], 429);
            }
            set_transient($rlKey, $count + 1, 10 * MINUTE_IN_SECONDS);
        }

        $types = self::getTypes();
        $rawType = isset($_POST['report_type']) ? sanitize_key((string) wp_unslash($_POST['report_type'])) : 'bug';
        $type = isset($types[$rawType]) ? $rawType : 'bug';

        $subject = isset($_POST['report_subject']) ? sanitize_text_field((string) wp_unslash($_POST['report_subject'])) : '';
        $message = isset($_POST['report_message']) ? sanitize_textarea_field((string) wp_unslash($_POST['report_message'])) : '';
        $pageUrl = isset($_POST['report_page_url']) ? esc_url_raw((string) wp_unslash($_POST['report_page_url'])) : '';
        $pageTitle = isset($_POST['report_page_title']) ? sanitize_text_field((string) wp_unslash($_POST['report_page_title'])) : '';
        $viewport = isset($_POST['report_viewport']) ? sanitize_text_field((string) wp_unslash($_POST['report_viewport'])) : '';
        $reporterName = isset($_POST['reporter_name']) ? sanitize_text_field((string) wp_unslash($_POST['reporter_name'])) : '';
        $reporterContact = isset($_POST['reporter_contact']) ? sanitize_text_field((string) wp_unslash($_POST['reporter_contact'])) : '';

        $message = trim($message);
        $msgLen = function_exists('mb_strlen') ? mb_strlen($message, 'UTF-8') : strlen($message);
        if ($msgLen < 5) {
            wp_send_json_error([
                'message' => __('لطفاً توضیح خطا یا پیشنهاد خود را حداقل در ۵ کاراکتر بنویسید.', 'erfansanat'),
            ], 400);
        }
        if ($msgLen > 3000) {
            $message = function_exists('mb_substr') ? mb_substr($message, 0, 3000, 'UTF-8') : substr($message, 0, 3000);
        }

        $userId = function_exists('get_current_user_id') ? (int) get_current_user_id() : 0;
        if ($userId > 0 && ($reporterName === '' || $reporterContact === '')) {
            $user = get_userdata($userId);
            if ($user) {
                if ($reporterName === '') {
                    $reporterName = sanitize_text_field((string) $user->display_name);
                }
                if ($reporterContact === '') {
                    $reporterContact = sanitize_email((string) $user->user_email);
                }
            }
        }

        if ($pageUrl === '' && !empty($_SERVER['HTTP_REFERER'])) {
            $pageUrl = esc_url_raw((string) wp_unslash($_SERVER['HTTP_REFERER']));
        }

        $typePrefix = '[' . $types[$type]['short'] . '] ';
        if ($subject !== '') {
            $postTitle = $typePrefix . (function_exists('mb_substr') ? mb_substr($subject, 0, 110, 'UTF-8') : substr($subject, 0, 110));
        } else {
            $snippet = preg_replace('/\s+/u', ' ', $message) ?: $message;
            $shortSnippet = function_exists('mb_substr') ? mb_substr($snippet, 0, 68, 'UTF-8') : substr($snippet, 0, 68);
            if ($msgLen > 68) {
                $shortSnippet .= '…';
            }
            $postTitle = $typePrefix . $shortSnippet;
        }

        $postId = wp_insert_post([
            'post_type'    => self::POST_TYPE,
            'post_status'  => 'publish',
            'post_title'   => $postTitle,
            'post_content' => $message,
            'post_author'  => $userId > 0 ? $userId : 0,
        ], true);

        if (is_wp_error($postId) || !$postId) {
            wp_send_json_error([
                'message' => __('خطایی در ثبت گزارش رخ داد. لطفاً لحظاتی بعد دوباره تلاش کنید.', 'erfansanat'),
            ], 500);
        }

        $userAgent = isset($_SERVER['HTTP_USER_AGENT'])
            ? sanitize_text_field(substr((string) wp_unslash($_SERVER['HTTP_USER_AGENT']), 0, 280)) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitize_text_field() wraps the truncated user agent
            : '';

        update_post_meta($postId, '_es_report_type', $type);
        update_post_meta($postId, '_es_report_status', 'new');
        update_post_meta($postId, '_es_report_page_url', $pageUrl);
        update_post_meta($postId, '_es_report_page_title', $pageTitle);
        $safeSubstr = static fn (string $s, int $len): string => function_exists('mb_substr') ? mb_substr($s, 0, $len, 'UTF-8') : substr($s, 0, $len);
        update_post_meta($postId, '_es_report_viewport', $safeSubstr($viewport, 40));
        update_post_meta($postId, '_es_report_reporter_name', $safeSubstr($reporterName, 100));
        update_post_meta($postId, '_es_report_reporter_contact', $safeSubstr($reporterContact, 120));
        update_post_meta($postId, '_es_report_user_id', $userId);
        update_post_meta($postId, '_es_report_user_agent', $userAgent);
        if ($clientIp !== '') {
            update_post_meta($postId, '_es_report_ip', sanitize_text_field($clientIp));
        }

        self::invalidateOpenCount();

        wp_send_json_success([
            'report_id' => (int) $postId,
            'message'   => __('گزارش شما با موفقیت ثبت شد و برای تیم فنی ارسال گردید. از کمک شما برای بهبود سایت سپاسگزاریم!', 'erfansanat'),
        ]);
    }

    /**
     * Handle inline quick status update in WP Admin list table via AJAX.
     */
    public function handleAjaxStatusUpdate(): void {
        check_ajax_referer(self::ADMIN_NONCE_ACTION, 'nonce');

        $postId = isset($_POST['post_id']) ? absint($_POST['post_id']) : 0;
        $status = isset($_POST['status']) ? sanitize_key((string) wp_unslash($_POST['status'])) : '';
        $statuses = self::getStatuses();

        if ($postId <= 0 || get_post_type($postId) !== self::POST_TYPE || !isset($statuses[$status])) {
            wp_send_json_error(['message' => __('درخواست نامعتبر است.', 'erfansanat')], 400);
        }

        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('دسترسی غیرمجاز.', 'erfansanat')], 403);
        }

        update_post_meta($postId, '_es_report_status', $status);
        self::invalidateOpenCount();

        wp_send_json_success([
            'post_id' => $postId,
            'status'  => $status,
            'meta'    => $statuses[$status],
        ]);
    }

    /**
     * Customize admin table columns for `es_site_report`.
     *
     * @param array<string, string> $columns
     * @return array<string, string>
     */
    public function customizeColumns(array $columns): array {
        return [
            'cb'                 => $columns['cb'] ?? '<input type="checkbox" />',
            'title'              => __('عنوان و شرح گزارش', 'erfansanat'),
            'es_report_type'     => __('نوع', 'erfansanat'),
            'es_report_status'   => __('وضعیت رسیدگی', 'erfansanat'),
            'es_report_page'     => __('صفحه گزارش‌شده', 'erfansanat'),
            'es_report_reporter' => __('گزارش‌دهنده', 'erfansanat'),
            'date'               => __('تاریخ ثبت', 'erfansanat'),
        ];
    }

    /**
     * Render custom admin list table column values.
     */
    public function renderColumn(string $column, int $postId): void {
        if ($column === 'es_report_type') {
            $types = self::getTypes();
            $type  = (string) get_post_meta($postId, '_es_report_type', true);
            $meta  = $types[$type] ?? $types['bug'];
            printf(
                '<span class="es-sr-badge" style="background:%s;color:%s;border-color:%s;">%s</span>',
                esc_attr($meta['bg']),
                esc_attr($meta['color']),
                esc_attr($meta['border']),
                esc_html($meta['short'])
            );
            return;
        }

        if ($column === 'es_report_status') {
            $statuses = self::getStatuses();
            $current  = (string) get_post_meta($postId, '_es_report_status', true);
            if (!isset($statuses[$current])) {
                $current = 'new';
            }
            $meta = $statuses[$current];
            $canEdit = current_user_can('manage_options');

            if ($canEdit) {
                printf(
                    '<select class="es-sr-status-select" data-post-id="%d" style="background:%s;color:%s;border-color:%s;" aria-label="%s">',
                    (int) $postId,
                    esc_attr($meta['bg']),
                    esc_attr($meta['color']),
                    esc_attr($meta['border']),
                    esc_attr__('تغییر وضعیت گزارش', 'erfansanat')
                );
                foreach ($statuses as $key => $info) {
                    printf(
                        '<option value="%s"%s>%s</option>',
                        esc_attr($key),
                        selected($current, $key, false),
                        esc_html($info['label'])
                    );
                }
                echo '</select><span class="es-sr-save-indicator" aria-live="polite"></span>';
            } else {
                printf(
                    '<span class="es-sr-badge" style="background:%s;color:%s;border-color:%s;">%s</span>',
                    esc_attr($meta['bg']),
                    esc_attr($meta['color']),
                    esc_attr($meta['border']),
                    esc_html($meta['label'])
                );
            }
            return;
        }

        if ($column === 'es_report_page') {
            $url   = (string) get_post_meta($postId, '_es_report_page_url', true);
            $title = (string) get_post_meta($postId, '_es_report_page_title', true);
            if ($url !== '') {
                $path = (string) (wp_parse_url($url, PHP_URL_PATH) ?: '/');
                $decodedPath = rawurldecode($path);
                $label = $decodedPath !== '' ? $decodedPath : $url;
                printf(
                    '<a href="%s" target="_blank" rel="noopener noreferrer" class="es-sr-page-link" title="%s">%s ↗</a>',
                    esc_url($url),
                    esc_attr($title !== '' ? $title : $url),
                    esc_html($label)
                );
                if ($title !== '') {
                    printf('<div class="es-sr-subtext">%s</div>', esc_html(wp_html_excerpt($title, 48, '…')));
                }
            } else {
                echo '<span class="es-sr-muted">—</span>';
            }
            return;
        }

        if ($column === 'es_report_reporter') {
            $name    = (string) get_post_meta($postId, '_es_report_reporter_name', true);
            $contact = (string) get_post_meta($postId, '_es_report_reporter_contact', true);
            $userId  = (int) get_post_meta($postId, '_es_report_user_id', true);

            if ($name !== '') {
                echo '<strong>' . esc_html($name) . '</strong>';
            } elseif ($userId > 0) {
                $user = get_userdata($userId);
                echo '<strong>' . esc_html($user ? $user->display_name : ('#' . $userId)) . '</strong>';
            } else {
                echo '<span class="es-sr-muted">' . esc_html__('کاربر مهمان', 'erfansanat') . '</span>';
            }

            if ($contact !== '') {
                echo '<div class="es-sr-subtext" dir="ltr">' . esc_html($contact) . '</div>';
            }
        }
    }

    /**
     * Add status & type filter dropdowns above the WP Admin list table.
     */
    public function renderAdminFilters(string $postType): void {
        if ($postType !== self::POST_TYPE) {
            return;
        }

        $selectedStatus = isset($_GET['es_report_status']) ? sanitize_key((string) wp_unslash($_GET['es_report_status'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only admin list filter / notice flag, no state change
        $selectedType   = isset($_GET['es_report_type']) ? sanitize_key((string) wp_unslash($_GET['es_report_type'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only admin list filter / notice flag, no state change

        echo '<select name="es_report_status">';
        echo '<option value="">' . esc_html__('همه وضعیت‌ها', 'erfansanat') . '</option>';
        foreach (self::getStatuses() as $key => $info) {
            printf(
                '<option value="%s"%s>%s</option>',
                esc_attr($key),
                selected($selectedStatus, $key, false),
                esc_html($info['label'])
            );
        }
        echo '</select>';

        echo '<select name="es_report_type">';
        echo '<option value="">' . esc_html__('همه نوع‌ها', 'erfansanat') . '</option>';
        foreach (self::getTypes() as $key => $info) {
            printf(
                '<option value="%s"%s>%s</option>',
                esc_attr($key),
                selected($selectedType, $key, false),
                esc_html($info['short'])
            );
        }
        echo '</select>';
    }

    /**
     * Apply status & type filters to WP Admin list query.
     */
    public function applyAdminFilters(\WP_Query $query): void {
        if (!is_admin() || !$query->is_main_query()) {
            return;
        }
        if ($query->get('post_type') !== self::POST_TYPE) {
            return;
        }

        $metaQuery = (array) $query->get('meta_query');
        $statuses  = self::getStatuses();
        $types     = self::getTypes();

        $status = isset($_GET['es_report_status']) ? sanitize_key((string) wp_unslash($_GET['es_report_status'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only admin list filter / notice flag, no state change
        if ($status !== '' && isset($statuses[$status])) {
            $metaQuery[] = [
                'key'     => '_es_report_status',
                'value'   => $status,
                'compare' => '=',
            ];
        }

        $type = isset($_GET['es_report_type']) ? sanitize_key((string) wp_unslash($_GET['es_report_type'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only admin list filter / notice flag, no state change
        if ($type !== '' && isset($types[$type])) {
            $metaQuery[] = [
                'key'     => '_es_report_type',
                'value'   => $type,
                'compare' => '=',
            ];
        }

        if (!empty($metaQuery)) {
            $query->set('meta_query', $metaQuery);
        }
    }

    /**
     * Add quick status filter views with counts above the list table.
     *
     * @param array<string, string> $views
     * @return array<string, string>
     */
    public function addStatusViews(array $views): array {
        $counts = $this->getStatusCounts();
        $active = isset($_GET['es_report_status']) ? sanitize_key((string) wp_unslash($_GET['es_report_status'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only admin list filter / notice flag, no state change
        $baseUrl = admin_url('edit.php?post_type=' . self::POST_TYPE);

        foreach (self::getStatuses() as $key => $info) {
            $cnt = $counts[$key] ?? 0;
            $url = add_query_arg('es_report_status', $key, $baseUrl);
            $cls = $active === $key ? ' class="current" aria-current="page"' : '';
            $views['es_status_' . $key] = sprintf(
                '<a href="%s"%s>%s <span class="count">(%d)</span></a>',
                esc_url($url),
                $cls,
                esc_html($info['label']),
                $cnt
            );
        }

        return $views;
    }

    /**
     * Register bulk actions for quick status changes.
     *
     * @param array<string, string> $actions
     * @return array<string, string>
     */
    public function registerBulkActions(array $actions): array {
        $actions['es_mark_resolved']     = __('علامت‌گذاری: حل شده', 'erfansanat');
        $actions['es_mark_needs_review'] = __('علامت‌گذاری: نیاز به بررسی', 'erfansanat');
        $actions['es_mark_in_progress']  = __('علامت‌گذاری: در حال رفع / پیگیری', 'erfansanat');
        $actions['es_mark_wont_fix']     = __('علامت‌گذاری: رد شده / بدون تغییر', 'erfansanat');
        return $actions;
    }

    /**
     * Process bulk status update actions.
     *
     * @param string     $redirectTo
     * @param string     $action
     * @param array<int> $postIds
     */
    public function handleBulkActions(string $redirectTo, string $action, array $postIds): string {
        $map = [
            'es_mark_resolved'     => 'resolved',
            'es_mark_needs_review' => 'needs_review',
            'es_mark_in_progress'  => 'in_progress',
            'es_mark_wont_fix'     => 'wont_fix',
        ];
        if (!isset($map[$action])) {
            return $redirectTo;
        }

        $targetStatus = $map[$action];
        $updated = 0;
        foreach ($postIds as $pid) {
            $pid = (int) $pid;
            if ($pid > 0 && current_user_can('manage_options')) {
                update_post_meta($pid, '_es_report_status', $targetStatus);
                $updated++;
            }
        }

        if ($updated > 0) {
            self::invalidateOpenCount();
        }

        return add_query_arg([
            'es_sr_bulk_updated' => $updated,
            'es_sr_bulk_status'  => $targetStatus,
        ], $redirectTo);
    }

    /**
     * Show admin confirmation notice after bulk status change.
     */
    public function renderBulkActionNotice(): void {
        if (empty($_GET['es_sr_bulk_updated'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only admin list filter / notice flag, no state change
            return;
        }
        $screen = function_exists('get_current_screen') ? get_current_screen() : null;
        if (!$screen || $screen->post_type !== self::POST_TYPE) {
            return;
        }
        $count = absint($_GET['es_sr_bulk_updated']); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only admin list filter / notice flag, no state change
        $statusKey = isset($_GET['es_sr_bulk_status']) ? sanitize_key((string) wp_unslash($_GET['es_sr_bulk_status'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only admin list filter / notice flag, no state change
        $statuses = self::getStatuses();
        $label = $statuses[$statusKey]['label'] ?? $statusKey;

        printf(
            '<div class="notice notice-success is-dismissible"><p>%s</p></div>',
            esc_html(sprintf(__('وضعیت %d گزارش به «%s» تغییر یافت.', 'erfansanat'), $count, $label))
        );
    }

    /**
     * Register edit screen meta boxes.
     */
    public function registerMetaBoxes(): void {
        add_meta_box(
            'es_site_report_workflow',
            __('وضعیت بررسی و اطلاعات فنی گزارش', 'erfansanat'),
            [$this, 'renderMetaBox'],
            self::POST_TYPE,
            'normal',
            'high'
        );
    }

    /**
     * Render the report workflow & technical context meta box.
     */
    public function renderMetaBox(\WP_Post $post): void {
        wp_nonce_field(self::ADMIN_NONCE_ACTION, 'es_site_report_meta_nonce');

        $type      = (string) get_post_meta($post->ID, '_es_report_type', true) ?: 'bug';
        $status    = (string) get_post_meta($post->ID, '_es_report_status', true) ?: 'new';
        $pageUrl   = (string) get_post_meta($post->ID, '_es_report_page_url', true);
        $pageTitle = (string) get_post_meta($post->ID, '_es_report_page_title', true);
        $name      = (string) get_post_meta($post->ID, '_es_report_reporter_name', true);
        $contact   = (string) get_post_meta($post->ID, '_es_report_reporter_contact', true);
        $userId    = (int) get_post_meta($post->ID, '_es_report_user_id', true);
        $viewport  = (string) get_post_meta($post->ID, '_es_report_viewport', true);
        $userAgent = (string) get_post_meta($post->ID, '_es_report_user_agent', true);
        $ip        = (string) get_post_meta($post->ID, '_es_report_ip', true);
        $adminNote = (string) get_post_meta($post->ID, '_es_report_admin_note', true);
        ?>
        <div class="es-sr-metabox">
            <div class="es-sr-grid">
                <div class="es-sr-field">
                    <label for="es_report_status_field"><strong><?php esc_html_e('وضعیت رسیدگی', 'erfansanat'); ?></strong></label>
                    <select id="es_report_status_field" name="es_report_status" class="widefat">
                        <?php foreach (self::getStatuses() as $key => $info) : ?>
                            <option value="<?php echo esc_attr($key); ?>" <?php selected($status, $key); ?>>
                                <?php echo esc_html($info['label']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="es-sr-field">
                    <label for="es_report_type_field"><strong><?php esc_html_e('نوع گزارش', 'erfansanat'); ?></strong></label>
                    <select id="es_report_type_field" name="es_report_type" class="widefat">
                        <?php foreach (self::getTypes() as $key => $info) : ?>
                            <option value="<?php echo esc_attr($key); ?>" <?php selected($type, $key); ?>>
                                <?php echo esc_html($info['label']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="es-sr-field" style="margin-top:14px;">
                <label for="es_report_admin_note_field"><strong><?php esc_html_e('یادداشت داخلی مدیر / نتیجه پیگیری', 'erfansanat'); ?></strong></label>
                <textarea id="es_report_admin_note_field" name="es_report_admin_note" rows="3" class="widefat" placeholder="<?php esc_attr_e('توضیحات رفع خطا، شماره تسک یا یادداشت تیم فنی...', 'erfansanat'); ?>"><?php echo esc_textarea($adminNote); ?></textarea>
            </div>

            <div class="es-sr-tech-box">
                <h4><?php esc_html_e('اطلاعات ثبت‌شده خودکار', 'erfansanat'); ?></h4>
                <table class="es-sr-tech-table">
                    <tr>
                        <th><?php esc_html_e('لینک صفحه:', 'erfansanat'); ?></th>
                        <td>
                            <?php if ($pageUrl !== '') : ?>
                                <a href="<?php echo esc_url($pageUrl); ?>" target="_blank" rel="noopener noreferrer" dir="ltr"><?php echo esc_html(rawurldecode($pageUrl)); ?> ↗</a>
                            <?php else : ?>
                                <span>—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php if ($pageTitle !== '') : ?>
                    <tr>
                        <th><?php esc_html_e('عنوان صفحه:', 'erfansanat'); ?></th>
                        <td><?php echo esc_html($pageTitle); ?></td>
                    </tr>
                    <?php endif; ?>
                    <tr>
                        <th><?php esc_html_e('گزارش‌دهنده:', 'erfansanat'); ?></th>
                        <td>
                            <?php
                            echo esc_html($name !== '' ? $name : __('کاربر مهمان', 'erfansanat'));
                            if ($userId > 0) {
                                $editUserUrl = get_edit_user_link($userId);
                                echo ' (<a href="' . esc_url($editUserUrl) . '">#' . (int) $userId . '</a>)';
                            }
                            if ($contact !== '') {
                                echo ' — <span dir="ltr">' . esc_html($contact) . '</span>';
                            }
                            ?>
                        </td>
                    </tr>
                    <?php if ($viewport !== '') : ?>
                    <tr>
                        <th><?php esc_html_e('ابعاد نمایشگر:', 'erfansanat'); ?></th>
                        <td dir="ltr"><?php echo esc_html($viewport); ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if ($ip !== '') : ?>
                    <tr>
                        <th><?php esc_html_e('آی‌پی:', 'erfansanat'); ?></th>
                        <td dir="ltr"><?php echo esc_html($ip); ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if ($userAgent !== '') : ?>
                    <tr>
                        <th><?php esc_html_e('مرورگر / دستگاه:', 'erfansanat'); ?></th>
                        <td dir="ltr" style="font-size:11px;color:#475569;word-break:break-all;"><?php echo esc_html($userAgent); ?></td>
                    </tr>
                    <?php endif; ?>
                </table>
            </div>
        </div>
        <?php
    }

    /**
     * Save meta box fields on report post save.
     */
    public function saveMetaBox(int $postId, \WP_Post $post): void {
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        if ($post->post_type !== self::POST_TYPE) {
            return;
        }
        if (!isset($_POST['es_site_report_meta_nonce']) || !wp_verify_nonce(sanitize_text_field((string) wp_unslash($_POST['es_site_report_meta_nonce'])), self::ADMIN_NONCE_ACTION)) {
            return;
        }
        if (!current_user_can('manage_options')) {
            return;
        }

        $statuses = self::getStatuses();
        $types    = self::getTypes();

        if (isset($_POST['es_report_status'])) {
            $status = sanitize_key((string) wp_unslash($_POST['es_report_status']));
            if (isset($statuses[$status])) {
                update_post_meta($postId, '_es_report_status', $status);
            }
        }

        if (isset($_POST['es_report_type'])) {
            $type = sanitize_key((string) wp_unslash($_POST['es_report_type']));
            if (isset($types[$type])) {
                update_post_meta($postId, '_es_report_type', $type);
            }
        }

        if (isset($_POST['es_report_admin_note'])) {
            $note = sanitize_textarea_field((string) wp_unslash($_POST['es_report_admin_note']));
            update_post_meta($postId, '_es_report_admin_note', $note);
        }

        self::invalidateOpenCount();
    }

    /**
     * Append a red notification bubble to the WP Admin menu when open reports exist.
     */
    public function appendMenuOpenCountBadge(): void {
        global $menu;
        if (!is_array($menu)) {
            return;
        }

        $openCount = $this->getOpenReportsCount();
        if ($openCount <= 0) {
            return;
        }

        $targetSlug = 'edit.php?post_type=' . self::POST_TYPE;
        foreach ($menu as $idx => $item) {
            if (isset($item[2]) && $item[2] === $targetSlug) {
                $menu[$idx][0] .= sprintf(
                    ' <span class="awaiting-mod update-plugins count-%1$d"><span class="pending-count">%1$d</span></span>',
                    $openCount
                );
                break;
            }
        }
    }

    /**
     * Render compact CSS on the WP Admin list screen for `es_site_report`.
     */
    public function renderListTableStyles(): void {
        $screen = function_exists('get_current_screen') ? get_current_screen() : null;
        if (!$screen || $screen->post_type !== self::POST_TYPE) {
            return;
        }
        ?>
        <style>
            .es-sr-badge {
                display: inline-block;
                padding: 2px 9px;
                border-radius: 999px;
                font-size: 11px;
                font-weight: 700;
                border: 1px solid transparent;
                white-space: nowrap;
            }
            .es-sr-status-select {
                border-radius: 8px;
                font-size: 12px;
                font-weight: 700;
                padding: 2px 24px 2px 8px;
                min-height: 28px;
                cursor: pointer;
            }
            .es-sr-save-indicator {
                display: inline-block;
                margin-inline-start: 6px;
                font-size: 11px;
                font-weight: 700;
                color: #047857;
            }
            .es-sr-page-link {
                font-weight: 600;
                text-decoration: none;
                direction: ltr;
                unicode-bidi: embed;
                display: inline-block;
                max-width: 240px;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
            }
            .es-sr-subtext {
                font-size: 11px;
                color: #64748b;
                margin-top: 2px;
            }
            .es-sr-muted {
                color: #94a3b8;
            }
        </style>
        <?php
    }

    /**
     * Render edit screen styles for the meta box.
     */
    public function renderEditScreenStyles(): void {
        $screen = function_exists('get_current_screen') ? get_current_screen() : null;
        if (!$screen || $screen->post_type !== self::POST_TYPE) {
            return;
        }
        ?>
        <style>
            .es-sr-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
            @media (max-width: 782px) { .es-sr-grid { grid-template-columns: 1fr; } }
            .es-sr-field label { display: block; margin-bottom: 6px; }
            .es-sr-tech-box { margin-top: 16px; padding: 14px 16px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; }
            .es-sr-tech-box h4 { margin: 0 0 10px; font-size: 13px; color: #0f172a; }
            .es-sr-tech-table { width: 100%; border-collapse: collapse; }
            .es-sr-tech-table th { width: 130px; text-align: right; padding: 5px 0; color: #64748b; font-weight: 600; vertical-align: top; }
            .es-sr-tech-table td { padding: 5px 8px; color: #0f172a; }
        </style>
        <?php
    }

    /**
     * Render inline JS for instant AJAX status switching on the `es_site_report` list table.
     */
    public function renderListTableAssets(): void {
        $screen = function_exists('get_current_screen') ? get_current_screen() : null;
        if (!$screen || $screen->post_type !== self::POST_TYPE) {
            return;
        }
        $nonce = wp_create_nonce(self::ADMIN_NONCE_ACTION);
        ?>
        <script>
        (function () {
            var selects = document.querySelectorAll('.es-sr-status-select');
            if (!selects.length || typeof ajaxurl === 'undefined') return;
            var nonce = <?php echo wp_json_encode($nonce); ?>;
            selects.forEach(function (sel) {
                sel.addEventListener('change', function () {
                    var postId = sel.getAttribute('data-post-id');
                    var status = sel.value;
                    var indicator = sel.nextElementSibling;
                    sel.disabled = true;
                    if (indicator) indicator.textContent = '...';
                    var fd = new URLSearchParams();
                    fd.append('action', 'es_update_site_report_status');
                    fd.append('nonce', nonce);
                    fd.append('post_id', postId);
                    fd.append('status', status);
                    fetch(ajaxurl, { method: 'POST', credentials: 'same-origin', body: fd })
                        .then(function (r) { return r.json(); })
                        .then(function (res) {
                            if (res && res.success && res.data && res.data.meta) {
                                sel.style.background = res.data.meta.bg;
                                sel.style.color = res.data.meta.color;
                                sel.style.borderColor = res.data.meta.border;
                                if (indicator) {
                                    indicator.textContent = '✓ ذخیره شد';
                                    setTimeout(function () { indicator.textContent = ''; }, 1800);
                                }
                            } else if (indicator) {
                                indicator.textContent = 'خطا!';
                            }
                        })
                        .catch(function () {
                            if (indicator) indicator.textContent = 'خطا!';
                        })
                        .finally(function () {
                            sel.disabled = false;
                        });
                });
            });
        })();
        </script>
        <?php
    }

    /**
     * Count reports grouped by status in a single SQL query.
     *
     * @return array<string, int>
     */
    protected function getStatusCounts(): array {
        global $wpdb;
        $counts = array_fill_keys(array_keys(self::getStatuses()), 0);
        if (!isset($wpdb) || !is_object($wpdb)) {
            return $counts;
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT COALESCE(pm.meta_value, 'new') AS report_status, COUNT(DISTINCT p.ID) AS total
                 FROM {$wpdb->posts} p
                 LEFT JOIN {$wpdb->postmeta} pm ON (p.ID = pm.post_id AND pm.meta_key = %s)
                 WHERE p.post_type = %s AND p.post_status = 'publish'
                 GROUP BY pm.meta_value",
                '_es_report_status',
                self::POST_TYPE
            )
        );

        if (is_array($rows)) {
            foreach ($rows as $row) {
                $st = (string) ($row->report_status ?? 'new');
                if (isset($counts[$st])) {
                    $counts[$st] += (int) ($row->total ?? 0);
                }
            }
        }

        return $counts;
    }

    /**
     * Cached count of open (`new` + `needs_review`) reports for the WP Admin menu badge.
     */
    protected function getOpenReportsCount(): int {
        $cached = get_transient(self::OPEN_COUNT_CACHE);
        if ($cached !== false) {
            return (int) $cached;
        }

        $counts = $this->getStatusCounts();
        $open = ($counts['new'] ?? 0) + ($counts['needs_review'] ?? 0);
        set_transient(self::OPEN_COUNT_CACHE, $open, 5 * MINUTE_IN_SECONDS);
        return $open;
    }

    /**
     * Invalidate open count transient when a report is trashed/deleted.
     */
    public function maybeInvalidateOpenCount(int $postId, mixed $post = null): void {
        $pt = ($post instanceof \WP_Post)
            ? (string) $post->post_type
            : (function_exists('get_post_type') ? (string) get_post_type($postId) : '');
        if ($pt === self::POST_TYPE) {
            self::invalidateOpenCount();
        }
    }

    /**
     * Clear open count cache.
     */
    public static function invalidateOpenCount(): void {
        delete_transient(self::OPEN_COUNT_CACHE);
    }

    /**
     * Safely resolve client IP for rate limiting.
     */
    protected function getClientIp(): string {
        $remote = isset($_SERVER['REMOTE_ADDR']) ? trim((string) wp_unslash($_SERVER['REMOTE_ADDR'])) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- validated with filter_var(FILTER_VALIDATE_IP) below
        if ($remote !== '' && filter_var($remote, FILTER_VALIDATE_IP)) {
            return $remote;
        }
        return '';
    }
}
