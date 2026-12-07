<?php
/**
 * TDD Regression Suite: Theme::demoteContentH1() for My Account & Elementor Pages.
 *
 * Ensures pages whose outer template delegates the primary <h1> to the_content()
 * (WooCommerce My Account and Elementor singular templates without an outer H1)
 * preserve exactly one <h1>, while demoting duplicate content <h1> tags and
 * still demoting all content <h1> tags on outer-H1 theme templates.
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$passed = 0;
$failed = 0;

$assertH1 = static function (bool $cond, string $gate, string $msg) use (&$passed, &$failed): void {
    if ($cond) {
        $passed++;
        echo " [PASS] {$gate}: {$msg}\n";
    } else {
        $failed++;
        echo " [FAIL] {$gate}: {$msg}\n";
    }
};

$countH1 = static function (string $html): int {
    return (int) preg_match_all('/<h1\b/i', $html);
};

$theme = \ErfanSanat\Theme\Core\Theme::instance();

// 1. Direct call outside the_content filter loop keeps Wave 2 #75 behavior
$directResult = $theme->demoteContentH1('<h1 class="x">Title</h1><p>Body</p>');
$assertH1(
    $directResult === '<h2 class="x">Title</h2><p>Body</p>',
    'H1-DIRECT-01',
    'Direct demoteContentH1() call outside the_content converts <h1> to <h2>'
);

if (ES_TESTS_WP_LIVE) {
    $origQuery    = $GLOBALS['wp_query'] ?? null;
    $origTheQuery = $GLOBALS['wp_the_query'] ?? null;
    $origPost     = $GLOBALS['post'] ?? null;
    $origUser     = function_exists('get_current_user_id') ? (int) get_current_user_id() : 0;

    $setupMainLoopForPost = static function (\WP_Post $postObj, bool $isPage = true): \WP_Query {
        wp_cache_set((int) $postObj->ID, $postObj, 'posts');

        $q                    = new \WP_Query();
        $q->post              = $postObj;
        $q->posts             = [$postObj];
        $q->post_count        = 1;
        $q->current_post      = 0;
        $q->in_the_loop       = true;
        $q->is_singular       = true;
        $q->is_page           = $isPage;
        $q->is_single         = !$isPage;
        $q->queried_object    = $postObj;
        $q->queried_object_id = (int) $postObj->ID;

        $GLOBALS['wp_query']     = $q;
        $GLOBALS['wp_the_query'] = $q;
        $GLOBALS['post']         = $postObj;

        return $q;
    };

    try {
        // 2. Real WooCommerce My Account page (guest + logged-in)
        $myAccountId   = (int) get_option('woocommerce_myaccount_page_id');
        $myAccountPost = $myAccountId > 0 ? get_post($myAccountId) : null;

        if ($myAccountPost instanceof \WP_Post) {
            $setupMainLoopForPost($myAccountPost, true);

            wp_set_current_user(0);
            $guestFiltered = (string) apply_filters('the_content', '[woocommerce_my_account]');
            $assertH1(
                $countH1($guestFiltered) === 1 && str_contains($guestFiltered, '<h1 class="ese-auth-headline">'),
                'H1-ACC-01',
                'Logged-out My Account keeps single <h1 class="ese-auth-headline"> through the_content'
            );

            // Logged-in customer view
            wp_set_current_user(7);
            $loggedFiltered = (string) apply_filters('the_content', '[woocommerce_my_account]');
            $assertH1(
                $countH1($loggedFiltered) === 1 && str_contains($loggedFiltered, '<h1 data-account-display-name="true"'),
                'H1-ACC-02',
                'Logged-in My Account keeps single <h1 data-account-display-name="true"> through the_content'
            );

            // Accidental duplicate H1 alongside [woocommerce_my_account] must demote 2nd+ H1
            wp_set_current_user(0);
            $dupAccountFiltered = (string) apply_filters(
                'the_content',
                '[woocommerce_my_account]<h1 class="acc-extra-h1">تیتر اضافی</h1>'
            );
            $assertH1(
                $countH1($dupAccountFiltered) === 1 && str_contains($dupAccountFiltered, '<h2 class="acc-extra-h1">'),
                'H1-ACC-03',
                'My Account keeps first <h1> and demotes subsequent <h1> tags to <h2>'
            );
        }

        // 3. Standard non-Elementor page still demotes all content <h1> tags (outer page.php renders <h1>)
        $stdPageId   = 990001;
        $stdPagePost = new \WP_Post((object) [
            'ID'           => $stdPageId,
            'post_type'    => 'page',
            'post_status'  => 'publish',
            'post_title'   => 'برگه استاندارد آزمایشی',
            'post_name'    => 'standard-test-page',
            'post_content' => '<h1 class="inner-std-h1">تیتر داخلی</h1>',
        ]);
        $setupMainLoopForPost($stdPagePost, true);
        $stdFiltered = (string) apply_filters('the_content', '<h1 class="inner-std-h1">تیتر داخلی</h1>');
        $assertH1(
            $countH1($stdFiltered) === 0 && str_contains($stdFiltered, '<h2 class="inner-std-h1">'),
            'H1-STD-01',
            'Standard non-Elementor page continues demoting content <h1> to <h2>'
        );
        wp_cache_delete($stdPageId, 'posts');

        // 4. Elementor-built page scenarios (in-memory post + metadata filter, zero DB writes)
        if (!defined('ELEMENTOR_VERSION')) {
            define('ELEMENTOR_VERSION', '3.0.0');
        }

        $elPageId   = 990002;
        $elPagePost = new \WP_Post((object) [
            'ID'           => $elPageId,
            'post_type'    => 'page',
            'post_status'  => 'publish',
            'post_title'   => 'برگه المنتوری آزمایشی',
            'post_name'    => 'elementor-test-page',
            'post_content' => '',
        ]);

        $elTplOverride = '';
        $elMetaFilter  = static function ($value, int $objectId, string $metaKey, bool $single) use ($elPageId, &$elTplOverride) {
            if ($objectId !== $elPageId) {
                return $value;
            }
            if ($metaKey === '_elementor_edit_mode') {
                return $single ? 'builder' : ['builder'];
            }
            if ($metaKey === '_wp_page_template') {
                return $single ? $elTplOverride : [$elTplOverride];
            }
            return $value;
        };
        add_filter('get_post_metadata', $elMetaFilter, 10, 4);

        try {
            $q = $setupMainLoopForPost($elPagePost, true);

            // 4a. Elementor content containing an H1 + duplicate H1
            $elWithH1 = (string) apply_filters(
                'the_content',
                '<div class="elementor"><h1 class="el-main-h1">تیتر اصلی المنتور</h1><h1 class="el-dup-h1">تیتر دوم</h1></div>'
            );
            $assertH1(
                $countH1($elWithH1) === 1
                && str_contains($elWithH1, '<h1 class="el-main-h1">')
                && str_contains($elWithH1, '<h2 class="el-dup-h1">'),
                'H1-EL-01',
                'Elementor page preserves its first <h1> and demotes subsequent <h1> tags to <h2>'
            );

            // 4b. Elementor content containing zero <h1> tags gets an accessible fallback <h1>
            $elWithoutH1 = (string) apply_filters(
                'the_content',
                '<div class="elementor"><h2>بخش اول صفحه المنتور</h2></div>'
            );
            $assertH1(
                $countH1($elWithoutH1) === 1
                && str_contains($elWithoutH1, 'screen-reader-text')
                && str_contains($elWithoutH1, 'برگه المنتوری آزمایشی'),
                'H1-EL-02',
                'Elementor page with zero <h1> widgets receives accessible fallback <h1> of page title'
            );

            // 4c. Custom theme template (e.g. page-templates/page-services.php) still demotes all content <h1>
            $elTplOverride   = 'page-templates/page-services.php';
            $customTplResult = (string) apply_filters(
                'the_content',
                '<h1 class="svc-inner-h1">تیتر داخل محتوای خدمات</h1>'
            );
            $assertH1(
                $countH1($customTplResult) === 0 && str_contains($customTplResult, '<h2 class="svc-inner-h1">'),
                'H1-EL-03',
                'Custom page-templates/* page still demotes content <h1> even if stale builder meta exists'
            );
            $elTplOverride = '';

            // 4d. Secondary query outside main loop still demotes all <h1>
            $q->in_the_loop = false;
            $outOfLoopRes   = (string) apply_filters(
                'the_content',
                '<h1 class="widget-h1">تیتر ویجت فرعی</h1>'
            );
            $assertH1(
                $countH1($outOfLoopRes) === 0 && str_contains($outOfLoopRes, '<h2 class="widget-h1">'),
                'H1-EL-04',
                'Out-of-loop the_content filter pass still demotes content <h1> to <h2>'
            );
        } finally {
            remove_filter('get_post_metadata', $elMetaFilter, 10);
            wp_cache_delete($elPageId, 'posts');
        }
    } finally {
        $GLOBALS['wp_query']     = $origQuery;
        $GLOBALS['wp_the_query'] = $origTheQuery;
        $GLOBALS['post']         = $origPost;
        wp_set_current_user($origUser);
    }
}

echo "\n=================================================================\n";
printf("  TOTAL: %d PASSED / %d FAILED\n", $passed, $failed);
echo "=================================================================\n\n";

exit($failed > 0 ? 1 : 0);
