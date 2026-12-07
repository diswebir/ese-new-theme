<?php
/**
 * Regression & Unit Tests for FilterHandler Bugs:
 * 1. Comment/review invalidation hooks for es_prod_flt_idx_v1
 * 2. number2-viewc fallback in extractProductFilterMeta()
 * 3. Archive base URL in buildThemePaginationHtml() (no admin-ajax.php leak)
 * 4. Removal of dead wp_ajax_es_filter_projects / filterProjects()
 *
 * @package ErfanSanat\Theme\Tests
 */

require_once __DIR__ . '/bootstrap.php';

if (!function_exists('wc_get_page_permalink')) {
    function wc_get_page_permalink(string $page): string {
        return home_url('/' . ltrim($page, '/') . '/');
    }
}

if (!function_exists('get_comment')) {
    function get_comment($comment = null) {
        $id = (int) $comment;
        return $GLOBALS['__es_comments'][$id] ?? null;
    }
}

if (!function_exists('wp_get_post_terms')) {
    function wp_get_post_terms(int $postId, string $taxonomy = 'post_tag', array $args = []): array {
        return [];
    }
}

if (!function_exists('paginate_links')) {
    function paginate_links($args = []): string {
        $base    = (string) ($args['base'] ?? '');
        $total   = (int) ($args['total'] ?? 1);
        $current = (int) ($args['current'] ?? 1);
        if ($total <= 1 || $base === '') {
            return '';
        }
        $html = '';
        for ($i = 1; $i <= $total; $i++) {
            $url = str_replace(['%#%', '%25%23%25'], (string) $i, $base);
            if ($i === $current) {
                $html .= '<span class="page-numbers current">' . $i . '</span>';
            } else {
                $html .= '<a class="page-numbers" href="' . $url . '">' . $i . '</a>';
            }
        }
        return $html;
    }
}

use ErfanSanat\Theme\Ajax\FilterHandler;

echo "\n=================================================================\n";
echo "  TEST: FilterHandler Bugs (Cache, Views, Pagination, Dead Hook) \n";
echo "=================================================================\n\n";

$pass = 0;
$fail = 0;

$check = static function (bool $cond, string $tag, string $desc) use (&$pass, &$fail): void {
    if ($cond) {
        $pass++;
        echo " [PASS] {$tag}: {$desc}\n";
    } else {
        $fail++;
        echo " [FAIL] {$tag}: {$desc}\n";
    }
};

// In offline mock mode reset hooks before testing FilterHandler::init()
if (!defined('ES_TESTS_WP_LIVE') || !ES_TESTS_WP_LIVE) {
    foreach (['wp_ajax_es_filter_projects', 'wp_ajax_nopriv_es_filter_projects', 'comment_post', 'wp_set_comment_status', 'edit_comment', 'deleted_comment'] as $hk) {
        unset($GLOBALS['__es_filters'][$hk]);
    }
    FilterHandler::init();
}

// 1. Comment/review invalidation hooks registered
$commentHooks = ['comment_post', 'wp_set_comment_status', 'edit_comment', 'deleted_comment'];
$allCommentHooksRegistered = true;
foreach ($commentHooks as $hookName) {
    if (!has_action($hookName, [FilterHandler::class, 'invalidateProductIndexOnCommentChange'])) {
        $allCommentHooksRegistered = false;
        break;
    }
}
$check(
    $allCommentHooksRegistered,
    'FLT-BUG-1A',
    'FilterHandler::init() hooks comment_post, wp_set_comment_status, edit_comment, and deleted_comment for cache invalidation'
);

// 2. Comment invalidation clears transient ONLY for product comments, not blog post comments
$prevTransient  = get_transient('es_prod_flt_idx_v1');
$productCleared = false;
$postPreserved  = false;

$realProdId = 9101;
$realPostId = 9102;
if (defined('ES_TESTS_WP_LIVE') && ES_TESTS_WP_LIVE) {
    $prods = get_posts(['post_type' => 'product', 'post_status' => 'publish', 'posts_per_page' => 1, 'fields' => 'ids']);
    $posts = get_posts(['post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => 1, 'fields' => 'ids']);
    $realProdId = !empty($prods) ? (int) $prods[0] : 0;
    $realPostId = !empty($posts) ? (int) $posts[0] : 0;
} else {
    $GLOBALS['__es_post_types'][9101] = 'product';
    $GLOBALS['__es_post_types'][9102] = 'post';
}

set_transient('es_prod_flt_idx_v1', ['cached' => true], 60);
if ($realPostId > 0) {
    FilterHandler::invalidateProductIndexOnCommentChange(502, (object) ['comment_post_ID' => $realPostId]);
    $postPreserved = (get_transient('es_prod_flt_idx_v1') !== false);
} else {
    $postPreserved = true;
}
if ($realProdId > 0) {
    FilterHandler::invalidateProductIndexOnCommentChange(501, (object) ['comment_post_ID' => $realProdId]);
    $productCleared = (get_transient('es_prod_flt_idx_v1') === false);
}

if ($prevTransient !== false) {
    set_transient('es_prod_flt_idx_v1', $prevTransient, 12 * HOUR_IN_SECONDS);
} else {
    delete_transient('es_prod_flt_idx_v1');
}

$check(
    $postPreserved && $productCleared,
    'FLT-BUG-1B',
    'invalidateProductIndexOnCommentChange() preserves cache for blog comments and clears es_prod_flt_idx_v1 for product reviews'
);

// 3. number2-viewc fallback in extractProductFilterMeta() (pure in-memory via WP filter in live mode, or shim in offline mode)
$handler = new FilterHandler();
$extractMethod = new ReflectionMethod(FilterHandler::class, 'extractProductFilterMeta');
$extractMethod->setAccessible(true);

$mockMetaMap = [
    880001 => ['number2-viewc' => '425'],
    880002 => ['total_views' => '900', 'number2-viewc' => '425'],
];

if (defined('ES_TESTS_WP_LIVE') && ES_TESTS_WP_LIVE) {
    $metaFilter = static function ($value, int $objectId, string $metaKey, bool $single) use ($mockMetaMap) {
        if (isset($mockMetaMap[$objectId])) {
            return $mockMetaMap[$objectId][$metaKey] ?? '';
        }
        return $value;
    };
    add_filter('get_post_metadata', $metaFilter, 10, 4);
    try {
        $metaOnlyNum2 = $extractMethod->invoke($handler, 880001, false);
        $metaPriority = $extractMethod->invoke($handler, 880002, false);
    } finally {
        remove_filter('get_post_metadata', $metaFilter, 10);
    }
} else {
    $GLOBALS['__es_post_meta'][880001] = $mockMetaMap[880001];
    $GLOBALS['__es_post_meta'][880002] = $mockMetaMap[880002];
    $metaOnlyNum2 = $extractMethod->invoke($handler, 880001, false);
    $metaPriority = $extractMethod->invoke($handler, 880002, false);
}

$check(
    (int) ($metaOnlyNum2['views'] ?? 0) === 425 && (int) ($metaPriority['views'] ?? 0) === 900,
    'FLT-BUG-2',
    'extractProductFilterMeta() reads number2-viewc (425) as fallback while keeping total_views priority (900)'
);

// 4. Pagination base URL does NOT leak /wp-admin/admin-ajax.php
$origRequestUri = $_SERVER['REQUEST_URI'] ?? '';
$_SERVER['REQUEST_URI'] = '/wp-admin/admin-ajax.php';

$buildPagMethod = new ReflectionMethod(FilterHandler::class, 'buildThemePaginationHtml');
$buildPagMethod->setAccessible(true);

$resolvedShopBase = FilterHandler::resolvePaginationBaseUrl([]);
$pagHtml = (string) $buildPagMethod->invoke($handler, 3, 2, 'صفحه‌بندی محصولات', $resolvedShopBase);

$_SERVER['REQUEST_URI'] = $origRequestUri;

$check(
    $resolvedShopBase !== ''
    && !str_contains($resolvedShopBase, 'admin-ajax.php')
    && !str_contains($pagHtml, 'admin-ajax.php')
    && str_contains($pagHtml, 'paged=1'),
    'FLT-BUG-3',
    'buildThemePaginationHtml() uses archive base URL instead of /wp-admin/admin-ajax.php'
);

// 5. Dead wp_ajax_es_filter_projects / filterProjects() removed
$noProjectsHooks = !has_action('wp_ajax_es_filter_projects')
    && !has_action('wp_ajax_nopriv_es_filter_projects')
    && !method_exists(FilterHandler::class, 'filterProjects');

$check(
    $noProjectsHooks,
    'FLT-BUG-4',
    'Dead wp_ajax_es_filter_projects / wp_ajax_nopriv_es_filter_projects hooks and filterProjects() are removed'
);

echo "\nSummary: {$pass} passed, {$fail} failed\n";
exit($fail > 0 ? 1 : 0);
