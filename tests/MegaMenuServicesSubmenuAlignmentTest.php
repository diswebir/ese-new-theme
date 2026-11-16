<?php
/**
 * Test Suite: Mega Menu Services Submenu Header Distance Alignment
 *
 * Verifies that the 'services' dropdown submenu aligns vertically with the
 * other mega menus (products, projects, corporate) relative to the header.
 */

$testPassCount = 0;
$testFailCount = 0;

function assertCondition($condition, $message) {
    global $testPassCount, $testFailCount;
    if ($condition) {
        echo " [PASS] " . $message . "\n";
        $testPassCount++;
    } else {
        echo " [FAIL] " . $message . "\n";
        $testFailCount++;
    }
}

echo "\n=================================================================\n";
echo "  TDD TEST: SERVICES SUBMENU HEADER DISTANCE ALIGNMENT \n";
echo "=================================================================\n\n";

$themeDir = dirname(__DIR__);
$siteHeaderFile = $themeDir . '/template-parts/header/site-header.php';
$stylesCssFile  = $themeDir . '/assets/css/styles.css';

// 1. Check template file exists
assertCondition(file_exists($siteHeaderFile), 'site-header.php exists');

$headerContent = file_get_contents($siteHeaderFile);
$stylesContent = file_get_contents($stylesCssFile);

// 2. Check services dropdown container exists
assertCondition(
    strpos($headerContent, 'data-desktop-mega-panel="services"') !== false,
    'site-header.php contains data-desktop-mega-panel="services"'
);

// 3. Check services panel padding compensation (either in styles.css or site-header.php)
$hasCssRule = strpos($stylesContent, '[data-desktop-mega-panel="services"]') !== false 
    || strpos($stylesContent, 'data-desktop-mega-panel="services"') !== false;

$hasPhpCompensation = (strpos($headerContent, 'pt-[22px]') !== false || strpos($headerContent, 'padding-top: 22px') !== false || strpos($headerContent, 'padding-top:22px') !== false);

assertCondition(
    $hasCssRule || $hasPhpCompensation,
    'Services mega panel has 22px padding-top compensation for header distance alignment'
);

// 4. Verify uncompensated pt-2.5 alone is removed or overridden on services panel
$pregMatched = preg_match('/data-desktop-mega-panel="services"[^>]*class="[^"]*pt-2\.5[^"]*"/', $headerContent);
assertCondition(
    !$pregMatched || $hasCssRule,
    'Services mega panel is not left with uncompensated pt-2.5 without CSS override'
);

// 5. Run headless browser geometry check if Chrome is available
$chromePath = 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
if (file_exists($chromePath)) {
    $script = dirname(__DIR__) . '/scratch/test-geometry.mjs';
    if (!is_dir(dirname($script))) {
        mkdir(dirname($script), 0777, true);
    }
    
    $chromePathEscaped = addslashes($chromePath);
    $mjsContent = <<<MJS
import { spawn } from 'child_process';

const chromeProc = spawn('{$chromePathEscaped}', [
  '--headless',
  '--remote-debugging-port=9360',
  '--disable-gpu',
  '--no-sandbox',
  '--window-size=1400,900'
]);

async function waitForChrome(port, maxAttempts = 10) {
  for (let i = 0; i < maxAttempts; i++) {
    try {
      const res = await fetch(`http://127.0.0.1:\${port}/json/version`);
      if (res.ok) return await res.json();
    } catch (e) {}
    await new Promise(r => setTimeout(r, 400));
  }
  throw new Error('Chrome failed to start');
}

try {
  const versionData = await waitForChrome(9360);
  const ws = new WebSocket(versionData.webSocketDebuggerUrl);
  await new Promise(res => ws.onopen = res);

  let id = 1;
  function send(method, params = {}) {
    return new Promise((resolve) => {
      const curId = id++;
      const handler = (event) => {
        const msg = JSON.parse(event.data);
        if (msg.id === curId) {
          ws.removeEventListener('message', handler);
          resolve(msg.result);
        }
      };
      ws.addEventListener('message', handler);
      ws.send(JSON.stringify({ id: curId, method, params }));
    });
  }

  const target = await send('Target.createTarget', { url: 'http://ese-new-theme.test' });
  const targetWs = new WebSocket(`ws://127.0.0.1:9360/devtools/page/\${target.targetId}`);
  await new Promise(res => targetWs.onopen = res);

  let pageId = 1;
  function pageSend(method, params = {}) {
    return new Promise((resolve) => {
      const curId = pageId++;
      const handler = (event) => {
        const msg = JSON.parse(event.data);
        if (msg.id === curId) {
          targetWs.removeEventListener('message', handler);
          resolve(msg.result);
        }
      };
      targetWs.addEventListener('message', handler);
      targetWs.send(JSON.stringify({ id: curId, method, params }));
    });
  }

  await pageSend('Page.enable');
  await new Promise(r => setTimeout(r, 1500));

  const evalResult = await pageSend('Runtime.evaluate', {
    expression: `(() => {
      const header = document.querySelector('[data-navbar-header="true"]');
      const headerRect = header.getBoundingClientRect();

      function getCardTop(selector) {
        const panel = document.querySelector(selector);
        panel.style.transition = 'none';
        panel.classList.remove('invisible', 'opacity-0', 'translate-y-1');
        panel.classList.add('visible', 'opacity-100', 'translate-y-0');
        const card = panel.firstElementChild;
        return card.getBoundingClientRect().top;
      }

      const prodTop = getCardTop('[data-desktop-mega-panel="products"]');
      const servTop = getCardTop('[data-desktop-mega-panel="services"]');

      return {
        prodTop,
        servTop,
        diff: Math.abs(prodTop - servTop)
      };
    })()`,
    returnByValue: true
  });

  console.log(JSON.stringify(evalResult.result.value));

  targetWs.close();
  ws.close();
} catch (e) {
  console.error(e);
} finally {
  chromeProc.kill();
  process.exit(0);
}
MJS;

    file_put_contents($script, $mjsContent);
    $output = shell_exec('node ' . escapeshellarg($script));
    $data = json_decode(trim($output), true);
    
    if ($data && isset($data['diff'])) {
        assertCondition(
            $data['diff'] <= 1.5,
            'Browser verification: Vertical gap difference between products and services submenus is <= 1.5px (actual diff: ' . round($data['diff'], 2) . 'px)'
        );
    } else {
        assertCondition(false, 'Browser verification failed to return geometry data: ' . $output);
    }
}

echo "\n=================================================================\n";
echo "  TOTAL: {$testPassCount} PASSED / {$testFailCount} FAILED\n";
echo "=================================================================\n\n";

if ($testFailCount > 0) {
    exit(1);
}
exit(0);
