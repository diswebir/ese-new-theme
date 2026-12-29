<?php
/**
 * Per-object SEO title & meta description overrides.
 *
 * Lets editors set a hand-written SEO title and meta description on any post,
 * page, product or project (and read the same values on terms), and keeps the
 * hand-written values that the previous site stored through Rank Math, so a
 * migration from the old erfansanat.com does not silently drop them.
 *
 * Lookup order for each object:
 *   1. Theme meta `_es_seo_title` / `_es_seo_description` (editable in the metabox).
 *   2. Legacy Rank Math meta `rank_math_title` / `rank_math_description`.
 *   3. Legacy Yoast meta `_yoast_wpseo_title` / `_yoast_wpseo_metadesc`.
 * Template variables from those plugins (%title%, %sep%, %sitename%, ...) are resolved.
 *
 * SEO-R6: per-object noindex and canonical follow the same idea: theme meta
 * `_es_seo_noindex` / `_es_seo_canonical` first, then `rank_math_robots` /
 * `rank_math_canonical_url`, then `_yoast_wpseo_meta-robots-noindex` / `_yoast_wpseo_canonical`.
 *
 * Runs only while the theme's own SEO layer is active (no external SEO plugin).
 *
 * @package ErfanSanat\Theme\SEO
 */

namespace ErfanSanat\Theme\SEO;

defined('ABSPATH') || exit;

class SeoOverrides {

    public const META_TITLE = '_es_seo_title';
    public const META_DESC  = '_es_seo_description';
    public const META_NOINDEX   = '_es_seo_noindex';
    public const META_CANONICAL = '_es_seo_canonical';

    /** @var array<string, array<int, string>> */
    private const LEGACY_KEYS = [
        'title'       => [self::META_TITLE, 'rank_math_title', '_yoast_wpseo_title'],
        'description' => [self::META_DESC, 'rank_math_description', '_yoast_wpseo_metadesc'],
    ];

    /** @var array<int, string> */
    private const POST_TYPES = ['post', 'page', 'product', 'projects', 'services'];

    public static function init(): void {
        $instance = new self();
        $instance->registerHooks();
    }

    public function registerHooks(): void {
        add_filter('pre_get_document_title', [$this, 'filterDocumentTitle'], 20, 1);
        add_action('add_meta_boxes', [$this, 'registerMetabox'], 20, 0);
        add_action('save_post', [$this, 'saveMetabox'], 20, 2);
    }

    private static function enabled(): bool {
        return (bool) apply_filters('erfansanat_enable_meta', !MetaManager::isExternalSeoActive());
    }

    /**
     * Resolve which object (post or term) the current request is about.
     *
     * @return array{type: string, id: int}|null
     */
    public static function currentObject(): ?array {
        if (function_exists('is_shop') && is_shop() && function_exists('wc_get_page_id')) {
            $shopId = (int) wc_get_page_id('shop');
            return $shopId > 0 ? ['type' => 'post', 'id' => $shopId] : null;
        }
        if (function_exists('is_front_page') && is_front_page()) {
            $frontId = (int) get_option('page_on_front');
            if ($frontId > 0 && get_option('show_on_front') === 'page') {
                return ['type' => 'post', 'id' => $frontId];
            }
            return null;
        }
        if (function_exists('is_home') && is_home()) {
            $blogId = (int) get_option('page_for_posts');
            return $blogId > 0 ? ['type' => 'post', 'id' => $blogId] : null;
        }
        if (is_singular()) {
            $id = function_exists('get_queried_object_id') ? (int) get_queried_object_id() : 0;
            if ($id <= 0 && function_exists('get_the_ID')) {
                $id = (int) get_the_ID();
            }
            return $id > 0 ? ['type' => 'post', 'id' => $id] : null;
        }
        if (is_tax() || is_category() || is_tag()) {
            $id = function_exists('get_queried_object_id') ? (int) get_queried_object_id() : 0;
            return $id > 0 ? ['type' => 'term', 'id' => $id] : null;
        }
        return null;
    }

    /**
     * Raw stored value for a field ('title' or 'description') on an object.
     */
    public static function rawValue(string $field, string $type, int $id): string {
        $keys = self::LEGACY_KEYS[$field] ?? [];
        if (defined('RANK_MATH_VERSION') && $keys !== []) {
            $rankMathKey = $field === 'title' ? 'rank_math_title' : ($field === 'description' ? 'rank_math_description' : '');
            if ($rankMathKey !== '') {
                array_unshift($keys, $rankMathKey);
                $keys = array_values(array_unique($keys));
            }
        }
        foreach ($keys as $key) {
            $val = $type === 'term' ? get_term_meta($id, $key, true) : get_post_meta($id, $key, true);
            $val = is_string($val) ? trim($val) : '';
            if ($val !== '') {
                return $val;
            }
        }
        return '';
    }

    private static function meta(string $type, int $id, string $key): mixed {
        return $type === 'term' ? get_term_meta($id, $key, true) : get_post_meta($id, $key, true);
    }

    /**
     * Noindex chosen for this object in the metabox ('1' / '0'), else in Rank Math or Yoast.
     */
    public static function noindexFor(string $type, int $id): bool {
        $theme = (string) self::meta($type, $id, self::META_NOINDEX);
        if ($theme === '1' || $theme === '0') {
            return $theme === '1';
        }
        return self::legacyNoindex($type, $id);
    }

    /**
     * Read and safely decode Rank Math's `rank_math_robots` meta as a list of strings.
     *
     * @return array<int, string>
     */
    public static function rankMathRobotsFor(string $type, int $id): array {
        $raw = self::meta($type, $id, 'rank_math_robots');
        for ($i = 0; $i < 2 && is_string($raw); $i++) {
            $trimmed = trim($raw);
            if ($trimmed === '') {
                return [];
            }
            $isSerialized = function_exists('is_serialized')
                ? is_serialized($trimmed)
                : (bool) preg_match('/^[aOsibd]:\d+[:;]/', $trimmed);
            if (!$isSerialized) {
                break;
            }
            $decoded = @unserialize($trimmed, ['allowed_classes' => false]); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize -- allowed_classes is false to safely decode legacy serialized Rank Math robots arrays
            $raw     = ($decoded === false && $trimmed !== 'b:0;') ? null : $decoded;
        }
        if (!is_array($raw)) {
            return [];
        }
        $robots = [];
        foreach ($raw as $entry) {
            if (is_string($entry)) {
                $entry = trim($entry);
                if ($entry !== '') {
                    $robots[] = $entry;
                }
            }
        }
        return $robots;
    }

    private static function legacyNoindex(string $type, int $id): bool {
        if (in_array('noindex', self::rankMathRobotsFor($type, $id), true)) {
            return true;
        }
        // Yoast: '1' = noindex, '2' = index, '' = post type default.
        return (string) self::meta($type, $id, '_yoast_wpseo_meta-robots-noindex') === '1';
    }

    /**
     * Hand-written canonical URL for this object (absolute http(s) only), or ''.
     */
    public static function canonicalFor(string $type, int $id): string {
        foreach ([self::META_CANONICAL, 'rank_math_canonical_url', '_yoast_wpseo_canonical'] as $key) {
            $val = self::meta($type, $id, $key);
            $val = is_string($val) ? trim($val) : '';
            if ($val !== '' && preg_match('#^https?://#i', $val)) {
                return $val;
            }
        }
        return '';
    }

    public static function currentNoindex(): bool {
        $obj = self::enabled() ? self::currentObject() : null;
        return $obj !== null && self::noindexFor($obj['type'], $obj['id']);
    }

    public static function currentCanonical(): string {
        $obj = self::enabled() ? self::currentObject() : null;
        return $obj !== null ? self::canonicalFor($obj['type'], $obj['id']) : '';
    }

    /**
     * Resolved value for the current request, or '' when none was written by hand.
     */
    public static function currentValue(string $field): string {
        $obj = self::currentObject();
        if ($obj === null) {
            return '';
        }
        $raw = self::rawValue($field, $obj['type'], $obj['id']);
        if ($raw === '') {
            return '';
        }
        return self::resolveVariables($raw, $obj['type'], $obj['id']);
    }

    /**
     * Replace Rank Math / Yoast template variables with real values and drop unknown ones.
     */
    public static function resolveVariables(string $template, string $type, int $id): string {
        if (!str_contains($template, '%')) {
            return trim($template);
        }

        $siteName = function_exists('es_option') ? (string) (es_option('site_title') ?: get_bloginfo('name')) : (string) get_bloginfo('name');
        $title    = '';
        $excerpt  = '';
        if ($type === 'term') {
            $term = get_term($id);
            if ($term instanceof \WP_Term) {
                $title   = $term->name;
                $excerpt = wp_strip_all_tags((string) $term->description);
            }
        } else {
            $title   = (string) get_the_title($id);
            $post    = get_post($id);
            $excerpt = $post ? wp_strip_all_tags((string) ($post->post_excerpt ?: $post->post_content)) : '';
        }
        $excerpt = MetaManager::truncateDescription(strip_shortcodes($excerpt), 155);

        $paged = max(1, (int) get_query_var('paged'), (int) get_query_var('page'));
        $page  = $paged > 1 ? sprintf(__('صفحه %s', 'erfansanat'), function_exists('es_fa_num') ? es_fa_num((string) $paged) : (string) $paged) : '';

        $map = [
            '%%title%%'           => $title,
            '%title%'             => $title,
            '%term%'              => $title,
            '%term_title%'        => $title,
            '%name%'              => $title,
            '%%term_title%%'      => $title,
            '%sitename%'          => $siteName,
            '%%sitename%%'        => $siteName,
            '%sitedesc%'          => (string) get_bloginfo('description'),
            '%%sitedesc%%'        => (string) get_bloginfo('description'),
            '%sep%'               => '|',
            '%%sep%%'             => '|',
            '%excerpt%'           => $excerpt,
            '%%excerpt%%'         => $excerpt,
            '%term_description%'  => $excerpt,
            '%%term_description%%' => $excerpt,
            '%page%'              => $page,
            '%%page%%'            => $page,
        ];

        $out = strtr($template, $map);
        $rankMathHelper = 'RankMath\\Helper';
        if (defined('RANK_MATH_VERSION') && class_exists($rankMathHelper) && method_exists($rankMathHelper, 'replace_vars')) { // @phpstan-ignore function.impossibleType
            $postOrTerm = $type === 'term' ? get_term($id) : get_post($id);
            $replaced   = call_user_func([$rankMathHelper, 'replace_vars'], $out, $postOrTerm);
            if (is_string($replaced)) {
                $out = $replaced;
            }
        }
        $out = (string) preg_replace('/%%?[a-z][a-z0-9_]*(?:\([^)]*\))?%%?/i', '', $out);
        $out = (string) preg_replace('/\s+/u', ' ', $out);
        $out = (string) preg_replace('/\s*([|\-–—])(?:\s*[|\-–—])+\s*/u', ' $1 ', $out);
        $out = trim($out, " \t\n\r\0\x0B|-–—");
        return $out;
    }

    /**
     * Use the hand-written SEO title when there is one.
     */
    public function filterDocumentTitle(string $title): string {
        if (!self::enabled() || (function_exists('is_404') && is_404()) || (function_exists('is_search') && is_search())) {
            return $title;
        }
        $custom = self::currentValue('title');
        if ($custom === '') {
            return $title;
        }
        // SEO-R4: this short-circuits document_title_parts, so keep the "صفحه N" part
        // here unless the template already placed it with %page%.
        $paged = max(1, (int) get_query_var('paged'), (int) get_query_var('page'));
        $obj   = self::currentObject();
        $raw   = $obj !== null ? self::rawValue('title', $obj['type'], $obj['id']) : '';
        if ($paged > 1 && !str_contains($raw, '%page%')) {
            $custom .= ' | ' . sprintf(__('صفحه %s', 'erfansanat'), function_exists('es_fa_num') ? es_fa_num((string) $paged) : (string) $paged);
        }
        return $custom;
    }

    public function registerMetabox(): void {
        if (!self::enabled() || !function_exists('add_meta_box')) {
            return;
        }
        foreach (self::POST_TYPES as $postType) {
            add_meta_box('es-seo-overrides', __('سئو: عنوان و توضیحات متا', 'erfansanat'), [$this, 'renderMetabox'], $postType, 'normal', 'high');
        }
    }

    public function renderMetabox(\WP_Post $post): void {
        $title = (string) get_post_meta($post->ID, self::META_TITLE, true);
        $desc  = (string) get_post_meta($post->ID, self::META_DESC, true);
        $legacyTitle = $title === '' ? self::rawValue('title', 'post', (int) $post->ID) : '';
        $legacyDesc  = $desc === '' ? self::rawValue('description', 'post', (int) $post->ID) : '';
        wp_nonce_field('es_seo_overrides_save', 'es_seo_overrides_nonce');

        echo wp_kses_post(__('<p><label for="es-seo-title"><strong>عنوان سئو</strong> (حدود ۶۰ کاراکتر؛ خالی = عنوان خودکار)</label><br />', 'erfansanat'));
        printf('<input type="text" id="es-seo-title" name="es_seo_title" class="widefat" value="%s" placeholder="%s" /></p>', esc_attr($title), esc_attr($legacyTitle));
        echo wp_kses_post(__('<p><label for="es-seo-desc"><strong>توضیحات متا</strong> (حدود ۱۵۰ کاراکتر؛ خالی = خلاصه خودکار)</label><br />', 'erfansanat'));
        printf('<textarea id="es-seo-desc" name="es_seo_description" class="widefat" rows="3" placeholder="%s">%s</textarea></p>', esc_attr($legacyDesc), esc_textarea($desc));
        if ($legacyTitle !== '' || $legacyDesc !== '') {
            echo wp_kses_post(__('<p class="description">مقدار کم‌رنگ از سایت قبلی (Rank Math) آمده و همین الان روی سایت استفاده می‌شود؛ برای تغییرش، مقدار جدید را بنویسید.</p>', 'erfansanat'));
        }

        $noindex   = self::noindexFor('post', (int) $post->ID);
        $canonical = (string) get_post_meta($post->ID, self::META_CANONICAL, true);
        $legacyCanonical = $canonical === '' ? self::canonicalFor('post', (int) $post->ID) : '';
        printf(__('<p><label><input type="checkbox" name="es_seo_noindex" value="1"%s /> <strong>noindex</strong> (این صفحه در نتایج گوگل نیاید)</label></p>', 'erfansanat'), $noindex ? ' checked="checked"' : ''); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- translatable admin label markup; the only argument is a fixed checked attribute
        echo wp_kses_post(__('<p><label for="es-seo-canonical"><strong>آدرس canonical</strong> (خالی = آدرس خود صفحه)</label><br />', 'erfansanat'));
        printf('<input type="url" id="es-seo-canonical" name="es_seo_canonical" class="widefat" dir="ltr" value="%s" placeholder="%s" /></p>', esc_attr($canonical), esc_attr($legacyCanonical));
    }

    public function saveMetabox(int $postId, \WP_Post $post): void {
        if (!isset($_POST['es_seo_overrides_nonce'])
            || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['es_seo_overrides_nonce'])), 'es_seo_overrides_save')) {
            return;
        }
        if ((defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || wp_is_post_revision($postId) || !current_user_can('edit_post', $postId)) {
            return;
        }
        $fields = [
            self::META_TITLE => sanitize_text_field(wp_unslash((string) ($_POST['es_seo_title'] ?? ''))),
            self::META_DESC  => sanitize_textarea_field(wp_unslash((string) ($_POST['es_seo_description'] ?? ''))),
        ];
        $canonical = trim(esc_url_raw(wp_unslash((string) ($_POST['es_seo_canonical'] ?? ''))));
        $fields[self::META_CANONICAL] = preg_match('#^https?://#i', $canonical) ? $canonical : '';
        // Unchecked stores '0' only to override a legacy Rank Math / Yoast noindex.
        $fields[self::META_NOINDEX] = !empty($_POST['es_seo_noindex'])
            ? '1'
            : (self::legacyNoindex('post', $postId) ? '0' : '');
        foreach ($fields as $key => $value) {
            if ($value === '') {
                delete_post_meta($postId, $key);
            } else {
                update_post_meta($postId, $key, $value);
            }
        }
    }
}
