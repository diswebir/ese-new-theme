import { spawn } from 'child_process';

const chromeProc = spawn('C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe', [
  '--headless',
  '--remote-debugging-port=9360',
  '--disable-gpu',
  '--no-sandbox',
  '--window-size=1400,900'
]);

async function waitForChrome(port, maxAttempts = 10) {
  for (let i = 0; i < maxAttempts; i++) {
    try {
      const res = await fetch(`http://127.0.0.1:${port}/json/version`);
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
  const targetWs = new WebSocket(`ws://127.0.0.1:9360/devtools/page/${target.targetId}`);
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