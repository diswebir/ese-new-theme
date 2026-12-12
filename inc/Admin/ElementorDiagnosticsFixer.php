<?php
/**
 * Non-Destructive One-by-One Elementor Diagnostics Fixer & Undo Manager.
 * Safely migrates individual Elementor Theme Builder templates, managed theme pages,
 * WooCommerce products, and regular posts/pages/projects to native theme rendering
 * while preserving _elementor_data and storing per-item backups for instant Undo.
 *
 * @package ErfanSanat\Theme\Admin
 */

namespace ErfanSanat\Theme\Admin;

defined('ABSPATH') || exit;

class ElementorDiagnosticsFixer {

    public const BACKUP_OPTION  = 'es_elementor_diag_backups';
    public const DIAG_TRANSIENT = 'es_elementor_legacy_diag_v1';
    public const ALLOWED_TYPES  = ['managed_page', 'product', 'content_post', 'tb_template'];

    /**
     * Build a deterministic backup key for a single fixed item.
     */
    public static function buildBackupKey(string $itemType, int $postId, string $location = ''): string {
        $base = $itemType . ':' . $postId;
        return $location !== '' ? $base . ':' . $location : $base;
    }

    /**
     * Fix a single Elementor diagnostic item safely and record a per-item backup for Undo.
     *
     * @param array<string, mixed> $context Optional context ('location', 'source', 'recommended_template').
     * @return array{
     *     success: bool,
     *     message: string,
     *     backup_key: string,
     *     changes: array<int, string>
     * }
     */
    public static function fixItem(string $itemType, int $postId, array $context = []): array {
        if (!in_array($itemType, self::ALLOWED_TYPES, true) || $postId <= 0) {
            return [
                'success'    => false,
                'message'    => __('شناسه یا نوع آیتم نامعتبر است.', 'erfansanat'),
                'backup_key' => '',
                'changes'    => [],
            ];
        }

        $post = function_exists('get_post') ? get_post($postId) : null;
        if (!is_object($post)) {
            return [
                'success'    => false,
                'message'    => __('رکورد موردنظر در دیتابیس یافت نشد.', 'erfansanat'),
                'backup_key' => '',
                'changes'    => [],
            ];
        }

        $location  = isset($context['location']) ? (string) $context['location'] : '';
        $source    = isset($context['source']) ? (string) $context['source'] : 'theme_builder';
        $backupKey = self::buildBackupKey($itemType, $postId, $itemType === 'tb_template' ? $location : '');

        $priorEditMode = function_exists('get_post_meta') ? (string) get_post_meta($postId, '_elementor_edit_mode', true) : '';
        $priorTemplate = function_exists('get_post_meta') ? (string) get_post_meta($postId, '_wp_page_template', true) : '';
        $priorContent  = isset($post->post_content) ? (string) $post->post_content : '';
        $priorStatus   = isset($post->post_status) ? (string) $post->post_status : 'publish';

        $backupEntry = [
            'item_type'       => $itemType,
            'post_id'         => $postId,
            'location'        => $location,
            'source'          => $source,
            'edit_mode'       => $priorEditMode,
            'page_template'   => $priorTemplate,
            'post_content'    => $priorContent,
            'post_status'     => $priorStatus,
            'content_changed' => false,
            'status_changed'  => false,
            'created_at'      => time(),
        ];

        $changes = [];

        if ($itemType === 'tb_template') {
            $result = self::applyThemeBuilderFix($postId, $location, $source, $priorStatus, $backupEntry);
            $changes = $result['changes'];
            $backupEntry = $result['backup'];
        } elseif ($itemType === 'managed_page') {
            $recommended = isset($context['recommended_template']) ? (string) $context['recommended_template'] : '';
            $result      = self::applyManagedPageFix($postId, $priorEditMode, $priorTemplate, $recommended, $priorContent);
            $changes     = $result['changes'];
            $backupEntry['content_changed'] = $result['content_changed'];
            if ($result['content_changed']) {
                // Never persist leaked customer/admin PII snapshot inside undo backup storage.
                $backupEntry['post_content']    = '';
                $backupEntry['content_changed'] = false;
            }
        } elseif ($itemType === 'product') {
            $result = self::applyProductFix($postId, $priorEditMode, $priorTemplate, $priorContent);
            $changes = $result['changes'];
            $backupEntry['content_changed'] = $result['content_changed'];
        } elseif ($itemType === 'content_post') {
            $result = self::applyContentPostFix($postId, $priorEditMode, $priorTemplate, $priorContent);
            $changes = $result['changes'];
            $backupEntry['content_changed'] = $result['content_changed'];
        }

        if (empty($changes)) {
            return [
                'success'    => false,
                'message'    => __('تغییری برای اعمال روی این مورد یافت نشد (احتمالاً قبلاً اصلاح شده است).', 'erfansanat'),
                'backup_key' => $backupKey,
                'changes'    => [],
            ];
        }

        self::saveBackupEntry($backupKey, $backupEntry);
        self::invalidateCaches();

        return [
            'success'    => true,
            'message'    => __('اصلاح با موفقیت انجام شد (با امکان بازگردانی).', 'erfansanat'),
            'backup_key' => $backupKey,
            'changes'    => $changes,
        ];
    }

    /**
     * Restore a previously fixed item from its stored backup snapshot.
     *
     * @return array{success: bool, message: string}
     */
    public static function undoItem(string $itemType, int $postId, string $location = ''): array {
        if (!in_array($itemType, self::ALLOWED_TYPES, true) || $postId <= 0) {
            return [
                'success' => false,
                'message' => __('شناسه یا نوع آیتم نامعتبر است.', 'erfansanat'),
            ];
        }

        $backupKey = self::buildBackupKey($itemType, $postId, $itemType === 'tb_template' ? $location : '');
        $backups   = self::getBackups();

        if (!isset($backups[$backupKey]) || !is_array($backups[$backupKey])) {
            return [
                'success' => false,
                'message' => __('نسخه پشتیبان برای بازگردانی این آیتم یافت نشد.', 'erfansanat'),
            ];
        }

        $entry = $backups[$backupKey];

        if (!empty($entry['content_changed']) && function_exists('wp_update_post')) {
            $priorContent = (string) ($entry['post_content'] ?? '');
            $slashed      = function_exists('wp_slash') ? wp_slash($priorContent) : $priorContent;
            $res          = wp_update_post([
                'ID'           => $postId,
                'post_content' => $slashed,
            ], true);
            if ((function_exists('is_wp_error') && is_wp_error($res)) || (int) $res <= 0) {
                return [
                    'success' => false,
                    'message' => __('خطا در بازگردانی محتوای برگه.', 'erfansanat'),
                ];
            }
        }

        if (!empty($entry['status_changed']) && function_exists('wp_update_post')) {
            wp_update_post([
                'ID'          => $postId,
                'post_status' => (string) ($entry['post_status'] ?? 'publish'),
            ]);
        }

        if (function_exists('update_post_meta') && function_exists('delete_post_meta')) {
            $priorMode = (string) ($entry['edit_mode'] ?? '');
            if ($priorMode !== '') {
                update_post_meta($postId, '_elementor_edit_mode', $priorMode);
            } else {
                delete_post_meta($postId, '_elementor_edit_mode');
            }

            $priorTpl = (string) ($entry['page_template'] ?? '');
            if ($priorTpl !== '') {
                update_post_meta($postId, '_wp_page_template', $priorTpl);
            } else {
                delete_post_meta($postId, '_wp_page_template');
            }
        }

        if (
            array_key_exists('tb_conditions_backup', $entry)
            && is_array($entry['tb_conditions_backup'])
            && function_exists('get_option')
            && function_exists('update_option')
        ) {
            $currentConditions = get_option('elementor_pro_theme_builder_conditions', []);
            if (!is_array($currentConditions)) {
                $currentConditions = [];
            }
            foreach ($entry['tb_conditions_backup'] as $loc => $condList) {
                if (!isset($currentConditions[$loc]) || !is_array($currentConditions[$loc])) {
                    $currentConditions[$loc] = [];
                }
                $currentConditions[$loc][$postId] = $condList;
            }
            update_option('elementor_pro_theme_builder_conditions', $currentConditions);
        }

        unset($backups[$backupKey]);
        if (function_exists('update_option')) {
            update_option(self::BACKUP_OPTION, $backups, false);
        }

        self::invalidateCaches();

        return [
            'success' => true,
            'message' => __('وضعیت قبلی آیتم با موفقیت بازگردانی شد.', 'erfansanat'),
        ];
    }

    /**
     * Convert Elementor JSON _elementor_data into clean, semantic WordPress HTML.
     */
    public static function extractCleanHtmlFromElementorData(mixed $rawData): string {
        $elements = $rawData;
        if (is_string($rawData)) {
            $trimmed = trim($rawData);
            if ($trimmed === '') {
                return '';
            }
            $decoded  = json_decode($trimmed, true);
            $elements = is_array($decoded) ? $decoded : [];
        }

        if (!is_array($elements) || empty($elements)) {
            return '';
        }

        $chunks = [];
        self::collectElementHtmlChunks($elements, $chunks);

        $html = trim(implode("\n", array_filter($chunks, static fn(string $c): bool => trim($c) !== '')));
        if ($html === '') {
            return '';
        }

        $html = self::stripOrphanShortcodes($html);

        return function_exists('wp_kses_post') ? trim(wp_kses_post($html)) : trim($html);
    }

    /**
     * Invalidate cached Elementor diagnostics transient and Elementor file cache if active.
     */
    public static function invalidateCaches(): void {
        if (function_exists('delete_transient')) {
            delete_transient(self::DIAG_TRANSIENT);
        }

        if (class_exists('\Elementor\Plugin', false)) {
            $plugin = \Elementor\Plugin::$instance ?? null;
            if (is_object($plugin) && isset($plugin->files_manager) && is_object($plugin->files_manager)) {
                if (method_exists($plugin->files_manager, 'clear_cache')) {
                    $plugin->files_manager->clear_cache();
                }
            }
        }
    }

    /**
     * Apply fix for a managed theme page (Home, Blog, WC core, About, Licenses, FAQ, page-templates/*).
     *
     * @return array<int, string>
     */
    /**
     * Apply fix for a theme-managed page (front page, WooCommerce core, custom/slug page).
     *
     * @return array{changes: array<int, string>, content_changed: bool}
     */
    private static function applyManagedPageFix(
        int $postId,
        string $priorEditMode,
        string $priorTemplate,
        string $recommendedTemplate,
        string $priorContent = ''
    ): array {
        $changes        = [];
        $contentChanged = false;

        if (
            class_exists(\ErfanSanat\Theme\WooCommerce\TransactionalPageGuard::class)
            && function_exists('wp_update_post')
        ) {
            $wcType = \ErfanSanat\Theme\WooCommerce\TransactionalPageGuard::resolveTransactionalPageType($postId);
            if ($wcType !== '' && \ErfanSanat\Theme\WooCommerce\TransactionalPageGuard::isCorruptedTransactionalContent($priorContent, $wcType)) {
                $shortcode = '[' . \ErfanSanat\Theme\WooCommerce\TransactionalPageGuard::getExpectedShortcode($wcType) . ']';
                $slashed   = function_exists('wp_slash') ? wp_slash($shortcode) : $shortcode;
                $res       = wp_update_post([
                    'ID'           => $postId,
                    'post_content' => $slashed,
                ], true);
                if ((!function_exists('is_wp_error') || !is_wp_error($res)) && (int) $res > 0) {
                    $contentChanged = true;
                    $changes[]      = sprintf(__('پاک‌سازی محتوای نشت‌یافته/فاسد برگه ووکامرس و بازگردانی %s', 'erfansanat'), $shortcode);
                }
            }
        }

        if ($priorEditMode !== '' && function_exists('delete_post_meta')) {
            delete_post_meta($postId, '_elementor_edit_mode');
            $changes[] = __('حذف وضعیت ویرایشگر المنتور (_elementor_edit_mode)', 'erfansanat');
        }

        if (in_array($priorTemplate, ['elementor_canvas', 'elementor_header_footer'], true) && function_exists('update_post_meta')) {
            $targetTpl = 'default';
            if (
                $recommendedTemplate !== ''
                && str_starts_with($recommendedTemplate, 'page-templates/')
                && function_exists('get_theme_file_path')
                && file_exists(get_theme_file_path($recommendedTemplate))
            ) {
                $targetTpl = $recommendedTemplate;
            }
            update_post_meta($postId, '_wp_page_template', $targetTpl);
            $changes[] = sprintf(__('تغییر قالب برگه به %s', 'erfansanat'), $targetTpl);
        }

        return [
            'changes'         => $changes,
            'content_changed' => $contentChanged,
        ];
    }

    /**
     * Apply fix for a WooCommerce product.
     *
     * @return array{changes: array<int, string>, content_changed: bool}
     */
    private static function applyProductFix(
        int $postId,
        string $priorEditMode,
        string $priorTemplate,
        string $priorContent
    ): array {
        $changes        = [];
        $contentChanged = false;

        $updateFailed   = false;

        if (trim(strip_tags($priorContent)) === '' && function_exists('get_post_meta') && function_exists('wp_update_post')) {
            $rawEl     = get_post_meta($postId, '_elementor_data', true);
            $extracted = self::extractCleanHtmlFromElementorData($rawEl);
            if ($extracted !== '') {
                $slashed = function_exists('wp_slash') ? wp_slash($extracted) : $extracted;
                $res     = wp_update_post([
                    'ID'           => $postId,
                    'post_content' => $slashed,
                ], true);
                if ((!function_exists('is_wp_error') || !is_wp_error($res)) && (int) $res > 0) {
                    $contentChanged = true;
                    $changes[]      = __('استخراج توضیحات تمیز از المنتور به محتوای محصول', 'erfansanat');
                } else {
                    $updateFailed = true;
                }
            }
        }

        if (!$updateFailed && $priorEditMode !== '' && function_exists('delete_post_meta')) {
            delete_post_meta($postId, '_elementor_edit_mode');
            $changes[] = __('حذف _elementor_edit_mode', 'erfansanat');
        }

        if (in_array($priorTemplate, ['elementor_canvas', 'elementor_header_footer'], true) && function_exists('update_post_meta')) {
            update_post_meta($postId, '_wp_page_template', 'default');
            $changes[] = __('بازگردانی قالب برگه به default', 'erfansanat');
        }

        return [
            'changes'         => $changes,
            'content_changed' => $contentChanged,
        ];
    }

    /**
     * Apply fix for a regular page, blog post, or project post.
     *
     * @return array{changes: array<int, string>, content_changed: bool}
     */
    private static function applyContentPostFix(
        int $postId,
        string $priorEditMode,
        string $priorTemplate,
        string $priorContent
    ): array {
        $changes        = [];
        $contentChanged = false;

        $updateFailed   = false;

        if (function_exists('get_post_meta') && function_exists('wp_update_post')) {
            $rawEl     = get_post_meta($postId, '_elementor_data', true);
            $extracted = self::extractCleanHtmlFromElementorData($rawEl);
            if ($extracted !== '') {
                $existingPlain  = trim(strip_tags($priorContent));
                $extractedPlain = trim(strip_tags($extracted));
                $existingLen    = function_exists('mb_strlen') ? mb_strlen($existingPlain, 'UTF-8') : strlen($existingPlain);
                $extractedLen   = function_exists('mb_strlen') ? mb_strlen($extractedPlain, 'UTF-8') : strlen($extractedPlain);

                if ($existingPlain === '' || $extractedLen >= (int) ($existingLen * 0.6)) {
                    $slashed = function_exists('wp_slash') ? wp_slash($extracted) : $extracted;
                    $res     = wp_update_post([
                        'ID'           => $postId,
                        'post_content' => $slashed,
                    ], true);
                    if ((!function_exists('is_wp_error') || !is_wp_error($res)) && (int) $res > 0) {
                        $contentChanged = true;
                        $changes[]      = __('تبدیل محتوای المنتور به HTML بومی وردپرس', 'erfansanat');
                    } else {
                        $updateFailed = true;
                    }
                }
            }
        }

        if (!$updateFailed && $priorEditMode !== '' && function_exists('delete_post_meta')) {
            delete_post_meta($postId, '_elementor_edit_mode');
            $changes[] = __('حذف _elementor_edit_mode', 'erfansanat');
        }

        if (in_array($priorTemplate, ['elementor_canvas', 'elementor_header_footer'], true) && function_exists('update_post_meta')) {
            update_post_meta($postId, '_wp_page_template', 'default');
            $changes[] = __('بازگردانی قالب برگه به default', 'erfansanat');
        }

        return [
            'changes'         => $changes,
            'content_changed' => $contentChanged,
        ];
    }

    /**
     * Apply fix for an active Elementor Pro Theme Builder template or EHF/Jet template.
     *
     * @param array<string, mixed> $backupEntry
     * @return array{changes: array<int, string>, backup: array<string, mixed>}
     */
    private static function applyThemeBuilderFix(
        int $postId,
        string $location,
        string $source,
        string $priorStatus,
        array $backupEntry
    ): array {
        $changes = [];

        if ($source === 'theme_builder' && function_exists('get_option') && function_exists('update_option')) {
            $tbConditions = get_option('elementor_pro_theme_builder_conditions', []);
            if (is_array($tbConditions)) {
                $removedLocations = [];
                foreach ($tbConditions as $locKey => $templates) {
                    if ($location !== '' && (string) $locKey !== $location) {
                        continue;
                    }
                    if (is_array($templates) && array_key_exists($postId, $templates)) {
                        $removedLocations[(string) $locKey] = $templates[$postId];
                        unset($tbConditions[$locKey][$postId]);
                        if (empty($tbConditions[$locKey])) {
                            unset($tbConditions[$locKey]);
                        }
                    }
                }
                if (!empty($removedLocations)) {
                    $backupEntry['tb_conditions_backup'] = $removedLocations;
                    update_option('elementor_pro_theme_builder_conditions', $tbConditions);
                    $changes[] = __('حذف شرط‌های نمایش Theme Builder', 'erfansanat');
                }
            }
        }

        if ($priorStatus === 'publish' && function_exists('wp_update_post')) {
            wp_update_post([
                'ID'          => $postId,
                'post_status' => 'draft',
            ]);
            $backupEntry['status_changed'] = true;
            $changes[] = __('انتقال قالب به پیش‌نویس (Draft)', 'erfansanat');
        }

        return [
            'changes' => $changes,
            'backup'  => $backupEntry,
        ];
    }

    /**
     * Recursively collect clean HTML chunks from Elementor element trees.
     *
     * @param array<int, mixed>  $elements
     * @param array<int, string> $chunks
     */
    private static function collectElementHtmlChunks(array $elements, array &$chunks): void {
        foreach ($elements as $element) {
            if (!is_array($element)) {
                continue;
            }

            $elType = isset($element['elType']) ? (string) $element['elType'] : '';
            if ($elType === 'widget') {
                $rendered = self::renderWidgetToHtml($element);
                if ($rendered !== '') {
                    $chunks[] = $rendered;
                }
                continue;
            }

            if (!empty($element['elements']) && is_array($element['elements'])) {
                self::collectElementHtmlChunks($element['elements'], $chunks);
            }
        }
    }

    /**
     * Render a single Elementor widget array into clean semantic HTML.
     *
     * @param array<string, mixed> $widget
     */
    private static function renderWidgetToHtml(array $widget): string {
        $type     = isset($widget['widgetType']) ? (string) $widget['widgetType'] : '';
        $settings = isset($widget['settings']) && is_array($widget['settings']) ? $widget['settings'] : [];

        switch ($type) {
            case 'heading':
                $title = trim((string) ($settings['title'] ?? ''));
                if ($title === '') {
                    return '';
                }
                $tag = strtolower(trim((string) ($settings['header_size'] ?? 'h2')));
                if ($tag === 'h1' || !in_array($tag, ['h2', 'h3', 'h4', 'h5', 'h6'], true)) {
                    $tag = 'h2';
                }
                $escTitle = function_exists('esc_html') ? esc_html($title) : htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
                $linkUrl  = isset($settings['link']['url']) ? self::sanitizeUrl((string) $settings['link']['url']) : '';
                if ($linkUrl !== '') {
                    $escUrl = function_exists('esc_url') ? esc_url($linkUrl) : $linkUrl;
                    return "<{$tag}><a href=\"{$escUrl}\">{$escTitle}</a></{$tag}>";
                }
                return "<{$tag}>{$escTitle}</{$tag}>";

            case 'text-editor':
                return trim((string) ($settings['editor'] ?? ''));

            case 'image':
                $img = isset($settings['image']) && is_array($settings['image']) ? $settings['image'] : [];
                return self::renderImageFigure($img, (string) ($settings['caption'] ?? ''));

            case 'image-gallery':
            case 'gallery':
            case 'image-carousel':
                $items = [];
                $list  = $settings['wp_gallery'] ?? ($settings['gallery'] ?? ($settings['carousel'] ?? []));
                if (is_array($list)) {
                    foreach ($list as $img) {
                        if (is_array($img)) {
                            $fig = self::renderImageFigure($img, '');
                            if ($fig !== '') {
                                $items[] = $fig;
                            }
                        }
                    }
                }
                return !empty($items) ? '<div class="es-migrated-gallery">' . implode("\n", $items) . '</div>' : '';

            case 'icon-list':
                $rows  = isset($settings['icon_list']) && is_array($settings['icon_list']) ? $settings['icon_list'] : [];
                $items = [];
                foreach ($rows as $row) {
                    if (!is_array($row)) {
                        continue;
                    }
                    $text = trim((string) ($row['text'] ?? ''));
                    if ($text === '') {
                        continue;
                    }
                    $escText = function_exists('esc_html') ? esc_html($text) : htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
                    $url     = isset($row['link']['url']) ? self::sanitizeUrl((string) $row['link']['url']) : '';
                    if ($url !== '') {
                        $escUrl  = function_exists('esc_url') ? esc_url($url) : $url;
                        $items[] = "<li><a href=\"{$escUrl}\">{$escText}</a></li>";
                    } else {
                        $items[] = "<li>{$escText}</li>";
                    }
                }
                return !empty($items) ? "<ul>\n" . implode("\n", $items) . "\n</ul>" : '';

            case 'accordion':
            case 'toggle':
                $tabs = isset($settings['tabs']) && is_array($settings['tabs']) ? $settings['tabs'] : [];
                $out  = [];
                foreach ($tabs as $tab) {
                    if (!is_array($tab)) {
                        continue;
                    }
                    $title   = trim((string) ($tab['tab_title'] ?? ''));
                    $content = trim((string) ($tab['tab_content'] ?? ''));
                    if ($title === '' && $content === '') {
                        continue;
                    }
                    $escTitle = function_exists('esc_html') ? esc_html($title) : htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
                    $out[]    = "<details><summary>{$escTitle}</summary><div>{$content}</div></details>";
                }
                return implode("\n", $out);

            case 'tabs':
            case 'jet-tabs':
                $tabs = isset($settings['tabs']) && is_array($settings['tabs']) ? $settings['tabs'] : [];
                $out  = [];
                foreach ($tabs as $tab) {
                    if (!is_array($tab)) {
                        continue;
                    }
                    $title   = trim((string) ($tab['tab_title'] ?? ($tab['item_label'] ?? '')));
                    $content = trim((string) ($tab['tab_content'] ?? ($tab['item_content'] ?? '')));
                    if ($title === '' && $content === '') {
                        continue;
                    }
                    $escTitle = function_exists('esc_html') ? esc_html($title) : htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
                    $heading  = $escTitle !== '' ? "<h3>{$escTitle}</h3>" : '';
                    $out[]    = "<div class=\"es-migrated-tab\">{$heading}{$content}</div>";
                }
                return !empty($out) ? '<div class="es-migrated-tabs">' . implode("\n", $out) . '</div>' : '';

            case 'button':
                $text = trim((string) ($settings['text'] ?? ''));
                $url  = isset($settings['link']['url']) ? self::sanitizeUrl((string) $settings['link']['url']) : '';
                if ($text === '' || $url === '') {
                    return '';
                }
                $escText = function_exists('esc_html') ? esc_html($text) : htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
                $escUrl  = function_exists('esc_url') ? esc_url($url) : $url;
                return "<p><a href=\"{$escUrl}\" class=\"es-migrated-btn\">{$escText}</a></p>";

            case 'video':
                $url = '';
                foreach (['youtube_url', 'vimeo_url', 'dailymotion_url', 'external_url'] as $key) {
                    if (!empty($settings[$key])) {
                        $val = is_array($settings[$key]) ? (string) ($settings[$key]['url'] ?? '') : (string) $settings[$key];
                        $url = self::sanitizeUrl($val);
                        if ($url !== '') {
                            break;
                        }
                    }
                }
                if ($url === '') {
                    return '';
                }
                $escUrl = function_exists('esc_url') ? esc_url($url) : $url;
                return "<p><a href=\"{$escUrl}\" rel=\"noopener\">{$escUrl}</a></p>";

            case 'html':
            case 'shortcode':
                $raw = (string) ($settings['html'] ?? ($settings['shortcode'] ?? ''));
                return trim(self::stripOrphanShortcodes($raw));

            default:
                // Fallback: preserve readable text from common third-party widgets if present
                foreach (['description', 'content', 'editor', 'title_text'] as $fallbackKey) {
                    if (!empty($settings[$fallbackKey]) && is_string($settings[$fallbackKey])) {
                        return trim($settings[$fallbackKey]);
                    }
                }
                return '';
        }
    }

    /**
     * Render an image array into a standard <figure> element.
     *
     * @param array<string, mixed> $img
     */
    private static function renderImageFigure(array $img, string $caption): string {
        $id  = isset($img['id']) ? (int) $img['id'] : 0;
        $url = isset($img['url']) ? self::sanitizeUrl((string) $img['url']) : '';
        if ($url === '' && $id > 0 && function_exists('wp_get_attachment_image_url')) {
            $url = self::sanitizeUrl((string) wp_get_attachment_image_url($id, 'large'));
        }
        if ($url === '') {
            return '';
        }

        $alt     = trim((string) ($img['alt'] ?? ''));
        $escUrl  = function_exists('esc_url') ? esc_url($url) : $url;
        $escAlt  = function_exists('esc_attr') ? esc_attr($alt) : htmlspecialchars($alt, ENT_QUOTES, 'UTF-8');
        $clsAttr = $id > 0 ? ' class="wp-image-' . $id . '"' : '';

        $html = "<figure class=\"wp-block-image\"><img src=\"{$escUrl}\" alt=\"{$escAlt}\"{$clsAttr} />";
        if (trim($caption) !== '') {
            $escCap = function_exists('esc_html') ? esc_html(trim($caption)) : htmlspecialchars(trim($caption), ENT_QUOTES, 'UTF-8');
            $html  .= "<figcaption>{$escCap}</figcaption>";
        }
        $html .= '</figure>';

        return $html;
    }

    /**
     * Strip orphan Elementor / Jet / WPBakery shortcodes from HTML.
     */
    private static function stripOrphanShortcodes(string $html): string {
        if ($html === '') {
            return '';
        }
        $patterns = [
            '/\[elementor-template[^\]]*\]/i',
            '/\[\/?(?:jet_|vc_)[^\]]*\]/i',
        ];
        $cleaned = (string) preg_replace($patterns, '', $html);
        return trim((string) preg_replace('/\n{3,}/', "\n\n", $cleaned));
    }

    /**
     * Sanitize URLs safely, rejecting javascript:/data:/vbscript:.
     */
    private static function sanitizeUrl(string $url): string {
        if (function_exists('es_resolve_url')) {
            return es_resolve_url($url);
        }
        $trimmed = trim($url);
        if ($trimmed === '' || preg_match('/^\s*(javascript|data|vbscript):/i', $trimmed)) {
            return '';
        }
        return $trimmed;
    }

    /**
     * Load stored backups map.
     *
     * @return array<string, array<string, mixed>>
     */
    private static function getBackups(): array {
        if (!function_exists('get_option')) {
            return [];
        }
        $backups = get_option(self::BACKUP_OPTION, []);
        return is_array($backups) ? $backups : [];
    }

    /**
     * Save a single backup entry (capped to latest 200 items to keep wp_options compact).
     *
     * @param array<string, mixed> $entry
     */
    private static function saveBackupEntry(string $key, array $entry): void {
        if (!function_exists('update_option')) {
            return;
        }
        $backups       = self::getBackups();
        $backups[$key] = $entry;
        if (count($backups) > 200) {
            $backups = array_slice($backups, -200, null, true);
        }
        update_option(self::BACKUP_OPTION, $backups, false);
    }
}
