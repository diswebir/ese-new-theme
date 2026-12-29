<?php
/**
 * Smart Site, Theme & Database Bug Fixer (More Settings -> Bug Fixer).
 *
 * Scans and safely repairs common structural & database regressions:
 *  1. Duplicate empty project_type / city terms shadowing populated hierarchical terms.
 *  2. Broken, empty-term, flat-hierarchy, or stale-page links in WordPress nav menus.
 *  3. Deprecated _wp_page_template metadata paths on published pages.
 *  4. Stale page_url_* options pointing to non-existent slugs when a fallback page exists.
 *  5. Rewrite rules, taxonomy term counts, and internal theme URL/option caches.
 *
 * @package ErfanSanat\Theme\Admin
 */

namespace ErfanSanat\Theme\Admin;

defined('ABSPATH') || exit;

class SiteBugFixer {

    /**
     * Request-scoped taxonomy term cache (eliminates 40+ repeated get_terms() calls in header/footer/scanner).
     *
     * @var array<string, array<int, \WP_Term>>
     */
    private static array $taxonomyTermsCache = [];

    /**
     * Request-scoped resolved term memoization map.
     *
     * @var array<string, \WP_Term|null>
     */
    private static array $resolvedTermCache = [];

    /**
     * Clear static term lookup caches (call after mutating/deleting terms).
     */
    public static function clearTermCache(): void {
        self::$taxonomyTermsCache = [];
        self::$resolvedTermCache  = [];
    }

    /**
     * Known legacy English slug -> preferred real slug/name aliases per taxonomy.
     *
     * @return array<string, array<string, array<int, string>>>
     */
    public static function getCanonicalTermAliases(): array {
        return [
            'project_type' => [
                'square-lighting'   => ['field-lighting', 'نورپردازی-میدان', 'نورپردازی میدان'],
                'light-tunnel'      => ['تونل-نوری', 'تونل نوری'],
                'light-tree'        => ['درخت-نوری', 'درخت نوری'],
                'ball-of-light'     => ['ball-of-light', 'گوی-نورانی', 'توپ نورانی | گوی نورانی'],
                'bridge-lighting'   => ['bridge-lighting', 'نورپردازی پل'],
                'lighting-building' => ['lighting-building', 'نورپردازی ساختمان'],
                'urban-lighting'    => ['urban-lighting', 'نورپردازی شهری'],
                'luminous-elements' => ['luminous-elements', 'المان های نورانی'],
                'street-lighting'   => ['street-lighting', 'نورپردازی خیابان'],
            ],
            'city' => [
                'esfahan'  => ['اصفهان'],
                'isfahan'  => ['اصفهان'],
                'ahvaz'    => ['اهواز'],
                'qom'      => ['قم-iran', 'قم'],
                'kerman'   => ['کرمان'],
                'tehran'   => ['tehran', 'تهران'],
                'alborz'   => ['alborz', 'البرز'],
                'mashhad'  => ['mashhad', 'مشهد'],
                'birjand'  => ['birjand', 'بیرجند'],
                'iraq'     => ['iraq', 'عراق'],
                'khorsand' => ['خورسند'],
            ],
            'product_cat' => [
                'acorn-thread'          => ['ریسه-بلوطی', 'ریسه بلوطی LED'],
                'finger-thread'         => ['led-string-finger-model', 'ریسه LED انگشتی'],
                'wall-washer'           => ['wall-washer-inear-light', 'لینیرلایت و والواشر'],
                'linear-light'          => ['wall-washer-inear-light', 'لینیرلایت و والواشر'],
                'sun-light-elements'    => ['volumetric-elements', 'urban-lighting-elements', 'المان های نوری حجمی'],
                'light-tree'            => ['light-tree', 'درخت نوری'],
                'light-chandelier'      => ['light-chandelier', 'لوستر نوری'],
                'needle-thread'         => ['needle-thread', 'ریسه ال ای دی مدل سوزنی'],
                'hazelnut-thread'       => ['hazelnut-thread', 'ریسه فندقی'],
                'star-lamp-thread'      => ['star-lamp-thread', 'ریسه لامپ ستاره ای'],
                'rise-point-lite-pixel' => ['rise-point-lite-pixel', 'ریسه پوینت لایت پیکسل'],
                'point-light'           => ['point-light', 'پوینت لایت پیکسل LED'],
                'control-box'           => ['control-box', 'باکس کنترل هوشمند نورپردازی'],
                'led-lamp'              => ['led-lamp', 'لامپ LED'],
            ],
        ];
    }

    /**
     * Legacy _wp_page_template filename -> canonical theme template path map.
     *
     * @return array<string, string>
     */
    public static function getLegacyTemplateMap(): array {
        return [
            'page-templates/warranty.php'    => 'page-templates/page-warranty.php',
            'page-templates/faq.php'         => 'page-templates/page-faq.php',
            'page-templates/recruitment.php' => 'page-templates/page-recruitment.php',
            'page-templates/about.php'       => 'page-templates/page-about.php',
            'page-templates/licenses.php'    => 'page-templates/page-licenses.php',
            'page-templates/services.php'    => 'page-templates/page-services.php',
        ];
    }

    /**
     * Normalize Persian/Arabic term name for duplicate matching.
     */
    protected static function normalizePersianLabel(string $label): string {
        $label = str_replace(['ي', 'ك', "\xE2\x80\x8C", "\xE2\x80\x8F"], ['ی', 'ک', ' ', ''], $label);
        $label = preg_replace('/\s+/u', ' ', trim($label)) ?? trim($label);
        return function_exists('mb_strtolower') ? mb_strtolower($label, 'UTF-8') : strtolower($label);
    }

    /**
     * Resolve the best (preferably populated) term for a taxonomy slug or Persian name.
     */
    public static function resolveBestTerm(string $taxonomy, string $slug, string $fallbackName = ''): ?\WP_Term {
        if (!function_exists('get_terms') || !function_exists('taxonomy_exists') || !taxonomy_exists($taxonomy)) {
            return null;
        }

        $memoKey = $taxonomy . '|' . $slug . '|' . $fallbackName;
        if (array_key_exists($memoKey, self::$resolvedTermCache)) {
            return self::$resolvedTermCache[$memoKey];
        }

        if (!array_key_exists($taxonomy, self::$taxonomyTermsCache)) {
            $fetched = get_terms([
                'taxonomy'               => $taxonomy,
                'hide_empty'             => false,
                'update_term_meta_cache' => false,
            ]);
            self::$taxonomyTermsCache[$taxonomy] = (!is_wp_error($fetched) && is_array($fetched)) ? $fetched : [];
        }

        $allTerms = self::$taxonomyTermsCache[$taxonomy];
        if (empty($allTerms)) {
            return self::$resolvedTermCache[$memoKey] = null;
        }

        $decodedSlug = urldecode(trim($slug));
        $normSlug    = self::normalizePersianLabel($decodedSlug);
        $normName    = $fallbackName !== '' ? self::normalizePersianLabel($fallbackName) : '';
        $aliases     = self::getCanonicalTermAliases()[$taxonomy][$decodedSlug] ?? [];

        $candidates = [];
        foreach ($allTerms as $term) {
            if (!($term instanceof \WP_Term)) {
                continue;
            }
            $tSlugDecoded = urldecode((string) $term->slug);
            $tNormSlug    = self::normalizePersianLabel($tSlugDecoded);
            $tNormName    = self::normalizePersianLabel((string) $term->name);

            $score = 0;
            if ($tSlugDecoded === $decodedSlug || $tNormSlug === $normSlug) {
                $score = 50;
            }
            foreach ($aliases as $alias) {
                $aNorm = self::normalizePersianLabel($alias);
                if ($tSlugDecoded === $alias || $tNormSlug === $aNorm || $tNormName === $aNorm) {
                    $score = max($score, 80);
                }
            }
            if ($normName !== '' && ($tNormName === $normName || str_contains($tNormName, $normName))) {
                $score = max($score, 70);
            }

            if ($score > 0) {
                // Strongly prefer populated terms over empty duplicate terms
                if ((int) $term->count > 0) {
                    $score += 100 + min(50, (int) $term->count);
                }
                $candidates[] = ['term' => $term, 'score' => $score];
            }
        }

        if (empty($candidates)) {
            return self::$resolvedTermCache[$memoKey] = null;
        }

        usort($candidates, static fn(array $a, array $b): int => $b['score'] <=> $a['score']);
        return self::$resolvedTermCache[$memoKey] = $candidates[0]['term'];
    }

    /**
     * Check whether a taxonomy term has any child terms.
     */
    protected static function termHasChildren(int $termId, string $taxonomy): bool {
        if (!function_exists('get_term_children')) {
            return false;
        }
        $children = get_term_children($termId, $taxonomy);
        return is_array($children) && !empty($children);
    }

    /**
     * Scan the entire site, nav menus, pages, options, and taxonomies for fixable issues.
     *
     * @return array{
     *     issues: array<int, array<string, mixed>>,
     *     summary: array{total: int, duplicate_terms: int, broken_menu_links: int, legacy_templates: int, stale_options: int}
     * }
     */
    public static function scan(): array {
        $issues  = [];
        $summary = [
            'total'             => 0,
            'duplicate_terms'   => 0,
            'broken_menu_links' => 0,
            'legacy_templates'  => 0,
            'stale_options'     => 0,
        ];

        // 1. Scan duplicate empty taxonomy terms (project_type, city & product_cat)
        foreach (['project_type', 'city', 'product_cat'] as $taxonomy) {
            if (!function_exists('taxonomy_exists') || !taxonomy_exists($taxonomy)) {
                continue;
            }
            $terms = get_terms([
                'taxonomy'   => $taxonomy,
                'hide_empty' => false,
            ]);
            if (is_wp_error($terms) || !is_array($terms)) {
                continue;
            }

            foreach ($terms as $term) {
                if (!($term instanceof \WP_Term) || (int) $term->count > 0) {
                    continue;
                }
                if (self::termHasChildren((int) $term->term_id, $taxonomy)) {
                    continue;
                }

                $tSlug = urldecode((string) $term->slug);
                $best  = self::resolveBestTerm($taxonomy, $tSlug, (string) $term->name);

                if (
                    $best instanceof \WP_Term
                    && (int) $best->term_id !== (int) $term->term_id
                    && (int) $best->count > 0
                ) {
                    $oldLink = get_term_link($term);
                    $newLink = get_term_link($best);
                    $issues[] = [
                        'category'        => 'duplicate_terms',
                        'category_label'  => __('دسته تکراری خالی', 'erfansanat'),
                        'taxonomy'        => $taxonomy,
                        'term_id'         => (int) $term->term_id,
                        'target_term_id'  => (int) $best->term_id,
                        'current_label'   => sprintf(__('%s (%s — %d مورد)', 'erfansanat'), $term->name, $tSlug, (int) $term->count),
                        'current_url'     => is_string($oldLink) ? $oldLink : '',
                        'suggested_label' => sprintf(
                            __('حذف ترم خالی و جایگزینی با «%s» (%s — %d پروژه)', 'erfansanat'),
                            $best->name,
                            urldecode((string) $best->slug),
                            (int) $best->count
                        ),
                        'suggested_url'   => is_string($newLink) ? $newLink : '',
                    ];
                    $summary['duplicate_terms']++;
                }
            }
        }

        // 2. Scan broken / flat / stale links in WordPress nav menus
        if (function_exists('get_posts') && function_exists('home_url')) {
            $siteHost  = strtolower((string) wp_parse_url(home_url('/'), PHP_URL_HOST));
            $menuItems = get_posts([
                'post_type'   => 'nav_menu_item',
                'post_status' => 'any',
                'numberposts' => -1,
            ]);

            $serviceToType = [
                'square-lighting'   => ['project_type', 'square-lighting', 'نورپردازی میدان'],
                'street-lighting'   => ['project_type', 'street-lighting', 'نورپردازی خیابان'],
                'bridge-lighting'   => ['project_type', 'bridge-lighting', 'نورپردازی پل'],
                'element-lighting'  => ['project_type', 'luminous-elements', 'المان های نورانی'],
                'building-lighting' => ['project_type', 'lighting-building', 'نورپردازی ساختمان'],
            ];

            foreach ($menuItems as $mi) {
                $rawUrl = trim((string) get_post_meta((int) $mi->ID, '_menu_item_url', true));
                if ($rawUrl === '' || str_starts_with($rawUrl, '#') || str_starts_with($rawUrl, 'tel:') || str_starts_with($rawUrl, 'mailto:')) {
                    continue;
                }

                $itemHost = strtolower((string) wp_parse_url($rawUrl, PHP_URL_HOST));
                if ($itemHost !== '' && $siteHost !== '' && $itemHost !== $siteHost) {
                    continue;
                }

                $path = trim((string) wp_parse_url($rawUrl, PHP_URL_PATH), '/');
                if ($path === '') {
                    continue;
                }

                $segments    = explode('/', $path);
                $firstSeg    = strtolower($segments[0] ?? '');
                $lastSeg     = urldecode((string) end($segments));
                $fixedUrl    = '';
                $fixReason   = '';

                // 2a. Taxonomy links (project_type / city / product_cat)
                if (in_array($firstSeg, ['project_type', 'city', 'product_cat'], true) && count($segments) >= 2) {
                    $best = self::resolveBestTerm($firstSeg, $lastSeg, (string) $mi->post_title);
                    if ($best instanceof \WP_Term) {
                        $canonicalUrl = get_term_link($best);
                        if (is_string($canonicalUrl) && !is_wp_error($canonicalUrl)) {
                            $curNorm = rtrim(urldecode($rawUrl), '/');
                            $canNorm = rtrim(urldecode($canonicalUrl), '/');
                            if ($curNorm !== $canNorm) {
                                $fixedUrl  = $canonicalUrl;
                                $fixReason = sprintf(
                                    __('اتصال به مسیر واقعی «%s» (%d مورد)', 'erfansanat'),
                                    $best->name,
                                    (int) $best->count
                                );
                            }
                        }
                    }
                } elseif (count($segments) === 1 && taxonomy_exists('product_cat')) {
                    // 2a-bis. Missing /product_cat/ prefix (e.g. /point-light/ when no page exists)
                    $existingPage = function_exists('get_page_by_path') ? get_page_by_path($path) : null;
                    if (!$existingPage || ($existingPage->post_status ?? '') !== 'publish') {
                        if (in_array($path, ['warranty', 'licenses'], true)) {
                            $realUrl = function_exists('es_get_page_url') ? es_get_page_url($path) : '';
                            if ($realUrl !== '' && rtrim($realUrl, '/') !== rtrim($rawUrl, '/')) {
                                $fixedUrl  = $realUrl;
                                $fixReason = __('تبدیل لینک ۴۰۴ به نشانی واقعی برگه منتشرشده', 'erfansanat');
                            }
                        } else {
                            $catTerm = get_term_by('slug', $lastSeg, 'product_cat');
                            if ($catTerm instanceof \WP_Term && (int) $catTerm->count > 0) {
                                $catLink = get_term_link($catTerm);
                                if (is_string($catLink) && !is_wp_error($catLink)) {
                                    $fixedUrl  = $catLink;
                                    $fixReason = sprintf(__('اصلاح لینک ۴۰۴ به دسته‌بندی محصول «%s»', 'erfansanat'), $catTerm->name);
                                }
                            }
                        }
                    }
                } elseif ($firstSeg === 'services' && count($segments) === 2 && isset($serviceToType[$lastSeg])) {
                    // 2b. Dead /services/{sub}/ links without a matching child page
                    $existingSub = function_exists('get_page_by_path') ? get_page_by_path($path) : null;
                    if (!$existingSub || ($existingSub->post_status ?? '') !== 'publish') {
                        [$tax, $slugHint, $nameHint] = $serviceToType[$lastSeg];
                        $best = self::resolveBestTerm($tax, $slugHint, $nameHint);
                        if ($best instanceof \WP_Term && !is_wp_error(get_term_link($best))) {
                            $fixedUrl  = (string) get_term_link($best);
                            $fixReason = sprintf(__('تبدیل لینک ۴۰۴ خدمات به آرشیو واقعی «%s»', 'erfansanat'), $best->name);
                        } else {
                            $fixedUrl  = function_exists('es_get_page_url') ? es_get_page_url('services') : home_url('/services/');
                            $fixReason = __('تبدیل لینک ۴۰۴ به صفحه اصلی خدمات', 'erfansanat');
                        }
                    }
                }

                if ($fixedUrl !== '') {
                    $issues[] = [
                        'category'        => 'broken_menu_links',
                        'category_label'  => __('لینک شکسته / ناهماهنگ منو', 'erfansanat'),
                        'menu_item_id'    => (int) $mi->ID,
                        'current_label'   => sprintf('%s (#%d)', $mi->post_title ?: $path, (int) $mi->ID),
                        'current_url'     => $rawUrl,
                        'suggested_label' => $fixReason,
                        'suggested_url'   => $fixedUrl,
                    ];
                    $summary['broken_menu_links']++;
                }
            }
        }

        // 3. Scan deprecated _wp_page_template values on published pages
        $legacyMap = self::getLegacyTemplateMap();
        if (function_exists('get_posts')) {
            $pages = get_posts([
                'post_type'   => 'page',
                'post_status' => 'publish',
                'numberposts' => -1,
            ]);
            foreach ($pages as $page) {
                $tpl = (string) get_post_meta((int) $page->ID, '_wp_page_template', true);
                if ($tpl !== '' && isset($legacyMap[$tpl])) {
                    $issues[] = [
                        'category'        => 'legacy_templates',
                        'category_label'  => __('قالب قدیمی برگه', 'erfansanat'),
                        'page_id'         => (int) $page->ID,
                        'old_template'    => $tpl,
                        'new_template'    => $legacyMap[$tpl],
                        'current_label'   => sprintf('%s (/%s/)', $page->post_title, urldecode((string) $page->post_name)),
                        'current_url'     => $tpl,
                        'suggested_label' => sprintf(__('به‌روزرسانی قالب به %s', 'erfansanat'), $legacyMap[$tpl]),
                        'suggested_url'   => $legacyMap[$tpl],
                    ];
                    $summary['legacy_templates']++;
                }
            }
        }

        // 4. Scan stale page_url_* options in ese_theme_options
        $storedOptions = function_exists('get_option') ? get_option(ThemeOptions::OPTION_NAME, []) : [];
        if (is_array($storedOptions)) {
            $manifest = ThemeOptions::getManagedThemePagesManifest();
            foreach ($manifest as $entry) {
                if (($entry['target_type'] ?? '') !== 'template') {
                    continue;
                }
                $optKey  = (string) $entry['option_key'];
                $saved   = trim((string) ($storedOptions[$optKey] ?? ''));
                if ($saved === '' || !str_starts_with($saved, '/')) {
                    continue;
                }
                $savedPath = trim((string) wp_parse_url($saved, PHP_URL_PATH), '/');
                if ($savedPath === '') {
                    continue;
                }
                $exact = function_exists('get_page_by_path') ? get_page_by_path($savedPath) : null;
                if ($exact && ($exact->post_status ?? '') === 'publish') {
                    continue;
                }
                // Check fallback slugs for an actual published page
                foreach ((array) ($entry['fallback_slugs'] ?? []) as $fbSlug) {
                    $fbPage = function_exists('get_page_by_path') ? get_page_by_path((string) $fbSlug) : null;
                    if ($fbPage && ($fbPage->post_status ?? '') === 'publish') {
                        $realPath = '/' . urldecode((string) $fbPage->post_name) . '/';
                        if ($realPath !== $saved) {
                            $issues[] = [
                                'category'        => 'stale_options',
                                'category_label'  => __('تنظیم آدرس قدیمی', 'erfansanat'),
                                'option_key'      => $optKey,
                                'current_label'   => (string) $entry['label'],
                                'current_url'     => $saved,
                                'suggested_label' => sprintf(__('همگام‌سازی با برگه واقعی «%s»', 'erfansanat'), $fbPage->post_title),
                                'suggested_url'   => $realPath,
                            ];
                            $summary['stale_options']++;
                        }
                        break;
                    }
                }
            }
        }

        $summary['total'] = count($issues);

        return [
            'issues'  => $issues,
            'summary' => $summary,
        ];
    }

    /**
     * Execute safe automated repairs for all (or one category of) detected issues.
     *
     * @param string|null $onlyCategory Optional category filter ('duplicate_terms', 'broken_menu_links', 'legacy_templates', 'stale_options').
     * @return array{
     *     fixed_menu_links: int,
     *     deleted_duplicate_terms: int,
     *     updated_templates: int,
     *     synced_options: int,
     *     errors: array<int, string>
     * }
     */
    public static function fixAll(?string $onlyCategory = null): array {
        $scan   = self::scan();
        $counts = [
            'fixed_menu_links'        => 0,
            'deleted_duplicate_terms' => 0,
            'updated_templates'       => 0,
            'synced_options'          => 0,
            'errors'                  => [],
        ];

        $touchedRewrite = false;
        $storedOptions  = function_exists('get_option') ? get_option(ThemeOptions::OPTION_NAME, []) : [];
        if (!is_array($storedOptions)) {
            $storedOptions = [];
        }
        $optionsDirty = false;

        // Pass 1: Update menu links first so they point to canonical terms before removing duplicates
        foreach ($scan['issues'] as $issue) {
            if ($issue['category'] !== 'broken_menu_links') {
                continue;
            }
            if ($onlyCategory !== null && $onlyCategory !== '' && $onlyCategory !== 'broken_menu_links') {
                continue;
            }
            $miId = (int) ($issue['menu_item_id'] ?? 0);
            $url  = (string) ($issue['suggested_url'] ?? '');
            if ($miId > 0 && $url !== '') {
                update_post_meta($miId, '_menu_item_url', esc_url_raw($url));
                $counts['fixed_menu_links']++;
            }
        }

        // Pass 2: Delete confirmed duplicate empty terms (never touches count > 0 or parent terms)
        foreach ($scan['issues'] as $issue) {
            if ($issue['category'] !== 'duplicate_terms') {
                continue;
            }
            if ($onlyCategory !== null && $onlyCategory !== '' && $onlyCategory !== 'duplicate_terms') {
                continue;
            }
            $termId   = (int) ($issue['term_id'] ?? 0);
            $taxonomy = (string) ($issue['taxonomy'] ?? '');
            if ($termId <= 0 || $taxonomy === '') {
                continue;
            }
            $liveTerm = get_term($termId, $taxonomy);
            if ($liveTerm instanceof \WP_Term && (int) $liveTerm->count === 0 && !self::termHasChildren($termId, $taxonomy)) {
                $del = wp_delete_term($termId, $taxonomy);
                if (is_wp_error($del)) {
                    $counts['errors'][] = $del->get_error_message();
                } else {
                    $counts['deleted_duplicate_terms']++;
                    $touchedRewrite = true;
                }
            }
        }

        // Pass 3: Fix deprecated _wp_page_template metadata
        foreach ($scan['issues'] as $issue) {
            if ($issue['category'] !== 'legacy_templates') {
                continue;
            }
            if ($onlyCategory !== null && $onlyCategory !== '' && $onlyCategory !== 'legacy_templates') {
                continue;
            }
            $pageId = (int) ($issue['page_id'] ?? 0);
            $newTpl = (string) ($issue['new_template'] ?? '');
            if ($pageId > 0 && $newTpl !== '') {
                update_post_meta($pageId, '_wp_page_template', $newTpl);
                $counts['updated_templates']++;
            }
        }

        // Pass 4: Sync stale page_url_* theme options
        foreach ($scan['issues'] as $issue) {
            if ($issue['category'] !== 'stale_options') {
                continue;
            }
            if ($onlyCategory !== null && $onlyCategory !== '' && $onlyCategory !== 'stale_options') {
                continue;
            }
            $optKey = (string) ($issue['option_key'] ?? '');
            $newVal = (string) ($issue['suggested_url'] ?? '');
            if ($optKey !== '' && $newVal !== '') {
                $storedOptions[$optKey] = $newVal;
                $optionsDirty           = true;
                $counts['synced_options']++;
            }
        }

        if ($optionsDirty) {
            update_option(ThemeOptions::OPTION_NAME, $storedOptions);
        }

        // Recount taxonomy term totals & clear caches/rewrites
        foreach (['project_type', 'city', 'product_cat'] as $tax) {
            if (function_exists('taxonomy_exists') && taxonomy_exists($tax) && function_exists('wp_update_term_count_now')) {
                $tIds = get_terms([
                    'taxonomy'   => $tax,
                    'hide_empty' => false,
                    'fields'     => 'tt_ids',
                ]);
                if (is_array($tIds) && !empty($tIds)) {
                    wp_update_term_count_now(array_map('intval', $tIds), $tax);
                }
            }
        }

        self::clearTermCache();
        if (function_exists('es_clear_options_cache')) {
            es_clear_options_cache();
        }
        if (function_exists('es_clear_page_url_cache')) {
            es_clear_page_url_cache();
        }
        if (($touchedRewrite || $counts['fixed_menu_links'] > 0 || $counts['synced_options'] > 0) && function_exists('flush_rewrite_rules')) {
            flush_rewrite_rules(false);
        }

        return $counts;
    }
}
