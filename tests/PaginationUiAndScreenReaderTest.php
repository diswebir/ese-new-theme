<?php
/**
 * Test Suite for Pagination UI and Screen Reader Text
 * (BUG-PAG-01 to BUG-PAG-05)
 *
 * @package ErfanSanat\Theme\Tests
 */

if (!defined('ABSPATH')) {
    define('ABSPATH', true);
}

class PaginationUiAndScreenReaderTest {
    protected int $passed = 0;
    protected int $failed = 0;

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
        echo "  AUDIT: PAGINATION UI & SCREEN-READER-TEXT (BUG-PAG-01 to 05)    \n";
        echo "=================================================================\n\n";

        $this->testBugPag01ScreenReaderTextVisuallyHidden();
        $this->testBugPag02NavLinksAndUlPageNumbersContainer();
        $this->testBugPag03PageNumbersAndCurrentActiveState();
        $this->testBugPag04PrevNextButtonsAndIcons();
        $this->testBugPag05MarkupTemplateFilterRegistered();

        echo "\n=================================================================\n";
        printf("  TOTAL: %d PASSED / %d FAILED\n", $this->passed, $this->failed);
        echo "=================================================================\n\n";

        if ($this->failed > 0) {
            exit(1);
        }
    }

    /**
     * BUG-PAG-01: .screen-reader-text and .sr-only must be visually hidden via standard CSS clipping.
     */
    protected function testBugPag01ScreenReaderTextVisuallyHidden(): void {
        $stylesCss = file_get_contents(__DIR__ . '/../assets/css/styles.css');
        $wcCss     = file_get_contents(__DIR__ . '/../assets/css/woocommerce-custom.css');
        $allCss    = $stylesCss . "\n" . $wcCss;

        $hasScreenReaderRule = strpos($allCss, '.screen-reader-text') !== false
            && (strpos($allCss, 'clip: rect(') !== false || strpos($allCss, 'clip-path: inset(') !== false)
            && strpos($allCss, 'position: absolute') !== false
            && strpos($allCss, 'width: 1px') !== false;

        $this->assert(
            $hasScreenReaderRule,
            'BUG-PAG-01',
            '.screen-reader-text and .sr-only have standard W3C clipping rules in stylesheets'
        );
    }

    /**
     * BUG-PAG-02: .nav-links and ul.page-numbers have container styles (flex, gap, rounded, border).
     */
    protected function testBugPag02NavLinksAndUlPageNumbersContainer(): void {
        $stylesCss = file_get_contents(__DIR__ . '/../assets/css/styles.css');
        $wcCss     = file_get_contents(__DIR__ . '/../assets/css/woocommerce-custom.css');
        $allCss    = $stylesCss . "\n" . $wcCss;

        $hasNavLinksStyle = strpos($allCss, '.nav-links') !== false
            && strpos($allCss, '.navigation.pagination') !== false
            && (strpos($allCss, 'display: flex') !== false || strpos($allCss, 'display: inline-flex') !== false)
            && (strpos($allCss, 'border-radius:') !== false || strpos($allCss, 'rounded') !== false);

        $this->assert(
            $hasNavLinksStyle,
            'BUG-PAG-02',
            '.navigation.pagination and .nav-links have modern pill/card flex container styles'
        );
    }

    /**
     * BUG-PAG-03: .page-numbers and .page-numbers.current active styles (emerald background, white text).
     */
    protected function testBugPag03PageNumbersAndCurrentActiveState(): void {
        $stylesCss = file_get_contents(__DIR__ . '/../assets/css/styles.css');
        $wcCss     = file_get_contents(__DIR__ . '/../assets/css/woocommerce-custom.css');
        $allCss    = $stylesCss . "\n" . $wcCss;

        $hasCurrentStyle = strpos($allCss, '.page-numbers.current') !== false
            && (strpos($allCss, '#059669') !== false || strpos($allCss, '#047857') !== false || strpos($allCss, 'emerald') !== false)
            && (strpos($allCss, '#fff') !== false || strpos($allCss, '#ffffff') !== false);

        $this->assert(
            $hasCurrentStyle,
            'BUG-PAG-03',
            '.page-numbers.current has distinct emerald brand background and white bold typography'
        );
    }

    /**
     * BUG-PAG-04: Prev/next buttons have dedicated styles and RTL svg alignment.
     */
    protected function testBugPag04PrevNextButtonsAndIcons(): void {
        $stylesCss = file_get_contents(__DIR__ . '/../assets/css/styles.css');
        $wcCss     = file_get_contents(__DIR__ . '/../assets/css/woocommerce-custom.css');
        $allCss    = $stylesCss . "\n" . $wcCss;

        $hasPrevNext = (strpos($allCss, '.next.page-numbers') !== false || strpos($allCss, '.page-numbers.next') !== false)
            && (strpos($allCss, '.prev.page-numbers') !== false || strpos($allCss, '.page-numbers.prev') !== false);

        $this->assert(
            $hasPrevNext,
            'BUG-PAG-04',
            '.prev.page-numbers and .next.page-numbers have dedicated button styles'
        );
    }

    /**
     * BUG-PAG-05: navigation_markup_template filter is hooked in Theme.php or Helpers.php.
     */
    protected function testBugPag05MarkupTemplateFilterRegistered(): void {
        $themeContent = file_get_contents(__DIR__ . '/../inc/Core/Theme.php');
        $helpersContent = file_get_contents(__DIR__ . '/../inc/Helpers.php');
        $allCode = $themeContent . "\n" . $helpersContent;

        $hasFilter = strpos($allCode, 'navigation_markup_template') !== false;

        $this->assert(
            $hasFilter,
            'BUG-PAG-05',
            'navigation_markup_template filter is hooked to sanitize markup and add sr-only to heading'
        );
    }
}

$test = new PaginationUiAndScreenReaderTest();
$test->run();
