<?php
/**
 * Seeds WordPress pages, media, Woo pages and reading settings from theme skins.
 *
 * @package ErfanSanatPro
 */

declare(strict_types=1);

namespace ErfanSanatPro\Admin;

use ErfanSanatPro\Core\Storefront;

defined('ABSPATH') || exit;

final class ContentImport
{
    public const OPTION_MEDIA = 'esp_imported_media';

    public const OPTION_AT    = 'esp_content_imported';

    public const LOG_KEY      = 'esp_seed_log_';

    private static ?self $instance = null;

    public static function instance(): self
    {
        return self::$instance ??= new self();
    }

    private function __construct()
    {
    }

    public function hooks(): void
    {
        add_action('admin_post_esp_seed_content', [$this, 'handle']);
    }

    public function handle(): void
    {
        if (!current_user_can('edit_theme_options')) {
            wp_die(esc_html__('دسترسی غیرمجاز.', 'erfansanat-pro'));
        }
        check_admin_referer('esp_seed_content', 'esp_seed_nonce');

        if (function_exists('set_time_limit')) {
            @set_time_limit(180);
        }

        $overwrite = !empty($_POST['esp_seed_overwrite']);
        $log       = $this->run([
            'images'    => !empty($_POST['esp_seed_images']),
            'pages'     => !empty($_POST['esp_seed_pages']),
            'woo'       => !empty($_POST['esp_seed_woo']),
            'reading'   => !empty($_POST['esp_seed_reading']),
            'menus'     => !empty($_POST['esp_seed_menus']),
            'overwrite' => $overwrite,
        ]);

        set_transient(self::LOG_KEY . get_current_user_id(), $log, HOUR_IN_SECONDS);
        wp_safe_redirect(admin_url('admin.php?page=esp-panel-tools&sec=seed&seeded=1'));
        exit;
    }

    /**
     * @param array<string, bool> $flags
     * @return array<string, mixed>
     */
    public function run(array $flags): array
    {
        $log = [
            'media'  => [],
            'pages'  => [],
            'woo'    => [],
            'menus'  => [],
            'notes'  => [],
        ];

        if (!empty($flags['images'])) {
            $log['media'] = $this->importImages();
        }
        if (!empty($flags['pages'])) {
            $log['pages'] = $this->importPages(!empty($flags['overwrite']));
        }
        if (!empty($flags['woo'])) {
            $log['woo'] = $this->importWooPages(!empty($flags['overwrite']));
        }
        if (!empty($flags['reading'])) {
            $log['notes'][] = $this->assignReadingSettings();
        }
        if (!empty($flags['menus'])) {
            $log['menus'] = $this->ensureMenus();
        }

        if (get_option('permalink_structure') === '') {
            update_option('permalink_structure', '/%postname%/');
            $log['notes'][] = __('پیوند یکتا روی نام نوشته تنظیم شد.', 'erfansanat-pro');
        }
        flush_rewrite_rules(false);
        update_option(self::OPTION_AT, time(), false);

        return $log;
    }

    /**
     * @return array<string, array{slug: string, title: string, ok: bool}>
     */
    public static function pageCatalog(): array
    {
        return [
            'home'                => ['slug' => 'home', 'title' => __('خانه', 'erfansanat-pro'), 'fragment' => 'main-home', 'front' => true],
            'blog'                => ['slug' => 'blog', 'title' => __('وبلاگ', 'erfansanat-pro'), 'fragment' => 'main-blog', 'posts' => true],
            'about'               => ['slug' => 'about', 'title' => __('درباره ما', 'erfansanat-pro'), 'fragment' => 'main-about'],
            'contact'             => ['slug' => 'contact', 'title' => __('تماس با ما', 'erfansanat-pro'), 'fragment' => 'main-contact', 'template' => 'template-contact.php'],
            'services'            => ['slug' => 'services', 'title' => __('خدمات', 'erfansanat-pro'), 'fragment' => 'main-services'],
            'faq'                 => ['slug' => 'faq', 'title' => __('سؤالات متداول', 'erfansanat-pro'), 'fragment' => 'main-faq'],
            'recruitment'         => ['slug' => 'recruitment', 'title' => __('همکاری با ما', 'erfansanat-pro'), 'fragment' => 'main-recruitment'],
            'licenses-and-honors' => ['slug' => 'licenses-and-honors', 'title' => __('مجوزها و افتخارات', 'erfansanat-pro'), 'fragment' => 'main-licenses'],
            'refund_returns'      => ['slug' => 'refund_returns', 'title' => __('بازگشت کالا', 'erfansanat-pro'), 'fragment' => 'main-refund'],
        ];
    }

    public static function pageExists(string $slug): bool
    {
        return self::instance()->pageBySlug($slug) instanceof \WP_Post;
    }

    /**
     * @return array<int, string>
     */
    public static function missingSlugs(): array
    {
        $missing = [];
        foreach (self::pageCatalog() as $row) {
            if (!self::pageExists($row['slug'])) {
                $missing[] = $row['slug'];
            }
        }

        return $missing;
    }

    /**
     * @return array<int, string>
     */
    private function importImages(): array
    {
        $this->includes();
        $out   = [];
        $roots = [
            ERFAN_SANAT_PRO_DIR . 'assets/images',
            ERFAN_SANAT_PRO_DIR . 'assets/images/pexels',
        ];
        foreach ($roots as $dir) {
            if (!is_dir($dir)) {
                continue;
            }
            $files = scandir($dir);
            if (!is_array($files)) {
                continue;
            }
            foreach ($files as $file) {
                if ($file === '.' || $file === '..') {
                    continue;
                }
                $ext = strtolower((string) pathinfo($file, PATHINFO_EXTENSION));
                if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
                    continue;
                }
                $id = $this->attachThemeImage($file);
                if ($id > 0) {
                    $out[] = $file;
                }
            }
        }

        return $out;
    }

    /**
     * @return array<int, array{slug: string, action: string, id: int}>
     */
    private function importPages(bool $overwrite): array
    {
        $this->includes();
        $done   = [];
        $parent = 0;
        foreach (self::pageCatalog() as $row) {
            $result = $this->upsertPage($row, 0, $overwrite);
            $done[] = $result;
            if ($row['slug'] === 'services' && $result['id'] > 0) {
                $parent = $result['id'];
            }
        }

        if ($parent > 0) {
            $dir = ERFAN_SANAT_PRO_DIR . 'template-parts/ese/services';
            if (is_dir($dir)) {
                $files = scandir($dir);
                if (is_array($files)) {
                    foreach ($files as $file) {
                        if (!str_ends_with($file, '.html')) {
                            continue;
                        }
                        $slug = basename($file, '.html');
                        $html = (string) file_get_contents($dir . '/' . $file);
                        $title = $this->firstHeading($html);
                        if ($title === '') {
                            $title = $slug;
                        }
                        $done[] = $this->upsertPage([
                            'slug'     => $slug,
                            'title'    => $title,
                            'fragment' => 'services/' . $slug,
                        ], $parent, $overwrite);
                    }
                }
            }
        }

        return $done;
    }

    /**
     * @param array<string, mixed> $row
     * @return array{slug: string, action: string, id: int}
     */
    private function upsertPage(array $row, int $parent, bool $overwrite): array
    {
        $slug  = (string) $row['slug'];
        $title = (string) $row['title'];
        $frag  = (string) ($row['fragment'] ?? '');
        $existing = $this->pageBySlug($slug, $parent);

        $content = '';
        $thumb   = 0;
        if ($frag !== '') {
            $raw = Storefront::has($frag)
                ? (string) file_get_contents((string) $this->fragmentPath($frag))
                : '';
            if ($raw !== '') {
                $content = $this->toEditorHtml($raw);
                $thumb   = $this->firstImageId($raw);
            }
        }

        if ($existing instanceof \WP_Post) {
            $this->detachBuilderTemplate($existing, $row);
            $empty = $this->isEmptyContent((string) $existing->post_content);
            if (!$overwrite && !$empty) {
                return ['slug' => $slug, 'action' => 'skip', 'id' => (int) $existing->ID];
            }
            if (!$overwrite && $empty && $content === '') {
                return ['slug' => $slug, 'action' => 'skip', 'id' => (int) $existing->ID];
            }
            $update = [
                'ID'          => (int) $existing->ID,
                'post_status' => 'publish',
            ];
            if ($overwrite || $empty) {
                $update['post_title']   = $title;
                $update['post_content'] = $content;
            }
            if ($parent > 0) {
                $update['post_parent'] = $parent;
            }
            wp_update_post($update);
            if (!empty($row['template'])) {
                update_post_meta((int) $existing->ID, '_wp_page_template', (string) $row['template']);
            }
            if ($thumb > 0 && !has_post_thumbnail((int) $existing->ID)) {
                set_post_thumbnail((int) $existing->ID, $thumb);
            }

            return ['slug' => $slug, 'action' => $empty && !$overwrite ? 'fill' : 'update', 'id' => (int) $existing->ID];
        }

        $id = wp_insert_post([
            'post_type'     => 'page',
            'post_status'   => 'publish',
            'post_title'    => $title,
            'post_name'     => $slug,
            'post_content'  => $content,
            'post_parent'   => $parent,
            'page_template' => (string) ($row['template'] ?? ''),
        ], true);

        if (is_wp_error($id) || (int) $id <= 0) {
            return ['slug' => $slug, 'action' => 'error', 'id' => 0];
        }
        $id = (int) $id;
        if (!empty($row['template'])) {
            update_post_meta($id, '_wp_page_template', (string) $row['template']);
        }
        if ($thumb > 0) {
            set_post_thumbnail($id, $thumb);
        }

        return ['slug' => $slug, 'action' => 'create', 'id' => $id];
    }

    /**
     * @return array<int, array{slug: string, action: string, id: int}>
     */
    private function importWooPages(bool $overwrite): array
    {
        $pages = [
            ['slug' => 'shop', 'title' => __('فروشگاه', 'erfansanat-pro'), 'option' => 'woocommerce_shop_page_id', 'content' => ''],
            ['slug' => 'cart', 'title' => __('سبد خرید', 'erfansanat-pro'), 'option' => 'woocommerce_cart_page_id', 'content' => '[woocommerce_cart]'],
            ['slug' => 'checkout', 'title' => __('تسویه حساب', 'erfansanat-pro'), 'option' => 'woocommerce_checkout_page_id', 'content' => '[woocommerce_checkout]'],
            ['slug' => 'my-account', 'title' => __('حساب کاربری', 'erfansanat-pro'), 'option' => 'woocommerce_myaccount_page_id', 'content' => '[woocommerce_my_account]'],
        ];
        $done = [];
        foreach ($pages as $row) {
            $existing = $this->pageBySlug($row['slug']);
            if ($existing instanceof \WP_Post) {
                update_option($row['option'], (int) $existing->ID);
                if ($overwrite && $row['content'] !== '') {
                    wp_update_post([
                        'ID'           => (int) $existing->ID,
                        'post_content' => $row['content'],
                        'post_status'  => 'publish',
                    ]);
                }
                $done[] = ['slug' => $row['slug'], 'action' => 'skip', 'id' => (int) $existing->ID];
                continue;
            }
            $id = wp_insert_post([
                'post_type'    => 'page',
                'post_status'  => 'publish',
                'post_title'   => $row['title'],
                'post_name'    => $row['slug'],
                'post_content' => $row['content'],
            ], true);
            if (is_wp_error($id) || (int) $id <= 0) {
                $done[] = ['slug' => $row['slug'], 'action' => 'error', 'id' => 0];
                continue;
            }
            update_option($row['option'], (int) $id);
            $done[] = ['slug' => $row['slug'], 'action' => 'create', 'id' => (int) $id];
        }

        $refund = $this->pageBySlug('refund_returns');
        if ($refund instanceof \WP_Post) {
            update_option('woocommerce_refund_returns_page_id', (int) $refund->ID);
        }

        return $done;
    }

    private function assignReadingSettings(): string
    {
        $home = $this->pageBySlug('home');
        $blog = $this->pageBySlug('blog');
        if (!$home instanceof \WP_Post) {
            return __('برگه خانه ساخته نشد؛ تنظیمات خواندن عوض نشد.', 'erfansanat-pro');
        }
        $current = (int) get_option('page_on_front');
        $keep    = false;
        if ($current > 0) {
            $cur = get_post($current);
            if ($cur instanceof \WP_Post && $cur->post_status === 'publish' && $cur->post_name !== 'home') {
                $keep = true;
            }
        }
        if (!$keep) {
            update_option('show_on_front', 'page');
            update_option('page_on_front', (int) $home->ID);
        }
        $postsId = (int) get_option('page_for_posts');
        $postsOk = false;
        if ($postsId > 0) {
            $postsPage = get_post($postsId);
            $postsOk   = $postsPage instanceof \WP_Post && $postsPage->post_status === 'publish';
        }
        if ($blog instanceof \WP_Post && !$postsOk) {
            update_option('page_for_posts', (int) $blog->ID);
        }

        return $keep
            ? __('صفحه نخست از قبل تنظیم شده بود؛ فقط برگه وبلاگ در صورت خالی بودن پر شد.', 'erfansanat-pro')
            : __('صفحه نخست روی برگه خانه و وبلاگ روی برگه وبلاگ تنظیم شد.', 'erfansanat-pro');
    }

    /**
     * @return array<int, string>
     */
    private function ensureMenus(): array
    {
        $notes = [];
        $locations = get_theme_mod('nav_menu_locations');
        if (!is_array($locations)) {
            $locations = [];
        }
        $need = ['main-mega-menu' => __('منوی اصلی عرفان صنعت', 'erfansanat-pro')];
        foreach ($need as $loc => $name) {
            if (!empty($locations[$loc])) {
                $notes[] = sprintf(
                    /* translators: %s location */
                    __('موقعیت «%s» از قبل فهرست دارد.', 'erfansanat-pro'),
                    $loc
                );
                continue;
            }
            $menuId = 0;
            $existing = wp_get_nav_menu_object($name);
            if ($existing instanceof \WP_Term) {
                $menuId = (int) $existing->term_id;
            } else {
                $created = wp_create_nav_menu($name);
                if (!is_wp_error($created)) {
                    $menuId = (int) $created;
                }
            }
            if ($menuId <= 0) {
                continue;
            }
            $this->fillMenu($menuId);
            $locations[$loc] = $menuId;
            $locations['فهرست موبایل'] = $menuId;
            $notes[] = __('فهرست اصلی ساخته و به هدر وصل شد.', 'erfansanat-pro');
        }
        set_theme_mod('nav_menu_locations', $locations);

        return $notes;
    }

    private function fillMenu(int $menuId): void
    {
        $items = wp_get_nav_menu_items($menuId);
        if (is_array($items) && $items !== []) {
            return;
        }
        $order = 1;
        $home  = $this->pageBySlug('home');
        if ($home instanceof \WP_Post) {
            wp_update_nav_menu_item($menuId, 0, [
                'menu-item-title'     => __('خانه', 'erfansanat-pro'),
                'menu-item-object'    => 'page',
                'menu-item-object-id' => (int) $home->ID,
                'menu-item-type'      => 'post_type',
                'menu-item-status'    => 'publish',
                'menu-item-position'  => $order++,
            ]);
        }
        $shop = $this->pageBySlug('shop');
        if ($shop instanceof \WP_Post) {
            wp_update_nav_menu_item($menuId, 0, [
                'menu-item-title'     => __('محصولات', 'erfansanat-pro'),
                'menu-item-object'    => 'page',
                'menu-item-object-id' => (int) $shop->ID,
                'menu-item-type'      => 'post_type',
                'menu-item-status'    => 'publish',
                'menu-item-position'  => $order++,
            ]);
        }
        $projects = get_post_type_archive_link('projects');
        if (is_string($projects) && $projects !== '') {
            wp_update_nav_menu_item($menuId, 0, [
                'menu-item-title'    => __('پروژه‌ها', 'erfansanat-pro'),
                'menu-item-url'      => $projects,
                'menu-item-type'     => 'custom',
                'menu-item-status'   => 'publish',
                'menu-item-position' => $order++,
            ]);
        }
        foreach (['services', 'about', 'blog', 'contact', 'faq'] as $slug) {
            $page = $this->pageBySlug($slug);
            if (!$page instanceof \WP_Post) {
                continue;
            }
            wp_update_nav_menu_item($menuId, 0, [
                'menu-item-title'     => $page->post_title,
                'menu-item-object'    => 'page',
                'menu-item-object-id' => (int) $page->ID,
                'menu-item-type'      => 'post_type',
                'menu-item-status'    => 'publish',
                'menu-item-position'  => $order++,
            ]);
        }
    }

    private function toEditorHtml(string $html): string
    {
        $html = preg_replace('#<(script|style|form|svg|noscript)\b[^>]*>.*?</\1>#is', '', $html) ?? $html;
        $html = preg_replace('#<!--.*?-->#s', '', $html) ?? $html;
        $chunks = [];
        if (preg_match_all('#<h[1-3]\b[^>]*>.*?</h[1-3]>|<p\b[^>]*>.*?</p>|<img\b[^>]*>#is', $html, $m)) {
            foreach ($m[0] as $chunk) {
                $text = trim(wp_strip_all_tags($chunk));
                if ($text === '' && !str_contains(strtolower($chunk), '<img')) {
                    continue;
                }
                $chunks[] = $chunk;
                if (count($chunks) >= 70) {
                    break;
                }
            }
        }
        $out = implode("\n\n", $chunks);
        $out = $this->localizeImages($out);

        return wp_kses_post($out);
    }

    private function localizeImages(string $html): string
    {
        return preg_replace_callback(
            '#(<img\b[^>]*\bsrc=["\'])([^"\']+)#i',
            function (array $m): string {
                $src  = html_entity_decode($m[2], ENT_QUOTES, 'UTF-8');
                $path = (string) (parse_url($src, PHP_URL_PATH) ?: $src);
                $base = basename($path);
                if ($base === '') {
                    return $m[1] . $m[2];
                }
                $id = $this->attachThemeImage($base);
                if ($id > 0) {
                    $url = wp_get_attachment_url($id);
                    if (is_string($url) && $url !== '') {
                        return $m[1] . esc_url($url);
                    }
                }
                $fallback = ERFAN_SANAT_PRO_URI . 'assets/images/' . rawurlencode($base);

                return $m[1] . esc_url($fallback);
            },
            $html
        ) ?? $html;
    }

    private function firstImageId(string $html): int
    {
        if (!preg_match('#<img\b[^>]*\bsrc=["\']([^"\']+)#i', $html, $m)) {
            return 0;
        }
        $path = (string) (parse_url(html_entity_decode($m[1], ENT_QUOTES, 'UTF-8'), PHP_URL_PATH) ?: $m[1]);
        $base = basename($path);

        return $base !== '' ? $this->attachThemeImage($base) : 0;
    }

    private function firstHeading(string $html): string
    {
        if (!preg_match('#<h[1-3]\b[^>]*>(.*?)</h[1-3]>#is', $html, $m)) {
            return '';
        }

        return trim(wp_strip_all_tags($m[1]));
    }

    private function attachThemeImage(string $basename): int
    {
        $basename = sanitize_file_name($basename);
        if ($basename === '') {
            return 0;
        }
        $map = get_option(self::OPTION_MEDIA, []);
        if (!is_array($map)) {
            $map = [];
        }
        if (isset($map[$basename])) {
            $id = (int) $map[$basename];
            if ($id > 0 && get_post($id) instanceof \WP_Post) {
                return $id;
            }
        }

        $source = $this->findThemeImage($basename);
        if ($source === '' || !is_readable($source)) {
            return 0;
        }

        $this->includes();
        $bits = wp_upload_bits($basename, null, (string) file_get_contents($source));
        if (!empty($bits['error']) || empty($bits['file'])) {
            return 0;
        }
        $file = (string) $bits['file'];
        $type = wp_check_filetype($basename);
        $id   = wp_insert_attachment([
            'post_mime_type' => (string) ($type['type'] ?? 'image/jpeg'),
            'post_title'     => sanitize_text_field((string) pathinfo($basename, PATHINFO_FILENAME)),
            'post_status'    => 'inherit',
            'guid'           => (string) ($bits['url'] ?? ''),
        ], $file);
        if (!$id || is_wp_error($id)) {
            return 0;
        }
        $meta = wp_generate_attachment_metadata((int) $id, $file);
        if (is_array($meta)) {
            wp_update_attachment_metadata((int) $id, $meta);
        }
        $map[$basename] = (int) $id;
        update_option(self::OPTION_MEDIA, $map, false);

        return (int) $id;
    }

    private function findThemeImage(string $basename): string
    {
        foreach ([
            ERFAN_SANAT_PRO_DIR . 'assets/images/' . $basename,
            ERFAN_SANAT_PRO_DIR . 'assets/images/pexels/' . $basename,
            ERFAN_SANAT_PRO_DIR . 'static-mirror/images/' . $basename,
        ] as $path) {
            if (is_readable($path)) {
                return $path;
            }
        }

        return '';
    }

    private function fragmentPath(string $name): string
    {
        $name = str_replace('\\', '/', $name);
        $name = preg_replace('#[^a-zA-Z0-9_./-]#', '', $name) ?? '';
        $name = trim($name, '/');

        return ERFAN_SANAT_PRO_DIR . 'template-parts/ese/' . $name . '.html';
    }

    private function pageBySlug(string $slug, int $parent = 0): ?\WP_Post
    {
        $path = $slug;
        if ($parent > 0) {
            $parentPost = get_post($parent);
            if ($parentPost instanceof \WP_Post) {
                $path = trim($parentPost->post_name . '/' . $slug, '/');
            }
        }
        $page = get_page_by_path($path, OBJECT, 'page');
        if ($page instanceof \WP_Post) {
            return $page;
        }

        $args = [
            'name'           => $slug,
            'post_type'      => 'page',
            'post_status'    => ['publish', 'draft', 'pending', 'private'],
            'posts_per_page' => 1,
            'no_found_rows'  => true,
        ];
        if ($parent > 0) {
            $args['post_parent'] = $parent;
        }
        $q = new \WP_Query($args);
        $post = $q->posts[0] ?? null;
        wp_reset_postdata();

        return $post instanceof \WP_Post ? $post : null;
    }

    /**
     * @param array<string, mixed> $row
     */
    private function detachBuilderTemplate(\WP_Post $page, array $row): void
    {
        $want = (string) ($row['template'] ?? '');
        if ($want !== '') {
            update_post_meta((int) $page->ID, '_wp_page_template', $want);

            return;
        }
        $current = (string) get_page_template_slug($page);
        if ($current === '') {
            return;
        }
        if (str_contains($current, 'elementor') || str_contains($current, 'jet-')) {
            delete_post_meta((int) $page->ID, '_wp_page_template');
        }
    }

    private function isEmptyContent(string $html): bool
    {
        $html = trim($html);
        if ($html === '' || $html === '&nbsp;' || $html === '<p>&nbsp;</p>') {
            return true;
        }
        $text = trim(wp_strip_all_tags($html));

        return $text === '';
    }

    private function includes(): void
    {
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';
    }
}
