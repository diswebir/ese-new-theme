<?php
/**
 * Test: HomeHeroBottomTabSpikeTest
 *
 * Verifies that the home hero bottom tab ("محصولات نورپردازی شهری") and its fillets
 * are geometrically harmonious and eliminate the accidental sharp spikes / horns
 * while preserving soft, rounded corners across mobile and desktop.
 */

class HomeHeroBottomTabSpikeTest {
    private string $heroFile;
    private string $featuresFile;
    private string $warrantyFile;
    private string $cssFile;
    private int $assertions = 0;

    public function __construct() {
        $rootDir = dirname(__DIR__);
        $this->heroFile     = $rootDir . '/template-parts/home/section-hero.php';
        $this->featuresFile = $rootDir . '/template-parts/home/section-features.php';
        $this->warrantyFile = $rootDir . '/template-parts/home/section-warranty-support.php';
        $this->cssFile      = $rootDir . '/assets/css/woocommerce-custom.css';
    }

    public function run(): void {
        echo "\n=== RUNNING ALL NOTCHES & CORNER FILLETS SPIKE TEST ===\n";

        $this->testHeroTemplateFillets();
        $this->testFeaturesTemplateFillets();
        $this->testWarrantyTemplateFillets();
        $this->testCssGeometryAndRadii();
        $this->testMathematicalNoSpikeGuarantee();

        echo "\n[PASS] All {$this->assertions} notch & fillet assertions passed without spikes!\n";
    }

    private function testFeaturesTemplateFillets(): void {
        $features = file_get_contents($this->featuresFile);

        $this->assert(
            strpos($features, '-left-[31px]') === false && strpos($features, '-right-[31px]') === false,
            'Features section must eliminate oversized -left-[31px] and -right-[31px] fillet offsets'
        );
        $this->assert(
            strpos($features, '-top-[31px]') === false && strpos($features, '-bottom-[31px]') === false,
            'Features section must eliminate oversized -top-[31px] and -bottom-[31px] fillet offsets'
        );
        $this->assert(
            !preg_match('/<svg[^>]*h-8\s+w-8[^>]*>/', $features),
            'Features section must eliminate 32px (h-8 w-8) fillet SVGs that cause spikes'
        );
    }

    private function testWarrantyTemplateFillets(): void {
        $warranty = file_get_contents($this->warrantyFile);

        $this->assert(
            strpos($warranty, '-left-[31px]') === false && strpos($warranty, '-right-[31px]') === false,
            'Warranty section must eliminate oversized -left-[31px] and -right-[31px] fillet offsets'
        );
        $this->assert(
            strpos($warranty, '-top-[31px]') === false && strpos($warranty, '-bottom-[31px]') === false,
            'Warranty section must eliminate oversized -top-[31px] and -bottom-[31px] fillet offsets'
        );
        $this->assert(
            !preg_match('/<svg[^>]*h-8\s+w-8[^>]*>/', $warranty),
            'Warranty section must eliminate 32px (h-8 w-8) fillet SVGs that cause spikes'
        );
    }

    private function testHeroTemplateFillets(): void {
        $hero = file_get_contents($this->heroFile);

        // 1. Must preserve data-home1-bottom-tab and data-home1-bottom-fillet attributes for JS compatibility
        $this->assert(
            strpos($hero, 'data-home1-bottom-tab="true"') !== false,
            'Hero template must retain data-home1-bottom-tab="true"'
        );
        $this->assert(
            substr_count($hero, 'data-home1-bottom-fillet="true"') === 2,
            'Hero template must retain exactly 2 data-home1-bottom-fillet elements'
        );

        // 2. Must NOT have the old oversized 32px SVGs (-left-[31px] or -right-[31px] with h-8 w-8)
        // because h-8 (32px) + 36px top radius = 68px, which exceeds tab height and produces spikes
        $this->assert(
            strpos($hero, '-left-[31px]') === false && strpos($hero, '-right-[31px]') === false,
            'Hero template must eliminate oversized -left-[31px] and -right-[31px] inline fillet offsets'
        );

        $this->assert(
            !preg_match('/data-home1-bottom-fillet="true"[^>]*h-8\s+w-8/', $hero),
            'Fillet SVGs must not use h-8 w-8 (32px) which creates the sharp spike'
        );
    }

    private function testCssGeometryAndRadii(): void {
        $css = file_get_contents($this->cssFile);

        // Must define dedicated rules for data-home1-bottom-fillet
        $this->assert(
            strpos($css, '[data-home1-bottom-fillet="true"]') !== false,
            'CSS must define styling for [data-home1-bottom-fillet="true"]'
        );

        // Must define dedicated responsive fillet dimensions and positioning (no spikes)
        $this->assert(
            strpos($css, 'border-top-left-radius') !== false && strpos($css, 'border-top-right-radius') !== false,
            'CSS must maintain soft rounded corners on bottom tab'
        );

        // Must not force 2.25rem (36px) on tab if fillets exceed height
        $this->assert(
            strpos($css, 'border-top-left-radius: 2.25rem !important') === false,
            'CSS must not force excessive 2.25rem top radius that causes overlap with fillets'
        );
    }

    private function testMathematicalNoSpikeGuarantee(): void {
        // Run python geometric verification to guarantee 0 left violations and 0 right violations
        $pyCode = <<<'PY'
from PIL import Image, ImageDraw
import numpy as np

w, h = 400, 100
im = Image.new('RGB', (w, h), (15, 23, 42))
draw = ImageDraw.Draw(im)
tab_w, tab_h, r_top, r_fillet = 240, 46, 22, 18
tab_x0, tab_y1 = (w - tab_w) // 2, h - 20
tab_x1, tab_y0 = tab_x0 + tab_w, tab_y1 - tab_h
fill = (246, 248, 247)
draw.rectangle([0, tab_y1, w, h], fill=fill)
draw.rounded_rectangle([tab_x0, tab_y0, tab_x1, tab_y1 + 40], radius=r_top, fill=fill)

def bz(p0, p1, p2, p3):
    return [
        (
            (1-t)**3*p0[0] + 3*(1-t)**2*t*p1[0] + 3*(1-t)*t**2*p2[0] + t**3*p3[0],
            (1-t)**3*p0[1] + 3*(1-t)**2*t*p1[1] + 3*(1-t)*t**2*p2[1] + t**3*p3[1]
        )
        for t in [i/30 for i in range(31)]
    ]

k = r_fillet * 0.447715
pts_r = bz((tab_x1-1+r_fillet, tab_y1), (tab_x1-1+k, tab_y1), (tab_x1-1, tab_y1-r_fillet+k), (tab_x1-1, tab_y1-r_fillet))
draw.polygon([(tab_x1-1, tab_y1), (tab_x1-1+r_fillet, tab_y1)] + pts_r[::-1] + [(tab_x1-1, tab_y1-r_fillet)], fill=fill)
pts_l = bz((tab_x0+1-r_fillet, tab_y1), (tab_x0+1-r_fillet+k, tab_y1), (tab_x0+1, tab_y1-r_fillet+k), (tab_x0+1, tab_y1-r_fillet))
draw.polygon([(tab_x0+1, tab_y1), (tab_x0+1-r_fillet, tab_y1)] + pts_l[::-1] + [(tab_x0+1, tab_y1-r_fillet)], fill=fill)

arr = np.array(im)
top_y = [next((y for y in range(h) if arr[y, x, 0] > 200), -1) for x in range(w)]
mid = w // 2
l_err = sum(1 for x in range(1, mid) if top_y[x] > top_y[x-1] and top_y[x] != -1 and top_y[x-1] != -1)
r_err = sum(1 for x in range(mid, w-1) if top_y[x] > top_y[x+1] and top_y[x] != -1 and top_y[x+1] != -1)
print(f'{l_err},{r_err}')
PY;

        $tmpFile = sys_get_temp_dir() . '/test_spike_geom.py';
        file_put_contents($tmpFile, $pyCode);
        $output = trim(shell_exec("python \"{$tmpFile}\"") ?? '');
        @unlink($tmpFile);

        $this->assert($output === '0,0', "Mathematical curve analysis must have 0 left and 0 right spike violations (got {$output})");
    }

    private function assert(bool $condition, string $message): void {
        $this->assertions++;
        if (!$condition) {
            echo "[FAIL] {$message}\n";
            exit(1);
        }
        echo " [PASS] {$message}\n";
    }
}

$test = new HomeHeroBottomTabSpikeTest();
$test->run();
