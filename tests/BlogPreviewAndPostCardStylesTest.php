<?php
/**
 * Test Suite: Configurable Homepage Blog Preview & Multi-Style Blog Post Cards
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);
require_once __DIR__ . '/css-fixtures.php';

if (!defined('ABSPATH')) {
    define('ABSPATH', true);
}

global $mock_post_meta, $mock_theme_options;
$mock_post_meta     = [];
$mock_theme_options = [];

if (!function_exists('__')) {
    function __($text, $domain = 'default') {
        return (string) $text;
    }
}
if (!function_exists('esc_html')) {
    function esc_html($text) {
        return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('esc_html__')) {
    function esc_html__($text, $domain = 'default') {
        return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('esc_html_e')) {
    function esc_html_e($text, $domain = 'default') {
        echo htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('esc_attr')) {
    function esc_attr($text) {
        return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('esc_attr_e')) {
    function esc_attr_e($text, $domain = 'default') {
        echo htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('esc_url')) {
    function esc_url($text) {
        return (string) $text;
    }
}
if (!function_exists('wp_kses_post')) {
    function wp_kses_post($text) {
        return (string) $text;
    }
}
if (!function_exists('wp_strip_all_tags')) {
    function wp_strip_all_tags($text, $remove_breaks = false) {
        return strip_tags((string) $text);
    }
}
if (!function_exists('wp_trim_words')) {
    function wp_trim_words($text, $num_words = 55, $more = null) {
        $words = preg_split('/\s+/u', trim((string) $text));
        if (count($words) <= $num_words) {
            return trim((string) $text);
        }
        return implode(' ', array_slice($words, 0, $num_words)) . ($more ?? '...');
    }
}
if (!function_exists('absint')) {
    function absint($maybeint) {
        return abs((int) $maybeint);
    }
}
if (!function_exists('get_the_ID')) {
    function get_the_ID() {
        return 305;
    }
}
if (!function_exists('get_the_title')) {
    function get_the_title($id = 0) {
        return 'راهنمای جامع طراحی تونل نوری شهری';
    }
}
if (!function_exists('get_permalink')) {
    function get_permalink($id = 0) {
        return 'http://ese-new-theme.test/blog/light-tunnel-guide/';
    }
}
if (!function_exists('get_the_post_thumbnail_url')) {
    function get_the_post_thumbnail_url($id = 0, $size = 'large') {
        return 'http://ese-new-theme.test/wp-content/uploads/blog-sample.jpg';
    }
}
if (!function_exists('get_the_category')) {
    function get_the_category($id = 0) {
        return [(object) ['term_id' => 7, 'name' => 'نورپردازی شهری']];
    }
}
if (!function_exists('get_post_time')) {
    function get_post_time($d = 'U', $gmt = false, $post = null, $translate = false) {
        return 1730000000;
    }
}
if (!function_exists('get_the_date')) {
    function get_the_date($format = '', $id = 0) {
        return '۱۴ آبان ۱۴۰۳';
    }
}
if (!function_exists('get_post_field')) {
    function get_post_field($field, $post = null) {
        if ($field === 'post_content') {
            return str_repeat('محتوای تخصصی مهندسی روشنایی و تجهیزات نورپردازی شهری. ', 40);
        }
        if ($field === 'post_author') {
            return 1;
        }
        return '';
    }
}
if (!function_exists('get_the_excerpt')) {
    function get_the_excerpt($id = 0) {
        return 'خلاصه تخصصی مقاله درباره استانداردهای حفاظتی IP68 و نورپردازی شهری.';
    }
}
if (!function_exists('get_the_author_meta')) {
    function get_the_author_meta($field = '', $user_id = false) {
        return 'مهندس رضایی';
    }
}
if (!function_exists('is_sticky')) {
    function is_sticky($post_id = 0) {
        return false;
    }
}
if (!function_exists('is_wp_error')) {
    function is_wp_error($thing) {
        return false;
    }
}
if (!function_exists('home_url')) {
    function home_url($path = '') {
        return 'http://ese-new-theme.test/' . ltrim((string) $path, '/');
    }
}
if (!function_exists('es_asset')) {
    function es_asset($path = '') {
        return 'http://ese-new-theme.test/wp-content/themes/ese-new-theme/assets/' . ltrim((string) $path, '/');
    }
}
if (!function_exists('es_persian_date')) {
    function es_persian_date($timestamp = null) {
        return '۱۴ آبان ۱۴۰۳';
    }
}
if (!function_exists('es_get_page_url')) {
    function es_get_page_url($slug = '') {
        return 'http://ese-new-theme.test/' . trim((string) $slug, '/') . '/';
    }
}
if (!function_exists('es_resolve_url')) {
    function es_resolve_url($url = '', $fallback = '') {
        return $url !== '' ? $url : $fallback;
    }
}
if (!function_exists('es_opt')) {
    function es_opt($key = '', $default = '') {
        global $mock_theme_options;
        return $mock_theme_options[$key] ?? $default;
    }
}
if (!function_exists('es_is_on')) {
    function es_is_on($key = '', $default = false) {
        global $mock_theme_options;
        if (!array_key_exists($key, $mock_theme_options)) {
            return $default;
        }
        $val = $mock_theme_options[$key];
        if (is_bool($val)) {
            return $val;
        }
        $norm = strtolower(trim((string) $val));
        return !in_array($norm, ['0', 'false', 'off', 'no'], true);
    }
}
if (!function_exists('es_fa_num')) {
    function es_fa_num($str) {
        return strtr((string) $str, ['0'=>'۰','1'=>'۱','2'=>'۲','3'=>'۳','4'=>'۴','5'=>'۵','6'=>'۶','7'=>'۷','8'=>'۸','9'=>'۹']);
    }
}
if (!function_exists('get_template_part')) {
    function get_template_part($slug, $name = null, $args = []) {
        $file = dirname(__DIR__) . '/' . ltrim((string) $slug, '/') . '.php';
        if (file_exists($file)) {
            include $file;
        }
    }
}
if (!function_exists('wp_reset_postdata')) {
    function wp_reset_postdata() {}
}
if (!class_exists('WP_Query')) {
    class WP_Query {
        public array $query_vars = [];
        public function __construct($args = []) {
            $this->query_vars = is_array($args) ? $args : [];
        }
        public function have_posts(): bool { return false; }
        public function the_post(): void {}
    }
}

require_once __DIR__ . '/../inc/Helpers.php';
require_once __DIR__ . '/../inc/Admin/OptionsSchema.php';

use ErfanSanat\Theme\Admin\OptionsSchema;

class BlogPreviewAndPostCardStylesTest {
    protected int $passed = 0;
    protected int $failed = 0;
    protected array $postSlugs = ['classic', 'card-1', 'card-2', 'card-3', 'card-6', 'card-9', 'card-10'];

    protected function assert(bool $condition, string $code, string $message): void {
        if ($condition) {
            $this->passed++;
            echo " [PASS] {$code}: {$message}\n";
        } else {
            $this->failed++;
            echo " [FAIL] {$code}: {$message}\n";
        }
    }

    public function run(): void {
        echo "\n=================================================================\n";
        echo "  TEST SUITE: BLOG PREVIEW & MULTI-STYLE POST CARDS SYSTEM       \n";
        echo "=================================================================\n\n";

        $this->testBpc01OptionsSchemaBlogAndCardSelectors();
        $this->testBpc02PostCardRendersAll7Styles();
        $this->testBpc03PostCardRespectsMetadataToggles();
        $this->testBpc04BlogLayoutClassesHelper();
        $this->testBpc05SectionBlogPreviewConsumesOptions();
        $this->testBpc06AllBlogTemplatesWireCardStylesAndLayouts();
        $this->testBpc07CssJsAndAssetManagerWiring();
        $this->testBpc08Card6AuthorOffAndSingleSpec();
        $this->testBpc09ThemeOptionsDynamicCategorySanitization();
        $this->testBpc10CssLayoutsAndCarouselPrevWrap();

        echo "\n=================================================================\n";
        printf("  TOTAL: %d PASSED / %d FAILED\n", $this->passed, $this->failed);
        echo "=================================================================\n\n";

        if ($this->failed > 0) {
            exit(1);
        }
    }

    protected function collectFields(array $schema): array {
        $all = [];
        foreach ($schema as $tab) {
            foreach (($tab['panels'] ?? []) as $panel) {
                foreach (($panel['fields'] ?? []) as $k => $v) {
                    $all[$k] = $v;
                }
            }
        }
        return $all;
    }

    protected function testBpc01OptionsSchemaBlogAndCardSelectors(): void {
        $fields = $this->collectFields(OptionsSchema::getSchema());

        $requiredKeys = [
            'blog_count',
            'home_blog_layout',
            'home_blog_columns',
            'home_blog_card_style',
            'home_blog_orderby',
            'home_blog_category',
            'home_blog_carousel_autoplay',
            'blog_btn_enabled',
            'blog_btn_text',
            'blog_btn_url',
            'post_card_style',
            'blog_archive_card_style',
            'blog_archive_layout',
            'blog_archive_columns',
            'post_card_show_category',
            'post_card_show_date',
            'post_card_show_read_time',
            'post_card_show_excerpt',
            'post_card_show_author',
            'single_related_post_card_style',
            'archive_search_post_card_style',
        ];

        $ok = true;
        foreach ($requiredKeys as $key) {
            if (!isset($fields[$key])) {
                $ok = false;
                break;
            }
        }

        $contextSelectors = [
            'home_blog_card_style',
            'blog_archive_card_style',
            'single_related_post_card_style',
            'archive_search_post_card_style',
        ];
        foreach ($contextSelectors as $sel) {
            if (!isset($fields[$sel]['choices']['inherit'])) {
                $ok = false;
                break;
            }
            foreach ($this->postSlugs as $slug) {
                if (!isset($fields[$sel]['choices'][$slug])) {
                    $ok = false;
                    break 2;
                }
            }
        }

        if (!isset($fields['post_card_style']['choices']) || isset($fields['post_card_style']['choices']['inherit'])) {
            $ok = false;
        } else {
            foreach ($this->postSlugs as $slug) {
                if (!isset($fields['post_card_style']['choices'][$slug])) {
                    $ok = false;
                    break;
                }
            }
        }

        foreach (['grid', 'carousel', 'masonry', 'magazine'] as $layout) {
            if (!isset($fields['home_blog_layout']['choices'][$layout])) {
                $ok = false;
                break;
            }
        }

        $this->assert(
            $ok,
            'BPC-01',
            'OptionsSchema defines all blog preview, blog archive, metadata toggles, and 5 post card style selectors with all 7 styles'
        );
    }

    protected function testBpc02PostCardRendersAll7Styles(): void {
        global $mock_theme_options;
        $mock_theme_options = [];
        $themeDir = dirname(__DIR__);
        $ok = true;

        foreach ($this->postSlugs as $slug) {
            $args = ['style' => $slug, 'id' => 305];
            ob_start();
            include $themeDir . '/template-parts/cards/card-post.php';
            $html = ob_get_clean();

            $hasRootClass = $slug === 'classic'
                ? str_contains($html, 'card-light')
                : str_contains($html, 'ese-card--' . str_replace('card-', '', $slug));

            if (
                !$hasRootClass
                || !str_contains($html, 'data-post-card-style="' . $slug . '"')
                || !str_contains($html, 'راهنمای جامع طراحی تونل نوری شهری')
                || !str_contains($html, 'نورپردازی شهری')
            ) {
                $ok = false;
                break;
            }
            if (
                $slug === 'card-3'
                && (!str_contains($html, 'ese-card--3__bottom-fillet--left')
                    || !str_contains($html, 'ese-card--3__bottom-fillet--right'))
            ) {
                $ok = false;
                break;
            }
        }

        $this->assert(
            $ok,
            'BPC-02',
            'card-post.php renders all 7 styles (classic + card-1/2/3/6/9/10) with data-post-card-style and post content'
        );
    }

    protected function testBpc03PostCardRespectsMetadataToggles(): void {
        global $mock_theme_options;
        $mock_theme_options = [
            'post_card_show_category'  => '0',
            'post_card_show_date'      => '0',
            'post_card_show_read_time' => '0',
            'post_card_show_excerpt'   => '0',
            'post_card_show_author'    => '0',
        ];
        $themeDir = dirname(__DIR__);
        $ok = true;

        foreach (['classic', 'card-1', 'card-2', 'card-6'] as $slug) {
            $args = ['style' => $slug, 'id' => 305];
            ob_start();
            include $themeDir . '/template-parts/cards/card-post.php';
            $html = ob_get_clean();

            if (
                str_contains($html, 'نورپردازی شهری')
                || str_contains($html, '۱۴ آبان ۱۴۰۳')
                || str_contains($html, 'دقیقه مطالعه')
                || str_contains($html, 'مهندس رضایی')
                || str_contains($html, 'خلاصه تخصصی مقاله')
            ) {
                $ok = false;
                break;
            }
        }

        $mock_theme_options = [];

        $this->assert(
            $ok,
            'BPC-03',
            'card-post.php hides category, date, read time, excerpt, and author when their toggles are set to 0'
        );
    }

    protected function testBpc04BlogLayoutClassesHelper(): void {
        $exists = function_exists('es_blog_layout_classes');
        $ok = $exists
            && es_blog_layout_classes('carousel', 3, 'home') === 'ese-blog-layout ese-blog-layout--carousel ese-blog-cols-3'
            && es_blog_layout_classes('masonry', 4, 'archive') === 'ese-blog-layout ese-blog-layout--masonry ese-blog-cols-4'
            && es_blog_layout_classes('carousel', 9, 'archive') === 'ese-blog-layout ese-blog-layout--grid ese-blog-cols-3'
            && es_blog_layout_classes('invalid', 1, 'home') === 'ese-blog-layout ese-blog-layout--grid ese-blog-cols-4';

        $this->assert(
            $ok,
            'BPC-04',
            'es_blog_layout_classes() validates layout modes and clamps column counts for home and archive contexts'
        );
    }

    protected function testBpc05SectionBlogPreviewConsumesOptions(): void {
        global $mock_theme_options;
        $mock_theme_options = [
            'blog_count'                  => 2,
            'home_blog_layout'            => 'carousel',
            'home_blog_columns'           => '3',
            'home_blog_card_style'        => 'card-2',
            'home_blog_carousel_autoplay' => '1',
            'blog_btn_enabled'            => '1',
            'blog_btn_text'               => 'همه مقالات تخصصی',
            'blog_btn_url'                => '/custom-blog/',
        ];

        ob_start();
        include dirname(__DIR__) . '/template-parts/home/section-blog-preview.php';
        $html = ob_get_clean();

        $cardCount = substr_count($html, 'data-post-card-style="card-2"');
        $ok = str_contains($html, 'ese-blog-layout--carousel')
            && str_contains($html, 'ese-blog-cols-3')
            && str_contains($html, 'data-blog-carousel="true"')
            && str_contains($html, 'data-autoplay="true"')
            && str_contains($html, 'data-blog-carousel-prev="true"')
            && str_contains($html, 'data-blog-carousel-next="true"')
            && str_contains($html, 'همه مقالات تخصصی')
            && str_contains($html, '/custom-blog/')
            && $cardCount === 2;

        // Also verify magazine marks first item featured and respects blog_btn_enabled = 0
        $mock_theme_options = [
            'blog_count'       => 3,
            'home_blog_layout' => 'magazine',
            'blog_btn_enabled' => '0',
        ];
        ob_start();
        include dirname(__DIR__) . '/template-parts/home/section-blog-preview.php';
        $magHtml = ob_get_clean();

        $ok = $ok
            && str_contains($magHtml, 'ese-blog-layout--magazine')
            && str_contains($magHtml, 'ese-blog-item--featured')
            && str_contains($magHtml, 'ese-blog-card--featured')
            && !str_contains($magHtml, 'مشاهده آرشیو مقالات');

        $mock_theme_options = [];

        $this->assert(
            $ok,
            'BPC-05',
            'section-blog-preview.php renders configurable count, carousel/magazine layouts, autoplay, CTA toggle/text/URL, and card style'
        );
    }

    protected function testBpc06AllBlogTemplatesWireCardStylesAndLayouts(): void {
        $themeDir = dirname(__DIR__);
        $checks = [
            '/template-parts/home/section-blog-preview.php' => ['home_blog_card_style', 'home_blog_layout'],
            '/home.php'                                     => ['blog_archive_card_style', 'blog_archive_layout'],
            '/category.php'                                 => ['blog_archive_card_style', 'blog_archive_layout'],
            '/single.php'                                   => ['single_related_post_card_style'],
            '/archive.php'                                  => ['archive_search_post_card_style'],
            '/search.php'                                   => ['archive_search_post_card_style'],
            '/index.php'                                    => ['blog_archive_card_style'],
        ];

        $ok = true;
        foreach ($checks as $rel => $needles) {
            $src = file_get_contents($themeDir . $rel) ?: '';
            foreach ($needles as $needle) {
                if (!str_contains($src, $needle)) {
                    $ok = false;
                    break 2;
                }
            }
        }

        $this->assert(
            $ok,
            'BPC-06',
            'All 7 blog templates wire per-context post card style and layout options'
        );
    }

    protected function testBpc07CssJsAndAssetManagerWiring(): void {
        $themeDir = dirname(__DIR__);
        $css = es_test_storefront_css() ?: '';
        $js  = file_get_contents($themeDir . '/assets/js/main.js') ?: '';
        $am  = file_get_contents($themeDir . '/inc/Core/AssetManager.php') ?: '';

        $ok = str_contains($css, '.ese-blog-layout--grid')
            && str_contains($css, '.ese-blog-layout--carousel')
            && str_contains($css, '.ese-blog-layout--masonry')
            && str_contains($css, '.ese-blog-layout--magazine')
            && str_contains($js, 'initBlogCarousels')
            && str_contains($am, "is_singular('post')");

        $this->assert(
            $ok,
            'BPC-07',
            'woocommerce-custom.css defines 4 blog layout modes, main.js initializes initBlogCarousels, and AssetManager enqueues CSS on single posts'
        );
    }

    protected function testBpc08Card6AuthorOffAndSingleSpec(): void {
        global $mock_theme_options;
        $themeDir = dirname(__DIR__);

        $mock_theme_options = [
            'post_card_show_author' => '0',
        ];
        $args = ['style' => 'card-6', 'id' => 305];
        ob_start();
        include $themeDir . '/template-parts/cards/card-post.php';
        $htmlAuthorOff = ob_get_clean();

        $btnCtaCount = 0;
        if (preg_match('/<div class="ese-card--6__btn">(.*?)<\/div>/s', $htmlAuthorOff, $m)) {
            $btnCtaCount = substr_count($m[1], 'ادامه مطلب');
        }

        $mock_theme_options = [
            'post_card_show_date'      => '1',
            'post_card_show_read_time' => '0',
        ];
        $args = ['style' => 'card-6', 'id' => 305];
        ob_start();
        include $themeDir . '/template-parts/cards/card-post.php';
        $htmlSingleSpec = ob_get_clean();

        $mock_theme_options = [];

        $this->assert(
            $btnCtaCount === 1 && str_contains($htmlSingleSpec, 'ese-card--6__specs--single'),
            'BPC-08',
            'card-6 avoids duplicate CTA when author is hidden and adds ese-card--6__specs--single when only one spec is visible'
        );
    }

    protected function testBpc09ThemeOptionsDynamicCategorySanitization(): void {
        $src = file_get_contents(dirname(__DIR__) . '/inc/Admin/ThemeOptions.php') ?: '';
        $ok = str_contains($src, "\$key === 'home_blog_category'") && str_contains($src, 'get_categories(');

        $this->assert(
            $ok,
            'BPC-09',
            'ThemeOptions::sanitizeFieldBySchema dynamically refreshes home_blog_category choices'
        );
    }

    protected function testBpc10CssLayoutsAndCarouselPrevWrap(): void {
        $themeDir = dirname(__DIR__);
        $css = es_test_storefront_css() ?: '';
        $js  = file_get_contents($themeDir . '/assets/js/main.js') ?: '';

        $ok = str_contains($css, '.ese-card--6__specs--single')
            && str_contains($css, '.ese-blog-layout--magazine.ese-blog-cols-2 .ese-blog-card--featured')
            && str_contains($css, '.ese-blog-card--featured.card-light')
            && str_contains($css, '.ese-blog-layout--masonry .ese-blog-item:nth-child(3n+2) .card-light')
            && str_contains($css, '.ese-blog-layout--masonry .ese-blog-item:nth-child(3n+2) .ese-card--6__media')
            && str_contains($css, '.ese-blog-layout--masonry .ese-blog-item:nth-child(3n+2) .ese-card--3__media')
            && str_contains($css, '.ese-blog-layout--magazine .ese-blog-card--featured.ese-card--3')
            && str_contains($css, 'padding-top: 0.35rem;')
            && str_contains($js, 'var atStart = Math.abs(track.scrollLeft) <= 8;');

        $indexPhp       = file_get_contents($themeDir . '/index.php') ?: '';
        $themeOptionsPhp = file_get_contents($themeDir . '/inc/Admin/ThemeOptions.php') ?: '';
        $ok = $ok
            && str_contains($indexPhp, 'blog_archive_layout')
            && str_contains($indexPhp, 'es_blog_layout_classes')
            && str_contains($themeOptionsPhp, 'rocket_clean_domain')
            && str_contains($themeOptionsPhp, 'purgeExternalPageCaches');

        $this->assert(
            $ok,
            'BPC-10',
            'CSS fixes magazine/masonry across all card styles, index.php wires archive layout, and ThemeOptions purges external page caches on save'
        );
    }
}

$test = new BlogPreviewAndPostCardStylesTest();
$test->run();
